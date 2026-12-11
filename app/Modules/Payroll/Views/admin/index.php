<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div x-data="{ tab: 'runs' }">
  <div class="erp-tabs">
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'runs' }" @click="tab = 'runs'">Payroll Runs (<?= count($runs) ?>)</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'salaries' }" @click="tab = 'salaries'">Struktur Gaji Pegawai</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'components' }" @click="tab = 'components'">Komponen Gaji (<?= count($components) ?>)</button>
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
                    <td class="text-end"><a href="<?= base_url('admin/payroll/show/' . $r['id']) ?>" class="btn btn-outline-secondary btn-sm">Buka</a></td>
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
          <form method="post" action="<?= base_url('admin/payroll/generate') ?>">
            <?= csrf_field() ?>
            <div class="row g-2 mb-3">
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
            <div class="mb-3">
              <label class="form-label">Cabang</label>
              <select name="branch_id" class="form-select">
                <option value="">Semua Cabang</option>
                <?php foreach ($branches as $br): ?>
                  <option value="<?= (int) $br['id'] ?>"><?= esc($br['name']) ?></option>
                <?php endforeach; ?>
              </select>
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
  <div x-show="tab === 'salaries'" x-cloak class="row g-3">
    <div class="col-lg-8">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Gaji &amp; Tunjangan per Pegawai</h2></div>
        <div class="erp-table-wrap">
          <table class="erp-table">
            <thead>
              <tr>
                <th>Pegawai</th>
                <th>Komponen Aktif</th>
                <th class="text-end">Estimasi Net Dasar</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($pegawaiSalaries as $emp): ?>
                <?php
                  $items = $salByEmp[(int) $emp['id']] ?? [];
                  $net   = 0;
                  foreach ($items as $it) {
                      $net += ($it['type'] === 'earning' ? 1 : -1) * (float) $it['amount'];
                  }
                ?>
                <tr>
                  <td>
                    <div class="fw-medium"><?= esc($emp['nama']) ?></div>
                    <div class="code-id" style="color: var(--erp-text-muted);"><?= esc($emp['nip']) ?> · <?= esc($emp['jabatan']) ?></div>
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
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Atur Komponen Pegawai</h2></div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/payroll/salary/save') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Pegawai</label>
              <select name="id_pegawai" class="form-select" required>
                <option value="">-- Pilih Pegawai --</option>
                <?php foreach ($pegawaiSalaries as $emp): ?>
                  <option value="<?= (int) $emp['id'] ?>"><?= esc($emp['nama']) ?> (<?= esc($emp['nip']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Komponen</label>
              <select name="component_id" class="form-select" required>
                <?php foreach ($components as $c): ?>
                  <option value="<?= (int) $c['id'] ?>"><?= esc($c['code']) ?> — <?= esc($c['name']) ?> (<?= $c['type'] === 'earning' ? '+' : '-' ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Nominal (Rp)</label>
              <input type="number" name="amount" class="form-control tnum" min="0" step="1000" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Simpan Nilai Komponen</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Tab 3: Master Komponen -->
  <div x-show="tab === 'components'" x-cloak class="row g-3">
    <div class="col-lg-8">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Master Komponen Gaji</h2></div>
        <div class="erp-table-wrap">
          <table class="erp-table">
            <thead><tr><th>Kode</th><th>Nama Komponen</th><th>Tipe</th><th class="text-end">Default</th></tr></thead>
            <tbody>
              <?php foreach ($components as $c): ?>
                <tr>
                  <td class="code-id"><?= esc($c['code']) ?></td>
                  <td class="fw-medium"><?= esc($c['name']) ?></td>
                  <td><?= erp_status_tag($c['type'] === 'earning' ? 'disetujui' : 'ditolak', $c['type'] === 'earning' ? 'Pendapatan' : 'Potongan') ?></td>
                  <td class="text-end tnum"><?= esc(erp_rupiah($c['default_amount'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="erp-panel">
        <div class="erp-panel__header"><h2 class="erp-panel__title">Tambah Komponen</h2></div>
        <div class="erp-panel__body">
          <form method="post" action="<?= base_url('admin/payroll/component/save') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Kode</label>
              <input type="text" name="code" class="form-control code-id" placeholder="MEAL" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Nama Komponen</label>
              <input type="text" name="name" class="form-control" placeholder="Tunjangan Makan" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Tipe</label>
              <select name="type" class="form-select">
                <option value="earning">Pendapatan (+)</option>
                <option value="deduction">Potongan (-)</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Nominal Default (Rp)</label>
              <input type="number" name="default_amount" class="form-control tnum" value="0" min="0" step="1000">
            </div>
            <button type="submit" class="btn btn-primary w-100">Tambah Komponen</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
