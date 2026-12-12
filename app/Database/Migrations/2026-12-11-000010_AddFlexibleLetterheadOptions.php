<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFlexibleLetterheadOptions extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('org_companies')) {
            return;
        }

        $cols = [];
        if (! $this->db->fieldExists('letterhead_mode', 'org_companies')) {
            $cols['letterhead_mode'] = ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'text_left'];
        }
        if (! $this->db->fieldExists('letterhead_image', 'org_companies')) {
            $cols['letterhead_image'] = ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true];
        }
        if (! $this->db->fieldExists('letterhead_image_height', 'org_companies')) {
            $cols['letterhead_image_height'] = ['type' => 'INT', 'constraint' => 11, 'default' => 110];
        }

        if ($cols !== []) {
            $this->forge->addColumn('org_companies', $cols);
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('org_companies')) {
            return;
        }

        foreach (['letterhead_mode', 'letterhead_image', 'letterhead_image_height'] as $col) {
            if ($this->db->fieldExists($col, 'org_companies')) {
                $this->forge->dropColumn('org_companies', $col);
            }
        }
    }
}
