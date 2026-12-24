<?php

namespace Tests\Unit;

use App\Services\TemplateRenderer;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Renderer SEO output — titles, meta descriptions, canonical/OG/Twitter
 * tags, GSC/GA4 wiring, LocalBusiness JSON-LD, prices, alt text and the
 * one-H1-per-page contract.
 *
 * Content fixtures are deliberately minimal hand-written arrays: the
 * head output must reflect ONLY what the customer actually supplied.
 */
class SeoRendererTest extends CIUnitTestCase
{
    private TemplateRenderer $r;

    protected function setUp(): void
    {
        parent::setUp();
        $this->r = new TemplateRenderer();
    }

    private function content(array $merge = []): array
    {
        return array_merge([
            'brand' => [
                'name' => 'Joes Plumbing',
                'city' => 'Austin, TX',
            ],
            'hero' => ['headline' => 'Austin drain repair, done right'],
            'services' => ['items' => [
                ['title' => 'Drain Repair', 'text' => 'We clear drains.', 'price' => 'from $150'],
                ['title' => 'Water Heaters', 'text' => 'Install and repair.'],
            ]],
        ], $merge);
    }

    /** Extract and decode the first JSON-LD block, or null. */
    private function jsonLd(string $html): ?array
    {
        if (! preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m)) {
            return null;
        }
        return json_decode($m[1], true) ?: null;
    }

    // ---------------------------------------------------------- titles --

    public function testHomeTitleAutoFromFirstServiceAndCity(): void
    {
        $html = $this->r->render('comfort-pro-full', $this->content(), 'live');
        $this->assertStringContainsString('<title>Drain Repair in Austin, TX — Joes Plumbing</title>', $html);
    }

    public function testTitleEscapesSpecialChars(): void
    {
        $c = $this->content();
        $c['brand']['name'] = "Joe's Plumbing";
        $html = $this->r->render('comfort-pro-full', $c, 'live');
        $this->assertStringContainsString('Joe&#039;s Plumbing</title>', $html, 'apostrophes must be entity-escaped');
        $this->assertStringNotContainsString("<title>Drain Repair in Austin, TX — Joe's", $html, 'raw apostrophe must not reach markup');
    }

    public function testSiteTitleOverridesHomeAuto(): void
    {
        $c = $this->content(['seo' => ['title' => 'Custom homepage title']]);
        $html = $this->r->render('comfort-pro-full', $c, 'live');
        $this->assertStringContainsString('<title>Custom homepage title</title>', $html);
    }

    public function testPerPageTitleWinsOnInnerPage(): void
    {
        $c = $this->content(['seo' => ['pages' => ['services' => ['title' => 'Our services, honestly priced']]]]);
        $html = $this->r->render('comfort-pro-full', $c, 'live', 'services');
        $this->assertStringContainsString('<title>Our services, honestly priced</title>', $html);
    }

    public function testInnerPageTitleFallsBackToPageTitleAndBiz(): void
    {
        $html = $this->r->render('comfort-pro-full', $this->content(), 'live', 'services');
        $this->assertStringContainsString('— Joes Plumbing</title>', $html);
    }

    public function testServiceDetailTitleUsesServiceAndCity(): void
    {
        $html = $this->r->render('comfort-pro-full', $this->content(), 'live', 'services/drain-repair');
        $this->assertStringContainsString('<title>Drain Repair in Austin, TX — Joes Plumbing</title>', $html);
    }

    // --------------------------------------------------- descriptions --

    public function testDescriptionFallsBackToTagline(): void
    {
        $c = $this->content();
        $c['brand']['tagline'] = 'Honest plumbing since 1998';
        $html = $this->r->render('comfort-pro-full', $c, 'live');
        $this->assertStringContainsString('<meta name="description" content="Honest plumbing since 1998">', $html);
    }

    public function testSiteDescriptionBeatsTaglineOnAllPages(): void
    {
        $c = $this->content(['seo' => ['description' => 'The site-wide description.']]);
        $c['brand']['tagline'] = 'A tagline';
        foreach (['', 'services'] as $pg) {
            $html = $this->r->render('comfort-pro-full', $c, 'live', $pg);
            $this->assertStringContainsString('<meta name="description" content="The site-wide description.">', $html, "page '{$pg}' should use the site-wide description");
        }
    }

    public function testPerPageDescriptionBeatsSiteWide(): void
    {
        $c = $this->content(['seo' => [
            'description' => 'Site-wide.',
            'pages'       => ['services' => ['description' => 'Services-specific description.']],
        ]]);
        $html = $this->r->render('comfort-pro-full', $c, 'live', 'services');
        $this->assertStringContainsString('<meta name="description" content="Services-specific description.">', $html);
    }

    // ------------------------------------------- canonical / OG / social --

    public function testCanonicalEmittedLiveOnly(): void
    {
        $opts = ['canonical_url' => 'https://joes.example.com/', 'site_origin' => 'https://joes.example.com'];
        $live = $this->r->render('comfort-pro-full', $this->content(), 'live', '', $opts);
        $this->assertStringContainsString('<link rel="canonical" href="https://joes.example.com/">', $live);

        $preview = $this->r->render('comfort-pro-full', $this->content(), 'preview', '', $opts);
        $this->assertStringNotContainsString('rel="canonical"', $preview);
    }

    public function testNoCanonicalWithoutOpt(): void
    {
        $html = $this->r->render('comfort-pro-full', $this->content(), 'live');
        $this->assertStringNotContainsString('rel="canonical"', $html);
    }

    public function testOgAndTwitterTagsOnLive(): void
    {
        $c = $this->content();
        $c['hero']['image'] = '/uploads/hero.jpg';
        $opts = ['canonical_url' => 'https://joes.example.com/', 'site_origin' => 'https://joes.example.com'];
        $html = $this->r->render('comfort-pro-full', $c, 'live', '', $opts);
        $this->assertStringContainsString('<meta property="og:type" content="website">', $html);
        $this->assertStringContainsString('<meta property="og:url" content="https://joes.example.com/">', $html);
        // Relative hero image becomes absolute via the site origin.
        $this->assertStringContainsString('<meta property="og:image" content="https://joes.example.com/uploads/hero.jpg">', $html);
        $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $html);
    }

    public function testNoOgTagsInPreview(): void
    {
        $opts = ['canonical_url' => 'https://joes.example.com/', 'site_origin' => 'https://joes.example.com'];
        $html = $this->r->render('comfort-pro-full', $this->content(), 'preview', '', $opts);
        $this->assertStringNotContainsString('og:type', $html);
        $this->assertStringNotContainsString('twitter:card', $html);
    }

    // ------------------------------------------------------ GSC / GA4 --

    public function testGscVerificationMetaEmitted(): void
    {
        $c = $this->content(['seo' => ['gsc_verification' => 'abc123token']]);
        $html = $this->r->render('comfort-pro-full', $c, 'live');
        $this->assertStringContainsString('<meta name="google-site-verification" content="abc123token">', $html);
    }

    public function testGa4LiveOnly(): void
    {
        $c = $this->content(['seo' => ['ga4_id' => 'G-ABC12345']]);
        $live = $this->r->render('comfort-pro-full', $c, 'live');
        $this->assertStringContainsString('googletagmanager.com/gtag/js?id=G-ABC12345', $live);
        $this->assertStringContainsString("gtag('config','G-ABC12345')", $live);

        $preview = $this->r->render('comfort-pro-full', $c, 'preview');
        $this->assertStringNotContainsString('googletagmanager', $preview);
    }

    // --------------------------------------------------------- JSON-LD --

    public function testJsonLdBuildsFromRealBrandFacts(): void
    {
        $c = $this->content();
        $c['brand'] = array_merge($c['brand'], [
            'phone'         => '512-555-0100',
            'address'       => '100 Main St',
            'region'        => 'TX',
            'postal_code'   => '78701',
            'service_area'  => 'Austin, Round Rock, Cedar Park',
            'hours'         => 'Mon-Fri 8am-6pm',
            'facebook'      => 'https://facebook.com/joesplumbing',
            'google_profile'=> 'https://google.com/maps/joes',
        ]);
        $ld = $this->jsonLd($this->r->render('comfort-pro-full', $c, 'live', '', ['site_origin' => 'https://joes.example.com']));
        $this->assertNotNull($ld, 'expected JSON-LD output');
        $this->assertSame('https://schema.org', $ld['@context']);
        $this->assertSame('Joes Plumbing', $ld['name']);
        $this->assertSame('512-555-0100', $ld['telephone']);
        $this->assertSame('100 Main St', $ld['address']['streetAddress']);
        $this->assertSame('Austin, TX', $ld['address']['addressLocality']);
        $this->assertSame('78701', $ld['address']['postalCode']);
        $this->assertSame(['Austin', 'Round Rock', 'Cedar Park'], $ld['areaServed']);
        $this->assertContains('https://facebook.com/joesplumbing', $ld['sameAs']);
        $this->assertSame(['Mo-Fr 08:00-18:00'], (array) $ld['openingHours']);
        // Geo is NEVER invented — no coordinates without a real lat/lng.
        $this->assertArrayNotHasKey('geo', $ld);
        // Priced service becomes an offer; price text without digits does not.
        $this->assertNotEmpty($ld['makesOffer'] ?? null, 'expected makesOffer entries');
    }

    public function testJsonLdAbsentWithoutAnyBrandFacts(): void
    {
        $ld = $this->jsonLd($this->r->render('comfort-pro-full', [], 'live'));
        $this->assertNull($ld, 'empty content must not emit fictional structured data');
    }

    public function testJsonLdOmitsUnparseableHours(): void
    {
        $c = $this->content();
        $c['brand']['hours'] = 'call us anytime, we are around';
        $ld = $this->jsonLd($this->r->render('comfort-pro-full', $c, 'live'));
        $this->assertNotNull($ld);
        $this->assertArrayNotHasKey('openingHours', $ld, 'garbage hours must be omitted, not mangled');
    }

    // ----------------------------------------------- prices / alt text --

    public function testServicePriceRendersOnCards(): void
    {
        $html = $this->r->render('comfort-pro-full', $this->content(), 'live', 'services');
        $this->assertStringContainsString('from $150', $html);
    }

    public function testHeroImageUsesCustomAltText(): void
    {
        $c = $this->content();
        $c['hero']['image']     = '/uploads/h.jpg';
        $c['hero']['image_alt'] = 'Van parked outside a cedar house';
        $html = $this->r->render('comfort-pro-full', $c, 'live');
        $has = str_contains($html, 'alt="Van parked outside a cedar house"')
            || str_contains($html, 'aria-label="Van parked outside a cedar house"');
        $this->assertTrue($has, 'custom hero alt text should reach the rendered page');
    }

    // ------------------------------------------------------------ H1 ----

    public function testExactlyOneH1PerPage(): void
    {
        $c = $this->content();
        foreach (['', 'services', 'services/drain-repair', 'about', 'contact'] as $pg) {
            $html  = $this->r->render('comfort-pro-full', $c, 'live', $pg);
            $count = substr_count($html, '<h1');
            $this->assertSame(1, $count, "page '{$pg}' should have exactly one H1, found {$count}");
        }
    }

    public function testServiceDetailBannerH1UsesServiceName(): void
    {
        $html = $this->r->render('comfort-pro-full', $this->content(), 'live', 'services/drain-repair');
        $this->assertStringContainsString('<h1>Drain Repair</h1>', $html);
    }

    public function testPerPageH1OverrideWins(): void
    {
        $c = $this->content(['seo' => ['pages' => ['services' => ['h1' => 'Everything we fix']]]]);
        $html = $this->r->render('comfort-pro-full', $c, 'live', 'services');
        $this->assertStringContainsString('<h1>Everything we fix</h1>', $html);
    }
}
