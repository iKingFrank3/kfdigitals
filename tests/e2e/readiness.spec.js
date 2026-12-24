// @ts-check
const { test, expect } = require('@playwright/test');

/**
 * Live enterprise-readiness probe — the HTTP side of the go-live gate.
 * Static checks live in tests/unit/EnterpriseReadinessTest.php and
 * `php spark readiness:check`; this spec verifies what only a real
 * request can: headers, redirects, cookie flags, file exposure,
 * CSRF, throttling, webhook signature enforcement.
 *
 *   READINESS_BASE=https://kfdigitals.com npx playwright test readiness
 *
 * Runs once on the desktop project — probing from two viewports would
 * just double the request volume.
 */

const BASE = process.env.READINESS_BASE || 'https://kfdigitals.com';
const httpBase = BASE.replace(/^https:\/\//, 'http://');

/** Normalize response headers to lowercase keys. */
function lcHeaders(res) {
  const h = res.headers();
  /** @type {Record<string, string>} */
  const out = {};
  for (const k of Object.keys(h)) out[k.toLowerCase()] = h[k];
  return out;
}

test.describe('Enterprise readiness — live probe', () => {
  test.beforeEach(({}, /** @type {any} */ testInfo) => {
    test.skip(testInfo.project.name !== 'desktop',
      'live probe runs once (desktop project)');
  });

  // ---------------------------------------------------------- transport --
  test('http redirects to https', async ({ request }) => {
    const res = await request.get(httpBase + '/', { maxRedirects: 0 });
    const loc = res.headers()['location'] || '';
    expect([301, 302, 307, 308]).toContain(res.status());
    expect(loc.startsWith('https://')).toBeTruthy();
  });

  test('security headers present', async ({ request }) => {
    const res = await request.get(BASE + '/');
    const hdr = lcHeaders(res);
    expect(hdr['strict-transport-security']).toBeTruthy();
    expect(hdr['x-content-type-options']).toMatch(/nosniff/i);
    const framing = (hdr['x-frame-options'] || '') + (hdr['content-security-policy'] || '');
    expect(framing).toMatch(/deny|sameorigin|frame-ancestors/i);
    expect(hdr['referrer-policy']).toBeTruthy();
  });

  test('no version disclosure headers', async ({ request }) => {
    const res = await request.get(BASE + '/');
    const hdr = lcHeaders(res);
    expect(hdr['x-powered-by'] || '').toBe('');
    expect(hdr['server'] || '').not.toMatch(/php|apache\/|nginx\/|cpe:/i);
  });

  // --------------------------------------------- sensitive file exposure --
  const sensitivePaths = [
    '/.env', '/env', '/.env.example',
    '/composer.json', '/composer.lock', '/package.json',
    '/README.md', '/phpunit.dist.xml', '/spark',
    '/app/Config/Routes.php', '/writable/logs/',
    '/.git/config', '/.git/HEAD',
  ];

  for (const p of sensitivePaths) {
    test(`sensitive path blocked: ${p}`, async ({ request }) => {
      const res = await request.get(BASE + p, { maxRedirects: 5 });
      const status = res.status();
      const body = await res.text();
      expect([400, 403, 404, 410]).toContain(status);
      // Even on a soft-404 it must not leak the file's real contents.
      expect(body).not.toMatch(/sk_live_|DB_PASS|STRIPE_SECRET_KEY|database\.default\.hostname/);
    });
  }

  // ------------------------------------------------------------ errors --
  test('404 page leaks nothing', async ({ request }) => {
    const res = await request.get(BASE + '/no-such-route-' + Date.now());
    expect(res.status()).toBe(404);
    const body = await res.text();
    expect(body).not.toMatch(/Fatal error|Parse error|Stack trace|Whoops|\.php on line|\/Users\/|\/home\/|\/var\/www/i);
    expect(body).not.toMatch(/Debug Toolbar|debugbar/i);
  });

  // ------------------------------------------------------------- auth ----
  test('session cookie has secure flags', async ({ request }) => {
    const res = await request.get(BASE + '/login');
    const cookies = res.headers()['set-cookie'] || '';
    const sessionCookie = cookies.split(/,(?=\s*\w+=)/)
      .find(c => /session/i.test(c));
    test.skip(!sessionCookie, 'no session cookie set on login page');
    expect(sessionCookie).toMatch(/secure/i);
    expect(sessionCookie).toMatch(/httponly/i);
    expect(sessionCookie).toMatch(/samesite/i);
  });

  test('account portal requires auth', async ({ request }) => {
    const res = await request.get(BASE + '/account', { maxRedirects: 0 });
    const loc = res.headers()['location'] || '';
    expect([301, 302, 303, 307]).toContain(res.status());
    expect(loc).toMatch(/login/);
  });

  test('staff portal requires auth', async ({ request }) => {
    const res = await request.get(BASE + '/staff', { maxRedirects: 0 });
    const loc = res.headers()['location'] || '';
    expect([301, 302, 303, 307]).toContain(res.status());
    expect(loc).toMatch(/login/);
  });

  // ------------------------------------------------------------ csrf -----
  test('login POST without CSRF token rejected', async ({ request }) => {
    const res = await request.post(BASE + '/login', {
      form: { email: 'probe@invalid.test', password: 'wrongpassword123' },
      maxRedirects: 0,
    });
    // Any 4xx / redirect-to-login is fine; a 200 means the POST was
    // processed without a CSRF token.
    expect(res.status()).not.toBe(200);
  });

  test('checkout session POST without CSRF token rejected', async ({ request }) => {
    const res = await request.post(BASE + '/checkout/fakecode/session', {
      form: {},
      maxRedirects: 0,
    });
    expect(res.status()).not.toBe(200);
  });

  // ------------------------------------------------------- brute force ---
  test('login throttles repeated failures', async ({ request }) => {
    // login* is CSRF-protected — fetch the form to harvest both the
    // CI4 token and the legacy csrf_token so attempts reach the
    // throttle layer instead of dying at the csrf filter.
    const get = await request.get(BASE + '/login');
    const html = await get.text();
    /** @param {string} name */
    const hidden = (name) => {
      const m = html.match(new RegExp(`name="${name}"[^>]*value="([^"]*)"`))
        || html.match(new RegExp(`value="([^"]*)"[^>]*name="${name}"`));
      return m ? m[1] : '';
    };
    const ci4 = hidden('csrf_test_name');
    const leg = hidden('csrf_token');
    test.skip(!ci4 && !leg, 'no csrf token found on login form');

    let lastStatus = 0;
    let throttled = false;
    for (let i = 0; i < 10; i++) {
      const res = await request.post(BASE + '/login', {
        form: {
          email: 'probe@invalid.test', password: 'bad-pass-' + i,
          ...(ci4 ? { csrf_test_name: ci4 } : {}),
          ...(leg ? { csrf_token: leg } : {}),
        },
        maxRedirects: 0,
      });
      lastStatus = res.status();
      const body = await res.text();
      if (lastStatus === 429 || /too many|locked|throttl|try again/i.test(body)) {
        throttled = true;
        break;
      }
    }
    expect(throttled, `no lockout after ≤10 bad logins (last status ${lastStatus})`).toBeTruthy();
  });

  // ----------------------------------------------------------- webhook ---
  test('unsigned stripe webhook rejected', async ({ request }) => {
    const res = await request.post(BASE + '/stripe/webhook', {
      data: JSON.stringify({ id: 'evt_probe', type: 'checkout.session.completed', data: { object: {} } }),
      headers: { 'content-type': 'application/json', 'stripe-signature': 'invalid' },
    });
    expect(res.status()).toBe(400);
  });

  // ------------------------------------------------------------ health ---
  test('/health returns 200 JSON', async ({ request }) => {
    const res = await request.get(BASE + '/health');
    expect(res.status()).toBe(200);
    const body = await res.json();
    expect(body.status || body.ok || body.healthy).toBeTruthy();
  });

  // ---------------------------------------------------------- perf -------
  for (const p of ['/', '/templates']) {
    test(`page responds within budget: ${p}`, async ({ request }) => {
      const t0 = Date.now();
      const res = await request.get(BASE + p);
      const ttfb = Date.now() - t0;
      expect(res.status()).toBe(200);
      expect(ttfb, `${p} TTFB ${ttfb}ms exceeds 1500ms`).toBeLessThan(1500);
    });
  }
});
