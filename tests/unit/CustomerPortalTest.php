<?php

namespace Tests\Unit;

use App\Services\FieldRenderer;
use App\Templates\Manifest;
use App\Templates\Schema;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Customer portal (M2/M3): shared field renderer + layout override
 * sanitizer that powers the account site editor's structure controls.
 */
final class CustomerPortalTest extends CIUnitTestCase
{
    private function manifest(): array
    {
        return Manifest::load('counsel-full');
    }

    // ------------------------------------------------------------ schema --

    /** slug => page for the manifest's first page. */
    private function firstPage(array $manifest): array
    {
        $slug = array_key_first($manifest['pages']);
        return ['slug' => $slug] + $manifest['pages'][$slug];
    }

    public function testSanitizeLayoutAcceptsValidOverrides(): void
    {
        $manifest = $this->manifest();
        $page     = $this->firstPage($manifest);
        $keys     = array_map(static fn ($e) => is_array($e) ? $e['section'] : $e, $page['sections']);

        $layout = ['pages' => [$page['slug'] => [
            'hidden' => [$keys[0]],
            'order'  => array_reverse($keys),
        ]]];

        $out = Schema::sanitizeLayout($layout, $manifest);
        $this->assertSame(array_reverse($keys), $out['pages'][$page['slug']]['order']);
        $this->assertSame([$keys[0]], $out['pages'][$page['slug']]['hidden']);
    }

    public function testSanitizeLayoutDropsUnknownPagesAndSections(): void
    {
        $manifest = $this->manifest();
        $page     = $this->firstPage($manifest);

        $layout = ['pages' => [
            'bogus-page'    => ['hidden' => ['hero']],
            $page['slug']   => ['hidden' => ['not-a-section']],
        ]];

        $this->assertSame([], Schema::sanitizeLayout($layout, $manifest));
    }

    public function testSanitizeLayoutRejectsPartialOrder(): void
    {
        $manifest = $this->manifest();
        $page     = $this->firstPage($manifest);
        $keys     = array_map(static fn ($e) => is_array($e) ? $e['section'] : $e, $page['sections']);

        $layout = ['pages' => [$page['slug'] => ['order' => array_slice($keys, 0, 2)]]];

        // An incomplete order isn't a permutation → override dropped.
        $this->assertSame([], Schema::sanitizeLayout($layout, $manifest));
    }

    public function testSanitizeLayoutRejectsHidingEverySection(): void
    {
        $manifest = $this->manifest();
        $page     = $this->firstPage($manifest);
        $keys     = array_map(static fn ($e) => is_array($e) ? $e['section'] : $e, $page['sections']);

        $layout = ['pages' => [$page['slug'] => ['hidden' => $keys]]];

        $this->assertSame([], Schema::sanitizeLayout($layout, $manifest));
    }

    // ------------------------------------------------------ field renderer --

    public function testFieldRendererTextAndTextarea(): void
    {
        $html = FieldRenderer::render('brand.name', ['type' => 'text', 'label' => 'Name'], 'KF');
        $this->assertStringContainsString('data-path="brand.name"', $html);
        $this->assertStringContainsString('value="KF"', $html);

        $html = FieldRenderer::render('hero.copy', ['type' => 'textarea', 'label' => 'Copy'], 'Hi <b>');
        $this->assertStringContainsString('<textarea', $html);
        $this->assertStringContainsString('Hi &lt;b&gt;', $html);
    }

    public function testFieldRendererSelectAndNonControls(): void
    {
        $html = FieldRenderer::render('hero.style', [
            'type'    => 'select',
            'label'   => 'Style',
            'options' => ['a' => 'A', 'b' => 'B'],
        ], 'b');
        $this->assertStringContainsString('<select', $html);
        $this->assertMatchesRegularExpression('/option value="b"[^>]*selected/', $html);

        $this->assertSame('', FieldRenderer::render('x', ['type' => 'palette']));
        $this->assertSame('', FieldRenderer::render('x', ['type' => 'hidden']));
    }

    public function testFieldRendererItemsRepeater(): void
    {
        $html = FieldRenderer::render('services.items', [
            'type'       => 'items',
            'label'      => 'Services',
            'item_label' => 'Service',
            'fields'     => ['title' => ['type' => 'text', 'label' => 'Title']],
        ], [['title' => 'One'], ['title' => 'Two']]);

        $this->assertStringContainsString('services.items.0.title', $html);
        $this->assertStringContainsString('services.items.1.title', $html);
        $this->assertStringContainsString('value="One"', $html);
        $this->assertStringContainsString('value="Two"', $html);
    }

    // ------------------------------------------------------------ renderer --

    public function testRendererAppliesLayoutOverrides(): void
    {
        $manifest = $this->manifest();
        $page     = $this->firstPage($manifest);
        $keys     = array_map(static fn ($e) => is_array($e) ? $e['section'] : $e, $page['sections']);
        $this->assertGreaterThan(2, count($keys));

        $content = [
            'layout' => ['pages' => [$page['slug'] => [
                'hidden' => [$keys[0]],
                'order'  => array_reverse($keys),
            ]]],
        ];

        $r        = new \App\Services\TemplateRenderer($manifest);
        $method   = new \ReflectionMethod($r, 'orderedSections');
        $method->setAccessible(true);
        $sections = $method->invoke($r, [
            'c'        => $content,
            'page'     => $page['slug'],
            'page_def' => $manifest['pages'][$page['slug']],
        ]);
        $outKeys  = array_map(static fn ($e) => is_array($e) ? ($e['section'] ?? '') : $e, $sections);

        $expected = array_values(array_diff(array_reverse($keys), [$keys[0]]));
        $this->assertSame($expected, $outKeys);
    }
}
