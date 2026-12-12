<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<?php
$zw = $lokasi_presensi['zona_waktu'] ?? 'WIB';
if ($zw === 'WIB') {
    date_default_timezone_set('Asia/Jakarta');
} elseif ($zw === 'WITA') {
    date_default_timezone_set('Asia/Makassar');
} elseif ($zw === 'WIT') {
    date_default_timezone_set('Asia/Jayapura');
}
$presensiId   = is_array($get_presensi) ? (int) ($get_presensi['id'] ?? 0) : 0;
$sudahMasuk   = $cek_presensi > 0;
$sudahKeluar  = is_array($get_presensi) && ! empty($get_presensi['jam_keluar']) && $get_presensi['jam_keluar'] !== '00:00:00';
?>

<div
  x-data="{
    nowTime: '',
    lat: '',
    lng: '',
    accuracy: null,
    locating: false,
    coarsePendingAcc: null,
    gpsError: '',
    showMap: true,
    watchId: null,
    stopTimer: null,
    coarseTimer: null,
    deferredCoarse: null,
    officeLat: <?= json_encode((float) ($lokasi_presensi['latitude'] ?? 0)) ?>,
    officeLng: <?= json_encode((float) ($lokasi_presensi['longitude'] ?? 0)) ?>,
    officeRadius: <?= (int) ($lokasi_presensi['radius'] ?? 100) ?>,
    init() {
      this.tick();
      setInterval(() => this.tick(), 1000);
      this.$nextTick(() => {
        this.syncMiniMap();
        this.locate();
      });
    },
    tick() {
      const d = new Date();
      const pad = n => String(n).padStart(2, '0');
      this.nowTime = `${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
    },
    toggleMap() {
      this.showMap = !this.showMap;
      if (this.showMap) {
        this.$nextTick(() => this.syncMiniMap(true));
      }
    },
    syncMiniMap(forceResize = false) {
      if (!this.showMap || !this.hasValidOffice || !window.ErpEmpMiniMap) return;
      window.ErpEmpMiniMap.update({
        officeLat: this.officeLat,
        officeLng: this.officeLng,
        officeRadius: this.officeRadius,
        userLat: this.hasLocation ? Number(this.lat) : null,
        userLng: this.hasLocation ? Number(this.lng) : null,
        accuracy: this.accuracy,
        withinRadius: this.isWithinRadius,
        forceResize
      });
    },
    stopWatch() {
      if (this.watchId !== null && navigator.geolocation) {
        navigator.geolocation.clearWatch(this.watchId);
        this.watchId = null;
      }
      if (this.stopTimer !== null) {
        clearTimeout(this.stopTimer);
        this.stopTimer = null;
      }
      if (this.coarseTimer !== null) {
        clearTimeout(this.coarseTimer);
        this.coarseTimer = null;
      }
      if (this.deferredCoarse && !this.hasLocation) {
        this.lat = this.deferredCoarse.lat;
        this.lng = this.deferredCoarse.lng;
        this.accuracy = this.deferredCoarse.acc;
        this.syncMiniMap();
      }
      this.deferredCoarse = null;
      this.coarsePendingAcc = null;
      this.locating = false;
    },
    applySample(lat, lng, acc) {
      this.lat = lat;
      this.lng = lng;
      this.accuracy = acc;
      this.coarsePendingAcc = null;
      this.deferredCoarse = null;
      this.gpsError = '';
      this.syncMiniMap();
    },
    locate() {
      if (!navigator.geolocation) {
        this.gpsError = 'Browser tidak mendukung geolokasi.';
        return;
      }
      this.stopWatch();
      this.locating = true;
      this.gpsError = '';
      this.accuracy = null;
      this.lat = '';
      this.lng = '';
      this.coarsePendingAcc = null;
      this.deferredCoarse = null;

      // Tahan fix sangat kasar (>800m) selama 5 detik pertama agar GPS HP sempat melakukan lock presisi
      this.coarseTimer = setTimeout(() => {
        if (!this.hasLocation && this.deferredCoarse) {
          this.applySample(this.deferredCoarse.lat, this.deferredCoarse.lng, this.deferredCoarse.acc);
        }
      }, 5000);

      const opts = { enableHighAccuracy: true, maximumAge: 0, timeout: 25000 };
      this.watchId = navigator.geolocation.watchPosition(
        pos => {
          if (pos.timestamp && (Date.now() - pos.timestamp) > 30000) {
            return;
          }
          const acc = Number.isFinite(pos.coords.accuracy) ? Math.round(pos.coords.accuracy) : null;
          const lat = pos.coords.latitude;
          const lng = pos.coords.longitude;

          // Abaikan bacaan yang jauh lebih buruk jika sudah mengunci GPS presisi
          if (this.accuracy !== null && this.accuracy <= 60 && acc !== null && acc > 300) {
            return;
          }

          if (!this.hasLocation && acc !== null && acc > 800 && this.coarseTimer !== null) {
            if (!this.deferredCoarse || acc < this.deferredCoarse.acc) {
              this.deferredCoarse = { lat, lng, acc };
              this.coarsePendingAcc = acc;
            }
            return;
          }

          if (!this.hasLocation || this.accuracy === null || (acc !== null && acc <= this.accuracy)) {
            this.applySample(lat, lng, acc);
          }

          if (acc !== null && acc <= 15) {
            this.stopWatch();
          }
        },
        err => {
          if (!this.hasLocation && !this.deferredCoarse) {
            if (err && err.code === 1) {
              this.gpsError = 'Izin lokasi ditolak browser. Aktifkan izin GPS untuk check-in/out.';
            } else if (err && err.code === 3) {
              this.gpsError = 'Waktu deteksi lokasi habis (timeout). Tekan Perbarui GPS untuk mencoba lagi.';
            } else {
              this.gpsError = 'Sinyal lokasi tidak tersedia. Pastikan GPS/layanan lokasi perangkat aktif.';
            }
          }
          this.stopWatch();
        },
        opts
      );
      this.stopTimer = setTimeout(() => this.stopWatch(), 25000);
    },
    get hasLocation() {
      return this.lat !== '' && this.lng !== '' && Number.isFinite(Number(this.lat)) && Number.isFinite(Number(this.lng));
    },
    get hasValidOffice() {
      return !(Math.abs(this.officeLat) < 0.0001 && Math.abs(this.officeLng) < 0.0001) && this.officeRadius > 0;
    },
    get distanceToOffice() {
      if (!this.hasLocation || !this.hasValidOffice) return null;
      const toRad = d => (d * Math.PI) / 180;
      const lat1 = Number(this.lat), lon1 = Number(this.lng);
      const lat2 = Number(this.officeLat), lon2 = Number(this.officeLng);
      const dLat = toRad(lat2 - lat1);
      const dLon = toRad(lon2 - lon1);
      const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * (Math.sin(dLon / 2) ** 2);
      const c = 2 * Math.asin(Math.min(1, Math.sqrt(a)));
      return Math.round(6371000 * c);
    },
    get isWithinRadius() {
      return this.distanceToOffice !== null && this.distanceToOffice <= this.officeRadius;
    },
    get isLowAccuracy() {
      return this.accuracy !== null && this.accuracy > 150;
    }
  }">

  <!-- Lokasi & Status Bar -->
  <div class="erp-panel mb-3">
    <div class="erp-panel__body d-flex flex-wrap align-items-center justify-content-between gap-3">
      <div>
        <div style="font-size: 12px; color: var(--erp-text-muted);">Lokasi Tugas &amp; Jam Kerja</div>
        <div class="fw-semibold" style="font-size: 14.5px;">
          <?= esc($lokasi_presensi['nama_lokasi'] ?? '-') ?>
          <?php
            $schedIn    = substr((string) ($schedule['start_time'] ?? $lokasi_presensi['jam_masuk'] ?? '09:00'), 0, 5);
            $schedOut   = substr((string) ($schedule['end_time'] ?? $lokasi_presensi['jam_pulang'] ?? '17:00'), 0, 5);
            $graceMins  = (int) ($schedule['grace_minutes'] ?? 0);
          ?>
          <span class="tnum ms-2" style="font-size: 13px; color: var(--erp-text-secondary);">
            (<?= esc($schedIn) ?> – <?= esc($schedOut) ?> <?= esc($zw) ?> · Toleransi <?= $graceMins ?> mnt · Radius <?= (int) ($lokasi_presensi['radius'] ?? 100) ?> m)
          </span>
        </div>
        <div x-show="gpsError" x-text="gpsError" class="mt-1" style="font-size: 12.5px; color: var(--erp-danger);"></div>
        <div x-show="locating && !hasLocation && !gpsError" class="mt-1" style="font-size: 12px; color: var(--erp-text-muted);">
          <span x-show="!coarsePendingAcc">Mendeteksi koordinat GPS presisi...</span>
          <span x-show="coarsePendingAcc">Menunggu GPS presisi (sinyal awal masih kasar ±<span x-text="coarsePendingAcc"></span> m)...</span>
        </div>
        <div x-show="hasLocation && !gpsError" class="mt-1 tnum" style="font-size: 12px;" :style="{ color: isWithinRadius ? 'var(--erp-success)' : 'var(--erp-danger)' }">
          Koordinat (<span x-text="Number(lat).toFixed(6)"></span>, <span x-text="Number(lng).toFixed(6)"></span>)
          <template x-if="accuracy !== null">
            <span style="color: var(--erp-text-muted);"> · Akurasi ±<span x-text="accuracy"></span> m</span>
          </template>
          <template x-if="distanceToOffice !== null">
            <span>
              · Jarak <strong x-text="distanceToOffice.toLocaleString('id-ID')"></strong> m
              <span x-text="isWithinRadius ? '(Dalam radius)' : '(Di luar radius ' + officeRadius + ' m)'"></span>
            </span>
          </template>
        </div>
        <div x-show="isLowAccuracy && !gpsError" class="mt-1" style="font-size: 11.5px; color: var(--erp-warning, #b45309);">
          Akurasi lokasi rendah (estimasi Wi-Fi/IP atau <em>Approximate Location</em>). Untuk hasil akurat, buka dari HP dengan GPS aktif &amp; izinkan <strong>Lokasi Akurat (Precise)</strong>.
        </div>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm" @click="locate()" :disabled="locating" title="Ambil ulang koordinat GPS terbaru">
          <?= erp_icon('map-pin', 14) ?> <span x-text="locating ? 'Mendeteksi...' : 'Perbarui GPS'">Perbarui GPS</span>
        </button>
        <button type="button" class="btn btn-outline-secondary btn-sm" x-show="hasValidOffice" @click="toggleMap()">
          <span x-text="showMap ? 'Tutup Peta' : 'Lihat Peta'">Lihat Peta</span>
        </button>
        <form method="get" action="<?= base_url('home') ?>">
          <select name="lokpres" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Pilih lokasi presensi">
            <?php foreach ($lokprez as $lp): ?>
              <option value="<?= (int) $lp['id'] ?>" <?= (int) $lp['id'] === (int) $lokpret ? 'selected' : '' ?>>
                <?= esc($lp['nama_lokasi']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </form>
        <a href="<?= base_url('my/corrections') ?>" class="btn btn-outline-secondary btn-sm">
          <?= erp_icon('edit', 14) ?> Koreksi Presensi
        </a>
        <a href="<?= base_url('ketidakhadiran/form') ?>" class="btn btn-outline-secondary btn-sm">
          <?= erp_icon('file-text', 14) ?> Ajukan Cuti / Izin
        </a>
      </div>
    </div>

    <div x-show="showMap && hasValidOffice" class="border-top px-3 py-2" style="border-color: var(--erp-border) !important;">
      <div id="emp-geofence-map" style="height: 220px; width: 100%; border-radius: var(--erp-r-sm); border: 1px solid var(--erp-border); background: var(--erp-surface-subtle);"></div>
      <div class="d-flex flex-wrap justify-content-between gap-2 mt-1" style="font-size: 11.5px; color: var(--erp-text-muted);">
        <span>Biru: Area radius kantor · Titik hijau/merah: Posisi Anda · Garis putus oranye: Margin akurasi GPS.</span>
        <span id="emp-map-fallback" class="d-none">Peta tidak dapat dimuat (offline/CDN terblokir), pengecekan jarak tetap berjalan.</span>
      </div>
    </div>
  </div>

  <?php if (empty($hasFaceProfile)): ?>
    <div class="p-3 mb-3 rounded-1 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: var(--erp-danger-bg); border: 1px solid var(--erp-danger-border); color: var(--erp-danger); font-size: 13px;">
      <div class="d-flex align-items-center gap-2">
        <?= erp_icon('camera', 16) ?>
        <span>
          <strong>Profil wajah belum terdaftar.</strong> Anda wajib mendaftarkan wajah terlebih dahulu sebelum melakukan presensi masuk/keluar.
        </span>
      </div>
      <a href="<?= base_url('my/face') ?>" class="btn btn-sm btn-danger">
        Daftarkan Wajah Sekarang
      </a>
    </div>
  <?php endif; ?>

  <?php if (! empty($openPreviousCheckout)): ?>
    <div class="p-3 mb-3 rounded-1 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: var(--erp-warning-bg); border: 1px solid var(--erp-warning-border); color: var(--erp-warning); font-size: 13px;">
      <div class="d-flex align-items-center gap-2">
        <?= erp_icon('alert-circle', 16) ?>
        <span>
          Anda belum mencatat <strong>presensi keluar</strong> pada tanggal <strong><?= erp_date($openPreviousCheckout['tanggal_masuk']) ?></strong> (masuk <?= esc(substr((string) $openPreviousCheckout['jam_masuk'], 0, 5)) ?>).
        </span>
      </div>
      <a href="<?= base_url('my/corrections?work_date=' . urlencode((string) $openPreviousCheckout['tanggal_masuk']) . '&type=missed_out') ?>" class="btn btn-sm btn-outline-secondary" style="background: #fff;">
        Ajukan Koreksi Pulang
      </a>
    </div>
  <?php endif; ?>

  <!-- Clock-In / Clock-Out Split Grid -->
  <div class="row g-3 mb-4">
    <div class="col-md-6">
      <div class="erp-panel h-100">
        <div class="erp-panel__header">
          <h2 class="erp-panel__title">Presensi Masuk</h2>
          <?= erp_status_tag($sudahMasuk ? 'hadir' : 'menunggu', $sudahMasuk ? 'Sudah Masuk' : 'Belum Check-in') ?>
        </div>
        <div class="erp-panel__body">
          <div class="d-flex align-items-baseline justify-content-between mb-3">
            <div style="font-size: 13px; color: var(--erp-text-muted);"><?= erp_date(date('Y-m-d')) ?></div>
            <div class="tnum fw-semibold" style="font-size: 28px; letter-spacing: -0.02em;" x-text="nowTime">--:--:--</div>
          </div>

          <?php if ($sudahMasuk): ?>
            <div class="p-3 rounded-1" style="background: var(--erp-surface-subtle); border: 1px solid var(--erp-border); font-size: 13.5px;">
              Tercatat masuk pukul <strong class="tnum"><?= esc(substr((string) $get_presensi['jam_masuk'], 0, 5)) ?> <?= esc($zw) ?></strong>.
            </div>
          <?php else: ?>
            <form method="post" action="<?= base_url('presensi_masuk') ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="latitude_kantor" value="<?= esc($lokasi_presensi['latitude']) ?>">
              <input type="hidden" name="longitude_kantor" value="<?= esc($lokasi_presensi['longitude']) ?>">
              <input type="hidden" name="radius" value="<?= (int) $lokasi_presensi['radius'] ?>">
              <input type="hidden" name="lokasi_presensi" value="<?= (int) $lokpret ?>">
              <input type="hidden" name="latitude_pegawai" :value="lat">
              <input type="hidden" name="longitude_pegawai" :value="lng">
              <input type="hidden" name="gps_accuracy" :value="accuracy ?? ''">
              <input type="hidden" name="tanggal_masuk" value="<?= date('Y-m-d') ?>">
              <input type="hidden" name="jam_masuk" value="<?= date('H:i:s') ?>">
              <button type="submit" class="btn btn-primary w-100 py-2" :disabled="!hasLocation">
                <?= erp_icon('camera', 15) ?> Presensi Masuk Sekarang
              </button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-md-6">
      <div class="erp-panel h-100">
        <div class="erp-panel__header">
          <h2 class="erp-panel__title">Presensi Keluar</h2>
          <?= erp_status_tag($sudahKeluar ? 'hadir' : ($sudahMasuk ? 'menunggu' : 'draft'), $sudahKeluar ? 'Selesai' : ($sudahMasuk ? 'Menunggu Pulang' : 'Belum Masuk')) ?>
        </div>
        <div class="erp-panel__body">
          <div class="d-flex align-items-baseline justify-content-between mb-3">
            <div style="font-size: 13px; color: var(--erp-text-muted);"><?= erp_date(date('Y-m-d')) ?></div>
            <div class="tnum fw-semibold" style="font-size: 28px; letter-spacing: -0.02em; color: var(--erp-text-secondary);" x-text="nowTime">--:--:--</div>
          </div>

          <?php if ($sudahKeluar): ?>
            <div class="p-3 rounded-1" style="background: var(--erp-surface-subtle); border: 1px solid var(--erp-border); font-size: 13.5px;">
              Tercatat pulang pukul <strong class="tnum"><?= esc(substr((string) $get_presensi['jam_keluar'], 0, 5)) ?> <?= esc($zw) ?></strong>.
            </div>
          <?php elseif ($sudahMasuk && $presensiId > 0): ?>
            <form method="post" action="<?= base_url('presensi_keluar/' . $presensiId) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="latitude_kantor" value="<?= esc($lokasi_presensi['latitude']) ?>">
              <input type="hidden" name="longitude_kantor" value="<?= esc($lokasi_presensi['longitude']) ?>">
              <input type="hidden" name="radius" value="<?= (int) $lokasi_presensi['radius'] ?>">
              <input type="hidden" name="lokasi_presensi" value="<?= (int) $lokpret ?>">
              <input type="hidden" name="latitude_pegawai" :value="lat">
              <input type="hidden" name="longitude_pegawai" :value="lng">
              <input type="hidden" name="gps_accuracy" :value="accuracy ?? ''">
              <input type="hidden" name="tanggal_keluar" value="<?= date('Y-m-d') ?>">
              <input type="hidden" name="jam_keluar" value="<?= date('H:i:s') ?>">
              <button type="submit" class="btn btn-outline-danger w-100 py-2" :disabled="!hasLocation">
                <?= erp_icon('camera', 15) ?> Presensi Keluar Sekarang
              </button>
            </form>
          <?php else: ?>
            <div class="p-3 rounded-1" style="background: var(--erp-surface-subtle); border: 1px solid var(--erp-border); font-size: 13px; color: var(--erp-text-muted);">
              Lakukan presensi masuk terlebih dahulu sebelum mencatat presensi keluar.
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Riwayat 7 Hari Terakhir -->
  <div class="erp-panel">
    <div class="erp-panel__header">
      <h2 class="erp-panel__title">Riwayat Presensi Terakhir</h2>
      <a href="<?= base_url('rekap_presensi') ?>" class="btn btn-outline-secondary btn-sm">Lihat Rekap Bulanan</a>
    </div>
    <?php if ($recentRows === []): ?>
      <?= view('components/empty_state', [
          'emptyIcon'  => 'calendar',
          'emptyTitle' => 'Belum ada riwayat presensi',
          'emptyDesc'  => 'Catatan presensi masuk dan keluar Anda akan tampil di sini.',
      ]) ?>
    <?php else: ?>
      <div class="erp-table-wrap">
        <table class="erp-table">
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Jam Masuk</th>
              <th>Jam Keluar</th>
              <th>Catatan Masuk</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentRows as $r): ?>
              <tr>
                <td class="tnum"><?= erp_date($r['tanggal_masuk']) ?></td>
                <td class="tnum"><?= esc(substr((string) $r['jam_masuk'], 0, 5)) ?></td>
                <td class="tnum"><?= (! empty($r['jam_keluar']) && $r['jam_keluar'] !== '00:00:00') ? esc(substr((string) $r['jam_keluar'], 0, 5)) : '—' ?></td>
                <td><?= esc($r['catatan_masuk'] ?: '—') ?></td>
                <td><?= erp_status_tag($r['status_tag'] ?? 'tepat waktu') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
  (function () {
    let map = null;
    let officeMarker = null;
    let officeCircle = null;
    let userMarker = null;
    let accCircle = null;

    function ensureMap(lat, lng, radius) {
      if (map) return true;
      const el = document.getElementById('emp-geofence-map');
      if (!el) return false;
      if (typeof L === 'undefined') {
        const fb = document.getElementById('emp-map-fallback');
        if (fb) fb.classList.remove('d-none');
        return false;
      }

      const osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' });
      const sat = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, attribution: '© Esri' });
      map = L.map(el, { center: [lat, lng], zoom: 16, layers: [osm] });
      L.control.layers({ 'Peta Jalan': osm, 'Satelit': sat }, null, { position: 'topright' }).addTo(map);

      officeMarker = L.marker([lat, lng]).addTo(map).bindPopup('Lokasi Kantor');
      officeCircle = L.circle([lat, lng], {
        color: '#1D4ED8', fillColor: '#1D4ED8', fillOpacity: 0.14, weight: 1.5, radius: radius || 100
      }).addTo(map);

      return true;
    }

    window.ErpEmpMiniMap = {
      update(cfg) {
        if (!ensureMap(cfg.officeLat, cfg.officeLng, cfg.officeRadius)) return;
        if (cfg.forceResize) {
          setTimeout(() => map.invalidateSize(), 60);
        }

        officeMarker.setLatLng([cfg.officeLat, cfg.officeLng]);
        officeCircle.setLatLng([cfg.officeLat, cfg.officeLng]).setRadius(cfg.officeRadius || 100);

        if (cfg.userLat !== null && cfg.userLng !== null) {
          const dotColor = cfg.withinRadius ? '#15803D' : '#B91C1C';
          if (!userMarker) {
            userMarker = L.circleMarker([cfg.userLat, cfg.userLng], {
              radius: 7, color: '#ffffff', weight: 2, fillColor: dotColor, fillOpacity: 1
            }).addTo(map).bindPopup('Posisi Anda');
          } else {
            userMarker.setLatLng([cfg.userLat, cfg.userLng]).setStyle({ fillColor: dotColor });
          }

          if (cfg.accuracy !== null && cfg.accuracy > 0) {
            if (!accCircle) {
              accCircle = L.circle([cfg.userLat, cfg.userLng], {
                color: '#d97706', fillColor: '#f59e0b', fillOpacity: 0.12, weight: 1, dashArray: '4 4', radius: cfg.accuracy
              }).addTo(map);
            } else {
              accCircle.setLatLng([cfg.userLat, cfg.userLng]).setRadius(cfg.accuracy);
            }
          } else if (accCircle) {
            map.removeLayer(accCircle);
            accCircle = null;
          }

          const bounds = L.latLngBounds([[cfg.officeLat, cfg.officeLng], [cfg.userLat, cfg.userLng]]);
          map.fitBounds(bounds.pad(0.28), { maxZoom: 17 });
        } else {
          map.setView([cfg.officeLat, cfg.officeLng], 16);
        }
      }
    };
  })();
</script>
<?= $this->endSection() ?>
