<?php

use App\Core\AuditService;
use App\Core\PermissionService;

if (! function_exists('erp_permission')) {
    function erp_permission(): PermissionService
    {
        static $service = null;
        if ($service === null) {
            $service = new PermissionService();
        }

        return $service;
    }
}

if (! function_exists('erp_can')) {
    function erp_can(string $permission): bool
    {
        return erp_permission()->can($permission);
    }
}

if (! function_exists('erp_can_any')) {
    /**
     * @param list<string> $permissions
     */
    function erp_can_any(array $permissions): bool
    {
        return erp_permission()->hasAny($permissions);
    }
}

if (! function_exists('erp_active_branch_id')) {
    function erp_active_branch_id(): ?int
    {
        return erp_permission()->activeBranchId();
    }
}

if (! function_exists('erp_audit')) {
    function erp_audit(
        string $action,
        string $entity,
        $entityId = null,
        string $summary = '',
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        AuditService::log($action, $entity, $entityId, $summary, $oldValues, $newValues);
    }
}

if (! function_exists('erp_company')) {
    function erp_company(): array
    {
        try {
            $db = \Config\Database::connect();
            if ($db->tableExists('org_companies')) {
                $row = $db->table('org_companies')->orderBy('id', 'ASC')->limit(1)->get()->getRowArray();
                if ($row) {
                    return $row;
                }
            }
        } catch (\Throwable $e) {
            // Fallback below
        }

        return [
            'id'           => 1,
            'code'         => 'CMP-01',
            'name'         => 'AbsensiKu ERP',
            'legal_name'   => 'PT AbsensiKu Indonesia',
            'tax_id'       => '-',
            'email'        => 'admin@company.local',
            'phone'        => '-',
            'address'      => '-',
            'currency'     => 'IDR',
        ];
    }
}

if (! function_exists('erp_upload_url')) {
    function erp_upload_url(?string $filename, string $subdir = 'uploads/logos'): ?string
    {
        $clean = basename(trim((string) $filename));
        if ($clean === '') {
            return null;
        }

        return base_url(trim($subdir, '/') . '/' . $clean);
    }
}

if (! function_exists('erp_logo_url')) {
    function erp_logo_url(?string $filename): ?string
    {
        return erp_upload_url($filename, 'uploads/logos');
    }
}

if (! function_exists('erp_signers')) {
    /**
     * Returns active authorized company signers, optionally prioritized by role_scope.
     *
     * @return list<array<string, mixed>>
     */
    function erp_signers(?string $scope = null): array
    {
        try {
            $db = \Config\Database::connect();
            if ($db->tableExists('org_signers')) {
                $rows = $db->table('org_signers')
                    ->where('is_active', 1)
                    ->orderBy('is_default', 'DESC')
                    ->orderBy('name', 'ASC')
                    ->get()
                    ->getResultArray();
                if ($scope !== null && $scope !== '' && $rows !== []) {
                    usort($rows, static function (array $a, array $b) use ($scope): int {
                        $sa = ($a['role_scope'] ?? '') === $scope ? 0 : (($a['role_scope'] ?? '') === 'all' ? 1 : 2);
                        $sb = ($b['role_scope'] ?? '') === $scope ? 0 : (($b['role_scope'] ?? '') === 'all' ? 1 : 2);
                        if ($sa !== $sb) {
                            return $sa <=> $sb;
                        }
                        return ((int) ($b['is_default'] ?? 0)) <=> ((int) ($a['is_default'] ?? 0));
                    });
                }
                return $rows;
            }
        } catch (\Throwable $e) {
            // Fallback below
        }

        return [];
    }
}

if (! function_exists('erp_default_signer')) {
    /**
     * Returns the best-matching authorized signer for a given scope (executive/hr/finance/legal).
     *
     * @return array<string, mixed>
     */
    function erp_default_signer(?string $scope = null): array
    {
        $signers = erp_signers($scope);
        if ($signers !== []) {
            return $signers[0];
        }

        $company = erp_company();
        $name    = trim((string) ($company['director_name'] ?? ''))
            ?: trim((string) ($company['signer_name'] ?? ''))
            ?: ($company['name'] ?? 'Direktur Utama');
        $title   = trim((string) ($company['director_title'] ?? ''))
            ?: trim((string) ($company['signer_title'] ?? ''))
            ?: 'Direktur Utama';

        return [
            'id'              => null,
            'name'            => $name,
            'title'           => $title,
            'identity_no'     => '',
            'role_scope'      => 'all',
            'signature_image' => null,
        ];
    }
}

