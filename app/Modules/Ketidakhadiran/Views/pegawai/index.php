<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<?php if ($leaveBalance !== []): ?>
  <div class="erp-metric-strip">
    <?php foreach ($leaveBalance as $lb): ?>
      <div class="erp-metric-cell">
        <div class="erp-metric-label"><?= esc($lb['leave_name']) ?> (<?= (int) $tahun ?>)</div>
        <div class="erp-metric-value"><?= (int) ($lb['allocated_days'] - $lb['used_days']) ?> <span style="font-size: 13px; font-weight: 500; color: var(--erp-text-muted);">hari tersisa</span></div>
        <div class="erp-metric-meta tnum">Terpakai <?= (int) $lb['used_days'] ?> / <?= (int) $lb['allocated_days'] ?> hari</div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="erp-panel">
  <div class="erp-toolbar">
    <form method="get" action="<?= base_url('ketidakhadiran') ?>" class="erp-toolbar__filters">
      <select name="bulan" class="form-select form-select-sm" style="width: 140px;" onchange="this.form.submit()">
        <?php for ($i = 1; $i <= 12; $i++): ?>
          <option value="<?= $i ?>" <?= $i === (int) $bulan ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $i, 1)) ?></option>
        <?php endfor; ?>
      </select>
      <input type="number" name="tahun" class="form-control form-control-sm tnum" style="width: 95px;" value="<?= (int) $tahun ?>" min="2020" max="<?= date('Y') + 1 ?>" onchange="this.form.submit()">
    </form>

    <a href="<?= base_url('ketidakhadiran/form') ?>" class="btn btn-primary btn-sm">
      <?= erp_icon('plus', 14) ?> Ajukan Cuti / Izin
    </a>
  </div>

  <?php if ($ketidakhadiran === []): ?>
    <?= view('components/empty_state', [
        'emptyIcon'        => 'file-text',
        'emptyTitle'       => 'Belum ada pengajuan bulan ini',
        'emptyDesc'        => 'Ajukan cuti, izin, atau sakit dengan melampirkan dokumen pendukung bila perlu.',
        'emptyActionUrl'   => base_url('ketidakhadiran/form'),
        'emptyActionLabel' => 'Ajukan Cuti / Izin',
    ]) ?>
  <?php else: ?>
    <div class="erp-table-wrap">
      <table class="erp-table">
        <thead>
          <tr>
            <th>Jenis</th>
            <th>Periode</th>
            <th>Deskripsi</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($ketidakhadiran as $kh): ?>
            <tr>
              <td class="fw-medium"><?= esc($kh['keterangan']) ?></td>
              <td class="tnum"><?= erp_date($kh['tanggal_awal']) ?> – <?= erp_date($kh['tanggal_akhir']) ?></td>
              <td style="max-width: 320px;"><?= esc($kh['deskripsi']) ?></td>
              <td><?= erp_status_tag($kh['status_pengajuan']) ?></td>
              <td class="text-end">
                <div class="d-inline-flex align-items-center gap-1">
                  <a href="<?= base_url('ketidakhadiran/detail/' . $kh['id']) ?>" class="btn btn-outline-secondary btn-sm">Detail</a>
                  <?php if ($kh['status_pengajuan'] === 'menunggu'): ?>
                    <a href="<?= base_url('ketidakhadiran/form/' . $kh['id']) ?>" class="btn-icon" title="Edit"><?= erp_icon('edit', 14) ?></a>
                    <button
                      type="button"
                      class="btn-icon text-danger"
                      title="Batalkan"
                      @click="$dispatch('erp-confirm', {
                        title: 'Batalkan Pengajuan',
                        message: 'Yakin ingin membatalkan pengajuan <?= esc($kh['keterangan'], 'js') ?> ini?',
                        confirmLabel: 'Batalkan Pengajuan',
                        tone: 'danger',
                        actionUrl: '<?= base_url('ketidakhadiran/delete/' . $kh['id']) ?>'
                      })"><?= erp_icon('trash', 14) ?></button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>
