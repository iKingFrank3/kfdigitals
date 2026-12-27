<?php

namespace Tests\Unit;

use App\Services\Growth\CompositeScoring;
use App\Services\Growth\EvidenceAggregator;
use App\Services\Growth\EvidenceService;
use App\Services\Growth\MarketRegistry;
use App\Services\Growth\MarketScoring;
use App\Services\Growth\MonetizationOpportunityScoring;
use App\Services\Growth\SeoOpportunityScoring;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * P2.8 — three-score intelligence: evidence aggregation, SEO and
 * monetization opportunity scoring, the weighted append-only composite,
 * and fixture-exclusion / real-evidence coverage in the approval gate.
 */
class GrowthCompositeTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $marketIds = [];
    private array $evidenceIds = [];
    private array $scoreIds = [];
    private array $keywordIds = [];
    private int $fixtureUserId = 0;
    private string $runKey;
    private int $evCounter = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx    = Database::connect();
        $this->runKey = 'csc-' . bin2hex(random_bytes(4));
        $this->dbx->table('users')->insert(['username' => $this->runKey, 'email' => $this->runKey . '@fixture.local']);
        $this->fixtureUserId = (int) $this->dbx->insertID();
        $this->marketIds = $this->evidenceIds = $this->scoreIds = $this->keywordIds = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->marketIds as $id) {
            $this->dbx->table('market_composite_scores')->where('market_id', $id)->delete();
        }
        foreach ($this->keywordIds as $id) {
            $this->dbx->table('keyword_observations')->where('keyword_id', $id)->delete();
            $this->dbx->table('market_keywords')->where('id', $id)->delete();
        }
        foreach ($this->scoreIds as $id) {
            $this->dbx->table('market_score_evidence')->where('score_id', $id)->delete();
            $this->dbx->table('market_scores')->where('id', $id)->delete();
        }
        foreach ($this->evidenceIds as $id) {
            $this->dbx->table('research_evidence')->where('id', $id)->delete();
        }
        foreach ($this->marketIds as $id) {
            $this->dbx->table('research_evidence')->where('market_id', $id)->delete();
            $this->dbx->table('market_scores')->where('market_id', $id)->delete();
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

    // ------------------------------------------------------------- helpers --

    private function makeMarket(string $city): int
    {
        $registry = new MarketRegistry($this->dbx);
        $row      = $registry->register('HVAC ' . $this->runKey, 'city', ['city' => $city, 'state' => 'TX']);
        $this->marketIds[] = (int) $row['id'];
        return (int) $row['id'];
    }

    /** Record evidence; source_ref auto-uniquifies so rows never dedupe away. */
    private function ev(int $marketId, string $criterion, string $metricKey, $value, array $overrides = []): ?array
    {
        $this->evCounter++;
        $svc = new EvidenceService($this->dbx);
        $res = $svc->record($marketId, array_merge([
            'criterion'      => $criterion,
            'source_type'    => 'manual',
            'source_name'    => 'research entry',
            'source_ref'     => $this->runKey . '-' . $this->evCounter,
            'metric_key'     => $metricKey,
            'metric_value'   => $value,
            'observed_at'    => '2026-12-01 00:00:00',
            'source_geo_key' => 'test',
            'confidence'     => 0.8,
            'recorded_by'    => $this->fixtureUserId,
        ], $overrides));
        if ($res) {
            $this->evidenceIds[] = $res['id'];
        }
        return $res;
    }

    private function addKeyword(int $marketId, string $keyword, ?float $opportunity = null): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->dbx->table('market_keywords')->insert([
            'market_id'         => $marketId,
            'keyword'           => $keyword,
            'keyword_hash'      => hash('sha256', $marketId . '|' . $keyword),
            'locale'            => 'en-US',
            'intent'            => 'transactional',
            'opportunity_score' => $opportunity,
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);
        $id = (int) $this->dbx->insertID();
        $this->keywordIds[] = $id;
        return $id;
    }

    private function addObservation(int $keywordId, array $fields): void
    {
        $this->dbx->table('keyword_observations')->insert(array_merge([
            'keyword_id'      => $keywordId,
            'observation_key' => hash('sha256', $keywordId . '|' . bin2hex(random_bytes(6))),
            'source'          => 'test_harness',
            'source_geo_key'  => 'test',
            'observed_at'     => '2026-12-01 00:00:00',
            'result_state'    => 'observed',
        ], $fields));
    }

    private function seoSvc(): SeoOpportunityScoring
    {
        return new SeoOpportunityScoring($this->dbx, new EvidenceService($this->dbx));
    }

    private function monSvc(): MonetizationOpportunityScoring
    {
        return new MonetizationOpportunityScoring($this->dbx, new EvidenceService($this->dbx));
    }

    private function compositeSvc(): CompositeScoring
    {
        return new CompositeScoring($this->dbx, $this->seoSvc(), $this->monSvc());
    }

    private function scoreMarket(int $marketId): array
    {
        $svc = new MarketScoring($this->dbx, new EvidenceService($this->dbx));
        $out = $svc->score($marketId);
        $this->scoreIds[] = $out['id'];
        return $out;
    }

    // --------------------------------------------------- evidence aggregator --

    public function testAggregatorSumsLatestVolumePerKeyword(): void
    {
        $mid = $this->makeMarket('Jarrell');
        // Two keywords; the stale earlier row for kw-a must NOT double-count.
        $this->ev($mid, 'demand', 'search_volume', 300, [
            'facts'       => ['keyword' => 'hvac repair'],
            'observed_at' => '2026-11-01 00:00:00',
        ]);
        $this->ev($mid, 'demand', 'search_volume', 500, [
            'facts'       => ['keyword' => 'hvac repair'],
            'observed_at' => '2026-12-01 00:00:00',
        ]);
        $this->ev($mid, 'demand', 'search_volume', 700, [
            'facts'       => ['keyword' => 'ac installation'],
            'observed_at' => '2026-12-01 00:00:00',
        ]);

        $agg = new EvidenceAggregator($this->dbx, new EvidenceService($this->dbx));
        $out = $agg->derive($mid);

        $this->assertTrue($out['monthly_search_volume']['derived']);
        $this->assertSame(1200.0, (float) $out['monthly_search_volume']['value'], 'sum of LATEST per-keyword volumes only');
        $this->assertSame(2, $out['monthly_search_volume']['inputs']);

        // Provenance: input evidence ids + keywords recorded in facts.
        $row = $this->dbx->table('research_evidence')
            ->where('market_id', $mid)->where('metric_key', 'monthly_search_volume')
            ->orderBy('id', 'desc')->limit(1)->get()->getRowArray();
        $this->assertNotEmpty($row);
        $this->evidenceIds[] = (int) $row['id'];
        $facts = json_decode((string) $row['facts'], true);
        $this->assertTrue($facts['derived']);
        $this->assertSame('sum_per_keyword', $facts['method']);
        $this->assertCount(2, $facts['input_evidence_ids']);
        $this->assertContains('hvac repair', $facts['input_keywords']);
    }

    public function testAggregatorDerivesCpcMaxInCents(): void
    {
        $mid = $this->makeMarket('Liberty Hill');
        $this->ev($mid, 'economics', 'cpc', 2.50, ['facts' => ['keyword' => 'hvac repair']]);
        $this->ev($mid, 'economics', 'cpc', 4.75, ['facts' => ['keyword' => 'ac installation']]);

        $agg = new EvidenceAggregator($this->dbx, new EvidenceService($this->dbx));
        $out = $agg->derive($mid);

        $this->assertTrue($out['cpc_high_cents']['derived']);
        $this->assertSame(475, (int) $out['cpc_high_cents']['value'], 'max per-keyword CPC converted to cents');
    }

    public function testAggregatorSkipsWhenNoPerKeywordRows(): void
    {
        $mid = $this->makeMarket('Florence');
        // Market-level rows only — must never be re-aggregated into themselves.
        $this->ev($mid, 'demand', 'search_volume', 900, ['facts' => ['note' => 'no keyword fact']]);

        $agg = new EvidenceAggregator($this->dbx, new EvidenceService($this->dbx));
        $out = $agg->derive($mid);

        $this->assertFalse($out['monthly_search_volume']['derived']);
        $this->assertStringContainsString('no per-keyword', $out['monthly_search_volume']['reason']);
        $this->assertFalse($out['cpc_high_cents']['derived']);
    }

    // --------------------------------------------------------- seo scoring --

    public function testSeoKeywordRollupUsesMeanOpportunity(): void
    {
        $mid = $this->makeMarket('Briggs');
        $this->addKeyword($mid, 'hvac repair', 80.0);
        $this->addKeyword($mid, 'ac installation', 40.0);
        // Unscored keywords are excluded from the rollup, not treated as zero.
        $this->addKeyword($mid, 'furnace trivia', null);

        $out = $this->seoSvc()->evaluate($mid);
        $this->assertNotNull($out);

        $rollup = $out['inputs']['keyword_opportunity'];
        $this->assertNotNull($rollup);
        $this->assertEqualsWithDelta(60.0, (float) $rollup['input'], 0.01, 'mean of 80+40 over scored keywords');
        // mean 60/100 → 60% of the 40-point component.
        $this->assertEqualsWithDelta(24.0, (float) $rollup['points'], 0.01);
    }

    public function testSeoDifficultyInverseReadsLatestObservationPerKeyword(): void
    {
        $mid = $this->makeMarket('Andice');
        $ka  = $this->addKeyword($mid, 'hvac repair');
        $kb  = $this->addKeyword($mid, 'ac installation');
        // Stale harder observation for ka — only the latest may count.
        $this->addObservation($ka, [
            'organic_difficulty' => 90.0,
            'observed_at'        => '2026-11-01 00:00:00',
        ]);
        $this->addObservation($ka, ['organic_difficulty' => 20.0]);
        $this->addObservation($kb, ['organic_difficulty' => 60.0]);

        $out = $this->seoSvc()->evaluate($mid);
        $diff = $out['inputs']['organic_difficulty'];
        $this->assertNotNull($diff);
        $this->assertEqualsWithDelta(40.0, (float) $diff['input'], 0.01, 'mean of latest-per-keyword 20 and 60');
        // inverse: (1 - 40/100) × 25 = 15
        $this->assertEqualsWithDelta(15.0, (float) $diff['points'], 0.01);
    }

    public function testSeoUnknownWhenNoInputsExist(): void
    {
        $mid = $this->makeMarket('Bertram');
        $out = $this->seoSvc()->evaluate($mid);

        $this->assertSame(0.0, (float) $out['score'], 'no inputs → zero score, never fabricated demand');
        $this->assertSame(0.0, (float) $out['coverage']);
        foreach (['keyword_opportunity', 'organic_difficulty', 'serp_weakness', 'geo_accuracy', 'seasonality'] as $key) {
            $this->assertNull($out['inputs'][$key], $key . ' must stay unknown');
        }
    }

    public function testSeoSerpWeaknessConsumesAggregatorShareEvidence(): void
    {
        $mid = $this->makeMarket('Bartlett');
        $this->ev($mid, 'organic_competition', 'aggregator_share', 0.7, [
            'source_type' => 'serp_api',
        ]);

        $out = $this->seoSvc()->evaluate($mid);
        $serp = $out['inputs']['serp_weakness'];
        $this->assertNotNull($serp, 'aggregator-share evidence must feed the serp_weakness input');
        $this->assertArrayHasKey('points', $serp);
        $this->assertGreaterThanOrEqual(0.0, (float) $serp['points']);
        $this->assertLessThanOrEqual(20.0, (float) $serp['points'], 'bounded by component max');
        // Evidence provenance: the input row id is surfaced for audit.
        $this->assertNotEmpty($out['evidence_ids']);
    }

    // ------------------------------------------------ monetization scoring --

    public function testMonetizationUnknownOnBareMarket(): void
    {
        $mid = $this->makeMarket('Holland');
        $out = $this->monSvc()->evaluate($mid);

        $this->assertSame(0.0, (float) $out['score']);
        $this->assertSame(0.0, (float) $out['coverage']);
        foreach (['lead_value', 'provider_capacity', 'estimated_economics', 'fulfillment_cost'] as $key) {
            $this->assertNull($out['inputs'][$key], $key . ' must stay unknown without evidence');
        }
    }

    public function testMonetizationBoundariesHitComponentMaxima(): void
    {
        $mid = $this->makeMarket('Rogers');
        // Documented saturation points: CPC $40, 3 providers, $2000 ticket, $0 fulfillment.
        $this->ev($mid, 'economics', 'cpc_high_cents', 4000);
        $this->ev($mid, 'partner_fit', 'verified_provider_count', 3);
        $this->ev($mid, 'economics', 'average_ticket_usd', 2000);
        $this->ev($mid, 'economics', 'fulfillment_cost_monthly_usd', 0);

        $out = $this->monSvc()->evaluate($mid);

        $this->assertEqualsWithDelta(35.0, (float) $out['inputs']['lead_value']['points'], 0.01);
        $this->assertEqualsWithDelta(25.0, (float) $out['inputs']['provider_capacity']['points'], 0.01);
        $this->assertEqualsWithDelta(25.0, (float) $out['inputs']['estimated_economics']['points'], 0.01);
        $this->assertEqualsWithDelta(15.0, (float) $out['inputs']['fulfillment_cost']['points'], 0.01);
        $this->assertEqualsWithDelta(100.0, (float) $out['score'], 0.01);
        $this->assertSame(1.0, (float) $out['coverage']);
        $this->assertCount(4, $out['evidence_ids'], 'every component cites its evidence row');
    }

    public function testMonetizationExpensiveFulfillmentScoresZeroNotUnknown(): void
    {
        $mid = $this->makeMarket('Buckholts');
        $this->ev($mid, 'economics', 'fulfillment_cost_monthly_usd', 2500);

        $out = $this->monSvc()->evaluate($mid);
        $cost = $out['inputs']['fulfillment_cost'];
        $this->assertNotNull($cost, 'observed expensive fulfillment is EVIDENCE, not unknown');
        $this->assertEqualsWithDelta(0.0, (float) $cost['points'], 0.01, '$2000+/month zeroes the component');
        // Partial coverage: only fulfillment observed → 15/100 covered.
        $this->assertEqualsWithDelta(0.15, (float) $out['coverage'], 0.001);
    }

    public function testMonetizationCpcProxyIsFlagged(): void
    {
        $mid = $this->makeMarket('Cameron');
        $this->ev($mid, 'economics', 'cpc_high_cents', 2000);

        $out = $this->monSvc()->evaluate($mid);
        $this->assertNotEmpty($out['inputs']['lead_value']['proxy'], 'CPC lead-value must carry the proxy flag');
    }

    // --------------------------------------------------- composite scoring --

    /** Seed the four evidence rows the approval/market-score fixtures use. */
    private function seedMarketEvidence(int $mid): void
    {
        $this->ev($mid, 'demand', 'monthly_search_volume', 2500);
        $this->ev($mid, 'supply', 'active_supplier_count', 3);
        $this->ev($mid, 'unmet_need', 'provider_wait_days', 14);
        $this->ev($mid, 'economics', 'average_ticket_usd', 850);
    }

    public function testCompositeArithmeticMatchesWeightedComponents(): void
    {
        $mid = $this->makeMarket('Moody');
        $this->seedMarketEvidence($mid);
        $marketScore = $this->scoreMarket($mid);
        // Monetization inputs: CPC $40 + 3 providers → 35+25 saturated.
        $this->ev($mid, 'economics', 'cpc_high_cents', 4000);
        $this->ev($mid, 'partner_fit', 'verified_provider_count', 3);

        $seoExpected = (float) $this->seoSvc()->evaluate($mid)['score'];
        $monExpected = (float) $this->monSvc()->evaluate($mid)['score'];
        $expected    = ((float) $marketScore['lower_score'] * 0.4) + ($seoExpected * 0.3) + ($monExpected * 0.3);

        $out = $this->compositeSvc()->compute($mid);
        $this->assertNotNull($out);
        $this->assertEqualsWithDelta(min(100.0, $expected), (float) $out['composite_score'], 0.05, 'composite must be the exact weighted sum of component scores');
        $this->assertEqualsWithDelta((float) $marketScore['lower_score'], (float) $out['market_component']['score'], 0.01, 'market component is the six-criterion lower bound');
    }

    public function testCompositeUnknownComponentsContributeZero(): void
    {
        $mid = $this->makeMarket('Troy');
        $this->seedMarketEvidence($mid);
        $marketScore = $this->scoreMarket($mid);
        // No keyword inventory or SERP evidence → SEO is fully unknown and
        // must contribute exactly zero. Monetization is PARTIALLY known:
        // average_ticket_usd legitimately feeds estimated_economics.

        $seoEval = $this->seoSvc()->evaluate($mid);
        $monEval = $this->monSvc()->evaluate($mid);
        $this->assertSame(0.0, (float) $seoEval['score'], 'no SEO inputs → zero SEO score');
        $this->assertSame(0.0, (float) $seoEval['coverage']);
        $this->assertGreaterThan(0.0, (float) $monEval['score'], 'ticket economics is a real monetization input');

        $out = $this->compositeSvc()->compute($mid);
        $this->assertNotNull($out);
        $expected = ((float) $marketScore['lower_score'] * 0.4) + ((float) $monEval['score'] * 0.3);
        $this->assertEqualsWithDelta($expected, (float) $out['composite_score'], 0.02, 'unknown SEO contributes exactly zero — lower-bound semantics; known inputs still count');
    }

    public function testCompositeRejectsWeightsNotSummingToOne(): void
    {
        $mid = $this->makeMarket('Eddy');
        $out = $this->compositeSvc()->compute($mid, ['market' => 0.5, 'seo' => 0.3, 'monetization' => 0.1]);
        $this->assertNull($out, 'a weighting bug must never produce a score');

        $rows = $this->dbx->table('market_composite_scores')->where('market_id', $mid)->countAllResults();
        $this->assertSame(0, $rows, 'no row may be written for invalid weights');
    }

    public function testCompositeIsAppendOnlyHistory(): void
    {
        $mid = $this->makeMarket('Bruceville');
        $this->seedMarketEvidence($mid);
        $this->scoreMarket($mid);

        $first  = $this->compositeSvc()->compute($mid);
        $second = $this->compositeSvc()->compute($mid);
        $this->assertNotNull($first);
        $this->assertNotNull($second);
        $this->assertNotSame($first['id'], $second['id'], 'recomputation inserts a new row');

        $rows = $this->dbx->table('market_composite_scores')
            ->where('market_id', $mid)->orderBy('id', 'asc')->get()->getResultArray();
        $this->assertCount(2, $rows);
        $this->assertSame((string) $rows[0]['composite_score'], (string) $rows[1]['composite_score'], 'same inputs → same score, and row one was never mutated');
    }

    public function testCompositeSnapshotsWeightsAndAuditTrail(): void
    {
        $mid = $this->makeMarket('Lorena');
        $this->seedMarketEvidence($mid);
        $this->scoreMarket($mid);

        $svc = $this->compositeSvc();
        $svc->compute($mid, ['market' => 0.5, 'seo' => 0.25, 'monetization' => 0.25], 'tester');

        $row = $svc->latest($mid);
        $this->assertNotNull($row);
        $this->assertEqualsWithDelta(0.5, (float) $row['weight_market'], 0.001, 'weights snapshotted per row — history stays reproducible');
        $this->assertEqualsWithDelta(0.25, (float) $row['weight_seo'], 0.001);

        $inputs = json_decode((string) $row['inputs_json'], true);
        $this->assertIsArray($inputs);
        $this->assertArrayHasKey('components', $inputs);
        $this->assertArrayHasKey('market', $inputs['components']);
        $this->assertArrayHasKey('seo', $inputs['components']);
        $this->assertArrayHasKey('monetization', $inputs['components']);
        $this->assertStringContainsString('lower-bound', (string) $inputs['semantics']);
    }

    // ------------------------------------------- fixture + approval floor --

    private function canApprove(int $mid): array
    {
        $svc = new MarketScoring($this->dbx, new EvidenceService($this->dbx));
        return $svc->canApprove($mid);
    }

    public function testFixtureProvenanceNormalizedAtIngestion(): void
    {
        $mid = $this->makeMarket('Hewitt');
        $res = $this->ev($mid, 'demand', 'monthly_search_volume', 1000, [
            'facts' => ['provenance' => 'mock seed data for demo'],
        ]);
        $this->assertNotNull($res);

        $row = $this->dbx->table('research_evidence')->where('id', $res['id'])->get()->getRowArray();
        $facts = json_decode((string) $row['facts'], true);
        $this->assertTrue($facts[EvidenceService::FIXTURE_KEY], 'provenance mentioning mock/demo must normalize to the canonical fixture flag');
    }

    public function testExplicitFixtureKeyIsTagged(): void
    {
        $mid = $this->makeMarket('Waco');
        $res = $this->ev($mid, 'demand', 'monthly_search_volume', 1000, [
            'facts' => ['fixture' => true],
        ]);
        $row = $this->dbx->table('research_evidence')->where('id', $res['id'])->get()->getRowArray();
        $this->assertTrue(EvidenceService::isFixture($row));
    }

    public function testRealEvidenceIsNotFixtureTagged(): void
    {
        $mid = $this->makeMarket('Robinson');
        $res = $this->ev($mid, 'demand', 'monthly_search_volume', 1000, [
            'facts' => ['method' => 'provider interviews', 'provenance' => 'field research'],
        ]);
        $row = $this->dbx->table('research_evidence')->where('id', $res['id'])->get()->getRowArray();
        $this->assertFalse(EvidenceService::isFixture($row), 'real field research must not be misclassified');
    }

    public function testFixtureOnlyEvidenceCannotApprove(): void
    {
        $mid = $this->makeMarket('Bellmead');
        $fixture = ['facts' => ['provenance' => 'test fixture']];
        $this->ev($mid, 'demand', 'monthly_search_volume', 2500, $fixture);
        $this->ev($mid, 'supply', 'active_supplier_count', 3, $fixture);
        $this->ev($mid, 'unmet_need', 'provider_wait_days', 14, $fixture);
        $this->ev($mid, 'economics', 'average_ticket_usd', 850, $fixture);

        $verdict = $this->canApprove($mid);
        $this->assertFalse($verdict['ok'], 'fixture-only evidence must never qualify a market');
        $joined = implode(' ', $verdict['blockers']);
        $this->assertStringContainsString('unmet-need', $joined);
        $this->assertStringContainsString('economics', $joined);
        $this->assertStringContainsString('coverage', $joined);
    }

    public function testThinRealEvidenceFailsCoverageFloor(): void
    {
        $mid = $this->makeMarket('Lacy Lakeview');
        // Two real criteria — sufficient for the OLD gate, blocked by the new floor.
        $this->ev($mid, 'unmet_need', 'provider_wait_days', 14);
        $this->ev($mid, 'economics', 'average_ticket_usd', 850);

        $verdict = $this->canApprove($mid);
        $this->assertFalse($verdict['ok']);
        $joined = implode(' ', $verdict['blockers']);
        $this->assertStringContainsString('2 of 6', $joined, 'blocker must report actual coverage breadth');
        $this->assertStringContainsString('minimum 3', $joined);
    }

    public function testFixtureDisqualifierCannotBlockRealApproval(): void
    {
        $mid = $this->makeMarket('McGregor');
        $fixture = ['facts' => ['provenance' => 'demo data']];
        // Fixture rows must be invisible to the gate — including disqualifiers.
        $this->ev($mid, 'other', 'licensing_review', null, [
            'facts'  => ['provenance' => 'demo data', 'disqualifier' => true, 'type' => 'legal_restriction'],
            'notes'  => 'fabricated disqualifier',
        ]);
        $this->seedMarketEvidence($mid);

        $verdict = $this->canApprove($mid);
        $this->assertTrue($verdict['ok'], 'real evidence approves; fixture disqualifier must be ignored: ' . implode(';', $verdict['blockers']));
    }

    public function testMixedRealEvidenceApprovesWithBreadth(): void
    {
        $mid = $this->makeMarket('Golinda');
        // Noise fixture rows + three real criteria.
        $this->ev($mid, 'growth', 'tam_estimate', 999999, ['facts' => ['provenance' => 'synthetic projection']]);
        $this->seedMarketEvidence($mid); // demand+supply+unmet+economics = 4 real criteria

        $verdict = $this->canApprove($mid);
        $this->assertTrue($verdict['ok'], 'four real criteria satisfy breadth: ' . implode(';', $verdict['blockers']));
    }

    public function testRealPlusFixtureMixDoesNotCountFixtureTowardBreadth(): void
    {
        $mid = $this->makeMarket('Crawford');
        $fixture = ['facts' => ['provenance' => 'sample data']];
        // Real: unmet + economics only (2). Fixture: supply + demand — must NOT
        // lift coverage to the floor.
        $this->ev($mid, 'unmet_need', 'provider_wait_days', 14);
        $this->ev($mid, 'economics', 'average_ticket_usd', 850);
        $this->ev($mid, 'supply', 'active_supplier_count', 3, $fixture);
        $this->ev($mid, 'demand', 'monthly_search_volume', 2500, $fixture);

        $verdict = $this->canApprove($mid);
        $this->assertFalse($verdict['ok'], 'fixture rows must not count toward the coverage floor');
        $this->assertStringContainsString('2 of 6', implode(' ', $verdict['blockers']));
    }
}
