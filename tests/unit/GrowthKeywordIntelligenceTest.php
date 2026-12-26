<?php

namespace Tests\Unit;

use App\Services\Growth\KeywordIntelligence;
use App\Services\Growth\MarketRegistry;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * P2.4 — keyword clusters, opportunity scoring, import-refresh dedupe,
 * branded/non-branded and intent separation.
 */
class GrowthKeywordIntelligenceTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $marketIds = [];
    private array $keywordIds = [];
    private array $obsIds = [];
    private string $runKey;

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx    = Database::connect();
        $this->runKey = 'kwtest-' . bin2hex(random_bytes(4));
        $this->marketIds  = [];
        $this->keywordIds = [];
        $this->obsIds     = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->obsIds as $id) {
            $this->dbx->table('keyword_observations')->where('id', $id)->delete();
        }
        foreach ($this->keywordIds as $id) {
            $this->dbx->table('market_keywords')->where('id', $id)->delete();
        }
        foreach ($this->marketIds as $id) {
            $this->dbx->table('markets')->where('id', $id)->delete();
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

    private function makeMarket(): int
    {
        $registry = new MarketRegistry($this->dbx);
        $row      = $registry->register('Plumbing ' . $this->runKey, 'city', ['city' => 'Austin', 'state' => 'TX']);
        $this->marketIds[] = (int) $row['id'];
        return (int) $row['id'];
    }

    private function upsert(int $marketId, string $kw, string $intent = 'unknown', ?string $cluster = null): ?int
    {
        $svc = new KeywordIntelligence($this->dbx);
        $id  = $svc->upsertKeyword($marketId, $kw, $intent, $cluster);
        if ($id) {
            $this->keywordIds[] = $id;
        }
        return $id;
    }

    private function observe(int $keywordId, array $data): ?array
    {
        $svc = new KeywordIntelligence($this->dbx);
        $res = $svc->recordObservation($keywordId, array_merge([
            'source'         => 'import-fixture',
            'source_geo_key' => 'austin,tx',
            'observed_at'    => '2026-12-01 00:00:00',
        ], $data));
        if ($res) {
            $this->obsIds[] = $res['id'];
        }
        return $res;
    }

    // ------------------------------------------------- classification ----

    public function testIntentHeuristicsSeparateServiceFromInformational(): void
    {
        $this->assertSame('transactional', KeywordIntelligence::classifyIntent('water heater repair near me'));
        $this->assertSame('transactional', KeywordIntelligence::classifyIntent('emergency plumber cost'));
        $this->assertSame('commercial', KeywordIntelligence::classifyIntent('best plumbing company austin'));
        $this->assertSame('informational', KeywordIntelligence::classifyIntent('how does a tankless water heater work'));
        $this->assertSame('unknown', KeywordIntelligence::classifyIntent('copper pex'));
    }

    public function testBrandedDetectionSeparatesExistingPlayerDemand(): void
    {
        $brands = ['Reliant Plumbing', 'Austin Pro Plumbers'];
        $this->assertTrue(KeywordIntelligence::isBranded('reliant plumbing reviews', $brands));
        $this->assertTrue(KeywordIntelligence::isBranded('Austin Pro Plumbers phone number', $brands));
        $this->assertFalse(KeywordIntelligence::isBranded('water heater repair austin', $brands), 'generic service queries are non-branded');
    }

    public function testClusteringStripsGeoModifiers(): void
    {
        $a = KeywordIntelligence::clusterFor('water heater repair austin tx', 'austin', 'tx');
        $b = KeywordIntelligence::clusterFor('water heater repair near me', 'austin', 'tx');
        $this->assertSame($a, $b, 'geo variants must cluster together');
        $this->assertSame('water heater repair', $a);
    }

    // ------------------------------------------------------- upserting ----

    public function testKeywordUpsertConvergesAcrossImportRuns(): void
    {
        $marketId = $this->makeMarket();
        $first  = $this->upsert($marketId, 'Water Heater Repair Austin', 'transactional');
        $second = $this->upsert($marketId, '  water heater repair  austin ', 'transactional');

        $this->assertSame($first, $second, 'case/whitespace drift must converge — repeated imports never duplicate');

        $count = $this->dbx->table('market_keywords')->where('market_id', $marketId)->countAllResults();
        $this->assertSame(1, $count);
    }

    // -------------------------------------------------- observations -----

    public function testObservationImportDeduplicatesButPreservesHistory(): void
    {
        $marketId  = $this->makeMarket();
        $keywordId = $this->upsert($marketId, 'water heater repair', 'transactional');

        $a1 = $this->observe($keywordId, ['monthly_searches' => 1200, 'observed_at' => '2026-12-01 00:00:00']);
        $a2 = $this->observe($keywordId, ['monthly_searches' => 1200, 'observed_at' => '2026-12-01 00:00:00']);
        $this->assertSame($a1['id'], $a2['id'], 're-import of same source+date converges');
        $this->assertFalse($a2['created']);

        $b = $this->observe($keywordId, ['monthly_searches' => 1400, 'observed_at' => '2026-12-15 00:00:00']);
        $this->assertNotSame($a1['id'], $b['id'], 'distinct dates preserve history for trend analysis');

        $count = $this->dbx->table('keyword_observations')->where('keyword_id', $keywordId)->countAllResults();
        $this->assertSame(2, $count);
    }

    public function testObservationValidationFailsClosed(): void
    {
        $marketId  = $this->makeMarket();
        $keywordId = $this->upsert($marketId, 'test kw', 'unknown');

        $this->assertNull($this->observe($keywordId, ['organic_difficulty' => 150]), 'difficulty > 100 rejected');
        $this->assertNull($this->observe($keywordId, ['paid_competition' => 1.5]), 'paid competition > 1 rejected');
        $this->assertNull($this->observe($keywordId, ['result_state' => 'guessed']));
        $this->assertNull($this->observe($keywordId, ['source' => '']), 'anonymous source rejected');
    }

    // -------------------------------------------------------- scoring ----

    public function testOpportunityScoringWeightsComposeCorrectly(): void
    {
        $marketId  = $this->makeMarket();
        $keywordId = $this->upsert($marketId, 'water heater repair austin', 'transactional');
        $this->observe($keywordId, [
            'monthly_searches'   => 1000,
            'cpc_high_cents'     => 2000,
            'organic_difficulty' => 25,
        ]);

        $svc   = new KeywordIntelligence($this->dbx);
        $score = $svc->scoreKeyword($keywordId, 3);

        $this->assertNotNull($score);
        $c = $score['components'];
        $this->assertSame(30.0, $c['intent']['points'], 'transactional intent = full 30');
        $this->assertEquals(18.75, (float) $c['volume']['points'], 'log10(1000)/4*25');
        $this->assertEquals(15.0, (float) $c['organic_difficulty']['points'], 'difficulty 25 → 75% of 20');
        $this->assertEquals(15.0, (float) $c['lead_value']['points'], '$20 CPC caps lead value');
        $this->assertEquals(10.0, (float) $c['provider_fit']['points'], '3 providers caps fit');

        $this->assertEquals(88.75, (float) $score['score']);

        $row = $this->dbx->table('market_keywords')->where('id', $keywordId)->get()->getRowArray();
        $this->assertSame('high', $row['priority'], 'score ≥ 60 → high priority');
    }

    public function testUnobservedKeywordHasNoScoreNotZero(): void
    {
        $marketId  = $this->makeMarket();
        $keywordId = $this->upsert($marketId, 'never observed keyword', 'commercial');

        $svc = new KeywordIntelligence($this->dbx);
        $this->assertNull($svc->scoreKeyword($keywordId), 'unknown is not zero — no observation, no score');

        $row = $this->dbx->table('market_keywords')->where('id', $keywordId)->get()->getRowArray();
        $this->assertNull($row['opportunity_score']);
    }

    public function testNotFoundObservationYieldsNoScore(): void
        // A source returning "not found" is NOT zero demand.
    {
        $marketId  = $this->makeMarket();
        $keywordId = $this->upsert($marketId, 'not found keyword', 'transactional');
        $this->observe($keywordId, ['result_state' => 'not_found', 'monthly_searches' => null]);

        $svc = new KeywordIntelligence($this->dbx);
        $this->assertNull($svc->scoreKeyword($keywordId), 'not_found must never score as zero-volume');
    }

    public function testMissingDifficultyAndCpcLeavesComponentsAbsent(): void
    {
        $marketId  = $this->makeMarket();
        $keywordId = $this->upsert($marketId, 'partial data keyword', 'commercial');
        $this->observe($keywordId, ['monthly_searches' => 500]);

        $svc   = new KeywordIntelligence($this->dbx);
        $score = $svc->scoreKeyword($keywordId, 1);

        $this->assertArrayNotHasKey('organic_difficulty', $score['components'], 'missing difficulty stays absent, not zero-points fiction');
        $this->assertArrayNotHasKey('lead_value', $score['components']);
        $this->assertArrayHasKey('volume', $score['components']);
    }

    public function testClustersGroupGeoVariantsTogether(): void
    {
        $marketId = $this->makeMarket();
        $cluster  = KeywordIntelligence::clusterFor('water heater repair austin', 'austin', 'tx');
        $this->upsert($marketId, 'water heater repair austin', 'transactional', $cluster);
        $this->upsert($marketId, 'water heater repair near me', 'transactional', $cluster);
        $this->upsert($marketId, 'how water heaters work', 'informational', 'how water heaters work');

        $svc      = new KeywordIntelligence($this->dbx);
        $clusters = $svc->clusters($marketId);

        $this->assertArrayHasKey($cluster, $clusters);
        $this->assertCount(2, $clusters[$cluster], 'both geo variants land in one cluster');
        $this->assertArrayHasKey('how water heaters work', $clusters);
    }
}
