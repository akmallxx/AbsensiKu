<?php

namespace Modules\Leave\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;
use Modules\Leave\Services\LeaveBalanceService;

class Leave extends BaseController
{
    public function allocate()
    {
        $year    = (int) ($this->request->getPost('year') ?: date('Y'));
        $service = new LeaveBalanceService();
        $created = $service->allocateForYear($year);

        AuditService::log('create', 'hr_leave_balances', $year, "Alokasi saldo cuti tahun {$year} ({$created} entri baru)");

        return redirect()->to(base_url('admin/ketidakhadiran?tahun=' . $year))
            ->with('success', "Alokasi cuti {$year} selesai ({$created} saldo baru ditambahkan).");
    }
}
