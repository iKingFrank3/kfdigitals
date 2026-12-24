<?php

namespace Tests\Unit;

use App\Controllers\FunnelController;
use App\Controllers\Staff\ProspectsController;
use App\Models\DraftModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;
use CodeIgniter\Test\Mock\MockEmail;
use Config\Services;

/**
 * Staff-minted draft lifecycle — the two regressions the VA test run
 * exposed: preview links died at the 24h unsaved TTL, and typing the
 * prospect's email into the builder Save step fired the magic-link
 * email out of sequence.
 *
 * Contracts:
 *   - ProspectsController::preview mints a draft that stays live ~30 days.
 *   - saveEmail on a staff-minted draft + staff session still saves the
 *     lead/token but sends NO email.
 *   - A self-serve draft in the same request flow still sends the link.
 *   - upsertLead never clobbers an existing lead's business_name with ''.
 *
 * Note: the legacy staff session lives in $_SESSION (not the CI session
 * service) and PHP can't start a session after PHPUnit's banner output,
 * so staff state is assigned to $_SESSION directly and the staff
 * controller is built via reflection — the same harness style as
 * VaCapabilitiesTest.
 */
class StaffDraftLifecycleTest extends CIUnitTestCase
{
    use ControllerTestTrait;

    /** @var array<string,int[]> rows created by the fixture, deleted in tearDown */
    private array $ids = ['users' => [], 'leads' => [], 'templates' => [], 'site_drafts' => [], 'industries' => []];

    private $dbx;

    /** Saved 'tests' group config — restored in tearDown. */
    private array $testsCfg = [];

