<?php

namespace Tests\Unit;

use App\Templates\BuilderSteps;
use App\Templates\Manifest;
use App\Templates\Schema;
use App\Services\SiteFeatures;
use App\Services\TemplateRenderer;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Template engine — manifests, presets, builder steps, renderer and
 * feature gating. The drift guard here is the contract that keeps
 * sections/manifests/partials in sync.
 */
class TemplateEngineTest extends CIUnitTestCase
{
    private const SECTIONS_DIR = APPPATH . 'Templates/Sections/';

    private const PILOT = [
        'comfort-pro', 'comfort-pro-full', 'climate-luxe', 'climate-luxe-full',
        'counsel', 'counsel-full',
        'torque', 'torque-full', 'mainstreet', 'mainstreet-full',
        'mercantile', 'mercantile-full', 'lexington', 'lexington-full',
        'opal', 'opal-full',
    ];

    /** Industry each slug's manifest must declare. */
    private const INDUSTRIES = [
        'comfort-pro' => 'hvac', 'comfort-pro-full' => 'hvac',
        'climate-luxe' => 'hvac', 'climate-luxe-full' => 'hvac',
        'counsel' => 'legal', 'counsel-full' => 'legal',
        'torque' => 'automotive', 'torque-full' => 'automotive',
        'mainstreet' => 'general', 'mainstreet-full' => 'general',
        'mercantile' => 'retail', 'mercantile-full' => 'retail',
        'lexington' => 'legal', 'lexington-full' => 'legal',
        'opal' => 'beauty', 'opal-full' => 'beauty',
    ];

    // -------------------------------------------------- manifests ---------

    public function testPilotManifestsLoadAndValidate(): void
    {
        foreach (self::PILOT as $slug) {
            $this->assertTrue(Manifest::exists($slug), "Missing manifest dir for {$slug}");
            $m = Manifest::load($slug); // throws on invalid via load()
            $this->assertSame([], Schema::validateManifest($m, $slug));
            $this->assertSame($slug, $m['slug']);
            $this->assertSame(self::INDUSTRIES[$slug], $m['industry']);
            $this->assertNotEmpty($m['palettes']);
        }
    }

    public function testManifestDiscoveryFindsPilot(): void
    {
        $slugs = Manifest::slugs();
        foreach (self::PILOT as $slug) {
            $this->assertContains($slug, $slugs);
        }
    }

    public function testLandingVsFullTypes(): void
    {
        $this->assertSame('landing', Manifest::load('comfort-pro')['type']);
        $this->assertSame('landing', Manifest::load('climate-luxe')['type']);
        $this->assertSame('full', Manifest::load('comfort-pro-full')['type']);
        $this->assertSame('full', Manifest::load('climate-luxe-full')['type']);
        $this->assertSame('landing', Manifest::load('counsel')['type']);
        $this->assertSame('full', Manifest::load('counsel-full')['type']);
        foreach (['torque', 'mainstreet', 'mercantile', 'lexington', 'opal'] as $line) {
            $this->assertSame('landing', Manifest::load($line)['type'], "{$line} should be landing");
            $this->assertSame('full', Manifest::load($line . '-full')['type'], "{$line}-full should be full");
        }
    }

    // ---------------------------------------------------- presets ---------

    public function testPresetsAreContentV2AndSanitizeClean(): void
    {
        foreach (self::PILOT as $slug) {
            $preset = Manifest::preset($slug);
            $this->assertNotEmpty($preset, "{$slug} has no preset");
            $this->assertNotEmpty($preset['brand']['name'] ?? '', "{$slug} preset lacks brand.name");
            [$clean, $errors] = Schema::sanitize($preset);
            $this->assertSame([], $errors, "{$slug} preset fails schema sanitize");
            $this->assertNotEmpty($clean);
        }
    }

    // ------------------------------------------------- drift guard --------

