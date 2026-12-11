<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
  <div class="col-md-6 col-lg-5">
    <div class="erp-panel">
      <div class="erp-panel__header">
        <h2 class="erp-panel__title">Verifikasi Wajah &amp; Foto Masuk</h2>
        <span class="tnum" style="font-size: 12.5px; color: var(--erp-text-muted);"><?= esc($tanggal_masuk) ?> · <?= esc($jam_masuk) ?></span>
      </div>
      <div class="erp-panel__body">
        <div class="mb-2 overflow-hidden rounded-1 bg-dark position-relative" style="border: 1px solid var(--erp-border);">
          <video id="camera-stream" autoplay playsinline muted style="width: 100%; display: block; aspect-ratio: 4/3; object-fit: cover;"></video>
          <canvas id="face-overlay" style="position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none;"></canvas>
          <canvas id="camera-canvas" width="480" height="360" style="display: none;"></canvas>
        </div>

        <div id="face-status-box" class="mb-3 p-2 px-3 rounded-1" style="background: var(--erp-warning-bg); border: 1px solid var(--erp-warning-border); color: var(--erp-warning); font-size: 12.5px;">
          Memuat kamera &amp; model deteksi wajah...
        </div>

        <div id="camera-error" class="mb-3 p-2 px-3 rounded-1 d-none" style="background: var(--erp-danger-bg); border: 1px solid var(--erp-danger-border); color: var(--erp-danger); font-size: 13px;"></div>

        <div class="mb-3">
          <label for="catatan_masuk" class="form-label">Catatan (Opsional)</label>
          <textarea id="catatan_masuk" class="form-control" rows="2" placeholder="Contoh: Hadir di kantor pusat / WFO"></textarea>
        </div>

        <div class="d-flex gap-2">
          <a href="<?= base_url('home') ?>" class="btn btn-outline-secondary">Batal</a>
          <button type="button" id="btn-submit-checkin" class="btn btn-primary flex-grow-1" disabled>
            <?= erp_icon('camera', 15) ?> Verifikasi &amp; Check-in
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/face-api/face-api.js') ?>"></script>
<script src="<?= base_url('assets/js/face-attendance.js') ?>"></script>
<script>
  (function () {
    const video = document.getElementById('camera-stream');
    const overlay = document.getElementById('face-overlay');
    const canvas = document.getElementById('camera-canvas');
    const statusBox = document.getElementById('face-status-box');
    const errBox = document.getElementById('camera-error');
    const btn = document.getElementById('btn-submit-checkin');

    const enrolledDescriptors = <?= json_encode($faceDescriptors ?? []) ?>;
    const employeeName = <?= json_encode($employeeName ?? 'Pegawai') ?>;
    const modelUrl = '<?= base_url('assets/face-api/models') ?>';

    let verifiedDescriptor = null;
    let livenessOk = false;
    let verifier = null;

    function setBoxTone(tone, text) {
      statusBox.textContent = text;
      const styles = {
        success: ['var(--erp-success-bg)', 'var(--erp-success-border)', 'var(--erp-success)'],
        warning: ['var(--erp-warning-bg)', 'var(--erp-warning-border)', 'var(--erp-warning)'],
        danger:  ['var(--erp-danger-bg)',  'var(--erp-danger-border)',  'var(--erp-danger)'],
      }[tone] || ['var(--erp-warning-bg)', 'var(--erp-warning-border)', 'var(--erp-warning)'];
      statusBox.style.background = styles[0];
      statusBox.style.borderColor = styles[1];
      statusBox.style.color = styles[2];
    }

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      setBoxTone('danger', 'Browser tidak mendukung akses kamera. Presensi wajah wajib menggunakan kamera.');
      return;
    }

    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false })
      .then(async (stream) => {
        video.srcObject = stream;
        verifier = await window.ErpFaceAttendance.startVerificationLoop({
          video,
          canvas: overlay,
          modelUrl,
          enrolledDescriptors,
          employeeName,
          threshold: 0.50,
          onUpdate(state) {
            setBoxTone(state.tone, state.statusText);
            if (state.matched && state.livenessPassed && state.descriptor) {
              verifiedDescriptor = state.descriptor;
              livenessOk = true;
              btn.disabled = false;
            } else {
              verifiedDescriptor = null;
              livenessOk = false;
              btn.disabled = true;
            }
          }
        });
      })
      .catch(() => {
        setBoxTone('danger', 'Kamera wajib diaktifkan untuk melakukan presensi wajah.');
        errBox.textContent = 'Akses kamera ditolak atau perangkat tidak memiliki kamera.';
        errBox.classList.remove('d-none');
      });

    btn.addEventListener('click', async () => {
      if (!video.videoWidth || !verifiedDescriptor || !livenessOk) return;
      btn.disabled = true;
      btn.textContent = 'Menyimpan...';
      errBox.classList.add('d-none');

      canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
      const dataUri = canvas.toDataURL('image/jpeg', 0.85);

      const body = new URLSearchParams({
        '<?= csrf_token() ?>': '<?= csrf_hash() ?>',
        'foto_masuk': dataUri,
        'face_descriptor': JSON.stringify(verifiedDescriptor),
        'liveness_passed': livenessOk ? '1' : '0',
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
        if (!res.ok || !json.ok) {
          if (json.redirect) {
            window.location.href = json.redirect;
            return;
          }
          errBox.textContent = json.message || 'Verifikasi gagal. Silakan ulangi.';
          errBox.classList.remove('d-none');
          btn.disabled = false;
          btn.textContent = 'Verifikasi & Check-in';
          return;
        }
        if (verifier) verifier.stop();
        window.location.href = json.redirect || '<?= base_url('home') ?>';
      } catch (e) {
        errBox.textContent = 'Gagal mengirim data presensi. Periksa koneksi Anda.';
        errBox.classList.remove('d-none');
        btn.disabled = false;
        btn.textContent = 'Verifikasi & Check-in';
      }
    });
  })();
</script>
<?= $this->endSection() ?>
