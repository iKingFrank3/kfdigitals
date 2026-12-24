// @ts-check
/**
 * Checkout promo codes — customer-entered at /checkout/{code}.
 *
 * Coverage:
 *   1. Promo input renders on the order summary.
 *   2. A valid code applies → discount line + reduced "Due today" + badge.
 *   3. A garbage code → inline error, totals unchanged.
 *   4. Removing the promo reverts the totals.
 *   5. LIVE leg (FUNNEL_LIVE_PAYMENTS=1): completes a Stripe TEST-mode
 *      payment with the discount applied and verifies the draft goes
 *      paid via the webhook. Staging only — the .env there carries
 *      sk_test_/pk_test_ keys. Never run this leg against production.
 *      NOTE: Stripe's embedded checkout ships hcaptcha/human-security
 *      frames — headless card submits can be bot-challenged and hang.
 *      Run headed (`--headed`) or manually if the submit stalls.
 *
 * The promo code is NEVER hardcoded — mint one on the target env first:
 *   php spark promo:make --kind=percent_onetime --value=10
 * then pass it in:
 *   E2E_PROMO_CODE=KF-XXXXXXXXXX \
 *   FUNNEL_BASE=https://new.kfdigitals.com \
 *   npx playwright test checkout-promo --project=desktop --workers=1
 * Add FUNNEL_LIVE_PAYMENTS=1 for the paid leg.
 */
const { test, expect } = require('@playwright/test');

const BASE      = process.env.FUNNEL_BASE || 'http://localhost:8080';
const PROMO     = (process.env.E2E_PROMO_CODE || '').trim();
const LIVE_PAY  = process.env.FUNNEL_LIVE_PAYMENTS === '1';
const TEST_CARD = { number: '4242 4242 4242 4242', exp: '12 / 34', cvc: '123', zip: '90210' };

test.skip(!PROMO, 'Set E2E_PROMO_CODE to a code minted via `php spark promo:make` on the target env');

/**
 * Mint a fresh draft through the public funnel; returns its code.
 * @param {import('@playwright/test').Page} page
 */
async function mintDraft(page) {
  await page.goto(BASE + '/templates', { waitUntil: 'domcontentloaded' });
  await page.locator('a[href^="/templates/"]').first().click();
  await page.locator('button[type="submit"], .glow-pulse').click();
  await page.waitForURL(/\/create\/[A-Za-z0-9]+/, { timeout: 15000 });
  const code = (page.url().match(/\/create\/([A-Za-z0-9]+)/) || [])[1];
  expect(code, 'draft code in URL').toBeTruthy();
  return code;
}

/**
 * "Due today" value as a number (e.g. "$227.70" → 227.7).
 * @param {import('@playwright/test').Page} page
 */
async function dueToday(page) {
  const txt = await page.locator('span.text-2xl.font-bold.text-brand-300').textContent();
  return parseFloat((txt || '').replace(/[^0-9.]/g, '')) || 0;
}

test('promo: apply, reject, remove — all server-side', async ({ page }) => {
  const code = await mintDraft(page);
  await page.goto(BASE + '/checkout/' + code, { waitUntil: 'domcontentloaded' });

  // Input + apply button render in the order summary.
  await expect(page.locator('#promoIn')).toBeVisible();
  await expect(page.locator('#promoBtn')).toBeVisible();

  // Garbage code → inline error, totals unchanged.
  const before = await dueToday(page);
  await page.fill('#promoIn', 'KF-NOTAREAL1');
  await page.click('#promoBtn');
  await expect(page.locator('#promoNote')).toContainText('promo', { timeout: 10000 });
  expect(await dueToday(page)).toBeCloseTo(before, 2);

  // Valid code → reload → discount row + badge + lower total.
  await page.fill('#promoIn', PROMO);
  const applyRespP = page.waitForResponse(r => r.url().includes('/promo'), { timeout: 15000 });
  await page.click('#promoBtn');
  const applyResp = await applyRespP;
  expect(applyResp.status(), 'promo endpoint accepted the code').toBe(200);
  await expect(page.locator('#promoRm')).toBeVisible({ timeout: 15000 });
  const after = await dueToday(page);
  expect(after).toBeLessThan(before);

  // Remove → totals revert, input returns (only reappears after reload).
  await page.click('#promoRm');
  await expect(page.locator('#promoIn')).toBeVisible({ timeout: 15000 });
  expect(await dueToday(page)).toBeCloseTo(before, 2);
});

