<?php
/**
 * Reusable flat modern logo uploader with instant Alpine.js preview.
 *
 * @var string|null $currentLogo
 * @var string      $fallbackText
 * @var string|null $errorMessage
 */
$logoUrl = erp_logo_url($currentLogo ?? '');
$initials = strtoupper(substr(trim((string) ($fallbackText ?? 'CB')), 0, 2)) ?: 'CB';
?>
<div
  class="mb-3"
  x-data="{
    previewUrl: '<?= esc($logoUrl ?? '', 'js') ?>',
    onFileChange(e) {
      const file = e.target.files && e.target.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = ev => { this.previewUrl = ev.target.result; };
      reader.readAsDataURL(file);
    }
  }">
  <label class="form-label">Logo (PNG, JPG, WEBP · Maks. 2MB)</label>
  <div class="d-flex align-items-start gap-3">
    <div
      class="d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden"
      style="width: 56px; height: 56px; border: 1px solid var(--erp-border); border-radius: var(--erp-r-sm); background: var(--erp-surface-subtle);">
      <template x-if="previewUrl">
        <img :src="previewUrl" alt="Preview Logo" style="width: 100%; height: 100%; object-fit: contain; padding: 4px; background: #fff;">
      </template>
      <template x-if="!previewUrl">
        <span class="fw-semibold" style="font-size: 14px; color: var(--erp-text-muted);"><?= esc($initials) ?></span>
      </template>
    </div>

    <div class="flex-grow-1">
      <input
        type="file"
        name="logo"
        accept="image/png,image/jpeg,image/webp"
        class="form-control form-control-sm <?= ! empty($errorMessage) ? 'is-invalid' : '' ?>"
        @change="onFileChange($event)">
      <?php if (! empty($errorMessage)): ?>
        <div class="invalid-feedback d-block"><?= esc($errorMessage) ?></div>
      <?php endif; ?>

      <?php if (! empty($logoUrl)): ?>
        <label class="d-inline-flex align-items-center gap-2 mt-2 mb-0" style="font-size: 12.5px; color: var(--erp-text-secondary); cursor: pointer;">
          <input type="checkbox" name="remove_logo" value="1" @change="if ($event.target.checked) previewUrl = ''; else previewUrl = '<?= esc($logoUrl, 'js') ?>'">
          <span>Hapus logo saat ini</span>
        </label>
      <?php endif; ?>
    </div>
  </div>
</div>
