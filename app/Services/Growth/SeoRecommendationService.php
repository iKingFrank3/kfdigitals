<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * SEO/CRO recommendation pipeline (Phase 8 + R3).
 *
 * Flow: proposed → approved → published → (reverted | failed | stale).
 * 'prohibited' proposals are recorded as immediately rejected — an audit
 * trail of refused attempts — and can never be approved or applied.
 *
 * Patch format: {"set": {"dot.path": value}} over the target's content
 * JSON. Whitelisted paths only:
 *   low risk    — seo.title, seo.description, image_alt (map key→alt)
 *   review risk — hero.headline, hero.subheadline, about.heading,
 *                 about.body, services.heading, services.subheading,
 *                 cta.heading, cta.text, contact.text
 * Anything else (brand.*, *.url, contact data, new sections) is
 * prohibited: it could inject links/contact info or impersonate the
 * operator. Values are also scanned for embedded URLs/emails/phones.
 *
 * Apply is CAS: the proposal's base_revision must still be the target's
 * latest revision AND the live published content must still hash to the
 * base. A stale base flips the proposal to 'stale', never a blind write.
 * Rollback writes a NEW immutable revision restoring the base content —
 * history is append-only.
 *
 * Autopublish: only risk='low' patches, only on targets with
 * automation_enabled AND a recorded automation_accepted_* opt-in.
 */
