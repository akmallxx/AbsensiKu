<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title">Riwayat Reimbursement Saya</h2></div>
      <?php if ($rows === []): ?>
        <?= view('components/empty_state', ['emptyIcon' => 'receipt', 'emptyTitle' => 'Belum ada klaim reimbursement', 'emptyDesc' => 'Gunakan form di samping untuk mengajukan klaim biaya perjalanan dinas atau operasional.']) ?>
      <?php else: ?>
        <div class="erp-table-wrap">
          <table class="erp-table">
            <thead><tr><th>No. Klaim</th><th>Tanggal</th><th>Kategori &amp; Deskripsi</th><th class="text-end">Nominal</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td class="code-id"><?= esc($r['claim_number']) ?></td>
                  <td class="tnum"><?= erp_date($r['claim_date']) ?></td>
                  <td>
                    <div class="fw-medium"><?= esc($r['category']) ?></div>
                    <div style="font-size: 12px; color: var(--erp-text-muted);"><?= esc($r['description']) ?></div>
                  </td>
                  <td class="text-end tnum fw-medium"><?= esc(erp_rupiah($r['amount'])) ?></td>
                  <td><?= erp_status_tag($r['status']) ?></td>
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
      <div class="erp-panel__header"><h2 class="erp-panel__title">Ajukan Reimbursement</h2></div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('my/reimbursements/save') ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label">Kategori</label>
            <select name="category" class="form-select">
              <option value="Transportasi">Transportasi</option>
              <option value="Konsumsi">Konsumsi</option>
              <option value="Operasional">Operasional</option>
              <option value="Medis">Medis</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Tanggal Transaksi</label>
            <input type="date" name="claim_date" class="form-control tnum" value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Nominal (Rp)</label>
            <input type="number" name="amount" class="form-control tnum" min="1000" step="500" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Keterangan</label>
            <input type="text" name="description" class="form-control" placeholder="Contoh: BBM kunjungan klien" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Foto Struk / Kwitansi</label>
            <input type="file" name="receipt_file" class="form-control">
          </div>
          <button type="submit" class="btn btn-primary w-100">Kirim Pengajuan</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
