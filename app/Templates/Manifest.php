<?php

namespace App\Templates;

/**
 * Manifest loader — each template is a directory under app/Templates/Themes/:
 *
 *   Themes/{slug}/
 *     shared.php     optional — data shared by paired lines (palettes, fonts, industry)
 *     manifest.php   returns the manifest array (see below)
 *     preset.php     returns the preset content v2 array copied into new drafts
 *
 * Manifest shape:
 *   name, industry, type ('landing'|'full'),
 *   palettes { name => {bg,ink,primary,on_primary,accent,surface,muted} },
 *   fonts { heading, body, import (google fonts css url) },
 *   sections { key => {variant, fields?} },
 *   pages { slug => {title, nav?, sections[]} } — '' is the home page,
 *   features { blog|shop => 'included'|'optional'|'unavailable' },
 *   style { nav, radius, hero_tone } — look-and-feel switches,
 *   builder — optional override for the guided-builder step list.
 */
class Manifest
{
    private const THEMES_DIR = APPPATH . 'Templates/Themes/';

    private static array $cache = [];

    /** DB slug ('hvac-full') → theme directory name ('hvac-full'). */
    public static function dirFor(string $slug): ?string
    {
        $slug = preg_replace('/[^a-z0-9-]/', '', strtolower($slug));
        $dir  = self::THEMES_DIR . $slug;
        return is_dir($dir) ? $dir : null;
    }

    /** Whether a new-engine manifest exists for a DB template slug. */
    public static function exists(string $slug): bool
    {
        $dir = self::dirFor($slug);
        return $dir !== null && is_file($dir . '/manifest.php');
    }

    /** Drop the in-process manifest cache (tests/scaffolding write new dirs). */
    public static function clearCache(): void
    {
        self::$cache = [];
    }

    /** All template slugs that have a manifest (for tests/gallery). */
    public static function slugs(): array
    {
        $out = [];
        foreach (glob(self::THEMES_DIR . '*/manifest.php') ?: [] as $file) {
            $out[] = basename(dirname($file));
        }
        sort($out);
        return $out;
    }

    /**
     * Load the manifest for a slug, merged over shared.php.
     * Throws RuntimeException when missing; validated by tests.
     */
    public static function load(string $slug): array
    {
        $slug = preg_replace('/[^a-z0-9-]/', '', strtolower($slug));
        if (isset(self::$cache[$slug])) {
            return self::$cache[$slug];
        }
        $dir = self::dirFor($slug);
        if (! $dir || ! is_file($dir . '/manifest.php')) {
            throw new \RuntimeException("No template manifest for '{$slug}'");
        }
        $manifest = require $dir . '/manifest.php';
        if (is_file($dir . '/shared.php')) {
            $shared = require $dir . '/shared.php';
            $manifest = array_replace_recursive($shared, $manifest);
        }
        $manifest['slug'] = $slug;
        $manifest['dir']  = $dir;

        $problems = Schema::validateManifest($manifest, $slug);
        if ($problems !== []) {
            throw new \RuntimeException("Invalid manifest '{$slug}': " . implode('; ', $problems));
        }
        return self::$cache[$slug] = $manifest;
    }

    /** Preset content v2 for a slug ([] when no preset.php). */
    public static function preset(string $slug): array
    {
        $dir = self::dirFor($slug);
        if (! $dir || ! is_file($dir . '/preset.php')) {
            return [];
        }
        $preset = require $dir . '/preset.php';
        return is_array($preset) ? $preset : [];
    }

    /**
     * Example (demo-only) reviews — preview uses them, live hides them.
     * Read from preset.php's '_examples' key so they're never copied
     * into a buyer's draft.
     */
    public static function exampleReviews(string $slug): array
    {
        $dir = self::dirFor($slug);
        if (! $dir || ! is_file($dir . '/preset.php')) {
            return [];
        }
        $preset = require $dir . '/preset.php';
        return is_array($preset['_examples']['reviews'] ?? null)
            ? $preset['_examples']['reviews'] : [];
    }

    /** Example blog posts for previews (preset.php '_examples.posts'). */
    public static function examplePosts(string $slug): array
    {
        return self::examples($slug, 'posts');
    }

    /** Example products for previews (preset.php '_examples.products'). */
    public static function exampleProducts(string $slug): array
    {
        return self::examples($slug, 'products');
    }

    private static function examples(string $slug, string $key): array
    {
        $dir = self::dirFor($slug);
        if (! $dir || ! is_file($dir . '/preset.php')) {
            return [];
        }
        $preset = require $dir . '/preset.php';
        return is_array($preset['_examples'][$key] ?? null) ? $preset['_examples'][$key] : [];
    }

    /**
     * Resolve a URL path to a page slug declared by the manifest.
     * 'services/ac-repair' matches a page keyed 'services/{service}' whose
     * parameter is filled from the path segment. Returns [pageSlug, params].
     */
    public static function resolvePage(array $manifest, string $path): ?array
    {
        $path = trim($path, '/');
        $pages = $manifest['pages'] ?? [];
        if (isset($pages[$path])) {
            return [$path, []];
        }
        foreach ($pages as $slug => $page) {
            if (! str_contains($slug, '{')) {
                continue;
            }
            // Build the regex by quoting literal segments only — preg_quote
            // escapes the braces, so replacing after quoting never works.
            $regex = '#^';
            foreach (preg_split('#(\{[a-z_]+\})#', $slug, -1, PREG_SPLIT_DELIM_CAPTURE) as $part) {
                $regex .= preg_match('#^\{[a-z_]+\}$#', $part)
                    ? '([^/]+)'
                    : preg_quote($part, '#');
            }
            $regex .= '$#';
            if (preg_match($regex, $path, $mm)) {
                preg_match('#\{([a-z_]+)\}#', $slug, $key);
                return [$slug, [$key[1] ?? 'param' => $mm[1]]];
            }
        }
        return null;
    }

    /** Pages that appear in the site nav (nav !== false, params excluded). */
    public static function navPages(array $manifest): array
    {
        $out = [];
        foreach (($manifest['pages'] ?? []) as $slug => $page) {
            if (($page['nav'] ?? true) === false || str_contains($slug, '{')) {
                continue;
            }
            $out[] = ['slug' => $slug, 'title' => $page['title'] ?? ucfirst($slug ?: 'Home')];
        }
        return $out;
    }

    /** Palette map for a content-selected palette name (falls back to first). */
    public static function palette(array $manifest, ?string $name): array
    {
        $palettes = $manifest['palettes'] ?? [];
        if ($name && isset($palettes[$name])) {
            return $palettes[$name];
        }
        return reset($palettes) ?: [
            'bg' => '#ffffff', 'ink' => '#111827', 'primary' => '#2563eb',
            'on_primary' => '#ffffff', 'accent' => '#2563eb',
            'surface' => '#f3f4f6', 'muted' => '#6b7280',
        ];
    }
}
