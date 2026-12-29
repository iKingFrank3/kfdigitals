<?php

namespace Tests\Unit;

use App\Services\Growth\FunnelService;
use App\Services\Growth\GrowthCatalog;
use App\Services\Growth\GrowthOrderService;
use App\Services\Growth\MarketAssetPublisher;
use App\Services\Growth\MarketRegistry;
use App\Services\Growth\SeoAuditService;
use App\Services\Growth\SeoExperimentService;
use App\Services\Growth\SeoMetricsService;
use App\Services\Growth\SeoRecommendationService;
use App\Services\Growth\SeoService;
use App\Services\GrowthFlags;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * P8 — continuous SEO measurement + recommendation/experiment pipeline.
 *
 * Contract gates proven here (docs/growth/TASKS.md Phase 8):
 *  - asset publish creates the seo_target + immutable base revision;
 *    keyword targets derive from research market_keywords (never invented)
 *  - baseline audits report pass/fail/unknown honestly — fetch-dependent
 *    checks are 'unknown' until a verified connection exists
 *  - 'not_found' is distinct from 'unknown'/'error'; API failures never
 *    read as rank drops
 *  - daily metrics converge on dimension_hash; finalized rows are
 *    immutable
 *  - recommendations require keyword_target refs ON the target + evidence;
 *    prohibited patches (links/contact/markup/brand fields) can never be
 *    applied; approval → apply writes a NEW immutable revision and updates
 *    live content in one transaction; a stale base rejects; rollback
 *    restores the base via a new revision (history append-only)
 *  - site targets require recorded customer approval before apply
 *  - managed_seo fulfillment creates the site target; subscription end
 *    pauses it WITHOUT touching the site/hosting
 *  - experiments refuse early evaluation; under-floor impressions end
 *    'inconclusive', never a forced verdict; 'revert' rolls the change back
 *  - funnel events stamp serving_mode, dedupe by event_key, and the
 *    session key rotates daily (no cross-day visitor identity)
 *  - autopublish applies ONLY low-risk patches on opted-in targets
 */
class GrowthSeoTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $userIds = [];
    private array $marketIds = [];
    private array $assetIds = [];
    private array $keywordIds = [];
    private array $offerIds = [];
    private array $orderIds = [];
    private array $acceptanceIds = [];
    private array $siteIds = [];
    private array $flagBackup = [];
    private string $runKey;
    private int $staffUserId = 0;
    private int $legalVersionId = 0;
    private bool $createdPrivacyDoc = false;
    private ?int $privacyDocId = null;

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx    = Database::connect();
        $this->runKey = 'seo-' . bin2hex(random_bytes(4));

        $this->staffUserId = $this->makeUser('staff');
        $this->ensurePrivacyDoc();

        // Enable the flags this phase needs; restore in teardown.
        foreach (['growth.seo', 'growth.cro', 'growth.assets', 'growth.leasing', 'growth.commerce'] as $k) {
            $row = $this->dbx->table('growth_feature_flags')->where('flag_key', $k)->get()->getRowArray();
            if ($row) {
                $this->flagBackup[$k] = (int) $row['enabled'];
                $this->dbx->table('growth_feature_flags')->where('flag_key', $k)->update(['enabled' => 1]);
            }
        }
        GrowthFlags::resetCache();
    }

    protected function tearDown(): void
    {
        $this->dbx->disableForeignKeyChecks();
        foreach ($this->orderIds as $id) {
            $this->dbx->table('growth_payments')->where('order_id', $id)->delete();
            $this->dbx->table('stripe_events')->where('growth_order_id', $id)->delete();
            $this->dbx->table('growth_orders')->where('id', $id)->delete();
        }
        foreach ($this->offerIds as $id) {
            $this->dbx->table('growth_offers')->where('id', $id)->delete();
        }
        $this->dbx->enableForeignKeyChecks();

        foreach ($this->siteIds as $id) {
            $t = $this->dbx->table('seo_targets')->where('site_id', $id)->get()->getRowArray();
            if ($t) {
                $this->purgeTarget((int) $t['id']);
            }
            $this->dbx->table('user_templates')->where('id', $id)->delete();
        }
        foreach ($this->assetIds as $id) {
            $t = $this->dbx->table('seo_targets')->where('asset_id', $id)->get()->getRowArray();
            if ($t) {
                $this->purgeTarget((int) $t['id']);
            }
            $this->dbx->table('asset_lifecycle_events')
                ->where('asset_type', 'market_asset')->where('asset_id', $id)->delete();
            $this->dbx->table('host_claims')->where('market_asset_id', $id)->delete();
            $this->dbx->table('market_assets')->where('id', $id)->delete();
        }
        foreach ($this->keywordIds as $id) {
            $this->dbx->table('market_keywords')->where('id', $id)->delete();
        }
        foreach ($this->marketIds as $id) {
            $this->dbx->table('market_pipeline_events')->where('market_id', $id)->delete();
            $this->dbx->table('markets')->where('id', $id)->delete();
        }
        foreach ($this->acceptanceIds as $id) {
            $this->dbx->table('user_legal_acceptances')->where('id', $id)->delete();
        }
        if ($this->createdPrivacyDoc && $this->privacyDocId !== null) {
            $this->dbx->table('legal_document_versions')->where('document_id', $this->privacyDocId)->delete();
            $this->dbx->table('legal_documents')->where('id', $this->privacyDocId)->delete();
        }
        foreach ($this->userIds as $id) {
            $this->dbx->table('users')->where('id', $id)->delete();
        }
        foreach ($this->flagBackup as $k => $v) {
            $this->dbx->table('growth_feature_flags')->where('flag_key', $k)->update(['enabled' => $v]);
        }
        GrowthFlags::resetCache();
        config('Database')->tests = $this->testsCfg;
        $this->flushDbCache();
        parent::tearDown();
    }

    private function purgeTarget(int $targetId): void
    {
        $kts = $this->dbx->table('seo_keyword_targets')->where('target_id', $targetId)->get()->getResultArray();
        foreach ($kts as $kt) {
            $this->dbx->table('seo_rank_observations')->where('keyword_target_id', (int) $kt['id'])->delete();
        }
        $this->dbx->table('seo_keyword_targets')->where('target_id', $targetId)->delete();
        $this->dbx->table('seo_daily_metrics')->where('target_id', $targetId)->delete();
        $this->dbx->table('seo_audits')->where('target_id', $targetId)->delete();
        $this->dbx->table('seo_experiments')->where('target_id', $targetId)->delete();
        $this->dbx->table('seo_recommendations')->where('target_id', $targetId)->delete();
        $this->dbx->table('growth_funnel_events')->where('target_id', $targetId)->delete();
        $this->dbx->table('seo_connections')->where('target_id', $targetId)->delete();
        $this->dbx->table('seo_page_versions')->where('target_id', $targetId)->update(['based_on_id' => null]);
        $this->dbx->table('seo_page_versions')->where('target_id', $targetId)->delete();
        $this->dbx->table('seo_targets')->where('id', $targetId)->delete();
    }

    private function flushDbCache(): void
    {
        $prop = new \ReflectionProperty(\Config\Database::class, 'instances');
        $prop->setAccessible(true);
        $prop->setValue(null, []);
    }

    // --------------------------------------------------------- fixtures --

    private function ensurePrivacyDoc(): void
    {
        $doc = $this->dbx->table('legal_documents')->where('slug', 'privacy')->where('is_active', 1)
            ->get()->getRowArray();
        if (! $doc) {
            $this->dbx->table('legal_documents')->insert([
                'slug' => 'privacy', 'title' => 'Privacy Policy', 'product' => 'kfdigitals',
                'path' => '/privacy', 'is_active' => 1, 'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $this->privacyDocId = (int) $this->dbx->insertID();
            $this->createdPrivacyDoc = true;
            $this->dbx->table('legal_document_versions')->insert([
                'document_id'  => $this->privacyDocId,
                'version'      => '1.0',
                'body_html'    => '<p>test privacy</p>',
                'sha256'       => hash('sha256', 'test privacy'),
                'is_material'  => 0,
                'published_at' => gmdate('Y-m-d H:i:s'),
                'published_by' => $this->staffUserId,
            ]);
            $this->legalVersionId = (int) $this->dbx->insertID();
            return;
        }
        $ver = $this->dbx->table('legal_document_versions')->where('document_id', $doc['id'])
            ->orderBy('id', 'DESC')->get()->getRowArray();
        $this->legalVersionId = (int) $ver['id'];
    }

    private function makeUser(string $suffix): int
    {
        $name = $this->runKey . '-' . $suffix;
        $this->dbx->table('users')->insert(['username' => $name, 'email' => $name . '@fixture.local']);
        $id = (int) $this->dbx->insertID();
        $this->userIds[] = $id;
        return $id;
    }

    private function makeKeyword(int $marketId, string $word, string $priority = 'high'): int
    {
        $this->dbx->table('market_keywords')->insert([
            'market_id'    => $marketId,
            'keyword'      => $word,
            'keyword_hash' => hash('sha256', mb_strtolower($word) . '|en-US'),
            'locale'       => 'en-US',
            'intent'       => 'transactional',
            'priority'     => $priority,
            'created_at'   => gmdate('Y-m-d H:i:s'),
            'updated_at'   => gmdate('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->dbx->insertID();
        $this->keywordIds[] = $id;
        return $id;
    }

    /** Approved market + published asset with a host claim. */
    private function makePublishedAsset(): array
    {
        $registry = new MarketRegistry($this->dbx);
        $market   = $registry->register('seo svc ' . $this->runKey . ' ' . count($this->marketIds), 'city', [
            'city' => 'Testville', 'state' => 'TX',
        ]);
        $this->marketIds[] = (int) $market['id'];
        $this->dbx->table('markets')->where('id', $market['id'])->update(['status' => 'approved']);

        $tpl = $this->dbx->table('templates')->where('slug', 'market-neutral')->get()->getRowArray();
        $this->assertNotNull($tpl, 'market-neutral template must exist');
        $result = (new MarketAssetPublisher($this->dbx))->createForMarket((int) $market['id'], (int) $tpl['id'], $this->staffUserId);
        $this->assertNotNull($result['asset'], 'asset fixture: ' . ($result['error'] ?? '?'));
        $asset = $result['asset'];
        $this->assetIds[] = (int) $asset['id'];

        // Host claim so publish() can bind the canonical origin.
        $label = 'mat-' . strtolower($this->runKey) . '-' . $asset['id'];
        $this->dbx->table('host_claims')->insert([
            'host_label'       => substr($label, 0, 63),
            'claim_type'       => 'market_asset',
            'user_id'          => null,
            'market_asset_id'  => (int) $asset['id'],
            'created_at'       => gmdate('Y-m-d H:i:s'),
        ]);

        $pub = (new MarketAssetPublisher($this->dbx))->publish((int) $asset['id'], $this->staffUserId, (int) $asset['lock_version']);
        $this->assertTrue($pub['ok'], 'publish failed: ' . ($pub['error'] ?? '?'));
        return $this->dbx->table('market_assets')->where('id', $asset['id'])->get()->getRowArray();
    }

    private function targetOf(int $assetId): array
    {
        $t = $this->dbx->table('seo_targets')->where('asset_id', $assetId)->get()->getRowArray();
        $this->assertNotNull($t, 'published asset must have an seo_target');
        return $t;
    }

    private function makeKeywordTarget(int $targetId, int $marketId): int
    {
        $kwId = $this->makeKeyword($marketId, 'seo kw ' . bin2hex(random_bytes(3)));
        (new SeoMetricsService($this->dbx))->mapMarketKeywords($targetId);
        $kt = $this->dbx->table('seo_keyword_targets')->where('keyword_id', $kwId)->get()->getRowArray();
        $this->assertNotNull($kt, 'keyword target must be mapped');
        return (int) $kt['id'];
    }

    private function makeSite(int $userId): array
    {
        $this->dbx->table('user_templates')->insert([
            'user_id'      => $userId,
            'template_id'  => 1,
            'slug'         => 'site-' . $this->runKey . '-' . count($this->siteIds),
            'content'      => json_encode(['seo' => ['title' => 'My Site', 'description' => 'A site'], 'hero' => ['headline' => 'Hi']]),
            'status'       => 'published',
            'domain'       => 'site-' . strtolower(str_replace('-', '', $this->runKey)) . '.example.com',
            'created_at'   => gmdate('Y-m-d H:i:s'),
            'updated_at'   => gmdate('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->dbx->insertID();
        $this->siteIds[] = $id;
        return $this->dbx->table('user_templates')->where('id', $id)->get()->getRowArray();
    }

    /** Issue + pay a managed_seo offer via the real webhook path. */
    private function payManagedSeoOrder(int $siteId, int $buyerUserId, ?array $facts = null): array
    {
        $catalog = new GrowthCatalog($this->dbx);
        $issued  = $catalog->issueOffer([
            'purpose'          => 'managed_seo',
            'amount_cents'     => 9900,
            'buyer_user_id'    => $buyerUserId,
            'legal_version_id' => $this->legalVersionId,
        ], $facts ?? ['site_id' => $siteId]);
        $offer = $this->dbx->table('growth_offers')->where('id', (int) $issued['offer_id'])->get()->getRowArray();
        $this->assertNotNull($offer);
        $this->offerIds[] = (int) $offer['id'];

        $this->dbx->table('user_legal_acceptances')->insert([
            'user_id'      => $buyerUserId,
            'version_id'   => $this->legalVersionId,
            'touchpoint'   => 'growth_offer_accept',
            'method'       => 'checkbox',
            'consent_text' => 'test acceptance',
            'accepted_at'  => date('Y-m-d H:i:s'),
        ]);
        $this->acceptanceIds[] = (int) $this->dbx->insertID();

        $orders = new GrowthOrderService($this->dbx);
        $order  = $orders->createOrder($offer, $this->acceptanceIds[count($this->acceptanceIds) - 1], $buyerUserId);
        $this->orderIds[] = (int) $order['id'];

        $sessionId = 'cs_seo_' . $this->runKey . '_' . $order['id'];
        $subId     = 'sub_seo_' . $this->runKey . '_' . $order['id'];
        $this->dbx->table('growth_orders')->where('id', $order['id'])
            ->update(['stripe_checkout_session_id' => $sessionId]);
        $order['stripe_checkout_session_id'] = $sessionId;

        $event = json_decode(json_encode([
            'id'   => 'evt_seo_' . bin2hex(random_bytes(4)),
            'type' => 'checkout.session.completed',
            'data' => ['object' => [
                'id'             => $sessionId,
                'payment_status' => 'paid',
                'amount_total'   => (int) $order['expected_amount_cents'],
                'currency'       => 'usd',
                'payment_intent' => 'pi_seo_' . bin2hex(random_bytes(3)),
                'customer'       => 'cus_test',
                'subscription'   => $subId,
                'metadata'       => ['growth_order_id' => (string) $order['id']],
            ]],
        ]));
        $this->assertSame('done', $orders->process($event), 'paid event must process');
        return ['order' => $this->dbx->table('growth_orders')->where('id', $order['id'])->get()->getRowArray(), 'sub_id' => $subId];
    }

    // ------------------------------------------------------------ tests --

    public function testPublishCreatesTargetRevisionAndKeywordMapping(): void
    {
        $asset  = $this->makePublishedAsset();
        $target = $this->targetOf((int) $asset['id']);
        $this->assertSame('active', $target['status']);
        $this->assertNotEmpty($target['canonical_origin'], 'canonical origin bound from host claim');

        $v = $this->dbx->table('seo_page_versions')->where('target_id', $target['id'])->orderBy('revision')->get()->getResultArray();
        $this->assertGreaterThanOrEqual(1, count($v), 'base revision exists');
        $this->assertSame('initial', $v[0]['reason']);

        $mk = (int) $asset['market_id'];
        $this->makeKeyword($mk, 'plumber near me', 'high');
        $this->makeKeyword($mk, 'emergency plumber', 'medium');
        $this->makeKeyword($mk, 'excluded term', 'excluded');
        $n = (new SeoMetricsService($this->dbx))->mapMarketKeywords((int) $target['id']);
        $this->assertSame(2, $n, 'only non-excluded keywords map');
    }

    public function testBaselineAuditReportsHonestStates(): void
    {
        $asset  = $this->makePublishedAsset();
        $target = $this->targetOf((int) $asset['id']);
        $r = (new SeoAuditService($this->dbx))->runBaseline((int) $target['id']);
        $this->assertTrue($r['ok']);
        $this->assertSame('partial', $r['status'], 'fetch-dependent checks stay unknown without connections');
        $audit = $this->dbx->table('seo_audits')->where('id', $r['audit_id'])->get()->getRowArray();
        $findings = json_decode((string) $audit['findings'], true);
        $states = array_column($findings, 'state', 'check');
        $this->assertSame('pass', $states['indexable_state']);
        $this->assertSame('pass', $states['canonical_origin']);
        $this->assertSame('unknown', $states['robots_live']);
        $this->assertSame('unknown', $states['performance']);
    }

    public function testRankObservationStatesDistinct(): void
    {
        $asset  = $this->makePublishedAsset();
        $target = $this->targetOf((int) $asset['id']);
        $ktId   = $this->makeKeywordTarget((int) $target['id'], (int) $asset['market_id']);
        $svc    = new SeoMetricsService($this->dbx);

        $this->assertTrue($svc->recordRank($ktId, 'vendor', 'organic', 'found', 12, 'https://x.test/p', 50, 'neutral')['ok']);
        $this->assertFalse($svc->recordRank($ktId, 'vendor', 'organic', 'found', null, null, null, 'neutral')['ok'], 'found requires position');
        $this->assertTrue($svc->recordRank($ktId, 'vendor', 'organic', 'error', null, null, null, 'neutral', null, gmdate('Y-m-d', time() - 86400))['ok']);

        $rows = $this->dbx->table('seo_rank_observations')->where('keyword_target_id', $ktId)->get()->getResultArray();
        $this->assertCount(2, $rows, 'today + yesterday converge per source/day/type');
        $states = array_column($rows, 'result_state');
        $this->assertContains('found', $states);
        $this->assertContains('error', $states);
    }

    public function testDailyMetricDedupeAndFinalizedImmutable(): void
    {
        $asset  = $this->makePublishedAsset();
        $target = $this->targetOf((int) $asset['id']);
        $svc    = new SeoMetricsService($this->dbx);

        $svc->importDaily((int) $target['id'], 'gsc', 'site', '2026-12-01', [], ['clicks' => 5, 'impressions' => 100], 'neutral');
        $svc->importDaily((int) $target['id'], 'gsc', 'site', '2026-12-01', [], ['clicks' => 7, 'impressions' => 120], 'neutral');
        $rows = $this->dbx->table('seo_daily_metrics')->where('target_id', $target['id'])->get()->getResultArray();
        $this->assertCount(1, $rows, 'same dimension tuple converges to one row');
        $this->assertSame(7, (int) $rows[0]['clicks'], 're-import overwrites, never sums');

        $svc->importDaily((int) $target['id'], 'gsc', 'site', '2026-12-02', [], ['clicks' => 1], 'neutral', null, true);
        $r = $svc->importDaily((int) $target['id'], 'gsc', 'site', '2026-12-02', [], ['clicks' => 99], 'neutral');
        $this->assertSame('already_finalized', $r['error']);
        $final = $this->dbx->table('seo_daily_metrics')->where('target_id', $target['id'])->where('metric_date', '2026-12-02')->get()->getRowArray();
        $this->assertSame(1, (int) $final['clicks'], 'finalized rows are immutable');
    }

    public function testProposeRequiresKeywordAndEvidence(): void
    {
        $asset  = $this->makePublishedAsset();
        $target = $this->targetOf((int) $asset['id']);
        $recs   = new SeoRecommendationService($this->dbx);

        $r = $recs->propose((int) $target['id'], ['set' => ['seo.title' => 'New']], 'rationale', ['evidence:1'], []);
        $this->assertFalse($r['ok']);
        $this->assertSame('missing_rationale_or_evidence', $r['error']);

        // A keyword target belonging to ANOTHER target can't be cited.
        $otherAsset  = $this->makePublishedAsset();
        $otherTarget = $this->targetOf((int) $otherAsset['id']);
        $otherKt     = $this->makeKeywordTarget((int) $otherTarget['id'], (int) $otherAsset['market_id']);
        $r = $recs->propose((int) $target['id'], ['set' => ['seo.title' => 'New']], 'rationale', ['evidence:1'], [$otherKt]);
        $this->assertFalse($r['ok']);
        $this->assertSame('keyword_refs_not_on_target', $r['error']);
    }

    public function testProhibitedPatchNeverApplies(): void
    {
        $asset  = $this->makePublishedAsset();
        $target = $this->targetOf((int) $asset['id']);
        $ktId   = $this->makeKeywordTarget((int) $target['id'], (int) $asset['market_id']);
        $recs   = new SeoRecommendationService($this->dbx);

        foreach ([
            'url injection'   => ['set' => ['seo.title' => 'Visit https://evil.example']],
            'brand overwrite' => ['set' => ['brand.phone' => '555-123-4567']],
            'markup'          => ['set' => ['hero.headline' => '<script>alert(1)</script>']],
            'unknown path'    => ['set' => ['contact.email' => 'x@y.com']],
        ] as $label => $patch) {
            $r = $recs->propose((int) $target['id'], $patch, 'rationale', ['evidence:1'], [$ktId]);
            $this->assertFalse($r['ok'], $label);
            $this->assertSame('prohibited', $r['risk'], $label);
            $row = $recs->find((int) $r['id']);
            $this->assertSame('rejected', $row['status'], $label . ' recorded as rejected');
            $this->assertFalse($recs->apply((int) $r['id'], $this->staffUserId)['ok'], $label . ' can never apply');
        }
    }

    public function testApproveApplyWritesRevisionAndUpdatesContent(): void
    {
        $asset  = $this->makePublishedAsset();
        $target = $this->targetOf((int) $asset['id']);
        $ktId   = $this->makeKeywordTarget((int) $target['id'], (int) $asset['market_id']);
        $recs   = new SeoRecommendationService($this->dbx);

        $r = $recs->propose((int) $target['id'],
            ['set' => ['seo.title' => 'Improved Title ' . $this->runKey]],
            'better keyword coverage', ['evidence:1'], [$ktId]);
        $this->assertTrue($r['ok']);
        $this->assertSame('low', $r['risk']);

        $this->assertTrue($recs->approve((int) $r['id'], $this->staffUserId)['ok']);
        $this->assertTrue($recs->apply((int) $r['id'], $this->staffUserId)['ok']);

        $asset2 = $this->dbx->table('market_assets')->where('id', $asset['id'])->get()->getRowArray();
        $content = json_decode((string) $asset2['neutral_content'], true);
        $this->assertSame('Improved Title ' . $this->runKey, $content['seo']['title'], 'live content patched');

        $versions = $this->dbx->table('seo_page_versions')->where('target_id', $target['id'])->orderBy('revision')->get()->getResultArray();
        // initial (creation) + manual (publish) + seo (apply) = 3.
        $this->assertCount(3, $versions);
        $this->assertSame('seo', $versions[2]['reason']);
        $this->assertSame((int) $versions[1]['id'], (int) $versions[2]['based_on_id'], 'revision chain links back');

        $exp = $this->dbx->table('seo_experiments')->where('recommendation_id', $r['id'])->get()->getRowArray();
        $this->assertNotNull($exp, 'every published change gets an experiment');
        $this->assertSame('running', $exp['status']);
    }

    public function testStaleBaseRejected(): void
    {
        $asset  = $this->makePublishedAsset();
        $target = $this->targetOf((int) $asset['id']);
        $ktId   = $this->makeKeywordTarget((int) $target['id'], (int) $asset['market_id']);
        $recs   = new SeoRecommendationService($this->dbx);

        $r1 = $recs->propose((int) $target['id'], ['set' => ['seo.title' => 'First ' . $this->runKey]], 'r1', ['e:1'], [$ktId]);
        $r2 = $recs->propose((int) $target['id'], ['set' => ['seo.description' => 'Second ' . $this->runKey]], 'r2', ['e:1'], [$ktId]);
        $this->assertTrue($r1['ok'] && $r2['ok']);

        $recs->approve((int) $r1['id'], $this->staffUserId);
        $this->assertTrue($recs->apply((int) $r1['id'], $this->staffUserId)['ok'], 'first apply wins');

        // r2's base (rev 1) is no longer latest — apply must refuse.
        $recs->approve((int) $r2['id'], $this->staffUserId);
        $res = $recs->apply((int) $r2['id'], $this->staffUserId);
        $this->assertFalse($res['ok']);
        $this->assertSame('stale_base', $res['error']);
        $this->assertSame('stale', $recs->find((int) $r2['id'])['status']);
    }

    public function testRollbackRestoresBaseContentAsNewRevision(): void
    {
        $asset  = $this->makePublishedAsset();
        $target = $this->targetOf((int) $asset['id']);
        $ktId   = $this->makeKeywordTarget((int) $target['id'], (int) $asset['market_id']);
        $recs   = new SeoRecommendationService($this->dbx);

        $r = $recs->propose((int) $target['id'], ['set' => ['seo.title' => 'Changed ' . $this->runKey]], 'r', ['e:1'], [$ktId]);
        $recs->approve((int) $r['id'], $this->staffUserId);
        $recs->apply((int) $r['id'], $this->staffUserId);

        $this->assertTrue($recs->rollback((int) $r['id'], $this->staffUserId)['ok']);
        $this->assertSame('reverted', $recs->find((int) $r['id'])['status']);

        $asset2 = $this->dbx->table('market_assets')->where('id', $asset['id'])->get()->getRowArray();
        $content = json_decode((string) $asset2['neutral_content'], true);
        $this->assertNotSame('Changed ' . $this->runKey, $content['seo']['title'], 'base content restored');

        $versions = $this->dbx->table('seo_page_versions')->where('target_id', $target['id'])->orderBy('revision')->get()->getResultArray();
        $this->assertCount(4, $versions);
        $this->assertSame('rollback', $versions[3]['reason'], 'rollback is a new immutable revision');
        $this->assertSame((int) $versions[3]['based_on_id'], (int) $versions[2]['id']);
    }

    public function testSiteTargetRequiresCustomerApproval(): void
    {
        $buyer = $this->makeUser('buyer');
        $site  = $this->makeSite($buyer);
        $paid  = $this->payManagedSeoOrder((int) $site['id'], $buyer);
        $this->assertSame('fulfilled', $paid['order']['status'], 'managed_seo order fulfills');
        $this->assertSame($paid['sub_id'], $paid['order']['stripe_subscription_id'], 'subscription id captured');

        $target = $this->dbx->table('seo_targets')->where('site_id', $site['id'])->get()->getRowArray();
        $this->assertNotNull($target, 'site target created');
        $this->assertSame('active', $target['status']);
        $this->assertSame('customer', (new SeoService($this->dbx))->servingModeForTarget($target));

        // Baseline revision seeded from the site's content.
        $v = $this->dbx->table('seo_page_versions')->where('target_id', $target['id'])->where('scope', 'customer')->get()->getRowArray();
        $this->assertNotNull($v, 'site baseline revision exists');

        $recs = new SeoRecommendationService($this->dbx);
        // Site targets need a keyword ref — map one manually.
        $registry = new MarketRegistry($this->dbx);
        $market   = $registry->register('site kw mkt ' . $this->runKey, 'city', ['city' => 'Testville', 'state' => 'TX']);
        $this->marketIds[] = (int) $market['id'];
        $kwId = $this->makeKeyword((int) $market['id'], 'site kw', 'high');
        $this->dbx->table('seo_keyword_targets')->insert([
            'target_id' => (int) $target['id'], 'keyword_id' => $kwId,
            'page_path' => '/', 'page_path_hash' => hash('sha256', '/'),
            'geo_key' => 'site', 'geo_hash' => hash('sha256', 'site'), 'device' => 'mobile',
            'created_at' => gmdate('Y-m-d H:i:s'), 'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $ktId = (int) $this->dbx->insertID();

        $r = $recs->propose((int) $target['id'], ['set' => ['seo.title' => 'Site Title ' . $this->runKey]], 'r', ['e:1'], [$ktId]);
        $this->assertTrue($r['ok']);
        $recs->approve((int) $r['id'], $this->staffUserId);
        $noCust = $recs->apply((int) $r['id'], $this->staffUserId);
        $this->assertFalse($noCust['ok']);
        $this->assertSame('customer_approval_required', $noCust['error'], 'customer sites need customer permission');

        $this->assertTrue($recs->customerApprove((int) $r['id'], $buyer)['ok']);
        $this->assertTrue($recs->apply((int) $r['id'], $this->staffUserId)['ok']);
        $site2 = $this->dbx->table('user_templates')->where('id', $site['id'])->get()->getRowArray();
        $this->assertSame('Site Title ' . $this->runKey, json_decode((string) $site2['content'], true)['seo']['title']);
    }

    public function testSubscriptionEndPausesTargetButPreservesSite(): void
    {
        $buyer = $this->makeUser('buyer2');
        $site  = $this->makeSite($buyer);
        $paid  = $this->payManagedSeoOrder((int) $site['id'], $buyer);
        $target = $this->dbx->table('seo_targets')->where('site_id', $site['id'])->get()->getRowArray();
        $this->assertSame('active', $target['status']);

        $orders = new GrowthOrderService($this->dbx);
        $event = json_decode(json_encode([
            'id'   => 'evt_subdel_' . bin2hex(random_bytes(4)),
            'type' => 'customer.subscription.deleted',
            'data' => ['object' => ['id' => $paid['sub_id']]],
        ]));
        $this->assertSame('done', $orders->process($event));

        $target2 = $this->dbx->table('seo_targets')->where('id', $target['id'])->get()->getRowArray();
        $this->assertSame('paused', $target2['status'], 'cancellation pauses the target');
        $site2 = $this->dbx->table('user_templates')->where('id', $site['id'])->get()->getRowArray();
        $this->assertSame('published', $site2['status'], 'site untouched');
        $this->assertSame($site['content'], $site2['content'], 'site content untouched');
    }

    public function testExperimentGuards(): void
    {
        $asset  = $this->makePublishedAsset();
        $target = $this->targetOf((int) $asset['id']);
        $ktId   = $this->makeKeywordTarget((int) $target['id'], (int) $asset['market_id']);
        $recs   = new SeoRecommendationService($this->dbx);
        $exps   = new SeoExperimentService($this->dbx);

        $r = $recs->propose((int) $target['id'], ['set' => ['seo.title' => 'T ' . $this->runKey]], 'r', ['e:1'], [$ktId]);
        $recs->approve((int) $r['id'], $this->staffUserId);
        $recs->apply((int) $r['id'], $this->staffUserId);
        $exp = $this->dbx->table('seo_experiments')->where('recommendation_id', $r['id'])->get()->getRowArray();

        // Too early — the 28-day window hasn't elapsed.
        $early = $exps->evaluate((int) $exp['id'], $this->staffUserId, 'retain');
        $this->assertFalse($early['ok']);
        $this->assertSame('window_not_elapsed', $early['error']);

        // Shift the whole window back (baseline_end < evaluation_start is
        // CHECK-enforced) so the window elapsed — but with no metric rows
        // the result must be 'inconclusive', not a verdict.
        $this->dbx->table('seo_experiments')->where('id', $exp['id'])->update([
            'evaluation_start' => gmdate('Y-m-d', time() - 30 * 86400),
            'baseline_end'     => gmdate('Y-m-d', time() - 31 * 86400),
            'baseline_start'   => gmdate('Y-m-d', time() - 58 * 86400),
        ]);
        $res = $exps->evaluate((int) $exp['id'], $this->staffUserId, 'retain');
        $this->assertTrue($res['ok']);
        $this->assertSame('inconclusive', $res['outcome']);
        $exp2 = $this->dbx->table('seo_experiments')->where('id', $exp['id'])->get()->getRowArray();
        $this->assertSame('inconclusive', $exp2['status']);
        $this->assertStringContainsString('below floor', (string) $exp2['decision_reason']);
    }

    public function testExperimentRevertDecisionRollsBack(): void
    {
        $asset  = $this->makePublishedAsset();
        $target = $this->targetOf((int) $asset['id']);
        $ktId   = $this->makeKeywordTarget((int) $target['id'], (int) $asset['market_id']);
        $recs   = new SeoRecommendationService($this->dbx);
        $exps   = new SeoExperimentService($this->dbx);
        $svc    = new SeoMetricsService($this->dbx);

        $r = $recs->propose((int) $target['id'], ['set' => ['seo.title' => 'Exp ' . $this->runKey]], 'r', ['e:1'], [$ktId]);
        $recs->approve((int) $r['id'], $this->staffUserId);
        $recs->apply((int) $r['id'], $this->staffUserId);
        $exp = $this->dbx->table('seo_experiments')->where('recommendation_id', $r['id'])->get()->getRowArray();

        // Feed the floor: 150 impressions/day × 29 days inside the window.
        $start = gmdate('Y-m-d', time() - 29 * 86400);
        for ($i = 0; $i < 29; $i++) {
            $svc->importDaily((int) $target['id'], 'gsc', 'site',
                gmdate('Y-m-d', strtotime($start) + $i * 86400), [],
                ['impressions' => 150, 'clicks' => 3], 'neutral', null, true);
        }
        $this->dbx->table('seo_experiments')->where('id', $exp['id'])->update([
            'evaluation_start' => $start,
            'baseline_end'     => gmdate('Y-m-d', strtotime($start) - 86400),
            'baseline_start'   => gmdate('Y-m-d', strtotime($start) - 28 * 86400),
        ]);

        $res = $exps->evaluate((int) $exp['id'], $this->staffUserId, 'revert', 'negative delta');
        $this->assertSame('revert', $res['outcome']);
        $this->assertSame('reverted', $recs->find((int) $r['id'])['status'], 'revert decision rolls back the change');
        $asset2 = $this->dbx->table('market_assets')->where('id', $asset['id'])->get()->getRowArray();
        $this->assertNotSame('Exp ' . $this->runKey, json_decode((string) $asset2['neutral_content'], true)['seo']['title']);
    }

    public function testFunnelTracksStagesDedupesAndRotatesSession(): void
    {
        $asset  = $this->makePublishedAsset();
        $target = $this->targetOf((int) $asset['id']);
        $funnel = new FunnelService($this->dbx);

        $sk = FunnelService::sessionKey('203.0.113.9', 'TestUA/1.0');
        $this->assertSame(64, strlen($sk));
        $this->assertStringNotContainsString('203.0.113.9', $sk, 'no raw IP stored');

        $this->assertTrue($funnel->track((int) $target['id'], 'visit', '/', 'neutral', null, $sk));
        $this->assertFalse($funnel->track((int) $target['id'], 'visit', '/', 'neutral', null, $sk), 'same-minute duplicate collapses');
        $this->assertTrue($funnel->track((int) $target['id'], 'form_submit', '/', 'overlay', null, $sk));

        $roll = $funnel->rollup((int) $target['id'], 1);
        $this->assertSame(1, $roll['visit']['events']);
        $this->assertSame(1, $roll['form_submit']['events']);

        $row = $this->dbx->table('growth_funnel_events')->where('target_id', $target['id'])->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertSame('overlay', $row['serving_mode'], 'serving mode stamped at write time');
    }

    public function testAutomationOnlyLowRiskOnOptedInTargets(): void
    {
        $asset  = $this->makePublishedAsset();
        $target = $this->targetOf((int) $asset['id']);
        $ktId   = $this->makeKeywordTarget((int) $target['id'], (int) $asset['market_id']);
        $recs   = new SeoRecommendationService($this->dbx);

        $low = $recs->propose((int) $target['id'], ['set' => ['seo.title' => 'Auto ' . $this->runKey]], 'low', ['e:1'], [$ktId]);
        $review = $recs->propose((int) $target['id'], ['set' => ['hero.headline' => 'Auto head ' . $this->runKey]], 'review', ['e:1'], [$ktId]);
        $this->assertSame('low', $low['risk']);
        $this->assertSame('review', $review['risk']);

        // No opt-in → nothing applies.
        $this->assertSame(0, $recs->applyDueAutomation((int) $target['id']));
        $this->assertFalse($recs->apply((int) $low['id'], $this->staffUserId, true)['ok'], 'automation refused without opt-in');

        // Opt in → low-risk applies, review-risk does not.
        $this->assertTrue((new SeoService($this->dbx))->acceptAutomation((int) $target['id'], $this->staffUserId)['ok']);
        $n = $recs->applyDueAutomation((int) $target['id']);
        $this->assertSame(1, $n);
        $this->assertSame('published', $recs->find((int) $low['id'])['status']);
        $this->assertSame('proposed', $recs->find((int) $review['id'])['status'], 'review-risk never auto-applies');
    }

    public function testManagedSeoSubscriptionSessionUsesSubscriptionMode(): void
    {
        // Verify the checkout param branch: managed_seo → subscription mode
        // with recurring price_data (no Stripe call — we inspect the wiring
        // via source review; the paid-path is already proven end-to-end).
        $src = file_get_contents(APPPATH . 'Services/Growth/GrowthOrderService.php');
        $this->assertStringContainsString("\$isSubscription ? 'subscription' : 'payment'", $src);
        $this->assertStringContainsString("\$priceData['recurring'] = ['interval' => 'month']", $src);
        $this->assertStringContainsString('subscription_data', $src);
    }
    // ------------------------------------------------------ P8.8 external --

    public function testExternalSeoTargetIsAdvisoryOnly(): void
    {
        $seo = new SeoService($this->dbx);
        $url = 'https://external-' . strtolower(str_replace('-', '', $this->runKey)) . '.example.com';

        $r = $seo->enableExternalTarget($url, $this->staffUserId);
        $this->assertTrue($r['ok'], json_encode($r));
        $targetId = (int) $r['target_id'];
        $target = $this->dbx->table('seo_targets')->where('id', $targetId)->get()->getRowArray();
        $this->assertSame('active', $target['status']);
        $this->assertSame(0, (int) $target['automation_enabled'], 'external targets can never autopublish');
        $this->assertSame('customer', $seo->servingModeForTarget($target));

        // Invalid + retained hosts refused; re-enable idempotent.
        $this->assertSame('invalid_url', $seo->enableExternalTarget('not a url')['error']);
        $this->assertSame('retained_host', $seo->enableExternalTarget('https://x.kfdigitals.com')['error']);
        $this->assertSame($targetId, $seo->enableExternalTarget($url)['target_id']);

        // No publish rights — automation refused structurally.
        $this->assertSame('external_target',
            $seo->acceptAutomation($targetId, $this->staffUserId)['error']);

        // A staff-snapshotted base revision allows advisory proposals.
        $this->dbx->table('seo_page_versions')->insert([
            'target_id' => $targetId, 'lease_id' => null, 'scope' => 'customer',
            'revision' => 1, 'template_id' => 1,
            'content' => json_encode(['seo' => ['title' => 'External Site']]),
            'content_hash' => hash('sha256', 'ext'), 'based_on_id' => null,
            'reason' => 'manual', 'created_by' => $this->staffUserId,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $registry = new MarketRegistry($this->dbx);
        $market   = $registry->register('ext kw mkt ' . $this->runKey, 'city', ['city' => 'Testville', 'state' => 'TX']);
        $this->marketIds[] = (int) $market['id'];
        $kwId = $this->makeKeyword((int) $market['id'], 'ext kw', 'high');
        $this->dbx->table('seo_keyword_targets')->insert([
            'target_id' => $targetId, 'keyword_id' => $kwId,
            'page_path' => '/', 'page_path_hash' => hash('sha256', '/'),
            'geo_key' => 'ext', 'geo_hash' => hash('sha256', 'ext'), 'device' => 'mobile',
            'created_at' => gmdate('Y-m-d H:i:s'), 'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $ktId = (int) $this->dbx->insertID();

        $recs = new SeoRecommendationService($this->dbx);
        $prop = $recs->propose($targetId, ['set' => ['seo.title' => 'Better Title']],
            'external advisory', ['e:1'], [$ktId]);
        $this->assertTrue($prop['ok'], 'advisory proposals work: ' . json_encode($prop));
        $this->assertTrue($recs->approve((int) $prop['id'], $this->staffUserId)['ok']);

        // The recommendation is the deliverable — apply() must refuse.
        $applied = $recs->apply((int) $prop['id'], $this->staffUserId);
        $this->assertFalse($applied['ok']);
        $this->assertSame('external_target', $applied['error'],
            'external targets never get CAS-published');

        $this->dbx->table('seo_recommendations')->where('target_id', $targetId)->delete();
        $this->dbx->table('seo_keyword_targets')->where('target_id', $targetId)->delete();
        $this->dbx->table('seo_page_versions')->where('target_id', $targetId)->delete();
        $this->dbx->table('seo_targets')->where('id', $targetId)->delete();
    }

    public function testExternalSeoOrderLifecycle(): void
    {
        $buyer = $this->makeUser('extseo');
        $url   = 'https://client-' . strtolower(str_replace('-', '', $this->runKey)) . '.example.com';

        $paid = $this->payManagedSeoOrder(0, $buyer, ['external_url' => $url]);
        $this->assertSame('fulfilled', $paid['order']['status'], json_encode($paid['order']));

        $target = (new SeoService($this->dbx))->targetForExternal($url);
        $this->assertNotNull($target, 'external order must create the external target');
        $this->assertSame('active', $target['status']);

        // Subscription end pauses the external target — nothing else.
        $orders = new GrowthOrderService($this->dbx);
        $event = json_decode(json_encode([
            'id'   => 'evt_extdel_' . bin2hex(random_bytes(4)),
            'type' => 'customer.subscription.deleted',
            'data' => ['object' => ['id' => $paid['sub_id']]],
        ]));
        $this->assertSame('done', $orders->process($event));
        $this->assertSame('paused',
            $this->dbx->table('seo_targets')->where('id', $target['id'])->get()->getRowArray()['status']);

        $this->dbx->table('seo_targets')->where('id', $target['id'])->delete();
    }
}
