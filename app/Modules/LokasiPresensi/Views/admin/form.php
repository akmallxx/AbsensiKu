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
        <div class="input-group input-group-sm mb-2">
          <input type="text" id="map-search-input" class="form-control" placeholder="Cari alamat / nama gedung, atau paste link Google Maps / koordinat...">
          <button type="button" id="map-search-btn" class="btn btn-outline-secondary">
            <?= erp_icon('search', 14) ?> Cari Lokasi
          </button>
        </div>
        <div id="map-search-results" class="list-group mb-2 d-none" style="max-height: 180px; overflow-y: auto; font-size: 12.5px;"></div>
        <div id="map" style="height: 410px; width: 100%; border-radius: var(--erp-r-sm); border: 1px solid var(--erp-border);"></div>
        <div class="form-hint">Gunakan pencarian alamat, ganti ke layer <strong>Satelit</strong> di kanan atas peta untuk melihat atap gedung, klik/geser pin, atau paste URL Google Maps / koordinat (misal <code>-7.874859, 110.359690</code>).</div>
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
    const searchInput = document.getElementById('map-search-input');
    const searchBtn = document.getElementById('map-search-btn');
    const searchResults = document.getElementById('map-search-results');

    function parseNum(val) {
      const s = String(val || '').trim();
      if (!s) return NaN;
      const normalized = (!s.includes('.') && (s.match(/,/g) || []).length === 1) ? s.replace(',', '.') : s;
      return Number(normalized);
    }

    function extractCoordPair(raw) {
      const text = String(raw || '').trim();
      if (!text) return null;

      // Match Google Maps URL patterns: @lat,lng | ?q=lat,lng | ?ll=lat,lng | !3dlat!4dlng
      const urlMatch = text.match(/(?:@|[?&](?:q|ll|center)=|!3d)(-?\d+(?:\.\d+)?)(?:,|!4d)(-?\d+(?:\.\d+)?)/);
      if (urlMatch) {
        const lat = Number(urlMatch[1]);
        const lng = Number(urlMatch[2]);
        if (Number.isFinite(lat) && Number.isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
          return [lat, lng];
        }
      }

      // Match explicit "lat, lng" or "lat lng" pair (avoid splitting single Indonesian comma decimals like "-7,874859")
      if (text.includes(',') || /\s+/.test(text)) {
        const hasSpace = /\s+/.test(text);
        const parts = text.split(text.includes(',') ? ',' : /\s+/).map(p => p.trim()).filter(Boolean);
        if (parts.length === 2 && (parts[0].includes('.') || parts[1].includes('.') || hasSpace)) {
          const lat = Number(parts[0]);
          const lng = Number(parts[1]);
          if (Number.isFinite(lat) && Number.isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
            return [lat, lng];
          }
        }
      }

      return null;
    }

    const parsedInitLat = parseNum(latInput.value);
    const parsedInitLng = parseNum(lngInput.value);
    const initLat = Number.isFinite(parsedInitLat) ? parsedInitLat : -7.874859;
    const initLng = Number.isFinite(parsedInitLng) ? parsedInitLng : 110.359690;
    const initRadius = parseInt(radiusInput.value, 10) || 100;

    const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' });
    const satLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, attribution: '© Esri' });
    const map = L.map('map', { center: [initLat, initLng], zoom: 16, layers: [osmLayer] });
    L.control.layers({ 'Peta Jalan': osmLayer, 'Satelit': satLayer }, null, { position: 'topright' }).addTo(map);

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

    function syncFromInputs(sourceEl) {
      const pair = extractCoordPair(sourceEl ? sourceEl.value : latInput.value);
      if (pair) {
        latInput.value = pair[0].toFixed(7);
        lngInput.value = pair[1].toFixed(7);
        updatePosition(pair[0], pair[1], false);
        map.setView(pair, 17);
        return;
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
    latInput.addEventListener('change', () => syncFromInputs(latInput));
    latInput.addEventListener('input', () => syncFromInputs(latInput));
    lngInput.addEventListener('change', () => syncFromInputs(lngInput));
    lngInput.addEventListener('input', () => syncFromInputs(lngInput));
    radiusInput.addEventListener('input', function () { circle.setRadius(parseInt(this.value, 10) || 10); });

    async function performMapSearch() {
      const q = (searchInput?.value || '').trim();
      if (!q) return;

      const directPair = extractCoordPair(q);
      if (directPair) {
        searchResults.classList.add('d-none');
        updatePosition(directPair[0], directPair[1]);
        map.setView(directPair, 18);
        if (gpsStatus) {
          gpsStatus.style.color = 'var(--erp-success)';
          gpsStatus.textContent = 'Koordinat diterapkan. Pastikan pin tepat di lokasi gedung kantor.';
        }
        return;
      }

      searchBtn.disabled = true;
      searchResults.innerHTML = '<div class="list-group-item text-muted">Mencari alamat...</div>';
      searchResults.classList.remove('d-none');

      try {
        const res = await fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=5&accept-language=id&q=' + encodeURIComponent(q));
        const items = await res.json();
        searchResults.innerHTML = '';
        if (!Array.isArray(items) || items.length === 0) {
          searchResults.innerHTML = '<div class="list-group-item text-muted">Lokasi tidak ditemukan. Coba kata kunci lebih spesifik atau paste koordinat Google Maps.</div>';
          return;
        }
        items.forEach(item => {
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'list-group-item list-group-item-action text-start';
          btn.textContent = item.display_name;
          btn.addEventListener('click', () => {
            const lat = Number(item.lat);
            const lng = Number(item.lon);
            if (Number.isFinite(lat) && Number.isFinite(lng)) {
              updatePosition(lat, lng);
              map.setView([lat, lng], 18);
              searchResults.classList.add('d-none');
              if (gpsStatus) {
                gpsStatus.style.color = 'var(--erp-text-secondary)';
                gpsStatus.textContent = 'Pin dipindahkan ke hasil pencarian. Geser pin jika perlu penyesuaian presisi.';
              }
            }
          });
          searchResults.appendChild(btn);
        });
      } catch (e) {
        searchResults.innerHTML = '<div class="list-group-item text-danger">Gagal menghubungi layanan pencarian alamat. Paste koordinat Google Maps atau klik langsung pada peta.</div>';
      } finally {
        searchBtn.disabled = false;
      }
    }

    if (searchBtn && searchInput) {
      searchBtn.addEventListener('click', performMapSearch);
      searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          performMapSearch();
        }
      });
    }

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
          if (pos.timestamp && (Date.now() - pos.timestamp) > 30000) {
            return;
          }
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
              gpsStatus.style.color = acc !== null && acc > 100 ? '#b45309' : 'var(--erp-success)';
              gpsStatus.textContent = acc !== null
                ? `Lokasi terdeteksi (akurasi ±${acc} m). ${acc > 100 ? 'Akurasi kasar (kemungkinan IP/Wi-Fi laptop)—gunakan layer Satelit atau paste koordinat Google Maps agar tepat di gedung kantor.' : 'Akurasi baik.'}`
                : 'Lokasi terdeteksi.';
            }
          }
          if (acc !== null && acc <= 20) {
            stopGpsWatch();
          }
        },
        (err) => {
          if (gpsStatus) {
            gpsStatus.style.color = 'var(--erp-danger)';
            gpsStatus.textContent = err && err.code === 1
              ? 'Izin lokasi ditolak browser.'
              : 'Gagal mendeteksi lokasi. Gunakan pencarian alamat, paste link Google Maps, atau klik peta langsung.';
          }
          stopGpsWatch();
        },
        { enableHighAccuracy: true, maximumAge: 0, timeout: 18000 }
      );
      stopTimer = setTimeout(stopGpsWatch, 18000);
    };
  });
</script>
<?= $this->endSection() ?>
