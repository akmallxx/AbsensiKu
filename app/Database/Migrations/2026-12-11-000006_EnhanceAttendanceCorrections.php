<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class EnhanceAttendanceCorrections extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('hr_attendance_corrections')) {
            return;
        }

        $cols = [];
        if (! $this->db->fieldExists('correction_type', 'hr_attendance_corrections')) {
            $cols['correction_type'] = [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'default'    => 'missed_both',
                'null'       => true,
            ];
        }
        if (! $this->db->fieldExists('evidence_file', 'hr_attendance_corrections')) {
            $cols['evidence_file'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ];
        }

        if ($cols !== []) {
            $this->forge->addColumn('hr_attendance_corrections', $cols);
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('hr_attendance_corrections')) {
            return;
        }

        foreach (['correction_type', 'evidence_file'] as $col) {
            if ($this->db->fieldExists($col, 'hr_attendance_corrections')) {
                $this->forge->dropColumn('hr_attendance_corrections', $col);
            }
        }
    }
}
