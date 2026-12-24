<?php

namespace Tests\Unit;

use App\Academy\Modules;
use App\Academy\Scripts;
use App\Academy\Targets;
use App\Academy\Tours;
use App\Services\AcademyService;
use App\Services\VaMetricsService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * VA Academy + daily-ops — pure-logic coverage (no DB needed):
 *  - course structure integrity (unique lesson keys, valid quiz answers)
 *  - tour configs match data-tour selectors actually emitted by views
 *  - scripts carry the 40–90-word first-contact guidance
 *  - schedule/checklist/report-field shapes
 *  - AcademyService::md renderer escaping
 *  - TeamController::create no longer grants capabilities (regression:
 *    the gate is meaningless if new VAs get working tools at creation)
 *
 * DB-level flows (gate redirect/403, sign-off, report save) are covered
 * by tests/e2e/academy.spec.js.
 *
 * @internal
 */
final class VaAcademyTest extends CIUnitTestCase
{
    // --------------------------------------------------------- modules -----

    public function testTenModulesWithContent(): void
    {
        $mods = Modules::all();
        $this->assertCount(10, $mods);
        $keys = array_column($mods, 'key');
        $this->assertSame($keys, array_unique($keys));
        foreach ($mods as $m) {
            $this->assertNotEmpty($m['title']);
            $this->assertNotEmpty($m['ref']);
            $this->assertNotEmpty($m['lessons']);
            $this->assertNotEmpty($m['quiz']);
        }
    }

    public function testLessonKeysGloballyUnique(): void
    {
        $keys = Modules::lessonKeys();
        $this->assertSame($keys, array_unique($keys), 'lesson keys must be unique — they key va_lesson_progress');
        // every module has at least one non-read interactive piece
        foreach (Modules::all() as $m) {
            foreach ($m['lessons'] as $l) {
                $this->assertArrayHasKey('key', $l);
                $this->assertArrayHasKey('title', $l);
                $this->assertNotEmpty($l['body'] ?? $l['ack_label'] ?? $l['widget'] ?? null, $l['key'] . ' has no content');
            }
        }
    }

    public function testQuizAnswerIndexesValid(): void
    {
        foreach (Modules::all() as $m) {
            foreach ($m['quiz'] as $qi => $q) {
                $this->assertArrayHasKey('correct', $q, "{$m['key']} Q{$qi}");
                $this->assertArrayHasKey($q['correct'], $q['options'], "{$m['key']} Q{$qi} correct index out of range");
                $this->assertGreaterThanOrEqual(2, count($q['options']));
            }
        }
        $this->assertSame(80, Modules::PASS_SCORE);
    }

    public function testFindAndLessonLookups(): void
    {
        $this->assertNull(Modules::find('nope'));
        $m = Modules::find('welcome');
        $this->assertNotNull($m);
        $key = $m['lessons'][0]['key'];
        $this->assertSame($key, Modules::lessonByKey($key)['lesson']['key']);
        $this->assertNull(Modules::lessonByKey('bogus.key'));
        // tour lessons carry a destination URL
        $this->assertNotNull(Modules::lessonForTour('dashboard'));
        $this->assertNull(Modules::lessonForTour('bogus-tour'));
    }

    // ----------------------------------------------------------- tours -----

    public function testToursStructure(): void
    {
        foreach (['dashboard', 'leads', 'lead-drawer', 'production', 'domains',
                  'services', 'today', 'scripts', 'scorecard'] as $name) {
            $steps = Tours::for($name);
            $this->assertNotEmpty($steps, "tour {$name} has no steps");
            foreach ($steps as $s) {
                $this->assertNotEmpty($s['sel']);
                $this->assertNotEmpty($s['title']);
                $this->assertNotEmpty($s['text']);
            }
        }
        $this->assertNull(Tours::for('bogus'));
    }

    public function testTourSelectorsExistInViews(): void
    {
        // The tour engine resolves sel → [data-tour="sel"]. Guard the
        // contract: every selector must appear in a staff view or the
        // step silently falls back to a centered modal.
        $views = [
            'dashboard'  => 'dashboard.php',
            'leads'      => 'leads.php',
            'lead-drawer'=> 'leads.php',
            'production' => 'production.php',
            'domains'    => 'domains.php',
            'services'   => 'services.php',
            'today'      => 'today.php',
            'scripts'    => 'scripts.php',
            'scorecard'  => 'scorecard.php',
        ];
        foreach ($views as $tour => $file) {
            $html = file_get_contents(APPPATH . 'Views/staff/' . $file);
            foreach (Tours::for($tour) as $s) {
                $this->assertStringContainsString('data-tour="' . $s['sel'] . '"', $html,
                    "{$tour} tour step '{$s['sel']}' missing in {$file}");
            }
        }
    }

    public function testTourScriptEmitsJsonConfig(): void
    {
        $out = Tours::script('leads', 'tour.leads');
        $this->assertStringContainsString('window.KF_TOUR', $out);
        $this->assertStringContainsString('"lesson":"tour.leads"', $out);
        $this->assertSame('', Tours::script('bogus'));
    }

    // ---------------------------------------------------------- scripts ----

