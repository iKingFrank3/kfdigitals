<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Keyword intelligence per contract §3/T2 keyword spec.
 *
 * Opportunity scoring weights: intent 30, volume 25, organic difficulty 20,
 * lead value 15, provider fit 10. Missing inputs leave the affected
 * component null — a keyword with no observations has NO score (unknown),
 * never a zero.
 *
 * Classification separates branded vs non-branded and service-intent vs
 * informational queries. Search demand is an ESTIMATE — labels here say so,
 * and the UI/briefs must carry that framing.
 *
 * Import refresh: repeated imports dedupe by observation_key so a daily
 * refresh of the same dataset converges instead of duplicating; distinct
 * observation dates retain full history for trend analysis.
 */
class KeywordIntelligence
{
    public const INTENTS = ['transactional', 'commercial', 'informational', 'navigational', 'unknown'];

    // Intent point values out of the 30-point intent weight.
    private const INTENT_POINTS = [
        'transactional' => 30.0,
        'commercial'    => 20.0,
        'informational' => 5.0,
        'navigational'  => 0.0,
    ];

    public function __construct(private readonly BaseConnection $db)
    {
    }

    /** Canonical keyword normalization — case/whitespace drift converges. */
    public static function normalize(string $keyword): string
    {
        $k = mb_strtolower(trim($keyword));
        return (string) preg_replace('/\s+/', ' ', $k);
    }

    public static function hashFor(string $keyword): string
    {
        return hash('sha256', self::normalize($keyword));
    }

    /**
     * Heuristic intent classification. Explicit beats heuristic — callers
     * with API-provided intent should pass it and skip this.
     */
    public static function classifyIntent(string $keyword): string
    {
        $k = self::normalize($keyword);
        if (preg_match('/\b(how|what|why|when|diy|guide|meaning|vs .+ meaning|does it work)\b/', $k)) {
            return 'informational';
        }
        if (preg_match('/\b(best|top|reviews?|compare|comparison|vs|affordable|cheap)\b/', $k)) {
            return 'commercial';
        }
        if (preg_match('/\b(near me|cost|price|quote|hire|emergency|repair|install|replace|service|company|contractor|book|schedule|call)\b/', $k)) {
            return 'transactional';
        }
        return 'unknown';
    }

