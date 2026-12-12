<?php

namespace Modules\System\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Session\Handlers\RedisHandler;
use Config\Session as SessionConfig;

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

        $redisState = $this->checkRedisSession();
        $healthy    = $dbOk && $writeOk && $redisState !== 'down';

        return $this->response
            ->setStatusCode($healthy ? 200 : 503)
            ->setJSON([
                'status'    => $healthy ? 'ok' : 'degraded',
                'db'        => $dbOk ? 'up' : 'down',
                'redis'     => $redisState,
                'writable'  => $writeOk,
                'timestamp' => date('c'),
            ]);
    }

    private function checkRedisSession(): string
    {
        $sessionCfg = config(SessionConfig::class);
        if ($sessionCfg->driver !== RedisHandler::class) {
            return 'skipped';
        }

        if (! class_exists(\Redis::class)) {
            return 'down';
        }

        $parsed = parse_url((string) $sessionCfg->savePath);
        $host   = is_array($parsed) && ! empty($parsed['host']) ? (string) $parsed['host'] : '127.0.0.1';
        $port   = is_array($parsed) && ! empty($parsed['port']) ? (int) $parsed['port'] : 6379;
        $query  = [];
        if (is_array($parsed) && ! empty($parsed['query'])) {
            parse_str((string) $parsed['query'], $query);
        }

        try {
            $redis = new \Redis();
            if (! @$redis->connect($host, $port, 1.5)) {
                return 'down';
            }
            if (! empty($query['auth']) && ! @$redis->auth((string) $query['auth'])) {
                return 'down';
            }
            $pong = @$redis->ping();
            $redis->close();

            return ($pong === true || $pong === '+PONG' || $pong === 'PONG') ? 'up' : 'down';
        } catch (\Throwable $e) {
            return 'down';
        }
    }
}
