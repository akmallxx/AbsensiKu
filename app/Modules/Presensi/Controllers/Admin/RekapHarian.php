<?php

namespace Modules\Presensi\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;
use Modules\LokasiPresensi\Models\LokasiPresensiModel;
use Modules\Pegawai\Models\PegawaiModel;
use Modules\Presensi\Models\PresensiModel;

class RekapHarian extends BaseController
{
    public function index()
    {
        $presensiModel = new PresensiModel();
        $tanggal       = $this->request->getGet('tanggal') ?: date('Y-m-d');
        $q             = trim((string) $this->request->getGet('q'));
        $branch        = $this->request->getGet('branch') ?: erp_active_branch_id();

        $builder = $presensiModel
            ->select('dat_presensi.*, mst_pegawai.nama, mst_pegawai.nip, mst_lokasi_presensi.nama_lokasi, mst_lokasi_presensi.jam_masuk as batas_masuk')
            ->join('mst_pegawai', 'mst_pegawai.id = dat_presensi.id_pegawai', 'left')
            ->join('mst_lokasi_presensi', 'mst_lokasi_presensi.id = dat_presensi.lokasi_presensi', 'left')
            ->where('dat_presensi.tanggal_masuk', $tanggal);

        if ($branch) {
            $builder->where('dat_presensi.lokasi_presensi', (int) $branch);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('mst_pegawai.nama', $q)
                ->orLike('mst_pegawai.nip', $q)
                ->groupEnd();
        }

        $rekapHarian = $builder->orderBy('dat_presensi.jam_masuk', 'ASC')->paginate(20, 'rekap');

        foreach ($rekapHarian as &$rh) {
            $batas = $rh['batas_masuk'] ?: '09:00:00';
            $rh['keterlambatan'] = ! empty($rh['jam_masuk'])
                ? $this->calculateDelay($rh['jam_masuk'], $batas)
                : 'Belum Masuk';
            $rh['durasi'] = $this->calculateDuration($rh['jam_masuk'] ?? '', $rh['jam_keluar'] ?? '');
        }
        unset($rh);

        return view('Modules\Presensi\Views\admin\rekap_harian\rekap_harian', [
            'title'        => 'Presensi Harian',
            'subtitle'     => 'Monitoring check-in, check-out, keterlambatan, dan catatan harian.',
            'rekap_harian' => $rekapHarian,
            'pager'        => $presensiModel->pager,
            'tanggal'      => $tanggal,
            'q'            => $q,
            'branch'       => $branch,
            'branches'     => erp_branches(),
        ]);
    }

    private function calculateDelay(string $jamMasuk, string $batasMasuk): string
    {
        $in  = new \DateTime($jamMasuk);
        $lim = new \DateTime($batasMasuk);

        if ($in > $lim) {
            $diff = $in->diff($lim);
            $parts = [];
            if ($diff->h > 0) {
                $parts[] = $diff->h . ' jam';
            }
            if ($diff->i > 0 || $diff->h === 0) {
                $parts[] = $diff->i . ' menit';
            }
            return 'Terlambat ' . implode(' ', $parts);
        }

        return 'Tepat Waktu';
    }

    private function calculateDuration(string $jamMasuk, string $jamKeluar): string
    {
        if (! $jamMasuk || ! $jamKeluar || $jamKeluar === '00:00:00') {
            return '—';
        }
        $in   = new \DateTime($jamMasuk);
        $out  = new \DateTime($jamKeluar);
        $diff = $in->diff($out);

        return $diff->format('%h j %i m');
    }

    public function form($id = null)
    {
        $presensiModel = new PresensiModel();
        $pegawaiModel  = new PegawaiModel();
        $lokasiModel   = new LokasiPresensiModel();

        $row = $id ? $presensiModel->find($id) : null;
        if ($id && ! $row) {
            return redirect()->to(base_url('admin/rekap_harian'))->with('error', 'Data presensi tidak ditemukan.');
        }

        return view('Modules\Presensi\Views\admin\rekap_harian\form', [
            'title'        => $id ? 'Edit Presensi Harian' : 'Tambah Presensi Harian',
            'breadcrumbs'  => [
                ['label' => 'Presensi Harian', 'url' => base_url('admin/rekap_harian')],
                ['label' => $id ? 'Edit' : 'Tambah'],
            ],
            'rekap_harian' => $row,
            'pegawai'      => $pegawaiModel->orderBy('nama', 'ASC')->findAll(),
            'lokasiList'   => $lokasiModel->orderBy('nama_lokasi', 'ASC')->findAll(),
        ]);
    }

