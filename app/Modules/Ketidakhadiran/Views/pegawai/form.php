<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row">
  <div class="col-lg-6">
    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title"><?= esc($title) ?></h2></div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('ketidakhadiran/save/' . ($ketidakhadiran['id'] ?? '')) ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="existing_file" value="<?= esc($ketidakhadiran['file'] ?? '') ?>">

          <div class="mb-3">
            <label class="form-label">Jenis Pengajuan <span class="text-danger">*</span></label>
            <?php $ket = $ketidakhadiran['keterangan'] ?? ''; ?>
            <select name="keterangan" class="form-select" required>
              <option value="">-- Pilih Keterangan --</option>
              <option value="Cuti" <?= $ket === 'Cuti' ? 'selected' : '' ?>>Cuti Tahunan</option>
              <option value="Izin" <?= $ket === 'Izin' ? 'selected' : '' ?>>Izin</option>
              <option value="Sakit" <?= $ket === 'Sakit' ? 'selected' : '' ?>>Sakit</option>
            </select>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label">Tanggal Awal <span class="text-danger">*</span></label>
              <input type="date" class="form-control tnum" name="tanggal_awal" value="<?= esc($ketidakhadiran['tanggal_awal'] ?? date('Y-m-d')) ?>" required>
            </div>
            <div class="col-6">
              <label class="form-label">Tanggal Akhir <span class="text-danger">*</span></label>
              <input type="date" class="form-control tnum" name="tanggal_akhir" value="<?= esc($ketidakhadiran['tanggal_akhir'] ?? date('Y-m-d')) ?>" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Deskripsi / Alasan <span class="text-danger">*</span></label>
            <textarea class="form-control" name="deskripsi" rows="3" required><?= esc($ketidakhadiran['deskripsi'] ?? '') ?></textarea>
          </div>
          <div class="mb-4">
            <label class="form-label">Lampiran Bukti (Opsional)</label>
            <input type="file" class="form-control" name="files">
          </div>

          <div class="d-flex justify-content-end gap-2">
            <a href="<?= base_url('ketidakhadiran') ?>" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-primary"><?= erp_icon('check', 14) ?> Kirim Pengajuan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
