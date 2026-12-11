<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<?php $companyLogo = erp_logo_url($company['logo'] ?? null); ?>

<!-- Company Profile Panel (Single Company, Multi-Branch Architecture) -->
<div class="erp-panel mb-3">
  <div class="erp-panel__header">
    <div>
      <h2 class="erp-panel__title">Profil Perusahaan</h2>
      <div style="font-size: 12px; color: var(--erp-text-muted);">Identitas entitas tunggal untuk kop slip gaji, invoice, dan purchase order.</div>
    </div>
    <?php if ($hasOrgTables): ?>
      <a href="<?= base_url('admin/organization/company') ?>" class="btn btn-outline-secondary btn-sm"><?= erp_icon('edit', 14) ?> Edit Profil Perusahaan</a>
    <?php endif; ?>
  </div>
  <div class="erp-panel__body">
    <div class="row g-3 align-items-center">
      <div class="col-md-4 d-flex align-items-center gap-3">
        <div class="d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden" style="width: 44px; height: 44px; border: 1px solid var(--erp-border); border-radius: var(--erp-r-sm); background: var(--erp-surface-subtle);">
          <?php if ($companyLogo): ?>
            <img src="<?= esc($companyLogo) ?>" alt="<?= esc($company['name']) ?>" style="width: 100%; height: 100%; object-fit: contain; padding: 3px; background: #fff;">
          <?php else: ?>
            <span class="fw-semibold" style="font-size: 13px; color: var(--erp-text-muted);"><?= esc(strtoupper(substr($company['name'] ?? 'AK', 0, 2))) ?></span>
          <?php endif; ?>
        </div>
        <div>
          <div class="fw-semibold"><?= esc($company['name'] ?? '-') ?></div>
          <div style="font-size: 12.5px; color: var(--erp-text-secondary);"><?= esc($company['legal_name'] ?? '') ?></div>
        </div>
      </div>
      <div class="col-md-4">
        <div style="font-size: 12px; color: var(--erp-text-muted);">NPWP / Kontak</div>
        <div class="code-id"><?= esc($company['tax_id'] ?? '-') ?></div>
        <div style="font-size: 12.5px; color: var(--erp-text-secondary);"><?= esc($company['email'] ?? '-') ?> · <?= esc($company['phone'] ?? '-') ?></div>
      </div>
      <div class="col-md-4">
        <div style="font-size: 12px; color: var(--erp-text-muted);">Alamat Kantor Pusat</div>
        <div style="font-size: 13px;"><?= esc($company['address'] ?? '-') ?></div>
      </div>
    </div>
  </div>
</div>

<!-- Cabang / Lokasi Presensi -->
<div class="erp-panel">
  <div class="erp-toolbar">
    <div>
      <span class="fw-semibold" style="font-size: 14px;">Daftar Cabang &amp; Lokasi Presensi</span>
      <span class="ms-2 erp-tag erp-tag--neutral"><?= count($lokasi_presensi) ?> cabang</span>
    </div>
    <a href="<?= base_url('admin/lokasi_presensi/form') ?>" class="btn btn-primary btn-sm">
      <?= erp_icon('plus', 14) ?> Tambah Cabang
    </a>
  </div>

  <?php if ($lokasi_presensi === []): ?>
    <?= view('components/empty_state', [
        'emptyIcon'        => 'map-pin',
        'emptyTitle'       => 'Belum ada cabang / lokasi presensi',
        'emptyDesc'        => 'Tambahkan lokasi kantor pusat atau cabang beserta logo dan radius geofence.',
        'emptyActionUrl'   => base_url('admin/lokasi_presensi/form'),
        'emptyActionLabel' => 'Tambah Cabang',
    ]) ?>
  <?php else: ?>
    <div class="erp-table-wrap">
      <table class="erp-table">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Cabang / Lokasi</th>
            <th>Tipe</th>
            <th>Jam Operasional</th>
            <th class="text-end">Radius</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($lokasi_presensi as $lk): ?>
            <?php $brLogo = erp_logo_url($lk['logo'] ?? null); ?>
            <tr>
              <td class="code-id">BR-<?= str_pad((string) $lk['id'], 2, '0', STR_PAD_LEFT) ?></td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden" style="width: 30px; height: 30px; border: 1px solid var(--erp-border); border-radius: var(--erp-r-xs); background: var(--erp-surface-subtle);">
                    <?php if ($brLogo): ?>
                      <img src="<?= esc($brLogo) ?>" alt="<?= esc($lk['nama_lokasi']) ?>" style="width: 100%; height: 100%; object-fit: contain; padding: 2px; background: #fff;">
                    <?php else: ?>
                      <span style="font-size: 10.5px; font-weight: 600; color: var(--erp-text-muted);"><?= esc(strtoupper(substr($lk['nama_lokasi'], 0, 2))) ?></span>
                    <?php endif; ?>
                  </div>
                  <div>
                    <a href="<?= base_url('admin/lokasi_presensi/detail/' . $lk['id']) ?>" class="erp-row-link"><?= esc($lk['nama_lokasi']) ?></a>
                    <div style="font-size: 12px; color: var(--erp-text-muted);"><?= esc($lk['alamat_lokasi']) ?></div>
                  </div>
                </div>
              </td>
              <td><?= erp_status_tag('info', $lk['tipe_lokasi']) ?></td>
              <td class="tnum"><?= esc(substr((string) $lk['jam_masuk'], 0, 5)) ?> – <?= esc(substr((string) $lk['jam_pulang'], 0, 5)) ?> <?= esc($lk['zona_waktu']) ?></td>
              <td class="text-end tnum"><?= (int) $lk['radius'] ?> m</td>
              <td class="text-end">
                <div class="d-inline-flex align-items-center gap-1">
                  <a href="<?= base_url('admin/lokasi_presensi/detail/' . $lk['id']) ?>" class="btn btn-outline-secondary btn-sm">Detail</a>
                  <a href="<?= base_url('admin/lokasi_presensi/form/' . $lk['id']) ?>" class="btn-icon" title="Edit"><?= erp_icon('edit', 14) ?></a>
                  <button
                    type="button"
                    class="btn-icon text-danger"
                    title="Hapus"
                    @click="$dispatch('erp-confirm', {
                      title: 'Hapus Cabang / Lokasi',
                      message: 'Hapus cabang <?= esc($lk['nama_lokasi'], 'js') ?>?',
                      confirmLabel: 'Hapus',
                      tone: 'danger',
                      actionUrl: '<?= base_url('admin/lokasi_presensi/delete/' . $lk['id']) ?>'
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
  <?php endif; ?>
