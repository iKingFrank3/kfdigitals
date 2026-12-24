<?php

namespace Tests\Unit;

use App\Services\SitemapBuilder;
use App\Templates\Manifest;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * sitemap.xml + robots.txt generation — only URLs that really resolve,
 * service-detail expansion, valid XML, no invented content URLs.
 */
class SitemapBuilderTest extends CIUnitTestCase
{
    private array $content = [
        'services' => ['items' => [
            ['title' => 'Drain Repair', 'text' => 'x'],
            ['title' => 'Water Heaters', 'text' => 'y'],
        ]],
    ];

    public function testHomeIsAlwaysFirst(): void
    {
        $urls = SitemapBuilder::urls(Manifest::load('comfort-pro-full'), $this->content, 'https://joes.example.com');
        $this->assertSame('https://joes.example.com/', $urls[0]);
    }

    public function testStaticPagesListed(): void
    {
        $urls = SitemapBuilder::urls(Manifest::load('comfort-pro-full'), $this->content, 'https://joes.example.com');
        foreach (['services', 'about', 'contact'] as $pg) {
            $this->assertContains('https://joes.example.com/' . $pg, $urls);
        }
    }

    public function testServiceDetailUrlsExpandedFromRealItems(): void
    {
        $urls = SitemapBuilder::urls(Manifest::load('comfort-pro-full'), $this->content, 'https://joes.example.com');
        $this->assertContains('https://joes.example.com/services/drain-repair', $urls);
        $this->assertContains('https://joes.example.com/services/water-heaters', $urls);
    }

    public function testParameterizedPatternNeverLeaks(): void
    {
        $urls = SitemapBuilder::urls(Manifest::load('comfort-pro-full'), $this->content, 'https://joes.example.com');
        foreach ($urls as $u) {
            $this->assertStringNotContainsString('{', $u, 'parameterized pattern must never appear in output');
        }
    }

    public function testNoIndividualBlogOrProductUrls(): void
    {
        $content = $this->content;
        $content['blog'] = ['items' => [['title' => 'Post one'], ['title' => 'Post two']]];
        $content['shop'] = ['items' => [['title' => 'Product one', 'price' => '$5']]];
        $urls = SitemapBuilder::urls(Manifest::load('comfort-pro-full'), $content, 'https://joes.example.com');
        foreach ($urls as $u) {
            $this->assertStringNotContainsString('post-one', $u);
            $this->assertStringNotContainsString('product-one', $u);
        }
    }

    public function testPathModeBaseIncludesUsername(): void
    {
        $urls = SitemapBuilder::urls(Manifest::load('comfort-pro-full'), $this->content, 'https://kfdigitals.com/joes-plumbing');
        $this->assertSame('https://kfdigitals.com/joes-plumbing/', $urls[0]);
        $this->assertContains('https://kfdigitals.com/joes-plumbing/services/drain-repair', $urls);
    }

    public function testEmptyServicesStillListsStaticPages(): void
    {
        $urls = SitemapBuilder::urls(Manifest::load('comfort-pro-full'), [], 'https://x.example.com');
        $this->assertContains('https://x.example.com/services', $urls);
        foreach ($urls as $u) {
            $this->assertStringNotContainsString('/services/', $u === 'https://x.example.com/services' ? '#' : $u, 'no detail URLs without items');
        }
    }

    public function testUrlsAreUnique(): void
    {
        $content = $this->content;
        $content['services']['items'][] = ['title' => 'Drain Repair', 'text' => 'dupe slug'];
        $urls = SitemapBuilder::urls(Manifest::load('comfort-pro-full'), $content, 'https://x.example.com');
        $this->assertSame($urls, array_values(array_unique($urls)));
    }

    public function testXmlIsWellFormed(): void
    {
        $urls = SitemapBuilder::urls(Manifest::load('comfort-pro-full'), $this->content, 'https://joes.example.com');
        $xml  = SitemapBuilder::xml($urls);
        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $xml);
        $this->assertStringContainsString('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $xml);
        $doc = simplexml_load_string($xml);
        $this->assertNotFalse($doc, 'sitemap must be well-formed XML');
        $this->assertCount(count($urls), $doc->url);
    }

    public function testXmlEscapesSpecialChars(): void
    {
        $xml = SitemapBuilder::xml(['https://x.example.com/a?b=1&c=2']);
        $this->assertStringContainsString('&amp;', $xml);
        $this->assertStringNotContainsString('b=1&c=2<', $xml);
    }

    public function testRobotsReferencesSitemap(): void
    {
        $robots = SitemapBuilder::robots('https://joes.example.com/sitemap.xml');
        $this->assertStringContainsString('User-agent: *', $robots);
        $this->assertStringContainsString('Allow: /', $robots);
        $this->assertStringContainsString('Sitemap: https://joes.example.com/sitemap.xml', $robots);
    }
}
