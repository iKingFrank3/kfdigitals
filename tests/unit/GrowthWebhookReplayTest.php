<?php

namespace Tests\Unit;

use App\Services\Growth\WebhookDispatcher;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * Growth webhook dispatcher replay/recovery semantics per contract:
 * - exactly-once claim of verified growth events
 * - legacy rows untouched by growth routing
 * - crash mid-processing → stale lease recovery → idempotent replay
 * - never done before durable commit; backoff retry then dead-letter
 */
class GrowthWebhookReplayTest extends CIUnitTestCase
{
    private $dbx;
    private WebhookDispatcher $dispatcher;
    private array $testsCfg = [];
    private array $eventIds = [];
    private string $runKey;

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx        = Database::connect();
        $this->dispatcher = new WebhookDispatcher($this->dbx, 1); // 1s lease for fast recovery
        $this->runKey     = 'whtest-' . bin2hex(random_bytes(6));
        $this->eventIds   = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->eventIds as $id) {
            $this->dbx->table('stripe_events')->where('id', $id)->delete();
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
     * Insert a verified webhook inbox row as the existing intake would,
     * then classify it growth-routed. Returns the row ID.
     */
    private function seedGrowthEvent(string $suffix): int
    {
        $this->dbx->table('stripe_events')->insert([
            'event_id'   => 'evt_' . $this->runKey . '_' . $suffix,
            'type'       => 'checkout.session.completed',
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->dbx->insertID();
        $this->eventIds[] = $id;

        $routed = $this->dispatcher->routeGrowthEvent($id, 'cs_test_' . $suffix, null);
        $this->assertTrue($routed, 'initial growth routing must succeed');
        return $id;
    }

    public function testClassifySeparatesGrowthFromLegacy(): void
    {
        $growth = WebhookDispatcher::classify(['growth_order' => 'a1b2c3d4e5f60718']);
        $this->assertSame('growth', $growth['kind']);
        $this->assertSame('a1b2c3d4e5f60718', $growth['order_ref']);

        $legacy = WebhookDispatcher::classify(['user_id' => '42']);
        $this->assertSame('legacy', $legacy['kind']);

        $empty = WebhookDispatcher::classify(null);
        $this->assertSame('legacy', $empty['kind']);

        // Opaque refs with injection-shaped characters are not growth refs.
        $hostile = WebhookDispatcher::classify(['growth_order' => "x'; DROP TABLE users; --"]);
        $this->assertSame('legacy', $hostile['kind']);
    }

    public function testRoutingIsExactlyOnce(): void
    {
        $this->dbx->table('stripe_events')->insert([
            'event_id'   => 'evt_' . $this->runKey . '_once',
            'type'       => 'checkout.session.completed',
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->dbx->insertID();
        $this->eventIds[] = $id;

        $this->assertTrue($this->dispatcher->routeGrowthEvent($id, 'cs_test_once', null));
        $this->assertFalse($this->dispatcher->routeGrowthEvent($id, 'cs_test_once', null), 'second routing must no-op — row already left legacy state');
    }

    public function testClaimIsExactlyOnceAcrossWorkers(): void
    {
        $id = $this->seedGrowthEvent('claim');

        $first  = $this->dispatcher->claim(5);
        $second = $this->dispatcher->claim(5);

        $this->assertCount(1, $first);
        $this->assertSame($id, (int) $first[0]['event']['id']);
        $this->assertCount(0, $second, 'a processing event must not be claimable by another worker');
    }

    public function testCompleteRequiresTokenAndTransitionsToDone(): void
    {
        $id      = $this->seedGrowthEvent('done');
        $claimed = $this->dispatcher->claim(1);

        $this->assertFalse($this->dispatcher->complete($id, 'bogus-token'));
        $this->assertTrue($this->dispatcher->complete($id, $claimed[0]['token']));

        $row = $this->dbx->table('stripe_events')->where('id', $id)->get()->getRowArray();
        $this->assertSame('done', $row['growth_processing_state']);
        $this->assertNotNull($row['growth_processed_at']);
    }

    public function testCrashRecoveryReplaysProcessingEvent(): void
    {
        $id      = $this->seedGrowthEvent('crash');
        $claimed = $this->dispatcher->claim(1);
        $this->assertCount(1, $claimed);

        // Worker dies mid-processing: lease expires with state still 'processing'.
        $this->dbx->table('stripe_events')
            ->set('growth_locked_until', gmdate('Y-m-d H:i:s', time() - 5))
            ->where('id', $id)->update();

        $this->assertSame(1, $this->dispatcher->recoverStale());

        $row = $this->dbx->table('stripe_events')->where('id', $id)->get()->getRowArray();
        $this->assertSame('retry', $row['growth_processing_state']);
        $this->assertNull($row['growth_lock_token']);

        // Replay: the event is claimable again, and re-completion succeeds —
        // the idempotent handler would reconcile against immutable state.
        $replay = $this->dispatcher->claim(1);
        $this->assertCount(1, $replay);
        $this->assertSame($id, (int) $replay[0]['event']['id']);
        $this->assertTrue($this->dispatcher->complete($id, $replay[0]['token']));
    }

    public function testFailureBacksOffThenDeadLetters(): void
    {
        $id = $this->seedGrowthEvent('fail');

        // Exhaust attempts (max=8): simulate prior failures by setting attempts high.
        $claimed = $this->dispatcher->claim(1);
        $this->assertSame('retry', $this->dispatcher->fail($id, $claimed[0]['token'], 'stripe_timeout'));

        $row = $this->dbx->table('stripe_events')->where('id', $id)->get()->getRowArray();
        $this->assertSame('retry', $row['growth_processing_state']);
        $this->assertSame('stripe_timeout', $row['growth_error_code']);

        // Force attempts near the ceiling and fail again → dead.
        $this->dbx->table('stripe_events')
            ->set('growth_next_attempt_at', gmdate('Y-m-d H:i:s'))
            ->where('id', $id)->update();
        $c2 = $this->dispatcher->claim(1);
        $this->dbx->table('stripe_events')->set('growth_attempts', 7)->where('id', $id)->update();

        // Reclaim with the adjusted attempts: claim increments to 8.
        $this->dbx->table('stripe_events')
            ->set('growth_processing_state', 'retry')
            ->set('growth_lock_token', null)
            ->set('growth_next_attempt_at', gmdate('Y-m-d H:i:s'))
            ->where('id', $id)->update();
        $c3 = $this->dispatcher->claim(1);
        $this->assertSame('dead', $this->dispatcher->fail($id, $c3[0]['token'], 'stripe_timeout'));
    }

    public function testLegacyEventsAreInvisibleToGrowthClaims(): void
    {
        // A row that stays in legacy state must never be claimed by growth routing.
        $this->dbx->table('stripe_events')->insert([
            'event_id'   => 'evt_' . $this->runKey . '_legacy',
            'type'       => 'invoice.paid',
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $legacyId = (int) $this->dbx->insertID();
        $this->eventIds[] = $legacyId;

        $claimed = $this->dispatcher->claim(10);
        $ids     = array_map(static fn ($c) => (int) $c['event']['id'], $claimed);
        $this->assertNotContains($legacyId, $ids, 'legacy rows must not enter growth processing');

        $row = $this->dbx->table('stripe_events')->where('id', $legacyId)->get()->getRowArray();
        $this->assertSame('legacy', $row['growth_processing_state'], 'legacy row state untouched');
        $this->assertSame(0, (int) $row['growth_attempts'], 'legacy row never attempted by growth routing');
    }
}
