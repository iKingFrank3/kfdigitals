<?php

namespace Tests\Unit;

use App\Controllers\MarketLeadController;
use App\Services\Growth\HostRegistry;
use App\Services\Growth\MarketAssetPublisher;
use App\Services\Growth\MarketRegistry;
use App\Services\GrowthFlags;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;
use Config\Database;

/**
 * P5 endpoint proofs — the thin HTTP layer over ConsumerLeadService.
 *
 *  - honeypot submissions fake success and write NOTHING
 *  - intake 404s on any host that is not a published, flag-enabled
 *    market-asset host (marketing root, unknown subdomains, customer hosts)
 *  - valid intake on an asset host writes the encrypted lead
 *  - withdrawal: bad tokens 404 without mutation, GET never mutates,
 *    POST executes exactly once and purges contact irrevocably
 *
 * Reflection-injection harness (same as StaffInboxItemTest) — CLI can't
 * boot a full routed request with host headers post-output.
 */
class GrowthLeadEndpointsTest extends CIUnitTestCase
{
    use ControllerTestTrait;

    private $dbx;
    private array $testsCfg = [];
    private array $userIds = [];
    private array $marketIds = [];
    private array $assetIds = [];
    private array $leadIds = [];
    private array $claimLabels = [];
    private array $flagBackup = [];
    private string $runKey;
    private int $fixtureUserId = 0;
    private bool $createdPrivacyDoc = false;
    private ?int $privacyDocId = null;
    private string $origHost;

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx    = Database::connect();
        $this->runKey = 'ep-' . bin2hex(random_bytes(4));
        $this->origHost = (string) ($_SERVER['HTTP_HOST'] ?? '');

        $this->dbx->table('users')->insert([
            'username' => $this->runKey . '-fx',
            'email'    => $this->runKey . '-fx@fixture.local',
        ]);
        $this->fixtureUserId = (int) $this->dbx->insertID();
        $this->userIds[] = $this->fixtureUserId;

