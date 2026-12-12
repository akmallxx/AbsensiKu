<?php

namespace Modules\Procurement\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;
use App\Core\CodeGeneratorService;

class Procurement extends BaseController
{
    public function index()
    {
        $db  = \Config\Database::connect();
        $prs = $db->table('proc_purchase_requests pr')
            ->select('pr.*, p.nama as requester_name')
            ->join('mst_pegawai p', 'p.id = pr.requester_pegawai_id', 'left')
            ->orderBy('pr.id', 'DESC')
            ->get()
            ->getResultArray();

        $pos = $db->table('proc_purchase_orders po')
            ->select('po.*, pt.name as vendor_name')
            ->join('fin_partners pt', 'pt.id = po.partner_id', 'left')
            ->orderBy('po.id', 'DESC')
            ->get()
            ->getResultArray();

        $vendors = $db->table('fin_partners')->whereIn('partner_type', ['vendor', 'both'])->orderBy('name', 'ASC')->get()->getResultArray();

        return view('Modules\Procurement\Views\index', [
            'title'   => 'Procurement (PR & PO)',
            'subtitle'=> 'Pengajuan pembelian internal, penerbitan Purchase Order, dan penerimaan barang.',
            'prs'     => $prs,
            'pos'     => $pos,
            'vendors' => $vendors,
        ]);
    }

    public function storePR()
    {
        $db   = \Config\Database::connect();
        $date = $this->request->getPost('request_date') ?: date('Y-m-d');
        $prNo = CodeGeneratorService::nextCode('proc_purchase_requests', 'pr_no', 'PR/' . date('Ym', strtotime($date)) . '/', 4, $db);

        $db->table('proc_purchase_requests')->insert([
            'pr_no'                => $prNo,
            'requester_pegawai_id' => (int) (session()->get('id_pegawai') ?: 1),
            'branch_id'            => erp_active_branch_id(),
            'request_date'         => $date,
            'title'                => trim((string) $this->request->getPost('title')),
            'estimated_total'      => (float) $this->request->getPost('estimated_total'),
            'status'               => 'pending',
            'created_at'           => date('Y-m-d H:i:s'),
            'updated_at'           => date('Y-m-d H:i:s'),
        ]);

        AuditService::log('create', 'proc_purchase_requests', $db->insertID(), 'Buat Purchase Request ' . $prNo);

        return redirect()->to(base_url('admin/procurement'))->with('success', "Purchase Request {$prNo} berhasil dibuat.");
    }

    public function updatePRStatus($id, $status)
    {
        $db     = \Config\Database::connect();
        $target = $status === 'approved' ? 'approved' : 'rejected';
        $db->table('proc_purchase_requests')->where('id', (int) $id)->update([
            'status'      => $target,
            'approved_by' => session()->get('user_id'),
            'approved_at' => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
        AuditService::log($target === 'approved' ? 'approve' : 'reject', 'proc_purchase_requests', $id, "PR #{$id} {$target}");

        return redirect()->to(base_url('admin/procurement'))->with('success', 'Status Purchase Request diperbarui.');
    }

    public function storePO()
    {
        $db       = \Config\Database::connect();
        $date     = $this->request->getPost('order_date') ?: date('Y-m-d');
        $poNo     = CodeGeneratorService::nextCode('proc_purchase_orders', 'po_no', 'PO/' . date('Ym', strtotime($date)) . '/', 4, $db);
        $qty      = max(1, (int) $this->request->getPost('qty'));
        $price    = (float) $this->request->getPost('unit_price');
        $subtotal = $qty * $price;
        $prId     = $this->request->getPost('pr_id') ? (int) $this->request->getPost('pr_id') : null;

        $db->transStart();
        $db->table('proc_purchase_orders')->insert([
            'po_no'        => $poNo,
            'pr_id'        => $prId,
            'partner_id'   => (int) $this->request->getPost('partner_id'),
            'branch_id'    => erp_active_branch_id(),
            'order_date'   => $date,
            'total_amount' => $subtotal,
            'status'       => 'ordered',
            'notes'        => trim((string) $this->request->getPost('notes')),
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);
        $poId = (int) $db->insertID();

        $db->table('proc_po_items')->insert([
            'po_id'      => $poId,
            'item_name'  => trim((string) $this->request->getPost('item_name')),
            'qty'        => $qty,
            'unit'       => trim((string) ($this->request->getPost('unit') ?: 'Unit')),
            'unit_price' => $price,
            'subtotal'   => $subtotal,
        ]);

        if ($prId) {
            $db->table('proc_purchase_requests')->where('id', $prId)->update(['status' => 'converted', 'updated_at' => date('Y-m-d H:i:s')]);
        }
        $db->transComplete();

        AuditService::log('create', 'proc_purchase_orders', $poId, 'Terbitkan PO ' . $poNo);

        return redirect()->to(base_url('admin/procurement'))->with('success', "Purchase Order {$poNo} berhasil dibuat.");
    }

    public function receivePO($id)
    {
        $db = \Config\Database::connect();
        $po = $db->table('proc_purchase_orders')->where('id', (int) $id)->get()->getRowArray();
        if (! $po || $po['status'] !== 'ordered') {
            return redirect()->back()->with('error', 'PO tidak ditemukan atau sudah diterima.');
        }

        $db->table('proc_purchase_orders')->where('id', (int) $id)->update([
            'status'      => 'received',
            'received_at' => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        // Auto-create AP Bill in Finance
        $billNo = CodeGeneratorService::nextCode('fin_bills', 'bill_no', 'BILL/' . date('Ym') . '/', 4, $db);
        $db->table('fin_bills')->insert([
            'bill_no'      => $billNo,
            'partner_id'   => $po['partner_id'],
            'po_id'        => $po['id'],
            'branch_id'    => $po['branch_id'],
            'bill_date'    => date('Y-m-d'),
            'due_date'     => date('Y-m-d', strtotime('+14 days')),
            'total_amount' => $po['total_amount'],
            'paid_amount'  => 0,
            'status'       => 'sent',
            'notes'        => 'Otomatis dari penerimaan ' . $po['po_no'],
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        AuditService::log('approve', 'proc_purchase_orders', $id, "PO {$po['po_no']} diterima, tagihan {$billNo} dibuat");

        return redirect()->to(base_url('admin/procurement'))->with('success', "PO {$po['po_no']} ditandai diterima dan Tagihan {$billNo} dibuat.");
    }
}
