<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div x-data="{ tab: 'assets' }">
  <div class="erp-tabs">
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'assets' }" @click="tab = 'assets'">Aset Perusahaan (<?= count($assets) ?>)</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'inventory' }" @click="tab = 'inventory'">Stok Barang &amp; Mutasi (<?= count($items) ?>)</button>
  </div>

  <!-- Tab 1: Fixed Assets -->
  <div x-show="tab === 'assets'" class="row g-3">
    <div class="col-lg-8">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Daftar Aset Perusahaan</h2></div>
        <?php if ($assets === []): ?>
          <?= view('components/empty_state', ['emptyIcon' => 'box', 'emptyTitle' => 'Belum ada aset terdaftar', 'emptyDesc' => 'Daftarkan laptop, kendaraan, atau perangkat kantor untuk melacak pemegangnya.']) ?>
        <?php else: ?>
          <div class="erp-table-wrap">
            <table class="erp-table">
              <thead><tr><th>Kode</th><th>Nama Aset</th><th>Pemegang / Cabang</th><th class="text-end">Nilai</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
              <tbody>
                <?php foreach ($assets as $a): ?>
                  <tr>
                    <td class="code-id"><?= esc($a['asset_code']) ?></td>
                    <td>
                      <div class="fw-medium"><?= esc($a['name']) ?></div>
                      <div style="font-size: 12px; color: var(--erp-text-muted);"><?= esc($a['category']) ?><?= $a['serial_number'] ? ' · SN: ' . esc($a['serial_number']) : '' ?></div>
                    </td>
                    <td style="font-size: 12.5px;">
                      <?= esc($a['holder_name'] ?: ($a['branch_name'] ?: 'Gudang Pusat')) ?>
                    </td>
                    <td class="text-end tnum"><?= esc(erp_rupiah($a['purchase_value'])) ?></td>
                    <td><?= erp_status_tag($a['status']) ?></td>
                    <td class="text-end">
                      <?php if (! empty($a['active_assignment_id'])): ?>
                        <button type="button" class="btn btn-outline-secondary btn-sm" @click="$dispatch('erp-confirm', { title: 'Pengembalian Aset', message: 'Tandai aset <?= esc($a['asset_code'], 'js') ?> telah dikembalikan oleh <?= esc($a['holder_name'], 'js') ?>?', confirmLabel: 'Kembalikan', tone: 'primary', actionUrl: '<?= base_url('admin/assets/return/' . $a['active_assignment_id']) ?>' })">Kembalikan</button>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="erp-panel mb-3">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Daftarkan Aset Baru</h2></div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/assets/save') ?>">
            <?= csrf_field() ?>
            <div class="mb-2"><label class="form-label">Nama Aset</label><input type="text" name="name" class="form-control" placeholder="MacBook Pro 14 M3" required></div>
            <div class="row g-2 mb-2">
              <div class="col-6"><label class="form-label">Kategori</label><input type="text" name="category" class="form-control" value="IT / Laptop" required></div>
              <div class="col-6"><label class="form-label">Serial Number</label><input type="text" name="serial_number" class="form-control code-id"></div>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6"><label class="form-label">Tgl Beli</label><input type="date" name="purchase_date" class="form-control tnum" value="<?= date('Y-m-d') ?>"></div>
              <div class="col-6"><label class="form-label">Nilai (Rp)</label><input type="number" name="purchase_value" class="form-control tnum" value="0" min="0"></div>
            </div>
            <button type="submit" class="btn btn-primary w-100">Simpan Aset</button>
          </form>
        </div>
      </div>

      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Serah Terima ke Pegawai</h2></div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/assets/assign') ?>">
            <?= csrf_field() ?>
            <div class="mb-2">
              <label class="form-label">Aset Tersedia</label>
              <?php
                $availAssets = [];
                foreach ($assets as $a) {
                    if ($a['status'] === 'tersedia') {
                        $availAssets[] = [
                            'value' => (string) $a['id'],
                            'label' => $a['name'],
                            'sub'   => $a['asset_code'] . ' · ' . ($a['category'] ?? ''),
                            'badge' => (string) $a['asset_code'],
                        ];
                    }
                }
              ?>
              <?= view('components/searchable_picker', [
                  'name'              => 'asset_id',
                  'items'             => $availAssets,
                  'placeholder'       => '-- Pilih Aset --',
                  'searchPlaceholder' => 'Cari kode atau nama aset...',
                  'modalTitle'        => 'Pilih Aset Tersedia',
                  'required'          => true,
              ]) ?>
            </div>
            <div class="mb-2">
              <label class="form-label">Pegawai Penerima</label>
              <?= view('components/searchable_picker', [
                  'name'              => 'id_pegawai',
                  'items'             => erp_picker_pegawai($pegawaiList),
                  'placeholder'       => '-- Pilih Pegawai --',
                  'searchPlaceholder' => 'Cari nama atau NIP pegawai...',
                  'modalTitle'        => 'Pilih Pegawai Penerima',
                  'required'          => true,
              ]) ?>
            </div>
            <div class="mb-3"><label class="form-label">Catatan</label><input type="text" name="notes" class="form-control" placeholder="Perangkat kerja"></div>
            <button type="submit" class="btn btn-outline-secondary w-100">Catat Serah Terima</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Tab 2: Inventory -->
  <div x-show="tab === 'inventory'" x-cloak class="row g-3">
    <div class="col-lg-8">
      <div class="erp-panel mb-3">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Stok Barang Operasional</h2></div>
        <?php if ($items === []): ?>
          <?= view('components/empty_state', ['emptyIcon' => 'layers', 'emptyTitle' => 'Belum ada item stok', 'emptyDesc' => 'Tambahkan SKU barang habis pakai atau perlengkapan kantor.']) ?>
        <?php else: ?>
          <div class="erp-table-wrap">
            <table class="erp-table">
              <thead><tr><th>SKU</th><th>Nama Barang</th><th>Kategori</th><th class="text-end">Stok</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach ($items as $it): ?>
                  <?php $low = (int) $it['stock_qty'] <= (int) $it['reorder_level']; ?>
                  <tr>
                    <td class="code-id"><?= esc($it['sku']) ?></td>
                    <td class="fw-medium"><?= esc($it['name']) ?></td>
                    <td><?= esc($it['category']) ?></td>
                    <td class="text-end tnum fw-semibold"><?= (int) $it['stock_qty'] ?> <?= esc($it['unit']) ?></td>
                    <td><?= erp_status_tag($low ? 'warning' : 'success', $low ? 'Stok Menipis' : 'Aman') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Riwayat Mutasi Terakhir</h2></div>
        <?php if ($movements === []): ?>
          <div class="p-3" style="font-size: 13px; color: var(--erp-text-muted);">Belum ada mutasi stok.</div>
        <?php else: ?>
          <div class="erp-table-wrap">
            <table class="erp-table">
              <thead><tr><th>Waktu</th><th>Barang</th><th>Tipe</th><th class="text-end">Qty</th><th>Referensi</th></tr></thead>
              <tbody>
                <?php foreach ($movements as $m): ?>
                  <tr>
                    <td class="tnum"><?= erp_date($m['created_at'], true) ?></td>
                    <td><span class="code-id"><?= esc($m['sku']) ?></span> <?= esc($m['item_name']) ?></td>
                    <td><?= erp_status_tag($m['movement_type'] === 'in' ? 'disetujui' : 'menunggu', strtoupper($m['movement_type'])) ?></td>
                    <td class="text-end tnum"><?= (int) $m['qty'] ?></td>
                    <td><?= esc($m['reference'] ?: '—') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="erp-panel mb-3">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Tambah SKU Barang</h2></div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/assets/items/save') ?>">
            <?= csrf_field() ?>
            <div class="mb-2"><label class="form-label">Nama Barang</label><input type="text" name="name" class="form-control" required></div>
            <div class="row g-2 mb-2">
              <div class="col-6"><label class="form-label">Kategori</label><input type="text" name="category" class="form-control" value="ATK"></div>
              <div class="col-6"><label class="form-label">Satuan</label><input type="text" name="unit" class="form-control" value="Rim"></div>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6"><label class="form-label">Stok Awal</label><input type="number" name="stock_qty" class="form-control tnum" value="0" min="0"></div>
              <div class="col-6"><label class="form-label">Min. Reorder</label><input type="number" name="reorder_level" class="form-control tnum" value="5" min="0"></div>
            </div>
            <button type="submit" class="btn btn-primary w-100">Simpan Barang</button>
          </form>
        </div>
      </div>

      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Mutasi Stok Masuk/Keluar</h2></div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/assets/items/move') ?>">
            <?= csrf_field() ?>
            <div class="mb-2">
              <label class="form-label">Pilih Barang</label>
              <?php
                $itemPickerList = array_values(array_map(static fn ($it) => [
                    'value' => (string) $it['id'],
                    'label' => $it['name'],
                    'sub'   => $it['sku'] . ' · Sisa: ' . (int) $it['stock_qty'] . ' ' . $it['unit'],
                    'badge' => (string) $it['sku'],
                ], $items));
              ?>
              <?= view('components/searchable_picker', [
                  'name'              => 'item_id',
                  'items'             => $itemPickerList,
                  'placeholder'       => '-- Pilih Barang --',
                  'searchPlaceholder' => 'Cari SKU atau nama barang...',
                  'modalTitle'        => 'Pilih SKU Barang',
                  'required'          => true,
              ]) ?>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6">
                <label class="form-label">Tipe</label>
                <select name="movement_type" class="form-select"><option value="in">Stok Masuk (+)</option><option value="out">Stok Keluar (-)</option></select>
              </div>
              <div class="col-6"><label class="form-label">Qty</label><input type="number" name="qty" class="form-control tnum" value="1" min="1" required></div>
            </div>
            <div class="mb-3"><label class="form-label">Referensi / Catatan</label><input type="text" name="reference" class="form-control" placeholder="PO / Permintaan divisi"></div>
            <button type="submit" class="btn btn-outline-secondary w-100">Catat Mutasi</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
