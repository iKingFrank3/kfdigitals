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

        // Self-heal residue from interrupted prior runs: budget rows collide
        // on the integration+period unique key, market rows chain through FKs.
        $residue = array_column(
            $this->dbx->table('markets')->select('id')->like('service_name', 'Cleaning adptest-', 'after')->get()->getResultArray(),
            'id'
        );
        if ($residue !== []) {
            $staleScores = array_column(
                $this->dbx->table('market_scores')->select('id')->whereIn('market_id', $residue)->get()->getResultArray(),
                'id'
            );
            if ($staleScores !== []) {
                $this->dbx->table('market_score_evidence')->whereIn('score_id', $staleScores)->delete();
            }
            $this->dbx->table('market_scores')->whereIn('market_id', $residue)->delete();
            $this->dbx->table('research_evidence')->whereIn('market_id', $residue)->delete();
            $this->dbx->table('market_keywords')->whereIn('market_id', $residue)->delete();
            $this->dbx->table('research_runs')->whereIn('market_id', $residue)->delete();
            $this->dbx->table('market_composite_scores')->whereIn('market_id', $residue)->delete();
            $this->dbx->table('markets')->whereIn('id', $residue)->delete();
        }
        $this->dbx->table('growth_api_usage')->whereIn('integration', ['keyword_api', 'places_api', 'serp_api'])->delete();
        $this->dbx->table('growth_api_budgets')->whereIn('integration', ['keyword_api', 'places_api', 'serp_api'])->delete();
        $this->dbx->table('users')->like('username', 'adptest-', 'after')->delete();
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
            $this->dbx->table('research_evidence')->where('run_id', $id)->delete();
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
            $this->dbx->table('market_composite_scores')->where('market_id', $id)->delete();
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

    private function makeBudgets(string $integration, int $limitMicros = 100000000): void
    {
        $now = gmdate('Y-m-d H:i:s');
        foreach ([['day', gmdate('Y-m-d')], ['month', gmdate('Y-m-01')]] as [$type, $start]) {
            $this->dbx->table('growth_api_budgets')->insert([
                'integration'  => $integration,
                'period_type'  => $type,
                'period_start' => $start,
                'limit_micros' => $limitMicros,
                'updated_at'   => $now,
            ]);
            $this->budgetIds[] = (int) $this->dbx->insertID();
        }
    }

    private function fakeKeywordTransport(): callable
    {
        return static fn (): array => ['code' => 200, 'body' => json_encode([
            'cost'  => 0.10,
            'tasks' => [['result' => [
                ['keyword' => 'maid service austin', 'search_volume' => 1300, 'cpc' => 4.25],
            ]]],
        ])];
    }

    private function runnerWith(array $transports): ResearchRunner
    {
        $evidence = new EvidenceService($this->dbx);
        return new ResearchRunner(
            $this->dbx,
            new MarketRegistry($this->dbx),
            new MarketScoring($this->dbx, $evidence),
            new KeywordIntelligence($this->dbx),
            new AdapterRegistry($transports)
        );
    }

    private function trackUsageRows(): void
    {
        foreach ($this->dbx->table('growth_api_usage')->get()->getResultArray() as $u) {
            $id = (int) $u['id'];
            if (! in_array($id, $this->usageIds, true)) {
                $this->usageIds[] = $id;
            }
        }
    }

    private function trackScoresFor(int $marketId): void
    {
        foreach ($this->dbx->table('market_scores')->where('market_id', $marketId)->get()->getResultArray() as $s) {
            if (! in_array((int) $s['id'], $this->scoreIds, true)) {
                $this->scoreIds[] = (int) $s['id'];
            }
        }
    }

    public function testRunCollectsEvidenceAndSettlesActualCost(): void
    {
        $this->setEnv('DATAFORSEO_LOGIN', 'test');
        $this->setEnv('DATAFORSEO_PASSWORD', 'test');
        $this->makeBudgets('keyword_api');
        $market = $this->makeKeywordMarket();
        $runner = $this->runnerWith(['keyword_api' => $this->fakeKeywordTransport()]);

        $res = $runner->requestRun((int) $market['id'], ['sources' => ['keyword_api']], $this->fixtureUserId, 'manual', false);
        $this->runIds[] = (int) $res['id'];
        $runner->execute((int) $res['id'], false);
        $this->trackUsageRows();
        $this->trackScoresFor((int) $market['id']);

        $rows = $this->dbx->table('research_evidence')
            ->where('market_id', (int) $market['id'])->where('run_id', (int) $res['id'])
            ->get()->getResultArray();
        $this->assertNotEmpty($rows, 'run captured evidence rows');

        $volume = array_values(array_filter($rows, static fn ($r) => $r['metric_key'] === 'search_volume'));
        $this->assertNotEmpty($volume);
        $this->assertSame('observed', $volume[0]['result_state']);
        $this->assertSame('keyword_api', $volume[0]['source_type']);

        $usage = $this->dbx->table('growth_api_usage')->where('integration', 'keyword_api')
            ->orderBy('id', 'desc')->limit(1)->get()->getRowArray();
        $this->assertNotNull($usage, 'budget usage row exists');
        $this->assertSame('success', $usage['status']);
        $this->assertSame(100000, (int) $usage['actual_micros'], 'settled with actual cost, not estimate');

        $run     = $this->dbx->table('research_runs')->where('id', (int) $res['id'])->get()->getRowArray();
        $summary = json_decode((string) $run['source_summary'], true);
        $srcEntry = array_values(array_filter($summary['sources'], static fn ($s) => ($s['source'] ?? '') === 'keyword_api'))[0];
        $this->assertSame('captured', $srcEntry['reason']);
        $this->assertGreaterThanOrEqual(1, $srcEntry['rows']);
    }

    public function testReexecuteConvergesNoDuplicateEvidence(): void
    {
        $this->setEnv('DATAFORSEO_LOGIN', 'test');
        $this->setEnv('DATAFORSEO_PASSWORD', 'test');
        $this->makeBudgets('keyword_api');
        $market = $this->makeKeywordMarket();
        $runner = $this->runnerWith(['keyword_api' => $this->fakeKeywordTransport()]);

        $res = $runner->requestRun((int) $market['id'], ['sources' => ['keyword_api']], $this->fixtureUserId, 'manual', false);
        $this->runIds[] = (int) $res['id'];
        $runner->execute((int) $res['id'], false);
        $runner->execute((int) $res['id'], false); // replay same run — worker retry scenario
        $this->trackUsageRows();
        $this->trackScoresFor((int) $market['id']);

        // Pipeline shape: one raw volume row + one raw cpc row from the
        // adapter, plus one derived monthly_search_volume + one derived
        // cpc_high_cents row from the aggregator. ANY duplication on replay
        // — raw or derived — pushes one of these counts past 1.
        $rows = $this->dbx->table('research_evidence')->where('market_id', (int) $market['id'])->get()->getResultArray();
        $byMetric = [];
        foreach ($rows as $row) {
            $byMetric[$row['metric_key']] = ($byMetric[$row['metric_key']] ?? 0) + 1;
        }
        foreach (['search_volume', 'cpc', 'monthly_search_volume', 'cpc_high_cents'] as $key) {
            $this->assertSame(1, $byMetric[$key] ?? 0, "exactly one {$key} row — no duplicates on replay");
        }
    }

    public function testUnconfiguredSourceReportsHonestPartial(): void
    {
        $this->clearEnv('DATAFORSEO_LOGIN');
        $this->clearEnv('DATAFORSEO_PASSWORD');
        $market = $this->makeKeywordMarket();
        $runner = $this->runnerWith([]);

        $res = $runner->requestRun((int) $market['id'], ['sources' => ['keyword_api']], $this->fixtureUserId, 'manual', false);
        $this->runIds[] = (int) $res['id'];
        $runner->execute((int) $res['id'], false);
        $this->trackScoresFor((int) $market['id']);

        $usageCount = $this->dbx->table('growth_api_usage')->where('integration', 'keyword_api')->countAllResults();
        $this->assertSame(0, $usageCount, 'unconfigured source never reserves budget');

        $evidenceCount = $this->dbx->table('research_evidence')->where('market_id', (int) $market['id'])->countAllResults();
        $this->assertSame(0, $evidenceCount, 'unconfigured source writes no evidence');

        $run     = $this->dbx->table('research_runs')->where('id', (int) $res['id'])->get()->getRowArray();
        $summary = json_decode((string) $run['source_summary'], true);
        $entry   = array_values(array_filter($summary['sources'], static fn ($s) => ($s['source'] ?? '') === 'keyword_api'))[0];
        $this->assertSame('unconfigured', $entry['reason'], 'honest about why data is missing');
    }

    public function testBudgetDeniedSkipsAdapterCalls(): void
    {
        $this->setEnv('DATAFORSEO_LOGIN', 'test');
        $this->setEnv('DATAFORSEO_PASSWORD', 'test');
        $this->makeBudgets('keyword_api', 1); // 1 micro — reserve of 100k must fail
        $market = $this->makeKeywordMarket();

        $called = false;
        $fake   = function () use (&$called) {
            $called = true;
            return ['code' => 200, 'body' => '{}'];
        };
        $runner = $this->runnerWith(['keyword_api' => $fake]);

        $res = $runner->requestRun((int) $market['id'], ['sources' => ['keyword_api']], $this->fixtureUserId, 'manual', false);
        $this->runIds[] = (int) $res['id'];
        $runner->execute((int) $res['id'], false);
        $this->trackScoresFor((int) $market['id']);

        $this->assertFalse($called, 'no API call when budget denied');
        $run     = $this->dbx->table('research_runs')->where('id', (int) $res['id'])->get()->getRowArray();
        $summary = json_decode((string) $run['source_summary'], true);
        $entry   = array_values(array_filter($summary['sources'], static fn ($s) => ($s['source'] ?? '') === 'keyword_api'))[0];
        $this->assertFalse($entry['allowed']);
        $this->assertSame('budget_denied', $entry['reason']);
    }

    public function testDryRunNeverCallsAdaptersNorReserves(): void
    {
        $this->setEnv('DATAFORSEO_LOGIN', 'test');
        $this->setEnv('DATAFORSEO_PASSWORD', 'test');
        $this->makeBudgets('keyword_api');
        $market = $this->makeKeywordMarket();

        $called = false;
        $fake   = function () use (&$called) {
            $called = true;
            return ['code' => 200, 'body' => '{}'];
        };
        $runner = $this->runnerWith(['keyword_api' => $fake]);

        $res = $runner->requestRun((int) $market['id'], ['sources' => ['keyword_api']], $this->fixtureUserId, 'manual', false);
        $runner->execute((int) $res['id'], true); // dry
        $this->dbx->table('research_runs')->where('id', (int) $res['id'])->delete();

        $this->assertFalse($called, 'dry run never calls adapters');
        $usageCount = $this->dbx->table('growth_api_usage')->where('integration', 'keyword_api')->countAllResults();
        $this->assertSame(0, $usageCount, 'dry run never reserves budget');
    }
}

