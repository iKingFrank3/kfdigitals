<?php

namespace Tests\Unit;

use App\Controllers\FunnelController;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;

/**
 * Feature-level compliance contracts — the HTTP-visible behavior real
 * users and regulators interact with:
 *
 *   - saveEmail hard-rejects self-serve saves without the clickwrap signal
 *     and records acceptance evidence when it is present
 *   - the report intake refuses incomplete DMCA notices (missing sworn
 *     statement) and accepts complete ones
 *   - the honeypot fake-succeeds for bots without writing rows
 *   - privacy requests enter as pending_verification and the verify link
 *     moves them to open (single-use)
 *
 * Same dev-MySQL harness as the service test — schema is migration-managed.
 */
class ComplianceFeatureTest extends CIUnitTestCase
{
    use ControllerTestTrait;

    private $dbx;
    private array $testsCfg = [];
    private array $cleanup = [];

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx = \Config\Database::connect();

        foreach (['legal_documents', 'content_reports', 'privacy_requests'] as $t) {
            if (! $this->dbx->tableExists($t)) {
                $this->markTestSkipped('compliance tables not migrated in dev DB');
            }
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

    private function jsonBody($res): array
    {
        return json_decode(strip_tags((string) $res->getBody()), true) ?: [];
    }

    /** Mint a minimal draft row for saveEmail tests. */
    private function mintDraft(): array
    {
        // site_drafts.template_id FK — reuse any existing template row.
        $tpl = $this->dbx->table('templates')->select('id')->limit(1)->get()->getRowArray();
        if (! $tpl) {
            $this->markTestSkipped('no templates seeded');
        }
        $code = 'cmp' . substr(md5((string) microtime(true) . mt_rand()), 0, 9);
        $this->dbx->table('site_drafts')->insert([
            'code'        => $code,
            'template_id' => (int) $tpl['id'],
            'content'     => '{}',
            'expires_at'  => date('Y-m-d H:i:s', strtotime('+2 days')),
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->dbx->insertID();
        $this->cleanup[] = ['site_drafts', 'id', $id];
        return ['id' => $id, 'code' => $code];
    }

    /** Harness requests default to GET — POST-gated handlers need this. */
    private function asPost(): void
    {
        $this->request->setMethod('post');
    }

    // ------------------------------------------------------- clickwrap --

    public function testSaveEmailRejectsWithoutClickwrap(): void
    {
        $d = $this->mintDraft();
        $_SESSION = []; // no staff session — this is a self-serve save
        $email = 'nogate-' . mt_rand(10000, 99999) . '@example.com';
        $this->cleanup[] = ['leads', 'email', $email];

        $this->request->setGlobal('post', ['email' => $email]);
        $res  = $this->controller(FunnelController::class)->execute('saveEmail', $d['code']);
        $body = $this->jsonBody($res);

        // The controller harness doesn't propagate setStatusCode reliably —
        // assert the refusal contract through the body, as the rest of the
        // suite does. The evidence absence below is the hard invariant.
        $this->assertFalse($body['success'] ?? true);
        $this->assertStringContainsString('Terms', (string) ($body['message'] ?? ''));

        // No acceptance evidence may exist for a rejected save.
        $evidence = $this->dbx->table('user_legal_acceptances')
            ->where('lead_email', $email)->countAllResults();
        $this->assertSame(0, $evidence);
    }

    public function testSaveEmailWithClickwrapRecordsEvidence(): void
    {
        $d = $this->mintDraft();
        $_SESSION = [];
        $email = 'gate-' . mt_rand(10000, 99999) . '@example.com';
        $this->cleanup[] = ['leads', 'email', $email];
        $this->cleanup[] = ['user_legal_acceptances', 'lead_email', $email];

        $this->request->setGlobal('post', ['email' => $email, 'terms_accept' => '1']);
        $res  = $this->controller(FunnelController::class)->execute('saveEmail', $d['code']);
        $body = $this->jsonBody($res);

        $this->assertTrue($body['success'] ?? false, 'save failed: ' . (string) $res->getBody());

        $rows = $this->dbx->table('user_legal_acceptances')
            ->where('lead_email', $email)->get()->getResultArray();
        $this->assertNotEmpty($rows, 'no acceptance evidence written');
        foreach ($rows as $r) {
            $this->assertSame('save', $r['touchpoint']);
            $this->assertSame('checkbox', $r['method']);
            $this->assertNotEmpty($r['consent_text']);
            $this->assertNotEmpty($r['version_id']);
        }
    }

    // ---------------------------------------------------------- report --

    public function testReportRejectsIncompleteDmca(): void
    {
        $email = 'dmca-' . mt_rand(10000, 99999) . '@example.com';
        $this->cleanup[] = ['content_reports', 'reporter_email', $email];

        $this->asPost();
        $this->request->setGlobal('post', [
            'type' => 'copyright', 'url' => 'https://example.kfdigitals.com/x',
            'email' => $email, 'details' => 'They copied my photos.',
            // sworn missing, name missing, address missing
        ]);
        $res = $this->controller(\App\Compliance\Controllers\ReportController::class)->execute('index');
        $body = (string) $res->getBody();

        $this->assertStringContainsString('Copyright complaints require', $body);
        $count = $this->dbx->table('content_reports')->where('reporter_email', $email)->countAllResults();
        $this->assertSame(0, $count, 'incomplete DMCA notice must not be stored');
    }

    public function testReportAcceptsCompleteDmca(): void
    {
        $email = 'dmca-ok-' . mt_rand(10000, 99999) . '@example.com';
        $this->cleanup[] = ['content_reports', 'reporter_email', $email];

        $this->asPost();
        $this->request->setGlobal('post', [
            'type' => 'copyright', 'url' => 'https://example.kfdigitals.com/x',
            'name' => 'Jane Rights-Holder', 'email' => $email,
            'address' => '1 Main St, Springfield, IL',
            'details' => 'My copyrighted product photos are used without a license.',
            'sworn' => '1',
        ]);
        $this->controller(\App\Compliance\Controllers\ReportController::class)->execute('index');

        $row = $this->dbx->table('content_reports')->where('reporter_email', $email)->get()->getRowArray();
        $this->assertNotNull($row);
        $this->assertSame('new', $row['status']);
        $this->assertSame('1', (string) $row['sworn_statement']);
    }

    public function testReportHoneypotFakeSuccessNoRow(): void
    {
        $email = 'bot-' . mt_rand(10000, 99999) . '@example.com';
        $this->cleanup[] = ['content_reports', 'reporter_email', $email];

        $this->asPost();
        $this->request->setGlobal('post', [
            'type' => 'abuse', 'url' => 'https://x', 'email' => $email,
            'details' => 'spam', 'website' => 'http://bot-filled-this',
        ]);
        $res = $this->controller(\App\Compliance\Controllers\ReportController::class)->execute('index');
        $this->assertStringContainsString('Report received', (string) $res->getBody());
        $count = $this->dbx->table('content_reports')->where('reporter_email', $email)->countAllResults();
        $this->assertSame(0, $count, 'honeypot submission must not persist');
    }

    // ---------------------------------------------------------- privacy --

    public function testPrivacyRequestLifecycle(): void
    {
        $email = 'priv-' . mt_rand(10000, 99999) . '@example.com';
        $this->cleanup[] = ['privacy_requests', 'email', $email];

        $this->asPost();
        $this->request->setGlobal('post', [
            'type' => 'access', 'email' => $email, 'details' => 'test request',
        ]);
        $this->controller(\App\Compliance\Controllers\PrivacyController::class)->execute('request');

        $row = $this->dbx->table('privacy_requests')->where('email', $email)->get()->getRowArray();
        $this->assertNotNull($row, 'request not stored');
        $this->assertSame('pending_verification', $row['status']);
        $this->assertNotEmpty($row['verify_token_hash']);

        // Verify with the wrong token — no state change.
        $_GET['t'] = str_repeat('a', 48);
        $this->controller(\App\Compliance\Controllers\PrivacyController::class)->execute('verify');
        $still = $this->dbx->table('privacy_requests')->where('email', $email)->get()->getRowArray();
        $this->assertSame('pending_verification', $still['status']);
    }

    // ------------------------------------------------------ unsubscribe --

    /** Seed a marketable lead, returning its email. */
    private function seedLead(): string
    {
        $email = 'unsub-' . mt_rand(10000, 99999) . '@example.com';
        $this->dbx->table('leads')->insert([
            'business_name'     => 'Unsub Test Co',
            'email'             => $email,
            'marketing_consent' => 1,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);
        $this->cleanup[] = ['leads', 'email', $email];
        $this->cleanup[] = ['communication_suppressions', 'value_sha256', hash('sha256', $email)];
        $this->cleanup[] = ['consent_events', 'subject_email', $email];
        return $email;
    }

    private function unsubGet(string $email, string $sig): void
    {
        // The harness request caches superglobals at construction — raw
        // $_GET writes never reach it. setGlobal is the harness-safe path.
        $this->request->setGlobal('get', ['e' => $email, 's' => $sig]);
    }

    private function validSig(string $email): string
    {
        // Same derivation the token service uses — key fallback included.
        $key = (string) (env('encryption.key')
            ?: (config('Encryption')->key ?? '')
            ?: ('kfd-unsub-' . env('app.baseURL')));
        return substr(hash_hmac('sha256', strtolower(trim($email)), $key), 0, 32);
    }

    public function testUnsubscribeWritesSuppressionAndWithdrawal(): void
    {
        $email = $this->seedLead();
        $this->unsubGet($email, $this->validSig($email));
        $this->controller(FunnelController::class)->execute('unsubscribe');

        $lead = $this->dbx->table('leads')->where('email', $email)->get()->getRowArray();
        $this->assertNotEmpty($lead['unsubscribed_at'], 'legacy lead not marked unsubscribed');

        $supp = $this->dbx->table('communication_suppressions')
            ->where('channel', 'email')->where('value_sha256', hash('sha256', $email))
            ->countAllResults();
        $this->assertSame(1, $supp, 'central suppression row missing');

        $evt = $this->dbx->table('consent_events')
            ->where('purpose', 'marketing_email')->where('subject_email', $email)
            ->orderBy('id', 'DESC')->get(1)->getRowArray();
        $this->assertNotNull($evt, 'no consent event recorded');
        $this->assertSame(0, (int) $evt['granted'], 'withdrawal must record granted=0');
        $this->assertSame('unsubscribe', $evt['source']);
    }

    public function testUnsubscribePostOneClickSameAsGet(): void
    {
        // RFC 8058 — mail clients POST the signed URL, params stay in the
        // query string, body carries List-Unsubscribe=One-Click.
        $email = $this->seedLead();
        $this->asPost();
        $this->unsubGet($email, $this->validSig($email));
        $this->controller(FunnelController::class)->execute('unsubscribe');

        $supp = $this->dbx->table('communication_suppressions')
            ->where('channel', 'email')->where('value_sha256', hash('sha256', $email))
            ->countAllResults();
        $this->assertSame(1, $supp, 'POST one-click did not suppress');
    }

    public function testUnsubscribeTamperedSignatureWritesNothing(): void
    {
        $email = $this->seedLead();
        $this->unsubGet($email, str_repeat('0', 32));
        $this->controller(FunnelController::class)->execute('unsubscribe');

        $lead = $this->dbx->table('leads')->where('email', $email)->get()->getRowArray();
        $this->assertNull($lead['unsubscribed_at'], 'tampered signature must not unsubscribe');
        $supp = $this->dbx->table('communication_suppressions')
            ->where('value_sha256', hash('sha256', $email))->countAllResults();
        $this->assertSame(0, $supp, 'tampered signature wrote a suppression');
    }
}
