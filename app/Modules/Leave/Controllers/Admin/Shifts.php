<?php

namespace Modules\Leave\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;
use App\Core\CodeGeneratorService;
use Modules\Pegawai\Models\PegawaiModel;

class Shifts extends BaseController
{
    public function index()
    {
        $db     = \Config\Database::connect();
        $shifts = $db->table('hr_shifts s')
            ->select('s.*, b.name as branch_name')
            ->join('org_branches b', 'b.id = s.branch_id', 'left')
            ->orderBy('s.is_default', 'DESC')
            ->orderBy('s.name', 'ASC')
            ->get()
            ->getResultArray();

        $assignments = $db->table('hr_employee_shifts es')
            ->select('es.*, p.nama as nama_pegawai, p.nip, s.name as shift_name, s.start_time, s.end_time')
            ->join('mst_pegawai p', 'p.id = es.id_pegawai')
            ->join('hr_shifts s', 's.id = es.shift_id')
            ->orderBy('es.id', 'DESC')
            ->limit(30)
            ->get()
            ->getResultArray();

        return view('Modules\Leave\Views\shifts', [
            'title'       => 'Shift & Jadwal Kerja',
            'subtitle'    => 'Atur jam kerja per cabang dan penugasan shift pegawai.',
            'shifts'      => $shifts,
            'assignments' => $assignments,
            'pegawaiList' => (new PegawaiModel())->orderBy('nama', 'ASC')->findAll(),
        ]);
    }

    public function form($id = null)
    {
        $db    = \Config\Database::connect();
        $shift = $id ? $db->table('hr_shifts')->where('id', (int) $id)->get()->getRowArray() : null;

        return view('Modules\Leave\Views\shift_form', [
            'title'       => $id ? 'Edit Shift' : 'Tambah Shift',
            'breadcrumbs' => [
                ['label' => 'Shift & Jadwal', 'url' => base_url('admin/shifts')],
                ['label' => $id ? 'Edit' : 'Tambah'],
            ],
            'shift'       => $shift,
            'branches'    => erp_branches(),
        ]);
    }

    public function save($id = null)
    {
        $db   = \Config\Database::connect();
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        if ($code === '') {
            $code = CodeGeneratorService::nextCode('hr_shifts', 'code', 'SHF-', 2);
        }

        $data = [
            'branch_id'     => $this->request->getPost('branch_id') ? (int) $this->request->getPost('branch_id') : null,
            'code'          => $code,
            'name'          => trim((string) $this->request->getPost('name')),
            'start_time'    => $this->request->getPost('start_time'),
            'end_time'      => $this->request->getPost('end_time'),
            'grace_minutes' => (int) ($this->request->getPost('grace_minutes') ?? 10),
            'is_default'    => $this->request->getPost('is_default') ? 1 : 0,
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        if ($id) {
            $db->table('hr_shifts')->where('id', (int) $id)->update($data);
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $db->table('hr_shifts')->insert($data);
            $id = $db->insertID();
        }

        AuditService::log($id ? 'update' : 'create', 'hr_shifts', $id, 'Simpan shift: ' . $data['name']);

        return redirect()->to(base_url('admin/shifts'))->with('success', 'Data shift berhasil disimpan.');
    }

    public function delete($id)
    {
        $db  = \Config\Database::connect();
        $row = $db->table('hr_shifts')->where('id', (int) $id)->get()->getRowArray();
        if ($row) {
            $db->table('hr_shifts')->where('id', (int) $id)->delete();
            AuditService::log('delete', 'hr_shifts', $id, 'Hapus shift: ' . $row['name']);
            return redirect()->to(base_url('admin/shifts'))->with('success', 'Shift berhasil dihapus.');
        }

        return redirect()->to(base_url('admin/shifts'))->with('error', 'Shift tidak ditemukan.');
    }

    public function assign()
    {
        $db        = \Config\Database::connect();
        $pegawaiId = (int) $this->request->getPost('id_pegawai');
        $shiftId   = (int) $this->request->getPost('shift_id');
        $from      = $this->request->getPost('effective_from') ?: date('Y-m-d');

        if ($pegawaiId <= 0 || $shiftId <= 0) {
            return redirect()->back()->with('error', 'Pegawai dan shift wajib dipilih.');
        }

        $db->table('hr_employee_shifts')->insert([
            'id_pegawai'     => $pegawaiId,
            'shift_id'       => $shiftId,
            'effective_from' => $from,
            'effective_to'   => $this->request->getPost('effective_to') ?: null,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        AuditService::log('create', 'hr_employee_shifts', $db->insertID(), "Tetapkan shift #{$shiftId} ke pegawai #{$pegawaiId}");

        return redirect()->to(base_url('admin/shifts'))->with('success', 'Penugasan shift berhasil disimpan.');
    }
}
