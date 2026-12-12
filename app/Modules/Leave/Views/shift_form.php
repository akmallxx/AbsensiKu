<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row">
  <div class="col-lg-6">
    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title"><?= esc($title) ?></h2></div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('admin/shifts/save/' . ($shift['id'] ?? '')) ?>">
          <?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Kode</label>
              <input type="text" name="code" class="form-control code-id" value="<?= esc($shift['code'] ?? '') ?>" placeholder="Otomatis">
            </div>
            <div class="col-md-8">
              <label class="form-label">Nama Shift <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control" value="<?= esc($shift['name'] ?? '') ?>" placeholder="Reguler Kantor" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Cabang</label>
              <?php $brSel = (int) ($shift['branch_id'] ?? 0); ?>
              <select name="branch_id" class="form-select">
                <option value="">Semua Cabang</option>
                <?php foreach ($branches as $br): ?>
                  <option value="<?= (int) $br['id'] ?>" <?= $brSel === (int) $br['id'] ? 'selected' : '' ?>><?= esc($br['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Toleransi Terlambat (menit)</label>
              <input type="number" name="grace_minutes" class="form-control tnum" value="<?= (int) ($shift['grace_minutes'] ?? 10) ?>" min="0">
            </div>
            <div class="col-md-6">
              <label class="form-label">Jam Mulai <span class="text-danger">*</span></label>
              <input type="time" name="start_time" class="form-control tnum" value="<?= esc($shift['start_time'] ?? '09:00') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Jam Selesai <span class="text-danger">*</span></label>
              <input type="time" name="end_time" class="form-control tnum" value="<?= esc($shift['end_time'] ?? '17:00') ?>" required>
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="<?= base_url('admin/shifts') ?>" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-primary"><?= erp_icon('check', 14) ?> Simpan Shift</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
