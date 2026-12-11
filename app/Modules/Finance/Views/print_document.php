<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<style>
  @media print {
    @page { size: A4; margin: 14mm 18mm; }
    .erp-doc-sheet { border: none !important; box-shadow: none !important; padding: 0 !important; max-width: 100% !important; }
  }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 erp-no-print">
  <a href="<?= base_url('admin/finance/invoices') ?>" class="btn btn-outline-secondary btn-sm"><?= erp_icon('arrow-left', 14) ?> Kembali ke Billing</a>
  <button type="button" class="btn btn-primary btn-sm" onclick="window.print()"><?= erp_icon('printer', 14) ?> Cetak / Simpan PDF</button>
</div>

<?php
$isInvoice   = $docType === 'invoice';
$docNo       = $isInvoice ? $doc['invoice_no'] : $doc['bill_no'];
$issueDate   = $isInvoice ? $doc['issue_date'] : $doc['bill_date'];
$remaining   = max(0.0, (float) $doc['total_amount'] - (float) $doc['paid_amount']);
$city        = trim((string) ($company['city'] ?? '')) ?: 'Indonesia';
$signerRow   = $signer ?? erp_default_signer('finance');
$signerName  = trim((string) ($signerRow['name'] ?? '')) ?: (trim((string) ($company['director_name'] ?? '')) ?: ($company['signer_name'] ?? ($company['name'] ?? 'Finance')));
$signerTitle = trim((string) ($signerRow['title'] ?? '')) ?: (trim((string) ($company['director_title'] ?? '')) ?: ($company['signer_title'] ?? 'Finance & Accounting'));
$sigUrl      = erp_upload_url($signerRow['signature_image'] ?? null, 'uploads/signatures');
$hasBank     = ! empty($company['bank_name']) || ! empty($company['bank_account_no']);
?>

