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
            ->join('mst_users u', 'u.id_pegawai = p.id', 'left')
            ->where('u.status', 'Aktif');
        if ($activeBranch) {
            $pegawaiBuilder->where('p.lokasi_presensi', $activeBranch);
        }
        $totalPegawai = $pegawaiBuilder->countAllResults();

        $hadirBuilder = $db->table('dat_presensi pr')
            ->where('pr.tanggal_masuk', $today);
        if ($activeBranch) {
            $hadirBuilder->where('pr.lokasi_presensi', $activeBranch);
        }
        $hadirHariIni = $hadirBuilder->countAllResults();

        $lateBuilder = $db->table('dat_presensi pr')
            ->join('mst_lokasi_presensi lp', 'lp.id = pr.lokasi_presensi', 'left')
            ->where('pr.tanggal_masuk >=', $monthPrefix . '-01')
            ->where('pr.tanggal_masuk <=', date('Y-m-t'))
            ->where('pr.jam_masuk > lp.jam_masuk');
        if ($activeBranch) {
            $lateBuilder->where('pr.lokasi_presensi', $activeBranch);
        }
        $terlambatBulanIni = $lateBuilder->countAllResults();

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
            'title'             => 'Dashboard Operasional',
            'subtitle'          => 'Ringkasan kehadiran, persetujuan tertunda, dan aktivitas operasional perusahaan.',
            'total_pegawai'     => $totalPegawai,
            'total_presensi'    => $hadirHariIni,
            'total_alpha'       => $terlambatBulanIni,
            'ketidakhadiran'    => $pendingIzinCount,
            'pendingIzinList'   => $pendingIzinList,
            'recentPresensi'    => $recentPresensi,
            'erpSummary'        => $erpSummary,
            'today'             => $today,
        ]);
    }
}
