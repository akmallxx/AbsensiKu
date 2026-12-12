<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<?php
$pageActions = erp_can('hr.employee.manage')
    ? '<a href="' . base_url('admin/data_pegawai/form') . '" class="btn btn-primary btn-sm">' . erp_icon('plus', 14) . ' Tambah Pegawai</a>'
    : '';
?>

<div class="erp-panel">
  <div class="erp-toolbar">
    <form method="get" action="<?= base_url('admin/data_pegawai') ?>" class="erp-toolbar__filters">
      <input type="text" name="q" value="<?= esc($q ?? '') ?>" class="form-control form-control-sm" style="width: 220px;" placeholder="Cari nama, NIP, username...">

      <select name="branch" class="form-select form-select-sm" style="width: 180px;">
        <option value="">Semua Cabang</option>
        <?php foreach ($branches as $br): ?>
          <option value="<?= (int) $br['id'] ?>" <?= (int) ($branchFilter ?? 0) === (int) $br['id'] ? 'selected' : '' ?>>
            <?= esc($br['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <select name="jabatan" class="form-select form-select-sm" style="width: 170px;">
        <option value="">Semua Jabatan</option>
        <?php foreach ($jabatanList as $jb): ?>
          <option value="<?= esc($jb['jabatan']) ?>" <?= ($jabatanFilter ?? '') === $jb['jabatan'] ? 'selected' : '' ?>>
            <?= esc($jb['jabatan']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <button type="submit" class="btn btn-outline-secondary btn-sm"><?= erp_icon('filter', 13) ?> Filter</button>
      <?php if (! empty($q) || ! empty($branchFilter) || ! empty($jabatanFilter)): ?>
        <a href="<?= base_url('admin/data_pegawai') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
      <?php endif; ?>
    </form>

    <?php if (erp_can('hr.employee.manage')): ?>
      <a href="<?= base_url('admin/data_pegawai/form') ?>" class="btn btn-primary btn-sm">
        <?= erp_icon('plus', 14) ?> Tambah Pegawai
      </a>
    <?php endif; ?>
  </div>

  <?php if ($pegawai === []): ?>
    <?= view('components/empty_state', [
        'emptyIcon'        => 'users',
        'emptyTitle'       => 'Tidak ada pegawai ditemukan',
        'emptyDesc'        => 'Coba ubah filter pencarian atau tambahkan pegawai baru.',
        'emptyActionUrl'   => erp_can('hr.employee.manage') ? base_url('admin/data_pegawai/form') : null,
        'emptyActionLabel' => erp_can('hr.employee.manage') ? 'Tambah Pegawai' : null,
    ]) ?>
  <?php else: ?>
    <div class="erp-table-wrap">
      <table class="erp-table">
        <thead>
          <tr>
            <th>NIP</th>
            <th>Nama Pegawai</th>
            <th>Jabatan</th>
            <th>Cabang</th>
            <th>Role</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pegawai as $peg): ?>
            <tr>
              <td class="code-id"><?= esc($peg['nip']) ?></td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <img src="<?= base_url(! empty($peg['foto']) ? 'profile/' . $peg['foto'] : 'profile/nopp.png') ?>" alt="" style="width: 28px; height: 28px; border-radius: 50%; object-fit: cover; border: 1px solid var(--erp-border);">
                  <div>
                    <a href="<?= base_url('admin/data_pegawai/detail/' . $peg['id']) ?>" class="erp-row-link"><?= esc($peg['nama']) ?></a>
                    <div style="font-size: 12px; color: var(--erp-text-muted);"><?= esc($peg['username'] ?? '-') ?></div>
                  </div>
                </div>
              </td>
              <td><?= esc($peg['jabatan']) ?></td>
              <td><?= esc($peg['nama_lokasi'] ?? '-') ?></td>
              <td style="font-size: 12.5px; color: var(--erp-text-secondary);"><?= esc($peg['role'] ?? '-') ?></td>
              <td><?= erp_status_tag($peg['status'] ?? 'Aktif') ?></td>
              <td class="text-end">
                <div class="d-inline-flex align-items-center gap-1">
                  <a href="<?= base_url('admin/data_pegawai/detail/' . $peg['id']) ?>" class="btn btn-outline-secondary btn-sm">Detail</a>
                  <?php if (erp_can('hr.employee.manage')): ?>
                    <a href="<?= base_url('admin/data_pegawai/form/' . $peg['id']) ?>" class="btn-icon" title="Edit"><?= erp_icon('edit', 14) ?></a>
                    <button
                      type="button"
                      class="btn-icon text-danger"
                      title="Hapus"
                      @click="$dispatch('erp-confirm', {
                        title: 'Hapus Data Pegawai',
                        message: 'Yakin ingin menghapus pegawai <?= esc($peg['nama'], 'js') ?> (<?= esc($peg['nip'], 'js') ?>)? Akun login terkait juga akan dihapus.',
                        confirmLabel: 'Hapus Pegawai',
                        tone: 'danger',
                        actionUrl: '<?= base_url('admin/data_pegawai/delete/' . $peg['id']) ?>'
                      })">
                      <?= erp_icon('trash', 14) ?>
                    </button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="px-3 py-2 border-top d-flex align-items-center justify-content-between" style="border-color: var(--erp-border) !important;">
      <div style="font-size: 12px; color: var(--erp-text-muted);">Menampilkan <?= count($pegawai) ?> data</div>
      <div><?= $pager->links('pegawai', 'default_full') ?></div>
    </div>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>
