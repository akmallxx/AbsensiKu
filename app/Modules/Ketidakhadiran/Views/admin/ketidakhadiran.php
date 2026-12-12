<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div x-data="{ tab: 'requests' }">
  <?php if ($hasLeaveTable): ?>
    <div class="erp-tabs">
      <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'requests' }" @click="tab = 'requests'">Daftar Pengajuan (<?= count($ketidakhadiran) ?>)</button>
      <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'balances' }" @click="tab = 'balances'">Saldo Cuti <?= (int) $tahun ?> (<?= count($leaveBalances) ?>)</button>
    </div>
  <?php endif; ?>

  <div x-show="tab === 'requests'" class="erp-panel">
    <div class="erp-toolbar">
      <form method="get" action="<?= base_url('admin/ketidakhadiran') ?>" class="erp-toolbar__filters">
        <select name="bulan" class="form-select form-select-sm" style="width: 140px;">
          <?php for ($i = 1; $i <= 12; $i++): ?>
            <option value="<?= $i ?>" <?= $i === (int) $bulan ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $i, 1)) ?></option>
          <?php endfor; ?>
        </select>
        <input type="number" name="tahun" class="form-control form-control-sm tnum" style="width: 95px;" value="<?= (int) $tahun ?>" min="2020" max="<?= date('Y') + 1 ?>">
        <select name="status" class="form-select form-select-sm" style="width: 140px;">
          <option value="">Semua Status</option>
          <option value="menunggu" <?= ($statusFilter ?? '') === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
          <option value="disetujui" <?= ($statusFilter ?? '') === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
          <option value="ditolak" <?= ($statusFilter ?? '') === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
        </select>
        <button type="submit" class="btn btn-outline-secondary btn-sm"><?= erp_icon('filter', 13) ?> Filter</button>
      </form>

      <div class="d-flex gap-2">
        <?php if ($hasLeaveTable): ?>
          <form method="post" action="<?= base_url('admin/leave/allocate') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="year" value="<?= (int) $tahun ?>">
            <button type="submit" class="btn btn-outline-secondary btn-sm">Alokasi Cuti <?= (int) $tahun ?></button>
          </form>
        <?php endif; ?>
        <a href="<?= base_url('admin/ketidakhadiran/form') ?>" class="btn btn-primary btn-sm">
          <?= erp_icon('plus', 14) ?> Tambah Pengajuan
        </a>
      </div>
    </div>

    <?php if ($ketidakhadiran === []): ?>
      <?= view('components/empty_state', [
          'emptyIcon'        => 'file-text',
          'emptyTitle'       => 'Tidak ada pengajuan ketidakhadiran',
          'emptyDesc'        => 'Belum ada permohonan izin, sakit, atau cuti pada periode yang dipilih.',
          'emptyActionUrl'   => base_url('admin/ketidakhadiran/form'),
          'emptyActionLabel' => 'Tambah Pengajuan',
      ]) ?>
    <?php else: ?>
      <div class="erp-table-wrap">
        <table class="erp-table">
          <thead>
            <tr>
              <th>Pegawai</th>
              <th>Jenis</th>
              <th>Periode</th>
              <th>Status</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($ketidakhadiran as $kh): ?>
              <tr>
                <td>
                  <a href="<?= base_url('admin/ketidakhadiran/detail/' . $kh['id']) ?>" class="erp-row-link"><?= esc($kh['nama_pegawai'] ?? '-') ?></a>
                  <div class="code-id" style="color: var(--erp-text-muted);"><?= esc($kh['nip'] ?? '-') ?></div>
                </td>
                <td><?= esc($kh['keterangan']) ?></td>
                <td class="tnum"><?= erp_date($kh['tanggal_awal']) ?> – <?= erp_date($kh['tanggal_akhir']) ?></td>
                <td><?= erp_status_tag($kh['status_pengajuan']) ?></td>
                <td class="text-end">
                  <div class="d-inline-flex align-items-center gap-1">
                    <?php if ($kh['status_pengajuan'] === 'menunggu' && erp_can('leave.approve')): ?>
                      <button
                        type="button"
                        class="btn btn-outline-secondary btn-sm"
                        style="color: var(--erp-success); border-color: var(--erp-success-border);"
                        @click="$dispatch('erp-confirm', {
                          title: 'Setujui Pengajuan',
                          message: 'Setujui pengajuan <?= esc($kh['keterangan'], 'js') ?> milik <?= esc($kh['nama_pegawai'] ?? '', 'js') ?>?',
                          confirmLabel: 'Setujui',
                          tone: 'primary',
                          actionUrl: '<?= base_url('admin/ketidakhadiran/statuses/' . $kh['id'] . '/disetujui') ?>'
                        })">Setujui</button>
                      <button
                        type="button"
                        class="btn btn-outline-danger btn-sm"
                        @click="$dispatch('erp-confirm', {
                          title: 'Tolak Pengajuan',
                          message: 'Tolak pengajuan <?= esc($kh['keterangan'], 'js') ?> milik <?= esc($kh['nama_pegawai'] ?? '', 'js') ?>?',
                          confirmLabel: 'Tolak',
                          tone: 'danger',
                          actionUrl: '<?= base_url('admin/ketidakhadiran/statuses/' . $kh['id'] . '/ditolak') ?>'
                        })">Tolak</button>
                    <?php endif; ?>
                    <a href="<?= base_url('admin/ketidakhadiran/detail/' . $kh['id']) ?>" class="btn btn-outline-secondary btn-sm">Detail</a>
                    <a href="<?= base_url('admin/ketidakhadiran/form/' . $kh['id']) ?>" class="btn-icon" title="Edit"><?= erp_icon('edit', 14) ?></a>
                    <button
                      type="button"
                      class="btn-icon text-danger"
                      title="Hapus"
                      @click="$dispatch('erp-confirm', {
                        title: 'Hapus Pengajuan',
                        message: 'Hapus data ketidakhadiran milik <?= esc($kh['nama_pegawai'] ?? '', 'js') ?>?',
                        confirmLabel: 'Hapus',
                        tone: 'danger',
                        actionUrl: '<?= base_url('admin/ketidakhadiran/delete/' . $kh['id']) ?>'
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

  <?php if ($hasLeaveTable): ?>
    <div x-show="tab === 'balances'" x-cloak class="erp-panel">
      <?php if ($leaveBalances === []): ?>
        <?= view('components/empty_state', [
            'emptyIcon'  => 'calendar',
            'emptyTitle' => 'Saldo cuti tahun ' . (int) $tahun . ' belum dialokasikan',
            'emptyDesc'  => 'Klik tombol "Alokasi Cuti ' . (int) $tahun . '" di atas untuk membuat kuota tahunan seluruh pegawai.',
        ]) ?>
      <?php else: ?>
        <div class="erp-table-wrap">
          <table class="erp-table">
            <thead>
              <tr>
                <th>Pegawai</th>
                <th>Jenis Cuti</th>
                <th class="text-end">Kuota</th>
                <th class="text-end">Terpakai</th>
                <th class="text-end">Sisa</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($leaveBalances as $lb): ?>
                <tr>
                  <td>
                    <div class="fw-medium"><?= esc($lb['nama_pegawai']) ?></div>
                    <div class="code-id" style="color: var(--erp-text-muted);"><?= esc($lb['nip']) ?></div>
                  </td>
                  <td><?= esc($lb['leave_name']) ?> <span class="code-id ms-1"><?= esc($lb['leave_code']) ?></span></td>
                  <td class="text-end tnum"><?= (int) $lb['allocated_days'] ?> hari</td>
                  <td class="text-end tnum"><?= (int) $lb['used_days'] ?> hari</td>
                  <td class="text-end tnum fw-semibold"><?= (int) ($lb['allocated_days'] - $lb['used_days']) ?> hari</td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>