class SeoRecommendationService
{
    /** Patch paths the apply step is allowed to touch. */
    private const LOW_RISK_PATHS   = ['seo.title', 'seo.description', 'image_alt'];
    private const REVIEW_RISK_PATHS = [
        'hero.headline', 'hero.subheadline',
        'about.heading', 'about.body',
        'services.heading', 'services.subheading',
        'cta.heading', 'cta.text', 'contact.text',
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    private function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    public function find(int $recId): ?array
    {
        $row = $this->db->table('seo_recommendations')->where('id', $recId)->get()->getRowArray();
        return $row ?: null;
    }

    private function latestRevision(int $targetId, string $scope): ?array
    {
        $row = $this->db->table('seo_page_versions')
            ->where('target_id', $targetId)->where('scope', $scope)
            ->orderBy('revision', 'DESC')->limit(1)->get()->getRowArray();
        return $row ?: null;
    }

    private function scopeFor(array $target): string
    {
        return (! empty($target['site_id']) || ! empty($target['external_url'])) ? 'customer' : 'neutral';
    }

    /** Classify a patch: 'low', 'review', or 'prohibited'. */
    public static function classifyRisk(array $patch): string
    {
        $set = $patch['set'] ?? null;
        if (! is_array($set) || $set === []) {
            return 'prohibited';
        }
        $allowed = array_merge(self::LOW_RISK_PATHS, self::REVIEW_RISK_PATHS);
        $risk = 'low';
        foreach ($set as $path => $value) {
            if ($path === 'image_alt') {
                if (! is_array($value)) {
                    return 'prohibited';
                }
                foreach ($value as $alt) {
                    if (self::valueProhibited($alt)) {
                        return 'prohibited';
                    }
                }
                continue;
            }
            if (! in_array($path, $allowed, true)) {
                return 'prohibited';
            }
            if (! is_string($value) || self::valueProhibited($value)) {
                return 'prohibited';
            }
            if (! in_array($path, self::LOW_RISK_PATHS, true)) {
                $risk = 'review';
            }
        }
        return $risk;
    }

    /** Values carrying links, emails, phones, or markup are never allowed. */
    private static function valueProhibited(string $v): bool
    {
        return preg_match('#https?://|www\.#i', $v) === 1
            || preg_match('/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/i', $v) === 1
            || preg_match('/(\+?1[\s.-]?)?\(?\d{3}\)?[\s.-]\d{3}[\s.-]\d{4}/', $v) === 1
            || preg_match('/<[^>]+>/', $v) === 1;
    }

    /**
     * Propose a change. Requires: active target, an existing base
     * revision, ≥1 keyword_target_refs row belonging to this target
     * (recommendations must derive from research keywords, not invented
     * terms), and ≥1 evidence ref.
     *
     * @return array{ok:bool,error:?string,id:?int,risk:?string}
     */
    public function propose(int $targetId, array $patch, string $rationale, array $evidenceRefs, array $keywordTargetRefs, string $kind = 'seo', ?int $auditId = null, ?int $proposedBy = null): array
    {
        $target = $this->db->table('seo_targets')->where('id', $targetId)->get()->getRowArray();
        if (! $target || $target['status'] !== 'active') {
            return ['ok' => false, 'error' => 'target_not_active', 'id' => null, 'risk' => null];
        }
        if (! in_array($kind, ['seo', 'cro'], true)) {
            $kind = 'seo';
        }
        $scope = $this->scopeFor($target);
        $base  = $this->latestRevision($targetId, $scope);
        if (! $base) {
            return ['ok' => false, 'error' => 'no_base_revision', 'id' => null, 'risk' => null];
        }
        if (trim($rationale) === '' || $evidenceRefs === [] || $keywordTargetRefs === []) {
            return ['ok' => false, 'error' => 'missing_rationale_or_evidence', 'id' => null, 'risk' => null];
        }
        // Keyword refs must belong to this target — a proposal can't cite
        // another market's keywords as its basis.
        $valid = $this->db->table('seo_keyword_targets')
            ->where('target_id', $targetId)->whereIn('id', array_map('intval', $keywordTargetRefs))
            ->countAllResults();
        if ($valid !== count($keywordTargetRefs)) {
            return ['ok' => false, 'error' => 'keyword_refs_not_on_target', 'id' => null, 'risk' => null];
        }

        $risk   = self::classifyRisk($patch);
        $status = $risk === 'prohibited' ? 'rejected' : 'proposed';
        $this->db->table('seo_recommendations')->insert([
            'target_id'           => $targetId,
            'base_revision_id'    => (int) $base['id'],
            'audit_id'            => $auditId,
            'kind'                => $kind,
            'risk'                => $risk,
            'status'              => $status,
            'patch'               => json_encode($patch),
            'rationale'           => $rationale,
            'evidence_refs'       => json_encode(array_values($evidenceRefs)),
            'keyword_target_refs' => json_encode(array_map('intval', array_values($keywordTargetRefs))),
            'proposed_by'         => $proposedBy,
            'created_at'          => $this->now(),
        ]);
        $id = (int) $this->db->insertID();
        if ($risk === 'prohibited') {
            return ['ok' => false, 'error' => 'prohibited_patch', 'id' => $id, 'risk' => $risk];
        }
        return ['ok' => true, 'error' => null, 'id' => $id, 'risk' => $risk];
    }

    /** Staff approval. */
    public function approve(int $recId, int $staffUserId): array
    {
        $rec = $this->find($recId);
        if (! $rec || $rec['status'] !== 'proposed') {
            return ['ok' => false, 'error' => 'not_proposed'];
        }
        if ($rec['risk'] === 'prohibited') {
            return ['ok' => false, 'error' => 'prohibited_risk'];
        }
        $this->db->table('seo_recommendations')->where('id', $recId)->update([
            'status'      => 'approved',
            'approved_by' => $staffUserId,
            'approved_at' => $this->now(),
        ]);
        return ['ok' => true, 'error' => null];
    }

    /**
     * Customer approval — required before apply() on site targets. The
     * customer must own the site (buyer's own user_templates row).
     */
    public function customerApprove(int $recId, int $userId): array
    {
        $rec = $this->find($recId);
        if (! $rec || ! in_array($rec['status'], ['proposed', 'approved'], true)) {
            return ['ok' => false, 'error' => 'not_proposed'];
        }
        $target = $this->db->table('seo_targets')->where('id', (int) $rec['target_id'])->get()->getRowArray();
        if (empty($target['site_id'])) {
            return ['ok' => false, 'error' => 'not_a_site_target'];
        }
        $site = $this->db->table('user_templates')->where('id', (int) $target['site_id'])->get()->getRowArray();
        if (! $site || (int) $site['user_id'] !== $userId) {
            return ['ok' => false, 'error' => 'not_site_owner'];
        }
        $fields = [
            'customer_approved_by' => $userId,
            'customer_approved_at' => $this->now(),
        ];
        if ($rec['status'] === 'proposed') {
            $fields['status'] = 'approved';
        }
        $this->db->table('seo_recommendations')->where('id', $recId)->update($fields);
        return ['ok' => true, 'error' => null];
    }

    public function reject(int $recId, int $staffUserId): array
    {
        $rec = $this->find($recId);
        if (! $rec || ! in_array($rec['status'], ['proposed', 'approved'], true)) {
            return ['ok' => false, 'error' => 'invalid_state'];
        }
        $this->db->table('seo_recommendations')->where('id', $recId)->update(['status' => 'rejected']);
        return ['ok' => true, 'error' => null];
    }

    /**
     * Apply an approved recommendation: writes a new immutable revision
     * and updates the live published content in one transaction. CAS on
     * the base content hash — if the live surface moved since proposal,
     * the rec goes 'stale' and nothing is written.
     *
     * $viaAutomation: only honored for low-risk patches on targets with a
     * recorded automation opt-in; skips the approval requirement.
     *
     * @return array{ok:bool,error:?string}
     */
    public function apply(int $recId, ?int $actorUserId, bool $viaAutomation = false): array
    {
        $rec = $this->find($recId);
        if (! $rec) {
            return ['ok' => false, 'error' => 'not_found'];
        }
        if ($rec['risk'] === 'prohibited') {
            return ['ok' => false, 'error' => 'prohibited_risk'];
        }

        $target = $this->db->table('seo_targets')->where('id', (int) $rec['target_id'])->get()->getRowArray();
        if (! $target || $target['status'] !== 'active') {
            return ['ok' => false, 'error' => 'target_not_active'];
        }
        // External targets are advisory-only (T2.7) — we hold no publish
        // rights; the recommendation is the deliverable, applied manually.
        if (! empty($target['external_url'])) {
            return ['ok' => false, 'error' => 'external_target'];
        }
        $isSite = ! empty($target['site_id']);

        if ($viaAutomation) {
            $autoOk = (int) $target['automation_enabled'] === 1
                && ! empty($target['automation_accepted_at'])
                && $rec['risk'] === 'low'
                && $rec['status'] === 'proposed';
            if (! $autoOk) {
                return ['ok' => false, 'error' => 'automation_not_permitted'];
            }
        } else {
            if ($rec['status'] !== 'approved' || empty($rec['approved_by'])) {
                return ['ok' => false, 'error' => 'not_approved'];
            }
            // Customer-owned sites need recorded customer permission.
            if ($isSite && empty($rec['customer_approved_by'])) {
                return ['ok' => false, 'error' => 'customer_approval_required'];
            }
        }

        $scope = $this->scopeFor($target);
        $base  = $this->latestRevision((int) $target['id'], $scope);
        if (! $base || (int) $base['id'] !== (int) $rec['base_revision_id']) {
            $this->db->table('seo_recommendations')->where('id', $recId)
                ->where('status', $rec['status'])->update(['status' => 'stale']);
            return ['ok' => false, 'error' => 'stale_base'];
        }

        $patch    = json_decode((string) $rec['patch'], true) ?: [];
        $baseData = json_decode((string) $base['content'], true) ?: [];
        $newData  = $this->applyPatch($baseData, $patch);

        $now = $this->now();
        $this->db->transStart();
        try {
            // CAS the live surface: only write if what's serving still
            // matches the base we patched from.
            if (! $isSite) {
                $asset = $this->db->table('market_assets')->where('id', (int) $target['asset_id'])->get()->getRowArray();
                if (! $asset || $asset['status'] !== 'published') {
                    $this->db->transRollback();
                    return ['ok' => false, 'error' => 'asset_not_published'];
                }
                $this->db->table('market_assets')
                    ->where('id', (int) $asset['id'])
                    ->where('content_hash', (string) $base['content_hash'])
                    ->update([
                        'neutral_content' => json_encode($newData),
                        'content_hash'    => MarketAssetPublisher::hashContent($newData),
                        'updated_at'      => $now,
                    ]);
                if ($this->db->affectedRows() === 0) {
                    $this->db->transRollback();
                    $this->db->table('seo_recommendations')->where('id', $recId)->update(['status' => 'stale']);
                    return ['ok' => false, 'error' => 'stale_live_content'];
                }
            } else {
                $site = $this->db->table('user_templates')->where('id', (int) $target['site_id'])->get()->getRowArray();
                if (! $site) {
                    $this->db->transRollback();
                    return ['ok' => false, 'error' => 'site_not_found'];
                }
                // CAS on exact current content — a customer edit since the
                // base revision must never be silently overwritten.
                $this->db->table('user_templates')
                    ->where('id', (int) $site['id'])
                    ->where('content', (string) $base['content'])
                    ->update(['content' => json_encode($newData), 'updated_at' => $now]);
                if ($this->db->affectedRows() === 0) {
                    $this->db->transRollback();
                    $this->db->table('seo_recommendations')->where('id', $recId)->update(['status' => 'stale']);
                    return ['ok' => false, 'error' => 'stale_live_content'];
                }
            }

            $templateId = (int) $base['template_id'];
            $nextRev    = $this->nextRevision((int) $target['id']);
            $this->db->table('seo_page_versions')->insert([
                'target_id'    => (int) $target['id'],
                'lease_id'     => null,
                'scope'        => $scope,
                'revision'     => $nextRev,
                'template_id'  => $templateId,
                'content'      => json_encode($newData),
                'content_hash' => MarketAssetPublisher::hashContent($newData),
                'based_on_id'  => (int) $base['id'],
                'reason'       => 'seo',
                'created_by'   => $actorUserId,
                'created_at'   => $now,
            ]);
            $revId = (int) $this->db->insertID();

            $this->db->table('seo_recommendations')->where('id', $recId)->update([
                'status'               => 'published',
                'applied_revision_id'  => $revId,
                'applied_at'           => $now,
            ]);
            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'SeoRecommendationService apply failed: ' . $e->getMessage());
            $this->db->table('seo_recommendations')->where('id', $recId)->update(['status' => 'failed']);
            return ['ok' => false, 'error' => 'apply_failed'];
        }

        // Every published change gets a measurement experiment — no
        // unmeasured deploys.
        (new SeoExperimentService($this->db))->createForRecommendation($recId);
        return ['ok' => true, 'error' => null];
    }

