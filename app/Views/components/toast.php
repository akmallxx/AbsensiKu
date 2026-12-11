<?php
$toastSuccess = session()->getFlashdata('success') ?: (session()->getFlashdata('saIcon') === 'success' ? session()->getFlashdata('saTitle') : null);
$toastError   = session()->getFlashdata('error') ?: session()->getFlashdata('pesan') ?: (session()->getFlashdata('saIcon') === 'error' ? (session()->getFlashdata('saText') ?: session()->getFlashdata('saTitle')) : null);
?>
<?php if ($toastSuccess || $toastError): ?>
<div
  x-data="{ show: true }"
  x-init="setTimeout(() => show = false, 4500)"
  x-show="show"
  x-cloak
  class="erp-toast <?= $toastError ? 'erp-toast--error' : 'erp-toast--success' ?> erp-no-print"
  role="status">
  <div style="color: <?= $toastError ? 'var(--erp-danger)' : 'var(--erp-success)' ?>; margin-top: 1px;">
    <?= erp_icon($toastError ? 'alert-circle' : 'check-circle', 18) ?>
  </div>
  <div class="flex-grow-1" style="font-size: 13px; color: var(--erp-text);">
    <?= esc($toastError ?: $toastSuccess) ?>
  </div>
  <button type="button" class="btn-icon" style="width: 22px; height: 22px;" @click="show = false" aria-label="Tutup">
    <?= erp_icon('x', 14) ?>
  </button>
</div>
<?php endif; ?>
