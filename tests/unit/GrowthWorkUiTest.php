<?php

namespace Tests\Unit;

use App\Controllers\Staff\GrowthMarketsController;
use App\Controllers\Staff\GrowthWorkController;
use App\Services\Growth\MarketRegistry;
use App\Services\Growth\WorkQueue;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;

/**
 * /staff/growth/work UI — controller-level smoke tests: queue rendering,
 * claim/transition actions, the note-required rule, and the market-review
 * hook wiring through GrowthMarketsController.
 */
class GrowthWorkUiTest extends CIUnitTestCase
{
    use ControllerTestTrait;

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
        $this->key = 'wqui-' . bin2hex(random_bytes(4));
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
        $_SESSION = [];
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

    private function makeStaff(string $role): int
    {
        $this->dbx->table('users')->insert([
            'username'      => $this->key . '-' . $role . '-' . random_int(100, 999),
            'email'         => $this->key . '-' . $role . random_int(100, 999) . '@fixture.local',
            'password_hash' => password_hash('x', PASSWORD_DEFAULT),
            'role'          => $role,
            'is_active'     => 1,
        ]);
        $id = (int) $this->dbx->insertID();
        $this->userIds[] = $id;
        return $id;
    }

    private function ctrl(object $instance, int $staffId, string $role, string $method = 'get', array $post = []): object
    {
        if ($method === 'post') {
            $this->request->setMethod('post');
            $this->request->setGlobal('post', $post);
        }
        $ref = new \ReflectionClass($instance);
        foreach ([
            'request'   => $this->request,
            'response'  => $this->response,
            'logger'    => service('logger'),
            'db'        => $this->dbx,
            'staff'     => ['id' => $staffId],
            'staffRole' => $role,
        ] as $prop => $val) {
            if (! $ref->hasProperty($prop)) {
                continue;
            }
            $p = $ref->getProperty($prop);
            $p->setAccessible(true);
            $p->setValue($instance, $val);
        }
        return $instance;
    }

    private function workCtrl(int $staffId, string $role, string $method = 'get', array $post = []): GrowthWorkController
    {
        return $this->ctrl(new GrowthWorkController(), $staffId, $role, $method, $post);
    }

    private function marketsCtrl(int $staffId, string $role, string $method = 'get', array $post = []): GrowthMarketsController
    {
        return $this->ctrl(new GrowthMarketsController(), $staffId, $role, $method, $post);
    }

    private function makeItem(string $payloadReason = 'validate the evidence'): int
    {
        $res = (new WorkQueue($this->dbx))->create('market_validation', 'market', random_int(100000, 999999), null, ['reason' => $payloadReason], 50, gmdate('Y-m-d H:i:s', time() + 86400));
        $this->itemIds[] = $res['id'];
        return $res['id'];
    }

    // ---------------------------------------------------------------- tests

    public function testIndexRendersQueueWithItemDetails(): void
    {
        $staff = $this->makeStaff('admin');
        $id    = $this->makeItem('validate evidence before decision');

        $html = $this->workCtrl($staff, 'admin')->index();
        $this->assertStringContainsString('Growth work queue', $html);
        $this->assertStringContainsString('Market validation', $html);
        $this->assertStringContainsString('validate evidence before decision', $html);
        $this->assertStringContainsString('Claim', $html, 'open unassigned item offers claim');
    }

    public function testClaimViaControllerAssignsStaff(): void
    {
        $staff = $this->makeStaff('admin');
        $id    = $this->makeItem();

        $this->workCtrl($staff, 'admin', 'post')->claim($id);

        $row = (new WorkQueue($this->dbx))->find($id);
        $this->assertSame('claimed', $row['status']);
        $this->assertSame($staff, (int) $row['assigned_to']);
    }

    public function testBlockedRequiresReason(): void
    {
        $staff = $this->makeStaff('admin');
        $id    = $this->makeItem();
        $q     = new WorkQueue($this->dbx);
        $q->claim($id, $staff);
        $q->transition($id, 'in_progress', $staff, false);

        // No note — rejected.
        $this->workCtrl($staff, 'admin', 'post', ['to' => 'blocked', 'note' => ''])->transition($id);
        $this->assertSame('in_progress', $q->find($id)['status'], 'blocking without a reason is rejected — never silent');

        // With note — proceeds and the reason persists.
        $this->workCtrl($staff, 'admin', 'post', ['to' => 'blocked', 'note' => 'waiting on provider callback'])->transition($id);
        $row = $q->find($id);
        $this->assertSame('blocked', $row['status']);
        $resolution = json_decode((string) $row['resolution_json'], true);
        $this->assertSame('waiting on provider callback', $resolution['events'][0]['note']);
    }

    public function testDoneResolutionFlowsThroughUi(): void
    {
        $staff = $this->makeStaff('admin');
        $id    = $this->makeItem();
        $q     = new WorkQueue($this->dbx);
        $q->claim($id, $staff);
        $q->transition($id, 'in_progress', $staff, false);

        $this->workCtrl($staff, 'admin', 'post', ['to' => 'done', 'note' => 'evidence verified against sources'])->transition($id);

        $row = $q->find($id);
        $this->assertSame('done', $row['status']);
        $resolution = json_decode((string) $row['resolution_json'], true);
        $this->assertSame('evidence verified against sources', $resolution['note']);
        $this->assertSame($staff, (int) $resolution['resolved_by']);
    }

    public function testMarketReviewTransitionSpawnsValidationWork(): void
    {
        // Wiring proof: staff move a market to review in the markets UI and
        // validation work appears in the queue — the operational loop closes.
        $staff    = $this->makeStaff('admin');
        $registry = new MarketRegistry($this->dbx);
        $market   = $registry->register('Plumbing ' . $this->key, 'city', ['city' => 'Austin', 'state' => 'TX']);
        $this->marketIds[] = (int) $market['id'];
        $mid = (int) $market['id'];
        $registry->transition($mid, 'researching');

        $this->marketsCtrl($staff, 'admin', 'post', ['to' => 'review', 'reason' => 'evidence captured'])->transition($mid);

        $items = $this->dbx->table('growth_work_items')->where('market_id', $mid)->where('type', 'market_validation')->get()->getResultArray();
        $this->assertCount(1, $items, 'exactly one validation item spawned');
        foreach ($items as $i) {
            $this->itemIds[] = (int) $i['id'];
        }
        $this->assertSame('open', $items[0]['status']);
        $this->assertNotNull($items[0]['sla_due_at']);
    }
}
