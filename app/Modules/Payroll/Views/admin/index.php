<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<?php
$empSalMap = [];
foreach ($pegawaiSalaries as $ps) {
    $pid = (int) $ps['id'];
    $map = [];
    foreach ($salByEmp[$pid] ?? [] as $row) {
        $map[(int) $row['component_id']] = (float) $row['amount'];
    }
    $empSalMap[$pid] = [
        'id'                => $pid,
        'nama'              => (string) $ps['nama'],
        'nip'               => (string) $ps['nip'],
        'jabatan'           => (string) $ps['jabatan'],
        'bank_name'         => (string) ($ps['bank_name'] ?? ''),
        'bank_account_no'   => (string) ($ps['bank_account_no'] ?? ''),
        'bank_account_name' => (string) ($ps['bank_account_name'] ?? ''),
        'amounts'           => $map,
    ];
}
$selectedEmpId = (int) ($editEmp['id'] ?? ($pegawaiSalaries[0]['id'] ?? 0));
$selectedEmp   = $empSalMap[$selectedEmpId] ?? null;
?>

<div x-data="{ tab: '<?= esc($activeTab, 'js') ?>' }">
  <div class="erp-tabs">
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'runs' }" @click="tab = 'runs'">Payroll Runs (<?= count($runs) ?>)</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'salaries' }" @click="tab = 'salaries'">Struktur Gaji Pegawai</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'components' }" @click="tab = 'components'">Komponen &amp; Tarif Denda (<?= count($components) ?>)</button>
  </div>

  <!-- Tab 1: Payroll Runs -->
  <div x-show="tab === 'runs'" class="row g-3">
    <div class="col-lg-8">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Riwayat Payroll Bulanan</h2></div>
        <?php if ($runs === []): ?>
          <?= view('components/empty_state', ['emptyIcon' => 'wallet', 'emptyTitle' => 'Belum ada Payroll Run', 'emptyDesc' => 'Buat draft payroll bulanan melalui panel di sebelah kanan.']) ?>
        <?php else: ?>
          <div class="erp-table-wrap">
            <table class="erp-table">
              <thead>
                <tr>
                  <th>Kode Run</th>
                  <th>Periode</th>
                  <th>Cabang</th>
                  <th class="text-end">Total Net</th>
                  <th>Status</th>
                  <th class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($runs as $r): ?>
                  <tr>
                    <td class="code-id"><a href="<?= base_url('admin/payroll/show/' . $r['id']) ?>" class="erp-row-link"><?= esc($r['run_code']) ?></a></td>
                    <td class="tnum"><?= str_pad((string) $r['period_month'], 2, '0', STR_PAD_LEFT) ?>/<?= (int) $r['period_year'] ?></td>
                    <td><?= esc($r['branch_name'] ?: 'Semua Cabang') ?></td>
                    <td class="text-end tnum fw-semibold"><?= esc(erp_rupiah($r['total_net'])) ?></td>
                    <td><?= erp_status_tag($r['status']) ?></td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-1">
                        <a href="<?= base_url('admin/payroll/show/' . $r['id']) ?>" class="btn btn-outline-secondary btn-sm">
                          <?= $r['status'] === 'draft' ? 'Buka &amp; Edit' : 'Buka' ?>
                        </a>
                        <?php if ($r['status'] === 'draft' && erp_can('payroll.manage')): ?>
                          <form method="post" action="<?= base_url('admin/payroll/run/delete/' . $r['id']) ?>" class="d-inline" onsubmit="return confirm('Hapus draft payroll ini? Reimbursement yang terkait akan dikembalikan ke antrean.')">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn-icon text-danger" title="Hapus Draft"><?= erp_icon('trash', 14) ?></button>
                          </form>
                        <?php endif; ?>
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

    <div class="col-lg-4">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Generate Payroll Run</h2></div>
        <div class="erp-panel__body">
          <div class="p-2 mb-3 rounded-1" style="background: var(--erp-surface-subtle); border: 1px solid var(--erp-border); font-size: 12px; color: var(--erp-text-secondary);">
            Rumus: <strong>Gaji Pokok + Tunjangan + Lembur + Reimburse &minus; Potongan &minus; Denda Telat &minus; Potongan Alpha</strong>. Setelah draf dibuat, semua penyesuaian tetap bisa diedit sebelum dikunci.
          </div>
          <form method="post" action="<?= base_url('admin/payroll/generate') ?>">
            <?= csrf_field() ?>
            <div class="row g-2 mb-2">
              <div class="col-7">
                <label class="form-label">Bulan</label>
                <select name="period_month" class="form-select">
                  <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $m === (int) date('m') ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                  <?php endfor; ?>
                </select>
              </div>
              <div class="col-5">
                <label class="form-label">Tahun</label>
                <input type="number" name="period_year" class="form-control tnum" value="<?= date('Y') ?>" min="2020" max="<?= date('Y') + 1 ?>">
              </div>
            </div>
            <div class="mb-2">
              <label class="form-label">Cabang</label>
              <select name="branch_id" class="form-select">
                <option value="">Semua Cabang</option>
                <?php foreach ($branches as $br): ?>
                  <option value="<?= (int) $br['id'] ?>"><?= esc($br['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6">
                <label class="form-label">Mode Potongan Alpha</label>
                <select name="alpha_mode" class="form-select form-select-sm">
                  <option value="prorate" <?= ($alphaMode ?? 'prorate') === 'prorate' ? 'selected' : '' ?>>Pro-rata Gaji Pokok</option>
                  <option value="fixed" <?= ($alphaMode ?? 'prorate') === 'fixed' ? 'selected' : '' ?>>Nominal Tetap / Hr</option>
                  <option value="none" <?= ($alphaMode ?? 'prorate') === 'none' ? 'selected' : '' ?>>Catat Saja (Rp0)</option>
                </select>
              </div>
              <div class="col-6">
                <label class="form-label">Tarif Alpha Tetap (Rp)</label>
                <input type="number" name="alpha_penalty_per_day" class="form-control form-control-sm tnum" min="0" step="1000" value="<?= (int) ($alphaPenaltyRate ?? 0) ?>">
              </div>
            </div>
            <div class="mb-2">
              <label class="form-label">Denda Telat / Hari (Rp)</label>
              <input type="number" name="late_penalty_per_day" class="form-control tnum" min="0" step="1000" value="<?= (int) $latePenaltyRate ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Catatan</label>
              <input type="text" name="notes" class="form-control" placeholder="Payroll Reguler">
            </div>
            <button type="submit" class="btn btn-primary w-100"><?= erp_icon('plus', 14) ?> Hitung &amp; Buat Draft</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Tab 2: Struktur Gaji Pegawai -->
  <div x-show="tab === 'salaries'" x-cloak class="row g-3 align-items-start">
    <div class="col-lg-7">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Gaji &amp; Tunjangan per Pegawai</h2></div>
        <div class="erp-table-wrap">
          <table class="erp-table">
            <thead>
              <tr>
                <th>Pegawai</th>
                <th>Komponen Aktif</th>
                <th class="text-end">Estimasi Net Dasar</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($pegawaiSalaries as $emp): ?>
                <?php
                  $pid   = (int) $emp['id'];
                  $items = $salByEmp[$pid] ?? [];
                  $net   = 0;
                  foreach ($items as $it) {
                      $net += ($it['type'] === 'earning' ? 1 : -1) * (float) $it['amount'];
                  }
                ?>
                <tr class="<?= $selectedEmpId === $pid ? 'table-active' : '' ?>">
                  <td>
                    <div class="fw-medium"><?= esc($emp['nama']) ?></div>
                    <div class="code-id" style="color: var(--erp-text-muted);"><?= esc($emp['nip']) ?> · <?= esc($emp['jabatan']) ?></div>
                    <?php if (! empty($emp['bank_account_no'])): ?>
                      <div style="font-size: 11.5px; color: var(--erp-text-muted);"><?= esc($emp['bank_name'] ?: 'Bank') ?>: <?= esc($emp['bank_account_no']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($items === []): ?>
                      <span style="font-size: 12.5px; color: var(--erp-text-muted);">Belum diatur</span>
                    <?php else: ?>
                      <div class="d-flex flex-wrap gap-1">
                        <?php foreach ($items as $it): ?>
                          <span class="erp-tag erp-tag--<?= $it['type'] === 'earning' ? 'neutral' : 'danger' ?>">
                            <?= esc($it['code']) ?>: <?= esc(erp_rupiah($it['amount'])) ?>
                          </span>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>
                  </td>
                  <td class="text-end tnum fw-semibold"><?= esc(erp_rupiah($net)) ?></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-outline-secondary btn-sm btn-select-emp-salary" data-emp-id="<?= $pid ?>">
                      <?= erp_icon('edit', 13) ?> Atur Gaji
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="erp-panel">
        <div class="erp-panel__header">
          <h2 class="erp-panel__title" id="sal-editor-title">
            Atur Gaji <?= $selectedEmp ? '— ' . esc($selectedEmp['nama']) : 'Pegawai' ?>
          </h2>
        </div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/payroll/salary/save') ?>" id="bulk-salary-form">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Pegawai</label>
              <?= view('components/searchable_picker', [
                  'id'                => 'salary-emp-picker',
                  'name'              => 'id_pegawai',
                  'value'             => (string) $selectedEmpId,
                  'items'             => erp_picker_pegawai($pegawaiSalaries),
                  'placeholder'       => '-- Pilih Pegawai --',
                  'searchPlaceholder' => 'Cari nama atau NIP pegawai...',
                  'modalTitle'        => 'Pilih Pegawai Payroll',
                  'required'          => true,
              ]) ?>
            </div>

            <div class="fw-semibold text-uppercase mb-2" style="font-size: 11px; letter-spacing: 0.05em; color: var(--erp-text-muted);">
              Komponen Gaji Aktif (Kosongkan jika tidak dipakai)
            </div>
            <div class="vstack gap-2 mb-3">
              <?php foreach ($components as $c): ?>
                <?php if (empty($c['is_active'])) { continue; } ?>
                <?php
                  $cid = (int) $c['id'];
                  $val = $selectedEmp && array_key_exists($cid, $selectedEmp['amounts'])
                      ? (string) (int) $selectedEmp['amounts'][$cid]
                      : '';
                ?>
                <div class="d-flex align-items-center justify-content-between gap-2">
                  <label class="mb-0" style="font-size: 13px; flex: 1;">
                    <span class="fw-medium"><?= esc($c['name']) ?></span>
                    <span class="code-id ms-1" style="font-size: 11px; color: var(--erp-text-muted);">
                      (<?= esc($c['code']) ?><?= ! empty($c['is_basic']) ? ' · Dasar Lembur' : '' ?>)
                    </span>
                    <span class="badge ms-1 <?= $c['type'] === 'earning' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>" style="font-size: 10px;">
                      <?= $c['type'] === 'earning' ? '+' : '-' ?>
                    </span>
                  </label>
                  <input
                    type="number"
                    name="amounts[<?= $cid ?>]"
                    id="sal-comp-input-<?= $cid ?>"
                    data-comp-id="<?= $cid ?>"
                    class="form-control form-control-sm tnum sal-comp-input"
                    style="width: 145px;"
                    min="0"
                    step="1000"
                    placeholder="<?= (int) $c['default_amount'] ?>"
                    value="<?= esc($val) ?>"
                  >
                </div>
              <?php endforeach; ?>
            </div>

            <div class="border-top pt-2 mb-3" style="border-color: var(--erp-border) !important;">
              <div class="fw-semibold text-uppercase mb-2" style="font-size: 11px; letter-spacing: 0.05em; color: var(--erp-text-muted);">
                Rekening Bank Penerima Gaji (Opsional)
              </div>
              <div class="row g-2">
                <div class="col-4">
                  <input type="text" name="bank_name" id="sal-bank-name" class="form-control form-control-sm" placeholder="BCA / Mandiri" value="<?= esc($selectedEmp['bank_name'] ?? '') ?>">
                </div>
                <div class="col-4">
                  <input type="text" name="bank_account_no" id="sal-bank-no" class="form-control form-control-sm code-id" placeholder="No. Rekening" value="<?= esc($selectedEmp['bank_account_no'] ?? '') ?>">
                </div>
                <div class="col-4">
                  <input type="text" name="bank_account_name" id="sal-bank-owner" class="form-control form-control-sm" placeholder="Atas Nama" value="<?= esc($selectedEmp['bank_account_name'] ?? '') ?>">
                </div>
              </div>
            </div>

            <button type="submit" class="btn btn-primary w-100"><?= erp_icon('check', 14) ?> Simpan Struktur Gaji Pegawai</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Tab 3: Master Komponen & Tarif Denda -->
  <div x-show="tab === 'components'" x-cloak class="row g-3 align-items-start">
    <div class="col-lg-8">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Master Komponen Gaji</h2></div>
        <div class="erp-table-wrap">
          <table class="erp-table">
            <thead><tr><th>Kode</th><th>Nama Komponen</th><th>Tipe</th><th class="text-end">Default</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
              <?php foreach ($components as $c): ?>
                <tr>
                  <td class="code-id">
                    <?= esc($c['code']) ?>
                    <?php if (! empty($c['is_basic']) || strtoupper((string) $c['code']) === 'BASIC'): ?>
                      <span class="badge bg-primary-subtle text-primary ms-1" style="font-size: 10px;">Gaji Pokok</span>
                    <?php endif; ?>
                  </td>
                  <td class="fw-medium">
                    <?= esc($c['name']) ?>
                    <?php if (empty($c['is_active'])): ?>
                      <span class="badge bg-secondary-subtle text-secondary ms-1" style="font-size: 10px;">Nonaktif</span>
                    <?php endif; ?>
                  </td>
                  <td><?= erp_status_tag($c['type'] === 'earning' ? 'disetujui' : 'ditolak', $c['type'] === 'earning' ? 'Pendapatan' : 'Potongan') ?></td>
                  <td class="text-end tnum"><?= esc(erp_rupiah($c['default_amount'])) ?></td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <a href="<?= base_url('admin/payroll?tab=components&edit_comp=' . $c['id']) ?>" class="btn-icon" title="Edit Komponen"><?= erp_icon('edit', 14) ?></a>
                      <?php if (strtoupper((string) $c['code']) !== 'BASIC'): ?>
                        <form method="post" action="<?= base_url('admin/payroll/component/delete/' . $c['id']) ?>" class="d-inline" onsubmit="return confirm('Hapus komponen <?= esc($c['code'], 'js') ?>? Nilai komponen ini pada pegawai juga akan dihapus.')">
                          <?= csrf_field() ?>
                          <button type="submit" class="btn-icon text-danger" title="Hapus Komponen"><?= erp_icon('trash', 14) ?></button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="erp-panel mb-3">
        <div class="erp-panel__header">
          <h2 class="erp-panel__title"><?= $editComp ? 'Edit Komponen: ' . esc($editComp['code']) : 'Tambah Komponen Baru' ?></h2>
        </div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/payroll/component/save/' . ($editComp['id'] ?? '')) ?>">
            <?= csrf_field() ?>
            <div class="mb-2">
              <label class="form-label">Kode</label>
              <input type="text" name="code" class="form-control code-id" placeholder="MEAL" value="<?= esc($editComp['code'] ?? '') ?>" <?= ($editComp && strtoupper((string) $editComp['code']) === 'BASIC') ? 'readonly' : '' ?> required>
            </div>
            <div class="mb-2">
              <label class="form-label">Nama Komponen</label>
              <input type="text" name="name" class="form-control" placeholder="Tunjangan Makan" value="<?= esc($editComp['name'] ?? '') ?>" required>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6">
                <label class="form-label">Tipe</label>
                <?php $cType = $editComp['type'] ?? 'earning'; ?>
                <select name="type" class="form-select">
                  <option value="earning" <?= $cType === 'earning' ? 'selected' : '' ?>>Pendapatan (+)</option>
                  <option value="deduction" <?= $cType === 'deduction' ? 'selected' : '' ?>>Potongan (-)</option>
                </select>
              </div>
              <div class="col-6">
                <label class="form-label">Nominal Default (Rp)</label>
                <input type="number" name="default_amount" class="form-control tnum" value="<?= (int) ($editComp['default_amount'] ?? 0) ?>" min="0" step="1000">
              </div>
            </div>
            <div class="form-check mb-2">
              <input type="checkbox" class="form-check-input" id="comp_is_basic" name="is_basic" value="1" <?= ! empty($editComp['is_basic']) ? 'checked' : '' ?>>
              <label class="form-check-label" for="comp_is_basic" style="font-size: 12px;">Termasuk Gaji Pokok (dasar hitungan lembur 1/173)</label>
            </div>
            <?php if ($editComp): ?>
              <div class="form-check mb-3">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" class="form-check-input" id="comp_is_active" name="is_active" value="1" <?= ! empty($editComp['is_active']) ? 'checked' : '' ?>>
                <label class="form-check-label" for="comp_is_active" style="font-size: 12px;">Komponen Aktif</label>
              </div>
            <?php endif; ?>
            <div class="d-flex gap-2">
              <?php if ($editComp): ?>
                <a href="<?= base_url('admin/payroll?tab=components') ?>" class="btn btn-outline-secondary">Batal</a>
              <?php endif; ?>
              <button type="submit" class="btn btn-primary flex-grow-1"><?= $editComp ? 'Simpan Perubahan' : 'Tambah Komponen' ?></button>
            </div>
          </form>
        </div>
      </div>

      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Tarif Denda Terlambat &amp; Alpha Default</h2></div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/payroll/settings/save') ?>">
            <?= csrf_field() ?>
            <div class="mb-2">
              <label class="form-label">Denda Terlambat / Hari (Rp)</label>
              <input type="number" name="payroll_late_penalty" class="form-control tnum" min="0" step="1000" value="<?= (int) $latePenaltyRate ?>" required>
            </div>
            <div class="mb-2">
              <label class="form-label">Mode Potongan Alpha (Tidak Hadir)</label>
              <select name="payroll_alpha_mode" class="form-select">
                <option value="prorate" <?= ($alphaMode ?? 'prorate') === 'prorate' ? 'selected' : '' ?>>Pro-rata Gaji Pokok (Gapok / Hari Kerja &times; Alpha)</option>
                <option value="fixed" <?= ($alphaMode ?? 'prorate') === 'fixed' ? 'selected' : '' ?>>Nominal Tetap per Hari Alpha</option>
                <option value="none" <?= ($alphaMode ?? 'prorate') === 'none' ? 'selected' : '' ?>>Tidak Dipotong Otomatis (Catat Saja)</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Tarif Alpha Tetap / Hari (jika Nominal Tetap)</label>
              <input type="number" name="payroll_alpha_penalty" class="form-control tnum" min="0" step="1000" value="<?= (int) ($alphaPenaltyRate ?? 0) ?>">
            </div>
            <button type="submit" class="btn btn-outline-primary btn-sm w-100">Simpan Pengaturan Denda</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
  (function () {
    const empData = <?= json_encode($empSalMap, JSON_UNESCAPED_UNICODE) ?>;

    function loadEmployeeSalaryIntoForm(empId) {
      const emp = empData[empId];
      if (!emp) return;
      document.getElementById('sal-editor-title').textContent = 'Atur Gaji — ' + emp.nama;

      document.querySelectorAll('.sal-comp-input').forEach(inp => {
        const cid = parseInt(inp.dataset.compId, 10);
        const val = (emp.amounts && Object.prototype.hasOwnProperty.call(emp.amounts, cid))
          ? emp.amounts[cid]
          : '';
        inp.value = val !== '' ? Math.round(val) : '';
      });

      document.getElementById('sal-bank-name').value = emp.bank_name || '';
      document.getElementById('sal-bank-no').value = emp.bank_account_no || '';
      document.getElementById('sal-bank-owner').value = emp.bank_account_name || '';

      const hiddenInp = document.querySelector('#salary-emp-picker input[type="hidden"]');
      const labelEl = document.querySelector('#salary-emp-picker [data-picker-label], #salary-emp-picker .erp-picker-label');
      if (hiddenInp) hiddenInp.value = String(empId);
      if (labelEl) labelEl.textContent = emp.nama;
    }

    document.querySelectorAll('.btn-select-emp-salary').forEach(btn => {
      btn.addEventListener('click', () => {
        const empId = parseInt(btn.dataset.empId, 10);
        loadEmployeeSalaryIntoForm(empId);
        document.getElementById('bulk-salary-form')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      });
    });

    document.getElementById('salary-emp-picker')?.addEventListener('picker-change', (e) => {
      const item = e.detail;
      if (item && item.value) {
        loadEmployeeSalaryIntoForm(parseInt(item.value, 10));
      }
    });
  })();
</script>
<?= $this->endSection() ?>
