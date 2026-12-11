<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row">
  <div class="col-lg-7">
    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title"><?= esc($title) ?></h2></div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('admin/ketidakhadiran/save/' . ($ketidakhadiran['id'] ?? '')) ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="existing_file" value="<?= esc($ketidakhadiran['file'] ?? '') ?>">

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Pegawai <span class="text-danger">*</span></label>
              <?php $pegSel = (int) ($ketidakhadiran['id_pegawai'] ?? 0); ?>
              <?= view('components/searchable_picker', [
                  'name'              => 'id_pegawai',
                  'value'             => $pegSel > 0 ? (string) $pegSel : '',
                  'items'             => erp_picker_pegawai($pegawaiList),
                  'placeholder'       => '-- Pilih Pegawai --',
                  'searchPlaceholder' => 'Cari nama atau NIP pegawai...',
                  'modalTitle'        => 'Pilih Pegawai',
                  'required'          => true,
              ]) ?>
            </div>
            <div class="col-md-6">
              <label class="form-label">Keterangan <span class="text-danger">*</span></label>
              <?php $ket = $ketidakhadiran['keterangan'] ?? ''; ?>
              <select name="keterangan" class="form-select" required>
                <option value="">-- Pilih Keterangan --</option>
                <option value="Cuti" <?= $ket === 'Cuti' ? 'selected' : '' ?>>Cuti</option>
                <option value="Izin" <?= $ket === 'Izin' ? 'selected' : '' ?>>Izin</option>
                <option value="Sakit" <?= $ket === 'Sakit' ? 'selected' : '' ?>>Sakit</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Tanggal Awal <span class="text-danger">*</span></label>
              <input type="date" class="form-control tnum" name="tanggal_awal" value="<?= esc($ketidakhadiran['tanggal_awal'] ?? date('Y-m-d')) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Tanggal Akhir <span class="text-danger">*</span></label>
              <input type="date" class="form-control tnum" name="tanggal_akhir" value="<?= esc($ketidakhadiran['tanggal_akhir'] ?? date('Y-m-d')) ?>" required>
            </div>
            <div class="col-12">
              <label class="form-label">Deskripsi / Alasan <span class="text-danger">*</span></label>
              <textarea class="form-control" name="deskripsi" rows="3" required><?= esc($ketidakhadiran['deskripsi'] ?? '') ?></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label">Status Pengajuan</label>
              <?php $st = $ketidakhadiran['status_pengajuan'] ?? 'menunggu'; ?>
              <select name="status_pengajuan" class="form-select">
                <option value="menunggu" <?= $st === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                <option value="disetujui" <?= $st === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                <option value="ditolak" <?= $st === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">File Bukti (PDF / Gambar)</label>
              <input type="file" class="form-control" name="file">
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="<?= base_url('admin/ketidakhadiran') ?>" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-primary"><?= erp_icon('check', 14) ?> Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
