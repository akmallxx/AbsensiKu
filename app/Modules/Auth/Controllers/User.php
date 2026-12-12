<?php

namespace Modules\Auth\Controllers;

use App\Controllers\BaseController;
use App\Core\AuditService;
use App\Core\PermissionService;
use Modules\Auth\Models\UserModel;
use Modules\LokasiPresensi\Models\LokasiPresensiModel;
use Modules\Pegawai\Models\PegawaiModel;

class User extends BaseController
{
    public function login()
    {
        if (session()->get('logged_in')) {
            return redirect()->to((new PermissionService())->isManagementUser() ? base_url('admin/home') : base_url('home'));
        }

        return view('Modules\Auth\Views\login', [
            'validation' => \Config\Services::validation(),
        ]);
    }

    public function login_action()
    {
        $session         = session();
        $userModel       = new UserModel();
        $pegawaiModel    = new PegawaiModel();
        $lokasiPresensi  = new LokasiPresensiModel();

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        $user = $userModel->where('username', $username)->first();
        if (! $user) {
            $session->setFlashdata('pesan', "Username '{$username}' tidak terdaftar.");
            return redirect()->to(base_url('login'));
        }

        if (strtolower((string) ($user['status'] ?? '')) !== 'aktif') {
            $session->setFlashdata('pesan', 'Akun Anda sedang dinonaktifkan. Hubungi administrator.');
            return redirect()->to(base_url('login'));
        }

        if (! password_verify($password, (string) $user['password'])) {
            AuditService::log('login_failed', 'mst_users', $user['id'], "Percobaan login gagal untuk {$username}");
            $session->setFlashdata('pesan', 'Password yang Anda masukkan salah.');
            return redirect()->to(base_url('login'));
        }

        $pegawaiId = (int) $user['id_pegawai'];
        $cekPegawai = $pegawaiModel->where('id', $pegawaiId)->first();
        if (! $cekPegawai) {
            $session->setFlashdata('pesan', 'Data profil pegawai tidak ditemukan.');
            return redirect()->to(base_url('login'));
        }

        $pegawaiDetail = $pegawaiModel->detailPegawai($pegawaiId) ?: $cekPegawai;
        $fotoUrl       = base_url(! empty($cekPegawai['foto']) ? 'profile/' . $cekPegawai['foto'] : 'profile/nopp.png');
        $lokasi        = $lokasiPresensi->find($cekPegawai['lokasi_presensi'] ?? null);

        $session->regenerate(true);
        $session->set([
            'user_id'    => (int) $user['id'],
            'username'   => $user['username'],
            'role_id'    => $user['role'],
            'logged_in'  => true,
            'foto'       => $fotoUrl,
            'nama'       => $cekPegawai['nama'],
            'id_pegawai' => $pegawaiId,
            'lokasi'     => $lokasi,
            'pegawai'    => $pegawaiDetail,
        ]);

        // Update last_login_at if column exists
        $db = \Config\Database::connect();
        if ($db->fieldExists('last_login_at', 'mst_users')) {
            $db->table('mst_users')->where('id', $user['id'])->update([
                'last_login_at' => date('Y-m-d H:i:s'),
            ]);
        }

        erp_permission()->resetCache();
        AuditService::log('login', 'mst_users', $user['id'], "Login berhasil: {$user['username']}");

        if (erp_permission()->isManagementUser()) {
            return redirect()->to(base_url('admin/home'));
        }

        return redirect()->to(base_url('home'));
    }

    public function logout()
    {
        $userId   = session()->get('user_id');
        $username = session()->get('username');
        if ($userId) {
            AuditService::log('logout', 'mst_users', $userId, "Logout: {$username}");
        }

        session()->destroy();

        return redirect()->to(base_url('login'));
    }
}
