<?php

namespace App\Core;

use CodeIgniter\Database\BaseConnection;

/**
 * Server-side face descriptor validation, Euclidean matching, and profile lookup.
 */
class FaceVerificationService
{
    public const DESCRIPTOR_LENGTH  = 128;
    public const DEFAULT_THRESHOLD  = 0.50;

    /**
     * Parses a 128-dimension face descriptor from JSON string or array.
     *
     * @return list<float>|null
     */
    public static function parseDescriptor(mixed $raw): ?array
    {
        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return null;
            }
            $decoded = json_decode($trimmed, true);
        } elseif (is_array($raw)) {
            $decoded = $raw;
        } else {
            return null;
        }

        if (! is_array($decoded) || count($decoded) !== self::DESCRIPTOR_LENGTH) {
            return null;
        }

        $vec = [];
        foreach ($decoded as $val) {
            if (! is_numeric($val)) {
                return null;
            }
            $f = (float) $val;
            if (! is_finite($f) || abs($f) > 10.0) {
                return null;
            }
            $vec[] = $f;
        }

        return $vec;
    }

    /**
     * @param list<float> $a
     * @param list<float> $b
     */
    public static function euclideanDistance(array $a, array $b): float
    {
        $sum = 0.0;
        $len = min(count($a), count($b));
        for ($i = 0; $i < $len; $i++) {
            $diff = $a[$i] - $b[$i];
            $sum += $diff * $diff;
        }

        return sqrt($sum);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function getActiveProfiles(int $pegawaiId, ?BaseConnection $db = null): array
    {
        $db ??= \Config\Database::connect();
        if ($pegawaiId <= 0 || ! $db->tableExists('hr_face_profiles')) {
            return [];
        }

        return $db->table('hr_face_profiles')
            ->where('id_pegawai', $pegawaiId)
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Verifies a live face descriptor against the employee's enrolled profiles.
     *
     * @param list<float>|null $liveDescriptor
     *
     * @return array{ok: bool, verified: bool, distance: float|null, confidence: float|null, error: string|null}
     */
    public static function verifyEmployeeFace(
        int $pegawaiId,
        ?array $liveDescriptor,
        bool $livenessPassed,
        float $threshold = self::DEFAULT_THRESHOLD,
        ?BaseConnection $db = null
    ): array {
        $profiles = self::getActiveProfiles($pegawaiId, $db);
        if ($profiles === []) {
            return [
                'ok'         => false,
                'verified'   => false,
                'distance'   => null,
                'confidence' => null,
                'error'      => 'Profil wajah belum terdaftar. Daftarkan wajah di menu Profil Wajah atau hubungi Admin HR.',
            ];
        }

        if (! $livenessPassed) {
            return [
                'ok'         => false,
                'verified'   => false,
                'distance'   => null,
                'confidence' => null,
                'error'      => 'Verifikasi liveness (kedipan / gerakan wajah) belum selesai.',
            ];
        }

        if ($liveDescriptor === null) {
            return [
                'ok'         => false,
                'verified'   => false,
                'distance'   => null,
                'confidence' => null,
                'error'      => 'Wajah tidak terdeteksi pada kamera. Pastikan wajah terlihat jelas.',
            ];
        }

        $bestDistance = INF;
        foreach ($profiles as $prof) {
            $enrolledVec = self::parseDescriptor($prof['descriptor_json'] ?? '');
            if ($enrolledVec === null) {
                continue;
            }
            $dist = self::euclideanDistance($liveDescriptor, $enrolledVec);
            if ($dist < $bestDistance) {
                $bestDistance = $dist;
            }
        }

        if (! is_finite($bestDistance)) {
            return [
                'ok'         => false,
                'verified'   => false,
                'distance'   => null,
                'confidence' => null,
                'error'      => 'Data profil wajah tersimpan tidak valid. Silakan daftarkan ulang.',
            ];
        }

        $confidence = round(max(0.0, min(100.0, (1.0 - $bestDistance) * 100.0)), 2);

        if ($bestDistance > $threshold) {
            return [
                'ok'         => false,
                'verified'   => false,
                'distance'   => round($bestDistance, 4),
                'confidence' => $confidence,
                'error'      => 'Wajah tidak cocok dengan akun pegawai yang login (kecocokan ' . number_format($confidence, 1) . '%).',
            ];
        }

        return [
            'ok'         => true,
            'verified'   => true,
            'distance'   => round($bestDistance, 4),
            'confidence' => $confidence,
            'error'      => null,
        ];
    }

    /**
     * Persists a validated 128-dim face profile sample (max 3 active samples per employee).
     *
     * @param list<float>|null $descriptor
     *
     * @return array{ok: bool, id: int|null, error: string|null}
     */
    public static function saveProfile(
        int $pegawaiId,
        string $label,
        ?array $descriptor,
        string $sampleBase64 = '',
        ?int $enrolledBy = null,
        ?BaseConnection $db = null
    ): array {
        $db ??= \Config\Database::connect();

        if ($pegawaiId <= 0) {
            return ['ok' => false, 'id' => null, 'error' => 'Pegawai tidak valid.'];
        }
        if ($descriptor === null) {
            return ['ok' => false, 'id' => null, 'error' => 'Descriptor wajah (128-dim) tidak valid atau wajah tidak terdeteksi.'];
        }

        $activeCount = $db->table('hr_face_profiles')
            ->where('id_pegawai', $pegawaiId)
            ->where('is_active', 1)
            ->countAllResults();
        if ($activeCount >= 3) {
            return ['ok' => false, 'id' => null, 'error' => 'Maksimal 3 sampel wajah aktif per pegawai. Hapus sampel lama terlebih dahulu.'];
        }

        $sampleFilename = null;
        if ($sampleBase64 !== '') {
            $raw     = preg_replace('/^data:image\/\w+;base64,/', '', $sampleBase64);
            $decoded = base64_decode((string) $raw, true);
            if ($decoded !== false && strlen($decoded) > 500 && @getimagesizefromstring($decoded) !== false) {
                $dir = FCPATH . 'uploads/faces';
                if (! is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $sampleFilename = $pegawaiId . '_face_' . time() . '_' . mt_rand(100, 999) . '.jpg';
                file_put_contents($dir . DIRECTORY_SEPARATOR . $sampleFilename, $decoded);
            }
        }

        $now = date('Y-m-d H:i:s');
        $db->table('hr_face_profiles')->insert([
            'id_pegawai'      => $pegawaiId,
            'label'           => trim($label) !== '' ? trim($label) : 'Wajah Utama',
            'descriptor_json' => json_encode($descriptor),
            'sample_image'    => $sampleFilename,
            'enrolled_by'     => $enrolledBy,
            'is_active'       => 1,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        $newId = (int) $db->insertID();
        AuditService::log('create', 'hr_face_profiles', $newId, 'Daftarkan profil wajah pegawai #' . $pegawaiId);

        return ['ok' => true, 'id' => $newId, 'error' => null];
    }

    public static function deleteProfile(int $profileId, int $pegawaiId, ?BaseConnection $db = null): bool
    {
        $db ??= \Config\Database::connect();
        $row = $db->table('hr_face_profiles')
            ->where('id', $profileId)
            ->where('id_pegawai', $pegawaiId)
            ->get()
            ->getRowArray();

        if (! $row) {
            return false;
        }

        if (! empty($row['sample_image'])) {
            $path = FCPATH . 'uploads/faces/' . basename((string) $row['sample_image']);
            if (is_file($path)) {
                unlink($path);
            }
        }

        $db->table('hr_face_profiles')->where('id', $profileId)->delete();
        AuditService::log('delete', 'hr_face_profiles', $profileId, 'Hapus profil wajah pegawai #' . $pegawaiId);

        return true;
    }
}