    public function save($id = null)
    {
        $presensiModel = new PresensiModel();
        $pegawaiModel  = new PegawaiModel();

        $idPegawai = (int) $this->request->getPost('id_pegawai');
        $pegawai   = $pegawaiModel->find($idPegawai);
        if (! $pegawai) {
            return redirect()->back()->with('error', 'Pegawai tidak ditemukan.');
        }

        $lokasiId = (int) ($this->request->getPost('lokasi_presensi') ?: ($pegawai['lokasi_presensi'] ?? 1));
        $existing = $id ? $presensiModel->find($id) : null;

        $saveData = [
            'id_pegawai'      => $idPegawai,
            'tanggal_masuk'   => $this->request->getPost('tanggal_masuk'),
            'jam_masuk'       => $this->request->getPost('jam_masuk'),
            'catatan_masuk'   => trim((string) $this->request->getPost('catatan_masuk')),
            'tanggal_keluar'  => $this->request->getPost('tanggal_keluar') ?: '0000-00-00',
            'jam_keluar'      => $this->request->getPost('jam_keluar') ?: '00:00:00',
            'catatan_keluar'  => trim((string) $this->request->getPost('catatan_keluar')),
            'lokasi_presensi' => $lokasiId,
            'foto_masuk'      => $existing['foto_masuk'] ?? '',
            'foto_keluar'     => $existing['foto_keluar'] ?? '',
        ];

        if ($id) {
            $presensiModel->update($id, $saveData);
        } else {
            $presensiModel->insert($saveData);
        }

        AuditService::log($id ? 'update' : 'create', 'dat_presensi', $id ?: $presensiModel->getInsertID(), 'Simpan rekap harian pegawai #' . $idPegawai);

        return redirect()->to(base_url('admin/rekap_harian?tanggal=' . urlencode((string) $saveData['tanggal_masuk'])))
            ->with('success', 'Data presensi harian berhasil disimpan.');
    }

    public function detail($id)
    {
        $presensiModel = new PresensiModel();
        $row           = $presensiModel
            ->select('dat_presensi.*, mst_pegawai.nip, mst_pegawai.nama, mst_lokasi_presensi.nama_lokasi, mst_lokasi_presensi.jam_masuk as batas_masuk, mst_lokasi_presensi.zona_waktu')
            ->join('mst_pegawai', 'mst_pegawai.id = dat_presensi.id_pegawai', 'left')
            ->join('mst_lokasi_presensi', 'mst_lokasi_presensi.id = dat_presensi.lokasi_presensi', 'left')
            ->where('dat_presensi.id', $id)
            ->first();

        if (! $row) {
            return redirect()->to(base_url('admin/rekap_harian'))->with('error', 'Data presensi tidak ditemukan.');
        }

        $batas                = $row['batas_masuk'] ?: '09:00:00';
        $row['keterlambatan'] = ! empty($row['jam_masuk']) ? $this->calculateDelay($row['jam_masuk'], $batas) : 'Belum Masuk';
        $row['durasi']        = $this->calculateDuration($row['jam_masuk'] ?? '', $row['jam_keluar'] ?? '');

        return view('Modules\Presensi\Views\admin\rekap_harian\detail', [
            'title'        => 'Detail Presensi — ' . ($row['nama'] ?? ''),
            'breadcrumbs'  => [
                ['label' => 'Presensi Harian', 'url' => base_url('admin/rekap_harian')],
                ['label' => 'Detail #' . $row['id']],
            ],
            'rekap_harian' => $row,
        ]);
    }

    public function delete($id)
    {
        $presensiModel = new PresensiModel();
        $row           = $presensiModel->find($id);

        if ($row) {
            $uploadDir = FCPATH . 'uploads/';
            foreach (['foto_masuk', 'foto_keluar'] as $col) {
                $file = basename((string) ($row[$col] ?? ''));
                if ($file !== '' && is_file($uploadDir . $file)) {
                    unlink($uploadDir . $file);
                }
            }
            $presensiModel->delete($id);
            AuditService::log('delete', 'dat_presensi', $id, 'Hapus data presensi #' . $id, $row, null);
            return redirect()->to(base_url('admin/rekap_harian'))->with('success', 'Data presensi berhasil dihapus.');
        }

        return redirect()->to(base_url('admin/rekap_harian'))->with('error', 'Data presensi tidak ditemukan.');
    }
}