</div>

<!-- Kalender Hari Libur & Cuti Bersama -->
<div class="row g-3 mt-1 align-items-start">
  <div class="col-lg-8">
    <div class="erp-panel">
      <div class="erp-panel__header">
        <h2 class="erp-panel__title">Kalender Hari Libur &amp; Tanggal Merah (<?= count($holidays ?? []) ?>)</h2>
        <span style="font-size: 12px; color: var(--erp-text-muted);">Tanggal libur di bawah tidak akan dihitung Alpha maupun hari kerja Payroll</span>
      </div>
      <?php if (empty($holidays)): ?>
        <?= view('components/empty_state', [
            'emptyIcon'  => 'calendar',
            'emptyTitle' => 'Belum ada hari libur terdaftar',
            'emptyDesc'  => 'Tambahkan tanggal merah nasional atau libur khusus cabang melalui form di kanan.',
        ]) ?>
      <?php else: ?>
        <div class="erp-table-wrap">
          <table class="erp-table">
            <thead><tr><th>Tanggal</th><th>Nama Libur</th><th>Berlaku Untuk</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
              <?php foreach ($holidays as $h): ?>
                <tr>
                  <td class="tnum fw-medium"><?= erp_date($h['holiday_date']) ?></td>
                  <td><?= esc($h['name']) ?></td>
                  <td><?= esc($h['branch_name'] ?: 'Semua Cabang (Nasional)') ?></td>
                  <td class="text-end">
                    <form method="post" action="<?= base_url('admin/lokasi_presensi/holidays/delete/' . $h['id']) ?>" class="d-inline" onsubmit="return confirm('Hapus hari libur ini?')">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn-icon text-danger" title="Hapus Libur"><?= erp_icon('trash', 14) ?></button>
                    </form>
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
      <div class="erp-panel__header"><h2 class="erp-panel__title">Tambah Hari Libur</h2></div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('admin/lokasi_presensi/holidays/save') ?>">
          <?= csrf_field() ?>
          <div class="mb-2">
            <label class="form-label">Tanggal Libur <span class="text-danger">*</span></label>
            <input type="date" name="holiday_date" class="form-control tnum" required>
          </div>
          <div class="mb-2">
            <label class="form-label">Keterangan / Nama Libur <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" placeholder="Misal: Hari Natal / Cuti Bersama" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Lingkup Cabang</label>
            <select name="branch_id" class="form-select">
              <option value="">Semua Cabang (Nasional)</option>
              <?php foreach ($lokasi_presensi as $lk): ?>
                <option value="<?= (int) $lk['id'] ?>"><?= esc($lk['nama_lokasi']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn btn-primary w-100"><?= erp_icon('plus', 14) ?> Tambah Hari Libur</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
