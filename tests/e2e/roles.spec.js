// @ts-check
const { test, expect } = require('@playwright/test');

/**
 * Role & permission sweep — authenticated crawl of every page and gate.
 *
 *   ADMIN_EMAIL=… ADMIN_PASSWORD=… \
 *   CUSTOMER_EMAIL=… CUSTOMER_PASSWORD=… \
 *   VA_EMAIL=… VA_PASSWORD=…  VA2_EMAIL=… VA2_PASSWORD=… \
 *   FUNNEL_BASE=https://new.kfdigitals.com \
 *   npx playwright test roles --project=desktop --workers=1
 *
 * Accounts used (production):
 *   admin      — full staff portal
 *   customer   — demo.customer (id 9), role=user
 *   va         — va.demo (id 10), assigned to customer 9 (can_edit_templates=1)
 *   va2        — va.e2e (id 12), zero assignments (negative case)
 *
 * Serial + small pauses — production rate limiter.
 */

const BASE = process.env.FUNNEL_BASE || 'http://localhost:8080';
const CREDS = {
  admin:    { email: process.env.ADMIN_EMAIL || '',    password: process.env.ADMIN_PASSWORD || '' },
  customer: { email: process.env.CUSTOMER_EMAIL || '', password: process.env.CUSTOMER_PASSWORD || '' },
  va:       { email: process.env.VA_EMAIL || '',       password: process.env.VA_PASSWORD || '' },
  va2:      { email: process.env.VA2_EMAIL || '',      password: process.env.VA2_PASSWORD || '' },
};

const STAFF_GETS = [
  '/staff', '/staff/customers', '/staff/customers/9', '/staff/team',
  '/staff/leads', '/staff/production', '/staff/sites/edit', '/staff/sites/frame',
  '/staff/inbox', '/staff/reports', '/staff/reports/data', '/staff/email',
  '/staff/domains', '/staff/services', '/staff/health', '/staff/funnel',
];
const ACCOUNT_GETS = [
  '/account', '/account/settings', '/account/site', '/account/site/frame',
  '/account/plan', '/account/leads', '/account/support', '/account/bookings',
  '/account/blog', '/account/shop', '/account/domains', '/account/templates',
  '/account/chat', '/account/analytics',
];
const PUBLIC_GETS = ['/', '/templates', '/templates/comfort-pro', '/health', '/help'];

/** Dev error text, raw-PHP leakage, and the CI4 production 500 page. */
const PHP_ERR = /Undefined (variable|array key)|Fatal error|Parse error|Uncaught (Error|Exception)|\$[a-zA-Z_]+ = \$[a-zA-Z_]+ \?\?|hit a snag|Whoops/i;

const pause = () => new Promise(r => setTimeout(r, 250));

/**
 * Log in through the real form (same flow as va-ops.spec.js).
 * @param {import('@playwright/test').Page} page
 * @param {{email: string, password: string}} creds
 */
async function login(page, creds) {
  for (let attempt = 0; attempt < 2; attempt++) {
    await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });
    await page.fill('input[name="email"]', creds.email);
    await page.fill('input[name="password"]', creds.password);
    await page.click('button[type="submit"], input[type="submit"], form button');
    const ok = await page.waitForURL(
      (/** @type {URL} */ u) => !u.pathname.includes('/login'),
      { timeout: 15000 }
    ).then(() => true).catch(() => false);
    if (ok) {
      await page.waitForLoadState('domcontentloaded').catch(() => {});
      return;
    }
    // Throttle/flake — brief backoff, then retry once.
    await page.waitForTimeout(2000);
  }
  throw new Error('login failed for ' + creds.email + ' (still on /login after retry)');
}

/**
 * GET with redirects followed; returns {status, url, html}.
 * @param {import('@playwright/test').Page} page
 * @param {string} path
 */
async function get(page, path) {
  const r = await page.request.get(BASE + path);
  return { status: r.status(), url: r.url(), html: await r.text() };
}

/**
 * GET the raw response only — no redirect following.
 * @param {import('@playwright/test').Page} page
 * @param {string} path
 */
async function getRaw(page, path) {
  const r = await page.request.get(BASE + path, { maxRedirects: 0 });
  return { status: r.status(), location: r.headers()['location'] || '' };
}

/**
 * POST FormData with the staff CSRF convention (needs a staff page loaded).
 * @param {import('@playwright/test').Page} page
 * @param {string} path
 * @param {Record<string, any>} data
 */
async function staffPost(page, path, data) {
  return page.evaluate(async ([p, d]) => {
    const w = /** @type {any} */ (window);
    const meta = /** @type {HTMLMetaElement|null} */ (document.querySelector('meta[name="csrf_token"]'));
    const name = (w.STAFF && w.STAFF.csrfName) || 'csrf_test_name';
    const hash = (w.STAFF && w.STAFF.csrf) || (meta && meta.content) || '';
    const fd = new FormData();
    fd.append(name, hash);
    const data = /** @type {Record<string, any>} */ (d || {});
    Object.keys(data).forEach(k => fd.append(k, data[k]));
    const r = await fetch('/staff/' + p, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: fd,
    });
    return { status: r.status, body: await r.json().catch(() => ({})) };
  }, [path, data]);
}

