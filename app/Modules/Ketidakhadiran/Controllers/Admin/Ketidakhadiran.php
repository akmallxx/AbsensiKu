<?php

namespace Modules\Ketidakhadiran\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;
use Modules\Ketidakhadiran\Models\KetidakhadiranModel;
use Modules\Pegawai\Models\PegawaiModel;

class Ketidakhadiran extends BaseController
{
    protected $ketidakhadiranModel;
    protected $pegawaiModel;
    protected $db;

    public function __construct()
    {
        $this->ketidakhadiranModel = new KetidakhadiranModel();
        $this->pegawaiModel        = new PegawaiModel();
        $this->db                  = \Config\Database::connect();
    }

    public function index()
    {
        $bulan  = (int) ($this->request->getGet('bulan') ?: date('m'));
        $tahun  = (int) ($this->request->getGet('tahun') ?: date('Y'));
        $status = trim((string) $this->request->getGet('status'));
        $branch = erp_active_branch_id();

        $start = sprintf('%04d-%02d-01', $tahun, max(1, min(12, $bulan)));
        $end   = date('Y-m-t', strtotime($start));

        $builder = $this->ketidakhadiranModel
            ->select('dat_ketidakhadiran.*, mst_pegawai.nama as nama_pegawai, mst_pegawai.nip')
            ->join('mst_pegawai', 'mst_pegawai.id = dat_ketidakhadiran.id_pegawai', 'left')
            ->where('dat_ketidakhadiran.tanggal_awal >=', $start)
            ->where('dat_ketidakhadiran.tanggal_awal <=', $end);

        if ($status !== '') {
            $builder->where('dat_ketidakhadiran.status_pengajuan', $status);
        }
        if ($branch) {
            $builder->where('mst_pegawai.lokasi_presensi', $branch);
        }

        $rows = $builder->orderBy('dat_ketidakhadiran.id', 'DESC')->findAll();

        $leaveBalances = [];
        if ($this->db->tableExists('hr_leave_balances')) {
            $leaveBalances = $this->db->table('hr_leave_balances lb')
                ->select('lb.*, p.nama as nama_pegawai, p.nip, lt.name as leave_name, lt.code as leave_code')
                ->join('mst_pegawai p', 'p.id = lb.id_pegawai')
                ->join('hr_leave_types lt', 'lt.id = lb.leave_type_id')
                ->where('lb.year', $tahun)
                ->orderBy('p.nama', 'ASC')
                ->get()
                ->getResultArray();
        }

        return view('Modules\Ketidakhadiran\Views\admin\ketidakhadiran', [
            'title'          => 'Cuti, Izin & Saldo',
            'subtitle'       => 'Persetujuan ketidakhadiran pegawai dan pemantauan saldo cuti tahunan.',
            'ketidakhadiran' => $rows,
            'leaveBalances'  => $leaveBalances,
            'hasLeaveTable'  => $this->db->tableExists('hr_leave_balances'),
            'bulan'          => $bulan,
            'tahun'          => $tahun,
            'statusFilter'   => $status,
        ]);
    }

    public function form($id = null)
    {
        $row = $id ? $this->ketidakhadiranModel->find($id) : null;
        if ($id && ! $row) {
            return redirect()->to('/admin/ketidakhadiran')->with('error', 'Data tidak ditemukan.');
        }

        return view('Modules\Ketidakhadiran\Views\admin\form', [
            'title'          => $id ? 'Edit Ketidakhadiran' : 'Tambah Ketidakhadiran',
            'breadcrumbs'    => [
                ['label' => 'Cuti & Izin', 'url' => base_url('admin/ketidakhadiran')],
                ['label' => $id ? 'Edit' : 'Tambah'],
            ],
            'ketidakhadiran' => $row,
            'pegawaiList'    => $this->pegawaiModel->orderBy('nama', 'ASC')->findAll(),
        ]);
    }

    public function save($id = null)
    {
        $idPegawai = (int) $this->request->getPost('id_pegawai');
        $pegawai   = $this->pegawaiModel->find($idPegawai);
        if (! $pegawai) {
            return redirect()->back()->with('error', 'Pegawai tidak ditemukan.');
        }

        $file     = $this->request->getFile('file');
        $fileName = (string) ($this->request->getPost('existing_file') ?: '');

        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $dir = FCPATH . 'uploads/ketidakhadiran';
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $fileName = $file->getRandomName();
            $file->move($dir, $fileName);
        }

