<?php

namespace Modules\Payroll\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;
use Modules\Payroll\Services\PayrollCalculatorService;

class Payroll extends BaseController
{
    public function index()
    {
        $db   = \Config\Database::connect();
        $runs = $db->table('pay_runs pr')
            ->select('pr.*, b.name as branch_name')
            ->join('org_branches b', 'b.id = pr.branch_id', 'left')
            ->orderBy('pr.id', 'DESC')
            ->get()
            ->getResultArray();

        $components = $db->table('pay_components')
            ->orderBy('is_basic', 'DESC')
            ->orderBy('type', 'ASC')
            ->orderBy('code', 'ASC')
            ->get()
            ->getResultArray();

        $pegawaiSalaries = $db->table('mst_pegawai p')
            ->select('p.id, p.nip, p.nama, p.jabatan, p.bank_name, p.bank_account_no, p.bank_account_name')
            ->orderBy('p.nama', 'ASC')
            ->get()
            ->getResultArray();

        $salRows = $db->table('pay_employee_salaries es')
            ->select('es.*, pc.code, pc.name, pc.type, pc.is_basic')
            ->join('pay_components pc', 'pc.id = es.component_id')
            ->orderBy('pc.is_basic', 'DESC')
            ->orderBy('pc.type', 'ASC')
            ->orderBy('pc.code', 'ASC')
            ->get()
            ->getResultArray();

        $salByEmp = [];
        foreach ($salRows as $sr) {
            $salByEmp[(int) $sr['id_pegawai']][] = $sr;
        }

        $activeTab  = (string) ($this->request->getGet('tab') ?: 'runs');
        if (! in_array($activeTab, ['runs', 'salaries', 'components'], true)) {
            $activeTab = 'runs';
        }

        $editEmpId  = (int) $this->request->getGet('edit_emp');
        $editEmp    = null;
        if ($editEmpId > 0) {
            foreach ($pegawaiSalaries as $ps) {
                if ((int) $ps['id'] === $editEmpId) {
                    $editEmp   = $ps;
                    $activeTab = 'salaries';
                    break;
                }
            }
        }

        $editCompId = (int) $this->request->getGet('edit_comp');
        $editComp   = null;
        if ($editCompId > 0) {
            foreach ($components as $cp) {
                if ((int) $cp['id'] === $editCompId) {
                    $editComp  = $cp;
                    $activeTab = 'components';
                    break;
                }
            }
        }

        $calc          = new PayrollCalculatorService($db);
        $alphaSettings = $calc->defaultAlphaSettings();

        return view('Modules\Payroll\Views\admin\index', [
            'title'            => 'Payroll & Penggajian',
            'subtitle'         => 'Kelola komponen gaji, struktur upah per pegawai, draf payroll bulanan, dan potongan Alpha/telat.',
            'runs'             => $runs,
            'components'       => $components,
            'pegawaiSalaries'  => $pegawaiSalaries,
            'salByEmp'         => $salByEmp,
            'branches'         => erp_branches(),
            'activeTab'        => $activeTab,
            'editEmp'          => $editEmp,
            'editComp'         => $editComp,
            'latePenaltyRate'  => $calc->defaultPenaltyPerDay(),
            'alphaMode'        => $alphaSettings['mode'],
            'alphaPenaltyRate' => $alphaSettings['penalty'],
        ]);
    }