if (! function_exists('erp_branches')) {
    function erp_branches(): array
    {
        try {
            $db = \Config\Database::connect();
            if ($db->tableExists('org_branches')) {
                return $db->table('org_branches')
                    ->where('is_active', 1)
                    ->orderBy('is_headquarters', 'DESC')
                    ->orderBy('name', 'ASC')
                    ->get()
                    ->getResultArray();
            }
            if ($db->tableExists('mst_lokasi_presensi')) {
                $rows = $db->table('mst_lokasi_presensi')->orderBy('nama_lokasi', 'ASC')->get()->getResultArray();
                return array_map(static fn ($r) => [
                    'id'   => (int) $r['id'],
                    'code' => 'BR-' . str_pad((string) $r['id'], 2, '0', STR_PAD_LEFT),
                    'name' => $r['nama_lokasi'],
                    'logo' => $r['logo'] ?? null,
                ], $rows);
            }
        } catch (\Throwable $e) {
            // Fallback empty
        }

        return [];
    }
}

if (! function_exists('erp_rupiah')) {
    function erp_rupiah($amount, bool $withSymbol = true): string
    {
        $num       = (float) ($amount ?? 0);
        $negative  = $num < 0;
        $formatted = number_format(abs($num), 0, ',', '.');
        $prefix    = ($negative ? '-' : '') . ($withSymbol ? 'Rp ' : '');

        return $prefix . $formatted;
    }
}

if (! function_exists('erp_date')) {
    function erp_date(?string $date, bool $withTime = false): string
    {
        if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
            return '—';
        }
        $ts = strtotime($date);
        if ($ts === false) {
            return esc($date);
        }

        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $m = $months[(int) date('n', $ts)] ?? date('M', $ts);
        $formatted = date('d', $ts) . ' ' . $m . ' ' . date('Y', $ts);

        return $withTime ? $formatted . ' ' . date('H:i', $ts) : $formatted;
    }
}

if (! function_exists('erp_status_tag')) {
    function erp_status_tag(string $status, ?string $customLabel = null): string
    {
        $key = strtolower(trim($status));
        $map = [
            'aktif'        => ['success', 'Aktif'],
            'active'       => ['success', 'Aktif'],
            'hadir'        => ['success', 'Hadir'],
            'tepat waktu'  => ['success', 'Tepat Waktu'],
            'disetujui'    => ['success', 'Disetujui'],
            'approved'     => ['success', 'Disetujui'],
            'paid'         => ['success', 'Dibayar'],
            'lunas'        => ['success', 'Lunas'],
            'posted'       => ['success', 'Posted'],
            'received'     => ['success', 'Diterima'],
            'tersedia'     => ['success', 'Tersedia'],
            'menunggu'       => ['warning', 'Menunggu'],
            'pending'        => ['warning', 'Menunggu'],
            'terlambat'      => ['warning', 'Terlambat'],
            'belum presensi' => ['warning', 'Belum Presensi'],
            'partial'        => ['warning', 'Sebagian'],
            'dipinjam'       => ['info', 'Digunakan'],
            'assigned'       => ['info', 'Digunakan'],
            'izin'           => ['info', 'Izin / Cuti'],
            'izin / cuti'    => ['info', 'Izin / Cuti'],
            'locked'         => ['info', 'Terkunci'],
            'ordered'        => ['info', 'Dipesan'],
            'sent'           => ['info', 'Terkirim'],
            'draft'          => ['neutral', 'Draft'],
            'libur'          => ['neutral', 'Libur'],
            'belum aktif'    => ['neutral', 'Belum Aktif'],
            'nonaktif'       => ['neutral', 'Nonaktif'],
            'inactive'     => ['neutral', 'Nonaktif'],
            'retired'      => ['neutral', 'Dihentikan'],
            'ditolak'      => ['danger', 'Ditolak'],
            'rejected'     => ['danger', 'Ditolak'],
            'alpha'        => ['danger', 'Alpha'],
            'overdue'      => ['danger', 'Jatuh Tempo'],
            'rusak'        => ['danger', 'Rusak'],
            'maintenance'  => ['warning', 'Perbaikan'],
            'cancelled'    => ['neutral', 'Dibatalkan'],
        ];

        $tone  = 'neutral';
        $label = $customLabel ?: ucfirst($status);

        if (isset($map[$key])) {
            $tone  = $map[$key][0];
            $label = $customLabel ?: $map[$key][1];
        } elseif (str_starts_with($key, 'terlambat')) {
            $tone  = 'warning';
            $label = $customLabel ?: $status;
        }

        return '<span class="erp-tag erp-tag--' . esc($tone) . '"><span class="erp-tag__dot"></span>' . esc($label) . '</span>';
    }
}