<div class="erp-panel erp-doc-sheet" style="max-width: 820px; margin: 0 auto;">
  <div class="erp-panel__body p-4 p-md-5">
    <?= view('components/letterhead', [
        'company' => $company,
        'docMeta' => [
            'label'  => $isInvoice ? 'INVOICE PENJUALAN' : 'TAGIHAN VENDOR',
            'number' => $docNo,
            'date'   => 'Terbit: ' . erp_date($issueDate),
        ],
    ]) ?>

    <div class="row g-3 pb-3 mb-4 border-bottom" style="border-color: var(--erp-border) !important;">
      <div class="col-6">
        <div class="text-uppercase fw-semibold mb-1" style="font-size: 11px; color: var(--erp-text-muted);">
          <?= $isInvoice ? 'Ditagihkan Kepada' : 'Dari Pemasok / Vendor' ?>
        </div>
        <div class="fw-semibold" style="font-size: 14.5px;"><?= esc($doc['partner_name']) ?></div>
        <?php if (! empty($doc['partner_pic_name'])): ?>
          <div style="font-size: 12.5px; color: var(--erp-text-secondary);">
            Up. <?= esc($doc['partner_pic_name']) ?><?= ! empty($doc['partner_pic_title']) ? ' (' . esc($doc['partner_pic_title']) . ')' : '' ?>
          </div>
        <?php endif; ?>
        <?php if (! empty($doc['partner_address'])): ?>
          <div style="font-size: 12.5px; color: var(--erp-text-secondary);"><?= esc($doc['partner_address']) ?></div>
        <?php endif; ?>
        <?php if (! empty($doc['partner_email']) || ! empty($doc['partner_phone'])): ?>
          <div style="font-size: 12px; color: var(--erp-text-muted);">
            <?= esc(implode(' · ', array_filter([$doc['partner_email'] ?? null, $doc['partner_phone'] ?? null]))) ?>
          </div>
        <?php endif; ?>
        <?php if (! empty($doc['partner_tax_id'])): ?>
          <div class="code-id" style="font-size: 12px; color: var(--erp-text-muted);">NPWP: <?= esc($doc['partner_tax_id']) ?></div>
        <?php endif; ?>
      </div>
      <div class="col-6 text-end">
        <div style="font-size: 12px; color: var(--erp-text-muted);">Tanggal Jatuh Tempo</div>
        <div class="fw-semibold tnum mb-2"><?= erp_date($doc['due_date']) ?></div>
        <div><?= erp_status_tag($doc['status']) ?></div>
      </div>
    </div>

    <div class="mb-4">
      <table class="erp-table">
        <thead>
          <tr>
            <th>Deskripsi / Keterangan</th>
            <th class="text-end">Total Tagihan</th>
            <th class="text-end">Sudah Dibayar</th>
            <th class="text-end">Sisa Tagihan</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><?= esc($doc['notes'] ?: ($isInvoice ? 'Tagihan jasa / produk sesuai kesepakatan' : 'Tagihan pengadaan / vendor')) ?></td>
            <td class="text-end tnum"><?= esc(erp_rupiah($doc['total_amount'])) ?></td>
            <td class="text-end tnum"><?= esc(erp_rupiah($doc['paid_amount'])) ?></td>
            <td class="text-end tnum fw-semibold"><?= esc(erp_rupiah($remaining)) ?></td>
          </tr>
        </tbody>
      </table>
    </div>

    <?php if (! empty($payments)): ?>
      <div class="mb-4">
        <div class="text-uppercase fw-semibold mb-2" style="font-size: 11px; color: var(--erp-text-muted);">Riwayat Pembayaran</div>
        <table class="erp-table">
          <thead>
            <tr><th>No. Pembayaran</th><th>Tanggal</th><th>Metode</th><th class="text-end">Nominal</th></tr>
          </thead>
          <tbody>
            <?php foreach ($payments as $pm): ?>
              <tr>
                <td class="code-id"><?= esc($pm['payment_no']) ?></td>
                <td class="tnum"><?= erp_date($pm['payment_date']) ?></td>
                <td><?= esc($pm['method']) ?></td>
                <td class="text-end tnum"><?= esc(erp_rupiah($pm['amount'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <div class="row mt-4 pt-3 align-items-end">
      <div class="col-7">
        <?php if ($isInvoice && $hasBank): ?>
          <div class="p-2 mb-2 rounded-1" style="background: var(--erp-surface-subtle); border: 1px solid var(--erp-border); font-size: 12px;">
            <div class="fw-semibold mb-1" style="color: #0f172a;">Pembayaran Transfer Resmi</div>
            <div>Bank: <strong><?= esc($company['bank_name'] ?? '-') ?></strong></div>
            <div>No. Rekening: <strong class="code-id"><?= esc($company['bank_account_no'] ?? '-') ?></strong></div>
            <?php if (! empty($company['bank_account_name'])): ?>
              <div>Atas Nama: <strong><?= esc($company['bank_account_name']) ?></strong></div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
        <?php if (! empty($company['footer_note'])): ?>
          <div style="font-size: 11.5px; color: var(--erp-text-muted);"><?= esc($company['footer_note']) ?></div>
        <?php endif; ?>
      </div>
      <div class="col-5 text-center">
        <div style="font-size: 12.5px; color: var(--erp-text-secondary);"><?= esc($city) ?>, <?= erp_date($issueDate) ?></div>
        <div style="font-size: 12.5px; font-weight: 600; margin-top: 2px;"><?= esc($company['legal_name'] ?: $company['name']) ?></div>
        <div style="height: 60px; display: flex; align-items: center; justify-content: center;">
          <?php if ($sigUrl): ?>
            <img src="<?= esc($sigUrl) ?>" alt="Tanda Tangan" style="max-height: 54px; max-width: 140px; object-fit: contain;">
          <?php endif; ?>
        </div>
        <div class="fw-bold" style="font-size: 13px;"><?= esc($signerName) ?></div>
        <div style="font-size: 12px; color: var(--erp-text-muted);"><?= esc($signerTitle) ?></div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