    public function generate()
    {
        $month     = (int) ($this->request->getPost('period_month') ?: date('m'));
        $year      = (int) ($this->request->getPost('period_year') ?: date('Y'));
        $branchId  = $this->request->getPost('branch_id') ? (int) $this->request->getPost('branch_id') : null;
        $notes     = trim((string) $this->request->getPost('notes'));
        $penRaw    = $this->request->getPost('late_penalty_per_day');
        $penalty   = ($penRaw !== null && $penRaw !== '') ? (float) $penRaw : null;
        $alphaMode = $this->request->getPost('alpha_mode') ? (string) $this->request->getPost('alpha_mode') : null;
        $aPenRaw   = $this->request->getPost('alpha_penalty_per_day');
        $aPenalty  = ($aPenRaw !== null && $aPenRaw !== '') ? (float) $aPenRaw : null;

        $calc  = new PayrollCalculatorService();
        $runId = $calc->generateRun($month, $year, $branchId, session()->get('user_id'), $notes, $penalty, $alphaMode, $aPenalty);

        AuditService::log('create', 'pay_runs', $runId, "Generate payroll run periode {$month}/{$year}");

        return redirect()->to(base_url('admin/payroll/show/' . $runId))
            ->with('success', 'Draft Payroll Run berhasil dibuat. Anda masih dapat mengedit penyesuaian atau menghitung ulang sebelum dikunci.');
    }

    public function show($id)
    {
        $db  = \Config\Database::connect();
        $run = $db->table('pay_runs pr')
            ->select('pr.*, b.name as branch_name')
            ->join('org_branches b', 'b.id = pr.branch_id', 'left')
            ->where('pr.id', (int) $id)
            ->get()
            ->getRowArray();

        if (! $run) {
            return redirect()->to(base_url('admin/payroll'))->with('error', 'Payroll run tidak ditemukan.');
        }

        $items = $db->table('pay_run_items pri')
            ->select('pri.*, p.nip, p.nama, p.jabatan, p.bank_name, p.bank_account_no')
            ->join('mst_pegawai p', 'p.id = pri.id_pegawai')
            ->where('pri.payroll_run_id', (int) $id)
            ->orderBy('p.nama', 'ASC')
            ->get()
            ->getResultArray();

        return view('Modules\Payroll\Views\admin\show', [
            'title'       => 'Payroll Run ' . $run['run_code'],
            'breadcrumbs' => [
                ['label' => 'Payroll', 'url' => base_url('admin/payroll')],
                ['label' => $run['run_code']],
            ],
            'run'         => $run,
            'items'       => $items,
        ]);
    }

    public function recalculate($id)
    {
        $db  = \Config\Database::connect();
        $run = $db->table('pay_runs')->where('id', (int) $id)->get()->getRowArray();
        if (! $run) {
            return redirect()->to(base_url('admin/payroll'))->with('error', 'Payroll run tidak ditemukan.');
        }
        if ($run['status'] !== 'draft') {
            return redirect()->to(base_url('admin/payroll/show/' . $id))
                ->with('error', 'Hanya payroll berstatus Draft yang dapat dihitung ulang.');
        }

        $penRaw    = $this->request->getPost('late_penalty_per_day');
        $penalty   = ($penRaw !== null && $penRaw !== '') ? (float) $penRaw : null;
        $alphaMode = $this->request->getPost('alpha_mode') ? (string) $this->request->getPost('alpha_mode') : null;
        $aPenRaw   = $this->request->getPost('alpha_penalty_per_day');
        $aPenalty  = ($aPenRaw !== null && $aPenRaw !== '') ? (float) $aPenRaw : null;

        $calc = new PayrollCalculatorService($db);
        $calc->recalculateRun((int) $id, $penalty, $alphaMode, $aPenalty);

        AuditService::log('update', 'pay_runs', (int) $id, 'Hitung ulang draft payroll ' . $run['run_code']);

        return redirect()->to(base_url('admin/payroll/show/' . $id))
            ->with('success', 'Draft Payroll berhasil dihitung ulang mengikuti struktur gaji, presensi, lembur, dan reimbursement terbaru.');
    }

