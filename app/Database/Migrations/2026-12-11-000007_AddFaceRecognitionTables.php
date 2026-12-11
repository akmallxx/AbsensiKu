<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFaceRecognitionTables extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_pegawai'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'label'           => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'Wajah Utama'],
            'descriptor_json' => ['type' => 'TEXT'],
            'sample_image'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'enrolled_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('id_pegawai');
        $this->forge->addForeignKey('id_pegawai', 'mst_pegawai', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('hr_face_profiles', true);

        if ($this->db->tableExists('dat_presensi')) {
            $cols = [];
            if (! $this->db->fieldExists('face_verified', 'dat_presensi')) {
                $cols['face_verified'] = ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0];
            }
            if (! $this->db->fieldExists('face_confidence', 'dat_presensi')) {
                $cols['face_confidence'] = ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true];
            }
            if (! $this->db->fieldExists('liveness_passed', 'dat_presensi')) {
                $cols['liveness_passed'] = ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0];
            }
            if ($cols !== []) {
                $this->forge->addColumn('dat_presensi', $cols);
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('hr_face_profiles', true);

        if ($this->db->tableExists('dat_presensi')) {
            foreach (['face_verified', 'face_confidence', 'liveness_passed'] as $col) {
                if ($this->db->fieldExists($col, 'dat_presensi')) {
                    $this->forge->dropColumn('dat_presensi', $col);
                }
            }
        }
    }
}
