<?php
/**
 * Flexible Indonesian formal letterhead (Kop Surat) component.
 * Supports 3 modes:
 * - 'text_left'   : Logo left + company text left (optional right docMeta)
 * - 'text_center' : Centered logo on top + centered company text (classic Indonesian formal)
 * - 'image'       : Full-width uploaded Kop Surat banner image
 *
 * @var array<string, mixed>      $company
 * @var array<string, mixed>|null $docMeta Optional ['label' => string, 'number' => string, 'date' => string]
 */
$mode       = (string) ($company['letterhead_mode'] ?? 'text_left');
$bannerUrl  = ! empty($company['letterhead_image']) ? erp_logo_url($company['letterhead_image']) : null;
$bannerH    = max(50, min(260, (int) ($company['letterhead_image_height'] ?? 110)));

$showLogo   = ! isset($company['show_logo']) || ! empty($company['show_logo']);
$logoUrl    = $showLogo ? erp_logo_url($company['logo'] ?? null) : null;
$titleText  = trim((string) ($company['header_title'] ?? '')) ?: trim((string) ($company['legal_name'] ?? '')) ?: ($company['name'] ?? 'Perusahaan');
$subtitle   = trim((string) ($company['header_subtitle'] ?? ''));
$address    = trim((string) ($company['address'] ?? ''));
$contacts   = array_filter([
    ! empty($company['phone']) ? 'Telp: ' . $company['phone'] : null,
    ! empty($company['email']) ? 'Email: ' . $company['email'] : null,
    ! empty($company['website']) ? $company['website'] : null,
    ! empty($company['tax_id']) && $company['tax_id'] !== '-' ? 'NPWP: ' . $company['tax_id'] : null,
]);
?>

<?php if ($mode === 'image' && $bannerUrl): ?>
  <div class="erp-letterhead pb-2 mb-3" style="border-bottom: 3px double #0f172a;">
    <img src="<?= esc($bannerUrl) ?>" alt="Kop Surat" style="width: 100%; max-height: <?= $bannerH ?>px; object-fit: contain; display: block; margin: 0 auto;">
  </div>
  <?php if (! empty($docMeta)): ?>
    <div class="d-flex justify-content-between align-items-baseline pb-2 mb-3 border-bottom" style="border-color: var(--erp-border) !important;">
      <div class="text-uppercase fw-bold" style="font-size: 13px; letter-spacing: 0.05em; color: var(--erp-primary);">
        <?= esc($docMeta['label'] ?? 'DOKUMEN') ?>
      </div>
      <div class="text-end">
        <?php if (! empty($docMeta['number'])): ?>
          <span class="code-id fw-semibold" style="font-size: 13.5px; color: #0f172a;"><?= esc($docMeta['number']) ?></span>
        <?php endif; ?>
        <?php if (! empty($docMeta['date'])): ?>
          <span class="tnum ms-2" style="font-size: 12px; color: #475569;"><?= esc($docMeta['date']) ?></span>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>

<?php elseif ($mode === 'text_center'): ?>
  <div class="erp-letterhead text-center pb-2 mb-3" style="border-bottom: 3px double #0f172a;">
    <?php if ($logoUrl): ?>
      <div class="mb-2">
        <img src="<?= esc($logoUrl) ?>" alt="Logo" style="height: 58px; width: auto; max-width: 160px; object-fit: contain; display: inline-block;">
      </div>
    <?php endif; ?>
    <div class="erp-letterhead__title">
      <?= esc($titleText) ?>
    </div>
    <?php if ($subtitle !== ''): ?>
      <div class="erp-letterhead__subtitle">
        <?= esc($subtitle) ?>
      </div>
    <?php endif; ?>
    <?php if ($address !== ''): ?>
      <div class="erp-letterhead__address">
        <?= esc($address) ?>
      </div>
    <?php endif; ?>
    <?php if ($contacts !== []): ?>
      <div class="erp-letterhead__contacts">
        <?= esc(implode(' · ', $contacts)) ?>
      </div>
    <?php endif; ?>
  </div>
  <?php if (! empty($docMeta)): ?>
    <div class="d-flex justify-content-between align-items-baseline pb-2 mb-3 border-bottom" style="border-color: var(--erp-border) !important;">
      <div class="text-uppercase fw-bold" style="font-size: 13px; letter-spacing: 0.05em; color: var(--erp-primary);">
        <?= esc($docMeta['label'] ?? 'DOKUMEN') ?>
      </div>
      <div class="text-end">
        <?php if (! empty($docMeta['number'])): ?>
          <span class="code-id fw-semibold" style="font-size: 13.5px; color: #0f172a;"><?= esc($docMeta['number']) ?></span>
        <?php endif; ?>
        <?php if (! empty($docMeta['date'])): ?>
          <span class="tnum ms-2" style="font-size: 12px; color: #475569;"><?= esc($docMeta['date']) ?></span>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>

<?php else: ?>
  <div class="erp-letterhead pb-2 mb-3" style="border-bottom: 3px double #0f172a;">
    <div class="d-flex justify-content-between align-items-center gap-3">
      <div class="d-flex align-items-center gap-3">
        <?php if ($logoUrl): ?>
          <img src="<?= esc($logoUrl) ?>" alt="Logo" style="width: 62px; height: 62px; object-fit: contain; flex-shrink: 0;">
        <?php endif; ?>
        <div>
          <div class="erp-letterhead__title">
            <?= esc($titleText) ?>
          </div>
          <?php if ($subtitle !== ''): ?>
            <div class="erp-letterhead__subtitle">
              <?= esc($subtitle) ?>
            </div>
          <?php endif; ?>
          <?php if ($address !== ''): ?>
            <div class="erp-letterhead__address">
              <?= esc($address) ?>
            </div>
          <?php endif; ?>
          <?php if ($contacts !== []): ?>
            <div class="erp-letterhead__contacts">
              <?= esc(implode(' · ', $contacts)) ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <?php if (! empty($docMeta)): ?>
        <div class="text-end flex-shrink-0">
          <div class="text-uppercase fw-bold" style="font-size: 12px; letter-spacing: 0.06em; color: var(--erp-primary);">
            <?= esc($docMeta['label'] ?? 'DOKUMEN') ?>
          </div>
          <?php if (! empty($docMeta['number'])): ?>
            <div class="code-id fw-semibold" style="font-size: 14px; color: #0f172a;"><?= esc($docMeta['number']) ?></div>
          <?php endif; ?>
          <?php if (! empty($docMeta['date'])): ?>
            <div class="tnum" style="font-size: 12px; color: #475569;"><?= esc($docMeta['date']) ?></div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>
