<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use Config\Filters;

/**
 * C3 — security regression checks.
 *
 * Locks the filter map: staff pages always behind the staff gate,
 * account pages behind the account gate, and the public funnel keeps
 * its honeypot/rate/CSRF stack. If someone drops a filter or narrows a
 * pattern, this fails loudly rather than silently opening the surface.
 */
class SecuritySurfaceTest extends CIUnitTestCase
{
    private function covered(string $uri, string $filter): bool
    {
        $filters = (new Filters())->filters[$filter]['before'] ?? [];
        foreach ($filters as $pattern) {
            if ($pattern === $uri) {
                return true;
            }
            // '*' is the only wildcard used here — prefix match.
            if (str_ends_with($pattern, '*')
                && str_starts_with($uri, substr($pattern, 0, -1))) {
                return true;
            }
        }
        return false;
    }

    public function testStaffRoutesStayBehindStaffGate(): void
    {
        foreach (['staff', 'staff/leads', 'staff/prospects/preview', 'staff/admin/settings'] as $u) {
            $this->assertTrue($this->covered($u, 'staff'), "staff gate missing for {$u}");
        }
    }

    public function testAccountRoutesStayBehindAccountGate(): void
    {
        foreach (['account', 'account/site/save', 'account/settings/profile'] as $u) {
            $this->assertTrue($this->covered($u, 'account'), "account gate missing for {$u}");
        }
    }

    public function testFunnelHasHoneypotRateAndCsrf(): void
    {
        $checks = [
            'create'                    => ['honeypot', 'funnelrate', 'csrf'],
            'create/ABC123/step'        => ['honeypot', 'funnelrate', 'csrf'],
            'create/ABC123/save'        => ['honeypot', 'funnelrate', 'csrf'],
            'create/ABC123/preview'     => ['honeypot', 'funnelrate', 'csrf'],
            'checkout/ABC123/session'   => ['honeypot', 'funnelrate', 'csrf'],
            'checkout/ABC123/promo'     => ['honeypot', 'funnelrate', 'csrf'],
        ];
        foreach ($checks as $uri => $filters) {
            foreach ($filters as $f) {
                $this->assertTrue($this->covered($uri, $f), "{$f} filter missing for {$uri}");
            }
        }
    }

    public function testGetPagesStayUncappedOutsideFunnel(): void
    {
        // The anti-bot stack is scoped to create*/checkout* only —
        // templates, home, and public pages must never be rate-capped.
        $this->assertFalse($this->covered('templates', 'funnelrate'));
        $this->assertFalse($this->covered('templates/mercantile/frame', 'funnelrate'));
        $this->assertFalse($this->covered('', 'funnelrate'));
        $this->assertFalse($this->covered('templates', 'honeypot'));
    }

    public function testStaffIpAllowlistIsOptIn(): void
    {
        // staff.allowedIPs unset/empty → open. A set value must parse.
        $raw = env('staff.allowedIPs', '');
        if ($raw === '') {
            $this->markTestSkipped('staff.allowedIPs unset (default-open) — nothing to parse');
        }
        foreach (explode(',', (string) $raw) as $entry) {
            $entry = trim($entry);
            if ($entry === '') {
                continue;
            }
            $ok = filter_var($entry, FILTER_VALIDATE_IP) !== false
                || (str_contains($entry, '/')
                    && filter_var(explode('/', $entry)[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false);
            $this->assertTrue($ok, "bad staff.allowedIPs entry: {$entry}");
        }
    }
}
