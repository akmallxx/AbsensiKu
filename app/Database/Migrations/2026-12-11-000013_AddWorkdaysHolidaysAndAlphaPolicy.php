<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddWorkdaysHolidaysAndAlphaPolicy extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('org_companies')) {
            $cols = [];
            foreach ([
                'work_days'             => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => '1,2,3,4,5'],
                'payroll_alpha_mode'    => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'prorate'],
                'payroll_alpha_penalty' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            ] as $name => $spec) {
                if (! $this->db->fieldExists($name, 'org_companies')) {
                    $cols[$name] = $spec;
                }
            }
            if ($cols !== []) {
                $this->forge->addColumn('org_companies', $cols);
            }
        }

        if ($this->db->tableExists('mst_lokasi_presensi') && ! $this->db->fieldExists('work_days', 'mst_lokasi_presensi')) {
            $this->forge->addColumn('mst_lokasi_presensi', [
                'work_days' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            ]);
        }

        if (! $this->db->tableExists('hr_holidays')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'holiday_date' => ['type' => 'DATE'],
                'name'         => ['type' => 'VARCHAR', 'constraint' => 150],
                'branch_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'is_active'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('holiday_date');
            $this->forge->createTable('hr_holidays', true);
        }

        if ($this->db->tableExists('pay_runs')) {
            $cols = [];
            foreach ([
                'alpha_mode'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'prorate'],
                'alpha_penalty_per_day' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            ] as $name => $spec) {
                if (! $this->db->fieldExists($name, 'pay_runs')) {
                    $cols[$name] = $spec;
                }
            }
            if ($cols !== []) {
                $this->forge->addColumn('pay_runs', $cols);
            }
        }

        if ($this->db->tableExists('pay_run_items')) {
            $cols = [];
            foreach ([
                'working_days'    => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'alpha_days'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'leave_days'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'alpha_deduction' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            ] as $name => $spec) {
                if (! $this->db->fieldExists($name, 'pay_run_items')) {
                    $cols[$name] = $spec;
                }
            }
            if ($cols !== []) {
                $this->forge->addColumn('pay_run_items', $cols);
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('pay_run_items')) {
            foreach (['working_days', 'alpha_days', 'leave_days', 'alpha_deduction'] as $col) {
                if ($this->db->fieldExists($col, 'pay_run_items')) {
                    $this->forge->dropColumn('pay_run_items', $col);
                }
            }
        }
        if ($this->db->tableExists('pay_runs')) {
            foreach (['alpha_mode', 'alpha_penalty_per_day'] as $col) {
                if ($this->db->fieldExists($col, 'pay_runs')) {
                    $this->forge->dropColumn('pay_runs', $col);
                }
            }
        }
        if ($this->db->tableExists('hr_holidays')) {
            $this->forge->dropTable('hr_holidays', true);
        }
        if ($this->db->tableExists('mst_lokasi_presensi') && $this->db->fieldExists('work_days', 'mst_lokasi_presensi')) {
            $this->forge->dropColumn('mst_lokasi_presensi', 'work_days');
        }
        if ($this->db->tableExists('org_companies')) {
            foreach (['work_days', 'payroll_alpha_mode', 'payroll_alpha_penalty'] as $col) {
                if ($this->db->fieldExists($col, 'org_companies')) {
                    $this->forge->dropColumn('org_companies', $col);
                }
            }
        }
    }
}
