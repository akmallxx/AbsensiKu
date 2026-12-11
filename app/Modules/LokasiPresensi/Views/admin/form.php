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
        <div class="form-hint">Klik peta, geser penanda, atau paste koordinat Google Maps (misal <code>-7.874859, 110.359690</code>) pada kolom Latitude.</div>
        <div id="gps-status" class="mt-1" style="font-size: 12px; color: var(--erp-text-muted);"></div>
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
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label">Jam Masuk</label>
              <input type="time" class="form-control tnum" name="jam_masuk" value="<?= esc(old('jam_masuk', $lokasi_presensi['jam_masuk'] ?? '09:00')) ?>" required>
            </div>
            <div class="col-6">
              <label class="form-label">Jam Pulang</label>
              <input type="time" class="form-control tnum" name="jam_pulang" value="<?= esc(old('jam_pulang', $lokasi_presensi['jam_pulang'] ?? '17:00')) ?>" required>
            </div>
          </div>

          <?php
            $selWorkDays = \App\Core\AttendancePolicyService::parseWorkDays($lokasi_presensi['work_days'] ?? \App\Core\AttendancePolicyService::companyDefaultWorkDays());
            $dayNames    = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];
          ?>
          <div class="mb-4">
            <label class="form-label d-block">Hari Kerja Efektif Cabang</label>
            <div class="d-flex flex-wrap gap-2">
              <?php foreach ($dayNames as $dNum => $dLbl): ?>
                <label class="form-check-label d-inline-flex align-items-center gap-1 px-2 py-1 border rounded-1" style="font-size: 12px; border-color: var(--erp-border) !important; cursor: pointer;">
                  <input type="checkbox" name="work_days[]" value="<?= $dNum ?>" class="form-check-input mt-0" <?= in_array($dNum, $selWorkDays, true) ? 'checked' : '' ?>>
                  <?= esc($dLbl) ?>
                </label>
              <?php endforeach; ?>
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
    const gpsStatus = document.getElementById('gps-status');
    let accuracyCircle = null;
    let watchId = null;
    let stopTimer = null;

    function updatePosition(lat, lng, syncInputs = true) {
      if (syncInputs) {
        latInput.value = lat.toFixed(7);
        lngInput.value = lng.toFixed(7);
      }
      marker.setLatLng([lat, lng]);
      circle.setLatLng([lat, lng]);
    }

    function parseNum(val) {
      const s = String(val || '').trim();
      if (!s) return NaN;
      const normalized = (!s.includes('.') && (s.match(/,/g) || []).length === 1) ? s.replace(',', '.') : s;
      return Number(normalized);
    }

    function syncFromInputs() {
      const rawLat = latInput.value.trim();
      if (rawLat.includes(',')) {
        const parts = rawLat.split(',').map(p => p.trim()).filter(Boolean);
        if (parts.length === 2 && !Number.isNaN(Number(parts[0])) && !Number.isNaN(Number(parts[1]))) {
          latInput.value = parts[0];
          lngInput.value = parts[1];
        }
      }
      const lat = parseNum(latInput.value);
      const lng = parseNum(lngInput.value);
      if (Number.isFinite(lat) && Number.isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
        updatePosition(lat, lng, false);
        map.panTo([lat, lng]);
      }
    }

    marker.on('dragend', () => {
      const p = marker.getLatLng();
      updatePosition(p.lat, p.lng);
    });
    map.on('click', (e) => updatePosition(e.latlng.lat, e.latlng.lng));
    latInput.addEventListener('change', syncFromInputs);
    latInput.addEventListener('input', syncFromInputs);
    lngInput.addEventListener('change', syncFromInputs);
    lngInput.addEventListener('input', syncFromInputs);
    radiusInput.addEventListener('input', function () { circle.setRadius(parseInt(this.value, 10) || 10); });

    function stopGpsWatch() {
      if (watchId !== null && navigator.geolocation) {
        navigator.geolocation.clearWatch(watchId);
        watchId = null;
      }
      if (stopTimer !== null) {
        clearTimeout(stopTimer);
        stopTimer = null;
      }
    }

    window.getCurrentLocation = function () {
      if (!navigator.geolocation) {
        if (gpsStatus) gpsStatus.textContent = 'Browser tidak mendukung geolokasi.';
        return;
      }
      stopGpsWatch();
      let bestAcc = Infinity;
      if (gpsStatus) {
        gpsStatus.style.color = 'var(--erp-text-muted)';
        gpsStatus.textContent = 'Mendeteksi lokasi terkini dengan akurasi tinggi...';
      }
      watchId = navigator.geolocation.watchPosition(
        (pos) => {
          const acc = Number.isFinite(pos.coords.accuracy) ? Math.round(pos.coords.accuracy) : null;
          if (acc === null || acc <= bestAcc) {
            bestAcc = acc ?? bestAcc;
            const lat = pos.coords.latitude;
            const lng = pos.coords.longitude;
            map.setView([lat, lng], 17);
            updatePosition(lat, lng);
            if (accuracyCircle) map.removeLayer(accuracyCircle);
            if (acc !== null) {
              accuracyCircle = L.circle([lat, lng], {
                color: '#d97706', fillColor: '#f59e0b', fillOpacity: 0.12, weight: 1, dashArray: '4 4', radius: acc
              }).addTo(map);
            }
            if (gpsStatus) {
              gpsStatus.style.color = acc !== null && acc > 150 ? '#b45309' : 'var(--erp-success)';
              gpsStatus.textContent = acc !== null
                ? `Lokasi terdeteksi (akurasi ±${acc} m). ${acc > 150 ? 'Akurasi masih kasar—geser pin langsung ke posisi gedung kantor.' : 'Akurasi baik.'}`
                : 'Lokasi terdeteksi.';
            }
          }
          if (acc !== null && acc <= 25) {
            stopGpsWatch();
          }
        },
        (err) => {
          if (gpsStatus) {
            gpsStatus.style.color = 'var(--erp-danger)';
            gpsStatus.textContent = err && err.code === 1
              ? 'Izin lokasi ditolak browser.'
              : 'Gagal mendeteksi lokasi. Silakan klik peta atau isi koordinat secara manual.';
          }
          stopGpsWatch();
        },
        { enableHighAccuracy: true, maximumAge: 0, timeout: 15000 }
      );
      stopTimer = setTimeout(stopGpsWatch, 10000);
    };
  });
</script>
<?= $this->endSection() ?>
