<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Monetization Opportunity Score — algorithm v1.0. Independent evidence-backed
 * assessment of how monetizable a market's demand is, rolled up to market
 * level. One of the three composite components (owner spec §1).
 *
 * Inputs and weights (max 100):
 *   lead_value           35 — cpc_high_cents observed evidence: what the
 *     market already pays per click is the strongest available proxy for
 *     per-lead value before direct lead-sales data exists. Linear
 *     500→4000 cents. Explicitly flagged as a proxy.
 *   provider_capacity    25 — verified_provider_count: monetization needs
 *     someone able to buy leads or lease the asset. Linear 0→3 providers.
 *   estimated_economics  25 — average_ticket_usd observed evidence: end-
 *     customer job value anchors what leads are ultimately worth. Linear
 *     150→2000 USD.
 *   fulfillment_cost     15 — inverse cost-to-serve: cheaper fulfillment
 *     means better margins. No automated source exists before commerce/
 *     leasing phases — researchers may enter fulfillment_cost_monthly_usd
 *     manually; until then this input honestly stays UNKNOWN.
 *
 * Missing data is never zero: unknown inputs are excluded from the total
 * and lower coverage instead. In Phase 2 most monetization inputs are
 * expected to be unknown — the score says so rather than fabricating
 * monetizability. Returns score, coverage, confidence and the input
 * breakdown for the composite's audit trail.
 */
class MonetizationOpportunityScoring
{
    public const VERSION = '1.0';

    public const MAX = [
        'lead_value'          => 35.0,
        'provider_capacity'   => 25.0,
        'estimated_economics' => 25.0,
        'fulfillment_cost'    => 15.0,
    ];

    public function __construct(
        private readonly BaseConnection $db,
        private readonly EvidenceService $evidence,
    ) {
    }

    /**
     * Evaluate monetization opportunity for a market. Returns the detail
     * array or null when the market doesn't exist. Does NOT persist —
     * persistence happens inside market_composite_scores via
     * CompositeScoring, keeping one append-only audit surface.
     */
    public function evaluate(int $marketId): ?array
    {
        $market = $this->db->table('markets')->where('id', $marketId)->get()->getRowArray();
        if (! $market) {
            return null;
        }

        $latest      = $this->evidence->latestObserved($marketId);
        $inputs      = [];
        $evidenceIds = [];

        $inputs['lead_value']          = $this->leadValue($latest, $evidenceIds);
        $inputs['provider_capacity']   = $this->providerCapacity($latest, $evidenceIds);
        $inputs['estimated_economics'] = $this->estimatedEconomics($latest, $evidenceIds);
        $inputs['fulfillment_cost']    = $this->fulfillmentCost($latest, $evidenceIds);

        return $this->summarize($inputs, $evidenceIds);
    }

    // ------------------------------------------------------------ components --

    /** CPC proxy for per-lead value: linear 500→4000 cents. */
    private function leadValue(array $latest, array &$evidenceIds): ?array
    {
        $row = $latest['economics|cpc_high_cents'] ?? null;
        if (! $row || $row['metric_value'] === null) {
            return null;
        }
        $evidenceIds[] = (int) $row['id'];
        $cpc = (float) $row['metric_value'];
        return [
            'points' => round($this->linear($cpc, 500, 4000, self::MAX['lead_value']), 2),
            'max'    => self::MAX['lead_value'],
            'input'  => $cpc,
            'proxy'  => true,
            'note'   => 'CPC proxy for lead value — direct lead-sales data arrives with commerce phases',
        ];
    }

    /** Verified provider count: linear 0→3. */
    private function providerCapacity(array $latest, array &$evidenceIds): ?array
    {
        $row = $latest['partner_fit|verified_provider_count'] ?? null;
        if (! $row || $row['metric_value'] === null) {
            return null;
        }
        $evidenceIds[] = (int) $row['id'];
        $n = (float) $row['metric_value'];
        return [
            'points' => round($this->linear($n, 0, 3, self::MAX['provider_capacity']), 2),
            'max'    => self::MAX['provider_capacity'],
            'input'  => $n,
            'note'   => (int) $n . ' verified providers — buyers/lessees exist',
        ];
    }

    /** Average ticket: linear 150→2000 USD. */
    private function estimatedEconomics(array $latest, array &$evidenceIds): ?array
    {
        $row = $latest['economics|average_ticket_usd'] ?? null;
        if (! $row || $row['metric_value'] === null) {
            return null;
        }
        $evidenceIds[] = (int) $row['id'];
        $ticket = (float) $row['metric_value'];
        return [
            'points' => round($this->linear($ticket, 150, 2000, self::MAX['estimated_economics']), 2),
            'max'    => self::MAX['estimated_economics'],
            'input'  => $ticket,
            'note'   => 'end-customer job value anchors lead worth',
        ];
    }

    /** Inverse fulfillment cost — manual-only input until commerce phases. */
    private function fulfillmentCost(array $latest, array &$evidenceIds): ?array
    {
        $row = $latest['economics|fulfillment_cost_monthly_usd'] ?? null;
        if (! $row || $row['metric_value'] === null) {
            return null;
        }
        $evidenceIds[] = (int) $row['id'];
        $cost = (float) $row['metric_value'];
        // $0 cost → full marks; $2000+/month → 0. Linear between.
        $points = $cost <= 0
            ? self::MAX['fulfillment_cost']
            : ($cost >= 2000 ? 0.0 : (1 - $cost / 2000) * self::MAX['fulfillment_cost']);
        return [
            'points' => round($points, 2),
            'max'    => self::MAX['fulfillment_cost'],
            'input'  => $cost,
            'note'   => 'inverse cost-to-serve — cheaper fulfillment means better margins',
        ];
    }

    // ------------------------------------------------------------- summary --

    private function summarize(array $inputs, array $evidenceIds): array
    {
        $score   = 0.0;
        $covered = 0.0;
        foreach ($inputs as $name => $input) {
            if ($input === null) {
                continue;
            }
            $score   += (float) $input['points'];
            $covered += self::MAX[$name];
        }
        $coverage = round($covered / 100.0, 4);

        return [
            'algorithm_version' => self::VERSION,
            'score'             => round($score, 2),
            'coverage'          => $coverage,
            'confidence'        => $coverage,
            'inputs'            => $inputs,
            'evidence_ids'      => array_values(array_unique($evidenceIds)),
            'evaluated_at'      => gmdate('c'),
        ];
    }

    /** Linear band normalization: v below lo → 0, above hi → max. */
    private function linear(float $v, float $lo, float $hi, float $max): float
    {
        if ($v <= $lo) {
            return 0.0;
        }
        if ($v >= $hi) {
            return $max;
        }
        return (($v - $lo) / ($hi - $lo)) * $max;
    }
}
