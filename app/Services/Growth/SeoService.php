<?php

namespace App\Services\Growth;

use App\Services\GrowthFlags;
use CodeIgniter\Database\BaseConnection;

/**
 * SEO target lifecycle (Phase 8).
 *
 * One seo_target row per measured thing: a market asset (asset_id) or a
 * managed customer site (site_id) — the schema CHECK enforces exactly one.
 * Asset targets are created by MarketAssetPublisher at asset creation;
 * site targets are created here when a managed_seo order is fulfilled.
 *
 * Rules (docs/growth/TASKS.md Phase 8):
 *  - Cancellation pauses the target and never touches the site, its
 *    hosting, or its subscription.
 *  - Redirect-mode asset leases suppress writes: rank/metric rows are
 *    still imported (honest historical record) but serving_mode='redirect'
 *    is stamped on every row so dashboards never misattribute them.
 *  - automation_enabled is the autopublish gate — OFF by default, and only
 *    SeoRecommendationService honors it; it requires an explicit recorded
 *    opt-in (automation_accepted_at/by), never implied.
 */
class SeoService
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

    // -------------------------------------------------------- targets --

    public function findTarget(int $targetId): ?array
    {
        $row = $this->db->table('seo_targets')->where('id', $targetId)->get()->getRowArray();
        return $row ?: null;
    }

    public function targetForAsset(int $assetId): ?array
    {
        $row = $this->db->table('seo_targets')->where('asset_id', $assetId)->get()->getRowArray();
        return $row ?: null;
    }

    public function targetForSite(int $siteId): ?array
    {
        $row = $this->db->table('seo_targets')->where('site_id', $siteId)->get()->getRowArray();
        return $row ?: null;
    }

    /**
     * Activate a managed-SEO target for a customer site. Idempotent — a
     * retried fulfillment converges on the existing row. Rejecting an
     * unowned site is the caller's job (fulfillment resolves the buyer's
     * own user_templates row).
     *
     * @return array{ok:bool,error:?string,target_id:?int}
     */
    public function enableSiteTarget(int $siteId, ?int $acceptedBy = null): array
    {
        $site = $this->db->table('user_templates')->where('id', $siteId)->get()->getRowArray();
        if (! $site) {
            return ['ok' => false, 'error' => 'site_not_found', 'target_id' => null];
        }
        $now     = $this->now();
        $existing = $this->targetForSite($siteId);
        if ($existing) {
            if ($existing['status'] !== 'active') {
                $this->db->table('seo_targets')->where('id', (int) $existing['id'])->update([
                    'status'     => 'active',
                    'updated_at' => $now,
                ]);
            }
            return ['ok' => true, 'error' => null, 'target_id' => (int) $existing['id']];
        }

        $domain = trim((string) ($site['domain'] ?? ''));
        try {
            $this->db->table('seo_targets')->insert([
                'asset_id'         => null,
                'site_id'          => $siteId,
                'status'           => 'active',
                'canonical_origin' => $domain !== '' ? 'https://' . $domain : null,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        } catch (\Throwable $e) {
            // Concurrent insert — converge on whoever won.
            $existing = $this->targetForSite($siteId);
            if ($existing) {
                return ['ok' => true, 'error' => null, 'target_id' => (int) $existing['id']];
            }
            log_message('error', 'SeoService enableSiteTarget failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'target_create_failed', 'target_id' => null];
        }
        return ['ok' => true, 'error' => null, 'target_id' => (int) $this->db->insertID()];
    }

    /**
     * P8.8 — managed SEO for an externally-hosted customer site.
     * The target exists for measurement + advisory only: no page versions
     * are authored by us, apply() refuses it, and automation can never
     * be enabled — "do not assume external website modification
     * permissions" (T2.7).
     */
    public function enableExternalTarget(string $url, ?int $acceptedBy = null): array
    {
        $url = strtolower(trim($url));
        if (! preg_match('#^https?://[a-z0-9.-]+\.[a-z]{2,}#', $url)) {
            return ['ok' => false, 'error' => 'invalid_url', 'target_id' => null];
        }
        // Never measure what we retain — kfdigitals.com and market hosts
        // belong on asset/site targets, not external ones.
        if (str_contains($url, 'kfdigitals.com')) {
            return ['ok' => false, 'error' => 'retained_host', 'target_id' => null];
        }
        $existing = $this->db->table('seo_targets')->where('external_url', $url)->get()->getRowArray();
        $now = $this->now();
        if ($existing) {
            if ($existing['status'] !== 'active') {
                $this->db->table('seo_targets')->where('id', (int) $existing['id'])
                    ->update(['status' => 'active', 'updated_at' => $now]);
            }
            return ['ok' => true, 'error' => null, 'target_id' => (int) $existing['id']];
        }
        try {
            $this->db->table('seo_targets')->insert([
                'asset_id'           => null,
                'site_id'            => null,
                'external_url'       => $url,
                'status'             => 'active',
                'canonical_origin'   => $url,
                'automation_enabled' => 0, // structural — never publishable
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);
        } catch (\Throwable $e) {
            $existing = $this->db->table('seo_targets')->where('external_url', $url)->get()->getRowArray();
            if ($existing) {
                return ['ok' => true, 'error' => null, 'target_id' => (int) $existing['id']];
            }
            log_message('error', 'SeoService enableExternalTarget failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'target_create_failed', 'target_id' => null];
        }
        return ['ok' => true, 'error' => null, 'target_id' => (int) $this->db->insertID()];
    }

    public function targetForExternal(string $url): ?array
    {
        $row = $this->db->table('seo_targets')->where('external_url', strtolower(trim($url)))->get()->getRowArray();
        return $row ?: null;
    }

    /**
     * Pause a site's SEO target (subscription end / entitlement revoked).
     * Deliberately touches nothing else: user_templates, hosting, and the
     * site's own subscription rows are independent by contract.
     */
    public function pauseSiteTarget(int $siteId): void
    {
        $this->db->table('seo_targets')
            ->where('site_id', $siteId)
            ->where('status !=', 'retired')
            ->update(['status' => 'paused', 'updated_at' => $this->now()]);
    }

    /** Subscription-end for an externally-hosted target (P8.8). */
    public function pauseExternalTarget(string $url): void
    {
        $this->db->table('seo_targets')
            ->where('external_url', strtolower(trim($url)))
            ->where('status !=', 'retired')
            ->update(['status' => 'paused', 'updated_at' => $this->now()]);
    }

    /**
     * Explicit autopublish opt-in — recorded on the target with the user
     * who accepted. There is no implicit path: recommendation apply()
     * reads both columns.
     */
    public function acceptAutomation(int $targetId, int $userId): array
    {
        $target = $this->findTarget($targetId);
        if (! $target || $target['status'] !== 'active') {
            return ['ok' => false, 'error' => 'target_not_active'];
        }
        if (! empty($target['external_url'])) {
            return ['ok' => false, 'error' => 'external_target'];
        }
        $this->db->table('seo_targets')->where('id', $targetId)->update([
            'automation_enabled'     => 1,
            'automation_accepted_at' => $this->now(),
            'automation_accepted_by' => $userId,
            'updated_at'             => $this->now(),
        ]);
        return ['ok' => true, 'error' => null];
    }

    public function disableAutomation(int $targetId): void
    {
        $this->db->table('seo_targets')->where('id', $targetId)->update([
            'automation_enabled' => 0,
            'updated_at'         => $this->now(),
        ]);
    }

    // ----------------------------------------------------- connections --

    /**
     * Register a measurement connection for a target. Secrets are stored
     * as opaque references (the actual ciphertext lives in the secrets
     * manager); this table only tracks authorization state so dashboards
     * show verified vs pending honestly.
     */
    public function upsertConnection(int $targetId, string $integration, ?string $propertyRef, ?string $secretRef, ?int $authorizedBy): array
    {
        if (! in_array($integration, ['gsc', 'ga4', 'rank', 'pagespeed'], true)) {
            return ['ok' => false, 'error' => 'unknown_integration'];
        }
        $existing = $this->db->table('seo_connections')
            ->where('target_id', $targetId)->where('integration', $integration)
            ->get()->getRowArray();
        $now = $this->now();
        $fields = [
            'property_ref'         => $propertyRef,
            'encrypted_secret_ref' => $secretRef !== null ? $secretRef : null,
            'authorized_by'        => $authorizedBy,
            'status'               => 'pending',
            'updated_at'           => $now,
        ];
        if ($existing) {
            $this->db->table('seo_connections')->where('id', (int) $existing['id'])->update($fields);
            return ['ok' => true, 'error' => null, 'connection_id' => (int) $existing['id']];
        }
        $this->db->table('seo_connections')->insert($fields + [
            'target_id'   => $targetId,
            'integration' => $integration,
            'created_at'  => $now,
        ]);
        return ['ok' => true, 'error' => null, 'connection_id' => (int) $this->db->insertID()];
    }

    /** Mark a connection verified/revoked/error — never silently. */
    public function setConnectionStatus(int $connectionId, string $status): void
    {
        if (! in_array($status, ['pending', 'verified', 'revoked', 'error'], true)) {
            return;
        }
        $fields = ['status' => $status, 'updated_at' => $this->now()];
        if ($status === 'verified') {
            $fields['verified_at'] = $this->now();
        }
        $this->db->table('seo_connections')->where('id', $connectionId)->update($fields);
    }

    // ---------------------------------------------------- serving mode --

    /**
     * serving_mode stamped on every rank observation + daily metric row.
     * Redirect-mode assets always read 'redirect' regardless of lease row
     * state the dashboard might see — attribution must reflect what the
     * request layer actually served.
     */
    public function servingModeForTarget(array $target): string
    {
        if (! empty($target['site_id']) || ! empty($target['external_url'])) {
            return 'customer';
        }
        if (empty($target['asset_id'])) {
            return 'unknown';
        }
        if ($target['status'] === 'paused') {
            return 'paused';
        }
        if (! GrowthFlags::enabled('growth.leasing')) {
            return 'neutral';
        }
        $lease = (new LeaseService($this->db))->currentForAsset((int) $target['asset_id']);
        if (! $lease) {
            return 'neutral';
        }
        return $lease['mode'] === 'redirect' ? 'redirect' : 'branded';
    }

    // ------------------------------------------------------- dashboard --

    /**
     * Read model for the staff SEO dashboard: target, connections,
     * keyword targets with their newest observation state, last-30d
     * metric totals, audits, recommendations, experiments, funnel stages.
     * Everything is real rows or an explicit 'unknown' label — never
     * fabricated placeholders.
     */
    public function dashboard(int $targetId): ?array
    {
        $target = $this->findTarget($targetId);
        if (! $target) {
            return null;
        }
        $db  = $this->db;
        $now = $this->now();
        $since30 = gmdate('Y-m-d', time() - 30 * 86400);

        $keywords = $db->table('seo_keyword_targets kt')
            ->select('kt.*, mk.keyword, mk.intent, mk.priority,
                (SELECT ro.result_state FROM seo_rank_observations ro
                  WHERE ro.keyword_target_id = kt.id
                  ORDER BY ro.observed_at DESC LIMIT 1) AS last_state,
                (SELECT ro.position FROM seo_rank_observations ro
                  WHERE ro.keyword_target_id = kt.id AND ro.result_state = "found"
                  ORDER BY ro.observed_at DESC LIMIT 1) AS last_position')
            ->join('market_keywords mk', 'mk.id = kt.keyword_id', 'left')
            ->where('kt.target_id', $targetId)
            ->orderBy('kt.active', 'DESC')->orderBy('kt.id')
            ->get()->getResultArray();

        $metrics = $db->table('seo_daily_metrics')
            ->select('source, metric_date, SUM(clicks) AS clicks, SUM(impressions) AS impressions, SUM(sessions) AS sessions, SUM(qualified_leads) AS qualified_leads, SUM(sold_leads) AS sold_leads')
            ->where('target_id', $targetId)->where('metric_date >=', $since30)
            ->groupBy('source')->groupBy('metric_date')->orderBy('metric_date')
            ->get()->getResultArray();

        $audits = $db->table('seo_audits')->where('target_id', $targetId)
            ->orderBy('created_at', 'DESC')->limit(10)->get()->getResultArray();

        $recs = $db->table('seo_recommendations r')
            ->select('r.*, bv.revision AS base_revision, av.revision AS applied_revision')
            ->join('seo_page_versions bv', 'bv.id = r.base_revision_id', 'left')
            ->join('seo_page_versions av', 'av.id = r.applied_revision_id', 'left')
            ->where('r.target_id', $targetId)->orderBy('r.id', 'DESC')->limit(50)
            ->get()->getResultArray();

        $experiments = $db->table('seo_experiments')->where('target_id', $targetId)
            ->orderBy('id', 'DESC')->limit(20)->get()->getResultArray();

        $funnel = $db->table('growth_funnel_events')
            ->select('stage, COUNT(*) AS n')->where('target_id', $targetId)
            ->where('occurred_at >=', gmdate('Y-m-d H:i:s', time() - 30 * 86400))
            ->groupBy('stage')->get()->getResultArray();

        $connections = $db->table('seo_connections')->where('target_id', $targetId)->get()->getResultArray();
        // Honest coverage labels — every integration either has a verified
        // connection or shows 'not_connected'.
        $connMap = [];
        foreach (['gsc', 'ga4', 'rank', 'pagespeed'] as $i) {
            $connMap[$i] = 'not_connected';
        }
        foreach ($connections as $c) {
            $connMap[$c['integration']] = $c['status'];
        }

        return [
            'target'       => $target,
            'serving_mode' => $this->servingModeForTarget($target),
            'connections'  => $connMap,
            'keywords'     => $keywords,
            'metrics'      => $metrics,
            'audits'       => $audits,
            'recommendations' => $recs,
            'experiments'  => $experiments,
            'funnel'       => $funnel,
            'generated_at' => $now,
        ];
    }

    /** All targets for the staff list page. */
    public function listTargets(): array
    {
        return $this->db->table('seo_targets t')
            ->select('t.*, a.name AS asset_name, hc.host_label AS hostname_label, ut.slug AS site_slug, ut.domain AS site_domain,
                (SELECT COUNT(*) FROM seo_keyword_targets k WHERE k.target_id = t.id AND k.active = 1) AS active_keywords,
                (SELECT COUNT(*) FROM seo_recommendations r WHERE r.target_id = t.id AND r.status IN ("proposed","approved")) AS open_recs')
            ->join('market_assets a', 'a.id = t.asset_id', 'left')
            ->join('host_claims hc', 'hc.market_asset_id = a.id', 'left')
            ->join('user_templates ut', 'ut.id = t.site_id', 'left')
            ->orderBy('t.id')
            ->get()->getResultArray();
    }
}