    /**
     * Every section key used by any manifest must map to a section
     * partial — this is the drift guard. If a manifest references
     * {section}/{variant} (or default) that doesn't exist, this fails
     * before a live site ever renders a blank.
     */
    public function testEveryManifestSectionHasAPartial(): void
    {
        foreach (Manifest::slugs() as $slug) {
            $m = Manifest::load($slug);
            foreach ($m['pages'] as $pageSlug => $page) {
                foreach (($page['sections'] ?? []) as $entry) {
                    $key     = is_array($entry) ? ($entry['section'] ?? '') : $entry;
                    $variant = is_array($entry) ? ($entry['variant'] ?? null) : ($m['sections'][$key]['variant'] ?? 'default');
                    $this->assertTrue(Schema::has($key), "{$slug}: unknown section '{$key}' on page {$pageSlug}");
                    $file = self::SECTIONS_DIR . "{$key}/{$variant}.php";
                    $alt  = self::SECTIONS_DIR . "{$key}/default.php";
                    $this->assertTrue(
                        is_file($file) || is_file($alt),
                        "{$slug}: missing partial {$key}/{$variant} for page {$pageSlug}"
                    );
                }
            }
        }
    }

    public function testSectionFieldsAreSchemaFields(): void
    {
        $checked = 0;
        foreach (Manifest::slugs() as $slug) {
            $m = Manifest::load($slug);
            foreach (($m['sections'] ?? []) as $key => $sec) {
                $this->assertTrue(Schema::has($key), "{$slug}: declared section '{$key}' not in schema");
                $checked++;
                foreach (($sec['fields'] ?? []) as $f) {
                    $this->assertArrayHasKey($f, Schema::fields($key), "{$slug}: section {$key} asks for non-schema field {$f}");
                }
            }
        }
        $this->assertGreaterThan(0, $checked, 'No manifest sections were checked');
    }

    // ------------------------------------------------- builder steps ------

    public function testBuilderStepsCoverManifestSections(): void
    {
        foreach (self::PILOT as $slug) {
            $steps = BuilderSteps::for(Manifest::load($slug));
            $kinds = array_column($steps, 'kind');
            $this->assertContains('basics', $kinds);
            $this->assertContains('look', $kinds);
            $this->assertContains('save', $kinds);
            $this->assertContains('launch', $kinds);
            $this->assertContains('contact', $kinds);

            // Full sites ask about faq; HVAC landings don't render it.
            $keys = array_column($steps, 'key');
            if (str_ends_with($slug, '-full')) {
                $this->assertContains('faq', $keys, "{$slug} should ask FAQ fields");
            }
            // Legal lines render team + faq everywhere — both must be steps.
            if (str_starts_with($slug, 'counsel') || str_starts_with($slug, 'lexington')) {
                $this->assertContains('team', $keys, "{$slug} should ask team fields");
                $this->assertContains('faq', $keys, "{$slug} should ask faq fields");
            }
            $this->assertContains('hero', $keys, "{$slug} should ask hero fields");
            $this->assertContains('services', $keys);
        }
    }

    // -------------------------------------------------- rendering ---------

    public function testPreviewRendersAllPilotTemplates(): void
    {
        $r = new TemplateRenderer();
        foreach (self::PILOT as $slug) {
            $html = $r->render($slug, Manifest::preset($slug), 'preview');
            $this->assertStringContainsString('<html', $html, "{$slug} preview not a doc");
            $this->assertStringContainsString('t-nav', $html, "{$slug} preview lacks nav");
            $this->assertStringContainsString('data-section="hero"', $html, "{$slug} preview lacks hero");
            $this->assertStringContainsString('site.css', $html, "{$slug} lacks stylesheet link");
        }
    }

    public function testPreviewShowsExampleReviewsLiveHidesThem(): void
    {
        $r = new TemplateRenderer();
        $preset = Manifest::preset('comfort-pro');
        unset($preset['reviews']); // no user reviews → demo shows Examples, live nothing

        $demo = $r->render('comfort-pro', $preset, 'preview', '', ['demo' => true]);
        $this->assertStringContainsString('Example', $demo, 'Demo frame should label example reviews');

        $draft = $r->render('comfort-pro', $preset, 'preview');
        $this->assertStringNotContainsString('Example', $draft, 'Draft preview must not show example reviews');

        $live = $r->render('comfort-pro', $preset, 'live');
        $this->assertStringNotContainsString('Example', $live, 'Live must not show example reviews');
    }

