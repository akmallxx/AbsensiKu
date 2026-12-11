<?= $this->extend('layouts/erp') ?>
<?= $this->section('content') ?>

<div x-data="{ tab: '<?= esc(service('request')->getGet('tab') ?: 'profil', 'js') ?>' }">
  <div class="erp-panel mb-3">
    <div class="erp-panel__body d-flex flex-wrap align-items-center justify-content-between gap-3">
      <div class="d-flex align-items-center gap-3">
        <img
          src="<?= base_url(! empty($pegawai['foto']) ? 'profile/' . $pegawai['foto'] : 'profile/nopp.png') ?>"
          alt="<?= esc($pegawai['nama']) ?>"
          style="width: 56px; height: 56px; border-radius: var(--erp-r-md); object-fit: cover; border: 1px solid var(--erp-border);">
        <div>
          <div class="d-flex align-items-center gap-2">
            <h2 class="h6 fw-semibold mb-0"><?= esc($pegawai['nama']) ?></h2>
            <?= erp_status_tag($pegawai['status'] ?? 'Aktif') ?>
          </div>
          <div class="mt-1" style="font-size: 13px; color: var(--erp-text-muted);">
            <span class="code-id"><?= esc($pegawai['nip']) ?></span> · <?= esc($pegawai['jabatan']) ?>
            <?php if (! empty($extra['department'])): ?>
              · <?= esc($extra['department']['name']) ?>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="d-flex gap-2">
        <a href="<?= base_url('admin/data_pegawai') ?>" class="btn btn-outline-secondary btn-sm"><?= erp_icon('arrow-left', 14) ?> Kembali</a>
        <?php if (erp_can('hr.employee.manage')): ?>
          <a href="<?= base_url('admin/data_pegawai/form/' . $pegawai['id']) ?>" class="btn btn-primary btn-sm"><?= erp_icon('edit', 14) ?> Edit Pegawai</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="erp-tabs">
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'profil' }" @click="tab = 'profil'">Profil &amp; Akun</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'cuti' }" @click="tab = 'cuti'">Saldo Cuti (<?= count($extra['leaveBalance']) ?>)</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'gaji' }" @click="tab = 'gaji'">Komponen Gaji (<?= count($extra['salaryItems']) ?>)</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'aset' }" @click="tab = 'aset'">Aset Dipinjam (<?= count($extra['assets']) ?>)</button>
    <button type="button" class="erp-tab" :class="{ 'is-active': tab === 'wajah' }" @click="tab = 'wajah'">Biometrik Wajah (<?= count($extra['faceProfiles'] ?? []) ?>)</button>
  </div>

  <div x-show="tab === 'profil'" class="erp-panel">
    <div class="erp-panel__body">
      <dl class="erp-dl">
        <dt>NIP</dt><dd class="code-id"><?= esc($pegawai['nip']) ?></dd>
        <dt>Nama Lengkap</dt><dd><?= esc($pegawai['nama']) ?></dd>
        <dt>Username</dt><dd class="code-id"><?= esc($pegawai['username'] ?? '—') ?></dd>
        <dt>Email</dt><dd><?= esc($pegawai['email'] ?? '—') ?></dd>
        <dt>Jenis Kelamin</dt><dd><?= esc($pegawai['jenis_kelamin']) ?></dd>
        <dt>No. Handphone</dt><dd class="tnum"><?= esc($pegawai['no_handphone']) ?></dd>
        <dt>Alamat</dt><dd><?= esc($pegawai['alamat']) ?></dd>
        <dt>Jabatan</dt><dd><?= esc($pegawai['jabatan']) ?></dd>
        <dt>Status Kepegawaian</dt><dd><?= esc($pegawai['employment_status'] ?? 'PKWTT') ?></dd>
        <dt>Tanggal Bergabung</dt><dd><?= erp_date($pegawai['join_date'] ?? null) ?></dd>
        <dt>Cabang / Lokasi</dt>
        <dd>
          <?php if ($lokasi_presensi): ?>
            <?= esc($lokasi_presensi['nama_lokasi']) ?>
            <span class="tnum" style="color: var(--erp-text-muted);">
              (<?= esc(substr((string) $lokasi_presensi['jam_masuk'], 0, 5)) ?> – <?= esc(substr((string) $lokasi_presensi['jam_pulang'], 0, 5)) ?> <?= esc($lokasi_presensi['zona_waktu']) ?>)
            </span>
          <?php else: ?>
            —
          <?php endif; ?>
        </dd>
        <dt>Role Akses</dt><dd><?= esc($pegawai['role'] ?? '—') ?></dd>
      </dl>
    </div>
  </div>

  <div x-show="tab === 'cuti'" x-cloak class="erp-panel">
    <?php if ($extra['leaveBalance'] === []): ?>
      <?= view('components/empty_state', ['emptyIcon' => 'calendar', 'emptyTitle' => 'Belum ada alokasi saldo cuti', 'emptyDesc' => 'Alokasikan kuota cuti tahunan di modul Cuti & Saldo.']) ?>
    <?php else: ?>
      <div class="erp-table-wrap">
        <table class="erp-table">
          <thead><tr><th>Jenis Cuti</th><th class="text-end">Kuota</th><th class="text-end">Terpakai</th><th class="text-end">Sisa</th></tr></thead>
          <tbody>
            <?php foreach ($extra['leaveBalance'] as $lb): ?>
              <tr>
                <td><?= esc($lb['leave_name']) ?> <span class="code-id ms-1"><?= esc($lb['leave_code']) ?></span></td>
                <td class="text-end tnum"><?= (int) $lb['allocated_days'] ?> hari</td>
                <td class="text-end tnum"><?= (int) $lb['used_days'] ?> hari</td>
                <td class="text-end tnum fw-semibold"><?= (int) ($lb['allocated_days'] - $lb['used_days']) ?> hari</td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div x-show="tab === 'gaji'" x-cloak class="row g-3 align-items-start">
    <?php
      $salByCompId = [];
      $estNet      = 0.0;
      foreach ($extra['salaryItems'] as $si) {
          $salByCompId[(int) $si['component_id']] = (float) $si['amount'];
          $estNet += ($si['component_type'] === 'earning' ? 1 : -1) * (float) $si['amount'];
      }
    ?>
    <div class="col-lg-<?= erp_can('payroll.manage') ? '6' : '12' ?>">
      <div class="erp-panel">
        <div class="erp-panel__header d-flex justify-content-between align-items-center">
          <h2 class="erp-panel__title">Rincian Gaji Saat Ini</h2>
          <span class="fw-semibold tnum" style="color: var(--erp-primary);">Estimasi Net: <?= esc(erp_rupiah($estNet)) ?></span>
        </div>
        <?php if ($extra['salaryItems'] === []): ?>
          <?= view('components/empty_state', ['emptyIcon' => 'wallet', 'emptyTitle' => 'Komponen gaji belum diatur', 'emptyDesc' => erp_can('payroll.manage') ? 'Isi nominal komponen gaji di panel sebelah kanan.' : 'Atur struktur gaji pegawai melalui modul Payroll.']) ?>
        <?php else: ?>
          <div class="erp-table-wrap">
            <table class="erp-table">
              <thead><tr><th>Komponen</th><th>Tipe</th><th class="text-end">Nominal</th><?php if (erp_can('payroll.manage')): ?><th class="text-end">Aksi</th><?php endif; ?></tr></thead>
              <tbody>
                <?php foreach ($extra['salaryItems'] as $si): ?>
                  <tr>
                    <td>
                      <?= esc($si['component_name']) ?>
                      <?php if (! empty($si['component_code'])): ?>
                        <span class="code-id ms-1" style="font-size: 11px; color: var(--erp-text-muted);">(<?= esc($si['component_code']) ?>)</span>
                      <?php endif; ?>
                    </td>
                    <td><?= erp_status_tag($si['component_type'] === 'earning' ? 'disetujui' : 'ditolak', $si['component_type'] === 'earning' ? 'Pendapatan' : 'Potongan') ?></td>
                    <td class="text-end tnum"><?= esc(erp_rupiah($si['amount'])) ?></td>
                    <?php if (erp_can('payroll.manage')): ?>
                      <td class="text-end">
                        <form method="post" action="<?= base_url('admin/payroll/salary/delete/' . $si['id']) ?>" class="d-inline" onsubmit="return confirm('Hapus komponen ini dari pegawai?')">
                          <?= csrf_field() ?>
                          <input type="hidden" name="redirect_to" value="pegawai_detail">
                          <button type="submit" class="btn-icon text-danger" title="Hapus"><?= erp_icon('trash', 14) ?></button>
                        </form>
                      </td>
                    <?php endif; ?>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if (erp_can('payroll.manage')): ?>
      <div class="col-lg-6">
        <div class="erp-panel">
          <div class="erp-panel__header d-flex justify-content-between align-items-center">
            <h2 class="erp-panel__title">Edit Gaji &amp; Rekening Pegawai</h2>
            <a href="<?= base_url('admin/payroll?tab=salaries&edit_emp=' . $pegawai['id']) ?>" style="font-size: 12px;">Buka di Payroll &rarr;</a>
          </div>
          <div class="erp-panel__body">
            <form method="post" action="<?= base_url('admin/payroll/salary/save') ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="id_pegawai" value="<?= (int) $pegawai['id'] ?>">
              <input type="hidden" name="redirect_to" value="pegawai_detail">

              <div class="vstack gap-2 mb-3">
                <?php foreach ($extra['payComponents'] ?? [] as $pc): ?>
                  <?php
                    $pcId = (int) $pc['id'];
                    $cur  = array_key_exists($pcId, $salByCompId) ? (string) (int) $salByCompId[$pcId] : '';
                  ?>
                  <div class="d-flex align-items-center justify-content-between gap-2">
                    <label class="mb-0" style="font-size: 13px; flex: 1;">
                      <span class="fw-medium"><?= esc($pc['name']) ?></span>
                      <span class="code-id ms-1" style="font-size: 11px; color: var(--erp-text-muted);">(<?= esc($pc['code']) ?>)</span>
                    </label>
                    <input type="number" name="amounts[<?= $pcId ?>]" class="form-control form-control-sm tnum" style="width: 150px;" min="0" step="1000" placeholder="<?= (int) $pc['default_amount'] ?>" value="<?= esc($cur) ?>">
                  </div>
                <?php endforeach; ?>
              </div>

              <div class="border-top pt-2 mb-3" style="border-color: var(--erp-border) !important;">
                <div class="fw-semibold text-uppercase mb-2" style="font-size: 11px; letter-spacing: 0.05em; color: var(--erp-text-muted);">Rekening Bank Transfer</div>
                <div class="row g-2">
                  <div class="col-4"><input type="text" name="bank_name" class="form-control form-control-sm" placeholder="Bank" value="<?= esc($pegawai['bank_name'] ?? '') ?>"></div>
                  <div class="col-4"><input type="text" name="bank_account_no" class="form-control form-control-sm code-id" placeholder="No. Rekening" value="<?= esc($pegawai['bank_account_no'] ?? '') ?>"></div>
                  <div class="col-4"><input type="text" name="bank_account_name" class="form-control form-control-sm" placeholder="Atas Nama" value="<?= esc($pegawai['bank_account_name'] ?? '') ?>"></div>
                </div>
              </div>

              <button type="submit" class="btn btn-primary btn-sm w-100"><?= erp_icon('check', 14) ?> Simpan Gaji &amp; Rekening</button>
            </form>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <div x-show="tab === 'aset'" x-cloak class="erp-panel">
    <?php if ($extra['assets'] === []): ?>
      <?= view('components/empty_state', ['emptyIcon' => 'box', 'emptyTitle' => 'Tidak ada aset yang dipegang', 'emptyDesc' => 'Belum ada inventaris kantor yang diserahkan ke pegawai ini.']) ?>
    <?php else: ?>
      <div class="erp-table-wrap">
        <table class="erp-table">
          <thead><tr><th>Kode Aset</th><th>Nama Aset</th><th>Kategori</th><th>Tanggal Serah</th></tr></thead>
          <tbody>
            <?php foreach ($extra['assets'] as $ast): ?>
              <tr>
                <td class="code-id"><?= esc($ast['asset_code']) ?></td>
                <td><?= esc($ast['asset_name']) ?></td>
                <td><?= esc($ast['category']) ?></td>
                <td class="tnum"><?= erp_date($ast['assigned_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div x-show="tab === 'wajah'" x-cloak class="row g-3">
    <div class="col-lg-7">
      <div class="erp-panel">
        <div class="erp-panel__header">
          <h2 class="erp-panel__title">Sampel Wajah Terdaftar (Maks. 3)</h2>
        </div>
        <?php $faceProfiles = $extra['faceProfiles'] ?? []; ?>
        <?php if ($faceProfiles === []): ?>
          <?= view('components/empty_state', [
              'emptyIcon'  => 'camera',
              'emptyTitle' => 'Belum ada profil wajah',
              'emptyDesc'  => 'Daftarkan minimal 1 foto wajah pegawai agar verifikasi presensi aktif.',
          ]) ?>
        <?php else: ?>
          <div class="erp-panel__body">
            <div class="row g-3">
              <?php foreach ($faceProfiles as $fp): ?>
                <div class="col-sm-4">
                  <div class="border rounded-1 p-2 h-100 d-flex flex-column justify-content-between" style="border-color: var(--erp-border) !important;">
                    <div>
                      <?php if (! empty($fp['sample_image'])): ?>
                        <img src="<?= base_url('uploads/faces/' . basename((string) $fp['sample_image'])) ?>" alt="Wajah" class="img-fluid rounded-1 mb-2" style="aspect-ratio: 4/3; width: 100%; object-fit: cover;">
                      <?php else: ?>
                        <div class="rounded-1 mb-2 d-flex align-items-center justify-content-center" style="aspect-ratio: 4/3; background: var(--erp-surface-subtle); font-size: 12px; color: var(--erp-text-muted);">Descriptor Tersimpan</div>
                      <?php endif; ?>
                      <div class="fw-medium" style="font-size: 13px;"><?= esc($fp['label']) ?></div>
                      <div style="font-size: 11.5px; color: var(--erp-text-muted);"><?= erp_date($fp['created_at']) ?></div>
                    </div>
                    <?php if (erp_can('hr.employee.manage')): ?>
                      <button
                        type="button"
                        class="btn btn-outline-danger btn-sm w-100 mt-2"
                        @click="$dispatch('erp-confirm', {
                          title: 'Hapus Sampel Wajah',
                          message: 'Hapus sampel wajah <?= esc($fp['label'], 'js') ?>?',
                          confirmLabel: 'Hapus',
                          tone: 'danger',
                          actionUrl: '<?= base_url('admin/data_pegawai/face/delete/' . $pegawai['id'] . '/' . $fp['id']) ?>'
                        })">
                        Hapus
                      </button>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if (erp_can('hr.employee.manage')): ?>
      <div class="col-lg-5">
        <div class="erp-panel">
          <div class="erp-panel__header"><h2 class="erp-panel__title">Daftarkan Sampel Wajah</h2></div>
          <div class="erp-panel__body">
            <form id="admin-face-form" method="post" action="<?= base_url('admin/data_pegawai/face/save/' . $pegawai['id']) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="descriptor_json" id="admin-face-descriptor">
              <input type="hidden" name="sample_image" id="admin-face-sample">
              <div class="mb-3">
                <label class="form-label">Label Sampel</label>
                <input type="text" name="label" class="form-control" value="Wajah Utama" placeholder="Misal: Depan / Kacamata">
              </div>
              <div class="mb-3">
                <label class="form-label">Pilih Foto Wajah (1 Orang, Jelas)</label>
                <input type="file" id="admin-face-file" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                <div class="form-hint">Ekstraksi wajah dilakukan otomatis di browser sebelum disimpan.</div>
              </div>
              <div id="admin-face-preview-wrap" class="mb-3 d-none">
                <img id="admin-face-preview" alt="Preview" class="img-fluid rounded-1 border" style="max-height: 220px; width: 100%; object-fit: cover;">
              </div>
              <div id="admin-face-status" class="mb-3" style="font-size: 12.5px; color: var(--erp-text-muted);"></div>
              <button type="submit" id="admin-face-submit" class="btn btn-primary w-100" disabled>
                <?= erp_icon('check', 14) ?> Simpan Profil Wajah
              </button>
            </form>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/face-api/face-api.js') ?>"></script>
