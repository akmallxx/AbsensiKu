<?php

namespace Modules\Presensi\Controllers\Pegawai;

use App\Controllers\BaseController;
use App\Core\AttendancePolicyService;
use Modules\LokasiPresensi\Models\LokasiPresensiModel;
use Modules\Pegawai\Models\PegawaiModel;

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

        $db      = \Config\Database::connect();
        $pegawai = (new PegawaiModel())->find($pegawaiId);
        $lokasi  = $pegawai ? (new LokasiPresensiModel())->find($pegawai['lokasi_presensi'] ?? null) : null;
        $today   = AttendancePolicyService::nowForBranch($lokasi)['date'];

        $rekapPresensi = [];
        $summary       = [
            'working_days'    => 0,
            'attendance_days' => 0,
            'late_count'      => 0,
            'leave_days'      => 0,
            'alpha_days'      => 0,
        ];

        if ($pegawai) {
            $stats   = AttendancePolicyService::summarizePeriodForEmployees([$pegawai], $tanggalAwal, $tanggalAkhir, $db, true);
            $summary = $stats[$pegawaiId] ?? $summary;
            foreach (array_reverse($summary['daily'] ?? []) as $day) {
                $d = (string) $day['date'];
                // Only show dates up to today (plus any pre-checked future leaves)
                if ($d > $today && ! in_array($day['code'], ['leave', 'holiday'], true)) {
                    continue;
                }
                if ($day['code'] === 'pre_join') {
                    continue;
                }
                $prRow = $day['presensi'] ?? null;
                $rekapPresensi[] = [
                    'tanggal_masuk' => $d,
                    'hari'          => $this->getHari($d),
                    'jam_masuk'     => $prRow['jam_masuk'] ?? null,
                    'jam_keluar'    => $prRow['jam_keluar'] ?? null,
                    'catatan_masuk' => $day['note'] ?? '',
                    'status'        => $day['status'],
                    'code'          => $day['code'],
                    'keterlambatan' => $day['late_label'] ?? '—',
                ];
            }
        }

        return view('Modules\Presensi\Views\pegawai\rekap_presensi\rekap_presensi', [
            'title'          => 'Rekap Presensi Saya',
            'subtitle'       => 'Riwayat kehadiran, keterlambatan, izin/cuti, dan deteksi hari Alpha.',
            'rekap_presensi' => $rekapPresensi,
            'summary'        => $summary,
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
