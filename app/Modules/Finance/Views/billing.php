<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div x-data="{ tab: 'invoices' }">
  <div class="erp-tabs">
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'invoices' }" @click="tab = 'invoices'">Invoice Piutang / AR (<?= count($invoices) ?>)</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'bills' }" @click="tab = 'bills'">Tagihan Hutang / AP (<?= count($bills) ?>)</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'partners' }" @click="tab = 'partners'">Mitra &amp; Vendor (<?= count($partners) ?>)</button>
  </div>

  <!-- Invoices AR -->
  <div x-show="tab === 'invoices'" class="row g-3">
    <div class="col-lg-8">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Daftar Invoice Penjualan (AR)</h2></div>
        <?php if ($invoices === []): ?>
          <?= view('components/empty_state', ['emptyIcon' => 'file-text', 'emptyTitle' => 'Belum ada invoice', 'emptyDesc' => 'Buat invoice pelanggan pada form di samping untuk mencatat piutang otomatis.']) ?>
        <?php else: ?>
          <div class="erp-table-wrap">
            <table class="erp-table">
              <thead><tr><th>No. Invoice</th><th>Pelanggan</th><th>Jatuh Tempo</th><th class="text-end">Total</th><th class="text-end">Terbayar</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
              <tbody>
                <?php foreach ($invoices as $inv): ?>
                  <tr>
                    <td class="code-id"><?= esc($inv['invoice_no']) ?></td>
                    <td class="fw-medium"><?= esc($inv['partner_name']) ?></td>
                    <td class="tnum"><?= erp_date($inv['due_date']) ?></td>
                    <td class="text-end tnum"><?= esc(erp_rupiah($inv['total_amount'])) ?></td>
                    <td class="text-end tnum"><?= esc(erp_rupiah($inv['paid_amount'])) ?></td>
                    <td><?= erp_status_tag($inv['status']) ?></td>
                    <td class="text-end">
                      <a href="<?= base_url('admin/finance/invoices/print/' . $inv['id']) ?>" class="btn btn-outline-secondary btn-sm"><?= erp_icon('printer', 13) ?> Cetak</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <?php if ($invoices !== []): ?>
        <div class="erp-panel mt-3">
          <div class="erp-panel__header"><h2 class="erp-panel__title">Catat Pelunasan Invoice / Tagihan</h2></div>
          <div class="erp-panel__body">
            <form method="post" action="<?= base_url('admin/finance/payments/save') ?>" class="row g-2 align-items-end">
              <?= csrf_field() ?>
              <div class="col-md-3">
                <label class="form-label">Tipe</label>
                <select name="target_type" class="form-select form-select-sm">
                  <option value="invoice">Invoice (AR)</option>
                  <option value="bill">Bill (AP)</option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">ID Dokumen</label>
                <?php
                  $unpaidDocs = [];
                  foreach ($invoices as $inv) {
                      if ($inv['status'] !== 'paid') {
                          $unpaidDocs[] = [
                              'value' => (string) $inv['id'],
                              'label' => $inv['invoice_no'],
                              'sub'   => $inv['partner_name'] . ' · Sisa ' . erp_rupiah($inv['total_amount'] - $inv['paid_amount']),
                              'badge' => 'INVOICE',
                          ];
                      }
                  }
                  foreach ($bills as $bl) {
                      if ($bl['status'] !== 'paid') {
                          $unpaidDocs[] = [
                              'value' => (string) $bl['id'],
                              'label' => $bl['bill_no'],
                              'sub'   => $bl['partner_name'] . ' · Sisa ' . erp_rupiah($bl['total_amount'] - $bl['paid_amount']),
                              'badge' => 'BILL',
                          ];
                      }
                  }
                ?>
                <?= view('components/searchable_picker', [
                    'name'              => 'target_id',
                    'items'             => $unpaidDocs,
                    'placeholder'       => '-- Pilih Invoice / Tagihan --',
                    'searchPlaceholder' => 'Cari nomor invoice, bill, atau nama mitra...',
                    'modalTitle'        => 'Pilih Dokumen Pembayaran',
                    'size'              => 'sm',
                    'required'          => true,
                ]) ?>
              </div>
              <div class="col-md-2">
                <label class="form-label">Akun Kas/Bank</label>
                <select name="account_id" class="form-select form-select-sm">
                  <?php foreach ($accounts as $acc): ?>
                    <option value="<?= (int) $acc['id'] ?>"><?= esc($acc['code']) ?> <?= esc($acc['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-2">
                <label class="form-label">Nominal</label>
                <input type="number" name="amount" class="form-control form-control-sm tnum" min="1" required>
              </div>
              <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Bayar</button>
              </div>
            </form>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <div class="col-lg-4">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Buat Invoice Baru</h2></div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/finance/invoices/save') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Pelanggan</label>
              <?= view('components/searchable_picker', [
                  'name'              => 'partner_id',
                  'items'             => erp_picker_partners($partners),
                  'placeholder'       => '-- Pilih Pelanggan --',
                  'searchPlaceholder' => 'Cari nama pelanggan, kode, atau email...',
                  'modalTitle'        => 'Pilih Pelanggan (AR)',
                  'required'          => true,
              ]) ?>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <label class="form-label">Tgl Terbit</label>
                <input type="date" name="issue_date" class="form-control tnum" value="<?= date('Y-m-d') ?>" required>
              </div>
              <div class="col-6">
                <label class="form-label">Jatuh Tempo</label>
                <input type="date" name="due_date" class="form-control tnum" value="<?= date('Y-m-d', strtotime('+14 days')) ?>" required>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Total Tagihan (Rp)</label>
              <input type="number" name="total_amount" class="form-control tnum" min="1000" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Catatan</label>
              <input type="text" name="notes" class="form-control" placeholder="Jasa / Termin project...">
            </div>
            <button type="submit" class="btn btn-primary w-100">Terbitkan Invoice</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Bills AP -->
  <div x-show="tab === 'bills'" x-cloak class="row g-3">
    <div class="col-lg-8">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Daftar Tagihan Vendor (AP)</h2></div>
        <?php if ($bills === []): ?>
          <?= view('components/empty_state', ['emptyIcon' => 'file-text', 'emptyTitle' => 'Belum ada tagihan vendor', 'emptyDesc' => 'Tagihan dari Purchase Order atau pemasok tercatat di sini.']) ?>
        <?php else: ?>
          <div class="erp-table-wrap">
            <table class="erp-table">
              <thead><tr><th>No. Tagihan</th><th>Vendor</th><th>Jatuh Tempo</th><th class="text-end">Total</th><th class="text-end">Terbayar</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
              <tbody>
                <?php foreach ($bills as $b): ?>
                  <tr>
                    <td class="code-id"><?= esc($b['bill_no']) ?></td>
                    <td class="fw-medium"><?= esc($b['partner_name']) ?></td>
                    <td class="tnum"><?= erp_date($b['due_date']) ?></td>
                    <td class="text-end tnum"><?= esc(erp_rupiah($b['total_amount'])) ?></td>
                    <td class="text-end tnum"><?= esc(erp_rupiah($b['paid_amount'])) ?></td>
                    <td><?= erp_status_tag($b['status']) ?></td>
                    <td class="text-end">
                      <a href="<?= base_url('admin/finance/bills/print/' . $b['id']) ?>" class="btn btn-outline-secondary btn-sm"><?= erp_icon('printer', 13) ?> Cetak</a>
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
        <div class="erp-panel__header"><h2 class="erp-panel__title">Catat Tagihan Vendor</h2></div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/finance/bills/save') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Vendor</label>
              <?= view('components/searchable_picker', [
                  'name'              => 'partner_id',
                  'items'             => erp_picker_partners($partners),
                  'placeholder'       => '-- Pilih Vendor --',
                  'searchPlaceholder' => 'Cari nama vendor, kode, atau email...',
                  'modalTitle'        => 'Pilih Vendor (AP)',
                  'required'          => true,
              ]) ?>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <label class="form-label">Tanggal</label>
                <input type="date" name="bill_date" class="form-control tnum" value="<?= date('Y-m-d') ?>" required>
              </div>
              <div class="col-6">
                <label class="form-label">Jatuh Tempo</label>
                <input type="date" name="due_date" class="form-control tnum" value="<?= date('Y-m-d', strtotime('+14 days')) ?>" required>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Nominal (Rp)</label>
              <input type="number" name="total_amount" class="form-control tnum" min="1000" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Catatan</label>
              <input type="text" name="notes" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary w-100">Simpan Tagihan</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Partners -->
  <div x-show="tab === 'partners'" x-cloak class="row g-3">
    <div class="col-lg-8">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Direktori Pelanggan &amp; Vendor</h2></div>
        <div class="erp-table-wrap">
          <table class="erp-table">
            <thead><tr><th>Kode</th><th>Nama Mitra &amp; Direktur/PIC</th><th>Tipe</th><th>Kontak</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
              <?php foreach ($partners as $pt): ?>
                <tr>
                  <td class="code-id"><?= esc($pt['code']) ?></td>
                  <td>
                    <div class="fw-medium"><?= esc($pt['name']) ?></div>
                    <?php if (! empty($pt['pic_name'])): ?>
                      <div style="font-size: 12px; color: var(--erp-text-muted);">
                        PIC: <?= esc($pt['pic_name']) ?><?= ! empty($pt['pic_title']) ? ' (' . esc($pt['pic_title']) . ')' : '' ?>
                      </div>
                    <?php endif; ?>
                  </td>
                  <td><?= erp_status_tag('neutral', strtoupper($pt['partner_type'])) ?></td>
                  <td style="font-size: 12.5px; color: var(--erp-text-muted);"><?= esc($pt['email'] ?: '-') ?> · <?= esc($pt['phone'] ?: '-') ?></td>
                  <td class="text-end">
                    <button
                      type="button"
                      class="btn-icon"
                      title="Edit Mitra"
                      onclick="editPartnerRow(<?= htmlspecialchars(json_encode([
                          'id'           => (int) $pt['id'],
                          'name'         => (string) $pt['name'],
                          'partner_type' => (string) $pt['partner_type'],
                          'pic_name'     => (string) ($pt['pic_name'] ?? ''),
                          'pic_title'    => (string) ($pt['pic_title'] ?? ''),
                          'email'        => (string) ($pt['email'] ?? ''),
                          'phone'        => (string) ($pt['phone'] ?? ''),
                          'tax_id'       => (string) ($pt['tax_id'] ?? ''),
                          'address'      => (string) ($pt['address'] ?? ''),
                      ]), ENT_QUOTES, 'UTF-8') ?>)"
                    ><?= erp_icon('edit', 14) ?></button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="erp-panel">
        <div class="erp-panel__header d-flex justify-content-between align-items-center">
          <h2 class="erp-panel__title" id="partner-form-title">Tambah Mitra Baru</h2>
          <button type="button" id="partner-reset-btn" class="btn btn-link btn-sm p-0 d-none" onclick="resetPartnerForm()">Reset</button>
        </div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/finance/partners/save') ?>" id="partner-form">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="pt-id" value="">
            <div class="mb-2">
              <label class="form-label">Nama Mitra / Perusahaan <span class="text-danger">*</span></label>
              <input type="text" name="name" id="pt-name" class="form-control" required>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-7">
                <label class="form-label">Nama Direktur / PIC</label>
                <input type="text" name="pic_name" id="pt-pic-name" class="form-control" placeholder="Nama wakil resmi">
              </div>
              <div class="col-5">
                <label class="form-label">Jabatan PIC</label>
                <input type="text" name="pic_title" id="pt-pic-title" class="form-control" placeholder="Direktur">
              </div>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6">
                <label class="form-label">Tipe</label>
                <select name="partner_type" id="pt-type" class="form-select">
                  <option value="client">Client (Pelanggan)</option>
                  <option value="vendor">Vendor (Pemasok)</option>
                  <option value="both">Keduanya</option>
                </select>
              </div>
              <div class="col-6">
                <label class="form-label">NPWP</label>
                <input type="text" name="tax_id" id="pt-tax" class="form-control code-id">
              </div>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6"><label class="form-label">Email</label><input type="email" name="email" id="pt-email" class="form-control"></div>
              <div class="col-6"><label class="form-label">Telepon</label><input type="text" name="phone" id="pt-phone" class="form-control"></div>
            </div>
            <div class="mb-3">
              <label class="form-label">Alamat</label>
              <input type="text" name="address" id="pt-address" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary w-100">Simpan Mitra</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  function editPartnerRow(p) {
    document.getElementById('pt-id').value = p.id || '';
    document.getElementById('pt-name').value = p.name || '';
    document.getElementById('pt-pic-name').value = p.pic_name || '';
    document.getElementById('pt-pic-title').value = p.pic_title || '';
    document.getElementById('pt-type').value = p.partner_type || 'both';
    document.getElementById('pt-tax').value = p.tax_id || '';
    document.getElementById('pt-email').value = p.email || '';
    document.getElementById('pt-phone').value = p.phone || '';
    document.getElementById('pt-address').value = p.address || '';
    document.getElementById('partner-form-title').textContent = 'Edit Mitra';
    document.getElementById('partner-reset-btn').classList.remove('d-none');
  }
  function resetPartnerForm() {
    document.getElementById('partner-form').reset();
    document.getElementById('pt-id').value = '';
    document.getElementById('partner-form-title').textContent = 'Tambah Mitra Baru';
    document.getElementById('partner-reset-btn').classList.add('d-none');
  }
</script>

<?= $this->endSection() ?>
