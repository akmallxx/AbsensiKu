<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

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
    gpsError: '',
    init() {
      this.tick();
      setInterval(() => this.tick(), 1000);
      this.locate();
    },
    tick() {
      const d = new Date();
      const pad = n => String(n).padStart(2, '0');
      this.nowTime = `${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
    },
    locate() {
      if (!navigator.geolocation) {
        this.gpsError = 'Browser tidak mendukung geolokasi.';
        return;
      }
      navigator.geolocation.getCurrentPosition(
        pos => {
          this.lat = pos.coords.latitude;
          this.lng = pos.coords.longitude;
          this.gpsError = '';
        },
        () => {
          this.gpsError = 'Izin lokasi belum diberikan. Aktifkan GPS untuk melakukan check-in/out.';
        },
        { enableHighAccuracy: true, timeout: 10000 }
      );
    },
    get hasLocation() {
      return this.lat !== '' && this.lng !== '';
    }
  }">

  <!-- Lokasi & Status Bar -->
  <div class="erp-panel mb-3">
    <div class="erp-panel__body d-flex flex-wrap align-items-center justify-content-between gap-3">
      <div>
        <div style="font-size: 12px; color: var(--erp-text-muted);">Lokasi Tugas &amp; Jam Kerja</div>
        <div class="fw-semibold" style="font-size: 14.5px;">
          <?= esc($lokasi_presensi['nama_lokasi'] ?? '-') ?>
          <span class="tnum ms-2" style="font-size: 13px; color: var(--erp-text-secondary);">
            (<?= esc(substr((string) ($lokasi_presensi['jam_masuk'] ?? '08:00'), 0, 5)) ?> – <?= esc(substr((string) ($lokasi_presensi['jam_pulang'] ?? '17:00'), 0, 5)) ?> <?= esc($zw) ?> · Radius <?= (int) ($lokasi_presensi['radius'] ?? 100) ?> m)
          </span>
        </div>
        <div x-show="gpsError" x-text="gpsError" class="mt-1" style="font-size: 12.5px; color: var(--erp-danger);"></div>
        <div x-show="hasLocation && !gpsError" class="mt-1 tnum" style="font-size: 12px; color: var(--erp-success);">
          Koordinat GPS siap (<span x-text="Number(lat).toFixed(5)"></span>, <span x-text="Number(lng).toFixed(5)"></span>)
        </div>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2">
        <form method="get" action="<?= base_url('home') ?>">
          <select name="lokpres" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Pilih lokasi presensi">
            <?php foreach ($lokprez as $lp): ?>
              <option value="<?= (int) $lp['id'] ?>" <?= (int) $lp['id'] === (int) $lokpret ? 'selected' : '' ?>>
                <?= esc($lp['nama_lokasi']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </form>
        <a href="<?= base_url('ketidakhadiran/form') ?>" class="btn btn-outline-secondary btn-sm">
          <?= erp_icon('file-text', 14) ?> Ajukan Cuti / Izin
        </a>
      </div>
    </div>
  </div>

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
              <input type="hidden" name="latitude_pegawai" :value="lat">
              <input type="hidden" name="longitude_pegawai" :value="lng">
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
            <?php $batas = $lokasi_presensi['jam_masuk'] ?? '09:00:00'; ?>
            <?php foreach ($recentRows as $r): ?>
              <tr>
                <td class="tnum"><?= erp_date($r['tanggal_masuk']) ?></td>
                <td class="tnum"><?= esc(substr((string) $r['jam_masuk'], 0, 5)) ?></td>
                <td class="tnum"><?= (! empty($r['jam_keluar']) && $r['jam_keluar'] !== '00:00:00') ? esc(substr((string) $r['jam_keluar'], 0, 5)) : '—' ?></td>
                <td><?= esc($r['catatan_masuk'] ?: '—') ?></td>
                <td><?= erp_status_tag($r['jam_masuk'] > $batas ? 'terlambat' : 'tepat waktu') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?= $this->endSection() ?>
