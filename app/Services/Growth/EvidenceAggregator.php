<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Derives market-level aggregate evidence from per-keyword adapter rows.
 *
 * Automated adapters capture per-keyword observations (demand/search_volume,
 * economics/cpc). The six-criterion market score reads market-level metrics
 * (demand/monthly_search_volume, economics/cpc_high_cents) — historically
 * entered by researchers. This service bridges the two honestly:
 *
 *  - monthly_search_volume = SUM of the latest observed per-keyword volumes
 *  - cpc_high_cents        = MAX of the latest observed per-keyword CPCs, in cents
 *
 * Every derived row carries full provenance in facts: derivation method,
 * input evidence ids, input count. Derivations are recorded through
 * EvidenceService so they are idempotent, auditable, visible in the UI,
 * and flow uniformly into scoring, briefs and share reports. They are
 * NOT fixture data — they are computed from real observations — but the
 * facts marker lets reviewers distinguish derived aggregates from direct
 * measurements.
 *
 * Derivation runs after adapter collection within a run, so same-run
 * inputs are complete. Same-day convergence means a re-run the same day
 * will not double-count; the next observation day refreshes the aggregate.
 */
class EvidenceAggregator
{
    public function __construct(
        private readonly BaseConnection $db,
        private readonly EvidenceService $evidence,
    ) {
    }

    /**
     * Derive market-level metrics for one market. Returns a summary of what
     * was derived (or skipped, with the reason — never fabricated).
     */
    public function derive(int $marketId, ?int $runId = null): array
    {
        return [
            'monthly_search_volume' => $this->deriveVolume($marketId, $runId),
            'cpc_high_cents'        => $this->deriveCpc($marketId, $runId),
        ];
    }

    /** Sum of latest observed per-keyword search volumes. */
    private function deriveVolume(int $marketId, ?int $runId): array
    {
        $rows = $this->perKeywordRows($marketId, 'demand', 'search_volume');
        if ($rows === []) {
            return ['derived' => false, 'reason' => 'no per-keyword volume observations'];
        }

        $sum = 0.0;
        foreach ($rows as $row) {
            $sum += (float) $row['metric_value'];
        }

        $rec = $this->evidence->record($marketId, [
            'criterion'    => 'demand',
            'source_type'  => 'keyword_api',
            'source_name'  => 'Derived: sum of per-keyword search volumes',
            'metric_key'   => 'monthly_search_volume',
            'metric_value' => $sum,
            'unit'         => 'searches/month',
            'result_state' => 'observed',
            'confidence'   => $this->minConfidence($rows),
            'observed_at'  => $this->latestObservedAt($rows),
            'source_ref'   => 'derived:sum:search_volume',
            'run_id'       => $runId,
            'facts'        => $this->provenance('sum_per_keyword', $rows),
            'notes'        => 'Derived aggregate — sum of ' . count($rows) . ' per-keyword volume observations',
        ]);

        return [
            'derived' => $rec !== null,
            'value'   => $sum,
            'inputs'  => count($rows),
            'reason'  => $rec === null ? 'evidence validation rejected the derived row' : 'ok',
        ];
    }

    /** Max per-keyword CPC converted to cents — the scorer's weak-proxy input. */
    private function deriveCpc(int $marketId, ?int $runId): array
    {
        $rows = $this->perKeywordRows($marketId, 'economics', 'cpc');
        if ($rows === []) {
            return ['derived' => false, 'reason' => 'no per-keyword cpc observations'];
        }

        $max = 0.0;
        foreach ($rows as $row) {
            $max = max($max, (float) $row['metric_value']);
        }
        $cents = (int) round($max * 100);

        $rec = $this->evidence->record($marketId, [
            'criterion'    => 'economics',
            'source_type'  => 'keyword_api',
            'source_name'  => 'Derived: max per-keyword CPC',
            'metric_key'   => 'cpc_high_cents',
            'metric_value' => $cents,
            'unit'         => 'cents',
            'result_state' => 'observed',
            'confidence'   => $this->minConfidence($rows),
            'observed_at'  => $this->latestObservedAt($rows),
            'source_ref'   => 'derived:max:cpc',
            'run_id'       => $runId,
            'facts'        => $this->provenance('max_per_keyword_cents', $rows),
            'notes'        => 'Derived aggregate — max CPC across ' . count($rows) . ' keywords; proxy economics, cannot carry approval alone',
        ]);

        return [
            'derived' => $rec !== null,
            'value'   => $cents,
            'inputs'  => count($rows),
            'reason'  => $rec === null ? 'evidence validation rejected the derived row' : 'ok',
        ];
    }

    /**
     * Latest observed row per keyword for one criterion/metric. Only rows
     * carrying facts.keyword count as per-keyword observations — market-level
     * rows (manual or derived) are never re-aggregated.
     */
    private function perKeywordRows(int $marketId, string $criterion, string $metricKey): array
    {
        $rows = $this->db->table('research_evidence')
            ->where('market_id', $marketId)
            ->where('criterion', $criterion)
            ->where('metric_key', $metricKey)
            ->where('result_state', 'observed')
            ->where('metric_value IS NOT NULL', null, false)
            ->orderBy('observed_at', 'desc')
            ->get()->getResultArray();

        $byKeyword = [];
        foreach ($rows as $row) {
            $facts = json_decode((string) ($row['facts'] ?? ''), true);
            $kw    = is_array($facts) ? trim((string) ($facts['keyword'] ?? '')) : '';
            if ($kw === '' || isset($byKeyword[$kw])) {
                continue;
            }
            $row['_keyword'] = $kw;
            $byKeyword[$kw]  = $row;
        }
        return array_values($byKeyword);
    }

    private function provenance(string $method, array $rows): array
    {
        return [
            'derived'             => true,
            'method'              => $method,
            'input_count'         => count($rows),
            'input_evidence_ids'  => array_map(static fn ($r) => (int) $r['id'], $rows),
            'input_keywords'      => array_map(static fn ($r) => $r['_keyword'], $rows),
        ];
    }

    private function minConfidence(array $rows): float
    {
        $min = 1.0;
        foreach ($rows as $row) {
            if ($row['confidence'] !== null) {
                $min = min($min, (float) $row['confidence']);
            }
        }
        return round($min, 4);
    }

    private function latestObservedAt(array $rows): string
    {
        $latest = '';
        foreach ($rows as $row) {
            $latest = max($latest, (string) $row['observed_at']);
        }
        return $latest !== '' ? $latest : gmdate('Y-m-d');
    }
}
