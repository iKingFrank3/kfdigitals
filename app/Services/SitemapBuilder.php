<?php

namespace App\Services;

use App\Templates\Section;

/**
 * sitemap.xml + robots.txt for published customer sites.
 *
 * URL honesty rules:
 *  - Only URLs that actually resolve are listed: static manifest pages,
 *    plus services/{service} expanded once per real service item.
 *  - Blog posts and shop products are NOT listed — they render as cards
 *    on the blog/shop pages and have no individual public URLs. If
 *    permalinks ship later, extend urls() here.
 *  - No lastmod: we don't track per-page modification times, and a stale
 *    or synthetic lastmod is worse than none (Google ignores it anyway).
 */
class SitemapBuilder
{
    /**
     * Absolute URLs for a published site.
     *
     * @param array  $manifest loaded template manifest
     * @param array  $content  content v2 (already stripDemo'd)
     * @param string $baseUrl  site root — https://host or https://host/{username}
     * @return string[]
     */
    public static function urls(array $manifest, array $content, string $baseUrl): array
    {
        $base = rtrim($baseUrl, '/');
        $out  = [$base . '/'];

        foreach ((array) ($manifest['pages'] ?? []) as $slug => $def) {
            $slug = (string) $slug;
            if ($slug === '') {
                continue; // home already listed
            }
            if (! str_contains($slug, '{')) {
                $out[] = $base . '/' . $slug;
                continue;
            }
            if ($slug === 'services/{service}') {
                foreach ((array) ($content['services']['items'] ?? []) as $it) {
                    $title = trim((string) (is_array($it) ? ($it['title'] ?? '') : ''));
                    if ($title !== '') {
                        $out[] = $base . '/services/' . Section::slugify($title);
                    }
                }
            }
            // Any other parameterized page has no enumerable expansion — skip.
        }

        return array_values(array_unique($out));
    }

    /** urlset document for the given absolute URLs. */
    public static function xml(array $urls): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $x .= '  <url><loc>' . htmlspecialchars($u, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc></url>' . "\n";
        }
        return $x . '</urlset>' . "\n";
    }

    /** robots.txt body referencing the site's sitemap. */
    public static function robots(string $sitemapUrl): string
    {
        return "User-agent: *\nAllow: /\n\nSitemap: {$sitemapUrl}\n";
    }
}
