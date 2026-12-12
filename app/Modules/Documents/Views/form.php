<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="<?= base_url('assets/quill/quill.snow.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/erp-document-paper.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/erp-document-paper.css') ?: '1' ?>">

<?php
$catLabels = [
    'mou'       => 'MoU / Nota Kesepahaman',
    'agreement' => 'Perjanjian Kerja Sama (PKS)',
    'offer'     => 'Surat Penawaran',
    'hr_letter' => 'Surat Keterangan HR',
    'handover'  => 'Berita Acara Serah Terima',
    'custom'    => 'Dokumen Kustom',
];

$savedCustom = ! empty($doc['custom_fields_json']) ? (json_decode((string) $doc['custom_fields_json'], true) ?: []) : [];
$tplPayload  = [];
foreach ($templates as $t) {
    $tplPayload[(int) $t['id']] = [
        'id'             => (int) $t['id'],
        'category'       => (string) $t['category'],
        'default_title'  => (string) $t['default_title'],
        'number_prefix'  => (string) $t['number_prefix'],
        'paper_size'     => (string) ($t['paper_size'] ?? 'A4'),
        'font_family'    => (string) ($t['font_family'] ?? 'serif'),
        'signature_mode' => (string) ($t['signature_mode'] ?? 'dual'),
        'body_html'      => (string) $t['body_html'],
        'fields_schema'  => json_decode((string) ($t['fields_schema_json'] ?? '[]'), true) ?: [],
    ];
}
$initPaper = old('paper_size', $doc['paper_size'] ?? ($tplPayload[$selectedTplId]['paper_size'] ?? 'A4'));
$initFont  = old('font_family', $doc['font_family'] ?? ($tplPayload[$selectedTplId]['font_family'] ?? 'serif'));
$initSig   = old('signature_mode', $doc['signature_mode'] ?? ($tplPayload[$selectedTplId]['signature_mode'] ?? 'dual'));
?>

