<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Market pipeline conversion metrics (P2.5) — funnel counts, conversion
 * rates, time-in-stage, and stall detection, derived exclusively from
 * market_pipeline_events. Current-status snapshots are never used for
 * conversion math: events are the source of truth, so markets that moved
 * backward (held → review, rejected → researching) count honestly.
 *
 * All comparisons use UTC consistently (events are written with gmdate).
 */
class PipelineReport
{
    /** Canonical forward order used for funnel display. */
    public const STAGES = ['discovered', 'researching', 'review', 'approved', 'active'];

    /** A market in any of these states hasn't moved in this many days = stalled. */
    private const STALL_DAYS = 14;

    public function __construct(private readonly BaseConnection $db)
    {
    }

    /**
     * Funnel: how many distinct markets ever reached each stage (inclusive —
     * reaching 'active' implies having passed every earlier stage only if
     * events exist; markets are counted in every stage they entered).
     */
    public function funnel(?string $since = null): array
    {
        $counts = [];
        foreach (self::STAGES as $stage) {
            $b = $this->db->table('market_pipeline_events')
                ->select('market_id')->distinct()
                ->where('to_status', $stage);
            if ($since !== null) {
                $b->where('occurred_at >=', $since);
            }
            $counts[$stage] = (int) $b->countAllResults();
        }

        // Conversion rates between adjacent stages.
        $rates = [];
        for ($i = 1; $i < count(self::STAGES); $i++) {
            $from = self::STAGES[$i - 1];
            $to   = self::STAGES[$i];
            $rates[$from . '_to_' . $to] = $counts[$from] > 0
                ? round($counts[$to] / $counts[$from], 4)
                : null; // unknown — never zero-fill missing data
        }

        return ['stages' => $counts, 'rates' => $rates];
    }

    /**
     * Median days markets spent in a stage before leaving it (forward or
     * backward — time-in-stage is descriptive either way). Null when fewer
     * than 3 observations exist — small samples are noise, not signal.
     */
    public function medianDaysInStage(string $stage): ?float
    {
        $rows = $this->db->query(
            "SELECT e1.market_id, e1.occurred_at AS entered,
                    (SELECT MIN(e2.occurred_at) FROM market_pipeline_events e2
                      WHERE e2.market_id = e1.market_id AND e2.occurred_at > e1.occurred_at) AS exited
               FROM market_pipeline_events e1
              WHERE e1.to_status = ?",
            [$stage]
        )->getResultArray();

        $durations = [];
        foreach ($rows as $row) {
            if ($row['exited'] === null) {
                continue; // still in stage — not a completed observation
            }
            $durations[] = (strtotime((string) $row['exited']) - strtotime((string) $row['entered'])) / 86400.0;
        }
        sort($durations);
        $n = count($durations);
        if ($n < 3) {
            return null;
        }
        $mid = intdiv($n, 2);
        return round($n % 2 === 1 ? $durations[$mid] : ($durations[$mid - 1] + $durations[$mid]) / 2, 1);
    }

    /**
     * Markets currently sitting in a non-terminal stage with no event in
     * the last STALL_DAYS days. Stalls are surfaced, never silent.
     */
    public function stalled(int $days = self::STALL_DAYS): array
    {
        $cutoff = gmdate('Y-m-d H:i:s', time() - $days * 86400);
        return $this->db->query(
            "SELECT m.id, m.service_name, m.geo_name, m.status,
                    (SELECT MAX(e.occurred_at) FROM market_pipeline_events e WHERE e.market_id = m.id) AS last_event
               FROM markets m
              WHERE m.status IN ('discovered','researching','review','held')
                AND (SELECT MAX(e2.occurred_at) FROM market_pipeline_events e2 WHERE e2.market_id = m.id) < ?
              ORDER BY last_event ASC
              LIMIT 100",
            [$cutoff]
        )->getResultArray();
    }

    /** Reviewer outcomes over a window — approval discipline visibility. */
    public function reviewOutcomes(?string $since = null): array
    {
        $b = $this->db->table('market_pipeline_events')
            ->select('to_status, COUNT(DISTINCT market_id) AS markets, COUNT(*) AS events')
            ->whereIn('to_status', ['approved', 'held', 'rejected'])
            ->groupBy('to_status');
        if ($since !== null) {
            $b->where('occurred_at >=', $since);
        }
        $out = ['approved' => 0, 'held' => 0, 'rejected' => 0];
        foreach ($b->get()->getResultArray() as $row) {
            $out[$row['to_status']] = (int) $row['markets'];
        }
        return $out;
    }
}