    protected function setUp(): void
    {
        parent::setUp();
        // Under ENVIRONMENT=testing every model resolves the 'tests' group
        // (SQLite :memory:, no schema). Repoint it at the dev MySQL config
        // — same DB the other DB-touching unit tests use — and drop the
        // cached shared connection so the new settings take effect.
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx = \Config\Database::connect();
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->ids['site_drafts'] as $id) {
            $this->dbx->table('site_drafts')->where('id', $id)->delete();
        }
        foreach ($this->ids['leads'] as $id) {
            $this->dbx->table('leads')->where('id', $id)->delete();
        }
        foreach ($this->ids['templates'] as $id) {
            $this->dbx->table('templates')->where('id', $id)->delete();
        }
        foreach ($this->ids['industries'] as $id) {
            $this->dbx->table('industries')->where('id', $id)->delete();
        }
        foreach ($this->ids['users'] as $id) {
            $this->dbx->table('users')->where('id', $id)->delete();
        }
        $_SESSION = [];
        // Put the SQLite 'tests' group back for the rest of the suite.
        config('Database')->tests = $this->testsCfg;
        $this->flushDbCache();
        parent::tearDown();
    }

    /** Drop cached shared connections so group-config edits take effect. */
    private function flushDbCache(): void
    {
        $prop = new \ReflectionProperty(\Config\Database::class, 'instances');
        $prop->setAccessible(true);
        $prop->setValue(null, []);
    }

    // ------------------------------------------------------ fixtures -------

    private function staffUser(): int
    {
        $this->dbx->table('users')->insert([
            'username'      => 'va-test-' . uniqid(),
            'email'         => 'va-' . uniqid() . '@test.local',
            'password_hash' => password_hash('x', PASSWORD_DEFAULT),
            'role'          => 'va',
            'is_active'     => 1,
        ]);
        $id = (int) $this->dbx->insertID();
        $this->ids['users'][] = $id;
        return $id;
    }

    private function lead(string $email = ''): int
    {
        $this->dbx->table('leads')->insert([
            'business_name'     => 'Lifecycle Test Co',
            'email'             => $email !== '' ? $email : null,
            'lead_status'       => 'new',
            'contact_priority'  => 'low',
            'created_at'        => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->dbx->insertID();
        $this->ids['leads'][] = $id;
        return $id;
    }

    /** Any active template backed by an engine manifest; inserts one if needed. */
    private function engineTemplateId(): int
    {
        $row = $this->dbx->table('templates')
            ->where('is_active', 1)->where('slug', 'mainstreet')
            ->get()->getRowArray();
        if ($row) {
            return (int) $row['id'];
        }
        $ind = $this->dbx->table('industries')->limit(1)->get()->getRowArray();
        if (! $ind) {
            $this->dbx->table('industries')->insert(['name' => 'T', 'slug' => 't-' . uniqid()]);
            $ind = ['id' => (int) $this->dbx->insertID()];
            $this->ids['industries'][] = (int) $ind['id'];
        }
        $this->dbx->table('templates')->insert([
            'industry_id'   => (int) $ind['id'],
            'name'          => 'Mainstreet',
            'slug'          => 'mainstreet-' . uniqid(),
            'template_type' => 'landing-page',
            'base_content'  => '{}',
            'is_active'     => 1,
        ]);
        $id = (int) $this->dbx->insertID();
        $this->ids['templates'][] = $id;
        return $id;
    }

    private function actAsStaff(int $userId): void
    {
        $_SESSION['user']       = ['id' => $userId];
        $_SESSION['staff_role'] = 'va';
    }

    /**
     * Build ProspectsController without StaffBase::initController — the
     * session can't start post-output in CLI, and everything preview()
     * needs (request/db/staff) can be injected directly.
     */
    private function prospectsController(int $staffId): ProspectsController
    {
        $ctrl = new ProspectsController();
        $ref  = new \ReflectionClass($ctrl);
        foreach ([
            'request'   => $this->request,
            'response'  => $this->response,
            'logger'    => service('logger'),
            'db'        => $this->dbx,
            'staff'     => ['id' => $staffId],
            'staffRole' => 'va',
        ] as $prop => $val) {
            $p = $ref->getProperty($prop);
            $p->setAccessible(true);
            $p->setValue($ctrl, $val);
        }
        return $ctrl;
    }

    private function mintStaffDraft(int $staffId, int $leadId, int $tplId): array
    {
        $this->request->setGlobal('post', [
            'lead_id'     => $leadId,
            'template_id' => $tplId,
        ]);
        $res  = $this->prospectsController($staffId)->preview();
        $body = json_decode(strip_tags((string) $res->getBody()), true);
        $this->assertTrue($body['success'] ?? false, 'staff preview failed: ' . (string) $res->getBody());
        $draft = (new DraftModel())->find((int) $body['draft_id']);
        $this->ids['site_drafts'][] = (int) $draft['id'];
        return $draft;
    }

    /** Counting email mock — send() increments instead of delivering. */
    private function countingEmail(): object
    {
        $email = new class(config('Email')) extends MockEmail {
            public int $sentCount = 0;
            public function send($autoClear = true)
            {
                $this->sentCount++;
                return $this->returnValue;
            }
        };
        Services::injectMock('email', $email);
        return $email;
    }

    private function postSaveEmail(string $code): void
    {
        // terms_accept mirrors the builder UI's required clickwrap checkbox
        // (compliance gate — self-serve saves are rejected without it;
        // staff-driven saves are exempt regardless).
        $this->request->setGlobal('post', [
            'email'        => 'prospect-' . uniqid() . '@test.local',
            'consent'      => '',
            'terms_accept' => '1',
        ]);
        $res = $this->controller(FunnelController::class)->execute('saveEmail', $code);
        $this->assertTrue(json_decode(strip_tags((string) $res->getBody()), true)['success'] ?? false,
            'saveEmail failed: ' . (string) $res->getBody());
    }

    // --------------------------------------------------------- tests -------

    public function testStaffPreviewDraftLivesThirtyDays(): void
    {
        $staffId = $this->staffUser();
        $this->actAsStaff($staffId);
        $leadId = $this->lead('prospect@test.local');
        $tplId  = $this->engineTemplateId();

        $draft = $this->mintStaffDraft($staffId, $leadId, $tplId);

        $days = (strtotime((string) $draft['expires_at']) - time()) / 86400;
        $this->assertGreaterThanOrEqual(29.0, $days,
            'staff preview draft expires too soon: ' . $draft['expires_at']);
        $this->assertSame($staffId, (int) ($draft['created_by_staff_id'] ?? 0));
    }

    public function testStaffSaveSuppressesMagicLinkButKeepsLead(): void
    {
        $staffId = $this->staffUser();
        $this->actAsStaff($staffId);
        $leadId = $this->lead('prospect@test.local');
        $tplId  = $this->engineTemplateId();
        $draft  = $this->mintStaffDraft($staffId, $leadId, $tplId);

        $email = $this->countingEmail();
        $this->postSaveEmail((string) $draft['code']);

        $this->assertSame(0, $email->sentCount, 'staff-minted draft emailed the prospect');
        $saved = (new DraftModel())->findByCode((string) $draft['code']);
        $this->assertSame('saved', $saved['status']);
        $this->assertNotEmpty($saved['save_token'], 'resume token still minted for the lead');
        // upsertLead keys on the submitted email, so it may point the draft
        // at a different lead row — what matters is persistence, not the id.
        $this->assertNotEmpty($saved['lead_id'], 'draft lost its lead');
    }

    public function testSelfServeSaveStillSendsMagicLink(): void
    {
        // No staff session — a buyer saving their own draft must still
        // get the resume link.
        unset($_SESSION['staff_role'], $_SESSION['user']);
        $tplId = $this->engineTemplateId();
        $draft = (new DraftModel())->createDraft($tplId);
        $this->ids['site_drafts'][] = (int) $draft['id'];

        $email = $this->countingEmail();
        $this->postSaveEmail((string) $draft['code']);

        $this->assertSame(1, $email->sentCount, 'self-serve draft did not email the resume link');
    }

    public function testSetSelectionKeepsNewPlanSlugs(): void
    {
        // Regression: setSelection used to pass the plan through
        // SiteFeatures::planSlug, which maps legacy 'pro' → 'business' —
        // silently downgrading every new-Pro buyer at checkout.
        $tplId = $this->engineTemplateId();
        $draft = (new DraftModel())->createDraft($tplId);
        $this->ids['site_drafts'][] = (int) $draft['id'];

        (new DraftModel())->setSelection((int) $draft['id'], 'pro', 'yearly', ['dfy-content']);
        $saved = (new DraftModel())->find((int) $draft['id']);

        $this->assertSame('pro', $saved['plan']);
        $this->assertSame('yearly', $saved['billing_cycle']);
        $this->assertSame(['dfy-content'], json_decode($saved['services'], true));

        (new DraftModel())->setSelection((int) $draft['id'], 'business', 'monthly', []);
        $this->assertSame('business', (new DraftModel())->find((int) $draft['id'])['plan']);
    }

    public function testEmptyContentNeverOverwritesLeadBusinessName(): void
    {
        $email  = 'keepme@test.local';
        $leadId = $this->lead($email);
        $this->dbx->table('leads')->where('id', $leadId)
            ->update(['business_name' => 'Real Business Name']);

        $controller = new FunnelController();
        $controller->initController($this->request, $this->response, $this->logger);
        $m = new \ReflectionMethod(FunnelController::class, 'upsertLead');
        $m->setAccessible(true);
        $m->invoke($controller, ['content' => [], 'utm' => []], $email, false);

        $row = $this->dbx->table('leads')->where('id', $leadId)->get()->getRowArray();
        $this->assertSame('Real Business Name', $row['business_name']);
    }
}
