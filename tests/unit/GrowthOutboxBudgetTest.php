<?php

namespace Tests\Unit;

use App\Services\Growth\ApiBudget;
use App\Services\Growth\Outbox;
use App\Services\Growth\OutboxDispatcher;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * Outbox delivery semantics (atomic claim, retry, stale recovery, dedupe)
 * and ApiBudget atomic reservation semantics (no overspend, settle, release).
 */
class GrowthOutboxBudgetTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $outboxIds = [];
    private array $usageIds  = [];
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
        $this->runKey     = 'obtest-' . bin2hex(random_bytes(6));
        $this->outboxIds  = [];
        $this->usageIds   = [];
        $this->budgetKeys = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->outboxIds as $id) {
            $this->dbx->table('growth_outbox')->where('id', $id)->delete();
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

    // ---------------------------------------------------------- outbox ----

    public function testEmitDedupesOnEventKey(): void
    {
        $outbox = new Outbox($this->dbx, 1);
        $first  = $outbox->emit('test.event', 'probe', 1, ['ref' => 'x'], $this->runKey . ':dup');
        $second = $outbox->emit('test.event', 'probe', 1, ['ref' => 'x'], $this->runKey . ':dup');
        if ($first) {
            $this->outboxIds[] = $first;
        }

        $this->assertNotNull($first);
        $this->assertNull($second, 'duplicate event key must not create a second row');
    }

    public function testClaimSendAndStaleRecovery(): void
    {
        $outbox = new Outbox($this->dbx, 1);
        $id     = $outbox->emit('test.event', 'probe', 2, ['ref' => 'y'], $this->runKey . ':flow');
        $this->outboxIds[] = $id;

        // Exactly-once claim across two dispatchers.
        $first  = $outbox->claim(5);
        $second = $outbox->claim(5);
        $this->assertCount(1, $first);
        $this->assertCount(0, $second);

        // Wrong token cannot complete.
        $this->assertFalse($outbox->sent($id, 'wrong-token'));

        // Crash: expire the lease mid-send, recover, re-claim, complete.
        $this->dbx->table('growth_outbox')
            ->set('locked_until', gmdate('Y-m-d H:i:s', time() - 5))
            ->where('id', $id)->update();
        $this->assertSame(1, $outbox->recoverStale());

        $reclaim = $outbox->claim(5);
        $this->assertCount(1, $reclaim);
        $this->assertTrue($outbox->sent($id, $reclaim[0]['token']));

        $row = $this->dbx->table('growth_outbox')->where('id', $id)->get()->getRowArray();
        $this->assertSame('sent', $row['status']);
    }

    public function testDispatcherDeliversToRegisteredHandler(): void
    {
        $outbox = new Outbox($this->dbx, 1);
        $id     = $outbox->emit('test.deliver', 'probe', 3, ['ref' => 'z'], $this->runKey . ':deliver');
        $this->outboxIds[] = $id;

        $dispatcher = new OutboxDispatcher($outbox);
        $seen       = [];
        $dispatcher->register('test.deliver', function (array $payload) use (&$seen) {
            $seen[] = $payload['ref'];
        });

        $result = $dispatcher->dispatchOnce(5);
        $this->assertSame(['z'], $seen);
        $this->assertSame(1, $result['sent']);
    }

    // ---------------------------------------------------------- budget ----

    private function makeBudget(int $dayMicros, int $monthMicros, ?int $reqLimit = null): ApiBudget
    {
        $budget      = new ApiBudget($this->dbx);
        $integration = $this->runKey;
        $this->budgetKeys[] = $integration;
        $budget->ensureBudgets($integration, $dayMicros, $monthMicros, $reqLimit);
        return $budget;
    }

    public function testReserveSettleConvertsToSpend(): void
    {
        $budget  = $this->makeBudget(1_000_000, 10_000_000);
        $usageId = $budget->reserve($this->runKey, 100_000, $this->runKey . ':req1');
        $this->assertNotNull($usageId);
        $this->usageIds[] = $usageId;

        $this->assertTrue($budget->settle($usageId, 80_000, true, 200));

        $day = $this->dbx->table('growth_api_budgets')
            ->where('integration', $this->runKey)->where('period_type', 'day')->get()->getRowArray();
        $this->assertSame(0, (int) $day['reserved_micros']);
        $this->assertSame(80_000, (int) $day['spent_micros']);
        $this->assertSame(1, (int) $day['used_requests']);

        // Idempotent: second settle is a no-op.
        $this->assertFalse($budget->settle($usageId, 80_000, true, 200));
    }

    public function testReserveFailsClosedWhenBudgetExhausted(): void
    {
        // Tiny day budget: 150k micros. Reserve 100k ok, second 100k must fail.
        $budget = $this->makeBudget(150_000, 10_000_000);

        $first = $budget->reserve($this->runKey, 100_000, $this->runKey . ':r1');
        $this->assertNotNull($first);
        $this->usageIds[] = $first;

        $second = $budget->reserve($this->runKey, 100_000, $this->runKey . ':r2');
        $this->assertNull($second, 'reservation exceeding the day cap must be refused');

        // And the refusal must not leak reserved amounts into the budgets.
        $day = $this->dbx->table('growth_api_budgets')
            ->where('integration', $this->runKey)->where('period_type', 'day')->get()->getRowArray();
        $this->assertSame(100_000, (int) $day['reserved_micros'], 'failed reservation must roll back completely');
    }

    public function testReleaseReturnsReservationWithoutSpend(): void
    {
        $budget  = $this->makeBudget(1_000_000, 10_000_000);
        $usageId = $budget->reserve($this->runKey, 100_000, $this->runKey . ':rel');
        $this->usageIds[] = $usageId;

        $this->assertTrue($budget->release($usageId));

        $day = $this->dbx->table('growth_api_budgets')
            ->where('integration', $this->runKey)->where('period_type', 'day')->get()->getRowArray();
        $this->assertSame(0, (int) $day['reserved_micros']);
        $this->assertSame(0, (int) $day['spent_micros']);
        $this->assertSame(0, (int) $day['reserved_requests']);
    }

    public function testRequestLimitEnforcedAtomically(): void
    {
        // Only 1 request per day allowed.
        $budget = $this->makeBudget(10_000_000, 100_000_000, 1);

        $first = $budget->reserve($this->runKey, 1000, $this->runKey . ':q1');
        $this->assertNotNull($first);
        $this->usageIds[] = $first;

        $second = $budget->reserve($this->runKey, 1000, $this->runKey . ':q2');
        $this->assertNull($second, 'request limit must refuse the second reservation even with cost headroom');
    }
}
