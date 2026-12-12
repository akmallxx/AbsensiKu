<?php

namespace Modules\Pegawai\Controllers\Pegawai;

use App\Controllers\BaseController;
use App\Core\AuditService;
use Modules\Auth\Models\UserModel;
use Modules\LokasiPresensi\Models\LokasiPresensiModel;
use Modules\Pegawai\Models\PegawaiModel;

class Profile extends BaseController
{
    public function index()
    {
        $pegawaiModel = new PegawaiModel();
        $lokasiModel  = new LokasiPresensiModel();
        $idPegawai    = (int) session()->get('id_pegawai');

        $pegawai = $pegawaiModel->detailPegawai($idPegawai);
        $lokasi  = $pegawai ? $lokasiModel->find($pegawai['lokasi_presensi'] ?? null) : null;

        return view('Modules\Pegawai\Views\pegawai\index', [
            'title'           => 'Profil Saya',
            'subtitle'        => 'Informasi pribadi dan akun sistem.',
            'pegawai'         => $pegawai,
            'lokasi_presensi' => $lokasi,
        ]);
    }

    public function edit()
    {
        $lokasiModel  = new LokasiPresensiModel();
        $pegawaiModel = new PegawaiModel();
        $idPegawai    = (int) session()->get('id_pegawai');

        return view('Modules\Pegawai\Views\pegawai\edit', [
            'title'           => 'Edit Profil',
            'breadcrumbs'     => [
                ['label' => 'Profil', 'url' => base_url('my/profile')],
                ['label' => 'Edit'],
            ],
            'pegawai'         => $pegawaiModel->editPegawai($idPegawai),
            'lokasi_presensi' => $lokasiModel->findAll(),
            'validation'      => \Config\Services::validation(),
        ]);
    }

    public function update()
    {
        $session      = session();
        $userModel    = new UserModel();
        $pegawaiModel = new PegawaiModel();
        $lokasiModel  = new LokasiPresensiModel();

        $userId    = (int) $session->get('user_id');
        $idPegawai = (int) $session->get('id_pegawai');
        $user      = $userModel->find($userId);

        if (! $user || $idPegawai <= 0) {
            return redirect()->to(base_url('logout'));
        }

        $rules = [
            'nama'     => 'required|min_length[2]|max_length[255]',
            'username' => 'required|alpha_dash|is_unique[mst_users.username,id,' . $user['id'] . ']',
            'foto'     => 'max_size[foto,5120]|mime_in[foto,image/png,image/jpeg,image/webp]',
        ];
        if ((string) $this->request->getPost('password') !== '') {
            $rules['password']            = 'min_length[6]';
            $rules['konfirmasi_password'] = 'matches[password]';
        }

        if (! $this->validate($rules)) {
            return view('Modules\Pegawai\Views\pegawai\edit', [
                'title'           => 'Edit Profil',
                'pegawai'         => $pegawaiModel->editPegawai($idPegawai),
                'lokasi_presensi' => $lokasiModel->findAll(),
                'validation'      => \Config\Services::validation(),
            ]);
        }

        $foto     = $this->request->getFile('foto');
        $namaFoto = (string) ($this->request->getPost('foto_digunakan') ?: '');
        if ($foto && $foto->isValid() && ! $foto->hasMoved()) {
            $namaFoto = $foto->getRandomName();
            $foto->move(FCPATH . 'profile', $namaFoto);
        }

        $pegawaiModel->update($idPegawai, [
            'nama'            => $this->request->getPost('nama'),
            'jenis_kelamin'   => $this->request->getPost('jenis_kelamin'),
            'alamat'          => $this->request->getPost('alamat'),
            'no_handphone'    => $this->request->getPost('no_handphone'),
            'lokasi_presensi' => (int) $this->request->getPost('lokasi_presensi'),
            'foto'            => $namaFoto,
        ]);

        $newPassword = (string) $this->request->getPost('password');
        $password    = $newPassword !== ''
            ? password_hash($newPassword, PASSWORD_DEFAULT)
            : $user['password'];

        $userModel->update($user['id'], [
            'username' => $this->request->getPost('username'),
            'password' => $password,
        ]);

        $pegawaiDetail = $pegawaiModel->detailPegawai($idPegawai);
        $cekPegawai    = $pegawaiModel->find($idPegawai);

        $session->set([
            'username' => $this->request->getPost('username'),
            'foto'     => base_url(! empty($cekPegawai['foto']) ? 'profile/' . $cekPegawai['foto'] : 'profile/nopp.png'),
            'nama'     => $cekPegawai['nama'],
            'lokasi'   => $lokasiModel->find($cekPegawai['lokasi_presensi']),
            'pegawai'  => $pegawaiDetail,
        ]);

        AuditService::log('update', 'mst_pegawai', $idPegawai, 'Pegawai memperbarui profil sendiri');

        return redirect()->to(base_url('my/profile'))->with('success', 'Profil berhasil diperbarui.');
    }
}
