<?php

namespace Tests\Unit;

use App\Controllers\Account\ReacceptController;
use App\Controllers\Staff\ComplianceController;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;

/**
 * Runtime coverage for the two compliance surfaces the harness CAN reach:
 *
 *   - the material-change reacceptance interstitial: pending users see
 *     the documents, POSTing acceptance writes evidence and clears the
 *     pending state — the exact loop the reaccept filter depends on
 *   - the staff compliance dashboard: index renders with live counts,
 *     suppression add writes the row AND the staff audit trail
 *
 * Staff controllers are built by reflection injection (same harness as
 * StaffDraftLifecycleTest) because the CLI session can't boot post-output.
 */
class ComplianceGatesTest extends CIUnitTestCase
{
    use ControllerTestTrait;

    private $dbx;
    private array $testsCfg = [];
    private array $ids = ['users' => []];
    private array $cleanup = [];

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx = \Config\Database::connect();
        if (! $this->dbx->tableExists('user_legal_acceptances')) {
            $this->markTestSkipped('compliance tables not migrated');
        }
        // ReacceptController bootstraps the PHP session itself when none is
        // active — and a fresh session_start() would RESET $_SESSION, wiping
        // the injected user. Pre-starting one makes bootSession a no-op so
        // the fixture user survives into the controller.
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->cleanup as [$table, $key, $value]) {
            try {
                $this->dbx->table($table)->where($key, $value)->delete();
            } catch (\Throwable) {
            }
        }
        foreach ($this->ids['users'] as $id) {
            try {
                $this->dbx->table('user_legal_acceptances')->where('user_id', $id)->delete();
                $this->dbx->table('users')->where('id', $id)->delete();
            } catch (\Throwable) {
            }
        }
        $_SESSION = [];
        $cfg = config('Database');
        $cfg->tests = $this->testsCfg;
        $this->flushDbCache();
        parent::tearDown();
    }

    private function flushDbCache(): void
    {
        $ref = new \ReflectionProperty(\Config\Database::class, 'instances');
        $ref->setAccessible(true);
        $ref->setValue(null, []);
    }

    private function makeUser(string $role): array
    {
        $email = 'cg-' . $role . '-' . uniqid() . '@test.local';
        $this->dbx->table('users')->insert([
            'username'      => 'cg-' . $role . '-' . substr(uniqid(), -6),
            'email'         => $email,
            'password_hash' => password_hash('x', PASSWORD_DEFAULT),
            'role'          => $role,
            'is_active'     => 1,
        ]);
        $id = (int) $this->dbx->insertID();
        $this->ids['users'][] = $id;
        return ['id' => $id, 'email' => $email];
    }

    // ---------------------------------------------------- reaccept flow --

    public function testReacceptShowsPendingThenClearsOnPost(): void
    {
        $user = $this->makeUser('customer');
        $_SESSION['user'] = ['id' => $user['id'], 'email' => $user['email']];

        $legal = new \App\Compliance\Services\LegalDocuments();
        // A never-consented legacy user must have pending material docs —
        // this is the migration-path gate working as designed.
        $pending = $legal->pendingAcceptances('reaccept', $user['id'], $user['email']);
        $this->assertNotEmpty($pending, 'legacy user should have pending acceptances');

        // GET renders the interstitial with document links.
        $res  = $this->controller(ReacceptController::class)->execute('index');
        $body = (string) $res->getBody();
        $this->assertStringContainsString('accept', strtolower($body));

        // POST acceptance — evidence written, pending cleared.
        $this->request->setMethod('post');
        $this->request->setGlobal('post', ['accept' => '1']);
        $res2  = $this->controller(ReacceptController::class)->execute('index');
        $json  = json_decode(strip_tags((string) $res2->getBody()), true);
        $this->assertTrue($json['success'] ?? false, 'reaccept POST failed: ' . (string) $res2->getBody());

        $after = $legal->pendingAcceptances('reaccept', $user['id'], $user['email']);
        $this->assertSame([], $after, 'acceptance did not clear pending state');

        // Evidence rows reference the reaccept touchpoint.
        $rows = $this->dbx->table('user_legal_acceptances')
            ->where('user_id', $user['id'])->get()->getResultArray();
        $this->assertNotEmpty($rows);
        foreach ($rows as $r) {
            $this->assertSame('reaccept', $r['touchpoint']);
        }
    }

    public function testReacceptRejectsWithoutConfirmation(): void
    {
        $user = $this->makeUser('customer');
        $_SESSION['user'] = ['id' => $user['id'], 'email' => $user['email']];

        $this->request->setMethod('post');
        $this->request->setGlobal('post', []); // no 'accept'
        $res = $this->controller(ReacceptController::class)->execute('index');

        $count = $this->dbx->table('user_legal_acceptances')
            ->where('user_id', $user['id'])->countAllResults();
        $this->assertSame(0, $count, 'evidence written without affirmative confirmation');
    }

    // -------------------------------------------------- staff dashboard --

    /** ComplianceController with StaffBase deps injected, no session boot. */
    private function staffCompliance(int $staffId): ComplianceController
    {
        $ctrl = new ComplianceController();
        $ref  = new \ReflectionClass($ctrl);
        foreach ([
            'request'   => $this->request,
            'response'  => $this->response,
            'logger'    => service('logger'),
            'db'        => $this->dbx,
            'staff'     => ['id' => $staffId],
            'staffRole' => 'admin',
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

    public function testDashboardRendersWithCounts(): void
    {
        $admin = $this->makeUser('admin');
        $_SESSION['user'] = ['id' => $admin['id']];
        $_SESSION['staff_role'] = 'admin';

        $res  = $this->staffCompliance($admin['id'])->index();
        $body = (string) $res->getBody();

        $this->assertStringContainsString('ompliance', $body);
        // The four operational sections must all render.
        foreach (['uppression', 'eport', 'rivacy'] as $marker) {
            $this->assertStringContainsString($marker, $body, "dashboard missing {$marker} section");
        }
    }

    public function testSuppressionAddWritesRowAndAudit(): void
    {
        $admin = $this->makeUser('admin');
        $_SESSION['user'] = ['id' => $admin['id']];
        $_SESSION['staff_role'] = 'admin';

        $email = 'staffsupp-' . mt_rand(10000, 99999) . '@example.com';
        $norm  = strtolower($email);
        $this->cleanup[] = ['communication_suppressions', 'value_sha256', hash('sha256', $norm)];

        $this->request->setMethod('post');
        $this->request->setGlobal('post', ['value' => $email, 'reason' => 'complaint']);
        $this->staffCompliance($admin['id'])->suppressionAdd();

        $row = $this->dbx->table('communication_suppressions')
            ->where('value_sha256', hash('sha256', $norm))->get()->getRowArray();
        $this->assertNotNull($row, 'suppression row not written');
        $this->assertSame('complaint', $row['reason']);
        $this->assertSame($admin['id'], (int) ($row['created_by'] ?? 0));

        // Every staff mutation must leave an audit trail.
        if ($this->dbx->tableExists('staff_audit')) {
            $audit = $this->dbx->table('staff_audit')
                ->where('actor_id', $admin['id'])
                ->like('action', 'compliance')
                ->orderBy('id', 'DESC')->get(1)->getRowArray();
            $this->assertNotNull($audit, 'no staff_audit row for the suppression add');
            $this->cleanup[] = ['staff_audit', 'id', (int) $audit['id']];
        }
    }
}
