<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Six-criterion market scoring per contract §3/T2 — algorithm v1.0.
 *
 * Weights: demand 25, supply shortage 25, unmet need 20, economics 15,
 * partner feasibility 10, growth 5. Every normalization is documented
 * here and versioned; rows carry algorithm_version so score math is
 * auditable after the fact.
 *
 * Normalization v1.0 (input metric keys, all from observed evidence):
 *   demand      monthly_search_volume — linear volume/200, cap 25
 *   supply      active_supplier_count — linear (15-n)/15*25 for n<15,
 *               so 0 verified suppliers → 25, 15+ → 0. Uses ONLY rows the
 *               researcher verified as active+locally-serving; online-only
 *               competitors are a different metric and never substitute.
 *   unmet_need  provider_wait_days — linear (w-2)/19*20 for w in [2,21],
 *               21+ days → 20; refusal/wait notes carry qualitative support
 *   economics   average_ticket_usd — linear (t-150)/1850*15 for t in
 *               [150,2000]; cpc data may inform but CPC ALONE is a weak
 *               proxy and is flagged as such in the rationale
 *   partner_fit verified_provider_count — linear n/3*10, cap 10
 *   growth      population_growth_pct — linear (g+1)/6*5 for g in [-1,5]
 *
 * Missing evidence stays UNKNOWN: the criterion's points are NULL, lower
 * bound treats it as zero, upper bound as full marks. evidence_coverage is
 * the confidence-weighted fraction of total possible points with observed
 * backing. A score built on proxies alone is structurally barred from
 * approval — see canApprove().
 *
 * Disqualifiers come from evidence facts {"disqualifier":true,"type":…}:
 *   hard: legal_restriction, impossible_fulfillment — approval impossible
 *   soft: seasonality, thin_demand — surfaced for the reviewer
 */
class MarketScoring
{
    public const VERSION = '1.0';

    public const MAX = [
        'demand'      => 25.0,
        'supply'      => 25.0,
        'unmet_need'  => 20.0,
        'economics'   => 15.0,
        'partner_fit' => 10.0,
        'growth'      => 5.0,
    ];

    public const HARD_DISQUALIFIERS = ['legal_restriction', 'impossible_fulfillment'];

    public function __construct(
        private readonly BaseConnection $db,
        private readonly EvidenceService $evidence,
    ) {
    }

