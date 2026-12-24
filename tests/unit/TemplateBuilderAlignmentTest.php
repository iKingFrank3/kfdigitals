<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use Config\TemplateCapabilities;

/**
 * Builder ↔ template alignment: renders every declared template file through
 * the same normalize → merge → include pipeline the funnel preview uses and
 * asserts the builder's content lands where the template displays it.
 *
 * Fixture values are unique markers so we can verify placement:
 *  - tagline    → hero.subheadline (the line under the headline)
 *  - hero_kicker→ hero.tagline (only templates with a kicker render it)
 *  - testimonial→ only templates with a testimonials section render it
 *  - why label  → only hvac renders why_choose_us
 *
 * Empty testimonials: builder preview shows demo items prefixed "Example:",
 * live renders show none and hide the section.
 */
class TemplateBuilderAlignmentTest extends CIUnitTestCase
{
    private const TPL_DIR = ROOTPATH . 'app/Legacy/sales/templates/';

    private const TAGLINE   = 'THE FIXTURE TAGLINE';
    private const KICKER    = 'THE FIXTURE KICKER';
    private const REVIEW    = 'Fixture review text';
    private const REVIEWER  = 'Fixture Reviewer';
    private const WHY       = 'FIXTURE WHY ITEM';

    private bool $preview = true;

    public static function templateProvider(): array
    {
        $cases = [];
        foreach (TemplateCapabilities::all() as $key => $caps) {
            [$dir, $type] = explode('/', $key);
            $cases[$key] = [$dir, $type, $caps];
        }
        return $cases;
    }

    private function fixtureContent(): array
    {
        return [
            'branding' => [
                'business_name' => 'Fixture Co',
                'tagline'       => self::TAGLINE,
            ],
            'meta' => ['business_name' => 'Fixture Co'],
            'hero' => [
                'headline'    => 'Fixture Headline',
                'subheadline' => self::TAGLINE,
                'tagline'     => self::KICKER,
            ],
            'services' => ['items' => [
                ['title' => 'Fixture Service', 'description' => 'Fixture svc desc', 'icon' => 'fas fa-check-circle', 'features' => []],
            ]],
            'testimonials' => ['items' => [
                ['name' => self::REVIEWER, 'text' => self::REVIEW, 'rating' => 5],
            ]],
            'why_choose_us' => ['items' => [
                ['icon' => 'fas fa-star', 'number' => '', 'label' => self::WHY],
            ]],
            'contact' => ['email' => 'a@b.c', 'phone' => '555-0100'],
        ];
    }

    private function baseContent(): array
    {
        $c = $this->fixtureContent();
        unset($c['testimonials'], $c['why_choose_us']);
        return $c;
    }

