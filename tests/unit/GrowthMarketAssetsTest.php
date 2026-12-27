<?php

namespace Tests\Unit;

use App\Controllers\MarketSiteController;
use App\Services\Growth\HostRegistry;
use App\Services\Growth\MarketAssetPublisher;
use App\Services\Growth\MarketRegistry;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * P3 — host registry collision safety + market asset publish lifecycle.
 *
 * Proofs per contract Phase 3:
 *   - publish gate: only approved markets can launch/publish assets
 *   - one asset per market, creation converges
 *   - host claims are single-winner atomic; release refuses live assets
 *   - customer/asset/infra label collision enforcement
 *   - draft CAS: stale writers lose
 *   - immutable versions: publish appends, rollback is a NEW revision
 *   - lifecycle events are append-only audit
 *   - preview tokens are draft-bound and unguessable
 */
class GrowthMarketAssetsTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $marketIds = [];
    private array $assetIds = [];
    private array $claimLabels = [];
    private int $fixtureUserId = 0;
    private string $runKey;

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx    = Database::connect();
        $this->runKey = 'mat-' . bin2hex(random_bytes(4));
        $this->dbx->table('users')->insert([
            'username' => $this->runKey,
            'email'    => $this->runKey . '@fixture.local',
        ]);
        $this->fixtureUserId = (int) $this->dbx->insertID();
    }

    protected function tearDown(): void
    {
        // Claims reference assets — they must go first (FK constraint).
        foreach ($this->claimLabels as $label) {
            $this->dbx->table('host_claims')->where('host_label', $label)->delete();
        }
        foreach ($this->assetIds as $id) {
            $this->dbx->table('host_claims')->where('market_asset_id', $id)->delete();
        }
        // Any claim rows created against fixture users that we missed.
        $this->dbx->table('host_claims')->where('user_id', $this->fixtureUserId)->delete();
        foreach ($this->assetIds as $id) {
            $target = $this->dbx->table('seo_targets')->where('asset_id', $id)->get()->getRowArray();
            if ($target) {
                // based_on_id is a self-FK — rollback rows reference the
                // versions they copied, so unlink before deleting.
                $this->dbx->table('seo_page_versions')->where('target_id', $target['id'])->update(['based_on_id' => null]);
                $this->dbx->table('seo_page_versions')->where('target_id', $target['id'])->delete();
                $this->dbx->table('seo_targets')->where('id', $target['id'])->delete();
            }
            $this->dbx->table('asset_lifecycle_events')
                ->where('asset_type', 'market_asset')->where('asset_id', $id)->delete();
            $this->dbx->table('market_assets')->where('id', $id)->delete();
        }
        foreach ($this->marketIds as $id) {
            $this->dbx->table('market_pipeline_events')->where('market_id', $id)->delete();
            $this->dbx->table('markets')->where('id', $id)->delete();
        }
        if ($this->fixtureUserId > 0) {
            $this->dbx->table('users')->where('id', $this->fixtureUserId)->delete();
        }
        config('Database')->tests = $this->testsCfg;
        $this->flushDbCache();
        parent::tearDown();
    }

    private function flushDbCache(): void
    {
        $prop = new \ReflectionProperty(\Config\Database::class, 'instances');
        $prop->setAccessible(true);
        $prop->setValue(null, []);
    }

    // ------------------------------------------------------- fixtures --

    private function makeMarket(string $status = 'approved'): array
    {
        $registry = new MarketRegistry($this->dbx);
        $service  = 'TestService ' . $this->runKey . ' ' . count($this->marketIds);
        $market   = $registry->register($service, 'city', ['city' => 'Testville', 'state' => 'TX']);
        $this->assertNotNull($market, 'fixture market registration failed');
        $this->marketIds[] = (int) $market['id'];
        if ($status !== 'discovered') {
            $this->dbx->table('markets')->where('id', $market['id'])->update(['status' => $status]);
            $market['status'] = $status;
        }
        return $market;
    }

    private function neutralTemplateId(): int
    {
        $row = $this->dbx->table('templates')->where('slug', 'market-neutral')->get()->getRowArray();
        $this->assertNotNull($row, 'market-neutral template row must exist (migration 2026-12-27)');
        return (int) $row['id'];
    }

    private function publisher(): MarketAssetPublisher
    {
        return new MarketAssetPublisher($this->dbx);
    }

    private function makeAsset(string $marketStatus = 'approved'): array
    {
        $market = $this->makeMarket($marketStatus);
        $result = $this->publisher()->createForMarket(
            (int) $market['id'], $this->neutralTemplateId(), $this->fixtureUserId
        );
        $this->assertNotNull($result['asset'], 'asset creation failed: ' . ($result['error'] ?? '?'));
        $this->assetIds[] = (int) $result['asset']['id'];
        return $result['asset'];
    }

    // ============================================ HostRegistry proofs ==

    public function testLabelNormalizationCanonical(): void
    {
        $this->assertSame('yuma-rv', HostRegistry::normalize('  Yuma-RV '));
        $this->assertSame('yuma', HostRegistry::normalize('yuma.kfdigitals.com'));
        $this->assertNull(HostRegistry::normalize('-leadinghyphen'));
        $this->assertNull(HostRegistry::normalize('trailing-'));
        $this->assertNull(HostRegistry::normalize(''));
        $this->assertNull(HostRegistry::normalize('under_score_ok_for_username_but_not_dns'));
        $this->assertNull(HostRegistry::normalize(str_repeat('a', 64)));
        $this->assertSame(str_repeat('a', 63), HostRegistry::normalize(str_repeat('a', 63)));
    }

    public function testLabelFromHostExtractsFirstLabel(): void
    {
        $this->assertSame('yuma-rv', HostRegistry::labelFromHost('yuma-rv.kfdigitals.com', 'kfdigitals.com'));
        $this->assertSame('yuma-rv', HostRegistry::labelFromHost('yuma-rv.kfdigitals.com:443', 'kfdigitals.com'));
        $this->assertNull(HostRegistry::labelFromHost('kfdigitals.com', 'kfdigitals.com'));
        $this->assertNull(HostRegistry::labelFromHost('a.b.kfdigitals.com', 'kfdigitals.com'));
        $this->assertNull(HostRegistry::labelFromHost('evil.com', 'kfdigitals.com'));
    }

    public function testHardReservedLabelsNeverAvailable(): void
    {
        $registry = new HostRegistry($this->dbx);
        foreach (['www', 'staff', 'api', 'admin', 'staging', 'new'] as $label) {
            $this->assertFalse($registry->isAvailable($label), "$label must never be claimable");
        }
    }

    public function testDbSeededReservedLabelUnavailable(): void
    {
        $registry = new HostRegistry($this->dbx);
        // 'billing' is in the migration-seeded reserved set.
        $this->assertFalse($registry->isAvailable('billing'));
    }

    public function testClaimIsSingleWinner(): void
    {
        $asset = $this->makeAsset();
        // Distinct from the fixture username (runKey) — same-DB parallel
        // fixtures must never share a label.
        $label = 'cw-' . strtolower(preg_replace('/[^a-z0-9]/', '', str_replace('_', '', $this->runKey)));
        $this->claimLabels[] = $label;

        $registry = new HostRegistry($this->dbx);
        $first  = $registry->claimForAsset($label, (int) $asset['id']);
        $this->assertNotNull($first, 'first claim should win');
        $this->assertSame('market_asset', $first['claim_type']);

        // A second claim — even for the SAME asset — must not duplicate.
        $second = $registry->claimForAsset($label, (int) $asset['id']);
        $this->assertNull($second, 'second claim must lose');
        $count = $this->dbx->table('host_claims')->where('host_label', $label)->countAllResults();
        $this->assertSame(1, $count);
    }

    public function testAssetCannotClaimCustomerOwnedLabel(): void
    {
        $asset  = $this->makeAsset();
        // A customer user owns this label — distinct from the fixture runKey
        // username so parallel fixtures never collide.
        $label  = 'cu-' . strtolower(preg_replace('/[^a-z0-9]/', '', str_replace('_', '', $this->runKey)));
        $this->dbx->table('users')->insert(['username' => $label, 'email' => $label . '@fixture.local']);
        $uid = (int) $this->dbx->insertID();
        $this->claimLabels[] = $label;

        $registry = new HostRegistry($this->dbx);
        $customer = $registry->claimForCustomer($label, $uid);
        $this->assertNotNull($customer);

        $stolen = $registry->claimForAsset($label, (int) $asset['id']);
        $this->assertNull($stolen, 'asset must never steal a customer-owned label');

        $this->dbx->table('host_claims')->where('host_label', $label)->delete();
        $this->dbx->table('users')->where('id', $uid)->delete();
    }

    public function testReleaseRefusesLiveAsset(): void
    {
        $asset = $this->makeAsset();
        $label = 'reltest-' . str_replace('_', '-', $this->runKey);
        $this->claimLabels[] = $label;

        $registry   = new HostRegistry($this->dbx);
        $publisher  = $this->publisher();
        $registry->claimForAsset($label, (int) $asset['id']);

        $pub = $publisher->publish((int) $asset['id'], $this->fixtureUserId, 0);
        $this->assertTrue($pub['ok'], 'publish fixture failed: ' . ($pub['error'] ?? '?'));

        $this->assertFalse($registry->releaseAssetClaim($label), 'release must refuse a published asset');

        // Pause first — now release succeeds.
        $publisher->pause((int) $asset['id'], $this->fixtureUserId);
        $this->assertTrue($registry->releaseAssetClaim($label));
        $this->assertNull($registry->resolve($label));
        $this->claimLabels = array_diff($this->claimLabels, [$label]);
    }

    public function testCollisionAuditDetectsDrift(): void
    {
        // Insert an active user whose username has NO claim row.
        $name = 'auditdrift' . strtolower(bin2hex(random_bytes(3)));
        $this->dbx->table('users')->insert(['username' => $name, 'email' => $name . '@fixture.local', 'is_active' => 1]);
        $uid = (int) $this->dbx->insertID();

        $report = (new HostRegistry($this->dbx))->collisionAudit();
        $this->assertContains($name, $report['unclaimed_active_usernames']);

        $this->dbx->table('users')->where('id', $uid)->delete();
    }

    // ============================================ Publisher proofs ==

    public function testCreateRefusesUnapprovedMarket(): void
    {
        $market = $this->makeMarket('researching');
        $result = $this->publisher()->createForMarket(
            (int) $market['id'], $this->neutralTemplateId(), $this->fixtureUserId
        );
        $this->assertNull($result['asset']);
        $this->assertSame('market_not_approved', $result['error']);
    }

    public function testCreateConvergesOneAssetPerMarket(): void
    {
        $market = $this->makeMarket('approved');
        $first  = $this->publisher()->createForMarket((int) $market['id'], $this->neutralTemplateId(), $this->fixtureUserId);
        $this->assertTrue($first['created']);
        $this->assetIds[] = (int) $first['asset']['id'];

        $second = $this->publisher()->createForMarket((int) $market['id'], $this->neutralTemplateId(), $this->fixtureUserId);
        $this->assertFalse($second['created'], 'second creation must converge, not duplicate');
        $this->assertSame((int) $first['asset']['id'], (int) $second['asset']['id']);

        $count = $this->dbx->table('market_assets')->where('market_id', $market['id'])->countAllResults();
        $this->assertSame(1, $count);
    }

    public function testCreationInitializesTargetAndInitialVersion(): void
    {
        $asset   = $this->makeAsset();
        $target  = $this->publisher()->seoTarget((int) $asset['id']);
        $this->assertNotNull($target, 'seo target must exist from asset birth');
        $this->assertSame('pending', $target['status']);

        $versions = $this->publisher()->versions((int) $asset['id']);
        $this->assertCount(1, $versions, 'exactly one initial version');
        $this->assertSame(1, (int) $versions[0]['revision']);
        $this->assertSame('initial', $versions[0]['reason']);
        $this->assertSame('neutral', $versions[0]['scope']);
    }

    public function testInitialDraftIsTruthfulAndFabricationFree(): void
    {
        $asset = $this->makeAsset();
        $draft = json_decode((string) $asset['neutral_draft'], true);

        // No fabricated contact identity, no reviews, no provider claims.
        $this->assertSame('', $draft['brand']['phone']);
        $this->assertSame('', $draft['brand']['email']);
        $this->assertArrayNotHasKey('reviews', $draft);
        $this->assertStringContainsString('KF Digitals', $draft['about']['body']);
        $this->assertStringContainsString('does not itself perform', $draft['about']['body']);
    }

    public function testDraftCasStaleWriterLoses(): void
    {
        $asset = $this->makeAsset();
        $id    = (int) $asset['id'];

        $first = $this->publisher()->saveDraft($id, ['brand' => ['name' => 'First']], 0);
        $this->assertTrue($first['ok']);
        $this->assertSame(1, $first['lock_version']);

        // A writer still holding lock_version 0 must now lose.
        $stale = $this->publisher()->saveDraft($id, ['brand' => ['name' => 'Stale']], 0);
        $this->assertFalse($stale['ok']);
        $this->assertSame('stale_lock_version', $stale['error']);

        // The surviving draft is the first writer's.
        $current = $this->publisher()->find($id);
        $draft   = json_decode((string) $current['neutral_draft'], true);
        $this->assertSame('First', $draft['brand']['name']);
    }

    public function testPublishGateRefusesWhenMarketUnapproved(): void
    {
        // Asset created while approved, then market moves out of approved —
        // publish must now refuse. (Regression: approval is checked fresh.)
        $asset = $this->makeAsset('approved');
        $this->dbx->table('markets')->where('id', $asset['market_id'])->update(['status' => 'held']);

        $result = $this->publisher()->publish((int) $asset['id'], $this->fixtureUserId, 0);
        $this->assertFalse($result['ok']);
        $this->assertSame('market_not_approved', $result['error']);
    }

    public function testPublishWritesHashVersionAndLifecycle(): void
    {
        $asset  = $this->makeAsset();
        $id     = (int) $asset['id'];

        // Canonical origin derives from the host claim — claim a label
        // BEFORE publish so the target activates with a real origin.
        $label = 'pub-' . strtolower(preg_replace('/[^a-z0-9]/', '', str_replace('_', '', $this->runKey)));
        $this->claimLabels[] = $label;
        $this->assertNotNull((new HostRegistry($this->dbx))->claimForAsset($label, $id), 'host claim fixture failed');

        $result = $this->publisher()->publish($id, $this->fixtureUserId, 0);
        $this->assertTrue($result['ok'], 'publish failed: ' . ($result['error'] ?? '?'));

        $live = $this->publisher()->find($id);
        $this->assertSame('published', $live['status']);
        $this->assertNotEmpty($live['neutral_content']);
        $this->assertSame(
            MarketAssetPublisher::hashContent(json_decode((string) $live['neutral_content'], true)),
            $live['content_hash'],
            'content_hash must equal canonical sha256 of published copy'
        );

        // Immutable version r2 appended after r1=initial.
        $versions = $this->publisher()->versions($id);
        $this->assertCount(2, $versions);
        $this->assertSame(2, (int) $versions[0]['revision']);

        // Lifecycle audit rows exist.
        $events = $this->dbx->table('asset_lifecycle_events')
            ->where('asset_type', 'market_asset')->where('asset_id', $id)
            ->get()->getResultArray();
        $kinds = array_column($events, 'event');
        $this->assertContains('created', $kinds);
        $this->assertContains('published', $kinds);

        // SEO target activated with registry-derived canonical origin.
        $target = $this->publisher()->seoTarget($id);
        $this->assertSame('active', $target['status']);
        $root = env('infra.rootDomain') ?: 'kfdigitals.com';
        $this->assertSame('https://' . $label . '.' . $root, $target['canonical_origin']);
    }

    public function testRepublishAppendsNewVersion(): void
    {
        $asset = $this->makeAsset();
        $id    = (int) $asset['id'];
        $this->publisher()->publish($id, $this->fixtureUserId, 0);

        $live = $this->publisher()->find($id);
        $this->publisher()->saveDraft($id, ['brand' => ['name' => 'V2 copy']], (int) $live['lock_version']);
        $live = $this->publisher()->find($id);

        $result = $this->publisher()->republish($id, $this->fixtureUserId, (int) $live['lock_version']);
        $this->assertTrue($result['ok']);

        $versions = $this->publisher()->versions($id);
        $this->assertCount(3, $versions);
        $content = json_decode((string) $versions[0]['content'], true);
        $this->assertSame('V2 copy', $content['brand']['name']);
    }

    public function testRollbackCreatesNewRevisionNeverRewrites(): void
    {
        $asset = $this->makeAsset();
        $id    = (int) $asset['id'];
        $this->publisher()->publish($id, $this->fixtureUserId, 0);
        $live = $this->publisher()->find($id);
        $this->publisher()->saveDraft($id, ['brand' => ['name' => 'Mistake']], (int) $live['lock_version']);
        $live = $this->publisher()->find($id);
        $this->publisher()->republish($id, $this->fixtureUserId, (int) $live['lock_version']);

        // Roll back to the initial revision (r1).
        $versions = $this->publisher()->versions($id);
        $initial  = end($versions);
        $countBefore = count($versions);

        $result = $this->publisher()->rollback($id, (int) $initial['id'], $this->fixtureUserId);
        $this->assertTrue($result['ok']);

        $after = $this->publisher()->versions($id);
        $this->assertCount($countBefore + 1, $after, 'rollback must append, never rewrite');
        $this->assertSame('rollback', $after[0]['reason']);
        $this->assertSame((int) $initial['id'], (int) $after[0]['based_on_id']);

        // Draft now matches the rolled-back content, not the mistake.
        $live  = $this->publisher()->find($id);
        $draft = json_decode((string) $live['neutral_draft'], true);
        $this->assertStringNotContainsString('Mistake', (string) json_encode($draft));
        $this->assertSame(
            json_decode((string) $initial['content'], true)['brand']['name'],
            $draft['brand']['name']
        );
    }

    public function testPauseAndRetireTransitions(): void
    {
        $asset = $this->makeAsset();
        $id    = (int) $asset['id'];

        // Pause before publish must fail.
        $this->assertFalse($this->publisher()->pause($id, $this->fixtureUserId));

        $this->publisher()->publish($id, $this->fixtureUserId, 0);
        $this->assertTrue($this->publisher()->pause($id, $this->fixtureUserId));
        $this->assertSame('paused', $this->publisher()->find($id)['status']);

        $this->assertTrue($this->publisher()->retire($id, $this->fixtureUserId));
        $this->assertSame('retired', $this->publisher()->find($id)['status']);

        // Retired assets refuse further writes.
        $save = $this->publisher()->saveDraft($id, ['x' => 1], 99);
        $this->assertFalse($save['ok']);
        $this->assertSame('asset_retired', $save['error']);

        $target = $this->publisher()->seoTarget($id);
        $this->assertSame('retired', $target['status']);
    }

    public function testHashIsCanonicalKeyOrderInsensitive(): void
    {
        $a = ['brand' => ['name' => 'X', 'city' => 'Y'], 'hero' => ['headline' => 'H']];
        $b = ['hero' => ['headline' => 'H'], 'brand' => ['city' => 'Y', 'name' => 'X']];
        $this->assertSame(
            MarketAssetPublisher::hashContent($a),
            MarketAssetPublisher::hashContent($b),
            'semantically equal content must hash equal regardless of key order'
        );
    }

    // ============================================ Preview token proofs ==

    public function testPreviewTokenDeterministicAndDraftBound(): void
    {
        $asset = $this->makeAsset();
        $t1 = MarketSiteController::previewToken($asset);
        $t2 = MarketSiteController::previewToken($asset);
        $this->assertSame($t1, $t2, 'same draft must yield the same token');
        $this->assertSame(64, strlen($t1));

        // Draft change invalidates the token — old preview links die.
        $this->publisher()->saveDraft((int) $asset['id'], ['brand' => ['name' => 'Changed']], 0);
        $updated = $this->publisher()->find((int) $asset['id']);
        $t3 = MarketSiteController::previewToken($updated);
        $this->assertNotSame($t1, $t3, 'draft edit must invalidate prior preview tokens');
    }

    // ============================================ Renderer safety proof ==

    public function testNeutralThemeRendersThroughEngine(): void
    {
        // The asset template must resolve through the SAME manifest engine
        // as customer sites — never a parallel/unsafe renderer.
        $this->assertTrue(\App\Templates\Manifest::exists('market-neutral'));
        $asset   = $this->makeAsset();
        $content = json_decode((string) $asset['neutral_draft'], true);

        $html = (new \App\Services\TemplateRenderer())->render(
            'market-neutral', $content, 'live', '',
            ['base_url' => '', 'features' => ['blog' => false, 'shop' => false, 'booking' => false, 'chat' => false, 'badge' => false]]
        );
        $this->assertStringContainsString('Testville', $html);
        // Neutral assets never render fabricated testimonial markup.
        $this->assertStringNotContainsString('Example:', $html);
    }
}
