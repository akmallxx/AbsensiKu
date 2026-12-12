<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<?php $branchLogo = erp_logo_url($lokasi_presensi['logo'] ?? null); ?>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="erp-panel h-100">
      <div class="erp-panel__header">
        <h2 class="erp-panel__title">Profil Cabang &amp; Geofence</h2>
        <div class="d-flex gap-2">
          <a href="<?= base_url('admin/lokasi_presensi') ?>" class="btn btn-outline-secondary btn-sm"><?= erp_icon('arrow-left', 14) ?> Kembali</a>
          <a href="<?= base_url('admin/lokasi_presensi/form/' . $lokasi_presensi['id']) ?>" class="btn btn-primary btn-sm"><?= erp_icon('edit', 14) ?> Edit</a>
        </div>
      </div>
      <div class="erp-panel__body">
        <div class="d-flex align-items-center gap-3 pb-3 mb-3 border-bottom" style="border-color: var(--erp-border) !important;">
          <div class="d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden" style="width: 52px; height: 52px; border: 1px solid var(--erp-border); border-radius: var(--erp-r-sm); background: var(--erp-surface-subtle);">
            <?php if ($branchLogo): ?>
              <img src="<?= esc($branchLogo) ?>" alt="<?= esc($lokasi_presensi['nama_lokasi']) ?>" style="width: 100%; height: 100%; object-fit: contain; padding: 4px; background: #fff;">
            <?php else: ?>
              <span class="fw-semibold" style="font-size: 14px; color: var(--erp-text-muted);"><?= esc(strtoupper(substr($lokasi_presensi['nama_lokasi'], 0, 2))) ?></span>
            <?php endif; ?>
          </div>
          <div>
            <div class="fw-semibold" style="font-size: 15px;"><?= esc($lokasi_presensi['nama_lokasi']) ?></div>
            <div class="code-id" style="color: var(--erp-text-muted);">BR-<?= str_pad((string) $lokasi_presensi['id'], 2, '0', STR_PAD_LEFT) ?> · <?= esc($lokasi_presensi['tipe_lokasi']) ?></div>
          </div>
        </div>

        <dl class="erp-dl">
          <dt>Alamat</dt><dd><?= esc($lokasi_presensi['alamat_lokasi']) ?></dd>
          <dt>Tipe</dt><dd><?= erp_status_tag('info', $lokasi_presensi['tipe_lokasi']) ?></dd>
          <dt>Koordinat</dt><dd class="code-id"><?= esc($lokasi_presensi['latitude']) ?>, <?= esc($lokasi_presensi['longitude']) ?></dd>
          <dt>Radius Presensi</dt><dd class="tnum"><?= (int) $lokasi_presensi['radius'] ?> meter</dd>
          <dt>Zona Waktu</dt><dd><?= esc($lokasi_presensi['zona_waktu']) ?></dd>
          <dt>Jam Kerja Default</dt><dd class="tnum"><?= esc($lokasi_presensi['jam_masuk']) ?> – <?= esc($lokasi_presensi['jam_pulang']) ?></dd>
        </dl>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="erp-panel h-100">
      <div class="erp-panel__header"><h2 class="erp-panel__title">Peta Radius Presensi</h2></div>
      <div class="erp-panel__body">
        <div id="map-detail" style="height: 350px; width: 100%; border-radius: var(--erp-r-sm); border: 1px solid var(--erp-border);"></div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const rawLat = Number("<?= esc($lokasi_presensi['latitude'], 'js') ?>");
    const rawLng = Number("<?= esc($lokasi_presensi['longitude'], 'js') ?>");
    const lat = Number.isFinite(rawLat) ? rawLat : -6.200000;
    const lng = Number.isFinite(rawLng) ? rawLng : 106.816666;
    const radius = parseInt("<?= (int) $lokasi_presensi['radius'] ?>", 10) || 50;

    const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' });
    const satLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, attribution: '© Esri' });
    const map = L.map('map-detail', { center: [lat, lng], zoom: 17, layers: [osmLayer] });
    L.control.layers({ 'Peta Jalan': osmLayer, 'Satelit': satLayer }, null, { position: 'topright' }).addTo(map);

    L.marker([lat, lng]).addTo(map).bindPopup("<strong><?= esc($lokasi_presensi['nama_lokasi'], 'js') ?></strong>").openPopup();
    L.circle([lat, lng], { color: '#1D4ED8', fillColor: '#1D4ED8', fillOpacity: 0.14, weight: 1.5, radius }).addTo(map);
  });
</script>
<?= $this->endSection() ?>
