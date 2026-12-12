<?php

namespace App\Core;

/**
 * Records structured, secret-masked audit trail entries into sys_audit_logs.
 */
class AuditService
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_hash',
        'konfirmasi_password',
        'password_digunakan',
        'token_hash',
        'api_key',
        'token',
    ];

    public static function log(
        string $action,
        string $entity,
        $entityId = null,
        string $summary = '',
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        try {
            $db = \Config\Database::connect();
            if (! $db->tableExists('sys_audit_logs')) {
                return;
            }

            $request = service('request');
            $session = session();

            $db->table('sys_audit_logs')->insert([
                'user_id'    => $session->get('user_id') ? (int) $session->get('user_id') : null,
                'username'   => (string) ($session->get('username') ?: 'system'),
                'action'     => $action,
                'entity'     => $entity,
                'entity_id'  => $entityId !== null ? (string) $entityId : null,
                'summary'    => mb_substr($summary, 0, 255),
                'old_values' => $oldValues !== null ? json_encode(self::redact($oldValues), JSON_UNESCAPED_UNICODE) : null,
                'new_values' => $newValues !== null ? json_encode(self::redact($newValues), JSON_UNESCAPED_UNICODE) : null,
                'ip_address' => method_exists($request, 'getIPAddress') ? $request->getIPAddress() : null,
                'user_agent' => method_exists($request, 'getUserAgent') ? mb_substr((string) $request->getUserAgent(), 0, 255) : null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'AuditService failed: ' . $e->getMessage());
        }
    }

    private static function redact(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), self::SENSITIVE_KEYS, true)) {
                $clean[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $clean[$key] = self::redact($value);
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
