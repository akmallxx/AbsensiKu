<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="erp-panel">
      <div class="erp-panel__header">
        <h2 class="erp-panel__title">Rincian Presensi &amp; Catatan</h2>
        <div class="d-flex gap-2">
          <a href="<?= base_url('admin/rekap_harian?tanggal=' . urlencode($rekap_harian['tanggal_masuk'])) ?>" class="btn btn-outline-secondary btn-sm"><?= erp_icon('arrow-left', 14) ?> Kembali</a>
          <a href="<?= base_url('admin/rekap_harian/form/' . $rekap_harian['id']) ?>" class="btn btn-primary btn-sm"><?= erp_icon('edit', 14) ?> Edit</a>
        </div>
      </div>
      <div class="erp-panel__body">
        <dl class="erp-dl">
          <dt>Pegawai</dt><dd><?= esc($rekap_harian['nama']) ?> <span class="code-id ms-1">(<?= esc($rekap_harian['nip']) ?>)</span></dd>
          <dt>Cabang / Lokasi</dt><dd><?= esc($rekap_harian['nama_lokasi'] ?? '-') ?></dd>
          <dt>Tanggal Masuk</dt><dd class="tnum"><?= erp_date($rekap_harian['tanggal_masuk']) ?></dd>
          <dt>Jam Masuk</dt><dd class="tnum"><?= esc($rekap_harian['jam_masuk']) ?></dd>
          <dt>Status Ketepatan</dt><dd><?= erp_status_tag($rekap_harian['keterlambatan']) ?></dd>
          <dt>Catatan Masuk</dt><dd><?= esc($rekap_harian['catatan_masuk'] ?: '—') ?></dd>
          <dt>Tanggal Keluar</dt><dd class="tnum"><?= erp_date($rekap_harian['tanggal_keluar'] ?? null) ?></dd>
          <dt>Jam Keluar</dt><dd class="tnum"><?= (! empty($rekap_harian['jam_keluar']) && $rekap_harian['jam_keluar'] !== '00:00:00') ? esc($rekap_harian['jam_keluar']) : '—' ?></dd>
          <dt>Durasi Kerja</dt><dd class="tnum"><?= esc($rekap_harian['durasi']) ?></dd>
          <dt>Catatan Keluar</dt><dd><?= esc($rekap_harian['catatan_keluar'] ?: '—') ?></dd>
          <dt>Verifikasi Wajah</dt>
          <dd>
            <?php if (! empty($rekap_harian['face_verified'])): ?>
              <?= erp_status_tag('disetujui', 'Terverifikasi (' . number_format((float) ($rekap_harian['face_confidence'] ?? 0), 1) . '%)') ?>
              <?php if (! empty($rekap_harian['liveness_passed'])): ?>
                <span class="ms-1" style="font-size: 12px; color: var(--erp-text-muted);">· Liveness Lulus</span>
              <?php endif; ?>
            <?php else: ?>
              <?= erp_status_tag('draft', 'Manual / Belum Biometrik') ?>
            <?php endif; ?>
          </dd>
        </dl>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title">Bukti Foto Check-in / Check-out</h2></div>
      <div class="erp-panel__body">
        <div class="row g-3">
          <div class="col-6">
            <div style="font-size: 12px; color: var(--erp-text-muted);" class="mb-1">Foto Masuk</div>
            <?php if (! empty($rekap_harian['foto_masuk'])): ?>
              <img src="<?= base_url('uploads/' . $rekap_harian['foto_masuk']) ?>" alt="Foto Masuk" class="img-fluid rounded-1 border" style="border-color: var(--erp-border) !important;">
            <?php else: ?>
              <div class="p-3 text-center rounded-1" style="background: var(--erp-surface-subtle); font-size: 12px; color: var(--erp-text-muted);">Tidak ada foto</div>
            <?php endif; ?>
          </div>
          <div class="col-6">
            <div style="font-size: 12px; color: var(--erp-text-muted);" class="mb-1">Foto Keluar</div>
            <?php if (! empty($rekap_harian['foto_keluar'])): ?>
              <img src="<?= base_url('uploads/' . $rekap_harian['foto_keluar']) ?>" alt="Foto Keluar" class="img-fluid rounded-1 border" style="border-color: var(--erp-border) !important;">
            <?php else: ?>
              <div class="p-3 text-center rounded-1" style="background: var(--erp-surface-subtle); font-size: 12px; color: var(--erp-text-muted);">Tidak ada foto</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
