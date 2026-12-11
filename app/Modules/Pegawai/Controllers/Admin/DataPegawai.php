<?php

namespace Modules\Pegawai\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;
use App\Core\CodeGeneratorService;
use App\Core\FaceVerificationService;
use Modules\Auth\Models\UserModel;
use Modules\Jabatan\Models\JabatanModel;
use Modules\LokasiPresensi\Models\LokasiPresensiModel;
use Modules\Pegawai\Models\PegawaiModel;

class DataPegawai extends BaseController
{
    public function __construct()
    {
        helper(['url', 'form']);
    }

    public function index()
    {
        $db           = \Config\Database::connect();
        $pegawaiModel = new PegawaiModel();
        $q            = trim((string) $this->request->getGet('q'));
        $branchFilter = $this->request->getGet('branch') ?: erp_active_branch_id();
        $jabatanFilter = trim((string) $this->request->getGet('jabatan'));

        $builder = $pegawaiModel
            ->select('mst_pegawai.*, mst_users.username, mst_users.status, mst_users.role, mst_lokasi_presensi.nama_lokasi')
            ->join('mst_users', 'mst_users.id_pegawai = mst_pegawai.id', 'left')
            ->join('mst_lokasi_presensi', 'mst_lokasi_presensi.id = mst_pegawai.lokasi_presensi', 'left');

        if ($q !== '') {
            $builder->groupStart()
                ->like('mst_pegawai.nama', $q)
                ->orLike('mst_pegawai.nip', $q)
                ->orLike('mst_users.username', $q)
                ->groupEnd();
        }
        if ($branchFilter) {
            $builder->where('mst_pegawai.lokasi_presensi', (int) $branchFilter);
        }
        if ($jabatanFilter !== '') {
            $builder->where('mst_pegawai.jabatan', $jabatanFilter);
        }

        $pegawai = $builder->orderBy('mst_pegawai.id', 'DESC')->paginate(15, 'pegawai');

        return view('Modules\Pegawai\Views\admin\data_pegawai', [
            'title'         => 'Direktori Pegawai',
            'subtitle'      => 'Kelola profil karyawan, penempatan cabang, jabatan, dan hak akses.',
            'pegawai'       => $pegawai,
            'pager'         => $pegawaiModel->pager,
            'q'             => $q,
            'branchFilter'  => $branchFilter,
            'jabatanFilter' => $jabatanFilter,
            'branches'      => erp_branches(),
            'jabatanList'   => (new JabatanModel())->orderBy('jabatan', 'ASC')->findAll(),
            'hasDeptTable'  => $db->tableExists('org_departments'),
        ]);
    }

