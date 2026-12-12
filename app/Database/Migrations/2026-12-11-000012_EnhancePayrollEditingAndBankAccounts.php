<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class EnhancePayrollEditingAndBankAccounts extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('mst_pegawai')) {
            $cols = [];
            foreach ([
                'bank_name'         => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'bank_account_no'   => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'bank_account_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            ] as $name => $spec) {
                if (! $this->db->fieldExists($name, 'mst_pegawai')) {
                    $cols[$name] = $spec;
                }
            }
            if ($cols !== []) {
                $this->forge->addColumn('mst_pegawai', $cols);
            }
        }

        if ($this->db->tableExists('org_companies') && ! $this->db->fieldExists('payroll_late_penalty', 'org_companies')) {
            $this->forge->addColumn('org_companies', [
                'payroll_late_penalty' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 25000],
            ]);
        }

        if ($this->db->tableExists('pay_components') && ! $this->db->fieldExists('is_basic', 'pay_components')) {
            $this->forge->addColumn('pay_components', [
                'is_basic' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            ]);
            $this->db->table('pay_components')->where('code', 'BASIC')->update(['is_basic' => 1]);
        }

        if ($this->db->tableExists('pay_runs') && ! $this->db->fieldExists('late_penalty_per_day', 'pay_runs')) {
            $this->forge->addColumn('pay_runs', [
                'late_penalty_per_day' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 25000],
            ]);
        }

        if ($this->db->tableExists('pay_run_items')) {
            $cols = [];
            foreach ([
                'adjustment_earning'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'adjustment_deduction' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'adjustment_notes'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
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
            foreach (['adjustment_earning', 'adjustment_deduction', 'adjustment_notes'] as $col) {
                if ($this->db->fieldExists($col, 'pay_run_items')) {
                    $this->forge->dropColumn('pay_run_items', $col);
                }
            }
        }
        if ($this->db->tableExists('pay_runs') && $this->db->fieldExists('late_penalty_per_day', 'pay_runs')) {
            $this->forge->dropColumn('pay_runs', 'late_penalty_per_day');
        }
        if ($this->db->tableExists('pay_components') && $this->db->fieldExists('is_basic', 'pay_components')) {
            $this->forge->dropColumn('pay_components', 'is_basic');
        }
        if ($this->db->tableExists('org_companies') && $this->db->fieldExists('payroll_late_penalty', 'org_companies')) {
            $this->forge->dropColumn('org_companies', 'payroll_late_penalty');
        }
        if ($this->db->tableExists('mst_pegawai')) {
            foreach (['bank_name', 'bank_account_no', 'bank_account_name'] as $col) {
                if ($this->db->fieldExists($col, 'mst_pegawai')) {
                    $this->forge->dropColumn('mst_pegawai', $col);
                }
            }
        }
    }
}
