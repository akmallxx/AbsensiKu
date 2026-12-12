<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<?php $isDraft = ($run['status'] ?? '') === 'draft'; ?>

<div class="erp-metric-strip">
  <div class="erp-metric-cell">
    <div class="erp-metric-label">Status Run</div>
    <div class="mt-1"><?= erp_status_tag($run['status']) ?></div>
    <div class="erp-metric-meta">
      Periode <?= str_pad((string) $run['period_month'], 2, '0', STR_PAD_LEFT) ?>/<?= (int) $run['period_year'] ?>
      · Telat: <?= esc(erp_rupiah($run['late_penalty_per_day'] ?? 25000)) ?>/hr
      · Alpha: <?php
        $rm = (string) ($run['alpha_mode'] ?? 'prorate');
        echo $rm === 'fixed' ? esc(erp_rupiah($run['alpha_penalty_per_day'] ?? 0)) . '/hr' : ($rm === 'none' ? 'Catat saja' : 'Pro-rata Gapok');
      ?>
    </div>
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
  <div class="erp-toolbar flex-wrap gap-2">
    <div class="d-flex flex-wrap align-items-center gap-2">
      <a href="<?= base_url('admin/payroll?tab=runs') ?>" class="btn btn-outline-secondary btn-sm"><?= erp_icon('arrow-left', 14) ?> Kembali</a>
      <a href="<?= base_url('admin/payroll/export/' . $run['id']) ?>" class="btn btn-outline-secondary btn-sm"><?= erp_icon('download', 14) ?> Export CSV Transfer</a>
      <?php if ($isDraft && erp_can('payroll.manage')): ?>
        <form method="post" action="<?= base_url('admin/payroll/run/recalculate/' . $run['id']) ?>" class="d-inline-flex flex-wrap align-items-center gap-1" onsubmit="return confirm('Hitung ulang draft mengikuti gaji, absensi, Alpha, lembur, dan reimbursement terbaru? Penyesuaian manual per pegawai tetap dipertahankan.')">
          <?= csrf_field() ?>
          <select name="alpha_mode" class="form-select form-select-sm" style="width: 145px;" title="Mode potongan Alpha">
            <option value="prorate" <?= ($run['alpha_mode'] ?? 'prorate') === 'prorate' ? 'selected' : '' ?>>Alpha: Pro-rata</option>
            <option value="fixed" <?= ($run['alpha_mode'] ?? 'prorate') === 'fixed' ? 'selected' : '' ?>>Alpha: Tetap/Hr</option>
            <option value="none" <?= ($run['alpha_mode'] ?? 'prorate') === 'none' ? 'selected' : '' ?>>Alpha: Rp0</option>
          </select>
          <input type="number" name="alpha_penalty_per_day" class="form-control form-control-sm tnum" style="width: 105px;" min="0" step="1000" value="<?= (int) ($run['alpha_penalty_per_day'] ?? 0) ?>" title="Tarif Alpha Tetap (Rp/hari)">
          <input type="number" name="late_penalty_per_day" class="form-control form-control-sm tnum" style="width: 105px;" min="0" step="1000" value="<?= (int) ($run['late_penalty_per_day'] ?? 25000) ?>" title="Tarif denda keterlambatan per hari">
          <button type="submit" class="btn btn-outline-primary btn-sm">Hitung Ulang Draft</button>
        </form>
      <?php endif; ?>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <?php if ($isDraft && erp_can('payroll.manage')): ?>
        <form method="post" action="<?= base_url('admin/payroll/run/delete/' . $run['id']) ?>" class="d-inline" onsubmit="return confirm('Hapus permanen draft payroll <?= esc($run['run_code'], 'js') ?>?')">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-outline-danger btn-sm"><?= erp_icon('trash', 14) ?> Hapus Draft</button>
        </form>
      <?php endif; ?>
      <?php if ($isDraft && erp_can('payroll.approve')): ?>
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

  <?php if ($isDraft): ?>
    <div class="px-3 py-2 border-bottom" style="background: #f8fafc; border-color: var(--erp-border) !important; font-size: 12.5px; color: var(--erp-text-secondary);">
      Status masih <strong>Draft</strong>: klik tombol <strong>Sesuaikan</strong> pada baris pegawai untuk menambah bonus, potongan/kasbon, atau koreksi hari terlambat, lalu kunci payroll bila sudah final.
    </div>
  <?php endif; ?>

  <div class="erp-table-wrap">
    <table class="erp-table">
      <thead>
        <tr>
          <th>Pegawai</th>
          <th class="text-end">Hadir / Telat / Alpha</th>
          <th class="text-end">Gaji Pokok</th>
          <th class="text-end">Tunjangan</th>
          <th class="text-end">Lembur + Reimburse</th>
          <th class="text-end">Penyesuaian</th>
          <th class="text-end">Potongan (incl. Alpha)</th>
          <th class="text-end">Take Home</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $it): ?>
          <?php
            $adjEarn   = (float) ($it['adjustment_earning'] ?? 0);
            $adjDed    = (float) ($it['adjustment_deduction'] ?? 0);
            $alphaDays = (int) ($it['alpha_days'] ?? 0);
            $alphaDed  = (float) ($it['alpha_deduction'] ?? 0);
          ?>
          <tr>
            <td>
              <div class="fw-medium"><?= esc($it['nama']) ?></div>
              <div class="code-id" style="color: var(--erp-text-muted);"><?= esc($it['nip']) ?> · <?= esc($it['jabatan']) ?></div>
              <?php if (! empty($it['adjustment_notes'])): ?>
                <div style="font-size: 11.5px; color: var(--erp-primary);">Catatan: <?= esc($it['adjustment_notes']) ?></div>
              <?php endif; ?>
            </td>
            <td class="text-end tnum">
              <?= (int) $it['attendance_days'] ?>h / <?= (int) $it['late_count'] ?>t /
              <span style="color: <?= $alphaDays > 0 ? 'var(--erp-danger)' : 'inherit' ?>; font-weight: <?= $alphaDays > 0 ? '600' : '400' ?>;"><?= $alphaDays ?>a</span>
            </td>
            <td class="text-end tnum"><?= esc(erp_rupiah($it['base_salary'])) ?></td>
            <td class="text-end tnum"><?= esc(erp_rupiah($it['allowances'])) ?></td>
            <td class="text-end tnum"><?= esc(erp_rupiah((float) $it['overtime_pay'] + (float) $it['reimbursement_pay'])) ?></td>
            <td class="text-end tnum" style="font-size: 12.5px;">
              <?php if ($adjEarn > 0 || $adjDed > 0): ?>
                <?php if ($adjEarn > 0): ?><div style="color: var(--erp-success, #16a34a);">+<?= esc(erp_rupiah($adjEarn)) ?></div><?php endif; ?>
                <?php if ($adjDed > 0): ?><div style="color: var(--erp-danger);">-<?= esc(erp_rupiah($adjDed)) ?></div><?php endif; ?>
              <?php else: ?>
                <span style="color: var(--erp-text-muted);">-</span>
              <?php endif; ?>
            </td>
            <td class="text-end tnum" style="color: var(--erp-danger);">
              <?= esc(erp_rupiah($it['deductions'])) ?>
              <?php if ($alphaDed > 0): ?>
                <div style="font-size: 11px;">(Alpha: <?= esc(erp_rupiah($alphaDed)) ?>)</div>
              <?php endif; ?>
            </td>
            <td class="text-end tnum fw-semibold"><?= esc(erp_rupiah($it['net_pay'])) ?></td>
            <td class="text-end">
              <div class="d-inline-flex gap-1">
                <?php if ($isDraft && erp_can('payroll.manage')): ?>
                  <button
                    type="button"
                    class="btn btn-outline-primary btn-sm btn-edit-run-item"
                    data-item-id="<?= (int) $it['id'] ?>"
                    data-emp-name="<?= esc($it['nama']) ?>"
                    data-late-count="<?= (int) $it['late_count'] ?>"
                    data-alpha-days="<?= $alphaDays ?>"
                    data-adj-earn="<?= (int) $adjEarn ?>"
                    data-adj-ded="<?= (int) $adjDed ?>"
                    data-adj-notes="<?= esc((string) ($it['adjustment_notes'] ?? '')) ?>"
                  >Sesuaikan</button>
                <?php endif; ?>
                <a href="<?= base_url('admin/payroll/payslip/' . $it['id']) ?>" class="btn btn-outline-secondary btn-sm">Slip</a>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($isDraft && erp_can('payroll.manage')): ?>