    public function testLiveHidesEmptySections(): void
    {
        $r = new TemplateRenderer();
        $preset = Manifest::preset('climate-luxe-full');
        $preset['faq'] = ['heading' => '', 'items' => []];
        $html = $r->render('climate-luxe-full', $preset, 'live', 'faq');
        $this->assertStringNotContainsString('data-section="faq"', $html, 'Empty FAQ should not render live');
    }

    public function testSinglePageLandingHidesNavLinks(): void
    {
        $r = new TemplateRenderer();
        $html = $r->render('comfort-pro', Manifest::preset('comfort-pro'), 'preview');
        $this->assertStringNotContainsString('t-nav-link--on', $html, 'Landing has one page — no nav links');
    }

    public function testUnknownPageReturnsNotFound(): void
    {
        $r = new TemplateRenderer();
        $html = $r->render('comfort-pro-full', Manifest::preset('comfort-pro-full'), 'preview', 'nope');
        $this->assertStringContainsString('Page not found', $html);
    }

    public function testNestedServicePageResolves(): void
    {
        $r = new TemplateRenderer();
        $preset = Manifest::preset('comfort-pro-full');
        $slug = 'services/' . \App\Templates\Section::slugify($preset['services']['items'][0]['title'] ?? 'x');
        $html = $r->render('comfort-pro-full', $preset, 'preview', $slug);
        $this->assertStringNotContainsString('Page not found', $html, "Service detail page '{$slug}' should resolve");
        $this->assertStringContainsString('data-section="services"', $html);
    }

    public function testRenderInnerIsBodyOnly(): void
    {
        $r = new TemplateRenderer();
        $inner = $r->renderInner('comfort-pro', Manifest::preset('comfort-pro'));
        $this->assertStringNotContainsString('<html', $inner);
        $this->assertStringContainsString('data-section="hero"', $inner);
    }

    // ------------------------------------------- feature gating -----------

    public function testFeatureModesGateBlogAndShop(): void
    {
        $features = new SiteFeatures(\Config\Database::connect('default', false));

        // comfort-pro-full declares blog 'included' → on regardless of opt-ins.
        $f = $features->for('starter', Manifest::load('comfort-pro-full'), []);
        $this->assertTrue($f['blog']);

        // optional needs plan qualification AND a buyer opt-in.
        $mOpt = ['features' => ['blog' => 'optional', 'shop' => 'unavailable']];
        $f = $features->for('pro', $mOpt, []);
        $this->assertFalse($f['blog'], 'optional + no opt-in → off');
        $f = $features->for('starter', $mOpt, ['blog']);
        $this->assertFalse($f['blog'], 'optional + non-qualifying plan → off');
        $f = $features->for('business', $mOpt, ['blog']);
        $this->assertTrue($f['blog'], 'optional + qualifying plan + opt-in → on');

        // unavailable → never, even on pro with opt-in.
        $f = $features->for('pro', $mOpt, ['shop']);
        $this->assertFalse($f['shop']);
    }

    public function testLegacyTierNormalizes(): void
    {
        $features = new SiteFeatures(\Config\Database::connect('default', false));
        $f = $features->for('premium', null);
        $this->assertSame('pro', $f['plan']);
        $f = $features->for('free', null);
        $this->assertSame('starter', $f['plan']);
        $this->assertTrue($f['badge'], 'Free/starter keeps the badge');
    }

    // --------------------------------------------------- palettes ---------

    public function testPaletteFallsBackToFirst(): void
    {
        $m = Manifest::load('comfort-pro');
        $first = reset($m['palettes']);
        $this->assertSame($first, Manifest::palette($m, 'does-not-exist'));
        $this->assertSame($first, Manifest::palette($m, null));
    }

    public function testNavPagesExcludeParameterizedPages(): void
    {
        $m = Manifest::load('comfort-pro-full');
        $navSlugs = array_column(Manifest::navPages($m), 'slug');
        $this->assertNotContains('services/{service}', $navSlugs);
        $this->assertContains('', $navSlugs, 'Home page should be in nav');
    }

