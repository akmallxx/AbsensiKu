<?php

namespace Modules\Payroll\Services;

use App\Core\CodeGeneratorService;
use CodeIgniter\Database\BaseConnection;

/**
 * Deterministic payroll calculation service (earnings, overtime 1/173, lateness deductions, reimbursements).
 */
class PayrollCalculatorService
{
    public const LATE_PENALTY_PER_DAY = 25000.0;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function calculateItemForEmployee(array $pegawai, int $month, int $year, array $salaryRows, array $attendanceStats, int $overtimeMinutes, float $reimbursementAmount): array
    {
        $baseSalary      = 0.0;
        $allowances      = 0.0;
        $fixedDeductions = 0.0;
        $components      = [];

        foreach ($salaryRows as $sr) {
            $amt  = (float) $sr['amount'];
            $code = strtoupper((string) ($sr['code'] ?? ''));
            $type = (string) ($sr['type'] ?? 'earning');

            if ($code === 'BASIC') {
                $baseSalary += $amt;
            } elseif ($type === 'earning') {
                $allowances += $amt;
            } else {
                $fixedDeductions += $amt;
            }

            $components[] = [
                'code'   => $code,
                'name'   => $sr['name'],
                'type'   => $type,
                'amount' => $amt,
            ];
        }

        // Standard Depnaker overtime rate: (baseSalary / 173) * hours * 1.5
        $overtimePay   = ($baseSalary > 0 && $overtimeMinutes > 0)
            ? round(($baseSalary / 173.0) * ($overtimeMinutes / 60.0) * 1.5, 0)
            : 0.0;

        $lateCount     = (int) ($attendanceStats['late_count'] ?? 0);
        $lateDeduction = $lateCount * self::LATE_PENALTY_PER_DAY;
        $totalDeduct   = $fixedDeductions + $lateDeduction;
        $gross         = $baseSalary + $allowances + $overtimePay + $reimbursementAmount;
        $netPay        = max(0.0, $gross - $totalDeduct);

        return [
            'id_pegawai'        => (int) $pegawai['id'],
            'base_salary'       => $baseSalary,
            'allowances'        => $allowances,
            'overtime_pay'      => $overtimePay,
            'reimbursement_pay' => $reimbursementAmount,
            'deductions'        => $totalDeduct,
            'net_pay'           => $netPay,
            'attendance_days'   => (int) ($attendanceStats['attendance_days'] ?? 0),
            'late_count'        => $lateCount,
            'overtime_minutes'  => $overtimeMinutes,
            'breakdown_json'    => json_encode([
                'period'         => sprintf('%04d-%02d', $year, $month),
                'components'     => $components,
                'late_deduction' => $lateDeduction,
                'overtime_pay'   => $overtimePay,
                'reimbursement'  => $reimbursementAmount,
            ], JSON_UNESCAPED_UNICODE),
        ];
    }

    public function generateRun(int $month, int $year, ?int $branchId = null, ?int $createdBy = null, string $notes = ''): int
    {
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end   = date('Y-m-t', strtotime($start));

        $pegawaiBuilder = $this->db->table('mst_pegawai p')
            ->select('p.*, lp.jam_masuk as batas_masuk')
            ->join('mst_users u', 'u.id_pegawai = p.id', 'left')
            ->join('mst_lokasi_presensi lp', 'lp.id = p.lokasi_presensi', 'left')
            ->where('u.status', 'Aktif');
        if ($branchId) {
            $pegawaiBuilder->where('p.lokasi_presensi', $branchId);
        }
        $pegawaiList = $pegawaiBuilder->get()->getResultArray();

        $runCode = CodeGeneratorService::nextCode('pay_runs', 'run_code', sprintf('PAY/%04d%02d/', $year, $month), 3, $this->db);

        $this->db->transStart();
        $this->db->table('pay_runs')->insert([
            'run_code'        => $runCode,
            'period_month'    => $month,
            'period_year'     => $year,
            'branch_id'       => $branchId,
            'status'          => 'draft',
            'total_gross'     => 0,
            'total_deduction' => 0,
            'total_net'       => 0,
            'notes'           => $notes,
            'created_by'      => $createdBy,
            'created_at'      => date('Y-m-d H:i:s'),
            'updated_at'      => date('Y-m-d H:i:s'),
        ]);
        $runId = (int) $this->db->insertID();

        $totalGross = 0.0;
        $totalDed   = 0.0;
        $totalNet   = 0.0;

        foreach ($pegawaiList as $peg) {
            $pid = (int) $peg['id'];

            $salaryRows = $this->db->table('pay_employee_salaries es')
                ->select('es.amount, pc.code, pc.name, pc.type')
                ->join('pay_components pc', 'pc.id = es.component_id')
                ->where('es.id_pegawai', $pid)
                ->where('pc.is_active', 1)
                ->get()
                ->getResultArray();

            $presensiRows = $this->db->table('dat_presensi')
                ->where('id_pegawai', $pid)
                ->where('tanggal_masuk >=', $start)
                ->where('tanggal_masuk <=', $end)
                ->get()
                ->getResultArray();

            $batas     = $peg['batas_masuk'] ?: '09:00:00';
            $lateCount = 0;
            foreach ($presensiRows as $pr) {
                if (! empty($pr['jam_masuk']) && $pr['jam_masuk'] > $batas) {
                    $lateCount++;
                }
            }

            $otRow = $this->db->table('hr_overtimes')
                ->selectSum('minutes')
                ->where('id_pegawai', $pid)
                ->where('status', 'approved')
                ->where('work_date >=', $start)
                ->where('work_date <=', $end)
                ->get()
                ->getRowArray();
            $otMins = (int) ($otRow['minutes'] ?? 0);

            $rmbRows = $this->db->table('pay_reimbursements')
                ->where('id_pegawai', $pid)
                ->where('status', 'approved')
                ->where('payroll_run_id', null)
                ->get()
                ->getResultArray();
            $rmbAmt = 0.0;
            foreach ($rmbRows as $r) {
                $rmbAmt += (float) $r['amount'];
            }

            $item                   = $this->calculateItemForEmployee($peg, $month, $year, $salaryRows, [
                'attendance_days' => count($presensiRows),
                'late_count'      => $lateCount,
            ], $otMins, $rmbAmt);
            $item['payroll_run_id'] = $runId;
            $item['created_at']     = date('Y-m-d H:i:s');

            $this->db->table('pay_run_items')->insert($item);

            if ($rmbRows !== []) {
                $this->db->table('pay_reimbursements')
                    ->whereIn('id', array_column($rmbRows, 'id'))
                    ->update(['payroll_run_id' => $runId, 'updated_at' => date('Y-m-d H:i:s')]);
            }

            $totalGross += ($item['base_salary'] + $item['allowances'] + $item['overtime_pay'] + $item['reimbursement_pay']);
            $totalDed   += $item['deductions'];
            $totalNet   += $item['net_pay'];
        }

        $this->db->table('pay_runs')->where('id', $runId)->update([
            'total_gross'     => $totalGross,
            'total_deduction' => $totalDed,
            'total_net'       => $totalNet,
            'updated_at'      => date('Y-m-d H:i:s'),
        ]);
        $this->db->transComplete();

        return $runId;
    }
}
