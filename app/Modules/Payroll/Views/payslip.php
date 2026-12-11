<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="d-flex justify-content-between align-items-center mb-3 erp-no-print">
  <a href="<?= esc($backUrl) ?>" class="btn btn-outline-secondary btn-sm"><?= erp_icon('arrow-left', 14) ?> Kembali</a>
  <button type="button" class="btn btn-primary btn-sm" onclick="window.print()"><?= erp_icon('printer', 14) ?> Cetak / Simpan PDF</button>
</div>

<div class="erp-panel" style="max-width: 780px; margin: 0 auto;">
  <div class="erp-panel__body p-4">
    <div class="d-flex justify-content-between align-items-start pb-3 mb-3 border-bottom" style="border-color: var(--erp-border) !important;">
      <div class="d-flex align-items-center gap-3">
        <?php $slipLogo = erp_logo_url($company['logo'] ?? null); ?>
        <?php if ($slipLogo): ?>
          <img src="<?= esc($slipLogo) ?>" alt="Logo" style="width: 44px; height: 44px; border-radius: var(--erp-r-sm); object-fit: contain; border: 1px solid var(--erp-border); background: #fff;">
        <?php endif; ?>
        <div>
          <div class="fw-semibold" style="font-size: 16px;"><?= esc($company['name']) ?></div>
          <div style="font-size: 12.5px; color: var(--erp-text-muted);"><?= esc($company['address'] ?? '') ?></div>
        </div>
      </div>
      <div class="text-end">
        <div class="text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: 0.05em; color: var(--erp-text-muted);">Slip Gaji Resmi</div>
        <div class="code-id fw-semibold"><?= esc($item['run_code']) ?></div>
        <div class="tnum" style="font-size: 12.5px; color: var(--erp-text-secondary);">Periode <?= str_pad((string) $item['period_month'], 2, '0', STR_PAD_LEFT) ?>/<?= (int) $item['period_year'] ?></div>
      </div>
    </div>

    <div class="row g-3 pb-3 mb-3 border-bottom" style="border-color: var(--erp-border) !important;">
      <div class="col-6">
        <div style="font-size: 12px; color: var(--erp-text-muted);">Nama Pegawai</div>
        <div class="fw-semibold"><?= esc($item['nama']) ?></div>
        <div class="code-id" style="color: var(--erp-text-secondary);"><?= esc($item['nip']) ?></div>
      </div>
      <div class="col-6 text-end">
        <div style="font-size: 12px; color: var(--erp-text-muted);">Jabatan / Cabang</div>
        <div class="fw-medium"><?= esc($item['jabatan']) ?></div>
        <div style="font-size: 12.5px; color: var(--erp-text-secondary);"><?= esc($item['nama_lokasi'] ?? '-') ?></div>
      </div>
    </div>

    <div class="row g-4 mb-3">
      <div class="col-md-6">
        <div class="text-uppercase fw-semibold mb-2" style="font-size: 11.5px; color: var(--erp-text-muted);">Pendapatan</div>
        <table class="erp-table">
          <tbody>
            <tr><td>Gaji Pokok</td><td class="text-end tnum"><?= esc(erp_rupiah($item['base_salary'])) ?></td></tr>
            <tr><td>Tunjangan Tetap</td><td class="text-end tnum"><?= esc(erp_rupiah($item['allowances'])) ?></td></tr>
            <tr><td>Lembur (<?= (int) $item['overtime_minutes'] ?> mnt)</td><td class="text-end tnum"><?= esc(erp_rupiah($item['overtime_pay'])) ?></td></tr>
            <tr><td>Reimbursement</td><td class="text-end tnum"><?= esc(erp_rupiah($item['reimbursement_pay'])) ?></td></tr>
          </tbody>
        </table>
      </div>
      <div class="col-md-6">
        <div class="text-uppercase fw-semibold mb-2" style="font-size: 11.5px; color: var(--erp-text-muted);">Potongan</div>
        <table class="erp-table">
          <tbody>
            <tr><td>Keterlambatan (<?= (int) $item['late_count'] ?> hari)</td><td class="text-end tnum"><?= esc(erp_rupiah($breakdown['late_deduction'] ?? 0)) ?></td></tr>
            <tr><td>Potongan Komponen</td><td class="text-end tnum"><?= esc(erp_rupiah(max(0, (float) $item['deductions'] - (float) ($breakdown['late_deduction'] ?? 0)))) ?></td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="p-3 rounded-1 d-flex justify-content-between align-items-center" style="background: var(--erp-surface-subtle); border: 1px solid var(--erp-border);">
      <div>
        <div style="font-size: 12px; color: var(--erp-text-muted);">Total Diterima (Take Home Pay)</div>
        <div style="font-size: 12px; color: var(--erp-text-secondary);">Kehadiran: <?= (int) $item['attendance_days'] ?> hari kerja</div>
      </div>
      <div class="tnum fw-semibold" style="font-size: 20px; color: var(--erp-primary);">
        <?= esc(erp_rupiah($item['net_pay'])) ?>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
