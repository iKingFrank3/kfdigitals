<?php

namespace Tests\Unit;

use App\Services\PricingService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * PricingService — pricing matrix, order building, public ranges.
 * Runs against the dev MySQL DB (SQLite can't hold our ENUM/FK schema).
 */
class PricingServiceTest extends CIUnitTestCase
{
    private PricingService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        // Use the real dev database — pricing tables are MySQL-specific
        // (ENUMs, FKs) and can't be recreated on the SQLite test group.
        $this->svc = new PricingService(\Config\Database::connect('default', false));
        $this->seedFixtures();
    }

    private function seedFixtures(): void
    {
        $db = \Config\Database::connect('default', false);
        // Minimal rows if the test DB is empty (new-model slugs).
        if (! $db->table('hosting_plans')->where('slug', 'pro')->countAllResults()
            && ! $db->table('hosting_plans')->where('slug', 'premium')->countAllResults()) {
            $now = date('Y-m-d H:i:s');
            $db->table('hosting_plans')->insertBatch([
                ['slug' => 'starter', 'name' => 'Starter', 'price_cents' => 0, 'address_type' => 'path', 'has_badge' => 1, 'sort_order' => 0, 'created_at' => $now],
                ['slug' => 'business', 'name' => 'Business', 'price_cents' => 1900, 'address_type' => 'subdomain', 'has_badge' => 0, 'sort_order' => 1, 'created_at' => $now],
                ['slug' => 'pro', 'name' => 'Pro', 'price_cents' => 4900, 'address_type' => 'domain', 'has_badge' => 0, 'sort_order' => 2, 'created_at' => $now],
            ]);
        }
        // Per-row idempotency: databases legitimately contain some but not all
        // of these slugs (production-mirrored reference data has web-setup-fee
        // but not the retired chatbot row), so an all-or-nothing guard keyed on
        // a single slug collides on the unique key. Insert only what is missing.
        // Retired add-ons are seeded inactive at $0 — nothing bills monthly.
        foreach ([
            ['name' => 'AI Chatbot', 'slug' => 'chatbot', 'price' => 0, 'billing_cycle' => 'one-time', 'is_active' => 0],
            ['name' => 'Booking', 'slug' => 'admin-booking', 'price' => 0, 'billing_cycle' => 'one-time', 'is_active' => 0],
            ['name' => 'Setup Fee', 'slug' => 'web-setup-fee', 'price' => 0, 'billing_cycle' => 'one-time', 'is_active' => 0],
        ] as $row) {
            if (! $db->table('addons')->where('slug', $row['slug'])->countAllResults()) {
                $db->table('addons')->insert($row);
            }
        }
    }

    public function testPlansResolveViaNewAndLegacySlugs(): void
    {
        // New slugs (post-migration) — at least a free + two paid tiers.
        $plans = $this->svc->plans();
        $this->assertNotEmpty($plans);
        $this->assertNotNull($this->svc->plan('starter') ?? $this->svc->plan('free'));
        $this->assertNotNull($this->svc->plan('pro') ?? $this->svc->plan('premium'));

        // Legacy aliases normalize through SiteFeatures::planSlug.
        $this->assertSame('starter', \App\Services\SiteFeatures::planSlug('free'));
        $this->assertSame('business', \App\Services\SiteFeatures::planSlug('pro'));
        $this->assertSame('pro', \App\Services\SiteFeatures::planSlug('premium'));
        $this->assertSame(0, $this->svc->planPrice('nonexistent'));
    }

    public function testYearlyCyclePicksYearlyPrice(): void
    {
        $plan = $this->svc->plan('pro') ?? $this->svc->plan('premium');
        if (! $plan || ! isset($plan['yearly_price_cents'])) {
            $this->markTestSkipped('Plan rows lack yearly_price_cents (pre-migration DB)');
        }
        $this->assertSame(
            (int) $plan['yearly_price_cents'],
            $this->svc->planPrice($plan['slug'], 'yearly')
        );
        $this->assertSame((int) $plan['price_cents'], $this->svc->planPrice($plan['slug'], 'monthly'));
    }

    public function testServicesAreTypePricedOneTime(): void
    {
        $landing = $this->svc->services('landing');
        $full    = $this->svc->services('full');
        $this->assertNotEmpty($landing);
        $this->assertNotEmpty($full);

        $content = $this->svc->service('dfy-content', 'full');
        $this->assertNotNull($content);
        $this->assertSame(24900, (int) $content['price_cents'], 'dfy-content on full-site = $249');
        $this->assertSame(14900, (int) $this->svc->service('dfy-content', 'landing')['price_cents']);
        $this->assertNull($this->svc->service('no-such-service'));
    }

    public function testBuildOrderSplitsOneTimeAndRecurring(): void
    {
        $db = \Config\Database::connect('default', false);
        $tpl = $db->table('templates')->where('is_active', 1)->get()->getRowArray();
        $this->assertNotNull($tpl, 'Need at least one template');

        // New-model call: plan + cycle + service slugs + template type.
        $tplType = (($tpl['template_type'] ?? '') === 'full-site') ? 'full' : 'landing';
        $order = $this->svc->buildOrder((int) $tpl['id'], 'business', 'monthly', ['dfy-content'], $tplType);

        $oneTimeSlugs = array_column($order['one_time'], 'slug');
        $this->assertContains('dfy-content', $oneTimeSlugs);
        $this->assertContains($tpl['slug'], $oneTimeSlugs, 'template line uses the template slug');
        $this->assertSame('month', $order['interval']);

        $this->assertGreaterThan(0, $order['one_time_cents']);
        $this->assertSame(
            $order['one_time_cents'] + $order['recurring_cents'],
            $order['due_today_cents']
        );

        // Legacy positional call: addons array in the $cycle slot (BC shim).
        $legacy = $this->svc->buildOrder((int) $tpl['id'], 'pro', []);
        $this->assertNotEmpty($legacy['recurring']);
    }

    public function testDfyDomainIsIncludedWithPro(): void
    {
        $db = \Config\Database::connect('default', false);
        $tpl = $db->table('templates')->where('is_active', 1)->get()->getRowArray();
        $this->assertNotNull($tpl, 'Need at least one template');
        $tplType = (($tpl['template_type'] ?? '') === 'full-site') ? 'full' : 'landing';
        if (! $this->svc->service('dfy-domain', $tplType)) {
            $this->markTestSkipped('dfy-domain service not seeded');
        }

        // Pro bundles domain setup — the service line must be $0 with a note.
        $pro = $this->svc->buildOrder((int) $tpl['id'], 'pro', 'monthly', ['dfy-domain'], $tplType);
        $dom = array_values(array_filter($pro['one_time'], fn ($i) => ($i['slug'] ?? '') === 'dfy-domain'))[0] ?? null;
        $this->assertNotNull($dom);
        $this->assertSame(0, (int) $dom['cents']);
        $this->assertSame('Included with Pro', $dom['note'] ?? '');

        // On any other plan it bills at catalog price.
        $biz = $this->svc->buildOrder((int) $tpl['id'], 'business', 'monthly', ['dfy-domain'], $tplType);
        $domB = array_values(array_filter($biz['one_time'], fn ($i) => ($i['slug'] ?? '') === 'dfy-domain'))[0] ?? null;
        $this->assertNotNull($domB);
        $this->assertGreaterThan(0, (int) $domB['cents']);
    }

    public function testYearlyOrderUsesYearInterval(): void
    {
        $db = \Config\Database::connect('default', false);
        $tpl = $db->table('templates')->where('is_active', 1)->get()->getRowArray();
        $order = $this->svc->buildOrder((int) $tpl['id'], 'pro', 'yearly', [], 'full');
        $this->assertSame('year', $order['interval']);
        $this->assertSame(59000, $order['recurring_cents']);
    }

    public function testPublicRangesAreOrdered(): void
    {
        $r = $this->svc->publicRanges();
        $this->assertLessThanOrEqual($r['template_max_cents'], $r['template_min_cents']);
        $this->assertLessThanOrEqual($r['hosting_max_cents'], $r['hosting_min_cents']);
    }

    public function testDollarsFormats(): void
    {
        $this->assertSame('Free', PricingService::dollars(0));
        $this->assertSame('Included', PricingService::dollars(0, 'included'));
        $this->assertSame('$149', PricingService::dollars(14900));
        $this->assertSame('$19.50', PricingService::dollars(1950));
        $this->assertSame('$0', PricingService::dollars(0, ''));
    }

    public function testPlanLabelFormats(): void
    {
        $free = $this->svc->plan('starter');
        if ($free) {
            $this->assertSame('Free', $this->svc->planLabel('starter'));
        }
        $paid = $this->svc->plan('pro') ?? $this->svc->plan('business');
        if ($paid) {
            $this->assertStringEndsWith('/mo', $this->svc->planLabel($paid['slug']));
            if ((int) ($paid['yearly_price_cents'] ?? 0) > 0) {
                $this->assertStringEndsWith('/yr', $this->svc->planLabel($paid['slug'], 'yearly'));
            }
        }
    }
}