    /** Mirrors FunnelController::renderTemplate minus HTTP/addon handling. */
    private function renderTemplate(string $dir, string $type, array $draftContent): string
    {
        require_once self::TPL_DIR . '../assets/php/normalize_content.php';
        $file = self::TPL_DIR . "{$dir}/{$type}.php";
        $this->assertFileExists($file, "{$dir}/{$type} missing on disk");

        $page = normalize_template_content($draftContent);
        if ($draftContent !== []) {
            $page = cleanup_merged_content($page);
        }
        $page['user']        = ['id' => 0, 'username' => '', 'first_name' => '', 'last_name' => ''];
        $page['is_prospect'] = false;
        if ($this->preview) {
            $page['_preview'] = true;
        }

        // Same legacy-draft kicker upgrade as renderTemplate().
        $heroTag  = $page['hero']['tagline'] ?? null;
        $brandTag = $page['branding']['tagline'] ?? '';
        if (is_string($heroTag) && $heroTag !== '' && $heroTag === $brandTag
            && empty($page['hero']['subheadline'] ?? '')) {
            $page['hero']['subheadline'] = $heroTag;
            $page['hero']['tagline'] = '';
        }

        $content = $page;
        $chatbot_active   = false;
        $ecommerce_active = false;
        $blog_active      = false;
        $booking_active   = false;
        $booking_settings = [];

        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            $this->fail("{$dir}/{$type} render threw: " . $e->getMessage());
        }
        return ob_get_clean();
    }

    /** Markers that only exist where a testimonials section actually renders
     *  (double-quoted HTML attributes — single-quoted JS strings won't match). */
    private function testimonialSectionPresent(string $html): bool
    {
        return (bool) preg_match(
            '/id="(smp-testi|testimonials|testimonial-(track|dots|carousel|display))"'
            . '|class="[^"]*(t-card-ec|smp-testi-item|testimonial-slide)/i',
            $html
        );
    }

    /** First 'subheadline' string in the file's $defaults, if any. */
    private function defaultSubheadline(string $dir, string $type): ?string
    {
        $src = file_get_contents(self::TPL_DIR . "{$dir}/{$type}.php");
        return preg_match("/'subheadline'\s*=>\s*'((?:[^'\\\\]|\\\\.)+)'/", $src, $m)
            ? stripslashes($m[1]) : null;
    }

    /** First testimonial 'name' inside the file's testimonials defaults. */
    private function defaultTestimonialName(string $dir, string $type): ?string
    {
        $src = file_get_contents(self::TPL_DIR . "{$dir}/{$type}.php");
        if (!preg_match("/'testimonials'\s*=>\s*\[(.*?)\n\s*\],\n/s", $src, $block)) {
            return null;
        }
        return preg_match("/'name'\s*=>\s*'([^']+)'/", $block[1], $m) ? $m[1] : null;
    }

    /**
     * @dataProvider templateProvider
     */
    public function testBuilderContentLands(string $dir, string $type, array $caps): void
    {
        $this->preview = true;
        $html = $this->renderTemplate($dir, $type, $this->fixtureContent());

        // Tagline → the subheadline line, in every template.
        $this->assertStringContainsString(self::TAGLINE, $html,
            "{$dir}/{$type}: tagline must render as the hero subheadline");

        // The template's own default subheadline is fully replaced.
        $defaultSub = $this->defaultSubheadline($dir, $type);
        if ($defaultSub !== null && $defaultSub !== '') {
            $this->assertStringNotContainsString($defaultSub, $html,
                "{$dir}/{$type}: default subheadline still rendered");
        }

        // Kicker renders only on templates that have one.
        if ($caps['kicker']) {
            $this->assertStringContainsString(self::KICKER, $html,
                "{$dir}/{$type}: kicker field value not rendered");
        } else {
            $this->assertStringNotContainsString(self::KICKER, $html,
                "{$dir}/{$type}: hero.tagline leaked into a kickerless template");
        }

        // Testimonials render only where the section exists.
        if ($caps['testimonials']) {
            $this->assertTrue($this->testimonialSectionPresent($html),
                "{$dir}/{$type}: testimonials section missing");
            $this->assertStringContainsString(self::REVIEW, $html,
                "{$dir}/{$type}: user testimonial not rendered");
            $this->assertStringNotContainsString('Example:', $html,
                "{$dir}/{$type}: demo testimonials shown alongside real ones");
        } else {
            $this->assertFalse($this->testimonialSectionPresent($html),
                "{$dir}/{$type}: testimonials section rendered but caps say none");
        }

        // why_choose_us renders only for hvac.
        if ($caps['why_choose_us']) {
            $this->assertStringContainsString(self::WHY, $html,
                "{$dir}/{$type}: why_choose_us value not rendered");
        } else {
            $this->assertStringNotContainsString(self::WHY, $html,
                "{$dir}/{$type}: why_choose_us leaked into the template");
        }
    }

    /**
     * @dataProvider templateProvider
     */
    public function testEmptyTestimonialsBehaviour(string $dir, string $type, array $caps): void
    {
        // Builder preview — demo items allowed but must be labelled.
        $this->preview = true;
        $html = $this->renderTemplate($dir, $type, $this->baseContent());
        if ($caps['testimonials']) {
            $this->assertStringContainsString('Example:', $html,
                "{$dir}/{$type}: preview should label demo testimonials");
        } else {
            $this->assertFalse($this->testimonialSectionPresent($html),
                "{$dir}/{$type}: testimonials section rendered but caps say none");
        }

        // Live render — no demo reviews, section hidden.
        $this->preview = false;
        $html = $this->renderTemplate($dir, $type, $this->baseContent());
        $this->assertStringNotContainsString('Example:', $html,
            "{$dir}/{$type}: live render shows example-labelled testimonials");
        $this->assertFalse($this->testimonialSectionPresent($html),
            "{$dir}/{$type}: testimonials section visible on live with no reviews");
        $demoName = $this->defaultTestimonialName($dir, $type);
        if ($demoName !== null) {
            $this->assertStringNotContainsString($demoName, $html,
                "{$dir}/{$type}: demo reviewer '{$demoName}' published on a live render");
        }
    }

    /** Drift guard: every template file on disk is declared, and vice versa. */
    public function testCapabilityMapCoversEveryTemplateFile(): void
    {
        $onDisk = [];
        foreach (glob(self::TPL_DIR . '*/*.php') as $f) {
            $dir  = basename(dirname($f));
            $type = basename($f, '.php');
            $onDisk[] = "{$dir}/{$type}";
        }
        sort($onDisk);
        $declared = array_keys(TemplateCapabilities::all());
        sort($declared);
        $this->assertSame($onDisk, $declared,
            'TemplateCapabilities must declare every {dir}/{type}.php file');
    }

    /** Legacy drafts stored the tagline in hero.tagline; it must surface as the
     *  subheadline line (via the render-time upgrade) in every template. */
    public function testLegacyTaglineSurfacesAsSubheadline(): void
    {
        $this->preview = true;
        foreach (TemplateCapabilities::all() as $key => $caps) {
            [$dir, $type] = explode('/', $key);
            $c = $this->baseContent();
            unset($c['hero']['subheadline']);           // legacy draft had no subheadline
            $c['hero']['tagline'] = self::TAGLINE;      // tagline saved as the kicker
            $html = $this->renderTemplate($dir, $type, $c);
            $this->assertStringContainsString(self::TAGLINE, $html,
                "{$dir}/{$type}: legacy tagline must surface as the subheadline");
        }
    }
}
