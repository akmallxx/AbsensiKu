<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="row g-3">
  <!-- Jabatan Panel -->
  <div class="col-lg-<?= $hasDept ? '6' : '12' ?>">
    <div class="erp-panel">
      <div class="erp-toolbar">
        <form method="get" action="<?= base_url('admin/jabatan') ?>" class="erp-toolbar__filters">
          <input type="text" name="q" value="<?= esc($q ?? '') ?>" class="form-control form-control-sm" style="width: 200px;" placeholder="Cari jabatan...">
          <button type="submit" class="btn btn-outline-secondary btn-sm">Filter</button>
          <?php if (! empty($q)): ?>
            <a href="<?= base_url('admin/jabatan') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
          <?php endif; ?>
        </form>
        <?php if (erp_can('org.manage')): ?>
          <a href="<?= base_url('admin/jabatan/form') ?>" class="btn btn-primary btn-sm">
            <?= erp_icon('plus', 14) ?> Tambah Jabatan
          </a>
        <?php endif; ?>
      </div>

      <?php if ($jabatan === []): ?>
        <?= view('components/empty_state', [
            'emptyIcon'        => 'briefcase',
            'emptyTitle'       => 'Belum ada jabatan',
            'emptyDesc'        => 'Tambahkan jabatan seperti Staff, HR Manager, atau Finance Officer.',
            'emptyActionUrl'   => erp_can('org.manage') ? base_url('admin/jabatan/form') : null,
            'emptyActionLabel' => erp_can('org.manage') ? 'Tambah Jabatan' : null,
        ]) ?>
      <?php else: ?>
        <div class="erp-table-wrap">
          <table class="erp-table">
            <thead>
              <tr>
                <th style="width: 60px;">ID</th>
                <th>Nama Jabatan</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($jabatan as $jab): ?>
                <tr>
                  <td class="code-id">#<?= (int) $jab['id'] ?></td>
                  <td class="fw-medium"><?= esc($jab['jabatan']) ?></td>
                  <td class="text-end">
                    <?php if (erp_can('org.manage')): ?>
                      <div class="d-inline-flex gap-1">
                        <a href="<?= base_url('admin/jabatan/form/' . $jab['id']) ?>" class="btn-icon" title="Edit"><?= erp_icon('edit', 14) ?></a>
                        <button
                          type="button"
                          class="btn-icon text-danger"
                          title="Hapus"
                          @click="$dispatch('erp-confirm', {
                            title: 'Hapus Jabatan',
                            message: 'Hapus jabatan <?= esc($jab['jabatan'], 'js') ?>?',
                            confirmLabel: 'Hapus',
                            tone: 'danger',
                            actionUrl: '<?= base_url('admin/jabatan/delete/' . $jab['id']) ?>'
                          })">
                          <?= erp_icon('trash', 14) ?>
                        </button>
                      </div>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($hasDept): ?>
  <!-- Departemen Panel -->
  <div class="col-lg-6">
    <div class="erp-panel">
      <div class="erp-panel__header">
        <h2 class="erp-panel__title">Departemen Perusahaan</h2>
        <?php if (erp_can('org.manage')): ?>
          <a href="<?= base_url('admin/departments/form') ?>" class="btn btn-primary btn-sm">
            <?= erp_icon('plus', 14) ?> Tambah Departemen
          </a>
        <?php endif; ?>
      </div>
      <?php if ($departments === []): ?>
        <?= view('components/empty_state', [
            'emptyIcon'        => 'layers',
            'emptyTitle'       => 'Belum ada departemen',
            'emptyDesc'        => 'Kelompokkan pegawai ke departemen seperti Engineering, HR, Finance, Operations.',
            'emptyActionUrl'   => erp_can('org.manage') ? base_url('admin/departments/form') : null,
            'emptyActionLabel' => erp_can('org.manage') ? 'Tambah Departemen' : null,
        ]) ?>
      <?php else: ?>
        <div class="erp-table-wrap">
          <table class="erp-table">
            <thead>
              <tr>
                <th>Kode</th>
                <th>Departemen</th>
                <th>Cabang / Kepala</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($departments as $d): ?>
                <tr>
                  <td class="code-id"><?= esc($d['code']) ?></td>
                  <td class="fw-medium"><?= esc($d['name']) ?></td>
                  <td style="font-size: 12.5px; color: var(--erp-text-muted);">
                    <?= esc($d['branch_name'] ?: 'Semua Cabang') ?>
                    <?php if (! empty($d['head_name'])): ?> · <?= esc($d['head_name']) ?><?php endif; ?>
                  </td>
                  <td class="text-end">
                    <?php if (erp_can('org.manage')): ?>
                      <div class="d-inline-flex gap-1">
                        <a href="<?= base_url('admin/departments/form/' . $d['id']) ?>" class="btn-icon" title="Edit"><?= erp_icon('edit', 14) ?></a>
                        <button
                          type="button"
                          class="btn-icon text-danger"
                          title="Hapus"
                          @click="$dispatch('erp-confirm', {
                            title: 'Hapus Departemen',
                            message: 'Hapus departemen <?= esc($d['name'], 'js') ?>?',
                            confirmLabel: 'Hapus',
                            tone: 'danger',
                            actionUrl: '<?= base_url('admin/departments/delete/' . $d['id']) ?>'
                          })">
                          <?= erp_icon('trash', 14) ?>
                        </button>
                      </div>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>
