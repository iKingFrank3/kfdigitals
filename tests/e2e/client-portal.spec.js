// @ts-check
/**
 * Client portal smoke (production-safe — seeded draft, no payment).
 *
 * Requires a seeded draft on prod:
 *   code=e2eportal123 · access_code=KFE2E7X · passcode=123456 · promo=pct10_onetime
 *
 * NOTE: login is rate-limited (5/min per IP) — this spec makes only one
 * bad + one good attempt per project, then reuses the session. Don't add
 * extra login calls without spacing them out.
 *
 * Verifies: login page renders, wrong passcode is rejected, correct
 * credentials reach the dashboard, promo badge + plan cards + services
 * render, live quote shows the 10% discount, "Review & Pay" reaches the
 * itemized checkout with the promo line, and the session persists.
 *
 * Run: FUNNEL_BASE=https://kfdigitals.com npx playwright test client-portal --workers=1
 */
const { test, expect } = require('@playwright/test');

const BASE = process.env.FUNNEL_BASE || 'http://localhost:8080';
const ACCESS = 'KFE2E7X';
const PASS = '123456';

test('login page renders and rejects a wrong passcode', async ({ page }) => {
  await page.goto(BASE + '/my-site', { waitUntil: 'domcontentloaded' });
  await expect(page.locator('input[name="access_code"]')).toBeVisible();
  await expect(page.locator('input[name="passcode"]')).toBeVisible();

  await page.fill('input[name="access_code"]', ACCESS);
  await page.fill('input[name="passcode"]', '000000');
  await page.locator('#loginBtn').click();
  await expect(page.locator('#loginNote')).toContainText('incorrect', { timeout: 10000 });
  expect(page.url()).toContain('/my-site');
});

test('full journey: login → dashboard → promo quote → checkout', async ({ page }) => {
  await page.goto(BASE + '/my-site', { waitUntil: 'domcontentloaded' });
  await page.fill('input[name="access_code"]', ACCESS);
  await page.fill('input[name="passcode"]', PASS);
  await page.locator('#loginBtn').click();

  // Dashboard: preview, promo badge, plan cards, services, edit link
  await page.waitForURL('**/my-site/dashboard**', { timeout: 15000 });
  await expect(page.locator('iframe[title*="preview"]')).toBeVisible();
  await expect(page.locator('text=applied by your designer')).toBeVisible();
  await expect(page.locator('input[name="plan"]')).toHaveCount(3);
  await expect(page.locator('a:has-text("Edit the content")')).toBeVisible();

  // Live quote shows the 10% discount + totals
  await expect(page.locator('#quoteBox')).toContainText('Discount — 10% off', { timeout: 15000 });
  await expect(page.locator('#quoteBox')).toContainText('Due today');

  // Review & Pay → itemized checkout carries the promo
  await page.locator('#goBtn').click();
  await page.waitForURL('**/checkout/**', { timeout: 15000 });
  await expect(page.locator('body')).toContainText('Order summary');
  await expect(page.locator('body')).toContainText('10% off');

  // Session persists — straight back to the dashboard, no re-login
  await page.goto(BASE + '/my-site/dashboard', { waitUntil: 'domcontentloaded' });
  await expect(page.locator('input[name="plan"]')).toHaveCount(3);
});
