<?php
$uri         = trim(service('uri')->getPath(), '/');
$uri         = preg_replace('#^index\.php/?#', '', $uri);
$company     = erp_company();
$branches    = erp_branches();
$activeBranch = erp_active_branch_id();
$isMgmt      = erp_permission()->isManagementUser();
$homeUrl     = $isMgmt ? base_url('admin/home') : base_url('home');

$navGroups = [
    [
        'label' => 'Workspace',
        'items' => [
            [
                'label' => $isMgmt ? 'Dashboard Admin' : 'Dashboard',
                'url'   => $homeUrl,
                'icon'  => 'layout-grid',
                'match' => $isMgmt ? ['admin/home'] : ['home', ''],
                'show'  => true,
            ],
            [
                'label' => 'Presensi Saya',
                'url'   => base_url('home'),
                'icon'  => 'clock',
                'match' => ['home'],
                'show'  => $isMgmt && session()->get('id_pegawai'),
            ],
            [
                'label' => 'Rekap Presensi Saya',
                'url'   => base_url('rekap_presensi'),
                'icon'  => 'calendar',
                'match' => ['rekap_presensi'],
                'show'  => (bool) session()->get('id_pegawai'),
            ],
            [
                'label' => 'Koreksi Presensi Saya',
                'url'   => base_url('my/corrections'),
                'icon'  => 'edit',
                'match' => ['my/corrections'],
                'show'  => (bool) session()->get('id_pegawai'),
            ],
            [
                'label' => 'Profil Wajah Saya',
                'url'   => base_url('my/face'),
                'icon'  => 'camera',
                'match' => ['my/face'],
                'show'  => (bool) session()->get('id_pegawai'),
            ],
            [
                'label' => 'Cuti & Izin Saya',
                'url'   => base_url('ketidakhadiran'),
                'icon'  => 'file-text',
                'match' => ['ketidakhadiran'],
                'show'  => (bool) session()->get('id_pegawai') && ! $isMgmt,
            ],
            [
                'label' => 'Slip Gaji Saya',
                'url'   => base_url('my/payslips'),
                'icon'  => 'wallet',
                'match' => ['my/payslips'],
                'show'  => (bool) session()->get('id_pegawai'),
            ],
            [
                'label' => 'Reimbursement Saya',
                'url'   => base_url('my/reimbursements'),
                'icon'  => 'receipt',
                'match' => ['my/reimbursements'],
                'show'  => (bool) session()->get('id_pegawai'),
            ],
        ],
    ],
    [
        'label' => 'HR & Presensi',
        'items' => [
            [
                'label' => 'Pegawai',
                'url'   => base_url('admin/data_pegawai'),
                'icon'  => 'users',
                'match' => ['admin/data_pegawai'],
                'show'  => erp_can('hr.employee.view'),
            ],
            [
                'label' => 'Departemen & Jabatan',
                'url'   => base_url('admin/jabatan'),
                'icon'  => 'briefcase',
                'match' => ['admin/jabatan', 'admin/departments'],
                'show'  => erp_can_any(['org.manage', 'hr.employee.view']),
            ],
            [
                'label' => 'Shift & Jadwal',
                'url'   => base_url('admin/shifts'),
                'icon'  => 'sliders',
                'match' => ['admin/shifts'],
                'show'  => erp_can('attendance.manage'),
            ],
            [
                'label' => 'Presensi Harian',
                'url'   => base_url('admin/rekap_harian'),
                'icon'  => 'clock',
                'match' => ['admin/rekap_harian'],
                'show'  => erp_can('attendance.manage'),
            ],
            [
                'label' => 'Rekap Bulanan',
                'url'   => base_url('admin/rekap_bulanan'),
                'icon'  => 'calendar',
                'match' => ['admin/rekap_bulanan'],
                'show'  => erp_can('attendance.manage'),
            ],
            [
                'label' => 'Cuti, Izin & Saldo',
                'url'   => base_url('admin/ketidakhadiran'),
                'icon'  => 'file-text',
                'match' => ['admin/ketidakhadiran', 'admin/leave'],
                'show'  => erp_can_any(['leave.approve', 'attendance.manage']),
            ],
            [
                'label' => 'Lembur & Koreksi',
                'url'   => base_url('admin/overtimes'),
                'icon'  => 'activity',
                'match' => ['admin/overtimes', 'admin/corrections'],
                'show'  => erp_can('attendance.manage'),
            ],
        ],
    ],
    [
        'label' => 'Payroll & Keuangan',
        'items' => [
            [
                'label' => 'Payroll Run',
                'url'   => base_url('admin/payroll'),
                'icon'  => 'wallet',
                'match' => ['admin/payroll'],
                'show'  => erp_can('payroll.view'),
            ],
            [
                'label' => 'Reimbursement',
                'url'   => base_url('admin/reimbursements'),
                'icon'  => 'receipt',
                'match' => ['admin/reimbursements'],
                'show'  => erp_can_any(['payroll.view', 'finance.view']),
            ],
            [
                'label' => 'Akun & Jurnal',
                'url'   => base_url('admin/finance/journals'),
                'icon'  => 'book-open',
                'match' => ['admin/finance/accounts', 'admin/finance/journals', 'admin/finance/reports'],
                'show'  => erp_can('finance.view'),
            ],
            [
                'label' => 'Invoice & Tagihan',
                'url'   => base_url('admin/finance/invoices'),
                'icon'  => 'file-text',
                'match' => ['admin/finance/invoices', 'admin/finance/bills', 'admin/finance/partners'],
                'show'  => erp_can('finance.view'),
            ],
        ],
    ],
    [
        'label' => 'Operasional',
        'items' => [
            [
                'label' => 'Procurement (PR/PO)',
                'url'   => base_url('admin/procurement'),
                'icon'  => 'shopping-cart',
                'match' => ['admin/procurement'],
                'show'  => erp_can('procurement.view'),
            ],
            [
                'label' => 'Aset & Inventaris',
                'url'   => base_url('admin/assets'),
                'icon'  => 'box',
                'match' => ['admin/assets', 'admin/inventory'],
                'show'  => erp_can('assets.view'),
            ],
            [
                'label' => 'Dokumen & MoU',
                'url'   => base_url('admin/documents'),
                'icon'  => 'file-text',
                'match' => ['admin/documents'],
                'show'  => erp_can_any(['documents.view', 'documents.manage', 'documents.letterhead']),
            ],
        ],
    ],
    [
        'label' => 'Organisasi & Sistem',
        'items' => [
            [
                'label' => 'Perusahaan & Cabang',
                'url'   => base_url('admin/lokasi_presensi'),
                'icon'  => 'building',
                'match' => ['admin/lokasi_presensi', 'admin/organization'],
                'show'  => erp_can('org.manage'),
            ],
            [
                'label' => 'Role, Akses & Audit',
                'url'   => base_url('admin/system/roles'),
                'icon'  => 'shield',
                'match' => ['admin/system'],
                'show'  => erp_can('system.rbac'),
            ],
            [
                'label' => 'API & Token',
                'url'   => base_url('admin/api/tokens'),
                'icon'  => 'key',
                'match' => ['admin/api'],
                'show'  => erp_can('system.rbac'),
            ],
        ],
    ],
];

