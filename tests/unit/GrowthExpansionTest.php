<?php

namespace Tests\Unit;

use App\Services\Growth\ConsumerLeadService;
use App\Services\Growth\ExpansionService;
use App\Services\Growth\MarketAssetPublisher;
use App\Services\Growth\MarketRegistry;
use App\Services\Growth\MilestoneService;
use App\Services\Growth\MonetizationAdvisor;
use App\Services\GrowthFlags;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * P8.5 — monetization recommendations + milestone-gated expansion.
 *
 * Contract gates proven here (docs/growth/TASKS.md T1.6/T1.8):
 *  - Monetization recs are review-only: generation cites evidence,
 *    staff accept/reject, applied_by records a human action — there is
 *    no auto-apply path at all.
 *  - Regeneration supersedes stale proposals; untouched ones expire.
 *  - Expansion suggestions only come from markets with real traction
 *    (providers or demand) and never suggest an already-covered geo.
 *  - Acceptance is MILESTONE-GATED: without a verified 'expansion_ready'
 *    milestone the accept path refuses; with it, acceptance creates only
 *    a 'discovered' research candidate — never approve/publish/spend.
 */
class GrowthExpansionTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $userIds = [];
    private array $marketIds = [];
    private array $assetIds = [];
    private array $leadIds = [];
    private array $providerIds = [];
    private array $suggestionIds = [];
    private array $recIds = [];
    private array $milestoneKeys = [];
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
        $this->runKey = 'ex-' . bin2hex(random_bytes(4));
        $this->staffUserId = $this->makeUser('staff');
        $this->ensurePrivacyDoc();
    }

    protected function tearDown(): void
    {
        $this->dbx->disableForeignKeyChecks();
        foreach ($this->leadIds as $id) {
            $lead = $this->dbx->table('consumer_leads')->where('id', $id)->get()->getRowArray();
            $this->dbx->table('consumer_lead_events')->where('lead_id', $id)->delete();
            $this->dbx->table('consumer_leads')->where('id', $id)->delete();
            if ($lead) {
                $this->dbx->table('consent_events')->where('id', (int) $lead['consent_event_id'])->delete();
            }
        }
        foreach ($this->providerIds as $id) {
            $this->dbx->table('provider_credentials')->where('provider_id', $id)->delete();
            $this->dbx->table('provider_markets')->where('provider_id', $id)->delete();
            $this->dbx->table('provider_profiles')->where('id', $id)->delete();
        }
        $this->dbx->enableForeignKeyChecks();
        foreach ($this->assetIds as $id) {
            $t = $this->dbx->table('seo_targets')->where('asset_id', $id)->get()->getRowArray();
            if ($t) {
                $this->dbx->table('seo_page_versions')->where('target_id', $t['id'])->update(['based_on_id' => null]);
                $this->dbx->table('seo_page_versions')->where('target_id', $t['id'])->delete();
                $this->dbx->table('growth_funnel_events')->where('target_id', $t['id'])->delete();
                $this->dbx->table('seo_targets')->where('id', $t['id'])->delete();
            }
            $this->dbx->table('asset_lifecycle_events')->where('asset_type', 'market_asset')->where('asset_id', $id)->delete();
            $this->dbx->table('host_claims')->where('market_asset_id', $id)->delete();
            $this->dbx->table('market_assets')->where('id', $id)->delete();
        }
        foreach ($this->suggestionIds as $id) {
            $this->dbx->table('market_expansion_suggestions')->where('id', $id)->delete();
        }
        foreach ($this->recIds as $id) {
            $this->dbx->table('monetization_recommendations')->where('id', $id)->delete();
        }
        foreach ($this->marketIds as $id) {
            $this->dbx->table('market_pipeline_events')->where('market_id', $id)->delete();
            $this->dbx->table('markets')->where('id', $id)->delete();
        }
        foreach ($this->milestoneKeys as $k) {
            $this->dbx->table('business_milestones')->where('milestone_key', $k)->delete();
        }
        if ($this->createdPrivacyDoc && $this->privacyDocId !== null) {
            $this->dbx->table('legal_document_versions')->where('document_id', $this->privacyDocId)->delete();
            $this->dbx->table('legal_documents')->where('id', $this->privacyDocId)->delete();
        }
        foreach ($this->userIds as $id) {
            $this->dbx->table('users')->where('id', $id)->delete();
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

    // --------------------------------------------------------- fixtures --

    private function ensurePrivacyDoc(): void
    {
        $doc = $this->dbx->table('legal_documents')->where('slug', 'privacy')->where('is_active', 1)->get()->getRowArray();
        if (! $doc) {
            $this->dbx->table('legal_documents')->insert([
                'slug' => 'privacy', 'title' => 'Privacy Policy', 'product' => 'kfdigitals',
                'path' => '/privacy', 'is_active' => 1, 'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $this->privacyDocId = (int) $this->dbx->insertID();
            $this->createdPrivacyDoc = true;
            $this->dbx->table('legal_document_versions')->insert([
                'document_id' => $this->privacyDocId, 'version' => '1.0',
                'body_html' => '<p>test privacy</p>', 'sha256' => hash('sha256', 'test privacy'),
                'is_material' => 0, 'published_at' => gmdate('Y-m-d H:i:s'), 'published_by' => $this->staffUserId,
            ]);
            $this->legalVersionId = (int) $this->dbx->insertID();
            return;
        }
        $ver = $this->dbx->table('legal_document_versions')->where('document_id', $doc['id'])->orderBy('id', 'DESC')->get()->getRowArray();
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

    private function makeMarket(string $service, string $city, string $status = 'approved'): array
    {
        $market = (new MarketRegistry($this->dbx))->register($service . ' ' . $this->runKey . ' ' . count($this->marketIds), 'city', [
            'city' => $city, 'state' => 'TX',
        ]);
        $this->assertNotNull($market);
        $this->marketIds[] = (int) $market['id'];
        $this->dbx->table('markets')->where('id', $market['id'])->update(['status' => $status]);
        return $market;
    }

    private function makeAsset(array $market, string $status = 'published'): array
    {
        $tpl = $this->dbx->table('templates')->where('slug', 'market-neutral')->get()->getRowArray();
        $result = (new MarketAssetPublisher($this->dbx))->createForMarket((int) $market['id'], (int) $tpl['id'], $this->staffUserId);
        $this->assertNotNull($result['asset'], 'asset fixture: ' . ($result['error'] ?? '?'));
        $this->assetIds[] = (int) $result['asset']['id'];
        if ($status === 'published') {
            $pub = (new MarketAssetPublisher($this->dbx))->publish((int) $result['asset']['id'], $this->staffUserId, (int) $result['asset']['lock_version']);
            $this->assertTrue($pub['ok'], 'publish: ' . ($pub['error'] ?? '?'));
        }
        return $this->dbx->table('market_assets')->where('id', $result['asset']['id'])->get()->getRowArray();
    }

    private function makeLead(array $asset): array
    {
        $result = (new ConsumerLeadService($this->dbx))->intake($asset, '/' . $this->runKey . '-' . count($this->leadIds), [
            'service_key'  => 'housekeeping',
            'city'         => 'Testville',
            'state_code'   => 'TX',
            'postal_code'  => '78040',
            'urgency'      => 'week',
            'name'         => 'Fixture Consumer',
            'email'        => 'c-' . $this->runKey . '-' . count($this->leadIds) . '@example.test',
            'phone'        => '(956) 555-0142',
            'public_scope' => 'Weekly cleaning',
            'consent'      => '1',
        ], ['ip' => '203.0.113.10', 'user_agent' => 'Fixture/1.0'], null);
        $this->assertNull($result['error'], 'intake: ' . ($result['error'] ?? '?'));
        $this->leadIds[] = (int) $result['lead']['id'];
        return $result['lead'];
    }

    private function makeMilestone(string $key, string $metric, int $threshold = 1): void
    {
        (new MilestoneService($this->dbx))->upsert($key, ['metric' => $metric, 'threshold' => $threshold, 'label' => $key]);
        $this->milestoneKeys[] = $key;
    }

    // ------------------------------------------------------------ tests --

    public function testMilestoneEvaluateAndVerifyGate(): void
    {
        $ms = new MilestoneService($this->dbx);
        $this->makeMilestone('test_gate_' . $this->runKey, 'first_published_asset', 1);
        $key = 'test_gate_' . $this->runKey;

        $this->assertFalse($ms->isGateOpen($key), 'gate closed before evaluation');

        $market = $this->makeMarket('gate svc', 'Gateville');
        $this->makeAsset($market); // publishes an asset → metric met
        $r = $ms->evaluate($key);
        $this->assertTrue($r['met'] ?? false, 'metric observes the published asset');
        $this->assertFalse($ms->isGateOpen($key), 'achievement alone does not open the gate');

        $ms->verify($key, $this->staffUserId, 'checked');
        $this->assertTrue($ms->isGateOpen($key), 'verified achievement opens the gate');
    }

    public function testMonetizationRecsAreReviewOnly(): void
    {
        $market = $this->makeMarket('mon svc', 'Moneyville');
        $asset  = $this->makeAsset($market);

        // Five leads — enough sample for the advisor's lead_price rule.
        for ($i = 0; $i < 5; $i++) {
            $this->makeLead($asset);
        }
        // Mark three 'qualified' unsold + one eligible provider with a price.
        $pUid = $this->makeUser('prov');
        $prov = (new \App\Services\Growth\ProviderRegistry($this->dbx))->createProfile($pUid, ['business_name' => 'P ' . $this->runKey]);
        $pid  = (int) $prov['profile']['id'];
        $this->providerIds[] = $pid;
        $reg = new \App\Services\Growth\ProviderRegistry($this->dbx);
        $reg->verifyProfile($pid, $this->staffUserId, true);
        $reg->upsertCoverage($pid, (int) $market['id'], ['zips' => ['78040']], 5);
        $this->dbx->table('provider_markets')->where('provider_id', $pid)->where('market_id', (int) $market['id'])->update(['lead_price_cents' => 5000]);
        $cov = $reg->coverageRow($pid, (int) $market['id']);
        $reg->reviewCoverage((int) $cov['id'], $this->staffUserId, true);
        $this->dbx->table('consumer_leads')->whereIn('id', array_slice($this->leadIds, -3))->update([
            'status' => 'qualified', 'qualified_by' => $this->staffUserId, 'qualified_at' => gmdate('Y-m-d H:i:s'),
        ]);

        $adv   = new MonetizationAdvisor($this->dbx);
        $ids   = $adv->generateForMarket((int) $market['id']);
        $this->recIds = array_merge($this->recIds, $ids);
        $this->assertNotEmpty($ids, 'advisor proposes from real evidence');

        $rec = $this->dbx->table('monetization_recommendations')
            ->whereIn('id', $ids)->where('recommendation_type', 'lead_price')->get()->getRowArray();
        $this->assertNotNull($rec, 'unsold-lead signal → lead_price recommendation');
        $evidence = json_decode((string) $rec['evidence_json'], true);
        $this->assertGreaterThan(0, (int) ($evidence['qualified_unsold'] ?? 0), 'evidence cites the unsold count');

        // Review-only: no apply path exists — prove status flow is human.
        $this->assertSame('proposed', $rec['status']);
        $this->assertFalse($adv->markApplied((int) $rec['id'], $this->staffUserId)['ok'], 'cannot mark applied before acceptance');
        $this->assertTrue($adv->review((int) $rec['id'], $this->staffUserId, 'accepted')['ok']);
        $this->assertTrue($adv->markApplied((int) $rec['id'], $this->staffUserId)['ok'], 'human action recorded');

        $rec2 = $this->dbx->table('monetization_recommendations')->where('id', $rec['id'])->get()->getRowArray();
        $this->assertSame('accepted', $rec2['status']);
        $this->assertNotNull($rec2['applied_at']);
    }

    public function testRegenerationSupersedesStaleProposals(): void
    {
        $market = $this->makeMarket('sup svc', 'Supville');
        $asset  = $this->makeAsset($market);
        for ($i = 0; $i < 6; $i++) {
            $this->makeLead($asset);
        }
        $pUid = $this->makeUser('prov2');
        $prov = (new \App\Services\Growth\ProviderRegistry($this->dbx))->createProfile($pUid, ['business_name' => 'P2 ' . $this->runKey]);
        $pid  = (int) $prov['profile']['id'];
        $this->providerIds[] = $pid;
        $reg = new \App\Services\Growth\ProviderRegistry($this->dbx);
        $reg->verifyProfile($pid, $this->staffUserId, true);
        $reg->upsertCoverage($pid, (int) $market['id'], ['zips' => ['78040']], 5);
        $this->dbx->table('provider_markets')->where('provider_id', $pid)->where('market_id', (int) $market['id'])->update(['lead_price_cents' => 5000]);
        $cov = $reg->coverageRow($pid, (int) $market['id']);
        $reg->reviewCoverage((int) $cov['id'], $this->staffUserId, true);
        $this->dbx->table('consumer_leads')->whereIn('id', array_slice($this->leadIds, -4))->update([
            'status' => 'qualified', 'qualified_by' => $this->staffUserId, 'qualified_at' => gmdate('Y-m-d H:i:s'),
        ]);

        $adv = new MonetizationAdvisor($this->dbx);
        $first  = $adv->generateForMarket((int) $market['id']);
        $second = $adv->generateForMarket((int) $market['id']);
        $this->recIds = array_merge($this->recIds, $first, $second);
        $this->assertNotEmpty($first);

        $superseded = $this->dbx->table('monetization_recommendations')
            ->whereIn('id', $first)->where('status', 'superseded')->countAllResults();
        $this->assertSame(count($first), $superseded, 'regeneration supersedes prior proposals');

        // Expiry: untouched proposals age out.
        $this->dbx->table('monetization_recommendations')->whereIn('id', $second)
            ->update(['created_at' => gmdate('Y-m-d H:i:s', time() - 40 * 86400)]);
        $adv->sweep();
        $expired = $this->dbx->table('monetization_recommendations')
            ->whereIn('id', $second)->where('status', 'expired')->countAllResults();
        $this->assertSame(count($second), $expired, 'stale proposals expire');
    }

    public function testSuggestionsRequireTractionAndSkipCoveredGeos(): void
    {
        $exp = new ExpansionService($this->dbx);

        // A market with ZERO traction generates nothing.
        $empty = $this->makeMarket('empty svc', 'Nowhere');
        $this->assertSame([], array_filter($exp->generate(), fn ($id) => true) ?? []);

        // Market with leads → suggestions for neighbor geos in same state.
        $source = $this->makeMarket('traction svc', 'Austin');
        $asset  = $this->makeAsset($source);
        $this->makeLead($asset);
        // Neighbor: same state, different geo, same service covered?
        $neighbor = $this->makeMarket('other svc', 'Dallas'); // different service_key, same state
        $sameSvc  = $this->makeMarket('traction svc', 'Houston'); // SAME service covers Houston already

        $ids = $exp->generate();
        $this->suggestionIds = array_merge($this->suggestionIds, $ids);
        $this->assertNotEmpty($ids);

        $geos = $this->dbx->table('market_expansion_suggestions')->whereIn('id', $ids)
            ->where('source_market_id', $source['id'])->get()->getResultArray();
        $this->assertNotEmpty($geos);
        $geoNames = array_map(fn ($g) => strtolower($g['suggested_geo']), $geos);
        $this->assertNotContains('houston', $geoNames, 'already-covered geo never suggested');
    }

    public function testSuggestionAcceptGatedAndCreatesDiscoveredMarketOnly(): void
    {
        $exp = new ExpansionService($this->dbx);
        $ms  = new MilestoneService($this->dbx);

        $source = $this->makeMarket('gate svc2', 'Lubbock');
        $asset  = $this->makeAsset($source);
        $this->makeLead($asset);
        $this->makeMarket('other svc2', 'Midland');
        $ids = $exp->generate();
        $this->suggestionIds = array_merge($this->suggestionIds, $ids);
        $this->assertNotEmpty($ids);
        $sid = $ids[0];

        // Gate closed → accept refused; no market created.
        $before = $this->dbx->table('markets')->countAllResults();
        $r = $exp->review($sid, $this->staffUserId, 'accept');
        $this->assertFalse($r['ok']);
        $this->assertSame('milestone_not_verified', $r['error']);
        $this->assertSame($before, $this->dbx->table('markets')->countAllResults(), 'no market created behind closed gate');

        // Open the gate → accept creates a DISCOVERED market only.
        $this->makeMilestone(ExpansionService::GATE_MILESTONE, 'manual');
        $ms->verify(ExpansionService::GATE_MILESTONE, $this->staffUserId, 'owner verified');
        $r = $exp->review($sid, $this->staffUserId, 'accept');
        $this->assertTrue($r['ok'], 'accept: ' . ($r['error'] ?? '?'));
        $created = $this->dbx->table('markets')->where('id', $r['market_id'])->get()->getRowArray();
        $this->assertNotNull($created);
        $this->assertSame('discovered', $created['status'], 'acceptance feeds the research queue — never approves');
        $this->marketIds[] = (int) $created['id'];

        // No asset, no spend, no activation.
        $assets = $this->dbx->table('market_assets')->where('market_id', $created['id'])->countAllResults();
        $this->assertSame(0, $assets);

        $sug = $this->dbx->table('market_expansion_suggestions')->where('id', $sid)->get()->getRowArray();
        $this->assertSame('accepted', $sug['status']);
        $this->assertSame((int) $created['id'], (int) $sug['created_market_id']);
    }

    public function testNoAutoApplyPathExists(): void
    {
        // Structural proof: the advisor has review + markApplied (audit)
        // only — no method that could execute a commercial change.
        $methods = get_class_methods(MonetizationAdvisor::class);
        foreach (['apply', 'execute', 'publish', 'charge'] as $forbidden) {
            $this->assertNotContains($forbidden, $methods, 'no ' . $forbidden . ' path may exist');
        }
    }
}