    public function testScriptsGroupedAndFirstContactGuidance(): void
    {
        $groups = Scripts::all();
        $this->assertNotEmpty($groups);
        $first = $groups['First contact'] ?? [];
        $this->assertNotEmpty($first);
        foreach ($first as $s) {
            $this->assertSame(40, $s['word_min']);
            $this->assertSame(90, $s['word_max']);
        }
        // flat() tags each script with its group
        $flat = Scripts::flat();
        $total = 0;
        foreach ($groups as $g) {
            $total += count($g);
        }
        $this->assertCount($total, $flat);
        $withPlaceholders = 0;
        foreach ($flat as $s) {
            $this->assertNotEmpty($s['group']);
            if (str_contains($s['body'], '[')) {
                $withPlaceholders++;
            }
        }
        $this->assertGreaterThanOrEqual(5, $withPlaceholders);
    }

    // ---------------------------------------------------------- targets ----

    public function testScheduleCoversTwoHours(): void
    {
        $blocks = Targets::schedule();
        $this->assertNotEmpty($blocks);
        $first = reset($blocks);
        $last  = end($blocks);
        $this->assertSame(0, $first['start']);
        $this->assertSame(120, $last['end']);
        $prev = null;
        foreach ($blocks as $b) {
            if ($prev !== null) {
                $this->assertSame($prev, $b['start'], 'schedule blocks must be contiguous');
            }
            $prev = $b['end'];
        }
    }

    public function testChecklistsAndReportFields(): void
    {
        $this->assertGreaterThanOrEqual(6, count(Targets::openingChecklist()));
        $this->assertGreaterThanOrEqual(6, count(Targets::closingChecklist()));
        $this->assertCount(5, Targets::weeklyCadence());
        $this->assertCount(4, Targets::thirtyDayWeeks());
        $this->assertNotEmpty(Targets::founderChecklist());
        $this->assertCount(5, Targets::fridayPrompts());

        $fields = Targets::reportFields();
        $this->assertNotEmpty($fields);
        $auto = 0;
        foreach ($fields as $f) {
            $this->assertArrayHasKey('key', $f);
            $this->assertArrayHasKey('label', $f);
            $this->assertContains($f['source'], ['auto', 'manual', 'manual_text']);
            if ($f['source'] === 'auto') {
                $auto++;
            }
        }
        $this->assertGreaterThanOrEqual(5, $auto, 'daily report should prefill most counts');
    }

    public function testScorecardFormulasCoverSection37(): void
    {
        $keys = array_column(Targets::scorecardFormulas(), 'key');
        foreach (['response_rate', 'positive_rate', 'preview_acceptance',
                  'preview_to_paid', 'prospect_to_paid', 'revenue_per_hour',
                  'site_activation'] as $k) {
            $this->assertContains($k, $keys);
        }
        // VaMetricsService computes the same keys
        $this->assertContains('responded', VaMetricsService::RESPONDED_STAGES);
        $this->assertContains('won', VaMetricsService::RESPONDED_STAGES);
        $this->assertNotContains('lost', VaMetricsService::RESPONDED_STAGES);
    }

    public function testWeeklyTargetsAreExperiments(): void
    {
        $targets = Targets::weeklyTargets();
        foreach (['researched', 'first_contacts', 'conversations', 'previews', 'paid'] as $k) {
            $this->assertArrayHasKey($k, $targets);
            $this->assertGreaterThan(0, $targets[$k]['min']);
        }
    }

    // --------------------------------------------------- md renderer -------

    public function testMdEscapesThenFormats(): void
    {
        $out = AcademyService::md("**bold** and <script>x</script>\n\n- item");
        $this->assertStringContainsString('<strong>bold</strong>', $out);
        $this->assertStringContainsString('&lt;script&gt;', $out);
        $this->assertStringNotContainsString('<script>', $out);
        $this->assertStringContainsString('<li>item</li>', $out);
    }

    // ------------------------------------------- regression: cap grant -----

    public function testTeamCreateDoesNotGrantCapabilities(): void
    {
        // New VAs must enter the Academy gate — capabilities move to
        // AcademyService::signOff. Guard the source so the grant can't
        // silently come back.
        $src = file_get_contents(APPPATH . 'Controllers/Staff/TeamController.php');
        $createBody = substr($src, strpos($src, 'function create('));
        $this->assertStringNotContainsString('defaultVaSet', $createBody,
            'TeamController::create must not auto-grant the default capability set');
        $this->assertStringContainsString('va_onboarding', $createBody,
            'TeamController::create must seed the onboarding row');

        // And the sign-off path DOES grant them
        $svc = file_get_contents(APPPATH . 'Services/AcademyService.php');
        $signoffBody = substr($svc, strpos($svc, 'function signOff('));
        $this->assertStringContainsString('defaultVaSet', $signoffBody);
    }

    public function testGateAllowlistCoversTourPages(): void
    {
        // Every tour target page must be in the gate's GET allowlist or
        // a gated VA can't take the tour lessons. Guard the source.
        $src = file_get_contents(APPPATH . 'Filters/StaffAuth.php');
        foreach (['staff/leads', 'staff/production', 'staff/domains',
                  'staff/services', 'staff/today', 'staff/scripts',
                  'staff/academy'] as $path) {
            $this->assertStringContainsString("'" . $path . "'", $src, "gate allowlist missing {$path}");
        }
        $this->assertStringContainsString('/detail', $src, 'lead detail JSON must stay reachable for the drawer tour');
    }
}
