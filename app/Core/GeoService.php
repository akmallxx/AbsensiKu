<?php

namespace App\Core;

/**
 * Shared geospatial helpers for coordinate parsing, validation, and Haversine distance.
 */
class GeoService
{
    private const EARTH_RADIUS_METERS = 6371000.0;

    public static function parseCoordinate(mixed $value, float $min, float $max): ?float
    {
        if (is_int($value) || is_float($value)) {
            $num = (float) $value;

            return is_finite($num) && $num >= $min && $num <= $max ? $num : null;
        }

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        // Normalize decimal comma (e.g. "-7,874859") only when no dot is present and single comma used
        if (! str_contains($trimmed, '.') && substr_count($trimmed, ',') === 1) {
            $trimmed = str_replace(',', '.', $trimmed);
        }

        if (! is_numeric($trimmed)) {
            return null;
        }

        $num = (float) $trimmed;
        if (! is_finite($num) || $num < $min || $num > $max) {
            return null;
        }

        return $num;
    }

    public static function isValidPair(?float $lat, ?float $lng): bool
    {
        if ($lat === null || $lng === null) {
            return false;
        }

        return ! (abs($lat) < 0.0001 && abs($lng) < 0.0001);
    }

    /**
     * Calculates great-circle distance in meters using the numerically stable Haversine formula.
     */
    public static function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): int
    {
        if (abs($lat1 - $lat2) < 1e-8 && abs($lon1 - $lon2) < 1e-8) {
            return 0;
        }

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * (sin($dLon / 2) ** 2);

        $c = 2 * asin(min(1.0, sqrt($a)));

        return (int) round(self::EARTH_RADIUS_METERS * $c);
    }

    /**
     * Validates employee coordinates against an office location record from the database.
     *
     * @param array<string, mixed>|null $lokasi
     *
     * @return array{ok: bool, distance: int, radius: int, accuracy: int|null, error: string|null}
     */
    public static function checkGeofence(?float $pegLat, ?float $pegLng, ?array $lokasi, ?float $gpsAccuracy = null): array
    {
        $accMeters = ($gpsAccuracy !== null && is_finite($gpsAccuracy) && $gpsAccuracy >= 0)
            ? (int) round($gpsAccuracy)
            : null;

        if (! self::isValidPair($pegLat, $pegLng)) {
            return [
                'ok'       => false,
                'distance' => 0,
                'radius'   => 0,
                'accuracy' => $accMeters,
                'error'    => 'Lokasi GPS tidak terbaca atau tidak valid. Aktifkan izin lokasi browser.',
            ];
        }

        if (! $lokasi) {
            return [
                'ok'       => false,
                'distance' => 0,
                'radius'   => 0,
                'accuracy' => $accMeters,
                'error'    => 'Lokasi presensi tidak ditemukan. Hubungi admin.',
            ];
        }

        $kanLat = self::parseCoordinate($lokasi['latitude'] ?? null, -90.0, 90.0);
        $kanLng = self::parseCoordinate($lokasi['longitude'] ?? null, -180.0, 180.0);
        $radius = (int) ($lokasi['radius'] ?? 0);

        if (! self::isValidPair($kanLat, $kanLng) || $radius <= 0) {
            return [
                'ok'       => false,
                'distance' => 0,
                'radius'   => $radius,
                'accuracy' => $accMeters,
                'error'    => 'Koordinat atau radius kantor belum dikonfigurasi dengan benar.',
            ];
        }

        $distance = self::distanceMeters($pegLat, $pegLng, $kanLat, $kanLng);
        if ($distance > $radius) {
            $msg = 'Anda berada ' . number_format($distance - $radius) . ' meter di luar radius kantor (jarak ' . number_format($distance) . ' m, batas ' . number_format($radius) . ' m).';
            if ($accMeters !== null && $accMeters > 150) {
                $msg .= ' Akurasi lokasi perangkat saat ini rendah (±' . number_format($accMeters) . ' m — kemungkinan estimasi Wi-Fi/IP atau izin Approximate Location). Gunakan HP dengan GPS aktif dan pastikan izin Lokasi Akurat (Precise) aktif.';
            }

            return [
                'ok'       => false,
                'distance' => $distance,
                'radius'   => $radius,
                'accuracy' => $accMeters,
                'error'    => $msg,
            ];
        }

        return [
            'ok'       => true,
            'distance' => $distance,
            'radius'   => $radius,
            'accuracy' => $accMeters,
            'error'    => null,
        ];
    }
}
