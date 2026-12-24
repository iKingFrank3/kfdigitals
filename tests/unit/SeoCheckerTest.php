<?php

namespace Tests\Unit;

use App\Services\SeoChecker;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * The honest SEO-basics checklist. Contracts under test:
 *  - binary pass/fail, 10 checks, no fabricated score
 *  - failing checks always carry an actionable next step
 *  - effective-output honesty: real automatic fallbacks count as passes
 */
class SeoCheckerTest extends CIUnitTestCase
{
    /** Fully-loaded honest content — should pass everything. */
    private function fullContent(): array
    {
        return [
            'brand' => [
                'name'           => "Joe's Plumbing",
                'city'           => 'Austin, TX',
                'phone'          => '512-555-0100',
                'address'        => '100 Main St',
                'google_profile' => 'https://google.com/maps/joes',
            ],
            'hero' => [
                'headline'  => 'Austin drain repair, done right',
                'image'     => '/uploads/h.jpg',
                'image_alt' => 'Van outside a house',
            ],
            'services' => ['items' => [
                ['title' => 'Drain Repair', 'text' => 'x', 'price' => 'from $150'],
            ]],
            'seo' => [
                'title'            => 'Drain Repair in Austin — Joe\'s Plumbing, honest pricing',
                'description'      => str_repeat('Austin plumbing done right. ', 5), // 145 chars
                'gsc_verification' => 'token',
                'ga4_id'           => 'G-ABC12345',
            ],
        ];
    }

    private function byId(array $check, string $id): array
    {
        foreach ($check['items'] as $it) {
            if ($it['id'] === $id) {
                return $it;
            }
        }
        $this->fail("check '{$id}' not found");
    }

    public function testEmptyContentFailsAlmostEverything(): void
    {
        $check = SeoChecker::check([]);
        $this->assertSame(10, $check['total']);
        $this->assertLessThanOrEqual(2, $check['done'], 'empty content must score near zero');
    }

    public function testFullContentPassesAll(): void
    {
        $check = SeoChecker::check($this->fullContent());
        $this->assertSame($check['total'], $check['done'], 'fully-configured site should pass all basics');
    }

    public function testExactlyTenChecksWithLabels(): void
    {
        $check = SeoChecker::check([]);
        $this->assertCount(10, $check['items']);
        foreach ($check['items'] as $it) {
            $this->assertNotEmpty($it['label']);
            $this->assertIsBool($it['pass']);
        }
    }

    public function testFailingItemsAlwaysHaveNextSteps(): void
    {
        $check = SeoChecker::check([]);
        foreach ($check['items'] as $it) {
            if (! $it['pass']) {
                $this->assertNotEmpty($it['next'], "failing check '{$it['id']}' must carry a next step");
            } else {
                $this->assertSame('', $it['next'], 'passing checks carry no next step');
            }
        }
    }

    public function testNoFabricatedScore(): void
    {
        // The result shape is done/total/items — never a 0-100 "SEO score".
        $check = SeoChecker::check($this->fullContent());
        $this->assertArrayNotHasKey('score', $check);
        $this->assertLessThanOrEqual($check['total'], $check['done']);
    }

    // ------------------------------------------------------ title -----

    public function testTitleLengthBoundaries(): void
    {
        foreach ([24 => false, 25 => true, 65 => true, 66 => false] as $len => $expect) {
            $c = $this->fullContent();
            $c['seo']['title'] = str_repeat('x', $len);
            $this->assertSame($expect, $this->byId(SeoChecker::check($c), 'title')['pass'], "title len {$len}");
        }
    }

    public function testAutoTitleCountsAsReal(): void
    {
        // No seo.title at all — but service + city + biz produce a real
        // rendered title, and honest means measuring what Google sees.
        $c = $this->fullContent();
        unset($c['seo']['title']);
        $item = $this->byId(SeoChecker::check($c), 'title');
        $this->assertTrue($item['pass'], 'auto-generated title is a real title — it should pass');
    }

    // ------------------------------------------------- description ----

    public function testDescriptionLengthBoundaries(): void
    {
        foreach ([69 => false, 70 => true, 165 => true, 166 => false] as $len => $expect) {
            $c = $this->fullContent();
            $c['seo']['description'] = str_repeat('x', $len);
            $this->assertSame($expect, $this->byId(SeoChecker::check($c), 'description')['pass'], "desc len {$len}");
        }
    }

