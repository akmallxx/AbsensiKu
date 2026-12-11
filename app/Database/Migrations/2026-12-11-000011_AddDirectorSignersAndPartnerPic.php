<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDirectorSignersAndPartnerPic extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('org_companies')) {
            $companyCols = [];
            $defs = [
                'director_name'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'director_title'    => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'nib'               => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'deed_number'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'bank_name'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'bank_account_no'   => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'bank_account_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'stamp_image'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            ];
            foreach ($defs as $name => $spec) {
                if (! $this->db->fieldExists($name, 'org_companies')) {
                    $companyCols[$name] = $spec;
                }
            }
            if ($companyCols !== []) {
                $this->forge->addColumn('org_companies', $companyCols);
            }
        }

        if (! $this->db->tableExists('org_signers')) {
            $this->forge->addField([
                'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'pegawai_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'name'            => ['type' => 'VARCHAR', 'constraint' => 150],
                'title'           => ['type' => 'VARCHAR', 'constraint' => 150],
                'identity_no'     => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'role_scope'      => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'all'],
                'signature_image' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'is_default'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('org_signers', true);
        }

        if ($this->db->tableExists('fin_partners')) {
            $partnerCols = [];
            if (! $this->db->fieldExists('pic_name', 'fin_partners')) {
                $partnerCols['pic_name'] = ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true];
            }
            if (! $this->db->fieldExists('pic_title', 'fin_partners')) {
                $partnerCols['pic_title'] = ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true];
            }
            if ($partnerCols !== []) {
                $this->forge->addColumn('fin_partners', $partnerCols);
            }
        }

        if ($this->db->tableExists('doc_documents')) {
            $docCols = [];
            $defs = [
                'party_two_rep_name'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'show_stamp'             => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'show_materai'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'signer_signature_image' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            ];
            foreach ($defs as $name => $spec) {
                if (! $this->db->fieldExists($name, 'doc_documents')) {
                    $docCols[$name] = $spec;
                }
            }
            if ($docCols !== []) {
                $this->forge->addColumn('doc_documents', $docCols);
            }
        }

        // Backfill director_name & initial org_signers row from existing company signer settings
        if ($this->db->tableExists('org_companies')) {
            $company = $this->db->table('org_companies')->orderBy('id', 'ASC')->get()->getRowArray();
            if ($company) {
                $signerName  = trim((string) ($company['signer_name'] ?? ''));
                $signerTitle = trim((string) ($company['signer_title'] ?? '')) ?: 'Direktur Utama';
                if ($signerName !== '' && empty($company['director_name'])) {
                    $this->db->table('org_companies')
                        ->where('id', $company['id'])
                        ->update([
                            'director_name'  => $signerName,
                            'director_title' => $signerTitle,
                        ]);
                }

                if ($signerName !== '' && $this->db->tableExists('org_signers') && $this->db->table('org_signers')->countAllResults() === 0) {
                    $now = date('Y-m-d H:i:s');
                    $this->db->table('org_signers')->insert([
                        'name'       => $signerName,
                        'title'      => $signerTitle,
                        'role_scope' => 'all',
                        'is_default' => 1,
                        'is_active'  => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        if (class_exists(\Modules\Documents\Services\DocumentTemplateService::class)) {
            \Modules\Documents\Services\DocumentTemplateService::syncDefaultSchemas($this->db);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('doc_documents')) {
            foreach (['party_two_rep_name', 'show_stamp', 'show_materai', 'signer_signature_image'] as $col) {
                if ($this->db->fieldExists($col, 'doc_documents')) {
                    $this->forge->dropColumn('doc_documents', $col);
                }
            }
        }

        if ($this->db->tableExists('fin_partners')) {
            foreach (['pic_name', 'pic_title'] as $col) {
                if ($this->db->fieldExists($col, 'fin_partners')) {
                    $this->forge->dropColumn('fin_partners', $col);
                }
            }
        }

        if ($this->db->tableExists('org_signers')) {
            $this->forge->dropTable('org_signers', true);
        }

        if ($this->db->tableExists('org_companies')) {
            foreach (['director_name', 'director_title', 'nib', 'deed_number', 'bank_name', 'bank_account_no', 'bank_account_name', 'stamp_image'] as $col) {
                if ($this->db->fieldExists($col, 'org_companies')) {
                    $this->forge->dropColumn('org_companies', $col);
                }
            }
        }
    }
}
