<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * SEO/CRO experiment lifecycle (Phase 8).
 *
 * Every published recommendation gets one experiment (recommendation_id
 * UNIQUE). The baseline window is the 28 days BEFORE evaluation_start —
 * frozen at creation from seo_daily_metrics so the comparison is fixed,
 * not re-derived later. Evaluation is human-decided ('retain' | 'revise'
 * | 'revert'), never auto-decided; 'revert' rolls the change back.
 *
 * Guardrails enforced here:
 *  - minimum_days >= 28 (schema CHECK) and evaluation refused before
 *    evaluation_start + minimum_days.
 *  - Insufficient impressions → status 'inconclusive', not a forced
 *    verdict — small numbers are honestly labeled.
 *  - baseline_end < evaluation_start (schema CHECK): no overlap.
 */
class SeoExperimentService
{
    /** Signals starved of data can't carry a decision. */
    private const IMPRESSIONS_FLOOR = 100;

    private BaseConnection $db;
    private SeoMetricsService $metrics;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db      = $db ?? \Config\Database::connect();
        $this->metrics = new SeoMetricsService($this->db);
    }

    /**
     * Create the experiment for a just-published recommendation. Called
     * by SeoRecommendationService::apply — returns null if the rec isn't
     * published yet.
     */
    public function createForRecommendation(int $recId): ?int
    {
        $rec = $this->db->table('seo_recommendations')->where('id', $recId)->get()->getRowArray();
        if (! $rec || $rec['status'] !== 'published' || empty($rec['applied_revision_id'])) {
            return null;
        }
        $existing = $this->db->table('seo_experiments')->where('recommendation_id', $recId)->get()->getRowArray();
        if ($existing) {
            return (int) $existing['id'];
        }

        $evalStart = gmdate('Y-m-d');
        $baseEnd   = gmdate('Y-m-d', time() - 86400);
        $baseStart = gmdate('Y-m-d', time() - 28 * 86400);
        $baseline  = [
            'gsc'         => $this->metrics->windowTotals((int) $rec['target_id'], 'gsc', $baseStart, $baseEnd),
            'first_party' => $this->metrics->windowTotals((int) $rec['target_id'], 'first_party', $baseStart, $baseEnd),
        ];
        $this->db->table('seo_experiments')->insert([
            'target_id'             => (int) $rec['target_id'],
            'recommendation_id'     => $recId,
            'baseline_revision_id'  => (int) $rec['base_revision_id'],
            'change_revision_id'    => (int) $rec['applied_revision_id'],
            'kind'                  => $rec['kind'] ?? 'seo',
            'scope_key'             => hash('sha256', 'target-' . $rec['target_id'] . '-rec-' . $recId),
            'status'                => 'running',
            'baseline_start'        => $baseStart,
            'baseline_end'          => $baseEnd,
            'evaluation_start'      => $evalStart,
            'minimum_days'          => 28,
            'min_impressions'       => self::IMPRESSIONS_FLOOR,
            'metric_definition'     => json_encode(['primary' => 'clicks', 'secondary' => ['impressions', 'qualified_leads', 'sold_leads']]),
            'baseline_metrics'      => json_encode($baseline),
            'created_at'            => gmdate('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insertID();
    }

    /**
     * Decide a running experiment. Requires the full minimum window to
     * have elapsed; under-floor impression counts end 'inconclusive'
     * regardless of the proposed decision.
     *
     * @param string $decision retain|revise|revert
     */
    public function evaluate(int $experimentId, int $staffUserId, string $decision, string $reason = ''): array
    {
        $exp = $this->db->table('seo_experiments')->where('id', $experimentId)->get()->getRowArray();
        if (! $exp) {
            return ['ok' => false, 'error' => 'not_found'];
        }
        if (! in_array($exp['status'], ['planned', 'running'], true)) {
            return ['ok' => false, 'error' => 'already_finalized_' . $exp['status']];
        }
        if (! in_array($decision, ['retain', 'revise', 'revert'], true)) {
            return ['ok' => false, 'error' => 'invalid_decision'];
        }
        $earliest = gmdate('Y-m-d', strtotime((string) $exp['evaluation_start']) + ((int) $exp['minimum_days']) * 86400);
        $today    = gmdate('Y-m-d');
        if ($today < $earliest) {
            return ['ok' => false, 'error' => 'window_not_elapsed'];
        }

        $final = [
            'gsc'         => $this->metrics->windowTotals((int) $exp['target_id'], 'gsc', (string) $exp['evaluation_start'], $today),
            'first_party' => $this->metrics->windowTotals((int) $exp['target_id'], 'first_party', (string) $exp['evaluation_start'], $today),
        ];
        $impressions = (int) ($final['gsc']['impressions'] ?? 0) + (int) ($final['first_party']['impressions'] ?? 0);
        $now = gmdate('Y-m-d H:i:s');

        if ($impressions < (int) $exp['min_impressions']) {
            $this->db->table('seo_experiments')->where('id', $experimentId)->update([
                'status'          => 'inconclusive',
                'final_metrics'   => json_encode($final),
                'evaluation_end'  => $today,
                'decision_reason' => 'impressions ' . $impressions . ' below floor ' . $exp['min_impressions'] . ' — insufficient data for a verdict',
            ]);
            return ['ok' => true, 'error' => null, 'outcome' => 'inconclusive'];
        }

        $this->db->table('seo_experiments')->where('id', $experimentId)->update([
            'status'          => $decision,
            'final_metrics'   => json_encode($final),
            'evaluation_end'  => $today,
            'decided_by'      => $staffUserId,
            'decided_at'      => $now,
            'decision_reason' => $reason !== '' ? $reason : null,
        ]);

        if ($decision === 'revert') {
            (new SeoRecommendationService($this->db))->rollback((int) $exp['recommendation_id'], $staffUserId);
        }
        return ['ok' => true, 'error' => null, 'outcome' => $decision];
    }

    /** Experiments whose minimum window elapsed and await a decision. */
    public function dueForEvaluation(): array
    {
        return $this->db->table('seo_experiments')
            ->whereIn('status', ['planned', 'running'])
            ->where("DATE_ADD(evaluation_start, INTERVAL minimum_days DAY) <=", gmdate('Y-m-d'))
            ->get()->getResultArray();
    }
}
