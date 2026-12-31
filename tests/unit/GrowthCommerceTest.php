<?php

namespace Tests\Unit;

use App\Services\Growth\ConsumerLeadService;
use App\Services\Growth\GrowthCatalog;
use App\Services\Growth\GrowthOrderService;
use App\Services\Growth\LeadPurchaseService;
use App\Services\Growth\MarketAssetPublisher;
use App\Services\Growth\MarketRegistry;
use App\Services\Growth\ProviderRegistry;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * P6 — growth commerce proofs.
 *
 * Contract gates proven here (docs/growth/TASKS.md Phase 6):
 *  - catalog seeds INACTIVE and idempotent; offers are immutable
 *    (canonical-hash snapshot, tamper detection, one-time raw token)
 *  - exactly one order per offer; exactly one in-flight reservation per lead
 *    incl. a real multi-connection race between two buyers
 *  - verified webhook paid event discloses contact exactly once; duplicate
 *    deliveries collapse; replay after failure converges
 *  - session/amount/currency mismatches and late payments park in review —
 *    NEVER disclosure
 *  - refunds/disputes post negative ledger rows; a DISCLOSED lead is never
 *    relisted; unpaid holds release back to the marketplace
 *  - purchased contact is readable only by the bound provider, and every
 *    read is audited
 *  - paid events are replayable even if first fulfillment fails (claim →
 *    retry → due → replay → done lifecycle)
 */
