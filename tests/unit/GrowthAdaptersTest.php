<?php

namespace Tests\Unit;

use App\Services\Growth\Adapters\AdapterRegistry;
use App\Services\Growth\Adapters\KeywordVolumeAdapter;
use App\Services\Growth\Adapters\PlacesSupplyAdapter;
use App\Services\Growth\Adapters\SerpCompetitionAdapter;
use App\Services\Growth\EvidenceService;
use App\Services\Growth\KeywordIntelligence;
use App\Services\Growth\MarketRegistry;
use App\Services\Growth\MarketScoring;
use App\Services\Growth\ResearchRunner;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * P2.2b — evidence adapters. All transport is faked; tests never touch the
 * network. Covers the contract behaviors: unconfigured-is-unknown (never
 * zero, never throws), no-result distinct from API failure, dedupe and
 * truncation honesty, budget settlement with actuals, idempotent replay.
 */
class GrowthAdaptersTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $marketIds = [];
    private array $runIds = [];
    private array $jobIds = [];
    private array $scoreIds = [];
    private array $budgetIds = [];
    private array $usageIds = [];
    private int $fixtureUserId = 0;
    private string $runKey;

    /** @var array<string,string|false> saved env for restore */
    private array $savedEnv = [];

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx    = Database::connect();
        $this->runKey = 'adptest-' . bin2hex(random_bytes(4));
        $this->dbx->table('users')->insert(['username' => $this->runKey, 'email' => $this->runKey . '@fixture.local']);
        $this->fixtureUserId = (int) $this->dbx->insertID();

        foreach (['DATAFORSEO_LOGIN', 'DATAFORSEO_PASSWORD', 'GOOGLE_PLACES_API_KEY'] as $name) {
            $this->savedEnv[$name] = getenv($name);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->savedEnv as $name => $val) {
            if ($val === false) {
                putenv($name);
            } else {
                putenv($name . '=' . $val);
            }
        }
        foreach ($this->usageIds as $id) {
            $this->dbx->table('growth_api_usage')->where('id', $id)->delete();
        }
        foreach ($this->scoreIds as $id) {
            $this->dbx->table('market_score_evidence')->where('score_id', $id)->delete();
            $this->dbx->table('market_scores')->where('id', $id)->delete();
        }
        foreach ($this->runIds as $id) {
            $this->dbx->table('research_runs')->where('id', $id)->delete();
        }
        foreach ($this->jobIds as $id) {
            $this->dbx->table('growth_jobs')->where('id', $id)->delete();
        }
        foreach ($this->budgetIds as $id) {
            $this->dbx->table('growth_api_usage')->where('day_budget_id', $id)->delete();
            $this->dbx->table('growth_api_usage')->where('month_budget_id', $id)->delete();
            $this->dbx->table('growth_api_budgets')->where('id', $id)->delete();
        }
        foreach ($this->marketIds as $id) {
            $this->dbx->table('research_evidence')->where('market_id', $id)->delete();
            $this->dbx->table('market_keywords')->where('market_id', $id)->delete();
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

    private function setEnv(string $name, string $value): void
    {
        putenv($name . '=' . $value);
    }

    private function clearEnv(string $name): void
    {
        putenv($name);
    }

    // ------------------------------------------------- pure adapter tests --

    public function testKeywordAdapterParsesVolumeAndCpc(): void
    {
        $this->setEnv('DATAFORSEO_LOGIN', 'test');
        $this->setEnv('DATAFORSEO_PASSWORD', 'test');

        $fake = static function (string $method, string $url, array $opts): array {
            return ['code' => 200, 'body' => json_encode([
                'cost'  => 0.15,
                'tasks' => [['result' => [
                    ['keyword' => 'maid service austin', 'search_volume' => 1300, 'cpc' => 4.25, 'competition' => 0.6],
                    ['keyword' => 'house cleaning austin', 'search_volume' => 2400, 'cpc' => null],
                ]]],
            ])];
        };
        $adapter = new KeywordVolumeAdapter($fake);
        $result  = $adapter->collect([
            'service_name' => 'House Cleaning',
            'city'         => 'Austin',
            'state_code'   => 'TX',
            'keywords'     => ['maid service austin', 'house cleaning austin'],
        ]);

        $this->assertSame('ok', $result['status']);
        $this->assertSame(150000, $result['cost'], 'cost read from response, USD to micros');
        $this->assertCount(3, $result['rows'], 'two volume rows + one cpc row (second keyword has null cpc)');

        $volume = array_values(array_filter($result['rows'], static fn ($r) => $r['metric_key'] === 'search_volume'));
        $this->assertCount(2, $volume);
        $this->assertSame('demand', $volume[0]['criterion']);
        $this->assertSame(1300.0, $volume[0]['metric_value']);
        $this->assertSame('observed', $volume[0]['result_state']);

        $cpc = array_values(array_filter($result['rows'], static fn ($r) => $r['metric_key'] === 'cpc'));
        $this->assertCount(1, $cpc);
        $this->assertSame('economics', $cpc[0]['criterion']);
        $this->assertSame(4.25, $cpc[0]['metric_value']);
    }

    public function testKeywordAdapterUnconfiguredIsHonestAndFree(): void
    {
        $this->clearEnv('DATAFORSEO_LOGIN');
        $this->clearEnv('DATAFORSEO_PASSWORD');

        $called = false;
        $fake   = static function () use (&$called) {
            $called = true;
            return ['code' => 200, 'body' => '{}'];
        };
        $adapter = new KeywordVolumeAdapter($fake);
        $result  = $adapter->collect(['service_name' => 'X', 'keywords' => ['k']]);

        $this->assertSame('unconfigured', $result['status']);
        $this->assertSame(0, $result['cost'], 'unconfigured costs nothing');
        $this->assertSame([], $result['rows']);
        $this->assertFalse($called, 'no network call when unconfigured');
    }

    public function testKeywordAdapterErrorsDistinctAndNeverThrow(): void
    {
        $this->setEnv('DATAFORSEO_LOGIN', 'test');
        $this->setEnv('DATAFORSEO_PASSWORD', 'test');

        $netFail = new KeywordVolumeAdapter(static fn () => ['code' => 0, 'body' => '', 'error' => 'timeout']);
        $r1      = $netFail->collect(['keywords' => ['k']]);
        $this->assertSame('error', $r1['status']);
        $this->assertSame([], $r1['rows']);

        $http500 = new KeywordVolumeAdapter(static fn () => ['code' => 500, 'body' => 'oops']);
        $r2      = $http500->collect(['keywords' => ['k']]);
        $this->assertSame('error', $r2['status']);

        $malformed = new KeywordVolumeAdapter(static fn () => ['code' => 200, 'body' => 'not json{']);
        $r3        = $malformed->collect(['keywords' => ['k']]);
        $this->assertSame('error', $r3['status']);

        // Successful call, empty result — NOT_FOUND, not error.
        $empty = new KeywordVolumeAdapter(static fn () => ['code' => 200, 'body' => json_encode(['cost' => 0.05, 'tasks' => [['result' => []]]])]);
        $r4    = $empty->collect(['keywords' => ['k']]);
        $this->assertSame('ok', $r4['status']);
        $this->assertCount(1, $r4['rows']);
        $this->assertSame('not_found', $r4['rows'][0]['result_state']);
    }

    public function testPlacesAdapterDedupeClosedAndTruncation(): void
    {
        $this->setEnv('GOOGLE_PLACES_API_KEY', 'test');

        $fake = static function (): array {
            return ['code' => 200, 'body' => json_encode([
                'status'          => 'OK',
                'next_page_token' => 'abc123',
                'results'         => [
                    ['place_id' => 'p1', 'name' => 'A', 'business_status' => 'OPERATIONAL', 'user_ratings_total' => 100],
                    ['place_id' => 'p2', 'name' => 'B', 'business_status' => 'OPERATIONAL', 'user_ratings_total' => 60],
                    ['place_id' => 'p1', 'name' => 'A alias', 'business_status' => 'OPERATIONAL'], // duplicate
                    ['place_id' => 'p3', 'name' => 'C', 'business_status' => 'CLOSED_PERMANENTLY'],
                ],
            ])];
        };
        $adapter = new PlacesSupplyAdapter($fake);
        $result  = $adapter->collect(['service_name' => 'House Cleaning', 'geo_name' => 'Austin, TX']);

        $this->assertSame('ok', $result['status']);
        $countRow = array_values(array_filter($result['rows'], static fn ($r) => $r['metric_key'] === 'active_supplier_count'))[0];
        $this->assertSame(2.0, $countRow['metric_value'], 'duplicate collapsed, permanently-closed excluded');
        $this->assertTrue((bool) ($countRow['facts']['truncated'] ?? false), 'truncation is explicit');
        $this->assertStringContainsString('Lower bound', (string) $countRow['notes']);

        $meanRow = array_values(array_filter($result['rows'], static fn ($r) => $r['metric_key'] === 'supplier_review_count_mean'))[0];
        $this->assertSame(80.0, $meanRow['metric_value'], 'mean of 100 and 60');
    }

    public function testPlacesAdapterZeroResultsIsNotFoundNotError(): void
    {
        $this->setEnv('GOOGLE_PLACES_API_KEY', 'test');

        $fake = static fn (): array => ['code' => 200, 'body' => json_encode(['status' => 'ZERO_RESULTS', 'results' => []])];
        $result = (new PlacesSupplyAdapter($fake))->collect(['service_name' => 'House Cleaning', 'geo_name' => 'Austin, TX']);

        $this->assertSame('ok', $result['status'], 'successful API call with zero results is still ok');
        $this->assertCount(1, $result['rows']);
        $this->assertSame('not_found', $result['rows'][0]['result_state'], 'zero results is not_found — never confused with failure');
    }

    public function testPlacesAdapterApiDenialIsError(): void
    {
        $this->setEnv('GOOGLE_PLACES_API_KEY', 'test');

        $fake = static fn (): array => ['code' => 200, 'body' => json_encode(['status' => 'REQUEST_DENIED', 'error_message' => 'bad key'])];
        $result = (new PlacesSupplyAdapter($fake))->collect(['service_name' => 'House Cleaning', 'geo_name' => 'Austin, TX']);

        $this->assertSame('error', $result['status']);
        $this->assertSame([], $result['rows']);
        $this->assertStringContainsString('REQUEST_DENIED', $result['message']);
    }

    public function testSerpAdapterAggregatorShareAndIndependentCount(): void
    {
        $this->setEnv('DATAFORSEO_LOGIN', 'test');
        $this->setEnv('DATAFORSEO_PASSWORD', 'test');

        $fake = static function (): array {
            return ['code' => 200, 'body' => json_encode([
                'cost'  => 0.002,
                'tasks' => [['result' => [['items' => [
                    ['type' => 'organic', 'domain' => 'yelp.com'],
                    ['type' => 'organic', 'domain' => 'thumbtack.com'],
                    ['type' => 'organic', 'domain' => 'austinmaidpro.com'],
                    ['type' => 'paid', 'domain' => 'ignored.com'],
                ]]]]],
            ])];
        };
        $result = (new SerpCompetitionAdapter($fake))->collect([
            'service_name' => 'House Cleaning',
            'geo_name'     => 'Austin, TX',
            'city'         => 'Austin',
            'state_code'   => 'TX',
            'keywords'     => ['maid service austin'],
        ]);

        $this->assertSame('ok', $result['status']);
        $this->assertSame(2000, $result['cost'], 'cost from response in micros');

        $ind = array_values(array_filter($result['rows'], static fn ($r) => $r['metric_key'] === 'organic_results_independent'))[0];
        $this->assertSame(1.0, $ind['metric_value'], 'one independent domain (paid ignored)');
        $this->assertSame('observed', $ind['result_state']);

        $share = array_values(array_filter($result['rows'], static fn ($r) => $r['metric_key'] === 'aggregator_share'))[0];
        $this->assertSame(round(2 / 3, 3), $share['metric_value'], 'two of three organic are aggregators');
    }

    public function testSerpAdapterNoOrganicsIsNotFoundAndHttpFailureIsError(): void
    {
        $this->setEnv('DATAFORSEO_LOGIN', 'test');
        $this->setEnv('DATAFORSEO_PASSWORD', 'test');

        $none = static fn (): array => ['code' => 200, 'body' => json_encode([
            'cost'  => 0.002,
            'tasks' => [['result' => [['items' => [['type' => 'paid', 'domain' => 'x.com']]]]]],
        ])];
        $r1 = (new SerpCompetitionAdapter($none))->collect(['keywords' => ['k'], 'service_name' => 'S', 'geo_name' => 'G']);
        $nf = array_values(array_filter($r1['rows'], static fn ($r) => $r['metric_key'] === 'organic_results_independent'))[0];
        $this->assertSame('not_found', $nf['result_state']);

        $fail = static fn (): array => ['code' => 503, 'body' => 'unavailable'];
        $r2   = (new SerpCompetitionAdapter($fail))->collect(['keywords' => ['k'], 'service_name' => 'S', 'geo_name' => 'G']);
        $this->assertSame('error', $r2['status']);
        $err = array_values(array_filter($r2['rows'], static fn ($r) => $r['result_state'] === 'error'));
        $this->assertNotEmpty($err, 'fetch failure recorded as error evidence');
    }

    // ----------------------------------------------- runner integration --

    private function makeKeywordMarket(): array
    {
        $registry = new MarketRegistry($this->dbx);
        $market   = $registry->register('Cleaning ' . $this->runKey, 'city', ['city' => 'Austin', 'state' => 'TX']);
        $this->marketIds[] = (int) $market['id'];

        $now = gmdate('Y-m-d H:i:s');
        foreach (['maid service austin', 'house cleaning austin'] as $kw) {
            $this->dbx->table('market_keywords')->insert([
                'market_id'    => (int) $market['id'],
                'keyword'      => $kw,
                'keyword_hash' => hash('sha256', mb_strtolower(trim($kw))),
                'locale'       => 'en-US',
                'intent'       => 'transactional',
                'priority'     => 'medium',
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
        }
        return $market;
    }

    // @@TESTS@@
}