    public function saveRunItem($itemId)
    {
        $db   = \Config\Database::connect();
        $item = $db->table('pay_run_items')->where('id', (int) $itemId)->get()->getRowArray();
        if (! $item) {
            return redirect()->to(base_url('admin/payroll'))->with('error', 'Item payroll tidak ditemukan.');
        }

        $run = $db->table('pay_runs')->where('id', (int) $item['payroll_run_id'])->get()->getRowArray();
        if (! $run || $run['status'] !== 'draft') {
            return redirect()->to(base_url('admin/payroll/show/' . ($item['payroll_run_id'] ?? '')))
                ->with('error', 'Nominal hanya dapat diedit saat status payroll masih Draft.');
        }

        $breakdown   = json_decode((string) ($item['breakdown_json'] ?? '{}'), true) ?: [];
        $penaltyRate = isset($breakdown['late_penalty_rate'])
            ? (float) $breakdown['late_penalty_rate']
            : (float) ($run['late_penalty_per_day'] ?? PayrollCalculatorService::LATE_PENALTY_PER_DAY);

        // Extract existing fixed deductions excluding old late deduction & old manual adjustment deduction
        $components  = is_array($breakdown['components'] ?? null) ? $breakdown['components'] : [];
        $fixedDeduct = 0.0;
        foreach ($components as $comp) {
            if (($comp['type'] ?? '') === 'deduction') {
                $fixedDeduct += (float) ($comp['amount'] ?? 0);
            }
        }

        $lateCount      = max(0, (int) ($this->request->getPost('late_count') ?? $item['late_count']));
        $lateDeduction  = $lateCount * $penaltyRate;
        $alphaDays      = max(0, (int) ($this->request->getPost('alpha_days') ?? ($item['alpha_days'] ?? 0)));
        $workingDays    = (int) ($item['working_days'] ?? ($breakdown['working_days'] ?? 0));
        $alphaMode      = (string) ($run['alpha_mode'] ?? ($breakdown['alpha_mode'] ?? 'prorate'));
        $alphaRate      = (float) ($run['alpha_penalty_per_day'] ?? ($breakdown['alpha_penalty_rate'] ?? 0));
        $alphaDeduction = PayrollCalculatorService::computeAlphaDeduction((float) $item['base_salary'], $workingDays, $alphaDays, $alphaMode, $alphaRate);

        $adjEarn  = max(0.0, (float) $this->request->getPost('adjustment_earning'));
        $adjDed   = max(0.0, (float) $this->request->getPost('adjustment_deduction'));
        $adjNotes = trim((string) $this->request->getPost('adjustment_notes'));

        $totalDeduct = $fixedDeduct + $lateDeduction + $alphaDeduction + $adjDed;
        $gross       = (float) $item['base_salary']
            + (float) $item['allowances']
            + (float) $item['overtime_pay']
            + (float) $item['reimbursement_pay']
            + $adjEarn;
        $netPay = max(0.0, $gross - $totalDeduct);

        $breakdown['late_penalty_rate']    = $penaltyRate;
        $breakdown['late_deduction']       = $lateDeduction;
        $breakdown['alpha_days']           = $alphaDays;
        $breakdown['alpha_mode']           = $alphaMode;
        $breakdown['alpha_penalty_rate']   = $alphaRate;
        $breakdown['alpha_deduction']      = $alphaDeduction;
        $breakdown['adjustment_earning']   = $adjEarn;
        $breakdown['adjustment_deduction'] = $adjDed;
        $breakdown['adjustment_notes']     = $adjNotes;

        $db->table('pay_run_items')->where('id', (int) $itemId)->update([
            'late_count'           => $lateCount,
            'alpha_days'           => $alphaDays,
            'alpha_deduction'      => $alphaDeduction,
            'adjustment_earning'   => $adjEarn,
            'adjustment_deduction' => $adjDed,
            'adjustment_notes'     => $adjNotes !== '' ? $adjNotes : null,
            'deductions'           => $totalDeduct,
            'net_pay'              => $netPay,
            'breakdown_json'       => json_encode($breakdown, JSON_UNESCAPED_UNICODE),
        ]);

        (new PayrollCalculatorService($db))->recalculateRunTotals((int) $run['id']);
        AuditService::log('update', 'pay_run_items', (int) $itemId, 'Koreksi / penyesuaian draft gaji item #' . $itemId);

        return redirect()->to(base_url('admin/payroll/show/' . $run['id']))
            ->with('success', 'Penyesuaian item gaji berhasil disimpan.');
    }

