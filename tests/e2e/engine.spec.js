// @ts-check
/**
 * Engine funnel — manifest-driven HVAC pilot (Comfort Pro / Climate Luxe).
 * Covers: gallery cards, template frame render, builder start, autosave +
 * live-preview render endpoint, and the launch/quote step.
 * No payment touches — Stripe stays untriggered.
 *
 *   FUNNEL_BASE=http://localhost:8080 npx playwright test tests/e2e/engine.spec.js
 */
const { test, expect } = require('@playwright/test');

const SLUGS = [
  'comfort-pro', 'comfort-pro-full', 'climate-luxe', 'climate-luxe-full',
  'counsel', 'counsel-full',
  'torque', 'torque-full', 'mainstreet', 'mainstreet-full',
  'mercantile', 'mercantile-full', 'lexington', 'lexington-full',
  'opal', 'opal-full',
  'lumen', 'lumen-full', 'atelier', 'atelier-full',
];

/**
 * Mint a draft through the real template form; returns its code or null.
 * The 302's Location header carries the code — reading it avoids waiting
 * on the app's absolute (prod-domain) redirect to finish navigating.
 * @param {import('@playwright/test').Page} page
 * @param {string} slug
 */
async function mintDraftCode(page, slug) {
  for (let attempt = 0; attempt < 2; attempt++) {
    await page.goto(`/templates/${slug}`);
    const btn = page.locator('form[action="/create"] button[type="submit"], form[action="/create"] .glow-pulse');
    if ((await btn.count()) === 0) return null;
    const [resp] = await Promise.all([
      page.waitForResponse(
        (r) => r.request().method() === 'POST'
          && (r.headers()['location'] || '').includes('/create/'),
        { timeout: 15000 }
      ).catch(() => null),
      btn.first().click(),
    ]);
    const m = ((resp && resp.headers()['location']) || '').match(/\/create\/([A-Za-z0-9]+)/);
    if (m) return m[1]; // one retry shields the occasional php -S stall
  }
  return null;
}

/** Session CSRF hash — cookie-based protection, regenerate = false. */
async function csrf(page) {
  const cookies = await page.context().cookies();
  const c = cookies.find((x) => x.name === 'csrf_cookie_name');
  return c ? decodeURIComponent(c.value) : '';
}

test('gallery shows the HVAC pilot lineup', async ({ page }) => {
  await page.goto('/templates');
  await expect(page.locator('body')).toContainText('Comfort Pro');
  await expect(page.locator('body')).toContainText('Climate Luxe');
});

for (const slug of SLUGS) {
  test(`${slug}: frame renders engine markup`, async ({ page }) => {
    const res = await page.goto(`/templates/${slug}/frame`);
    expect(res && res.status()).toBe(200);
    // Engine docs carry data-section attributes + the template stylesheet.
    const html = await page.content();
    expect(html).toContain('data-section=');
    expect(html).toContain('site.css');
  });
}

test('engine builder: start → edit → autosave → live render', async ({ page }) => {
  const code = await mintDraftCode(page, 'comfort-pro');
  expect(code).toBeTruthy();
  await page.goto(`/create/${code}`);

  // Guided builder chrome: steps + preview iframe.
  await expect(page.locator('iframe')).toHaveCount(1);

  // Edit a schema field → autosave + preview re-render via /render.
  const nameInput = page.locator('input[data-path*="brand"], input[name="business_name"]').first();
  if (await nameInput.count()) {
    await nameInput.fill('Cascade Smoke HVAC');
    await nameInput.dispatchEvent('change');
  }

  // The render endpoint itself must answer with sanitized inner HTML.
  const token = await csrf(page);
  const render = await page.request.post(`/create/${code}/render`, {
    form: { content: JSON.stringify({ brand: { name: 'E2E Heating Co' } }), csrf_test_name: token },
  });
  expect(render.status()).toBe(200);
  const j = await render.json();
  expect(j.success).toBe(true);
  expect(j.html).toContain('data-section=');
});

test('engine builder: quote endpoint prices plan + services', async ({ page }) => {
  const code = await mintDraftCode(page, 'comfort-pro-full');
  expect(code).toBeTruthy();
  await page.goto(`/create/${code}`);

  const token = await csrf(page);
  const quote = await page.request.post(`/create/${code}/quote`, {
    form: {
      plan: 'business',
      billing_cycle: 'monthly',
      'services[]': 'dfy-content',
      csrf_test_name: token,
    },
  });
  expect(quote.status()).toBe(200);
  const q = await quote.json();
  expect(q.success).toBe(true);
  // business $29/mo + dfy-content $249 one-time + full-site template ($499).
  const cents = (Number((q.due_today || '').replace(/[^0-9.]/g, '')) || 0) * 100;
  expect(cents).toBeGreaterThanOrEqual(2900 + 24900 + 49900);
});

test('engine full-site preview serves sub-pages', async ({ page }) => {
  const res = await page.goto('/templates/comfort-pro-full/frame?page=services');
  expect(res && res.status()).toBe(200);
  const html = await page.content();
  expect(html).toContain('data-section=');
});

test('hero headline is clickable — not covered by the photo overlay', async ({ page }) => {
  await page.goto('/templates/comfort-pro/frame');
  const hit = await page.evaluate(() => {
    const h = document.querySelector('.t-hero-h');
    if (!h) return 'missing';
    const r = h.getBoundingClientRect();
    const el = document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2);
    return el && (el === h || h.contains(el)) ? 'hero' : el ? el.className : 'null';
  });
  expect(hit).toBe('hero');
});

