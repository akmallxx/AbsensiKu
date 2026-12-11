<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<!-- Unified Horizontal Metric Strip (Flat, no pastel icon blobs) -->
<div class="erp-metric-strip">
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Pegawai Aktif</div>
    <div class="erp-metric-value"><?= (int) $total_pegawai ?></div>
    <div class="erp-metric-meta">
      <a href="<?= base_url('admin/data_pegawai') ?>" class="text-decoration-none" style="color: var(--erp-primary);">Kelola direktori &rarr;</a>
    </div>
  </div>
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Hadir / Belum Absen Hari Ini</div>
    <div class="erp-metric-value"><?= (int) $total_presensi ?> <span style="font-size: 13px; font-weight: 500; color: var(--erp-text-muted);">/ <?= (int) $total_pegawai ?></span></div>
    <div class="erp-metric-meta">
      <a href="<?= base_url('admin/rekap_harian') ?>" class="text-decoration-none" style="color: <?= ((int) ($alpha_hari_ini ?? 0) + (int) ($belum_masuk_hari_ini ?? 0)) > 0 ? 'var(--erp-warning)' : 'var(--erp-text-muted)' ?>;">
        <?= (int) ($izin_hari_ini ?? 0) ?> izin · <?= (int) ($alpha_hari_ini ?? 0) + (int) ($belum_masuk_hari_ini ?? 0) ?> belum masuk/alpha
      </a>
    </div>
  </div>
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Terlambat / Alpha Bulan Ini</div>
    <div class="erp-metric-value">
      <?= (int) $total_alpha ?>x
      <?php if ((int) ($alpha_bulan_ini ?? 0) > 0): ?>
        <span style="font-size: 13px; font-weight: 600; color: var(--erp-danger);"> · <?= (int) $alpha_bulan_ini ?> Alpha</span>
      <?php endif; ?>
    </div>
    <div class="erp-metric-meta">
      <a href="<?= base_url('admin/rekap_bulanan') ?>" class="text-decoration-none" style="color: var(--erp-text-secondary);">Lihat rekap bulanan</a>
    </div>
  </div>
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Persetujuan Izin / Cuti</div>
    <div class="erp-metric-value"><?= (int) $ketidakhadiran ?></div>
    <div class="erp-metric-meta">
      <a href="<?= base_url('admin/ketidakhadiran') ?>" class="text-decoration-none" style="color: <?= $ketidakhadiran > 0 ? 'var(--erp-warning)' : 'var(--erp-text-muted)' ?>;">
        <?= $ketidakhadiran > 0 ? 'Perlu tinjauan' : 'Semua selesai' ?>
      </a>
    </div>
  </div>
</div>

<?php if ($erpSummary['pending_reimburse'] > 0 || $erpSummary['unpaid_invoices'] > 0 || $erpSummary['pending_po'] > 0 || $erpSummary['total_assets'] > 0): ?>
<div class="erp-metric-strip mb-4">
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Reimbursement Menunggu</div>
    <div class="erp-metric-value"><?= (int) $erpSummary['pending_reimburse'] ?></div>
    <div class="erp-metric-meta"><a href="<?= base_url('admin/reimbursements') ?>" class="text-decoration-none" style="color: var(--erp-text-secondary);">Tinjau klaim</a></div>
  </div>
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Piutang Invoice Aktif</div>
    <div class="erp-metric-value" style="font-size: 18px;"><?= esc(erp_rupiah($erpSummary['unpaid_invoices'])) ?></div>
    <div class="erp-metric-meta"><a href="<?= base_url('admin/finance/invoices') ?>" class="text-decoration-none" style="color: var(--erp-text-secondary);">Lihat piutang</a></div>
  </div>
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Purchase Request Menunggu</div>
    <div class="erp-metric-value"><?= (int) $erpSummary['pending_po'] ?></div>
    <div class="erp-metric-meta"><a href="<?= base_url('admin/procurement') ?>" class="text-decoration-none" style="color: var(--erp-text-secondary);">Procurement</a></div>
  </div>
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Total Aset Terdaftar</div>
    <div class="erp-metric-value"><?= (int) $erpSummary['total_assets'] ?></div>
    <div class="erp-metric-meta"><a href="<?= base_url('admin/assets') ?>" class="text-decoration-none" style="color: var(--erp-text-secondary);">Inventaris</a></div>
  </div>
