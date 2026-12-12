<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div class="erp-panel">
  <div class="erp-panel__header"><h2 class="erp-panel__title">Arsip Slip Gaji</h2></div>
  <?php if ($slips === []): ?>
    <?= view('components/empty_state', ['emptyIcon' => 'wallet', 'emptyTitle' => 'Belum ada slip gaji tersedia', 'emptyDesc' => 'Slip gaji akan muncul setelah Payroll Run bulanan dikunci atau dibayarkan.']) ?>
  <?php else: ?>
    <div class="erp-table-wrap">
      <table class="erp-table">
        <thead>
          <tr>
            <th>Kode Payroll</th>
            <th>Periode</th>
            <th class="text-end">Gaji Pokok</th>
            <th class="text-end">Lembur &amp; Tunjangan</th>
            <th class="text-end">Potongan</th>
            <th class="text-end">Take Home Pay</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($slips as $s): ?>
            <tr>
              <td class="code-id"><?= esc($s['run_code']) ?></td>
              <td class="tnum"><?= str_pad((string) $s['period_month'], 2, '0', STR_PAD_LEFT) ?>/<?= (int) $s['period_year'] ?></td>
              <td class="text-end tnum"><?= esc(erp_rupiah($s['base_salary'])) ?></td>
              <td class="text-end tnum"><?= esc(erp_rupiah((float) $s['allowances'] + (float) $s['overtime_pay'] + (float) $s['reimbursement_pay'])) ?></td>
              <td class="text-end tnum" style="color: var(--erp-danger);"><?= esc(erp_rupiah($s['deductions'])) ?></td>
              <td class="text-end tnum fw-semibold"><?= esc(erp_rupiah($s['net_pay'])) ?></td>
              <td><?= erp_status_tag($s['run_status']) ?></td>
              <td class="text-end"><a href="<?= base_url('my/payslips/' . $s['id']) ?>" class="btn btn-outline-secondary btn-sm">Lihat / Cetak</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>
