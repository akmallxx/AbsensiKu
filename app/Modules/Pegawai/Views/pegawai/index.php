<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="erp-panel">
      <div class="erp-panel__header">
        <h2 class="erp-panel__title">Informasi Kepegawaian</h2>
        <a href="<?= base_url('my/profile/edit') ?>" class="btn btn-primary btn-sm"><?= erp_icon('edit', 14) ?> Edit Profil</a>
      </div>
      <div class="erp-panel__body">
        <div class="d-flex align-items-center gap-3 pb-3 mb-3 border-bottom" style="border-color: var(--erp-border) !important;">
          <img src="<?= base_url(! empty($pegawai['foto']) ? 'profile/' . $pegawai['foto'] : 'profile/nopp.png') ?>" alt="" style="width: 60px; height: 60px; border-radius: var(--erp-r-md); object-fit: cover; border: 1px solid var(--erp-border);">
          <div>
            <div class="fw-semibold" style="font-size: 16px;"><?= esc($pegawai['nama'] ?? '-') ?></div>
            <div style="font-size: 13px; color: var(--erp-text-muted);">
              <span class="code-id"><?= esc($pegawai['nip'] ?? '-') ?></span> · <?= esc($pegawai['jabatan'] ?? '-') ?>
            </div>
          </div>
        </div>

        <dl class="erp-dl">
          <dt>Username</dt><dd class="code-id"><?= esc($pegawai['username'] ?? '-') ?></dd>
          <dt>Jenis Kelamin</dt><dd><?= esc($pegawai['jenis_kelamin'] ?? '-') ?></dd>
          <dt>No. Handphone</dt><dd class="tnum"><?= esc($pegawai['no_handphone'] ?? '-') ?></dd>
          <dt>Alamat</dt><dd><?= esc($pegawai['alamat'] ?? '-') ?></dd>
          <dt>Cabang / Lokasi</dt>
          <dd>
            <?php if (! empty($lokasi_presensi)): ?>
              <?= esc($lokasi_presensi['nama_lokasi']) ?>
              <span class="tnum" style="color: var(--erp-text-muted);">(<?= esc(substr((string) $lokasi_presensi['jam_masuk'], 0, 5)) ?> – <?= esc(substr((string) $lokasi_presensi['jam_pulang'], 0, 5)) ?> <?= esc($lokasi_presensi['zona_waktu']) ?>)</span>
            <?php else: ?>
              —
            <?php endif; ?>
          </dd>
          <dt>Status</dt><dd><?= erp_status_tag($pegawai['status'] ?? 'Aktif') ?></dd>
          <dt>Role</dt><dd><?= esc($pegawai['role'] ?? '-') ?></dd>
        </dl>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
