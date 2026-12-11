<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="erp-metric-strip mb-3">
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Hari Kerja</div>
    <div class="erp-metric-value"><?= (int) ($summary['working_days'] ?? 0) ?></div>
  </div>
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Hadir</div>
    <div class="erp-metric-value" style="color: var(--erp-success, #16a34a);"><?= (int) ($summary['attendance_days'] ?? 0) ?></div>
  </div>
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Terlambat / Izin</div>
    <div class="erp-metric-value"><?= (int) ($summary['late_count'] ?? 0) ?>x · <?= (int) ($summary['leave_days'] ?? 0) ?> izin</div>
  </div>
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Alpha (Tidak Hadir)</div>
    <div class="erp-metric-value" style="color: <?= ((int) ($summary['alpha_days'] ?? 0)) > 0 ? 'var(--erp-danger)' : '#0f172a' ?>;">
      <?= (int) ($summary['alpha_days'] ?? 0) ?> hari
    </div>
  </div>
</div>

<div class="erp-panel">
  <div class="erp-toolbar">
    <form method="get" action="<?= base_url('rekap_presensi') ?>" class="erp-toolbar__filters">
      <select name="bulan" class="form-select form-select-sm" style="width: 150px;" onchange="this.form.submit()">
        <?php for ($i = 1; $i <= 12; $i++): ?>
          <option value="<?= $i ?>" <?= $i === (int) $bulan ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $i, 1)) ?></option>
        <?php endfor; ?>
      </select>
      <input type="number" name="tahun" class="form-control form-control-sm tnum" style="width: 100px;" value="<?= (int) $tahun ?>" min="2020" max="<?= date('Y') ?>" onchange="this.form.submit()">
    </form>
    <div class="d-flex gap-2">
      <a href="<?= base_url('ketidakhadiran') ?>" class="btn btn-outline-secondary btn-sm">Ajukan Izin / Cuti</a>
      <a href="<?= base_url('my/corrections') ?>" class="btn btn-outline-primary btn-sm">
        <?= erp_icon('edit', 14) ?> Koreksi Presensi
      </a>
    </div>
  </div>

  <?php if ($rekap_presensi === []): ?>
    <?= view('components/empty_state', [
        'emptyIcon'  => 'calendar',
        'emptyTitle' => 'Belum ada catatan presensi bulan ini',
        'emptyDesc'  => 'Data kehadiran, izin, dan hari kerja pada periode yang dipilih akan tampil di sini.',
    ]) ?>
  <?php else: ?>
    <div class="erp-table-wrap">
      <table class="erp-table">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Hari</th>
            <th>Jam Masuk</th>
            <th>Jam Keluar</th>
            <th>Catatan / Keterangan</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rekap_presensi as $rp): ?>
            <tr>
              <td class="tnum"><?= erp_date($rp['tanggal_masuk']) ?></td>
              <td><?= esc($rp['hari']) ?></td>
              <td class="tnum"><?= ! empty($rp['jam_masuk']) ? esc(substr((string) $rp['jam_masuk'], 0, 5)) : '—' ?></td>
              <td class="tnum"><?= (! empty($rp['jam_keluar']) && $rp['jam_keluar'] !== '00:00:00') ? esc(substr((string) $rp['jam_keluar'], 0, 5)) : '—' ?></td>
              <td><?= esc($rp['catatan_masuk'] ?: '—') ?></td>
              <td>
                <?= erp_status_tag($rp['status']) ?>
                <?php if ($rp['status'] === 'Terlambat'): ?>
                  <span class="ms-1 tnum" style="font-size: 12px; color: var(--erp-text-muted);">(<?= esc(str_replace('Terlambat ', '', (string) $rp['keterlambatan'])) ?>)</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>
