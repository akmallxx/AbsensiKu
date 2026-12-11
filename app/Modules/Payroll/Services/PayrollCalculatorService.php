<?php

namespace Modules\Payroll\Services;

use App\Core\AttendancePolicyService;
use App\Core\CodeGeneratorService;
use CodeIgniter\Database\BaseConnection;

/**
 * Deterministic payroll calculation service (earnings, overtime 1/173,
 * lateness deductions, Alpha absence deductions, reimbursements, adjustments).
 */
class PayrollCalculatorService
{
    public const LATE_PENALTY_PER_DAY = 25000.0;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function defaultPenaltyPerDay(): float
    {
        try {
            if ($this->db->tableExists('org_companies')) {
                $row = $this->db->table('org_companies')->orderBy('id', 'ASC')->limit(1)->get()->getRowArray();
                if ($row && isset($row['payroll_late_penalty']) && $row['payroll_late_penalty'] !== null) {
                    return max(0.0, (float) $row['payroll_late_penalty']);
                }
            }
        } catch (\Throwable $e) {
            // Fallback below
        }

        return self::LATE_PENALTY_PER_DAY;
    }

    /**
     * @return array{mode: string, penalty: float}
     */
    public function defaultAlphaSettings(): array
    {
        try {
            if ($this->db->tableExists('org_companies')) {
                $row = $this->db->table('org_companies')->orderBy('id', 'ASC')->limit(1)->get()->getRowArray();
                if ($row) {
                    $mode = in_array($row['payroll_alpha_mode'] ?? '', ['prorate', 'fixed', 'none'], true)
                        ? (string) $row['payroll_alpha_mode']
                        : 'prorate';
                    return [
                        'mode'    => $mode,
                        'penalty' => max(0.0, (float) ($row['payroll_alpha_penalty'] ?? 0)),
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Fallback below
        }

        return ['mode' => 'prorate', 'penalty' => 0.0];
    }

    public static function computeAlphaDeduction(
        float $baseSalary,
        int $workingDays,
        int $alphaDays,
        string $alphaMode = 'prorate',
        float $alphaPenaltyPerDay = 0.0
    ): float {
        if ($alphaDays <= 0 || $alphaMode === 'none') {
            return 0.0;
        }
        if ($alphaMode === 'fixed') {
            return round($alphaDays * max(0.0, $alphaPenaltyPerDay), 0);
        }
        if ($baseSalary > 0 && $workingDays > 0) {
            return round(($baseSalary / $workingDays) * $alphaDays, 0);
        }

        return 0.0;
    }

    /**
     * @param array<string, mixed>      $pegawai
     * @param list<array<string,mixed>> $salaryRows
     * @param array<string, mixed>      $attendanceStats
     * @param array<string, mixed>      $adjustments
     *
     * @return array<string, mixed>
     */
    public function calculateItemForEmployee(
        array $pegawai,
        int $month,
        int $year,
        array $salaryRows,
        array $attendanceStats,
        int $overtimeMinutes,
        float $reimbursementAmount,
        ?float $latePenaltyPerDay = null,
        array $adjustments = [],
        ?string $alphaMode = null,
        ?float $alphaPenaltyPerDay = null
    ): array {
        $baseSalary      = 0.0;
        $allowances      = 0.0;
        $fixedDeductions = 0.0;
        $components      = [];

        foreach ($salaryRows as $sr) {
            $amt     = (float) $sr['amount'];
            $code    = strtoupper((string) ($sr['code'] ?? ''));
            $type    = (string) ($sr['type'] ?? 'earning');
            $isBasic = ! empty($sr['is_basic']) || $code === 'BASIC';

            if ($isBasic && $type === 'earning') {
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
        $overtimePay = ($baseSalary > 0 && $overtimeMinutes > 0)
            ? round(($baseSalary / 173.0) * ($overtimeMinutes / 60.0) * 1.5, 0)
            : 0.0;

        $penaltyRate    = $latePenaltyPerDay ?? self::LATE_PENALTY_PER_DAY;
        $lateCount      = max(0, (int) ($attendanceStats['late_count'] ?? 0));
        $lateDeduction  = $lateCount * $penaltyRate;

        $workingDays    = max(0, (int) ($attendanceStats['working_days'] ?? 0));
        $alphaDays      = max(0, (int) ($attendanceStats['alpha_days'] ?? 0));
        $leaveDays      = max(0, (int) ($attendanceStats['leave_days'] ?? 0));
        $effAlphaMode   = in_array($alphaMode, ['prorate', 'fixed', 'none'], true)
            ? $alphaMode
            : ($alphaDays > 0 ? 'prorate' : 'none');
        $effAlphaRate   = max(0.0, (float) ($alphaPenaltyPerDay ?? 0));
        $alphaDeduction = self::computeAlphaDeduction($baseSalary, $workingDays, $alphaDays, $effAlphaMode, $effAlphaRate);

        $adjEarn  = max(0.0, (float) ($adjustments['earning'] ?? 0));
        $adjDed   = max(0.0, (float) ($adjustments['deduction'] ?? 0));
        $adjNotes = trim((string) ($adjustments['notes'] ?? ''));

        $totalDeduct = $fixedDeductions + $lateDeduction + $alphaDeduction + $adjDed;
        $gross       = $baseSalary + $allowances + $overtimePay + $reimbursementAmount + $adjEarn;
        $netPay      = max(0.0, $gross - $totalDeduct);

        return [
            'id_pegawai'           => (int) $pegawai['id'],
            'base_salary'          => $baseSalary,
            'allowances'           => $allowances,
            'overtime_pay'         => $overtimePay,
            'reimbursement_pay'    => $reimbursementAmount,
            'adjustment_earning'   => $adjEarn,
            'adjustment_deduction' => $adjDed,
            'adjustment_notes'     => $adjNotes !== '' ? $adjNotes : null,
            'deductions'           => $totalDeduct,
            'net_pay'              => $netPay,
            'attendance_days'      => (int) ($attendanceStats['attendance_days'] ?? 0),
            'late_count'           => $lateCount,
            'overtime_minutes'     => $overtimeMinutes,
            'working_days'         => $workingDays,
            'alpha_days'           => $alphaDays,
            'leave_days'           => $leaveDays,
            'alpha_deduction'      => $alphaDeduction,
            'breakdown_json'       => json_encode([
                'period'               => sprintf('%04d-%02d', $year, $month),
                'components'           => $components,
                'working_days'         => $workingDays,
                'leave_days'           => $leaveDays,
                'alpha_days'           => $alphaDays,
                'alpha_mode'           => $effAlphaMode,
                'alpha_penalty_rate'   => $effAlphaRate,
                'alpha_deduction'      => $alphaDeduction,
                'late_penalty_rate'    => $penaltyRate,
                'late_deduction'       => $lateDeduction,
                'overtime_pay'         => $overtimePay,
                'reimbursement'        => $reimbursementAmount,
                'adjustment_earning'   => $adjEarn,
                'adjustment_deduction' => $adjDed,
                'adjustment_notes'     => $adjNotes,
            ], JSON_UNESCAPED_UNICODE),
        ];
    }

    public function generateRun(
        int $month,
        int $year,
        ?int $branchId = null,
        ?int $createdBy = null,
        string $notes = '',
        ?float $latePenaltyPerDay = null,
        ?string $alphaMode = null,
        ?float $alphaPenaltyPerDay = null
    ): int {
        $penaltyRate   = $latePenaltyPerDay !== null ? max(0.0, $latePenaltyPerDay) : $this->defaultPenaltyPerDay();
        $alphaDefaults = $this->defaultAlphaSettings();
        $effAlphaMode  = in_array($alphaMode, ['prorate', 'fixed', 'none'], true) ? $alphaMode : $alphaDefaults['mode'];
        $effAlphaRate  = $alphaPenaltyPerDay !== null ? max(0.0, $alphaPenaltyPerDay) : $alphaDefaults['penalty'];

        $pegawaiList = $this->fetchActiveEmployees($branchId);
        $start       = sprintf('%04d-%02d-01', $year, $month);
        $end         = date('Y-m-t', strtotime($start));
        $periodStats = AttendancePolicyService::summarizePeriodForEmployees($pegawaiList, $start, $end, $this->db);

        $runCode = CodeGeneratorService::nextCode('pay_runs', 'run_code', sprintf('PAY/%04d%02d/', $year, $month), 3, $this->db);

        $this->db->transStart();
        $this->db->table('pay_runs')->insert([
            'run_code'              => $runCode,
            'period_month'          => $month,
            'period_year'           => $year,
            'branch_id'             => $branchId,
            'status'                => 'draft',
            'late_penalty_per_day'  => $penaltyRate,
            'alpha_mode'            => $effAlphaMode,
            'alpha_penalty_per_day' => $effAlphaRate,
            'total_gross'           => 0,
            'total_deduction'       => 0,
            'total_net'             => 0,
            'notes'                 => $notes,
            'created_by'            => $createdBy,
            'created_at'            => date('Y-m-d H:i:s'),
            'updated_at'            => date('Y-m-d H:i:s'),
        ]);
        $runId = (int) $this->db->insertID();

        foreach ($pegawaiList as $peg) {
            $pid  = (int) $peg['id'];
            $item = $this->buildEmployeeRunItem(
                $peg,
                $month,
                $year,
                $runId,
                $penaltyRate,
                true,
                [],
                $periodStats[$pid] ?? null,
                $effAlphaMode,
                $effAlphaRate
            );
            $this->db->table('pay_run_items')->insert($item);
        }

        $this->recalculateRunTotals($runId);
        $this->db->transComplete();

        return $runId;
    }

    public function recalculateRun(
        int $runId,
        ?float $latePenaltyPerDay = null,
        ?string $alphaMode = null,
        ?float $alphaPenaltyPerDay = null
    ): bool {
        $run = $this->db->table('pay_runs')->where('id', $runId)->get()->getRowArray();
        if (! $run || $run['status'] !== 'draft') {
            return false;
        }

        $month        = (int) $run['period_month'];
        $year         = (int) $run['period_year'];
        $branchId     = ! empty($run['branch_id']) ? (int) $run['branch_id'] : null;
        $penaltyRate  = $latePenaltyPerDay !== null
            ? max(0.0, $latePenaltyPerDay)
            : (float) ($run['late_penalty_per_day'] ?? $this->defaultPenaltyPerDay());
        $effAlphaMode = in_array($alphaMode, ['prorate', 'fixed', 'none'], true)
            ? $alphaMode
            : (string) ($run['alpha_mode'] ?? 'prorate');
        $effAlphaRate = $alphaPenaltyPerDay !== null
            ? max(0.0, $alphaPenaltyPerDay)
            : (float) ($run['alpha_penalty_per_day'] ?? 0);

        $existingItems = $this->db->table('pay_run_items')->where('payroll_run_id', $runId)->get()->getResultArray();
        $adjByEmp      = [];
        foreach ($existingItems as $ei) {
            $adjByEmp[(int) $ei['id_pegawai']] = [
                'id'        => (int) $ei['id'],
                'earning'   => (float) ($ei['adjustment_earning'] ?? 0),
                'deduction' => (float) ($ei['adjustment_deduction'] ?? 0),
                'notes'     => (string) ($ei['adjustment_notes'] ?? ''),
            ];
        }

        $pegawaiList = $this->fetchActiveEmployees($branchId);
        $start       = sprintf('%04d-%02d-01', $year, $month);
        $end         = date('Y-m-t', strtotime($start));
        $periodStats = AttendancePolicyService::summarizePeriodForEmployees($pegawaiList, $start, $end, $this->db);

        $this->db->transStart();
        $seenEmpIds = [];
        foreach ($pegawaiList as $peg) {
            $pid          = (int) $peg['id'];
            $seenEmpIds[] = $pid;
            $adj          = $adjByEmp[$pid] ?? ['earning' => 0, 'deduction' => 0, 'notes' => ''];
            $item         = $this->buildEmployeeRunItem(
                $peg,
                $month,
                $year,
                $runId,
                $penaltyRate,
                true,
                $adj,
                $periodStats[$pid] ?? null,
                $effAlphaMode,
                $effAlphaRate
            );

            if (isset($adjByEmp[$pid])) {
                unset($item['created_at']);
                $this->db->table('pay_run_items')->where('id', $adjByEmp[$pid]['id'])->update($item);
            } else {
                $this->db->table('pay_run_items')->insert($item);
            }
        }

        if ($seenEmpIds !== []) {
            $this->db->table('pay_run_items')
                ->where('payroll_run_id', $runId)
                ->whereNotIn('id_pegawai', $seenEmpIds)
                ->delete();
        }

        $this->db->table('pay_runs')->where('id', $runId)->update([
            'late_penalty_per_day'  => $penaltyRate,
            'alpha_mode'            => $effAlphaMode,
            'alpha_penalty_per_day' => $effAlphaRate,
            'updated_at'            => date('Y-m-d H:i:s'),
        ]);
        $this->recalculateRunTotals($runId);
        $this->db->transComplete();

        return true;
    }

    public function recalculateRunTotals(int $runId): void
    {
        $items = $this->db->table('pay_run_items')->where('payroll_run_id', $runId)->get()->getResultArray();

        $totalGross = 0.0;
        $totalDed   = 0.0;
        $totalNet   = 0.0;
        foreach ($items as $it) {
            $totalGross += (float) $it['base_salary']
                + (float) $it['allowances']
                + (float) $it['overtime_pay']
                + (float) $it['reimbursement_pay']
                + (float) ($it['adjustment_earning'] ?? 0);
            $totalDed += (float) $it['deductions'];
            $totalNet += (float) $it['net_pay'];
        }

        $this->db->table('pay_runs')->where('id', $runId)->update([
            'total_gross'     => $totalGross,
            'total_deduction' => $totalDed,
            'total_net'       => $totalNet,
            'updated_at'      => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchActiveEmployees(?int $branchId): array
    {
        $builder = $this->db->table('mst_pegawai p')
            ->select('p.id, p.nip, p.nama, p.jabatan, p.lokasi_presensi, p.join_date, lp.jam_masuk as batas_masuk')
            ->join('mst_users u', 'u.id_pegawai = p.id', 'left')
            ->join('mst_lokasi_presensi lp', 'lp.id = p.lokasi_presensi', 'left')
            ->where('u.status', 'Aktif');
        if ($branchId) {
            $builder->where('p.lokasi_presensi', $branchId);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * @param array<string, mixed>      $peg
     * @param array<string, mixed>      $adjustments
     * @param array<string, mixed>|null $periodStat
     *
     * @return array<string, mixed>
     */
    private function buildEmployeeRunItem(
        array $peg,
        int $month,
        int $year,
        int $runId,
        float $penaltyRate,
        bool $attachNewReimbursements,
        array $adjustments = [],
        ?array $periodStat = null,
        string $alphaMode = 'prorate',
        float $alphaPenaltyPerDay = 0.0
    ): array {
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end   = date('Y-m-t', strtotime($start));
        $pid   = (int) $peg['id'];

        $salaryRows = $this->db->table('pay_employee_salaries es')
            ->select('es.amount, pc.code, pc.name, pc.type, pc.is_basic')
            ->join('pay_components pc', 'pc.id = es.component_id')
            ->where('es.id_pegawai', $pid)
            ->where('pc.is_active', 1)
            ->get()
            ->getResultArray();

        $stat = $periodStat ?? (AttendancePolicyService::summarizePeriodForEmployees([$peg], $start, $end, $this->db)[$pid] ?? [
            'working_days'    => 0,
            'attendance_days' => 0,
            'late_count'      => 0,
            'leave_days'      => 0,
            'alpha_days'      => 0,
        ]);

        $otRow = $this->db->table('hr_overtimes')
            ->selectSum('minutes')
            ->where('id_pegawai', $pid)
            ->where('status', 'approved')
            ->where('work_date >=', $start)
            ->where('work_date <=', $end)
            ->get()
            ->getRowArray();
        $otMins = (int) ($otRow['minutes'] ?? 0);

        $rmbQuery = $this->db->table('pay_reimbursements')
            ->where('id_pegawai', $pid)
            ->where('status', 'approved')
            ->groupStart()
                ->where('payroll_run_id', $runId);
        if ($attachNewReimbursements) {
            $rmbQuery->orWhere('payroll_run_id', null);
        }
        $rmbRows = $rmbQuery->groupEnd()->get()->getResultArray();

        $rmbAmt = 0.0;
        $newIds = [];
        foreach ($rmbRows as $r) {
            $rmbAmt += (float) $r['amount'];
            if (empty($r['payroll_run_id'])) {
                $newIds[] = (int) $r['id'];
            }
        }
        if ($attachNewReimbursements && $newIds !== []) {
            $this->db->table('pay_reimbursements')
                ->whereIn('id', $newIds)
                ->update(['payroll_run_id' => $runId, 'updated_at' => date('Y-m-d H:i:s')]);
        }

        $item                   = $this->calculateItemForEmployee(
            $peg,
            $month,
            $year,
            $salaryRows,
            $stat,
            $otMins,
            $rmbAmt,
            $penaltyRate,
            $adjustments,
            $alphaMode,
            $alphaPenaltyPerDay
        );
        $item['payroll_run_id'] = $runId;
        $item['created_at']     = date('Y-m-d H:i:s');

        return $item;
    }
}
