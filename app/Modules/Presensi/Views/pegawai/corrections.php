<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<?php
$typeLabels = [
    'missed_in'       => 'Lupa Check-in',
    'missed_out'      => 'Lupa Check-out',
    'missed_both'     => 'Lupa Masuk & Keluar',
    'time_adjustment' => 'Koreksi Jam / Teknis',
];
?>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="erp-panel">
      <div class="erp-panel__header">
        <h2 class="erp-panel__title">Riwayat Pengajuan Koreksi Presensi</h2>
      </div>
      <?php if ($rows === []): ?>
        <?= view('components/empty_state', [
            'emptyIcon'  => 'edit',
            'emptyTitle' => 'Belum ada pengajuan koreksi',
            'emptyDesc'  => 'Gunakan form di samping jika lupa presensi masuk/pulang atau terjadi kendala teknis saat check-in.',
        ]) ?>
      <?php else: ?>
        <div class="erp-table-wrap">
          <table class="erp-table">
            <thead>
              <tr>
                <th>Tanggal</th>
                <th>Jenis</th>
                <th>Jam Diajukan</th>
                <th>Alasan</th>
                <th>Status</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <?php $cType = (string) ($r['correction_type'] ?? 'missed_both'); ?>
                <tr>
                  <td class="tnum"><?= erp_date($r['work_date']) ?></td>
                  <td><?= esc($typeLabels[$cType] ?? 'Koreksi') ?></td>
                  <td class="tnum">
                    <?= esc(substr((string) $r['requested_in'], 0, 5)) ?>
                    –
                    <?= ! empty($r['requested_out']) ? esc(substr((string) $r['requested_out'], 0, 5)) : '—' ?>
                  </td>
                  <td>
                    <div><?= esc($r['reason']) ?></div>
                    <?php if (! empty($r['evidence_file'])): ?>
                      <a href="<?= base_url('uploads/corrections/' . basename((string) $r['evidence_file'])) ?>" target="_blank" style="font-size: 12px;">Lihat Bukti</a>
                    <?php endif; ?>
                  </td>
                  <td><?= erp_status_tag($r['status']) ?></td>
                  <td class="text-end">
                    <?php if ($r['status'] === 'pending'): ?>
                      <button
                        type="button"
                        class="btn btn-outline-danger btn-sm"
                        @click="$dispatch('erp-confirm', {
                          title: 'Batalkan Pengajuan',
                          message: 'Batalkan koreksi presensi tanggal <?= esc($r['work_date'], 'js') ?>?',
                          confirmLabel: 'Batalkan',
                          tone: 'danger',
                          actionUrl: '<?= base_url('my/corrections/delete/' . $r['id']) ?>'
                        })">
                        Batal
                      </button>
                    <?php else: ?>
                      <span style="font-size: 12px; color: var(--erp-text-muted);">Selesai</span>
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
      <div class="erp-panel__header"><h2 class="erp-panel__title">Ajukan Koreksi Baru</h2></div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('my/corrections/save') ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label">Jenis Kendala <span class="text-danger">*</span></label>
            <?php $selType = old('correction_type', $prefillType); ?>
            <select name="correction_type" class="form-select" required>
              <?php foreach ($typeLabels as $k => $lbl): ?>
                <option value="<?= esc($k) ?>" <?= $selType === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Tanggal Kerja <span class="text-danger">*</span></label>
            <input type="date" name="work_date" class="form-control tnum" value="<?= esc(old('work_date', $prefillDate)) ?>" max="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label">Jam Masuk <span class="text-danger">*</span></label>
              <input type="time" name="requested_in" class="form-control tnum" value="<?= esc(old('requested_in', $prefillIn)) ?>" required>
            </div>
            <div class="col-6">
              <label class="form-label">Jam Keluar</label>
              <input type="time" name="requested_out" class="form-control tnum" value="<?= esc(old('requested_out', $prefillOut)) ?>">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Alasan / Kronologi <span class="text-danger">*</span></label>
            <textarea name="reason" class="form-control" rows="2" placeholder="Misal: Datang 08:45 namun GPS gagal lock / lupa tekan tombol pulang..." required><?= esc(old('reason', '')) ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Bukti Pendukung (Opsional)</label>
            <input type="file" name="evidence_file" class="form-control form-control-sm" accept=".png,.jpg,.jpeg,.webp,.pdf">
            <div class="form-hint">Screenshot chat, foto kehadiran, atau dokumen pendukung (maks 2MB).</div>
          </div>
          <button type="submit" class="btn btn-primary w-100"><?= erp_icon('check', 14) ?> Kirim Pengajuan</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
