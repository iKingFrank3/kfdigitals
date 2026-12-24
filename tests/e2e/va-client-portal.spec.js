// @ts-check
/**
 * VA client-portal full loop — the whole feature end to end.
 *
 *   VA_EMAIL=… VA_PASSWORD=… FUNNEL_BASE=https://kfdigitals.com \
 *     npx playwright test va-client-portal --project=desktop --workers=1
 *
 * Covers what no other spec does — real credentials minted by the VA
 * endpoints, not a seeded row:
 *   1. VA creates a lead → mints a preview WITH a promo → issues client
 *      access → gets a code + 6-digit passcode back.
 *   2. The "client" logs in at /my-site with those issued credentials,
 *      sees the site preview + promo badge, changes plan/cycle, toggles
 *      an add-on, watches the live quote discount, and reaches the
 *      itemized checkout.
 *   3. The VA swaps the promo to 1-month-free → the client's dashboard
 *      and checkout immediately reflect it (server-side promo).
 *   4. Negative: a bogus promo value is rejected 422.
 *
 * Leaves two test leads + drafts behind — cleanup SQL in the run report.
 * Skips cleanly when VA credentials aren't provided.
 */

const { test, expect } = require('@playwright/test');

const BASE = process.env.FUNNEL_BASE || 'http://localhost:8080';
const VA = { email: process.env.VA_EMAIL || '', password: process.env.VA_PASSWORD || '' };

/**
 * Log in through the real staff form (same helper as va-ops.spec.js).
 * @param {import('@playwright/test').Page} page
 * @param {{email: string, password: string}} creds
 */
async function login(page, creds) {
  await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });
  // Already-authed sessions get bounced off /login — nothing to do.
  if (!page.url().includes('/login')) return;
  const email = page.locator('input[name="email"]');
  if (await email.count() === 0) return; // redirect raced the URL check
  await email.fill(creds.email);
  await page.fill('input[name="password"]', creds.password);
  await page.click('button[type="submit"], input[type="submit"], form button');
  await page.waitForURL(/** @param {URL} u */ u => !u.pathname.includes('/login'), { timeout: 15000 }).catch(() => {});
  await page.waitForLoadState('domcontentloaded').catch(() => {});
}

/**
 * POST via the staff UI convention (CSRF auto-included).
 * @param {import('@playwright/test').Page} page
 * @param {string} path
 * @param {Record<string, any>} data
 */
async function staffPost(page, path, data) {
  return page.evaluate(async ([p, d]) => {
    const r = await fetch('/staff/' + p, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: (() => {
        const fd = new FormData();
        const w = /** @type {any} */ (window);
        const meta = /** @type {HTMLMetaElement|null} */ (document.querySelector('meta[name="csrf_token"]'));
        const name = (w.STAFF && w.STAFF.csrfName) || 'csrf_test_name';
        const hash = (w.STAFF && w.STAFF.csrf) || (meta && meta.content) || '';
        fd.append(name, hash);
        const data = /** @type {Record<string, any>} */ (d || {});
        Object.keys(data).forEach(k => fd.append(k, data[k]));
        return fd;
      })(),
    });
    return { status: r.status, body: await r.json().catch(() => ({})) };
  }, [path, data]);
}

/**
 * Fresh lead + template preview. Returns {leadId, draftId, createUrl}.
 * @param {import('@playwright/test').Page} page
 * @param {string} promo
 */
async function mintDraft(page, promo) {
  const add = await staffPost(page, 'leads/add', {
    business_name: 'E2E Portal ' + Date.now(), contact_priority: 'low',
  });
  expect(add.body.success).toBeTruthy();
  const leadId = add.body.id;

  const prev = await staffPost(page, 'prospects/preview', {
    lead_id: leadId, template_id: 5, promo: promo || '',
  });
  if (prev.status === 403) test.skip(true, 'VA lacks sites.create_preview grant');
  expect(prev.body.success).toBeTruthy();
  expect(prev.body.create_url).toContain('/create/');
  return { leadId, draftId: prev.body.draft_id, createUrl: prev.body.create_url };
}

/**
 * Client logs into /my-site; page ends on the dashboard.
 * @param {import('@playwright/test').Page} page
 * @param {string} code
 * @param {string} pass
 */
async function clientLogin(page, code, pass) {
  await page.goto(BASE + '/my-site', { waitUntil: 'domcontentloaded' });
  await page.fill('input[name="access_code"]', code);
  await page.fill('input[name="passcode"]', pass);
  await page.locator('#loginBtn').click();
  await page.waitForURL('**/my-site/dashboard**', { timeout: 15000 });
}

