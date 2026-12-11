<?php
/**
 * @var string $emptyTitle
 * @var string|null $emptyDesc
 * @var string|null $emptyActionUrl
 * @var string|null $emptyActionLabel
 */
?>
<div class="erp-empty">
  <div class="mb-2" style="color: var(--erp-text-muted);"><?= erp_icon($emptyIcon ?? 'layers', 24) ?></div>
  <div class="erp-empty__title"><?= esc($emptyTitle ?? 'Belum ada data') ?></div>
  <?php if (! empty($emptyDesc)): ?>
    <div class="erp-empty__desc"><?= esc($emptyDesc) ?></div>
  <?php endif; ?>
  <?php if (! empty($emptyActionUrl) && ! empty($emptyActionLabel)): ?>
    <a href="<?= esc($emptyActionUrl) ?>" class="btn btn-primary btn-sm">
      <?= erp_icon('plus', 14) ?> <?= esc($emptyActionLabel) ?>
    </a>
  <?php endif; ?>
</div>
