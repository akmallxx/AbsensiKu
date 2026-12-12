<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row">
  <div class="col-lg-7">
    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title">Perbarui Data Pribadi</h2></div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('my/profile/update') ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="foto_digunakan" value="<?= esc($pegawai['foto'] ?? '') ?>">
          <input type="hidden" name="password_digunakan" value="<?= esc($pegawai['password'] ?? '') ?>">

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Nama</label>
              <input type="text" class="form-control" name="nama" value="<?= esc(old('nama', $pegawai['nama'] ?? '')) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Jenis Kelamin</label>
              <?php $jk = old('jenis_kelamin', $pegawai['jenis_kelamin'] ?? ''); ?>
              <select class="form-select" name="jenis_kelamin">
                <option value="Laki-laki" <?= strcasecmp($jk, 'Laki-laki') === 0 ? 'selected' : '' ?>>Laki-laki</option>
                <option value="Perempuan" <?= strcasecmp($jk, 'Perempuan') === 0 ? 'selected' : '' ?>>Perempuan</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Alamat</label>
              <textarea class="form-control" name="alamat" rows="2"><?= esc(old('alamat', $pegawai['alamat'] ?? '')) ?></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label">No. Handphone</label>
              <input type="text" class="form-control" name="no_handphone" value="<?= esc(old('no_handphone', $pegawai['no_handphone'] ?? '')) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Lokasi Kerja Default</label>
              <select class="form-select" name="lokasi_presensi">
                <?php foreach ($lokasi_presensi as $lp): ?>
                  <option value="<?= (int) $lp['id'] ?>" <?= (int) $lp['id'] === (int) ($pegawai['lokasi_presensi'] ?? 0) ? 'selected' : '' ?>>
                    <?= esc($lp['nama_lokasi']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Username</label>
              <input type="text" class="form-control <?= $validation->hasError('username') ? 'is-invalid' : '' ?>" name="username" value="<?= esc(old('username', $pegawai['username'] ?? '')) ?>" required>
              <div class="invalid-feedback"><?= esc($validation->getError('username')) ?></div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Foto Profil</label>
              <input type="file" class="form-control <?= $validation->hasError('foto') ? 'is-invalid' : '' ?>" name="foto" accept="image/png,image/jpeg,image/webp">
              <div class="invalid-feedback"><?= esc($validation->getError('foto')) ?></div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Password Baru</label>
              <input type="password" class="form-control <?= $validation->hasError('password') ? 'is-invalid' : '' ?>" name="password" placeholder="Kosongkan jika tetap">
              <div class="invalid-feedback"><?= esc($validation->getError('password')) ?></div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Konfirmasi Password</label>
              <input type="password" class="form-control <?= $validation->hasError('konfirmasi_password') ? 'is-invalid' : '' ?>" name="konfirmasi_password">
              <div class="invalid-feedback"><?= esc($validation->getError('konfirmasi_password')) ?></div>
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="<?= base_url('my/profile') ?>" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-primary"><?= erp_icon('check', 14) ?> Simpan Perubahan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