        $this->ensurePrivacyDoc();
    }

    protected function tearDown(): void
    {
        foreach ($this->leadIds as $id) {
            $lead = $this->dbx->table('consumer_leads')->where('id', $id)->get()->getRowArray();
            $this->dbx->table('consumer_lead_events')->where('lead_id', $id)->delete();
            $this->dbx->table('consumer_leads')->where('id', $id)->delete();
            if ($lead) {
                $this->dbx->table('consent_events')->where('id', (int) $lead['consent_event_id'])->delete();
                $this->dbx->table('consent_events')->where('source', 'market:' . $lead['public_id'])->delete();
            }
        }
        foreach ($this->claimLabels as $label) {
            $this->dbx->table('host_claims')->where('host_label', $label)->delete();
        }
        foreach ($this->assetIds as $id) {
            $this->dbx->table('host_claims')->where('market_asset_id', $id)->delete();
            $target = $this->dbx->table('seo_targets')->where('asset_id', $id)->get()->getRowArray();
            if ($target) {
                $this->dbx->table('seo_page_versions')->where('target_id', $target['id'])->update(['based_on_id' => null]);
                $this->dbx->table('seo_page_versions')->where('target_id', $target['id'])->delete();
                $this->dbx->table('growth_funnel_events')->where('target_id', $target['id'])->delete();
                $this->dbx->table('seo_targets')->where('id', $target['id'])->delete();
            }
            $this->dbx->table('asset_lifecycle_events')
                ->where('asset_type', 'market_asset')->where('asset_id', $id)->delete();
            $this->dbx->table('market_assets')->where('id', $id)->delete();
        }
        foreach ($this->marketIds as $id) {
            $this->dbx->table('market_pipeline_events')->where('market_id', $id)->delete();
            $this->dbx->table('markets')->where('id', $id)->delete();
        }
        if ($this->createdPrivacyDoc && $this->privacyDocId !== null) {
            $this->dbx->table('legal_document_versions')->where('document_id', $this->privacyDocId)->delete();
            $this->dbx->table('legal_documents')->where('id', $this->privacyDocId)->delete();
        }
        foreach ($this->userIds as $id) {
            $this->dbx->table('users')->where('id', $id)->delete();
        }
        // Restore flag states exactly as found.
        foreach ($this->flagBackup as $key => $enabled) {
            $this->dbx->table('growth_feature_flags')->where('flag_key', $key)->update(['enabled' => $enabled]);
        }
        GrowthFlags::resetCache();
        $_SERVER['HTTP_HOST'] = $this->origHost;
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

    // --------------------------------------------------------- fixtures --

    private function ensurePrivacyDoc(): void
    {
        $row = $this->dbx->table('legal_documents')->where('slug', 'privacy')->where('is_active', 1)
            ->get()->getRowArray();
        if ($row) {
            return;
        }
        $this->dbx->table('legal_documents')->insert([
            'slug' => 'privacy', 'title' => 'Privacy Policy', 'product' => 'kfdigitals',
            'path' => '/privacy', 'is_active' => 1, 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $this->privacyDocId = (int) $this->dbx->insertID();
        $this->createdPrivacyDoc = true;
        $this->dbx->table('legal_document_versions')->insert([
            'document_id'  => $this->privacyDocId,
            'version'      => '1.0',
            'body_html'    => '<p>test privacy</p>',
            'sha256'       => hash('sha256', 'test privacy'),
            'is_material'  => 0,
            'published_at' => gmdate('Y-m-d H:i:s'),
            'published_by' => $this->fixtureUserId,
        ]);
    }

    /** Enable growth flags for the duration of one test; restored in tearDown. */
    private function enableFlags(array $keys): void
    {
        foreach ($keys as $key) {
            if (! array_key_exists($key, $this->flagBackup)) {
                $row = $this->dbx->table('growth_feature_flags')->where('flag_key', $key)->get()->getRowArray();
                $this->flagBackup[$key] = (int) ($row['enabled'] ?? 0);
            }
            $this->dbx->table('growth_feature_flags')->where('flag_key', $key)->update(['enabled' => 1]);
        }
        GrowthFlags::resetCache();
    }

    /** Published asset behind a claimed host label; returns [asset, label]. */
    private function liveAssetHost(): array
    {
        $registry = new MarketRegistry($this->dbx);
        $market   = $registry->register('pool cleaning ' . $this->runKey, 'city', ['city' => 'Testville', 'state' => 'TX']);
        $this->assertNotNull($market);
        $this->marketIds[] = (int) $market['id'];
        $this->dbx->table('markets')->where('id', $market['id'])->update(['status' => 'approved']);

        $tpl = $this->dbx->table('templates')->where('slug', 'market-neutral')->get()->getRowArray();
        $this->assertNotNull($tpl, 'market-neutral template row must exist');
        $result = (new MarketAssetPublisher($this->dbx))->createForMarket(
            (int) $market['id'], (int) $tpl['id'], $this->fixtureUserId
        );
        $this->assertNotNull($result['asset'], 'asset fixture failed: ' . ($result['error'] ?? '?'));
        $asset = $result['asset'];
        $this->assetIds[] = (int) $asset['id'];
        $this->dbx->table('market_assets')->where('id', $asset['id'])->update(['status' => 'published']);

        $label = 'ep' . strtolower(preg_replace('/[^a-z0-9]/', '', $this->runKey));
        $this->claimLabels[] = $label;
        $claim = (new HostRegistry($this->dbx))->claimForAsset($label, (int) $asset['id']);
        $this->assertNotNull($claim, 'host claim fixture failed');

        $asset['status'] = 'published';
        return [$asset, $label];
    }

    private function ctrl(): MarketLeadController
    {
        $ctrl = new MarketLeadController();
        $ref  = new \ReflectionClass($ctrl);
        foreach ([
            'request'  => $this->request,
            'response' => $this->response,
            'logger'   => service('logger'),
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

    private function validPost(array $overrides = []): array
    {
        return array_merge([
            'service_key'  => 'pool-cleaning',
            'city'         => 'Testville',
            'state_code'   => 'TX',
            'postal_code'  => '78040',
            'urgency'      => 'week',
            'name'         => 'Casey Consumer',
            'email'        => 'casey@example.test',
            'phone'        => '(956) 555-0142',
            'public_scope' => 'Weekly residential pool cleaning',
            'consent'      => '1',
            'landing_path' => '/',
        ], $overrides);
    }

    private function jsonBody($response): array
    {
        return json_decode(strip_tags((string) $response->getBody()), true) ?: [];
    }

    // ================================================== intake surface ==

    public function testHoneypotFakesSuccessAndWritesNothing(): void
    {
        [, $label] = $this->liveAssetHost();
        $this->enableFlags(['growth.assets', 'growth.consumer_leads']);
        $_SERVER['HTTP_HOST'] = $label . '.kfdigitals.com';

        $before      = $this->dbx->table('consumer_leads')->countAllResults();
        $consentBefore = $this->dbx->table('consent_events')->where('subject_email', 'casey@example.test')->countAllResults();
        $this->request->setGlobal('post', $this->validPost(['website' => 'http://spam.example']));
        $res = $this->ctrl()->intake();

        $this->assertSame(200, $res->getStatusCode());
        $body = $this->jsonBody($res);
        $this->assertTrue($body['success'] ?? false, 'honeypot must fake success');
        $this->assertSame($before, $this->dbx->table('consumer_leads')->countAllResults(), 'honeypot must write nothing');
        $this->assertSame(
            $consentBefore,
            $this->dbx->table('consent_events')->where('subject_email', 'casey@example.test')->countAllResults(),
            'honeypot must not write consent rows either'
        );
    }

    public function testIntake404OnNonAssetHost(): void
    {
        $this->enableFlags(['growth.assets', 'growth.consumer_leads']);
        $_SERVER['HTTP_HOST'] = 'kfdigitals.com'; // marketing root — no asset

        $this->request->setGlobal('post', $this->validPost());
        $res = $this->ctrl()->intake();
        $this->assertSame(404, $res->getStatusCode());

        $_SERVER['HTTP_HOST'] = 'never-claimed-xq.kfdigitals.com';
        $res2 = $this->ctrl()->intake();
        $this->assertSame(404, $res2->getStatusCode());
    }

    public function testIntake404WhenFlagsOff(): void
    {
        [, $label] = $this->liveAssetHost();
        // Flags are seeded OFF — do NOT enable them.
        GrowthFlags::resetCache();
        $_SERVER['HTTP_HOST'] = $label . '.kfdigitals.com';

        $this->request->setGlobal('post', $this->validPost());
        $res = $this->ctrl()->intake();
        $this->assertSame(404, $res->getStatusCode(), 'flags off must fail closed');
    }

    public function testValidIntakeWritesEncryptedLead(): void
    {
        [, $label] = $this->liveAssetHost();
        $this->enableFlags(['growth.assets', 'growth.consumer_leads']);
        $_SERVER['HTTP_HOST'] = $label . '.kfdigitals.com';

        $this->request->setGlobal('post', $this->validPost());
        $res  = $this->ctrl()->intake();
        $body = $this->jsonBody($res);

        $this->assertSame(200, $res->getStatusCode(), json_encode($body));
        $this->assertTrue($body['success'] ?? false);
        $this->assertNotEmpty($body['public_id'] ?? '');
        $this->assertNotEmpty($body['withdraw'] ?? '');
        $this->assertStringContainsString('/market-leads/withdraw/', (string) $body['withdraw']);
        // Response must never echo contact data.
        $this->assertStringNotContainsString('casey@example.test', (string) $res->getBody());
        $this->assertStringNotContainsString('555-0142', (string) $res->getBody());

        $lead = $this->dbx->table('consumer_leads')->where('public_id', $body['public_id'])->get()->getRowArray();
        $this->assertNotNull($lead, 'lead row must exist');
        $this->leadIds[] = (int) $lead['id'];
        $this->assertNotEmpty($lead['contact_ciphertext'], 'contact must be encrypted at rest');
        $this->assertStringNotContainsString('casey@example.test', (string) $lead['contact_ciphertext']);
        $this->assertContains($lead['status'], ['new', 'pending_provider']);
    }

    public function testIntakeValidationErrorIs422(): void
    {
        [, $label] = $this->liveAssetHost();
        $this->enableFlags(['growth.assets', 'growth.consumer_leads']);
        $_SERVER['HTTP_HOST'] = $label . '.kfdigitals.com';

        $this->request->setGlobal('post', $this->validPost(['consent' => '']));
        $res = $this->ctrl()->intake();
        $this->assertSame(422, $res->getStatusCode());
        $body = $this->jsonBody($res);
        $this->assertFalse($body['success'] ?? true);
    }

    // ============================================== withdrawal surface ==

    /** Seed a lead through the real intake path; returns the lead row. */
    private function seedLead(): array
    {
        [, $label] = $this->liveAssetHost();
        $this->enableFlags(['growth.assets', 'growth.consumer_leads']);
        $_SERVER['HTTP_HOST'] = $label . '.kfdigitals.com';
        $this->request->setGlobal('post', $this->validPost());
        $res  = $this->ctrl()->intake();
        $body = $this->jsonBody($res);
        $this->assertTrue($body['success'] ?? false, 'seed intake failed');
        $lead = $this->dbx->table('consumer_leads')->where('public_id', $body['public_id'])->get()->getRowArray();
        $this->leadIds[] = (int) $lead['id'];
        return $lead;
    }

    public function testWithdrawalBadTokenNeverMutates(): void
    {
        $lead = $this->seedLead();
        $res  = $this->ctrl()->withdrawExecute($lead['public_id'], str_repeat('0', 64));
        $this->assertSame(404, $res->getStatusCode());

        $after = $this->dbx->table('consumer_leads')->where('id', $lead['id'])->get()->getRowArray();
        $this->assertNull($after['withdrawn_at'], 'bad token must never mutate');
        $this->assertNotEmpty($after['contact_ciphertext']);
    }

    public function testWithdrawalGetDoesNotMutate(): void
    {
        $lead  = $this->seedLead();
        $svc   = new \App\Services\Growth\ConsumerLeadService($this->dbx);
        $token = $svc->withdrawalToken($lead['public_id']);

        $res = $this->ctrl()->withdrawConfirm($lead['public_id'], $token);
        $this->assertSame(200, $res->getStatusCode());
        $this->assertStringContainsString('Withdraw', (string) $res->getBody());

        $after = $this->dbx->table('consumer_leads')->where('id', $lead['id'])->get()->getRowArray();
        $this->assertNull($after['withdrawn_at'], 'GET confirmation must never mutate');
        $this->assertNotEmpty($after['contact_ciphertext']);
    }

    public function testWithdrawalPostPurgesContactIrrevocably(): void
    {
        $lead  = $this->seedLead();
        $svc   = new \App\Services\Growth\ConsumerLeadService($this->dbx);
        $token = $svc->withdrawalToken($lead['public_id']);

        $res = $this->ctrl()->withdrawExecute($lead['public_id'], $token);
        $this->assertSame(200, $res->getStatusCode());
        $this->assertStringContainsString('withdrawn', strtolower((string) $res->getBody()));

        $after = $this->dbx->table('consumer_leads')->where('id', $lead['id'])->get()->getRowArray();
        $this->assertNotNull($after['withdrawn_at']);
        $this->assertNull($after['contact_ciphertext'], 'withdrawal must destroy ciphertext');
        $this->assertNull($after['contact_fingerprint'], 'withdrawal must destroy fingerprint');
        $this->assertSame('withdrawn', $after['status']);

        // Consent revocation appended, not rewritten.
        $revocations = $this->dbx->table('consent_events')
            ->where('source', 'market:' . $lead['public_id'])
            ->where('granted', 0)
            ->countAllResults();
        $this->assertSame(1, $revocations, 'exactly one revocation event');

        // Repeating the POST is a no-op, not an error or second mutation.
        $this->ctrl()->withdrawExecute($lead['public_id'], $token);
        $again = $this->dbx->table('consumer_leads')->where('id', $lead['id'])->get()->getRowArray();
        $this->assertSame($after['withdrawn_at'], $again['withdrawn_at'], 'withdrawal must be idempotent');
    }
}
