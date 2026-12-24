// @ts-check
/**
 * Custom-design request smoke (production-safe — no payment submitted).
 *
 * Verifies: CTAs render on all three surfaces, /custom renders, a free
 * request submits (creates one custom_requests row — cleanup SQL in the
 * report), and the deposit path returns a client_secret and mounts the
 * embedded Stripe checkout on our origin.
 *
 * Run: FUNNEL_BASE=https://kfdigitals.com npx playwright test custom-request --workers=1
 */
const { test, expect } = require('@playwright/test');

const BASE = process.env.FUNNEL_BASE || 'http://localhost:8080';
const TEST_EMAIL = 'e2e-custom@kfdigitals.com';
const STRIPE_IFRAME = 'iframe[src*="stripe.com"], iframe[name^="__privateStripeFrame"]';

test('CTAs render on home, gallery, and template pages', async ({ page }) => {
  await page.goto(BASE + '/', { waitUntil: 'domcontentloaded' });
  await expect(page.locator('a[href="/custom"]').first()).toBeVisible();

  await page.goto(BASE + '/templates', { waitUntil: 'domcontentloaded' });
  await expect(page.locator('a[href="/custom"]').first()).toBeVisible();

  await page.goto(BASE + '/templates/torque', { waitUntil: 'domcontentloaded' });
  await expect(page.locator('a[href="/custom"]').first()).toBeVisible();
});

test('/custom renders the brief form with all three payment options', async ({ page }) => {
  await page.goto(BASE + '/custom', { waitUntil: 'domcontentloaded' });
  await expect(page.locator('#reqForm')).toBeVisible();
  await expect(page.locator('input[name="name"]')).toBeVisible();
  await expect(page.locator('input[name="website"]')).toBeHidden(); // honeypot
  await expect(page.locator('input[name="pay_option"]')).toHaveCount(3);
  await expect(page.locator('#btnLabel')).toContainText('Free');
});

test('free request submits and confirms', async ({ page }) => {
  await page.goto(BASE + '/custom', { waitUntil: 'domcontentloaded' });
  await page.fill('input[name="name"]', 'E2E Smoke');
  await page.fill('input[name="email"]', TEST_EMAIL);
  await page.fill('input[name="business"]', 'E2E Smoke Co');
  await page.fill('textarea[name="details"]', 'Playwright smoke test — safe to delete.');

  const respP = page.waitForResponse((r) => r.url().includes('/custom/request'), { timeout: 15000 });
  await page.locator('#reqBtn').click();
  const body = await (await respP).json();
  expect(body.success).toBeTruthy();
  expect(body.client_secret ?? null).toBeNull();
  await expect(page.locator('#reqCard')).toContainText('Request received', { timeout: 10000 });
});

test('deposit option returns client_secret and mounts embedded checkout on-site', async ({ page }) => {
  /** @type {string[]} */
  const offsite = [];
  page.on('framenavigated', (f) => {
    if (f === page.mainFrame() && f.url().includes('stripe.com')) offsite.push(f.url());
  });

  await page.goto(BASE + '/custom', { waitUntil: 'domcontentloaded' });
  await page.fill('input[name="name"]', 'E2E Smoke');
  await page.fill('input[name="email"]', TEST_EMAIL);
  await page.locator('label:has(input[name="pay_option"][value="deposit"])').click();
  await expect(page.locator('#btnLabel')).toContainText('$199');

  const respP = page.waitForResponse((r) => r.url().includes('/custom/request'), { timeout: 20000 });
  await page.locator('#reqBtn').click();
  const body = await (await respP).json();

  expect(body.success).toBeTruthy();
  expect(body.client_secret, 'embedded checkout client_secret').toMatch(/^cs_(live|test)_/);
  expect(body.checkout_url ?? null).toBeNull();

  await expect(page.locator('#ckWrap')).toBeVisible({ timeout: 30000 });
  await expect(page.locator('#ckMount ' + STRIPE_IFRAME).first()).toBeVisible({ timeout: 30000 });
  expect(page.url()).toContain('/custom');
  expect(offsite).toEqual([]);

  // Back button tears it down.
  await page.locator('#ckBack').click();
  await expect(page.locator('#ckWrap')).toBeHidden();
  await expect(page.locator('#reqForm')).toBeVisible();
});
