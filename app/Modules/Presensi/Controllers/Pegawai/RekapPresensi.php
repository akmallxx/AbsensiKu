<?php

namespace Modules\Presensi\Controllers\Pegawai;

use App\Controllers\BaseController;
use Modules\LokasiPresensi\Models\LokasiPresensiModel;
use Modules\Pegawai\Models\PegawaiModel;
use Modules\Presensi\Models\PresensiModel;

class RekapPresensi extends BaseController
{
    public function index()
    {
        $bulan     = (int) ($this->request->getGet('bulan') ?: date('m'));
        $tahun     = (int) ($this->request->getGet('tahun') ?: date('Y'));
        $pegawaiId = (int) session()->get('id_pegawai');

        if (! checkdate(max(1, min(12, $bulan)), 1, max(2000, $tahun))) {
            $bulan = (int) date('m');
            $tahun = (int) date('Y');
        }

        $tanggalAwal  = sprintf('%04d-%02d-01', $tahun, $bulan);
        $tanggalAkhir = date('Y-m-t', strtotime($tanggalAwal));

        $presensiModel = new PresensiModel();
        $pegawaiModel  = new PegawaiModel();
        $lokasiModel   = new LokasiPresensiModel();

        $pegawai   = $pegawaiModel->find($pegawaiId);
        $lokasi    = $pegawai ? $lokasiModel->find($pegawai['lokasi_presensi'] ?? null) : null;
        $batasDefault = $lokasi['jam_masuk'] ?? '09:00:00';

        $rows = $presensiModel
            ->select('dat_presensi.*, mst_lokasi_presensi.jam_masuk as batas_masuk')
            ->join('mst_lokasi_presensi', 'mst_lokasi_presensi.id = dat_presensi.lokasi_presensi', 'left')
            ->where('dat_presensi.id_pegawai', $pegawaiId)
            ->where('dat_presensi.tanggal_masuk >=', $tanggalAwal)
            ->where('dat_presensi.tanggal_masuk <=', $tanggalAkhir)
            ->orderBy('dat_presensi.tanggal_masuk', 'DESC')
            ->findAll();

        $rekapPresensi = [];
        foreach ($rows as $row) {
            $batas  = $row['batas_masuk'] ?: $batasDefault;
            $status = 'Tepat Waktu';
            $delay  = '—';

            if (! empty($row['jam_masuk']) && $row['jam_masuk'] > $batas) {
                $status = 'Terlambat';
                $diff   = (new \DateTime($batas))->diff(new \DateTime($row['jam_masuk']));
                $delay  = $diff->format('%h jam %i menit');
            }

            $rekapPresensi[] = [
                'tanggal_masuk'  => $row['tanggal_masuk'],
                'hari'           => $this->getHari($row['tanggal_masuk']),
                'jam_masuk'      => $row['jam_masuk'],
                'jam_keluar'     => $row['jam_keluar'],
                'catatan_masuk'  => $row['catatan_masuk'] ?? '',
                'status'         => $status,
                'keterlambatan'  => $delay,
            ];
        }

        return view('Modules\Presensi\Views\pegawai\rekap_presensi\rekap_presensi', [
            'title'          => 'Rekap Presensi Saya',
            'subtitle'       => 'Riwayat kehadiran bulanan dan keterlambatan.',
            'rekap_presensi' => $rekapPresensi,
            'bulan'          => $bulan,
            'tahun'          => $tahun,
        ]);
    }

    private function getHari(string $tanggal): string
    {
        $map = [
            'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu',
        ];

        return $map[date('l', strtotime($tanggal))] ?? '';
    }
}
