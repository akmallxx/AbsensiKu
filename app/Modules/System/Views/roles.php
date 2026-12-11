<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div x-data="{ tab: 'roles' }">
  <div class="erp-tabs">
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'roles' }" @click="tab = 'roles'">Role &amp; Matriks Izin (<?= count($roles) ?>)</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'audit' }" @click="tab = 'audit'">Audit Log Sistem (<?= count($auditLogs) ?>)</button>
  </div>

  <div x-show="tab === 'roles'" class="row g-3">
    <?php foreach ($roles as $r): ?>
      <?php $assigned = $rolePermMap[(int) $r['id']] ?? []; ?>
      <div class="col-lg-6">
        <div class="erp-panel h-100">
          <div class="erp-panel__header">
            <div>
              <h2 class="erp-panel__title"><?= esc($r['name']) ?></h2>
              <div style="font-size: 12px; color: var(--erp-text-muted);"><span class="code-id"><?= esc($r['code']) ?></span> · <?= esc($r['description'] ?? '') ?></div>
            </div>
            <?php if ($r['code'] === 'super_admin'): ?>
              <?= erp_status_tag('info', 'Full Access') ?>
            <?php endif; ?>
          </div>
          <div class="erp-panel__body">
            <?php if ($r['code'] === 'super_admin'): ?>
              <div style="font-size: 13px; color: var(--erp-text-secondary);">Super Admin memiliki seluruh akses modul ERP secara otomatis.</div>
            <?php else: ?>
              <form method="post" action="<?= base_url('admin/system/roles/permissions') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="role_id" value="<?= (int) $r['id'] ?>">
                <div class="row g-1 mb-3">
                  <?php foreach ($permissions as $p): ?>
                    <div class="col-md-6">
                      <label class="d-flex align-items-center gap-2 py-1 mb-0" style="font-size: 12.5px; cursor: pointer;">
                        <input type="checkbox" name="permission_ids[]" value="<?= (int) $p['id'] ?>" <?= in_array((int) $p['id'], $assigned, true) ? 'checked' : '' ?>>
                        <span><?= esc($p['label']) ?></span>
                      </label>
                    </div>
                  <?php endforeach; ?>
                </div>
                <button type="submit" class="btn btn-outline-secondary btn-sm">Simpan Izin <?= esc($r['name']) ?></button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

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