    /**
     * Roll back a published recommendation: new immutable revision that
     * restores the base content, CAS on the applied content hash. Never
     * deletes history.
     */
    public function rollback(int $recId, ?int $actorUserId): array
    {
        $rec = $this->find($recId);
        if (! $rec || $rec['status'] !== 'published' || empty($rec['applied_revision_id'])) {
            return ['ok' => false, 'error' => 'not_published'];
        }
        $target = $this->db->table('seo_targets')->where('id', (int) $rec['target_id'])->get()->getRowArray();
        $base   = $this->db->table('seo_page_versions')->where('id', (int) $rec['base_revision_id'])->get()->getRowArray();
        $applied = $this->db->table('seo_page_versions')->where('id', (int) $rec['applied_revision_id'])->get()->getRowArray();
        if (! $target || ! $base || ! $applied) {
            return ['ok' => false, 'error' => 'missing_rows'];
        }
        $isSite = ! empty($target['site_id']);
        $scope  = $this->scopeFor($target);
        $now    = $this->now();

        $this->db->transStart();
        try {
            $restoreData = json_decode((string) $base['content'], true) ?: [];
            if (! $isSite) {
                $this->db->table('market_assets')
                    ->where('id', (int) $target['asset_id'])
                    ->where('content_hash', (string) $applied['content_hash'])
                    ->update([
                        'neutral_content' => json_encode($restoreData),
                        'content_hash'    => (string) $base['content_hash'],
                        'updated_at'      => $now,
                    ]);
            } else {
                $this->db->table('user_templates')
                    ->where('id', (int) $target['site_id'])
                    ->where('content', (string) $applied['content'])
                    ->update(['content' => (string) $base['content'], 'updated_at' => $now]);
            }
            if ($this->db->affectedRows() === 0) {
                // Live surface moved past the applied revision — can't
                // restore cleanly; flag for human attention instead of
                // silently stomping newer content.
                $this->db->transRollback();
                return ['ok' => false, 'error' => 'live_content_moved'];
            }
            $this->db->table('seo_page_versions')->insert([
                'target_id'    => (int) $target['id'],
                'lease_id'     => null,
                'scope'        => $scope,
                'revision'     => $this->nextRevision((int) $target['id']),
                'template_id'  => (int) $applied['template_id'],
                'content'      => (string) $base['content'],
                'content_hash' => (string) $base['content_hash'],
                'based_on_id'  => (int) $applied['id'],
                'reason'       => 'rollback',
                'created_by'   => $actorUserId,
                'created_at'   => $now,
            ]);
            $this->db->table('seo_recommendations')->where('id', $recId)->update(['status' => 'reverted']);
            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'SeoRecommendationService rollback failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'rollback_failed'];
        }
        return ['ok' => true, 'error' => null];
    }