test('chat pill opens the preview demo panel and replies', async ({ page }) => {
  await page.goto('/templates/comfort-pro/frame');
  await page.locator('[data-t="chat"]').click();
  const panel = page.locator('.t-chat-panel');
  await expect(panel).toBeVisible();
  await panel.locator('.t-chat-in').fill('What are your hours?');
  await panel.locator('.t-chat-send').click();
  await expect(panel.locator('.t-chat-msg').last()).toContainText('hours', { timeout: 3000 });
});

test('mobile burger toggles the nav menu', async ({ page }) => {
  await page.setViewportSize({ width: 380, height: 800 });
  await page.goto('/templates/comfort-pro-full/frame');
  const burger = page.locator('[data-t="navtoggle"]');
  await expect(burger).toBeVisible();
  await burger.click();
  await expect(page.locator('#tNavLinks')).toHaveClass(/t-nav-open/);
  await burger.click();
  await expect(page.locator('#tNavLinks')).not.toHaveClass(/t-nav-open/);
});

test('counsel builder shows team + faq steps and renders the preview', async ({ page }) => {
  const code = await mintDraftCode(page, 'counsel');
  expect(code).toBeTruthy();
  await page.goto(`/create/${code}`);

  // Counsel renders team + faq on the landing — the manifest must surface
  // both as builder steps (data-key on the step panels).
  const keys = await page.locator('.cb-step').evaluateAll((els) =>
    els.map((el) => el.getAttribute('data-key')));
  expect(keys).toContain('team');
  expect(keys).toContain('faq');

  // Blank drafts hide empty sections — seed content through the real
  // /step save so hero + team render in the preview iframe.
  const res = await page.request.post(`/create/${code}/step`, {
    form: {
      content: JSON.stringify({ hero: { headline: 'Counsel' }, team: { heading: 'Our team' } }),
      csrf_test_name: await csrf(page),
    },
  });
  expect(res.ok()).toBeTruthy();
  await page.reload();
  const frame = page.frameLocator('iframe').first();
  await expect(frame.locator('[data-section="hero"]')).toBeAttached({ timeout: 8000 });
  await expect(frame.locator('[data-section="team"]')).toBeAttached();
});

test('contact form shows success via the delegated site handler', async ({ page }) => {
  await page.goto('/templates/comfort-pro-full/frame?page=contact');
  const form = page.locator('[data-t-quote]');
  await form.locator('input[name="name"]').fill('E2E Tester');
  await form.locator('input[name="email"]').fill('e2e@example.com');
  await form.locator('button[type="submit"]').click();
  await expect(form.locator('.t-form-done')).toBeVisible();
});

// Every full-site slug plus the opal/lumen landings: the booking CTA on a
// draft preview must open the site-wide modal and walk the real picker —
// service chip → date + demo slots → details → done. Preview mode never
// hits the network or persists. Slugs whose presets have no book-labelled
// CTA still assert the modal markup exists — the trigger is label-driven.
for (const slug of [...SLUGS.filter((s) => s.endsWith('-full')), 'opal', 'lumen']) {
  test(`${slug}: booking CTA opens the picker and submits`, async ({ page }) => {
    const code = await mintDraftCode(page, slug);
    test.skip(!code, `${slug} has no templates row on this environment`);
    // Blank drafts render no CTAs — seed a book-labelled hero CTA through
    // the real /step save so the trigger exists to exercise.
    const res = await page.request.post(`/create/${code}/step`, {
      form: {
        content: JSON.stringify({
          hero: { headline: 'E2E Co', primary_cta: { label: 'Book a visit', url: '#book' } },
        }),
        csrf_test_name: await csrf(page),
      },
    });
    expect(res.ok()).toBeTruthy();

    const res2 = await page.goto(`/create/${code}/preview`);
    expect(res2 && res2.status()).toBe(200);

    const modal = page.locator('[data-t-modal="book"]');
    await expect(modal).toBeAttached();

    // Target the seeded hero CTA by its exact label — NOT plain .first().
    // Themes like opal/lumen render a structural "Book Now" in the nav,
    // which precedes the hero CTA in DOM order and is hidden behind the
    // burger on mobile: clicking it waits for actionability forever.
    const cta = page.locator('[data-t-book]', { hasText: 'Book a visit' }).first();
    test.skip((await cta.count()) === 0, `${slug} does not render the seeded hero CTA`);

    await cta.click();
    await expect(modal).toBeVisible();

    // Step 1 — pick a service chip → when step.
    await modal.locator('.t-bk-chip').first().click();
    const when = modal.locator('[data-bk-step="when"]');
    await expect(when).toBeVisible();

    // Step 2 — pick a date; preview renders deterministic demo slots.
    const dateInput = when.locator('[data-bk-date]');
    await dateInput.fill('2099-01-15');
    await dateInput.dispatchEvent('change');
    const slot = when.locator('.t-bk-slot').first();
    await expect(slot).toBeVisible({ timeout: 5000 });
    await slot.click();

    // Step 3 — details → demo done (preview never persists).
    const form = modal.locator('form[data-bk-form]');
    await expect(form).toBeVisible();
    await form.locator('[name="name"]').fill('E2E Prospect');
    await form.locator('[name="phone"]').fill('555-0142'); // required
    await form.locator('[data-bk-submit]').click();
    await expect(modal.locator('[data-bk-step="done"]')).toBeVisible();
    await expect(modal.locator('[data-bk-done-msg]')).toContainText('Preview');

    await page.keyboard.press('Escape');
    await expect(modal).toBeHidden();
  });
}
