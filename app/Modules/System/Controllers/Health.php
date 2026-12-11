<?php

namespace Modules\System\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Unauthenticated readiness & liveness probe for container orchestrators and reverse proxies.
 */
class Health extends Controller
{
    public function index(): ResponseInterface
    {
        $dbOk    = false;
        $writeOk = is_writable(rtrim(WRITEPATH, '/\\'));

        try {
            $db = \Config\Database::connect();
            $db->query('SELECT 1');
            $dbOk = true;
        } catch (\Throwable $e) {
            $dbOk = false;
        }

        $healthy = $dbOk && $writeOk;

        return $this->response
            ->setStatusCode($healthy ? 200 : 503)
            ->setJSON([
                'status'    => $healthy ? 'ok' : 'degraded',
                'db'        => $dbOk ? 'up' : 'down',
                'writable'  => $writeOk,
                'timestamp' => date('c'),
            ]);
    }
}
