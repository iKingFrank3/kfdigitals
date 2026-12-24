<?php

namespace App\Controllers\Staff;

use App\Services\Readiness\ReadinessAudit;

/**
 * GET /staff/health — admin-only system health page. Renders the
 * same ReadinessAudit that gates go-live (`php spark readiness:check`)
 * so ops can watch blocker status without shelling into the server.
 */
class HealthController extends StaffBase
{
    public function index()
    {
        $audit   = new ReadinessAudit();
        $results = $audit->all();

        $counts = ['pass' => 0, 'fail' => 0, 'warn' => 0, 'skip' => 0];
        foreach ($results as $r) {
            if ($r['skipped']) {
                $counts['skip']++;
            } elseif (! $r['pass'] && $r['severity'] === 'blocker') {
                $counts['fail']++;
            } elseif (! $r['pass']) {
                $counts['warn']++;
            } else {
                $counts['pass']++;
            }
        }

        $dbPing = 'up';
        try {
            $this->db->query('SELECT 1');
        } catch (\Throwable) {
            $dbPing = 'down';
        }

        $diskWritable = is_writable(WRITEPATH . 'logs');

        return $this->response->setBody($this->staffView('health', [
            'results'      => $results,
            'counts'       => $counts,
            'profile'      => $audit->profile(),
            'dbPing'       => $dbPing,
            'diskWritable' => $diskWritable,
        ], 'health', 'System Health | KF Digitals'));
    }
}
