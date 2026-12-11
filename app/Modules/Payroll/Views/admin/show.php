<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="erp-metric-strip">
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Status Run</div>
    <div class="mt-1"><?= erp_status_tag($run['status']) ?></div>
    <div class="erp-metric-meta">Periode <?= str_pad((string) $run['period_month'], 2, '0', STR_PAD_LEFT) ?>/<?= (int) $run['period_year'] ?></div>
  </div>
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Total Bruto</div>
    <div class="erp-metric-value" style="font-size: 18px;"><?= esc(erp_rupiah($run['total_gross'])) ?></div>
  </div>
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Total Potongan</div>
    <div class="erp-metric-value" style="font-size: 18px;"><?= esc(erp_rupiah($run['total_deduction'])) ?></div>
  </div>
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Total Take Home Pay</div>
    <div class="erp-metric-value" style="font-size: 18px; color: var(--erp-primary);"><?= esc(erp_rupiah($run['total_net'])) ?></div>
  </div>
</div>

<div class="erp-panel">
  <div class="erp-toolbar">
    <div class="d-flex align-items-center gap-2">
      <a href="<?= base_url('admin/payroll') ?>" class="btn btn-outline-secondary btn-sm"><?= erp_icon('arrow-left', 14) ?> Kembali</a>
      <a href="<?= base_url('admin/payroll/export/' . $run['id']) ?>" class="btn btn-outline-secondary btn-sm"><?= erp_icon('download', 14) ?> Export CSV Transfer</a>
    </div>
    <div class="d-flex gap-2">
      <?php if ($run['status'] === 'draft' && erp_can('payroll.approve')): ?>
        <button
          type="button"
          class="btn btn-outline-secondary btn-sm"
          @click="$dispatch('erp-confirm', {
            title: 'Kunci Payroll Run',
            message: 'Kunci nominal payroll <?= esc($run['run_code'], 'js') ?> agar slip gaji dapat dilihat pegawai?',
            confirmLabel: 'Kunci Payroll',
            tone: 'primary',
            actionUrl: '<?= base_url('admin/payroll/status/' . $run['id'] . '/locked') ?>'
          })"><?= erp_icon('lock', 14) ?> Kunci Payroll</button>
      <?php endif; ?>
      <?php if (in_array($run['status'], ['draft', 'locked'], true) && erp_can('payroll.approve')): ?>
        <button
          type="button"
          class="btn btn-primary btn-sm"
          @click="$dispatch('erp-confirm', {
            title: 'Tandai Sudah Dibayar',
            message: 'Tandai <?= esc($run['run_code'], 'js') ?> sudah dibayarkan dan catat jurnal beban gaji?',
            confirmLabel: 'Tandai Dibayar',
            tone: 'primary',
            actionUrl: '<?= base_url('admin/payroll/status/' . $run['id'] . '/paid') ?>'
          })"><?= erp_icon('check', 14) ?> Tandai Dibayar</button>
      <?php endif; ?>
    </div>
  </div>

  <div class="erp-table-wrap">
    <table class="erp-table">
      <thead>
        <tr>
          <th>Pegawai</th>
          <th class="text-end">Hadir / Telat</th>
          <th class="text-end">Gaji Pokok</th>
          <th class="text-end">Tunjangan</th>
          <th class="text-end">Lembur</th>
          <th class="text-end">Reimburse</th>
          <th class="text-end">Potongan</th>
          <th class="text-end">Take Home</th>
          <th class="text-end">Slip</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td>
              <div class="fw-medium"><?= esc($it['nama']) ?></div>
              <div class="code-id" style="color: var(--erp-text-muted);"><?= esc($it['nip']) ?> · <?= esc($it['jabatan']) ?></div>
            </td>
            <td class="text-end tnum"><?= (int) $it['attendance_days'] ?>h / <?= (int) $it['late_count'] ?>t</td>
            <td class="text-end tnum"><?= esc(erp_rupiah($it['base_salary'])) ?></td>
            <td class="text-end tnum"><?= esc(erp_rupiah($it['allowances'])) ?></td>
            <td class="text-end tnum"><?= esc(erp_rupiah($it['overtime_pay'])) ?></td>
            <td class="text-end tnum"><?= esc(erp_rupiah($it['reimbursement_pay'])) ?></td>
            <td class="text-end tnum" style="color: var(--erp-danger);"><?= esc(erp_rupiah($it['deductions'])) ?></td>
            <td class="text-end tnum fw-semibold"><?= esc(erp_rupiah($it['net_pay'])) ?></td>
            <td class="text-end">
              <a href="<?= base_url('admin/payroll/payslip/' . $it['id']) ?>" class="btn btn-outline-secondary btn-sm">Slip</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?= $this->endSection() ?>
