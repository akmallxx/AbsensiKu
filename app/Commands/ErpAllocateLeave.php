<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Modules\Leave\Services\LeaveBalanceService;

class ErpAllocateLeave extends BaseCommand
{
    protected $group       = 'ERP';
    protected $name        = 'erp:allocate-leave';
    protected $description = 'Alokasikan saldo cuti tahunan untuk seluruh pegawai aktif.';
    protected $usage       = 'erp:allocate-leave [year]';

    public function run(array $params)
    {
        $year    = isset($params[0]) && is_numeric($params[0]) ? (int) $params[0] : (int) date('Y');
        $service = new LeaveBalanceService();
        $created = $service->allocateForYear($year);

        CLI::write("Alokasi saldo cuti tahun {$year} selesai: {$created} baris baru dibuat.", 'green');
    }
}