<form method="post" action="<?= base_url('admin/documents/save/' . ($doc['id'] ?? '')) ?>" id="doc-generator-form">
  <?= csrf_field() ?>
  <input type="hidden" name="rendered_body" id="rendered-body-input" value="<?= esc(old('rendered_body', $doc['rendered_body'] ?? '')) ?>">

  <div class="row g-3 align-items-start">
    <!-- Left Panel: Metadata, Searchable Pickers & Dynamic Fields -->
    <div class="col-xl-4 col-lg-5">
      <div class="erp-panel mb-3">
        <div class="erp-panel__header">
          <h2 class="erp-panel__title">Pengaturan Dokumen &amp; Kertas</h2>
        </div>
        <div class="erp-panel__body">
          <div class="mb-2">
            <label class="form-label">Template Dokumen</label>
            <select name="template_id" id="tpl-select" class="form-select form-select-sm">
              <?php foreach ($templates as $t): ?>
                <option value="<?= (int) $t['id'] ?>" <?= (int) $selectedTplId === (int) $t['id'] ? 'selected' : '' ?>>
                  <?= esc($t['name']) ?> (<?= esc($t['number_prefix']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="row g-2 mb-2">
            <div class="col-4">
              <label class="form-label">Kertas</label>
              <select name="paper_size" id="paper-size-select" class="form-select form-select-sm">
                <option value="A4" <?= $initPaper === 'A4' ? 'selected' : '' ?>>A4</option>
                <option value="F4" <?= $initPaper === 'F4' ? 'selected' : '' ?>>F4 / Folio</option>
                <option value="Letter" <?= $initPaper === 'Letter' ? 'selected' : '' ?>>Letter</option>
              </select>
            </div>
            <div class="col-4">
              <label class="form-label">Huruf</label>
              <select name="font_family" id="font-family-select" class="form-select form-select-sm">
                <option value="serif" <?= $initFont === 'serif' ? 'selected' : '' ?>>Times (Serif)</option>
                <option value="sans" <?= $initFont === 'sans' ? 'selected' : '' ?>>Inter (Sans)</option>
              </select>
            </div>
            <div class="col-4">
              <label class="form-label">Tanda Tangan</label>
              <select name="signature_mode" id="sig-mode-select" class="form-select form-select-sm">
                <option value="dual" <?= $initSig === 'dual' ? 'selected' : '' ?>>2 Pihak</option>
                <option value="single" <?= $initSig === 'single' ? 'selected' : '' ?>>1 Pihak</option>
              </select>
            </div>
          </div>

          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label">Kategori</label>
              <?php $curCat = old('category', $doc['category'] ?? 'mou'); ?>
              <select name="category" id="doc-category" class="form-select form-select-sm">
                <?php foreach ($catLabels as $k => $lbl): ?>
                  <option value="<?= esc($k) ?>" <?= $curCat === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label">Status</label>
              <?php $curSt = old('status', $doc['status'] ?? 'final'); ?>
              <select name="status" class="form-select form-select-sm">
                <option value="draft" <?= $curSt === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="final" <?= $curSt === 'final' ? 'selected' : '' ?>>Final (Siap Cetak)</option>
                <option value="signed" <?= $curSt === 'signed' ? 'selected' : '' ?>>Ditandatangani</option>
                <option value="archived" <?= $curSt === 'archived' ? 'selected' : '' ?>>Diarsipkan</option>
              </select>
            </div>
          </div>

          <div class="mb-2">
            <label class="form-label">Judul Resmi Dokumen <span class="text-danger">*</span></label>
            <input type="text" name="title" id="doc-title" class="form-control form-control-sm" value="<?= esc(old('title', $doc['title'] ?? '')) ?>" required>
          </div>

          <div class="row g-2 mb-2">
            <div class="col-4">
              <label class="form-label">Tgl Terbit</label>
              <input type="date" name="issue_date" id="doc-issue-date" class="form-control form-control-sm tnum" value="<?= esc(old('issue_date', $doc['issue_date'] ?? date('Y-m-d'))) ?>" required>
            </div>
            <div class="col-4">
              <label class="form-label">Berlaku</label>
              <input type="date" name="effective_date" id="doc-effective-date" class="form-control form-control-sm tnum" value="<?= esc(old('effective_date', $doc['effective_date'] ?? date('Y-m-d'))) ?>">
            </div>
            <div class="col-4">
              <label class="form-label">Berakhir</label>
              <input type="date" name="end_date" id="doc-end-date" class="form-control form-control-sm tnum" value="<?= esc(old('end_date', $doc['end_date'] ?? date('Y-m-d', strtotime('+1 year')))) ?>">
            </div>
          </div>

          <!-- Dynamic Fields per Template -->
          <div id="dynamic-fields-wrap" class="border-top pt-2 mt-2 d-none" style="border-color: var(--erp-border) !important;">
            <div class="fw-semibold mb-2" style="font-size: 12px; color: var(--erp-primary);">Field Khusus Jenis Dokumen Ini</div>
            <div id="dynamic-fields-container" class="vstack gap-2"></div>
          </div>

          <!-- Searchable Picker for Party 2 -->
          <div class="border-top pt-2 mt-3 mb-2" style="border-color: var(--erp-border) !important;">
            <div class="fw-semibold mb-2" style="font-size: 12px;">Pihak Kedua / Tujuan (Auto-Isi)</div>
            <div class="mb-2">
              <label class="form-label">Cari Mitra / Klien / Vendor</label>
              <?= view('components/searchable_picker', [
                  'id'                => 'partner-picker',
                  'name'              => 'partner_id',
                  'value'             => (string) old('partner_id', $doc['partner_id'] ?? ''),
                  'items'             => erp_picker_partners($partners),
                  'placeholder'       => 'Cari mitra / perusahaan...',
                  'searchPlaceholder' => 'Ketik nama mitra, kode, email, atau alamat...',
                  'modalTitle'        => 'Pilih Mitra / Klien',
                  'size'              => 'sm',
              ]) ?>
            </div>
            <div class="mb-2">
              <label class="form-label">Atau Cari Pegawai (Untuk Surat HR / BAST)</label>
              <?= view('components/searchable_picker', [
                  'id'                => 'pegawai-picker',
                  'name'              => 'pegawai_id',
                  'value'             => (string) old('pegawai_id', $doc['pegawai_id'] ?? ''),
                  'items'             => erp_picker_pegawai($pegawaiList),
                  'placeholder'       => 'Cari pegawai...',
                  'searchPlaceholder' => 'Ketik nama atau NIP pegawai...',
                  'modalTitle'        => 'Pilih Pegawai',
                  'size'              => 'sm',
              ]) ?>
            </div>

            <div class="row g-2 mb-2">
              <div class="col-6">
                <label class="form-label">Nama Perusahaan / Pihak 2</label>
                <input type="text" name="party_two_name" id="p2-name" class="form-control form-control-sm" value="<?= esc(old('party_two_name', $doc['party_two_name'] ?? '')) ?>" placeholder="PT Mitra Sejahtera">
              </div>
              <div class="col-6">
                <label class="form-label">Nama Wakil / Direktur Pihak 2</label>
                <input type="text" name="party_two_rep_name" id="p2-rep-name" class="form-control form-control-sm" value="<?= esc(old('party_two_rep_name', $doc['party_two_rep_name'] ?? '')) ?>" placeholder="Nama Direktur Mitra">
              </div>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-4">
                <label class="form-label">Jabatan Pihak 2</label>
                <input type="text" name="party_two_role" id="p2-role" class="form-control form-control-sm" value="<?= esc(old('party_two_role', $doc['party_two_role'] ?? '')) ?>" placeholder="Direktur">
              </div>
              <div class="col-4">
                <label class="form-label">Alamat</label>
                <input type="text" name="party_two_address" id="p2-address" class="form-control form-control-sm" value="<?= esc(old('party_two_address', $doc['party_two_address'] ?? '')) ?>">
              </div>
              <div class="col-4">
                <label class="form-label">NPWP / NIP</label>
                <input type="text" name="party_two_tax_id" id="p2-tax" class="form-control form-control-sm code-id" value="<?= esc(old('party_two_tax_id', $doc['party_two_tax_id'] ?? '')) ?>">
              </div>
            </div>
          </div>

          <div class="border-top pt-2 mt-2" style="border-color: var(--erp-border) !important;">
            <input type="hidden" name="signer_signature_image" id="doc-signer-sig" value="<?= esc(old('signer_signature_image', $doc['signer_signature_image'] ?? ($defaultSigner['signature_image'] ?? ''))) ?>">
            <?php if (! empty($signers)): ?>
              <div class="mb-2">
                <label class="form-label d-flex justify-content-between">
                  <span>Pejabat Penandatangan Resmi</span>
                  <a href="<?= base_url('admin/organization/company') ?>" style="font-size: 11px;">Kelola Pejabat &rarr;</a>
                </label>
                <select id="signer-preset-select" class="form-select form-select-sm">
                  <option value="">-- Pilih Pejabat / Direktur --</option>
                  <?php foreach ($signers as $sg): ?>
                    <option
                      value="<?= (int) $sg['id'] ?>"
                      data-name="<?= esc($sg['name']) ?>"
                      data-title="<?= esc($sg['title']) ?>"
                      data-sig="<?= esc((string) ($sg['signature_image'] ?? '')) ?>"
                      data-scope="<?= esc((string) ($sg['role_scope'] ?? 'all')) ?>"
                      <?= (($doc['signer_name'] ?? ($defaultSigner['name'] ?? '')) === $sg['name'] && ($doc['signer_title'] ?? ($defaultSigner['title'] ?? '')) === $sg['title']) ? 'selected' : '' ?>
                    >
                      <?= esc($sg['name']) ?> — <?= esc($sg['title']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            <?php endif; ?>
            <div class="row g-2">
              <div class="col-4">
                <label class="form-label">Kota TTD</label>
                <input type="text" name="city" id="doc-city" class="form-control form-control-sm" value="<?= esc(old('city', $doc['city'] ?? ($company['city'] ?? 'Yogyakarta'))) ?>">
              </div>
              <div class="col-4">
                <label class="form-label">Penandatangan</label>
                <input type="text" name="signer_name" id="doc-signer-name" class="form-control form-control-sm" value="<?= esc(old('signer_name', $doc['signer_name'] ?? ($defaultSigner['name'] ?? ($company['director_name'] ?? ($company['signer_name'] ?? ''))))) ?>">
              </div>
              <div class="col-4">
                <label class="form-label">Jabatan TTD</label>
                <input type="text" name="signer_title" id="doc-signer-title" class="form-control form-control-sm" value="<?= esc(old('signer_title', $doc['signer_title'] ?? ($defaultSigner['title'] ?? ($company['director_title'] ?? ($company['signer_title'] ?? 'Direktur Utama'))))) ?>">
              </div>
              <div class="col-12">
                <label class="form-label">Nilai Kontrak / Penawaran (Rp)</label>
                <input type="number" name="contract_value" id="doc-value" class="form-control form-control-sm tnum" value="<?= esc(old('contract_value', $doc['contract_value'] ?? '')) ?>">
              </div>
              <div class="col-12 d-flex flex-wrap gap-3 pt-1">
                <label class="form-check-label d-inline-flex align-items-center gap-1" style="font-size: 12px;">
                  <input type="checkbox" name="show_stamp" id="doc-show-stamp" value="1" class="form-check-input mt-0" <?= old('show_stamp', $doc['show_stamp'] ?? 0) ? 'checked' : '' ?>>
                  Sematkan TTD &amp; Stempel
                </label>
                <label class="form-check-label d-inline-flex align-items-center gap-1" style="font-size: 12px;">
                  <input type="checkbox" name="show_materai" id="doc-show-materai" value="1" class="form-check-input mt-0" <?= old('show_materai', $doc['show_materai'] ?? 0) ? 'checked' : '' ?>>
                  Tampilkan Kotak Meterai Rp10.000
                </label>
              </div>
            </div>
          </div>

          <div class="d-grid gap-2 mt-3">
            <button type="submit" class="btn btn-primary"><?= erp_icon('printer', 14) ?> Simpan &amp; Preview Cetak</button>
            <a href="<?= base_url('admin/documents') ?>" class="btn btn-outline-secondary btn-sm">Batal / Kembali ke Arsip</a>
          </div>
        </div>
      </div>
    </div>

    <!-- Right Panel: MS Word-style Formal Paper WYSIWYG Canvas -->
    <div class="col-xl-8 col-lg-7">
      <div class="erp-word-desk">
        <div class="erp-word-toolbar-wrap d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div id="quill-toolbar">
            <span class="ql-formats">
              <select class="ql-header">
                <option selected></option>
                <option value="2"></option>
                <option value="3"></option>
              </select>
            </span>
            <span class="ql-formats">
              <button class="ql-bold"></button>
              <button class="ql-italic"></button>
              <button class="ql-underline"></button>
            </span>
            <span class="ql-formats">
              <button class="ql-list" value="ordered"></button>
              <button class="ql-list" value="bullet"></button>
              <button class="ql-indent" value="-1"></button>
              <button class="ql-indent" value="+1"></button>
            </span>
            <span class="ql-formats">
              <select class="ql-align"></select>
            </span>
            <span class="ql-formats">
              <button class="ql-clean"></button>
            </span>
          </div>
          <button type="button" id="btn-apply-template" class="btn btn-outline-secondary btn-sm" title="Isi ulang dokumen dari template dan field kiri">
            Terapkan Ulang Template
          </button>
        </div>

        <div class="erp-word-scroll">
          <div id="paper-sheet" class="erp-paper-sheet erp-paper-sheet--<?= esc($initPaper) ?> erp-paper-font--<?= esc($initFont) ?>">
            <?= view('components/letterhead', ['company' => $company]) ?>

            <div id="live-doc-header" class="text-center mb-3 <?= $curCat === 'offer' ? 'd-none' : '' ?>">
              <div id="live-doc-title" class="erp-doc-title mb-1">
                <?= esc(old('title', $doc['title'] ?? 'JUDUL DOKUMEN')) ?>
              </div>
              <div class="erp-doc-number">
                Nomor: <?= esc($doc['doc_number'] ?? ($tplPayload[$selectedTplId]['number_prefix'] ?? 'DOC/') . date('Ym') . '/XXXX (Otomatis)') ?>
              </div>
            </div>

            <div id="quill-editor" class="erp-paper-editor"></div>

            <!-- Live Signature Preview -->
            <div id="live-sig-dual" class="row mt-4 pt-2 text-center erp-doc-signatures <?= $initSig === 'dual' ? '' : 'd-none' ?>">
              <div class="col-6">
                <div>PIHAK PERTAMA</div>
                <div class="fw-semibold"><?= esc($company['legal_name'] ?: $company['name']) ?></div>
                <div class="erp-doc-sig-stage"></div>
                <div id="live-sig-p1-name" class="fw-bold"></div>
                <div id="live-sig-p1-title" style="font-size: 0.92em;"></div>
              </div>
              <div class="col-6">
                <div>PIHAK KEDUA</div>
                <div id="live-sig-p2-org" class="fw-semibold">Pihak Kedua</div>
                <div class="erp-doc-sig-stage"></div>
                <div id="live-sig-p2-rep" class="fw-bold">(Nama Jelas)</div>
                <div id="live-sig-p2-role" style="font-size: 0.92em;"></div>
              </div>
            </div>

            <div id="live-sig-single" class="row mt-4 pt-2 erp-doc-signatures <?= $initSig === 'single' ? '' : 'd-none' ?>">
              <div class="col-7"></div>
              <div class="col-5 text-center">
                <div id="live-sig-citydate"></div>
                <div class="fw-semibold"><?= esc($company['legal_name'] ?: $company['name']) ?></div>
                <div class="erp-doc-sig-stage"></div>
                <div id="live-sig-single-name" class="fw-bold"></div>
                <div id="live-sig-single-title" style="font-size: 0.92em;"></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</form>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/quill/quill.js') ?>"></script>
<script>
  (function () {
    const templates = <?= json_encode($tplPayload, JSON_UNESCAPED_UNICODE) ?>;
    const savedCustom = <?= json_encode($savedCustom, JSON_UNESCAPED_UNICODE) ?>;
    const isEditingExisting = <?= $doc ? 'true' : 'false' ?>;
    <?php
      $bankInfoStr = implode(' ', array_filter([
          trim((string) ($company['bank_name'] ?? '')),
          ! empty($company['bank_account_no']) ? 'No. Rek. ' . trim((string) ($company['bank_account_no'] ?? '')) : null,
          ! empty($company['bank_account_name']) ? 'a.n. ' . trim((string) ($company['bank_account_name'] ?? '')) : null,
      ])) ?: '-';
    ?>
    const companyInfo = <?= json_encode([
        'name'           => (string) ($company['legal_name'] ?: $company['name']),
        'address'        => (string) ($company['address'] ?? '-'),
        'tax_id'         => (string) ($company['tax_id'] ?? '-'),
        'nib'            => (string) ($company['nib'] ?? '-'),
        'deed'           => (string) ($company['deed_number'] ?? '-'),
        'email'          => (string) ($company['email'] ?? '-'),
        'phone'          => (string) ($company['phone'] ?? '-'),
        'bank_info'      => $bankInfoStr,
        'director_name'  => (string) ($company['director_name'] ?? ($company['signer_name'] ?? 'Direktur Utama')),
        'director_title' => (string) ($company['director_title'] ?? ($company['signer_title'] ?? 'Direktur Utama')),
    ]) ?>;

    const quill = new Quill('#quill-editor', {
      theme: 'snow',
      modules: { toolbar: '#quill-toolbar', table: true },
      placeholder: 'Ketik isi dokumen resmi di sini...'
    });

    const hiddenBody = document.getElementById('rendered-body-input');
    const tplSel = document.getElementById('tpl-select');
    const catSel = document.getElementById('doc-category');
    const titleInput = document.getElementById('doc-title');
    const paperSel = document.getElementById('paper-size-select');
    const fontSel = document.getElementById('font-family-select');
    const sigSel = document.getElementById('sig-mode-select');
    const paperSheet = document.getElementById('paper-sheet');
    const dynWrap = document.getElementById('dynamic-fields-wrap');
    const dynContainer = document.getElementById('dynamic-fields-container');

    let userManuallyEdited = isEditingExisting && hiddenBody.value.trim() !== '';
    let applyingProgrammatically = false;

    if (hiddenBody.value.trim() !== '') {
      applyingProgrammatically = true;
      quill.clipboard.dangerouslyPasteHTML(hiddenBody.value);
      applyingProgrammatically = false;
    }

    quill.on('text-change', (delta, oldDelta, source) => {
      hiddenBody.value = quill.getSemanticHTML ? quill.getSemanticHTML() : quill.root.innerHTML;
      if (source === 'user' && !applyingProgrammatically) {
        userManuallyEdited = true;
      }
    });

    function fmtIdDate(iso) {
      if (!iso) return '-';
      const months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
      const parts = iso.split('-');
      if (parts.length !== 3) return iso;
      return `${parseInt(parts[2], 10)} ${months[parseInt(parts[1], 10) - 1] || parts[1]} ${parts[0]}`;
    }

    function fmtIdDayDate(iso) {
      if (!iso) return '-';
      const parts = iso.split('-');
      if (parts.length !== 3) return iso;
      const dt = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
      const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
      return `${days[dt.getDay()]}, tanggal ${fmtIdDate(iso)} (${parts[2]}-${parts[1]}-${parts[0]})`;
    }

    function updatePaperAppearance() {
      paperSheet.className = `erp-paper-sheet erp-paper-sheet--${paperSel.value} erp-paper-font--${fontSel.value}`;
      document.getElementById('live-doc-header')?.classList.toggle('d-none', catSel.value === 'offer');
      document.getElementById('live-sig-dual').classList.toggle('d-none', sigSel.value !== 'dual');
      document.getElementById('live-sig-single').classList.toggle('d-none', sigSel.value !== 'single');
      syncLiveMeta();
    }

    function syncLiveMeta() {
      document.getElementById('live-doc-title').textContent = titleInput.value || 'JUDUL DOKUMEN';
      const sName = document.getElementById('doc-signer-name').value || companyInfo.director_name || 'Direktur Utama';
      const sTitle = document.getElementById('doc-signer-title').value || companyInfo.director_title || 'Direktur Utama';
      const city = document.getElementById('doc-city').value || 'Indonesia';
      const issue = fmtIdDate(document.getElementById('doc-issue-date').value);
      const p2Name = document.getElementById('p2-name').value || 'Pihak Kedua';
      const p2Rep = document.getElementById('p2-rep-name').value || p2Name;
      const p2Role = document.getElementById('p2-role').value || 'Direktur';

      document.getElementById('live-sig-p1-name').textContent = sName;
      document.getElementById('live-sig-p1-title').textContent = sTitle;
      document.getElementById('live-sig-p2-org').textContent = p2Name;
      document.getElementById('live-sig-p2-rep').textContent = p2Rep;
      document.getElementById('live-sig-p2-role').textContent = p2Role;
      document.getElementById('live-sig-citydate').textContent = `${city}, ${issue}`;
      document.getElementById('live-sig-single-name').textContent = sName;
      document.getElementById('live-sig-single-title').textContent = sTitle;
    }

    function renderDynamicFields(tpl) {
      dynContainer.innerHTML = '';
      const schema = (tpl && Array.isArray(tpl.fields_schema)) ? tpl.fields_schema : [];
      if (schema.length === 0) {
        dynWrap.classList.add('d-none');
        return;
      }
      dynWrap.classList.remove('d-none');
      schema.forEach(f => {
        const div = document.createElement('div');
        const label = document.createElement('label');
        label.className = 'form-label';
        label.textContent = f.label || f.key;
        div.appendChild(label);

        const existingVal = savedCustom[f.key] ?? f.default ?? '';
        let input;
        if (f.type === 'textarea') {
          input = document.createElement('textarea');
          input.rows = 2;
        } else {
          input = document.createElement('input');
          input.type = f.type || 'text';
        }
        input.name = `custom_fields[${f.key}]`;
        input.dataset.customKey = f.key;
        input.className = 'form-control form-control-sm custom-doc-field';
        input.placeholder = f.placeholder || '';
        input.value = existingVal;
        input.addEventListener('input', () => {
          savedCustom[f.key] = input.value;
          if (!userManuallyEdited) applyTemplate(true, false);
        });
        div.appendChild(input);
        dynContainer.appendChild(div);
      });
    }

    function applyTemplate(forceBody, resetMetadata = true) {
      const tpl = templates[parseInt(tplSel.value, 10)];
      if (!tpl) return;

      if (resetMetadata) {
        catSel.value = tpl.category || 'agreement';
        titleInput.value = tpl.default_title || '';
        paperSel.value = tpl.paper_size || 'A4';
        fontSel.value = tpl.font_family || 'serif';
        sigSel.value = tpl.signature_mode || 'dual';
        renderDynamicFields(tpl);
        updatePaperAppearance();
      }

      if (forceBody || !userManuallyEdited) {
        const valNum = document.getElementById('doc-value').value;
        const valText = valNum ? 'Rp ' + Number(valNum).toLocaleString('id-ID') : 'Sesuai Kesepakatan';
        const map = {
          '{{doc_number}}': '(Nomor Otomatis)',
          '{{title}}': titleInput.value,
          '{{issue_date}}': fmtIdDate(document.getElementById('doc-issue-date').value),
          '{{issue_day_date}}': fmtIdDayDate(document.getElementById('doc-issue-date').value),
          '{{effective_date}}': fmtIdDate(document.getElementById('doc-effective-date').value),
          '{{end_date}}': fmtIdDate(document.getElementById('doc-end-date').value),
          '{{company_name}}': companyInfo.name,
          '{{company_address}}': companyInfo.address,
          '{{company_tax_id}}': companyInfo.tax_id,
          '{{company_nib}}': companyInfo.nib,
          '{{company_deed}}': companyInfo.deed,
          '{{company_email}}': companyInfo.email,
          '{{company_phone}}': companyInfo.phone,
          '{{company_bank_info}}': companyInfo.bank_info,
          '{{director_name}}': companyInfo.director_name,
          '{{director_title}}': companyInfo.director_title,
          '{{signer_name}}': document.getElementById('doc-signer-name').value || companyInfo.director_name,
          '{{signer_title}}': document.getElementById('doc-signer-title').value || companyInfo.director_title,
          '{{city}}': document.getElementById('doc-city').value || 'Indonesia',
          '{{partner_name}}': document.getElementById('p2-name').value || 'Pihak Kedua',
          '{{party_two_rep_name}}': document.getElementById('p2-rep-name').value || document.getElementById('p2-name').value || 'Perwakilan Pihak Kedua',
          '{{partner_pic_name}}': document.getElementById('p2-rep-name').value || document.getElementById('p2-name').value || 'Perwakilan Pihak Kedua',
          '{{partner_role}}': document.getElementById('p2-role').value || 'Direktur',
          '{{partner_address}}': document.getElementById('p2-address').value || '-',
          '{{partner_tax_id}}': document.getElementById('p2-tax').value || '-',
          '{{contract_value}}': valText
        };
        document.querySelectorAll('.custom-doc-field').forEach(el => {
          map[`{{${el.dataset.customKey}}}`] = el.value || '-';
        });

        let html = tpl.body_html || '';
        for (const [k, v] of Object.entries(map)) {
          html = html.split(k).join(v);
        }
        applyingProgrammatically = true;
        quill.clipboard.dangerouslyPasteHTML(html);
        hiddenBody.value = quill.getSemanticHTML ? quill.getSemanticHTML() : quill.root.innerHTML;
        applyingProgrammatically = false;
      }
    }

    document.getElementById('signer-preset-select')?.addEventListener('change', (e) => {
      const opt = e.target.selectedOptions[0];
      if (!opt || !opt.value) return;
      document.getElementById('doc-signer-name').value = opt.dataset.name || '';
      document.getElementById('doc-signer-title').value = opt.dataset.title || '';
      document.getElementById('doc-signer-sig').value = opt.dataset.sig || '';
      syncLiveMeta();
      if (!userManuallyEdited) applyTemplate(true, false);
    });

    document.getElementById('partner-picker')?.addEventListener('picker-change', (e) => {
      const item = e.detail;
      if (!item) return;
      const meta = item.meta || {};
      document.getElementById('p2-name').value = meta.name || item.label || '';
      document.getElementById('p2-rep-name').value = meta.pic_name || '';
      document.getElementById('p2-address').value = meta.address || '';
      document.getElementById('p2-tax').value = meta.tax || '';
      document.getElementById('p2-role').value = meta.pic_title || 'Direktur';
      syncLiveMeta();
      if (!userManuallyEdited) applyTemplate(true, false);
    });

    document.getElementById('pegawai-picker')?.addEventListener('picker-change', (e) => {
      const item = e.detail;
      if (!item) return;
      const meta = item.meta || {};
      document.getElementById('p2-name').value = meta.name || item.label || '';
      document.getElementById('p2-rep-name').value = meta.name || item.label || '';
      document.getElementById('p2-role').value = meta.role || 'Pegawai';
      document.getElementById('p2-address').value = meta.address || '';
      document.getElementById('p2-tax').value = meta.tax || '';
      syncLiveMeta();
      if (!userManuallyEdited) applyTemplate(true, false);
    });

    ['doc-title', 'doc-issue-date', 'doc-effective-date', 'doc-end-date', 'p2-name', 'p2-rep-name', 'p2-role', 'p2-address', 'p2-tax', 'doc-city', 'doc-signer-name', 'doc-signer-title', 'doc-value'].forEach(id => {
      document.getElementById(id)?.addEventListener('input', () => {
        syncLiveMeta();
        if (!userManuallyEdited) applyTemplate(true, false);
      });
    });

    paperSel.addEventListener('change', updatePaperAppearance);
    fontSel.addEventListener('change', updatePaperAppearance);
    sigSel.addEventListener('change', updatePaperAppearance);

    tplSel.addEventListener('change', () => {
      userManuallyEdited = false;
      applyTemplate(true, true);
    });

    document.getElementById('btn-apply-template').addEventListener('click', () => {
      userManuallyEdited = false;
      applyTemplate(true, false);
    });

    document.getElementById('doc-generator-form').addEventListener('submit', () => {
      hiddenBody.value = quill.getSemanticHTML ? quill.getSemanticHTML() : quill.root.innerHTML;
    });

    // Initial setup
    const initTpl = templates[parseInt(tplSel.value, 10)];
    renderDynamicFields(initTpl);
    updatePaperAppearance();
    if (!isEditingExisting && hiddenBody.value.trim() === '') {
      applyTemplate(true, true);
    }
  })();
</script>
<?= $this->endSection() ?>
