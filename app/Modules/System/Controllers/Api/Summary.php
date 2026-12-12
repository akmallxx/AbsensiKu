<?php

namespace Modules\System\Controllers\Api;

use App\Core\BaseApiController;

class Summary extends BaseApiController
{
    public function index()
    {
        if (! $this->validateApiKey()) {
            return $this->failUnauthorized('Token atau API key tidak valid.');
        }

        $db = \Config\Database::connect();

        return $this->respond([
            'status'  => 'ok',
            'company' => erp_company()['name'] ?? 'AbsensiKu ERP',
            'metrics' => [
                'employees'       => $db->table('mst_pegawai')->countAllResults(),
                'branches'        => $db->tableExists('org_branches') ? $db->table('org_branches')->countAllResults() : $db->table('mst_lokasi_presensi')->countAllResults(),
                'attendance_today'=> $db->table('dat_presensi')->where('tanggal_masuk', date('Y-m-d'))->countAllResults(),
                'pending_leaves'  => $db->table('dat_ketidakhadiran')->where('status_pengajuan', 'menunggu')->countAllResults(),
                'payroll_runs'    => $db->tableExists('pay_runs') ? $db->table('pay_runs')->countAllResults() : 0,
                'invoices'        => $db->tableExists('fin_invoices') ? $db->table('fin_invoices')->countAllResults() : 0,
                'assets'          => $db->tableExists('ast_assets') ? $db->table('ast_assets')->countAllResults() : 0,
            ],
            'timestamp' => date('c'),
        ]);
    }
}
