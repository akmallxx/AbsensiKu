<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div x-data="{ tab: 'overtime' }">
  <div class="erp-tabs">
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'overtime' }" @click="tab = 'overtime'">Pengajuan Lembur (<?= count($overtimes) ?>)</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'correction' }" @click="tab = 'correction'">Koreksi Presensi (<?= count($corrections) ?>)</button>
  </div>

  <div x-show="tab === 'overtime'" class="row g-3">
    <div class="col-lg-8">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Daftar Lembur Pegawai</h2></div>
        <?php if ($overtimes === []): ?>
          <?= view('components/empty_state', ['emptyIcon' => 'clock', 'emptyTitle' => 'Belum ada catatan lembur', 'emptyDesc' => 'Lembur yang disetujui otomatis dihitung pada Payroll Run bulanan.']) ?>
        <?php else: ?>
          <div class="erp-table-wrap">
            <table class="erp-table">
              <thead><tr><th>Pegawai</th><th>Tanggal</th><th>Jam</th><th class="text-end">Durasi</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
              <tbody>
                <?php foreach ($overtimes as $ov): ?>
                  <tr>
                    <td>
                      <div class="fw-medium"><?= esc($ov['nama_pegawai']) ?></div>
                      <div style="font-size: 12px; color: var(--erp-text-muted);"><?= esc($ov['reason']) ?></div>
                    </td>
                    <td class="tnum"><?= erp_date($ov['work_date']) ?></td>
                    <td class="tnum"><?= esc(substr((string) $ov['start_time'], 0, 5)) ?>–<?= esc(substr((string) $ov['end_time'], 0, 5)) ?></td>
                    <td class="text-end tnum"><?= (int) $ov['minutes'] ?> mnt</td>
                    <td><?= erp_status_tag($ov['status']) ?></td>
                    <td class="text-end">
                      <?php if ($ov['status'] === 'pending'): ?>
                        <div class="d-inline-flex gap-1">
                          <button type="button" class="btn btn-outline-secondary btn-sm" style="color: var(--erp-success); border-color: var(--erp-success-border);" @click="$dispatch('erp-confirm', { title: 'Setujui Lembur', message: 'Setujui lembur <?= esc($ov['nama_pegawai'], 'js') ?>?', confirmLabel: 'Setujui', tone: 'primary', actionUrl: '<?= base_url('admin/overtimes/status/' . $ov['id'] . '/approved') ?>' })">Setujui</button>
                          <button type="button" class="btn btn-outline-danger btn-sm" @click="$dispatch('erp-confirm', { title: 'Tolak Lembur', message: 'Tolak lembur <?= esc($ov['nama_pegawai'], 'js') ?>?', confirmLabel: 'Tolak', tone: 'danger', actionUrl: '<?= base_url('admin/overtimes/status/' . $ov['id'] . '/rejected') ?>' })">Tolak</button>
                        </div>
                      <?php else: ?>
                        <span style="font-size: 12px; color: var(--erp-text-muted);">Selesai</span>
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

    <div class="col-lg-4">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Catat Lembur Baru</h2></div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/overtimes/save') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Pegawai</label>
              <?= view('components/searchable_picker', [
                  'name'              => 'id_pegawai',
                  'items'             => erp_picker_pegawai($pegawaiList),
                  'placeholder'       => '-- Pilih Pegawai --',
                  'searchPlaceholder' => 'Cari nama atau NIP pegawai...',
                  'modalTitle'        => 'Pilih Pegawai',
                  'required'          => true,
              ]) ?>
            </div>
            <div class="mb-3">
              <label class="form-label">Tanggal</label>
              <input type="date" name="work_date" class="form-control tnum" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <label class="form-label">Mulai</label>
                <input type="time" name="start_time" class="form-control tnum" value="17:30" required>
              </div>
              <div class="col-6">
                <label class="form-label">Selesai</label>
                <input type="time" name="end_time" class="form-control tnum" value="20:00" required>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Keperluan / Pekerjaan</label>
              <input type="text" name="reason" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Simpan Pengajuan</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div x-show="tab === 'correction'" x-cloak class="row g-3">
    <div class="col-lg-8">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Daftar Koreksi Presensi</h2></div>
        <?php if ($corrections === []): ?>
          <?= view('components/empty_state', ['emptyIcon' => 'edit', 'emptyTitle' => 'Belum ada permintaan koreksi', 'emptyDesc' => 'Koreksi yang disetujui akan langsung memperbarui data presensi harian.']) ?>
        <?php else: ?>
          <div class="erp-table-wrap">
            <table class="erp-table">
              <thead><tr><th>Pegawai</th><th>Tanggal</th><th>Jam Diajukan</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
              <tbody>
                <?php
                  $corrTypeLabels = [
                      'missed_in'       => 'Lupa Check-in',
                      'missed_out'      => 'Lupa Check-out',
                      'missed_both'     => 'Lupa Masuk & Keluar',
                      'time_adjustment' => 'Koreksi Jam / Teknis',
                  ];
                ?>
                <?php foreach ($corrections as $c): ?>
                  <tr>
                    <td>
                      <div class="fw-medium"><?= esc($c['nama_pegawai']) ?></div>
                      <div style="font-size: 12px; color: var(--erp-text-muted);">
                        <?php if (! empty($c['correction_type'])): ?>
                          <span class="fw-medium"><?= esc($corrTypeLabels[$c['correction_type']] ?? $c['correction_type']) ?>:</span>
                        <?php endif; ?>
                        <?= esc($c['reason']) ?>
                        <?php if (! empty($c['evidence_file'])): ?>
                          · <a href="<?= base_url('uploads/corrections/' . basename((string) $c['evidence_file'])) ?>" target="_blank">Lihat Bukti</a>
                        <?php endif; ?>
                      </div>
                    </td>
                    <td class="tnum"><?= erp_date($c['work_date']) ?></td>
                    <td class="tnum"><?= esc(substr((string) $c['requested_in'], 0, 5)) ?> – <?= esc(substr((string) ($c['requested_out'] ?: '--:--'), 0, 5)) ?></td>
                    <td><?= erp_status_tag($c['status']) ?></td>
                    <td class="text-end">
                      <?php if ($c['status'] === 'pending'): ?>
                        <div class="d-inline-flex gap-1">
                          <button type="button" class="btn btn-outline-secondary btn-sm" style="color: var(--erp-success); border-color: var(--erp-success-border);" @click="$dispatch('erp-confirm', { title: 'Setujui Koreksi', message: 'Setujui koreksi presensi <?= esc($c['nama_pegawai'], 'js') ?>?', confirmLabel: 'Setujui', tone: 'primary', actionUrl: '<?= base_url('admin/corrections/status/' . $c['id'] . '/approved') ?>' })">Setujui</button>
                          <button type="button" class="btn btn-outline-danger btn-sm" @click="$dispatch('erp-confirm', { title: 'Tolak Koreksi', message: 'Tolak koreksi presensi <?= esc($c['nama_pegawai'], 'js') ?>?', confirmLabel: 'Tolak', tone: 'danger', actionUrl: '<?= base_url('admin/corrections/status/' . $c['id'] . '/rejected') ?>' })">Tolak</button>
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

    <div class="col-lg-4">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Ajukan Koreksi Presensi</h2></div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/corrections/save') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Pegawai</label>
              <?= view('components/searchable_picker', [
                  'name'              => 'id_pegawai',
                  'items'             => erp_picker_pegawai($pegawaiList),
                  'placeholder'       => '-- Pilih Pegawai --',
                  'searchPlaceholder' => 'Cari nama atau NIP pegawai...',
                  'modalTitle'        => 'Pilih Pegawai',
                  'required'          => true,
              ]) ?>
            </div>
            <div class="mb-3">
              <label class="form-label">Tanggal</label>
              <input type="date" name="work_date" class="form-control tnum" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <label class="form-label">Jam Masuk</label>
                <input type="time" name="requested_in" class="form-control tnum" value="09:00" required>
              </div>
              <div class="col-6">
                <label class="form-label">Jam Keluar</label>
                <input type="time" name="requested_out" class="form-control tnum" value="17:00">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Alasan</label>
              <input type="text" name="reason" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Simpan Koreksi</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
