<?php

namespace Modules\Pegawai\Controllers\Pegawai;

use App\Controllers\BaseController;
use App\Core\FaceVerificationService;

class FaceProfile extends BaseController
{
    public function index()
    {
        $pegawaiId = (int) session()->get('id_pegawai');
        $profiles  = FaceVerificationService::getActiveProfiles($pegawaiId);

        return view('Modules\Pegawai\Views\pegawai\face', [
            'title'    => 'Profil Wajah Saya',
            'subtitle' => 'Pendaftaran biometrik wajah untuk verifikasi presensi masuk & keluar.',
            'profiles' => $profiles,
            'canEnroll'=> $profiles === [],
        ]);
    }

    public function save()
    {
        $pegawaiId = (int) session()->get('id_pegawai');
        $existing  = FaceVerificationService::getActiveProfiles($pegawaiId);

        if ($existing !== []) {
            return redirect()->to(base_url('my/face'))->with('error', 'Profil wajah sudah terdaftar. Hubungi Admin HR jika perlu memperbarui atau mereset wajah.');
        }

        $descriptor = FaceVerificationService::parseDescriptor($this->request->getPost('descriptor_json'));
        $sample     = (string) $this->request->getPost('sample_image');
        $res        = FaceVerificationService::saveProfile($pegawaiId, 'Wajah Utama', $descriptor, $sample, (int) session()->get('user_id'));

        if (! $res['ok']) {
            return redirect()->to(base_url('my/face'))->with('error', $res['error']);
        }

        return redirect()->to(base_url('home'))->with('success', 'Profil wajah berhasil didaftarkan. Anda sekarang dapat melakukan presensi.');
    }
}
