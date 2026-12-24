// @ts-check
/**
 * Embedded-checkout smoke (production-safe, LIVE keys — no payment submitted).
 *
 * Each test only verifies the embedded Stripe page mounts on OUR origin:
 * response carries client_secret (never a checkout_url), the Stripe iframe
 * mounts, and the top-level document never navigates to checkout.stripe.com.
 * Every created Checkout Session is left unpaid and expires on its own.
 *
 * Run:
 *   CUSTOMER_EMAIL=… CUSTOMER_PASSWORD=… FUNNEL_BASE=https://kfdigitals.com \
 *   npx playwright test embedded-checkout --project=desktop --workers=1
 */
const { test, expect } = require('@playwright/test');

const BASE = process.env.FUNNEL_BASE || 'http://localhost:8080';
const CUSTOMER = {
  email: process.env.CUSTOMER_EMAIL || '',
  password: process.env.CUSTOMER_PASSWORD || '',
};

const STRIPE_IFRAME = 'iframe[src*="stripe.com"], iframe[name^="__privateStripeFrame"]';

/**
 * @param {import('@playwright/test').Page} page
 */
async function login(page) {
  await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });
  await page.fill('input[name="email"]', CUSTOMER.email);
  await page.fill('input[name="password"]', CUSTOMER.password);
  await page.click('button[type="submit"], input[type="submit"], form button');
  await page.waitForURL((/** @type {URL} */ u) => !u.pathname.includes('/login'), { timeout: 15000 });
}

/**
 * Watch for any top-level navigation off our origin (would mean we
 * redirected to Stripe — the thing this change eliminates).
 * @param {import('@playwright/test').Page} page
 */
function offsiteGuard(page) {
  /** @type {string[]} */
  const hits = [];
  page.on('framenavigated', (frame) => {
    if (frame === page.mainFrame() && frame.url().includes('stripe.com')) {
      hits.push(frame.url());
    }
  });
  return hits;
}

test('funnel: Pay mounts embedded checkout on /checkout/{code}', async ({ page }) => {
  // Mint a real draft through the public funnel (same path as funnel.spec).
  await page.goto(BASE + '/templates', { waitUntil: 'domcontentloaded' });
  await page.locator('a[href^="/templates/"]').first().click();
  await page.locator('button[type="submit"], .glow-pulse').click();
  await page.waitForURL(/\/create\/[A-Za-z0-9]+/, { timeout: 15000 });
  const code = (page.url().match(/\/create\/([A-Za-z0-9]+)/) || [])[1];
  expect(code, 'draft code in URL').toBeTruthy();

  const offsite = offsiteGuard(page);
  await page.goto(BASE + '/checkout/' + code, { waitUntil: 'domcontentloaded' });
  await expect(page.locator('#payBtn')).toBeVisible({ timeout: 15000 });

  // Compliance gates: the pay button stays disabled until the legal
  // acceptance (and recurring-billing authorization, when the order has
  // a recurring component) are affirmatively checked.
  await page.locator('#ckTerms').check();
  const billAuth = page.locator('#ckBillAuth');
  if (await billAuth.count()) await billAuth.check();
  await expect(page.locator('#payBtn')).toBeEnabled();

  const respPromise = page.waitForResponse((r) => r.url().includes('/session'), { timeout: 20000 });
  await page.locator('#payBtn').click();
  const body = await (await respPromise).json();

  expect(body.success).toBeTruthy();
  expect(body.client_secret, 'embedded mode must return a client_secret').toMatch(/^cs_(live|test)_/);
  expect(body.checkout_url ?? null).toBeNull();
  expect(body.publishable_key).toMatch(/^pk_(live|test)_/);

  // Embedded page mounts in the right column — page must not navigate.
  await expect(page.locator('#ckWrap')).toBeVisible({ timeout: 30000 });
  await expect(page.locator('#ckMount ' + STRIPE_IFRAME).first()).toBeVisible({ timeout: 30000 });
  expect(page.url()).toContain('/checkout/' + code);
  expect(offsite).toEqual([]);

  // "Back to summary" tears the instance down cleanly.
  await page.locator('#ckBack').click();
  await expect(page.locator('#ckWrap')).toBeHidden();
  await expect(page.locator('#payBtn')).toBeEnabled();
});

