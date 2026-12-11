<?php

namespace Modules\Organization\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;
use App\Core\CodeGeneratorService;
use App\Core\FileUploadService;
use Modules\Pegawai\Models\PegawaiModel;

class Organization extends BaseController
{
    public function company()
    {
        $db        = \Config\Database::connect();
        $editSid   = (int) $this->request->getGet('edit_signer');
        $signers   = $db->tableExists('org_signers')
            ? $db->table('org_signers')->orderBy('is_default', 'DESC')->orderBy('id', 'ASC')->get()->getResultArray()
            : [];
        $editSigner = $editSid > 0 && $db->tableExists('org_signers')
            ? $db->table('org_signers')->where('id', $editSid)->get()->getRowArray()
            : null;

        return view('Modules\Organization\Views\company', [
            'title'       => 'Profil Perusahaan & Pejabat',
            'subtitle'    => 'Identitas legal, pimpinan direktur, rekening bank resmi, stempel, dan pejabat penandatangan.',
            'breadcrumbs' => [
                ['label' => 'Perusahaan & Cabang', 'url' => base_url('admin/lokasi_presensi')],
                ['label' => 'Profil Perusahaan'],
            ],
            'company'     => erp_company(),
            'signers'     => $signers,
            'editSigner'  => $editSigner,
            'pegawaiList' => (new PegawaiModel())->orderBy('nama', 'ASC')->findAll(),
            'validation'  => \Config\Services::validation(),
        ]);
    }