    /**
     * Score a market from its current observed evidence. Returns the detail
     * array (also persisted to market_scores + market_score_evidence) or
     * null when the market doesn't exist.
     */
    public function score(int $marketId, ?int $runId = null): ?array
    {
        $market = $this->db->table('markets')->where('id', $marketId)->get()->getRowArray();
        if (! $market) {
            return null;
        }

        $latest  = $this->evidence->latestObserved($marketId);
        $allRows = $this->evidence->forMarket($marketId);

        $inputs    = [];
        $evidenceIds = [];
        foreach ($latest as $key => $row) {
            $inputs[$key] = $row;
            $evidenceIds[] = (int) $row['id'];
        }

        $criteria = [];
        $weakProxyFlags = [];

        // ---- demand ------------------------------------------------------
        $criteria['demand'] = $this->linear(
            $this->metric($inputs, 'demand', 'monthly_search_volume'),
            0, 5000, self::MAX['demand']
        );

        // ---- supply shortage ----------------------------------------------
        $criteria['supply'] = $this->inverseLinear(
            $this->metric($inputs, 'supply', 'active_supplier_count'),
            0, 15, self::MAX['supply']
        );

        // ---- unmet need ----------------------------------------------------
        $criteria['unmet_need'] = $this->linear(
            $this->metric($inputs, 'unmet_need', 'provider_wait_days'),
            2, 21, self::MAX['unmet_need']
        );

        // ---- economics ------------------------------------------------------
        $ticket = $this->metric($inputs, 'economics', 'average_ticket_usd');
        $criteria['economics'] = $this->linear($ticket, 150, 2000, self::MAX['economics']);
        if ($ticket === null && $this->metric($inputs, 'economics', 'cpc_high_cents') !== null) {
            // CPC present but no ticket evidence: weak proxy, half-weight at most.
            $cpc = (float) $this->metric($inputs, 'economics', 'cpc_high_cents');
            $proxy = min(self::MAX['economics'] / 2, ($cpc / 2000) * self::MAX['economics']);
            $criteria['economics'] = [
                'points'    => round($proxy, 2),
                'max'       => self::MAX['economics'],
                'input'     => $cpc,
                'metric'    => 'cpc_high_cents',
                'proxy'     => true,
                'note'      => 'CPC-only economics — weak proxy, capped at half weight, cannot support approval alone',
            ];
            $weakProxyFlags[] = 'economics';
        }

        // ---- partner fit -----------------------------------------------------
        $criteria['partner_fit'] = $this->linear(
            $this->metric($inputs, 'partner_fit', 'verified_provider_count'),
            0, 3, self::MAX['partner_fit']
        );

        // ---- growth ------------------------------------------------------------
        $criteria['growth'] = $this->linear(
            $this->metric($inputs, 'growth', 'population_growth_pct'),
            -1, 5, self::MAX['growth']
        );

        // ---- bounds + coverage --------------------------------------------------
        $lower = 0.0;
        $upper = 0.0;
        $coveredWeight = 0.0;
        $confidenceSum = 0.0;
        $confidenceN   = 0;
        foreach ($criteria as $name => $c) {
            if ($c === null) {
                $upper += self::MAX[$name];
                continue;
            }
            $lower += (float) $c['points'];
            $upper += (float) $c['points'];
            $coveredWeight += self::MAX[$name];
        }
        foreach ($inputs as $row) {
            if ($row['confidence'] !== null) {
                $confidenceSum += (float) $row['confidence'];
                $confidenceN++;
            }
        }
        $baseCoverage = $coveredWeight / 100.0;
        $avgConfidence = $confidenceN > 0 ? $confidenceSum / $confidenceN : 0.0;
        $coverage = round($baseCoverage * max(0.25, $avgConfidence), 4);

        // ---- disqualifiers ---------------------------------------------------------
        $disqualifiers = $this->scanDisqualifiers($allRows);
        $hard = array_values(array_filter($disqualifiers, static fn ($d) => in_array($d['type'], self::HARD_DISQUALIFIERS, true)));

        $rationale = [
            'algorithm_version' => self::VERSION,
            'criteria'          => $criteria,
            'weak_proxy_flags'  => $weakProxyFlags,
            'disqualifiers'     => $disqualifiers,
            'hard_disqualified' => $hard !== [],
            'coverage_method'   => 'confidence-weighted fraction of max points with observed backing',
            'evidence_ids'      => $evidenceIds,
            'generated_at'      => gmdate('c'),
        ];

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('market_scores')->insert([
            'market_id'          => $marketId,
            'run_id'             => $runId,
            'algorithm_version'  => self::VERSION,
            'demand_points'      => $criteria['demand']['points'] ?? null,
            'supply_points'      => $criteria['supply']['points'] ?? null,
            'unmet_need_points'  => $criteria['unmet_need']['points'] ?? null,
            'economics_points'   => $criteria['economics']['points'] ?? null,
            'partner_fit_points' => $criteria['partner_fit']['points'] ?? null,
            'growth_points'      => $criteria['growth']['points'] ?? null,
            'lower_score'        => round($lower, 2),
            'upper_score'        => round(min(100, $upper), 2),
            'evidence_coverage'  => $coverage,
            'rationale'          => json_encode($rationale),
            'created_at'         => $now,
        ]);
        $scoreId = (int) $this->db->insertID();

        foreach (array_unique($evidenceIds) as $eid) {
            $this->db->table('market_score_evidence')->insert([
                'score_id' => $scoreId, 'evidence_id' => $eid,
            ]);
        }

        return [
            'id'                => $scoreId,
            'market_id'         => $marketId,
            'algorithm_version' => self::VERSION,
            'lower_score'       => round($lower, 2),
            'upper_score'       => round(min(100, $upper), 2),
            'evidence_coverage' => $coverage,
            'criteria'          => $criteria,
            'disqualifiers'     => $disqualifiers,
            'hard_disqualified' => $hard !== [],
            'weak_proxy_flags'  => $weakProxyFlags,
        ];
    }

    /**
     * Minimum distinct scoring criteria that must carry non-fixture observed
     * evidence before approval is even possible. Mock/incomplete evidence
     * alone can never qualify a market — approval requires real-evidence
     * coverage breadth, not just two hand-picked rows.
     */
    public const MIN_REAL_CRITERIA_FOR_APPROVAL = 3;

