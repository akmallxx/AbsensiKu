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
              <thead><tr><th>No. Invoice</th><th>Pelanggan</th><th>Jatuh Tempo</th><th class="text-end">Total</th><th class="text-end">Terbayar</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach ($invoices as $inv): ?>
                  <tr>
                    <td class="code-id"><?= esc($inv['invoice_no']) ?></td>
                    <td class="fw-medium"><?= esc($inv['partner_name']) ?></td>
                    <td class="tnum"><?= erp_date($inv['due_date']) ?></td>
                    <td class="text-end tnum"><?= esc(erp_rupiah($inv['total_amount'])) ?></td>
                    <td class="text-end tnum"><?= esc(erp_rupiah($inv['paid_amount'])) ?></td>
                    <td><?= erp_status_tag($inv['status']) ?></td>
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
                <select name="target_id" class="form-select form-select-sm">
                  <?php foreach ($invoices as $inv): if ($inv['status'] !== 'paid'): ?>
                    <option value="<?= (int) $inv['id'] ?>"><?= esc($inv['invoice_no']) ?> (Sisa <?= esc(erp_rupiah($inv['total_amount'] - $inv['paid_amount'])) ?>)</option>
                  <?php endif; endforeach; ?>
                  <?php foreach ($bills as $bl): if ($bl['status'] !== 'paid'): ?>
                    <option value="<?= (int) $bl['id'] ?>"><?= esc($bl['bill_no']) ?> (Sisa <?= esc(erp_rupiah($bl['total_amount'] - $bl['paid_amount'])) ?>)</option>
                  <?php endif; endforeach; ?>
                </select>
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
              <select name="partner_id" class="form-select" required>
                <option value="">-- Pilih Pelanggan --</option>
                <?php foreach ($partners as $pt): ?>
                  <option value="<?= (int) $pt['id'] ?>"><?= esc($pt['name']) ?></option>
                <?php endforeach; ?>
              </select>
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
              <thead><tr><th>No. Tagihan</th><th>Vendor</th><th>Jatuh Tempo</th><th class="text-end">Total</th><th class="text-end">Terbayar</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach ($bills as $b): ?>
                  <tr>
                    <td class="code-id"><?= esc($b['bill_no']) ?></td>
                    <td class="fw-medium"><?= esc($b['partner_name']) ?></td>
                    <td class="tnum"><?= erp_date($b['due_date']) ?></td>
                    <td class="text-end tnum"><?= esc(erp_rupiah($b['total_amount'])) ?></td>
                    <td class="text-end tnum"><?= esc(erp_rupiah($b['paid_amount'])) ?></td>
                    <td><?= erp_status_tag($b['status']) ?></td>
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
              <select name="partner_id" class="form-select" required>
                <option value="">-- Pilih Vendor --</option>
                <?php foreach ($partners as $pt): ?>
                  <option value="<?= (int) $pt['id'] ?>"><?= esc($pt['name']) ?></option>
                <?php endforeach; ?>
              </select>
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
            <thead><tr><th>Kode</th><th>Nama Mitra</th><th>Tipe</th><th>Kontak</th></tr></thead>
            <tbody>
              <?php foreach ($partners as $pt): ?>
                <tr>
                  <td class="code-id"><?= esc($pt['code']) ?></td>
                  <td class="fw-medium"><?= esc($pt['name']) ?></td>
                  <td><?= erp_status_tag('neutral', strtoupper($pt['partner_type'])) ?></td>
                  <td style="font-size: 12.5px; color: var(--erp-text-muted);"><?= esc($pt['email'] ?: '-') ?> · <?= esc($pt['phone'] ?: '-') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Tambah Mitra Baru</h2></div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/finance/partners/save') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Nama Mitra</label>
              <input type="text" name="name" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Tipe</label>
              <select name="partner_type" class="form-select">
                <option value="client">Client (Pelanggan)</option>
                <option value="vendor">Vendor (Pemasok)</option>
                <option value="both">Keduanya</option>
              </select>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control"></div>
              <div class="col-6"><label class="form-label">Telepon</label><input type="text" name="phone" class="form-control"></div>
            </div>
            <div class="mb-3">
              <label class="form-label">Alamat</label>
              <input type="text" name="address" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary w-100">Simpan Mitra</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
