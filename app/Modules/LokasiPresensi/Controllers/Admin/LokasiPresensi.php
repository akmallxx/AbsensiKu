<?php

namespace Modules\LokasiPresensi\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;
use App\Core\FileUploadService;
use App\Core\GeoService;
use Modules\LokasiPresensi\Models\LokasiPresensiModel;

class LokasiPresensi extends BaseController
{
    public function index()
    {
        $db                  = \Config\Database::connect();
        $lokasiPresensiModel = new LokasiPresensiModel();
        $holidays            = $db->tableExists('hr_holidays')
            ? $db->table('hr_holidays h')
                ->select('h.*, lp.nama_lokasi as branch_name')
                ->join('mst_lokasi_presensi lp', 'lp.id = h.branch_id', 'left')
                ->orderBy('h.holiday_date', 'DESC')
                ->get()
                ->getResultArray()
            : [];

        return view('Modules\LokasiPresensi\Views\admin\lokasi_presensi', [
            'title'           => 'Perusahaan & Cabang',
            'subtitle'        => 'Profil perusahaan aktif, hari kerja cabang, kalender libur, serta geofence presensi.',
            'company'         => erp_company(),
            'hasOrgTables'    => $db->tableExists('org_companies'),
            'lokasi_presensi' => $lokasiPresensiModel->orderBy('id', 'ASC')->findAll(),
            'holidays'        => $holidays,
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

        $parsedLat = GeoService::parseCoordinate($this->request->getPost('latitude'), -90.0, 90.0);
        $parsedLng = GeoService::parseCoordinate($this->request->getPost('longitude'), -180.0, 180.0);
        $radius    = (int) $this->request->getPost('radius');

        if (! GeoService::isValidPair($parsedLat, $parsedLng)) {
            return redirect()->back()->withInput()->with('error', 'Koordinat Latitude/Longitude tidak valid (rentang -90..90 dan -180..180, bukan 0,0).');
        }
        if ($radius < 1) {
            return redirect()->back()->withInput()->with('error', 'Radius presensi minimal 1 meter.');
        }

        $workDaysPost = $this->request->getPost('work_days');
        $workDaysVal  = null;
        if (is_array($workDaysPost) && $workDaysPost !== []) {
            $cleanDays   = array_values(array_unique(array_filter(array_map('intval', $workDaysPost), static fn ($d) => $d >= 1 && $d <= 7)));
            sort($cleanDays);
            $workDaysVal = $cleanDays !== [] ? implode(',', $cleanDays) : null;
        }

        $saveData = [
            'nama_lokasi'   => trim((string) $this->request->getPost('nama_lokasi')),
            'alamat_lokasi' => trim((string) $this->request->getPost('alamat_lokasi')),
            'tipe_lokasi'   => trim((string) $this->request->getPost('tipe_lokasi')),
            'latitude'      => (string) $parsedLat,
            'longitude'     => (string) $parsedLng,
            'radius'        => $radius,
            'zona_waktu'    => trim((string) $this->request->getPost('zona_waktu')),
            'jam_masuk'     => trim((string) $this->request->getPost('jam_masuk')),
            'jam_pulang'    => trim((string) $this->request->getPost('jam_pulang')),
            'work_days'     => $workDaysVal,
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

    public function saveHoliday()
    {
        $db   = \Config\Database::connect();
        $date = trim((string) $this->request->getPost('holiday_date'));
        $name = trim((string) $this->request->getPost('name'));
        if ($date === '' || $name === '') {
            return redirect()->to(base_url('admin/lokasi_presensi'))->with('error', 'Tanggal dan nama hari libur wajib diisi.');
        }

        $branchId = $this->request->getPost('branch_id') ? (int) $this->request->getPost('branch_id') : null;
        $db->table('hr_holidays')->insert([
            'holiday_date' => $date,
            'name'         => $name,
            'branch_id'    => $branchId,
            'is_active'    => 1,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        AuditService::log('create', 'hr_holidays', (int) $db->insertID(), "Tambah hari libur {$date}: {$name}");

        return redirect()->to(base_url('admin/lokasi_presensi'))->with('success', "Hari libur {$name} ({$date}) berhasil ditambahkan.");
    }

    public function deleteHoliday($id)
    {
        $db  = \Config\Database::connect();
        $row = $db->table('hr_holidays')->where('id', (int) $id)->get()->getRowArray();
        if ($row) {
            $db->table('hr_holidays')->where('id', (int) $id)->delete();
            AuditService::log('delete', 'hr_holidays', (int) $id, 'Hapus hari libur: ' . $row['name']);
        }

        return redirect()->to(base_url('admin/lokasi_presensi'))->with('success', 'Hari libur berhasil dihapus.');
    }
}
