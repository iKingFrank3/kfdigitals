<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Composite scoring — combines the three independent evidence-backed scores
 * (Market Opportunity, SEO Opportunity, Monetization Opportunity) into one
 * configurable composite per owner spec §1 and ARCHITECTURE.md.
 *
 * Rules:
 *  - Weights are inputs to each computation, snapshotted onto the row —
 *    never hardcoded into the stored result, so any historical composite
 *    is reproducible. Defaults 0.40 market / 0.30 seo / 0.30 monetization.
 *  - Components are LOWER-BOUND contributions: an unknown component
 *    contributes zero rather than an optimistic guess. Unresearched
 *    markets never outrank researched ones — same philosophy as the
 *    market_scores lower bounds.
 *  - Rows are append-only immutable history (SCHEMA.md S1.1) — never
 *    updated in place. Recomputation inserts a new row.
 *  - inputs_json carries the audit trail: component breakdowns, evidence
 *    ids, source score ids, algorithm versions.
 *  - The v1 six-criterion market score and keyword difficulty scoring are
 *    inputs, not replaced — this service reads the LATEST market_scores
 *    row rather than recomputing it.
 */
class CompositeScoring
{
    public const VERSION = '1.0';

    public const DEFAULT_WEIGHTS = [
        'market'       => 0.40,
        'seo'          => 0.30,
        'monetization' => 0.30,
    ];

    public function __construct(
        private readonly BaseConnection $db,
        private readonly SeoOpportunityScoring $seo,
        private readonly MonetizationOpportunityScoring $monetization,
    ) {
    }

    /**
     * Compute and persist the composite for a market. Returns the detail
     * array or null when the market doesn't exist or weights don't sum
     * to 1.0 (±0.001) — a weighting bug must never produce a score.
     */
    public function compute(int $marketId, ?array $weights = null, string $computedBy = 'system'): ?array
    {
        $weights = $weights ?? self::DEFAULT_WEIGHTS;
        $wSum = (float) $weights['market'] + (float) $weights['seo'] + (float) $weights['monetization'];
        if (abs($wSum - 1.0) > 0.001) {
            return null;
        }

        $market = $this->db->table('markets')->where('id', $marketId)->get()->getRowArray();
        if (! $market) {
            return null;
        }

        // ---- market component: latest six-criterion score ------------------
        $scoreRow = $this->db->table('market_scores')
            ->where('market_id', $marketId)
            ->orderBy('id', 'desc')->limit(1)->get()->getRowArray();
        $marketComponent = null;
        if ($scoreRow) {
            $marketComponent = [
                'score'      => (float) $scoreRow['lower_score'],
                'confidence' => (float) $scoreRow['evidence_coverage'],
                'score_id'   => (int) $scoreRow['id'],
                'version'    => (string) $scoreRow['algorithm_version'],
                'basis'      => 'lower_score — unknown criteria never inflate the composite',
            ];
        }

        $seo  = $this->seo->evaluate($marketId);
        $mon  = $this->monetization->evaluate($marketId);

        // ---- weighted lower-bound composite --------------------------------
        $composite = 0.0;
        if ($marketComponent !== null) {
            $composite += $marketComponent['score'] * (float) $weights['market'];
        }
        if ($seo !== null) {
            $composite += $seo['score'] * (float) $weights['seo'];
        }
        if ($mon !== null) {
            $composite += $mon['score'] * (float) $weights['monetization'];
        }
        $composite = round(min(100.0, $composite), 2);

        $inputs = [
            'algorithm_version' => self::VERSION,
            'weights'           => $weights,
            'semantics'         => 'lower-bound: unknown components contribute zero; composite never overstates what evidence supports',
            'components'        => [
                'market'       => $marketComponent,
                'seo'          => $seo,
                'monetization' => $mon,
            ],
            'evidence_ids'      => array_values(array_unique(array_merge(
                $seo['evidence_ids'] ?? [],
                $mon['evidence_ids'] ?? []
            ))),
            'computed_at'       => gmdate('c'),
        ];

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('market_composite_scores')->insert([
            'market_id'                           => $marketId,
            'market_opportunity_score'            => $marketComponent['score'] ?? null,
            'market_opportunity_confidence'       => $marketComponent['confidence'] ?? null,
            'seo_opportunity_score'               => $seo['score'] ?? null,
            'seo_opportunity_confidence'          => $seo['confidence'] ?? null,
            'monetization_opportunity_score'      => $mon['score'] ?? null,
            'monetization_opportunity_confidence' => $mon['confidence'] ?? null,
            'weight_market'                       => round((float) $weights['market'], 3),
            'weight_seo'                          => round((float) $weights['seo'], 3),
            'weight_monetization'                 => round((float) $weights['monetization'], 3),
            'composite_score'                     => $composite,
            'inputs_json'                         => json_encode($inputs),
            'computed_at'                         => $now,
            'computed_by'                         => mb_substr($computedBy, 0, 30),
        ]);

        return [
            'id'                     => (int) $this->db->insertID(),
            'market_id'              => $marketId,
            'composite_score'        => $composite,
            'weights'                => $weights,
            'market_component'       => $marketComponent,
            'seo_component'          => $seo,
            'monetization_component' => $mon,
        ];
    }

    /** Latest composite row for a market, or null when never computed. */
    public function latest(int $marketId): ?array
    {
        $row = $this->db->table('market_composite_scores')
            ->where('market_id', $marketId)
            ->orderBy('id', 'desc')->limit(1)->get()->getRowArray();
        return $row ?: null;
    }
}