<script src="<?= base_url('assets/js/face-attendance.js') ?>"></script>
<script>
  (function () {
    const fileInput = document.getElementById('admin-face-file');
    if (!fileInput) return;
    const descInput = document.getElementById('admin-face-descriptor');
    const sampleInput = document.getElementById('admin-face-sample');
    const previewWrap = document.getElementById('admin-face-preview-wrap');
    const previewImg = document.getElementById('admin-face-preview');
    const statusBox = document.getElementById('admin-face-status');
    const submitBtn = document.getElementById('admin-face-submit');
    const modelUrl = '<?= base_url('assets/face-api/models') ?>';

    fileInput.addEventListener('change', async () => {
      submitBtn.disabled = true;
      descInput.value = '';
      sampleInput.value = '';
      const f = fileInput.files && fileInput.files[0];
      if (!f) return;

      statusBox.style.color = 'var(--erp-text-muted)';
      statusBox.textContent = 'Memuat model & mendeteksi wajah...';

      const reader = new FileReader();
      reader.onload = async (ev) => {
        previewImg.src = ev.target.result;
        previewWrap.classList.remove('d-none');
        previewImg.onload = async () => {
          try {
            const res = await window.ErpFaceAttendance.extractSingleDescriptor(previewImg, modelUrl);
            if (!res.ok) {
              statusBox.style.color = 'var(--erp-danger)';
              statusBox.textContent = res.error;
              return;
            }
            const c = document.createElement('canvas');
            const scale = Math.min(1, 480 / (previewImg.naturalWidth || 480));
            c.width = Math.round((previewImg.naturalWidth || 480) * scale);
            c.height = Math.round((previewImg.naturalHeight || 360) * scale);
            c.getContext('2d').drawImage(previewImg, 0, 0, c.width, c.height);

            descInput.value = JSON.stringify(res.descriptor);
            sampleInput.value = c.toDataURL('image/jpeg', 0.85);
            statusBox.style.color = 'var(--erp-success)';
            statusBox.textContent = 'Wajah terdeteksi valid (128-dim descriptor siap disimpan).';
            submitBtn.disabled = false;
          } catch (e) {
            statusBox.style.color = 'var(--erp-danger)';
            statusBox.textContent = 'Gagal memproses wajah dari gambar.';
          }
        };
      };
      reader.readAsDataURL(f);
    });
  })();
</script>
<?= $this->endSection() ?>
