<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row">
  <div class="col-lg-6">
    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title"><?= esc($title) ?></h2></div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('admin/departments/save/' . ($department['id'] ?? '')) ?>">
          <?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Kode</label>
              <input type="text" name="code" class="form-control code-id" value="<?= esc($department['code'] ?? '') ?>" placeholder="Otomatis">
            </div>
            <div class="col-md-8">
              <label class="form-label">Nama Departemen <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control" value="<?= esc($department['name'] ?? '') ?>" placeholder="Contoh: Engineering" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Cabang (Opsional)</label>
              <?php $brSel = (int) ($department['branch_id'] ?? 0); ?>
              <select name="branch_id" class="form-select">
                <option value="">Lintas Cabang</option>
                <?php foreach ($branches as $br): ?>
                  <option value="<?= (int) $br['id'] ?>" <?= $brSel === (int) $br['id'] ? 'selected' : '' ?>><?= esc($br['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Kepala Departemen</label>
              <?php $hdSel = (int) ($department['head_pegawai_id'] ?? 0); ?>
              <?= view('components/searchable_picker', [
                  'name'              => 'head_pegawai_id',
                  'value'             => $hdSel > 0 ? (string) $hdSel : '',
                  'items'             => erp_picker_pegawai($pegawaiList),
                  'placeholder'       => '-- Pilih Pegawai --',
                  'searchPlaceholder' => 'Cari nama atau NIP kepala departemen...',
                  'modalTitle'        => 'Pilih Kepala Departemen',
              ]) ?>
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="<?= base_url('admin/jabatan') ?>" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-primary"><?= erp_icon('check', 14) ?> Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
