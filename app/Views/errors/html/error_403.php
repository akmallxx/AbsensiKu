<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($title ?? 'Akses Ditolak') ?></title>
  <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/css/erp-tokens.css') ?>">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-4" style="background: var(--erp-bg);">
  <div class="bg-white border rounded-2 p-4" style="max-width: 440px; width: 100%; border-color: var(--erp-border) !important;">
    <div class="text-uppercase fw-semibold mb-2" style="font-size: 11px; letter-spacing: 0.06em; color: var(--erp-danger);">Error 403</div>
    <h1 class="h5 fw-semibold mb-2" style="color: var(--erp-text);">Akses Ditolak</h1>
    <p class="mb-4" style="font-size: 14px; color: var(--erp-text-secondary);"><?= esc($message ?? 'Anda tidak memiliki izin untuk mengakses halaman ini.') ?></p>
    <div class="d-flex gap-2">
      <a href="<?= base_url('/') ?>" class="btn btn-primary btn-sm px-3">Kembali ke Beranda</a>
      <a href="javascript:history.back()" class="btn btn-outline-secondary btn-sm px-3">Halaman Sebelumnya</a>
    </div>
  </div>
</body>
</html>
