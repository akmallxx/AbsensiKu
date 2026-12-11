<?php $company = erp_company(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="<?= base_url('assets/images/logo/loco.svg') ?>" type="image/x-icon">
  <title>Masuk — <?= esc($company['name'] ?? 'AbsensiKu ERP') ?></title>
  <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/css/erp-tokens.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/css/erp-components.css') ?>">
  <style>
    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      background-color: var(--erp-bg);
    }
    .erp-login-box {
      width: 100%;
      max-width: 400px;
      background: var(--erp-surface);
      border: 1px solid var(--erp-border);
      border-radius: var(--erp-r-md);
      padding: 28px;
    }
  </style>
</head>
<body>
  <div class="erp-login-box">
    <?php $loginLogo = erp_logo_url($company['logo'] ?? null); ?>
    <div class="d-flex align-items-center gap-2 mb-3">
      <?php if ($loginLogo): ?>
        <img src="<?= esc($loginLogo) ?>" alt="Logo" style="width: 32px; height: 32px; border-radius: var(--erp-r-sm); object-fit: contain; border: 1px solid var(--erp-border); background: #fff; flex-shrink: 0;">
      <?php else: ?>
        <span class="erp-brand-square"><?= esc(strtoupper(substr($company['name'] ?? 'AK', 0, 2))) ?></span>
      <?php endif; ?>
      <div>
        <div class="fw-semibold" style="font-size: 15px; line-height: 1.2; color: var(--erp-text);">
          <?= esc($company['name'] ?? 'AbsensiKu ERP') ?>
        </div>
        <div style="font-size: 12px; color: var(--erp-text-muted);">Enterprise Resource Platform</div>
      </div>
    </div>

    <div class="border-top pt-3 mb-3" style="border-color: var(--erp-border) !important;">
      <h1 class="h6 fw-semibold mb-1" style="color: var(--erp-text);">Masuk ke Akun</h1>
      <p class="mb-0" style="font-size: 13px; color: var(--erp-text-muted);">Gunakan kredensial perusahaan Anda.</p>
    </div>

    <?php if (! empty(session()->getFlashdata('pesan'))): ?>
      <div class="d-flex align-items-center gap-2 p-2 px-3 mb-3 rounded-1" style="background: var(--erp-danger-bg); border: 1px solid var(--erp-danger-border); color: var(--erp-danger); font-size: 13px;">
        <?= erp_icon('alert-circle', 15) ?>
        <span><?= esc(session()->getFlashdata('pesan')) ?></span>
      </div>
    <?php endif; ?>

    <form action="<?= base_url('login_action') ?>" method="post">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label for="login_username" class="form-label">Username</label>
        <input id="login_username" type="text" name="username" maxlength="50" class="form-control" placeholder="contoh: adminjoe" autocomplete="username" required autofocus>
      </div>

      <div class="mb-4">
        <label for="login_password" class="form-label">Password</label>
        <input id="login_password" type="password" name="password" class="form-control" placeholder="••••••••" autocomplete="current-password" required>
      </div>

      <button type="submit" class="btn btn-primary w-100 py-2">Masuk</button>
    </form>
  </div>
</body>
</html>
