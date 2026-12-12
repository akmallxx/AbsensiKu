<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/erp-document-paper.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/erp-document-paper.css') ?: '1' ?>">

<?php
$paperSize = in_array($doc['paper_size'] ?? '', ['A4', 'F4', 'Letter'], true) ? $doc['paper_size'] : 'A4';
$fontFam   = in_array($doc['font_family'] ?? '', ['serif', 'sans'], true) ? $doc['font_family'] : 'serif';
$sigMode   = in_array($doc['signature_mode'] ?? '', ['dual', 'single'], true)
    ? $doc['signature_mode']
    : (in_array($doc['category'], ['mou', 'agreement', 'handover'], true) ? 'dual' : 'single');

$pageCssSize = match ($paperSize) {
    'F4'     => '215mm 330mm',
    'Letter' => 'letter',
    default  => 'A4',
};

$city        = trim((string) ($doc['city'] ?? '')) ?: (trim((string) ($company['city'] ?? '')) ?: 'Indonesia');
$signerName  = trim((string) ($doc['signer_name'] ?? '')) ?: (trim((string) ($company['director_name'] ?? '')) ?: ($company['signer_name'] ?? $company['name']));
$signerTitle = trim((string) ($doc['signer_title'] ?? '')) ?: (trim((string) ($company['director_title'] ?? '')) ?: ($company['signer_title'] ?? 'Direktur Utama'));

$p2OrgName   = trim((string) ($doc['party_two_name'] ?? '')) ?: 'Pihak Kedua';
$p2RepName   = trim((string) ($doc['party_two_rep_name'] ?? ''));
$p2Role      = trim((string) ($doc['party_two_role'] ?? '')) ?: 'Direktur';

$showStamp   = ! empty($doc['show_stamp']);
$showMaterai = ! empty($doc['show_materai']);
$sigUrl      = $showStamp ? erp_upload_url($doc['signer_signature_image'] ?? null, 'uploads/signatures') : null;
$stampUrl    = $showStamp ? erp_upload_url($company['stamp_image'] ?? null, 'uploads/stamps') : null;

$isOfferLetter = ($doc['category'] ?? '') === 'offer';
?>

<style>
  @media print {
    @page { size: <?= $pageCssSize ?>; margin: 14mm 18mm; }
  }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 erp-no-print">
  <div class="d-flex gap-2">
    <a href="<?= base_url('admin/documents') ?>" class="btn btn-outline-secondary btn-sm"><?= erp_icon('arrow-left', 14) ?> Kembali ke Arsip</a>
    <?php if (erp_can('documents.manage')): ?>
      <a href="<?= base_url('admin/documents/form/' . $doc['id']) ?>" class="btn btn-outline-secondary btn-sm"><?= erp_icon('edit', 14) ?> Edit di Editor Kertas</a>
    <?php endif; ?>
  </div>
  <div class="d-flex align-items-center gap-2">
    <span class="badge bg-light text-dark border" style="font-weight: 500;">Kertas: <?= esc($paperSize) ?> · <?= $fontFam === 'serif' ? 'Times Serif' : 'Inter Sans' ?></span>
    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()"><?= erp_icon('printer', 14) ?> Cetak / Simpan PDF</button>
  </div>
</div>

<div class="erp-paper-sheet erp-paper-sheet--<?= esc($paperSize) ?> erp-paper-font--<?= esc($fontFam) ?> erp-doc-sheet">
  <?= view('components/letterhead', ['company' => $company]) ?>

  <?php if (! $isOfferLetter): ?>
    <div class="text-center mb-3">
      <h1 class="erp-doc-title mb-1">
        <?= esc($doc['title']) ?>
      </h1>
      <div class="erp-doc-number">
        Nomor: <?= esc($doc['doc_number']) ?>
      </div>
    </div>
  <?php endif; ?>

  <div class="erp-doc-body mb-4">
    <?= $doc['rendered_body'] ?>
  </div>

  <?php if ($sigMode === 'dual'): ?>
    <div class="row mt-4 pt-2 text-center erp-doc-signatures">
      <div class="col-6">
        <div>PIHAK PERTAMA</div>
        <div class="fw-semibold"><?= esc($company['legal_name'] ?: $company['name']) ?></div>
        <div class="erp-doc-sig-stage">
          <?php if ($showMaterai): ?>
            <span class="erp-doc-materai">Meterai<br>Rp10.000</span>
          <?php endif; ?>
          <?php if ($stampUrl): ?>
            <img src="<?= esc($stampUrl) ?>" alt="Stempel" class="erp-doc-sig-stage__stamp">
          <?php endif; ?>
          <?php if ($sigUrl): ?>
            <img src="<?= esc($sigUrl) ?>" alt="Tanda Tangan" class="erp-doc-sig-stage__img">
          <?php endif; ?>
        </div>
        <div class="fw-bold"><?= esc($signerName) ?></div>
        <div style="font-size: 0.92em;"><?= esc($signerTitle) ?></div>
      </div>
      <div class="col-6">
        <div>PIHAK KEDUA</div>
        <div class="fw-semibold"><?= esc($p2OrgName) ?></div>
        <div class="erp-doc-sig-stage">
          <?php if ($showMaterai): ?>
            <span class="erp-doc-materai">Meterai<br>Rp10.000</span>
          <?php endif; ?>
        </div>
        <?php if ($p2RepName !== ''): ?>
          <div class="fw-bold"><?= esc($p2RepName) ?></div>
        <?php else: ?>
          <div class="fw-semibold" style="color: #64748b;">(........................................)</div>
        <?php endif; ?>
        <div style="font-size: 0.92em;"><?= esc($p2Role) ?></div>
      </div>
    </div>
  <?php else: ?>
    <div class="row mt-4 pt-2 erp-doc-signatures">
      <div class="col-7"></div>
      <div class="col-5 text-center">
        <div><?= esc($city) ?>, <?= esc(\Modules\Documents\Services\DocumentTemplateService::formatIndonesianDate($doc['issue_date'])) ?></div>
        <div class="fw-semibold"><?= esc($company['legal_name'] ?: $company['name']) ?></div>
        <div class="erp-doc-sig-stage">
          <?php if ($stampUrl): ?>
            <img src="<?= esc($stampUrl) ?>" alt="Stempel" class="erp-doc-sig-stage__stamp">
          <?php endif; ?>
          <?php if ($sigUrl): ?>
            <img src="<?= esc($sigUrl) ?>" alt="Tanda Tangan" class="erp-doc-sig-stage__img">
          <?php endif; ?>
        </div>
        <div class="fw-bold"><?= esc($signerName) ?></div>
        <div style="font-size: 0.92em;"><?= esc($signerTitle) ?></div>
      </div>
    </div>
  <?php endif; ?>

  <?php if (! empty($company['footer_note'])): ?>
    <div class="mt-4 pt-2 border-top text-center" style="border-color: #cbd5e1 !important; font-size: 8.5pt; color: #475569;">
      <?= esc($company['footer_note']) ?>
    </div>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>
