<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row">
  <div class="col-lg-7">
    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title"><?= esc($title) ?></h2></div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('admin/rekap_harian/save/' . ($rekap_harian['id'] ?? '')) ?>">
          <?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Pegawai <span class="text-danger">*</span></label>
              <?php $pegSel = (int) ($rekap_harian['id_pegawai'] ?? 0); ?>
              <select name="id_pegawai" class="form-select" required>
                <option value="">-- Pilih Pegawai --</option>
                <?php foreach ($pegawai as $peg): ?>
                  <option value="<?= (int) $peg['id'] ?>" <?= $pegSel === (int) $peg['id'] ? 'selected' : '' ?>>
                    <?= esc($peg['nama']) ?> (<?= esc($peg['nip']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Cabang / Lokasi Presensi <span class="text-danger">*</span></label>
              <?php $lokSel = (int) ($rekap_harian['lokasi_presensi'] ?? 0); ?>
              <select name="lokasi_presensi" class="form-select" required>
                <?php foreach ($lokasiList as $lk): ?>
                  <option value="<?= (int) $lk['id'] ?>" <?= $lokSel === (int) $lk['id'] ? 'selected' : '' ?>><?= esc($lk['nama_lokasi']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Tanggal Masuk <span class="text-danger">*</span></label>
              <input type="date" class="form-control tnum" name="tanggal_masuk" value="<?= esc($rekap_harian['tanggal_masuk'] ?? date('Y-m-d')) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Jam Masuk <span class="text-danger">*</span></label>
              <input type="time" step="1" class="form-control tnum" name="jam_masuk" value="<?= esc($rekap_harian['jam_masuk'] ?? '09:00:00') ?>" required>
            </div>
            <div class="col-12">
              <label class="form-label">Catatan Masuk</label>
              <input type="text" class="form-control" name="catatan_masuk" value="<?= esc($rekap_harian['catatan_masuk'] ?? '') ?>" placeholder="Opsional...">
            </div>
            <div class="col-md-6">
              <label class="form-label">Tanggal Keluar</label>
              <?php $tglKel = ($rekap_harian['tanggal_keluar'] ?? '') === '0000-00-00' ? '' : ($rekap_harian['tanggal_keluar'] ?? ''); ?>
              <input type="date" class="form-control tnum" name="tanggal_keluar" value="<?= esc($tglKel) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Jam Keluar</label>
              <?php $jamKel = ($rekap_harian['jam_keluar'] ?? '') === '00:00:00' ? '' : ($rekap_harian['jam_keluar'] ?? ''); ?>
              <input type="time" step="1" class="form-control tnum" name="jam_keluar" value="<?= esc($jamKel) ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Catatan Keluar</label>
              <input type="text" class="form-control" name="catatan_keluar" value="<?= esc($rekap_harian['catatan_keluar'] ?? '') ?>" placeholder="Opsional...">
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="<?= base_url('admin/rekap_harian') ?>" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-primary"><?= erp_icon('check', 14) ?> Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