    // ------------------------------------------- booking CTA + modal ------

    public function testBookingModalRendersOnEveryTheme(): void
    {
        $r = new TemplateRenderer();
        foreach (Manifest::slugs() as $slug) {
            $html = $r->render($slug, Manifest::preset($slug), 'preview');
            $this->assertStringContainsString('data-t-modal="book"', $html, "{$slug} lacks the booking modal");
            $this->assertStringContainsString('data-t-booking', $html, "{$slug} lacks the booking form");
        }
    }

    public function testBookingLabeledCtasEmitModalTrigger(): void
    {
        $r = new TemplateRenderer();
        // href values are entity-encoded by esc('attr') — decode once so
        // assertions read the URLs the browser sees.
        $html = html_entity_decode(
            $r->render('torque', Manifest::preset('torque'), 'preview'),
            ENT_QUOTES | ENT_HTML5, 'UTF-8'
        );
        // 'Book Service' CTAs must carry the trigger; \b keeps data-t-book
        // from matching the form's data-t-booking attribute.
        $this->assertMatchesRegularExpression('/data-t-book\b/', $html);

        // A tel: CTA never gets the trigger even when book CTAs exist nearby.
        $preset = Manifest::preset('torque');
        $preset['hero']['primary_cta'] = ['label' => 'Call us', 'url' => 'tel:5551234'];
        $html = html_entity_decode($r->render('torque', $preset, 'preview'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        preg_match('/<a[^>]*href="tel:5551234"[^>]*>/', $html, $a);
        $this->assertNotEmpty($a[0] ?? null, 'tel: CTA did not render');
        $this->assertDoesNotMatchRegularExpression('/data-t-book\b/', $a[0]);
    }

    // ------------------------------------------- preview link resolution --

    public function testPreviewResolvesPageLinksAndCrossPageAnchors(): void
    {
        $r = new TemplateRenderer();
        $dec = static fn (string $h): string => html_entity_decode($h, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // /{slug} naming a manifest page → the preview's ?page= form.
        $preset = Manifest::preset('mercantile-full');
        $preset['hero']['primary_cta'] = ['label' => 'Shop the collection', 'url' => '/shop'];
        $html = $dec($r->render('mercantile-full', $preset, 'preview'));
        $this->assertStringContainsString('href="?page=shop"', $html,
            'manifest-page link not rewritten for preview');

        // #anchor on another page → that page's URL + anchor.
        // #anchor already on this page → unchanged.
        $preset = Manifest::preset('comfort-pro-full');
        $preset['hero']['primary_cta']   = ['label' => 'Contact us', 'url' => '#contact'];
        $preset['hero']['secondary_cta'] = ['label' => 'Reviews', 'url' => '#reviews'];
        $html = $dec($r->render('comfort-pro-full', $preset, 'preview'));
        $this->assertStringContainsString('href="?page=contact#contact"', $html,
            'cross-page anchor not resolved to its page');
        $this->assertStringContainsString('href="#reviews"', $html,
            'same-page anchor was rewritten');
    }

    public function testLiveRenderKeepsManifestPageLinksRooted(): void
    {
        $r = new TemplateRenderer();
        $preset = Manifest::preset('mercantile-full');
        $preset['hero']['primary_cta'] = ['label' => 'Shop', 'url' => '/shop'];
        $html = $r->render('mercantile-full', $preset, 'live');
        $this->assertStringContainsString('href="/shop"', $html);
    }

    // ------------------------------------------- repeater blank row -------

    public function testItemsFieldEmitsReusableBlankRowTemplate(): void
    {
        $html = \App\Services\FieldRenderer::render(
            'services.items',
            \App\Templates\Schema::fields('services')['items'],
            []
        );
        // The builder clones this row when +Add fires after every row was
        // removed — without it addItem() has nothing to clone and throws.
        $this->assertStringContainsString('<template', $html);
        $this->assertStringContainsString('cb-item', $html);
        $this->assertStringContainsString('data-rm', $html);
    }
}