    /**
     * Approval gate per contract: actual evidence of unmet need AND feasible
     * economics are required — low supplier count alone never suffices, and
     * proxy-only scores are structurally barred. Fixture-tagged evidence
     * (mock/test/sample rows) NEVER counts toward approval: not for unmet
     * need, not for economics, not for disqualifiers, not for coverage.
     * Returns ok + human-readable blockers so the UI can explain exactly
     * what's missing.
     */
    public function canApprove(int $marketId): array
    {
        $latest  = $this->evidence->latestObserved($marketId);
        $allRows = $this->evidence->forMarket($marketId);
        $realRows = array_values(array_filter($allRows, static fn ($r) => ! EvidenceService::isFixture($r)));
        $blockers = [];

        $hard = array_filter($this->scanDisqualifiers($realRows), static fn ($d) => in_array($d['type'], self::HARD_DISQUALIFIERS, true));
        foreach ($hard as $d) {
            $blockers[] = 'Hard disqualifier: ' . $d['type'] . ($d['notes'] !== '' ? ' — ' . $d['notes'] : '');
        }

        $unmetRow = $latest['unmet_need|provider_wait_days'] ?? null;
        $unmet = ($unmetRow && ! EvidenceService::isFixture($unmetRow) && $unmetRow['metric_value'] !== null)
            ? (float) $unmetRow['metric_value'] : null;
        $hasQualitativeUnmet = false;
        foreach ($realRows as $row) {
            if ($row['criterion'] === 'unmet_need' && $row['result_state'] === 'observed' && ! empty($row['notes'])) {
                $hasQualitativeUnmet = true;
                break;
            }
        }
        if ($unmet === null && ! $hasQualitativeUnmet) {
            $blockers[] = 'No observed unmet-need evidence (wait times, refusals, or documented qualitative evidence required)';
        }

        $ticketRow = $latest['economics|average_ticket_usd'] ?? null;
        $ticket = ($ticketRow && ! EvidenceService::isFixture($ticketRow) && $ticketRow['metric_value'] !== null)
            ? (float) $ticketRow['metric_value'] : null;
        if ($ticket === null) {
            $blockers[] = 'No observed economics evidence (average ticket / job value — CPC or supplier scarcity alone cannot support approval)';
        }

        // Real-evidence coverage floor: count distinct scoring criteria with
        // at least one non-fixture observed row (metric or documented notes).
        $covered = [];
        foreach ($realRows as $row) {
            if ($row['result_state'] !== 'observed' || ! array_key_exists($row['criterion'], self::MAX)) {
                continue;
            }
            if ($row['metric_value'] !== null || ! empty($row['notes'])) {
                $covered[$row['criterion']] = true;
            }
        }
        if (count($covered) < self::MIN_REAL_CRITERIA_FOR_APPROVAL) {
            $blockers[] = 'Insufficient real-evidence coverage: ' . count($covered) . ' of ' . count(self::MAX)
                . ' criteria observed (minimum ' . self::MIN_REAL_CRITERIA_FOR_APPROVAL
                . ' required) — mock or thin evidence cannot qualify a market';
        }

        return ['ok' => $blockers === [], 'blockers' => $blockers];
    }

    /** Persist the reviewer-approved score pointer on the market row. */
    public function markApproved(int $marketId, int $scoreId): bool
    {
        return (bool) $this->db->table('markets')
            ->where('id', $marketId)
            ->update(['approved_score_id' => $scoreId, 'updated_at' => gmdate('Y-m-d H:i:s')]);
    }

    // ------------------------------------------------------------ internals --

    private function metric(array $inputs, string $criterion, string $metricKey): ?float
    {
        $row = $inputs[$criterion . '|' . $metricKey] ?? null;
        if (! $row || $row['metric_value'] === null) {
            return null;
        }
        return (float) $row['metric_value'];
    }

    /**
     * Linear band normalization: v below lo → 0, above hi → max, linear
     * between. Returns null (unknown) when input is null.
     */
    private function linear(?float $v, float $lo, float $hi, float $max): ?array
    {
        if ($v === null) {
            return null;
        }
        $points = $v <= $lo ? 0.0 : ($v >= $hi ? $max : (($v - $lo) / ($hi - $lo)) * $max);
        return ['points' => round($points, 2), 'max' => $max, 'input' => $v, 'proxy' => false];
    }

    /** Inverse linear: low input is good — v at/below lo → max, above hi → 0. */
    private function inverseLinear(?float $v, float $lo, float $hi, float $max): ?array
    {
        if ($v === null) {
            return null;
        }
        $points = $v <= $lo ? $max : ($v >= $hi ? 0.0 : (1 - ($v - $lo) / ($hi - $lo)) * $max);
        return ['points' => round($points, 2), 'max' => $max, 'input' => $v, 'proxy' => false];
    }

    private function scanDisqualifiers(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            if ($row['result_state'] !== 'observed' || empty($row['facts'])) {
                continue;
            }
            $facts = json_decode((string) $row['facts'], true);
            if (! is_array($facts) || empty($facts['disqualifier'])) {
                continue;
            }
            $out[] = [
                'type'        => (string) ($facts['type'] ?? 'other'),
                'notes'       => (string) ($row['notes'] ?? ''),
                'evidence_id' => (int) $row['id'],
                'observed_at' => $row['observed_at'],
            ];
        }
        return $out;
    }
}