    /**
     * Sweep: proposals whose base revision is no longer the target's
     * latest → 'stale'. Returns count marked.
     */
    public function markStale(int $targetId): int
    {
        $target = $this->db->table('seo_targets')->where('id', $targetId)->get()->getRowArray();
        if (! $target) {
            return 0;
        }
        $latest = $this->latestRevision($targetId, $this->scopeFor($target));
        if (! $latest) {
            return 0;
        }
        $this->db->table('seo_recommendations')
            ->where('target_id', $targetId)
            ->whereIn('status', ['proposed', 'approved'])
            ->where('base_revision_id !=', (int) $latest['id'])
            ->update(['status' => 'stale']);
        return $this->db->affectedRows();
    }

    /**
     * Automation sweep for one target: applies eligible low-risk proposed
     * recs. Returns count applied. Only called when the target has a
     * recorded opt-in — the gate lives in apply().
     */
    public function applyDueAutomation(int $targetId): int
    {
        $target = $this->db->table('seo_targets')->where('id', $targetId)->get()->getRowArray();
        if (! $target || (int) $target['automation_enabled'] !== 1 || empty($target['automation_accepted_at'])) {
            return 0;
        }
        $recs = $this->db->table('seo_recommendations')
            ->where('target_id', $targetId)->where('status', 'proposed')->where('risk', 'low')
            ->orderBy('id')->limit(5)->get()->getResultArray();
        $n = 0;
        foreach ($recs as $r) {
            if ($this->apply((int) $r['id'], (int) $target['automation_accepted_by'], true)['ok']) {
                $n++;
            }
        }
        return $n;
    }

    /** Apply {"set":{path:value}} onto content — whitelist already enforced. */
    private function applyPatch(array $content, array $patch): array
    {
        foreach (($patch['set'] ?? []) as $path => $value) {
            if ($path === 'image_alt') {
                $content['image_alt'] = is_array($value) ? $value : [];
                continue;
            }
            $segments = explode('.', (string) $path);
            $ref = &$content;
            foreach ($segments as $i => $seg) {
                if ($i === count($segments) - 1) {
                    $ref[$seg] = $value;
                } else {
                    if (! isset($ref[$seg]) || ! is_array($ref[$seg])) {
                        $ref[$seg] = [];
                    }
                    $ref = &$ref[$seg];
                }
            }
            unset($ref);
        }
        return $content;
    }

    private function nextRevision(int $targetId): int
    {
        $row = $this->db->table('seo_page_versions')
            ->selectMax('revision')->where('target_id', $targetId)->get()->getRowArray();
        return ((int) ($row['revision'] ?? 0)) + 1;
    }
}
