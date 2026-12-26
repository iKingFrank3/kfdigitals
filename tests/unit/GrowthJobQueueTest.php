<?php

namespace Tests\Unit;

use App\Services\Growth\JobQueue;
use App\Services\Growth\JobWorker;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * JobQueue semantics per contract: idempotent enqueue, atomic exactly-once
 * claim, token-guarded completion, backoff retry, dead-letter, and
 * stale-lease crash recovery. Runs against the dev MariaDB — real InnoDB
 * row locking, not a mock.
 */
class GrowthJobQueueTest extends CIUnitTestCase
{
    private $dbx;
    private JobQueue $queue;
    private array $testsCfg = [];
    private array $jobIds = [];
    private string $runKey;

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx    = Database::connect();
        $this->queue  = new JobQueue($this->dbx, 1); // 1-second leases for fast recovery tests
        $this->runKey = 'jqtest-' . bin2hex(random_bytes(6));
        $this->jobIds = [];

        // Isolation: test-namespace rows are definitionally test artifacts —
        // sweep residue from interrupted past runs so claim ordering is
        // deterministic. Real job types (research.run etc.) are never touched;
        // every claim below is type-scoped so foreign rows are invisible.
        $this->dbx->table('growth_jobs')->like('job_type', 'test.', 'after')->delete();
    }

    protected function tearDown(): void
    {
        foreach ($this->jobIds as $id) {
            $this->dbx->table('growth_jobs')->where('id', $id)->delete();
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

    private function track(?int $id): ?int
    {
        if ($id) {
            $this->jobIds[] = $id;
        }
        return $id;
    }

    public function testEnqueueIsIdempotent(): void
    {
        $first  = $this->track($this->queue->enqueue('test.type', ['k' => 1], $this->runKey . ':dup'));
        $second = $this->queue->enqueue('test.type', ['k' => 1], $this->runKey . ':dup');

        $this->assertNotNull($first);
        $this->assertNull($second, 'duplicate idempotency key must not create a second job');

        $count = $this->dbx->table('growth_jobs')
            ->where('idempotency_key', hash('sha256', $this->runKey . ':dup'))
            ->countAllResults();
        $this->assertSame(1, $count);
    }

    public function testClaimIsAtomicAndExactlyOnce(): void
    {
        $this->track($this->queue->enqueue('test.type', [], $this->runKey . ':claim'));

        $first  = $this->queue->claim('worker-a', 1, ['test.type']);
        $second = $this->queue->claim('worker-b', 1, ['test.type']);

        $this->assertCount(1, $first, 'first worker claims the job');
        $this->assertCount(0, $second, 'second worker must not claim the same running job');
        $this->assertSame('running', $first[0]['job']['status']);
        $this->assertSame(1, (int) $first[0]['job']['attempts']);
    }

    public function testCompleteRequiresMatchingToken(): void
    {
        $this->track($this->queue->enqueue('test.type', [], $this->runKey . ':done'));
        $claimed = $this->queue->claim('worker-a', 1, ['test.type']);
        $jobId   = (int) $claimed[0]['job']['id'];

        $this->assertFalse($this->queue->complete($jobId, 'wrong-token'), 'wrong token must not complete');
        $this->assertTrue($this->queue->complete($jobId, $claimed[0]['token']));

        $row = $this->dbx->table('growth_jobs')->where('id', $jobId)->get()->getRowArray();
        $this->assertSame('done', $row['status']);
    }

    public function testFailRetriesWithBackoffThenDies(): void
    {
        $this->track($this->queue->enqueue('test.type', [], $this->runKey . ':fail', null, 0, 2));
        $jobId = (int) $this->jobIds[0];

        // First failure — should retry (attempts=1 < max=2).
        $c1 = $this->queue->claim('worker-a', 1, ['test.type']);
        $this->assertSame('retry', $this->queue->fail($jobId, $c1[0]['token'], 'probe_error'));
        $row = $this->dbx->table('growth_jobs')->where('id', $jobId)->get()->getRowArray();
        $this->assertSame('queued', $row['status']);
        $this->assertGreaterThan(strtotime(gmdate('Y-m-d H:i:s')), strtotime((string) $row['available_at']), 'retry must be delayed by backoff');

        // Force availability and fail again — attempts=2 >= max=2 → dead.
        $this->dbx->table('growth_jobs')->set('available_at', gmdate('Y-m-d H:i:s'))->where('id', $jobId)->update();
        $c2 = $this->queue->claim('worker-a', 1, ['test.type']);
        $this->assertSame('dead', $this->queue->fail($jobId, $c2[0]['token'], 'probe_error'));
        $row = $this->dbx->table('growth_jobs')->where('id', $jobId)->get()->getRowArray();
        $this->assertSame('dead', $row['status']);
    }

    public function testRecoverStaleRequeuesCrashedWork(): void
    {
        $this->track($this->queue->enqueue('test.type', [], $this->runKey . ':stale'));
        $claimed = $this->queue->claim('worker-crashed', 1, ['test.type']);
        $jobId   = (int) $claimed[0]['job']['id'];

        // Simulate crash: lease expires while still running (lease=1s in this suite).
        $this->dbx->table('growth_jobs')
            ->set('locked_until', gmdate('Y-m-d H:i:s', time() - 5))
            ->where('id', $jobId)->update();

        // recoverStale is a global maintenance sweep — foreign residue may
        // legitimately be recovered alongside our job, so the count is a
        // lower bound. The strict verification is on OUR row below.
        $this->assertGreaterThanOrEqual(1, $this->queue->recoverStale());

        $row = $this->dbx->table('growth_jobs')->where('id', $jobId)->get()->getRowArray();
        $this->assertSame('queued', $row['status']);
        $this->assertNull($row['lock_token']);

        // And it can be claimed again — replay after crash.
        $reclaim = $this->queue->claim('worker-b', 1, ['test.type']);
        $this->assertCount(1, $reclaim);
        $this->assertSame($jobId, (int) $reclaim[0]['job']['id']);
    }

    public function testWorkerCompletesRegisteredHandlerAndFlagsUnknown(): void
    {
        $this->track($this->queue->enqueue('test.known', ['n' => 1], $this->runKey . ':known'));
        $this->track($this->queue->enqueue('test.unknown', [], $this->runKey . ':unknown'));

        $worker = new JobWorker($this->queue);
        $seen   = [];
        $worker->register('test.known', function (array $payload) use (&$seen) {
            $seen[] = $payload['n'];
        });

        $result = $worker->workOnce('worker-test', 5, ['test.known', 'test.unknown']);

        $this->assertSame([1], $seen, 'registered handler received the payload');
        $this->assertSame(1, $result['completed']);
        $this->assertSame(1, $result['nohandler']);
    }
}
