<?php

namespace Tests\Unit;

use App\Config\StaffCapabilities;
use App\Filters\StaffAuth;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * A2–A4 — capability registry ↔ route wiring regression.
 *
 * Every `staff:cap,X` filter arg in Routes.php must resolve to a
 * capability that exists in StaffCapabilities (a typo there silently
 * bricks a VA's workflow — cap checks are per-request DB lookups).
 * The Muse grant set must also cover the caps behind the prospect
 * workflow routes the plan assigns to it.
 */
class StaffCapabilityRoutingTest extends CIUnitTestCase
{
    /** Extract every `cap,X` filter argument from Routes.php. */
    private function routeCaps(): array
    {
        $src = (string) file_get_contents(APPPATH . 'Config/Routes.php');
        preg_match_all("/staff:cap,([a-z_]+\\.?[a-z_]*)/i", $src, $m);
        return array_unique($m[1] ?? []);
    }

    public function testEveryCapArgExistsInRegistry(): void
    {
        $caps = $this->routeCaps();
        $this->assertNotEmpty($caps, 'No staff:cap filters found in Routes.php');
        foreach ($caps as $cap) {
            $this->assertTrue(
                StaffCapabilities::exists($cap),
                "Route declares unknown capability: {$cap}"
            );
        }
    }

    public function testMuseGrantSetCoversProspectWorkflow(): void
    {
        // The VA prospect flow under the growth model: pipeline +
        // interactions + scoped site editing + growth offer quotes.
        // leads/claim requires leads.assign, which the plan grants.
        $needed = [
            'growth_orders.view',
            'growth_orders.manage',
            'leads.interactions',
            'leads.assign',
            'leads.manage',
            'sites.edit_assigned',
        ];
        foreach ($needed as $cap) {
            $this->assertTrue(
                StaffCapabilities::exists($cap),
                "Muse workflow capability missing from registry: {$cap}"
            );
        }
        // And the command's grant set contains them.
        $src = (string) file_get_contents(APPPATH . 'Commands/VaProvisionMuse.php');
        foreach ($needed as $cap) {
            $this->assertStringContainsString("'{$cap}'", $src, "VaProvisionMuse missing {$cap}");
        }
    }

    public function testCapArgsParserHandlesBothForms(): void
    {
        // 'staff:cap,x' arrives split on ':' → ['cap','x']; explicit 'cap:x'
        // args must also parse. Either form, same capability name out.
        $this->assertSame(['leads.manage'], array_values(StaffAuth::capArgs(['cap', 'leads.manage'])));
        $this->assertSame(['sites.edit_assigned'], array_values(StaffAuth::capArgs(['cap:sites.edit_assigned'])));
    }
}
