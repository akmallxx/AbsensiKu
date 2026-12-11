<?php

namespace Modules\Payroll\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;
use Modules\Pegawai\Models\PegawaiModel;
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

        $components = $db->table('pay_components')->orderBy('type', 'ASC')->orderBy('code', 'ASC')->get()->getResultArray();

        $pegawaiSalaries = $db->table('mst_pegawai p')
            ->select('p.id, p.nip, p.nama, p.jabatan')
            ->orderBy('p.nama', 'ASC')
            ->get()
            ->getResultArray();

        $salRows = $db->table('pay_employee_salaries es')
            ->select('es.*, pc.code, pc.name, pc.type')
            ->join('pay_components pc', 'pc.id = es.component_id')
            ->get()
            ->getResultArray();

        $salByEmp = [];
        foreach ($salRows as $sr) {
            $salByEmp[(int) $sr['id_pegawai']][] = $sr;
        }

        return view('Modules\Payroll\Views\admin\index', [
            'title'           => 'Payroll & Penggajian',
            'subtitle'        => 'Kelola komponen gaji, struktur upah pegawai, dan proses payroll bulanan.',
            'runs'            => $runs,
            'components'      => $components,
            'pegawaiSalaries' => $pegawaiSalaries,
            'salByEmp'        => $salByEmp,
            'branches'        => erp_branches(),
        ]);
    }

    public function generate()
    {
        $month    = (int) ($this->request->getPost('period_month') ?: date('m'));
        $year     = (int) ($this->request->getPost('period_year') ?: date('Y'));
        $branchId = $this->request->getPost('branch_id') ? (int) $this->request->getPost('branch_id') : null;
        $notes    = trim((string) $this->request->getPost('notes'));

        $calc  = new PayrollCalculatorService();
        $runId = $calc->generateRun($month, $year, $branchId, session()->get('user_id'), $notes);

        AuditService::log('create', 'pay_runs', $runId, "Generate payroll run periode {$month}/{$year}");

        return redirect()->to(base_url('admin/payroll/show/' . $runId))
            ->with('success', 'Draft Payroll Run berhasil dibuat.');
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
            ->select('pri.*, p.nip, p.nama, p.jabatan')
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

            // Auto-post Finance journal if fin_journals exists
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
            ->select('pri.*, p.nip, p.nama, p.jabatan')
            ->join('mst_pegawai p', 'p.id = pri.id_pegawai')
            ->where('pri.payroll_run_id', (int) $id)
            ->get()
            ->getResultArray();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="payroll_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $run['run_code'] ?? (string) $id) . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['NIP', 'Nama', 'Jabatan', 'Gaji Pokok', 'Tunjangan', 'Lembur', 'Reimburse', 'Potongan', 'Take Home Pay']);
        foreach ($items as $it) {
            fputcsv($out, [
                $it['nip'], $it['nama'], $it['jabatan'],
                $it['base_salary'], $it['allowances'], $it['overtime_pay'], $it['reimbursement_pay'], $it['deductions'], $it['net_pay'],
            ]);
        }
        fclose($out);
        exit;
    }

    public function payslip($itemId)
    {
        $db   = \Config\Database::connect();
        $item = $db->table('pay_run_items pri')
            ->select('pri.*, pr.run_code, pr.period_month, pr.period_year, pr.status as run_status, p.nip, p.nama, p.jabatan, lp.nama_lokasi')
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

    public function saveComponent()
    {
        $db   = \Config\Database::connect();
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));
        $type = $this->request->getPost('type') === 'deduction' ? 'deduction' : 'earning';
        $amt  = (float) $this->request->getPost('default_amount');

        $db->table('pay_components')->insert([
            'code'           => $code,
            'name'           => $name,
            'type'           => $type,
            'default_amount' => $amt,
            'is_taxable'     => 1,
            'is_active'      => 1,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        AuditService::log('create', 'pay_components', $db->insertID(), "Tambah komponen gaji: {$code} ({$name})");

        return redirect()->to(base_url('admin/payroll'))->with('success', 'Komponen gaji berhasil ditambahkan.');
    }

    public function saveSalary()
    {
        $db          = \Config\Database::connect();
        $pegawaiId   = (int) $this->request->getPost('id_pegawai');
        $componentId = (int) $this->request->getPost('component_id');
        $amount      = (float) $this->request->getPost('amount');

        $existing = $db->table('pay_employee_salaries')
            ->where('id_pegawai', $pegawaiId)
            ->where('component_id', $componentId)
            ->get()
            ->getRowArray();

        if ($existing) {
            $db->table('pay_employee_salaries')->where('id', $existing['id'])->update([
                'amount'     => $amount,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        } else {
            $db->table('pay_employee_salaries')->insert([
                'id_pegawai'   => $pegawaiId,
                'component_id' => $componentId,
                'amount'       => $amount,
                'created_at'   => date('Y-m-d H:i:s'),
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);
        }

        AuditService::log('update', 'pay_employee_salaries', $pegawaiId, "Atur gaji pegawai #{$pegawaiId} komponen #{$componentId}");

        return redirect()->to(base_url('admin/payroll'))->with('success', 'Komponen gaji pegawai berhasil disimpan.');
    }
}
