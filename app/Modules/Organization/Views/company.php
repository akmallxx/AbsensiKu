<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<?php
$scopeLabels = [
    'all'       => 'Semua Dokumen',
    'executive' => 'Direksi (MoU / PKS)',
    'hr'        => 'HRD / Surat Kerja',
    'finance'   => 'Finance / Invoice',
    'legal'     => 'Legal / BAST',
];
$stampUrl = erp_upload_url($company['stamp_image'] ?? null, 'uploads/stamps');
?>

<div class="row g-3 align-items-start">
  <!-- Left: Company Profile, Director, Legal & Bank -->
  <div class="col-lg-7">
    <div class="erp-panel">
      <div class="erp-panel__header d-flex justify-content-between align-items-center">
        <h2 class="erp-panel__title">Profil Perusahaan, Pimpinan &amp; Administrasi</h2>
        <a href="<?= base_url('admin/documents/letterhead') ?>" class="btn btn-outline-secondary btn-sm">Atur Kop Surat</a>
      </div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('admin/organization/company/save') ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>

          <?= view('components/logo_field', [
              'currentLogo'  => $company['logo'] ?? null,
              'fallbackText' => $company['name'] ?? 'CP',
              'errorMessage' => isset($validation) ? $validation->getError('logo') : null,
          ]) ?>

          <div class="fw-semibold text-uppercase mb-2" style="font-size: 11px; letter-spacing: 0.05em; color: var(--erp-text-muted);">1. Identitas &amp; Legalitas</div>
          <div class="row g-2 mb-3">
            <div class="col-md-3">
              <label class="form-label">Kode Entitas</label>
              <input type="text" name="code" class="form-control code-id" value="<?= esc(old('code', $company['code'] ?? 'CMP-01')) ?>" required>
            </div>
            <div class="col-md-9">
              <label class="form-label">Nama Tampilan Perusahaan <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control" value="<?= esc(old('name', $company['name'] ?? '')) ?>" required>
            </div>
            <div class="col-md-7">
              <label class="form-label">Nama Badan Hukum (Legal Name)</label>
              <input type="text" name="legal_name" class="form-control" value="<?= esc(old('legal_name', $company['legal_name'] ?? '')) ?>">
            </div>
            <div class="col-md-5">
              <label class="form-label">NPWP</label>
              <input type="text" name="tax_id" class="form-control code-id" value="<?= esc(old('tax_id', $company['tax_id'] ?? '')) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">NIB (Nomor Induk Berusaha)</label>
              <input type="text" name="nib" class="form-control code-id" value="<?= esc(old('nib', $company['nib'] ?? '')) ?>" placeholder="Contoh: 1234567890123">
            </div>
            <div class="col-md-6">
              <label class="form-label">Nomor Akta Pendirian / Perubahan</label>
              <input type="text" name="deed_number" class="form-control" value="<?= esc(old('deed_number', $company['deed_number'] ?? '')) ?>" placeholder="Contoh: No. 12 Tgl 10 Mei 2022">
            </div>
            <div class="col-md-4">
              <label class="form-label">Email Resmi</label>
              <input type="email" name="email" class="form-control" value="<?= esc(old('email', $company['email'] ?? '')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Telepon</label>
              <input type="text" name="phone" class="form-control tnum" value="<?= esc(old('phone', $company['phone'] ?? '')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Website</label>
              <input type="text" name="website" class="form-control" value="<?= esc(old('website', $company['website'] ?? '')) ?>" placeholder="https://perusahaan.co.id">
            </div>
            <div class="col-md-5">
              <label class="form-label">Kota Domisili / TTD</label>
              <input type="text" name="city" class="form-control" value="<?= esc(old('city', $company['city'] ?? 'Yogyakarta')) ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Mata Uang</label>
              <input type="text" name="currency" class="form-control code-id" value="<?= esc(old('currency', $company['currency'] ?? 'IDR')) ?>">
            </div>
            <?php
              $compWorkDays = \App\Core\AttendancePolicyService::parseWorkDays($company['work_days'] ?? '1,2,3,4,5');
              $dayLabels    = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];
            ?>
            <div class="col-12">
              <label class="form-label d-block">Hari Kerja Standar Perusahaan</label>
              <div class="d-flex flex-wrap gap-2">
                <?php foreach ($dayLabels as $dNum => $dLbl): ?>
                  <label class="form-check-label d-inline-flex align-items-center gap-1 px-2 py-1 border rounded-1" style="font-size: 12px; border-color: var(--erp-border) !important; cursor: pointer;">
                    <input type="checkbox" name="work_days[]" value="<?= $dNum ?>" class="form-check-input mt-0" <?= in_array($dNum, $compWorkDays, true) ? 'checked' : '' ?>>
                    <?= esc($dLbl) ?>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="col-12">
              <label class="form-label">Alamat Kantor Pusat</label>
              <textarea name="address" class="form-control" rows="2"><?= esc(old('address', $company['address'] ?? '')) ?></textarea>
            </div>
          </div>

          <div class="border-top pt-3 mb-3" style="border-color: var(--erp-border) !important;">
            <div class="fw-semibold text-uppercase mb-2" style="font-size: 11px; letter-spacing: 0.05em; color: var(--erp-text-muted);">2. Pimpinan Utama (Direktur)</div>
            <div class="row g-2">
              <div class="col-md-7">
                <label class="form-label">Nama Lengkap Direktur / Pimpinan</label>
                <input type="text" name="director_name" class="form-control" value="<?= esc(old('director_name', $company['director_name'] ?? ($company['signer_name'] ?? ''))) ?>" placeholder="Contoh: Rendra Wijaya, S.T.">
              </div>
              <div class="col-md-5">
                <label class="form-label">Jabatan Pimpinan</label>
                <input type="text" name="director_title" class="form-control" value="<?= esc(old('director_title', $company['director_title'] ?? ($company['signer_title'] ?? 'Direktur Utama'))) ?>">
              </div>
            </div>
          </div>

          <div class="border-top pt-3 mb-3" style="border-color: var(--erp-border) !important;">
            <div class="fw-semibold text-uppercase mb-2" style="font-size: 11px; letter-spacing: 0.05em; color: var(--erp-text-muted);">3. Rekening Bank Resmi (Untuk Invoice &amp; Penawaran)</div>
            <div class="row g-2">
              <div class="col-md-4">
                <label class="form-label">Nama Bank</label>
                <input type="text" name="bank_name" class="form-control" value="<?= esc(old('bank_name', $company['bank_name'] ?? '')) ?>" placeholder="Bank Mandiri / BCA">
              </div>
              <div class="col-md-4">
                <label class="form-label">Nomor Rekening</label>
                <input type="text" name="bank_account_no" class="form-control code-id" value="<?= esc(old('bank_account_no', $company['bank_account_no'] ?? '')) ?>">
              </div>
              <div class="col-md-4">
                <label class="form-label">Atas Nama Rekening</label>
                <input type="text" name="bank_account_name" class="form-control" value="<?= esc(old('bank_account_name', $company['bank_account_name'] ?? '')) ?>">
              </div>
            </div>
          </div>

          <div class="border-top pt-3" style="border-color: var(--erp-border) !important;">
            <div class="fw-semibold text-uppercase mb-2" style="font-size: 11px; letter-spacing: 0.05em; color: var(--erp-text-muted);">4. Stempel Perusahaan (Opsional, PNG Transparan)</div>
            <div class="d-flex align-items-center gap-3">
              <?php if ($stampUrl): ?>
                <img src="<?= esc($stampUrl) ?>" alt="Stempel" style="width: 56px; height: 56px; object-fit: contain; border: 1px solid var(--erp-border); border-radius: 4px; background: #fff;">
              <?php endif; ?>
              <div class="flex-grow-1">
                <input type="file" name="stamp_image" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                <?php if ($stampUrl): ?>
                  <label class="form-check-label mt-1 d-inline-flex align-items-center gap-1" style="font-size: 12px;">
                    <input type="checkbox" name="remove_stamp_image" value="1" class="form-check-input mt-0"> Hapus stempel
                  </label>
                <?php endif; ?>
                <?php if (isset($validation) && $validation->getError('stamp_image')): ?>
                  <div class="text-danger mt-1" style="font-size: 12px;"><?= esc($validation->getError('stamp_image')) ?></div>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="<?= base_url('admin/lokasi_presensi') ?>" class="btn btn-outline-secondary">Kembali</a>
            <button type="submit" class="btn btn-primary"><?= erp_icon('check', 14) ?> Simpan Profil Perusahaan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Right: Authorized Signers Management -->
  <div class="col-lg-5">
    <div class="erp-panel mb-3">
      <div class="erp-panel__header">
        <h2 class="erp-panel__title">Pejabat Penandatangan Dokumen (<?= count($signers) ?>)</h2>
      </div>
      <div class="erp-table-wrap">
        <table class="erp-table">
          <thead>
            <tr>
              <th>Nama &amp; Jabatan</th>
              <th>Lingkup</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($signers === []): ?>
              <tr><td colspan="3" class="text-center py-3" style="color: var(--erp-text-muted);">Belum ada pejabat penandatangan.</td></tr>
            <?php else: ?>
              <?php foreach ($signers as $sg): ?>
                <tr>
                  <td>
                    <div class="fw-medium">
                      <?= esc($sg['name']) ?>
                      <?php if (! empty($sg['is_default'])): ?>
                        <span class="badge bg-primary-subtle text-primary border" style="font-size: 10px;">Utama</span>
                      <?php endif; ?>
                    </div>
                    <div style="font-size: 12px; color: var(--erp-text-muted);"><?= esc($sg['title']) ?></div>
                  </td>
                  <td style="font-size: 12px;"><?= esc($scopeLabels[$sg['role_scope']] ?? $sg['role_scope']) ?></td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <a href="<?= base_url('admin/organization/company?edit_signer=' . $sg['id']) ?>" class="btn-icon" title="Edit"><?= erp_icon('edit', 14) ?></a>
                      <form method="post" action="<?= base_url('admin/organization/signers/delete/' . $sg['id']) ?>" class="d-inline" onsubmit="return confirm('Hapus pejabat penandatangan ini?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn-icon text-danger" title="Hapus"><?= erp_icon('trash', 14) ?></button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="erp-panel">
      <div class="erp-panel__header">
        <h2 class="erp-panel__title"><?= $editSigner ? 'Edit Pejabat Penandatangan' : 'Tambah Pejabat Penandatangan' ?></h2>
      </div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('admin/organization/signers/save/' . ($editSigner['id'] ?? '')) ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>

          <div class="mb-2">
            <label class="form-label">Ambil dari Daftar Pegawai (Opsional)</label>
            <?= view('components/searchable_picker', [
                'id'                => 'signer-pegawai-picker',
                'name'              => 'pegawai_id',
                'value'             => (string) old('pegawai_id', $editSigner['pegawai_id'] ?? ''),
                'items'             => erp_picker_pegawai($pegawaiList),
                'placeholder'       => 'Cari pegawai jika terdaftar...',
                'searchPlaceholder' => 'Ketik nama atau NIP pegawai...',
                'modalTitle'        => 'Pilih Pegawai Penandatangan',
                'size'              => 'sm',
            ]) ?>
          </div>

          <div class="mb-2">
            <label class="form-label">Nama Lengkap Penandatangan <span class="text-danger">*</span></label>
            <input type="text" name="name" id="signer-name-input" class="form-control form-control-sm" value="<?= esc(old('name', $editSigner['name'] ?? '')) ?>" required placeholder="Contoh: Rendra Wijaya, S.T.">
          </div>

          <div class="row g-2 mb-2">
            <div class="col-7">
              <label class="form-label">Jabatan Resmi <span class="text-danger">*</span></label>
              <input type="text" name="title" id="signer-title-input" class="form-control form-control-sm" value="<?= esc(old('title', $editSigner['title'] ?? '')) ?>" required placeholder="Contoh: Direktur Utama / HR Manager">
            </div>
            <div class="col-5">
              <label class="form-label">NIP / No. Identitas</label>
              <input type="text" name="identity_no" id="signer-id-input" class="form-control form-control-sm code-id" value="<?= esc(old('identity_no', $editSigner['identity_no'] ?? '')) ?>">
            </div>
          </div>

          <div class="mb-2">
            <label class="form-label">Lingkup Dokumen</label>
            <?php $curScope = old('role_scope', $editSigner['role_scope'] ?? 'all'); ?>
            <select name="role_scope" class="form-select form-select-sm">
              <?php foreach ($scopeLabels as $sk => $sl): ?>
                <option value="<?= esc($sk) ?>" <?= $curScope === $sk ? 'selected' : '' ?>><?= esc($sl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-2">
            <label class="form-label">Scan Tanda Tangan (PNG Transparan, Opsional)</label>
            <?php $curSigUrl = erp_upload_url($editSigner['signature_image'] ?? null, 'uploads/signatures'); ?>
            <?php if ($curSigUrl): ?>
              <div class="mb-1 d-flex align-items-center gap-2">
                <img src="<?= esc($curSigUrl) ?>" alt="TTD" style="height: 38px; border: 1px solid var(--erp-border); border-radius: 4px; background: #fff; padding: 2px;">
                <label class="form-check-label" style="font-size: 12px;">
                  <input type="checkbox" name="remove_signature_image" value="1" class="form-check-input me-1"> Hapus TTD
                </label>
              </div>
            <?php endif; ?>
            <input type="file" name="signature_image" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
          </div>

          <div class="form-check mb-3">
            <input type="checkbox" class="form-check-input" id="signer_is_default" name="is_default" value="1" <?= ! empty($editSigner['is_default']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="signer_is_default" style="font-size: 12.5px;">Jadikan penandatangan utama perusahaan</label>
          </div>

          <div class="d-flex gap-2">
            <?php if ($editSigner): ?>
              <a href="<?= base_url('admin/organization/company') ?>" class="btn btn-outline-secondary btn-sm">Batal</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><?= erp_icon('check', 14) ?> Simpan Pejabat</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
  document.getElementById('signer-pegawai-picker')?.addEventListener('picker-change', (e) => {
    const item = e.detail;
    if (!item || !item.meta) return;
    document.getElementById('signer-name-input').value = item.meta.name || item.label || '';
    if (item.meta.role) document.getElementById('signer-title-input').value = item.meta.role;
    if (item.meta.tax) document.getElementById('signer-id-input').value = item.meta.tax;
  });
</script>

<?= $this->endSection() ?>
