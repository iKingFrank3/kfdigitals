<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * First-party funnel events (Phase 8 / R3).
 *
 * Server-side only: visits, form submissions, and downstream lead
 * transitions are written by our controllers/services — never client
 * pixels. session_key is a daily-rotating HMAC of ip+ua so the same
 * visitor de-dupes within a day but cannot be tracked across days, and
 * no raw IP or UA is ever stored. event_key is a content hash making
 * retried writes converge on the UNIQUE index (INSERT IGNORE — a caught
 * duplicate inside a transaction would poison transStatus).
 *
 * serving_mode mirrors what the request layer served ('neutral',
 * 'overlay', 'redirect', 'customer') — funnels must never misattribute
 * a redirect visit as neutral demand.
 */
class FunnelService
{
    public const STAGES = [
        'impression', 'visit', 'cta_interaction', 'form_start',
        'form_submit', 'qualified_lead', 'purchased_lead', 'confirmed_outcome',
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    /**
     * Daily-rotating anonymous session id. Falls back to a fixed bucket
     * salt when GROWTH_FUNNEL_SALT is unset — still never stores the raw
     * pair, just less opaque in dev.
     */
    public static function sessionKey(string $ip, string $ua): string
    {
        $salt = (string) (env('GROWTH_FUNNEL_SALT') ?: 'growth-funnel-dev');
        return hash_hmac('sha256', $ip . '|' . $ua . '|' . gmdate('Y-m-d'), $salt);
    }

    /**
     * Record one stage event. Idempotent via event_key — identical
     * (target, stage, session, path, minute) tuples collapse to one row.
     *
     * @return bool true when a new row was written
     */
    public function track(int $targetId, string $stage, string $pagePath, string $servingMode, ?int $leaseId = null, ?string $sessionKey = null): bool
    {
        if (! in_array($stage, self::STAGES, true)) {
            return false;
        }
        if (! in_array($servingMode, ['neutral', 'overlay', 'redirect', 'copy', 'customer'], true)) {
            $servingMode = 'neutral';
        }
        $sessionKey = $sessionKey ?? str_repeat('0', 64);
        $now      = gmdate('Y-m-d H:i:s');
        $minute   = substr($now, 0, 16);
        $eventKey = substr(hash('sha256', implode('|', [$targetId, $stage, $sessionKey, $pagePath, $leaseId ?? 0, $minute])), 0, 32);

        $this->db->query(
            'INSERT IGNORE INTO growth_funnel_events
                (target_id, event_key, session_key, stage, page_path, serving_mode, lease_id, occurred_at)
             VALUES (?,?,?,?,?,?,?,?)',
            [$targetId, $eventKey, $sessionKey, $stage, substr($pagePath, 0, 255), $servingMode, $leaseId, $now]
        );
        return $this->db->affectedRows() > 0;
    }

    /**
     * Stage totals for a window — the CRO funnel read model.
     */
    public function rollup(int $targetId, int $days = 30): array
    {
        $rows = $this->db->table('growth_funnel_events')
            ->select('stage, COUNT(*) AS n, COUNT(DISTINCT session_key) AS sessions')
            ->where('target_id', $targetId)
            ->where('occurred_at >=', gmdate('Y-m-d H:i:s', time() - $days * 86400))
            ->groupBy('stage')->get()->getResultArray();
        $out = [];
        foreach (self::STAGES as $s) {
            $out[$s] = ['events' => 0, 'sessions' => 0];
        }
        foreach ($rows as $r) {
            $out[$r['stage']] = ['events' => (int) $r['n'], 'sessions' => (int) $r['sessions']];
        }
        return $out;
    }
}
