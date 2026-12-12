<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row">
  <div class="col-lg-7">
    <div class="erp-panel">
      <div class="erp-panel__header">
        <h2 class="erp-panel__title">Detail Pengajuan Ketidakhadiran</h2>
        <a href="<?= base_url('admin/ketidakhadiran') ?>" class="btn btn-outline-secondary btn-sm"><?= erp_icon('arrow-left', 14) ?> Kembali</a>
      </div>
      <div class="erp-panel__body">
        <dl class="erp-dl mb-4">
          <dt>Pegawai</dt><dd><?= esc($ketidakhadiran['nama_pegawai'] ?? '-') ?> <span class="code-id ms-1">(<?= esc($ketidakhadiran['nip'] ?? '-') ?>)</span></dd>
          <dt>Keterangan</dt><dd><?= esc($ketidakhadiran['keterangan']) ?></dd>
          <dt>Periode</dt><dd class="tnum"><?= erp_date($ketidakhadiran['tanggal_awal']) ?> – <?= erp_date($ketidakhadiran['tanggal_akhir']) ?></dd>
          <dt>Deskripsi</dt><dd><?= esc($ketidakhadiran['deskripsi']) ?></dd>
          <dt>Lampiran</dt>
          <dd>
            <?php if (! empty($ketidakhadiran['file'])): ?>
              <a href="<?= base_url('uploads/ketidakhadiran/' . $ketidakhadiran['file']) ?>" target="_blank" class="btn btn-outline-secondary btn-sm">Lihat Lampiran</a>
            <?php else: ?>
              —
            <?php endif; ?>
          </dd>
          <dt>Status</dt><dd><?= erp_status_tag($ketidakhadiran['status_pengajuan']) ?></dd>
        </dl>

        <?php if ($ketidakhadiran['status_pengajuan'] === 'menunggu' && erp_can('leave.approve')): ?>
          <div class="d-flex gap-2 pt-3 border-top" style="border-color: var(--erp-border) !important;">
            <button
              type="button"
              class="btn btn-primary btn-sm"
              @click="$dispatch('erp-confirm', {
                title: 'Setujui Pengajuan',
                message: 'Setujui pengajuan <?= esc($ketidakhadiran['keterangan'], 'js') ?> ini?',
                confirmLabel: 'Setujui',
                tone: 'primary',
                actionUrl: '<?= base_url('admin/ketidakhadiran/statuses/' . $ketidakhadiran['id'] . '/disetujui') ?>'
              })">Setujui Pengajuan</button>
            <button
              type="button"
              class="btn btn-outline-danger btn-sm"
              @click="$dispatch('erp-confirm', {
                title: 'Tolak Pengajuan',
                message: 'Tolak pengajuan <?= esc($ketidakhadiran['keterangan'], 'js') ?> ini?',
                confirmLabel: 'Tolak',
                tone: 'danger',
                actionUrl: '<?= base_url('admin/ketidakhadiran/statuses/' . $ketidakhadiran['id'] . '/ditolak') ?>'
              })">Tolak</button>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
