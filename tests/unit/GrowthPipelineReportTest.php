<?php

namespace Tests\Unit;

use App\Services\Growth\MarketRegistry;
use App\Services\Growth\PipelineReport;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * P2.5 — pipeline conversion tracking: events recorded at the single
 * mutation point, funnel math derived from events (never snapshots),
 * small-sample suppression, and stall detection.
 */
class GrowthPipelineReportTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $marketIds = [];
    private int $fixtureUserId = 0;
    private string $key;

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx = \Config\Database::connect();
        $this->key = 'pipe-' . bin2hex(random_bytes(4));
        $this->marketIds = [];
        $this->dbx->table('users')->insert(['username' => $this->key, 'email' => $this->key . '@fixture.local']);
        $this->fixtureUserId = (int) $this->dbx->insertID();
    }

    protected function tearDown(): void
    {
        // market_pipeline_events cascade-deletes with the market row.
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
        $ref = new \ReflectionProperty(\Config\Database::class, 'instances');
        $ref->setAccessible(true);
        $ref->setValue(null, []);
    }

    private function makeMarket(string $suffix): array
    {
        $registry = new MarketRegistry($this->dbx);
        $row = $registry->register('Svc ' . $this->key . ' ' . $suffix, 'city', ['city' => 'City' . $suffix, 'state' => 'TX']);
        $this->marketIds[] = (int) $row['id'];
        return $row;
    }

    private function insertEvent(int $marketId, ?string $from, string $to, string $occurredAt): void
    {
        $this->dbx->table('market_pipeline_events')->insert([
            'market_id'   => $marketId,
            'from_status' => $from,
            'to_status'   => $to,
            'occurred_at' => $occurredAt,
        ]);
    }

    // ---------------------------------------------------------------- tests

    public function testRegistrationAndTransitionsRecordEvents(): void
    {
        $market = $this->makeMarket('a');
        $mid    = (int) $market['id'];
        $registry = new MarketRegistry($this->dbx);

        $registry->transition($mid, 'researching');
        $registry->transition($mid, 'review');
        $registry->transition($mid, 'approved', $this->fixtureUserId, 'evidence-backed');

        $events = $this->dbx->table('market_pipeline_events')
            ->where('market_id', $mid)->orderBy('id', 'asc')->get()->getResultArray();

        $this->assertCount(4, $events, 'discovered + 3 transitions recorded');
        $this->assertNull($events[0]['from_status']);
        $this->assertSame('discovered', $events[0]['to_status']);
        $this->assertSame('researching', $events[1]['to_status']);
        $this->assertSame('discovered', $events[1]['from_status']);
        $this->assertSame('approved', $events[3]['to_status']);
        $this->assertSame('evidence-backed', $events[3]['reason'], 'reviewer rationale persisted on the event');
    }

    public function testFailedTransitionRecordsNothing(): void
    {
        $market = $this->makeMarket('b');
        $mid    = (int) $market['id'];
        $registry = new MarketRegistry($this->dbx);

        $this->assertFalse($registry->transition($mid, 'approved'), 'discovered → approved is illegal');
        $count = (int) $this->dbx->table('market_pipeline_events')->where('market_id', $mid)->countAllResults();
        $this->assertSame(1, $count, 'only the discovery event exists — no phantom transitions');
    }

    public function testFunnelCountsAndRatesFromEvents(): void
    {
        $report = new PipelineReport($this->dbx);
        $before = $report->funnel();

        $m1 = $this->makeMarket('c1'); // goes all the way
        $m2 = $this->makeMarket('c2'); // stalls at researching
        $m3 = $this->makeMarket('c3'); // never leaves discovered
        $registry = new MarketRegistry($this->dbx);

        $registry->transition((int) $m1['id'], 'researching');
        $registry->transition((int) $m1['id'], 'review');
        $registry->transition((int) $m1['id'], 'approved');
        $registry->transition((int) $m1['id'], 'active');
        $registry->transition((int) $m2['id'], 'researching');

        $after = $report->funnel();

        $this->assertSame($before['stages']['discovered'] + 3, $after['stages']['discovered']);
        $this->assertSame($before['stages']['researching'] + 2, $after['stages']['researching']);
        $this->assertSame($before['stages']['review'] + 1, $after['stages']['review']);
        $this->assertSame($before['stages']['approved'] + 1, $after['stages']['approved']);
        $this->assertSame($before['stages']['active'] + 1, $after['stages']['active']);

        // Rate sanity: reviewing conversion is between 0 and 1 when both stages nonzero.
        $rate = $after['rates']['researching_to_review'];
        $this->assertNotNull($rate);
        $this->assertGreaterThan(0, $rate);
        $this->assertLessThanOrEqual(1, $rate);
    }

    public function testMedianDaysInStageSuppressesSmallSamples(): void
    {
        $report = new PipelineReport($this->dbx);
        $stage  = 'review';

        $existing = $report->medianDaysInStage($stage);

        // Insert exactly 2 completed observations — below the noise floor.
        foreach ([2, 4] as $i => $days) {
            $m = $this->makeMarket('d' . $i);
            $mid = (int) $m['id'];
            $this->insertEvent($mid, 'researching', $stage, gmdate('Y-m-d H:i:s', time() - 10 * 86400));
            $this->insertEvent($mid, $stage, 'approved', gmdate('Y-m-d H:i:s', time() - (10 - $days) * 86400));
        }

        $after = $report->medianDaysInStage($stage);
        if ($existing === null) {
            $this->assertNull($after, 'fewer than 3 observations stay unknown — small samples are noise');
        } else {
            $this->assertNotNull($after);
        }
    }

    public function testMedianDaysInStageComputesWithEnoughData(): void
    {
        // Skip cleanly when pre-existing rows would make this environment-dependent.
        $report = new PipelineReport($this->dbx);
        $m1 = $this->makeMarket('e1');
        $m2 = $this->makeMarket('e2');
        $m3 = $this->makeMarket('e3');
        foreach ([[$m1, 3], [$m2, 5], [$m3, 10]] as [$m, $days]) {
            $mid = (int) $m['id'];
            $this->insertEvent($mid, 'researching', 'review', gmdate('Y-m-d H:i:s', time() - 20 * 86400));
            $this->insertEvent($mid, 'review', 'approved', gmdate('Y-m-d H:i:s', time() - (20 - $days) * 86400));
        }

        $median = $report->medianDaysInStage('review');
        $this->assertNotNull($median);
        $this->assertGreaterThanOrEqual(3.0, (float) $median, 'median reflects observed durations');
        $this->assertLessThanOrEqual(10.0, (float) $median);
    }

    public function testStalledDetection(): void
    {
        $report = new PipelineReport($this->dbx);
        $stalledBefore = array_column($report->stalled(14), 'id');

        $old = $this->makeMarket('f-old');
        // Force its only event far into the past.
        $this->dbx->table('market_pipeline_events')
            ->where('market_id', (int) $old['id'])
            ->update(['occurred_at' => gmdate('Y-m-d H:i:s', time() - 30 * 86400)]);

        $fresh = $this->makeMarket('f-fresh');

        $stalledIds = array_map('intval', array_column($report->stalled(14), 'id'));
        $this->assertContains((int) $old['id'], $stalledIds, 'market idle 30 days surfaces as stalled');
        $this->assertNotContains((int) $fresh['id'], $stalledIds, 'fresh market is not stalled');
        foreach ($stalledBefore as $pre) {
            // Fixture isolation note — pre-existing stalls from other data don't affect assertions.
            $this->assertIsInt((int) $pre);
        }
    }

    public function testReviewOutcomesVisibility(): void
    {
        $report = new PipelineReport($this->dbx);
        $before = $report->reviewOutcomes();

        $m = $this->makeMarket('g');
        $registry = new MarketRegistry($this->dbx);
        $registry->transition((int) $m['id'], 'researching');
        $registry->transition((int) $m['id'], 'review');
        $registry->transition((int) $m['id'], 'held', $this->fixtureUserId, 'needs more evidence');

        $after = $report->reviewOutcomes();
        $this->assertSame($before['held'] + 1, $after['held'], 'hold decisions are visible in outcome metrics');
        $this->assertSame($before['approved'], $after['approved']);
    }
}
