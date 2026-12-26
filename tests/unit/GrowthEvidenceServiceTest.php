<?php

namespace Tests\Unit;

use App\Services\Growth\EvidenceService;
use App\Services\Growth\MarketRegistry;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * P2.2 — evidence capture invariants: idempotent convergence, validation
 * fail-closed, not-found never masquerades as zero, manual-entry support.
 */
class GrowthEvidenceServiceTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $marketIds = [];
    private array $evidenceIds = [];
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
        $this->runKey = 'evtest-' . bin2hex(random_bytes(4));
        $this->dbx->table('users')->insert(['username' => $this->runKey, 'email' => $this->runKey . '@fixture.local']);
        $this->fixtureUserId = (int) $this->dbx->insertID();
        $this->marketIds   = [];
        $this->evidenceIds = [];
    }

    protected function tearDown(): void
    {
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

    private function makeMarket(): int
    {
        $registry = new MarketRegistry($this->dbx);
        $row      = $registry->register('Plumbing ' . $this->runKey, 'city', ['city' => 'Austin', 'state' => 'TX']);
        $this->marketIds[] = (int) $row['id'];
        return (int) $row['id'];
    }

    private function record(int $marketId, array $data): ?array
    {
        $svc = new EvidenceService($this->dbx);
        $res = $svc->record($marketId, $data);
        if ($res) {
            $this->evidenceIds[] = $res['id'];
        }
        return $res;
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'criterion'    => 'demand',
            'source_type'  => 'manual',
            'source_name'  => 'Facebook Marketplace scan',
            'metric_key'   => 'monthly_search_volume',
            'metric_value' => 1400,
            'unit'         => 'searches/month',
            'observed_at'  => '2026-12-20 10:00:00',
            'source_geo_key' => 'austin,tx',
            'confidence'   => 0.6,
            'recorded_by'  => $this->fixtureUserId,
        ], $overrides);
    }

    public function testManualEvidenceCaptureRoundTrips(): void
    {
        $marketId = $this->makeMarket();
        $res      = $this->record($marketId, $this->validPayload());

        $this->assertNotNull($res);
        $this->assertTrue($res['created']);

        $row = $this->dbx->table('research_evidence')->where('id', $res['id'])->get()->getRowArray();
        $this->assertSame('demand', $row['criterion']);
        $this->assertSame('manual', $row['source_type']);
        $this->assertSame('1400.000000', (string) $row['metric_value']);
        $this->assertSame('observed', $row['result_state']);
    }

    public function testRecaptureConvergesIdempotently(): void
    {
        $marketId = $this->makeMarket();
        $first    = $this->record($marketId, $this->validPayload());
        $second   = $this->record($marketId, $this->validPayload());

        $this->assertSame($first['id'], $second['id'], 'same observation must converge — no duplicate row');
        $this->assertFalse($second['created']);

        $count = $this->dbx->table('research_evidence')->where('market_id', $marketId)->countAllResults();
        $this->assertSame(1, $count);
    }

    public function testDistinctObservationDatesRemainDistinct(): void
    {
        $marketId = $this->makeMarket();
        $a = $this->record($marketId, $this->validPayload(['observed_at' => '2026-11-01 00:00:00']));
        $b = $this->record($marketId, $this->validPayload(['observed_at' => '2026-12-01 00:00:00']));
        $this->assertNotSame($a['id'], $b['id'], 'distinct periods are distinct observations — refresh works');
    }

    public function testValidationFailsClosed(): void
    {
        $marketId = $this->makeMarket();

        $this->assertNull($this->record($marketId, $this->validPayload(['criterion' => 'bogus'])));
        $this->assertNull($this->record($marketId, $this->validPayload(['source_type' => 'scraped_illegally'])));
        $this->assertNull($this->record($marketId, $this->validPayload(['result_state' => 'guessed'])));
        $this->assertNull($this->record($marketId, $this->validPayload(['observed_at' => 'not-a-date'])));
        $this->assertNull($this->record($marketId, $this->validPayload(['confidence' => 1.5])), 'confidence > 1 rejected');
        $this->assertNull($this->record($marketId, $this->validPayload(['source_name' => '  '])), 'anonymous evidence rejected');
    }

    public function testObservedWithoutMeasurementRejectedAsFictionShaped(): void
    {
        $marketId = $this->makeMarket();
        $res = $this->record($marketId, $this->validPayload(['metric_value' => null, 'notes' => null]));
        $this->assertNull($res, 'an "observed" row with neither value nor notes is fiction — rejected');

        // …but observed-with-notes-only IS valid (qualitative field evidence).
        $ok = $this->record($marketId, $this->validPayload([
            'metric_value' => null,
            'notes'        => 'Two providers quoted 3-week waits for water heater replacement',
            'metric_key'   => 'provider_wait_time',
        ]));
        $this->assertNotNull($ok);
    }

    public function testNotFoundNeverCountsAsObservedZero(): void
    {
        $marketId = $this->makeMarket();
        $this->record($marketId, $this->validPayload([
            'result_state' => 'not_found',
            'metric_value' => null,
            'metric_key'   => 'monthly_search_volume',
        ]));

        $svc    = new EvidenceService($this->dbx);
        $latest = $svc->latestObserved($marketId);
        $this->assertSame([], $latest, 'not_found rows must never surface as observed measurements — zero is not "no data"');
    }

    public function testLatestObservedPicksNewestPerMetric(): void
    {
        $marketId = $this->makeMarket();
        $this->record($marketId, $this->validPayload(['metric_value' => 1200, 'observed_at' => '2026-10-01 00:00:00']));
        $this->record($marketId, $this->validPayload(['metric_value' => 1400, 'observed_at' => '2026-12-01 00:00:00']));

        $svc    = new EvidenceService($this->dbx);
        $latest = $svc->latestObserved($marketId);
        $key    = 'demand|monthly_search_volume';
        $this->assertArrayHasKey($key, $latest);
        $this->assertSame('1400.000000', (string) $latest[$key]['metric_value'], 'scoring input must be the freshest observation');
    }
}