        $saveData = [
            'id_pegawai'       => $idPegawai,
            'keterangan'       => $this->request->getPost('keterangan'),
            'tanggal_awal'     => $this->request->getPost('tanggal_awal'),
            'tanggal_akhir'    => $this->request->getPost('tanggal_akhir'),
            'deskripsi'        => $this->request->getPost('deskripsi'),
            'file'             => $fileName,
            'status_pengajuan' => $this->request->getPost('status_pengajuan') ?: 'menunggu',
        ];

        if ($id) {
            $saveData['id'] = (int) $id;
        }
        $this->ketidakhadiranModel->save($saveData);

        AuditService::log($id ? 'update' : 'create', 'dat_ketidakhadiran', $id ?: $this->ketidakhadiranModel->getInsertID(), 'Simpan data ketidakhadiran pegawai #' . $idPegawai);

        return redirect()->to('/admin/ketidakhadiran')->with('success', 'Data ketidakhadiran berhasil disimpan.');
    }

    public function detail($id)
    {
        $row = $this->ketidakhadiranModel
            ->select('dat_ketidakhadiran.*, mst_pegawai.nama as nama_pegawai, mst_pegawai.nip')
            ->join('mst_pegawai', 'mst_pegawai.id = dat_ketidakhadiran.id_pegawai', 'left')
            ->where('dat_ketidakhadiran.id', $id)
            ->first();

        if (! $row) {
            return redirect()->to('/admin/ketidakhadiran')->with('error', 'Data tidak ditemukan.');
        }

        return view('Modules\Ketidakhadiran\Views\admin\detail', [
            'title'          => 'Detail Pengajuan — ' . ($row['nama_pegawai'] ?? ''),
            'breadcrumbs'    => [
                ['label' => 'Cuti & Izin', 'url' => base_url('admin/ketidakhadiran')],
                ['label' => 'Detail #' . $row['id']],
            ],
            'ketidakhadiran' => $row,
        ]);
    }

    public function delete($id)
    {
        $row = $this->ketidakhadiranModel->find($id);
        if ($row) {
            $file = basename((string) ($row['file'] ?? ''));
            $path = FCPATH . 'uploads/ketidakhadiran/' . $file;
            if ($file !== '' && is_file($path)) {
                unlink($path);
            }
            $this->ketidakhadiranModel->delete($id);
            AuditService::log('delete', 'dat_ketidakhadiran', $id, 'Hapus data ketidakhadiran #' . $id, $row, null);
            return redirect()->to('/admin/ketidakhadiran')->with('success', 'Data ketidakhadiran berhasil dihapus.');
        }

        return redirect()->to('/admin/ketidakhadiran')->with('error', 'Data tidak ditemukan.');
    }

    public function statuses($id, $status)
    {
        $row = $this->ketidakhadiranModel->find($id);
        if (! $row) {
            return redirect()->to('/admin/ketidakhadiran')->with('error', 'Data tidak ditemukan.');
        }

        $targetStatus = $status === 'disetujui' ? 'disetujui' : 'ditolak';
        $wasApproved  = $row['status_pengajuan'] === 'disetujui';

        $this->ketidakhadiranModel->update($id, ['status_pengajuan' => $targetStatus]);

        // Deduct annual leave balance when transitioning Cuti to disetujui
        if (! $wasApproved && $targetStatus === 'disetujui' && strcasecmp((string) $row['keterangan'], 'Cuti') === 0 && $this->db->tableExists('hr_leave_balances')) {
            $days = max(1, (int) ((strtotime($row['tanggal_akhir']) - strtotime($row['tanggal_awal'])) / 86400) + 1);
            $year = (int) date('Y', strtotime($row['tanggal_awal']));
            $bal  = $this->db->table('hr_leave_balances lb')
                ->select('lb.*')
                ->join('hr_leave_types lt', 'lt.id = lb.leave_type_id')
                ->where('lb.id_pegawai', $row['id_pegawai'])
                ->where('lb.year', $year)
                ->where('lt.code', 'ANNUAL')
                ->get()
                ->getRowArray();

            if ($bal) {
                $this->db->table('hr_leave_balances')->where('id', $bal['id'])->update([
                    'used_days'  => (int) $bal['used_days'] + $days,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        AuditService::log($targetStatus === 'disetujui' ? 'approve' : 'reject', 'dat_ketidakhadiran', $id, "Pengajuan #{$id} diubah ke {$targetStatus}");

        return redirect()->back()->with('success', 'Status pengajuan berhasil diperbarui menjadi ' . $targetStatus . '.');
    }
}
