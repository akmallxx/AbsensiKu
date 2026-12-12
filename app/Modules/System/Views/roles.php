<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div x-data="{ tab: 'roles', showNewRole: false }">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="erp-tabs mb-0">
      <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'roles' }" @click="tab = 'roles'">Role &amp; Matriks Izin (<?= count($roles) ?>)</button>
      <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'audit' }" @click="tab = 'audit'">Audit Log Sistem (<?= count($auditLogs) ?>)</button>
    </div>
    <button type="button" x-show="tab === 'roles'" class="btn btn-primary btn-sm" @click="showNewRole = !showNewRole">
      <?= erp_icon('plus', 14) ?> <span x-text="showNewRole ? 'Tutup Form Role' : 'Tambah Role Kustom'">Tambah Role Kustom</span>
    </button>
  </div>

  <!-- Create Custom Role -->
  <div x-show="tab === 'roles' && showNewRole" x-cloak class="erp-panel mb-3">
    <div class="erp-panel__header"><h2 class="erp-panel__title">Buat Role Kustom Baru</h2></div>
    <div class="erp-panel__body">
      <form method="post" action="<?= base_url('admin/system/roles/create') ?>">
        <?= csrf_field() ?>
        <div class="row g-3 mb-3">
          <div class="col-md-4">
            <label class="form-label">Nama Role <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" placeholder="Misal: Legal & Admin Dokumen" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Kode Role</label>
            <input type="text" name="code" class="form-control code-id" placeholder="legal_admin (otomatis jika kosong)">
          </div>
          <div class="col-md-5">
            <label class="form-label">Deskripsi</label>
            <input type="text" name="description" class="form-control" placeholder="Mengelola MoU, PKS, dan kop surat perusahaan">
          </div>
        </div>
        <div class="mb-3">
          <div class="fw-semibold mb-2" style="font-size: 12px; color: var(--erp-text-muted);">Izin Awal (Opsional)</div>
          <div class="row g-2">
            <?php foreach (($permsByModule ?? []) as $modName => $modPerms): ?>
              <div class="col-md-4 col-lg-3">
                <div class="p-2 border rounded-1 h-100" style="border-color: var(--erp-border) !important; background: var(--erp-surface-subtle);">
                  <div class="text-uppercase fw-semibold mb-1" style="font-size: 10.5px; letter-spacing: 0.04em; color: var(--erp-text-muted);"><?= esc($modName) ?></div>
                  <?php foreach ($modPerms as $p): ?>
                    <label class="d-flex align-items-start gap-2 py-1 mb-0" style="font-size: 12px; cursor: pointer;">
                      <input type="checkbox" name="permission_ids[]" value="<?= (int) $p['id'] ?>" class="mt-1">
                      <span><?= esc($p['label']) ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="d-flex justify-content-end gap-2">
          <button type="button" class="btn btn-outline-secondary btn-sm" @click="showNewRole = false">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm"><?= erp_icon('check', 14) ?> Simpan Role</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Role Matrix -->
  <div x-show="tab === 'roles'" class="row g-3">
    <?php foreach ($roles as $r): ?>
      <?php
        $rid      = (int) $r['id'];
        $assigned = $rolePermMap[$rid] ?? [];
        $uCount   = (int) ($roleUserCounts[$rid] ?? 0);
      ?>
      <div class="col-lg-6">
        <div class="erp-panel h-100">
          <div class="erp-panel__header">
            <div>
              <div class="d-flex align-items-center gap-2">
                <h2 class="erp-panel__title"><?= esc($r['name']) ?></h2>
                <span class="badge bg-light text-dark border tnum" style="font-weight: 500;"><?= $uCount ?> user</span>
              </div>
              <div style="font-size: 12px; color: var(--erp-text-muted);"><span class="code-id"><?= esc($r['code']) ?></span> · <?= esc($r['description'] ?? '') ?></div>
            </div>
            <div class="d-flex align-items-center gap-2">
              <?php if ($r['code'] === 'super_admin'): ?>
                <?= erp_status_tag('info', 'Full Access') ?>
              <?php elseif (empty($r['is_system'])): ?>
                <button
                  type="button"
                  class="btn-icon text-danger"
                  title="Hapus Role Kustom"
                  @click="$dispatch('erp-confirm', {
                    title: 'Hapus Role Kustom',
                    message: 'Hapus role <?= esc($r['name'], 'js') ?>?',
                    confirmLabel: 'Hapus',
                    tone: 'danger',
                    actionUrl: '<?= base_url('admin/system/roles/delete/' . $rid) ?>'
                  })">
                  <?= erp_icon('trash', 14) ?>
                </button>
              <?php endif; ?>
            </div>
          </div>
          <div class="erp-panel__body">
            <?php if ($r['code'] === 'super_admin'): ?>
              <div style="font-size: 13px; color: var(--erp-text-secondary);">Super Admin memiliki seluruh akses modul ERP secara otomatis tanpa perlu dicentang satu per satu.</div>
            <?php else: ?>
              <form method="post" action="<?= base_url('admin/system/roles/permissions') ?>" data-role-form="<?= $rid ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="role_id" value="<?= $rid ?>">
                <div class="row g-2 mb-3">
                  <?php foreach (($permsByModule ?? []) as $modName => $modPerms): ?>
                    <div class="col-md-6">
                      <div class="p-2 border rounded-1 h-100" style="border-color: var(--erp-border) !important;">
                        <div class="text-uppercase fw-semibold mb-1" style="font-size: 10.5px; letter-spacing: 0.04em; color: var(--erp-text-muted);"><?= esc($modName) ?></div>
                        <?php foreach ($modPerms as $p): ?>
                          <label class="d-flex align-items-start gap-2 py-1 mb-0" style="font-size: 12px; cursor: pointer;">
                            <input type="checkbox" name="permission_ids[]" value="<?= (int) $p['id'] ?>" class="mt-1" <?= in_array((int) $p['id'], $assigned, true) ? 'checked' : '' ?>>
                            <span><?= esc($p['label']) ?></span>
                          </label>
                        <?php endforeach; ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                  <div class="d-flex gap-2">
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 12px;" onclick="this.closest('form').querySelectorAll('input[type=checkbox]').forEach(c => c.checked = true)">Pilih Semua</button>
                    <span style="color: var(--erp-border-strong);">·</span>
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-muted" style="font-size: 12px;" onclick="this.closest('form').querySelectorAll('input[type=checkbox]').forEach(c => c.checked = false)">Kosongkan</button>
                  </div>
                  <button type="submit" class="btn btn-outline-secondary btn-sm">Simpan Izin <?= esc($r['name']) ?></button>
                </div>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Audit Logs -->
  <div x-show="tab === 'audit'" x-cloak class="erp-panel">
    <div class="erp-panel__header"><h2 class="erp-panel__title">Jejak Audit Terakhir</h2></div>
    <?php if ($auditLogs === []): ?>
      <?= view('components/empty_state', ['emptyIcon' => 'activity', 'emptyTitle' => 'Belum ada aktivitas tercatat', 'emptyDesc' => 'Setiap perubahan data, approval, dan login tercatat otomatis di sini.']) ?>
    <?php else: ?>
      <div class="erp-table-wrap">
        <table class="erp-table">
          <thead><tr><th>Waktu</th><th>User</th><th>Aksi</th><th>Entitas</th><th>Ringkasan</th><th>IP</th></tr></thead>
          <tbody>
            <?php foreach ($auditLogs as $log): ?>
              <tr>
                <td class="tnum" style="white-space: nowrap;"><?= erp_date($log['created_at'], true) ?></td>
                <td class="code-id"><?= esc($log['username'] ?? '-') ?></td>
                <td><?= erp_status_tag('neutral', strtoupper($log['action'])) ?></td>
                <td class="code-id"><?= esc($log['entity']) ?>#<?= esc($log['entity_id'] ?? '-') ?></td>
                <td><?= esc($log['summary'] ?? '-') ?></td>
                <td class="code-id" style="color: var(--erp-text-muted);"><?= esc($log['ip_address'] ?? '-') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?= $this->endSection() ?>