</div>
<?php endif; ?>

<div class="row g-3">
  <!-- Presensi Hari Ini -->
  <div class="col-lg-7">
    <div class="erp-panel h-100">
      <div class="erp-panel__header">
        <h2 class="erp-panel__title">Presensi Hari Ini</h2>
        <a href="<?= base_url('admin/rekap_harian') ?>" class="btn btn-outline-secondary btn-sm">Lihat Semua</a>
      </div>
      <?php if ($recentPresensi === []): ?>
        <?= view('components/empty_state', [
            'emptyIcon'  => 'clock',
            'emptyTitle' => 'Belum ada presensi hari ini',
            'emptyDesc'  => 'Catatan check-in pegawai pada ' . erp_date($today) . ' akan muncul di sini.',
        ]) ?>
      <?php else: ?>
        <div class="erp-table-wrap">
          <table class="erp-table">
            <thead>
              <tr>
                <th>Pegawai</th>
                <th>Cabang / Lokasi</th>
                <th>Masuk</th>
                <th>Keluar</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentPresensi as $row): ?>
                <?php
                  $batas = $row['batas_masuk'] ?? '09:00:00';
                  $isLate = ! empty($row['jam_masuk']) && $row['jam_masuk'] > $batas;
                ?>
                <tr>
                  <td>
                    <div class="fw-medium"><?= esc($row['nama_pegawai'] ?? '-') ?></div>
                    <div class="code-id" style="color: var(--erp-text-muted);"><?= esc($row['nip'] ?? '-') ?></div>
                  </td>
                  <td><?= esc($row['nama_lokasi'] ?? '-') ?></td>
                  <td class="tnum"><?= esc(substr((string) ($row['jam_masuk'] ?? '--:--'), 0, 5)) ?></td>
                  <td class="tnum"><?= ! empty($row['jam_keluar']) && $row['jam_keluar'] !== '00:00:00' ? esc(substr((string) $row['jam_keluar'], 0, 5)) : '—' ?></td>
                  <td><?= erp_status_tag($isLate ? 'terlambat' : 'tepat waktu') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Antrean Persetujuan Cuti / Izin -->
  <div class="col-lg-5">
    <div class="erp-panel h-100">
      <div class="erp-panel__header">
        <h2 class="erp-panel__title">Antrean Persetujuan Izin</h2>
        <a href="<?= base_url('admin/ketidakhadiran') ?>" class="btn btn-outline-secondary btn-sm">Semua Pengajuan</a>
      </div>
      <?php if ($pendingIzinList === []): ?>
        <?= view('components/empty_state', [
            'emptyIcon'  => 'check-circle',
            'emptyTitle' => 'Tidak ada antrean menunggu',
            'emptyDesc'  => 'Seluruh pengajuan cuti dan izin pegawai telah diproses.',
        ]) ?>
      <?php else: ?>
        <div class="erp-table-wrap">
          <table class="erp-table">
            <thead>
              <tr>
                <th>Pegawai</th>
                <th>Periode</th>
                <th class="text-end">Tindakan</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($pendingIzinList as $kh): ?>
                <tr>
                  <td>
                    <a href="<?= base_url('admin/ketidakhadiran/detail/' . $kh['id']) ?>" class="erp-row-link"><?= esc($kh['nama_pegawai'] ?? '-') ?></a>
                    <div style="font-size: 12px; color: var(--erp-text-muted);"><?= esc($kh['keterangan']) ?></div>
                  </td>
                  <td class="tnum" style="font-size: 12.5px;">
                    <?= erp_date($kh['tanggal_awal']) ?>
                    <?php if ($kh['tanggal_akhir'] !== $kh['tanggal_awal']): ?>
                      <div style="color: var(--erp-text-muted);">s/d <?= erp_date($kh['tanggal_akhir']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <button
                        type="button"
                        class="btn btn-outline-secondary btn-sm"
                        style="color: var(--erp-success); border-color: var(--erp-success-border);"
                        @click="$dispatch('erp-confirm', {
                          title: 'Setujui Pengajuan',
                          message: 'Setujui pengajuan <?= esc($kh['keterangan'], 'js') ?> untuk <?= esc($kh['nama_pegawai'] ?? '', 'js') ?>?',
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
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
