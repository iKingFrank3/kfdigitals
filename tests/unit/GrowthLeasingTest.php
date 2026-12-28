<?php

namespace Tests\Unit;

use App\Services\Growth\ConsumerLeadService;
use App\Services\Growth\GrowthCatalog;
use App\Services\Growth\GrowthOrderService;
use App\Services\Growth\LeaseService;
use App\Services\Growth\MarketAssetPublisher;
use App\Services\Growth\MarketRegistry;
use App\Services\Growth\ProviderRegistry;
use App\Services\Growth\SiteCopyService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * P7 — fixed-term asset leasing + independent copy sales proofs.
 *
 * Contract gates proven here (docs/growth/TASKS.md Phase 7):
 *  - 3/6/12-month leases, staff-quoted, reserved under the asset row lock;
 *    concurrent overlapping quotes have exactly one winner
 *  - activation requires paid event + term start; expiry is enforced at
 *    REQUEST TIME from term bounds — a dead cron cannot extend a lease
 *  - redirect leases serve a verified 302 only while verification is live;
 *    the target must be the provider's own verified domain, https only
 *  - branded intake routes to the NAMED provider under named-provider
 *    consent and can never leak into the general marketplace pool
 *  - after expiry the asset re-leases to a DIFFERENT provider with zero
 *    cross-tenant leakage (Provider B never sees Provider A's leads/brand)
 *  - a site_copy purchase creates an independent customer draft with
 *    identity/tracking/source-domain data stripped — it never transfers
 *    the asset, host, research, leads, or analytics and never touches the
 *    lease
 */
class GrowthLeasingTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $userIds = [];
    private array $marketIds = [];
    private array $assetIds = [];
    private array $leadIds = [];
    private array $providerIds = [];
    private array $offerIds = [];
    private array $orderIds = [];
    private array $leaseIds = [];
    private array $acceptanceIds = [];
    private array $siteIds = [];
    private array $seoTargetIds = [];
    private string $runKey;
    private int $staffUserId = 0;
    private int $legalVersionId = 0;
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
        $this->runKey = 'ls-' . bin2hex(random_bytes(4));

        $this->staffUserId = $this->makeUser('staff');
        $this->ensurePrivacyDoc();
    }

    protected function tearDown(): void
    {
        foreach ($this->orderIds as $id) {
            $this->dbx->table('growth_payments')->where('order_id', $id)->delete();
        }
        $this->dbx->disableForeignKeyChecks();
        foreach ($this->leadIds as $id) {
            $lead = $this->dbx->table('consumer_leads')->where('id', $id)->get()->getRowArray();
            $this->dbx->table('consumer_lead_events')->where('lead_id', $id)->delete();
            $this->dbx->table('consumer_leads')->where('id', $id)->delete();
            if ($lead) {
                $this->dbx->table('consent_events')->where('id', (int) $lead['consent_event_id'])->delete();
                $this->dbx->table('consent_events')->where('source', 'market:' . $lead['public_id'])->delete();
            }
        }
        foreach ($this->orderIds as $id) {
            $this->dbx->table('stripe_events')->where('growth_order_id', $id)->delete();
            $this->dbx->table('growth_orders')->where('id', $id)->delete();
        }
        foreach ($this->offerIds as $id) {
            $this->dbx->table('growth_offers')->where('id', $id)->delete();
        }
        $this->dbx->enableForeignKeyChecks();
        foreach ($this->seoTargetIds as $id) {
            $this->dbx->table('seo_page_versions')->where('target_id', $id)->update(['based_on_id' => null]);
            $this->dbx->table('seo_page_versions')->where('target_id', $id)->delete();
            $this->dbx->table('seo_targets')->where('id', $id)->delete();
        }
        foreach ($this->leaseIds as $id) {
            $this->dbx->table('growth_work_items')->where('entity_type', 'asset_lease')->where('entity_id', $id)->delete();
            $this->dbx->table('growth_outbox')->where('aggregate_type', 'asset_lease')->where('aggregate_id', $id)->delete();
            $this->dbx->table('asset_leases')->where('id', $id)->delete();
        }
        foreach ($this->siteIds as $id) {
            $this->dbx->table('user_templates')->where('id', $id)->delete();
        }
        foreach ($this->acceptanceIds as $id) {
            $this->dbx->table('user_legal_acceptances')->where('id', $id)->delete();
        }
        foreach ($this->providerIds as $id) {
            $this->dbx->table('provider_credentials')->where('provider_id', $id)->delete();
            $this->dbx->table('provider_markets')->where('provider_id', $id)->delete();
            $this->dbx->table('provider_profiles')->where('id', $id)->delete();
        }
        foreach ($this->assetIds as $id) {
            $target = $this->dbx->table('seo_targets')->where('asset_id', $id)->get()->getRowArray();
            if ($target) {
                $this->dbx->table('seo_page_versions')->where('target_id', $target['id'])->update(['based_on_id' => null]);
                $this->dbx->table('seo_page_versions')->where('target_id', $target['id'])->delete();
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

    private function ensurePrivacyDoc(): void
    {
        $doc = $this->dbx->table('legal_documents')->where('slug', 'privacy')->where('is_active', 1)
            ->get()->getRowArray();
        if (! $doc) {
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
                'published_by' => $this->staffUserId,
            ]);
            $this->legalVersionId = (int) $this->dbx->insertID();
            return;
        }
        $ver = $this->dbx->table('legal_document_versions')->where('document_id', $doc['id'])
            ->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertNotNull($ver, 'active privacy doc must have a version row');
        $this->legalVersionId = (int) $ver['id'];
    }

    private function makeUser(string $suffix): int
    {
        $name = $this->runKey . '-' . $suffix;
        $this->dbx->table('users')->insert(['username' => $name, 'email' => $name . '@fixture.local']);
        $id = (int) $this->dbx->insertID();
        $this->userIds[] = $id;
        return $id;
    }

    private function makeMarket(): array
    {
        $registry = new MarketRegistry($this->dbx);
        $market   = $registry->register('housekeeping ' . $this->runKey . ' ' . count($this->marketIds), 'city', [
            'city' => 'Testville', 'state' => 'TX',
        ]);
        $this->assertNotNull($market);
        $this->marketIds[] = (int) $market['id'];
        $this->dbx->table('markets')->where('id', $market['id'])->update(['status' => 'approved']);
        return $market;
    }

    private function makeAsset(array $market): array
    {
        $tpl = $this->dbx->table('templates')->where('slug', 'market-neutral')->get()->getRowArray();
        $this->assertNotNull($tpl, 'market-neutral template row must exist');
        $result = (new MarketAssetPublisher($this->dbx))->createForMarket(
            (int) $market['id'], (int) $tpl['id'], $this->staffUserId
        );
        $this->assertNotNull($result['asset'], 'asset fixture failed: ' . ($result['error'] ?? '?'));
        $this->assetIds[] = (int) $result['asset']['id'];
        return $result['asset'];
    }

    private function makeEligibleProvider(int $marketId, string $suffix): array
    {
        $uid     = $this->makeUser($suffix);
        $result  = (new ProviderRegistry($this->dbx))->createProfile($uid, [
            'business_name' => 'Biz ' . $suffix,
            'website_url'   => 'https://' . strtolower(preg_replace('/[^a-z0-9]/i', '', $this->runKey . $suffix)) . '-provider.example.com',
        ]);
        $this->assertNotNull($result['profile'], 'provider fixture failed: ' . ($result['error'] ?? '?'));
        $pid     = (int) $result['profile']['id'];
        $this->providerIds[] = $pid;

        $reg = new ProviderRegistry($this->dbx);
        $reg->verifyProfile($pid, $this->staffUserId, true);
        $reg->upsertCoverage($pid, $marketId, ['zips' => ['78040']], 5);
        $coverage = $reg->coverageRow($pid, $marketId);
        $reg->reviewCoverage((int) $coverage['id'], $this->staffUserId, true);
        $reg->confirmCapacity($pid, $marketId, true);
        $cred = $reg->submitCredential($pid, $marketId, 'identity', ['issuer' => 'Test Issuer']);
        $reg->reviewCredential((int) $cred['id'], $this->staffUserId, 'verified');

        return [$reg->find($pid), $uid];
    }

    private function leaseSvc(): LeaseService
    {
        return new LeaseService($this->dbx);
    }

    /** Quote a lease; tracks fixtures. Returns the service result. */
    private function quoteLease(array $asset, int $providerId, array $over = []): array
    {
        $r = $this->leaseSvc()->quote(array_merge([
            'asset_id'         => (int) $asset['id'],
            'provider_id'      => $providerId,
            'mode'             => 'branded',
            'term_months'      => 3,
            'amount_cents'     => 30000,
            'starts_at'        => gmdate('Y-m-d H:i:s', time() - 3600), // already started
            'timezone'         => 'UTC',
            'lead_inclusion'   => 'included',
            'legal_version_id' => $this->legalVersionId,
            'staff_id'         => $this->staffUserId,
        ], $over));
        if ($r['lease']) {
            $this->leaseIds[] = (int) $r['lease']['id'];
        }
        if ($r['offer']) {
            $this->offerIds[] = (int) $r['offer']['id'];
        }
        return $r;
    }

    /** Simulate checkout acceptance + paid webhook for a lease offer. */
    private function payLeaseOffer(array $offer, int $buyerUserId): array
    {
        $this->dbx->table('user_legal_acceptances')->insert([
            'user_id'      => $buyerUserId,
            'version_id'   => $this->legalVersionId,
            'touchpoint'   => 'growth_offer_accept',
            'method'       => 'checkbox',
            'consent_text' => 'test acceptance',
            'accepted_at'  => date('Y-m-d H:i:s'),
        ]);
        $this->acceptanceIds[] = (int) $this->dbx->insertID();

        $orders = new GrowthOrderService($this->dbx);
        $order  = $orders->createOrder($offer, $this->acceptanceIds[count($this->acceptanceIds) - 1], $buyerUserId);
        $this->orderIds[] = (int) $order['id'];

        $sessionId = 'cs_lease_' . $this->runKey . '_' . $order['id'];
        $this->dbx->table('growth_orders')->where('id', $order['id'])
            ->update(['stripe_checkout_session_id' => $sessionId]);
        $order['stripe_checkout_session_id'] = $sessionId;

        $event = json_decode(json_encode([
            'id'   => 'evt_ls_' . bin2hex(random_bytes(4)),
            'type' => 'checkout.session.completed',
            'data' => ['object' => [
                'id'              => $sessionId,
                'payment_status'  => 'paid',
                'amount_total'    => (int) $order['expected_amount_cents'],
                'currency'        => 'usd',
                'payment_intent'  => 'pi_ls_' . bin2hex(random_bytes(3)),
                'customer'        => 'cus_test',
                'metadata'        => ['growth_order_id' => (string) $order['id']],
            ]],
        ]));
        $this->assertSame('done', $orders->process($event), 'paid event must process');
        return $this->dbx->table('growth_orders')->where('id', $order['id'])->get()->getRowArray();
    }

    private function makeLead(array $asset, ?array $lease = null): array
    {
        $result = (new ConsumerLeadService($this->dbx))->intake($asset, '/' . $this->runKey, [
            'service_key'  => 'housekeeping',
            'city'         => 'Testville',
            'state_code'   => 'TX',
            'postal_code'  => '78040',
            'urgency'      => 'week',
            'name'         => 'Casey Consumer',
            'email'        => 'casey-' . $this->runKey . '-' . count($this->leadIds) . '@example.test',
            'phone'        => '(956) 555-0142',
            'public_scope' => 'Weekly cleaning',
            'consent'      => '1',
        ], ['ip' => '203.0.113.10', 'user_agent' => 'FixtureBrowser/1.0'], $lease);
        $this->assertNull($result['error'], 'intake failed: ' . ($result['error'] ?? '?'));
        $lead = $result['lead'];
        $this->leadIds[] = (int) $lead['id'];
        return $lead;
    }

    // ================================================== quote/reserve ==

    public function testQuoteCreatesReservationOfferAndAudit(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$p]    = $this->makeEligibleProvider((int) $market['id'], 'p1');

        $r = $this->quoteLease($asset, (int) $p['id']);
        $this->assertNull($r['error']);
        $lease = $r['lease'];
        $this->assertSame('reserved', $lease['status']);
        $this->assertSame('branded', $lease['mode']);
        $this->assertSame(3, (int) $lease['term_months']);
        $this->assertNotEmpty($lease['reserved_until']);
        // Exclusive end = start + 3 CALENDAR months.
        $this->assertSame(
            gmdate('Y-m-d H:i:s', strtotime('+3 months', strtotime($lease['starts_at'] . ' UTC'))),
            $lease['ends_at']
        );

        $offer = $r['offer'];
        $this->assertSame('asset_lease', $offer['purpose']);
        $snap = json_decode((string) $offer['snapshot'], true);
        $this->assertSame(30000, $snap['amount_cents']);
        $this->assertSame('branded', $snap['facts']['mode']);
        $this->assertSame($lease['ends_at'], $snap['facts']['ends_at']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{48}$/', (string) $r['token']);

        $ev = $this->dbx->table('asset_lifecycle_events')
            ->where('asset_id', $asset['id'])->where('event', 'leased')->get()->getRowArray();
        $this->assertNotNull($ev, 'lease quote must write a lifecycle audit row');
    }

    public function testQuoteRejectsInvalidTermModeAndRedirectLeads(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$p]    = $this->makeEligibleProvider((int) $market['id'], 'p1');

        $this->assertSame('invalid_term', $this->quoteLease($asset, (int) $p['id'], ['term_months' => 4])['error']);
        $this->assertSame('invalid_mode', $this->quoteLease($asset, (int) $p['id'], ['mode' => 'owns'])['error']);
        $this->assertSame('redirect_leads_none', $this->quoteLease($asset, (int) $p['id'], [
            'mode' => 'redirect', 'lead_inclusion' => 'included',
        ])['error']);
        $this->assertSame('provider_not_approved', $this->quoteLease($asset, 999999)['error']);
        $this->assertSame('invalid_starts_at', $this->quoteLease($asset, (int) $p['id'], ['starts_at' => 'not-a-date'])['error']);
        // Nothing should have been created.
        $this->assertSame(0, $this->dbx->table('asset_leases')->where('asset_id', $asset['id'])->countAllResults());
    }

    public function testOverlappingQuoteRefusedAdjacentAllowed(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$pA]   = $this->makeEligibleProvider((int) $market['id'], 'pA');
        [$pB]   = $this->makeEligibleProvider((int) $market['id'], 'pB');

        $a = $this->quoteLease($asset, (int) $pA['id']);
        $this->assertNull($a['error']);

        // Any intersection with the reserved window is refused — even for a
        // different provider and even before payment.
        $this->assertSame('lease_overlap', $this->quoteLease($asset, (int) $pB['id'], [
            'starts_at' => gmdate('Y-m-d H:i:s', time() + 86400),
        ])['error']);
        $this->assertSame('lease_overlap', $this->quoteLease($asset, (int) $pB['id'], [
            'starts_at' => gmdate('Y-m-d H:i:s', strtotime('-1 month', strtotime($a['lease']['starts_at'] . ' UTC'))),
        ])['error']);

        // A term starting exactly at A's exclusive end does NOT overlap.
        $b = $this->quoteLease($asset, (int) $pB['id'], [
            'starts_at' => $a['lease']['ends_at'],
        ]);
        $this->assertNull($b['error'], 'adjacent back-to-back lease must be allowed');
        $this->assertSame($a['lease']['ends_at'], $b['lease']['starts_at']);
    }

    // ============================================ paid fulfillment ===

    public function testPaidEventActivatesLeaseWithinTerm(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$p, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1');

        $r = $this->quoteLease($asset, (int) $p['id']);
        $order = $this->payLeaseOffer($r['offer'], $uid);

        $this->assertSame('fulfilled', $order['status']);
        $lease = $this->dbx->table('asset_leases')->where('id', $r['lease']['id'])->get()->getRowArray();
        $this->assertSame('active', $lease['status']);
        $this->assertSame((int) $order['id'], (int) $lease['order_id']);
        $this->assertNotNull($lease['activated_at']);

        // The request-time resolver sees it immediately.
        $current = $this->leaseSvc()->currentForAsset((int) $asset['id']);
        $this->assertNotNull($current);
        $this->assertSame((int) $lease['id'], (int) $current['id']);
    }

    public function testFutureLeasePendsUntilTermStart(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$p, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1');

        $r = $this->quoteLease($asset, (int) $p['id'], [
            'starts_at' => gmdate('Y-m-d H:i:s', time() + 86400), // tomorrow
        ]);
        $this->payLeaseOffer($r['offer'], $uid);

        $lease = $this->dbx->table('asset_leases')->where('id', $r['lease']['id'])->get()->getRowArray();
        $this->assertSame('pending_activation', $lease['status'], 'paid but future lease must pend');
        $this->assertNull($this->leaseSvc()->currentForAsset((int) $asset['id']),
            'a not-yet-started lease must never resolve at request time');

        // Clock reaches term start → the sweep activates.
        $this->dbx->table('asset_leases')->where('id', $lease['id'])
            ->update(['starts_at' => gmdate('Y-m-d H:i:s', time() - 60)]);
        $this->assertSame(1, $this->leaseSvc()->activateDue());
        $lease = $this->dbx->table('asset_leases')->where('id', $lease['id'])->get()->getRowArray();
        $this->assertSame('active', $lease['status']);
        $this->assertNotNull($this->leaseSvc()->currentForAsset((int) $asset['id']));
    }

    public function testExpiryIsRequestTimeCronIndependent(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$p, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1');

        $r = $this->quoteLease($asset, (int) $p['id']);
        $this->payLeaseOffer($r['offer'], $uid);
        $this->assertNotNull($this->leaseSvc()->currentForAsset((int) $asset['id']));

        // Advance the clock past term end WITHOUT running any sweep — the
        // resolver must already stop honoring the lease. This is the
        // contract's core expiry invariant.
        $this->dbx->table('asset_leases')->where('id', $r['lease']['id'])
            ->update(['ends_at' => gmdate('Y-m-d H:i:s', time() - 60)]);
        $this->assertNull($this->leaseSvc()->currentForAsset((int) $asset['id']),
            'expired lease must never resolve even while status=active');

        // The janitor then converges the durable state.
        $this->assertSame(1, $this->leaseSvc()->expireDue());
        $lease = $this->dbx->table('asset_leases')->where('id', $r['lease']['id'])->get()->getRowArray();
        $this->assertSame('expired', $lease['status']);
        $this->assertSame('term_expired', $lease['end_reason']);
        $this->assertNotNull($lease['ended_at']);
    }

    public function testSuspensionStopsResolutionImmediately(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$p, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1');

        $r = $this->quoteLease($asset, (int) $p['id']);
        $this->payLeaseOffer($r['offer'], $uid);
        $this->assertNotNull($this->leaseSvc()->currentForAsset((int) $asset['id']));

        $this->assertTrue($this->leaseSvc()->suspend((int) $r['lease']['id'], $this->staffUserId, 'tos_violation'));
        $this->assertNull($this->leaseSvc()->currentForAsset((int) $asset['id']),
            'a suspended lease must stop resolving at once');
    }

    // ============================================ redirect mode =======

    public function testRedirectRequiresVerifiedProviderDomain(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$p, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1');
        $providerHost = parse_url((string) $p['website_url'], PHP_URL_HOST);

        $r = $this->quoteLease($asset, (int) $p['id'], [
            'mode' => 'redirect', 'lead_inclusion' => 'none',
            'redirect_url' => 'https://' . $providerHost,
        ]);
        $this->assertNull($r['error']);
        $this->payLeaseOffer($r['offer'], $uid);

        // Active but UNVERIFIED → resolver reports it, marked blocked.
        $lease = $this->leaseSvc()->currentForAsset((int) $asset['id']);
        $this->assertNotNull($lease);
        $this->assertTrue(! empty($lease['redirect_blocked']), 'unverified redirect must be flagged blocked');
        $this->assertFalse($this->leaseSvc()->redirectCurrentlyValid($lease));

        // Wrong host — not the provider's verified domain.
        $this->assertSame('redirect_host_not_verified_domain',
            $this->leaseSvc()->verifyRedirect((int) $lease['id'], 'https://attacker.example.com', $this->staffUserId));
        // Insecure scheme.
        $this->assertSame('unsafe_redirect_url',
            $this->leaseSvc()->verifyRedirect((int) $lease['id'], 'http://' . $providerHost, $this->staffUserId));
        // Query/userinfo smuggling.
        $this->assertSame('unsafe_redirect_url',
            $this->leaseSvc()->verifyRedirect((int) $lease['id'], 'https://' . $providerHost . '/?x=evil', $this->staffUserId));

        // Correct domain → verified + bounded validity.
        $this->assertNull($this->leaseSvc()->verifyRedirect(
            (int) $lease['id'], 'https://' . $providerHost . '/landing', $this->staffUserId));
        $lease = $this->dbx->table('asset_leases')->where('id', $lease['id'])->get()->getRowArray();
        $this->assertNotNull($lease['redirect_verified_at']);
        $this->assertNotNull($lease['redirect_valid_until']);
        $this->assertSame('https://' . $providerHost . '/landing', $lease['redirect_url']);
        $this->assertSame('https://' . $providerHost . '/landing', LeaseService::redirectTarget($lease));
        $this->assertTrue($this->leaseSvc()->redirectCurrentlyValid($lease));

        // Validity window expiry → blocked again even inside the lease term.
        $this->dbx->table('asset_leases')->where('id', $lease['id'])
            ->update(['redirect_valid_until' => gmdate('Y-m-d H:i:s', time() - 60)]);
        $lease = $this->leaseSvc()->currentForAsset((int) $asset['id']);
        $this->assertTrue(! empty($lease['redirect_blocked']), 'stale verification must re-block the redirect');
    }

    // ============================================ branded intake ======

    public function testBrandedIntakeRoutesOnlyToNamedProvider(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$p, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1');

        $r = $this->quoteLease($asset, (int) $p['id']);
        $this->payLeaseOffer($r['offer'], $uid);
        $lease = $this->leaseSvc()->currentForAsset((int) $asset['id']);

        $lead = $this->makeLead($asset, $lease);
        $this->assertSame('branded', $lead['intake_mode']);
        $this->assertSame((int) $lease['id'], (int) $lead['source_lease_id']);
        $this->assertSame('named_provider', $lead['consent_scope']);
        $this->assertSame((int) $p['id'], (int) $lead['assigned_provider_id']);
        $this->assertSame('new', $lead['status']);
    }

    public function testBrandedIntakeWaitsWhenNamedProviderIneligible(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$p, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1');

        $r = $this->quoteLease($asset, (int) $p['id']);
        $this->payLeaseOffer($r['offer'], $uid);
        $lease = $this->leaseSvc()->currentForAsset((int) $asset['id']);

        // Named provider loses eligibility (capacity stale / suspended).
        $this->dbx->table('provider_profiles')->where('id', $p['id'])->update(['status' => 'suspended']);

        $lead = $this->makeLead($asset, $lease);
        $this->assertSame('pending_provider', $lead['status']);
        $this->assertSame((int) $p['id'], (int) $lead['assigned_provider_id'],
            'even while waiting, the branded lead stays bound to its provider');
    }

    public function testBrandedWaitlistNeverJoinsGeneralPool(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$pA, $uidA] = $this->makeEligibleProvider((int) $market['id'], 'pA');

        $r = $this->quoteLease($asset, (int) $pA['id']);
        $this->payLeaseOffer($r['offer'], $uidA);
        $lease = $this->leaseSvc()->currentForAsset((int) $asset['id']);

        // Provider A loses eligibility → branded intake waits.
        $this->dbx->table('provider_profiles')->where('id', $pA['id'])->update(['status' => 'suspended']);
        $brandedLead = $this->makeLead($asset, $lease);
        $this->assertSame('pending_provider', $brandedLead['status']);

        // A DIFFERENT provider becomes eligible in the market — the branded
        // lead must NOT be promoted into the general pool for them.
        $this->makeEligibleProvider((int) $market['id'], 'pB');
        $this->assertSame(0, (new ConsumerLeadService($this->dbx))->promoteWaitlist((int) $market['id']));

        $row = $this->dbx->table('consumer_leads')->where('id', $brandedLead['id'])->get()->getRowArray();
        $this->assertSame('pending_provider', $row['status']);
        $this->assertSame((int) $pA['id'], (int) $row['assigned_provider_id']);

        // Provider A regains eligibility → now it promotes, still bound to A.
        $this->dbx->table('provider_profiles')->where('id', $pA['id'])->update(['status' => 'approved']);
        $this->assertSame(1, (new ConsumerLeadService($this->dbx))->promoteWaitlist((int) $market['id']));
        $row = $this->dbx->table('consumer_leads')->where('id', $brandedLead['id'])->get()->getRowArray();
        $this->assertSame('new', $row['status']);
        $this->assertSame((int) $pA['id'], (int) $row['assigned_provider_id']);
    }

    // =============================== re-lease across tenants ==========

    public function testReLeaseToDifferentProviderAfterExpiryZeroLeakage(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$pA, $uidA] = $this->makeEligibleProvider((int) $market['id'], 'pA');
        [$pB, $uidB] = $this->makeEligibleProvider((int) $market['id'], 'pB');

        // Provider A's term, branded lead captured during it.
        $rA = $this->quoteLease($asset, (int) $pA['id']);
        $this->payLeaseOffer($rA['offer'], $uidA);
        $leadA = $this->makeLead($asset, $this->leaseSvc()->currentForAsset((int) $asset['id']));
        $this->assertSame((int) $pA['id'], (int) $leadA['assigned_provider_id']);

        // Overlay published under A — tenant content of A's tenancy.
        $svc = $this->leaseSvc();
        $this->assertNull($svc->saveOverlayDraft((int) $rA['lease']['id'], $uidA, [
            'tagline' => 'A-Premium Cleaning',
        ]));
        $this->assertNull($svc->publishOverlay((int) $rA['lease']['id'], $this->staffUserId));
        $leaseA = $this->dbx->table('asset_leases')->where('id', $rA['lease']['id'])->get()->getRowArray();
        $this->assertStringContainsString('A-Premium', (string) $leaseA['overlay_content']);

        // Term ends.
        $this->dbx->table('asset_leases')->where('id', $leaseA['id'])
            ->update(['ends_at' => gmdate('Y-m-d H:i:s', time() - 60)]);
        $this->assertNull($svc->currentForAsset((int) $asset['id']));
        $this->assertSame(1, $svc->expireDue());

        // Re-lease to Provider B for a fresh term.
        $rB = $this->quoteLease($asset, (int) $pB['id'], [
            'starts_at' => gmdate('Y-m-d H:i:s', time() - 10),
        ]);
        $this->assertNull($rB['error'], 'asset must be re-leasable after expiry');
        $this->payLeaseOffer($rB['offer'], $uidB);

        // B's lease carries NONE of A's overlay.
        $leaseB = $this->dbx->table('asset_leases')->where('id', $rB['lease']['id'])->get()->getRowArray();
        $this->assertNull($leaseB['overlay_content']);
        $this->assertNull($leaseB['overlay_draft']);
        $this->assertNull($leaseB['overlay_hash']);

        // Intake during B's term routes to B only.
        $leadB = $this->makeLead($asset, $svc->currentForAsset((int) $asset['id']));
        $this->assertSame((int) $pB['id'], (int) $leadB['assigned_provider_id']);
        $this->assertSame((int) $rB['lease']['id'], (int) $leadB['source_lease_id']);

        // B's marketplace previews contain NO lead captured under A's lease.
        $svc2 = new ConsumerLeadService($this->dbx);
        $previewsB = $svc2->previewsForProvider((int) $pB['id'], (int) $market['id']);
        $ids = array_map(static fn ($r): int => (int) $r['id'], $previewsB);
        $this->assertNotContains((int) $leadA['id'], $ids,
            'Provider B must never see a lead bound to Provider A');
    }

    public function testConcurrentLeaseQuotesExactlyOneWinner(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$pA]   = $this->makeEligibleProvider((int) $market['id'], 'pA');
        [$pB]   = $this->makeEligibleProvider((int) $market['id'], 'pB');

        $start = microtime(true) + 0.3;
        $outs = $this->spawnWorkers([
            ['lease_quote', $start, (int) $asset['id'], (int) $pA['id'], $this->legalVersionId, $this->staffUserId],
            ['lease_quote', $start, (int) $asset['id'], (int) $pB['id'], $this->legalVersionId, $this->staffUserId],
            ['lease_quote', $start, (int) $asset['id'], (int) $pA['id'], $this->legalVersionId, $this->staffUserId],
        ]);

        $wins = 0; $refusals = 0;
        foreach ($outs as $out) {
            if (preg_match('/LEASE_QUOTED (\d+)/', $out, $m)) {
                $wins++;
                $this->leaseIds[] = (int) $m[1];
            } elseif (str_contains($out, 'REFUSED lease_overlap')) {
                $refusals++;
            } else {
                $this->fail('unexpected worker output: ' . $out);
            }
        }
        $this->assertSame(1, $wins, 'exactly one quote may win the same window');
        $this->assertSame(2, $refusals, 'losers must fail safely, never silently stack');

        // Track the winning offer for teardown.
        $lease = $this->dbx->table('asset_leases')->where('id', $this->leaseIds[0])->get()->getRowArray();
        if ($lease) {
            $this->offerIds[] = (int) $lease['offer_id'];
        }
    }

    // ============================================ reservation expiry ==

    public function testStaleReservationCancelsWithoutPayment(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$p]    = $this->makeEligibleProvider((int) $market['id'], 'p1');

        $r = $this->quoteLease($asset, (int) $p['id']);
        $this->dbx->table('asset_leases')->where('id', $r['lease']['id'])
            ->update(['reserved_until' => gmdate('Y-m-d H:i:s', time() - 60)]);

        $this->assertSame(1, $this->leaseSvc()->cancelStaleReservations());
        $lease = $this->dbx->table('asset_leases')->where('id', $r['lease']['id'])->get()->getRowArray();
        $this->assertSame('cancelled', $lease['status']);

        // The asset is free to lease again immediately.
        $r2 = $this->quoteLease($asset, (int) $p['id']);
        $this->assertNull($r2['error']);
    }

    public function testRenewalRemindersEmitOnceWithWorkItem(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$p, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1');

        $r = $this->quoteLease($asset, (int) $p['id']);
        $this->payLeaseOffer($r['offer'], $uid);
        // Set the lease to expire in ~14 days.
        $this->dbx->table('asset_leases')->where('id', $r['lease']['id'])
            ->update(['ends_at' => gmdate('Y-m-d H:i:s', time() + 14 * 86400 + 3600)]);

        $this->assertSame(1, $this->leaseSvc()->renewalReminders());
        $this->assertSame(0, $this->leaseSvc()->renewalReminders(), 'reminder must not double-emit');

        $item = $this->dbx->table('growth_work_items')
            ->where('entity_type', 'asset_lease')->where('entity_id', $r['lease']['id'])
            ->get()->getRowArray();
        $this->assertNotNull($item);
        $this->assertSame('renewal', $item['type']);
    }

    public function testRentedHostLabelCannotBeReleased(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$p]    = $this->makeEligibleProvider((int) $market['id'], 'p1');

        // Assign a claim to the asset (staff assignHost equivalent).
        $this->dbx->table('host_claims')->insert([
            'host_label'      => 'lease-' . $this->runKey,
            'claim_type'      => 'market_asset',
            'market_asset_id' => (int) $asset['id'],
            'created_at'      => gmdate('Y-m-d H:i:s'),
        ]);
        $claim = $this->dbx->table('host_claims')->where('market_asset_id', $asset['id'])->get()->getRowArray();
        $this->assertNotNull($claim, 'fixture asset must hold a host claim');
        $registry = new \App\Services\Growth\HostRegistry($this->dbx);

        // An unleased draft asset releases fine.
        $this->assertTrue($registry->releaseAssetClaim((string) $claim['host_label']));
        $this->dbx->table('host_claims')->insert($claim);

        // Once reserved/leased, the label is held for the tenant.
        $this->quoteLease($asset, (int) $p['id']);
        $this->assertFalse($registry->releaseAssetClaim((string) $claim['host_label']),
            'a rented label must never be released to an unrelated customer');
    }

    // ============================================ overlay sanitation ==

    public function testOverlayDraftSanitizesAndPinsVerifiedName(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$p, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1');

        $r = $this->quoteLease($asset, (int) $p['id']);
        $this->payLeaseOffer($r['offer'], $uid);

        $err = $this->leaseSvc()->saveOverlayDraft((int) $r['lease']['id'], $uid, [
            'tagline'       => 'Best <script>alert(1)</script> cleaners',
            'public_email'  => 'not-an-email',
            'accent_color'  => 'red;position:fixed', // CSS injection attempt
            'provider_name' => 'Fraudulent Name LLC', // must be overridden
            'evil_key'      => 'javascript:alert(1)',
        ]);
        $this->assertNull($err);

        $lease = $this->dbx->table('asset_leases')->where('id', $r['lease']['id'])->get()->getRowArray();
        $draft = json_decode((string) $lease['overlay_draft'], true);
        $this->assertSame('Best alert(1) cleaners', $draft['tagline'], 'tags must be stripped');
        $this->assertArrayNotHasKey('public_email', $draft, 'invalid email must be dropped');
        $this->assertArrayNotHasKey('accent_color', $draft, 'invalid color must be dropped');
        $this->assertArrayNotHasKey('evil_key', $draft);
        $this->assertSame('Biz p1', $draft['provider_name'], 'verified name is pinned, never self-declared');
    }

    // ============================================ site copy ============

    public function testSiteCopyPurchaseCreatesIndependentSanitizedDraft(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $buyerId = $this->makeUser('buyer');

        // Pinned source revision carrying data a copy must never transfer.
        // The publisher already created the asset's seo_target row.
        $targetId = (int) ($this->dbx->table('seo_targets')->where('asset_id', $asset['id'])
            ->get()->getRow('id') ?? 0);
        $this->assertGreaterThan(0, $targetId, 'asset must have a seo_target row');
        $this->seoTargetIds[] = $targetId;

        $tpl = $this->dbx->table('templates')->where('slug', 'market-neutral')->get()->getRowArray();
        $revisionContent = [
            'headline' => 'Trusted housekeeping in Testville',
            'sections' => [
                ['title' => 'About', 'body' => 'Locally vetted crews'],
                ['title' => 'Contact', 'body' => 'Call (956) 555-0142 now'],
            ],
            'tracking'   => ['gtag' => 'G-XXXX', 'facebook_pixel' => '123'],
            'owner_email' => 'renter@provider.test',
            'source_domain' => 'https://asset.kfdigitals.com',
        ];
        $this->dbx->table('seo_page_versions')->insert([
            'target_id'    => $targetId,
            'scope'        => 'neutral',
            'revision'     => 2,
            'template_id'  => (int) $tpl['id'],
            'content'      => json_encode($revisionContent),
            'content_hash' => hash('sha256', json_encode($revisionContent)),
            'reason'       => 'initial',
            'created_at'   => gmdate('Y-m-d H:i:s'),
        ]);
        $revId = (int) $this->dbx->insertID();

        $issued = (new GrowthCatalog($this->dbx))->issueOffer([
            'purpose'            => 'site_copy',
            'asset_id'           => (int) $asset['id'],
            'source_revision_id' => $revId,
            'buyer_user_id'      => $buyerId,
            'amount_cents'       => 5000,
            'legal_version_id'   => $this->legalVersionId,
            'approved_by'        => $this->staffUserId,
        ], ['label' => 'Site copy', 'buyer_email' => 'x@fixture.local']);
        $offer = $this->dbx->table('growth_offers')->where('id', $issued['offer_id'])->get()->getRowArray();
        $this->offerIds[] = (int) $offer['id'];

        $order = $this->payLeaseOffer($offer, $buyerId);
        $this->assertSame('fulfilled', $order['status']);
        $this->assertNotEmpty($order['fulfilled_site_id']);
        $this->siteIds[] = (int) $order['fulfilled_site_id'];

        $site = $this->dbx->table('user_templates')->where('id', $order['fulfilled_site_id'])->get()->getRowArray();
        $this->assertSame($buyerId, (int) $site['user_id']);
        $this->assertSame('draft', $site['status'], 'a copy is never silently published');
        $content = json_decode((string) $site['content'], true);

        $this->assertSame('Trusted housekeeping in Testville', $content['headline']);
        $this->assertArrayNotHasKey('tracking', $content);
        $this->assertArrayNotHasKey('owner_email', $content);
        $this->assertArrayNotHasKey('source_domain', $content);
        // Structural copy survives — but the phone number inside the
        // contact body is stripped.
        $this->assertSame('About', $content['sections'][0]['title']);
        $this->assertSame('Locally vetted crews', $content['sections'][0]['body']);
        $this->assertSame('Contact', $content['sections'][1]['title']);
        $this->assertArrayNotHasKey('body', $content['sections'][1]);

        // The source asset is untouched — copy purchase transfers nothing.
        $assetAfter = $this->dbx->table('market_assets')->where('id', $asset['id'])->get()->getRowArray();
        $this->assertSame($asset['neutral_content'], $assetAfter['neutral_content']);
        $this->assertSame($asset['status'], $assetAfter['status']);

        $ev = $this->dbx->table('asset_lifecycle_events')
            ->where('asset_id', $asset['id'])->where('event', 'copy_sold')->get()->getRowArray();
        $this->assertNotNull($ev, 'copy sale must be lifecycle-audited');
    }

    public function testCopyPurchaseNeverTouchesLease(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$p, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1');
        $buyerId = $this->makeUser('buyer');

        // Active lease on the asset.
        $r = $this->quoteLease($asset, (int) $p['id']);
        $this->payLeaseOffer($r['offer'], $uid);
        $leaseBefore = $this->dbx->table('asset_leases')->where('id', $r['lease']['id'])->get()->getRowArray();

        // Give the asset neutral content so the no-revision copy path has
        // a source (draft assets carry none).
        $this->dbx->table('market_assets')->where('id', $asset['id'])
            ->update(['neutral_content' => json_encode(['headline' => 'Neutral copy'])]);

        // Third-party copy purchase mid-lease.
        $issued = (new GrowthCatalog($this->dbx))->issueOffer([
            'purpose'          => 'site_copy',
            'asset_id'         => (int) $asset['id'],
            'buyer_user_id'    => $buyerId,
            'amount_cents'     => 2500,
            'legal_version_id' => $this->legalVersionId,
            'approved_by'      => $this->staffUserId,
        ], ['label' => 'copy']);
        $offer = $this->dbx->table('growth_offers')->where('id', $issued['offer_id'])->get()->getRowArray();
        $this->offerIds[] = (int) $offer['id'];

        $order = $this->payLeaseOffer($offer, $buyerId);
        $this->assertSame('fulfilled', $order['status']);
        $this->siteIds[] = (int) $order['fulfilled_site_id'];

        $leaseAfter = $this->dbx->table('asset_leases')->where('id', $r['lease']['id'])->get()->getRowArray();
        $this->assertSame('active', $leaseAfter['status']);
        $this->assertSame($leaseBefore['starts_at'], $leaseAfter['starts_at']);
        $this->assertSame($leaseBefore['ends_at'], $leaseAfter['ends_at'],
            'a copy sale never extends or shortens a lease');
    }

    public function testSanitizerStripsNestedIdentityAndLinks(): void
    {
        $svc = new SiteCopyService($this->dbx);
        $out = $svc->sanitize([
            'title'   => 'Keep me',
            'contact' => ['email' => 'a@b.c', 'phone' => '555-1234'],
            'items'   => ['see https://example.com/x', 'plain text'],
            'phone_1' => 'x',
            'count'   => 42,
        ]);
        $this->assertSame('Keep me', $out['title']);
        $this->assertSame(42, $out['count']);
        $this->assertArrayNotHasKey('contact', $out);
        $this->assertArrayNotHasKey('phone_1', $out);
        $this->assertSame([1 => 'plain text'], $out['items'], 'URL strings drop; keys stay stable');
    }

    // ------------------------------------------------------------- misc --

    private function spawnWorkers(array $argvSuffixes, float $startTs = 0): array
    {
        $worker    = HOMEPATH . 'tests/concurrency/worker.php';
        $processes = [];
        $pipes     = [];
        foreach ($argvSuffixes as $i => $suffix) {
            $cmd  = implode(' ', array_map('escapeshellarg', array_merge([PHP_BINARY, $worker], $suffix)));
            $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $p, HOMEPATH);
            $this->assertIsResource($proc, "worker {$i} failed to launch");
            $processes[$i] = $proc;
            $pipes[$i]     = $p;
        }
        $outputs = [];
        foreach ($processes as $i => $proc) {
            $out = stream_get_contents($pipes[$i][1]);
            $err = stream_get_contents($pipes[$i][2]);
            fclose($pipes[$i][1]);
            fclose($pipes[$i][2]);
            proc_close($proc);
            $outputs[$i] = (string) $out . (string) $err;
        }
        return $outputs;
    }
}
