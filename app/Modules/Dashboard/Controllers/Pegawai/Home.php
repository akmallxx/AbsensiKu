<?php

namespace Modules\Dashboard\Controllers\Pegawai;

use App\Controllers\BaseController;
use App\Core\AttendancePolicyService;
use App\Core\AuditService;
use App\Core\FaceVerificationService;
use App\Core\GeoService;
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

        $branchNow     = AttendancePolicyService::nowForBranch($lokasiPresensi);
        $today         = $branchNow['date'];
        $schedule      = AttendancePolicyService::resolveShiftSchedule($idPegawai, $today, $lokasiPresensi);
        $todayPresensi = $presensiModel->where('id_pegawai', $idPegawai)
            ->where('tanggal_masuk', $today)
            ->first();

        $openPreviousCheckout = $presensiModel->where('id_pegawai', $idPegawai)
            ->where('tanggal_masuk <', $today)
            ->groupStart()
                ->where('jam_keluar', '00:00:00')
                ->orWhere('jam_keluar', '')
            ->groupEnd()
            ->orderBy('tanggal_masuk', 'DESC')
            ->first();

        $recentRows = $presensiModel->where('id_pegawai', $idPegawai)
            ->orderBy('tanggal_masuk', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit(7)
            ->findAll();

        foreach ($recentRows as &$rr) {
            $rowSched        = AttendancePolicyService::resolveShiftSchedule($idPegawai, (string) $rr['tanggal_masuk'], $lokasiPresensi);
            $eval            = AttendancePolicyService::evaluateLateness($rr['jam_masuk'] ?? '', $rowSched['start_time'], $rowSched['grace_minutes']);
            $rr['status_tag'] = $eval['is_late'] ? 'terlambat' : 'tepat waktu';
        }
        unset($rr);

        return view('Modules\Dashboard\Views\pegawai\index', [
            'title'                => 'Portal Presensi',
            'subtitle'             => 'Check-in harian dan ringkasan kehadiran 7 hari terakhir.',
            'lokasi_presensi'      => $lokasiPresensi ?: [
                'id'          => 0,
                'nama_lokasi' => 'Belum diatur',
                'latitude'    => '0',
                'longitude'   => '0',
                'radius'      => 100,
                'zona_waktu'  => 'WIB',
                'jam_masuk'   => '09:00:00',
                'jam_pulang'  => '17:00:00',
            ],
            'lokprez'              => $lokasiModel->findAll(),
            'cek_presensi'         => $todayPresensi ? 1 : 0,
            'get_presensi'         => $todayPresensi,
            'pegawai'              => $pegawai,
            'lokpret'              => $lokpret,
            'recentRows'           => $recentRows,
            'schedule'             => $schedule,
            'branchDate'           => $today,
            'openPreviousCheckout' => $openPreviousCheckout,
            'hasFaceProfile'       => FaceVerificationService::getActiveProfiles($idPegawai) !== [],
        ]);
    }

    /**
     * @return list<list<float>>
     */
    private function enrolledFaceDescriptors(int $pegawaiId): array
    {
        $descriptors = [];
        foreach (FaceVerificationService::getActiveProfiles($pegawaiId) as $prof) {
            $vec = FaceVerificationService::parseDescriptor($prof['descriptor_json'] ?? '');
            if ($vec !== null) {
                $descriptors[] = $vec;
            }
        }

        return $descriptors;
    }

    /**
     * @return array{ok: bool, decoded?: string, confidence?: float, message?: string}
     */
    private function validateMandatoryFaceAndPhoto(int $pegawaiId, string $photoField): array
    {
        $fotoRaw = (string) $this->request->getPost($photoField);
        $fotoRaw = preg_replace('/^data:image\/\w+;base64,/', '', $fotoRaw);
        $decoded = base64_decode((string) $fotoRaw, true);

        if ($decoded === false || strlen($decoded) <= 1000 || @getimagesizefromstring($decoded) === false) {
            return [
                'ok'      => false,
                'message' => 'Foto wajah wajib diambil dan tidak boleh kosong.',
            ];
        }

        $liveDesc       = FaceVerificationService::parseDescriptor($this->request->getPost('face_descriptor'));
        $livenessPassed = (string) $this->request->getPost('liveness_passed') === '1';
        $faceCheck      = FaceVerificationService::verifyEmployeeFace($pegawaiId, $liveDesc, $livenessPassed);

        if (! $faceCheck['ok']) {
            return [
                'ok'      => false,
                'message' => (string) $faceCheck['error'],
            ];
        }

        return [
            'ok'         => true,
            'decoded'    => $decoded,
            'confidence' => (float) $faceCheck['confidence'],
        ];
    }

    public function presensi_masuk()
    {
        $idPegawai = (int) session()->get('id_pegawai');
        $faces     = $this->enrolledFaceDescriptors($idPegawai);
        if ($faces === []) {
            return redirect()->to(base_url('my/face'))
                ->with('error', 'Profil wajah Anda belum terdaftar. Daftarkan wajah terlebih dahulu untuk presensi.');
        }

        $latPeg      = GeoService::parseCoordinate($this->request->getPost('latitude_pegawai'), -90.0, 90.0);
        $lonPeg      = GeoService::parseCoordinate($this->request->getPost('longitude_pegawai'), -180.0, 180.0);
        $rawAcc      = $this->request->getPost('gps_accuracy');
        $gpsAccuracy = is_numeric($rawAcc) ? (float) $rawAcc : null;
        $lokasiId    = (int) $this->request->getPost('lokasi_presensi');

        $lokasiModel = new LokasiPresensiModel();
        $lokasi      = $lokasiId > 0 ? $lokasiModel->find($lokasiId) : null;

        $check = GeoService::checkGeofence($latPeg, $lonPeg, $lokasi, $gpsAccuracy);
        if (! $check['ok']) {
            return redirect()->to(base_url('home'))->with('error', $check['error']);
        }

        $branchNow = AttendancePolicyService::nowForBranch($lokasi);

        session()->set('presensi_geofence_in', [
            'lokasi_id'   => (int) $lokasi['id'],
            'distance'    => $check['distance'],
            'accuracy'    => $check['accuracy'],
            'verified_at' => time(),
        ]);

        return view('Modules\Dashboard\Views\pegawai\ambil_foto', [
            'title'           => 'Konfirmasi Foto Masuk',
            'id_pegawai'      => $idPegawai,
            'employeeName'    => (string) session()->get('nama'),
            'faceDescriptors' => $faces,
            'tanggal_masuk'   => $branchNow['date'],
            'jam_masuk'       => $branchNow['time'],
            'lokasi_presensi' => (int) $lokasi['id'],
        ]);
    }

    public function presensi_masuk_aksi()
    {
        $idPegawai = (int) session()->get('id_pegawai');
        $catatan   = trim((string) $this->request->getPost('catatan_masuk'));
        $lokasiId  = (int) $this->request->getPost('lokasi_presensi');

        $geofence = session()->get('presensi_geofence_in');
        if (
            ! is_array($geofence)
            || (int) ($geofence['lokasi_id'] ?? 0) !== $lokasiId
            || (time() - (int) ($geofence['verified_at'] ?? 0)) > 600
        ) {
            return $this->response->setStatusCode(403)->setJSON([
                'ok'      => false,
                'message' => 'Verifikasi lokasi belum dilakukan atau kedaluwarsa. Ulangi check-in dari halaman utama.',
            ]);
        }

        $lokasiModel  = new LokasiPresensiModel();
        $lokasiData   = $lokasiModel->find($lokasiId);
        $lokasiNama   = $lokasiData ? $lokasiData['nama_lokasi'] : 'Kantor';
        $branchNow    = AttendancePolicyService::nowForBranch($lokasiData);
        $tanggalMasuk = $branchNow['date'];
        $jamMasuk     = $branchNow['time'];

        $presensiModel = new PresensiModel();
        $alreadyToday  = $presensiModel->where('id_pegawai', $idPegawai)
            ->where('tanggal_masuk', $tanggalMasuk)
            ->first();
        if ($alreadyToday) {
            session()->remove('presensi_geofence_in');
            session()->setFlashdata('error', 'Anda sudah tercatat presensi masuk hari ini.');

            return $this->response->setJSON(['ok' => false, 'redirect' => base_url('home')]);
        }

        $faceValidation = $this->validateMandatoryFaceAndPhoto($idPegawai, 'foto_masuk');
        if (! $faceValidation['ok']) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'      => false,
                'message' => $faceValidation['message'],
            ]);
        }

        $uploadDir = FCPATH . 'uploads';
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $namaFoto = $idPegawai . '_in_' . time() . '.jpg';
        file_put_contents($uploadDir . DIRECTORY_SEPARATOR . $namaFoto, $faceValidation['decoded']);

        $db = \Config\Database::connect();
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
            'face_verified'   => 1,
            'face_confidence' => $faceValidation['confidence'],
            'liveness_passed' => 1,
        ]);
        $insertId = $presensiModel->getInsertID();
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'message' => 'Gagal menyimpan presensi masuk.']);
        }

        session()->remove('presensi_geofence_in');
        $geoMeta = 'jarak ' . (int) ($geofence['distance'] ?? 0) . 'm';
        if (isset($geofence['accuracy']) && $geofence['accuracy'] !== null) {
            $geoMeta .= ', akurasi ±' . (int) $geofence['accuracy'] . 'm';
        }
        AuditService::log('create', 'dat_presensi', $insertId, "Presensi masuk di {$lokasiNama} (Wajah {$faceValidation['confidence']}%, {$geoMeta})");
        $this->sendDiscordWebhook('**' . session()->get('nama') . "** presensi masuk **{$lokasiNama}** pukul **{$jamMasuk}** ({$tanggalMasuk}).");
        session()->setFlashdata('success', 'Presensi masuk berhasil dicatat.');

        return $this->response->setJSON(['ok' => true, 'redirect' => base_url('home')]);
    }

    public function presensi_keluar($id)
    {
        $idPegawai = (int) session()->get('id_pegawai');
        $faces     = $this->enrolledFaceDescriptors($idPegawai);
        if ($faces === []) {
            return redirect()->to(base_url('my/face'))
                ->with('error', 'Profil wajah Anda belum terdaftar. Daftarkan wajah terlebih dahulu untuk presensi.');
        }

        $presensiModel = new PresensiModel();
        $row           = $presensiModel->where('id', (int) $id)->where('id_pegawai', $idPegawai)->first();
        if (! $row) {
            return redirect()->to(base_url('home'))->with('error', 'Data presensi masuk tidak ditemukan.');
        }

        $latPeg      = GeoService::parseCoordinate($this->request->getPost('latitude_pegawai'), -90.0, 90.0);
        $lonPeg      = GeoService::parseCoordinate($this->request->getPost('longitude_pegawai'), -180.0, 180.0);
        $rawAcc      = $this->request->getPost('gps_accuracy');
        $gpsAccuracy = is_numeric($rawAcc) ? (float) $rawAcc : null;
        $lokasiId    = (int) ($this->request->getPost('lokasi_presensi') ?: ($row['lokasi_presensi'] ?? 0));

        $lokasiModel = new LokasiPresensiModel();
        $lokasi      = $lokasiId > 0 ? $lokasiModel->find($lokasiId) : null;

        $check = GeoService::checkGeofence($latPeg, $lonPeg, $lokasi, $gpsAccuracy);
        if (! $check['ok']) {
            return redirect()->to(base_url('home'))->with('error', $check['error']);
        }

        $branchNow = AttendancePolicyService::nowForBranch($lokasi);

        session()->set('presensi_geofence_out', [
            'presensi_id' => (int) $id,
            'lokasi_id'   => (int) $lokasi['id'],
            'distance'    => $check['distance'],
            'accuracy'    => $check['accuracy'],
            'verified_at' => time(),
        ]);

        return view('Modules\Dashboard\Views\pegawai\ambil_foto_keluar', [
            'title'           => 'Konfirmasi Foto Keluar',
            'id_presensi'     => (int) $id,
            'employeeName'    => (string) session()->get('nama'),
            'faceDescriptors' => $faces,
            'tanggal_keluar'  => $branchNow['date'],
            'jam_keluar'      => $branchNow['time'],
        ]);
    }

    public function presensi_keluar_aksi($id)
    {
        $idPegawai = (int) session()->get('id_pegawai');
        $catatan   = trim((string) $this->request->getPost('catatan_keluar'));

        $geofence = session()->get('presensi_geofence_out');
        if (
            ! is_array($geofence)
            || (int) ($geofence['presensi_id'] ?? 0) !== (int) $id
            || (time() - (int) ($geofence['verified_at'] ?? 0)) > 600
        ) {
            return $this->response->setStatusCode(403)->setJSON([
                'ok'      => false,
                'message' => 'Verifikasi lokasi pulang belum dilakukan atau kedaluwarsa. Ulangi check-out dari halaman utama.',
            ]);
        }

        $presensiModel = new PresensiModel();
        $row           = $presensiModel->where('id', (int) $id)->where('id_pegawai', $idPegawai)->first();
        if (! $row) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Data presensi tidak ditemukan.']);
        }

        $faceValidation = $this->validateMandatoryFaceAndPhoto($idPegawai, 'foto_keluar');
        if (! $faceValidation['ok']) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'      => false,
                'message' => $faceValidation['message'],
            ]);
        }

        $lokasiModel   = new LokasiPresensiModel();
        $lokasiData    = $lokasiModel->find((int) ($geofence['lokasi_id'] ?? $row['lokasi_presensi'] ?? 0));
        $branchNow     = AttendancePolicyService::nowForBranch($lokasiData);
        $tanggalKeluar = $branchNow['date'];
        $jamKeluar     = $branchNow['time'];

        $uploadDir = FCPATH . 'uploads';
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $namaFoto = $id . '_out_' . time() . '.jpg';
        file_put_contents($uploadDir . DIRECTORY_SEPARATOR . $namaFoto, $faceValidation['decoded']);

        $presensiModel->update((int) $id, [
            'jam_keluar'      => $jamKeluar,
            'tanggal_keluar'  => $tanggalKeluar,
            'foto_keluar'     => $namaFoto,
            'catatan_keluar'  => $catatan,
            'face_verified'   => 1,
            'face_confidence' => $faceValidation['confidence'],
            'liveness_passed' => 1,
        ]);

        session()->remove('presensi_geofence_out');
        $geoMeta = 'jarak ' . (int) ($geofence['distance'] ?? 0) . 'm';
        if (isset($geofence['accuracy']) && $geofence['accuracy'] !== null) {
            $geoMeta .= ', akurasi ±' . (int) $geofence['accuracy'] . 'm';
        }
        AuditService::log('update', 'dat_presensi', $id, "Presensi keluar dicatat (Wajah {$faceValidation['confidence']}%, {$geoMeta})");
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
