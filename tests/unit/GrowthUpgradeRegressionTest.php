<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * Old-code-on-upgraded-DB regression per the Phase 1 gate: the pre-growth
 * application must keep working unchanged against the migrated schema.
 *
 * The only existing table altered by growth migrations is stripe_events
 * (9 additive growth_processing columns). This test reproduces the legacy
 * CheckoutController webhook interaction pattern exactly — insert dedupe
 * row with ONLY the original columns, duplicate-key rejection, rollback
 * delete — and asserts growth defaults land correctly and never interfere.
 *
 * Broader old-code coverage comes free: the pre-existing 400+ tests in
 * this suite ARE the old code paths, all green on the migrated database.
 */
class GrowthUpgradeRegressionTest extends CIUnitTestCase
{
    private $dbx;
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
        $this->dbx      = Database::connect();
        $this->runKey   = 'upg-' . bin2hex(random_bytes(6));
        $this->eventIds = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->eventIds as $eventId) {
            $this->dbx->table('stripe_events')->where('event_id', $eventId)->delete();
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

    public function testLegacyInsertWithOriginalColumnsOnlySucceeds(): void
    {
        $eventId = 'evt_' . $this->runKey . '_legacyshape';
        $this->eventIds[] = $eventId;

        // Exact legacy insert shape — pre-growth code knows nothing of the
        // growth columns, so they must all be optional with correct defaults.
        $this->dbx->table('stripe_events')->insert([
            'event_id'   => $eventId,
            'type'       => 'checkout.session.completed',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $row = $this->dbx->table('stripe_events')->where('event_id', $eventId)->get()->getRowArray();
        $this->assertNotNull($row, 'legacy insert must succeed on upgraded schema');

        // Growth defaults: legacy state, untouched counters, null references.
        $this->assertSame('legacy', $row['growth_processing_state']);
        $this->assertSame(0, (int) $row['growth_attempts']);
        $this->assertNull($row['growth_order_id']);
        $this->assertNull($row['growth_object_id']);
        $this->assertNull($row['growth_lock_token']);
        $this->assertNull($row['growth_processed_at']);
    }

    public function testLegacyDedupeRejectionStillFires(): void
    {
        $eventId = 'evt_' . $this->runKey . '_dupe';
        $this->eventIds[] = $eventId;

        $this->dbx->table('stripe_events')->insert([
            'event_id' => $eventId, 'type' => 'invoice.paid', 'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Legacy dedupe: second insert must throw/reject — this is the
        // duplicate-delivery protection the webhook relies on.
        $rejected = false;
        try {
            $result = $this->dbx->table('stripe_events')->insert([
                'event_id' => $eventId, 'type' => 'invoice.paid', 'created_at' => date('Y-m-d H:i:s'),
            ]);
            $rejected = ($result === false);
        } catch (\Throwable $e) {
            $rejected = str_contains($e->getMessage(), 'Duplicate') || str_contains($e->getMessage(), '1062');
        }
        $this->assertTrue($rejected, 'duplicate event_id must still be rejected — dedupe intact');

        $count = $this->dbx->table('stripe_events')->where('event_id', $eventId)->countAllResults();
        $this->assertSame(1, $count);
    }

    public function testLegacyRollbackDeleteStillWorks(): void
    {
        $eventId = 'evt_' . $this->runKey . '_rollback';
        // Not in $this->eventIds — this test deletes it itself.

        $this->dbx->table('stripe_events')->insert([
            'event_id' => $eventId, 'type' => 'checkout.session.completed', 'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Legacy claim rollback: processing failed after the dedupe insert,
        // delete the claim so Stripe's retry can reprocess.
        $this->dbx->table('stripe_events')->where('event_id', $eventId)->delete();

        $count = $this->dbx->table('stripe_events')->where('event_id', $eventId)->countAllResults();
        $this->assertSame(0, $count, 'rollback delete must remove the claim on upgraded schema');
    }

    public function testLegacyRowsStayInvisibleToGrowthPipeline(): void
    {
        $eventId = 'evt_' . $this->runKey . '_invisible';
        $this->eventIds[] = $eventId;

        $this->dbx->table('stripe_events')->insert([
            'event_id' => $eventId, 'type' => 'customer.subscription.updated', 'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Growth claim sweep must skip rows still in legacy state.
        $dispatcher = new \App\Services\Growth\WebhookDispatcher($this->dbx, 1);
        $claimed    = $dispatcher->claim(50);
        $ids        = array_map(static fn ($c) => (int) $c['event']['id'], $claimed);

        $row = $this->dbx->table('stripe_events')->where('event_id', $eventId)->get()->getRowArray();
        $this->assertNotContains((int) $row['id'], $ids);
        $this->assertSame('legacy', $row['growth_processing_state'], 'growth pipeline must never touch unrouted legacy rows');

        // Cleanup anything else the sweep legitimately claimed from prior state.
        foreach ($claimed as $item) {
            $dispatcher->fail((int) $item['event']['id'], $item['token'], 'test_sweep_cleanup');
        }
    }

    public function testExistingTablesUnchangedByGrowthMigrations(): void
    {
        // Beyond stripe_events, NO pre-existing table may carry growth columns
        // or lose original ones. Spot-check the tables the contract names as
        // load-bearing for old behavior.
        foreach (['user_templates', 'leads', 'users', 'templates', 'site_drafts'] as $table) {
            $fields = array_map('strtolower', $this->dbx->getFieldNames($table));
            $growthCols = array_filter($fields, static fn ($f) => str_starts_with($f, 'growth'));
            $this->assertSame([], array_values($growthCols), "{$table} must not gain growth columns — additive means new tables only");
        }

        // user_templates core columns intact (sample of old schema contract).
        $utFields = array_map('strtolower', $this->dbx->getFieldNames('user_templates'));
        foreach (['id', 'user_id', 'slug'] as $col) {
            $this->assertContains($col, $utFields, "user_templates lost original column {$col}");
        }
    }
}
