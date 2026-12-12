<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title">Daftar Klaim Reimbursement</h2></div>
      <?php if ($rows === []): ?>
        <?= view('components/empty_state', ['emptyIcon' => 'receipt', 'emptyTitle' => 'Belum ada klaim reimbursement', 'emptyDesc' => 'Klaim yang disetujui dapat dicairkan langsung atau otomatis masuk ke Payroll Run berikutnya.']) ?>
      <?php else: ?>
        <div class="erp-table-wrap">
          <table class="erp-table">
            <thead>
              <tr>
                <th>No. Klaim</th>
                <th>Pegawai</th>
                <th>Kategori &amp; Ket</th>
                <th class="text-end">Nominal</th>
                <th>Status</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td class="code-id"><?= esc($r['claim_number']) ?></td>
                  <td>
                    <div class="fw-medium"><?= esc($r['nama_pegawai']) ?></div>
                    <div class="tnum" style="font-size: 12px; color: var(--erp-text-muted);"><?= erp_date($r['claim_date']) ?></div>
                  </td>
                  <td>
                    <div><?= esc($r['category']) ?></div>
                    <div style="font-size: 12px; color: var(--erp-text-muted);"><?= esc($r['description']) ?></div>
                  </td>
                  <td class="text-end tnum fw-medium"><?= esc(erp_rupiah($r['amount'])) ?></td>
                  <td><?= erp_status_tag($r['status']) ?></td>
                  <td class="text-end">
                    <?php if ($r['status'] === 'pending'): ?>
                      <div class="d-inline-flex gap-1">
                        <button type="button" class="btn btn-outline-secondary btn-sm" style="color: var(--erp-success); border-color: var(--erp-success-border);" @click="$dispatch('erp-confirm', { title: 'Setujui Klaim', message: 'Setujui reimbursement <?= esc($r['claim_number'], 'js') ?>?', confirmLabel: 'Setujui', tone: 'primary', actionUrl: '<?= base_url('admin/reimbursements/status/' . $r['id'] . '/approved') ?>' })">Setujui</button>
                        <button type="button" class="btn btn-outline-danger btn-sm" @click="$dispatch('erp-confirm', { title: 'Tolak Klaim', message: 'Tolak reimbursement <?= esc($r['claim_number'], 'js') ?>?', confirmLabel: 'Tolak', tone: 'danger', actionUrl: '<?= base_url('admin/reimbursements/status/' . $r['id'] . '/rejected') ?>' })">Tolak</button>
                      </div>
                    <?php elseif ($r['status'] === 'approved'): ?>
                      <button type="button" class="btn btn-outline-secondary btn-sm" @click="$dispatch('erp-confirm', { title: 'Tandai Cair', message: 'Tandai klaim <?= esc($r['claim_number'], 'js') ?> telah dibayarkan?', confirmLabel: 'Tandai Dibayar', tone: 'primary', actionUrl: '<?= base_url('admin/reimbursements/status/' . $r['id'] . '/paid') ?>' })">Bayar</button>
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
      <div class="erp-panel__header"><h2 class="erp-panel__title">Input Klaim Baru</h2></div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('admin/reimbursements/save') ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label">Pegawai</label>
            <?= view('components/searchable_picker', [
                'name'              => 'id_pegawai',
                'items'             => erp_picker_pegawai($pegawaiList),
                'placeholder'       => '-- Pilih Pegawai --',
                'searchPlaceholder' => 'Cari nama atau NIP pegawai...',
                'modalTitle'        => 'Pilih Pegawai',
                'required'          => true,
            ]) ?>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label">Kategori</label>
              <select name="category" class="form-select">
                <option value="Transportasi">Transportasi</option>
                <option value="Konsumsi">Konsumsi</option>
                <option value="Operasional">Operasional</option>
                <option value="Medis">Medis</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label">Tanggal</label>
              <input type="date" name="claim_date" class="form-control tnum" value="<?= date('Y-m-d') ?>" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Nominal (Rp)</label>
            <input type="number" name="amount" class="form-control tnum" min="1000" step="500" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Keterangan</label>
            <input type="text" name="description" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Bukti Struk (Opsional)</label>
            <input type="file" name="receipt_file" class="form-control">
          </div>
          <button type="submit" class="btn btn-primary w-100">Simpan Klaim</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
