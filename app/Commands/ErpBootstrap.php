<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ErpBootstrap extends BaseCommand
{
    protected $group       = 'ERP';
    protected $name        = 'erp:bootstrap';
    protected $description = 'Jalankan ErpSeeder secara idempoten untuk data master RBAC, COA, Komponen Gaji, dan Cuti.';

    public function run(array $params)
    {
        $seeder = \Config\Database::seeder();
        $seeder->call('App\Database\Seeds\ErpSeeder');
        CLI::write('ErpSeeder berhasil dijalankan.', 'green');
    }
}
