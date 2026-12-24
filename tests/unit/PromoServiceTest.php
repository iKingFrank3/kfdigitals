<?php

namespace Tests\Unit;

use App\Services\PromoService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * VA draft promos — server-side order adjustments, no client coupon field.
 */
class PromoServiceTest extends CIUnitTestCase
{
    private function order(): array
    {
        return [
            'one_time' => [
                ['type' => 'template', 'label' => 'Template', 'slug' => 'torque', 'cents' => 19900],
                ['type' => 'service',  'label' => 'Content write', 'slug' => 'dfy-content', 'cents' => 4900],
            ],
            'recurring' => [
                ['type' => 'plan', 'label' => 'Business plan', 'slug' => 'business', 'cents' => 2900, 'interval' => 'month'],
            ],
            'one_time_cents'  => 24800,
            'recurring_cents' => 2900,
            'due_today_cents' => 27700,
            'interval'        => 'month',
            'currency'        => 'usd',
        ];
    }

    public function testNullPromoIsNoOp(): void
    {
        $o = $this->order();
        $out = PromoService::apply($o, null);
        $this->assertSame($o['one_time_cents'], $out['one_time_cents']);
        $this->assertSame(0, $out['trial_days']);
        $this->assertNull($out['promo']);
    }

    public function testUnknownPromoIsNoOp(): void
    {
        $o = $this->order();
        $out = PromoService::apply($o, 'bogus');
        $this->assertSame($o['one_time'], array_slice($out['one_time'], 0, 2));
        $this->assertNull($out['promo']);
    }

    public function testPct10DiscountsOneTimeOnly(): void
    {
        $out = PromoService::apply($this->order(), 'pct10_onetime');

        // 10% off each one-time item, rounded
        $this->assertSame(19900 - 1990, $out['one_time'][0]['cents']);
        $this->assertSame(4900 - 490,   $out['one_time'][1]['cents']);

        // Recurring untouched
        $this->assertSame(2900, $out['recurring'][0]['cents']);
        $this->assertSame(2900, $out['recurring_cents']);

        // Summary discount row appended, totals reduced
        $last = end($out['one_time']);
        $this->assertSame('discount', $last['type']);
        $this->assertSame(-2480, $last['cents']);
        $this->assertSame(24800 - 2480, $out['one_time_cents']);
        $this->assertSame(27700 - 2480, $out['due_today_cents']);
        $this->assertSame('pct10_onetime', $out['promo']);
    }

    public function testHostingMonthFreeSetsTrialAndDefersRecurring(): void
    {
        $out = PromoService::apply($this->order(), 'hosting_month_free');

        $this->assertSame(30, $out['trial_days']);
        $this->assertSame($out['one_time_cents'], $out['due_today_cents']);
        $this->assertSame(24800, $out['one_time_cents']);

        // Promo note line appended to recurring
        $last = end($out['recurring']);
        $this->assertSame('discount', $last['type']);
        $this->assertSame(0, $last['cents']);
    }

    public function testIsValid(): void
    {
        $this->assertTrue(PromoService::isValid('pct10_onetime'));
        $this->assertTrue(PromoService::isValid('hosting_month_free'));
        $this->assertFalse(PromoService::isValid(''));
        $this->assertFalse(PromoService::isValid(null));
        $this->assertFalse(PromoService::isValid('20_off'));
    }

    public function testLabel(): void
    {
        $this->assertSame('10% off your website', PromoService::label('pct10_onetime'));
        $this->assertSame('', PromoService::label(null));
    }

    // ------------------------------------------------ code-based promos --

    /** promos-table rows drive the same math via applyForCode (no DB). */
    private function row(string $kind, int $value, string $code = 'KF-TESTCODE99'): array
    {
        return [
            'id' => 1, 'code' => $code, 'kind' => $kind, 'value' => $value,
            'label' => 'Test promo', 'is_active' => 1,
            'starts_at' => null, 'expires_at' => null,
            'max_uses' => null, 'uses_count' => 0,
        ];
    }

    public function testPercentOnetimeCodeDiscountsOneTimeOnly(): void
    {
        $out = PromoService::applyForCode($this->order(), $this->row('percent_onetime', 20));

        $this->assertSame(19900 - 3980, $out['one_time'][0]['cents']);
        $this->assertSame(4900 - 980,   $out['one_time'][1]['cents']);
        $this->assertSame(2900, $out['recurring'][0]['cents']);
        $this->assertSame(2900, $out['recurring_cents']);

        $last = end($out['one_time']);
        $this->assertSame('discount', $last['type']);
        $this->assertSame(-4960, $last['cents']);
        $this->assertSame(24800 - 4960, $out['one_time_cents']);
        $this->assertSame(27700 - 4960, $out['due_today_cents']);
        $this->assertSame('KF-TESTCODE99', $out['promo']);
        $this->assertSame(0, $out['trial_days']);
    }

    public function testFixedOnetimeCodeCapsAtSubtotal(): void
    {
        // Discount larger than the subtotal can't push it negative.
        $out = PromoService::applyForCode($this->order(), $this->row('fixed_onetime', 99999));

        $last = end($out['one_time']);
        $this->assertSame('discount', $last['type']);
        $this->assertSame(-24800, $last['cents']); // capped at subtotal
        $this->assertSame(0, $out['one_time_cents']);
        $this->assertSame(2900, $out['due_today_cents']); // recurring still due
        $this->assertSame(2900, $out['recurring_cents']);
    }

    public function testTrialDaysCodeSetsTrialAndDefersRecurring(): void
    {
        $out = PromoService::applyForCode($this->order(), $this->row('trial_days', 14));

        $this->assertSame(14, $out['trial_days']);
        $this->assertSame($out['one_time_cents'], $out['due_today_cents']);
        $this->assertSame(24800, $out['one_time_cents']);

        $last = end($out['recurring']);
        $this->assertSame('discount', $last['type']);
        $this->assertSame(0, $last['cents']);
    }

    public function testZeroValueCodeIsNoOp(): void
    {
        $out = PromoService::applyForCode($this->order(), $this->row('percent_onetime', 0));
        $this->assertSame(24800, $out['one_time_cents']);
        $this->assertNull($out['promo']);
    }

    public function testUnknownCodeKindIsNoOp(): void
    {
        $out = PromoService::applyForCode($this->order(), $this->row('percent_recurring', 50));
        $this->assertSame(24800, $out['one_time_cents']);
        $this->assertNull($out['promo']);
    }

    public function testUnredeemableCodeIsNotValid(): void
    {
        // No promos table / no matching row → lookup returns null.
        PromoService::clearCache();
        $this->assertFalse(PromoService::isValid('KF-NOSUCHCODE1'));
        $this->assertNull(PromoService::resolve('KF-NOSUCHCODE1'));
    }

    public function testUnknownPromoStillClearsPromoKey(): void
    {
        $out = PromoService::apply($this->order(), 'KF-NOSUCHCODE1');
        $this->assertNull($out['promo']);
        $this->assertSame(24800, $out['one_time_cents']);
    }
}