    public function saveCompany()
    {
        $db       = \Config\Database::connect();
        $existing = $db->table('org_companies')->orderBy('id', 'ASC')->get()->getRowArray();

        $rules    = [];
        $logoFile = $this->request->getFile('logo');
        if ($logoFile && $logoFile->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['logo'] = [
                'rules'  => 'is_image[logo]|mime_in[logo,image/png,image/jpeg,image/webp]|max_size[logo,2048]',
                'errors' => [
                    'is_image' => 'File logo harus berupa gambar yang valid.',
                    'mime_in'  => 'Format logo hanya mendukung PNG, JPG, atau WEBP.',
                    'max_size' => 'Ukuran file logo maksimal 2MB.',
                ],
            ];
        }
        $stampFile = $this->request->getFile('stamp_image');
        if ($stampFile && $stampFile->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['stamp_image'] = [
                'rules'  => 'is_image[stamp_image]|mime_in[stamp_image,image/png,image/jpeg,image/webp]|max_size[stamp_image,2048]',
                'errors' => [
                    'is_image' => 'File stempel harus berupa gambar yang valid.',
                    'mime_in'  => 'Format stempel hanya mendukung PNG, JPG, atau WEBP.',
                    'max_size' => 'Ukuran file stempel maksimal 2MB.',
                ],
            ];
        }

        if ($rules !== [] && ! $this->validate($rules)) {
            $signers = $db->tableExists('org_signers')
                ? $db->table('org_signers')->orderBy('is_default', 'DESC')->orderBy('id', 'ASC')->get()->getResultArray()
                : [];
            return view('Modules\Organization\Views\company', [
                'title'       => 'Profil Perusahaan & Pejabat',
                'breadcrumbs' => [
                    ['label' => 'Perusahaan & Cabang', 'url' => base_url('admin/lokasi_presensi')],
                    ['label' => 'Profil Perusahaan'],
                ],
                'company'     => $existing ?: erp_company(),
                'signers'     => $signers,
                'editSigner'  => null,
                'pegawaiList' => (new PegawaiModel())->orderBy('nama', 'ASC')->findAll(),
                'validation'  => $this->validator,
            ]);
        }

        $logoFilename = FileUploadService::handleLogoUpload(
            $logoFile,
            (string) ($existing['logo'] ?? ''),
            (bool) $this->request->getPost('remove_logo')
        );
        $stampFilename = FileUploadService::handleLogoUpload(
            $stampFile,
            (string) ($existing['stamp_image'] ?? ''),
            (bool) $this->request->getPost('remove_stamp_image'),
            'uploads/stamps'
        );

        $directorName  = trim((string) $this->request->getPost('director_name'));
        $directorTitle = trim((string) $this->request->getPost('director_title')) ?: 'Direktur Utama';

        $workDaysPost = $this->request->getPost('work_days');
        $workDaysVal  = (string) ($existing['work_days'] ?? '1,2,3,4,5');
        if (is_array($workDaysPost) && $workDaysPost !== []) {
            $cleanDays = array_values(array_unique(array_filter(array_map('intval', $workDaysPost), static fn ($d) => $d >= 1 && $d <= 7)));
            sort($cleanDays);
            if ($cleanDays !== []) {
                $workDaysVal = implode(',', $cleanDays);
            }
        }

        $data = [
            'code'              => strtoupper(trim((string) $this->request->getPost('code')) ?: 'CMP-01'),
            'name'              => trim((string) $this->request->getPost('name')),
            'legal_name'        => trim((string) $this->request->getPost('legal_name')),
            'tax_id'            => trim((string) $this->request->getPost('tax_id')),
            'email'             => trim((string) $this->request->getPost('email')),
            'phone'             => trim((string) $this->request->getPost('phone')),
            'website'           => trim((string) $this->request->getPost('website')),
            'city'              => trim((string) $this->request->getPost('city')),
            'address'           => trim((string) $this->request->getPost('address')),
            'currency'          => strtoupper(trim((string) $this->request->getPost('currency')) ?: 'IDR'),
            'work_days'         => $workDaysVal,
            'director_name'     => $directorName,
            'director_title'    => $directorTitle,
            'nib'               => trim((string) $this->request->getPost('nib')),
            'deed_number'       => trim((string) $this->request->getPost('deed_number')),
            'bank_name'         => trim((string) $this->request->getPost('bank_name')),
            'bank_account_no'   => trim((string) $this->request->getPost('bank_account_no')),
            'bank_account_name' => trim((string) $this->request->getPost('bank_account_name')),
            'logo'              => $logoFilename !== '' ? $logoFilename : null,
            'stamp_image'       => $stampFilename !== '' ? $stampFilename : null,
            'updated_at'        => date('Y-m-d H:i:s'),
        ];

        // Keep legacy signer_name / signer_title synced with primary director when blank or matching old director
        $oldDirector = trim((string) ($existing['director_name'] ?? ''));
        $oldSigner   = trim((string) ($existing['signer_name'] ?? ''));
        if ($directorName !== '' && ($oldSigner === '' || $oldSigner === $oldDirector || $oldSigner === 'John Doe')) {
            $data['signer_name']  = $directorName;
            $data['signer_title'] = $directorTitle;
        }

        if ($existing) {
            $db->table('org_companies')->where('id', $existing['id'])->update($data);
            $id = $existing['id'];
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $db->table('org_companies')->insert($data);
            $id = $db->insertID();
        }

        // Ensure default org_signers entry stays present for directors
        if ($directorName !== '' && $db->tableExists('org_signers')) {
            $defaultRow = $db->table('org_signers')->where('is_default', 1)->get()->getRowArray();
            if (! $defaultRow) {
                $now = date('Y-m-d H:i:s');
                $db->table('org_signers')->insert([
                    'name'       => $directorName,
                    'title'      => $directorTitle,
                    'role_scope' => 'all',
                    'is_default' => 1,
                    'is_active'  => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        AuditService::log('update', 'org_companies', $id, 'Perbarui profil perusahaan: ' . $data['name'], $existing, $data);

        return redirect()->to(base_url('admin/organization/company'))->with('success', 'Profil perusahaan, legalitas, dan direktur berhasil diperbarui.');
    }

    public function saveSigner($id = null)
    {
        $db   = \Config\Database::connect();
        $name = trim((string) $this->request->getPost('name'));
        $title = trim((string) $this->request->getPost('title'));
        if ($name === '' || $title === '') {
            return redirect()->back()->withInput()->with('error', 'Nama pejabat dan jabatan resmi wajib diisi.');
        }

        $existing = $id ? $db->table('org_signers')->where('id', (int) $id)->get()->getRowArray() : null;
        $sigFile  = $this->request->getFile('signature_image');
        if ($sigFile && $sigFile->getError() !== UPLOAD_ERR_NO_FILE) {
            $valid = $this->validate([
                'signature_image' => [
                    'rules'  => 'is_image[signature_image]|mime_in[signature_image,image/png,image/jpeg,image/webp]|max_size[signature_image,2048]',
                    'errors' => [
                        'is_image' => 'File tanda tangan harus berupa gambar yang valid.',
                        'mime_in'  => 'Format tanda tangan hanya mendukung PNG, JPG, atau WEBP.',
                        'max_size' => 'Ukuran file tanda tangan maksimal 2MB.',
                    ],
                ],
            ]);
            if (! $valid) {
                return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
            }
        }

        $sigFilename = FileUploadService::handleLogoUpload(
            $sigFile,
            (string) ($existing['signature_image'] ?? ''),
            (bool) $this->request->getPost('remove_signature_image'),
            'uploads/signatures'
        );

        $scope = in_array($this->request->getPost('role_scope'), ['all', 'executive', 'hr', 'finance', 'legal'], true)
            ? (string) $this->request->getPost('role_scope')
            : 'all';
        $isDefault = $this->request->getPost('is_default') ? 1 : 0;
        $pegawaiId = (int) $this->request->getPost('pegawai_id') ?: null;

        if ($isDefault === 1) {
            $db->table('org_signers')->update(['is_default' => 0]);
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'pegawai_id'      => $pegawaiId,
            'name'            => $name,
            'title'           => $title,
            'identity_no'     => trim((string) $this->request->getPost('identity_no')),
            'role_scope'      => $scope,
            'signature_image' => $sigFilename !== '' ? $sigFilename : null,
            'is_default'      => $isDefault,
            'is_active'       => $this->request->getPost('is_active') === '0' ? 0 : 1,
            'updated_at'      => $now,
        ];

        if ($existing) {
            $db->table('org_signers')->where('id', $existing['id'])->update($data);
            $sid = (int) $existing['id'];
        } else {
            $data['created_at'] = $now;
            $db->table('org_signers')->insert($data);
            $sid = (int) $db->insertID();
        }

        if ($isDefault === 1) {
            $db->table('org_companies')->update([
                'signer_name'  => $name,
                'signer_title' => $title,
                'updated_at'   => $now,
            ]);
        }

        AuditService::log($existing ? 'update' : 'create', 'org_signers', $sid, "Simpan pejabat penandatangan: {$name} ({$title})");

        return redirect()->to(base_url('admin/organization/company'))->with('success', "Pejabat penandatangan {$name} berhasil disimpan.");
    }

    public function deleteSigner($id)
    {
        $db  = \Config\Database::connect();
        $row = $db->table('org_signers')->where('id', (int) $id)->get()->getRowArray();
        if (! $row) {
            return redirect()->to(base_url('admin/organization/company'))->with('error', 'Data pejabat tidak ditemukan.');
        }

        FileUploadService::deleteFile((string) ($row['signature_image'] ?? ''), 'uploads/signatures');
        $db->table('org_signers')->where('id', (int) $id)->delete();
        AuditService::log('delete', 'org_signers', (int) $id, 'Hapus pejabat penandatangan: ' . $row['name']);

        return redirect()->to(base_url('admin/organization/company'))->with('success', 'Pejabat penandatangan dihapus.');
    }

    public function departmentForm($id = null)
    {
        $db   = \Config\Database::connect();
        $dept = $id ? $db->table('org_departments')->where('id', $id)->get()->getRowArray() : null;

        return view('Modules\Organization\Views\department_form', [
            'title'       => $id ? 'Edit Departemen' : 'Tambah Departemen',
            'breadcrumbs' => [
                ['label' => 'Departemen & Jabatan', 'url' => base_url('admin/jabatan')],
                ['label' => $id ? 'Edit' : 'Tambah'],
            ],
            'department'  => $dept,
            'branches'    => erp_branches(),
            'pegawaiList' => (new PegawaiModel())->orderBy('nama', 'ASC')->findAll(),
        ]);
    }

    public function saveDepartment($id = null)
    {
        $db   = \Config\Database::connect();
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Nama departemen wajib diisi.');
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        if ($code === '') {
            $code = CodeGeneratorService::nextCode('org_departments', 'code', 'DEP-', 3);
        }

        $data = [
            'branch_id'       => $this->request->getPost('branch_id') ? (int) $this->request->getPost('branch_id') : null,
            'code'            => $code,
            'name'            => $name,
            'head_pegawai_id' => $this->request->getPost('head_pegawai_id') ? (int) $this->request->getPost('head_pegawai_id') : null,
            'updated_at'      => date('Y-m-d H:i:s'),
        ];

        if ($id) {
            $db->table('org_departments')->where('id', (int) $id)->update($data);
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $db->table('org_departments')->insert($data);
            $id = $db->insertID();
        }

        AuditService::log($id ? 'update' : 'create', 'org_departments', $id, 'Simpan departemen: ' . $name);

        return redirect()->to(base_url('admin/jabatan'))->with('success', 'Data departemen berhasil disimpan.');
    }

    public function deleteDepartment($id)
    {
        $db  = \Config\Database::connect();
        $row = $db->table('org_departments')->where('id', (int) $id)->get()->getRowArray();
        if ($row) {
            $db->table('org_departments')->where('id', (int) $id)->delete();
            AuditService::log('delete', 'org_departments', $id, 'Hapus departemen: ' . $row['name']);
            return redirect()->to(base_url('admin/jabatan'))->with('success', 'Departemen berhasil dihapus.');
        }

        return redirect()->to(base_url('admin/jabatan'))->with('error', 'Departemen tidak ditemukan.');
    }
}
