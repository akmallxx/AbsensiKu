<?php

namespace Modules\Jabatan\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;
use Modules\Jabatan\Models\JabatanModel;

class Jabatan extends BaseController
{
    public function index()
    {
        $db           = \Config\Database::connect();
        $jabatanModel = new JabatanModel();
        $q            = trim((string) $this->request->getGet('q'));

        if ($q !== '') {
            $jabatanModel->like('jabatan', $q);
        }

        $departments = $db->tableExists('org_departments')
            ? $db->table('org_departments d')
                ->select('d.*, b.name as branch_name, p.nama as head_name')
                ->join('org_branches b', 'b.id = d.branch_id', 'left')
                ->join('mst_pegawai p', 'p.id = d.head_pegawai_id', 'left')
                ->orderBy('d.name', 'ASC')
                ->get()
                ->getResultArray()
            : [];

        return view('Modules\Jabatan\Views\admin\jabatan', [
            'title'       => 'Departemen & Jabatan',
            'subtitle'    => 'Struktur jabatan fungsional dan unit departemen perusahaan.',
            'jabatan'     => $jabatanModel->orderBy('jabatan', 'ASC')->findAll(),
            'departments' => $departments,
            'hasDept'     => $db->tableExists('org_departments'),
            'q'           => $q,
        ]);
    }

    public function form($id = null)
    {
        $jabatanModel = new JabatanModel();
        return view('Modules\Jabatan\Views\admin\form', [
            'title'       => $id ? 'Edit Jabatan' : 'Tambah Jabatan',
            'breadcrumbs' => [
                ['label' => 'Departemen & Jabatan', 'url' => base_url('admin/jabatan')],
                ['label' => $id ? 'Edit' : 'Tambah'],
            ],
            'jabatan'     => $id ? $jabatanModel->find($id) : null,
        ]);
    }

    public function save($id = null)
    {
        $jabatanModel = new JabatanModel();
        $name         = trim((string) $this->request->getPost('jabatan'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Nama jabatan wajib diisi.');
        }

        $saveData = ['jabatan' => $name];
        if ($id) {
            $saveData['id'] = (int) $id;
        }
        $jabatanModel->save($saveData);

        AuditService::log($id ? 'update' : 'create', 'mst_jabatan', $id ?: $jabatanModel->getInsertID(), 'Simpan jabatan: ' . $name);

        return redirect()->to(base_url('admin/jabatan'))->with('success', 'Data jabatan berhasil disimpan.');
    }

    public function delete($id)
    {
        $jabatanModel = new JabatanModel();
        $jabatan      = $jabatanModel->find($id);
        if ($jabatan) {
            $jabatanModel->delete($id);
            AuditService::log('delete', 'mst_jabatan', $id, 'Hapus jabatan: ' . $jabatan['jabatan'], $jabatan, null);
            return redirect()->to(base_url('admin/jabatan'))->with('success', 'Data jabatan berhasil dihapus.');
        }

        return redirect()->to(base_url('admin/jabatan'))->with('error', 'Data jabatan tidak ditemukan.');
    }
}
