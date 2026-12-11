<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<?php if (! empty($holidayName)): ?>
  <div class="alert alert-info py-2 px-3 mb-3" style="font-size: 13px;">
    <strong>Hari Libur:</strong> <?= esc($holidayName) ?> (<?= erp_date($tanggal) ?>). Pegawai yang tidak presensi pada hari libur tidak dicatat sebagai Alpha.
  </div>
<?php endif; ?>

<?php if (! empty($summaryCounts)): ?>
  <div class="erp-metric-strip mb-3">
    <div class="erp-metric-cell">
      <div class="erp-metric-label">Tepat Waktu</div>
      <div class="erp-metric-value" style="color: var(--erp-success, #16a34a);"><?= (int) ($summaryCounts['present'] ?? 0) ?></div>
    </div>
    <div class="erp-metric-cell">
      <div class="erp-metric-label">Terlambat</div>
      <div class="erp-metric-value" style="color: var(--erp-warning, #d97706);"><?= (int) ($summaryCounts['late'] ?? 0) ?></div>
    </div>
    <div class="erp-metric-cell">
      <div class="erp-metric-label">Izin / Cuti</div>
      <div class="erp-metric-value"><?= (int) ($summaryCounts['leave'] ?? 0) ?></div>
    </div>
    <div class="erp-metric-cell">
      <div class="erp-metric-label">Alpha / Belum Presensi</div>
      <div class="erp-metric-value" style="color: <?= ((int) ($summaryCounts['alpha'] ?? 0)) > 0 ? 'var(--erp-danger)' : '#0f172a' ?>;">
        <?= (int) ($summaryCounts['alpha'] ?? 0) ?> Alpha
        <?php if (((int) ($summaryCounts['pending'] ?? 0)) > 0): ?>
          <span style="font-size: 12px; font-weight: 500; color: var(--erp-text-muted);">+ <?= (int) $summaryCounts['pending'] ?> berjalan</span>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endif; ?>

<div class="erp-panel">
  <div class="erp-toolbar">
    <form method="get" action="<?= base_url('admin/rekap_harian') ?>" class="erp-toolbar__filters">
      <input type="date" name="tanggal" class="form-control form-control-sm tnum" value="<?= esc($tanggal) ?>">
      <input type="text" name="q" value="<?= esc($q ?? '') ?>" class="form-control form-control-sm" style="width: 190px;" placeholder="Cari nama / NIP...">
      <select name="branch" class="form-select form-select-sm" style="width: 170px;">
        <option value="">Semua Cabang</option>
        <?php foreach ($branches as $br): ?>
          <option value="<?= (int) $br['id'] ?>" <?= (int) ($branch ?? 0) === (int) $br['id'] ? 'selected' : '' ?>><?= esc($br['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-outline-secondary btn-sm"><?= erp_icon('filter', 13) ?> Tampilkan</button>
    </form>

    <a href="<?= base_url('admin/rekap_harian/form') ?>" class="btn btn-primary btn-sm">
      <?= erp_icon('plus', 14) ?> Tambah Presensi
    </a>
  </div>

  <?php if ($rekap_harian === []): ?>
    <?= view('components/empty_state', [
        'emptyIcon'        => 'clock',
        'emptyTitle'       => 'Belum ada presensi pada ' . erp_date($tanggal),
        'emptyDesc'        => 'Tidak ada data check-in pegawai untuk tanggal dan filter yang dipilih.',
        'emptyActionUrl'   => base_url('admin/rekap_harian/form'),
        'emptyActionLabel' => 'Input Manual',
    ]) ?>
  <?php else: ?>
    <div class="erp-table-wrap">
      <table class="erp-table">
        <thead>
          <tr>
            <th>Pegawai</th>
            <th>Cabang</th>
            <th>Masuk</th>
            <th>Keluar</th>
            <th>Durasi</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rekap_harian as $rh): ?>
            <tr>
              <td>
                <a href="<?= base_url('admin/rekap_harian/detail/' . $rh['id']) ?>" class="erp-row-link"><?= esc($rh['nama'] ?? '-') ?></a>
                <div class="code-id" style="color: var(--erp-text-muted);"><?= esc($rh['nip'] ?? '-') ?></div>
              </td>
              <td><?= esc($rh['nama_lokasi'] ?? '-') ?></td>
              <td class="tnum"><?= esc(substr((string) $rh['jam_masuk'], 0, 5)) ?></td>
              <td class="tnum">
                <?php if (empty($rh['missing_out'])): ?>
                  <?= esc(substr((string) $rh['jam_keluar'], 0, 5)) ?>
                <?php else: ?>
                  <span style="color: var(--erp-warning); font-size: 12px;">Belum Pulang</span>
                <?php endif; ?>
              </td>
              <td class="tnum"><?= esc($rh['durasi']) ?></td>
              <td><?= erp_status_tag($rh['keterlambatan']) ?></td>
              <td class="text-end">
                <div class="d-inline-flex align-items-center gap-1">
                  <a href="<?= base_url('admin/rekap_harian/detail/' . $rh['id']) ?>" class="btn btn-outline-secondary btn-sm">Detail</a>
                  <a href="<?= base_url('admin/rekap_harian/form/' . $rh['id']) ?>" class="btn-icon" title="Edit"><?= erp_icon('edit', 14) ?></a>
                  <button
                    type="button"
                    class="btn-icon text-danger"
                    title="Hapus"
                    @click="$dispatch('erp-confirm', {
                      title: 'Hapus Catatan Presensi',
                      message: 'Hapus data presensi milik <?= esc($rh['nama'] ?? '', 'js') ?> pada <?= esc($rh['tanggal_masuk'], 'js') ?>?',
                      confirmLabel: 'Hapus',
                      tone: 'danger',
                      actionUrl: '<?= base_url('admin/rekap_harian/delete/' . $rh['id']) ?>'
                    })">
                    <?= erp_icon('trash', 14) ?>
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="px-3 py-2 border-top d-flex justify-content-end" style="border-color: var(--erp-border) !important;">
      <?= $pager->links('rekap', 'default_full') ?>
    </div>
  <?php endif; ?>
