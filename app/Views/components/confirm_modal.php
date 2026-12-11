<div
  x-data="{
    open: false,
    title: 'Konfirmasi Tindakan',
    message: 'Tindakan ini tidak dapat dibatalkan.',
    confirmLabel: 'Lanjutkan',
    tone: 'danger',
    actionUrl: '',
    show(detail) {
      this.title = detail.title || 'Konfirmasi Tindakan';
      this.message = detail.message || 'Apakah Anda yakin ingin melanjutkan?';
      this.confirmLabel = detail.confirmLabel || 'Ya, Lanjutkan';
      this.tone = detail.tone || 'danger';
      this.actionUrl = detail.actionUrl || '';
      this.open = true;
    }
  }"
  @erp-confirm.window="show($event.detail)"
  @keydown.escape.window="open = false"
  x-show="open"
  x-cloak
  class="erp-modal-backdrop erp-no-print"
  role="dialog"
  aria-modal="true">
  <div class="erp-modal-box" @click.outside="open = false">
    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
      <h2 class="h6 fw-semibold mb-0" x-text="title"></h2>
      <button type="button" class="btn-icon" @click="open = false" aria-label="Tutup">
        <?= erp_icon('x', 16) ?>
      </button>
    </div>
    <p class="mb-4" style="font-size: 13.5px; color: var(--erp-text-secondary);" x-text="message"></p>
    <form :action="actionUrl" method="post" class="d-flex justify-content-end gap-2">
      <?= csrf_field() ?>
      <button type="button" class="btn btn-outline-secondary btn-sm" @click="open = false">Batal</button>
      <button
        type="submit"
        class="btn btn-sm"
        :class="tone === 'primary' ? 'btn-primary' : 'btn-danger'"
        x-text="confirmLabel"></button>
    </form>
  </div>
</div>
