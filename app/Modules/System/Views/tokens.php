<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<?php if (! empty($createdToken)): ?>
  <div class="erp-panel mb-3" style="border-color: var(--erp-success-border); background: var(--erp-success-bg);">
    <div class="erp-panel__body">
      <div class="fw-semibold mb-1" style="color: var(--erp-success); font-size: 13.5px;">Token Baru Berhasil Dibuat (Salin Sekarang)</div>
      <div class="code-id p-2 bg-white border rounded-1 user-select-all" style="border-color: var(--erp-border) !important;"><?= esc($createdToken) ?></div>
    </div>
  </div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="erp-panel mb-3">
      <div class="erp-panel__header"><h2 class="erp-panel__title">Daftar Bearer Token</h2></div>
      <?php if ($tokens === []): ?>
        <?= view('components/empty_state', ['emptyIcon' => 'key', 'emptyTitle' => 'Belum ada Bearer token', 'emptyDesc' => 'Buat token integrasi di samping untuk mengakses endpoint REST API.']) ?>
      <?php else: ?>
        <div class="erp-table-wrap">
          <table class="erp-table">
            <thead><tr><th>Nama</th><th>Prefix</th><th>Pembuat</th><th>Terakhir Dipakai</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
              <?php foreach ($tokens as $tk): ?>
                <?php $revoked = ! empty($tk['revoked_at']); ?>
                <tr>
                  <td class="fw-medium"><?= esc($tk['name']) ?></td>
                  <td class="code-id"><?= esc($tk['token_prefix']) ?>...</td>
                  <td class="code-id"><?= esc($tk['username'] ?? '-') ?></td>
                  <td class="tnum"><?= erp_date($tk['last_used_at'], true) ?></td>
                  <td><?= erp_status_tag($revoked ? 'ditolak' : 'aktif', $revoked ? 'Dicabut' : 'Aktif') ?></td>
                  <td class="text-end">
                    <?php if (! $revoked): ?>
                      <button type="button" class="btn btn-outline-danger btn-sm" @click="$dispatch('erp-confirm', { title: 'Cabut API Token', message: 'Cabut akses untuk token <?= esc($tk['name'], 'js') ?>?', confirmLabel: 'Cabut Token', tone: 'danger', actionUrl: '<?= base_url('admin/api/tokens/revoke/' . $tk['id']) ?>' })">Cabut</button>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title">Endpoint REST API</h2></div>
      <div class="erp-table-wrap">
        <table class="erp-table">
          <thead><tr><th>Endpoint</th><th>Deskripsi</th><th>Dokumentasi</th></tr></thead>
          <tbody>
            <tr><td class="code-id">GET /api/v2/summary</td><td>Ringkasan metrik ERP perusahaan</td><td><span style="font-size: 12px; color: var(--erp-text-muted);">Header: Authorization: Bearer &lt;token&gt;</span></td></tr>
            <tr><td class="code-id">GET/POST /api/pegawai</td><td>Direktori pegawai</td><td><a href="<?= base_url('admin/api/pegawai') ?>" class="btn btn-outline-secondary btn-sm">Docs</a></td></tr>
            <tr><td class="code-id">GET/POST /api/rekap_presensi</td><td>Data presensi harian</td><td><a href="<?= base_url('admin/api/rekap_presensi') ?>" class="btn btn-outline-secondary btn-sm">Docs</a></td></tr>
            <tr><td class="code-id">GET/POST /api/ketidakhadiran</td><td>Pengajuan cuti &amp; izin</td><td><a href="<?= base_url('admin/api/ketidakhadiran') ?>" class="btn btn-outline-secondary btn-sm">Docs</a></td></tr>
            <tr><td class="code-id">GET/POST /api/jabatan</td><td>Master jabatan</td><td><a href="<?= base_url('admin/api/jabatan') ?>" class="btn btn-outline-secondary btn-sm">Docs</a></td></tr>
            <tr><td class="code-id">GET/POST /api/lokasi_presensi</td><td>Master cabang &amp; lokasi</td><td><a href="<?= base_url('admin/api/lokasi_presensi') ?>" class="btn btn-outline-secondary btn-sm">Docs</a></td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title">Buat Bearer Token Baru</h2></div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('admin/api/tokens/create') ?>">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label">Nama Integrasi</label>
            <input type="text" name="name" class="form-control" placeholder="Mobile App / BI Sync" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Masa Berlaku (Hari)</label>
            <input type="number" name="expires_days" class="form-control tnum" value="90" min="1" max="365">
          </div>
          <button type="submit" class="btn btn-primary w-100">Generate Token</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
