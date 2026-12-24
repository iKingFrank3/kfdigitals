<?php

namespace Tests\Unit;

use App\Controllers\Staff\InboxController;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;

/**
 * /staff/inbox/item/{type}/{id} — the detail endpoint behind the
 * click-to-open modal. Covers the full-body payload and the visibility
 * rules: admins see everything, VAs only their own or unassigned rows.
 *
 * Reflection-injection harness (same as ComplianceGatesTest) — CLI can't
 * boot the staff session post-output.
 */
class StaffInboxItemTest extends CIUnitTestCase
{
    use ControllerTestTrait;

    private $dbx;
    private array $testsCfg = [];
    private array $ids = ['users' => [], 'support_tickets' => [], 'contact_submissions' => []];

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx = \Config\Database::connect();
        if (! $this->dbx->tableExists('support_tickets') || ! $this->dbx->tableExists('contact_submissions')) {
            $this->markTestSkipped('inbox tables not present');
        }
    }

    protected function tearDown(): void
    {
        foreach (['support_tickets', 'contact_submissions'] as $t) {
            foreach ($this->ids[$t] as $id) {
                try {
                    $this->dbx->table($t)->where('id', $id)->delete();
                } catch (\Throwable) {
                }
            }
        }
        foreach ($this->ids['users'] as $id) {
            try {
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

    private function makeUser(string $role): int
    {
        $this->dbx->table('users')->insert([
            'username'      => 'inbx-' . $role . '-' . substr(uniqid(), -6),
            'email'         => 'inbx-' . $role . '-' . uniqid() . '@test.local',
            'password_hash' => password_hash('x', PASSWORD_DEFAULT),
            'role'          => $role,
            'is_active'     => 1,
        ]);
        $id = (int) $this->dbx->insertID();
        $this->ids['users'][] = $id;
        return $id;
    }

    private function makeTicket(?int $assignedTo): int
    {
        $this->dbx->table('support_tickets')->insert([
            'ticket_number'  => 'T-' . mt_rand(10000, 99999),
            'customer_name'  => 'Test Customer',
            'customer_email' => 'cust@example.com',
            'subject'        => 'Cannot update my homepage',
            'category'       => 'support',
            'priority'       => 'medium',
            'status'         => 'open',
            'description'    => "Full body line one.\nFull body line two — this text is long enough to prove truncation is gone.",
            'assigned_to'    => $assignedTo,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->dbx->insertID();
        $this->ids['support_tickets'][] = $id;
        return $id;
    }

    private function makeContact(?int $assignedTo): int
    {
        $this->dbx->table('contact_submissions')->insert([
            'name'        => 'Prospect Person',
            'email'       => 'prospect@example.com',
            'message'     => "I need a website for my bakery.\nMulti-line body proves the full message renders.",
            'source'      => 'contact_form',
            'status'      => 'new',
            'assigned_to' => $assignedTo,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->dbx->insertID();
        $this->ids['contact_submissions'][] = $id;
        return $id;
    }

    private function ctrl(int $staffId, string $role): InboxController
    {
        $ctrl = new InboxController();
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

    private function json($res): array
    {
        return json_decode(strip_tags((string) $res->getBody()), true) ?: [];
    }

    public function testAdminGetsFullTicketDetail(): void
    {
        $admin = $this->makeUser('admin');
        $tid   = $this->makeTicket(null);
        $res   = $this->ctrl($admin, 'admin')->item('ticket', $tid);
        $body  = $this->json($res);

        $this->assertTrue($body['success'] ?? false, 'admin ticket fetch failed: ' . (string) $res->getBody());
        $this->assertSame('Cannot update my homepage', $body['item']['subject']);
        $this->assertStringContainsString('line two', $body['item']['description'], 'full body missing');
        $this->assertSame('ticket', $body['type']);
    }

    public function testAdminGetsFullContactDetail(): void
    {
        $admin = $this->makeUser('admin');
        $cid   = $this->makeContact(null);
        $res   = $this->ctrl($admin, 'admin')->item('contact', $cid);
        $body  = $this->json($res);

        $this->assertTrue($body['success'] ?? false, 'admin contact fetch failed');
        $this->assertStringContainsString('bakery', $body['item']['message']);
    }

    public function testVaSeesUnassignedAndOwnButNotOthers(): void
    {
        $va    = $this->makeUser('va');
        $other = $this->makeUser('va');

        $unassigned = $this->makeTicket(null);
        $mine       = $this->makeTicket($va);
        $theirs     = $this->makeTicket($other);

        $r1 = $this->json($this->ctrl($va, 'va')->item('ticket', $unassigned));
        $this->assertTrue($r1['success'] ?? false, 'VA should read unassigned rows');

        $r2 = $this->json($this->ctrl($va, 'va')->item('ticket', $mine));
        $this->assertTrue($r2['success'] ?? false, 'VA should read own rows');

        $r3 = $this->json($this->ctrl($va, 'va')->item('ticket', $theirs));
        $this->assertNotTrue($r3['success'] ?? false, 'VA must not read rows owned by another staffer');
    }

    public function testInvalidTypeRejected(): void
    {
        $admin = $this->makeUser('admin');
        $res   = $this->ctrl($admin, 'admin')->item('bogus', 1);
        $body  = $this->json($res);
        $this->assertNotTrue($body['success'] ?? false, 'bogus type must fail');
    }

    public function testMissingRowIs404(): void
    {
        $admin = $this->makeUser('admin');
        $res   = $this->ctrl($admin, 'admin')->item('ticket', 999999);
        $body  = $this->json($res);
        $this->assertNotTrue($body['success'] ?? false, 'missing row must fail');
    }
}