class GrowthCommerceTest extends CIUnitTestCase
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
    private array $acceptanceIds = [];
    private array $stripeEventRows = [];
    private array $draftIds = [];
    private array $siteIds = [];
    private array $crmLeadIds = [];
    private bool $seededCatalog = false;
    private string $runKey;
    private int $staffUserId = 0;
    private int $legalVersionId = 0;
    private bool $createdPrivacyDoc = false;
    private ?int $privacyDocId = null;

    private const SEED_SKUS = [
        'growth-site-startup', 'growth-site-growth', 'growth-site-scale',
        'managed-seo-basic', 'managed-seo-plus', 'managed-seo-pro',
        'exclusive-lead', 'asset-lease-3mo', 'asset-lease-6mo', 'asset-lease-12mo',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx    = Database::connect();
        $this->runKey = 'cm-' . bin2hex(random_bytes(4));

        $this->staffUserId = $this->makeUser('staff');
        $this->ensurePrivacyDoc();
    }

    protected function tearDown(): void
    {
        // FK-safe delete order: ledger/events → leads → stripe rows → orders
        // → offers → catalog → provisioning artifacts → fixtures → users.
        // leads → orders → offers → leads form a genuine FK cycle (reserved/
        // sold_order_id, offer_id, consumer_lead_id) — FK checks go off for
        // that trio only.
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
        $this->dbx->table('consumer_lead_events')->whereIn('order_id', $this->orderIds ?: [0])->delete();
        foreach ($this->orderIds as $id) {
            $this->dbx->table('stripe_events')->where('growth_order_id', $id)->delete();
        }
        foreach ($this->stripeEventRows as $id) {
            $this->dbx->table('stripe_events')->where('id', $id)->delete();
        }
        foreach ($this->orderIds as $id) {
            $this->dbx->table('growth_orders')->where('id', $id)->delete();
        }
        foreach ($this->offerIds as $id) {
            $this->dbx->table('growth_offers')->where('id', $id)->delete();
        }
        $this->dbx->enableForeignKeyChecks();
        if ($this->seededCatalog) {
            $this->dbx->table('growth_catalog')->whereIn('sku', self::SEED_SKUS)->delete();
        }
        foreach ($this->siteIds as $id) {
            $this->dbx->table('growth_work_items')->where('entity_type', 'site')->where('entity_id', $id)->delete();
            $this->dbx->table('user_templates')->where('id', $id)->delete();
        }
        foreach ($this->draftIds as $id) {
            $this->dbx->table('site_drafts')->where('id', $id)->delete();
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
                $this->dbx->table('growth_funnel_events')->where('target_id', $target['id'])->delete();
                $this->dbx->table('seo_targets')->where('id', $target['id'])->delete();
            }
            $this->dbx->table('asset_lifecycle_events')
                ->where('asset_type', 'market_asset')->where('asset_id', $id)->delete();
            $this->dbx->table('host_claims')->where('market_asset_id', $id)->delete();
            $this->dbx->table('market_assets')->where('id', $id)->delete();
        }
        foreach ($this->crmLeadIds as $id) {
            $this->dbx->table('leads')->where('id', $id)->delete();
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
        // Non-licensed service name — licensed stems (roof/plumb/…) require
        // an extra verified credential for provider eligibility.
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

    private function makeEligibleProvider(int $marketId, string $suffix, ?int $priceCents = 7500): array
    {
        $uid     = $this->makeUser($suffix);
        $result  = (new ProviderRegistry($this->dbx))->createProfile($uid, ['business_name' => 'Biz ' . $suffix]);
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

        if ($priceCents !== null) {
            $this->dbx->table('provider_markets')
                ->where('provider_id', $pid)->where('market_id', $marketId)
                ->update(['lead_price_cents' => $priceCents]);
        }
        return [$reg->find($pid), $uid];
    }

    /** Real intake → ciphertext lead; then qualified for purchase. */
    private function makeLead(array $asset, string $status = 'qualified'): array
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
            'public_scope' => 'Roof repair after storm',
            'consent'      => '1',
        ], ['ip' => '203.0.113.10', 'user_agent' => 'FixtureBrowser/1.0']);
        $this->assertNull($result['error'], 'intake failed: ' . ($result['error'] ?? '?'));
        $lead = $result['lead'];
        $this->leadIds[] = (int) $lead['id'];
        if ($status !== (string) $lead['status']) {
            $this->dbx->table('consumer_leads')->where('id', $lead['id'])->update(['status' => $status]);
            $lead['status'] = $status;
        }
        return $this->dbx->table('consumer_leads')->where('id', $lead['id'])->get()->getRowArray();
    }

    private function trackOrder(array $order): array
    {
        if (! in_array((int) $order['id'], $this->orderIds, true)) {
            $this->orderIds[] = (int) $order['id'];
        }
        return $order;
    }

    private function trackOffer(array $offer): array
    {
        if (! in_array((int) $offer['id'], $this->offerIds, true)) {
            $this->offerIds[] = (int) $offer['id'];
        }
        return $offer;
    }

    /** Accepted-state order for a freshly issued offer (mirrors accept()). */
    private function makeOrderFor(array $offer, ?int $buyerId): array
    {
        $this->dbx->table('user_legal_acceptances')->insert([
            'user_id'      => $buyerId,
            'version_id'   => $this->legalVersionId,
            'touchpoint'   => 'growth_offer_accept',
            'method'       => 'checkbox',
            'consent_text' => 'test acceptance',
            'accepted_at'  => date('Y-m-d H:i:s'),
        ]);
        $acceptanceId = (int) $this->dbx->insertID();
        $this->acceptanceIds[] = $acceptanceId;

        $order = (new GrowthOrderService($this->dbx))->createOrder($offer, $acceptanceId, $buyerId);
        return $this->trackOrder($order);
    }

    private function paidSessionEvent(array $order, string $sessionId, string $pi, array $over = []): object
    {
        return json_decode(json_encode([
            'id'   => 'evt_' . $this->runKey . '_' . bin2hex(random_bytes(4)),
            'type' => 'checkout.session.completed',
            'data' => ['object' => array_merge([
                'id'              => $sessionId,
                'payment_status'  => 'paid',
                'amount_total'    => (int) $order['expected_amount_cents'],
                'currency'        => 'usd',
                'payment_intent'  => $pi,
                'customer'        => 'cus_test',
                'metadata'        => ['growth_order_id' => (string) $order['id']],
            ], $over)],
        ]));
    }

    private function reserveLead(array $lead, int $providerId, int $userId): array
    {
        $svc = new LeadPurchaseService($this->dbx);
        $r   = $svc->reserve((int) $lead['id'], $providerId, $userId, $this->legalVersionId, [
            'ip' => '198.51.100.5', 'user_agent' => 'FixtureBrowser/1.0',
        ]);
        $this->trackOffer($r['offer']);
        $this->trackOrder($r['order']);
        // Acceptance + offer-side rows created inside reserve().
        $acc = $this->dbx->table('user_legal_acceptances')
            ->where('id', (int) $r['order']['acceptance_id'])->get()->getRowArray();
        if ($acc) {
            $this->acceptanceIds[] = (int) $acc['id'];
        }
        return $r;
    }

    // ============================================ catalog + offers =====

    public function testSeedCatalogIsIdempotentAndInactive(): void
    {
        $catalog  = new GrowthCatalog($this->dbx);
        $inserted = $catalog->seedCatalog($this->staffUserId);
        $this->seededCatalog = true;
        $this->assertSame(count(self::SEED_SKUS), $inserted);
        $this->assertSame(0, $catalog->seedCatalog($this->staffUserId), 'second seed must insert nothing');

        $rows = $this->dbx->table('growth_catalog')->whereIn('sku', self::SEED_SKUS)->get()->getResultArray();
        foreach ($rows as $row) {
            $this->assertSame(0, (int) $row['active'], "seed {$row['sku']} must ship inactive");
        }
    }

    public function testOfferSnapshotIsImmutableAndTamperEvident(): void
    {
        $catalog = new GrowthCatalog($this->dbx);
        $issued  = $catalog->issueOffer([
            'purpose'          => 'website_package',
            'amount_cents'     => 99900,
            'legal_version_id' => $this->legalVersionId,
            'approved_by'      => $this->staffUserId,
        ], ['label' => 'Test package', 'scope' => 'five pages']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{48}$/', $issued['token']);

        $offer = $this->trackOffer($catalog->resolveOffer($issued['token']));
        $this->assertSame('issued', $offer['status']);
        $this->assertTrue($catalog->verifySnapshot($offer));

        // Tamper with the stored snapshot — verification must fail.
        $tampered = json_decode((string) $offer['snapshot'], true);
        $tampered['amount_cents'] = 1;
        $this->dbx->table('growth_offers')->where('id', $offer['id'])
            ->update(['snapshot' => json_encode($tampered)]);
        $offer['snapshot'] = json_encode($tampered);
        $this->assertFalse($catalog->verifySnapshot($offer));
    }

    public function testResolveOfferExpiryAndTokenHygiene(): void
    {
        $catalog = new GrowthCatalog($this->dbx);
        $this->assertNull($catalog->resolveOffer('not-a-token'));
        $this->assertNull($catalog->resolveOffer(str_repeat('ab', 30))); // wrong length

        $issued = $catalog->issueOffer([
            'purpose'          => 'managed_seo',
            'amount_cents'     => 9900,
            'legal_version_id' => $this->legalVersionId,
            'expires_at'       => date('Y-m-d H:i:s', time() - 60),
            'approved_by'      => $this->staffUserId,
        ], []);
        $offer = $catalog->resolveOffer($issued['token']);
        $this->trackOffer($offer);
        $this->assertSame('expired', $offer['status'], 'past-expiry issued offer must transition to expired');
    }

    // ============================================ lead reservation =====

    public function testReserveLocksLeadAndIssuesCleanSnapshot(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $lead   = $this->makeLead($asset);
        [$provider, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1', 7500);

        $r = $this->reserveLead($lead, (int) $provider['id'], $uid);

        $row = $this->dbx->table('consumer_leads')->where('id', $lead['id'])->get()->getRowArray();
        $this->assertSame('reserved', $row['status']);
        $this->assertSame((int) $r['order']['id'], (int) $row['reserved_order_id']);
        $this->assertSame((int) $provider['id'], (int) $row['reserved_provider_id']);
        $this->assertNotEmpty($row['reserved_until']);
        $this->assertSame('pending', $r['order']['status']);
        $this->assertSame(7500, (int) $r['offer']['amount_cents']);

        // Snapshot must never carry contact data — only anonymous facts.
        $snap = (string) $r['offer']['snapshot'];
        $this->assertStringNotContainsString('Casey', $snap);
        $this->assertStringNotContainsString('@example.test', $snap);
        $this->assertStringNotContainsString('555-0142', $snap);

        $event = $this->dbx->table('consumer_lead_events')
            ->where('lead_id', $lead['id'])->where('event_type', 'reserve')->get()->getRowArray();
        $this->assertNotNull($event);
    }

    public function testReserveRefusals(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        [$provider, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1', 7500);
        $pid = (int) $provider['id'];
        $svc = new LeadPurchaseService($this->dbx);

        // Wrong lifecycle state.
        $new = $this->makeLead($asset, 'new');
        $this->expectRuntimeCode($svc, (int) $new['id'], $pid, $uid, 'lead_not_purchasable');

        // Withdrawn consent — never sellable.
        $withdrawn = $this->makeLead($asset);
        $this->dbx->table('consumer_leads')->where('id', $withdrawn['id'])
            ->update(['withdrawn_at' => date('Y-m-d H:i:s'), 'status' => 'withdrawn']);
        $this->expectRuntimeCode($svc, (int) $withdrawn['id'], $pid, $uid, 'lead_not_purchasable');

        // Expired.
        $expired = $this->makeLead($asset);
        $this->dbx->table('consumer_leads')->where('id', $expired['id'])
            ->update(['expires_at' => date('Y-m-d H:i:s', time() - 3600)]);
        $this->expectRuntimeCode($svc, (int) $expired['id'], $pid, $uid, 'lead_expired');

        // No price configured → cannot sell.
        $noPrice = $this->makeLead($asset);
        $this->dbx->table('provider_markets')->where('provider_id', $pid)
            ->where('market_id', $market['id'])->update(['lead_price_cents' => null]);
        $this->expectRuntimeCode($svc, (int) $noPrice['id'], $pid, $uid, 'lead_price_not_set');
        $this->dbx->table('provider_markets')->where('provider_id', $pid)
            ->where('market_id', $market['id'])->update(['lead_price_cents' => 7500]);
    }

    public function testIneligibleProviderCannotReserve(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $lead   = $this->makeLead($asset);

        // Pending (unverified) provider — no coverage at all.
        $uid = $this->makeUser('pend');
        $reg = new ProviderRegistry($this->dbx);
        $res = $reg->createProfile($uid, ['business_name' => 'Pending Co']);
        $this->providerIds[] = (int) $res['profile']['id'];

        $this->expectRuntimeCode(
            new LeadPurchaseService($this->dbx),
            (int) $lead['id'], (int) $res['profile']['id'], $uid, 'provider_not_eligible'
        );
    }

    public function testSecondBuyerIsRefusedWhileHoldActive(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $lead   = $this->makeLead($asset);
        [$p1, $u1] = $this->makeEligibleProvider((int) $market['id'], 'p1', 7500);
        [$p2, $u2] = $this->makeEligibleProvider((int) $market['id'], 'p2', 7500);

        $this->reserveLead($lead, (int) $p1['id'], $u1);

        $this->expectRuntimeCode(
            new LeadPurchaseService($this->dbx),
            (int) $lead['id'], (int) $p2['id'], $u2, 'lead_not_purchasable'
        );
    }

    public function testParallelBuyersExactlyOneWins(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $lead   = $this->makeLead($asset);
        [$p1, $u1] = $this->makeEligibleProvider((int) $market['id'], 'p1', 7500);
        [$p2, $u2] = $this->makeEligibleProvider((int) $market['id'], 'p2', 7500);

        $startTs = microtime(true) + 1.0;
        $outputs = $this->spawnWorkers([
            ['lead_reserve', (string) $startTs, (string) $lead['id'], (string) $p1['id'], (string) $u1, (string) $this->legalVersionId],
            ['lead_reserve', (string) $startTs, (string) $lead['id'], (string) $p2['id'], (string) $u2, (string) $this->legalVersionId],
        ]);

        $won = $lost = 0;
        $errors = [];
        foreach ($outputs as $out) {
            foreach (explode("\n", trim($out)) as $line) {
                if (preg_match('/^LEAD_RESERVED (\d+)/', $line, $m)) {
                    $won++;
                    $this->orderIds[] = (int) $m[1];
                } elseif (str_starts_with($line, 'REFUSED')) {
                    $lost++;
                } elseif ($line !== '' && str_starts_with($line, 'ERROR')) {
                    $errors[] = $line;
                }
            }
        }

        $this->assertSame([], $errors, 'workers errored: ' . implode('; ', $errors));
        $this->assertSame(1, $won, 'exactly one provider may hold the lead');
        $this->assertSame(1, $lost, 'the loser must be refused cleanly');

        $row = $this->dbx->table('consumer_leads')->where('id', $lead['id'])->get()->getRowArray();
        $this->assertSame('reserved', $row['status']);
        $this->assertSame(1, $this->dbx->table('consumer_leads')
            ->where('id', $lead['id'])->where('reserved_order_id IS NOT NULL', null, false)
            ->countAllResults());

        // Track the winner's offer/acceptance for teardown — via the order
        // the lead actually points at.
        if (! empty($row['reserved_order_id'])) {
            $order = $this->dbx->table('growth_orders')->where('id', $row['reserved_order_id'])->get()->getRowArray();
            if ($order) {
                $this->trackOrder($order);
                $offer = $this->dbx->table('growth_offers')->where('id', $order['offer_id'])->get()->getRowArray();
                if ($offer) {
                    $this->trackOffer($offer);
                }
                $this->acceptanceIds[] = (int) $order['acceptance_id'];
            }
        }
    }

    // ============================================ paid fulfillment ====

    public function testPaidEventDisclosesExactlyOnceAndDuplicatesCollapse(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $lead   = $this->makeLead($asset);
        [$provider, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1', 7500);

        $r = $this->reserveLead($lead, (int) $provider['id'], $uid);
        $sessionId = 'cs_test_' . $this->runKey;
        $this->dbx->table('growth_orders')->where('id', $r['order']['id'])
            ->update(['stripe_checkout_session_id' => $sessionId]);
        $order = $this->dbx->table('growth_orders')->where('id', $r['order']['id'])->get()->getRowArray();

        $orders = new GrowthOrderService($this->dbx);
        $event  = $this->paidSessionEvent($order, $sessionId, 'pi_' . $this->runKey);
        $this->assertTrue($orders->isGrowthEvent($event));

        $this->assertSame('done', $orders->process($event));

        $order = $this->dbx->table('growth_orders')->where('id', $r['order']['id'])->get()->getRowArray();
        $this->assertSame('fulfilled', $order['status']);
        $this->assertSame('pi_' . $this->runKey, $order['stripe_payment_intent_id']);

        $row = $this->dbx->table('consumer_leads')->where('id', $lead['id'])->get()->getRowArray();
        $this->assertSame('sold', $row['status']);
        $this->assertNotNull($row['disclosed_at']);
        $this->assertSame((int) $provider['id'], (int) $row['assigned_provider_id']);

        $this->assertSame(7500, (new GrowthOrderService($this->dbx))->netPaid((int) $order['id']));

        // Duplicate delivery — Stripe retries must collapse.
        $this->assertSame('done', $orders->process($event));
        $this->assertSame(7500, $orders->netPaid((int) $order['id']), 'duplicate delivery double-counted');
        $this->assertSame(1, $this->dbx->table('growth_payments')->where('order_id', $order['id'])->countAllResults());
    }

    public function testSessionMismatchNeverDiscloses(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $lead   = $this->makeLead($asset);
        [$provider, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1', 7500);

        $r = $this->reserveLead($lead, (int) $provider['id'], $uid);
        $this->dbx->table('growth_orders')->where('id', $r['order']['id'])
            ->update(['stripe_checkout_session_id' => 'cs_legit_' . $this->runKey]);
        $order = $this->dbx->table('growth_orders')->where('id', $r['order']['id'])->get()->getRowArray();

        // A session we never issued claims this order.
        $event = $this->paidSessionEvent($order, 'cs_forged_' . $this->runKey, 'pi_forged');
        $this->assertSame('done', (new GrowthOrderService($this->dbx))->process($event));

        $order = $this->dbx->table('growth_orders')->where('id', $r['order']['id'])->get()->getRowArray();
        $this->assertSame('review', $order['status']);
        $this->assertSame('session_mismatch', $order['review_reason']);
        $lead = $this->dbx->table('consumer_leads')->where('id', $lead['id'])->get()->getRowArray();
        $this->assertNull($lead['disclosed_at']);
        $this->assertNotSame('sold', $lead['status']);
    }

    public function testAmountMismatchNeverDiscloses(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $lead   = $this->makeLead($asset);
        [$provider, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1', 7500);

        $r = $this->reserveLead($lead, (int) $provider['id'], $uid);
        $sessionId = 'cs_test_' . $this->runKey;
        $this->dbx->table('growth_orders')->where('id', $r['order']['id'])
            ->update(['stripe_checkout_session_id' => $sessionId]);
        $order = $this->dbx->table('growth_orders')->where('id', $r['order']['id'])->get()->getRowArray();

        $event = $this->paidSessionEvent($order, $sessionId, 'pi_x', ['amount_total' => 100]);
        (new GrowthOrderService($this->dbx))->process($event);

        $order = $this->dbx->table('growth_orders')->where('id', $r['order']['id'])->get()->getRowArray();
        $this->assertSame('review', $order['status']);
        $this->assertSame('amount_or_currency_mismatch', $order['review_reason']);
        $lead = $this->dbx->table('consumer_leads')->where('id', $lead['id'])->get()->getRowArray();
        $this->assertNull($lead['disclosed_at']);
    }

    public function testUnpaidCompletionLeavesOrderPending(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $lead   = $this->makeLead($asset);
        [$provider, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1', 7500);

        $r = $this->reserveLead($lead, (int) $provider['id'], $uid);
        $sessionId = 'cs_test_' . $this->runKey;
        $this->dbx->table('growth_orders')->where('id', $r['order']['id'])
            ->update(['stripe_checkout_session_id' => $sessionId]);
        $order = $this->dbx->table('growth_orders')->where('id', $r['order']['id'])->get()->getRowArray();

        $event = $this->paidSessionEvent($order, $sessionId, 'pi_x', ['payment_status' => 'unpaid']);
        $this->assertSame('done', (new GrowthOrderService($this->dbx))->process($event));

        $order = $this->dbx->table('growth_orders')->where('id', $r['order']['id'])->get()->getRowArray();
        $this->assertSame('pending', $order['status'], 'unpaid session must never mark paid');
        $lead = $this->dbx->table('consumer_leads')->where('id', $lead['id'])->get()->getRowArray();
        $this->assertNull($lead['disclosed_at']);
    }

    public function testLatePaymentAfterLeadExpiryParksReview(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $lead   = $this->makeLead($asset);
        [$provider, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1', 7500);

        $r = $this->reserveLead($lead, (int) $provider['id'], $uid);
        $sessionId = 'cs_test_' . $this->runKey;
        $this->dbx->table('growth_orders')->where('id', $r['order']['id'])
            ->update(['stripe_checkout_session_id' => $sessionId]);

        // Lead outlives its freshness window before Stripe reports payment.
        $this->dbx->table('consumer_leads')->where('id', $lead['id'])
            ->update(['expires_at' => date('Y-m-d H:i:s', time() - 60)]);

        $order = $this->dbx->table('growth_orders')->where('id', $r['order']['id'])->get()->getRowArray();
        $event = $this->paidSessionEvent($order, $sessionId, 'pi_late');
        (new GrowthOrderService($this->dbx))->process($event);

        $order = $this->dbx->table('growth_orders')->where('id', $r['order']['id'])->get()->getRowArray();
        $this->assertSame('review', $order['status']);
        $this->assertStringContainsString('lead_expired', (string) $order['review_reason']);
        $lead = $this->dbx->table('consumer_leads')->where('id', $lead['id'])->get()->getRowArray();
        $this->assertNull($lead['disclosed_at'], 'late payment must NEVER disclose contact');
    }

    // ============================================ refunds + disputes ==

    public function testFullRefundAfterDisclosureNeverRelists(): void
    {
        [$order, $lead] = $this->fulfillLeadOrder();
        $orders = new GrowthOrderService($this->dbx);

        $refund = json_decode(json_encode([
            'id'   => 'evt_' . $this->runKey . '_ref',
            'type' => 'charge.refunded',
            'data' => ['object' => [
                'id'              => 'ch_' . $this->runKey,
                'payment_intent'  => $order['stripe_payment_intent_id'],
                'refunds'         => ['data' => [['id' => 're_1', 'amount' => 7500, 'currency' => 'usd']]],
            ]],
        ]));
        $this->assertTrue($orders->isGrowthEvent($refund), 'PI-bound refund must route to growth');
        $this->assertSame('done', $orders->process($refund));

        $order = $this->dbx->table('growth_orders')->where('id', $order['id'])->get()->getRowArray();
        $this->assertSame('refunded', $order['status']);
        $this->assertSame(0, $orders->netPaid((int) $order['id']));

        $lead = $this->dbx->table('consumer_leads')->where('id', $lead['id'])->get()->getRowArray();
        $this->assertSame('sold', $lead['status'], 'disclosed lead must NEVER return to the pool');
        $this->assertNotNull($lead['disclosed_at']);

        $evt = $this->dbx->table('consumer_lead_events')->where('lead_id', $lead['id'])
            ->where('reason_code', 'refund_after_disclosure_no_relist')->get()->getRowArray();
        $this->assertNotNull($evt);
    }

    public function testRefundBeforeDisclosureReleasesLead(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $lead   = $this->makeLead($asset);
        [$provider, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1', 7500);
        $r = $this->reserveLead($lead, (int) $provider['id'], $uid);

        // Payment recorded but disclosure never happened (review path).
        $pi = 'pi_pre_' . $this->runKey;
        $this->dbx->table('growth_orders')->where('id', $r['order']['id'])->update([
            'status' => 'paid', 'stripe_payment_intent_id' => $pi, 'paid_at' => date('Y-m-d H:i:s'),
        ]);
        $order = $this->dbx->table('growth_orders')->where('id', $r['order']['id'])->get()->getRowArray();
        (new GrowthOrderService($this->dbx))->appendLedger((int) $order['id'], 'payment', $pi, 7500, 'USD');

        $refund = json_decode(json_encode([
            'id'   => 'evt_' . $this->runKey . '_ref',
            'type' => 'charge.refunded',
            'data' => ['object' => [
                'id'             => 'ch_pre',
                'payment_intent' => $pi,
                'refunds'        => ['data' => [['id' => 're_1', 'amount' => 7500, 'currency' => 'usd']]],
            ]],
        ]));
        (new GrowthOrderService($this->dbx))->process($refund);

        $order = $this->dbx->table('growth_orders')->where('id', $order['id'])->get()->getRowArray();
        $this->assertSame('refunded', $order['status']);
        $lead = $this->dbx->table('consumer_leads')->where('id', $lead['id'])->get()->getRowArray();
        $this->assertSame('qualified', $lead['status'], 'undisclosed refunded lead returns to prior state');
        $this->assertNull($lead['reserved_order_id']);
        $this->assertNull($lead['disclosed_at']);
    }

    public function testDisputeDebitMarksOrderDisputed(): void
    {
        [$order, $lead] = $this->fulfillLeadOrder();
        $orders = new GrowthOrderService($this->dbx);

        $dispute = json_decode(json_encode([
            'id'   => 'evt_' . $this->runKey . '_dp',
            'type' => 'charge.dispute.created',
            'data' => ['object' => [
                'id'             => 'dp_' . $this->runKey,
                'payment_intent' => $order['stripe_payment_intent_id'],
                'amount'         => 7500,
                'currency'       => 'usd',
            ]],
        ]));
        $this->assertTrue($orders->isGrowthEvent($dispute));
        $this->assertSame('done', $orders->process($dispute));

        $order = $this->dbx->table('growth_orders')->where('id', $order['id'])->get()->getRowArray();
        $this->assertSame('disputed', $order['status']);
        $this->assertSame(0, $orders->netPaid((int) $order['id']));
    }

    // ============================================ hold lifecycle =======

    public function testExpiredHoldReleasesUnpaidReservation(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $lead   = $this->makeLead($asset);
        [$provider, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1', 7500);
        $r = $this->reserveLead($lead, (int) $provider['id'], $uid);

        $this->dbx->table('consumer_leads')->where('id', $lead['id'])
            ->update(['reserved_until' => date('Y-m-d H:i:s', time() - 60)]);

        $released = (new LeadPurchaseService($this->dbx))->releaseExpired();
        $this->assertSame(1, $released);

        $lead = $this->dbx->table('consumer_leads')->where('id', $lead['id'])->get()->getRowArray();
        $this->assertSame('qualified', $lead['status'], 'unpaid hold returns lead to prior state');
        $this->assertNull($lead['reserved_order_id']);
        $order = $this->dbx->table('growth_orders')->where('id', $r['order']['id'])->get()->getRowArray();
        $this->assertSame('cancelled', $order['status']);
    }

    public function testPaidOrderHoldIsNeverReleased(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $lead   = $this->makeLead($asset);
        [$provider, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1', 7500);
        $r = $this->reserveLead($lead, (int) $provider['id'], $uid);

        // Paid but not yet revalidated — the hold must survive the sweep.
        $this->dbx->table('growth_orders')->where('id', $r['order']['id'])->update(['status' => 'paid']);
        $this->dbx->table('consumer_leads')->where('id', $lead['id'])
            ->update(['reserved_until' => date('Y-m-d H:i:s', time() - 60)]);

        $released = (new LeadPurchaseService($this->dbx))->releaseExpired();
        $this->assertSame(0, $released);
        $lead = $this->dbx->table('consumer_leads')->where('id', $lead['id'])->get()->getRowArray();
        $this->assertSame('reserved', $lead['status']);
    }

    // ============================================ contact access =======

    public function testContactReadableOnlyByBoundProvider(): void
    {
        [$order, $lead, $provider, $buyerUid] = $this->fulfillLeadOrder(true);
        $svc = new LeadPurchaseService($this->dbx);

        $stranger = $this->makeUser('stranger');
        $this->assertNull($svc->contactForBuyer((int) $lead['id'], $stranger), 'non-buyer must never read contact');

        $contact = $svc->contactForBuyer((int) $lead['id'], $buyerUid);
        $this->assertNotNull($contact);
        $this->assertSame('Casey Consumer', $contact['name']);
        $this->assertStringContainsString('@example.test', $contact['email']);

        $evt = $this->dbx->table('consumer_lead_events')->where('lead_id', $lead['id'])
            ->where('event_type', 'view')->get()->getRowArray();
        $this->assertNotNull($evt, 'every contact read must be audited');
    }

    // ============================================ event lifecycle ======

    public function testEventRetryLifecycleAndDeadLetter(): void
    {
        $orders  = new GrowthOrderService($this->dbx);
        $eventId = 'evt_' . $this->runKey . '_retry';

        $claim = $orders->claim($eventId, 'checkout.session.completed');
        $this->assertNotNull($claim, 'fresh dedupe row must be claimable');
        $row = $this->dbx->table('stripe_events')->where('event_id', $eventId)->get()->getRowArray();
        $this->stripeEventRows[] = (int) $row['id'];

        // Second claim while processing — refused.
        $this->assertNull($orders->claim($eventId, 'checkout.session.completed'));

        $orders->markRetry($eventId, $claim, 'RuntimeException');
        $row = $this->dbx->table('stripe_events')->where('event_id', $eventId)->get()->getRowArray();
        $this->assertSame('retry', $row['growth_processing_state']);
        $this->assertNotNull($row['growth_next_attempt_at']);

        // Not due yet → absent from the due list.
        $due = array_map(static fn ($r) => $r['event_id'], $orders->dueForRetry());
        $this->assertNotContains($eventId, $due);

        // Force due → claimable again → done.
        $this->dbx->table('stripe_events')->where('event_id', $eventId)
            ->update(['growth_next_attempt_at' => date('Y-m-d H:i:s', time() - 1)]);
        $due = array_map(static fn ($r) => $r['event_id'], $orders->dueForRetry());
        $this->assertContains($eventId, $due);

        $claim2 = $orders->claim($eventId, 'checkout.session.completed');
        $this->assertNotNull($claim2);
        $orders->markDone($eventId, $claim2);
        $row = $this->dbx->table('stripe_events')->where('event_id', $eventId)->get()->getRowArray();
        $this->assertSame('done', $row['growth_processing_state']);

        // Terminal rows can never be re-claimed.
        $this->assertNull($orders->claim($eventId, 'checkout.session.completed'));
    }

    public function testFailedEventDeadLettersAfterBackoffLadder(): void
    {
        $orders  = new GrowthOrderService($this->dbx);
        $eventId = 'evt_' . $this->runKey . '_dead';
        $claim   = $orders->claim($eventId, 'charge.refunded');
        $row     = $this->dbx->table('stripe_events')->where('event_id', $eventId)->get()->getRowArray();
        $this->stripeEventRows[] = (int) $row['id'];

        $this->dbx->table('stripe_events')->where('event_id', $eventId)->update(['growth_attempts' => 6]);
        $orders->markRetry($eventId, $claim, 'RuntimeException');
        $row = $this->dbx->table('stripe_events')->where('event_id', $eventId)->get()->getRowArray();
        $this->assertSame('dead', $row['growth_processing_state'], 'exhausted retries must dead-letter');
        $this->assertNull($orders->claim($eventId, 'charge.refunded'));
    }

    public function testReplayAfterFulfillmentFailureConverges(): void
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $lead   = $this->makeLead($asset);
        [$provider, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p1', 7500);
        $r = $this->reserveLead($lead, (int) $provider['id'], $uid);

        $sessionId = 'cs_test_' . $this->runKey;
        $this->dbx->table('growth_orders')->where('id', $r['order']['id'])
            ->update(['stripe_checkout_session_id' => $sessionId]);
        $order = $this->dbx->table('growth_orders')->where('id', $r['order']['id'])->get()->getRowArray();
        $event = $this->paidSessionEvent($order, $sessionId, 'pi_replay');

        // Force the FIRST attempt to fail mid-fulfillment: offer row briefly
        // missing means the handler throws → retry, not done.
        $offerRow = $this->dbx->table('growth_offers')->where('id', $r['offer']['id'])->get()->getRowArray();
        $this->dbx->disableForeignKeyChecks();
        $this->dbx->table('growth_offers')->where('id', $r['offer']['id'])->delete();
        $this->dbx->enableForeignKeyChecks();

        $orders = new GrowthOrderService($this->dbx);
        $this->assertSame('retry', $orders->process($event), 'fulfillment crash must schedule retry');
        $row = $this->dbx->table('stripe_events')->where('event_id', (string) $event->id)->get()->getRowArray();
        $this->stripeEventRows[] = (int) $row['id'];
        $this->assertSame('retry', $row['growth_processing_state']);

        // Restore the offer and make the event due — replay must converge.
        $this->dbx->disableForeignKeyChecks();
        $this->dbx->table('growth_offers')->insert($offerRow);
        $this->dbx->enableForeignKeyChecks();
        $this->dbx->table('stripe_events')->where('event_id', (string) $event->id)
            ->update(['growth_next_attempt_at' => date('Y-m-d H:i:s', time() - 1)]);

        $this->assertSame('done', $orders->process($event));
        $order = $this->dbx->table('growth_orders')->where('id', $r['order']['id'])->get()->getRowArray();
        $this->assertSame('fulfilled', $order['status']);
        $this->assertSame(7500, $orders->netPaid((int) $order['id']), 'replay must not double-post the ledger');
    }

    // ============================================ website packages ====

    public function testWebsitePackageFulfillmentBuildsSiteAndOneTask(): void
    {
        $buyer = $this->makeUser('buyer');
        $tpl   = $this->dbx->table('templates')->where('slug', 'counsel')->get()->getRowArray();
        $this->assertNotNull($tpl);

        $this->dbx->table('site_drafts')->insert([
            'code'        => substr($this->runKey, 0, 12),
            'template_id' => (int) $tpl['id'],
            'content'     => json_encode(['brand' => ['name' => 'Buyer Biz'], '_pw' => 'x']),
            'email'       => 'buyer-' . $this->runKey . '@fixture.local',
            'web_address' => 'buyer-biz-' . $this->runKey,
            'status'      => 'active',
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
        $draftId = (int) $this->dbx->insertID();
        $this->draftIds[] = $draftId;

        $catalog = new GrowthCatalog($this->dbx);
        $issued  = $catalog->issueOffer([
            'purpose'          => 'website_package',
            'draft_id'         => $draftId,
            'buyer_user_id'    => $buyer,
            'amount_cents'     => 99900,
            'legal_version_id' => $this->legalVersionId,
            'approved_by'      => $this->staffUserId,
        ], ['label' => 'Growth website', 'scope' => 'five pages', 'buyer_email' => 'buyer-' . $this->runKey . '@fixture.local']);
        $offer = $this->trackOffer($catalog->resolveOffer($issued['token']));
        $order = $this->makeOrderFor($offer, $buyer);

        $sessionId = 'cs_pkg_' . $this->runKey;
        $this->dbx->table('growth_orders')->where('id', $order['id'])
            ->update(['stripe_checkout_session_id' => $sessionId]);
        $order = $this->dbx->table('growth_orders')->where('id', $order['id'])->get()->getRowArray();

        $orders = new GrowthOrderService($this->dbx);
        $event  = $this->paidSessionEvent($order, $sessionId, 'pi_pkg');
        $this->assertSame('done', $orders->process($event));

        $order = $this->dbx->table('growth_orders')->where('id', $order['id'])->get()->getRowArray();
        $this->assertSame('fulfilled', $order['status']);
        $this->assertNotNull($order['fulfilled_site_id']);
        $this->siteIds[] = (int) $order['fulfilled_site_id'];

        $site = $this->dbx->table('user_templates')->where('id', $order['fulfilled_site_id'])->get()->getRowArray();
        $this->assertSame($buyer, (int) $site['user_id']);
        $this->assertSame('published', $site['status']);
        $content = json_decode((string) $site['content'], true);
        $this->assertArrayNotHasKey('_pw', $content, 'demo password stash must never reach the site');

        $tasks = $this->dbx->table('growth_work_items')
            ->where('type', 'site_build')->where('entity_type', 'site')
            ->where('entity_id', $order['fulfilled_site_id'])->get()->getResultArray();
        $this->assertCount(1, $tasks, 'exactly one site-build work item per paid package');

        // Replay — no second site, no second task, no double ledger.
        $event2 = $this->paidSessionEvent($order, $sessionId, 'pi_pkg');
        $this->assertSame('done', $orders->process($event2));
        $this->assertSame(1, $this->dbx->table('user_templates')->where('id', $order['fulfilled_site_id'])->countAllResults());
        $this->assertSame(99900, $orders->netPaid((int) $order['id']));
    }

    // --------------------------------------------------------- helpers --

    private function expectRuntimeCode(LeadPurchaseService $svc, int $leadId, int $pid, int $uid, string $code): void
    {
        try {
            $svc->reserve($leadId, $pid, $uid, $this->legalVersionId, ['ip' => '203.0.113.9', 'user_agent' => 't']);
            $this->fail("expected refusal {$code}");
        } catch (\RuntimeException $e) {
            $this->assertSame($code, $e->getMessage());
        }
    }

    /** Reserve + verified-payment fulfill; returns [order, lead, provider, buyerUid]. */
    private function fulfillLeadOrder(bool $withProvider = false): array
    {
        $market = $this->makeMarket();
        $asset  = $this->makeAsset($market);
        $lead   = $this->makeLead($asset);
        [$provider, $uid] = $this->makeEligibleProvider((int) $market['id'], 'p' . count($this->providerIds), 7500);
        $r = $this->reserveLead($lead, (int) $provider['id'], $uid);

        $sessionId = 'cs_full_' . $this->runKey . '_' . (int) $r['order']['id'];
        $this->dbx->table('growth_orders')->where('id', $r['order']['id'])
            ->update(['stripe_checkout_session_id' => $sessionId]);
        $order = $this->dbx->table('growth_orders')->where('id', $r['order']['id'])->get()->getRowArray();
        $event = $this->paidSessionEvent($order, $sessionId, 'pi_' . $this->runKey . '_' . $order['id']);
        $this->assertSame('done', (new GrowthOrderService($this->dbx))->process($event));
        $order = $this->dbx->table('growth_orders')->where('id', $r['order']['id'])->get()->getRowArray();
        $this->assertSame('fulfilled', $order['status']);

        return [$order, $this->dbx->table('consumer_leads')->where('id', $lead['id'])->get()->getRowArray(), $provider, $uid];
    }

    /** Same parallel-worker harness as GrowthConcurrencyTest. */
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
