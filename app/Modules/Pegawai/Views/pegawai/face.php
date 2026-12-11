<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="erp-panel h-100">
      <div class="erp-panel__header">
        <h2 class="erp-panel__title">Status Biometrik Wajah</h2>
        <?= erp_status_tag($profiles !== [] ? 'aktif' : 'menunggu', $profiles !== [] ? 'Terdaftar' : 'Belum Terdaftar') ?>
      </div>
      <div class="erp-panel__body">
        <?php if ($profiles === []): ?>
          <div class="p-3 rounded-1 mb-3" style="background: var(--erp-warning-bg); border: 1px solid var(--erp-warning-border); color: var(--erp-warning); font-size: 13px;">
            Anda belum memiliki profil wajah terdaftar. Silakan daftarkan wajah Anda sekali melalui kamera atau unggah foto untuk mengaktifkan presensi.
          </div>
        <?php else: ?>
          <div class="p-3 rounded-1 mb-3" style="background: var(--erp-success-bg); border: 1px solid var(--erp-success-border); color: var(--erp-success); font-size: 13px;">
            Profil wajah Anda sudah aktif (<?= count($profiles) ?> sampel). Untuk keamanan, perubahan atau reset sampel wajah selanjutnya hanya dapat dilakukan oleh Admin HR.
          </div>
          <div class="row g-3">
            <?php foreach ($profiles as $fp): ?>
              <div class="col-6 col-sm-4">
                <?php if (! empty($fp['sample_image'])): ?>
                  <img src="<?= base_url('uploads/faces/' . basename((string) $fp['sample_image'])) ?>" alt="Wajah" class="img-fluid rounded-1 border mb-1" style="aspect-ratio: 4/3; width: 100%; object-fit: cover;">
                <?php endif; ?>
                <div class="fw-medium" style="font-size: 12.5px;"><?= esc($fp['label']) ?></div>
                <div style="font-size: 11.5px; color: var(--erp-text-muted);"><?= erp_date($fp['created_at']) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php if ($canEnroll): ?>
    <div class="col-lg-6">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Daftarkan Wajah Pertama Kali</h2></div>
        <div class="erp-panel__body">
          <div class="mb-3 overflow-hidden rounded-1 bg-dark position-relative" style="border: 1px solid var(--erp-border);">
            <video id="enroll-video" autoplay playsinline muted style="width: 100%; display: block; aspect-ratio: 4/3; object-fit: cover;"></video>
          </div>
          <canvas id="enroll-canvas" width="480" height="360" style="display: none;"></canvas>

          <div id="enroll-status" class="mb-3" style="font-size: 12.5px; color: var(--erp-text-muted);">
            Memuat kamera &amp; model deteksi wajah...
          </div>

          <form method="post" action="<?= base_url('my/face/save') ?>" id="enroll-form">
            <?= csrf_field() ?>
            <input type="hidden" name="descriptor_json" id="enroll-descriptor">
            <input type="hidden" name="sample_image" id="enroll-sample">
            <div class="d-flex gap-2">
              <button type="button" id="btn-capture-enroll" class="btn btn-outline-primary flex-grow-1">
                <?= erp_icon('camera', 14) ?> Ambil &amp; Verifikasi Wajah
              </button>
              <button type="submit" id="btn-save-enroll" class="btn btn-primary" disabled>
                <?= erp_icon('check', 14) ?> Simpan Profil
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>
<?php if ($canEnroll): ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/face-api/face-api.js') ?>"></script>
<script src="<?= base_url('assets/js/face-attendance.js') ?>"></script>
<script>
  (function () {
    const video = document.getElementById('enroll-video');
    const canvas = document.getElementById('enroll-canvas');
    const statusBox = document.getElementById('enroll-status');
    const captureBtn = document.getElementById('btn-capture-enroll');
    const saveBtn = document.getElementById('btn-save-enroll');
    const descInput = document.getElementById('enroll-descriptor');
    const sampleInput = document.getElementById('enroll-sample');
    const modelUrl = '<?= base_url('assets/face-api/models') ?>';

    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
      navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false })
        .then(stream => {
          video.srcObject = stream;
          return window.ErpFaceAttendance.loadModels(modelUrl);
        })
        .then(() => {
          statusBox.style.color = 'var(--erp-text-secondary)';
          statusBox.textContent = 'Hadapkan wajah ke kamera dengan pencahayaan cukup lalu klik Ambil & Verifikasi Wajah.';
        })
        .catch(() => {
          statusBox.style.color = 'var(--erp-danger)';
          statusBox.textContent = 'Kamera tidak tersedia atau izin ditolak. Aktifkan izin kamera browser.';
          captureBtn.disabled = true;
        });
    }

    captureBtn.addEventListener('click', async () => {
      if (!video.videoWidth) return;
      saveBtn.disabled = true;
      statusBox.style.color = 'var(--erp-text-muted)';
      statusBox.textContent = 'Mendeteksi wajah...';

      canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
      try {
        const res = await window.ErpFaceAttendance.extractSingleDescriptor(canvas, modelUrl);
        if (!res.ok) {
          statusBox.style.color = 'var(--erp-danger)';
          statusBox.textContent = res.error;
          return;
        }
        descInput.value = JSON.stringify(res.descriptor);
        sampleInput.value = canvas.toDataURL('image/jpeg', 0.85);
        statusBox.style.color = 'var(--erp-success)';
        statusBox.textContent = 'Wajah terdeteksi valid! Klik Simpan Profil untuk mengaktifkan.';
        saveBtn.disabled = false;
      } catch (e) {
        statusBox.style.color = 'var(--erp-danger)';
        statusBox.textContent = 'Gagal memproses wajah. Coba ulangi.';
      }
    });
  })();
</script>
<?= $this->endSection() ?>
<?php endif; ?>