<div class="modal fade" id="editRunItemModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post" id="edit-run-item-form" action="">
        <?= csrf_field() ?>
        <div class="modal-header">
          <h5 class="modal-title" id="editRunItemTitle">Sesuaikan Gaji</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label">Koreksi Hari Terlambat</label>
              <input type="number" name="late_count" id="modal-late-count" class="form-control tnum" min="0" required>
            </div>
            <div class="col-6">
              <label class="form-label">Koreksi Hari Alpha</label>
              <input type="number" name="alpha_days" id="modal-alpha-days" class="form-control tnum" min="0" required>
            </div>
          </div>
          <div class="form-text mb-2" style="font-size: 11.5px;">Tarif telat run ini: <?= esc(erp_rupiah($run['late_penalty_per_day'] ?? 25000)) ?>/hari. Mode Alpha: <?= esc($run['alpha_mode'] ?? 'prorate') ?>.</div>
          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label">Bonus / Tambahan Lain (+ Rp)</label>
              <input type="number" name="adjustment_earning" id="modal-adj-earn" class="form-control tnum" min="0" step="1000" value="0">
            </div>
            <div class="col-6">
              <label class="form-label">Potongan / Kasbon (- Rp)</label>
              <input type="number" name="adjustment_deduction" id="modal-adj-ded" class="form-control tnum" min="0" step="1000" value="0">
            </div>
          </div>
          <div class="mb-2">
            <label class="form-label">Keterangan Penyesuaian</label>
            <input type="text" name="adjustment_notes" id="modal-adj-notes" class="form-control" placeholder="Misal: Bonus project / Koreksi izin terlambat / Cicilan kasbon">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm">Simpan Penyesuaian</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  document.querySelectorAll('.btn-edit-run-item').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.itemId;
      document.getElementById('edit-run-item-form').action = '<?= base_url('admin/payroll/run/item/save/') ?>' + id;
      document.getElementById('editRunItemTitle').textContent = 'Sesuaikan Gaji — ' + (btn.dataset.empName || '');
      document.getElementById('modal-late-count').value = btn.dataset.lateCount || '0';
      document.getElementById('modal-alpha-days').value = btn.dataset.alphaDays || '0';
      document.getElementById('modal-adj-earn').value = btn.dataset.adjEarn || '0';
      document.getElementById('modal-adj-ded').value = btn.dataset.adjDed || '0';
      document.getElementById('modal-adj-notes').value = btn.dataset.adjNotes || '';
      const modal = new bootstrap.Modal(document.getElementById('editRunItemModal'));
      modal.show();
    });
  });
</script>
<?php endif; ?>

<?= $this->endSection() ?>