    public function testTaglineFallbackCountsButUsuallyTooShort(): void
    {
        $c = $this->fullContent();
        unset($c['seo']['description']);
        $c['brand']['tagline'] = 'Short';
        $this->assertFalse($this->byId(SeoChecker::check($c), 'description')['pass']);

        $c['brand']['tagline'] = str_repeat('A real tagline with substance. ', 4); // 120 chars
        $this->assertTrue($this->byId(SeoChecker::check($c), 'description')['pass']);
    }

    // --------------------------------------------------- headline -----

    public function testHeadlineMatchesCityCoreBeforeComma(): void
    {
        $c = $this->fullContent();
        $c['hero']['headline'] = 'Best plumbers in Austin';
        $c['brand']['city']    = 'Austin, TX';
        $this->assertTrue($this->byId(SeoChecker::check($c), 'headline')['pass']);
    }

    public function testHeadlineMatchesServiceName(): void
    {
        $c = $this->fullContent();
        $c['hero']['headline'] = 'Drain repair done right, same day';
        $this->assertTrue($this->byId(SeoChecker::check($c), 'headline')['pass']);

        $c['hero']['headline'] = 'We are simply the best around';
        $this->assertFalse($this->byId(SeoChecker::check($c), 'headline')['pass']);
    }

    // -------------------------------------------------------- nap -----

    public function testNapNeedsNamePhoneAndLocation(): void
    {
        $c = $this->fullContent();
        $this->assertTrue($this->byId(SeoChecker::check($c), 'nap')['pass']);

        unset($c['brand']['phone']);
        $this->assertFalse($this->byId(SeoChecker::check($c), 'nap')['pass']);
    }

    // ------------------------------------------------------ prices ----

    public function testPricesPassWithOnePricedService(): void
    {
        $c = $this->fullContent();
        $this->assertTrue($this->byId(SeoChecker::check($c), 'prices')['pass']);
        $c['services']['items'][0]['price'] = '';
        $this->assertFalse($this->byId(SeoChecker::check($c), 'prices')['pass']);
    }

    // --------------------------------------------------------- alt ----

    public function testAltChecksEveryPresentImage(): void
    {
        $c = $this->fullContent();
        $this->assertTrue($this->byId(SeoChecker::check($c), 'alt')['pass']);

        $c['hero']['image_alt'] = '';
        $item = $this->byId(SeoChecker::check($c), 'alt');
        $this->assertFalse($item['pass']);
        $this->assertStringContainsString('hero photo', $item['next']);

        $c['hero']['image_alt'] = 'described';
        $c['gallery'] = ['items' => [['image' => '/g1.jpg', 'alt' => ''], ['image' => '/g2.jpg', 'alt' => 'yes']]];
        $item = $this->byId(SeoChecker::check($c), 'alt');
        $this->assertFalse($item['pass']);
        $this->assertStringContainsString('1 gallery photo', $item['next']);
    }

    public function testNoImagesMeansNothingToCheck(): void
    {
        $c = $this->fullContent();
        unset($c['hero']['image'], $c['hero']['image_alt'], $c['seo']['og_image']);
        $this->assertTrue($this->byId(SeoChecker::check($c), 'alt')['pass']);
    }

    // ---------------------------------------------- gsc / ga4 / og / gbp --

    public function testGoogleToolsChecks(): void
    {
        $c = $this->fullContent();
        $this->assertTrue($this->byId(SeoChecker::check($c), 'gsc')['pass']);
        $this->assertTrue($this->byId(SeoChecker::check($c), 'ga4')['pass']);

        unset($c['seo']['gsc_verification'], $c['seo']['ga4_id']);
        $this->assertFalse($this->byId(SeoChecker::check($c), 'gsc')['pass']);
        $this->assertFalse($this->byId(SeoChecker::check($c), 'ga4')['pass']);
    }

    public function testOgPassesViaHeroImageFallback(): void
    {
        $c = $this->fullContent();
        unset($c['seo']['og_image']);
        $this->assertTrue($this->byId(SeoChecker::check($c), 'og')['pass'], 'hero image is the real og fallback');
        unset($c['hero']['image']);
        $this->assertFalse($this->byId(SeoChecker::check($c), 'og')['pass']);
    }

    public function testGbpCheck(): void
    {
        $c = $this->fullContent();
        $this->assertTrue($this->byId(SeoChecker::check($c), 'gbp')['pass']);
        unset($c['brand']['google_profile']);
        $this->assertFalse($this->byId(SeoChecker::check($c), 'gbp')['pass']);
    }
}
