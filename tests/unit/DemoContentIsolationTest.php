<?php

namespace Tests\Unit;

use App\Templates\Manifest;
use App\Templates\Schema;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * B2 — demo-content isolation.
 *
 * Sentinels are derived from each theme's own preset (never hand-written):
 * fictional values that the /templates demo frame actually emits must not
 * appear on a real draft render, and a legacy content doc holding merged
 * preset values must lose them to Schema::stripDemo. User-entered values
 * always survive.
 */
class DemoContentIsolationTest extends CIUnitTestCase
{
    public static function themeProvider(): array
    {
        $out = [];
        foreach (Manifest::slugs() as $slug) {
            $out[$slug] = [$slug];
        }
        return $out;
    }

    /**
     * Every scalar leaf in the preset (skipping '_' namespaces and URLs) —
     * the candidate fiction set. Not every leaf renders; callers filter
     * against the demo HTML.
     *
     * @return string[]
     */
    private function sentinels(array $preset): array
    {
        $found = [];
        $walk = static function (array $node) use (&$walk, &$found): void {
            foreach ($node as $k => $v) {
                if (str_starts_with((string) $k, '_')) {
                    continue;
                }
                if (is_array($v)) {
                    $walk($v);
                    continue;
                }
                if (is_scalar($v)) {
                    $s = trim((string) $v);
                    if (strlen($s) >= 6 && ! preg_match('#^https?://#', $s) && ! preg_match('#^\d+$#', $s)) {
                        $found[] = $s;
                    }
                }
            }
        };
        $walk($preset);
        return array_unique($found);
    }

    /**
     * Sentinels minus structural labels: manifest page titles/nav entries
     * render on every site of the theme (they're the template's own IA,
     * not fictional business data), so a preset string that collides with
     * one can't be treated as a leak.
     */
    private function contentSentinels(string $slug, array $preset): array
    {
        $structural = [];
        $manifest = Manifest::load($slug);
        foreach (Manifest::navPages($manifest) as $p) {
            $structural[] = trim((string) $p['title']);
        }
        foreach (($manifest['pages'] ?? []) as $pg) {
            $structural[] = trim((string) ($pg['title'] ?? ''));
            // Single-page sites anchor nav/footer to their sections —
            // "#contact" and the derived label are structural IA, not leaks.
            foreach (($pg['sections'] ?? []) as $entry) {
                $key = is_array($entry) ? (string) ($entry['section'] ?? '') : (string) $entry;
                if ($key === '' || in_array($key, \App\Services\TemplateRenderer::SECTION_NAV_SKIP, true)) {
                    continue;
                }
                $structural[] = '#' . $key;
                $structural[] = \App\Services\TemplateRenderer::SECTION_NAV_LABELS[$key]
                    ?? ucwords(str_replace(['_', '-'], ' ', $key));
            }
        }

        // Section partials carry hardcoded generic fallback copy
        // (e.g. "Request a free quote" as an empty form heading). A preset
        // value equal to theme-invariant fallback copy isn't a leak either.
        static $sectionCopy = null;
        if ($sectionCopy === null) {
            $sectionCopy = '';
            foreach (glob(APPPATH . 'Templates/Sections/*/*.php') as $f) {
                $sectionCopy .= (string) file_get_contents($f);
            }
        }

        $out = [];
        foreach ($this->sentinels($preset) as $s) {
            if (in_array($s, $structural, true)) {
                continue;
            }
            if (str_contains($sectionCopy, "'{$s}'") || str_contains($sectionCopy, "\"{$s}\"")) {
                continue;
            }
            $out[] = $s;
        }
        return $out;
    }

    private function renderDemo(string $slug): string
    {
        return (new \App\Services\TemplateRenderer())
            ->render($slug, Manifest::preset($slug), 'preview', '', ['demo' => true]);
    }

    private function renderDraft(string $slug, array $content): string
    {
        return (new \App\Services\TemplateRenderer())
            ->render($slug, $content, 'preview', '', ['demo' => false]);
    }

