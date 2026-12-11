<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Authenticates API requests via Bearer token (sys_api_tokens) or X-API-Key header.
 */
class ApiTokenFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $authHeader = $request->getHeaderLine('Authorization');
        if (preg_match('/^Bearer\s+(.+)$/i', trim($authHeader), $matches)) {
            $plainToken = trim($matches[1]);
            $hash       = hash('sha256', $plainToken);
            $db         = \Config\Database::connect();

            if ($db->tableExists('sys_api_tokens')) {
                $tokenRow = $db->table('sys_api_tokens')
                    ->where('token_hash', $hash)
                    ->where('revoked_at', null)
                    ->get()
                    ->getRowArray();

                if ($tokenRow) {
                    $notExpired = empty($tokenRow['expires_at']) || strtotime($tokenRow['expires_at']) > time();
                    if ($notExpired && hash_equals($tokenRow['token_hash'], $hash)) {
                        $db->table('sys_api_tokens')
                            ->where('id', $tokenRow['id'])
                            ->update(['last_used_at' => date('Y-m-d H:i:s')]);
                        return null;
                    }
                }
            }
        }

        $headerKey   = $request->getHeaderLine('X-API-Key') ?: (string) $request->getGet('api_key');
        $validApiKey = (string) env('app.API_KEY');

        if ($validApiKey !== '' && $headerKey !== '' && hash_equals($validApiKey, $headerKey)) {
            return null;
        }

        return service('response')
            ->setStatusCode(401)
            ->setJSON([
                'status'  => 'error',
                'message' => 'Unauthorized. Provide a valid Bearer token or X-API-Key header.',
            ]);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
