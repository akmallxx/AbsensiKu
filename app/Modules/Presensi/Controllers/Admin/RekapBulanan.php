<?php

namespace Modules\Presensi\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AttendancePolicyService;

class RekapBulanan extends BaseController
{
    private function buildMonthlySummary(?string $month, ?string $year, ?int $branchId = null): array
    {
        $db   = \Config\Database::connect();
        $y    = $year ? (int) $year : (int) date('Y');

        if ($month && $year) {
            $m     = max(1, min(12, (int) $month));
            $start = sprintf('%04d-%02d-01', $y, $m);
            $end   = date('Y-m-t', strtotime($start));
        } else {
            $start = sprintf('%04d-01-01', $y);
            $end   = sprintf('%04d-12-31', $y);
        }

        $empBuilder = $db->table('mst_pegawai p')
            ->select('p.id, p.nip, p.nama, p.lokasi_presensi, p.join_date')
            ->join('mst_users u', 'u.id_pegawai = p.id', 'left')
            ->where('u.status', 'Aktif')
            ->orderBy('p.nama', 'ASC');
        if ($branchId) {
            $empBuilder->where('p.lokasi_presensi', $branchId);
        }
        $employees = $empBuilder->get()->getResultArray();

        $periodStats = AttendancePolicyService::summarizePeriodForEmployees($employees, $start, $end, $db);

        $summary = [];
        foreach ($employees as $emp) {
            $eid  = (int) $emp['id'];
            $stat = $periodStats[$eid] ?? [
                'working_days'    => 0,
                'attendance_days' => 0,
                'late_count'      => 0,
                'late_seconds'    => 0,
                'worked_seconds'  => 0,
                'leave_days'      => 0,
                'alpha_days'      => 0,
            ];

            $summary[] = [
                'id_pegawai'         => $eid,
                'nip_pegawai'        => $emp['nip'] ?: ('PEG-' . $eid),
                'nama_pegawai'       => $emp['nama'] ?: '-',
                'working_days'       => $stat['working_days'],
                'jumlah_kehadiran'   => $stat['attendance_days'],
                'late_count'         => $stat['late_count'],
                'total_lateness'     => $stat['late_seconds'],
                'total_hours_worked' => $stat['worked_seconds'],
                'total_absences'     => $stat['leave_days'],
                'total_alpha'        => $stat['alpha_days'],
            ];
        }

        return $summary;
    }

    public function index()
    {
        $selectedMonth = $this->request->getGet('month') ?: date('m');
        $selectedYear  = $this->request->getGet('year') ?: date('Y');
        $branchId      = erp_active_branch_id();

        return view('Modules\Presensi\Views\admin\rekap_bulanan\rekap_bulanan', [
            'title'          => 'Rekap Bulanan',
            'subtitle'       => 'Akumulasi hari kerja, kehadiran, keterlambatan, izin disetujui, Alpha, dan jam kerja.',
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
        fputcsv($out, ['NIP Pegawai', 'Nama Pegawai', 'Hari Kerja', 'Total Hadir', 'Frekuensi Telat', 'Total Keterlambatan', 'Izin/Cuti (Hari)', 'Total Alpha', 'Total Jam Kerja']);
        foreach ($rows as $rb) {
            fputcsv($out, [
                $rb['nip_pegawai'],
                $rb['nama_pegawai'],
                $rb['working_days'],
                $rb['jumlah_kehadiran'],
                $rb['late_count'],
                gmdate('H:i:s', $rb['total_lateness']),
                $rb['total_absences'],
                $rb['total_alpha'],
                gmdate('H:i:s', $rb['total_hours_worked']),
            ]);
        }
        fclose($out);
        exit;
    }
}
