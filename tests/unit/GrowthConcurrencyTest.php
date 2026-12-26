<?php

namespace Tests\Unit;

use App\Services\Growth\ApiBudget;
use App\Services\Growth\JobQueue;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * True-concurrency verification on real MariaDB per the Phase 1 gate:
 * parallel OS processes with independent connections race the actual
 * service code. Asserts the contract invariants hold under real InnoDB
 * row-lock contention — exactly-once job claims, no budget overspend,
 * and single-row idempotent enqueue.
 *
 * Workers align on a start barrier so the race window is sharp.
 */
class GrowthConcurrencyTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $jobIds = [];
    private array $usageIds = [];
    private array $budgetKeys = [];
    private string $runKey;

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx        = Database::connect();
        $this->runKey     = 'conc-' . bin2hex(random_bytes(6));
        $this->jobIds     = [];
        $this->usageIds   = [];
        $this->budgetKeys = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->jobIds as $id) {
            $this->dbx->table('growth_jobs')->where('id', $id)->delete();
        }
        foreach ($this->usageIds as $id) {
            $this->dbx->table('growth_api_usage')->where('id', $id)->delete();
        }
        foreach ($this->budgetKeys as $key) {
            $this->dbx->table('growth_api_budgets')->where('integration', $key)->delete();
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

    /**
     * Spawn N parallel worker processes aligned on a start barrier ~1s out.
     *
     * @return array<int,string> worker outputs keyed by worker index
     */
    private function spawnWorkers(array $argvSuffixes, float $startTs): array
    {
        $worker    = HOMEPATH . 'tests/concurrency/worker.php';
        $processes = [];
        $pipes     = [];

        foreach ($argvSuffixes as $i => $suffix) {
            $cmd = implode(' ', array_map('escapeshellarg', array_merge([PHP_BINARY, $worker], $suffix)));
            $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $p, HOMEPATH);
            $this->assertIsResource($proc, "worker {$i} failed to launch");
            $processes[$i] = $proc;
            $pipes[$i]     = $p;
        }

        $outputs = [];
        foreach ($processes as $i => $proc) {
            $out = stream_get_contents($pipes[$i][1]);
            $err = stream_get_contents($pipes[$i][2]);
            fclose($pipes[$i][1]);
            fclose($pipes[$i][2]);
            proc_close($proc);
            $outputs[$i] = (string) $out . (string) $err;
        }

        return $outputs;
    }

    public function testParallelJobClaimsAreExactlyOnce(): void
    {
        // Seed 12 jobs — small enough for CI speed, enough for contention.
        $queue = new JobQueue($this->dbx, 30);
        for ($i = 0; $i < 12; $i++) {
            $id = $queue->enqueue('conc.test', ['i' => $i], $this->runKey . ':job' . $i);
            $this->jobIds[] = $id;
        }

        $startTs = microtime(true) + 1.0;
        $suffixes = [];
        for ($w = 0; $w < 4; $w++) {
            $suffixes[] = ['claim', (string) $startTs, 'w' . $w, '12'];
        }
        $outputs = $this->spawnWorkers($suffixes, $startTs);

        // Collect all CLAIMED lines across workers.
        $claimedJobs = [];
        $errors      = [];
        foreach ($outputs as $out) {
            foreach (explode("\n", $out) as $line) {
                if (preg_match('/^CLAIMED (\d+)/', $line, $m)) {
                    $claimedJobs[] = (int) $m[1];
                } elseif (str_starts_with($line, 'ERROR')) {
                    $errors[] = $line;
                }
            }
        }

        $this->assertSame([], $errors, 'workers errored: ' . implode('; ', $errors));
        $this->assertCount(12, $claimedJobs, 'every job claimed exactly once in aggregate');
        $this->assertSame(12, count(array_unique($claimedJobs)), 'NO job may be claimed by two workers');

        // Each job was claimed once (attempts=1) and completed.
        foreach ($this->jobIds as $id) {
            $row = $this->dbx->table('growth_jobs')->where('id', $id)->get()->getRowArray();
            $this->assertSame(1, (int) $row['attempts'], "job {$id} attempts must be exactly 1 — no double-claim");
            $this->assertSame('done', $row['status']);
        }
    }

    public function testParallelBudgetReservationsNeverOverspend(): void
    {
        // Cap: exactly 5 reservations of 100k micros fit (500k cap).
        $budget      = new ApiBudget($this->dbx);
        $integration = $this->runKey;
        $this->budgetKeys[] = $integration;
        $budget->ensureBudgets($integration, 500_000, 500_000);

        $startTs  = microtime(true) + 1.0;
        $suffixes = [];
        for ($w = 0; $w < 4; $w++) {
            // 4 workers × 3 attempts = 12 reservation attempts for 5 slots.
            $suffixes[] = ['reserve', (string) $startTs, $integration, '100000', '3'];
        }
        $outputs = $this->spawnWorkers($suffixes, $startTs);

        $reserved = 0;
        $errors   = [];
        foreach ($outputs as $out) {
            foreach (explode("\n", $out) as $line) {
                if (str_starts_with($line, 'RESERVED')) {
                    $reserved++;
                } elseif (str_starts_with($line, 'ERROR')) {
                    $errors[] = $line;
                }
            }
        }

        $this->assertSame([], $errors, 'workers errored: ' . implode('; ', $errors));
        $this->assertSame(5, $reserved, 'exactly the affordable number of reservations must succeed — no more, no less');

        // Track usage rows for cleanup.
        $rows = $this->dbx->table('growth_api_usage')->where('integration', $integration)->get()->getResultArray();
        foreach ($rows as $row) {
            $this->usageIds[] = (int) $row['id'];
        }
        $this->assertCount(5, $rows);

        // Invariant: committed reservations exactly at cap, never beyond.
        $day = $this->dbx->table('growth_api_budgets')
            ->where('integration', $integration)->where('period_type', 'day')->get()->getRowArray();
        $this->assertSame(500_000, (int) $day['reserved_micros'], 'reserved total must equal exactly the cap — atomic no-overspend');
        $this->assertLessThanOrEqual((int) $day['limit_micros'], (int) $day['reserved_micros'] + (int) $day['spent_micros']);
    }

    public function testParallelEnqueueSameKeyCreatesOneRow(): void
    {
        $startTs  = microtime(true) + 1.0;
        $key      = $this->runKey . ':raced-key';
        $suffixes = [];
        for ($w = 0; $w < 6; $w++) {
            $suffixes[] = ['enqueue', (string) $startTs, $key];
        }
        $outputs = $this->spawnWorkers($suffixes, $startTs);

        $inserted = 0;
        $dups     = 0;
        $errors   = [];
        foreach ($outputs as $out) {
            foreach (explode("\n", $out) as $line) {
                if (preg_match('/^ENQUEUED (\d+)$/', trim($line))) {
                    $inserted++;
                } elseif (str_starts_with(trim($line), 'ENQUEUED dup')) {
                    $dups++;
                } elseif (str_starts_with($line, 'ERROR')) {
                    $errors[] = $line;
                }
            }
        }

        $this->assertSame([], $errors, 'workers errored: ' . implode('; ', $errors));
        $this->assertSame(1, $inserted, 'exactly one of six racing enqueues may insert');
        $this->assertSame(5, $dups, 'the other five must dedupe cleanly — no exceptions escaping');

        $count = $this->dbx->table('growth_jobs')
            ->where('idempotency_key', hash('sha256', $key))
            ->countAllResults();
        $this->assertSame(1, $count, 'exactly one durable row for the logical job');

        // Cleanup the raced row.
        $row = $this->dbx->table('growth_jobs')->where('idempotency_key', hash('sha256', $key))->get()->getRowArray();
        if ($row) {
            $this->jobIds[] = (int) $row['id'];
        }
    }
}