// NOTE: no serial mode — --workers=1 already serializes, and a sweep
// failure must not skip the remaining roles.

test.beforeEach(({}, testInfo) => {
  test.skip(testInfo.project.name !== 'desktop', 'runs once (desktop project)');
});

// ------------------------------------------------------------ anonymous ----

test('anonymous: /staff/* and /account/* redirect to /login', async ({ page }) => {
  for (const p of [...STAFF_GETS, ...ACCOUNT_GETS]) {
    const r = await getRaw(page, p);
    expect(r.status, p).toBe(302);
    // App canonicalizes to app.baseURL — assert the path, not the host.
    expect(new URL(r.location).pathname, p).toContain('/login');
    await pause();
  }
});

test('anonymous: public pages render', async ({ page }) => {
  for (const p of PUBLIC_GETS) {
    const r = await get(page, p);
    expect(r.status, p).toBe(200);
    expect(r.html, p).not.toMatch(PHP_ERR);
    await pause();
  }
});

test('legacy redirects land on the right targets', async ({ page }) => {
  /** @type {[string, number, string][]} */
  const cases = [
    ['/admin/funnel',       301, '/staff/funnel'],
    ['/admin/dashboard',    301, '/staff'],
    ['/va/dashboard.php',   301, '/staff'],
    ['/user/dashboard.php', 302, '/account'],
  ];
  for (const [p, status, loc] of cases) {
    const r = await getRaw(page, p);
    expect(r.status, String(p)).toBe(status);
    expect(new URL(r.location).pathname, String(p)).toBe(loc);
    await pause();
  }
  // /login.php renders the login form itself (no redirect).
  const l = await get(page, '/login.php');
  expect(l.status).toBe(200);
  expect(l.html).toContain('name="password"');
});

// ------------------------------------------------------------ customer -----

test('customer: /account/* pages load without errors', async ({ page }) => {
  test.skip(!CREDS.customer.email, 'CUSTOMER_EMAIL/CUSTOMER_PASSWORD not set');
  await login(page, CREDS.customer);
  for (const p of ACCOUNT_GETS) {
    const r = await get(page, p);
    expect(r.status, p).toBeLessThan(500);
    expect(r.html, p).not.toMatch(PHP_ERR);
    console.log('customer GET ' + p + ' -> ' + r.status + ' (' + r.url.replace(BASE, '') + ')');
    await pause();
  }
});

test('customer: /staff/* is denied (redirect to /account)', async ({ page }) => {
  test.skip(!CREDS.customer.email, 'CUSTOMER_EMAIL/CUSTOMER_PASSWORD not set');
  await login(page, CREDS.customer);
  for (const p of STAFF_GETS) {
    const r = await getRaw(page, p);
    expect(r.status, p).toBe(302);
    expect(new URL(r.location).pathname, p).toContain('/account');
    await pause();
  }
});

test('customer: cannot POST admin/staff endpoints', async ({ page }) => {
  test.skip(!CREDS.customer.email, 'CUSTOMER_EMAIL/CUSTOMER_PASSWORD not set');
  await login(page, CREDS.customer);
  await page.goto(BASE + '/account', { waitUntil: 'domcontentloaded' });
  // Customer session → StaffAuth redirects (303 See Other on POST, 302 on
  // GET) before any capability check. Any redirect/403 is a denial.
  for (const p of ['customers/impersonate', 'customers/set-plan', 'leads/status']) {
    const r = await page.request.post(BASE + '/staff/' + p, { maxRedirects: 0 });
    expect([302, 303, 403], p).toContain(r.status());
    await pause();
  }
});

// ------------------------------------------------- VA (assigned: va.demo) --

test('va(assigned): cap-granted pages render', async ({ page }) => {
  test.skip(!CREDS.va.email, 'VA_EMAIL/VA_PASSWORD not set');
  await login(page, CREDS.va);
  for (const p of ['/staff', '/staff/customers', '/staff/leads', '/staff/production',
                   '/staff/domains', '/staff/services', '/staff/inbox', '/staff/funnel']) {
    const r = await get(page, p);
    expect(r.status, p).toBe(200);
    expect(r.html, p).not.toMatch(PHP_ERR);
    await pause();
  }
  // sites/edit has the cap but needs a staff_edit session — redirect is fine.
  const se = await getRaw(page, '/staff/sites/edit');
  expect([200, 302, 403]).toContain(se.status);
  expect(se.status).not.toBe(500);
});

test('va(assigned): admin-only and ungranted-cap pages 403', async ({ page }) => {
  test.skip(!CREDS.va.email, 'VA_EMAIL/VA_PASSWORD not set');
  await login(page, CREDS.va);
  for (const p of ['/staff/team', '/staff/email', '/staff/health',
                   '/staff/reports', '/staff/reports/data']) {
    const r = await getRaw(page, p);
    expect(r.status, p).toBe(403);
    await pause();
  }
});

