<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<?php
$curMode      = old('letterhead_mode', $company['letterhead_mode'] ?? 'text_left');
$curBanner    = ! empty($company['letterhead_image']) ? erp_logo_url($company['letterhead_image']) : '';
$curBannerH   = (int) old('letterhead_image_height', $company['letterhead_image_height'] ?? 110);
$curLogo      = (! isset($company['show_logo']) || ! empty($company['show_logo'])) ? erp_logo_url($company['logo'] ?? null) : '';
$curTitle     = old('header_title', $company['header_title'] ?? ($company['legal_name'] ?: $company['name']));
$curSub       = old('header_subtitle', $company['header_subtitle'] ?? '');
$curAddr      = old('address', $company['address'] ?? '');
$curPhone     = old('phone', $company['phone'] ?? '');
$curEmail     = old('email', $company['email'] ?? '');
$curWebsite   = old('website', $company['website'] ?? '');
$curTax       = old('tax_id', $company['tax_id'] ?? '');
?>

<div
  class="row g-3"
  x-data="{
    mode: <?= htmlspecialchars(json_encode($curMode), ENT_QUOTES, 'UTF-8') ?>,
    bannerPreview: <?= htmlspecialchars(json_encode($curBanner ?: ''), ENT_QUOTES, 'UTF-8') ?>,
    bannerHeight: <?= (int) $curBannerH ?>,
    showLogo: <?= (! isset($company['show_logo']) || ! empty($company['show_logo'])) ? 'true' : 'false' ?>,
    logoPreview: <?= htmlspecialchars(json_encode($curLogo ?: ''), ENT_QUOTES, 'UTF-8') ?>,
    titleText: <?= htmlspecialchars(json_encode($curTitle), ENT_QUOTES, 'UTF-8') ?>,
    subtitleText: <?= htmlspecialchars(json_encode($curSub), ENT_QUOTES, 'UTF-8') ?>,
    addressText: <?= htmlspecialchars(json_encode($curAddr), ENT_QUOTES, 'UTF-8') ?>,
    phoneText: <?= htmlspecialchars(json_encode($curPhone), ENT_QUOTES, 'UTF-8') ?>,
    emailText: <?= htmlspecialchars(json_encode($curEmail), ENT_QUOTES, 'UTF-8') ?>,
    websiteText: <?= htmlspecialchars(json_encode($curWebsite), ENT_QUOTES, 'UTF-8') ?>,
    taxText: <?= htmlspecialchars(json_encode($curTax), ENT_QUOTES, 'UTF-8') ?>,
    get contactsLine() {
      const parts = [];
      if (this.phoneText) parts.push('Telp: ' + this.phoneText);
      if (this.emailText) parts.push('Email: ' + this.emailText);
      if (this.websiteText) parts.push(this.websiteText);
      if (this.taxText && this.taxText !== '-') parts.push('NPWP: ' + this.taxText);
      return parts.join(' · ');
    },
    onBannerFile(ev) {
      const f = ev.target.files && ev.target.files[0];
      if (!f) return;
      const r = new FileReader();
      r.onload = e => { this.bannerPreview = e.target.result; };
      r.readAsDataURL(f);
    }
  }">
  <div class="col-lg-6">
    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title">Konfigurasi Kop Surat Resmi</h2></div>
      <div class="erp-panel__body">
        <form method="post" action="<?= base_url('admin/documents/letterhead/save') ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>

          <!-- Mode Selector -->
          <div class="mb-3">
            <label class="form-label">Model Kop Surat <span class="text-danger">*</span></label>
            <div class="row g-2">
              <div class="col-4">
                <label class="d-block p-2 border rounded-1 text-center" style="cursor: pointer;" :style="{ borderColor: mode === 'text_left' ? 'var(--erp-primary)' : 'var(--erp-border)', background: mode === 'text_left' ? 'var(--erp-primary-soft)' : '#fff' }">
                  <input type="radio" name="letterhead_mode" value="text_left" x-model="mode" class="d-none">
                  <div class="fw-semibold" style="font-size: 12.5px;">Logo Kiri</div>
                  <div style="font-size: 11px; color: var(--erp-text-muted);">Logo kiri + teks</div>
                </label>
              </div>
              <div class="col-4">
                <label class="d-block p-2 border rounded-1 text-center" style="cursor: pointer;" :style="{ borderColor: mode === 'text_center' ? 'var(--erp-primary)' : 'var(--erp-border)', background: mode === 'text_center' ? 'var(--erp-primary-soft)' : '#fff' }">
                  <input type="radio" name="letterhead_mode" value="text_center" x-model="mode" class="d-none">
                  <div class="fw-semibold" style="font-size: 12.5px;">Logo Tengah</div>
                  <div style="font-size: 11px; color: var(--erp-text-muted);">Tengah atas klasik</div>
                </label>
              </div>
              <div class="col-4">
                <label class="d-block p-2 border rounded-1 text-center" style="cursor: pointer;" :style="{ borderColor: mode === 'image' ? 'var(--erp-primary)' : 'var(--erp-border)', background: mode === 'image' ? 'var(--erp-primary-soft)' : '#fff' }">
                  <input type="radio" name="letterhead_mode" value="image" x-model="mode" class="d-none">
                  <div class="fw-semibold" style="font-size: 12.5px;">Gambar Kop</div>
                  <div style="font-size: 11px; color: var(--erp-text-muted);">Banner gambar penuh</div>
                </label>
              </div>
            </div>
          </div>

          <!-- Mode: Full Image Banner -->
          <div x-show="mode === 'image'" x-cloak class="p-3 mb-3 rounded-1" style="background: var(--erp-surface-subtle); border: 1px solid var(--erp-border);">
            <label class="form-label">Upload Gambar Kop Surat (Lebar Penuh)</label>
            <input type="file" name="letterhead_image" class="form-control form-control-sm mb-2" accept="image/png,image/jpeg,image/webp" @change="onBannerFile($event)">
            <div class="form-hint mb-2">Disarankan rasio memanjang (misal 1200×240 px, PNG transparan atau JPG, maks 4MB).</div>
            <div class="row g-2 align-items-center">
              <div class="col-7">
                <label class="form-label mb-1">Tinggi Maksimal Gambar (<span x-text="bannerHeight"></span> px)</label>
                <input type="range" name="letterhead_image_height" min="50" max="260" step="5" x-model.number="bannerHeight" class="form-range">
              </div>
              <?php if (! empty($company['letterhead_image'])): ?>
                <div class="col-5 text-end">
                  <label class="form-check-label text-danger" style="font-size: 12px; cursor: pointer;">
                    <input type="checkbox" name="remove_letterhead_image" value="1" class="form-check-input me-1"> Hapus gambar kop
                  </label>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Mode: Text + Logo -->
          <div x-show="mode !== 'image'">
            <?= view('components/logo_field', [
                'currentLogo'  => $company['logo'] ?? null,
                'fallbackText' => $company['name'] ?? 'CP',
                'errorMessage' => isset($validation) ? $validation->getError('logo') : null,
            ]) ?>

            <div class="mb-3 form-check">
              <input type="checkbox" class="form-check-input" id="show_logo" name="show_logo" value="1" x-model="showLogo">
              <label class="form-check-label" for="show_logo" style="font-size: 13px;">Tampilkan logo perusahaan di Kop Surat</label>
            </div>
          </div>

          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Judul Utama / Nama Perusahaan</label>
              <input type="text" name="header_title" x-model="titleText" class="form-control">
            </div>
            <div class="col-12" x-show="mode !== 'image'">
              <label class="form-label">Subjudul / Bidang Usaha (Tagline)</label>
              <input type="text" name="header_subtitle" x-model="subtitleText" class="form-control" placeholder="IT Consulting, Software Development & Digital Services">
            </div>
            <div class="col-md-6">
              <label class="form-label">Nama Badan Hukum</label>
              <input type="text" name="legal_name" class="form-control" value="<?= esc(old('legal_name', $company['legal_name'] ?? '')) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">NPWP</label>
              <input type="text" name="tax_id" x-model="taxText" class="form-control code-id">
            </div>
            <div class="col-md-4">
              <label class="form-label">Telepon</label>
              <input type="text" name="phone" x-model="phoneText" class="form-control tnum">
            </div>
            <div class="col-md-4">
              <label class="form-label">Email Resmi</label>
              <input type="email" name="email" x-model="emailText" class="form-control">
            </div>
            <div class="col-md-4">
              <label class="form-label">Website</label>
              <input type="text" name="website" x-model="websiteText" class="form-control" placeholder="https://perusahaan.co.id">
            </div>
            <div class="col-12">
              <label class="form-label">Alamat Lengkap</label>
              <textarea name="address" x-model="addressText" class="form-control" rows="2"></textarea>
            </div>
            <div class="col-md-4">
              <label class="form-label">Kota Penandatangan</label>
              <input type="text" name="city" class="form-control" value="<?= esc(old('city', $company['city'] ?? 'Yogyakarta')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label d-flex justify-content-between">
                <span>Penandatangan Default</span>
                <a href="<?= base_url('admin/organization/company') ?>" style="font-size: 11px;">Kelola Pejabat &rarr;</a>
              </label>
              <input type="text" name="signer_name" class="form-control" value="<?= esc(old('signer_name', $company['signer_name'] ?? '')) ?>" placeholder="Nama Direktur">
            </div>
            <div class="col-md-4">
              <label class="form-label">Jabatan Default</label>
              <input type="text" name="signer_title" class="form-control" value="<?= esc(old('signer_title', $company['signer_title'] ?? 'Direktur Utama')) ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Catatan Kaki Resmi (Footer)</label>
              <input type="text" name="footer_note" class="form-control" value="<?= esc(old('footer_note', $company['footer_note'] ?? '')) ?>" placeholder="Misal: Dokumen ini sah dan diterbitkan secara elektronik oleh perusahaan.">
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="<?= base_url('admin/documents') ?>" class="btn btn-outline-secondary">Kembali</a>
            <button type="submit" class="btn btn-primary"><?= erp_icon('check', 14) ?> Simpan Kop Surat</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Live Preview -->
  <div class="col-lg-6">
    <div class="erp-panel">
      <div class="erp-panel__header"><h2 class="erp-panel__title">Preview Kop Surat Aktif</h2></div>
      <div class="erp-panel__body p-4" style="background: #fff;">
        <!-- Preview: Image Mode -->
        <div x-show="mode === 'image'" x-cloak class="pb-2 mb-3" style="border-bottom: 3px double #0f172a;">
          <template x-if="bannerPreview">
            <img :src="bannerPreview" alt="Preview Kop Gambar" :style="{ width: '100%', maxHeight: bannerHeight + 'px', objectFit: 'contain', display: 'block', margin: '0 auto' }">
          </template>
          <template x-if="!bannerPreview">
            <div class="p-4 text-center rounded-1" style="border: 1px dashed var(--erp-border-strong); color: var(--erp-text-muted); font-size: 13px;">
              Belum ada gambar kop surat. Pilih file gambar kop di sebelah kiri untuk melihat preview.
            </div>
          </template>
        </div>

        <!-- Preview: Center Logo Mode -->
        <div x-show="mode === 'text_center'" x-cloak class="erp-letterhead text-center pb-2 mb-3" style="border-bottom: 3px double #0f172a;">
          <div x-show="showLogo && logoPreview" class="mb-2">
            <img :src="logoPreview" alt="Logo" style="height: 58px; width: auto; max-width: 160px; object-fit: contain; display: inline-block;">
          </div>
          <div class="erp-letterhead__title" x-text="titleText || 'NAMA PERUSAHAAN'"></div>
          <div x-show="subtitleText" class="erp-letterhead__subtitle" x-text="subtitleText"></div>
          <div x-show="addressText" class="erp-letterhead__address" x-text="addressText"></div>
          <div x-show="contactsLine" class="erp-letterhead__contacts" x-text="contactsLine"></div>
        </div>

        <!-- Preview: Left Logo Mode -->
        <div x-show="mode === 'text_left'" class="erp-letterhead pb-2 mb-3" style="border-bottom: 3px double #0f172a;">
          <div class="d-flex align-items-center gap-3">
            <img x-show="showLogo && logoPreview" :src="logoPreview" alt="Logo" style="width: 62px; height: 62px; object-fit: contain; flex-shrink: 0;">
            <div>
              <div class="erp-letterhead__title" x-text="titleText || 'NAMA PERUSAHAAN'"></div>
              <div x-show="subtitleText" class="erp-letterhead__subtitle" x-text="subtitleText"></div>
              <div x-show="addressText" class="erp-letterhead__address" x-text="addressText"></div>
              <div x-show="contactsLine" class="erp-letterhead__contacts" x-text="contactsLine"></div>
            </div>
          </div>
        </div>

        <p style="font-size: 12.5px; color: var(--erp-text-muted);" class="mb-0">
          Preview di atas langsung diterapkan ke seluruh cetak dokumen resmi (MoU, PKS, Penawaran, BAST, Surat HR, Invoice AR, dan Tagihan Vendor).
        </p>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
