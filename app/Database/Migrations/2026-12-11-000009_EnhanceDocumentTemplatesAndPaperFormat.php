<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use Modules\Documents\Services\DocumentTemplateService;

class EnhanceDocumentTemplatesAndPaperFormat extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('doc_templates')) {
            $cols = [];
            if (! $this->db->fieldExists('fields_schema_json', 'doc_templates')) {
                $cols['fields_schema_json'] = ['type' => 'TEXT', 'null' => true];
            }
            if (! $this->db->fieldExists('paper_size', 'doc_templates')) {
                $cols['paper_size'] = ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'A4'];
            }
            if (! $this->db->fieldExists('font_family', 'doc_templates')) {
                $cols['font_family'] = ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'serif'];
            }
            if (! $this->db->fieldExists('signature_mode', 'doc_templates')) {
                $cols['signature_mode'] = ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'dual'];
            }
            if ($cols !== []) {
                $this->forge->addColumn('doc_templates', $cols);
            }
        }

        if ($this->db->tableExists('doc_documents')) {
            $cols = [];
            if (! $this->db->fieldExists('custom_fields_json', 'doc_documents')) {
                $cols['custom_fields_json'] = ['type' => 'TEXT', 'null' => true];
            }
            if (! $this->db->fieldExists('paper_size', 'doc_documents')) {
                $cols['paper_size'] = ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'A4'];
            }
            if (! $this->db->fieldExists('font_family', 'doc_documents')) {
                $cols['font_family'] = ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'serif'];
            }
            if (! $this->db->fieldExists('signature_mode', 'doc_documents')) {
                $cols['signature_mode'] = ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'dual'];
            }
            if ($cols !== []) {
                $this->forge->addColumn('doc_documents', $cols);
            }
        }

        DocumentTemplateService::syncDefaultSchemas($this->db);
    }

    public function down()
    {
        if ($this->db->tableExists('doc_documents')) {
            foreach (['custom_fields_json', 'paper_size', 'font_family', 'signature_mode'] as $col) {
                if ($this->db->fieldExists($col, 'doc_documents')) {
                    $this->forge->dropColumn('doc_documents', $col);
                }
            }
        }

        if ($this->db->tableExists('doc_templates')) {
            foreach (['fields_schema_json', 'paper_size', 'font_family', 'signature_mode'] as $col) {
                if ($this->db->fieldExists($col, 'doc_templates')) {
                    $this->forge->dropColumn('doc_templates', $col);
                }
            }
        }
    }
}