test('promo: paid checkout honors the discount (test-mode Stripe)', async ({ page }) => {
  test.skip(!LIVE_PAY, 'Set FUNNEL_LIVE_PAYMENTS=1 to run the paid leg (staging/test keys only)');
  test.setTimeout(120_000);

  const code = await mintDraft(page);
  await page.goto(BASE + '/checkout/' + code, { waitUntil: 'domcontentloaded' });

  // Apply the promo, then pay.
  await page.fill('#promoIn', PROMO);
  const applyRespP = page.waitForResponse(r => r.url().includes('/promo'), { timeout: 15000 });
  await page.click('#promoBtn');
  expect((await applyRespP).status(), 'promo endpoint accepted the code').toBe(200);
  await expect(page.locator('#promoRm')).toBeVisible({ timeout: 15000 });

  // Compliance gates: pay stays disabled until legal acceptance (and the
  // recurring-billing authorization, when present) are checked.
  await page.locator('#ckTerms').check();
  const billAuth = page.locator('#ckBillAuth');
  if (await billAuth.count()) await billAuth.check();
  await expect(page.locator('#payBtn')).toBeEnabled();

  await page.click('#payBtn');

  // Embedded checkout mounts in an iframe (or hosted-page fallback).
  // Target the INNER frame specifically — other stripe.com iframes
  // (controller, metrics) mount earlier and would resolve 'embed' too soon.
  const hosted = await Promise.race([
    page.waitForSelector('iframe[src*="embedded-checkout-inner"]', { timeout: 30000 }).then(() => 'embed'),
    page.waitForURL(/checkout\.stripe\.com/, { timeout: 30000 }).then(() => 'hosted'),
  ]).catch(() => null);
  expect(hosted, 'Stripe checkout mounted or redirected').toBeTruthy();

  if (hosted === 'embed') {
    // Inputs live inside Stripe's inner frame; the card fields only mount
    // after the Card accordion expands. click() auto-waits for the button.
    const frame = page.frameLocator('iframe[src*="embedded-checkout-inner"]').first();
    await frame.locator('[data-testid="card-accordion-item-button"]').click({ timeout: 30000 }).catch(() => {});
    await frame.locator('input[name="cardNumber"]').fill(TEST_CARD.number);
    await frame.locator('input[name="cardExpiry"]').fill(TEST_CARD.exp);
    await frame.locator('input[name="cardCvc"]').fill(TEST_CARD.cvc);
    // billingName/zip mount after the card accordion expands — waitFor
    // auto-polls instead of count() which races and skips the fill.
    await frame.locator('input[name="billingName"]').waitFor({ timeout: 15000 }).then(
      () => frame.locator('input[name="billingName"]').fill('E2E Promo Test'),
      () => {}
    );
    await frame.locator('input[name="billingPostalCode"]').waitFor({ timeout: 15000 }).then(
      () => frame.locator('input[name="billingPostalCode"]').fill(TEST_CARD.zip),
      () => {}
    );
    await frame.locator('[data-testid="hosted-payment-submit-button"]').click({ timeout: 30000 });
  } else {
    await page.locator('#cardNumber').fill(TEST_CARD.number);
    await page.locator('#cardExpiry').fill(TEST_CARD.exp);
    await page.locator('#cardCvc').fill(TEST_CARD.cvc);
    const zip = page.locator('#billingPostalCode');
    if (await zip.count()) await zip.fill(TEST_CARD.zip);
    await page.locator('button.SubmitButton, button[type="submit"]').last().click();
  }

  // Return to our success page, then the webhook marks the draft paid.
  await page.waitForURL(/\/checkout\/success/, { timeout: 30000 });
  const deadline = Date.now() + 30000;
  let status = '';
  while (Date.now() < deadline) {
    const r = await page.request.get(BASE + '/checkout/status/' + code);
    const j = await r.json().catch(() => ({}));
    status = j.status || '';
    if (status === 'paid') break;
    await page.waitForTimeout(2000);
  }
  expect(status, 'draft reached paid via webhook after test payment').toBe('paid');
});
