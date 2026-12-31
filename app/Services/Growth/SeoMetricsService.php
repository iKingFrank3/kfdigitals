<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * SEO measurement writes (Phase 8).
 *
 *  - seo_keyword_targets: mapped from market_keywords (the research
 *    inventory — recommendations must derive from these, never invented
 *    terms). Idempotent on the unique (target, keyword, page, geo, device).
 *  - seo_rank_observations: one row per keyword_target × source × day ×
 *    result_type. result_state distinguishes 'not_found' (queried, absent)
 *    from 'unknown' (API returned no usable data) and 'error' — the
 *    dashboard must never show an API failure as a rank drop.
 *  - seo_daily_metrics: dimension_hash makes retried imports converge —
 *    re-importing a finalized day updates in place, never duplicates.
 *
 * serving_mode is stamped on every row by the caller from
 * SeoService::servingModeForTarget — the writer decides attribution at
 * write time, not read time.
 */
class SeoMetricsService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    private function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    /**
     * Map a market's research keywords onto its asset's SEO target.
     * Only non-excluded keywords with positive priority are mapped —
     * 'excluded' keywords are research rejects, not measurement targets.
     * Returns count of active keyword targets after the pass.
     */
    public function mapMarketKeywords(int $targetId): int
    {
        $target = $this->db->table('seo_targets')->where('id', $targetId)->get()->getRowArray();
        if (! $target || empty($target['asset_id'])) {
            return 0;
        }
        $asset = $this->db->table('market_assets')->where('id', (int) $target['asset_id'])->get()->getRowArray();
        if (! $asset) {
            return 0;
        }
        $hostLabel = (string) ($this->db->table('host_claims')
            ->where('market_asset_id', (int) $asset['id'])->get()->getRow('host_label') ?? '');
        $geo = trim($hostLabel !== '' ? $hostLabel : 'market-' . $asset['market_id']);
        $rows = $this->db->table('market_keywords')
            ->where('market_id', (int) $asset['market_id'])
            ->where('priority !=', 'excluded')
            ->get()->getResultArray();

        $now = $this->now();
        foreach ($rows as $k) {
            $pagePath = '/';
            $data = [
                'page_path'      => $pagePath,
                'page_path_hash' => hash('sha256', $pagePath),
                'geo_key'        => $geo,
                'geo_hash'       => hash('sha256', $geo),
                'device'         => 'mobile',
                'active'         => 1,
                'updated_at'     => $now,
            ];
            $existing = $this->db->table('seo_keyword_targets')
                ->where('target_id', $targetId)->where('keyword_id', (int) $k['id'])
                ->where('page_path_hash', $data['page_path_hash'])
                ->where('geo_hash', $data['geo_hash'])->where('device', 'mobile')
                ->get()->getRowArray();
            if ($existing) {
                $this->db->table('seo_keyword_targets')->where('id', (int) $existing['id'])->update(['active' => 1, 'updated_at' => $now]);
            } else {
                $this->db->table('seo_keyword_targets')->insert($data + [
                    'target_id'  => $targetId,
                    'keyword_id' => (int) $k['id'],
                    'created_at' => $now,
                ]);
            }
        }
        return $this->db->table('seo_keyword_targets')->where('target_id', $targetId)->where('active', 1)->countAllResults();
    }

    /**
     * Record one rank observation. Same (keyword_target, source, day,
     * result_type) converges to one row — a collector retry updates, never
     * appends. 'found' requires position > 0 (schema CHECK); non-found
     * states must pass position=null.
     *
     * @return array{ok:bool,error:?string}
     */
    public function recordRank(int $keywordTargetId, string $source, string $resultType, string $resultState, ?int $position, ?string $rankingUrl, ?int $checkedDepth, string $servingMode, ?int $leaseId = null, ?string $observedOn = null): array
    {
        $kt = $this->db->table('seo_keyword_targets')->where('id', $keywordTargetId)->get()->getRowArray();
        if (! $kt) {
            return ['ok' => false, 'error' => 'keyword_target_not_found'];
        }
        if (! in_array($resultType, ['organic', 'map_pack'], true)
            || ! in_array($resultState, ['found', 'not_found', 'unknown', 'error'], true)) {
            return ['ok' => false, 'error' => 'invalid_result'];
        }
        if ($resultState === 'found' && ($position === null || $position < 1)) {
            return ['ok' => false, 'error' => 'found_requires_position'];
        }
        if ($resultState !== 'found') {
            $position = null;
        }

        $day = $observedOn ?? gmdate('Y-m-d');
        $now = $this->now();
        $fields = [
            'observed_at'  => $now,
            'result_state' => $resultState,
            'position'     => $position,
            'checked_depth' => $checkedDepth,
            'ranking_url'  => $rankingUrl,
            'lease_id'     => $leaseId,
            'serving_mode' => $servingMode,
        ];
        $existing = $this->db->table('seo_rank_observations')
            ->where('keyword_target_id', $keywordTargetId)->where('source', $source)
            ->where('observed_on', $day)->where('result_type', $resultType)
            ->get()->getRowArray();
        if ($existing) {
            $this->db->table('seo_rank_observations')->where('id', (int) $existing['id'])->update($fields);
        } else {
            $this->db->table('seo_rank_observations')->insert($fields + [
                'keyword_target_id' => $keywordTargetId,
                'source'      => $source,
                'observed_on' => $day,
                'result_type' => $resultType,
            ]);
        }
        return ['ok' => true, 'error' => null];
    }

    /**
     * Import one daily metric row. dimension_hash identifies the full
     * dimension tuple (page/query/etc); the UNIQUE key makes re-import
     * converge — metrics are overwritten with the latest report, never
     * summed twice.
     *
     * @param array $dims   page_path, query_text
     * @param array $metrics clicks, impressions, avg_position, sessions,
     *                       qualified_leads, sold_leads, redirect_visits
     */
    public function importDaily(int $targetId, string $source, string $grain, string $metricDate, array $dims, array $metrics, string $servingMode, ?int $leaseId = null, bool $finalized = false): array
    {
        if (! in_array($source, ['gsc', 'ga4', 'first_party'], true)
            || ! in_array($grain, ['site', 'page', 'page_query'], true)) {
            return ['ok' => false, 'error' => 'invalid_source_or_grain'];
        }
        $dimHash = hash('sha256', json_encode([
            'page'  => $dims['page_path'] ?? null,
            'query' => $dims['query_text'] ?? null,
            'lease' => $leaseId,
            'mode'  => $servingMode,
        ]));
        $fields = [
            'page_path'       => $dims['page_path'] ?? null,
            'query_text'      => $dims['query_text'] ?? null,
            'lease_id'        => $leaseId,
            'serving_mode'    => $servingMode,
            'clicks'          => $metrics['clicks'] ?? null,
            'impressions'     => $metrics['impressions'] ?? null,
            'avg_position'    => $metrics['avg_position'] ?? null,
            'sessions'        => $metrics['sessions'] ?? null,
            'qualified_leads' => $metrics['qualified_leads'] ?? null,
            'sold_leads'      => $metrics['sold_leads'] ?? null,
            'redirect_visits' => $metrics['redirect_visits'] ?? null,
            'finalized'       => $finalized ? 1 : 0,
            'imported_at'     => $this->now(),
        ];
        $existing = $this->db->table('seo_daily_metrics')
            ->where('target_id', $targetId)->where('source', $source)
            ->where('metric_date', $metricDate)->where('grain', $grain)
            ->where('dimension_hash', $dimHash)
            ->get()->getRowArray();
        if ($existing) {
            // A finalized row is immutable — late reports can't rewrite
            // closed periods (attribution integrity for experiments).
            if ((int) $existing['finalized'] === 1) {
                return ['ok' => true, 'error' => 'already_finalized'];
            }
            $this->db->table('seo_daily_metrics')->where('id', (int) $existing['id'])->update($fields);
        } else {
            $this->db->table('seo_daily_metrics')->insert($fields + [
                'target_id'      => $targetId,
                'source'         => $source,
                'metric_date'    => $metricDate,
                'grain'          => $grain,
                'dimension_hash' => $dimHash,
            ]);
        }
        return ['ok' => true, 'error' => null];
    }

    /**
     * Totalized metric window for experiments/audits — sums over grains
     * would double-count, so callers pick one grain (default 'site').
     */
    public function windowTotals(int $targetId, string $source, string $startDate, string $endDate, string $grain = 'site'): array
    {
        $row = $this->db->table('seo_daily_metrics')
            ->select('COALESCE(SUM(clicks),0) AS clicks, COALESCE(SUM(impressions),0) AS impressions,
                      COALESCE(SUM(sessions),0) AS sessions, COALESCE(SUM(qualified_leads),0) AS qualified_leads,
                      COALESCE(SUM(sold_leads),0) AS sold_leads')
            ->where('target_id', $targetId)->where('source', $source)->where('grain', $grain)
            ->where('metric_date >=', $startDate)->where('metric_date <=', $endDate)
            ->get()->getRowArray();
        return $row ?: ['clicks' => 0, 'impressions' => 0, 'sessions' => 0, 'qualified_leads' => 0, 'sold_leads' => 0];
    }
}
