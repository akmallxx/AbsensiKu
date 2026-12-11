<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="<?= base_url('assets/quill/quill.snow.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/erp-document-paper.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/erp-document-paper.css') ?: '1' ?>">

<?php
$editSchema  = ! empty($editing['fields_schema_json']) ? (json_decode((string) $editing['fields_schema_json'], true) ?: []) : [];
$editPaper   = $editing['paper_size'] ?? 'A4';
$editFont    = $editing['font_family'] ?? 'serif';
$editSig     = $editing['signature_mode'] ?? 'dual';
$company     = erp_company();
?>

<div class="row g-3 align-items-start">
  <div class="col-lg-4">
    <div class="erp-panel mb-3">
      <div class="erp-panel__header"><h2 class="erp-panel__title">Daftar Template (<?= count($templates) ?>)</h2></div>
      <div class="erp-table-wrap">
        <table class="erp-table">
          <thead><tr><th>Template</th><th>Kertas</th><th class="text-end">Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($templates as $t): ?>
              <tr>
                <td>
                  <div class="fw-medium"><?= esc($t['name']) ?></div>
                  <div class="code-id" style="font-size: 11.5px; color: var(--erp-text-muted);"><?= esc($t['code']) ?> · <?= esc($t['number_prefix']) ?></div>
                </td>
                <td style="font-size: 12px;"><?= esc($t['paper_size'] ?? 'A4') ?></td>
                <td class="text-end">
                  <div class="d-inline-flex gap-1">
                    <a href="<?= base_url('admin/documents/form?template_id=' . $t['id']) ?>" class="btn btn-outline-secondary btn-sm">Pakai</a>
                    <a href="<?= base_url('admin/documents/templates?edit=' . $t['id']) ?>" class="btn-icon" title="Edit Template"><?= erp_icon('edit', 14) ?></a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title"><?= $editing ? 'Edit Metadata Template' : 'Buat Template Baru' ?></h2></div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('admin/documents/templates/save/' . ($editing['id'] ?? '')) ?>" id="tpl-builder-form">
          <?= csrf_field() ?>
          <input type="hidden" name="body_html" id="tpl-body-hidden" value="<?= esc($editing['body_html'] ?? '<p>Pada hari ini tanggal <strong>{{issue_date}}</strong>...</p>') ?>">

          <div class="row g-2 mb-2">
            <div class="col-4">
              <label class="form-label">Kode</label>
              <input type="text" name="code" class="form-control form-control-sm code-id" value="<?= esc($editing['code'] ?? '') ?>" placeholder="Otomatis">
            </div>
            <div class="col-5">
              <label class="form-label">Nama <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control form-control-sm" value="<?= esc($editing['name'] ?? '') ?>" required>
            </div>
            <div class="col-3">
              <label class="form-label">Prefix</label>
              <input type="text" name="number_prefix" class="form-control form-control-sm code-id" value="<?= esc($editing['number_prefix'] ?? 'DOC/') ?>">
            </div>
          </div>

          <div class="row g-2 mb-2">
            <div class="col-4">
              <label class="form-label">Kategori</label>
              <?php $eCat = $editing['category'] ?? 'custom'; ?>
              <select name="category" class="form-select form-select-sm">
                <option value="mou" <?= $eCat === 'mou' ? 'selected' : '' ?>>MoU</option>
                <option value="agreement" <?= $eCat === 'agreement' ? 'selected' : '' ?>>PKS</option>
                <option value="offer" <?= $eCat === 'offer' ? 'selected' : '' ?>>Penawaran</option>
                <option value="hr_letter" <?= $eCat === 'hr_letter' ? 'selected' : '' ?>>Surat HR</option>
                <option value="handover" <?= $eCat === 'handover' ? 'selected' : '' ?>>BAST</option>
                <option value="custom" <?= $eCat === 'custom' ? 'selected' : '' ?>>Kustom</option>
              </select>
            </div>
            <div class="col-8">
              <label class="form-label">Judul Default Dokumen</label>
              <input type="text" name="default_title" id="tpl-default-title" class="form-control form-control-sm" value="<?= esc($editing['default_title'] ?? '') ?>" placeholder="SURAT PERJANJIAN ...">
            </div>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-4">
              <label class="form-label">Kertas</label>
              <select name="paper_size" id="tpl-paper-size" class="form-select form-select-sm">
                <option value="A4" <?= $editPaper === 'A4' ? 'selected' : '' ?>>A4</option>
                <option value="F4" <?= $editPaper === 'F4' ? 'selected' : '' ?>>F4</option>
                <option value="Letter" <?= $editPaper === 'Letter' ? 'selected' : '' ?>>Letter</option>
              </select>
            </div>
            <div class="col-4">
              <label class="form-label">Huruf</label>
              <select name="font_family" id="tpl-font-family" class="form-select form-select-sm">
                <option value="serif" <?= $editFont === 'serif' ? 'selected' : '' ?>>Serif</option>
                <option value="sans" <?= $editFont === 'sans' ? 'selected' : '' ?>>Sans</option>
              </select>
            </div>
            <div class="col-4">
              <label class="form-label">Tanda Tangan</label>
              <select name="signature_mode" class="form-select form-select-sm">
                <option value="dual" <?= $editSig === 'dual' ? 'selected' : '' ?>>2 Pihak</option>
                <option value="single" <?= $editSig === 'single' ? 'selected' : '' ?>>1 Pihak</option>
              </select>
            </div>
          </div>

          <!-- Dynamic Form Fields Builder -->
          <div class="border-top pt-2 mb-3" style="border-color: var(--erp-border) !important;">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="fw-semibold" style="font-size: 12px;">Field Isian Khusus Template</span>
              <button type="button" id="btn-add-schema-field" class="btn btn-outline-secondary btn-sm" style="font-size: 11.5px;">+ Tambah Field</button>
            </div>
            <div id="schema-fields-list" class="vstack gap-2"></div>
          </div>

          <div class="d-flex justify-content-end gap-2">
            <?php if ($editing): ?>
              <a href="<?= base_url('admin/documents/templates') ?>" class="btn btn-outline-secondary btn-sm">Batal Edit</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><?= erp_icon('check', 14) ?> Simpan Template</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Right: Word Paper Template Designer -->
  <div class="col-lg-8">
    <div class="erp-panel mb-2">
      <div class="erp-panel__body py-2 px-3 d-flex flex-wrap align-items-center gap-1">
        <span style="font-size: 12px; color: var(--erp-text-muted); margin-right: 4px;">Sisipkan Variabel:</span>
        <?php
          $baseVars = [
              'doc_number' => 'No. Surat', 'issue_date' => 'Tgl Terbit', 'issue_day_date' => 'Hari & Tgl',
              'effective_date' => 'Tgl Berlaku', 'end_date' => 'Tgl Berakhir', 'company_name' => 'Perusahaan',
              'director_name' => 'Direktur', 'signer_name' => 'Penandatangan', 'company_bank_info' => 'Rek. Bank',
              'partner_name' => 'Pihak Kedua', 'party_two_rep_name' => 'Wakil P2', 'partner_role' => 'Jabatan P2',
              'partner_address' => 'Alamat P2', 'contract_value' => 'Nilai Kontrak', 'city' => 'Kota',
          ];
        ?>
        <?php foreach ($baseVars as $vk => $vl): ?>
          <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 var-chip" data-var="{{<?= esc($vk) ?>}}" style="font-size: 11px;">
            + <?= esc($vl) ?>
          </button>
        <?php endforeach; ?>
        <span id="custom-var-chips" class="d-inline-flex flex-wrap gap-1"></span>
      </div>
    </div>

    <div class="erp-word-desk">
      <div class="erp-word-toolbar-wrap">
        <div id="tpl-quill-toolbar">
          <span class="ql-formats">
            <select class="ql-header"><option selected></option><option value="2"></option><option value="3"></option></select>
          </span>
          <span class="ql-formats">
            <button class="ql-bold"></button><button class="ql-italic"></button><button class="ql-underline"></button>
          </span>
          <span class="ql-formats">
            <button class="ql-list" value="ordered"></button><button class="ql-list" value="bullet"></button>
            <button class="ql-indent" value="-1"></button><button class="ql-indent" value="+1"></button>
          </span>
          <span class="ql-formats"><select class="ql-align"></select></span>
          <span class="ql-formats"><button class="ql-clean"></button></span>
        </div>
      </div>

      <div class="erp-word-scroll">
        <div id="tpl-paper-sheet" class="erp-paper-sheet erp-paper-sheet--<?= esc($editPaper) ?> erp-paper-font--<?= esc($editFont) ?>">
          <?= view('components/letterhead', ['company' => $company]) ?>
          <div class="text-center mb-3">
            <div id="tpl-live-title" class="erp-doc-title mb-1"><?= esc($editing['default_title'] ?? 'JUDUL TEMPLATE DOKUMEN') ?></div>
            <div class="erp-doc-number">Nomor: {{doc_number}}</div>
          </div>
          <div id="tpl-quill-editor" class="erp-paper-editor"></div>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/quill/quill.js') ?>"></script>
