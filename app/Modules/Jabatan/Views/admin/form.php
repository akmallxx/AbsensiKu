<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row">
  <div class="col-md-6 col-lg-5">
    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title"><?= esc($title) ?></h2></div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('admin/jabatan/save/' . ($jabatan['id'] ?? '')) ?>">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label for="jabatan" class="form-label">Nama Jabatan <span class="text-danger">*</span></label>
            <input id="jabatan" type="text" class="form-control" name="jabatan" placeholder="Contoh: Finance Manager" value="<?= esc($jabatan['jabatan'] ?? '') ?>" required>
          </div>
          <div class="d-flex justify-content-end gap-2">
            <a href="<?= base_url('admin/jabatan') ?>" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-primary"><?= erp_icon('check', 14) ?> Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
