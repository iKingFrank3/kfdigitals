<?php

namespace Tests\Unit;

use App\Services\DfySeo;
use App\Templates\BuilderSteps;
use App\Templates\Manifest;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * SEO builder surface + done-for-you SEO contracts:
 *  - wizard gains an honest SEO step before the save gate
 *  - contact step collects local-SEO facts
 *  - dfy-seo pricing is $149 landing / $249 full everywhere it appears
 *  - no fabricated SEO claims anywhere in the shipping copy
 */
class SeoBuildTest extends CIUnitTestCase
{
    public function testWizardHasSeoStepBeforeSave(): void
    {
        foreach (['comfort-pro', 'comfort-pro-full', 'opal', 'counsel-full'] as $slug) {
            $steps = BuilderSteps::for(Manifest::load($slug));
            $keys  = array_column($steps, 'key');
            $this->assertContains('seo', $keys, "{$slug} wizard lacks the seo step");
            $this->assertLessThan(
                (int) array_search('save', $keys, true),
                (int) array_search('seo', $keys, true),
                "{$slug}: seo step must come before the save gate"
            );
        }
    }

    public function testSeoStepCopyMakesNoRankingPromises(): void
    {
        $steps = BuilderSteps::for(Manifest::load('comfort-pro'));
        $seo   = null;
        foreach ($steps as $st) {
            if ($st['key'] === 'seo') {
                $seo = $st;
                break;
            }
        }
        $this->assertNotNull($seo);
        $copy = mb_strtolower(($seo['title'] ?? '') . ' ' . ($seo['sub'] ?? ''));
        foreach (['rank', '#1', 'guarantee', 'first page'] as $bad) {
            $this->assertStringNotContainsString($bad, $copy, 'seo step copy must not promise rankings');
        }
    }

    public function testContactStepCollectsLocalSeoFacts(): void
    {
        $steps = BuilderSteps::for(Manifest::load('comfort-pro'));
        $contact = null;
        foreach ($steps as $st) {
            if (($st['kind'] ?? '') === 'contact') {
                $contact = $st;
                break;
            }
        }
        $this->assertNotNull($contact);
        $paths = array_column($contact['fields'] ?? [], 'path');
        foreach (['brand.phone', 'brand.address', 'brand.hours', 'brand.service_area', 'brand.storefront'] as $need) {
            $this->assertContains($need, $paths, "contact step missing {$need}");
        }
    }

    public function testDfySeoPricingConsistentAcrossSurfaces(): void
    {
        // Migration is the source of truth: $149 landing / $249 full.
        $migration = file_get_contents(APPPATH . 'Database/Migrations/2026-12-06-000000_DfySeoService.php');
        $this->assertStringContainsString("'price_cents_landing' => 14900", $migration);
        $this->assertStringContainsString("'price_cents_full'    => 24900", $migration);

        // Portal editor DFY card states the same numbers.
        $editor = file_get_contents(APPPATH . 'Views/account/site_editor.php');
        $this->assertStringContainsString('$149', $editor);
        $this->assertStringContainsString('$249', $editor);
    }

    public function testDfySeoDeliverablesHaveNoRankingPromises(): void
    {
        foreach (DfySeo::ITEMS as $label) {
            $low = mb_strtolower($label);
            foreach (['rank', '#1', 'guarantee'] as $bad) {
                $this->assertStringNotContainsString($bad, $low, "deliverable '{$label}' must not promise rankings");
            }
        }
        // Every deliverable is concrete work — at least 6 items.
        $this->assertGreaterThanOrEqual(6, count(DfySeo::ITEMS));
    }

    public function testHandoutTeachesHonestReviewHabits(): void
    {
        $h = mb_strtolower(DfySeo::handout("Joe's"));
        $this->assertStringContainsString('ask every customer', $h);
        // It must forbid incentivized/filtered reviews, not teach them.
        $this->assertStringContainsString('never pay for reviews', $h);
        // And it must include the no-promises expectation setting.
        $this->assertStringContainsString('nobody can promise', $h);
        // Interpolates the business name.
        $this->assertStringContainsString("joe's", $h);
    }

    public function testChecklistGateLogic(): void
    {
        $this->assertFalse(DfySeo::complete([]));
        $this->assertFalse(DfySeo::complete(null));
        $partial = ['titles' => 1, 'descriptions' => 1];
        $this->assertFalse(DfySeo::complete($partial));
        $full = [];
        foreach (array_keys(DfySeo::ITEMS) as $k) {
            $full[$k] = 1;
        }
        $this->assertTrue(DfySeo::complete($full));
    }

    public function testItemKeysSurviveEndpointSanitization(): void
    {
        // The staff fulfillment endpoint sanitizes the posted item key with
        // preg_replace before the ITEMS lookup. When the regex excluded
        // digits, 'ga4' became 'ga' and the GA4 deliverable could never be
        // ticked (422) — found in the live queue click-through.
        $src = file_get_contents(APPPATH . 'Controllers/Staff/ServicesController.php');
        $this->assertStringContainsString('[^a-z0-9_]', $src, 'sanitization regex must allow digits');
        foreach (array_keys(DfySeo::ITEMS) as $k) {
            $this->assertSame($k, preg_replace('/[^a-z0-9_]/', '', $k), "key $k must survive sanitization");
        }
    }

    public function testNoSeoFalseClaimsInShippingCopy(): void
    {
        // Phrases that would make our SEO claims dishonest. Scanned over
        // customer-facing and staff-facing surfaces.
        $forbidden = [
            'rank #1', '#1 ranking', 'guaranteed ranking', 'first page of google',
            'guarantee first', 'seo score', 'rank higher guaranteed',
        ];
        $files = [
            APPPATH . 'Views/account/site_editor.php',
            APPPATH . 'Views/funnel/create.php',
            APPPATH . 'Views/account/plan.php',
            APPPATH . 'Services/DfySeo.php',
            APPPATH . 'Services/SeoChecker.php',
            APPPATH . 'Templates/BuilderSteps.php',
            APPPATH . 'Database/Migrations/2026-12-06-000000_DfySeoService.php',
        ];
        foreach ($files as $f) {
            // Scan line by line: disclaimers that negate these phrases
            // ("nobody can promise a #1 ranking") are the honest copy we
            // want — only affirmative claims are forbidden.
            foreach (preg_split('/\r?\n/', mb_strtolower((string) file_get_contents($f))) ?: [] as $line) {
                if (preg_match('/never|nobody|no ranking|distrust|not promise|don\'t promise/', $line)) {
                    continue;
                }
                foreach ($forbidden as $bad) {
                    $this->assertStringNotContainsString($bad, $line, basename($f) . " contains forbidden claim '{$bad}'");
                }
            }
        }
    }

    public function testSchemaHasSeoSurface(): void
    {
        $seo = \App\Templates\Schema::SECTIONS['seo']['fields'] ?? [];
        foreach (['title', 'description', 'gsc_verification', 'ga4_id', 'pages'] as $need) {
            $this->assertArrayHasKey($need, $seo, "schema seo missing {$need}");
        }
        // Brand carries the local-SEO facts.
        $brand = \App\Templates\Schema::SECTIONS['brand']['fields'] ?? [];
        foreach (['region', 'postal_code', 'service_area', 'storefront', 'google_profile', 'review_link'] as $need) {
            $this->assertArrayHasKey($need, $brand, "schema brand missing {$need}");
        }
    }
}