    public function detail($id)
    {
        $db            = \Config\Database::connect();
        $pegawaiModel  = new PegawaiModel();
        $lokasiModel   = new LokasiPresensiModel();
        $pegawai       = $pegawaiModel->detailPegawai($id);

        if (! $pegawai) {
            return redirect()->to(base_url('admin/data_pegawai'))->with('error', 'Data pegawai tidak ditemukan.');
        }

        $lokasi = $lokasiModel->find($pegawai['lokasi_presensi'] ?? null);

        $extra = [
            'department'   => null,
            'contracts'    => [],
            'leaveBalance' => [],
            'assets'       => [],
            'salaryItems'  => [],
            'payComponents'=> [],
            'faceProfiles' => FaceVerificationService::getActiveProfiles((int) $id, $db),
        ];

        if ($db->tableExists('org_departments') && ! empty($pegawai['id_department'])) {
            $extra['department'] = $db->table('org_departments')->where('id', $pegawai['id_department'])->get()->getRowArray();
        }
        if ($db->tableExists('hr_contracts')) {
            $extra['contracts'] = $db->table('hr_contracts')->where('id_pegawai', $id)->orderBy('id', 'DESC')->get()->getResultArray();
        }
        if ($db->tableExists('hr_leave_balances')) {
            $extra['leaveBalance'] = $db->table('hr_leave_balances lb')
                ->select('lb.*, lt.name as leave_name, lt.code as leave_code')
                ->join('hr_leave_types lt', 'lt.id = lb.leave_type_id', 'left')
                ->where('lb.id_pegawai', $id)
                ->where('lb.year', (int) date('Y'))
                ->get()
                ->getResultArray();
        }
        if ($db->tableExists('ast_asset_assignments')) {
            $extra['assets'] = $db->table('ast_asset_assignments aa')
                ->select('aa.*, a.asset_code, a.name as asset_name, a.category, a.status as asset_status')
                ->join('ast_assets a', 'a.id = aa.asset_id')
                ->where('aa.id_pegawai', $id)
                ->where('aa.returned_at', null)
                ->get()
                ->getResultArray();
        }
        if ($db->tableExists('pay_employee_salaries')) {
            $extra['salaryItems'] = $db->table('pay_employee_salaries es')
                ->select('es.*, pc.code as component_code, pc.name as component_name, pc.type as component_type, pc.is_basic')
                ->join('pay_components pc', 'pc.id = es.component_id')
                ->where('es.id_pegawai', $id)
                ->orderBy('pc.is_basic', 'DESC')
                ->orderBy('pc.type', 'ASC')
                ->get()
                ->getResultArray();
        }
        if ($db->tableExists('pay_components')) {
            $extra['payComponents'] = $db->table('pay_components')
                ->where('is_active', 1)
                ->orderBy('is_basic', 'DESC')
                ->orderBy('type', 'ASC')
                ->orderBy('code', 'ASC')
                ->get()
                ->getResultArray();
        }

        return view('Modules\Pegawai\Views\admin\detail', [
            'title'           => $pegawai['nama'],
            'subtitle'        => 'NIP ' . $pegawai['nip'] . ' · ' . ($pegawai['jabatan'] ?? '-'),
            'breadcrumbs'     => [
                ['label' => 'Pegawai', 'url' => base_url('admin/data_pegawai')],
                ['label' => $pegawai['nama']],
            ],
            'lokasi_presensi' => $lokasi,
            'pegawai'         => $pegawai,
            'extra'           => $extra,
        ]);
    }

    public function saveFace($id)
    {
        $pegawai = (new PegawaiModel())->find((int) $id);
        if (! $pegawai) {
            return redirect()->to(base_url('admin/data_pegawai'))->with('error', 'Pegawai tidak ditemukan.');
        }

        $descriptor = FaceVerificationService::parseDescriptor($this->request->getPost('descriptor_json'));
        $label      = (string) $this->request->getPost('label');
        $sample     = (string) $this->request->getPost('sample_image');
        $res        = FaceVerificationService::saveProfile((int) $id, $label, $descriptor, $sample, (int) session()->get('user_id'));

        if (! $res['ok']) {
            return redirect()->to(base_url('admin/data_pegawai/detail/' . $id . '?tab=wajah'))->with('error', $res['error']);
        }

        return redirect()->to(base_url('admin/data_pegawai/detail/' . $id . '?tab=wajah'))->with('success', 'Sampel wajah pegawai berhasil didaftarkan.');
    }

    public function deleteFace($id, $faceId)
    {
        $ok = FaceVerificationService::deleteProfile((int) $faceId, (int) $id);

        return redirect()->to(base_url('admin/data_pegawai/detail/' . $id . '?tab=wajah'))
            ->with($ok ? 'success' : 'error', $ok ? 'Sampel wajah dihapus.' : 'Sampel wajah tidak ditemukan.');
    }

    public function generateNIP(): string
    {
        return CodeGeneratorService::nextCode('mst_pegawai', 'nip', 'PEG-', 4);
    }