test('account: plan change mounts embedded modal (no-sub customer)', async ({ page }) => {
  test.skip(!CUSTOMER.email, 'CUSTOMER_EMAIL/CUSTOMER_PASSWORD not set');
  await login(page);
  const offsite = offsiteGuard(page);
  await page.goto(BASE + '/account/plan', { waitUntil: 'domcontentloaded' });

  // Pick a paid plan ≠ current, then Apply → embedded modal.
  const card = page.locator('.plan-card[data-plan="business"]');
  if (await card.getAttribute('class').then((c) => (c || '').includes('border-brand-500'))) {
    test.skip(true, 'demo customer already on business — picking pro instead');
  }
  await card.click();
  await page.locator('#applyPlan').click();

  const resp = await page.waitForResponse((r) => r.url().includes('/account/plan/change'), { timeout: 20000 });
  const body = await resp.json();
  if (body.applied) {
    test.skip(true, 'plan swap applied inline (existing subscription) — no checkout needed');
  }
  expect(body.client_secret, 'expect embedded client_secret').toMatch(/^cs_(live|test)_/);

  await expect(page.locator('#kfco-ov')).toBeVisible({ timeout: 30000 });
  await expect(page.locator('#kfco-mount ' + STRIPE_IFRAME).first()).toBeVisible({ timeout: 30000 });
  expect(offsite).toEqual([]);

  await page.locator('#kfco-ov button[aria-label="Close checkout"]').click();
  await expect(page.locator('#kfco-ov')).toBeHidden();
});

test('account: services + upgrade checkouts mount embedded modal', async ({ page }) => {
  test.skip(!CUSTOMER.email, 'CUSTOMER_EMAIL/CUSTOMER_PASSWORD not set');
  await login(page);
  const offsite = offsiteGuard(page);
  await page.goto(BASE + '/account/plan', { waitUntil: 'domcontentloaded' });

  // --- DFY services (any unbought checkbox) ---
  const ck = page.locator('.svc-ck').first();
  if (await ck.count()) {
    await ck.check();
    const respP = page.waitForResponse((r) => r.url().includes('/account/services/checkout'), { timeout: 20000 });
    await page.locator('#buyServices').click();
    const body = await (await respP).json();
    expect(body.client_secret).toMatch(/^cs_(live|test)_/);
    await expect(page.locator('#kfco-mount ' + STRIPE_IFRAME).first()).toBeVisible({ timeout: 30000 });
    await page.locator('#kfco-ov button[aria-label="Close checkout"]').click();
    await expect(page.locator('#kfco-ov')).toBeHidden();
  } else {
    console.log('services: all owned — skipping');
  }

  // --- Landing → full upgrade (only rendered for landing templates) ---
  const up = page.locator('#upgradeBtn');
  if (await up.count()) {
    const respP = page.waitForResponse((r) => r.url().includes('/account/upgrade-full/checkout'), { timeout: 20000 });
    await up.click();
    const body = await (await respP).json();
    expect(body.client_secret).toMatch(/^cs_(live|test)_/);
    await expect(page.locator('#kfco-mount ' + STRIPE_IFRAME).first()).toBeVisible({ timeout: 30000 });
    await page.locator('#kfco-ov button[aria-label="Close checkout"]').click();
    await expect(page.locator('#kfco-ov')).toBeHidden();
  } else {
    console.log('upgrade: not a landing template — skipping');
  }
  expect(offsite).toEqual([]);
});

test('account: new-site checkout mounts embedded modal', async ({ page }) => {
  test.skip(!CUSTOMER.email, 'CUSTOMER_EMAIL/CUSTOMER_PASSWORD not set');
  await login(page);
  const offsite = offsiteGuard(page);
  await page.goto(BASE + '/account/templates?new=1', { waitUntil: 'domcontentloaded' });

  // Force the paid path (starter would provision free inline).
  const sel = page.locator('#nsPlan');
  if (await sel.count()) {
    const opts = await sel.locator('option').allTextContents();
    const paid = await sel.locator('option').evaluateAll(
      /** @param {HTMLOptionElement[]} els */
      (els) => {
        const opt = els.find((e) => e.value !== 'starter') || els[0];
        return opt ? opt.value : 'business';
      }
    );
    await sel.selectOption(paid);
    console.log('new-site plan:', paid, '| options:', opts.join(','));
  }

  page.on('dialog', (d) => d.accept()); // confirm() on the start button
  const respP = page.waitForResponse((r) => r.url().includes('/account/sites/checkout'), { timeout: 20000 });
  await page.locator('.new-site-tpl').first().click();
  const body = await (await respP).json();

  if (body.free) {
    test.skip(true, 'selected plan priced at 0 — free path (no checkout)');
  }
  expect(body.client_secret).toMatch(/^cs_(live|test)_/);
  await expect(page.locator('#kfco-mount ' + STRIPE_IFRAME).first()).toBeVisible({ timeout: 30000 });
  expect(offsite).toEqual([]);
  await page.locator('#kfco-ov button[aria-label="Close checkout"]').click();
  await expect(page.locator('#kfco-ov')).toBeHidden();
});
