<?php

namespace Modules\Presensi\Controllers\Admin;

use App\Controllers\BaseController;
use Modules\Presensi\Models\PresensiModel;

class RekapBulanan extends BaseController
{
    private function buildMonthlySummary(?string $month, ?string $year, ?int $branchId = null): array
    {
        $db = \Config\Database::connect();

        $presensiBuilder = $db->table('dat_presensi pr')
            ->select('
                pr.id as presensi_id,
                pr.tanggal_masuk,
                pr.jam_masuk,
                pr.tanggal_keluar,
                pr.jam_keluar,
                p.id as id_pegawai,
                p.nama as nama_pegawai,
                p.nip as nip_pegawai,
                lp.jam_masuk as jam_masuk_lokasi,
                lp.jam_pulang as jam_pulang_lokasi
            ')
            ->join('mst_pegawai p', 'p.id = pr.id_pegawai', 'left')
            ->join('mst_lokasi_presensi lp', 'lp.id = pr.lokasi_presensi', 'left');

        if ($branchId) {
            $presensiBuilder->where('pr.lokasi_presensi', $branchId);
        }

        if ($month && $year) {
            $start = sprintf('%04d-%02d-01', (int) $year, (int) $month);
            $end   = date('Y-m-t', strtotime($start));
            $presensiBuilder->where('pr.tanggal_masuk >=', $start)->where('pr.tanggal_masuk <=', $end);
        } elseif ($year) {
            $presensiBuilder->where('pr.tanggal_masuk >=', sprintf('%04d-01-01', (int) $year))
                ->where('pr.tanggal_masuk <=', sprintf('%04d-12-31', (int) $year));
        }

        $records = $presensiBuilder->get()->getResultArray();

        // Pre-aggregate absences in 1 query (no N+1)
        $absBuilder = $db->table('dat_ketidakhadiran')
            ->select('id_pegawai, COUNT(*) as total')
            ->where('status_pengajuan', 'disetujui')
            ->groupBy('id_pegawai');
        if ($month && $year) {
            $start = sprintf('%04d-%02d-01', (int) $year, (int) $month);
            $end   = date('Y-m-t', strtotime($start));
            $absBuilder->where('tanggal_awal >=', $start)->where('tanggal_awal <=', $end);
        } elseif ($year) {
            $absBuilder->where('tanggal_awal >=', sprintf('%04d-01-01', (int) $year))
                ->where('tanggal_awal <=', sprintf('%04d-12-31', (int) $year));
        }
        $absenceMap = [];
        foreach ($absBuilder->get()->getResultArray() as $aRow) {
            $absenceMap[(int) $aRow['id_pegawai']] = (int) $aRow['total'];
        }

        $summary = [];
        foreach ($records as $record) {
            $nip = $record['nip_pegawai'] ?: ('PEG-' . $record['id_pegawai']);
            if (! isset($summary[$nip])) {
                $summary[$nip] = [
                    'id_pegawai'         => (int) $record['id_pegawai'],
                    'nip_pegawai'        => $nip,
                    'nama_pegawai'       => $record['nama_pegawai'] ?: '-',
                    'jumlah_kehadiran'   => 0,
                    'total_lateness'     => 0,
                    'total_hours_worked' => 0,
                    'total_absences'     => $absenceMap[(int) $record['id_pegawai']] ?? 0,
                ];
            }

            $jamMasuk    = strtotime((string) $record['jam_masuk']);
            $jamKeluar   = (! empty($record['jam_keluar']) && $record['jam_keluar'] !== '00:00:00') ? strtotime((string) $record['jam_keluar']) : false;
            $batasMasuk  = strtotime((string) ($record['jam_masuk_lokasi'] ?: '09:00:00'));

            $lateness = ($jamMasuk && $batasMasuk && $jamMasuk > $batasMasuk) ? ($jamMasuk - $batasMasuk) : 0;
            $worked   = ($jamMasuk && $jamKeluar && $jamKeluar > $jamMasuk) ? ($jamKeluar - $jamMasuk) : 0;

            $summary[$nip]['jumlah_kehadiran']++;
            $summary[$nip]['total_lateness']     += $lateness;
            $summary[$nip]['total_hours_worked'] += $worked;
        }

        return array_values($summary);
    }

    public function index()
    {
        $selectedMonth = $this->request->getGet('month') ?: date('m');
        $selectedYear  = $this->request->getGet('year') ?: date('Y');
        $branchId      = erp_active_branch_id();

        return view('Modules\Presensi\Views\admin\rekap_bulanan\rekap_bulanan', [
            'title'          => 'Rekap Bulanan',
            'subtitle'       => 'Akumulasi kehadiran, keterlambatan, jam kerja, dan izin disetujui.',
            'rekap_bulanan'  => $this->buildMonthlySummary($selectedMonth, $selectedYear, $branchId),
            'selected_month' => $selectedMonth,
            'selected_year'  => $selectedYear,
        ]);
    }

    public function exportToCSV()
    {
        $selectedMonth = $this->request->getGet('month') ?: null;
        $selectedYear  = $this->request->getGet('year') ?: null;
        $rows          = $this->buildMonthlySummary($selectedMonth, $selectedYear, erp_active_branch_id());

        $filename = 'rekap_bulanan_' . ($selectedYear ?: 'all') . ($selectedMonth ? '_' . $selectedMonth : '') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['NIP Pegawai', 'Nama Pegawai', 'Jumlah Kehadiran', 'Total Keterlambatan', 'Total Jam Kerja', 'Total Izin/Cuti Disetujui']);
        foreach ($rows as $rb) {
            fputcsv($out, [
                $rb['nip_pegawai'],
                $rb['nama_pegawai'],
                $rb['jumlah_kehadiran'],
                gmdate('H:i:s', $rb['total_lateness']),
                gmdate('H:i:s', $rb['total_hours_worked']),
                $rb['total_absences'],
            ]);
        }
        fclose($out);
        exit;
    }
}
