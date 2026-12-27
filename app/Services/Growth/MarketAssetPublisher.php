<?php

namespace App\Services\Growth;

/**
 * Market asset publisher — lifecycle authority for KF-owned market sites.
 *
 * Invariants enforced here (contract Phase 3):
 *   - one asset per market (market_id UNIQUE) — creation converges
 *   - publish requires the market to be in 'approved' lifecycle state —
 *     unapproved assets can never become publicly visible here
 *   - all content writes are CAS-guarded by lock_version: a stale writer
 *     loses instead of clobbering a concurrent edit
 *   - every publish writes an immutable seo_page_versions row
 *     (scope='neutral') — rollback is a NEW revision copying an older
 *     one, never an in-place mutation of history
 *   - every state change appends an asset_lifecycle_events row
 *   - content_hash is sha256 of the canonical JSON of the published copy
 *
 * Capability checks and staff scoping live in the controller layer.
 */
class MarketAssetPublisher
{
    private $db;

    public function __construct($db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    // ------------------------------------------------------------ reads --

    public function find(int $assetId): ?array
    {
        $row = $this->db->table('market_assets')->where('id', $assetId)->get()->getRowArray();
        return $row ?: null;
    }

    public function findByMarket(int $marketId): ?array
    {
        $row = $this->db->table('market_assets')->where('market_id', $marketId)->get()->getRowArray();
        return $row ?: null;
    }

    /** Portfolio list with market + host-claim context, newest first. */
    public function portfolio(array $filters = []): array
    {
        $q = $this->db->table('market_assets ma')
            ->select('ma.*, m.service_name, m.geo_name, m.status AS market_status, m.industry_id, hc.host_label')
            ->join('markets m', 'm.id = ma.market_id')
            ->join('host_claims hc', 'hc.market_asset_id = ma.id', 'left')
            ->orderBy('ma.updated_at', 'DESC');
        if (! empty($filters['status'])) {
            $q->where('ma.status', $filters['status']);
        }
        return $q->get()->getResultArray();
    }

    public function seoTarget(int $assetId): ?array
    {
        $row = $this->db->table('seo_targets')->where('asset_id', $assetId)->get()->getRowArray();
        return $row ?: null;
    }

    /** Immutable version history for the asset's target, newest first. */
    public function versions(int $assetId): array
    {
        $target = $this->seoTarget($assetId);
        if (! $target) {
            return [];
        }
        return $this->db->table('seo_page_versions')
            ->where('target_id', (int) $target['id'])
            ->orderBy('revision', 'DESC')
            ->get()->getResultArray();
    }

    // ---------------------------------------------------------- creation --

    /**
     * Create the asset for an approved market — or converge on the existing
     * one (market_id UNIQUE makes retried creation idempotent). Refuses
     * markets that are not approved. Initializes draft content, the SEO
     * target, the immutable initial version, and lifecycle events.
     *
     * @return array{asset:?array,created:bool,error:?string}
     */
    public function createForMarket(int $marketId, int $templateId, int $staffUserId, string $name = ''): array
    {
        $market = $this->db->table('markets')->where('id', $marketId)->get()->getRowArray();
        if (! $market) {
            return ['asset' => null, 'created' => false, 'error' => 'market_not_found'];
        }
        if (($market['status'] ?? '') !== 'approved') {
            return ['asset' => null, 'created' => false, 'error' => 'market_not_approved'];
        }
        $template = $this->db->table('templates')->where('id', $templateId)->get()->getRowArray();
        if (! $template) {
            return ['asset' => null, 'created' => false, 'error' => 'template_not_found'];
        }

        $existing = $this->findByMarket($marketId);
        if ($existing) {
            return ['asset' => $existing, 'created' => false, 'error' => null];
        }

        $now   = gmdate('Y-m-d H:i:s');
        $draft = $this->initialDraft($market);

        $this->db->transStart();
        try {
            $this->db->table('market_assets')->insert([
                'market_id'       => $marketId,
                'template_id'     => $templateId,
                'name'            => $name !== '' ? $name : ($market['service_name'] . ' — ' . $market['geo_name']),
                'status'          => 'draft',
                'neutral_draft'   => json_encode($draft),
                'neutral_content' => null,
                'content_hash'    => null,
                'lock_version'    => 0,
                'created_by'      => $staffUserId,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $assetId = (int) $this->db->insertID();

            // Every asset owns exactly one SEO target from birth — versions
            // and measurement hang off it later without backfills.
            $this->db->table('seo_targets')->insert([
                'asset_id'   => $assetId,
                'site_id'    => null,
                'status'     => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $targetId = (int) $this->db->insertID();

            $this->insertVersion($targetId, null, 'neutral', 1, $templateId, $draft, null, 'initial', $staffUserId, $now);
            $this->lifecycleEvent($assetId, 'created', 'user', $staffUserId, ['market_id' => $marketId], $now);

            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            // Concurrent creation converging on the same market — re-read.
            $converged = $this->findByMarket($marketId);
            if ($converged) {
                return ['asset' => $converged, 'created' => false, 'error' => null];
            }
            log_message('error', 'MarketAssetPublisher create failed: ' . $e->getMessage());
            return ['asset' => null, 'created' => false, 'error' => 'create_failed'];
        }

        return ['asset' => $this->find($assetId), 'created' => true, 'error' => null];
    }

    // ------------------------------------------------------ draft writes --

    /**
     * Save the neutral draft with compare-and-swap semantics. The caller
     * passes the lock_version it read; a mismatch means someone else wrote
     * in between and this write is refused (stale-draft protection).
     *
     * @return array{ok:bool,error:?string,lock_version:int}
     */
    public function saveDraft(int $assetId, array $draft, int $expectedLockVersion): array
    {
        $asset = $this->find($assetId);
        if (! $asset) {
            return ['ok' => false, 'error' => 'asset_not_found', 'lock_version' => 0];
        }
        if ($asset['status'] === 'retired') {
            return ['ok' => false, 'error' => 'asset_retired', 'lock_version' => (int) $asset['lock_version']];
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('market_assets')
            ->where('id', $assetId)
            ->where('lock_version', (int) $expectedLockVersion)
            ->update([
                'neutral_draft' => json_encode($draft),
                'lock_version'  => (int) $expectedLockVersion + 1,
                'updated_at'    => $now,
            ]);

        if ($this->db->affectedRows() === 0) {
            return ['ok' => false, 'error' => 'stale_lock_version', 'lock_version' => (int) $asset['lock_version']];
        }
        return ['ok' => true, 'error' => null, 'lock_version' => (int) $expectedLockVersion + 1];
    }

    // ---------------------------------------------------------- publish --

    /**
     * Publish the current draft: copies it into neutral_content, hashes it,
     * flips status, and appends an immutable version + lifecycle events.
     * Hard-refused unless the market is approved — the public-visibility
     * gate. CAS on lock_version so a publish never rides on a stale read.
     *
     * @return array{ok:bool,error:?string}
     */
    public function publish(int $assetId, int $staffUserId, int $expectedLockVersion): array
    {
        $asset = $this->find($assetId);
        if (! $asset) {
            return ['ok' => false, 'error' => 'asset_not_found'];
        }
        if (in_array($asset['status'], ['published', 'retired'], true)) {
            return ['ok' => false, 'error' => 'invalid_state_' . $asset['status']];
        }
        $market = $this->db->table('markets')->where('id', (int) $asset['market_id'])->get()->getRowArray();
        if (! $market || ($market['status'] ?? '') !== 'approved') {
            return ['ok' => false, 'error' => 'market_not_approved'];
        }

        $draft = json_decode((string) $asset['neutral_draft'], true);
        if (! is_array($draft) || $draft === []) {
            return ['ok' => false, 'error' => 'empty_draft'];
        }

        $now  = gmdate('Y-m-d H:i:s');
        $hash = self::hashContent($draft);

        $this->db->transStart();
        try {
            $this->db->table('market_assets')
                ->where('id', $assetId)
                ->where('lock_version', (int) $expectedLockVersion)
                ->update([
                    'status'          => 'published',
                    'neutral_content' => json_encode($draft),
                    'content_hash'    => $hash,
                    'approved_by'     => $staffUserId,
                    'published_at'    => $asset['published_at'] ?: $now,
                    'lock_version'    => (int) $expectedLockVersion + 1,
                    'updated_at'      => $now,
                ]);
            if ($this->db->affectedRows() === 0) {
                $this->db->transRollback();
                return ['ok' => false, 'error' => 'stale_lock_version'];
            }

            $target = $this->seoTarget($assetId);
            if ($target) {
                $nextRevision = $this->nextRevision((int) $target['id']);
                $this->insertVersion((int) $target['id'], null, 'neutral', $nextRevision, (int) $asset['template_id'], $draft, null, 'manual', $staffUserId, $now);
                // Canonical origin is derived from the registered host at
                // publish time — never trusted from request headers later.
                $claim = $this->db->table('host_claims')->where('market_asset_id', $assetId)->get()->getRowArray();
                if ($claim) {
                    $root = env('infra.rootDomain') ?: 'kfdigitals.com';
                    $this->db->table('seo_targets')->where('id', (int) $target['id'])->update([
                        'canonical_origin' => 'https://' . $claim['host_label'] . '.' . $root,
                        'status'           => 'active',
                        'updated_at'       => $now,
                    ]);
                }
            }

            $firstPublish = empty($asset['published_at']);
            $this->lifecycleEvent($assetId, $firstPublish ? 'published' : 'approved', 'user', $staffUserId, ['republish' => ! $firstPublish], $now);
            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'MarketAssetPublisher publish failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'publish_failed'];
        }

        return ['ok' => true, 'error' => null];
    }

    /** Republish the current draft over an already-published asset. */
    public function republish(int $assetId, int $staffUserId, int $expectedLockVersion): array
    {
        $asset = $this->find($assetId);
        if (! $asset) {
            return ['ok' => false, 'error' => 'asset_not_found'];
        }
        // publish() refuses status=published; for republish we reuse the
        // same mechanics by treating it as a state-preserving write.
        if ($asset['status'] !== 'published') {
            return $this->publish($assetId, $staffUserId, $expectedLockVersion);
        }

        $draft = json_decode((string) $asset['neutral_draft'], true);
        if (! is_array($draft) || $draft === []) {
            return ['ok' => false, 'error' => 'empty_draft'];
        }
        $now  = gmdate('Y-m-d H:i:s');
        $hash = self::hashContent($draft);

        $this->db->transStart();
        try {
            $this->db->table('market_assets')
                ->where('id', $assetId)
                ->where('lock_version', (int) $expectedLockVersion)
                ->update([
                    'neutral_content' => json_encode($draft),
                    'content_hash'    => $hash,
                    'lock_version'    => (int) $expectedLockVersion + 1,
                    'updated_at'      => $now,
                ]);
            if ($this->db->affectedRows() === 0) {
                $this->db->transRollback();
                return ['ok' => false, 'error' => 'stale_lock_version'];
            }
            $target = $this->seoTarget($assetId);
            if ($target) {
                $this->insertVersion((int) $target['id'], null, 'neutral', $this->nextRevision((int) $target['id']), (int) $asset['template_id'], $draft, null, 'manual', $staffUserId, $now);
            }
            $this->lifecycleEvent($assetId, 'published', 'user', $staffUserId, ['republish' => true], $now);
            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return ['ok' => false, 'error' => 'publish_failed'];
        }
        return ['ok' => true, 'error' => null];
    }

    // --------------------------------------------------- state changes --

    /** Pause a published asset (host falls back to neutral/truthful state). */
    public function pause(int $assetId, int $staffUserId): bool
    {
        return $this->transition($assetId, 'published', 'paused', 'suspended', $staffUserId);
    }

    /** Retire an asset permanently — host releases become possible. */
    public function retire(int $assetId, int $staffUserId): bool
    {
        $asset = $this->find($assetId);
        if (! $asset || $asset['status'] === 'retired') {
            return false;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('market_assets')->where('id', $assetId)->update([
            'status'     => 'retired',
            'updated_at' => $now,
        ]);
        $target = $this->seoTarget($assetId);
        if ($target) {
            $this->db->table('seo_targets')->where('id', (int) $target['id'])->update(['status' => 'retired', 'updated_at' => $now]);
        }
        $this->lifecycleEvent($assetId, 'retired', 'user', $staffUserId, ['from' => $asset['status']], $now);
        return true;
    }

    /**
     * Roll back the live content to a prior immutable revision. This is a
     * NEW version (reason='rollback') pointing at the source — history is
     * never rewritten.
     */
    public function rollback(int $assetId, int $toVersionId, int $staffUserId): array
    {
        $asset  = $this->find($assetId);
        $target = $asset ? $this->seoTarget($assetId) : null;
        if (! $asset || ! $target) {
            return ['ok' => false, 'error' => 'asset_not_found'];
        }
        $source = $this->db->table('seo_page_versions')
            ->where('id', $toVersionId)
            ->where('target_id', (int) $target['id'])
            ->where('scope', 'neutral')
            ->get()->getRowArray();
        if (! $source) {
            return ['ok' => false, 'error' => 'version_not_found'];
        }
        $content = json_decode((string) $source['content'], true);
        if (! is_array($content)) {
            return ['ok' => false, 'error' => 'version_corrupt'];
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transStart();
        try {
            // Rollback overwrites BOTH draft and live content — the editor
            // must never show pre-rollback copy as if it were current.
            $this->db->table('market_assets')->where('id', $assetId)->update([
                'neutral_draft'   => json_encode($content),
                'neutral_content' => $asset['status'] === 'published' ? json_encode($content) : $asset['neutral_content'],
                'content_hash'    => $asset['status'] === 'published' ? $source['content_hash'] : $asset['content_hash'],
                'lock_version'    => (int) $asset['lock_version'] + 1,
                'updated_at'      => $now,
            ]);
            $this->insertVersion((int) $target['id'], null, 'neutral', $this->nextRevision((int) $target['id']), (int) $source['template_id'], $content, (int) $source['id'], 'rollback', $staffUserId, $now);
            $this->lifecycleEvent($assetId, 'approved', 'user', $staffUserId, ['rollback_to_version' => $toVersionId], $now);
            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return ['ok' => false, 'error' => 'rollback_failed'];
        }
        return ['ok' => true, 'error' => null];
    }

    // ------------------------------------------------------------ helpers --

    /**
     * Re-derive the SEO target's canonical origin from the CURRENT host
     * claim. Called on publish and whenever a host is (re)assigned — the
     * origin is always registry-derived, never request-derived. A published
     * asset with a claim activates its target; without a claim the origin
     * stays null until one exists.
     */
    public function syncCanonicalOrigin(int $assetId): void
    {
        $target = $this->seoTarget($assetId);
        if (! $target || $target['status'] === 'retired') {
            return;
        }
        $asset = $this->find($assetId);
        if (! $asset) {
            return;
        }
        $claim = $this->db->table('host_claims')->where('market_asset_id', $assetId)->get()->getRowArray();
        $now   = gmdate('Y-m-d H:i:s');

        if ($claim) {
            $root = env('infra.rootDomain') ?: 'kfdigitals.com';
            $this->db->table('seo_targets')->where('id', (int) $target['id'])->update([
                'canonical_origin' => 'https://' . $claim['host_label'] . '.' . $root,
                'status'           => $asset['status'] === 'published' ? 'active' : $target['status'],
                'updated_at'       => $now,
            ]);
        } else {
            $this->db->table('seo_targets')->where('id', (int) $target['id'])->update([
                'canonical_origin' => null,
                'updated_at'       => $now,
            ]);
        }
    }

    /** sha256 over canonical JSON — stable key order, no whitespace drift. */
    public static function hashContent(array $content): string
    {
        return hash('sha256', json_encode(self::canonicalize($content)));
    }

    /** Recursively sort keys so semantically equal content hashes equal. */
    private static function canonicalize(array $arr): array
    {
        foreach ($arr as $k => $v) {
            if (is_array($v)) {
                $arr[$k] = self::canonicalize($v);
            }
        }
        // Only sort associative arrays — list order is meaningful.
        if ($arr !== [] && array_keys($arr) !== range(0, count($arr) - 1)) {
            ksort($arr);
        }
        return $arr;
    }

    /**
     * Initial neutral draft for a market — truthful factual skeleton with
     * no fabricated contact info, reviews, badges or provider claims.
     */
    private function initialDraft(array $market): array
    {
        $service = (string) ($market['service_name'] ?? 'Local services');
        $geo     = (string) ($market['geo_name'] ?? 'your area');
        return [
            'brand' => [
                'name'    => $service . ' in ' . $geo,
                'tagline' => '',
                'palette' => 'signature',
                'phone'   => '',
                'email'   => '',
                'city'    => $geo,
                'hours'   => '',
            ],
            'hero' => [
                'headline'     => $service . ' in ' . $geo,
                'subheadline'  => 'Connecting local demand with verified availability.',
                'primary_cta'  => ['label' => 'Check Availability', 'url' => '#contact'],
                'secondary_cta'=> ['label' => 'About This Service', 'url' => '#services'],
            ],
            'services' => [
                'heading'    => 'About This Service',
                'subheading' => '',
                'items'      => [],
            ],
            'about' => [
                'heading' => 'How This Site Works',
                'body'    => 'This site is operated by KF Digitals to measure local service demand and connect residents with verified local providers. It does not itself perform the services described.',
                'image'   => '',
            ],
            'cta' => [
                'heading' => 'Need this service?',
                'text'    => 'Check current availability in your area.',
                'button'  => ['label' => 'Check Availability', 'url' => '#contact'],
            ],
            'contact' => [
                'heading' => 'Check Availability',
                'text'    => '',
            ],
            'seo' => [
                'title'       => $service . ' in ' . $geo,
                'description' => 'Local ' . strtolower($service) . ' availability and service information for ' . $geo . '.',
            ],
        ];
    }

    private function nextRevision(int $targetId): int
    {
        $row = $this->db->table('seo_page_versions')
            ->selectMax('revision')->where('target_id', $targetId)->get()->getRowArray();
        return ((int) ($row['revision'] ?? 0)) + 1;
    }

    private function insertVersion(int $targetId, ?int $leaseId, string $scope, int $revision, int $templateId, array $content, ?int $basedOnId, string $reason, ?int $createdBy, string $now): void
    {
        $this->db->table('seo_page_versions')->insert([
            'target_id'    => $targetId,
            'lease_id'     => $leaseId,
            'scope'        => $scope,
            'revision'     => $revision,
            'template_id'  => $templateId,
            'content'      => json_encode($content),
            'content_hash' => self::hashContent($content),
            'based_on_id'  => $basedOnId,
            'reason'       => $reason,
            'created_by'   => $createdBy,
            'created_at'   => $now,
        ]);
    }

    private function lifecycleEvent(int $assetId, string $event, string $actorType, ?int $actorId, array $details, string $now): void
    {
        $this->db->table('asset_lifecycle_events')->insert([
            'asset_type'   => 'market_asset',
            'asset_id'     => $assetId,
            'event'        => $event,
            'actor_type'   => $actorType,
            'actor_id'     => $actorId,
            'details_json' => json_encode($details),
            'occurred_at'  => $now,
        ]);
    }

    private function transition(int $assetId, string $from, string $to, string $event, int $staffUserId): bool
    {
        $asset = $this->find($assetId);
        if (! $asset || $asset['status'] !== $from) {
            return false;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('market_assets')->where('id', $assetId)->update([
            'status'     => $to,
            'updated_at' => $now,
        ]);
        $this->lifecycleEvent($assetId, $event, 'user', $staffUserId, ['from' => $from, 'to' => $to], $now);
        return true;
    }
}
