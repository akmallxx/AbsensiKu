<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDocumentsLetterheadAndRbacPermissions extends Migration
{
    public function up()
    {
        // 1. Letterhead settings columns on org_companies
        if ($this->db->tableExists('org_companies')) {
            $cols = [];
            $defs = [
                'header_title'    => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
                'header_subtitle' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'website'         => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'city'            => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'signer_name'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'signer_title'    => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'footer_note'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'show_logo'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            ];
            foreach ($defs as $name => $spec) {
                if (! $this->db->fieldExists($name, 'org_companies')) {
                    $cols[$name] = $spec;
                }
            }
            if ($cols !== []) {
                $this->forge->addColumn('org_companies', $cols);
            }
        }

        // 2. Document templates table
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'          => ['type' => 'VARCHAR', 'constraint' => 40],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 150],
            'category'      => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'agreement'],
            'number_prefix' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'DOC/'],
            'default_title' => ['type' => 'VARCHAR', 'constraint' => 200],
            'body_html'     => ['type' => 'TEXT'],
            'is_system'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('doc_templates', true);

        // 3. Generated formal documents table
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'doc_number'        => ['type' => 'VARCHAR', 'constraint' => 60],
            'template_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'category'          => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'agreement'],
            'title'             => ['type' => 'VARCHAR', 'constraint' => 200],
            'partner_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'pegawai_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'branch_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'issue_date'        => ['type' => 'DATE'],
            'effective_date'    => ['type' => 'DATE', 'null' => true],
            'end_date'          => ['type' => 'DATE', 'null' => true],
            'party_two_name'    => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'party_two_role'    => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'party_two_address' => ['type' => 'TEXT', 'null' => true],
            'party_two_tax_id'  => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'signer_name'       => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'signer_title'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'city'              => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'contract_value'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'rendered_body'     => ['type' => 'TEXT'],
            'status'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'draft'],
            'created_by'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('doc_number');
        $this->forge->addKey('category');
        $this->forge->createTable('doc_documents', true);

        // 4. Seed Document RBAC permissions & default templates if tables exist
        if ($this->db->tableExists('sys_permissions')) {
            $newPerms = [
                ['code' => 'documents.view',       'module' => 'Documents', 'label' => 'Lihat Arsip & Cetak Dokumen'],
                ['code' => 'documents.manage',     'module' => 'Documents', 'label' => 'Buat Dokumen & Kelola Template'],
                ['code' => 'documents.letterhead', 'module' => 'Documents', 'label' => 'Atur Kop Surat & Penandatangan'],
            ];
            foreach ($newPerms as $perm) {
                if (! $this->db->table('sys_permissions')->where('code', $perm['code'])->get()->getRowArray()) {
                    $this->db->table('sys_permissions')->insert($perm);
                }
            }
        }

        \Modules\Documents\Services\DocumentTemplateService::seedDefaults($this->db);
    }

    public function down()
    {
        $this->forge->dropTable('doc_documents', true);
        $this->forge->dropTable('doc_templates', true);

        if ($this->db->tableExists('org_companies')) {
            foreach (['header_title', 'header_subtitle', 'website', 'city', 'signer_name', 'signer_title', 'footer_note', 'show_logo'] as $col) {
                if ($this->db->fieldExists($col, 'org_companies')) {
                    $this->forge->dropColumn('org_companies', $col);
                }
            }
        }
    }
}
