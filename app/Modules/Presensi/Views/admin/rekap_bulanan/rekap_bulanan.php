<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="erp-panel">
  <div class="erp-toolbar">
    <form method="get" action="<?= base_url('admin/rekap_bulanan') ?>" class="erp-toolbar__filters">
      <select name="month" class="form-select form-select-sm" style="width: 150px;">
        <option value="">Semua Bulan</option>
        <?php for ($m = 1; $m <= 12; $m++): ?>
          <option value="<?= $m ?>" <?= (int) $selected_month === $m ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
        <?php endfor; ?>
      </select>
      <select name="year" class="form-select form-select-sm tnum" style="width: 120px;">
        <option value="">Semua Tahun</option>
        <?php for ($y = (int) date('Y'); $y >= 2020; $y--): ?>
          <option value="<?= $y ?>" <?= (int) $selected_year === $y ? 'selected' : '' ?>><?= $y ?></option>
        <?php endfor; ?>
      </select>
      <button type="submit" class="btn btn-outline-secondary btn-sm"><?= erp_icon('filter', 13) ?> Tampilkan</button>
    </form>

    <a href="<?= base_url('admin/rekap_bulanan/exportToCSV?month=' . urlencode((string) $selected_month) . '&year=' . urlencode((string) $selected_year)) ?>" class="btn btn-outline-secondary btn-sm">
      <?= erp_icon('download', 14) ?> Export CSV
    </a>
  </div>

  <?php if ($rekap_bulanan === []): ?>
    <?= view('components/empty_state', [
        'emptyIcon'  => 'calendar',
        'emptyTitle' => 'Belum ada data rekap pada periode ini',
        'emptyDesc'  => 'Pilih bulan/tahun lain untuk melihat ringkasan kehadiran bulanan.',
    ]) ?>
  <?php else: ?>
    <div class="erp-table-wrap">
      <table class="erp-table">
        <thead>
          <tr>
            <th>NIP</th>
            <th>Nama Pegawai</th>
            <th class="text-end">Hari Kerja</th>
            <th class="text-end">Total Hadir</th>
            <th class="text-end">Telat (x / Durasi)</th>
            <th class="text-end">Izin / Cuti</th>
            <th class="text-end">Alpha</th>
            <th class="text-end">Total Jam Kerja</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rekap_bulanan as $rb): ?>
            <tr>
              <td class="code-id"><?= esc($rb['nip_pegawai']) ?></td>
              <td class="fw-medium"><?= esc($rb['nama_pegawai']) ?></td>
              <td class="text-end tnum"><?= (int) ($rb['working_days'] ?? 0) ?> hr</td>
              <td class="text-end tnum fw-semibold"><?= (int) $rb['jumlah_kehadiran'] ?> hr</td>
              <td class="text-end tnum"><?= (int) ($rb['late_count'] ?? 0) ?>x · <?= esc(gmdate('H:i:s', (int) $rb['total_lateness'])) ?></td>
              <td class="text-end tnum"><?= (int) $rb['total_absences'] ?> hr</td>
              <td class="text-end tnum">
                <?php if ((int) ($rb['total_alpha'] ?? 0) > 0): ?>
                  <?= erp_status_tag('alpha', (int) $rb['total_alpha'] . ' hr') ?>
                <?php else: ?>
                  <span style="color: var(--erp-text-muted);">0 hr</span>
                <?php endif; ?>
              </td>
              <td class="text-end tnum"><?= esc(gmdate('H:i:s', (int) $rb['total_hours_worked'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>