test('va(assigned): customers list shows only assigned customer', async ({ page }) => {
  test.skip(!CREDS.va.email, 'VA_EMAIL/VA_PASSWORD not set');
  await login(page, CREDS.va);
  await page.goto(BASE + '/staff/customers', { waitUntil: 'domcontentloaded' });
  await expect(page.locator('text=demo.customer@kfdigitals.com').first()).toBeVisible();
  const rows = page.locator('table.std tbody tr');
  await expect(rows).toHaveCount(1);
});

test('va(assigned): /staff/customers/9 detail — edit visible, billing hidden', async ({ page }) => {
  test.skip(!CREDS.va.email, 'VA_EMAIL/VA_PASSWORD not set');
  await login(page, CREDS.va);
  await page.goto(BASE + '/staff/customers/9', { waitUntil: 'domcontentloaded' });
  expect(page.url()).toContain('/staff/customers/9');
  const html = await page.content();
  expect(html).not.toMatch(PHP_ERR);
  // can_edit_templates=1 + sites.edit_assigned cap → Edit-site buttons.
  await expect(page.locator('button.edit-site').first()).toBeVisible();
  // can_view_analytics=0 → billing panel masked.
  await expect(page.locator('text=Billing details hidden')).toBeVisible();
  // Not admin → no impersonate button, no plan dropdowns.
  await expect(page.locator('#impBtn')).toHaveCount(0);
  await expect(page.locator('.plan-sel')).toHaveCount(0);
});

test('va(assigned): POST to admin-only endpoints is denied', async ({ page }) => {
  test.skip(!CREDS.va.email, 'VA_EMAIL/VA_PASSWORD not set');
  await login(page, CREDS.va);
  await page.goto(BASE + '/staff', { waitUntil: 'domcontentloaded' });
  for (const p of ['team/create', 'team/assign', 'customers/impersonate',
                   'customers/set-plan', 'leads/owner', 'production/assign', 'email/test']) {
    const r = await staffPost(page, p, {});
    expect(r.status, 'POST /staff/' + p).toBe(403);
    await pause();
  }
  // Ungranted cap (leads.assign) also 403s on POST.
  const claim = await staffPost(page, 'leads/claim', {});
  expect(claim.status).toBe(403);
});

// ----------------------------------------------- VA (unassigned: va.e2e) ---

test('va(unassigned): customer detail redirects to list, reports 403', async ({ page }) => {
  test.skip(!CREDS.va2.email, 'VA2_EMAIL/VA2_PASSWORD not set');
  await login(page, CREDS.va2);
  const r = await getRaw(page, '/staff/customers/9');
  expect(r.status).toBe(302);
  expect(new URL(r.location).pathname).toContain('/staff/customers');

  const rep = await getRaw(page, '/staff/reports');
  expect(rep.status).toBe(403);

  await page.goto(BASE + '/staff/customers', { waitUntil: 'domcontentloaded' });
  const rows = page.locator('table.std tbody tr');
  // Zero assignments → empty list (either 0 rows or a "no customers" row).
  const n = await rows.count();
  if (n === 1) await expect(rows.first()).toContainText(/no customers/i);
  else expect(n).toBe(0);
});

// ---------------------------------------------------------------- admin ----

test('admin: every /staff/* page renders', async ({ page }) => {
  test.skip(!CREDS.admin.email, 'ADMIN_EMAIL/ADMIN_PASSWORD not set');
  await login(page, CREDS.admin);
  for (const p of STAFF_GETS) {
    const r = await get(page, p);
    // sites/edit + sites/frame redirect to /staff/production without a
    // staff_edit session — follow the chain and assert the landing page.
    expect(r.status, p).toBe(200);
    expect(r.html, p).not.toMatch(PHP_ERR);
    console.log('admin GET ' + p + ' -> ' + r.status + ' (' + r.url.replace(BASE, '') + ')');
    await pause();
  }
});

test('admin: /staff/customers/9 shows full controls', async ({ page }) => {
  test.skip(!CREDS.admin.email, 'ADMIN_EMAIL/ADMIN_PASSWORD not set');
  await login(page, CREDS.admin);
  await page.goto(BASE + '/staff/customers/9', { waitUntil: 'domcontentloaded' });
  const html = await page.content();
  expect(html).not.toMatch(PHP_ERR);
  await expect(page.locator('h1').first()).toBeVisible();
  await expect(page.locator('#impBtn')).toBeVisible();
  await expect(page.locator('button.edit-site').first()).toBeVisible();
  await expect(page.locator('.plan-sel').first()).toBeVisible();
  await expect(page.locator('text=Billing details hidden')).toHaveCount(0);
});

test('admin: /account/* session behavior documented', async ({ page }) => {
  test.skip(!CREDS.admin.email, 'ADMIN_EMAIL/ADMIN_PASSWORD not set');
  await login(page, CREDS.admin);
  for (const p of ['/account', '/account/settings']) {
    const r = await get(page, p);
    expect(r.status, p).toBeLessThan(500);
    expect(r.html, p).not.toMatch(PHP_ERR);
    console.log('admin GET ' + p + ' -> ' + r.status + ' (' + r.url.replace(BASE, '') + ')');
    await pause();
  }
});
