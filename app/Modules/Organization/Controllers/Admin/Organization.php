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
        return view('Modules\Organization\Views\company', [
            'title'       => 'Profil Perusahaan',
            'breadcrumbs' => [
                ['label' => 'Perusahaan & Cabang', 'url' => base_url('admin/lokasi_presensi')],
                ['label' => 'Profil Perusahaan'],
            ],
            'company'     => erp_company(),
            'validation'  => \Config\Services::validation(),
        ]);
    }

    public function saveCompany()
    {
        $db       = \Config\Database::connect();
        $existing = $db->table('org_companies')->orderBy('id', 'ASC')->get()->getRowArray();

        $logoFile = $this->request->getFile('logo');
        if ($logoFile && $logoFile->getError() !== UPLOAD_ERR_NO_FILE) {
            $valid = $this->validate([
                'logo' => [
                    'rules'  => 'is_image[logo]|mime_in[logo,image/png,image/jpeg,image/webp]|max_size[logo,2048]',
                    'errors' => [
                        'is_image' => 'File logo harus berupa gambar yang valid.',
                        'mime_in'  => 'Format logo hanya mendukung PNG, JPG, atau WEBP.',
                        'max_size' => 'Ukuran file logo maksimal 2MB.',
                    ],
                ],
            ]);
            if (! $valid) {
                return view('Modules\Organization\Views\company', [
                    'title'       => 'Profil Perusahaan',
                    'breadcrumbs' => [
                        ['label' => 'Perusahaan & Cabang', 'url' => base_url('admin/lokasi_presensi')],
                        ['label' => 'Profil Perusahaan'],
                    ],
                    'company'     => $existing ?: erp_company(),
                    'validation'  => $this->validator,
                ]);
            }
        }

        $logoFilename = FileUploadService::handleLogoUpload(
            $logoFile,
            (string) ($existing['logo'] ?? ''),
            (bool) $this->request->getPost('remove_logo')
        );

        $data = [
            'code'       => strtoupper(trim((string) $this->request->getPost('code')) ?: 'CMP-01'),
            'name'       => trim((string) $this->request->getPost('name')),
            'legal_name' => trim((string) $this->request->getPost('legal_name')),
            'tax_id'     => trim((string) $this->request->getPost('tax_id')),
            'email'      => trim((string) $this->request->getPost('email')),
            'phone'      => trim((string) $this->request->getPost('phone')),
            'address'    => trim((string) $this->request->getPost('address')),
            'currency'   => strtoupper(trim((string) $this->request->getPost('currency')) ?: 'IDR'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($db->fieldExists('logo', 'org_companies')) {
            $data['logo'] = $logoFilename !== '' ? $logoFilename : null;
        }

        if ($existing) {
            $db->table('org_companies')->where('id', $existing['id'])->update($data);
            $id = $existing['id'];
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $db->table('org_companies')->insert($data);
            $id = $db->insertID();
        }

        AuditService::log('update', 'org_companies', $id, 'Perbarui profil perusahaan: ' . $data['name'], $existing, $data);

        return redirect()->to(base_url('admin/lokasi_presensi'))->with('success', 'Profil perusahaan berhasil diperbarui.');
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
