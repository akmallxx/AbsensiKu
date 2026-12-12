<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row">
  <div class="col-lg-6">
    <div class="erp-panel">
      <div class="erp-panel__header">
        <h2 class="erp-panel__title">Detail Pengajuan</h2>
        <a href="<?= base_url('ketidakhadiran') ?>" class="btn btn-outline-secondary btn-sm"><?= erp_icon('arrow-left', 14) ?> Kembali</a>
      </div>
      <div class="erp-panel__body">
        <dl class="erp-dl mb-3">
          <dt>Jenis</dt><dd><?= esc($ketidakhadiran['keterangan']) ?></dd>
          <dt>Periode</dt><dd class="tnum"><?= erp_date($ketidakhadiran['tanggal_awal']) ?> – <?= erp_date($ketidakhadiran['tanggal_akhir']) ?></dd>
          <dt>Deskripsi</dt><dd><?= esc($ketidakhadiran['deskripsi']) ?></dd>
          <dt>Lampiran</dt>
          <dd>
            <?php if (! empty($ketidakhadiran['file'])): ?>
              <a href="<?= base_url('uploads/ketidakhadiran/' . $ketidakhadiran['file']) ?>" target="_blank" class="btn btn-outline-secondary btn-sm">Lihat File</a>
            <?php else: ?>
              —
            <?php endif; ?>
          </dd>
          <dt>Status</dt><dd><?= erp_status_tag($ketidakhadiran['status_pengajuan']) ?></dd>
        </dl>

        <?php if ($ketidakhadiran['status_pengajuan'] === 'menunggu'): ?>
          <div class="pt-3 border-top" style="border-color: var(--erp-border) !important;">
            <button
              type="button"
              class="btn btn-outline-danger btn-sm"
              @click="$dispatch('erp-confirm', {
                title: 'Batalkan Pengajuan',
                message: 'Yakin ingin membatalkan pengajuan ini?',
                confirmLabel: 'Batalkan',
                tone: 'danger',
                actionUrl: '<?= base_url('ketidakhadiran/delete/' . $ketidakhadiran['id']) ?>'
              })">Batalkan Pengajuan</button>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
