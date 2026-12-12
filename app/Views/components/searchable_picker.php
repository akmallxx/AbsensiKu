<?php
/**
 * Reusable Ctrl+K-style Searchable Picker Modal replacing long <select> dropdowns.
 *
 * Expected vars:
 * - string $name
 * - array  $items  Each item: ['value' => string|int, 'label' => string, 'sub' => ?string, 'badge' => ?string, 'meta' => ?array]
 * Optional vars:
 * - string|int|null $value
 * - string $id
 * - string $placeholder
 * - string $searchPlaceholder
 * - string $modalTitle
 * - bool   $required
 * - string $size ('sm'|'')
 */
$pickerId          = $id ?? ('picker_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $name) . '_' . substr(md5($name . mt_rand()), 0, 6));
$selectedVal       = isset($value) ? (string) $value : '';
$placeholderText   = $placeholder ?? '-- Pilih Data --';
$searchHolderText  = $searchPlaceholder ?? 'Ketik untuk mencari...';
$dialogTitle       = $modalTitle ?? 'Cari & Pilih Data';
$isRequired        = ! empty($required);
$sizeClass         = ($size ?? '') === 'sm' ? 'form-control-sm' : '';
$normalizedItems   = array_values(array_map(static function ($it) {
    return [
        'value' => (string) ($it['value'] ?? ''),
        'label' => (string) ($it['label'] ?? ''),
        'sub'   => (string) ($it['sub'] ?? ''),
        'badge' => (string) ($it['badge'] ?? ''),
        'meta'  => $it['meta'] ?? [],
    ];
}, $items ?? []));
?>
<div
  class="position-relative"
  x-data="{
    open: false,
    query: '',
    activeIdx: 0,
    selectedValue: <?= htmlspecialchars(json_encode($selectedVal), ENT_QUOTES, 'UTF-8') ?>,
    items: <?= htmlspecialchars(json_encode($normalizedItems, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>,
    get selectedItem() {
      return this.items.find(i => i.value === String(this.selectedValue)) || null;
    },
    get filtered() {
      const q = this.query.trim().toLowerCase();
      if (!q) return this.items.slice(0, 60);
      return this.items.filter(i => (i.label + ' ' + i.sub + ' ' + i.badge).toLowerCase().includes(q)).slice(0, 60);
    },
    openModal() {
      this.open = true;
      this.query = '';
      this.activeIdx = 0;
      this.$nextTick(() => this.$refs.searchInput?.focus());
    },
    pick(item) {
      this.selectedValue = item ? item.value : '';
      this.open = false;
      this.$nextTick(() => {
        const el = this.$refs.hiddenInput;
        if (el) {
          el.dataset.meta = item ? JSON.stringify(item.meta || {}) : '{}';
          el.dispatchEvent(new CustomEvent('picker-change', { bubbles: true, detail: item }));
          el.dispatchEvent(new Event('change', { bubbles: true }));
        }
      });
    },
    move(delta) {
      const len = this.filtered.length;
      if (len === 0) return;
      this.activeIdx = (this.activeIdx + delta + len) % len;
    },
    pickActive() {
      if (this.filtered.length > 0) {
        this.pick(this.filtered[this.activeIdx] || this.filtered[0]);
      }
    }
  }"
  @keydown.escape.window="if (open) open = false">

  <input
    type="hidden"
    x-ref="hiddenInput"
    id="<?= esc($pickerId) ?>"
    name="<?= esc($name) ?>"
    :value="selectedValue">

  <?php if ($isRequired): ?>
    <input
      type="text"
      tabindex="-1"
      :value="selectedValue"
      required
      aria-hidden="true"
      oninvalid="this.setCustomValidity('Silakan pilih data terlebih dahulu')"
      oninput="this.setCustomValidity('')"
      style="position: absolute; opacity: 0; height: 1px; width: 1px; pointer-events: none; bottom: 0; left: 16px;">
  <?php endif; ?>

  <div class="d-flex align-items-center gap-1">
    <button
      type="button"
      class="form-control <?= esc($sizeClass) ?> d-flex align-items-center justify-content-between text-start gap-2"
      style="cursor: pointer; background: var(--erp-surface);"
      @click="openModal()">
      <span class="text-truncate" :style="{ color: selectedItem ? 'var(--erp-text)' : 'var(--erp-text-muted)' }">
        <template x-if="selectedItem">
          <span>
            <span class="fw-medium" x-text="selectedItem.label"></span>
            <span x-show="selectedItem.sub" style="font-size: 11.5px; color: var(--erp-text-muted);" x-text="' · ' + selectedItem.sub"></span>
          </span>
        </template>
        <template x-if="!selectedItem">
          <span><?= esc($placeholderText) ?></span>
        </template>
      </span>
      <span class="d-inline-flex align-items-center gap-1 flex-shrink-0" style="color: var(--erp-text-muted);">
        <?= erp_icon('search', 14) ?>
      </span>
    </button>

    <?php if (! $isRequired): ?>
      <button
        type="button"
        x-show="selectedValue !== ''"
        x-cloak
        class="btn btn-outline-secondary <?= $sizeClass === 'form-control-sm' ? 'btn-sm' : '' ?>"
        title="Kosongkan pilihan"
        @click="pick(null)">
        <?= erp_icon('x', 13) ?>
      </button>
    <?php endif; ?>
  </div>

  <!-- Searchable Picker Modal (Ctrl+K Style) -->
  <div x-show="open" x-cloak class="erp-modal-backdrop erp-no-print" role="dialog" aria-modal="true" style="z-index: 1060;">
    <div class="erp-modal-box p-0 overflow-hidden" style="max-width: 540px;" @click.outside="open = false">
      <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center" style="border-color: var(--erp-border) !important; background: var(--erp-surface-subtle);">
        <span class="fw-semibold" style="font-size: 12.5px; color: var(--erp-text-secondary);"><?= esc($dialogTitle) ?></span>
        <span class="erp-kbd">Esc</span>
      </div>
      <div class="p-3 border-bottom d-flex align-items-center gap-2" style="border-color: var(--erp-border) !important;">
        <span style="color: var(--erp-text-muted);"><?= erp_icon('search', 16) ?></span>
        <input
          x-ref="searchInput"
          x-model="query"
          type="text"
          class="form-control border-0 p-0 shadow-none"
          placeholder="<?= esc($searchHolderText) ?>"
          @input="activeIdx = 0"
          @keydown.down.prevent="move(1)"
          @keydown.up.prevent="move(-1)"
          @keydown.enter.prevent="pickActive()">
      </div>
      <div style="max-height: 320px; overflow-y: auto; padding: 6px;">
        <template x-for="(item, idx) in filtered" :key="item.value">
          <button
            type="button"
            class="w-100 border-0 text-start d-flex align-items-center justify-content-between gap-2 px-3 py-2 rounded-1"
            :style="{
              background: idx === activeIdx ? 'var(--erp-primary-soft)' : (item.value === String(selectedValue) ? 'var(--erp-surface-subtle)' : 'transparent'),
              color: 'var(--erp-text)',
              cursor: 'pointer'
            }"
            @mouseenter="activeIdx = idx"
            @click="pick(item)">
            <div class="min-w-0">
              <div class="fw-medium text-truncate" style="font-size: 13.5px;" x-text="item.label"></div>
              <div x-show="item.sub" class="text-truncate" style="font-size: 11.5px; color: var(--erp-text-muted);" x-text="item.sub"></div>
            </div>
            <span x-show="item.badge" class="badge bg-light text-dark border flex-shrink-0" style="font-weight: 500; font-size: 11px;" x-text="item.badge"></span>
          </button>
        </template>
        <div x-show="filtered.length === 0" class="px-3 py-4 text-center" style="font-size: 13px; color: var(--erp-text-muted);">
          Data tidak ditemukan.
        </div>
      </div>
    </div>
  </div>
</div>
