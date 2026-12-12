<?php

namespace Modules\Payroll\Controllers\Pegawai;

use App\Controllers\BaseController;
use App\Core\AuditService;
use App\Core\CodeGeneratorService;

class SelfPayroll extends BaseController
{
    public function payslips()
    {
        $db        = \Config\Database::connect();
        $pegawaiId = (int) session()->get('id_pegawai');

        $slips = $db->table('pay_run_items pri')
            ->select('pri.*, pr.run_code, pr.period_month, pr.period_year, pr.status as run_status')
            ->join('pay_runs pr', 'pr.id = pri.payroll_run_id')
            ->where('pri.id_pegawai', $pegawaiId)
            ->whereIn('pr.status', ['locked', 'paid'])
            ->orderBy('pr.period_year', 'DESC')
            ->orderBy('pr.period_month', 'DESC')
            ->get()
            ->getResultArray();

        return view('Modules\Payroll\Views\pegawai\payslips', [
            'title'    => 'Slip Gaji Saya',
            'subtitle' => 'Arsip slip gaji resmi yang telah dikunci atau dibayarkan.',
            'slips'    => $slips,
        ]);
    }

    public function payslipDetail($itemId)
    {
        $db        = \Config\Database::connect();
        $pegawaiId = (int) session()->get('id_pegawai');

        $item = $db->table('pay_run_items pri')
            ->select('pri.*, pr.run_code, pr.period_month, pr.period_year, pr.status as run_status, p.nip, p.nama, p.jabatan, p.bank_name, p.bank_account_no, p.bank_account_name, lp.nama_lokasi')
            ->join('pay_runs pr', 'pr.id = pri.payroll_run_id')
            ->join('mst_pegawai p', 'p.id = pri.id_pegawai')
            ->join('mst_lokasi_presensi lp', 'lp.id = p.lokasi_presensi', 'left')
            ->where('pri.id', (int) $itemId)
            ->where('pri.id_pegawai', $pegawaiId)
            ->get()
            ->getRowArray();

        if (! $item) {
            return redirect()->to(base_url('my/payslips'))->with('error', 'Slip gaji tidak ditemukan.');
        }

        return view('Modules\Payroll\Views\payslip', [
            'title'     => 'Slip Gaji — ' . $item['run_code'],
            'item'      => $item,
            'company'   => erp_company(),
            'breakdown' => json_decode((string) $item['breakdown_json'], true) ?: [],
            'backUrl'   => base_url('my/payslips'),
        ]);
    }

    public function reimbursements()
    {
        $db        = \Config\Database::connect();
        $pegawaiId = (int) session()->get('id_pegawai');

        $rows = $db->table('pay_reimbursements')
            ->where('id_pegawai', $pegawaiId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        return view('Modules\Payroll\Views\pegawai\reimbursements', [
            'title'    => 'Reimbursement Saya',
            'subtitle' => 'Ajukan klaim pengeluaran kerja beserta bukti struk.',
            'rows'     => $rows,
        ]);
    }

    public function saveReimbursement()
    {
        $db        = \Config\Database::connect();
        $pegawaiId = (int) session()->get('id_pegawai');
        $date      = $this->request->getPost('claim_date') ?: date('Y-m-d');
        $code      = CodeGeneratorService::nextCode('pay_reimbursements', 'claim_number', 'RMB/' . date('Ym', strtotime($date)) . '/', 4, $db);

        $file     = $this->request->getFile('receipt_file');
        $fileName = '';
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $dir = FCPATH . 'uploads/reimbursements';
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $fileName = $file->getRandomName();
            $file->move($dir, $fileName);
        }

        $db->table('pay_reimbursements')->insert([
            'claim_number' => $code,
            'id_pegawai'   => $pegawaiId,
            'category'     => trim((string) $this->request->getPost('category')),
            'claim_date'   => $date,
            'amount'       => (float) $this->request->getPost('amount'),
            'description'  => trim((string) $this->request->getPost('description')),
            'receipt_file' => $fileName,
            'status'       => 'pending',
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        AuditService::log('create', 'pay_reimbursements', $db->insertID(), "Klaim reimbursement mandiri {$code}");

        return redirect()->to(base_url('my/reimbursements'))->with('success', 'Pengajuan reimbursement berhasil dikirim.');
    }
}
