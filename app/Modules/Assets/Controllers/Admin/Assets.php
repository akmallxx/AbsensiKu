<?php

namespace Modules\Assets\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;
use App\Core\CodeGeneratorService;
use Modules\Pegawai\Models\PegawaiModel;

class Assets extends BaseController
{
    public function index()
    {
        $db     = \Config\Database::connect();
        $assets = $db->table('ast_assets a')
            ->select('a.*, b.name as branch_name, p.nama as holder_name, aa.id as active_assignment_id')
            ->join('org_branches b', 'b.id = a.branch_id', 'left')
            ->join('ast_asset_assignments aa', 'aa.asset_id = a.id AND aa.returned_at IS NULL', 'left')
            ->join('mst_pegawai p', 'p.id = aa.id_pegawai', 'left')
            ->orderBy('a.id', 'DESC')
            ->get()
            ->getResultArray();

        $items = $db->table('inv_items i')
            ->select('i.*, b.name as branch_name')
            ->join('org_branches b', 'b.id = i.branch_id', 'left')
            ->orderBy('i.name', 'ASC')
            ->get()
            ->getResultArray();

        $movements = $db->table('inv_stock_movements m')
            ->select('m.*, i.sku, i.name as item_name')
            ->join('inv_items i', 'i.id = m.item_id')
            ->orderBy('m.id', 'DESC')
            ->limit(25)
            ->get()
            ->getResultArray();

        return view('Modules\Assets\Views\index', [
            'title'       => 'Aset & Inventaris Perusahaan',
            'subtitle'    => 'Pelacakan aset tetap (serah terima ke pegawai) dan stok barang operasional.',
            'assets'      => $assets,
            'items'       => $items,
            'movements'   => $movements,
            'pegawaiList' => (new PegawaiModel())->orderBy('nama', 'ASC')->findAll(),
            'branches'    => erp_branches(),
        ]);
    }

    public function storeAsset()
    {
        $db   = \Config\Database::connect();
        $code = CodeGeneratorService::nextCode('ast_assets', 'asset_code', 'AST-', 4, $db);

        $db->table('ast_assets')->insert([
            'asset_code'       => $code,
            'name'             => trim((string) $this->request->getPost('name')),
            'category'         => trim((string) $this->request->getPost('category')),
            'serial_number'    => trim((string) $this->request->getPost('serial_number')),
            'branch_id'        => $this->request->getPost('branch_id') ? (int) $this->request->getPost('branch_id') : erp_active_branch_id(),
            'purchase_date'    => $this->request->getPost('purchase_date') ?: date('Y-m-d'),
            'purchase_value'   => (float) $this->request->getPost('purchase_value'),
            'condition_status' => 'baik',
            'status'           => 'tersedia',
            'created_at'       => date('Y-m-d H:i:s'),
            'updated_at'       => date('Y-m-d H:i:s'),
        ]);

        AuditService::log('create', 'ast_assets', $db->insertID(), "Daftarkan aset {$code}");

        return redirect()->to(base_url('admin/assets'))->with('success', "Aset {$code} berhasil didaftarkan.");
    }

    public function assignAsset()
    {
        $db        = \Config\Database::connect();
        $assetId   = (int) $this->request->getPost('asset_id');
        $pegawaiId = (int) $this->request->getPost('id_pegawai');

        $asset = $db->table('ast_assets')->where('id', $assetId)->get()->getRowArray();
        if (! $asset || $asset['status'] !== 'tersedia') {
            return redirect()->back()->with('error', 'Aset tidak tersedia untuk dipinjamkan.');
        }

        $db->transStart();
        $db->table('ast_asset_assignments')->insert([
            'asset_id'    => $assetId,
            'id_pegawai'  => $pegawaiId,
            'assigned_at' => $this->request->getPost('assigned_at') ?: date('Y-m-d'),
            'notes'       => trim((string) $this->request->getPost('notes')),
        ]);
        $db->table('ast_assets')->where('id', $assetId)->update([
            'status'     => 'dipinjam',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $db->transComplete();

        AuditService::log('update', 'ast_assets', $assetId, "Serahkan aset {$asset['asset_code']} ke pegawai #{$pegawaiId}");

        return redirect()->to(base_url('admin/assets'))->with('success', 'Aset berhasil diserahkan ke pegawai.');
    }

    public function returnAsset($assignmentId)
    {
        $db  = \Config\Database::connect();
        $row = $db->table('ast_asset_assignments')->where('id', (int) $assignmentId)->where('returned_at', null)->get()->getRowArray();
        if ($row) {
            $db->transStart();
            $db->table('ast_asset_assignments')->where('id', (int) $assignmentId)->update([
                'returned_at' => date('Y-m-d'),
            ]);
            $db->table('ast_assets')->where('id', $row['asset_id'])->update([
                'status'     => 'tersedia',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $db->transComplete();
            AuditService::log('update', 'ast_assets', $row['asset_id'], 'Pengembalian aset #' . $row['asset_id']);
        }

        return redirect()->to(base_url('admin/assets'))->with('success', 'Aset dikembalikan ke inventaris tersedia.');
    }

    public function storeInventoryItem()
    {
        $db  = \Config\Database::connect();
        $sku = strtoupper(trim((string) $this->request->getPost('sku')));
        if ($sku === '') {
            $sku = CodeGeneratorService::nextCode('inv_items', 'sku', 'SKU-', 4, $db);
        }

        $db->table('inv_items')->insert([
            'sku'           => $sku,
            'name'          => trim((string) $this->request->getPost('name')),
            'category'      => trim((string) $this->request->getPost('category')),
            'unit'          => trim((string) ($this->request->getPost('unit') ?: 'Pcs')),
            'stock_qty'     => (int) $this->request->getPost('stock_qty'),
            'reorder_level' => (int) ($this->request->getPost('reorder_level') ?? 5),
            'branch_id'     => erp_active_branch_id(),
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        AuditService::log('create', 'inv_items', $db->insertID(), "Tambah item stok {$sku}");

        return redirect()->to(base_url('admin/assets'))->with('success', "Item {$sku} berhasil ditambahkan.");
    }

    public function moveStock()
    {
        $db     = \Config\Database::connect();
        $itemId = (int) $this->request->getPost('item_id');
        $type   = (string) $this->request->getPost('movement_type');
        $qty    = max(1, (int) $this->request->getPost('qty'));
        $item   = $db->table('inv_items')->where('id', $itemId)->get()->getRowArray();

        if (! $item) {
            return redirect()->back()->with('error', 'Item stok tidak ditemukan.');
        }

        $newQty = $type === 'out'
            ? max(0, (int) $item['stock_qty'] - $qty)
            : ((int) $item['stock_qty'] + $qty);

        $db->transStart();
        $db->table('inv_stock_movements')->insert([
            'item_id'       => $itemId,
            'movement_type' => $type === 'out' ? 'out' : 'in',
            'qty'           => $qty,
            'reference'     => trim((string) $this->request->getPost('reference')),
            'notes'         => trim((string) $this->request->getPost('notes')),
            'created_by'    => session()->get('user_id'),
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
        $db->table('inv_items')->where('id', $itemId)->update([
            'stock_qty'  => $newQty,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $db->transComplete();

        AuditService::log('update', 'inv_items', $itemId, "Mutasi stok {$item['sku']} ({$type} {$qty})");

        return redirect()->to(base_url('admin/assets'))->with('success', 'Mutasi stok berhasil dicatat.');
    }
}
