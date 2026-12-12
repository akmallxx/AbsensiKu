<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="erp-panel mb-3">
      <div class="erp-panel__header">
        <h2 class="erp-panel__title">Daftar Shift Kerja</h2>
        <a href="<?= base_url('admin/shifts/form') ?>" class="btn btn-primary btn-sm"><?= erp_icon('plus', 14) ?> Tambah Shift</a>
      </div>
      <?php if ($shifts === []): ?>
        <?= view('components/empty_state', ['emptyIcon' => 'sliders', 'emptyTitle' => 'Belum ada shift kerja', 'emptyDesc' => 'Buat pola jam kerja reguler atau shift cabang.']) ?>
      <?php else: ?>
        <div class="erp-table-wrap">
          <table class="erp-table">
            <thead>
              <tr>
                <th>Kode</th>
                <th>Nama Shift</th>
                <th>Jam Kerja</th>
                <th class="text-end">Toleransi</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($shifts as $s): ?>
                <tr>
                  <td class="code-id"><?= esc($s['code']) ?></td>
                  <td>
                    <div class="fw-medium"><?= esc($s['name']) ?></div>
                    <div style="font-size: 12px; color: var(--erp-text-muted);"><?= esc($s['branch_name'] ?: 'Semua Cabang') ?></div>
                  </td>
                  <td class="tnum"><?= esc(substr((string) $s['start_time'], 0, 5)) ?> – <?= esc(substr((string) $s['end_time'], 0, 5)) ?></td>
                  <td class="text-end tnum"><?= (int) $s['grace_minutes'] ?> mnt</td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <a href="<?= base_url('admin/shifts/form/' . $s['id']) ?>" class="btn-icon" title="Edit"><?= erp_icon('edit', 14) ?></a>
                      <button
                        type="button"
                        class="btn-icon text-danger"
                        title="Hapus"
                        @click="$dispatch('erp-confirm', {
                          title: 'Hapus Shift',
                          message: 'Hapus shift <?= esc($s['name'], 'js') ?>?',
                          confirmLabel: 'Hapus',
                          tone: 'danger',
                          actionUrl: '<?= base_url('admin/shifts/delete/' . $s['id']) ?>'
                        })"><?= erp_icon('trash', 14) ?></button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title">Penugasan Shift Pegawai</h2></div>
      <?php if ($assignments === []): ?>
        <?= view('components/empty_state', ['emptyIcon' => 'users', 'emptyTitle' => 'Belum ada penugasan shift khusus', 'emptyDesc' => 'Pegawai menggunakan jam cabang default hingga ditetapkan shift khusus.']) ?>
      <?php else: ?>
        <div class="erp-table-wrap">
          <table class="erp-table">
            <thead><tr><th>Pegawai</th><th>Shift</th><th>Berlaku Mulai</th></tr></thead>
            <tbody>
              <?php foreach ($assignments as $as): ?>
                <tr>
                  <td><?= esc($as['nama_pegawai']) ?> <span class="code-id ms-1"><?= esc($as['nip']) ?></span></td>
                  <td><?= esc($as['shift_name']) ?> <span class="tnum" style="color: var(--erp-text-muted);">(<?= esc(substr((string) $as['start_time'], 0, 5)) ?>–<?= esc(substr((string) $as['end_time'], 0, 5)) ?>)</span></td>
                  <td class="tnum"><?= erp_date($as['effective_from']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title">Tetapkan Shift ke Pegawai</h2></div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('admin/shifts/assign') ?>">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label">Pegawai</label>
            <?= view('components/searchable_picker', [
                'name'              => 'id_pegawai',
                'items'             => erp_picker_pegawai($pegawaiList),
                'placeholder'       => '-- Pilih Pegawai --',
                'searchPlaceholder' => 'Cari nama atau NIP pegawai...',
                'modalTitle'        => 'Pilih Pegawai Shift',
                'required'          => true,
            ]) ?>
          </div>
          <div class="mb-3">
            <label class="form-label">Shift</label>
            <select name="shift_id" class="form-select" required>
              <option value="">-- Pilih Shift --</option>
              <?php foreach ($shifts as $s): ?>
                <option value="<?= (int) $s['id'] ?>"><?= esc($s['name']) ?> (<?= esc(substr((string) $s['start_time'], 0, 5)) ?>–<?= esc(substr((string) $s['end_time'], 0, 5)) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label">Efektif Dari</label>
              <input type="date" name="effective_from" class="form-control tnum" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-6">
              <label class="form-label">Sampai (Opsional)</label>
              <input type="date" name="effective_to" class="form-control tnum">
            </div>
          </div>
          <button type="submit" class="btn btn-primary w-100">Tetapkan Shift</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
