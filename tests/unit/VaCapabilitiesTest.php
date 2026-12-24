<?php

namespace Tests\Unit;

use App\Config\StaffCapabilities;
use App\Controllers\Staff\LeadsController;
use App\Services\SiteEditorService;
use App\Templates\Manifest;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * VA Operations Phase-1 — pure-logic coverage (no DB needed):
 *  - capability registry shape + default VA set
 *  - lead status union (legacy statuses survive; 'won' not pickable)
 *  - StaffBase::can/leadOwned rules (reflection: admin implicit, VA
 *    owned-or-unowned only)
 *  - SiteEditorService working-copy semantics (draft_content wins;
 *    sanitize strips junk; layout overrides merge)
 *
 * DB-level gates (filter cap-arg, scoped staff_edit session, paid
 * webhook task creation) are covered by tests/e2e/va-ops.spec.js.
 *
 * @internal
 */
final class VaCapabilitiesTest extends CIUnitTestCase
{
    // ------------------------------------------------------------ registry --

    public function testPhaseOneRegistryShape(): void
    {
        $caps = StaffCapabilities::phase(1);
        $this->assertCount(10, $caps);
        foreach (['leads.manage', 'leads.assign', 'leads.interactions',
                  'sites.create_preview', 'sites.edit_assigned', 'sites.submit_review',
                  'checkout.create_link', 'production.view_assigned',
                  'production.manage_assigned', 'customers.communicate'] as $key) {
            $this->assertContains($key, $caps);
            $this->assertTrue(StaffCapabilities::exists($key));
            $meta = StaffCapabilities::all()[$key];
            $this->assertNotEmpty($meta['label']);
            $this->assertSame(1, $meta['phase']);
        }
        $this->assertFalse(StaffCapabilities::exists('sites.publish')); // no publish capability — by design
    }

    public function testDefaultVaSetExcludesAssign(): void
    {
        $set = StaffCapabilities::defaultVaSet();
        $this->assertContains('leads.manage', $set);
        $this->assertNotContains('leads.assign', $set);
        $this->assertCount(9, $set);
    }

    public function testPhaseTwoRegistryShape(): void
    {
        $p2 = StaffCapabilities::phase(2);
        foreach (['customers.view', 'inbox.manage', 'funnel.view', 'reports.view'] as $key) {
            $this->assertContains($key, $p2);
            $this->assertSame(2, StaffCapabilities::all()[$key]['phase']);
        }
        $this->assertCount(4, $p2);
        // Phase-2 caps are enforced but NOT in the VA default set.
        foreach ($p2 as $key) {
            $this->assertNotContains($key, StaffCapabilities::defaultVaSet());
        }
    }

    // --------------------------------------------------------- lead states --

    public function testLegacyStatusesSurviveUnion(): void
    {
        foreach (['new', 'contacted', 'qualified', 'proposal_sent',
                  'negotiation', 'won', 'lost', 'needs_template', 'not_interested'] as $legacy) {
            $this->assertContains($legacy, LeadsController::STATUSES, $legacy . ' must remain');
        }
    }

    public function testWonNotChoosable(): void
    {
        $this->assertContains('won', LeadsController::STATUSES);
        $this->assertNotContains('won', LeadsController::CHOOSABLE);
        // UI-pickable pipeline additions exist too
        foreach (['responded', 'preview_sent', 'checkout_sent'] as $s) {
            $this->assertContains($s, LeadsController::CHOOSABLE);
        }
    }

    // ------------------------------------------------- ownership / can() ----

    /** Build a StaffBase subclass instance without initController (no DB). */
    private function harness(string $role, int $staffId): object
    {
        $harness = new class extends LeadsController {
            public function pubCan(string $cap): bool
            {
                return $this->can($cap);
            }
            public function pubOwned(array $lead): bool
            {
                return $this->leadOwned($lead);
            }
        };
        $ref = new \ReflectionClass(LeadsController::class);
        foreach (['staffRole' => $role, 'staff' => ['id' => $staffId]] as $prop => $val) {
            $p = $ref->getProperty($prop);
            $p->setAccessible(true);
            $p->setValue($harness, $val);
        }
        return $harness;
    }

    public function testAdminPassesEverythingWithoutDb(): void
    {
        $h = $this->harness('admin', 1);
        $this->assertTrue($h->pubCan('leads.manage'));
        $this->assertTrue($h->pubCan('anything.unregistered'));
        $this->assertTrue($h->pubOwned(['owner_va_id' => 999])); // admin sees all leads
    }

    public function testVaLeadOwnershipRule(): void
    {
        $h = $this->harness('va', 7);
        $this->assertTrue($h->pubOwned(['owner_va_id' => 7]));    // mine
        $this->assertTrue($h->pubOwned(['owner_va_id' => null])); // unowned → claimable
        $this->assertTrue($h->pubOwned(['owner_va_id' => 0]));    // legacy unowned
        $this->assertFalse($h->pubOwned(['owner_va_id' => 8]));   // another VA's lead
        $this->assertTrue($h->pubOwned([]));                      // pre-migration row shape
    }

