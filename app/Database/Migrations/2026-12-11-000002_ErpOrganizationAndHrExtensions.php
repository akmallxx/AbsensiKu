<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ErpOrganizationAndHrExtensions extends Migration
{
    public function up()
    {
        // org_companies (single-company settings)
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 150],
            'legal_name' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'tax_id'     => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'email'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'phone'      => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'address'    => ['type' => 'TEXT', 'null' => true],
            'currency'   => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'IDR'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('org_companies', true);

        // org_branches (multi-branch ready)
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'company_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'code'            => ['type' => 'VARCHAR', 'constraint' => 30],
            'name'            => ['type' => 'VARCHAR', 'constraint' => 150],
            'address'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_headquarters' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->addForeignKey('company_id', 'org_companies', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('org_branches', true);

        // org_departments
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'branch_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'code'            => ['type' => 'VARCHAR', 'constraint' => 30],
            'name'            => ['type' => 'VARCHAR', 'constraint' => 120],
            'head_pegawai_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('org_departments', true);

        // Extend mst_pegawai
        $pegawaiCols = [];
        if (! $this->db->fieldExists('id_jabatan', 'mst_pegawai')) {
            $pegawaiCols['id_jabatan'] = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true];
        }
        if (! $this->db->fieldExists('id_department', 'mst_pegawai')) {
            $pegawaiCols['id_department'] = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true];
        }
        if (! $this->db->fieldExists('id_branch', 'mst_pegawai')) {
            $pegawaiCols['id_branch'] = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true];
        }
        if (! $this->db->fieldExists('manager_id', 'mst_pegawai')) {
            $pegawaiCols['manager_id'] = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true];
        }
        if (! $this->db->fieldExists('email', 'mst_pegawai')) {
            $pegawaiCols['email'] = ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true];
        }
        if (! $this->db->fieldExists('employment_status', 'mst_pegawai')) {
            $pegawaiCols['employment_status'] = ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'PKWTT', 'null' => true];
        }
        if (! $this->db->fieldExists('join_date', 'mst_pegawai')) {
            $pegawaiCols['join_date'] = ['type' => 'DATE', 'null' => true];
        }
        if ($pegawaiCols !== []) {
            $this->forge->addColumn('mst_pegawai', $pegawaiCols);
        }

        // hr_contracts
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_pegawai'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'contract_number' => ['type' => 'VARCHAR', 'constraint' => 60],
            'contract_type'   => ['type' => 'VARCHAR', 'constraint' => 30],
            'start_date'      => ['type' => 'DATE'],
            'end_date'        => ['type' => 'DATE', 'null' => true],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'notes'           => ['type' => 'TEXT', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('id_pegawai', 'mst_pegawai', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('hr_contracts', true);

        // hr_shifts
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'branch_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'code'          => ['type' => 'VARCHAR', 'constraint' => 30],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 100],
            'start_time'    => ['type' => 'TIME'],
            'end_time'      => ['type' => 'TIME'],
            'grace_minutes' => ['type' => 'INT', 'constraint' => 11, 'default' => 10],
            'is_default'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('hr_shifts', true);

        // hr_employee_shifts
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_pegawai'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'shift_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'effective_from' => ['type' => 'DATE'],
            'effective_to'   => ['type' => 'DATE', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('id_pegawai', 'mst_pegawai', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('shift_id', 'hr_shifts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('hr_employee_shifts', true);

        // hr_leave_types & hr_leave_balances (completing SaldoCuti capability)
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'         => ['type' => 'VARCHAR', 'constraint' => 30],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 100],
            'default_days' => ['type' => 'INT', 'constraint' => 11, 'default' => 12],
            'is_paid'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('hr_leave_types', true);

        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_pegawai'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'leave_type_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'year'           => ['type' => 'INT', 'constraint' => 4],
            'allocated_days' => ['type' => 'INT', 'constraint' => 11, 'default' => 12],
            'used_days'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['id_pegawai', 'leave_type_id', 'year']);
        $this->forge->addForeignKey('id_pegawai', 'mst_pegawai', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('leave_type_id', 'hr_leave_types', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('hr_leave_balances', true);

        // hr_overtimes
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_pegawai'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'work_date'   => ['type' => 'DATE'],
            'start_time'  => ['type' => 'TIME'],
            'end_time'    => ['type' => 'TIME'],
            'minutes'     => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'reason'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'status'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'approved_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'approved_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('id_pegawai', 'mst_pegawai', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('hr_overtimes', true);

        // hr_attendance_corrections
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_pegawai'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'work_date'     => ['type' => 'DATE'],
            'requested_in'  => ['type' => 'TIME'],
            'requested_out' => ['type' => 'TIME', 'null' => true],
            'reason'        => ['type' => 'VARCHAR', 'constraint' => 255],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'approved_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'approved_at'   => ['type' => 'DATETIME', 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('id_pegawai', 'mst_pegawai', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('hr_attendance_corrections', true);
    }

    public function down()
    {
        $this->forge->dropTable('hr_attendance_corrections', true);
        $this->forge->dropTable('hr_overtimes', true);
        $this->forge->dropTable('hr_leave_balances', true);
        $this->forge->dropTable('hr_leave_types', true);
        $this->forge->dropTable('hr_employee_shifts', true);
        $this->forge->dropTable('hr_shifts', true);
        $this->forge->dropTable('hr_contracts', true);
        $this->forge->dropTable('org_departments', true);
        $this->forge->dropTable('org_branches', true);
        $this->forge->dropTable('org_companies', true);

        foreach (['id_jabatan', 'id_department', 'id_branch', 'manager_id', 'email', 'employment_status', 'join_date'] as $col) {
            if ($this->db->fieldExists($col, 'mst_pegawai')) {
                $this->forge->dropColumn('mst_pegawai', $col);
            }
        }
    }
}
