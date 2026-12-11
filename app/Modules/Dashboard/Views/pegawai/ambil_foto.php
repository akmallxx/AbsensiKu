<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
  <div class="col-md-6 col-lg-5">
    <div class="erp-panel">
      <div class="erp-panel__header">
        <h2 class="erp-panel__title">Verifikasi Foto Masuk</h2>
        <span class="tnum" style="font-size: 12.5px; color: var(--erp-text-muted);"><?= esc($tanggal_masuk) ?> · <?= esc($jam_masuk) ?></span>
      </div>
      <div class="erp-panel__body">
        <div class="mb-3 overflow-hidden rounded-1 bg-dark" style="border: 1px solid var(--erp-border);">
          <video id="camera-stream" autoplay playsinline muted style="width: 100%; display: block; aspect-ratio: 4/3; object-fit: cover;"></video>
          <canvas id="camera-canvas" width="480" height="360" style="display: none;"></canvas>
        </div>

        <div id="camera-error" class="mb-3 p-2 px-3 rounded-1 d-none" style="background: var(--erp-danger-bg); border: 1px solid var(--erp-danger-border); color: var(--erp-danger); font-size: 13px;"></div>

        <div class="mb-3">
          <label for="catatan_masuk" class="form-label">Catatan (Opsional)</label>
          <textarea id="catatan_masuk" class="form-control" rows="2" placeholder="Contoh: Hadir di kantor pusat / WFO"></textarea>
        </div>

        <div class="d-flex gap-2">
          <a href="<?= base_url('home') ?>" class="btn btn-outline-secondary">Batal</a>
          <button type="button" id="btn-submit-checkin" class="btn btn-primary flex-grow-1">
            <?= erp_icon('camera', 15) ?> Ambil Foto &amp; Check-in
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
  (function () {
    const video = document.getElementById('camera-stream');
    const canvas = document.getElementById('camera-canvas');
    const errBox = document.getElementById('camera-error');
    const btn = document.getElementById('btn-submit-checkin');

    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
      navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false })
        .then(stream => { video.srcObject = stream; })
        .catch(() => {
          errBox.textContent = 'Kamera tidak tersedia. Anda tetap dapat check-in atau aktifkan izin kamera.';
          errBox.classList.remove('d-none');
        });
    }

    btn.addEventListener('click', async () => {
      btn.disabled = true;
      btn.textContent = 'Menyimpan...';
      let dataUri = '';
      if (video.videoWidth > 0) {
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
        dataUri = canvas.toDataURL('image/jpeg', 0.85);
      }
      const body = new URLSearchParams({
        '<?= csrf_token() ?>': '<?= csrf_hash() ?>',
        'foto_masuk': dataUri,
        'tanggal_masuk': '<?= esc($tanggal_masuk, 'js') ?>',
        'jam_masuk': '<?= esc($jam_masuk, 'js') ?>',
        'catatan_masuk': document.getElementById('catatan_masuk').value,
        'lokasi_presensi': '<?= (int) $lokasi_presensi ?>'
      });
      try {
        const res = await fetch('<?= base_url('presensi_masuk_aksi') ?>', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
          body: body.toString()
        });
        const json = await res.json();
        window.location.href = json.redirect || '<?= base_url('home') ?>';
      } catch (e) {
        window.location.href = '<?= base_url('home') ?>';
      }
    });
  })();
</script>
<?= $this->endSection() ?>
