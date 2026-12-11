<?php

namespace Modules\Dashboard\Controllers\Pegawai;

use App\Controllers\BaseController;
use App\Core\AuditService;
use Modules\LokasiPresensi\Models\LokasiPresensiModel;
use Modules\Pegawai\Models\PegawaiModel;
use Modules\Presensi\Models\PresensiModel;

class Home extends BaseController
{
    public function index()
    {
        $lokasiModel   = new LokasiPresensiModel();
        $pegawaiModel  = new PegawaiModel();
        $presensiModel = new PresensiModel();
        $idPegawai     = (int) session()->get('id_pegawai');

        $pegawai = $pegawaiModel->find($idPegawai);
        if (! $pegawai) {
            return redirect()->to(base_url('logout'));
        }

        $requestedLoc = $this->request->getGet('lokpres');
        $lokpret      = $requestedLoc ? (int) $requestedLoc : (int) ($pegawai['lokasi_presensi'] ?? 1);

        $lokasiPresensi = $lokasiModel->find($lokpret) ?: $lokasiModel->first();
        if ($lokasiPresensi) {
            $lokpret = (int) $lokasiPresensi['id'];
        }

        $today         = date('Y-m-d');
        $todayPresensi = $presensiModel->where('id_pegawai', $idPegawai)
            ->where('tanggal_masuk', $today)
            ->first();

        $recentRows = $presensiModel->where('id_pegawai', $idPegawai)
            ->orderBy('tanggal_masuk', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit(7)
            ->findAll();

        return view('Modules\Dashboard\Views\pegawai\index', [
            'title'           => 'Portal Presensi',
            'subtitle'        => 'Check-in harian dan ringkasan kehadiran 7 hari terakhir.',
            'lokasi_presensi' => $lokasiPresensi ?: [
                'id'          => 0,
                'nama_lokasi' => 'Belum diatur',
                'latitude'    => '0',
                'longitude'   => '0',
                'radius'      => 100,
                'zona_waktu'  => 'WIB',
                'jam_masuk'   => '09:00:00',
                'jam_pulang'  => '17:00:00',
            ],
            'lokprez'        => $lokasiModel->findAll(),
            'cek_presensi'   => $todayPresensi ? 1 : 0,
            'get_presensi'   => $todayPresensi,
            'pegawai'        => $pegawai,
            'lokpret'        => $lokpret,
            'recentRows'     => $recentRows,
        ]);
    }

    private function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): int
    {
        if (abs($lat1 - $lat2) < 1e-7 && abs($lon1 - $lon2) < 1e-7) {
            return 0;
        }
        $theta  = $lon1 - $lon2;
        $cosVal = sin(deg2rad($lat1)) * sin(deg2rad($lat2))
                + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($theta));
        $cosVal = min(1.0, max(-1.0, $cosVal));
        $miles  = rad2deg(acos($cosVal)) * 60 * 1.1515;

