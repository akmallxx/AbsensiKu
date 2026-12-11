<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<?php
$catLabels = [
    'mou'       => 'MoU / Kesepahaman',
    'agreement' => 'Perjanjian Kerja Sama',
    'offer'     => 'Surat Penawaran',
    'hr_letter' => 'Surat HR / Keterangan',
    'handover'  => 'Berita Acara (BAST)',
    'custom'    => 'Dokumen Kustom',
];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div class="d-flex flex-wrap gap-2">
    <?php if (erp_can_any(['documents.letterhead', 'org.manage'])): ?>
      <a href="<?= base_url('admin/documents/letterhead') ?>" class="btn btn-outline-secondary btn-sm">
        <?= erp_icon('sliders', 14) ?> Pengaturan Kop Surat
      </a>
    <?php endif; ?>
    <?php if (erp_can('documents.manage')): ?>
      <a href="<?= base_url('admin/documents/templates') ?>" class="btn btn-outline-secondary btn-sm">
        <?= erp_icon('layers', 14) ?> Kelola Template (<?= count($templates) ?>)
      </a>
    <?php endif; ?>
  </div>
  <?php if (erp_can('documents.manage')): ?>
    <a href="<?= base_url('admin/documents/form') ?>" class="btn btn-primary btn-sm">
      <?= erp_icon('plus', 14) ?> Buat Dokumen Resmi
    </a>
  <?php endif; ?>
</div>

<div class="erp-panel">
  <div class="erp-toolbar">
    <form method="get" action="<?= base_url('admin/documents') ?>" class="erp-toolbar__filters">
      <input type="text" name="q" value="<?= esc($q ?? '') ?>" class="form-control form-control-sm" style="width: 220px;" placeholder="Cari nomor, judul, mitra...">
      <select name="category" class="form-select form-select-sm" style="width: 190px;">
        <option value="">Semua Jenis Dokumen</option>
        <?php foreach ($catLabels as $k => $lbl): ?>
          <option value="<?= esc($k) ?>" <?= ($category ?? '') === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-outline-secondary btn-sm"><?= erp_icon('filter', 13) ?> Filter</button>
    </form>
  </div>

  <?php if ($documents === []): ?>
    <?= view('components/empty_state', [
        'emptyIcon'        => 'file-text',
        'emptyTitle'       => 'Belum ada dokumen formal',
        'emptyDesc'        => 'Buat MoU, Perjanjian Kerja Sama (PKS), Surat Penawaran, atau Surat Keterangan dengan kop resmi perusahaan.',
        'emptyActionUrl'   => erp_can('documents.manage') ? base_url('admin/documents/form') : null,
        'emptyActionLabel' => 'Buat Dokumen Baru',
    ]) ?>
  <?php else: ?>
    <div class="erp-table-wrap">
      <table class="erp-table">
        <thead>
          <tr>
            <th>Nomor Dokumen</th>
            <th>Judul &amp; Jenis</th>
            <th>Pihak Kedua / Tujuan</th>
            <th>Tanggal Terbit</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($documents as $d): ?>
            <tr>
              <td class="code-id"><?= esc($d['doc_number']) ?></td>
              <td>
                <div class="fw-medium"><?= esc($d['title']) ?></div>
                <div style="font-size: 12px; color: var(--erp-text-muted);"><?= esc($catLabels[$d['category']] ?? $d['category']) ?></div>
              </td>
              <td>
                <div><?= esc($d['party_two_name'] ?: '—') ?></div>
                <?php if (! empty($d['party_two_role'])): ?>
                  <div style="font-size: 12px; color: var(--erp-text-muted);"><?= esc($d['party_two_role']) ?></div>
                <?php endif; ?>
              </td>
              <td class="tnum"><?= erp_date($d['issue_date']) ?></td>
              <td><?= erp_status_tag($d['status']) ?></td>
              <td class="text-end">
                <div class="d-inline-flex align-items-center gap-1">
                  <a href="<?= base_url('admin/documents/print/' . $d['id']) ?>" class="btn btn-outline-secondary btn-sm"><?= erp_icon('printer', 13) ?> Cetak</a>
                  <?php if (erp_can('documents.manage')): ?>
                    <a href="<?= base_url('admin/documents/form/' . $d['id']) ?>" class="btn-icon" title="Edit"><?= erp_icon('edit', 14) ?></a>
                    <button
                      type="button"
                      class="btn-icon text-danger"
                      title="Hapus"
                      @click="$dispatch('erp-confirm', {
                        title: 'Hapus Dokumen',
                        message: 'Hapus dokumen <?= esc($d['doc_number'], 'js') ?>?',
                        confirmLabel: 'Hapus',
                        tone: 'danger',
                        actionUrl: '<?= base_url('admin/documents/delete/' . $d['id']) ?>'
                      })">
                      <?= erp_icon('trash', 14) ?>
                    </button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>