</div>

<?php if (! empty($missingCheckins)): ?>
  <div class="erp-panel mt-3">
    <div class="erp-panel__header">
      <h2 class="erp-panel__title">Belum Check-in pada <?= erp_date($tanggal) ?> (<?= count($missingCheckins) ?>)</h2>
      <span style="font-size: 12px; color: var(--erp-text-muted);">Otomatis membedakan Izin disetujui, Shift berjalan (Belum Presensi), dan Alpha (hari kerja lewat tanpa keterangan)</span>
    </div>
    <div class="erp-table-wrap">
      <table class="erp-table">
        <thead>
          <tr>
            <th>Pegawai</th>
            <th>Cabang</th>
            <th>Status Kehadiran</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($missingCheckins as $mc): ?>
            <tr>
              <td>
                <div class="fw-medium"><?= esc($mc['nama']) ?></div>
                <div class="code-id" style="color: var(--erp-text-muted);"><?= esc($mc['nip']) ?></div>
              </td>
              <td><?= esc($mc['nama_lokasi'] ?? '-') ?></td>
              <td>
                <?php if (($mc['day_code'] ?? '') === 'leave' || ! empty($mc['leave_note'])): ?>
                  <?= erp_status_tag('disetujui', 'Izin/Cuti: ' . ($mc['leave_note'] ?: 'Disetujui')) ?>
                <?php elseif (($mc['day_code'] ?? '') === 'alpha'): ?>
                  <?= erp_status_tag('alpha', 'Alpha (Tanpa Keterangan)') ?>
                <?php else: ?>
                  <?= erp_status_tag('menunggu', 'Belum Presensi') ?>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <a href="<?= base_url('admin/rekap_harian/form?id_pegawai=' . (int) $mc['id'] . '&tanggal=' . urlencode($tanggal)) ?>" class="btn btn-outline-secondary btn-sm">
                  <?= erp_icon('plus', 13) ?> Input Manual
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?= $this->endSection() ?>
