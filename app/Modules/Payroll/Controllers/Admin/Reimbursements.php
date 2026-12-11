<?php

namespace Modules\Payroll\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;
use App\Core\CodeGeneratorService;
use Modules\Pegawai\Models\PegawaiModel;

class Reimbursements extends BaseController
{
    public function index()
    {
        $db   = \Config\Database::connect();
        $rows = $db->table('pay_reimbursements r')
            ->select('r.*, p.nama as nama_pegawai, p.nip')
            ->join('mst_pegawai p', 'p.id = r.id_pegawai')
            ->orderBy('r.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('Modules\Payroll\Views\admin\reimbursements', [
            'title'       => 'Reimbursement & Klaim Biaya',
            'subtitle'    => 'Persetujuan klaim biaya operasional pegawai untuk pencairan via payroll atau kas.',
            'rows'        => $rows,
            'pegawaiList' => (new PegawaiModel())->orderBy('nama', 'ASC')->findAll(),
        ]);
    }

    public function save()
    {
        $db   = \Config\Database::connect();
        $date = $this->request->getPost('claim_date') ?: date('Y-m-d');
        $code = CodeGeneratorService::nextCode('pay_reimbursements', 'claim_number', 'RMB/' . date('Ym', strtotime($date)) . '/', 4, $db);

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
            'id_pegawai'   => (int) $this->request->getPost('id_pegawai'),
            'category'     => trim((string) $this->request->getPost('category')),
            'claim_date'   => $date,
            'amount'       => (float) $this->request->getPost('amount'),
            'description'  => trim((string) $this->request->getPost('description')),
            'receipt_file' => $fileName,
            'status'       => 'pending',
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        AuditService::log('create', 'pay_reimbursements', $db->insertID(), "Buat klaim reimbursement {$code}");

        return redirect()->to(base_url('admin/reimbursements'))->with('success', 'Klaim reimbursement berhasil dicatat.');
    }

    public function updateStatus($id, $status)
    {
        $db     = \Config\Database::connect();
        $target = in_array($status, ['approved', 'rejected', 'paid'], true) ? $status : 'rejected';
        $db->table('pay_reimbursements')->where('id', (int) $id)->update([
            'status'      => $target,
            'approved_by' => session()->get('user_id'),
            'approved_at' => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        AuditService::log($target === 'rejected' ? 'reject' : 'approve', 'pay_reimbursements', $id, "Reimbursement #{$id} diubah ke {$target}");

        return redirect()->to(base_url('admin/reimbursements'))->with('success', 'Status reimbursement diperbarui.');
    }
}