        return (int) floor($miles * 1.609344 * 1000);
    }

    public function presensi_masuk()
    {
        $latPeg = (float) $this->request->getPost('latitude_pegawai');
        $lonPeg = (float) $this->request->getPost('longitude_pegawai');
        $latKan = (float) $this->request->getPost('latitude_kantor');
        $lonKan = (float) $this->request->getPost('longitude_kantor');
        $radius = (int) $this->request->getPost('radius');

        if (abs($latPeg) < 0.0001 && abs($lonPeg) < 0.0001) {
            return redirect()->to(base_url('home'))->with('error', 'Lokasi GPS tidak terbaca. Aktifkan izin lokasi browser.');
        }

        $jarak = $this->distanceMeters($latPeg, $lonPeg, $latKan, $lonKan);
        if ($jarak > $radius) {
            return redirect()->to(base_url('home'))->with(
                'error',
                'Anda berada ' . number_format($jarak - $radius) . ' meter di luar radius kantor (' . $radius . ' m).'
            );
        }

        return view('Modules\Dashboard\Views\pegawai\ambil_foto', [
            'title'           => 'Konfirmasi Foto Masuk',
            'id_pegawai'      => (int) session()->get('id_pegawai'),
            'tanggal_masuk'   => $this->request->getPost('tanggal_masuk') ?: date('Y-m-d'),
            'jam_masuk'       => $this->request->getPost('jam_masuk') ?: date('H:i:s'),
            'lokasi_presensi' => (int) $this->request->getPost('lokasi_presensi'),
        ]);
    }

    public function presensi_masuk_aksi()
    {
        $idPegawai      = (int) session()->get('id_pegawai');
        $tanggalMasuk   = (string) ($this->request->getPost('tanggal_masuk') ?: date('Y-m-d'));
        $jamMasuk       = (string) ($this->request->getPost('jam_masuk') ?: date('H:i:s'));
        $catatan        = trim((string) $this->request->getPost('catatan_masuk'));
        $lokasiId       = (int) $this->request->getPost('lokasi_presensi');

        $lokasiModel = new LokasiPresensiModel();
        $lokasiData  = $lokasiModel->find($lokasiId);
        $lokasiNama  = $lokasiData ? $lokasiData['nama_lokasi'] : 'Kantor';

        $fotoRaw  = (string) $this->request->getPost('foto_masuk');
        $fotoRaw  = preg_replace('/^data:image\/\w+;base64,/', '', $fotoRaw);
        $decoded  = base64_decode($fotoRaw, true);
        $namaFoto = '';

        if ($decoded !== false && strlen($decoded) > 100) {
            $uploadDir = FCPATH . 'uploads';
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $namaFoto = $idPegawai . '_in_' . time() . '.jpg';
            file_put_contents($uploadDir . DIRECTORY_SEPARATOR . $namaFoto, $decoded);
        }

        $presensiModel = new PresensiModel();
        $db            = \Config\Database::connect();
        $db->transStart();
        $presensiModel->insert([
            'id_pegawai'      => $idPegawai,
            'tanggal_masuk'   => $tanggalMasuk,
            'jam_masuk'       => $jamMasuk,
            'foto_masuk'      => $namaFoto,
            'catatan_masuk'   => $catatan,
            'tanggal_keluar'  => '0000-00-00',
            'jam_keluar'      => '00:00:00',
            'foto_keluar'     => '',
            'catatan_keluar'  => '',
            'lokasi_presensi' => $lokasiId,
        ]);
        $insertId = $presensiModel->getInsertID();
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'message' => 'Gagal menyimpan presensi masuk.']);
        }

        AuditService::log('create', 'dat_presensi', $insertId, "Presensi masuk di {$lokasiNama}");
        $this->sendDiscordWebhook('**' . session()->get('nama') . "** presensi masuk **{$lokasiNama}** pukul **{$jamMasuk}** ({$tanggalMasuk}).");
        session()->setFlashdata('success', 'Presensi masuk berhasil dicatat.');

        return $this->response->setJSON(['ok' => true, 'redirect' => base_url('home')]);
    }

    public function presensi_keluar($id)
    {
        $latPeg = (float) $this->request->getPost('latitude_pegawai');
        $lonPeg = (float) $this->request->getPost('longitude_pegawai');
        $latKan = (float) $this->request->getPost('latitude_kantor');
        $lonKan = (float) $this->request->getPost('longitude_kantor');
        $radius = (int) $this->request->getPost('radius');

        if (abs($latPeg) < 0.0001 && abs($lonPeg) < 0.0001) {
            return redirect()->to(base_url('home'))->with('error', 'Lokasi GPS tidak terbaca. Aktifkan izin lokasi browser.');
        }

        $jarak = $this->distanceMeters($latPeg, $lonPeg, $latKan, $lonKan);
        if ($jarak > $radius) {
            return redirect()->to(base_url('home'))->with(
                'error',
                'Anda berada ' . number_format($jarak - $radius) . ' meter di luar radius kantor.'
            );
        }

        return view('Modules\Dashboard\Views\pegawai\ambil_foto_keluar', [
            'title'          => 'Konfirmasi Foto Keluar',
            'id_presensi'    => (int) $id,
            'tanggal_keluar' => $this->request->getPost('tanggal_keluar') ?: date('Y-m-d'),
            'jam_keluar'     => $this->request->getPost('jam_keluar') ?: date('H:i:s'),
        ]);
    }

    public function presensi_keluar_aksi($id)
    {
        $idPegawai     = (int) session()->get('id_pegawai');
        $tanggalKeluar = (string) ($this->request->getPost('tanggal_keluar') ?: date('Y-m-d'));
        $jamKeluar     = (string) ($this->request->getPost('jam_keluar') ?: date('H:i:s'));
        $catatan       = trim((string) $this->request->getPost('catatan_keluar'));

        $presensiModel = new PresensiModel();
        $row           = $presensiModel->where('id', (int) $id)->where('id_pegawai', $idPegawai)->first();
        if (! $row) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Data presensi tidak ditemukan.']);
        }

        $fotoRaw  = (string) $this->request->getPost('foto_keluar');
        $fotoRaw  = preg_replace('/^data:image\/\w+;base64,/', '', $fotoRaw);
        $decoded  = base64_decode($fotoRaw, true);
        $namaFoto = '';

        if ($decoded !== false && strlen($decoded) > 100) {
            $uploadDir = FCPATH . 'uploads';
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $namaFoto = $id . '_out_' . time() . '.jpg';
            file_put_contents($uploadDir . DIRECTORY_SEPARATOR . $namaFoto, $decoded);
        }

        $presensiModel->update((int) $id, [
            'jam_keluar'     => $jamKeluar,
            'tanggal_keluar' => $tanggalKeluar,
            'foto_keluar'    => $namaFoto,
            'catatan_keluar' => $catatan,
        ]);

        AuditService::log('update', 'dat_presensi', $id, 'Presensi keluar dicatat');
        $this->sendDiscordWebhook('**' . session()->get('nama') . "** presensi keluar pukul **{$jamKeluar}** ({$tanggalKeluar}).");
        session()->setFlashdata('success', 'Presensi keluar berhasil dicatat.');

        return $this->response->setJSON(['ok' => true, 'redirect' => base_url('home')]);
    }

    public function sendDiscordWebhook(string $message): void
    {
        $url = trim((string) env('app.webhook_url'));
        if ($url === '' || ENVIRONMENT === 'testing') {
            return;
        }

        try {
            $ch = curl_init($url);
            if (! $ch) {
                return;
            }
            curl_setopt_array($ch, [
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode(['content' => $message]),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 3,
                CURLOPT_CONNECTTIMEOUT => 2,
            ]);
            curl_exec($ch);
            curl_close($ch);
        } catch (\Throwable $e) {
            log_message('warning', 'Webhook failed: ' . $e->getMessage());
        }
    }
}
