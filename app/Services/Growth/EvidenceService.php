<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Evidence capture per contract §3/T2: every observation carries its source
 * ref, actual observation date/period, geo of the SOURCE measurement (never
 * silently assumed to be the market geo), metric unit, result state and
 * confidence. Idempotent capture — re-importing the same dataset converges
 * instead of duplicating, so on-demand and scheduled runs reconcile.
 *
 * Hard rules enforced here:
 *  - result_state distinguishes observed / not_found / unknown / error —
 *    a source returning nothing is NEVER recorded as zero demand
 *  - confidence is bounded 0..1 (mirrors the schema CHECK)
 *  - manual evidence requires a human-entered source name + observed date
 *  - no evidence row exists without its market link
 */
class EvidenceService
{
    public const CRITERIA = ['demand', 'supply', 'unmet_need', 'economics', 'partner_fit', 'growth', 'organic_competition', 'other'];

    public const SOURCES = ['keyword_api', 'places_api', 'serp_api', 'census', 'public_directory', 'manual', 'first_party', 'provider_interview', 'other'];

    public const STATES = ['observed', 'not_found', 'unknown', 'error'];

    public function __construct(private readonly BaseConnection $db)
    {
    }

    public static function keyFor(int $marketId, string $criterion, string $sourceType, string $sourceRef, string $metricKey, string $observedAt): string
    {
        return hash('sha256', implode('|', [
            $marketId, $criterion, $sourceType, trim($sourceRef), $metricKey, substr($observedAt, 0, 10),
        ]));
    }

    /**
     * Idempotent capture. Returns ['id' => int, 'created' => bool] or null
     * when validation fails. Re-capture of the same observation (same key)
     * returns the existing row with created=false — no duplicate.
     *
     * $data keys: criterion, source_type, source_name, metric_key, observed_at
     *   optional: run_id, source_url, source_ref, period_start/end, source_geo_key,
     *   metric_value, unit, result_state, confidence, notes, facts, valid_until, recorded_by
     */
    public function record(int $marketId, array $data): ?array
    {
        $criterion  = (string) ($data['criterion'] ?? '');
        $sourceType = (string) ($data['source_type'] ?? '');
        $sourceName = trim((string) ($data['source_name'] ?? ''));
        $metricKey  = trim((string) ($data['metric_key'] ?? ''));
        $observedAt = (string) ($data['observed_at'] ?? '');
        $state      = (string) ($data['result_state'] ?? 'observed');

        if (! in_array($criterion, self::CRITERIA, true)
            || ! in_array($sourceType, self::SOURCES, true)
            || ! in_array($state, self::STATES, true)
            || $sourceName === ''
            || $metricKey === ''
            || ! preg_match('/^\d{4}-\d{2}-\d{2}/', $observedAt)) {
            return null;
        }

        // Confidence bounds — mirrors schema CHECK, fails closed.
        $confidence = $data['confidence'] ?? null;
        if ($confidence !== null) {
            if (! is_numeric($confidence) || (float) $confidence < 0 || (float) $confidence > 1) {
                return null;
            }
            $confidence = round((float) $confidence, 4);
        }

        // Observed rows need a metric value OR explicit notes — an observed
        // row with no measurement at all is fiction-shaped.
        $metricValue = $data['metric_value'] ?? null;
        $notes       = isset($data['notes']) ? trim((string) $data['notes']) : null;
        if ($state === 'observed' && $metricValue === null && ($notes === null || $notes === '')) {
            return null;
        }
        if ($metricValue !== null && ! is_numeric($metricValue)) {
            return null;
        }

        $sourceRef = (string) ($data['source_ref'] ?? $data['source_url'] ?? '');
        $key       = self::keyFor($marketId, $criterion, $sourceType, $sourceRef, $metricKey, $observedAt);

        $existing = $this->db->table('research_evidence')->where('evidence_key', $key)->get()->getRowArray();
        if ($existing) {
            return ['id' => (int) $existing['id'], 'created' => false];
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('research_evidence')->insert([
            'market_id'      => $marketId,
            'run_id'         => $data['run_id'] ?? null,
            'evidence_key'   => $key,
            'criterion'      => $criterion,
            'source_type'    => $sourceType,
            'source_name'    => mb_substr($sourceName, 0, 120),
            'source_url'     => isset($data['source_url']) ? mb_substr((string) $data['source_url'], 0, 2048) : null,
            'source_ref'     => $sourceRef !== '' ? mb_substr($sourceRef, 0, 255) : null,
            'observed_at'    => $observedAt,
            'period_start'   => $data['period_start'] ?? null,
            'period_end'     => $data['period_end'] ?? null,
            'source_geo_key' => (string) ($data['source_geo_key'] ?? ''),
            'metric_key'     => mb_substr($metricKey, 0, 100),
            'metric_value'   => $metricValue !== null ? (float) $metricValue : null,
            'unit'           => isset($data['unit']) ? mb_substr((string) $data['unit'], 0, 60) : null,
            'result_state'   => $state,
            'confidence'     => $confidence,
            'notes'          => $notes !== '' ? $notes : null,
            'facts'          => isset($data['facts']) ? json_encode($data['facts']) : null,
            'valid_until'    => $data['valid_until'] ?? null,
            'recorded_by'    => $data['recorded_by'] ?? null,
            'created_at'     => $now,
        ]);

        return ['id' => (int) $this->db->insertID(), 'created' => true];
    }

    /** Evidence rows for a market, newest first, optionally per criterion. */
    public function forMarket(int $marketId, ?string $criterion = null, int $limit = 200): array
    {
        $b = $this->db->table('research_evidence')->where('market_id', $marketId);
        if ($criterion !== null) {
            $b->where('criterion', $criterion);
        }
        return $b->orderBy('observed_at', 'desc')->limit($limit)->get()->getResultArray();
    }

    /** Latest OBSERVED row per (criterion, metric_key) — scoring input surface. */
    public function latestObserved(int $marketId): array
    {
        $rows = $this->db->table('research_evidence')
            ->where('market_id', $marketId)
            ->where('result_state', 'observed')
            ->orderBy('observed_at', 'desc')
            ->get()->getResultArray();

        $latest = [];
        foreach ($rows as $row) {
            $k = $row['criterion'] . '|' . $row['metric_key'];
            if (! isset($latest[$k])) {
                $latest[$k] = $row;
            }
        }
        return $latest;
    }
}
