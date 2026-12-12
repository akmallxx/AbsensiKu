<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ErpFinanceProcurementAssets extends Migration
{
    public function up()
    {
        // fin_accounts
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 20],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'type'           => ['type' => 'VARCHAR', 'constraint' => 20], // asset, liability, equity, revenue, expense
            'normal_balance' => ['type' => 'VARCHAR', 'constraint' => 10], // debit, credit
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('fin_accounts', true);

        // fin_journals
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'journal_no'     => ['type' => 'VARCHAR', 'constraint' => 40],
            'journal_date'   => ['type' => 'DATE'],
            'reference_type' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'manual'],
            'reference_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'description'    => ['type' => 'VARCHAR', 'constraint' => 255],
            'total_debit'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'total_credit'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'posted'],
            'created_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('journal_no');
        $this->forge->createTable('fin_journals', true);

        // fin_journal_lines
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'journal_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'account_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'debit'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'credit'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'memo'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('journal_id', 'fin_journals', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('account_id', 'fin_accounts', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('fin_journal_lines', true);

        // fin_partners (clients & vendors)
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'         => ['type' => 'VARCHAR', 'constraint' => 30],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 150],
            'partner_type' => ['type' => 'VARCHAR', 'constraint' => 20], // client, vendor, both
            'email'        => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'phone'        => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'address'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'tax_id'       => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('fin_partners', true);

        // fin_invoices (AR)
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'invoice_no'   => ['type' => 'VARCHAR', 'constraint' => 40],
            'partner_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'branch_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'issue_date'   => ['type' => 'DATE'],
            'due_date'     => ['type' => 'DATE'],
            'total_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'paid_amount'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'sent'],
            'notes'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('invoice_no');
        $this->forge->addForeignKey('partner_id', 'fin_partners', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('fin_invoices', true);

        // fin_bills (AP)
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'bill_no'      => ['type' => 'VARCHAR', 'constraint' => 40],
            'partner_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'po_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'branch_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'bill_date'    => ['type' => 'DATE'],
            'due_date'     => ['type' => 'DATE'],
            'total_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'paid_amount'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'sent'],
            'notes'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('bill_no');
        $this->forge->addForeignKey('partner_id', 'fin_partners', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('fin_bills', true);

        // fin_payments
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'payment_no'   => ['type' => 'VARCHAR', 'constraint' => 40],
            'payment_type' => ['type' => 'VARCHAR', 'constraint' => 20], // inbound | outbound
            'target_type'  => ['type' => 'VARCHAR', 'constraint' => 20], // invoice | bill
            'target_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'account_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'payment_date' => ['type' => 'DATE'],
            'amount'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'method'       => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Transfer Bank'],
            'notes'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('payment_no');
        $this->forge->createTable('fin_payments', true);

        // proc_purchase_requests
        $this->forge->addField([
            'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'pr_no'                => ['type' => 'VARCHAR', 'constraint' => 40],
            'requester_pegawai_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'branch_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'request_date'         => ['type' => 'DATE'],
            'title'                => ['type' => 'VARCHAR', 'constraint' => 200],
            'estimated_total'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'status'               => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'approved_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'approved_at'          => ['type' => 'DATETIME', 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('pr_no');
        $this->forge->createTable('proc_purchase_requests', true);

        // proc_purchase_orders
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'po_no'        => ['type' => 'VARCHAR', 'constraint' => 40],
            'pr_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'partner_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'branch_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'order_date'   => ['type' => 'DATE'],
            'total_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'ordered'],
            'received_at'  => ['type' => 'DATETIME', 'null' => true],
            'notes'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('po_no');
        $this->forge->addForeignKey('partner_id', 'fin_partners', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('proc_purchase_orders', true);

        // proc_po_items
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'po_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'item_name'  => ['type' => 'VARCHAR', 'constraint' => 150],
            'qty'        => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'unit'       => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Unit'],
            'unit_price' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'subtotal'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('po_id', 'proc_purchase_orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('proc_po_items', true);

        // ast_assets
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'asset_code'       => ['type' => 'VARCHAR', 'constraint' => 40],
            'name'             => ['type' => 'VARCHAR', 'constraint' => 150],
            'category'         => ['type' => 'VARCHAR', 'constraint' => 80],
            'serial_number'    => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'branch_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'purchase_date'    => ['type' => 'DATE', 'null' => true],
            'purchase_value'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'condition_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'baik'],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'tersedia'],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('asset_code');
        $this->forge->createTable('ast_assets', true);

        // ast_asset_assignments
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'asset_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'id_pegawai'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'assigned_at' => ['type' => 'DATE'],
            'returned_at' => ['type' => 'DATE', 'null' => true],
            'notes'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('asset_id', 'ast_assets', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('id_pegawai', 'mst_pegawai', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('ast_asset_assignments', true);

        // inv_items & inv_stock_movements
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'sku'           => ['type' => 'VARCHAR', 'constraint' => 40],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 150],
            'category'      => ['type' => 'VARCHAR', 'constraint' => 80],
            'unit'          => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Pcs'],
            'stock_qty'     => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'reorder_level' => ['type' => 'INT', 'constraint' => 11, 'default' => 5],
            'branch_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('sku');
        $this->forge->createTable('inv_items', true);

        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'item_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'movement_type' => ['type' => 'VARCHAR', 'constraint' => 20], // in, out, adjust
            'qty'           => ['type' => 'INT', 'constraint' => 11],
            'reference'     => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'notes'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('item_id', 'inv_items', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('inv_stock_movements', true);
    }

    public function down()
    {
        $this->forge->dropTable('inv_stock_movements', true);
        $this->forge->dropTable('inv_items', true);
        $this->forge->dropTable('ast_asset_assignments', true);
        $this->forge->dropTable('ast_assets', true);
        $this->forge->dropTable('proc_po_items', true);
        $this->forge->dropTable('proc_purchase_orders', true);
        $this->forge->dropTable('proc_purchase_requests', true);
        $this->forge->dropTable('fin_payments', true);
        $this->forge->dropTable('fin_bills', true);
        $this->forge->dropTable('fin_invoices', true);
        $this->forge->dropTable('fin_partners', true);
        $this->forge->dropTable('fin_journal_lines', true);
        $this->forge->dropTable('fin_journals', true);
        $this->forge->dropTable('fin_accounts', true);
    }
}
