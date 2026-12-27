<?php

namespace Tests\Unit;

use App\Services\Growth\EvidenceService;
use App\Services\Growth\KeywordIntelligence;
use App\Services\Growth\MarketRegistry;
use App\Services\Growth\MarketScoring;
use App\Services\Growth\ResearchRunner;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * P2.7 — research schedules + runs: no-overlap, dry-run purity, cancel
 * semantics, budget controls, and the gate's core invariant: on-demand and
 * scheduled runs converge on the same idempotent records.
 */
class GrowthResearchRunnerTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $marketIds = [];
    private array $runIds = [];
    private array $schedIds = [];
    private array $jobIds = [];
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
        $this->runKey = 'rrtest-' . bin2hex(random_bytes(4));
        $this->dbx->table('users')->insert(['username' => $this->runKey, 'email' => $this->runKey . '@fixture.local']);
        $this->fixtureUserId = (int) $this->dbx->insertID();
        $this->marketIds = [];
        $this->runIds    = [];
        $this->schedIds  = [];
        $this->jobIds    = [];
        $this->scoreIds  = [];
    }

    protected function tearDown(): void
    {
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
        foreach ($this->schedIds as $id) {
            $this->dbx->table('research_schedules')->where('id', $id)->delete();
        }
        foreach ($this->marketIds as $id) {
            $this->dbx->table('research_evidence')->where('market_id', $id)->delete();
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

    private function runner(): ResearchRunner
    {
        $evidence = new EvidenceService($this->dbx);
        return new ResearchRunner(
            $this->dbx,
            new MarketRegistry($this->dbx),
            new MarketScoring($this->dbx, $evidence),
            new KeywordIntelligence($this->dbx)
        );
    }

    private function trackRun(int $id): int
    {
        $this->runIds[] = $id;
        foreach ($this->dbx->table('growth_jobs')->like('payload', '"run_id":' . $id)->get()->getResultArray() as $j) {
            $this->jobIds[] = (int) $j['id'];
        }
        return $id;
    }

    private function trackScores(): void
    {
        foreach ($this->marketIds as $mid) {
            foreach ($this->dbx->table('market_scores')->where('market_id', $mid)->get()->getResultArray() as $s) {
                if (! in_array((int) $s['id'], $this->scoreIds, true)) {
                    $this->scoreIds[] = (int) $s['id'];
                }
            }
        }
    }

    // ---------------------------------------------------------- schedules --

    public function testScheduleValidationFailsClosed(): void
    {
        $runner = $this->runner();
        $this->assertNull($runner->createSchedule('', ['a' => 1], 120, 'UTC', $this->fixtureUserId), 'empty name rejected');
        $this->assertNull($runner->createSchedule('x', ['a' => 1], 30, 'UTC', $this->fixtureUserId), 'interval under 60min rejected');
        $this->assertNull($runner->createSchedule('x', ['a' => 1], 120, 'Not/AZone', $this->fixtureUserId), 'bogus timezone rejected');
        $this->assertNull($runner->createSchedule('x', [], 120, 'UTC', $this->fixtureUserId), 'empty filters rejected');

        $id = $runner->createSchedule('Daily TX scan', ['state' => 'TX'], 1440, 'UTC', $this->fixtureUserId);
        $this->assertNotNull($id);
        $this->schedIds[] = $id;

        $row = $this->dbx->table('research_schedules')->where('id', $id)->get()->getRowArray();
        $this->assertSame('0', (string) $row['enabled'], 'new schedules start DISABLED — fail closed');
        $this->assertNull($row['next_run_at']);
    }

    public function testEnableDisableReschedule(): void
    {
        $runner = $this->runner();
        $id = $runner->createSchedule('Scan ' . $this->runKey, ['state' => 'TX'], 1440, 'UTC', $this->fixtureUserId);
        $this->schedIds[] = $id;

        $this->assertTrue($runner->enableSchedule($id));
        $row = $this->dbx->table('research_schedules')->where('id', $id)->get()->getRowArray();
        $this->assertSame('1', (string) $row['enabled']);
        $this->assertNotNull($row['next_run_at'], 'enabled schedule gets an immediate first run');

        $this->assertTrue($runner->reschedule($id, '2027-01-05 04:00:00'));
        $row = $this->dbx->table('research_schedules')->where('id', $id)->get()->getRowArray();
        $this->assertSame('2027-01-05 04:00:00', $row['next_run_at']);

        $this->assertFalse($runner->reschedule($id, 'garbage'), 'malformed reschedule rejected');

        $this->assertTrue($runner->disableSchedule($id));
        $row = $this->dbx->table('research_schedules')->where('id', $id)->get()->getRowArray();
        $this->assertNull($row['next_run_at'], 'disabled schedules have no next run');
    }

    // -------------------------------------------------------------- sweep --

    public function testSweepEnqueuesDueAndSkipsOverlap(): void
    {
        $runner = $this->runner();
        $id = $runner->createSchedule('Sweep ' . $this->runKey, ['state' => 'TX'], 1440, 'UTC', $this->fixtureUserId);
        $this->schedIds[] = $id;
        $runner->enableSchedule($id);

        $first = $runner->sweepDue();
        $this->assertSame(1, $first['enqueued']);
        $this->trackSweepRunRows();

        // Run is now queued — a second sweep (even though we force next_run_at back) must skip.
        $this->dbx->table('research_schedules')->where('id', $id)->update(['next_run_at' => gmdate('Y-m-d H:i:s', time() - 60)]);
        $second = $runner->sweepDue();
        $this->assertSame(0, $second['enqueued']);
        $this->assertSame(1, $second['skipped_overlap'], 'active run must block re-enqueue — no overlap, no redundant API calls');

        // And next_run_at still advanced so a stuck run doesn't pile up.
        $row = $this->dbx->table('research_schedules')->where('id', $id)->get()->getRowArray();
        $this->assertGreaterThan(gmdate('Y-m-d H:i:s'), $row['next_run_at']);
    }

    private function trackSweepRunRows(): void
    {
        foreach ($this->schedIds as $sid) {
            foreach ($this->dbx->table('research_runs')->where('schedule_id', $sid)->get()->getResultArray() as $r) {
                $rid = (int) $r['id'];
                if (! in_array($rid, $this->runIds, true)) {
                    $this->trackRun($rid);
                }
            }
        }
    }

    // --------------------------------------------------------- manual runs --

    public function testManualRunDedupesDoubleClicks(): void
    {
        $runner  = $this->runner();
        $registry = new MarketRegistry($this->dbx);
        $market  = $registry->register('Plumbing ' . $this->runKey, 'city', ['city' => 'Austin', 'state' => 'TX']);
        $this->marketIds[] = (int) $market['id'];

        $filters = ['sources' => []];
        $first  = $runner->requestRun((int) $market['id'], $filters, $this->fixtureUserId);
        $second = $runner->requestRun((int) $market['id'], $filters, $this->fixtureUserId);

        $this->trackRun($first['id']);
        $this->assertTrue($first['created']);
        $this->assertFalse($second['created']);
        $this->assertTrue($second['overlap'], 'double-submit converges on the active run');
        $this->assertSame($first['id'], $second['id']);
    }

    public function testCancelOnlyTouchesQueuedRuns(): void
    {
        $runner  = $this->runner();
        $registry = new MarketRegistry($this->dbx);
        $market  = $registry->register('Plumbing ' . $this->runKey, 'city', ['city' => 'Georgetown', 'state' => 'TX']);
        $this->marketIds[] = (int) $market['id'];

        $res = $runner->requestRun((int) $market['id'], [], $this->fixtureUserId);
        $this->trackRun($res['id']);

        $this->assertTrue($runner->cancelRun($res['id']), 'queued run cancellable');
        $this->assertFalse($runner->cancelRun($res['id']), 'already-cancelled is not re-cancellable');
    }

    // --------------------------------------------------- execution + gate --

    public function testManualAndScheduledRunsConvergeOnSameRecords(): void
    {
        // GATE: on-demand and scheduled runs converge on the same idempotent records.
        $runner = $this->runner();
        $candidates = ['candidates' => [
            ['service' => 'Plumbing ' . $this->runKey, 'geo_type' => 'city', 'geo' => ['city' => 'Round Rock', 'state' => 'TX']],
        ]];

        // Scheduled path: sweep-driven run.
        $schedId = $runner->createSchedule('Gate ' . $this->runKey, $candidates, 1440, 'UTC', $this->fixtureUserId);
        $this->schedIds[] = $schedId;
        $runner->enableSchedule($schedId);
        $runner->sweepDue();
        $this->trackSweepRunRows();
        $schedRunId = end($this->runIds);
        $runner->execute($schedRunId);
        $this->trackScores();

        $marketsAfterScheduled = $this->dbx->table('markets')->like('service_key', strtolower('plumbing-' . $this->runKey))->countAllResults();
        $this->assertSame(1, $marketsAfterScheduled, 'scheduled run registers the candidate market exactly once');
        foreach ($this->dbx->table('markets')->like('service_key', strtolower('plumbing-' . $this->runKey))->get()->getResultArray() as $m) {
            if (! in_array((int) $m['id'], $this->marketIds, true)) {
                $this->marketIds[] = (int) $m['id'];
            }
        }

        // On-demand path: same candidates, manual trigger.
        $manual = $runner->requestRun(null, $candidates, $this->fixtureUserId);
        $this->trackRun($manual['id']);
        $runner->execute($manual['id']);
        $this->trackScores();

        $marketsAfterManual = $this->dbx->table('markets')->like('service_key', strtolower('plumbing-' . $this->runKey))->countAllResults();
        $this->assertSame(1, $marketsAfterManual, 'manual run must CONVERGE on the same market row — no duplicate');

        $marketRow = $this->dbx->table('markets')->like('service_key', strtolower('plumbing-' . $this->runKey))->get()->getRowArray();
        $this->assertSame('discovered', $marketRow['status'], 'convergence must never reset lifecycle');
    }

    public function testDryRunWritesNothing(): void
    {
        $runner = $this->runner();
        $candidates = ['candidates' => [
            ['service' => 'DryRun ' . $this->runKey, 'geo_type' => 'city', 'geo' => ['city' => 'Dryville', 'state' => 'TX']],
        ]];

        $res = $runner->requestRun(null, $candidates, $this->fixtureUserId);
        $this->trackRun($res['id']);

        $before = $this->dbx->table('markets')->countAllResults();
        $runner->execute($res['id'], true);

        $after = $this->dbx->table('markets')->countAllResults();
        $this->assertSame($before, $after, 'dry-run registers no markets');

        $row = $this->dbx->table('research_runs')->where('id', $res['id'])->get()->getRowArray();
        $this->assertSame('queued', $row['status'], 'dry-run does not even mutate the run row');
        $this->assertNull($row['source_summary']);
    }

    public function testRunWithMissingDataLandsPartialNotComplete(): void
    {
        // A market with no evidence → all criteria unknown → partial, visibly.
        $runner   = $this->runner();
        $registry = new MarketRegistry($this->dbx);
        $market   = $registry->register('Plumbing ' . $this->runKey, 'city', ['city' => 'Leander', 'state' => 'TX']);
        $this->marketIds[] = (int) $market['id'];

        $res = $runner->requestRun((int) $market['id'], [], $this->fixtureUserId);
        $this->trackRun($res['id']);
        $status = $runner->execute($res['id']);
        $this->trackScores();

        $this->assertSame('partial', $status, 'evidence-free markets must surface as partial — never silently complete');

        $row    = $this->dbx->table('research_runs')->where('id', $res['id'])->get()->getRowArray();
        $summary = json_decode((string) $row['source_summary'], true);
        $this->assertNotEmpty($summary['missing_data'], 'missing criteria enumerated for the reviewer');
        $criteria = array_column($summary['missing_data'], 'criterion');
        $this->assertContains('demand', $criteria);
        $this->assertContains('unmet_need', $criteria);
    }

    public function testRunTargetingNothingRejected(): void
    {
        $runner = $this->runner();
        $this->assertNull($runner->requestRun(null, [], $this->fixtureUserId), 'a run must target a market or filters');
        $this->assertNull($runner->requestRun(999999, [], $this->fixtureUserId), 'nonexistent market rejected');
    }
}
