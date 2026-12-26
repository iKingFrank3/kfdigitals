<?php

namespace Tests\Unit;

use App\Services\Growth\MarketRegistry;
use App\Services\Growth\WorkQueue;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * T1.4 — the growth work queue: idempotent creation, atomic claims,
 * ownership-enforced transitions, status machine validation, SLA ordering.
 */
class GrowthWorkQueueTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $itemIds = [];
    private array $marketIds = [];
    private array $userIds = [];
    private string $key;

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx = \Config\Database::connect();
        $this->key = 'wqtest-' . bin2hex(random_bytes(4));
        $this->itemIds = [];
        $this->marketIds = [];
        $this->userIds = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->itemIds as $id) {
            $this->dbx->table('growth_work_items')->where('id', $id)->delete();
        }
        foreach ($this->marketIds as $id) {
            $this->dbx->table('growth_work_items')->where('market_id', $id)->delete();
            $this->dbx->table('markets')->where('id', $id)->delete();
        }
        foreach ($this->userIds as $id) {
            $this->dbx->table('users')->where('id', $id)->delete();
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

    private function queue(): WorkQueue
    {
        return new WorkQueue($this->dbx);
    }

    private function makeUser(string $suffix): int
    {
        $this->dbx->table('users')->insert([
            'username' => $this->key . '-' . $suffix,
            'email'    => $this->key . '-' . $suffix . '@fixture.local',
        ]);
        $id = (int) $this->dbx->insertID();
        $this->userIds[] = $id;
        return $id;
    }

    private function makeItem(string $type = 'market_validation', int $priority = 10): array
    {
        $res = $this->queue()->create($type, 'market', random_int(100000, 999999), null, ['test' => $this->key], $priority);
        $this->itemIds[] = $res['id'];
        return $res;
    }

    // ---------------------------------------------------------------- tests

    public function testCreateValidatesAndConverges(): void
    {
        $q = $this->queue();
        $this->assertNull($q->create('bogus_type', 'market', 1), 'unknown type rejected');
        $this->assertNull($q->create('market_validation', '', 1), 'empty entity type rejected');
        $this->assertNull($q->create('market_validation', 'market', 0), 'zero entity id rejected');

        $entityId = random_int(100000, 999999);
        $first  = $q->create('market_validation', 'market', $entityId);
        $second = $q->create('market_validation', 'market', $entityId);
        $this->itemIds[] = $first['id'];

        $this->assertTrue($first['created']);
        $this->assertFalse($second['created'], 'active item for same type+entity converges');
        $this->assertSame($first['id'], $second['id']);
    }

    public function testCompletedItemDoesNotBlockNewWork(): void
    {
        $q = $this->queue();
        $staff = $this->makeUser('owner');
        $entityId = random_int(100000, 999999);

        $first = $q->create('market_validation', 'market', $entityId);
        $this->itemIds[] = $first['id'];
        $q->claim($first['id'], $staff);
        $q->transition($first['id'], 'in_progress', $staff, false);
        $this->assertTrue($q->transition($first['id'], 'done', $staff, false, 'validated', ['verdict' => 'sound']));

        $second = $q->create('market_validation', 'market', $entityId);
        $this->itemIds[] = $second['id'];
        $this->assertTrue($second['created'], 'new work may be raised once prior item is terminal');
        $this->assertNotSame($first['id'], $second['id']);
    }

    public function testClaimIsAtomicAndOwnershipEnforced(): void
    {
        $q = $this->queue();
        $owner  = $this->makeUser('claimer');
        $other  = $this->makeUser('other');
        $item   = $this->makeItem();

        $this->assertTrue($q->claim($item['id'], $owner));
        $this->assertFalse($q->claim($item['id'], $other), 'already-claimed item cannot be re-claimed');

        // Non-owner cannot move the item; owner can.
        $this->assertFalse($q->transition($item['id'], 'in_progress', $other, false));
        $this->assertTrue($q->transition($item['id'], 'in_progress', $owner, false));

        // Privileged (admin) bypasses ownership.
        $this->assertTrue($q->transition($item['id'], 'blocked', $other, true, 'awaiting provider callback'));
    }

    public function testPreAssignedItemsOnlyClaimableByAssignee(): void
    {
        $q = $this->queue();
        $assignee = $this->makeUser('assignee');
        $other    = $this->makeUser('random');

        $res = $q->create('sourcing_followup', 'market', random_int(100000, 999999), null, [], 10, null, null, $assignee);
        $this->itemIds[] = $res['id'];

        $this->assertFalse($q->claim($res['id'], $other), 'pre-assigned work is not pool work');
        $this->assertTrue($q->claim($res['id'], $assignee));
    }

    public function testReleaseReturnsToPoolUnassigned(): void
    {
        $q = $this->queue();
        $owner = $this->makeUser('rel');
        $item  = $this->makeItem();

        $q->claim($item['id'], $owner);
        $this->assertTrue($q->transition($item['id'], 'open', $owner, false), 'claimed → open is a release');

        $row = $q->find($item['id']);
        $this->assertSame('open', $row['status']);
        $this->assertNull($row['assigned_to'], 'released work loses its assignee');

        $other = $this->makeUser('picker');
        $this->assertTrue($q->claim($item['id'], $other), 'released work is claimable by anyone');
    }

    public function testTerminalStatesAreFinal(): void
    {
        $q = $this->queue();
        $owner = $this->makeUser('fin');
        $item  = $this->makeItem();

        $q->claim($item['id'], $owner);
        $q->transition($item['id'], 'in_progress', $owner, false);
        $q->transition($item['id'], 'done', $owner, false);

        $this->assertFalse($q->transition($item['id'], 'in_progress', $owner, false), 'done is terminal');
        $this->assertFalse($q->transition($item['id'], 'cancelled', $owner, true), 'even admins cannot reopen done items');
    }

    public function testResolutionAndNotesPersist(): void
    {
        $q = $this->queue();
        $owner = $this->makeUser('notes');
        $item  = $this->makeItem();

        $q->claim($item['id'], $owner);
        $q->transition($item['id'], 'in_progress', $owner, false);
        $q->transition($item['id'], 'blocked', $owner, false, 'waiting on provider data');
        $q->transition($item['id'], 'in_progress', $owner, false);
        $q->transition($item['id'], 'done', $owner, false, 'validated', ['verdict' => 'confirmed']);

        $row = $q->find($item['id']);
        $resolution = json_decode((string) $row['resolution_json'], true);
        $this->assertSame('validated', $resolution['note']);
        $this->assertSame('confirmed', $resolution['verdict']);
        $this->assertSame($owner, (int) $resolution['resolved_by']);
        $this->assertNotEmpty($resolution['events'], 'block reasons persist as events — never silent');
        $this->assertSame('waiting on provider data', $resolution['events'][0]['note']);
    }

    public function testOverdueSlaSortsFirst(): void
    {
        $q = $this->queue();
        $overdue = $q->create('market_validation', 'market', random_int(100000, 999999), null, [], 5, gmdate('Y-m-d H:i:s', time() - 3600));
        $fresh   = $q->create('market_validation', 'market', random_int(100000, 999999), null, [], 99);
        $this->itemIds[] = $overdue['id'];
        $this->itemIds[] = $fresh['id'];

        $items = $q->listItems(['type' => 'market_validation'], 50);
        $ids   = array_map(static fn ($r) => (int) $r['id'], $items);
        $posOverdue = array_search($overdue['id'], $ids, true);
        $posFresh   = array_search($fresh['id'], $ids, true);
        $this->assertNotFalse($posOverdue);
        $this->assertNotFalse($posFresh);
        $this->assertLessThan($posFresh, $posOverdue, 'overdue SLA surfaces before even higher-priority fresh work');
    }

    public function testListFiltersAndDefaultExcludesTerminal(): void
    {
        $q = $this->queue();
        $owner = $this->makeUser('flt');
        $open  = $this->makeItem('market_validation');
        $done  = $this->makeItem('evidence_verification');

        $q->claim($done['id'], $owner);
        $q->transition($done['id'], 'in_progress', $owner, false);
        $q->transition($done['id'], 'done', $owner, false);

        $default = $q->listItems([]);
        $ids = array_map(static fn ($r) => (int) $r['id'], $default);
        $this->assertContains($open['id'], $ids);
        $this->assertNotContains($done['id'], $ids, 'terminal items hidden from the live queue by default');

        $doneOnly = $q->listItems(['status' => 'done']);
        $doneIds = array_map(static fn ($r) => (int) $r['id'], $doneOnly);
        $this->assertContains($done['id'], $doneIds, 'explicit status filter surfaces terminal items');
    }

    public function testMarketReviewHookCreatesValidationWork(): void
    {
        // Contract hook: a market entering review spawns validation work exactly once.
        $registry = new MarketRegistry($this->dbx);
        $market = $registry->register('Plumbing ' . $this->key, 'city', ['city' => 'Austin', 'state' => 'TX']);
        $this->marketIds[] = (int) $market['id'];
        $mid = (int) $market['id'];

        $q = $this->queue();
        $first  = $q->createForMarketReview($mid, null);
        $second = $q->createForMarketReview($mid, null);
        $this->itemIds[] = $first['id'];

        $this->assertTrue($first['created']);
        $this->assertFalse($second['created'], 're-entering review converges on the same validation item');

        $row = $q->find($first['id']);
        $this->assertSame('market_validation', $row['type']);
        $this->assertSame($mid, (int) $row['market_id']);
        $this->assertNotNull($row['sla_due_at'], 'validation work carries an SLA');
    }
}
