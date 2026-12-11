<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ErpPayrollAndReimbursements extends Migration
{
    public function up()
    {
        // pay_components
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 30],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 120],
            'type'           => ['type' => 'VARCHAR', 'constraint' => 20], // earning | deduction
            'default_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'is_taxable'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('pay_components', true);

        // pay_employee_salaries
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_pegawai'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'component_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'amount'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['id_pegawai', 'component_id']);
        $this->forge->addForeignKey('id_pegawai', 'mst_pegawai', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('component_id', 'pay_components', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('pay_employee_salaries', true);

        // pay_runs
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'run_code'        => ['type' => 'VARCHAR', 'constraint' => 40],
            'period_month'    => ['type' => 'INT', 'constraint' => 2],
            'period_year'     => ['type' => 'INT', 'constraint' => 4],
            'branch_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'draft'],
            'total_gross'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'total_deduction' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'total_net'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'notes'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'locked_at'       => ['type' => 'DATETIME', 'null' => true],
            'paid_at'         => ['type' => 'DATETIME', 'null' => true],
            'created_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('run_code');
        $this->forge->createTable('pay_runs', true);

        // pay_run_items
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'payroll_run_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'id_pegawai'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'base_salary'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'allowances'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'overtime_pay'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'reimbursement_pay'=> ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'deductions'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'net_pay'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'attendance_days'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'late_count'       => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'overtime_minutes' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'breakdown_json'   => ['type' => 'TEXT', 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('payroll_run_id', 'pay_runs', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('id_pegawai', 'mst_pegawai', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('pay_run_items', true);

        // pay_reimbursements
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'claim_number'   => ['type' => 'VARCHAR', 'constraint' => 40],
            'id_pegawai'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'category'       => ['type' => 'VARCHAR', 'constraint' => 80],
            'claim_date'     => ['type' => 'DATE'],
            'amount'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'description'    => ['type' => 'VARCHAR', 'constraint' => 255],
            'receipt_file'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'payroll_run_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'approved_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'approved_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('claim_number');
        $this->forge->addForeignKey('id_pegawai', 'mst_pegawai', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('pay_reimbursements', true);
    }

    public function down()
    {
        $this->forge->dropTable('pay_reimbursements', true);
        $this->forge->dropTable('pay_run_items', true);
        $this->forge->dropTable('pay_runs', true);
        $this->forge->dropTable('pay_employee_salaries', true);
        $this->forge->dropTable('pay_components', true);
    }
}