<script>
  (function () {
    const quill = new Quill('#tpl-quill-editor', {
      theme: 'snow',
      modules: { toolbar: '#tpl-quill-toolbar', table: true },
      placeholder: 'Susun format isi template dokumen formal di atas kertas ini...'
    });

    const hiddenBody = document.getElementById('tpl-body-hidden');
    quill.clipboard.dangerouslyPasteHTML(hiddenBody.value);

    quill.on('text-change', () => {
      hiddenBody.value = quill.getSemanticHTML ? quill.getSemanticHTML() : quill.root.innerHTML;
    });

    document.getElementById('tpl-builder-form').addEventListener('submit', () => {
      hiddenBody.value = quill.getSemanticHTML ? quill.getSemanticHTML() : quill.root.innerHTML;
    });

    const paperSel = document.getElementById('tpl-paper-size');
    const fontSel = document.getElementById('tpl-font-family');
    const sheet = document.getElementById('tpl-paper-sheet');
    function syncPaper() {
      sheet.className = `erp-paper-sheet erp-paper-sheet--${paperSel.value} erp-paper-font--${fontSel.value}`;
    }
    paperSel.addEventListener('change', syncPaper);
    fontSel.addEventListener('change', syncPaper);

    document.getElementById('tpl-default-title').addEventListener('input', (e) => {
      document.getElementById('tpl-live-title').textContent = e.target.value || 'JUDUL TEMPLATE DOKUMEN';
    });

    function insertVar(token) {
      const range = quill.getSelection(true);
      const pos = range ? range.index : quill.getLength() - 1;
      quill.insertText(pos, token, 'user');
      quill.setSelection(pos + token.length);
    }

    document.querySelectorAll('.var-chip').forEach(btn => {
      btn.addEventListener('click', () => insertVar(btn.dataset.var));
    });

    // Dynamic schema builder
    const listEl = document.getElementById('schema-fields-list');
    const customChips = document.getElementById('custom-var-chips');
    const initSchema = <?= json_encode($editSchema, JSON_UNESCAPED_UNICODE) ?>;

    function refreshCustomChips() {
      customChips.innerHTML = '';
      listEl.querySelectorAll('.schema-row').forEach(row => {
        const key = row.querySelector('input[name="schema_key[]"]').value.trim();
        const lbl = row.querySelector('input[name="schema_label[]"]').value.trim();
        if (key) {
          const b = document.createElement('button');
          b.type = 'button';
          b.className = 'btn btn-outline-primary btn-sm py-0 px-2';
          b.style.fontSize = '11px';
          b.textContent = `+ ${lbl || key}`;
          b.addEventListener('click', () => insertVar(`{{${key}}}`));
          customChips.appendChild(b);
        }
      });
    }

    function addSchemaRow(item = {}) {
      const row = document.createElement('div');
      row.className = 'p-2 border rounded-1 schema-row';
      row.style.borderColor = 'var(--erp-border)';
      row.style.background = 'var(--erp-surface-subtle)';
      row.innerHTML = `
        <div class="row g-1 mb-1">
          <div class="col-6"><input type="text" name="schema_label[]" class="form-control form-control-sm" placeholder="Label (mis: Lingkup)" value=""></div>
          <div class="col-4"><input type="text" name="schema_key[]" class="form-control form-control-sm code-id" placeholder="key_variabel" value=""></div>
          <div class="col-2 text-end"><button type="button" class="btn btn-outline-danger btn-sm w-100 px-0">×</button></div>
        </div>
        <div class="row g-1">
          <div class="col-4">
            <select name="schema_type[]" class="form-select form-select-sm">
              <option value="text">Teks</option>
              <option value="textarea">Paragraf</option>
              <option value="date">Tanggal</option>
              <option value="number">Angka</option>
            </select>
          </div>
          <div class="col-8"><input type="text" name="schema_default[]" class="form-control form-control-sm" placeholder="Nilai default (opsional)" value=""></div>
        </div>
      `;
      const lblIn = row.querySelector('input[name="schema_label[]"]');
      const keyIn = row.querySelector('input[name="schema_key[]"]');
      const typeSel = row.querySelector('select[name="schema_type[]"]');
      const defIn = row.querySelector('input[name="schema_default[]"]');
      lblIn.value = item.label || '';
      keyIn.value = item.key || '';
      typeSel.value = item.type || 'text';
      defIn.value = item.default || '';

      lblIn.addEventListener('input', () => {
        if (!item.key && !keyIn.dataset.edited) {
          keyIn.value = lblIn.value.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '');
        }
        refreshCustomChips();
      });
      keyIn.addEventListener('input', () => { keyIn.dataset.edited = '1'; refreshCustomChips(); });
      row.querySelector('button').addEventListener('click', () => { row.remove(); refreshCustomChips(); });

      listEl.appendChild(row);
      refreshCustomChips();
    }

    document.getElementById('btn-add-schema-field').addEventListener('click', () => addSchemaRow());
    initSchema.forEach(s => addSchemaRow(s));
  })();
</script>
<?= $this->endSection() ?>
