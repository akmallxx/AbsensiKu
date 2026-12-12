<?php

namespace Modules\Dashboard\Controllers\Admin;

use App\Controllers\BaseController;
use Modules\Auth\Models\UserModel;
use Modules\Ketidakhadiran\Models\KetidakhadiranModel;
use Modules\Pegawai\Models\PegawaiModel;
use Modules\Presensi\Models\PresensiModel;

class Home extends BaseController
{
    public function index()
    {
        $db           = \Config\Database::connect();
        $activeBranch = erp_active_branch_id();
        $today        = date('Y-m-d');
        $monthPrefix  = date('Y-m');

        $pegawaiBuilder = $db->table('mst_pegawai p')
            ->select('p.id, p.nip, p.nama, p.lokasi_presensi, p.join_date')
            ->join('mst_users u', 'u.id_pegawai = p.id', 'left')
            ->where('u.status', 'Aktif');
        if ($activeBranch) {
            $pegawaiBuilder->where('p.lokasi_presensi', $activeBranch);
        }
        $activeEmployees = $pegawaiBuilder->get()->getResultArray();
        $totalPegawai    = count($activeEmployees);

        $todayStats  = \App\Core\AttendancePolicyService::summarizePeriodForEmployees($activeEmployees, $today, $today, $db);
        $monthStats  = \App\Core\AttendancePolicyService::summarizePeriodForEmployees($activeEmployees, $monthPrefix . '-01', date('Y-m-t'), $db);

        $hadirHariIni       = 0;
        $izinHariIni        = 0;
        $alphaHariIni       = 0;
        $belumMasukHariIni  = 0;
        foreach ($todayStats as $st) {
            $hadirHariIni      += (int) $st['attendance_days'];
            $izinHariIni       += (int) $st['leave_days'];
            $alphaHariIni      += (int) $st['alpha_days'];
            $belumMasukHariIni += (int) $st['pending_days'];
        }

        $terlambatBulanIni = 0;
        $alphaBulanIni     = 0;
        foreach ($monthStats as $st) {
            $terlambatBulanIni += (int) $st['late_count'];
            $alphaBulanIni     += (int) $st['alpha_days'];
        }

        $pendingIzinBuilder = $db->table('dat_ketidakhadiran kh')
            ->join('mst_pegawai p', 'p.id = kh.id_pegawai', 'left')
            ->where('kh.status_pengajuan', 'menunggu');
        if ($activeBranch) {
            $pendingIzinBuilder->where('p.lokasi_presensi', $activeBranch);
        }
        $pendingIzinCount = $pendingIzinBuilder->countAllResults();

        $pendingListBuilder = $db->table('dat_ketidakhadiran kh')
            ->select('kh.*, p.nama as nama_pegawai, p.nip')
            ->join('mst_pegawai p', 'p.id = kh.id_pegawai', 'left')
            ->where('kh.status_pengajuan', 'menunggu')
            ->orderBy('kh.id', 'DESC')
            ->limit(6);
        if ($activeBranch) {
            $pendingListBuilder->where('p.lokasi_presensi', $activeBranch);
        }
        $pendingIzinList = $pendingListBuilder->get()->getResultArray();

        $recentPresensiBuilder = $db->table('dat_presensi pr')
            ->select('pr.*, p.nama as nama_pegawai, p.nip, lp.nama_lokasi, lp.jam_masuk as batas_masuk')
            ->join('mst_pegawai p', 'p.id = pr.id_pegawai', 'left')
            ->join('mst_lokasi_presensi lp', 'lp.id = pr.lokasi_presensi', 'left')
            ->where('pr.tanggal_masuk', $today)
            ->orderBy('pr.id', 'DESC')
            ->limit(8);
        if ($activeBranch) {
            $recentPresensiBuilder->where('pr.lokasi_presensi', $activeBranch);
        }
        $recentPresensi = $recentPresensiBuilder->get()->getResultArray();

        // Optional ERP summary widgets (populated automatically as Phase 2/3 tables exist)
        $erpSummary = [
            'pending_reimburse' => $db->tableExists('pay_reimbursements')
                ? $db->table('pay_reimbursements')->where('status', 'pending')->countAllResults()
                : 0,
            'unpaid_invoices' => $db->tableExists('fin_invoices')
                ? (float) ($db->table('fin_invoices')->selectSum('total_amount')->whereIn('status', ['sent', 'partial', 'overdue'])->get()->getRow()->total_amount ?? 0)
                : 0.0,
            'pending_po' => $db->tableExists('proc_purchase_requests')
                ? $db->table('proc_purchase_requests')->where('status', 'pending')->countAllResults()
                : 0,
            'total_assets' => $db->tableExists('ast_assets')
                ? $db->table('ast_assets')->countAllResults()
                : 0,
        ];

        return view('Modules\Dashboard\Views\admin\index', [
            'title'               => 'Dashboard Operasional',
            'subtitle'            => 'Ringkasan kehadiran, ketidakhadiran/Alpha, persetujuan tertunda, dan aktivitas operasional perusahaan.',
            'total_pegawai'       => $totalPegawai,
            'total_presensi'      => $hadirHariIni,
            'izin_hari_ini'       => $izinHariIni,
            'alpha_hari_ini'      => $alphaHariIni,
            'belum_masuk_hari_ini'=> $belumMasukHariIni,
            'total_alpha'         => $terlambatBulanIni,
            'alpha_bulan_ini'     => $alphaBulanIni,
            'ketidakhadiran'      => $pendingIzinCount,
            'pendingIzinList'   => $pendingIzinList,
            'recentPresensi'    => $recentPresensi,
            'erpSummary'        => $erpSummary,
            'today'             => $today,
        ]);
    }
}
