<?php

namespace App\Services\Growth;

use App\Services\GrowthFlags;
use CodeIgniter\Database\BaseConnection;

/**
 * Baseline + periodic audits (Phase 8).
 *
 * Every check reports pass | fail | unknown with a short detail. A check
 * is 'unknown' when the platform can't verify it — never silently
 * assumed. Audit status: 'complete' when all checks resolved,
 * 'partial' when any are unknown, 'error' when the audit itself failed.
 *
 * Checks are first-party for now: we verify what our own request layer
 * and stored content prove (publish state, redirect suppression, meta
 * presence, canonical config, template resolution). External fetch-based
 * checks arrive with verified seo_connections — until then anything we'd
 * have to fetch is reported 'unknown', honestly.
 */
class SeoAuditService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    /**
     * Run a baseline audit against the target's latest revision.
     *
     * @return array{ok:bool,error:?string,audit_id:?int}
     */
    public function runBaseline(int $targetId, string $source = 'manual'): array
    {
        $target = $this->db->table('seo_targets')->where('id', $targetId)->get()->getRowArray();
        if (! $target) {
            return ['ok' => false, 'error' => 'target_not_found', 'audit_id' => null];
        }

        $revision = $this->db->table('seo_page_versions')
            ->where('target_id', $targetId)->orderBy('revision', 'DESC')
            ->limit(1)->get()->getRowArray();

        try {
            $findings = ! empty($target['asset_id'])
                ? $this->auditAssetTarget($target, $revision)
                : $this->auditSiteTarget($target, $revision);
        } catch (\Throwable $e) {
            log_message('error', 'SeoAuditService runBaseline failed: ' . $e->getMessage());
            $this->db->table('seo_audits')->insert([
                'target_id'   => $targetId,
                'revision_id' => $revision['id'] ?? null,
                'source'      => $source,
                'status'      => 'error',
                'findings'    => json_encode([['check' => 'audit', 'state' => 'fail', 'detail' => 'internal error']]),
                'created_at'  => gmdate('Y-m-d H:i:s'),
            ]);
            return ['ok' => false, 'error' => 'audit_failed', 'audit_id' => (int) $this->db->insertID()];
        }

        $hasUnknown = false;
        $hasFail    = false;
        foreach ($findings as $f) {
            $hasUnknown = $hasUnknown || ($f['state'] === 'unknown');
            $hasFail    = $hasFail || ($f['state'] === 'fail');
        }
        $status = $hasUnknown ? 'partial' : 'complete';
        // A hard failure is still 'complete' (the check ran and found a
        // real problem) — 'partial' means we couldn't tell, which matters
        // more for the dashboard's honesty labels.
        $this->db->table('seo_audits')->insert([
            'target_id'   => $targetId,
            'revision_id' => $revision['id'] ?? null,
            'source'      => $source,
            'status'      => $status,
            'findings'    => json_encode($findings),
            'created_at'  => gmdate('Y-m-d H:i:s'),
        ]);
        return ['ok' => true, 'error' => null, 'audit_id' => (int) $this->db->insertID(), 'status' => $status, 'fail' => $hasFail];
    }

    private function auditAssetTarget(array $target, ?array $revision): array
    {
        $asset = $this->db->table('market_assets')->where('id', (int) $target['asset_id'])->get()->getRowArray();
        $f = [];

        $f[] = $asset
            ? ['check' => 'asset_exists', 'state' => 'pass', 'detail' => 'asset #' . $asset['id']]
            : ['check' => 'asset_exists', 'state' => 'fail', 'detail' => 'target references missing asset'];

        if (! $asset) {
            return $f;
        }

        $published = $asset['status'] === 'published';
        $f[] = [
            'check'  => 'indexable_state',
            'state'  => $published ? 'pass' : 'fail',
            'detail' => $published ? 'asset published' : 'asset status=' . $asset['status'] . ' — request layer serves fallback',
        ];

        // Redirect-mode lease suppresses indexing (302 + noindex header +
        // sitemap 404) — a fail only if we expected indexation.
        $lease = GrowthFlags::enabled('growth.leasing')
            ? (new LeaseService($this->db))->currentForAsset((int) $asset['id']) : null;
        $redirectActive = $lease && $lease['mode'] === 'redirect' && empty($lease['redirect_blocked']);
        $f[] = [
            'check'  => 'redirect_suppression',
            'state'  => $redirectActive ? 'fail' : 'pass',
            'detail' => $redirectActive
                ? 'active redirect-mode lease — sitemap/robots suppress indexation until expiry'
                : 'no active redirect lease',
        ];

        $claim = $this->db->table('host_claims')->where('market_asset_id', (int) $asset['id'])->get()->getRowArray();
        $f[] = [
            'check'  => 'canonical_origin',
            'state'  => ! empty($target['canonical_origin']) ? 'pass' : ($claim ? 'fail' : 'unknown'),
            'detail' => ! empty($target['canonical_origin'])
                ? $target['canonical_origin']
                : ($claim ? 'host claimed but canonical_origin unset' : 'no host claim registered'),
        ];

        if ($revision) {
            $content = json_decode((string) $revision['content'], true) ?: [];
            $title = (string) ($content['seo']['title'] ?? '');
            $desc  = (string) ($content['seo']['description'] ?? '');
            $f[] = [
                'check'  => 'meta_title',
                'state'  => $title !== '' && strlen($title) <= 70 ? 'pass' : 'fail',
                'detail' => $title === '' ? 'missing' : ('len=' . strlen($title)),
            ];
            $f[] = [
                'check'  => 'meta_description',
                'state'  => $desc !== '' && strlen($desc) >= 60 && strlen($desc) <= 170 ? 'pass' : ($desc === '' ? 'fail' : 'pass'),
                'detail' => $desc === '' ? 'missing' : ('len=' . strlen($desc)),
            ];
            $f[] = [
                'check'  => 'cta_present',
                'state'  => ! empty($content['cta']['button']['label'] ?? $content['hero']['primary_cta']['label'] ?? null) ? 'pass' : 'fail',
                'detail' => 'intake call-to-action copy',
            ];
            $hasAbout = trim((string) ($content['about']['body'] ?? '')) !== '';
            $f[] = [
                'check'  => 'operator_disclosure',
                'state'  => $hasAbout ? 'pass' : 'fail',
                'detail' => $hasAbout ? 'about.body present' : 'about.body empty — disclosure risk',
            ];
        } else {
            $f[] = ['check' => 'revision', 'state' => 'unknown', 'detail' => 'no published revision exists yet'];
        }

        // Fetch-dependent checks stay unknown until a verified connection
        // exists — a baseline that claims what it never measured is worse
        // than no baseline at all.
        foreach (['robots_live' => 'live robots.txt fetch', 'sitemap_live' => 'live sitemap.xml fetch',
                  'mobile_render' => 'mobile rendering', 'performance' => 'page performance'] as $key => $label) {
            $f[] = ['check' => $key, 'state' => 'unknown', 'detail' => 'requires ' . $label . ' — no verified external connection'];
        }
        return $f;
    }

    private function auditSiteTarget(array $target, ?array $revision): array
    {
        $site = $this->db->table('user_templates')->where('id', (int) $target['site_id'])->get()->getRowArray();
        $f = [];
        $f[] = $site
            ? ['check' => 'site_exists', 'state' => 'pass', 'detail' => 'user_template #' . $site['id']]
            : ['check' => 'site_exists', 'state' => 'fail', 'detail' => 'target references missing site'];
        if (! $site) {
            return $f;
        }
        $f[] = [
            'check'  => 'site_published',
            'state'  => ($site['status'] ?? '') === 'published' ? 'pass' : 'fail',
            'detail' => 'status=' . ($site['status'] ?? 'none'),
        ];
        $f[] = [
            'check'  => 'canonical_origin',
            'state'  => ! empty($target['canonical_origin']) ? 'pass' : 'unknown',
            'detail' => ! empty($target['canonical_origin']) ? $target['canonical_origin'] : 'no domain on site record',
        ];
        $f[] = [
            'check'  => 'content_present',
            'state'  => trim((string) ($site['content'] ?? '')) !== '' ? 'pass' : 'fail',
            'detail' => trim((string) ($site['content'] ?? '')) !== '' ? 'site content populated' : 'empty site content',
        ];
        // Everything external stays unknown — same honesty rule.
        foreach (['indexable_live' => 'live indexation check', 'mobile_render' => 'mobile rendering',
                  'performance' => 'page performance'] as $key => $label) {
            $f[] = ['check' => $key, 'state' => 'unknown', 'detail' => 'requires ' . $label . ' — no verified external connection'];
        }
        return $f;
    }
}
