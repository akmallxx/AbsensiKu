<?php

namespace App\Core;

use CodeIgniter\RESTful\ResourceController;

/**
 * Shared API base controller consolidating Bearer token and X-API-Key validation.
 */
abstract class BaseApiController extends ResourceController
{
    protected function validateApiKey(): bool
    {
        $authHeader = $this->request->getHeaderLine('Authorization');
        if (preg_match('/^Bearer\s+(.+)$/i', trim($authHeader), $matches)) {
            $hash = hash('sha256', trim($matches[1]));
            $db   = \Config\Database::connect();
            if ($db->tableExists('sys_api_tokens')) {
                $row = $db->table('sys_api_tokens')
                    ->where('token_hash', $hash)
                    ->where('revoked_at', null)
                    ->get()
                    ->getRowArray();

                if ($row && (empty($row['expires_at']) || strtotime($row['expires_at']) > time())) {
                    return hash_equals($row['token_hash'], $hash);
                }
            }
        }

        $key      = $this->request->getHeaderLine('X-API-Key') ?: (string) $this->request->getVar('api_key');
        $validKey = (string) env('app.API_KEY');

        return $validKey !== '' && $key !== '' && hash_equals($validKey, $key);
    }
}