$isNavActive = static function (array $patterns, string $currentUri): bool {
    foreach ($patterns as $pattern) {
        if ($pattern === '' && $currentUri === '') {
            return true;
        }
        if ($pattern !== '' && ($currentUri === $pattern || str_starts_with($currentUri, $pattern . '/'))) {
            return true;
        }
    }
    return false;
};

$quickCommands = [];
foreach ($navGroups as $grp) {
    foreach ($grp['items'] as $item) {
        if (! empty($item['show'])) {
            $quickCommands[] = [
                'group' => $grp['label'],
                'label' => $item['label'],
                'url'   => $item['url'],
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="<?= base_url('assets/images/logo/loco.svg') ?>" type="image/x-icon">
  <title><?= esc($title ?? 'ERP') ?> — <?= esc($company['name'] ?? 'AbsensiKu ERP') ?></title>
  <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/css/erp-tokens.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/css/erp-components.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/erp-components.css') ?: '1' ?>">
  <script defer src="<?= base_url('assets/js/alpine.min.js') ?>"></script>
</head>
<body
  x-data="{
    collapsed: localStorage.getItem('erp_sidebar_collapsed') === '1',
    mobileOpen: false,
    cmdOpen: false,
    cmdQuery: '',
    commands: <?= htmlspecialchars(json_encode($quickCommands, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>,
    toggleSidebar() {
      if (window.innerWidth < 992) {
        this.mobileOpen = !this.mobileOpen;
      } else {
        this.collapsed = !this.collapsed;
        localStorage.setItem('erp_sidebar_collapsed', this.collapsed ? '1' : '0');
      }
    },
    get filteredCommands() {
      const q = this.cmdQuery.trim().toLowerCase();
      if (!q) return this.commands.slice(0, 10);
      return this.commands.filter(c => (c.label + ' ' + c.group).toLowerCase().includes(q)).slice(0, 12);
    }
  }"
  @keydown.window="
    if ((($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 'k')) {
      $event.preventDefault();
      cmdOpen = true;
      $nextTick(() => $refs.cmdInput?.focus());
    } else if ($event.key === 'Escape') {
      cmdOpen = false;
      mobileOpen = false;
    }
  ">

  <div class="erp-shell" :class="{ 'erp-shell--collapsed': collapsed, 'erp-shell--mobile-open': mobileOpen }">
    <div class="erp-sidebar-overlay" @click="mobileOpen = false"></div>

    <!-- Sidebar -->
    <aside class="erp-sidebar erp-no-print" aria-label="Navigasi Utama">
      <?php
        $brandLogo = null;
        if ($activeBranch) {
            foreach ($branches as $br) {
                if ((int) $br['id'] === (int) $activeBranch && ! empty($br['logo'])) {
                    $brandLogo = erp_logo_url($br['logo']);
                    break;
                }
            }
        }
        if (! $brandLogo && ! empty($company['logo'])) {
            $brandLogo = erp_logo_url($company['logo']);
        }
      ?>
      <div class="erp-sidebar__brand">
        <a href="<?= $homeUrl ?>" class="erp-brand-mark">
          <?php if ($brandLogo): ?>
            <img src="<?= esc($brandLogo) ?>" alt="Logo" style="width: 26px; height: 26px; border-radius: var(--erp-r-sm); object-fit: contain; border: 1px solid var(--erp-border); background: #fff; flex-shrink: 0;">
          <?php else: ?>
            <span class="erp-brand-square"><?= esc(strtoupper(substr($company['name'] ?? 'AK', 0, 2))) ?></span>
          <?php endif; ?>
          <span class="erp-brand-text"><?= esc($company['name'] ?? 'AbsensiKu ERP') ?></span>
        </a>
      </div>

      <nav class="erp-sidebar__nav">
        <?php foreach ($navGroups as $group): ?>
          <?php $visibleItems = array_values(array_filter($group['items'], static fn ($it) => ! empty($it['show']))); ?>
          <?php if ($visibleItems !== []): ?>
            <div class="erp-nav-group">
              <div class="erp-nav-group-label"><?= esc($group['label']) ?></div>
              <?php foreach ($visibleItems as $item): ?>
                <?php $active = $isNavActive($item['match'], $uri); ?>
                <a href="<?= esc($item['url']) ?>" class="erp-nav-link <?= $active ? 'is-active' : '' ?>" title="<?= esc($item['label']) ?>">
                  <?= erp_icon($item['icon'], 16) ?>
                  <span class="erp-nav-link__text"><?= esc($item['label']) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>
    </aside>

    <!-- Main Area -->
    <div class="erp-main">
      <!-- Topbar -->
      <header class="erp-topbar erp-no-print">
        <div class="erp-topbar__left">
          <button type="button" class="btn-icon" @click="toggleSidebar()" aria-label="Toggle Menu">
            <?= erp_icon('menu', 18) ?>
          </button>

          <nav class="erp-breadcrumb d-none d-sm-flex" aria-label="Breadcrumb">
            <a href="<?= $homeUrl ?>"><?= esc($company['code'] ?? 'ERP') ?></a>
            <?php if (! empty($breadcrumbs) && is_array($breadcrumbs)): ?>
              <?php foreach ($breadcrumbs as $bc): ?>
                <span style="color: var(--erp-border-strong);">/</span>
                <?php if (! empty($bc['url'])): ?>
                  <a href="<?= esc($bc['url']) ?>"><?= esc($bc['label']) ?></a>
                <?php else: ?>
                  <span class="erp-breadcrumb__current"><?= esc($bc['label']) ?></span>
                <?php endif; ?>
              <?php endforeach; ?>
            <?php else: ?>
              <span style="color: var(--erp-border-strong);">/</span>
              <span class="erp-breadcrumb__current"><?= esc($title ?? 'Dashboard') ?></span>
            <?php endif; ?>
          </nav>
        </div>

        <div class="erp-topbar__right">
          <!-- Command Palette Trigger -->
          <button
            type="button"
            class="btn btn-outline-secondary btn-sm d-none d-md-inline-flex align-items-center gap-2"
            style="color: var(--erp-text-muted); border-color: var(--erp-border);"
            @click="cmdOpen = true; $nextTick(() => $refs.cmdInput?.focus())">
            <?= erp_icon('search', 14) ?>
            <span>Cari menu...</span>
            <span class="erp-kbd">Ctrl K</span>
          </button>

          <!-- Multi-branch Switcher -->
          <?php if ($branches !== [] && $isMgmt): ?>
            <form method="post" action="<?= base_url('context/branch') ?>" class="d-none d-md-block">
              <?= csrf_field() ?>
              <select name="branch_id" class="form-select form-select-sm" style="min-width: 155px;" onchange="this.form.submit()" aria-label="Pilih Cabang Aktif">
                <option value="0" <?= $activeBranch === null ? 'selected' : '' ?>>Semua Cabang (<?= count($branches) ?>)</option>
                <?php foreach ($branches as $br): ?>
                  <option value="<?= (int) $br['id'] ?>" <?= $activeBranch === (int) $br['id'] ? 'selected' : '' ?>>
                    <?= esc($br['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </form>
          <?php endif; ?>

          <!-- Profile Dropdown -->
          <div class="dropdown">
            <button
              class="btn btn-erp-ghost btn-sm dropdown-toggle border-0 px-2"
              type="button"
              id="erpUserMenu"
              data-bs-toggle="dropdown"
              aria-expanded="false">
              <img
                src="<?= session()->get('foto') ?: base_url('profile/nopp.png') ?>"
                alt="<?= esc(session()->get('nama') ?? 'User') ?>"
                style="width: 26px; height: 26px; border-radius: 50%; object-fit: cover; border: 1px solid var(--erp-border);">
              <span class="d-none d-sm-inline fw-medium"><?= esc(session()->get('nama') ?: session()->get('username')) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="erpUserMenu">
              <li class="px-3 py-2 border-bottom" style="border-color: var(--erp-border) !important;">
                <div class="fw-semibold" style="font-size: 13px;"><?= esc(session()->get('nama') ?: session()->get('username')) ?></div>
                <div style="font-size: 11.5px; color: var(--erp-text-muted);">
                  <?= esc(session()->get('username')) ?> · <?= esc(session()->get('role_id')) ?>
                </div>
              </li>
              <?php if (session()->get('id_pegawai')): ?>
                <li>
                  <a class="dropdown-item d-flex align-items-center gap-2" href="<?= base_url('my/profile') ?>">
                    <?= erp_icon('user', 14) ?> Profil Saya
                  </a>
                </li>
              <?php endif; ?>
              <li>
                <a class="dropdown-item text-danger d-flex align-items-center gap-2" href="<?= base_url('logout') ?>">
                  <?= erp_icon('log-out', 14) ?> Keluar
                </a>
              </li>
            </ul>
          </div>
        </div>
      </header>

      <!-- Page Content -->
      <main class="erp-content">
        <?php if (! isset($hidePageHeader) || ! $hidePageHeader): ?>
          <div class="erp-page-header erp-no-print">
            <div>
              <h1 class="erp-page-title"><?= esc($title ?? 'Dashboard') ?></h1>
              <?php if (! empty($subtitle)): ?>
                <p class="erp-page-subtitle"><?= esc($subtitle) ?></p>
              <?php endif; ?>
            </div>
            <?php if (! empty($pageActions)): ?>
              <div class="d-flex flex-wrap align-items-center gap-2 erp-no-print">
                <?= $pageActions ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
      </main>
    </div>
  </div>

  <!-- Quick Command Palette (Ctrl+K) -->
  <div x-show="cmdOpen" x-cloak class="erp-modal-backdrop erp-no-print" role="dialog" aria-modal="true">
    <div class="erp-modal-box p-0 overflow-hidden" style="max-width: 500px;" @click.outside="cmdOpen = false">
      <div class="p-3 border-bottom d-flex align-items-center gap-2" style="border-color: var(--erp-border) !important;">
        <span style="color: var(--erp-text-muted);"><?= erp_icon('search', 16) ?></span>
        <input
          x-ref="cmdInput"
          x-model="cmdQuery"
          type="text"
          class="form-control border-0 p-0 shadow-none"
          placeholder="Ketik nama halaman atau modul..."
          @keydown.enter.prevent="if (filteredCommands.length) window.location.href = filteredCommands[0].url">
        <span class="erp-kbd">Esc</span>
      </div>
      <div style="max-height: 320px; overflow-y: auto; padding: 6px;">
        <template x-for="item in filteredCommands" :key="item.url">
          <a
            :href="item.url"
            class="d-flex align-items-center justify-content-between px-3 py-2 text-decoration-none rounded-1"
            style="color: var(--erp-text); font-size: 13.5px;"
            @mouseenter="$el.style.background='var(--erp-surface-subtle)'"
            @mouseleave="$el.style.background='transparent'">
            <span x-text="item.label"></span>
            <span style="font-size: 11.5px; color: var(--erp-text-muted);" x-text="item.group"></span>
          </a>
        </template>
        <div x-show="filteredCommands.length === 0" class="px-3 py-4 text-center" style="font-size: 13px; color: var(--erp-text-muted);">
          Menu tidak ditemukan.
        </div>
      </div>
    </div>
  </div>

  <?= view('components/confirm_modal') ?>
  <?= view('components/toast') ?>

  <script src="<?= base_url('assets/js/bootstrap.bundle.min.js') ?>"></script>
  <?= $this->renderSection('scripts') ?>
</body>
</html>
