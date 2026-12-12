<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="erp-metric-strip">
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Total Pendapatan</div>
    <div class="erp-metric-value" style="font-size: 18px; color: var(--erp-success);"><?= esc(erp_rupiah($totalRevenue)) ?></div>
  </div>
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Total Beban Operasional</div>
    <div class="erp-metric-value" style="font-size: 18px; color: var(--erp-danger);"><?= esc(erp_rupiah($totalExpense)) ?></div>
  </div>
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Laba / Rugi Bersih</div>
    <div class="erp-metric-value" style="font-size: 18px; color: <?= $netIncome >= 0 ? 'var(--erp-primary)' : 'var(--erp-danger)' ?>;"><?= esc(erp_rupiah($netIncome)) ?></div>
  </div>
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Total Jurnal Posted</div>
    <div class="erp-metric-value"><?= count($journals) ?></div>
  </div>
</div>

<div x-data="{ tab: 'journals' }">
  <div class="erp-tabs">
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'journals' }" @click="tab = 'journals'">Jurnal Umum</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'coa' }" @click="tab = 'coa'">Chart of Accounts (<?= count($accounts) ?>)</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'tb' }" @click="tab = 'tb'">Neraca Saldo &amp; Laba Rugi</button>
  </div>

  <div x-show="tab === 'journals'" class="row g-3">
    <div class="col-lg-8">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Buku Jurnal Umum</h2></div>
        <?php if ($journals === []): ?>
          <?= view('components/empty_state', ['emptyIcon' => 'book-open', 'emptyTitle' => 'Belum ada jurnal tercatat', 'emptyDesc' => 'Buat jurnal manual di samping atau terbitkan invoice/payroll untuk posting otomatis.']) ?>
        <?php else: ?>
          <div class="erp-table-wrap">
            <table class="erp-table">
              <thead>
                <tr>
                  <th>No. Jurnal</th>
                  <th>Tanggal</th>
                  <th>Keterangan</th>
                  <th class="text-end">Debit</th>
                  <th class="text-end">Kredit</th>
                  <th>Sumber</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($journals as $j): ?>
                  <tr>
                    <td class="code-id"><?= esc($j['journal_no']) ?></td>
                    <td class="tnum"><?= erp_date($j['journal_date']) ?></td>
                    <td><?= esc($j['description']) ?></td>
                    <td class="text-end tnum"><?= esc(erp_rupiah($j['total_debit'])) ?></td>
                    <td class="text-end tnum"><?= esc(erp_rupiah($j['total_credit'])) ?></td>
                    <td><?= erp_status_tag('info', strtoupper($j['reference_type'])) ?></td>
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
        <div class="erp-panel__header"><h2 class="erp-panel__title">Posting Jurnal Baru</h2></div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/finance/journals/save') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Tanggal</label>
              <input type="date" name="journal_date" class="form-control tnum" value="<?= date('Y-m-d') ?>" required>
            </div>
            <?php
              $accPickerItems = array_values(array_map(static fn ($a) => [
                  'value' => (string) $a['id'],
                  'label' => $a['code'] . ' — ' . $a['name'],
                  'sub'   => strtoupper((string) ($a['type'] ?? '')),
                  'badge' => (string) ($a['code'] ?? ''),
              ], $accounts));
            ?>
            <div class="mb-3">
              <label class="form-label">Akun Debit</label>
              <?= view('components/searchable_picker', [
                  'name'              => 'debit_account_id',
                  'items'             => $accPickerItems,
                  'placeholder'       => '-- Pilih Akun Debit --',
                  'searchPlaceholder' => 'Cari kode atau nama akun COA...',
                  'modalTitle'        => 'Pilih Akun Debit',
                  'required'          => true,
              ]) ?>
            </div>
            <div class="mb-3">
              <label class="form-label">Akun Kredit</label>
              <?= view('components/searchable_picker', [
                  'name'              => 'credit_account_id',
                  'items'             => $accPickerItems,
                  'placeholder'       => '-- Pilih Akun Kredit --',
                  'searchPlaceholder' => 'Cari kode atau nama akun COA...',
                  'modalTitle'        => 'Pilih Akun Kredit',
                  'required'          => true,
              ]) ?>
            </div>
            <div class="mb-3">
              <label class="form-label">Nominal (Rp)</label>
              <input type="number" name="amount" class="form-control tnum" min="1" step="100" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Deskripsi</label>
              <input type="text" name="description" class="form-control" placeholder="Pembelian ATK / Transfer kas..." required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Posting Jurnal</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div x-show="tab === 'coa'" x-cloak class="row g-3">
    <div class="col-lg-8">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Daftar Akun (COA)</h2></div>
        <div class="erp-table-wrap">
          <table class="erp-table">
            <thead><tr><th>Kode</th><th>Nama Akun</th><th>Kategori</th><th>Saldo Normal</th></tr></thead>
            <tbody>
              <?php foreach ($accounts as $a): ?>
                <tr>
                  <td class="code-id"><?= esc($a['code']) ?></td>
                  <td class="fw-medium"><?= esc($a['name']) ?></td>
                  <td><?= esc(ucfirst($a['type'])) ?></td>
                  <td><?= erp_status_tag('neutral', ucfirst($a['normal_balance'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Tambah Akun COA</h2></div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/finance/accounts/save') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Kode Akun</label>
              <input type="text" name="code" class="form-control code-id" placeholder="5301" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Nama Akun</label>
              <input type="text" name="name" class="form-control" placeholder="Beban Listrik &amp; Internet" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Tipe Akun</label>
              <select name="type" class="form-select">
                <option value="asset">Asset (Harta)</option>
                <option value="liability">Liability (Kewajiban)</option>
                <option value="equity">Equity (Modal)</option>
                <option value="revenue">Revenue (Pendapatan)</option>
                <option value="expense">Expense (Beban)</option>
              </select>
            </div>
            <button type="submit" class="btn btn-primary w-100">Simpan Akun</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div x-show="tab === 'tb'" x-cloak class="erp-panel">
    <div class="erp-panel__header"><h2 class="erp-panel__title">Neraca Saldo Akumulatif</h2></div>
    <div class="erp-table-wrap">
      <table class="erp-table">
        <thead><tr><th>Kode</th><th>Nama Akun</th><th>Tipe</th><th class="text-end">Total Debit</th><th class="text-end">Total Kredit</th><th class="text-end">Saldo Akhir</th></tr></thead>
        <tbody>
          <?php foreach ($trialBalance as $tb): ?>
            <tr>
              <td class="code-id"><?= esc($tb['code']) ?></td>
              <td class="fw-medium"><?= esc($tb['name']) ?></td>
              <td><?= esc(ucfirst($tb['type'])) ?></td>
              <td class="text-end tnum"><?= esc(erp_rupiah($tb['sum_debit'])) ?></td>
              <td class="text-end tnum"><?= esc(erp_rupiah($tb['sum_credit'])) ?></td>
              <td class="text-end tnum fw-semibold"><?= esc(erp_rupiah($tb['balance'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