    public function form($id = null)
    {
        $db           = \Config\Database::connect();
        $lokasiModel  = new LokasiPresensiModel();
        $jabatanModel = new JabatanModel();
        $pegawaiModel = new PegawaiModel();

        $pegawai = $id ? $pegawaiModel->editPegawai($id) : null;
        if ($id && ! $pegawai) {
            return redirect()->to(base_url('admin/data_pegawai'))->with('error', 'Data pegawai tidak ditemukan.');
        }

        $roles = $db->tableExists('sys_roles')
            ? $db->table('sys_roles')->orderBy('id', 'ASC')->get()->getResultArray()
            : [];
        $userRoles = ($id && $pegawai && $db->tableExists('sys_user_roles'))
            ? array_column(
                $db->table('sys_user_roles ur')
                    ->select('ur.role_id')
                    ->join('mst_users u', 'u.id = ur.user_id')
                    ->where('u.id_pegawai', $id)
                    ->get()
                    ->getResultArray(),
                'role_id'
            )
            : [];

        $departments = $db->tableExists('org_departments')
            ? $db->table('org_departments')->orderBy('name', 'ASC')->get()->getResultArray()
            : [];

        return view('Modules\Pegawai\Views\admin\form', [
            'title'           => $id ? 'Edit Pegawai' : 'Tambah Pegawai',
            'breadcrumbs'     => [
                ['label' => 'Pegawai', 'url' => base_url('admin/data_pegawai')],
                ['label' => $id ? 'Edit' : 'Tambah'],
            ],
            'pegawai'         => $pegawai,
            'lokasi_presensi' => $lokasiModel->findAll(),
            'jabatan'         => $jabatanModel->orderBy('jabatan', 'ASC')->findAll(),
            'departments'     => $departments,
            'managers'        => $pegawaiModel->select('id, nip, nama')->orderBy('nama', 'ASC')->findAll(),
            'roles'           => $roles,
            'userRoles'       => $userRoles,
            'validation'      => \Config\Services::validation(),
        ]);
    }

