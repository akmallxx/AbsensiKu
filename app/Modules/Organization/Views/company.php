<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row">
  <div class="col-lg-7">
    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title">Pengaturan Profil Perusahaan</h2></div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('admin/organization/company/save') ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>

          <?= view('components/logo_field', [
              'currentLogo'  => $company['logo'] ?? null,
              'fallbackText' => $company['name'] ?? 'CP',
              'errorMessage' => isset($validation) ? $validation->getError('logo') : null,
          ]) ?>

          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Kode Entitas</label>
              <input type="text" name="code" class="form-control code-id" value="<?= esc(old('code', $company['code'] ?? 'CMP-01')) ?>" required>
            </div>
            <div class="col-md-8">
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
              <label class="form-label">Email Resmi</label>
              <input type="email" name="email" class="form-control" value="<?= esc(old('email', $company['email'] ?? '')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Telepon</label>
              <input type="text" name="phone" class="form-control tnum" value="<?= esc(old('phone', $company['phone'] ?? '')) ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Mata Uang</label>
              <input type="text" name="currency" class="form-control code-id" value="<?= esc(old('currency', $company['currency'] ?? 'IDR')) ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Alamat Kantor Pusat</label>
              <textarea name="address" class="form-control" rows="2"><?= esc(old('address', $company['address'] ?? '')) ?></textarea>
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="<?= base_url('admin/lokasi_presensi') ?>" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-primary"><?= erp_icon('check', 14) ?> Simpan Profil</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
