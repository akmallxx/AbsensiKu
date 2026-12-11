<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<div class="row g-3">
  <div class="col-lg-7">
    <div class="erp-panel h-100">
      <div class="erp-panel__header">
        <h2 class="erp-panel__title">Pin Koordinat Cabang</h2>
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="getCurrentLocation()">
          <?= erp_icon('map-pin', 14) ?> Gunakan Lokasi Saat Ini
        </button>
      </div>
      <div class="erp-panel__body">
        <div id="map" style="height: 430px; width: 100%; border-radius: var(--erp-r-sm); border: 1px solid var(--erp-border);"></div>
        <div class="form-hint">Klik peta atau geser penanda untuk mengisi Latitude &amp; Longitude otomatis.</div>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title">Detail &amp; Profil Cabang</h2></div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('admin/lokasi_presensi/save/' . ($lokasi_presensi['id'] ?? '')) ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="existing_logo" value="<?= esc($lokasi_presensi['logo'] ?? '') ?>">

          <?= view('components/logo_field', [
              'currentLogo'  => $lokasi_presensi['logo'] ?? null,
              'fallbackText' => $lokasi_presensi['nama_lokasi'] ?? 'CB',
              'errorMessage' => isset($validation) ? $validation->getError('logo') : null,
          ]) ?>

          <div class="mb-3">
            <label class="form-label">Nama Cabang / Lokasi <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="nama_lokasi" placeholder="Contoh: Kantor Pusat Jakarta" value="<?= esc(old('nama_lokasi', $lokasi_presensi['nama_lokasi'] ?? '')) ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Alamat Lengkap <span class="text-danger">*</span></label>
            <textarea class="form-control" name="alamat_lokasi" rows="2" required><?= esc(old('alamat_lokasi', $lokasi_presensi['alamat_lokasi'] ?? '')) ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Tipe Lokasi <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="tipe_lokasi" placeholder="Kantor Pusat / Cabang / Gudang" value="<?= esc(old('tipe_lokasi', $lokasi_presensi['tipe_lokasi'] ?? 'Cabang')) ?>" required>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label">Latitude</label>
              <input type="text" class="form-control code-id" id="latitude" name="latitude" value="<?= esc(old('latitude', $lokasi_presensi['latitude'] ?? '-7.874859')) ?>" required>
            </div>
            <div class="col-6">
              <label class="form-label">Longitude</label>
              <input type="text" class="form-control code-id" id="longitude" name="longitude" value="<?= esc(old('longitude', $lokasi_presensi['longitude'] ?? '110.359690')) ?>" required>
            </div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label">Radius (Meter)</label>
              <input type="number" class="form-control tnum" id="radius" name="radius" value="<?= esc(old('radius', $lokasi_presensi['radius'] ?? '100')) ?>" required>
            </div>
            <div class="col-6">
              <label class="form-label">Zona Waktu</label>
              <?php $zw = old('zona_waktu', $lokasi_presensi['zona_waktu'] ?? 'WIB'); ?>
              <select name="zona_waktu" class="form-select" required>
                <option value="WIB" <?= $zw === 'WIB' ? 'selected' : '' ?>>WIB</option>
                <option value="WITA" <?= $zw === 'WITA' ? 'selected' : '' ?>>WITA</option>
                <option value="WIT" <?= $zw === 'WIT' ? 'selected' : '' ?>>WIT</option>
              </select>
            </div>
          </div>
          <div class="row g-2 mb-4">
            <div class="col-6">
              <label class="form-label">Jam Masuk</label>
              <input type="time" class="form-control tnum" name="jam_masuk" value="<?= esc(old('jam_masuk', $lokasi_presensi['jam_masuk'] ?? '09:00')) ?>" required>
            </div>
            <div class="col-6">
              <label class="form-label">Jam Pulang</label>
              <input type="time" class="form-control tnum" name="jam_pulang" value="<?= esc(old('jam_pulang', $lokasi_presensi['jam_pulang'] ?? '17:00')) ?>" required>
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2">
            <a href="<?= base_url('admin/lokasi_presensi') ?>" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-primary"><?= erp_icon('check', 14) ?> Simpan Cabang</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const radiusInput = document.getElementById('radius');

    const initLat = parseFloat(latInput.value) || -7.874859;
    const initLng = parseFloat(lngInput.value) || 110.359690;
    const initRadius = parseInt(radiusInput.value, 10) || 100;

    const map = L.map('map').setView([initLat, initLng], 15);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(map);

    const marker = L.marker([initLat, initLng], { draggable: true }).addTo(map);
    const circle = L.circle([initLat, initLng], { color: '#1D4ED8', fillColor: '#1D4ED8', fillOpacity: 0.14, weight: 1.5, radius: initRadius }).addTo(map);

    function updatePosition(lat, lng) {
      latInput.value = lat.toFixed(7);
      lngInput.value = lng.toFixed(7);
      marker.setLatLng([lat, lng]);
      circle.setLatLng([lat, lng]);
    }

    marker.on('dragend', () => {
      const p = marker.getLatLng();
      updatePosition(p.lat, p.lng);
    });
    map.on('click', (e) => updatePosition(e.latlng.lat, e.latlng.lng));
    radiusInput.addEventListener('input', function () { circle.setRadius(parseInt(this.value, 10) || 10); });

    window.getCurrentLocation = function () {
      if (!navigator.geolocation) return;
      navigator.geolocation.getCurrentPosition((pos) => {
        map.setView([pos.coords.latitude, pos.coords.longitude], 17);
        updatePosition(pos.coords.latitude, pos.coords.longitude);
      });
    };
  });
</script>
<?= $this->endSection() ?>
