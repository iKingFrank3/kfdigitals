<?php

namespace Tests\Unit;

use App\Academy\Modules;
use App\Controllers\Staff\GrowthMarketsController;
use App\Services\Growth\MarketRegistry;
use App\Services\Growth\ResearchScope;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;

/**
 * P2.6 — researcher scoping (assignment-gated writes), the CRM prospect
 * connection, and the market-research training module.
 */
class GrowthScopeCrmTest extends CIUnitTestCase
{
    use ControllerTestTrait;

    private $dbx;
    private array $testsCfg = [];
    private array $marketIds = [];
    private array $userIds = [];
    private array $leadIds = [];
    private string $key;

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx = \Config\Database::connect();
        $this->key = 'scope-' . bin2hex(random_bytes(4));
        $this->marketIds = [];
        $this->userIds = [];
        $this->leadIds = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->leadIds as $id) {
            $this->dbx->table('leads')->where('id', $id)->delete();
        }
        foreach ($this->marketIds as $id) {
            $this->dbx->table('market_staff_assignments')->where('market_id', $id)->delete();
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

    private function makeUser(string $role, string $suffix): int
    {
        $this->dbx->table('users')->insert([
            'username'      => $this->key . '-' . $suffix,
            'email'         => $this->key . '-' . $suffix . '@fixture.local',
            'password_hash' => password_hash('x', PASSWORD_DEFAULT),
            'role'          => $role,
            'is_active'     => 1,
        ]);
        $id = (int) $this->dbx->insertID();
        $this->userIds[] = $id;
        return $id;
    }

    private function makeMarket(): array
    {
        $row = (new MarketRegistry($this->dbx))->register('Svc ' . $this->key, 'city', ['city' => 'Austin', 'state' => 'TX']);
        $this->marketIds[] = (int) $row['id'];
        return $row;
    }

    private function ctrl(int $staffId, string $role, array $post = []): GrowthMarketsController
    {
        $this->request->setMethod('post');
        $this->request->setGlobal('post', $post);
        $ctrl = new GrowthMarketsController();
        $ref  = new \ReflectionClass($ctrl);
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
            $p->setValue($ctrl, $val);
        }
        return $ctrl;
    }

    // -------------------------------------------------------------- scope ---

    public function testAssignUnassignIdempotent(): void
    {
        $scope  = new ResearchScope($this->dbx);
        $market = $this->makeMarket();
        $va     = $this->makeUser('va', 'researcher');
        $admin  = $this->makeUser('admin', 'boss');
        $mid    = (int) $market['id'];

        $this->assertFalse($scope->isAssigned($mid, $va));
        $this->assertTrue($scope->assign($mid, $va, $admin));
        $this->assertTrue($scope->isAssigned($mid, $va));
        $this->assertTrue($scope->assign($mid, $va, $admin), 're-assignment converges without error');

        $count = (int) $this->dbx->table('market_staff_assignments')->where('market_id', $mid)->where('user_id', $va)->countAllResults();
        $this->assertSame(1, $count, 'no duplicate assignment rows');

        $this->assertTrue($scope->unassign($mid, $va));
        $this->assertFalse($scope->isAssigned($mid, $va), 'revocation is immediate');
    }

    public function testUnassignedVaBlockedFromEvidenceWrite(): void
    {
        $market = $this->makeMarket();
        $va     = $this->makeUser('va', 'unassigned');
        $mid    = (int) $market['id'];

        $this->ctrl($va, 'va', [
            'criterion' => 'unmet_need', 'source_type' => 'manual', 'source_name' => 'x',
            'metric_key' => 'k', 'observed_at' => '2026-12-20', 'result_state' => 'observed', 'notes' => 'test evidence',
        ])->addEvidence($mid);

        $count = (int) $this->dbx->table('research_evidence')->where('market_id', $mid)->countAllResults();
        $this->assertSame(0, $count, 'unassigned researcher must not write evidence');
    }

    public function testAssignedVaCanWriteEvidence(): void
    {
        $market = $this->makeMarket();
        $va     = $this->makeUser('va', 'assigned');
        $admin  = $this->makeUser('admin', 'boss');
        $mid    = (int) $market['id'];
        (new ResearchScope($this->dbx))->assign($mid, $va, $admin);

        $this->ctrl($va, 'va', [
            'criterion' => 'unmet_need', 'source_type' => 'manual', 'source_name' => 'Interview notes',
            'metric_key' => 'complaint_theme', 'observed_at' => '2026-12-20', 'result_state' => 'observed',
            'notes' => 'Multi-day waits cited',
        ])->addEvidence($mid);

        $rows = $this->dbx->table('research_evidence')->where('market_id', $mid)->get()->getResultArray();
        $this->assertCount(1, $rows, 'assigned researcher writes evidence');
        // Cleanup — not cascade-linked to markets.
        $this->dbx->table('research_evidence')->where('market_id', $mid)->delete();
    }

    public function testRevokedVaImmediatelyBlocked(): void
    {
        $market = $this->makeMarket();
        $va     = $this->makeUser('va', 'revoked');
        $admin  = $this->makeUser('admin', 'boss');
        $mid    = (int) $market['id'];
        $scope  = new ResearchScope($this->dbx);
        $scope->assign($mid, $va, $admin);
        $scope->unassign($mid, $va);

        $this->ctrl($va, 'va', ['to' => 'researching', 'reason' => 'start'])->transition($mid);

        $row = $this->dbx->table('markets')->where('id', $mid)->get()->getRowArray();
        $this->assertSame('discovered', $row['status'], 'revoked researcher must not transition — revocation is immediate');
    }

    public function testAdminBypassesScopeButNeverStatusMachine(): void
    {
        $market = $this->makeMarket();
        $admin  = $this->makeUser('admin', 'boss');
        $mid    = (int) $market['id'];

        $this->ctrl($admin, 'admin', ['to' => 'active', 'reason' => 'skip ahead'])->transition($mid);
        $row = $this->dbx->table('markets')->where('id', $mid)->get()->getRowArray();
        $this->assertSame('discovered', $row['status'], 'even admins cannot jump the lifecycle — scope bypass never bypasses the machine');

        $this->ctrl($admin, 'admin', ['to' => 'researching', 'reason' => 'start'])->transition($mid);
        $row = $this->dbx->table('markets')->where('id', $mid)->get()->getRowArray();
        $this->assertSame('researching', $row['status'], 'unassigned admin still acts — scoping exempts admins');
    }

    public function testDetailViewShowsAssignmentPanel(): void
    {
        $market = $this->makeMarket();
        $va     = $this->makeUser('va', 'viewer');
        $admin  = $this->makeUser('admin', 'boss');
        $mid    = (int) $market['id'];
        (new ResearchScope($this->dbx))->assign($mid, $va, $admin);

        $ctrl = new GrowthMarketsController();
        $ref  = new \ReflectionClass($ctrl);
        foreach ([
            'request'   => $this->request,
            'response'  => $this->response,
            'logger'    => service('logger'),
            'db'        => $this->dbx,
            'staff'     => ['id' => $admin],
            'staffRole' => 'admin',
        ] as $prop => $val) {
            if (! $ref->hasProperty($prop)) {
                continue;
            }
            $p = $ref->getProperty($prop);
            $p->setAccessible(true);
            $p->setValue($ctrl, $val);
        }
        $html = $ctrl->show($mid);
        $this->assertStringContainsString('Research assignments', $html);
        $this->assertStringContainsString($this->key . '-viewer', $html, 'assignee username visible');
    }

    // ---------------------------------------------------------------- CRM ---

    public function testLinkProspectCreatesShellWithMarketLink(): void
    {
        $admin  = $this->makeUser('admin', 'boss');
        $market = $this->makeMarket();
        $mid    = (int) $market['id'];

        $this->ctrl($admin, 'admin', ['business_name' => 'Ace Plumbing ' . $this->key, 'lead_id' => '0'])->linkProspect($mid);

        $lead = $this->dbx->table('leads')->where('business_name', 'Ace Plumbing ' . $this->key)->get()->getRowArray();
        $this->assertNotNull($lead, 'prospect shell created');
        $this->leadIds[] = (int) $lead['id'];
        $this->assertSame($mid, (int) $lead['market_id'], 'lead carries the market link');
        $this->assertSame('new', $lead['lead_status'], 'starts at the top of the CRM pipeline');
        $this->assertSame('Austin', $lead['city']);
    }

    public function testLinkProspectConvergesOnDuplicate(): void
    {
        $admin  = $this->makeUser('admin', 'boss');
        $market = $this->makeMarket();
        $mid    = (int) $market['id'];

        $post = ['business_name' => 'Dup Plumbing ' . $this->key, 'lead_id' => '0'];
        $this->ctrl($admin, 'admin', $post)->linkProspect($mid);
        $lead = $this->dbx->table('leads')->where('business_name', 'Dup Plumbing ' . $this->key)->get()->getRowArray();
        $this->leadIds[] = (int) $lead['id'];

        // Fresh controller instance (request reuse across calls is fine — same POST).
        $this->ctrl($admin, 'admin', $post)->linkProspect($mid);

        $count = (int) $this->dbx->table('leads')->where('business_name', 'Dup Plumbing ' . $this->key)->countAllResults();
        $this->assertSame(1, $count, 'same-name prospect in same market converges — never duplicates');
    }

    public function testLinkProspectAttachesExistingLead(): void
    {
        $admin  = $this->makeUser('admin', 'boss');
        $market = $this->makeMarket();
        $mid    = (int) $market['id'];

        $this->dbx->table('leads')->insert([
            'business_name' => 'Existing Biz ' . $this->key,
            'lead_status'   => 'contacted',
        ]);
        $leadId = (int) $this->dbx->insertID();
        $this->leadIds[] = $leadId;

        $this->ctrl($admin, 'admin', ['lead_id' => (string) $leadId, 'business_name' => ''])->linkProspect($mid);

        $lead = $this->dbx->table('leads')->where('id', $leadId)->get()->getRowArray();
        $this->assertSame($mid, (int) $lead['market_id'], 'existing lead attached to market');
        $this->assertSame('contacted', $lead['lead_status'], 'attachment never resets CRM pipeline state');
    }

    public function testBriefShowsProspects(): void
    {
        $admin  = $this->makeUser('admin', 'boss');
        $market = $this->makeMarket();
        $mid    = (int) $market['id'];

        $this->ctrl($admin, 'admin', ['business_name' => 'Visible Plumbing ' . $this->key, 'lead_id' => '0'])->linkProspect($mid);
        $lead = $this->dbx->table('leads')->where('business_name', 'Visible Plumbing ' . $this->key)->get()->getRowArray();
        $this->leadIds[] = (int) $lead['id'];

        $ctrl = new GrowthMarketsController();
        $ref  = new \ReflectionClass($ctrl);
        foreach ([
            'request'   => $this->request,
            'response'  => $this->response,
            'logger'    => service('logger'),
            'db'        => $this->dbx,
            'staff'     => ['id' => $admin],
            'staffRole' => 'admin',
        ] as $prop => $val) {
            if (! $ref->hasProperty($prop)) {
                continue;
            }
            $p = $ref->getProperty($prop);
            $p->setAccessible(true);
            $p->setValue($ctrl, $val);
        }
        $html = $ctrl->brief($mid);
        $this->assertStringContainsString('CRM prospects', $html);
        $this->assertStringContainsString('Visible Plumbing ' . $this->key, $html);
    }

    // ----------------------------------------------------------- training ---

    public function testMarketResearchTrainingModuleRegistered(): void
    {
        $module = Modules::find('market-research');
        $this->assertNotNull($module, 'training module must exist in the academy course');
        $this->assertSame('Market research & evidence discipline', $module['title']);
        $this->assertCount(3, $module['lessons']);
        $this->assertGreaterThanOrEqual(4, count($module['quiz']));

        // Structure sanity — every quiz question has options and a valid correct index.
        foreach ($module['quiz'] as $q) {
            $this->assertArrayHasKey('options', $q);
            $this->assertArrayHasKey($q['correct'], $q['options'], 'correct index must resolve to a real option');
        }

        // The evidence-discipline lesson must carry the core contract rule.
        $evidenceLesson = null;
        foreach ($module['lessons'] as $l) {
            if ($l['key'] === 'research.evidence') {
                $evidenceLesson = $l;
            }
        }
        $this->assertNotNull($evidenceLesson);
        $this->assertStringContainsString('Unknown is never zero', $evidenceLesson['body']);

        // One ack lesson gates completion — the safety rules require acknowledgment.
        $ack = array_filter($module['lessons'], static fn ($l) => ($l['type'] ?? '') === 'ack');
        $this->assertNotEmpty($ack, 'safety rules require explicit acknowledgment');
    }
}
