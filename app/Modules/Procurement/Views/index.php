<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div x-data="{ tab: 'pr' }">
  <div class="erp-tabs">
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'pr' }" @click="tab = 'pr'">Purchase Request (<?= count($prs) ?>)</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'po' }" @click="tab = 'po'">Purchase Order (<?= count($pos) ?>)</button>
  </div>

  <div x-show="tab === 'pr'" class="row g-3">
    <div class="col-lg-8">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Daftar Purchase Request</h2></div>
        <?php if ($prs === []): ?>
          <?= view('components/empty_state', ['emptyIcon' => 'shopping-cart', 'emptyTitle' => 'Belum ada Purchase Request', 'emptyDesc' => 'Ajukan kebutuhan pengadaan barang atau jasa melalui form di samping.']) ?>
        <?php else: ?>
          <div class="erp-table-wrap">
            <table class="erp-table">
              <thead><tr><th>No. PR</th><th>Kebutuhan</th><th>Pemohon</th><th class="text-end">Estimasi</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
              <tbody>
                <?php foreach ($prs as $pr): ?>
                  <tr>
                    <td class="code-id"><?= esc($pr['pr_no']) ?></td>
                    <td class="fw-medium"><?= esc($pr['title']) ?></td>
                    <td><?= esc($pr['requester_name'] ?? '-') ?></td>
                    <td class="text-end tnum"><?= esc(erp_rupiah($pr['estimated_total'])) ?></td>
                    <td><?= erp_status_tag($pr['status']) ?></td>
                    <td class="text-end">
                      <?php if ($pr['status'] === 'pending' && erp_can('procurement.approve')): ?>
                        <div class="d-inline-flex gap-1">
                          <button type="button" class="btn btn-outline-secondary btn-sm" style="color: var(--erp-success); border-color: var(--erp-success-border);" @click="$dispatch('erp-confirm', { title: 'Setujui PR', message: 'Setujui <?= esc($pr['pr_no'], 'js') ?>?', confirmLabel: 'Setujui', tone: 'primary', actionUrl: '<?= base_url('admin/procurement/pr/status/' . $pr['id'] . '/approved') ?>' })">Setujui</button>
                          <button type="button" class="btn btn-outline-danger btn-sm" @click="$dispatch('erp-confirm', { title: 'Tolak PR', message: 'Tolak <?= esc($pr['pr_no'], 'js') ?>?', confirmLabel: 'Tolak', tone: 'danger', actionUrl: '<?= base_url('admin/procurement/pr/status/' . $pr['id'] . '/rejected') ?>' })">Tolak</button>
                        </div>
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
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Buat Purchase Request</h2></div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/procurement/pr/save') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Judul / Kebutuhan</label>
              <input type="text" name="title" class="form-control" placeholder="Pengadaan Laptop Tim Ops" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Tanggal Kebutuhan</label>
              <input type="date" name="request_date" class="form-control tnum" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Estimasi Biaya (Rp)</label>
              <input type="number" name="estimated_total" class="form-control tnum" min="1000" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Kirim Purchase Request</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div x-show="tab === 'po'" x-cloak class="row g-3">
    <div class="col-lg-8">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Daftar Purchase Order</h2></div>
        <?php if ($pos === []): ?>
          <?= view('components/empty_state', ['emptyIcon' => 'shopping-cart', 'emptyTitle' => 'Belum ada Purchase Order', 'emptyDesc' => 'Buat PO ke vendor lalu klik Terima Barang saat barang tiba untuk membuat tagihan AP otomatis.']) ?>
        <?php else: ?>
          <div class="erp-table-wrap">
            <table class="erp-table">
              <thead><tr><th>No. PO</th><th>Vendor</th><th>Tanggal</th><th class="text-end">Total</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
              <tbody>
                <?php foreach ($pos as $po): ?>
                  <tr>
                    <td class="code-id"><?= esc($po['po_no']) ?></td>
                    <td class="fw-medium"><?= esc($po['vendor_name'] ?? '-') ?></td>
                    <td class="tnum"><?= erp_date($po['order_date']) ?></td>
                    <td class="text-end tnum fw-medium"><?= esc(erp_rupiah($po['total_amount'])) ?></td>
                    <td><?= erp_status_tag($po['status']) ?></td>
                    <td class="text-end">
                      <?php if ($po['status'] === 'ordered'): ?>
                        <button type="button" class="btn btn-outline-secondary btn-sm" @click="$dispatch('erp-confirm', { title: 'Terima Barang PO', message: 'Konfirmasi penerimaan barang untuk <?= esc($po['po_no'], 'js') ?>? Tagihan AP vendor akan otomatis dibuat.', confirmLabel: 'Konfirmasi Diterima', tone: 'primary', actionUrl: '<?= base_url('admin/procurement/po/receive/' . $po['id']) ?>' })">Terima Barang</button>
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
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Terbitkan PO Baru</h2></div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/procurement/po/save') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Vendor</label>
              <?= view('components/searchable_picker', [
                  'name'              => 'partner_id',
                  'items'             => erp_picker_partners($vendors),
                  'placeholder'       => '-- Pilih Vendor --',
                  'searchPlaceholder' => 'Cari nama vendor atau kode...',
                  'modalTitle'        => 'Pilih Vendor PO',
                  'required'          => true,
              ]) ?>
            </div>
            <div class="mb-3">
              <label class="form-label">Dari PR Disetujui (Opsional)</label>
              <select name="pr_id" class="form-select">
                <option value="">Tanpa PR</option>
                <?php foreach ($prs as $pr): if ($pr['status'] === 'approved'): ?>
                  <option value="<?= (int) $pr['id'] ?>"><?= esc($pr['pr_no']) ?> — <?= esc($pr['title']) ?></option>
                <?php endif; endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Nama Item / Jasa</label>
              <input type="text" name="item_name" class="form-control" required>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-4"><label class="form-label">Qty</label><input type="number" name="qty" class="form-control tnum" value="1" min="1" required></div>
              <div class="col-4"><label class="form-label">Satuan</label><input type="text" name="unit" class="form-control" value="Unit"></div>
              <div class="col-4"><label class="form-label">Harga Satuan</label><input type="number" name="unit_price" class="form-control tnum" min="100" required></div>
            </div>
            <div class="mb-3">
              <label class="form-label">Tanggal PO</label>
              <input type="date" name="order_date" class="form-control tnum" value="<?= date('Y-m-d') ?>" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Terbitkan Purchase Order</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
