<?php

namespace Tests\Unit;

use App\Controllers\Staff\GrowthMarketsController;
use App\Services\Growth\EvidenceService;
use App\Services\Growth\MarketRegistry;
use App\Services\Growth\MarketScoring;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;

/**
 * /staff/growth/markets UI — controller-level smoke tests for the research
 * surface: list/detail rendering, evidence capture, lifecycle actions, and
 * the evidence-backed review gate end-to-end.
 */
class GrowthMarketsUiTest extends CIUnitTestCase
{
    use ControllerTestTrait;

    private $dbx;
    private array $testsCfg = [];
    private array $marketIds = [];
    private array $evidenceIds = [];
    private array $scoreIds = [];
    private array $runIds = [];
    private array $jobIds = [];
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
        $this->key = 'gmui-' . bin2hex(random_bytes(4));
        $this->marketIds = [];
        $this->evidenceIds = [];
        $this->scoreIds = [];
        $this->runIds = [];
        $this->jobIds = [];
        $this->userIds = [];
    }

    protected function tearDown(): void
    {
        // Clear the approved-score pointer before deleting score rows — fk_market_approved_score.
        foreach ($this->marketIds as $id) {
            $this->dbx->table('markets')->where('id', $id)->update(['approved_score_id' => null]);
        }
        foreach ($this->scoreIds as $id) {
            $this->dbx->table('market_score_evidence')->where('score_id', $id)->delete();
            $this->dbx->table('market_scores')->where('id', $id)->delete();
        }
        foreach ($this->evidenceIds as $id) {
            $this->dbx->table('research_evidence')->where('id', $id)->delete();
        }
        foreach ($this->runIds as $id) {
            $this->dbx->table('research_runs')->where('id', $id)->delete();
        }
        foreach ($this->jobIds as $id) {
            $this->dbx->table('growth_jobs')->where('id', $id)->delete();
        }
        foreach ($this->marketIds as $id) {
            $this->dbx->table('research_evidence')->where('market_id', $id)->delete();
            $this->dbx->table('research_runs')->where('market_id', $id)->delete();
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
            'username'      => $this->key . '-' . $role,
            'email'         => $this->key . '-' . $role . '@fixture.local',
            'password_hash' => password_hash('x', PASSWORD_DEFAULT),
            'role'          => $role,
            'is_active'     => 1,
        ]);
        $id = (int) $this->dbx->insertID();
        $this->userIds[] = $id;
        return $id;
    }

    private function ctrl(int $staffId, string $role, string $method = 'get', array $post = []): GrowthMarketsController
    {
        if ($method === 'post') {
            $this->request->setMethod('post');
            $this->request->setGlobal('post', $post);
        }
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

    private function makeMarket(string $status = 'discovered'): array
    {
        $registry = new MarketRegistry($this->dbx);
        $row = $registry->register('Plumbing ' . $this->key, 'city', ['city' => 'Austin', 'state' => 'TX']);
        $this->marketIds[] = (int) $row['id'];
        if ($status !== 'discovered') {
            $this->dbx->table('markets')->where('id', (int) $row['id'])->update(['status' => $status]);
            $row['status'] = $status;
        }
        return $row;
    }

    private function trackNewRows(int $marketId): void
    {
        foreach ($this->dbx->table('research_evidence')->where('market_id', $marketId)->get()->getResultArray() as $e) {
            if (! in_array((int) $e['id'], $this->evidenceIds, true)) {
                $this->evidenceIds[] = (int) $e['id'];
            }
        }
        foreach ($this->dbx->table('market_scores')->where('market_id', $marketId)->get()->getResultArray() as $s) {
            if (! in_array((int) $s['id'], $this->scoreIds, true)) {
                $this->scoreIds[] = (int) $s['id'];
            }
        }
        foreach ($this->dbx->table('research_runs')->where('market_id', $marketId)->get()->getResultArray() as $r) {
            if (! in_array((int) $r['id'], $this->runIds, true)) {
                $this->runIds[] = (int) $r['id'];
            }
        }
        foreach ($this->dbx->table('growth_jobs')->like('payload', '"market_id":' . $marketId)->get()->getResultArray() as $j) {
            $this->jobIds[] = (int) $j['id'];
        }
    }

    // ---------------------------------------------------------------- tests

    public function testIndexRendersRegisteredMarkets(): void
    {
        $staff  = $this->makeStaff('admin');
        $market = $this->makeMarket();

        $result = $this->ctrl($staff, 'admin')->index();
        $this->assertStringContainsString('Market research', $result);
        $this->assertStringContainsString('Plumbing ' . $this->key, $result, 'registered market listed');
        $this->assertStringContainsString('Austin', $result);
    }

    public function testShowRendersScorecardEvidenceAndActions(): void
    {
        $staff  = $this->makeStaff('admin');
        $market = $this->makeMarket();
        $mid    = (int) $market['id'];

        $result = $this->ctrl($staff, 'admin')->show($mid);
        $this->assertStringContainsString('Scorecard', $result);
        $this->assertStringContainsString('Evidence', $result);
        $this->assertStringContainsString('Review decision', $result, 'admin sees review panel');
        $this->assertStringContainsString('Queue research run', $result);
        $this->assertStringContainsString('Approval currently blocked', $result, 'no evidence → blocked verdict visible');
    }

    public function testCreateRegistersAndRedirects(): void
    {
        $staff = $this->makeStaff('admin');
        $res   = $this->ctrl($staff, 'admin', 'post', [
            'service'  => 'HVAC ' . $this->key,
            'geo_type' => 'city',
            'city'     => 'Round Rock',
            'state'    => 'TX',
        ])->create();

        $row = $this->dbx->table('markets')->like('service_key', strtolower('hvac-' . $this->key))->get()->getRowArray();
        $this->assertNotNull($row, 'market registered via UI POST');
        $this->marketIds[] = (int) $row['id'];
        $this->assertSame('discovered', $row['status']);
    }

    public function testAddEvidenceRoundTrips(): void
    {
        $staff  = $this->makeStaff('admin');
        $market = $this->makeMarket();
        $mid    = (int) $market['id'];

        $this->ctrl($staff, 'admin', 'post', [
            'criterion'    => 'unmet_need',
            'source_type'  => 'provider_interview',
            'source_name'  => 'Interview with 3 local plumbers',
            'metric_key'   => 'complaint_theme',
            'observed_at'  => '2026-12-20',
            'result_state' => 'observed',
            'confidence'   => '0.8',
            'notes'        => 'All three cited multi-day waits for emergency repairs',
        ])->addEvidence($mid);
        $this->trackNewRows($mid);

        $rows = $this->dbx->table('research_evidence')->where('market_id', $mid)->get()->getResultArray();
        $this->assertCount(1, $rows, 'evidence persisted via UI POST');
        $this->assertSame('unmet_need', $rows[0]['criterion']);
        $this->assertSame('observed', $rows[0]['result_state']);
    }

    public function testApprovalBlockedWithoutEvidence(): void
    {
        $staff  = $this->makeStaff('admin');
        $market = $this->makeMarket('review');
        $mid    = (int) $market['id'];

        $this->ctrl($staff, 'admin', 'post', [
            'decision'  => 'approved',
            'rationale' => 'Looks promising',
        ])->review($mid);

        $row = $this->dbx->table('markets')->where('id', $mid)->get()->getRowArray();
        $this->assertSame('review', $row['status'], 'approval without evidence must NOT transition');
    }

    public function testApprovalSucceedsWithCompleteEvidence(): void
    {
        $staff  = $this->makeStaff('admin');
        $market = $this->makeMarket('review');
        $mid    = (int) $market['id'];

        $evidence = new EvidenceService($this->dbx);
        $evidence->record($mid, [
            'criterion' => 'unmet_need', 'source_type' => 'provider_interview', 'source_name' => 'Interviews',
            'metric_key' => 'complaint_theme', 'observed_at' => '2026-12-20', 'result_state' => 'observed',
            'notes' => 'Recurring multi-day waits', 'source_geo_key' => (string) $market['geo_key'],
        ]);
        $evidence->record($mid, [
            'criterion' => 'economics', 'source_type' => 'manual', 'source_name' => 'Provider quotes',
            'metric_key' => 'average_ticket_usd', 'metric_value' => '450', 'unit' => 'usd', 'observed_at' => '2026-12-20',
            'result_state' => 'observed', 'source_geo_key' => (string) $market['geo_key'],
        ]);
        // Third criterion — the approval gate requires real-evidence coverage
        // breadth (3 of 6 criteria), not two hand-picked rows.
        $evidence->record($mid, [
            'criterion' => 'supply', 'source_type' => 'places_api', 'source_name' => 'Google Places',
            'metric_key' => 'active_supplier_count', 'metric_value' => 4, 'unit' => 'suppliers', 'observed_at' => '2026-12-20',
            'result_state' => 'observed', 'source_geo_key' => (string) $market['geo_key'],
        ]);
        $scoring = new MarketScoring($this->dbx, $evidence);
        $scoring->score($mid);
        $this->trackNewRows($mid);

        $this->ctrl($staff, 'admin', 'post', [
            'decision'  => 'approved',
            'rationale' => 'Evidence supports unmet need and workable economics',
        ])->review($mid);

        $row = $this->dbx->table('markets')->where('id', $mid)->get()->getRowArray();
        $this->assertSame('approved', $row['status'], 'evidence-backed approval transitions');
        $this->assertNotNull($row['reviewed_at']);
        $this->assertStringContainsString('Evidence supports', (string) $row['review_reason']);
    }

    public function testResearcherCannotApproveViaTransition(): void
    {
        // VA with markets.research but NOT markets.review hits the in-controller guard.
        $staff  = $this->makeStaff('va');
        $market = $this->makeMarket('review');
        $mid    = (int) $market['id'];

        $this->ctrl($staff, 'va', 'post', ['to' => 'approved', 'reason' => 'sneaky'])->transition($mid);

        $row = $this->dbx->table('markets')->where('id', $mid)->get()->getRowArray();
        $this->assertSame('review', $row['status'], 'researcher must not approve — review outcomes require markets.review');
    }

    public function testDryRunViaUiWritesNothing(): void
    {
        $staff  = $this->makeStaff('admin');
        $market = $this->makeMarket();
        $mid    = (int) $market['id'];

        $beforeScores = $this->dbx->table('market_scores')->countAllResults();
        $jobWatermark = (int) ($this->dbx->table('growth_jobs')->selectMax('id')->get()->getRowArray()['id'] ?? 0);
        $this->ctrl($staff, 'admin', 'post', ['dry_run' => '1'])->requestRun($mid);
        $this->trackNewRows($mid);

        $this->assertSame($beforeScores, $this->dbx->table('market_scores')->countAllResults(), 'dry-run writes no scores');
        $this->assertSame(
            0,
            (int) $this->dbx->table('research_runs')->where('market_id', $mid)->countAllResults(),
            'dry-run leaves no run row — the scaffolding row is deleted after synchronous execution'
        );
        $newJobs = (int) $this->dbx->table('growth_jobs')->where('id >', $jobWatermark)->countAllResults();
        $this->assertSame(0, $newJobs, 'dry-run enqueues no executable job — a worker must never turn a preview into real work');
    }
}
