<?php

namespace App\Controllers;

/**
 * GET /health — liveness/readiness probe for load balancers and
 * uptime monitors. Always 200 on a reachable app; 'status' flips to
 * 'degraded' and 'ok' to false when a subsystem check fails so
 * monitors can alert on the body.
 */
class HealthController extends BaseController
{
    public function index()
    {
        $db  = 'up';
        $dbs = [];
        try {
            $conn = \Config\Database::connect();
            $conn->query('SELECT 1');
        } catch (\Throwable $e) {
            $db = 'down';
            $dbs[] = $e->getMessage();
        }

        $writable = is_writable(WRITEPATH . 'logs');
        $ok = $db === 'up' && $writable;

        return $this->response
            ->setStatusCode($ok ? 200 : 503)
            ->setJSON([
                'status'      => $ok ? 'ok' : 'degraded',
                'ok'          => $ok,
                'healthy'     => $ok,
                'db'          => $db,
                'writable'    => $writable,
                'environment' => ENVIRONMENT,
                'version'     => \CodeIgniter\CodeIgniter::CI_VERSION,
                'time'        => date('c'),
            ]);
    }
}
