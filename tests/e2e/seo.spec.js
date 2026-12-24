// @ts-check
/**
 * SEO builder surface e2e — the wizard's SEO step exists before the save
 * gate, carries title/description fields with live length counters, and
 * the suggestions button composes honest metadata from the business
 * facts the owner already typed.
 *
 *   FUNNEL_BASE=http://localhost:8080 npx playwright test tests/e2e/seo.spec.js --workers=1
 */
const { test, expect } = require('@playwright/test');

/**
 * Session CSRF hash — cookie-based protection, regenerate = false.
 * @param {import('@playwright/test').Page} page
 */
async function csrf(page) {
  const cookies = await page.context().cookies();
  const c = cookies.find((x) => x.name === 'csrf_cookie_name');
  return c ? decodeURIComponent(c.value) : '';
}

/**
 * Mint a draft, optionally seed content, open the builder.
 * @param {import('@playwright/test').Page} page
 * @param {string} slug
 * @param {object|null} [seed]
 */
async function startDraft(page, slug, seed = null) {
  let code = '';
  for (let attempt = 0; attempt < 2 && !code; attempt++) {
    await page.goto(`/templates/${slug}`);
    const [resp] = await Promise.all([
      page.waitForResponse(
        (r) => r.request().method() === 'POST'
          && (r.headers()['location'] || '').includes('/create/'),
        { timeout: 15000 }
      ).catch(() => null),
      page.locator('form[action="/create"] button[type="submit"], form[action="/create"] .glow-pulse').click(),
    ]);
    const m = ((resp && resp.headers()['location']) || '').match(/\/create\/([A-Za-z0-9]+)/);
    if (m) code = m[1];
  }
  expect(code).toBeTruthy();
  if (seed) {
    const res = await page.request.post(`/create/${code}/step`, {
      form: { content: JSON.stringify(seed), csrf_test_name: await csrf(page) },
    });
    expect(res.ok()).toBeTruthy();
  }
  await page.goto(`/create/${code}`);
  await expect(page.frameLocator('#cbFrame').locator('.t-nav')).toBeAttached({ timeout: 15000 });
  return { code };
}

/** Click Continue until the seo step is the active one. */
async function walkToSeoStep(page) {
  for (let i = 0; i < 12; i++) {
    const on = await page.locator('.cb-step.on').getAttribute('data-key');
    if (on === 'seo') return;
    if (on === 'basics') {
      // Continue is gated on a non-empty business name.
      const nameIn = page.locator('.cb-step.on input[data-path="brand.name"]');
      if ((await nameIn.inputValue()).trim() === '') {
        await nameIn.fill('E2E Test Biz');
      }
    }
    await page.locator('#cbNext').click();
    await page.waitForTimeout(150);
  }
  throw new Error('never reached the seo step');
}

test('wizard has an seo step before the save gate', async ({ page }) => {
  await startDraft(page, 'comfort-pro-full');
  const keys = await page.locator('.cb-step').evaluateAll(
    (els) => els.map((e) => e.getAttribute('data-key'))
  );
  expect(keys).toContain('seo');
  expect(keys.indexOf('seo')).toBeLessThan(keys.indexOf('save'));
});

test('seo step fields render with length counters', async ({ page }) => {
  await startDraft(page, 'comfort-pro-full');
  await walkToSeoStep(page);
  const step = page.locator('.cb-step.on');

  await expect(step.locator('input[data-path="seo.title"]')).toBeAttached();
  await expect(step.locator('textarea[data-path="seo.description"]')).toBeAttached();

  // Counter flips into the ideal range as the owner types.
  const title = step.locator('input[data-path="seo.title"]');
  await title.fill('x'.repeat(10));
  const counter = step.locator('.cb-count').first();
  await expect(counter).toContainText('10');
  await expect(counter).not.toHaveClass(/cb-count--ok/);
  await title.fill('x'.repeat(55));
  await expect(counter).toHaveClass(/cb-count--ok/);
});

test('suggestions compose from business facts and stay editable', async ({ page }) => {
  await startDraft(page, 'comfort-pro-full', {
    brand: { name: 'Metro HVAC', city: 'Plano, TX' },
    services: { items: [{ title: 'AC Repair', text: 'x' }] },
  });
  await walkToSeoStep(page);
  const step = page.locator('.cb-step.on');

  await step.locator('#cbSeoSuggest').click();
  const titleVal = await step.locator('input[data-path="seo.title"]').inputValue();
  const descVal = await step.locator('textarea[data-path="seo.description"]').inputValue();

  // Honest composition: service, city and business name — no superlatives.
  expect(titleVal).toContain('AC Repair');
  expect(titleVal).toContain('Metro HVAC');
  expect(titleVal.length).toBeGreaterThanOrEqual(25);
  expect(titleVal.length).toBeLessThanOrEqual(65);
  expect(descVal.toLowerCase()).not.toMatch(/#1|best in|guarantee/);
  expect(descVal.length).toBeGreaterThan(0);

  // Editable afterwards — it is a suggestion, not a lock.
  await step.locator('input[data-path="seo.title"]').fill('My own title, thanks');
  expect(await step.locator('input[data-path="seo.title"]').inputValue()).toBe('My own title, thanks');
});

test('seo values persist through the step save', async ({ page }) => {
  const { code } = await startDraft(page, 'comfort-pro-full');
  await walkToSeoStep(page);
  const step = page.locator('.cb-step.on');

  await step.locator('input[data-path="seo.title"]').fill('Persisted SEO title for e2e');
  // Wait for the autosave whose body carries the value.
  await Promise.all([
    page.waitForResponse(
      (r) => r.url().includes('/step') && r.request().method() === 'POST'
        && (r.request().postData() || '').includes('Persisted SEO title'),
      { timeout: 10000 }
    ),
    step.locator('textarea[data-path="seo.description"]').fill('trigger another save'),
  ]);

  // Reload the builder — the value must come back.
  await page.goto(`/create/${code}`);
  await walkToSeoStep(page);
  await expect(page.locator('.cb-step.on input[data-path="seo.title"]')).toHaveValue('Persisted SEO title for e2e');
});
