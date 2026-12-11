<?php

namespace Modules\LokasiPresensi\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;
use App\Core\FileUploadService;
use Modules\LokasiPresensi\Models\LokasiPresensiModel;

class LokasiPresensi extends BaseController
{
    public function index()
    {
        $db                  = \Config\Database::connect();
        $lokasiPresensiModel = new LokasiPresensiModel();

        return view('Modules\LokasiPresensi\Views\admin\lokasi_presensi', [
            'title'           => 'Perusahaan & Cabang',
            'subtitle'        => 'Profil perusahaan aktif serta daftar cabang dan geofence presensi.',
            'company'         => erp_company(),
            'hasOrgTables'    => $db->tableExists('org_companies'),
            'lokasi_presensi' => $lokasiPresensiModel->orderBy('id', 'ASC')->findAll(),
        ]);
    }

    public function detail($id)
    {
        $lokasiPresensiModel = new LokasiPresensiModel();
        $row                 = $lokasiPresensiModel->find($id);
        if (! $row) {
            return redirect()->to(base_url('admin/lokasi_presensi'))->with('error', 'Cabang / lokasi tidak ditemukan.');
        }

        return view('Modules\LokasiPresensi\Views\admin\detail', [
            'title'           => $row['nama_lokasi'],
            'breadcrumbs'     => [
                ['label' => 'Perusahaan & Cabang', 'url' => base_url('admin/lokasi_presensi')],
                ['label' => $row['nama_lokasi']],
            ],
            'lokasi_presensi' => $row,
        ]);
    }

    public function form($id = null)
    {
        $lokasiPresensiModel = new LokasiPresensiModel();
        $row                 = $id ? $lokasiPresensiModel->find($id) : null;
        if ($id && ! $row) {
            return redirect()->to(base_url('admin/lokasi_presensi'))->with('error', 'Cabang / lokasi tidak ditemukan.');
        }

        return view('Modules\LokasiPresensi\Views\admin\form', [
            'title'           => $id ? 'Edit Cabang / Lokasi' : 'Tambah Cabang / Lokasi',
            'breadcrumbs'     => [
                ['label' => 'Perusahaan & Cabang', 'url' => base_url('admin/lokasi_presensi')],
                ['label' => $id ? 'Edit' : 'Tambah'],
            ],
            'lokasi_presensi' => $row,
            'validation'      => \Config\Services::validation(),
        ]);
    }

    public function save($id = null)
    {
        $db                  = \Config\Database::connect();
        $lokasiPresensiModel = new LokasiPresensiModel();
        $existingRow         = $id ? $lokasiPresensiModel->find($id) : null;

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
                return view('Modules\LokasiPresensi\Views\admin\form', [
                    'title'           => $id ? 'Edit Cabang / Lokasi' : 'Tambah Cabang / Lokasi',
                    'breadcrumbs'     => [
                        ['label' => 'Perusahaan & Cabang', 'url' => base_url('admin/lokasi_presensi')],
                        ['label' => $id ? 'Edit' : 'Tambah'],
                    ],
                    'lokasi_presensi' => $existingRow,
                    'validation'      => $this->validator,
                ]);
            }
        }

        $logoFilename = FileUploadService::handleLogoUpload(
            $logoFile,
            (string) ($existingRow['logo'] ?? $this->request->getPost('existing_logo') ?? ''),
            (bool) $this->request->getPost('remove_logo')
        );

        $saveData = [
            'nama_lokasi'   => trim((string) $this->request->getPost('nama_lokasi')),
            'alamat_lokasi' => trim((string) $this->request->getPost('alamat_lokasi')),
            'tipe_lokasi'   => trim((string) $this->request->getPost('tipe_lokasi')),
            'latitude'      => trim((string) $this->request->getPost('latitude')),
            'longitude'     => trim((string) $this->request->getPost('longitude')),
            'radius'        => (int) $this->request->getPost('radius'),
            'zona_waktu'    => trim((string) $this->request->getPost('zona_waktu')),
            'jam_masuk'     => trim((string) $this->request->getPost('jam_masuk')),
            'jam_pulang'    => trim((string) $this->request->getPost('jam_pulang')),
        ];
        if ($db->fieldExists('logo', 'mst_lokasi_presensi')) {
            $saveData['logo'] = $logoFilename !== '' ? $logoFilename : null;
        }

        if ($id) {
            $saveData['id'] = (int) $id;
            $lokasiPresensiModel->save($saveData);
            $branchId = (int) $id;
        } else {
            $lokasiPresensiModel->insert($saveData);
            $branchId = (int) $lokasiPresensiModel->getInsertID();
        }

        // Sync with org_branches
        if ($db->tableExists('org_branches')) {
            $company = erp_company();
            $exists  = $db->table('org_branches')->where('id', $branchId)->get()->getRowArray();
            $brData  = [
                'company_id'      => (int) ($company['id'] ?? 1),
                'code'            => 'BR-' . str_pad((string) $branchId, 2, '0', STR_PAD_LEFT),
                'name'            => $saveData['nama_lokasi'],
                'address'         => $saveData['alamat_lokasi'],
                'is_headquarters' => stripos($saveData['tipe_lokasi'], 'pusat') !== false || stripos($saveData['tipe_lokasi'], 'kantor') !== false ? 1 : 0,
                'is_active'       => 1,
                'updated_at'      => date('Y-m-d H:i:s'),
            ];
            if ($db->fieldExists('logo', 'org_branches')) {
                $brData['logo'] = $logoFilename !== '' ? $logoFilename : null;
            }
            if ($exists) {
                $db->table('org_branches')->where('id', $branchId)->update($brData);
            } else {
                $brData['id']         = $branchId;
                $brData['created_at'] = date('Y-m-d H:i:s');
                $db->table('org_branches')->insert($brData);
            }
        }

        AuditService::log($id ? 'update' : 'create', 'mst_lokasi_presensi', $branchId, 'Simpan cabang: ' . $saveData['nama_lokasi']);

        return redirect()->to(base_url('admin/lokasi_presensi'))->with('success', 'Data cabang / lokasi presensi berhasil disimpan.');
    }

    public function delete($id)
    {
        $db                  = \Config\Database::connect();
        $lokasiPresensiModel = new LokasiPresensiModel();
        $row                 = $lokasiPresensiModel->find($id);
        if ($row) {
            if (! empty($row['logo'])) {
                FileUploadService::deleteFile((string) $row['logo']);
            }
            $lokasiPresensiModel->delete($id);
            if ($db->tableExists('org_branches')) {
                $db->table('org_branches')->where('id', $id)->delete();
            }
            AuditService::log('delete', 'mst_lokasi_presensi', $id, 'Hapus cabang: ' . $row['nama_lokasi'], $row, null);
            return redirect()->to(base_url('admin/lokasi_presensi'))->with('success', 'Data cabang / lokasi berhasil dihapus.');
        }

        return redirect()->to(base_url('admin/lokasi_presensi'))->with('error', 'Data cabang tidak ditemukan.');
    }
}