if (! function_exists('erp_icon')) {
    /**
     * Renders a crisp 1.6px-stroke SVG icon (no external icon font dependency).
     */
    function erp_icon(string $name, int $size = 16, string $class = ''): string
    {
        $paths = [
            'layout-grid'   => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
            'users'         => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'user'          => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
            'clock'         => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
            'calendar'      => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
            'wallet'        => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
            'receipt'       => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 17.5v-11"/>',
            'book-open'     => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
            'shopping-cart' => '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>',
            'box'           => '<path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
            'building'      => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01"/><path d="M16 6h.01"/><path d="M12 6h.01"/><path d="M12 10h.01"/><path d="M12 14h.01"/><path d="M16 10h.01"/><path d="M16 14h.01"/><path d="M8 10h.01"/><path d="M8 14h.01"/>',
            'map-pin'       => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
            'shield'        => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
            'file-text'     => '<path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><line x1="10" y1="9" x2="8" y2="9"/>',
            'search'        => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
            'plus'          => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
            'edit'          => '<path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>',
            'trash'         => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
            'eye'           => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
            'check'         => '<polyline points="20 6 9 17 4 12"/>',
            'x'             => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
            'chevron-right' => '<polyline points="9 18 15 12 9 6"/>',
            'chevron-down'  => '<polyline points="6 9 12 15 18 9"/>',
            'menu'          => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
            'log-out'       => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
            'download'      => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
            'filter'        => '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>',
            'key'           => '<circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/>',
            'activity'      => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
            'printer'       => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
            'arrow-left'    => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
            'briefcase'     => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
            'layers'        => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
            'sliders'       => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
            'alert-circle'  => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
            'check-circle'  => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
            'camera'        => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/>',
            'more-vertical' => '<circle cx="12" cy="12" r="1"/><circle cx="12" cy="5" r="1"/><circle cx="12" cy="19" r="1"/>',
            'lock'          => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        ];

        $body = $paths[$name] ?? '<circle cx="12" cy="12" r="9"/>';
        $cls  = $class !== '' ? ' class="erp-icon ' . esc($class) . '"' : ' class="erp-icon"';

        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"' . $cls . '>' . $body . '</svg>';
    }
}

if (! function_exists('erp_picker_pegawai')) {
    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    function erp_picker_pegawai(array $rows): array
    {
        return array_values(array_map(static fn ($p) => [
            'value' => (string) ($p['id'] ?? ''),
            'label' => (string) ($p['nama'] ?? '-'),
            'sub'   => implode(' · ', array_filter([$p['nip'] ?? null, $p['jabatan'] ?? null])),
            'badge' => (string) ($p['nip'] ?? ''),
            'meta'  => [
                'name'    => (string) ($p['nama'] ?? ''),
                'role'    => (string) ($p['jabatan'] ?? 'Pegawai'),
                'address' => (string) ($p['alamat'] ?? ''),
                'tax'     => (string) ($p['nip'] ?? ''),
            ],
        ], $rows));
    }
}

if (! function_exists('erp_picker_partners')) {
    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    function erp_picker_partners(array $rows): array
    {
        return array_values(array_map(static fn ($pt) => [
            'value' => (string) ($pt['id'] ?? ''),
            'label' => (string) ($pt['name'] ?? '-'),
            'sub'   => implode(' · ', array_filter([
                ! empty($pt['pic_name']) ? 'PIC: ' . $pt['pic_name'] . (! empty($pt['pic_title']) ? ' (' . $pt['pic_title'] . ')' : '') : null,
                $pt['code'] ?? null,
                $pt['email'] ?? null,
                $pt['address'] ?? null,
            ])),
            'badge' => strtoupper((string) ($pt['partner_type'] ?? 'MITRA')),
            'meta'  => [
                'name'      => (string) ($pt['name'] ?? ''),
                'pic_name'  => (string) ($pt['pic_name'] ?? ''),
                'pic_title' => (string) ($pt['pic_title'] ?? ''),
                'address'   => (string) ($pt['address'] ?? ''),
                'tax'       => (string) ($pt['tax_id'] ?? ''),
            ],
        ], $rows));
    }
}
