<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<form method="post" action="<?= base_url('admin/data_pegawai/save/' . ($pegawai['id'] ?? '')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="foto_digunakan" value="<?= esc($pegawai['foto'] ?? '') ?>">
  <input type="hidden" name="password_digunakan" value="<?= esc($pegawai['password'] ?? '') ?>">

  <div class="row g-3">
    <div class="col-lg-7">
      <div class="erp-panel mb-3">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Identitas &amp; Penempatan</h2></div>
        <div class="erp-panel__body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
              <input type="text" name="nama" class="form-control <?= $validation->hasError('nama') ? 'is-invalid' : '' ?>" value="<?= esc(old('nama', $pegawai['nama'] ?? '')) ?>" required>
              <div class="invalid-feedback"><?= esc($validation->getError('nama')) ?></div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
              <?php $jk = old('jenis_kelamin', $pegawai['jenis_kelamin'] ?? ''); ?>
              <select name="jenis_kelamin" class="form-select" required>
                <option value="">-- Pilih --</option>
                <option value="Laki-laki" <?= strcasecmp($jk, 'Laki-laki') === 0 ? 'selected' : '' ?>>Laki-laki</option>
                <option value="Perempuan" <?= strcasecmp($jk, 'Perempuan') === 0 ? 'selected' : '' ?>>Perempuan</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" value="<?= esc(old('email', $pegawai['email'] ?? '')) ?>" placeholder="nama@perusahaan.co.id">
            </div>
            <div class="col-md-6">
              <label class="form-label">No. Handphone <span class="text-danger">*</span></label>
              <input type="text" name="no_handphone" class="form-control" value="<?= esc(old('no_handphone', $pegawai['no_handphone'] ?? '')) ?>" required>
            </div>
            <div class="col-12">
              <label class="form-label">Alamat <span class="text-danger">*</span></label>
              <textarea name="alamat" class="form-control" rows="2" required><?= esc(old('alamat', $pegawai['alamat'] ?? '')) ?></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label">Jabatan <span class="text-danger">*</span></label>
              <?php $jbtSel = old('jabatan', $pegawai['jabatan'] ?? ''); ?>
              <select name="jabatan" class="form-select" required>
                <option value="">-- Pilih Jabatan --</option>
                <?php foreach ($jabatan as $jb): ?>
                  <option value="<?= esc($jb['jabatan']) ?>" <?= $jbtSel === $jb['jabatan'] ? 'selected' : '' ?>><?= esc($jb['jabatan']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Cabang / Lokasi Presensi <span class="text-danger">*</span></label>
              <?php $lokSel = (int) old('lokasi_presensi', $pegawai['lokasi_presensi'] ?? 0); ?>
              <select name="lokasi_presensi" class="form-select" required>
                <option value="">-- Pilih Cabang --</option>
                <?php foreach ($lokasi_presensi as $lk): ?>
                  <option value="<?= (int) $lk['id'] ?>" <?= $lokSel === (int) $lk['id'] ? 'selected' : '' ?>><?= esc($lk['nama_lokasi']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <?php if ($departments !== []): ?>
            <div class="col-md-6">
              <label class="form-label">Departemen</label>
              <?php $deptSel = (int) old('id_department', $pegawai['id_department'] ?? 0); ?>
              <select name="id_department" class="form-select">
                <option value="">-- Tanpa Departemen --</option>
                <?php foreach ($departments as $d): ?>
                  <option value="<?= (int) $d['id'] ?>" <?= $deptSel === (int) $d['id'] ? 'selected' : '' ?>><?= esc($d['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <?php endif; ?>
            <div class="col-md-6">
              <label class="form-label">Atasan Langsung</label>
              <?php $mgrSel = (int) old('manager_id', $pegawai['manager_id'] ?? 0); ?>
              <select name="manager_id" class="form-select">
                <option value="">-- Tidak Ada --</option>
                <?php foreach ($managers as $m): ?>
                  <?php if (empty($pegawai['id']) || (int) $m['id'] !== (int) $pegawai['id']): ?>
                    <option value="<?= (int) $m['id'] ?>" <?= $mgrSel === (int) $m['id'] ? 'selected' : '' ?>><?= esc($m['nama']) ?> (<?= esc($m['nip']) ?>)</option>
                  <?php endif; ?>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Status Kepegawaian</label>
              <?php $empSt = old('employment_status', $pegawai['employment_status'] ?? 'PKWTT'); ?>
              <select name="employment_status" class="form-select">
                <option value="PKWTT" <?= $empSt === 'PKWTT' ? 'selected' : '' ?>>PKWTT (Tetap)</option>
                <option value="PKWT" <?= $empSt === 'PKWT' ? 'selected' : '' ?>>PKWT (Kontrak)</option>
                <option value="Magang" <?= $empSt === 'Magang' ? 'selected' : '' ?>>Magang / Intern</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Tanggal Bergabung</label>
              <input type="date" name="join_date" class="form-control" value="<?= esc(old('join_date', $pegawai['join_date'] ?? date('Y-m-d'))) ?>">
            </div>
          </div>
        </div>
      </div>

      <div class="erp-panel mb-3">
        <div class="erp-panel__header d-flex justify-content-between align-items-center">
          <h2 class="erp-panel__title">Rekening Transfer Gaji</h2>
          <?php if (! empty($pegawai['id'])): ?>
            <a href="<?= base_url('admin/data_pegawai/detail/' . $pegawai['id'] . '?tab=gaji') ?>" class="btn btn-outline-secondary btn-sm">Atur Komponen Gaji &rarr;</a>
          <?php endif; ?>
        </div>
        <div class="erp-panel__body">
          <div class="row g-2">
            <div class="col-md-4">
              <label class="form-label">Nama Bank</label>
              <input type="text" name="bank_name" class="form-control" placeholder="BCA / Mandiri / BRI" value="<?= esc(old('bank_name', $pegawai['bank_name'] ?? '')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Nomor Rekening</label>
              <input type="text" name="bank_account_no" class="form-control code-id" value="<?= esc(old('bank_account_no', $pegawai['bank_account_no'] ?? '')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Atas Nama</label>
              <input type="text" name="bank_account_name" class="form-control" value="<?= esc(old('bank_account_name', $pegawai['bank_account_name'] ?? '')) ?>">
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="erp-panel mb-3">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Akun &amp; Hak Akses</h2></div>
        <div class="erp-panel__body">
          <div class="mb-3">
            <label class="form-label">Username <span class="text-danger">*</span></label>
            <input type="text" name="username" class="form-control <?= $validation->hasError('username') ? 'is-invalid' : '' ?>" value="<?= esc(old('username', $pegawai['username'] ?? '')) ?>" required>
            <div class="invalid-feedback"><?= esc($validation->getError('username')) ?></div>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-md-6">
              <label class="form-label">Role Portal</label>
              <?php $role = old('role', $pegawai['role'] ?? 'Pegawai'); ?>
              <select name="role" class="form-select">
                <option value="Pegawai" <?= $role === 'Pegawai' ? 'selected' : '' ?>>Pegawai</option>
                <option value="Admin" <?= $role === 'Admin' ? 'selected' : '' ?>>Admin / Management</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Status Akun</label>
              <?php $st = old('status', $pegawai['status'] ?? 'Aktif'); ?>
              <select name="status" class="form-select">
                <option value="Aktif" <?= $st === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="Nonaktif" <?= $st === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
              </select>
            </div>
          </div>

          <?php if ($roles !== []): ?>
            <div class="mb-3">
              <label class="form-label">Role RBAC ERP</label>
              <div class="border rounded-1 p-2" style="border-color: var(--erp-border) !important; max-height: 150px; overflow-y: auto;">
                <?php foreach ($roles as $r): ?>
                  <label class="d-flex align-items-center gap-2 py-1 mb-0" style="font-size: 13px; cursor: pointer;">
                    <input type="checkbox" name="rbac_roles[]" value="<?= (int) $r['id'] ?>" <?= in_array((int) $r['id'], $userRoles, true) ? 'checked' : '' ?>>
                    <span><?= esc($r['name']) ?></span>
                    <span class="code-id" style="color: var(--erp-text-muted); font-size: 11px;">(<?= esc($r['code']) ?>)</span>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>

          <div class="mb-3">
            <label class="form-label">Password <?= ! empty($pegawai) ? '(Kosongkan jika tetap)' : '<span class="text-danger">*</span>' ?></label>
            <input type="password" name="password" class="form-control <?= $validation->hasError('password') ? 'is-invalid' : '' ?>" <?= empty($pegawai) ? 'required' : '' ?>>
            <div class="invalid-feedback"><?= esc($validation->getError('password')) ?></div>
          </div>

          <div class="mb-3">
            <label class="form-label">Konfirmasi Password</label>
            <input type="password" name="konfirmasi_password" class="form-control <?= $validation->hasError('konfirmasi_password') ? 'is-invalid' : '' ?>" <?= empty($pegawai) ? 'required' : '' ?>>
            <div class="invalid-feedback"><?= esc($validation->getError('konfirmasi_password')) ?></div>
          </div>

          <div>
            <label class="form-label">Foto Profil</label>
            <input type="file" name="foto" accept="image/png,image/jpeg,image/webp" class="form-control <?= $validation->hasError('foto') ? 'is-invalid' : '' ?>">
            <div class="invalid-feedback"><?= esc($validation->getError('foto')) ?></div>
          </div>
        </div>
      </div>

      <div class="d-flex justify-content-end gap-2">
        <a href="<?= base_url('admin/data_pegawai') ?>" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary"><?= erp_icon('check', 14) ?> Simpan Pegawai</button>
      </div>
    </div>
  </div>
</form>

<?= $this->endSection() ?>
