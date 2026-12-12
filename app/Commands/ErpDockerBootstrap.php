<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ErpDockerBootstrap extends BaseCommand
{
    protected $group       = 'ERP';
    protected $name        = 'erp:docker-bootstrap';
    protected $description = 'Jalankan migrasi dan inisialisasi data awal (UsersSeeder & ErpSeeder) secara aman dan idempoten untuk Docker.';

    public function run(array $params)
    {
        $db       = \Config\Database::connect();
        $isMySqli = strtolower((string) $db->DBDriver) === 'mysqli';
        $locked   = false;

        if ($isMySqli) {
            $lockRow = $db->query("SELECT GET_LOCK('absensiku_bootstrap', 60) AS lck")->getRowArray();
            if ((int) ($lockRow['lck'] ?? 0) !== 1) {
                CLI::error('Gagal memperoleh lock bootstrap database.');

                return EXIT_ERROR;
            }
            $locked = true;
        }

        try {
            $runner = service('migrations');
            $runner->clearCliMessages();
            $runner->setNamespace(null);

            if (! $runner->latest()) {
                CLI::error('Migrasi database gagal.');

                return EXIT_ERROR;
            }
            CLI::write('Migrasi database selesai.', 'green');

            $seeder = \Config\Database::seeder();
            $seeder->setSilent(true);

            if ($db->tableExists('mst_users') && $db->table('mst_users')->countAllResults() === 0) {
                $seeder->call('App\Database\Seeds\UsersSeeder');

                $adminUsername = trim((string) (getenv('ADMIN_USERNAME') ?: ($_ENV['ADMIN_USERNAME'] ?? '')));
                $adminPassword = (string) (getenv('ADMIN_PASSWORD') ?: ($_ENV['ADMIN_PASSWORD'] ?? ''));
                $updates       = [];

                if ($adminUsername !== '') {
                    $updates['username'] = substr($adminUsername, 0, 50);
                }
                if ($adminPassword !== '') {
                    $updates['password'] = password_hash($adminPassword, PASSWORD_DEFAULT);
                }
                if ($updates !== []) {
                    $db->table('mst_users')->where('username', 'adminjoe')->update($updates);
                }

                CLI::write('Data user awal berhasil dibuat.', 'green');
            }

            if ($db->tableExists('sys_roles') && $db->table('sys_roles')->countAllResults() === 0) {
                $seeder->call('App\Database\Seeds\ErpSeeder');
                CLI::write('Data master ERP awal berhasil dibuat.', 'green');
            }

            return EXIT_SUCCESS;
        } finally {
            if ($locked) {
                $db->query("SELECT RELEASE_LOCK('absensiku_bootstrap')");
            }
        }
    }
}
