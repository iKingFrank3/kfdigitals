// @ts-check
/**
 * Funnel smoke — gallery → template → builder → pricing.
 * Works against any environment; no payment touches (Stripe stays mocked
 * by never clicking Pay & Go Live).
 */
const { test, expect } = require('@playwright/test');

test('gallery shows exact per-template prices', async ({ page }) => {
  await page.goto('/templates');
  await expect(page.locator('body')).toContainText('one-time');
});

test('template preview shows price and starts the builder', async ({ page }) => {
  await page.goto('/templates');
  const card = page.locator('a[href^="/templates/"]').first();
  await card.click();
  await expect(page.locator('body')).toContainText('one-time');
  await page.locator('button[type="submit"], .glow-pulse').click();
  await page.waitForURL(/\/create\/[A-Za-z0-9]+/);
  // Redirect is absolute (app.baseURL) — re-navigate relative to stay on FUNNEL_BASE.
  const code = page.url().match(/\/create\/([A-Za-z0-9]+)/)[1];
  await page.goto(`/create/${code}`);
  await expect(page.locator('body')).toContainText('business');
});

/**
 * Advance #cbNext until the given step key is active (or give up).
 * @param {import('@playwright/test').Page} page
 * @param {string} key
 */
async function stepTo(page, key) {
  for (let n = 0; n < 14; n++) {
    const cur = await page.locator('.cb-step.on').getAttribute('data-key').catch(() => null);
    if (cur === key) return true;
    if (cur === 'save') {
      // The save step emails a resume link — it needs a valid address
      // before it advances to launch. The clickwrap checkbox is required
      // (compliance) — the client blocks advancing without it.
      await page.locator('#cbEmail').fill('playwright-e2e@example.com');
      const cbTerms = page.locator('#cbTerms');
      if (await cbTerms.count()) await cbTerms.check();
      await page.locator('#cbNext').click();
      await page.waitForTimeout(1500); // doSave POSTs before show(i+1)
      continue;
    }
    await page.locator('#cbNext').click();
    await page.waitForTimeout(400);
  }
  return false;
}

test('engine builder reaches the launch step with a live quote', async ({ page }) => {
  await page.goto('/templates/torque');
  await page.locator('button[type="submit"], .glow-pulse').click();
  await page.waitForURL(/\/create\/[A-Za-z0-9]+/);
  const code = page.url().match(/\/create\/([A-Za-z0-9]+)/)[1];
  await page.goto(`/create/${code}`);

  // Walk the .cb-step rail to the launch step (plan picker + services + quote).
  expect(await stepTo(page, 'launch')).toBeTruthy();
  await expect(page.locator('.cb-step.on .cb-plan').first()).toBeVisible();

  // Picking a plan populates the live quote.
  await page.locator('.cb-step.on .cb-plan').last().click();
  await expect(page.locator('#cbQuote')).toContainText('$', { timeout: 10_000 });
});

test('launch step: plan and billing-cycle switches update the quote', async ({ page }) => {
  await page.goto('/templates/torque');
  await page.locator('button[type="submit"], .glow-pulse').click();
  await page.waitForURL(/\/create\/[A-Za-z0-9]+/);
  const code = page.url().match(/\/create\/([A-Za-z0-9]+)/)[1];
  await page.goto(`/create/${code}`);

  expect(await stepTo(page, 'launch')).toBeTruthy();
  // Last plan = paid monthly hosting (starter is free → yearly can't differ).
  await page.locator('.cb-step.on .cb-plan').last().click();
  await page.waitForTimeout(300);
  const monthly = await page.locator('#cbQuote').textContent();
  expect(monthly).toMatch(/\$\d/);

  // Yearly toggle re-prices (2 months free → different total).
  await page.locator('#cbCycle button[data-cy="yearly"]').click();
  await page.waitForTimeout(300);
  const yearly = await page.locator('#cbQuote').textContent();
  expect(yearly).toMatch(/\$\d/);
  expect(yearly).not.toBe(monthly);
});

test('expired / unknown draft codes show the expired page, not a crash', async ({ page }) => {
  const res = await page.goto('/create/doesnotexist123');
  expect(res.status()).toBe(410);
});