    public function deleteRun($id)
    {
        $db  = \Config\Database::connect();
        $run = $db->table('pay_runs')->where('id', (int) $id)->get()->getRowArray();
        if (! $run) {
            return redirect()->to(base_url('admin/payroll'))->with('error', 'Payroll run tidak ditemukan.');
        }
        if ($run['status'] !== 'draft') {
            return redirect()->to(base_url('admin/payroll/show/' . $id))
                ->with('error', 'Payroll yang sudah dikunci atau dibayarkan tidak boleh dihapus.');
        }

        // Release any reimbursements attached to this draft run back to approved pool
        $db->table('pay_reimbursements')
            ->where('payroll_run_id', (int) $id)
            ->update(['payroll_run_id' => null, 'updated_at' => date('Y-m-d H:i:s')]);
        $db->table('pay_runs')->where('id', (int) $id)->delete();

        AuditService::log('delete', 'pay_runs', (int) $id, 'Hapus draft payroll run ' . $run['run_code']);

        return redirect()->to(base_url('admin/payroll?tab=runs'))
            ->with('success', 'Draft Payroll Run ' . $run['run_code'] . ' berhasil dihapus.');
    }

    public function updateStatus($id, $target)
    {
        $db  = \Config\Database::connect();
        $run = $db->table('pay_runs')->where('id', (int) $id)->get()->getRowArray();
        if (! $run) {
            return redirect()->to(base_url('admin/payroll'))->with('error', 'Payroll run tidak ditemukan.');
        }

        if ($target === 'locked' && $run['status'] === 'draft') {
            $db->table('pay_runs')->where('id', (int) $id)->update([
                'status'     => 'locked',
                'locked_at'  => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            AuditService::log('lock', 'pay_runs', $id, 'Kunci payroll run ' . $run['run_code']);
        } elseif ($target === 'paid' && in_array($run['status'], ['draft', 'locked'], true)) {
            $db->table('pay_runs')->where('id', (int) $id)->update([
                'status'     => 'paid',
                'locked_at'  => $run['locked_at'] ?: date('Y-m-d H:i:s'),
                'paid_at'    => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $db->table('pay_reimbursements')->where('payroll_run_id', (int) $id)->update([
                'status'     => 'paid',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            if ($db->tableExists('fin_journals') && class_exists('\Modules\Finance\Services\JournalService') && (float) $run['total_net'] > 0) {
                $expAcc  = $db->table('fin_accounts')->where('code', '5101')->get()->getRowArray();
                $cashAcc = $db->table('fin_accounts')->where('code', '1101')->get()->getRowArray();
                if ($expAcc && $cashAcc) {
                    \Modules\Finance\Services\JournalService::post(
                        date('Y-m-d'),
                        'Pembayaran Payroll ' . $run['run_code'],
                        'payroll',
                        (int) $id,
                        [
                            ['account_id' => $expAcc['id'], 'debit' => (float) $run['total_net'], 'credit' => 0, 'memo' => 'Beban Gaji ' . $run['run_code']],
                            ['account_id' => $cashAcc['id'], 'debit' => 0, 'credit' => (float) $run['total_net'], 'memo' => 'Pembayaran Gaji ' . $run['run_code']],
                        ],
                        $db
                    );
                }
            }

            AuditService::log('approve', 'pay_runs', $id, 'Tandai dibayar payroll run ' . $run['run_code']);
        }

        return redirect()->to(base_url('admin/payroll/show/' . $id))->with('success', 'Status Payroll Run diperbarui.');
    }

    public function exportCsv($id)
    {
        $db    = \Config\Database::connect();
        $run   = $db->table('pay_runs')->where('id', (int) $id)->get()->getRowArray();
        $items = $db->table('pay_run_items pri')
            ->select('pri.*, p.nip, p.nama, p.jabatan, p.bank_name, p.bank_account_no, p.bank_account_name')
            ->join('mst_pegawai p', 'p.id = pri.id_pegawai')
            ->where('pri.payroll_run_id', (int) $id)
            ->orderBy('p.nama', 'ASC')
            ->get()
            ->getResultArray();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="payroll_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $run['run_code'] ?? (string) $id) . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, [
            'NIP', 'Nama', 'Jabatan', 'Bank', 'No. Rekening', 'Pemilik Rekening',
            'Hari Kerja', 'Hadir', 'Telat', 'Alpha', 'Pot. Alpha',
            'Gaji Pokok', 'Tunjangan', 'Lembur', 'Reimburse', 'Tambahan Lain', 'Total Potongan', 'Take Home Pay', 'Catatan',
        ]);
        foreach ($items as $it) {
            fputcsv($out, [
                $it['nip'],
                $it['nama'],
                $it['jabatan'],
                $it['bank_name'] ?? '',
                $it['bank_account_no'] ?? '',
                $it['bank_account_name'] ?? '',
                $it['working_days'] ?? 0,
                $it['attendance_days'] ?? 0,
                $it['late_count'] ?? 0,
                $it['alpha_days'] ?? 0,
                $it['alpha_deduction'] ?? 0,
                $it['base_salary'],
                $it['allowances'],
                $it['overtime_pay'],
                $it['reimbursement_pay'],
                $it['adjustment_earning'] ?? 0,
                $it['deductions'],
                $it['net_pay'],
                $it['adjustment_notes'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }

    public function payslip($itemId)
    {
        $db   = \Config\Database::connect();
        $item = $db->table('pay_run_items pri')
            ->select('pri.*, pr.run_code, pr.period_month, pr.period_year, pr.status as run_status, p.nip, p.nama, p.jabatan, p.bank_name, p.bank_account_no, p.bank_account_name, lp.nama_lokasi')
            ->join('pay_runs pr', 'pr.id = pri.payroll_run_id')
            ->join('mst_pegawai p', 'p.id = pri.id_pegawai')
            ->join('mst_lokasi_presensi lp', 'lp.id = p.lokasi_presensi', 'left')
            ->where('pri.id', (int) $itemId)
            ->get()
            ->getRowArray();

        if (! $item) {
            return redirect()->to(base_url('admin/payroll'))->with('error', 'Slip gaji tidak ditemukan.');
        }

        return view('Modules\Payroll\Views\payslip', [
            'title'     => 'Slip Gaji — ' . $item['nama'],
            'item'      => $item,
            'company'   => erp_company(),
            'breakdown' => json_decode((string) $item['breakdown_json'], true) ?: [],
            'backUrl'   => base_url('admin/payroll/show/' . $item['payroll_run_id']),
        ]);
    }

    public function saveComponent($id = null)
    {
        $db   = \Config\Database::connect();
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));
        if ($code === '' || $name === '') {
            return redirect()->to(base_url('admin/payroll?tab=components'))->with('error', 'Kode dan nama komponen wajib diisi.');
        }

        $type    = $this->request->getPost('type') === 'deduction' ? 'deduction' : 'earning';
        $amt     = max(0.0, (float) $this->request->getPost('default_amount'));
        $isBasic = ($code === 'BASIC' || ($type === 'earning' && $this->request->getPost('is_basic'))) ? 1 : 0;
        $active  = $this->request->getPost('is_active') === '0' ? 0 : 1;

        $existing = $id ? $db->table('pay_components')->where('id', (int) $id)->get()->getRowArray() : null;
        $dupQuery = $db->table('pay_components')->where('code', $code);
        if ($existing) {
            $dupQuery->where('id !=', (int) $existing['id']);
        }
        if ($dupQuery->get()->getRowArray()) {
            return redirect()->to(base_url('admin/payroll?tab=components'))->with('error', "Kode komponen {$code} sudah dipakai.");
        }

        $data = [
            'code'           => $code,
            'name'           => $name,
            'type'           => $type,
            'default_amount' => $amt,
            'is_basic'       => $isBasic,
            'is_active'      => $active,
        ];

        if ($existing) {
            $db->table('pay_components')->where('id', (int) $existing['id'])->update($data);
            $compId = (int) $existing['id'];
            AuditService::log('update', 'pay_components', $compId, "Perbarui komponen gaji: {$code} ({$name})");
            $msg = "Komponen gaji {$code} berhasil diperbarui.";
        } else {
            $data['is_taxable'] = 1;
            $data['created_at'] = date('Y-m-d H:i:s');
            $db->table('pay_components')->insert($data);
            $compId = (int) $db->insertID();
            AuditService::log('create', 'pay_components', $compId, "Tambah komponen gaji: {$code} ({$name})");
            $msg = "Komponen gaji {$code} berhasil ditambahkan.";
        }

        return redirect()->to(base_url('admin/payroll?tab=components'))->with('success', $msg);
    }

    public function deleteComponent($id)
    {
        $db   = \Config\Database::connect();
        $comp = $db->table('pay_components')->where('id', (int) $id)->get()->getRowArray();
        if (! $comp) {
            return redirect()->to(base_url('admin/payroll?tab=components'))->with('error', 'Komponen tidak ditemukan.');
        }

        if (strtoupper((string) $comp['code']) === 'BASIC') {
            return redirect()->to(base_url('admin/payroll?tab=components'))
                ->with('error', 'Komponen BASIC (Gaji Pokok) tidak boleh dihapus karena menjadi dasar perhitungan lembur.');
        }

        $db->table('pay_employee_salaries')->where('component_id', (int) $id)->delete();
        $db->table('pay_components')->where('id', (int) $id)->delete();

        AuditService::log('delete', 'pay_components', (int) $id, 'Hapus komponen gaji: ' . $comp['code']);

        return redirect()->to(base_url('admin/payroll?tab=components'))
            ->with('success', 'Komponen ' . $comp['code'] . ' berhasil dihapus.');
    }

    public function saveSalary()
    {
        $db        = \Config\Database::connect();
        $pegawaiId = (int) $this->request->getPost('id_pegawai');
        if ($pegawaiId <= 0) {
            return redirect()->to(base_url('admin/payroll?tab=salaries'))->with('error', 'Pilih pegawai terlebih dahulu.');
        }

        $now     = date('Y-m-d H:i:s');
        $amounts = $this->request->getPost('amounts');

        if (is_array($amounts)) {
            foreach ($amounts as $compIdRaw => $valRaw) {
                $compId = (int) $compIdRaw;
                if ($compId <= 0) {
                    continue;
                }
                $trimmed = trim((string) $valRaw);
                $existing = $db->table('pay_employee_salaries')
                    ->where('id_pegawai', $pegawaiId)
                    ->where('component_id', $compId)
                    ->get()
                    ->getRowArray();

                if ($trimmed === '') {
                    if ($existing) {
                        $db->table('pay_employee_salaries')->where('id', $existing['id'])->delete();
                    }
                    continue;
                }

                $amount = max(0.0, (float) $trimmed);
                if ($existing) {
                    $db->table('pay_employee_salaries')->where('id', $existing['id'])->update([
                        'amount'     => $amount,
                        'updated_at' => $now,
                    ]);
                } else {
                    $db->table('pay_employee_salaries')->insert([
                        'id_pegawai'   => $pegawaiId,
                        'component_id' => $compId,
                        'amount'       => $amount,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]);
                }
            }
        } else {
            // Legacy single-component submission compatibility
            $componentId = (int) $this->request->getPost('component_id');
            $amount      = max(0.0, (float) $this->request->getPost('amount'));
            if ($componentId > 0) {
                $existing = $db->table('pay_employee_salaries')
                    ->where('id_pegawai', $pegawaiId)
                    ->where('component_id', $componentId)
                    ->get()
                    ->getRowArray();

                if ($existing) {
                    $db->table('pay_employee_salaries')->where('id', $existing['id'])->update([
                        'amount'     => $amount,
                        'updated_at' => $now,
                    ]);
                } else {
                    $db->table('pay_employee_salaries')->insert([
                        'id_pegawai'   => $pegawaiId,
                        'component_id' => $componentId,
                        'amount'       => $amount,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]);
                }
            }
        }

        // Update optional employee bank transfer fields if posted
        if ($this->request->getPost('bank_name') !== null || $this->request->getPost('bank_account_no') !== null) {
            $db->table('mst_pegawai')->where('id', $pegawaiId)->update([
                'bank_name'         => trim((string) $this->request->getPost('bank_name')) ?: null,
                'bank_account_no'   => trim((string) $this->request->getPost('bank_account_no')) ?: null,
                'bank_account_name' => trim((string) $this->request->getPost('bank_account_name')) ?: null,
            ]);
        }

        AuditService::log('update', 'pay_employee_salaries', $pegawaiId, "Perbarui struktur gaji pegawai #{$pegawaiId}");

        $redirectTo = (string) $this->request->getPost('redirect_to');
        if ($redirectTo === 'pegawai_detail') {
            return redirect()->to(base_url('admin/data_pegawai/detail/' . $pegawaiId . '?tab=gaji'))
                ->with('success', 'Struktur gaji & rekening transfer pegawai berhasil disimpan.');
        }

        return redirect()->to(base_url('admin/payroll?tab=salaries&edit_emp=' . $pegawaiId))
            ->with('success', 'Struktur gaji pegawai berhasil disimpan.');
    }

    public function deleteSalary($salaryId)
    {
        $db  = \Config\Database::connect();
        $row = $db->table('pay_employee_salaries')->where('id', (int) $salaryId)->get()->getRowArray();
        if (! $row) {
            return redirect()->to(base_url('admin/payroll?tab=salaries'))->with('error', 'Data komponen gaji pegawai tidak ditemukan.');
        }

        $empId = (int) $row['id_pegawai'];
        $db->table('pay_employee_salaries')->where('id', (int) $salaryId)->delete();
        AuditService::log('delete', 'pay_employee_salaries', (int) $salaryId, "Hapus komponen gaji pegawai #{$empId}");

        $back = (string) $this->request->getPost('redirect_to');
        if ($back === 'pegawai_detail') {
            return redirect()->to(base_url('admin/data_pegawai/detail/' . $empId . '?tab=gaji'))
                ->with('success', 'Komponen gaji dihapus dari pegawai.');
        }

        return redirect()->to(base_url('admin/payroll?tab=salaries&edit_emp=' . $empId))
            ->with('success', 'Komponen gaji berhasil dihapus.');
    }

    public function saveSettings()
    {
        $db        = \Config\Database::connect();
        $penalty   = max(0.0, (float) $this->request->getPost('payroll_late_penalty'));
        $alphaMode = in_array($this->request->getPost('payroll_alpha_mode'), ['prorate', 'fixed', 'none'], true)
            ? (string) $this->request->getPost('payroll_alpha_mode')
            : 'prorate';
        $alphaPen  = max(0.0, (float) $this->request->getPost('payroll_alpha_penalty'));

        $comp = $db->table('org_companies')->orderBy('id', 'ASC')->get()->getRowArray();
        if ($comp) {
            $db->table('org_companies')->where('id', $comp['id'])->update([
                'payroll_late_penalty'  => $penalty,
                'payroll_alpha_mode'    => $alphaMode,
                'payroll_alpha_penalty' => $alphaPen,
                'updated_at'            => date('Y-m-d H:i:s'),
            ]);
        }

        AuditService::log('update', 'org_companies', (int) ($comp['id'] ?? 1), "Perbarui tarif denda payroll: telat={$penalty}, alpha={$alphaMode}/{$alphaPen}");

        return redirect()->to(base_url('admin/payroll?tab=components'))
            ->with('success', 'Pengaturan tarif denda keterlambatan & potongan Alpha berhasil diperbarui.');
    }
}