    public function save($id = null)
    {
        $db           = \Config\Database::connect();
        $pegawaiModel = new PegawaiModel();
        $userModel    = new UserModel();
        $existingUser = $id ? $userModel->where('id_pegawai', $id)->first() : null;

        $uniqueRule = $existingUser
            ? 'is_unique[mst_users.username,id,' . $existingUser['id'] . ']'
            : 'is_unique[mst_users.username]';

        $rules = [
            'nama'     => 'required|min_length[2]|max_length[255]',
            'username' => [
                'rules'  => 'required|alpha_dash|' . $uniqueRule,
                'errors' => [
                    'alpha_dash' => 'Username hanya boleh berisi huruf, angka, strip, atau underscore.',
                    'is_unique'  => 'Username sudah digunakan.',
                ],
            ],
            'foto' => [
                'rules'  => 'max_size[foto,5120]|mime_in[foto,image/png,image/jpeg,image/webp]',
                'errors' => [
                    'max_size' => 'Ukuran foto maksimal 5MB.',
                    'mime_in'  => 'Format foto harus PNG, JPG, atau WEBP.',
                ],
            ],
        ];

        $userPass = (string) $this->request->getPost('password');
        if (! $id || $userPass !== '') {
            $rules['password']            = 'required|min_length[6]';
            $rules['konfirmasi_password'] = [
                'rules'  => 'matches[password]',
                'errors' => ['matches' => 'Konfirmasi password tidak cocok.'],
            ];
        }

        if (! $this->validate($rules)) {
            return $this->form($id);
        }

        $foto     = $this->request->getFile('foto');
        $namaFoto = (string) ($this->request->getPost('foto_digunakan') ?: '');
        if ($foto && $foto->isValid() && ! $foto->hasMoved()) {
            $namaFoto = $foto->getRandomName();
            $foto->move(FCPATH . 'profile', $namaFoto);
        }

        $jabatanInput = (string) $this->request->getPost('jabatan');
        $pegawaiData  = [
            'nama'            => $this->request->getPost('nama'),
            'jenis_kelamin'   => $this->request->getPost('jenis_kelamin'),
            'alamat'          => $this->request->getPost('alamat'),
            'no_handphone'    => $this->request->getPost('no_handphone'),
            'jabatan'         => $jabatanInput,
            'lokasi_presensi' => (int) $this->request->getPost('lokasi_presensi'),
            'foto'            => $namaFoto,
        ];

        // Optional ERP columns if Phase 1 migration has already run
        if ($db->fieldExists('id_jabatan', 'mst_pegawai')) {
            $jabRow = $db->table('mst_jabatan')->where('jabatan', $jabatanInput)->get()->getRowArray();
            $pegawaiData['id_jabatan'] = $jabRow['id'] ?? null;
        }
        foreach (['id_department', 'manager_id'] as $intCol) {
            if ($db->fieldExists($intCol, 'mst_pegawai')) {
                $val = $this->request->getPost($intCol);
                $pegawaiData[$intCol] = $val ? (int) $val : null;
            }
        }
        foreach (['email', 'employment_status', 'join_date', 'bank_name', 'bank_account_no', 'bank_account_name'] as $strCol) {
            if ($db->fieldExists($strCol, 'mst_pegawai')) {
                $val = trim((string) $this->request->getPost($strCol));
                $pegawaiData[$strCol] = $val !== '' ? $val : null;
            }
        }
        if ($db->fieldExists('id_branch', 'mst_pegawai')) {
            $pegawaiData['id_branch'] = (int) $this->request->getPost('lokasi_presensi');
        }

        $oldRow = $id ? $pegawaiModel->find($id) : null;

        if ($id) {
            $pegawaiModel->update($id, $pegawaiData);
            $idPegawai = (int) $id;
        } else {
            $pegawaiData['nip'] = $this->generateNIP();
            $pegawaiModel->insert($pegawaiData);
            $idPegawai = (int) $pegawaiModel->getInsertID();
        }

        $passwordHash = $userPass !== ''
            ? password_hash($userPass, PASSWORD_DEFAULT)
            : (string) $this->request->getPost('password_digunakan');

        $legacyRole = (string) ($this->request->getPost('role') ?: 'Pegawai');
        $userStatus = (string) ($this->request->getPost('status') ?: 'Aktif');
        $userData   = [
            'username' => $this->request->getPost('username'),
            'password' => $passwordHash,
            'status'   => $userStatus,
            'role'     => $legacyRole,
        ];
        if ($db->fieldExists('email', 'mst_users')) {
            $userData['email'] = trim((string) $this->request->getPost('email')) ?: null;
        }

        if ($existingUser) {
            $userModel->update($existingUser['id'], $userData);
            $userId = (int) $existingUser['id'];
        } else {
            $userData['id_pegawai'] = $idPegawai;
            $userModel->insert($userData);
            $userId = (int) $userModel->getInsertID();
        }

        // Sync RBAC roles if sys_user_roles exists
        if ($db->tableExists('sys_user_roles')) {
            $selectedRoleIds = $this->request->getPost('rbac_roles');
            if (is_array($selectedRoleIds)) {
                $db->table('sys_user_roles')->where('user_id', $userId)->delete();
                foreach ($selectedRoleIds as $rid) {
                    if ((int) $rid > 0) {
                        $db->table('sys_user_roles')->insert([
                            'user_id' => $userId,
                            'role_id' => (int) $rid,
                        ]);
                    }
                }
            } elseif (! $existingUser) {
                $defaultCode = $legacyRole === 'Admin' ? 'super_admin' : 'employee';
                $roleRow     = $db->table('sys_roles')->where('code', $defaultCode)->get()->getRowArray();
                if ($roleRow) {
                    $db->table('sys_user_roles')->insert([
                        'user_id' => $userId,
                        'role_id' => (int) $roleRow['id'],
                    ]);
                }
            }
        }

        AuditService::log(
            $id ? 'update' : 'create',
            'mst_pegawai',
            $idPegawai,
            ($id ? 'Perbarui' : 'Tambah') . ' pegawai: ' . $pegawaiData['nama'],
            $oldRow,
            $pegawaiData
        );

        return redirect()->to(base_url('admin/data_pegawai'))->with('success', 'Data pegawai berhasil disimpan.');
    }

    public function delete($id)
    {
        $pegawaiModel = new PegawaiModel();
        $userModel    = new UserModel();
        $pegawai      = $pegawaiModel->find($id);

        if ($pegawai) {
            $userModel->where('id_pegawai', $id)->delete();
            $pegawaiModel->delete($id);
            AuditService::log('delete', 'mst_pegawai', $id, 'Hapus pegawai: ' . $pegawai['nama'], $pegawai, null);
            return redirect()->to(base_url('admin/data_pegawai'))->with('success', 'Data pegawai berhasil dihapus.');
        }

        return redirect()->to(base_url('admin/data_pegawai'))->with('error', 'Data pegawai tidak ditemukan.');
    }
}
