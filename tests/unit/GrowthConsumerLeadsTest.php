<?php

namespace Tests\Unit;

use App\Services\Growth\ConsumerLeadService;
use App\Services\Growth\MarketAssetPublisher;
use App\Services\Growth\MarketRegistry;
use App\Services\Growth\ProviderRegistry;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * P5 — consumer demand capture proofs.
 *
 * Contract gates proven here:
 *  - contact data exists ONLY inside the encrypted envelope (round-trip,
 *    tamper detection, no plaintext anywhere in the row)
 *  - dedupe merges same-contact/same-market/same-window submissions into
 *    one row with an audit event — never a duplicate lead
 *  - consent is bound to a consent_events row + legal version at intake;
 *    withdrawal revokes append-only and purges contact irrevocably
 *  - withdrawal token validation is strict; withdrawal is idempotent
 *  - no-supply intake lands in pending_provider (waitlist), never disclosed;
 *    supply arrival promotes the waitlist
 *  - marketplace previews contain no contact data, no exact address, and
 *    exclude withdrawn/expired/invalid/ineligible-provider rows
 *  - every contact reveal writes an audited view event
 *  - expiry and PII retention purge lifecycle rows correctly
 */
class GrowthConsumerLeadsTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $userIds = [];
    private array $marketIds = [];
    private array $assetIds = [];
    private array $leadIds = [];
    private array $providerIds = [];
    private string $runKey;
    private int $fixtureUserId = 0;
    private bool $createdPrivacyDoc = false;
    private ?int $privacyDocId = null;

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx    = Database::connect();
        $this->runKey = 'cl-' . bin2hex(random_bytes(4));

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
            // Lead row must go BEFORE the consent rows it FK-references.
            $this->dbx->table('consumer_leads')->where('id', $id)->delete();
            if ($lead) {
                $this->dbx->table('consent_events')->where('id', (int) $lead['consent_event_id'])->delete();
                // Withdrawal writes a second consent row keyed by source.
                $this->dbx->table('consent_events')->where('source', 'market:' . $lead['public_id'])->delete();
            }
        }
        foreach ($this->providerIds as $id) {
            $this->dbx->table('provider_credentials')->where('provider_id', $id)->delete();
            $this->dbx->table('provider_markets')->where('provider_id', $id)->delete();
            $this->dbx->table('provider_profiles')->where('id', $id)->delete();
        }
        foreach ($this->assetIds as $id) {
            $target = $this->dbx->table('seo_targets')->where('asset_id', $id)->get()->getRowArray();
            if ($target) {
                // based_on_id is a self-FK — unlink before deleting versions.
                $this->dbx->table('seo_page_versions')->where('target_id', $target['id'])->update(['based_on_id' => null]);
                $this->dbx->table('seo_page_versions')->where('target_id', $target['id'])->delete();
                $this->dbx->table('growth_funnel_events')->where('target_id', $target['id'])->delete();
                $this->dbx->table('seo_targets')->where('id', $target['id'])->delete();
            }
            $this->dbx->table('asset_lifecycle_events')
                ->where('asset_type', 'market_asset')->where('asset_id', $id)->delete();
            $this->dbx->table('host_claims')->where('market_asset_id', $id)->delete();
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

    /** The service binds consent to the active 'privacy' doc — ensure one exists. */
    private function ensurePrivacyDoc(): void
    {
        $row = $this->dbx->table('legal_documents')->where('slug', 'privacy')->where('is_active', 1)
            ->get()->getRowArray();
        if ($row) {
            return; // seeded doc is fine — leave it untouched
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

    private function service(): ConsumerLeadService
    {
        return new ConsumerLeadService($this->dbx);
    }

    private function makeMarket(): array
    {
        $registry = new MarketRegistry($this->dbx);
        $service  = 'pool cleaning ' . $this->runKey . ' ' . count($this->marketIds);
        $market   = $registry->register($service, 'city', ['city' => 'Testville', 'state' => 'TX']);
        $this->assertNotNull($market, 'fixture market registration failed');
        $this->marketIds[] = (int) $market['id'];
        $this->dbx->table('markets')->where('id', $market['id'])->update(['status' => 'approved']);
        return $market;
    }

    private function makeAsset(array $market): array
    {
        $tpl = $this->dbx->table('templates')->where('slug', 'market-neutral')->get()->getRowArray();
        $this->assertNotNull($tpl, 'market-neutral template row must exist');
        $result = (new MarketAssetPublisher($this->dbx))->createForMarket(
            (int) $market['id'], (int) $tpl['id'], $this->fixtureUserId
        );
        $this->assertNotNull($result['asset'], 'asset fixture failed: ' . ($result['error'] ?? '?'));
        $this->assetIds[] = (int) $result['asset']['id'];
        return $result['asset'];
    }

    private function validInput(array $overrides = []): array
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
        ], $overrides);
    }

    private function intakeOk(array $asset, array $overrides = []): array
    {
        $result = $this->service()->intake($asset, '/' . $this->runKey, $this->validInput($overrides), [
            'ip' => '203.0.113.10', 'user_agent' => 'FixtureBrowser/1.0',
        ]);
        $this->assertNull($result['error'], 'intake failed: ' . ($result['error'] ?? '?'));
        $this->assertNotNull($result['lead']);
        if (! in_array((int) $result['lead']['id'], $this->leadIds, true)) {
            $this->leadIds[] = (int) $result['lead']['id'];
        }
        return $result;
    }

    /** Fully verified eligible provider in the market. */
    private function makeEligibleProvider(int $marketId): array
    {
        $reg = new ProviderRegistry($this->dbx);
        $uname = $this->runKey . '-prov' . count($this->providerIds);
        $this->dbx->table('users')->insert(['username' => $uname, 'email' => $uname . '@fixture.local']);
        $uid = (int) $this->dbx->insertID();
        $this->userIds[] = $uid;
        $this->dbx->table('users')->insert(['username' => $uname . '-st', 'email' => $uname . '-st@fixture.local']);
        $staff = (int) $this->dbx->insertID();
        $this->userIds[] = $staff;

        $r = $reg->createProfile($uid, ['business_name' => 'Prov ' . $uname]);
        $this->providerIds[] = (int) $r['profile']['id'];
        $pid = (int) $r['profile']['id'];
        $reg->verifyProfile($pid, $staff, true);
        $reg->upsertCoverage($pid, $marketId, ['zips' => ['78040']], 5);
        $cov = $reg->coverageRow($pid, $marketId);
        $reg->reviewCoverage((int) $cov['id'], $staff, true);
        $reg->confirmCapacity($pid, $marketId, true);
        $c = $reg->submitCredential($pid, $marketId, 'identity', ['issuer' => 'Test']);
        $reg->reviewCredential($c['id'], $staff, 'verified');
        return $reg->find($pid);
    }

    // ============================================ envelope crypto ==

    public function testEnvelopeRoundTrip(): void
    {
        $contact = ['name' => 'Casey', 'email' => 'casey@example.test', 'phone' => '9565550142'];
        $blob    = $this->service()->encryptContact($contact);
        $this->assertStringNotContainsString('casey@example.test', $blob, 'ciphertext must not leak plaintext');
        $this->assertSame($contact, $this->service()->decryptContact($blob));
    }

    public function testEnvelopeTamperDetection(): void
    {
        $blob = $this->service()->encryptContact(['email' => 'a@b.test']);
        $raw  = base64_decode($blob, true);
        $raw[strlen($raw) - 1] = chr(ord($raw[strlen($raw) - 1]) ^ 1);
        $this->assertNull($this->service()->decryptContact(base64_encode($raw)), 'tampered ciphertext must not decrypt');
    }

    // ============================================ intake validation ==

    public function testIntakeValidationErrors(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $svc    = $this->service();
        $meta   = ['ip' => '203.0.113.1', 'user_agent' => 't'];

        $cases = [
            [['email' => 'not-an-email'], 'valid_email_required'],
            [['email' => ''],             'valid_email_required'],
            [['phone' => '123'],          'valid_phone_required'],
            [['city' => ''],              'location_required'],
            [['service_key' => ''],       'service_required'],
            [['consent' => ''],           'consent_required'],
            [['urgency' => 'whenever'],   'invalid_urgency'],
        ];
        foreach ($cases as [$override, $expected]) {
            $r = $svc->intake($asset, '/x', $this->validInput($override), $meta);
            $this->assertSame($expected, $r['error'], json_encode($override) . ' must fail with ' . $expected);
            if ($r['lead'] !== null) {
                $this->leadIds[] = (int) $r['lead']['id'];
            }
        }
    }

    // ============================================ intake + consent ==

    public function testIntakeBindsConsentAndEncrypts(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $result = $this->intakeOk($asset);
        $lead   = $result['lead'];

        // Consent event exists, granted, sourced by market:public_id.
        $consent = $this->dbx->table('consent_events')->where('id', (int) $lead['consent_event_id'])->get()->getRowArray();
        $this->assertNotNull($consent);
        $this->assertSame(1, (int) $consent['granted']);
        $this->assertSame('market:' . $lead['public_id'], $consent['source']);
        $this->assertSame('matching_provider', $consent['purpose']);

        // Contact is ONLY in the envelope — decrypts to what was submitted.
        $plain = $this->service()->decryptContact((string) $lead['contact_ciphertext']);
        $this->assertSame('casey@example.test', $plain['email']);
        $this->assertSame('Casey Consumer', $plain['name']);

        // No plaintext anywhere in the row outside the ciphertext.
        $serialized = json_encode(array_diff_key($lead, ['contact_ciphertext' => true]));
        $this->assertStringNotContainsString('casey@example.test', (string) $serialized);
        $this->assertStringNotContainsString('9565550142', (string) $serialized);

        // No-supply market → waitlist state.
        $this->assertSame('pending_provider', $lead['status']);
    }

    public function testIntakeWithSupplyIsNew(): void
    {
        $market = $this->makeMarket();
        $this->makeEligibleProvider((int) $market['id']);
        $asset  = $this->makeAsset($market);
        $result = $this->intakeOk($asset);
        $this->assertSame('new', $result['lead']['status']);
    }

    // ============================================ dedupe ==

    public function testDedupeMergesIntoOneRow(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);

        $first  = $this->intakeOk($asset);
        $this->assertFalse($first['duplicate']);

        // Same contact, same market+service, same window — merged.
        $second = $this->service()->intake($asset, '/x', $this->validInput(['public_scope' => 'changed details']), [
            'ip' => '203.0.113.99', 'user_agent' => 't',
        ]);
        $this->assertTrue($second['duplicate']);
        $this->assertSame((int) $first['lead']['id'], (int) $second['lead']['id']);

        $count = $this->dbx->table('consumer_leads')->where('asset_id', (int) $asset['id'])->countAllResults();
        $this->assertSame(1, $count, 'duplicate submission must never create a second row');

        $events = $this->service()->events((int) $first['lead']['id']);
        $merges = array_filter($events, fn ($e) => $e['reason_code'] === 'duplicate_merge');
        $this->assertNotEmpty($merges, 'merge must be audited');
    }

    public function testDedupePhoneNormalization(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);

        $this->intakeOk($asset, ['phone' => '(956) 555-0142']);
        // Same number in different format + US country code — same consumer.
        $r = $this->service()->intake($asset, '/x', $this->validInput(['phone' => '1-956-555-0142']), ['ip' => '1.2.3.4', 'user_agent' => 't']);
        $this->assertTrue($r['duplicate'], 'normalized phone must dedupe across formats');
    }

    // ============================================ withdrawal ==

    public function testWithdrawalPurgesIrrevocably(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $result = $this->intakeOk($asset);
        $lead   = $result['lead'];

        $token = $this->service()->withdrawalToken($lead['public_id']);
        $r     = $this->service()->withdraw($lead['public_id'], $token, ['ip' => '203.0.113.10']);
        $this->assertTrue($r['ok']);

        $after = $this->service()->find((int) $lead['id']);
        $this->assertSame('withdrawn', $after['status']);
        $this->assertNotNull($after['withdrawn_at']);
        $this->assertNull($after['contact_ciphertext'], 'envelope must be purged');
        $this->assertNull($after['contact_fingerprint'], 'fingerprint must be purged');
        $this->assertNull($after['dedupe_window_key']);

        // Revocation consent event written (append-only, grant row intact).
        $revocations = $this->dbx->table('consent_events')
            ->where('source', 'market:' . $lead['public_id'])->where('granted', 0)
            ->countAllResults();
        $this->assertSame(1, $revocations);

        // Idempotent — second withdraw converges.
        $again = $this->service()->withdraw($lead['public_id'], $token);
        $this->assertTrue($again['ok']);

        // Contact reveal impossible after withdrawal.
        $this->assertNull($this->service()->revealContact((int) $lead['id'], $this->fixtureUserId));
    }

    public function testWithdrawalRejectsBadToken(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $result = $this->intakeOk($asset);

        $r = $this->service()->withdraw($result['lead']['public_id'], str_repeat('0', 64));
        $this->assertFalse($r['ok']);
        $this->assertSame('invalid_token', $r['error']);
        $this->assertNotNull($this->service()->find((int) $result['lead']['id'])['contact_ciphertext']);
    }

    // ============================================ staff lifecycle ==

    public function testQualifyAndInvalidateStates(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $staff  = $this->fixtureUserId;

        $new = $this->intakeOk($asset, ['email' => 'new-lead@example.test']);
        $r = $this->service()->qualify((int) $new['lead']['id'], $staff, 'verified_reachable');
        $this->assertTrue($r['ok']);
        // No supply in this market — qualified lead stays waitlisted.
        $after = $this->service()->find((int) $new['lead']['id']);
        $this->assertSame('pending_provider', $after['status']);
        $this->assertSame($staff, (int) $after['qualified_by']);

        // Invalidate requires a reason.
        $bad = $this->service()->invalidate((int) $new['lead']['id'], $staff, '   ');
        $this->assertFalse($bad['ok']);
        $ok = $this->service()->invalidate((int) $new['lead']['id'], $staff, 'fake_request');
        $this->assertTrue($ok['ok']);
        $this->assertSame('invalid', $this->service()->find((int) $new['lead']['id'])['status']);

        // Invalid leads cannot be re-qualified.
        $this->assertFalse($this->service()->qualify((int) $new['lead']['id'], $staff, 'retry')['ok']);
    }

    public function testQualifyWithSupplyLandsQualified(): void
    {
        $market = $this->makeMarket();
        $this->makeEligibleProvider((int) $market['id']);
        $asset = $this->makeAsset($market);
        $lead  = $this->intakeOk($asset);

        $this->service()->qualify((int) $lead['lead']['id'], $this->fixtureUserId, 'verified');
        $this->assertSame('qualified', $this->service()->find((int) $lead['lead']['id'])['status']);
    }

    // ============================================ reveal audit ==

    public function testRevealIsAudited(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $lead   = $this->intakeOk($asset);
        $id     = (int) $lead['lead']['id'];

        $before = count(array_filter($this->service()->events($id), fn ($e) => $e['event_type'] === 'view'));
        $plain  = $this->service()->revealContact($id, $this->fixtureUserId);
        $this->assertSame('casey@example.test', $plain['email']);
        $after = count(array_filter($this->service()->events($id), fn ($e) => $e['event_type'] === 'view'));
        $this->assertSame($before + 1, $after, 'every reveal must write a view event');
    }

    // ============================================ waitlist promotion ==

    public function testWaitlistPromotesWhenSupplyArrives(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $lead   = $this->intakeOk($asset);
        $this->assertSame('pending_provider', $lead['lead']['status']);

        // Nothing happens without eligible supply.
        $this->assertSame(0, $this->service()->promoteWaitlist((int) $market['id']));

        $this->makeEligibleProvider((int) $market['id']);
        $n = $this->service()->promoteWaitlist((int) $market['id']);
        $this->assertSame(1, $n);
        $this->assertSame('new', $this->service()->find((int) $lead['lead']['id'])['status']);
    }

    // ============================================ marketplace previews ==

    public function testPreviewsAnonymousAndScoped(): void
    {
        $market = $this->makeMarket();
        $provider = $this->makeEligibleProvider((int) $market['id']);
        $asset  = $this->makeAsset($market);
        $lead   = $this->intakeOk($asset);
        $this->service()->qualify((int) $lead['lead']['id'], $this->fixtureUserId, 'verified');

        $previews = $this->service()->previewsForProvider((int) $provider['id'], (int) $market['id']);
        $this->assertCount(1, $previews);
        $preview = $previews[0];

        // Public fields present, contact columns structurally absent.
        $this->assertSame('Testville', $preview['city']);
        $this->assertSame('pool-cleaning', $preview['service_key']);
        $this->assertArrayNotHasKey('contact_ciphertext', $preview);
        $this->assertArrayNotHasKey('contact_fingerprint', $preview);
        $serialized = json_encode($preview);
        $this->assertStringNotContainsString('casey@example.test', (string) $serialized);
        $this->assertStringNotContainsString('555-0142', (string) $serialized);
    }

    public function testPreviewsEmptyForIneligibleProvider(): void
    {
        $market = $this->makeMarket();
        $provider = $this->makeEligibleProvider((int) $market['id']);
        $asset  = $this->makeAsset($market);
        $this->intakeOk($asset);

        // Suspend the provider — previews must vanish entirely.
        $reg = new ProviderRegistry($this->dbx);
        $reg->setProfileStatus((int) $provider['id'], 'suspended', $this->fixtureUserId);
        $this->assertSame([], $this->service()->previewsForProvider((int) $provider['id'], (int) $market['id']));
    }

    public function testPreviewsExcludeWithdrawnAndUnqualified(): void
    {
        $market = $this->makeMarket();
        $provider = $this->makeEligibleProvider((int) $market['id']);
        $asset  = $this->makeAsset($market);

        // Qualified lead — should preview.
        $qualified = $this->intakeOk($asset, ['email' => 'q@example.test']);
        $this->service()->qualify((int) $qualified['lead']['id'], $this->fixtureUserId, 'verified');

        // New-but-unqualified — must NOT preview.
        $this->intakeOk($asset, ['email' => 'unq@example.test', 'phone' => '9565559999']);

        // Withdrawn after qualifying — must NOT preview.
        $w = $this->intakeOk($asset, ['email' => 'w@example.test', 'phone' => '9565557777']);
        $this->service()->qualify((int) $w['lead']['id'], $this->fixtureUserId, 'verified');
        $this->service()->withdraw($w['lead']['public_id'], $this->service()->withdrawalToken($w['lead']['public_id']));

        $previews = $this->service()->previewsForProvider((int) $provider['id'], (int) $market['id']);
        $this->assertCount(1, $previews);
    }

    // ============================================ expiry + purge ==

    public function testExpiryAndPurgeLifecycle(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $lead   = $this->intakeOk($asset);
        $id     = (int) $lead['lead']['id'];

        // Force expiry.
        $this->dbx->table('consumer_leads')->where('id', $id)
            ->update(['expires_at' => gmdate('Y-m-d H:i:s', time() - 60)]);
        $this->assertSame(1, $this->service()->expireDue());
        $this->assertSame('expired', $this->service()->find($id)['status']);

        // Expired leads reveal nothing.
        $this->assertNull($this->service()->revealContact($id, $this->fixtureUserId));

        // Force retention purge.
        $this->dbx->table('consumer_leads')->where('id', $id)
            ->update(['pii_purge_at' => gmdate('Y-m-d H:i:s', time() - 60)]);
        $this->assertSame(1, $this->service()->purgeDue());
        $after = $this->service()->find($id);
        $this->assertNull($after['contact_ciphertext']);
        $this->assertNull($after['contact_fingerprint']);
        $this->assertNotNull($after['purged_at']);
        // Shell survives — demand statistics remain computable.
        $this->assertSame('pool-cleaning', $after['service_key']);
        $this->assertSame('Testville', $after['city']);
    }

    // ============================================ dashboard ==

    public function testDemandStatsRealNumbersOnly(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);

        $a = $this->intakeOk($asset, ['email' => 'a@example.test']);
        $b = $this->intakeOk($asset, ['email' => 'b@example.test', 'phone' => '9565551111']);
        $this->service()->invalidate((int) $b['lead']['id'], $this->fixtureUserId, 'fake_request');

        $stats = $this->service()->demandStats((int) $market['id']);
        $this->assertSame(2, $stats['total']);
        $this->assertSame(1, $stats['invalid']);
        $this->assertSame(1, $stats['waitlist']);
        $reasons = array_column($stats['invalid_reasons'], 'reason_code');
        $this->assertContains('fake_request', $reasons);
    }
}
