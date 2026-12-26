<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Sanitized shareable market reports (P2.5).
 *
 * A staff member mints an HMAC-signed, expiring link; the public endpoint
 * renders a READ-ONLY report assembled by sanitizedPayload() — the single
 * allowlist of what may leave the building:
 *
 *   INCLUDED  service/geography identity, lifecycle status, score bands and
 *             coverage, criterion scores (with proxy flags), evidence rows
 *             reduced to metric/value/unit/observed-date/source-type/result-state,
 *             keyword opportunity scores and priorities, estimate disclaimers.
 *
 *   EXCLUDED  staff identities, reviewer rationale text, internal notes and
 *             URLs on evidence, run history, API budget/cost data, work items,
 *             capability details, confidence internals, anything not listed.
 *
 * Nothing here publishes anything: minting is a manual staff act, links
 * expire, and tampering yields a generic invalid page with zero data.
 */
class ShareReport
{
    private const DEFAULT_TTL = 604800; // 7 days

    public function __construct(private readonly BaseConnection $db)
    {
    }

    private function key(): string
    {
        return (string) (env('encryption.key') ?: (config('Encryption')->key ?? '') ?: 'kfd-share-' . (string) env('app.baseURL'));
    }

    /** Mint a signed share token for a market. Format: id.expires.hexhmac */
    public function mintToken(int $marketId, int $ttlSeconds = self::DEFAULT_TTL): string
    {
        $expires = time() + max(3600, min(30 * 86400, $ttlSeconds));
        $body    = $marketId . '.' . $expires;
        $sig     = hash_hmac('sha256', $body, $this->key());
        return $body . '.' . $sig;
    }

    /** Verify a token; returns the market id or null. Never throws. */
    public function verify(string $token): ?int
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3 || ! ctype_digit($parts[0]) || ! ctype_digit($parts[1]) || ! ctype_xdigit($parts[2])) {
            return null;
        }
        [$id, $expires, $sig] = $parts;
        if ((int) $expires < time()) {
            return null;
        }
        $expected = hash_hmac('sha256', $id . '.' . $expires, $this->key());
        if (! hash_equals($expected, $sig)) {
            return null;
        }
        return (int) $id;
    }

    /**
     * The sanitized payload — the ONLY data the public report may render.
     * Built server-side so the template cannot accidentally reach internals.
     */
    public function sanitizedPayload(int $marketId): ?array
    {
        $market = $this->db->table('markets')->where('id', $marketId)->get()->getRowArray();
        if (! $market) {
            return null;
        }

        $scoreRow = $this->db->table('market_scores')
            ->where('market_id', $marketId)->orderBy('id', 'desc')->limit(1)
            ->get()->getRowArray();
        $rationale = $scoreRow ? json_decode((string) $scoreRow['rationale'], true) : null;

        // Criterion scores with proxy flags — internals (weights/normalization
        // inputs) stay inside; the shape of the outcome is shareable.
        $criteria = [];
        foreach (['demand' => 'Demand', 'supply' => 'Supply shortage', 'unmet_need' => 'Unmet need',
                  'economics' => 'Economics', 'partner_fit' => 'Partner feasibility', 'growth' => 'Growth'] as $ck => $label) {
            $crit = $rationale['criteria'][$ck] ?? null;
            $criteria[$ck] = [
                'label'   => $label,
                'points'  => $crit !== null ? round((float) $crit['points'], 1) : null,
                'max'     => $crit !== null ? (int) $crit['max'] : null,
                'proxy'   => (bool) ($crit['proxy'] ?? false),
            ];
        }

        // Evidence reduced to the shareable minimum — no URLs, no notes, no
        // internal source names (type only), no confidence internals.
        $evidence = [];
        foreach ($this->db->table('research_evidence')->where('market_id', $marketId)
            ->orderBy('observed_at', 'desc')->limit(100)->get()->getResultArray() as $ev) {
            $evidence[] = [
                'observed_at'  => substr((string) $ev['observed_at'], 0, 10),
                'criterion'    => $ev['criterion'],
                'metric_key'   => $ev['metric_key'],
                'metric_value' => $ev['metric_value'] !== null ? (float) $ev['metric_value'] : null,
                'unit'         => $ev['unit'],
                'source_type'  => $ev['source_type'],
                'result_state' => $ev['result_state'],
            ];
        }

        $keywords = [];
        $kwRows = $this->db->table('market_keywords')->where('market_id', $marketId)
            ->orderBy('opportunity_score', 'desc')->limit(200)->get()->getResultArray();
        foreach ($kwRows as $kw) {
            if ($kw['opportunity_score'] === null || count($keywords) >= 25) {
                continue; // unscored keywords are unknowns — never shared as zero-value rows
            }
            $keywords[] = [
                'intent'  => $kw['intent'],
                'cluster' => $kw['cluster_key'],
                'score'   => round((float) $kw['opportunity_score'], 1),
            ];
        }

        return [
            'service'     => $market['service_name'] ?? $market['service_key'],
            'geo_name'    => $market['geo_name'] ?? $market['geo_key'],
            'geo_type'    => $market['geo_type'],
            'status'      => $market['status'],
            'score'       => $scoreRow ? [
                'lower'    => round((float) $scoreRow['lower_score'], 1),
                'upper'    => round((float) $scoreRow['upper_score'], 1),
                'coverage' => round((float) $scoreRow['evidence_coverage'] * 100),
                'version'  => $scoreRow['algorithm_version'],
            ] : null,
            'criteria'    => $criteria,
            'evidence'    => $evidence,
            'keywords'    => $keywords,
            'generated_at' => gmdate('Y-m-d'),
        ];
    }
}
