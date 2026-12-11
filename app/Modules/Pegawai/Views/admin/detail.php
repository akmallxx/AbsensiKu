<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div x-data="{ tab: 'profil' }">
  <div class="erp-panel mb-3">
    <div class="erp-panel__body d-flex flex-wrap align-items-center justify-content-between gap-3">
      <div class="d-flex align-items-center gap-3">
        <img
          src="<?= base_url(! empty($pegawai['foto']) ? 'profile/' . $pegawai['foto'] : 'profile/nopp.png') ?>"
          alt="<?= esc($pegawai['nama']) ?>"
          style="width: 56px; height: 56px; border-radius: var(--erp-r-md); object-fit: cover; border: 1px solid var(--erp-border);">
        <div>
          <div class="d-flex align-items-center gap-2">
            <h2 class="h6 fw-semibold mb-0"><?= esc($pegawai['nama']) ?></h2>
            <?= erp_status_tag($pegawai['status'] ?? 'Aktif') ?>
          </div>
          <div class="mt-1" style="font-size: 13px; color: var(--erp-text-muted);">
            <span class="code-id"><?= esc($pegawai['nip']) ?></span> · <?= esc($pegawai['jabatan']) ?>
            <?php if (! empty($extra['department'])): ?>
              · <?= esc($extra['department']['name']) ?>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="d-flex gap-2">
        <a href="<?= base_url('admin/data_pegawai') ?>" class="btn btn-outline-secondary btn-sm"><?= erp_icon('arrow-left', 14) ?> Kembali</a>
        <?php if (erp_can('hr.employee.manage')): ?>
          <a href="<?= base_url('admin/data_pegawai/form/' . $pegawai['id']) ?>" class="btn btn-primary btn-sm"><?= erp_icon('edit', 14) ?> Edit Pegawai</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="erp-tabs">
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'profil' }" @click="tab = 'profil'">Profil &amp; Akun</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'cuti' }" @click="tab = 'cuti'">Saldo Cuti (<?= count($extra['leaveBalance']) ?>)</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'gaji' }" @click="tab = 'gaji'">Komponen Gaji (<?= count($extra['salaryItems']) ?>)</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'aset' }" @click="tab = 'aset'">Aset Dipinjam (<?= count($extra['assets']) ?>)</button>
  </div>

  <div x-show="tab === 'profil'" class="erp-panel">
    <div class="erp-panel__body">
      <dl class="erp-dl">
        <dt>NIP</dt><dd class="code-id"><?= esc($pegawai['nip']) ?></dd>
        <dt>Nama Lengkap</dt><dd><?= esc($pegawai['nama']) ?></dd>
        <dt>Username</dt><dd class="code-id"><?= esc($pegawai['username'] ?? '—') ?></dd>
        <dt>Email</dt><dd><?= esc($pegawai['email'] ?? '—') ?></dd>
        <dt>Jenis Kelamin</dt><dd><?= esc($pegawai['jenis_kelamin']) ?></dd>
        <dt>No. Handphone</dt><dd class="tnum"><?= esc($pegawai['no_handphone']) ?></dd>
        <dt>Alamat</dt><dd><?= esc($pegawai['alamat']) ?></dd>
        <dt>Jabatan</dt><dd><?= esc($pegawai['jabatan']) ?></dd>
        <dt>Status Kepegawaian</dt><dd><?= esc($pegawai['employment_status'] ?? 'PKWTT') ?></dd>
        <dt>Tanggal Bergabung</dt><dd><?= erp_date($pegawai['join_date'] ?? null) ?></dd>
        <dt>Cabang / Lokasi</dt>
        <dd>
          <?php if ($lokasi_presensi): ?>
            <?= esc($lokasi_presensi['nama_lokasi']) ?>
            <span class="tnum" style="color: var(--erp-text-muted);">
              (<?= esc(substr((string) $lokasi_presensi['jam_masuk'], 0, 5)) ?> – <?= esc(substr((string) $lokasi_presensi['jam_pulang'], 0, 5)) ?> <?= esc($lokasi_presensi['zona_waktu']) ?>)
            </span>
          <?php else: ?>
            —
          <?php endif; ?>
        </dd>
        <dt>Role Akses</dt><dd><?= esc($pegawai['role'] ?? '—') ?></dd>
      </dl>
    </div>
  </div>

  <div x-show="tab === 'cuti'" x-cloak class="erp-panel">
    <?php if ($extra['leaveBalance'] === []): ?>
      <?= view('components/empty_state', ['emptyIcon' => 'calendar', 'emptyTitle' => 'Belum ada alokasi saldo cuti', 'emptyDesc' => 'Alokasikan kuota cuti tahunan di modul Cuti & Saldo.']) ?>
    <?php else: ?>
      <div class="erp-table-wrap">
        <table class="erp-table">
          <thead><tr><th>Jenis Cuti</th><th class="text-end">Kuota</th><th class="text-end">Terpakai</th><th class="text-end">Sisa</th></tr></thead>
          <tbody>
            <?php foreach ($extra['leaveBalance'] as $lb): ?>
              <tr>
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

  <div x-show="tab === 'gaji'" x-cloak class="erp-panel">
    <?php if ($extra['salaryItems'] === []): ?>
      <?= view('components/empty_state', ['emptyIcon' => 'wallet', 'emptyTitle' => 'Komponen gaji belum diatur', 'emptyDesc' => 'Atur struktur gaji pegawai melalui modul Payroll.']) ?>
    <?php else: ?>
      <div class="erp-table-wrap">
        <table class="erp-table">
          <thead><tr><th>Komponen</th><th>Tipe</th><th class="text-end">Nominal</th></tr></thead>
          <tbody>
            <?php foreach ($extra['salaryItems'] as $si): ?>
              <tr>
                <td><?= esc($si['component_name']) ?></td>
                <td><?= erp_status_tag($si['component_type'] === 'earning' ? 'disetujui' : 'ditolak', $si['component_type'] === 'earning' ? 'Pendapatan' : 'Potongan') ?></td>
                <td class="text-end tnum"><?= esc(erp_rupiah($si['amount'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div x-show="tab === 'aset'" x-cloak class="erp-panel">
    <?php if ($extra['assets'] === []): ?>
      <?= view('components/empty_state', ['emptyIcon' => 'box', 'emptyTitle' => 'Tidak ada aset yang dipegang', 'emptyDesc' => 'Belum ada inventaris kantor yang diserahkan ke pegawai ini.']) ?>
    <?php else: ?>
      <div class="erp-table-wrap">
        <table class="erp-table">
          <thead><tr><th>Kode Aset</th><th>Nama Aset</th><th>Kategori</th><th>Tanggal Serah</th></tr></thead>
          <tbody>
            <?php foreach ($extra['assets'] as $ast): ?>
              <tr>
                <td class="code-id"><?= esc($ast['asset_code']) ?></td>
                <td><?= esc($ast['asset_name']) ?></td>
                <td><?= esc($ast['category']) ?></td>
                <td class="tnum"><?= erp_date($ast['assigned_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?= $this->endSection() ?>
