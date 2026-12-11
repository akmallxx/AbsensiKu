<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="erp-panel">
  <div class="erp-toolbar">
    <form method="get" action="<?= base_url('admin/rekap_harian') ?>" class="erp-toolbar__filters">
      <input type="date" name="tanggal" class="form-control form-control-sm tnum" value="<?= esc($tanggal) ?>">
      <input type="text" name="q" value="<?= esc($q ?? '') ?>" class="form-control form-control-sm" style="width: 190px;" placeholder="Cari nama / NIP...">
      <select name="branch" class="form-select form-select-sm" style="width: 170px;">
        <option value="">Semua Cabang</option>
        <?php foreach ($branches as $br): ?>
          <option value="<?= (int) $br['id'] ?>" <?= (int) ($branch ?? 0) === (int) $br['id'] ? 'selected' : '' ?>><?= esc($br['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-outline-secondary btn-sm"><?= erp_icon('filter', 13) ?> Tampilkan</button>
    </form>

    <a href="<?= base_url('admin/rekap_harian/form') ?>" class="btn btn-primary btn-sm">
      <?= erp_icon('plus', 14) ?> Tambah Presensi
    </a>
  </div>

  <?php if ($rekap_harian === []): ?>
    <?= view('components/empty_state', [
        'emptyIcon'        => 'clock',
        'emptyTitle'       => 'Belum ada presensi pada ' . erp_date($tanggal),
        'emptyDesc'        => 'Tidak ada data check-in pegawai untuk tanggal dan filter yang dipilih.',
        'emptyActionUrl'   => base_url('admin/rekap_harian/form'),
        'emptyActionLabel' => 'Input Manual',
    ]) ?>
  <?php else: ?>
    <div class="erp-table-wrap">
      <table class="erp-table">
        <thead>
          <tr>
            <th>Pegawai</th>
            <th>Cabang</th>
            <th>Masuk</th>
            <th>Keluar</th>
            <th>Durasi</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rekap_harian as $rh): ?>
            <tr>
              <td>
                <a href="<?= base_url('admin/rekap_harian/detail/' . $rh['id']) ?>" class="erp-row-link"><?= esc($rh['nama'] ?? '-') ?></a>
                <div class="code-id" style="color: var(--erp-text-muted);"><?= esc($rh['nip'] ?? '-') ?></div>
              </td>
              <td><?= esc($rh['nama_lokasi'] ?? '-') ?></td>
              <td class="tnum"><?= esc(substr((string) $rh['jam_masuk'], 0, 5)) ?></td>
              <td class="tnum"><?= (! empty($rh['jam_keluar']) && $rh['jam_keluar'] !== '00:00:00') ? esc(substr((string) $rh['jam_keluar'], 0, 5)) : '—' ?></td>
              <td class="tnum"><?= esc($rh['durasi']) ?></td>
              <td><?= erp_status_tag($rh['keterlambatan']) ?></td>
              <td class="text-end">
                <div class="d-inline-flex align-items-center gap-1">
                  <a href="<?= base_url('admin/rekap_harian/detail/' . $rh['id']) ?>" class="btn btn-outline-secondary btn-sm">Detail</a>
                  <a href="<?= base_url('admin/rekap_harian/form/' . $rh['id']) ?>" class="btn-icon" title="Edit"><?= erp_icon('edit', 14) ?></a>
                  <button
                    type="button"
                    class="btn-icon text-danger"
                    title="Hapus"
                    @click="$dispatch('erp-confirm', {
                      title: 'Hapus Catatan Presensi',
                      message: 'Hapus data presensi milik <?= esc($rh['nama'] ?? '', 'js') ?> pada <?= esc($rh['tanggal_masuk'], 'js') ?>?',
                      confirmLabel: 'Hapus',
                      tone: 'danger',
                      actionUrl: '<?= base_url('admin/rekap_harian/delete/' . $rh['id']) ?>'
                    })">
                    <?= erp_icon('trash', 14) ?>
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="px-3 py-2 border-top d-flex justify-content-end" style="border-color: var(--erp-border) !important;">
      <?= $pager->links('rekap', 'default_full') ?>
    </div>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>
