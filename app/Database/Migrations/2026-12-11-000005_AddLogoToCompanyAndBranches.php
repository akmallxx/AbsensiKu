<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLogoToCompanyAndBranches extends Migration
{
    public function up()
    {
        foreach (['mst_lokasi_presensi', 'org_branches', 'org_companies'] as $table) {
            if ($this->db->tableExists($table) && ! $this->db->fieldExists('logo', $table)) {
                $this->forge->addColumn($table, [
                    'logo' => [
                        'type'       => 'VARCHAR',
                        'constraint' => 255,
                        'null'       => true,
                    ],
                ]);
            }
        }
    }

    public function down()
    {
        foreach (['mst_lokasi_presensi', 'org_branches', 'org_companies'] as $table) {
            if ($this->db->tableExists($table) && $this->db->fieldExists('logo', $table)) {
                $this->forge->dropColumn($table, 'logo');
            }
        }
    }
}