    /**
     * Branded detection: keyword contains any of the market's brand terms
     * (provider business names or known brand words). Branded queries are
     * separated out — they reflect existing players' demand capture, not
     * open market demand.
     */
    public static function isBranded(string $keyword, array $brandTerms): bool
    {
        $k = self::normalize($keyword);
        foreach ($brandTerms as $term) {
            $t = self::normalize((string) $term);
            if ($t !== '' && str_contains($k, $t)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Cluster key: strips common geo modifiers so "water heater repair
     * austin" and "water heater repair near me" cluster together.
     */
    public static function clusterFor(string $keyword, string $city = '', string $state = ''): string
    {
        $k = self::normalize($keyword);
        $stripped = preg_replace('/\b(near me|nearby|local)\b/', '', $k) ?? $k;
        foreach ([$city, $state] as $geo) {
            $g = self::normalize($geo);
            if ($g !== '') {
                $stripped = (string) preg_replace('/\b' . preg_quote($g, '/') . '\b/', '', $stripped);
            }
        }
        $stripped = trim((string) preg_replace('/\s+/', ' ', $stripped));
        return mb_substr($stripped !== '' ? $stripped : $k, 0, 100);
    }

    /**
     * Idempotent keyword upsert. Returns id or null. Re-registration
     * converges on the existing row — no duplicates from repeated imports.
     */
    public function upsertKeyword(int $marketId, string $keyword, string $intent = 'unknown', ?string $clusterKey = null, string $locale = 'en-US'): ?int
    {
        $normalized = self::normalize($keyword);
        if ($normalized === '' || mb_strlen($normalized) > 255 || ! in_array($intent, self::INTENTS, true)) {
            return null;
        }
        $hash = self::hashFor($keyword);

        $existing = $this->db->table('market_keywords')
            ->where('market_id', $marketId)->where('keyword_hash', $hash)->where('locale', $locale)
            ->get()->getRowArray();
        if ($existing) {
            return (int) $existing['id'];
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('market_keywords')->insert([
            'market_id'    => $marketId,
            'keyword'      => $normalized,
            'keyword_hash' => $hash,
            'locale'       => $locale,
            'intent'       => $intent,
            'cluster_key'  => $clusterKey !== null ? mb_substr($clusterKey, 0, 100) : null,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        return (int) $this->db->insertID();
    }

    public static function observationKey(int $keywordId, string $source, string $sourceGeoKey, string $observedAt): string
    {
        return hash('sha256', implode('|', [$keywordId, $source, $sourceGeoKey, substr($observedAt, 0, 10)]));
    }

    /**
     * Idempotent observation import. Returns ['id','created'] or null.
     * Same source+geo+date converges; different dates preserve history.
     */
    public function recordObservation(int $keywordId, array $data): ?array
    {
        $source     = trim((string) ($data['source'] ?? ''));
        $geoKey     = (string) ($data['source_geo_key'] ?? '');
        $observedAt = (string) ($data['observed_at'] ?? '');
        $state      = (string) ($data['result_state'] ?? 'observed');

        if ($source === '' || $geoKey === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}/', $observedAt)
            || ! in_array($state, ['observed', 'not_found', 'unknown', 'error'], true)) {
            return null;
        }

        // Schema CHECK mirrors — fail closed rather than erroring at insert.
        $difficulty = $data['organic_difficulty'] ?? null;
        if ($difficulty !== null && (! is_numeric($difficulty) || $difficulty < 0 || $difficulty > 100)) {
            return null;
        }
        $paid = $data['paid_competition'] ?? null;
        if ($paid !== null && (! is_numeric($paid) || $paid < 0 || $paid > 1)) {
            return null;
        }

        $key      = self::observationKey($keywordId, $source, $geoKey, $observedAt);
        $existing = $this->db->table('keyword_observations')->where('observation_key', $key)->get()->getRowArray();
        if ($existing) {
            return ['id' => (int) $existing['id'], 'created' => false];
        }

        $this->db->table('keyword_observations')->insert([
            'keyword_id'         => $keywordId,
            'evidence_id'        => $data['evidence_id'] ?? null,
            'observation_key'    => $key,
            'source'             => mb_substr($source, 0, 60),
            'source_geo_key'     => mb_substr($geoKey, 0, 190),
            'observed_at'        => $observedAt,
            'period_start'       => $data['period_start'] ?? null,
            'period_end'         => $data['period_end'] ?? null,
            'monthly_searches'   => isset($data['monthly_searches']) ? (int) $data['monthly_searches'] : null,
            'cpc_low_cents'      => isset($data['cpc_low_cents']) ? (int) $data['cpc_low_cents'] : null,
            'cpc_high_cents'     => isset($data['cpc_high_cents']) ? (int) $data['cpc_high_cents'] : null,
            'organic_difficulty' => $difficulty !== null ? round((float) $difficulty, 2) : null,
            'paid_competition'   => $paid !== null ? round((float) $paid, 4) : null,
            'trend'              => isset($data['trend']) ? json_encode($data['trend']) : null,
            'result_state'       => $state,
        ]);
        return ['id' => (int) $this->db->insertID(), 'created' => true];
    }

    /**
     * Opportunity score from the freshest OBSERVED row per keyword.
     * Weights: intent 30, volume 25, organic difficulty 20 (inverse),
     * lead value 15 (CPC high as proxy), provider fit 10.
     * Returns null when no observed volume exists — unknown, never zero.
     */
    public function scoreKeyword(int $keywordId, int $verifiedProviderCount = 0): ?array
    {
        $row = $this->db->table('keyword_observations')
            ->where('keyword_id', $keywordId)->where('result_state', 'observed')
            ->orderBy('observed_at', 'desc')->limit(1)->get()->getRowArray();
        if (! $row || $row['monthly_searches'] === null) {
            return null;
        }

        $kw = $this->db->table('market_keywords')->where('id', $keywordId)->get()->getRowArray();
        if (! $kw) {
            return null;
        }

        $components = [];
        $total = 0.0;

        // Intent (30): keyword's declared/heuristic intent.
        $intentPts = self::INTENT_POINTS[$kw['intent']] ?? null;
        if ($intentPts !== null) {
            $components['intent'] = ['points' => $intentPts, 'max' => 30.0];
            $total += $intentPts;
        }

        // Volume (25): log-scaled — 10 searches ≈ 6pts, 1000 ≈ 19, 10000+ caps.
        $vol = (int) $row['monthly_searches'];
        $volPts = $vol <= 0 ? 0.0 : min(25.0, (log10(max(1, $vol)) / 4) * 25.0);
        $components['volume'] = ['points' => round($volPts, 2), 'max' => 25.0, 'input' => $vol];
        $total += $volPts;

        // Organic difficulty (20): inverse — easier keywords score higher.
        if ($row['organic_difficulty'] !== null) {
            $diffPts = (1 - ((float) $row['organic_difficulty'] / 100)) * 20.0;
            $components['organic_difficulty'] = ['points' => round($diffPts, 2), 'max' => 20.0, 'input' => (float) $row['organic_difficulty']];
            $total += $diffPts;
        }

        // Lead value (15): CPC high as proxy, $20+ CPC caps.
        if ($row['cpc_high_cents'] !== null) {
            $cpcPts = min(15.0, ((int) $row['cpc_high_cents'] / 2000) * 15.0);
            $components['lead_value'] = ['points' => round($cpcPts, 2), 'max' => 15.0, 'input' => (int) $row['cpc_high_cents']];
            $total += $cpcPts;
        }

        // Provider fit (10): linear, 3+ verified providers caps.
        $fitPts = min(10.0, ($verifiedProviderCount / 3) * 10.0);
        $components['provider_fit'] = ['points' => round($fitPts, 2), 'max' => 10.0, 'input' => $verifiedProviderCount];
        $total += $fitPts;

        $score = round($total, 2);
        $this->db->table('market_keywords')->where('id', $keywordId)->update([
            'opportunity_score' => $score,
            'priority'          => $score >= 60 ? 'high' : ($score >= 30 ? 'medium' : 'low'),
            'updated_at'        => gmdate('Y-m-d H:i:s'),
        ]);

        return ['score' => $score, 'components' => $components];
    }

    /** Keywords grouped by cluster for the research surface. */
    public function clusters(int $marketId): array
    {
        $rows = $this->db->table('market_keywords')
            ->where('market_id', $marketId)
            ->orderBy('opportunity_score', 'desc')
            ->get()->getResultArray();
        $clusters = [];
        foreach ($rows as $row) {
            $key = $row['cluster_key'] ?: '_unclustered';
            $clusters[$key][] = $row;
        }
        return $clusters;
    }
}
