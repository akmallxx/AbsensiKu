<?php

namespace Modules\Ketidakhadiran\Controllers\Pegawai;

use App\Controllers\BaseController;
use App\Core\AuditService;
use Modules\Ketidakhadiran\Models\KetidakhadiranModel;

class Ketidakhadiran extends BaseController
{
    protected $ketidakhadiranModel;

    public function __construct()
    {
        $this->ketidakhadiranModel = new KetidakhadiranModel();
    }

    public function index()
    {
        $idPegawai = (int) session()->get('id_pegawai');
        $bulan     = (int) ($this->request->getGet('bulan') ?: date('m'));
        $tahun     = (int) ($this->request->getGet('tahun') ?: date('Y'));
        $bulan     = max(1, min(12, $bulan));

        $start = sprintf('%04d-%02d-01', $tahun, $bulan);
        $end   = date('Y-m-t', strtotime($start));

        $rows = $this->ketidakhadiranModel
            ->where('id_pegawai', $idPegawai)
            ->where('tanggal_awal >=', $start)
            ->where('tanggal_awal <=', $end)
            ->orderBy('id', 'DESC')
            ->findAll();

        $db           = \Config\Database::connect();
        $leaveBalance = $db->tableExists('hr_leave_balances')
            ? $db->table('hr_leave_balances lb')
                ->select('lb.*, lt.name as leave_name, lt.code as leave_code')
                ->join('hr_leave_types lt', 'lt.id = lb.leave_type_id')
                ->where('lb.id_pegawai', $idPegawai)
                ->where('lb.year', $tahun)
                ->get()
                ->getResultArray()
            : [];

        return view('Modules\Ketidakhadiran\Views\pegawai\index', [
            'title'          => 'Cuti & Izin Saya',
            'subtitle'       => 'Ajukan permohonan cuti/izin dan pantau sisa kuota tahunan.',
            'ketidakhadiran' => $rows,
            'leaveBalance'   => $leaveBalance,
            'bulan'          => $bulan,
            'tahun'          => $tahun,
        ]);
    }

    public function form($id = null)
    {
        $idPegawai = (int) session()->get('id_pegawai');
        $row       = $id ? $this->ketidakhadiranModel->where('id_pegawai', $idPegawai)->where('id', $id)->first() : null;

        return view('Modules\Ketidakhadiran\Views\pegawai\form', [
            'title'          => $id ? 'Edit Pengajuan' : 'Ajukan Cuti / Izin',
            'breadcrumbs'    => [
                ['label' => 'Cuti & Izin', 'url' => base_url('ketidakhadiran')],
                ['label' => $id ? 'Edit' : 'Ajukan Baru'],
            ],
            'ketidakhadiran' => $row,
        ]);
    }

    public function save($id = null)
    {
        $file     = $this->request->getFile('files') ?: $this->request->getFile('file');
        $filePath = (string) ($this->request->getPost('existing_file') ?: '');

        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $folderPath = FCPATH . 'uploads/ketidakhadiran';
            if (! is_dir($folderPath)) {
                mkdir($folderPath, 0755, true);
            }
            $filePath = $file->getRandomName();
            $file->move($folderPath, $filePath);
        }

        $idPegawai = (int) session()->get('id_pegawai');
        $saveData  = [
            'id_pegawai'       => $idPegawai,
            'keterangan'       => $this->request->getPost('keterangan'),
            'tanggal_awal'     => $this->request->getPost('tanggal_awal'),
            'tanggal_akhir'    => $this->request->getPost('tanggal_akhir'),
            'deskripsi'        => $this->request->getPost('deskripsi'),
            'file'             => $filePath,
            'status_pengajuan' => 'menunggu',
        ];

        if ($id) {
            $existing = $this->ketidakhadiranModel->where('id_pegawai', $idPegawai)->where('id', $id)->first();
            if (! $existing) {
                return redirect()->to(base_url('ketidakhadiran'))->with('error', 'Data tidak ditemukan.');
            }
            $saveData['id'] = (int) $id;
        }

        $this->ketidakhadiranModel->save($saveData);
        AuditService::log($id ? 'update' : 'create', 'dat_ketidakhadiran', $id ?: $this->ketidakhadiranModel->getInsertID(), 'Pengajuan ' . $saveData['keterangan']);

        return redirect()->to(base_url('ketidakhadiran'))->with('success', 'Pengajuan berhasil dikirim.');
    }

    public function delete($id)
    {
        $idPegawai = (int) session()->get('id_pegawai');
        $row       = $this->ketidakhadiranModel->where('id_pegawai', $idPegawai)->where('id', $id)->first();
        if ($row && $row['status_pengajuan'] === 'menunggu') {
            $file = basename((string) ($row['file'] ?? ''));
            $path = FCPATH . 'uploads/ketidakhadiran/' . $file;
            if ($file !== '' && is_file($path)) {
                unlink($path);
            }
            $this->ketidakhadiranModel->delete($id);
            AuditService::log('delete', 'dat_ketidakhadiran', $id, 'Pegawai membatalkan pengajuan #' . $id);
            return redirect()->to(base_url('ketidakhadiran'))->with('success', 'Pengajuan berhasil dibatalkan.');
        }

        return redirect()->to(base_url('ketidakhadiran'))->with('error', 'Pengajuan tidak dapat dibatalkan.');
    }

    public function detail($id)
    {
        $idPegawai = (int) session()->get('id_pegawai');
        $row       = $this->ketidakhadiranModel->where('id_pegawai', $idPegawai)->where('id', $id)->first();
        if (! $row) {
            return redirect()->to(base_url('ketidakhadiran'))->with('error', 'Data tidak ditemukan.');
        }

        return view('Modules\Ketidakhadiran\Views\pegawai\detail', [
            'title'          => 'Detail Pengajuan',
            'breadcrumbs'    => [
                ['label' => 'Cuti & Izin', 'url' => base_url('ketidakhadiran')],
                ['label' => 'Detail #' . $row['id']],
            ],
            'ketidakhadiran' => $row,
        ]);
    }
}
