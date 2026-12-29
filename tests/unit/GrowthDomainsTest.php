<?php

namespace Tests\Unit;

use App\Services\Growth\DomainService;
use App\Services\Growth\MarketAssetPublisher;
use App\Services\Growth\MarketRegistry;
use App\Services\Growth\GrowthCatalog;
use App\Services\Growth\GrowthOrderService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * P8.6 (T2) — domain ownership + hosting bundle.
 *
 * Contract gates proven here:
 *  - kfdigitals.com + market-asset hosts are structurally non-transferable.
 *  - register/transfer/connect/assist create registry rows + manual
 *    staff fulfillment tasks; transfers only from kf_transferable rows.
 *  - domain_registration paid orders bundle 3 months comp hosting.
 *  - hosting_package grants an entitlement; cancellation never touches
 *    exports/ownership (no linked rows mutated).
 *  - drafts carry address_kind so a free-tier draft on a real domain
 *    provisions as a domain, not a path.
 */
class GrowthDomainsTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $userIds = [];
    private array $domainIds = [];
    private array $taskIds = [];
    private array $offerIds = [];
    private array $orderIds = [];
    private array $acceptanceIds = [];
    private array $entitlementIds = [];
    private array $marketIds = [];
    private array $assetIds = [];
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
        $this->runKey = 'dom-' . bin2hex(random_bytes(4));
        $this->staffUserId = $this->makeUser('staff');
        $this->ensurePrivacyDoc();
    }

    protected function tearDown(): void
    {
        // FK order: tasks/entitlements/domains reference orders — children first.
        foreach ($this->taskIds as $id) {
            $this->dbx->table('domain_fulfillment_tasks')->where('id', $id)->delete();
        }
        foreach ($this->domainIds as $id) {
            $this->dbx->table('domain_fulfillment_tasks')->where('domain_id', $id)->delete();
            $this->dbx->table('growth_domains')->where('id', $id)->delete();
        }
        $this->dbx->table('domain_fulfillment_tasks')
            ->like('payload_json', $this->runKey)->delete();
        foreach ($this->entitlementIds as $id) {
            $this->dbx->table('hosting_entitlements')->where('id', $id)->delete();
        }
        foreach ($this->orderIds as $id) {
            $this->dbx->table('stripe_events')->where('growth_order_id', $id)->delete();
            $this->dbx->table('growth_payments')->where('order_id', $id)->delete();
            $this->dbx->table('growth_orders')->where('id', $id)->delete();
        }
        foreach ($this->offerIds as $id) {
            $this->dbx->table('growth_offers')->where('id', $id)->delete();
        }
        foreach ($this->acceptanceIds as $id) {
            $this->dbx->table('user_legal_acceptances')->where('id', $id)->delete();
        }
        foreach ($this->assetIds as $id) {
            $target = $this->dbx->table('seo_targets')->where('asset_id', $id)->get()->getRowArray();
            if ($target) {
                $this->dbx->table('seo_page_versions')->where('target_id', $target['id'])->update(['based_on_id' => null]);
                $this->dbx->table('seo_page_versions')->where('target_id', $target['id'])->delete();
            }
            $this->dbx->table('seo_targets')->where('asset_id', $id)->delete();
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

    private function ensurePrivacyDoc(): void
    {
        $doc = $this->dbx->table('legal_documents')->where('slug', 'privacy')->where('is_active', 1)->get()->getRowArray();
        if (! $doc) {
            $this->dbx->table('legal_documents')->insert([
                'slug' => 'privacy', 'title' => 'Privacy Policy', 'product' => 'kfdigitals',
                'path' => '/privacy', 'is_active' => 1, 'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $this->privacyDocId = (int) $this->dbx->insertID();
            $this->createdPrivacyDoc = true;
            $this->dbx->table('legal_document_versions')->insert([
                'document_id' => $this->privacyDocId, 'version' => '1.0',
                'body_html' => '<p>test privacy</p>', 'sha256' => hash('sha256', 'test privacy'),
                'is_material' => 0, 'published_at' => gmdate('Y-m-d H:i:s'), 'published_by' => $this->staffUserId,
            ]);
            $this->legalVersionId = (int) $this->dbx->insertID();
            return;
        }
        $ver = $this->dbx->table('legal_document_versions')->where('document_id', $doc['id'])->orderBy('id', 'DESC')->get()->getRowArray();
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

    private function host(string $suffix): string
    {
        return 'ex-' . str_replace('-', '', $this->runKey) . '-' . $suffix . '.test.com';
    }

    // ------------------------------------------------------------ tests --

    public function testRegisterCreatesRegistryAndTask(): void
    {
        $svc  = new DomainService($this->dbx);
        $host = $this->host('reg');
        $r    = $svc->requestDomain($host, 'register', $this->staffUserId);
        $this->assertArrayHasKey('id', $r, 'request: ' . json_encode($r));
        $this->domainIds[] = $r['id'];

        $d = $svc->domainRow($r['id']);
        $this->assertSame('customer', $d['owner_type']);
        $this->assertSame('customer', $d['registrant'], 'customer is preferred registrant');
        $this->assertSame(1, (int) $d['delegated_mgmt'], 'KF receives delegated management');
        $this->assertSame('pending', $d['status']);

        $task = $this->dbx->table('domain_fulfillment_tasks')->where('domain_id', $r['id'])->get()->getRowArray();
        $this->assertNotNull($task);
        $this->assertSame('register', $task['kind']);
        $this->assertSame('open', $task['status']);
        $this->taskIds[] = (int) $task['id'];

        // duplicates refused
        $this->assertSame('already_registered_here', $svc->requestDomain($host, 'register', null)['error']);
        // invalid + retained hosts refused
        $this->assertSame('invalid_domain', $svc->requestDomain('not a domain', 'register', null)['error']);
        $this->assertSame('domain_retained', $svc->requestDomain('anything.kfdigitals.com', 'register', null)['error']);
        $this->assertSame('domain_retained', $svc->requestDomain('kfdigitals.com', 'register', null)['error']);
    }

    public function testMarketAssetHostIsRetained(): void
    {
        // Real claim chain: market → published asset → host_claims row.
        $market = (new MarketRegistry($this->dbx))->register('retention ' . $this->runKey, 'city', [
            'city' => 'Testville', 'state' => 'TX',
        ]);
        $this->marketIds[] = (int) $market['id'];
        $this->dbx->table('markets')->where('id', $market['id'])->update(['status' => 'approved']);
        $tpl = $this->dbx->table('templates')->where('slug', 'market-neutral')->get()->getRowArray();
        $result = (new MarketAssetPublisher($this->dbx))->createForMarket(
            (int) $market['id'], (int) $tpl['id'], $this->staffUserId
        );
        $asset = $result['asset'];
        $this->assertNotNull($asset, 'asset fixture: ' . ($result['error'] ?? '?'));
        $this->assetIds[] = (int) $asset['id'];

        // Claims bind at publish; insert the claim row the publish path uses.
        $label = substr('dom-' . strtolower($this->runKey), 0, 63);
        $this->dbx->table('host_claims')->insert([
            'host_label'      => $label,
            'claim_type'      => 'market_asset',
            'user_id'         => null,
            'market_asset_id' => (int) $asset['id'],
            'created_at'      => gmdate('Y-m-d H:i:s'),
        ]);
        $claim = ['host_label' => $label];

        $svc = new DomainService($this->dbx);
        $this->assertTrue($svc->isRetainedHost($claim['host_label'] . '.kfdigitals.com'));
        $this->assertFalse($svc->isRetainedHost($this->host('free')));
        // A retained market host can never be listed for transfer.
        $this->assertSame('domain_retained',
            $svc->listForTransfer($claim['host_label'] . '.kfdigitals.com', $this->staffUserId)['error']);
    }

    public function testTransferRequiresTransferableListing(): void
    {
        $svc  = new DomainService($this->dbx);
        $host = $this->host('xfer');

        // Not listed → refused.
        $this->assertSame('not_transferable', $svc->requestDomain($host, 'transfer', $this->staffUserId)['error']);

        // Listed → accepted as transfer_pending; completion marks transferred.
        $list = $svc->listForTransfer($host, $this->staffUserId);
        $this->domainIds[] = $list['id'];
        $r = $svc->requestDomain($host, 'transfer', $this->staffUserId);
        $this->assertArrayHasKey('id', $r, 'transfer request: ' . json_encode($r));
        $task = $this->dbx->table('domain_fulfillment_tasks')->where('domain_id', $r['id'])->get()->getRowArray();
        $this->taskIds[] = (int) $task['id'];

        $done = $svc->completeTask((int) $task['id'], $this->staffUserId, ['registrar_ref' => 'epp-123']);
        $this->assertTrue($done['ok']);
        $this->assertSame('transferred', $svc->domainRow($r['id'])['status']);
        $this->assertSame('epp-123', $svc->domainRow($r['id'])['registrar_ref']);

        // KF-retained can never be listed for transfer.
        $this->assertSame('domain_retained', $svc->listForTransfer('assets.kfdigitals.com', $this->staffUserId)['error']);
    }

    public function testPaidRegistrationBundlesCompHosting(): void
    {
        $buyer = $this->makeUser('buyer');
        $host  = $this->host('bundle');
        $order = $this->issuePaidOrder('domain_registration', ['domain' => $host], 1500, $buyer);
        $this->assertSame('fulfilled', $order['status'], 'order: ' . json_encode($order));

        $d = (new DomainService($this->dbx))->domainByHost($host);
        $this->assertNotNull($d, 'domain registry row created');
        $this->domainIds[] = (int) $d['id'];
        $task = $this->dbx->table('domain_fulfillment_tasks')->where('domain_id', $d['id'])->get()->getRowArray();
        $this->assertSame('register', $task['kind']);
        $this->taskIds[] = (int) $task['id'];

        $ent = $this->dbx->table('hosting_entitlements')
            ->where('user_id', $buyer)->where('order_id', $order['id'])->get()->getRowArray();
        $this->assertNotNull($ent, 'comp hosting entitlement granted');
        $this->entitlementIds[] = (int) $ent['id'];
        $this->assertSame('domain_bundle_comp', $ent['package']);
        $this->assertNotNull($ent['comp_until']);
        $days = (strtotime($ent['comp_until']) - strtotime($ent['created_at'])) / 86400;
        $this->assertGreaterThan(85, $days, 'comp window ≈ 3 months');
    }

    public function testHostingPackageGrantsIndependentEntitlement(): void
    {
        $buyer = $this->makeUser('host');
        $order = $this->issuePaidOrder('hosting_package', ['package' => 'growth-hosting'], 2900, $buyer);
        $this->assertSame('fulfilled', $order['status']);

        $ent = $this->dbx->table('hosting_entitlements')->where('order_id', $order['id'])->get()->getRowArray();
        $this->assertNotNull($ent);
        $this->entitlementIds[] = (int) $ent['id'];
        $this->assertSame('growth-hosting', $ent['package']);
        $this->assertNull($ent['comp_until'], 'paid hosting is not a comp');
    }

    public function testAssistAndConnectKindsCreateTasks(): void
    {
        $svc = new DomainService($this->dbx);
        foreach (['assist', 'connect'] as $kind) {
            $host = $this->host($kind);
            $r = $svc->requestDomain($host, $kind, null, null, ['draft_code' => 'x']);
            $this->assertArrayHasKey('id', $r, $kind . ': ' . json_encode($r));
            $this->domainIds[] = $r['id'];
            $task = $this->dbx->table('domain_fulfillment_tasks')->where('domain_id', $r['id'])->get()->getRowArray();
            $this->assertSame($kind, $task['kind']);
            $this->taskIds[] = (int) $task['id'];
        }
    }

    public function testAddressKindMakesFreeTierDraftACustomDomain(): void
    {
        $draft = ['hosting_tier' => 'free', 'web_address' => 'myshop.test.com', 'address_kind' => 'domain'];
        $this->assertTrue(\App\Models\DraftModel::isCustomDomain($draft));
        // Unmarked draft keeps legacy tier heuristics (grandfathered).
        $old = ['hosting_tier' => 'free', 'web_address' => 'myshop.test.com', 'address_kind' => null];
        $this->assertFalse(\App\Models\DraftModel::isCustomDomain($old));
    }

    // ---------------------------------------------------------- helpers --

    /** Issue + pay an offer end-to-end through the webhook pipeline. */
    private function issuePaidOrder(string $purpose, array $facts, int $cents, int $buyerId): array
    {
        $issued = (new GrowthCatalog($this->dbx))->issueOffer([
            'purpose'          => $purpose,
            'buyer_user_id'    => $buyerId,
            'amount_cents'     => $cents,
            'legal_version_id' => $this->legalVersionId,
            'approved_by'      => $this->staffUserId,
        ], ['label' => $purpose, 'buyer_email' => 'b@fixture.local'] + $facts);
        $offer = $this->dbx->table('growth_offers')->where('id', $issued['offer_id'])->get()->getRowArray();
        $this->offerIds[] = (int) $offer['id'];

        $this->dbx->table('user_legal_acceptances')->insert([
            'user_id'      => $buyerId,
            'version_id'   => $this->legalVersionId,
            'touchpoint'   => 'growth_offer_accept',
            'method'       => 'checkbox',
            'consent_text' => 'test acceptance',
            'accepted_at'  => date('Y-m-d H:i:s'),
        ]);
        $this->acceptanceIds[] = (int) $this->dbx->insertID();

        $orders = new GrowthOrderService($this->dbx);
        $order  = $orders->createOrder($offer, $this->acceptanceIds[count($this->acceptanceIds) - 1], $buyerId);
        $this->orderIds[] = (int) $order['id'];

        $sessionId = 'cs_dom_' . $this->runKey . '_' . $order['id'];
        $this->dbx->table('growth_orders')->where('id', $order['id'])
            ->update(['stripe_checkout_session_id' => $sessionId]);
        $order['stripe_checkout_session_id'] = $sessionId;

        $event = json_decode(json_encode([
            'id'   => 'evt_dom_' . bin2hex(random_bytes(4)),
            'type' => 'checkout.session.completed',
            'data' => ['object' => [
                'id'             => $sessionId,
                'payment_status' => 'paid',
                'amount_total'   => (int) $order['expected_amount_cents'],
                'currency'       => 'usd',
                'payment_intent' => 'pi_dom_' . bin2hex(random_bytes(3)),
                'customer'       => 'cus_test',
            ]],
        ]));

        $r = $orders->process($event);
        $this->assertSame('done', $r, 'webhook processing');
        return $this->dbx->table('growth_orders')->where('id', $order['id'])->get()->getRowArray();
    }
    public function testHostingCancellationPreservesOwnershipRights(): void
    {
        // T2.6/A2.1: hosting cancel touches ONLY the entitlement.
        $buyer = $this->makeUser('cancel');
        $order = $this->issuePaidOrder('hosting_package', ['package' => 'pro-host'], 4900, $buyer);
        $this->assertSame('fulfilled', $order['status']);
        $ent = $this->dbx->table('hosting_entitlements')->where('order_id', $order['id'])->get()->getRowArray();
        $this->entitlementIds[] = (int) $ent['id'];

        $svc = new \App\Services\Growth\DomainService($this->dbx);
        // Wrong owner can't cancel.
        $this->assertSame('not_found',
            $svc->cancelHosting($this->makeUser('wrong'), (int) $ent['id'])['error']);

        $r = $svc->cancelHosting($buyer, (int) $ent['id']);
        $this->assertTrue($r['ok']);
        $this->assertSame('cancelled',
            $this->dbx->table('hosting_entitlements')->where('id', $ent['id'])->get()->getRowArray()['status']);
        $this->assertSame([], $svc->activeHosting($buyer));

        // Idempotent-safe: second cancel is a clean no-op, not an error chain.
        $this->assertSame('not_active', $svc->cancelHosting($buyer, (int) $ent['id'])['error']);
        // The order that granted it stays fulfilled — purchase rights are permanent.
        $this->assertSame('fulfilled',
            $this->dbx->table('growth_orders')->where('id', $order['id'])->get()->getRowArray()['status']);
    }
}
