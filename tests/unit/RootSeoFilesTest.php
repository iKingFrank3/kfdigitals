<?php

namespace Tests\Unit;

use App\Controllers\PageController;
use App\Services\SitemapBuilder;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Root marketing-site sitemap.xml + robots.txt.
 * Devs' sign-off found /sitemap.xml 404ing and robots.txt missing its
 * Sitemap line — both are now dynamic, host-aware routes that must
 * precede the customer-site (:any) catch-all.
 */
class RootSeoFilesTest extends CIUnitTestCase
{
    public function testRoutesRegisteredBeforeCatchAll(): void
    {
        $src = file_get_contents(ROOTPATH . 'app/Config/Routes.php');
        $sitemap  = strpos($src, "'sitemap.xml'");
        $robots   = strpos($src, "'robots.txt'");
        $catchAll = strpos($src, "'(:any)', 'SiteController::site/$1'");
        $this->assertNotFalse($sitemap, 'sitemap.xml route missing');
        $this->assertNotFalse($robots, 'robots.txt route missing');
        $this->assertNotFalse($catchAll, 'customer catch-all missing');
        $this->assertLessThan($catchAll, $sitemap, 'sitemap.xml must precede the catch-all');
        $this->assertLessThan($catchAll, $robots, 'robots.txt must precede the catch-all');
    }

    public function testStaticRobotsFileRemoved(): void
    {
        // A physical public/robots.txt is served by Apache before CI4 and
        // would shadow the dynamic host-aware route.
        $this->assertFileDoesNotExist(FCPATH . 'robots.txt');
    }

    public function testMarketingPathsProduceValidSitemapXml(): void
    {
        $base = 'https://kfdigitals.com';
        $urls = array_map(static fn (string $p): string => $base . $p, PageController::MARKETING_PATHS);
        $xml  = SitemapBuilder::xml($urls);

        $parsed = simplexml_load_string($xml);
        $this->assertNotFalse($parsed, 'sitemap XML must parse');
        $this->assertSame($base . '/', (string) $parsed->url[0]->loc);
        $this->assertContains($base . '/templates', $urls);
        $this->assertContains($base . '/privacy', $urls);
        $this->assertCount(count(PageController::MARKETING_PATHS), $parsed->url);
    }

    public function testMarketingPathsExcludeNonIndexableEndpoints(): void
    {
        foreach (['/login', '/checkout', '/my-site', '/health', '/create', '/unsubscribe'] as $bad) {
            $this->assertNotContains($bad, PageController::MARKETING_PATHS);
        }
    }

    public function testRobotsIncludesSitemapLine(): void
    {
        $out = SitemapBuilder::robots('https://kfdigitals.com/sitemap.xml');
        $this->assertStringContainsString('Sitemap: https://kfdigitals.com/sitemap.xml', $out);
        $this->assertStringContainsString('User-agent: *', $out);
    }

    public function testEveryMarketingPathResolvesInRoutesFile(): void
    {
        // Guard against drift: each sitemap path must have a real route or
        // redirect target. Paths are checked loosely because several are
        // regex-registered (help(\.html)? etc).
        $src = file_get_contents(ROOTPATH . 'app/Config/Routes.php');
        foreach (PageController::MARKETING_PATHS as $path) {
            $slug = trim($path, '/');
            if ($slug === '') {
                $this->assertStringContainsString("\$routes->get('/',", $src, 'homepage route missing');
                continue;
            }
            $this->assertTrue(
                str_contains($src, "'" . $slug . "'") || str_contains($src, "'" . $slug . '(\\.html)?' . "'"),
                "no route found for marketing path $path"
            );
        }
    }
}