    public function testAdminVaAssignmentIsSyntheticAllFlags(): void
    {
        // Admin path needs no va_user_assignments row — a synthetic
        // all-flags row is returned so callers never branch on role.
        $harness = new class extends LeadsController {
            public function pubAssignment(int $userId): ?array
            {
                return $this->vaAssignment($userId);
            }
        };
        $ref = new \ReflectionClass(LeadsController::class);
        foreach (['staffRole' => 'admin', 'staff' => ['id' => 1]] as $prop => $val) {
            $p = $ref->getProperty($prop);
            $p->setAccessible(true);
            $p->setValue($harness, $val);
        }
        $row = $harness->pubAssignment(42);
        $this->assertNotNull($row);
        $this->assertSame(1, $row['can_edit_templates']);
        $this->assertSame(1, $row['can_view_analytics']);
        $this->assertSame(1, $row['can_manage_subscription']);
    }

    // ------------------------------------------------- editor save channel --

    public function testWorkingContentPrefersDraft(): void
    {
        $svc = new SiteEditorService();
        $site = [
            'content'       => json_encode(['hero' => ['headline' => 'LIVE']]),
            'draft_content' => json_encode(['hero' => ['headline' => 'DRAFT']]),
        ];
        $this->assertSame('DRAFT', $svc->workingContent($site)['hero']['headline']);

        unset($site['draft_content']);
        $this->assertSame('LIVE', $svc->workingContent($site)['hero']['headline']);
    }

    public function testSanitizeDropsUnknownAndKeepsBrand(): void
    {
        $svc   = new SiteEditorService();
        $clean = $svc->sanitizeDoc([
            'brand'    => ['name' => 'Acme', 'palette' => 'nope-not-a-palette'],
            'evil'     => ['x' => '<script>'],
            'hero'     => ['headline' => 'Hi'],
        ], null);
        $this->assertSame('Acme', $clean['brand']['name'] ?? '');
        $this->assertArrayNotHasKey('evil', $clean);
    }

    public function testWorkingLayoutSanitizesAgainstManifest(): void
    {
        $svc      = new SiteEditorService();
        $manifest = Manifest::load('mainstreet'); // known engine template
        $home     = array_column($manifest['pages']['']['sections'] ?? [], 'key');
        $content  = ['layout' => ['pages' => ['' => [
            'order'  => array_merge(['bogus-section'], $home),
            'hidden' => ['also-bogus'],
        ]]]];
        $layout = $svc->workingLayout($content, $manifest);
        $this->assertNotContains('bogus-section', $layout['pages']['']['order'] ?? []);
        $this->assertNotContains('also-bogus', $layout['pages']['']['hidden'] ?? []);
    }

    // ------------------------------------------------------- routes wired --

    public function testScopedEditorRoutesExist(): void
    {
        $routes = file_get_contents(ROOTPATH . 'app/Config/Routes.php');
        foreach (['sites/enter', 'sites/save', 'sites/submit-review',
                  'prospects/preview', 'prospects/checkout',
                  'leads/interactions', 'team/capabilities',
                  'production/status'] as $r) {
            $this->assertStringContainsString("'{$r}'", $routes, $r . ' route missing');
        }
        // No staff publish/discard surface — the draft-only contract.
        $this->assertStringNotContainsString('sites/publish', $routes);
        $this->assertStringNotContainsString('sites/discard', $routes);
    }

    public function testPhaseTwoRoutesAndFiltersExist(): void
    {
        $routes = file_get_contents(ROOTPATH . 'app/Config/Routes.php');
        // New Phase-2 endpoints.
        foreach (['inbox/assign', 'leads/claim', 'reports'] as $r) {
            $this->assertStringContainsString("'{$r}'", $routes, $r . ' route missing');
        }
        // Cap filters actually attached (not just declared). Comma form —
        // 'staff:cap,X' — is the only syntax CI4 preserves; 'cap:X'
        // (second colon) gets dropped by Filters::getCleanName.
        foreach (['staff:cap,customers.view', 'staff:cap,inbox.manage',
                  'staff:cap,funnel.view', 'staff:cap,reports.view',
                  'staff:cap,leads.assign'] as $f) {
            $this->assertStringContainsString($f, $routes, $f . ' filter missing');
        }
        $this->assertStringNotContainsString('staff:cap:', $routes);
    }

    public function testInboxQueueDefinitions(): void
    {
        $ref = new \ReflectionClass(\App\Controllers\Staff\InboxController::class);
        $queues = $ref->getConstant('QUEUES');
        $this->assertArrayHasKey('ticket', $queues);
        $this->assertArrayHasKey('contact', $queues);
        $this->assertSame('support_tickets', $queues['ticket'][0]);
        $this->assertSame('contact_submissions', $queues['contact'][0]);
    }

    public function testStaffAuthCapArgsParsesBothForms(): void
    {
        // CI4 splits 'staff:cap:x' on ':' → the filter receives
        // ['cap','x']; a lone 'cap:x' string must also work. Regression:
        // the old parser only checked str_starts_with('cap:') so the
        // split form silently matched nothing → all cap routes open.
        $this->assertSame(['reports.view'],
            \App\Filters\StaffAuth::capArgs(['cap', 'reports.view']));
        $this->assertSame(['inbox.manage'],
            \App\Filters\StaffAuth::capArgs(['cap:inbox.manage']));
        $this->assertSame(['a.b', 'c.d'],
            \App\Filters\StaffAuth::capArgs(['cap', 'a.b', 'cap', 'c.d']));
        $this->assertSame([], \App\Filters\StaffAuth::capArgs(['admin']));
        $this->assertSame([], \App\Filters\StaffAuth::capArgs([]));
    }
}
