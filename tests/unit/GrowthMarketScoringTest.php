<?php

namespace Tests\Unit;

use App\Services\Growth\EvidenceService;
use App\Services\Growth\MarketRegistry;
use App\Services\Growth\MarketScoring;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * P2.3 — six-criterion scoring per contract. Includes the Phase 2 gate's
 * synthetic scenarios: same demand + different supply must produce
 * explainable divergence; unsupported candidates must be un-approvable.
 */
class GrowthMarketScoringTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $marketIds = [];
    private array $evidenceIds = [];
    private array $scoreIds = [];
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
        $this->runKey = 'sctest-' . bin2hex(random_bytes(4));
        $this->dbx->table('users')->insert(['username' => $this->runKey, 'email' => $this->runKey . '@fixture.local']);
        $this->fixtureUserId = (int) $this->dbx->insertID();
        $this->marketIds   = [];
        $this->evidenceIds = [];
        $this->scoreIds    = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->scoreIds as $id) {
            $this->dbx->table('market_score_evidence')->where('score_id', $id)->delete();
            $this->dbx->table('market_scores')->where('id', $id)->delete();
        }
        foreach ($this->evidenceIds as $id) {
            $this->dbx->table('research_evidence')->where('id', $id)->delete();
        }
        foreach ($this->marketIds as $id) {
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

    private function makeMarket(string $city): int
    {
        $registry = new MarketRegistry($this->dbx);
        $row      = $registry->register('Plumbing ' . $this->runKey, 'city', ['city' => $city, 'state' => 'TX']);
        $this->marketIds[] = (int) $row['id'];
        return (int) $row['id'];
    }

    private function ev(int $marketId, string $criterion, string $metricKey, $value, array $overrides = []): void
    {
        $svc = new EvidenceService($this->dbx);
        $res = $svc->record($marketId, array_merge([
            'criterion'      => $criterion,
            'source_type'    => 'manual',
            'source_name'    => 'research fixture',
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
    }

    private function score(int $marketId): array
    {
        $svc = new MarketScoring($this->dbx, new EvidenceService($this->dbx));
        $out = $svc->score($marketId);
        $this->scoreIds[] = $out['id'];
        return $out;
    }

    // ------------------------------------------------------------- gate ---

    public function testSameDemandDifferentSupplyDivergesExplanably(): void
    {
        // GATE: two synthetic markets, identical demand, different supply.
        $scarce    = $this->makeMarket('Jarrell');
        $saturated = $this->makeMarket('Bartlett');

        foreach ([$scarce, $saturated] as $m) {
            $this->ev($m, 'demand', 'monthly_search_volume', 2500);
        }
        $this->ev($scarce, 'supply', 'active_supplier_count', 2);
        $this->ev($saturated, 'supply', 'active_supplier_count', 14);

        $sA = $this->score($scarce);
        $sB = $this->score($saturated);

        $this->assertGreaterThan($sB['lower_score'], $sA['lower_score'], 'scarce supply must score higher with identical demand');
        $this->assertSame($sA['criteria']['demand']['points'], $sB['criteria']['demand']['points'], 'identical demand → identical demand points');
        $this->assertGreaterThan($sB['criteria']['supply']['points'], $sA['criteria']['supply']['points'], 'divergence must be attributable to the supply criterion');

        // Explainability: rationale JSON carries inputs and versions.
        $row = $this->dbx->table('market_scores')->where('id', $sA['id'])->get()->getRowArray();
        $rat = json_decode((string) $row['rationale'], true);
        $this->assertSame('1.0', $rat['algorithm_version']);
        $this->assertEquals(2.0, (float) $rat['criteria']['supply']['input'], 'reviewer can see exactly which input drove the score');
    }

    public function testUnsupportedCandidateCannotBeApproved(): void
    {
        // GATE: one unsupported candidate rejected — evidence-free market.
        $bare = $this->makeMarket('Thrall');
        $svc  = new MarketScoring($this->dbx, new EvidenceService($this->dbx));

        $verdict = $svc->canApprove($bare);
        $this->assertFalse($verdict['ok']);
        $this->assertNotEmpty($verdict['blockers']);
        $this->assertStringContainsString('unmet-need', implode(' ', $verdict['blockers']));
        $this->assertStringContainsString('economics', implode(' ', $verdict['blockers']));
    }

    public function testLowSupplierCountAloneCannotApprove(): void
    {
        // Contract: approval requires unmet need + feasible economics,
        // NOT simply low supplier count.
        $m = $this->makeMarket('Coupland');
        $this->ev($m, 'supply', 'active_supplier_count', 1); // very scarce!
        $this->ev($m, 'demand', 'monthly_search_volume', 3000);

        $svc     = new MarketScoring($this->dbx, new EvidenceService($this->dbx));
        $verdict = $svc->canApprove($m);
        $this->assertFalse($verdict['ok'], 'supply scarcity + demand volume alone must never be sufficient');
    }

    public function testFullySupportedCandidateCanApprove(): void
    {
        $m = $this->makeMarket('Granger');
        $this->ev($m, 'demand', 'monthly_search_volume', 2500);
        $this->ev($m, 'supply', 'active_supplier_count', 3);
        $this->ev($m, 'unmet_need', 'provider_wait_days', 14);
        $this->ev($m, 'economics', 'average_ticket_usd', 850);

        $svc     = new MarketScoring($this->dbx, new EvidenceService($this->dbx));
        $verdict = $svc->canApprove($m);
        $this->assertTrue($verdict['ok'], 'observed unmet need + observed ticket economics must support approval: ' . implode(';', $verdict['blockers']));
    }

    public function testQualitativeUnmetNeedEvidenceCounts(): void
    {
        // Field evidence like documented refusals satisfies unmet need
        // even without a numeric wait measurement.
        $m = $this->makeMarket('Walburg');
        $this->ev($m, 'economics', 'average_ticket_usd', 900);
        // Third criterion — approval requires real-evidence breadth (3 of 6),
        // not just two hand-picked rows.
        $this->ev($m, 'demand', 'monthly_search_volume', 1200);
        $this->ev($m, 'unmet_need', 'provider_refusals', null, [
            'notes'      => 'Three providers declined new customers this quarter',
            'metric_key' => 'provider_refusals',
        ]);

        $svc     = new MarketScoring($this->dbx, new EvidenceService($this->dbx));
        $verdict = $svc->canApprove($m);
        $this->assertTrue($verdict['ok'], 'documented qualitative unmet-need evidence must count: ' . implode(';', $verdict['blockers']));
    }

    public function testCpcOnlyEconomicsFlaggedAsWeakProxy(): void
    {
        $m = $this->makeMarket('Weir');
        $this->ev($m, 'economics', 'cpc_high_cents', 1800);

        $s = $this->score($m);
        $this->assertContains('economics', $s['weak_proxy_flags']);
        $this->assertLessThanOrEqual(7.5, (float) $s['criteria']['economics']['points'], 'CPC proxy capped at half weight');

        // And CPC alone cannot satisfy the economics approval requirement.
        $svc     = new MarketScoring($this->dbx, new EvidenceService($this->dbx));
        $this->ev($m, 'unmet_need', 'provider_wait_days', 10);
        $verdict = $svc->canApprove($m);
        $this->assertFalse($verdict['ok'], 'CPC proxy must not substitute for ticket economics in approval');
    }

    public function testHardDisqualifierBlocksApprovalAndSurfaces(): void
    {
        $m = $this->makeMarket('Hutto');
        $this->ev($m, 'demand', 'monthly_search_volume', 2500);
        $this->ev($m, 'unmet_need', 'provider_wait_days', 14);
        $this->ev($m, 'economics', 'average_ticket_usd', 800);
        $this->ev($m, 'other', 'licensing_review', null, [
            'notes'      => 'State licensing regime makes fulfillment impractical for this service',
            'facts'      => ['disqualifier' => true, 'type' => 'legal_restriction'],
        ]);

        $s = $this->score($m);
        $this->assertTrue($s['hard_disqualified']);
        $this->assertSame('legal_restriction', $s['disqualifiers'][0]['type']);

        $svc     = new MarketScoring($this->dbx, new EvidenceService($this->dbx));
        $verdict = $svc->canApprove($m);
        $this->assertFalse($verdict['ok']);
        $this->assertStringContainsString('legal_restriction', implode(' ', $verdict['blockers']));
    }

    public function testMissingCriteriaStayUnknownWithBoundsAndCoverage(): void
    {
        $m = $this->makeMarket('Taylor');
        $this->ev($m, 'demand', 'monthly_search_volume', 2500); // exactly mid-band → 12.5 points

        $s = $this->score($m);
        $this->assertNull($s['criteria']['supply'], 'no supply evidence → supply stays unknown, not zero');
        $this->assertSame(12.5, (float) $s['criteria']['demand']['points']);
        $this->assertSame(12.5, $s['lower_score'], 'lower bound counts only observed criteria');
        $this->assertGreaterThan($s['lower_score'], $s['upper_score'], 'upper bound includes unknown potential');
        $this->assertLessThan(0.30, $s['evidence_coverage'], 'single criterion of six → low coverage');
        $this->assertGreaterThan(0.0, $s['evidence_coverage']);
    }

    public function testScoreEvidenceLinksPersist(): void
    {
        $m = $this->makeMarket('Elgin');
        $this->ev($m, 'demand', 'monthly_search_volume', 1000);
        $s = $this->score($m);

        $links = $this->dbx->table('market_score_evidence')->where('score_id', $s['id'])->countAllResults();
        $this->assertSame(1, $links, 'score rows must link their input evidence for audit');
    }
}
