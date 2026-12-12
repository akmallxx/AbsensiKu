<?php

namespace Modules\Finance\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;
use App\Core\CodeGeneratorService;
use Modules\Finance\Services\JournalService;

class Billing extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();

        $invoices = $db->table('fin_invoices i')
            ->select('i.*, p.name as partner_name')
            ->join('fin_partners p', 'p.id = i.partner_id')
            ->orderBy('i.id', 'DESC')
            ->get()
            ->getResultArray();

        $bills = $db->table('fin_bills b')
            ->select('b.*, p.name as partner_name')
            ->join('fin_partners p', 'p.id = b.partner_id')
            ->orderBy('b.id', 'DESC')
            ->get()
            ->getResultArray();

        $partners = $db->table('fin_partners')->orderBy('name', 'ASC')->get()->getResultArray();
        $accounts = $db->table('fin_accounts')->where('type', 'asset')->orderBy('code', 'ASC')->get()->getResultArray();

        return view('Modules\Finance\Views\billing', [
            'title'    => 'Invoice (AR), Tagihan (AP) & Partner',
            'subtitle' => 'Pengelolaan piutang pelanggan, hutang pemasok, pembayaran, dan direktori mitra bisnis.',
            'invoices' => $invoices,
            'bills'    => $bills,
            'partners' => $partners,
            'accounts' => $accounts,
        ]);
    }

    public function storePartner()
    {
        $db        = \Config\Database::connect();
        $partnerId = (int) $this->request->getPost('id');
        $payload   = [
            'name'         => trim((string) $this->request->getPost('name')),
            'partner_type' => $this->request->getPost('partner_type') ?: 'both',
            'pic_name'     => trim((string) $this->request->getPost('pic_name')) ?: null,
            'pic_title'    => trim((string) $this->request->getPost('pic_title')) ?: null,
            'email'        => trim((string) $this->request->getPost('email')),
            'phone'        => trim((string) $this->request->getPost('phone')),
            'address'      => trim((string) $this->request->getPost('address')),
            'tax_id'       => trim((string) $this->request->getPost('tax_id')),
        ];

        if ($partnerId > 0) {
            $db->table('fin_partners')->where('id', $partnerId)->update($payload);
            AuditService::log('update', 'fin_partners', $partnerId, 'Perbarui mitra bisnis ' . $payload['name']);
            $msg = 'Data partner berhasil diperbarui.';
        } else {
            $payload['code']       = CodeGeneratorService::nextCode('fin_partners', 'code', 'PTN-', 4, $db);
            $payload['created_at'] = date('Y-m-d H:i:s');
            $db->table('fin_partners')->insert($payload);
            AuditService::log('create', 'fin_partners', $db->insertID(), 'Tambah mitra bisnis ' . $payload['name']);
            $msg = 'Partner berhasil ditambahkan.';
        }

        return redirect()->to(base_url('admin/finance/invoices'))->with('success', $msg);
    }

    public function storeInvoice()
    {
        $db        = \Config\Database::connect();
        $issueDate = $this->request->getPost('issue_date') ?: date('Y-m-d');
        $invNo     = CodeGeneratorService::nextCode('fin_invoices', 'invoice_no', 'INV/' . date('Ym', strtotime($issueDate)) . '/', 4, $db);
        $amount    = (float) $this->request->getPost('total_amount');

        $db->table('fin_invoices')->insert([
            'invoice_no'   => $invNo,
            'partner_id'   => (int) $this->request->getPost('partner_id'),
            'branch_id'    => erp_active_branch_id(),
            'issue_date'   => $issueDate,
            'due_date'     => $this->request->getPost('due_date') ?: date('Y-m-d', strtotime('+14 days', strtotime($issueDate))),
            'total_amount' => $amount,
            'paid_amount'  => 0,
            'status'       => 'sent',
            'notes'        => trim((string) $this->request->getPost('notes')),
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);
        $invId = (int) $db->insertID();

        // Auto-post AR vs Revenue journal if COA accounts exist
        $arAcc  = $db->table('fin_accounts')->where('code', '1201')->get()->getRowArray();
        $revAcc = $db->table('fin_accounts')->where('code', '4101')->get()->getRowArray();
        if ($arAcc && $revAcc && $amount > 0) {
            JournalService::post($issueDate, 'Penerbitan ' . $invNo, 'invoice', $invId, [
                ['account_id' => $arAcc['id'], 'debit' => $amount, 'credit' => 0, 'memo' => $invNo],
                ['account_id' => $revAcc['id'], 'debit' => 0, 'credit' => $amount, 'memo' => $invNo],
            ], $db);
        }

        AuditService::log('create', 'fin_invoices', $invId, 'Terbitkan invoice ' . $invNo);

        return redirect()->to(base_url('admin/finance/invoices'))->with('success', "Invoice {$invNo} berhasil dibuat.");
    }

    public function storeBill()
    {
        $db       = \Config\Database::connect();
        $billDate = $this->request->getPost('bill_date') ?: date('Y-m-d');
        $billNo   = CodeGeneratorService::nextCode('fin_bills', 'bill_no', 'BILL/' . date('Ym', strtotime($billDate)) . '/', 4, $db);
        $amount   = (float) $this->request->getPost('total_amount');

        $db->table('fin_bills')->insert([
            'bill_no'      => $billNo,
            'partner_id'   => (int) $this->request->getPost('partner_id'),
            'branch_id'    => erp_active_branch_id(),
            'bill_date'    => $billDate,
            'due_date'     => $this->request->getPost('due_date') ?: date('Y-m-d', strtotime('+14 days', strtotime($billDate))),
            'total_amount' => $amount,
            'paid_amount'  => 0,
            'status'       => 'sent',
            'notes'        => trim((string) $this->request->getPost('notes')),
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);
        $billId = (int) $db->insertID();

        AuditService::log('create', 'fin_bills', $billId, 'Catat tagihan vendor ' . $billNo);

        return redirect()->to(base_url('admin/finance/invoices'))->with('success', "Tagihan {$billNo} berhasil dicatat.");
    }

    public function recordPayment()
    {
        $db         = \Config\Database::connect();
        $targetType = $this->request->getPost('target_type') === 'bill' ? 'bill' : 'invoice';
        $targetId   = (int) $this->request->getPost('target_id');
        $amount     = (float) $this->request->getPost('amount');
        $date       = $this->request->getPost('payment_date') ?: date('Y-m-d');
        $cashAccId  = (int) $this->request->getPost('account_id');

        $table = $targetType === 'invoice' ? 'fin_invoices' : 'fin_bills';
        $doc   = $db->table($table)->where('id', $targetId)->get()->getRowArray();
        if (! $doc || $amount <= 0) {
            return redirect()->back()->with('error', 'Dokumen atau nominal pembayaran tidak valid.');
        }

        $payNo = CodeGeneratorService::nextCode('fin_payments', 'payment_no', 'PAYM/' . date('Ym', strtotime($date)) . '/', 4, $db);
        $db->table('fin_payments')->insert([
            'payment_no'   => $payNo,
            'payment_type' => $targetType === 'invoice' ? 'inbound' : 'outbound',
            'target_type'  => $targetType,
            'target_id'    => $targetId,
            'account_id'   => $cashAccId,
            'payment_date' => $date,
            'amount'       => $amount,
            'method'       => $this->request->getPost('method') ?: 'Transfer Bank',
            'notes'        => trim((string) $this->request->getPost('notes')),
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        $newPaid = (float) $doc['paid_amount'] + $amount;
        $status  = $newPaid >= (float) $doc['total_amount'] ? 'paid' : 'partial';
        $db->table($table)->where('id', $targetId)->update([
            'paid_amount' => $newPaid,
            'status'      => $status,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        if ($targetType === 'invoice') {
            $arAcc = $db->table('fin_accounts')->where('code', '1201')->get()->getRowArray();
            if ($arAcc && $cashAccId) {
                JournalService::post($date, 'Pelunasan ' . $doc['invoice_no'], 'payment', $targetId, [
                    ['account_id' => $cashAccId, 'debit' => $amount, 'credit' => 0, 'memo' => $payNo],
                    ['account_id' => $arAcc['id'], 'debit' => 0, 'credit' => $amount, 'memo' => $payNo],
                ], $db);
            }
        } else {
            $apAcc = $db->table('fin_accounts')->where('code', '2101')->get()->getRowArray();
            if ($apAcc && $cashAccId) {
                JournalService::post($date, 'Pembayaran ' . $doc['bill_no'], 'payment', $targetId, [
                    ['account_id' => $apAcc['id'], 'debit' => $amount, 'credit' => 0, 'memo' => $payNo],
                    ['account_id' => $cashAccId, 'debit' => 0, 'credit' => $amount, 'memo' => $payNo],
                ], $db);
            }
        }

        AuditService::log('create', 'fin_payments', $db->insertID(), "Catat pembayaran {$payNo}");

        return redirect()->to(base_url('admin/finance/invoices'))->with('success', "Pembayaran {$payNo} berhasil dicatat.");
    }

    public function printInvoice($id)
    {
        return $this->renderPrintDocument('invoice', (int) $id);
    }

    public function printBill($id)
    {
        return $this->renderPrintDocument('bill', (int) $id);
    }

    private function renderPrintDocument(string $docType, int $id)
    {
        $db    = \Config\Database::connect();
        $table = $docType === 'invoice' ? 'fin_invoices' : 'fin_bills';

        $doc = $db->table($table . ' d')
            ->select('d.*, p.name as partner_name, p.pic_name as partner_pic_name, p.pic_title as partner_pic_title, p.address as partner_address, p.email as partner_email, p.phone as partner_phone, p.tax_id as partner_tax_id')
            ->join('fin_partners p', 'p.id = d.partner_id', 'left')
            ->where('d.id', $id)
            ->get()
            ->getRowArray();

        if (! $doc) {
            return redirect()->to(base_url('admin/finance/invoices'))->with('error', 'Dokumen tidak ditemukan.');
        }

        $payments = $db->table('fin_payments')
            ->where('target_type', $docType)
            ->where('target_id', $id)
            ->orderBy('payment_date', 'ASC')
            ->get()
            ->getResultArray();

        $docNo = $docType === 'invoice' ? $doc['invoice_no'] : $doc['bill_no'];

        return view('Modules\Finance\Views\print_document', [
            'title'          => 'Cetak ' . $docNo,
            'hidePageHeader' => true,
            'docType'        => $docType,
            'doc'            => $doc,
            'payments'       => $payments,
            'company'        => erp_company(),
            'signer'         => erp_default_signer('finance'),
        ]);
    }
}