test.describe.configure({ mode: 'serial' });
test.describe('VA client portal — full loop', () => {
  test.beforeEach(({}, testInfo) => {
    test.skip(testInfo.project.name !== 'desktop', 'runs once (desktop project)');
    test.skip(!VA.email || !VA.password, 'VA_EMAIL/VA_PASSWORD not set');
  });

  test('VA issues access on a promo draft; client buys path end-to-end', async ({ page }) => {
    test.slow();

    // --- VA side: lead → preview w/ 10% promo → issue client access ---
    await login(page, VA);
    await page.goto(BASE + '/staff/leads', { waitUntil: 'domcontentloaded' });
    const { leadId, draftId } = await mintDraft(page, 'pct10_onetime');

    const acc = await staffPost(page, 'prospects/access', { lead_id: leadId });
    expect(acc.body.success).toBeTruthy();
    expect(acc.body.portal_url).toContain('/my-site');
    expect(acc.body.access_code).toMatch(/^KF[A-Z0-9]{5}$/);
    expect(acc.body.passcode).toMatch(/^\d{6}$/);
    expect(acc.body.copy_text).toContain('/my-site');
    expect(acc.body.copy_text).toContain(acc.body.access_code);

    // --- Client side: login → dashboard → plan/add-on → checkout ---
    await clientLogin(page, acc.body.access_code, acc.body.passcode);
    await expect(page.locator('iframe[title*="preview"]')).toBeVisible();
    await expect(page.locator('text=10% off your website')).toBeVisible();
    await expect(page.locator('input[name="plan"]')).toHaveCount(3);

    // Change plan → quote re-renders with the discount still applied
    await page.locator('label:has(input[name="plan"][value="pro"])').click();
    await expect(page.locator('#quoteBox')).toContainText('Discount — 10% off', { timeout: 15000 });

    // Toggle a one-time add-on → quote total updates
    const svc = page.locator('input[name="services[]"]').first();
    const before = await page.locator('#quoteBox').innerText();
    await svc.locator('..').click();
    await expect.poll(async () => (await page.locator('#quoteBox').innerText()), { timeout: 15000 })
      .not.toBe(before);

    // Edit-the-content link reaches the real builder (not 410)
    await page.locator('a:has-text("Edit the content")').click();
    await page.waitForURL('**/create/**', { timeout: 15000 });
    await expect(page.locator('body')).not.toContainText('expired');
    await page.goto(BASE + '/my-site/dashboard', { waitUntil: 'domcontentloaded' });

    // Review & Pay → itemized checkout carries the discount + badge
    await expect(page.locator('#quoteBox')).toContainText('Due today', { timeout: 15000 });
    await page.locator('#goBtn').click();
    await page.waitForURL('**/checkout/**', { timeout: 15000 });
    await expect(page.locator('body')).toContainText('Order summary');
    await expect(page.locator('body')).toContainText('10% off');

    // --- VA swaps promo → client sees the change server-side ---
    await login(page, VA); // same session, staff identity untouched
    await page.goto(BASE + '/staff/leads', { waitUntil: 'domcontentloaded' });
    const swap = await staffPost(page, 'prospects/promo', { draft_id: draftId, promo: 'hosting_month_free' });
    expect(swap.body.success).toBeTruthy();

    await page.goto(BASE + '/my-site/dashboard', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('text=1st month of hosting free')).toBeVisible({ timeout: 10000 });
    await expect(page.locator('#quoteBox')).toContainText('first month of hosting free', { timeout: 15000 });

    await page.locator('#goBtn').click();
    await page.waitForURL('**/checkout/**', { timeout: 15000 });
    await expect(page.locator('body')).toContainText('first month of hosting free');
  });

  test('promo endpoint rejects unknown values and bad drafts', async ({ page }) => {
    await login(page, VA);
    await page.goto(BASE + '/staff/leads', { waitUntil: 'domcontentloaded' });
    const { draftId } = await mintDraft(page, '');

    const bad = await staffPost(page, 'prospects/promo', { draft_id: draftId, promo: 'give_everything_free' });
    expect(bad.status).toBe(422);
    expect(bad.body.success).toBeFalsy();

    const noDraft = await staffPost(page, 'prospects/access', { draft_id: 99999999 });
    expect([404, 410]).toContain(noDraft.status);
    expect(noDraft.body.success).toBeFalsy();
  });
});
