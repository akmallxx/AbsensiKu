<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ErpCoreRbacAndAudit extends Migration
{
    public function up()
    {
        // sys_roles
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'description' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'is_system' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('sys_roles', true);

        // sys_permissions
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'module' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'label' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->addKey('module');
        $this->forge->createTable('sys_permissions', true);

        // sys_role_permissions
        $this->forge->addField([
            'role_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'permission_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
        ]);
        $this->forge->addUniqueKey(['role_id', 'permission_id']);
        $this->forge->addForeignKey('role_id', 'sys_roles', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('permission_id', 'sys_permissions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('sys_role_permissions', true);

        // sys_user_roles
        $this->forge->addField([
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'role_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
        ]);
        $this->forge->addUniqueKey(['user_id', 'role_id']);
        $this->forge->addForeignKey('user_id', 'mst_users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('role_id', 'sys_roles', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('sys_user_roles', true);

        // sys_audit_logs
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'username' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'action' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'entity' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
            ],
            'entity_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
            ],
            'summary' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'old_values' => ['type' => 'TEXT', 'null' => true],
            'new_values' => ['type' => 'TEXT', 'null' => true],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['entity', 'entity_id']);
        $this->forge->addKey('user_id');
        $this->forge->addKey('created_at');
        $this->forge->createTable('sys_audit_logs', true);

        // sys_api_tokens
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'token_prefix' => [
                'type'       => 'VARCHAR',
                'constraint' => 16,
            ],
            'token_hash' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
            ],
            'abilities' => ['type' => 'TEXT', 'null' => true],
            'last_used_at' => ['type' => 'DATETIME', 'null' => true],
            'expires_at'   => ['type' => 'DATETIME', 'null' => true],
            'revoked_at'   => ['type' => 'DATETIME', 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('token_hash');
        $this->forge->addForeignKey('user_id', 'mst_users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('sys_api_tokens', true);

        // Extend mst_users with audit/profile metadata if missing
        $fieldsToAdd = [];
        if (! $this->db->fieldExists('email', 'mst_users')) {
            $fieldsToAdd['email'] = ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true];
        }
        if (! $this->db->fieldExists('last_login_at', 'mst_users')) {
            $fieldsToAdd['last_login_at'] = ['type' => 'DATETIME', 'null' => true];
        }
        if (! $this->db->fieldExists('created_at', 'mst_users')) {
            $fieldsToAdd['created_at'] = ['type' => 'DATETIME', 'null' => true];
        }
        if (! $this->db->fieldExists('updated_at', 'mst_users')) {
            $fieldsToAdd['updated_at'] = ['type' => 'DATETIME', 'null' => true];
        }
        if ($fieldsToAdd !== []) {
            $this->forge->addColumn('mst_users', $fieldsToAdd);
        }
    }

    public function down()
    {
        $this->forge->dropTable('sys_api_tokens', true);
        $this->forge->dropTable('sys_audit_logs', true);
        $this->forge->dropTable('sys_user_roles', true);
        $this->forge->dropTable('sys_role_permissions', true);
        $this->forge->dropTable('sys_permissions', true);
        $this->forge->dropTable('sys_roles', true);

        foreach (['email', 'last_login_at', 'created_at', 'updated_at'] as $col) {
            if ($this->db->fieldExists($col, 'mst_users')) {
                $this->forge->dropColumn('mst_users', $col);
            }
        }
    }
}