    /** @dataProvider themeProvider */
    public function testDemoRenderStillShowsPresetContent(string $slug): void
    {
        $preset = Manifest::preset($slug);
        if ($preset === []) {
            $this->markTestSkipped("{$slug} has no preset");
        }
        $html    = $this->renderDemo($slug);
        $emitted = array_filter($this->contentSentinels($slug, $preset), static fn ($s) => str_contains($html, $s));
        $this->assertNotEmpty($emitted, "{$slug}: demo render shows none of its preset content");
    }

    /** @dataProvider themeProvider */
    public function testDraftRenderShowsNoPresetSentinels(string $slug): void
    {
        $preset  = Manifest::preset($slug);
        $demo    = $this->renderDemo($slug);
        $emitted = array_filter($this->contentSentinels($slug, $preset), static fn ($s) => str_contains($demo, $s));

        $draft = ['brand' => ['name' => 'Really Dope Kicks']];
        $html  = $this->renderDraft($slug, $draft);

        $this->assertStringNotContainsString('Example:', $html, "{$slug}: 'Example:' labels on a real draft render");
        foreach ($emitted as $s) {
            $this->assertStringNotContainsString($s, $html, "{$slug}: '{$s}' leaked onto a real draft render");
        }
    }

    /** @dataProvider themeProvider */
    public function testStripDemoRemovesLegacyPresetValues(string $slug): void
    {
        $preset   = Manifest::preset($slug);
        $stripped = Schema::stripDemo($preset, $preset); // legacy row: content == preset

        $json = json_encode($stripped);
        foreach ($this->sentinels($preset) as $s) {
            $this->assertStringNotContainsString($s, $json, "{$slug}: '{$s}' survived stripDemo");
        }
        $this->assertArrayNotHasKey('_examples', $stripped);
        $this->assertArrayNotHasKey('_demo', $stripped);
    }

    /** @dataProvider themeProvider */
    public function testUserContentSurvivesStrip(string $slug): void
    {
        $preset = Manifest::preset($slug);
        $user = [
            'brand' => [
                'name'  => 'Really Dope Kicks',
                'phone' => '555-0100',
                'city'  => 'Memphis, TN',
            ],
            'about' => ['body' => 'We resell heat.'],
        ];
        $merged   = array_replace_recursive($preset, $user); // legacy draft shape
        $stripped = Schema::stripDemo($merged, $preset);

        $this->assertSame('Really Dope Kicks', $stripped['brand']['name'] ?? null);
        $this->assertSame('555-0100', $stripped['brand']['phone'] ?? null);
        $this->assertSame('Memphis, TN', $stripped['brand']['city'] ?? null);
        $this->assertSame('We resell heat.', $stripped['about']['body'] ?? null);
        $this->assertEmpty($stripped['brand']['email'] ?? null);
    }

    /** @dataProvider themeProvider */
    public function testPopulatedDraftShowsItsOwnValues(string $slug): void
    {
        $draft = [
            'brand' => ['name' => 'Really Dope Kicks', 'tagline' => 'Heat, authenticated'],
            'hero'  => ['headline' => 'Rare pairs, real receipts'],
        ];
        $html = $this->renderDraft($slug, $draft);
        $this->assertStringContainsString('Really Dope Kicks', $html, "{$slug}: brand name missing");
        $this->assertStringContainsString('Rare pairs, real receipts', $html, "{$slug}: hero headline missing");
    }

    public function testNonPresetKeysAlwaysSurvive(): void
    {
        $content = [
            'layout' => ['pages' => ['' => ['hidden' => ['stats']]]],
            'brand'  => ['name' => 'Acme'],
            'custom' => ['anything' => 'goes'],
        ];
        $out = Schema::stripDemo($content, ['brand' => ['name' => 'Different Co']]);
        $this->assertSame('Acme', $out['brand']['name']);
        $this->assertSame(['pages' => ['' => ['hidden' => ['stats']]]], $out['layout']);
        $this->assertSame('goes', $out['custom']['anything']);
    }
}
