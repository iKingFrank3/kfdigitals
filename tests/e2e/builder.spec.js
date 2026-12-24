// @ts-check
/**
 * Engine builder UI regression — the tests that would have caught the
 * "preview doesn't update" bugs: brand fields paint nav/footer (chrome
 * outside <main>), palette paints the body --c-* vars, and hero edits
 * land in <main>. Drives the real /create/{code} UI, not the endpoints.
 *
 *   FUNNEL_BASE=http://localhost:8080 npx playwright test tests/e2e/builder.spec.js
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
 * Mint a draft and open the builder.
 *
 * Drafts start BLANK by design (demo isolation): no preset content is
 * seeded, so the preview chrome (.t-nav) renders but <main> has no
 * sections until the user types. Pass `seed` — a content-v2 fragment
 * posted through the real /step save — when a test needs pre-existing
 * sections in the frame.
 * @param {import('@playwright/test').Page} page
 * @param {string} slug
 * @param {object|null} [seed]
 */
async function startDraft(page, slug, seed = null) {
  let code = '';
  // The 302's Location header carries the code — read it instead of
  // waiting on the app's absolute (prod-domain) redirect to navigate.
  // One retry shields the occasional php -S stall.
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
  const frame = page.frameLocator('#cbFrame');
  // Attached, not visible: mobile breakpoints hide the header behind the
  // burger — the markup proves the frame rendered regardless.
  await expect(frame.locator('.t-nav')).toBeAttached({ timeout: 15000 });
  return { code, frame };
}

test('step 1 basics update nav, footer and hero chrome in the preview', async ({ page }) => {
  // hero.headline seed → the hero section renders so brand.city lands in it.
  const { frame } = await startDraft(page, 'comfort-pro-full', { hero: { headline: 'We fix it' } });
  const step = page.locator('.cb-step.on');

  await step.locator('input[data-path="brand.name"]').fill('E2E Plumbing Co');
  await expect(frame.locator('.t-nav-name')).toHaveText('E2E Plumbing Co', { timeout: 10000 });
  await expect(frame.locator('.t-foot-brand')).toHaveText('E2E Plumbing Co');

  await step.locator('input[data-path="brand.city"]').fill('Plano, TX');
  await expect(frame.locator('.t-hero-city').first()).toContainText('Plano, TX', { timeout: 10000 });
});

test('palette click repaints the preview in place and persists', async ({ page }) => {
  const { frame } = await startDraft(page, 'comfort-pro');

  const bgBefore = await frame.locator('body').evaluate(
    (el) => getComputedStyle(el).getPropertyValue('--c-bg').trim()
  );

  // Reach the look step (palettes are hidden while step 0 is active).
  await toStep(page, 'look');

  // Click a palette that isn't currently selected.
  const other = page.locator('.cb-pal:not(.on)').first();
  await other.click();
  await expect(async () => {
    const bg = await frame.locator('body').evaluate(
      (el) => getComputedStyle(el).getPropertyValue('--c-bg').trim()
    );
    expect(bg).not.toBe(bgBefore);
  }).toPass({ timeout: 10000 });

  // Palette choice survives a full reload of the builder.
  await page.reload();
  const frame2 = page.frameLocator('#cbFrame');
  await expect(frame2.locator('.t-nav')).toBeAttached({ timeout: 15000 });
  const bgAfter = await frame2.locator('body').evaluate(
    (el) => getComputedStyle(el).getPropertyValue('--c-bg').trim()
  );
  expect(bgAfter).not.toBe(bgBefore);
});

test('hero step edits headline live in the preview', async ({ page }) => {
  const { frame } = await startDraft(page, 'comfort-pro');

  // Walk to the hero step.
  await toStep(page, 'hero');
  const headline = page.locator('input[data-path="hero.headline"], textarea[data-path="hero.headline"]').first();
  await headline.fill('Ice-cold AC, fixed today');
  await expect(frame.locator('.t-hero-h')).toContainText('Ice-cold AC, fixed today', { timeout: 10000 });
});

test('preview stylesheet is cache-busted', async ({ page }) => {
  const { frame } = await startDraft(page, 'comfort-pro');
  const href = await frame.locator('head link[href*="site.css"]').getAttribute('href');
  expect(href).toMatch(/site\.css\?v=\d+/);
});

/** Advance the builder `n` steps with the Continue button. */
async function next(page, n = 1) {
  for (let k = 0; k < n; k++) await page.locator('#cbNext').click();
}
/**
 * Walk to the step with the given data-key, filling the basics
 * business-name gate when blank. Key-based so inserted steps
 * (e.g. the seo step) never shift the tests.
 */
async function toStep(page, key) {
  for (let k = 0; k < 14; k++) {
    const on = await page.locator('.cb-step.on').getAttribute('data-key');
    if (on === key) return;
    if (on === 'basics') {
      const nameIn = page.locator('.cb-step.on input[data-path="brand.name"]');
      if (await nameIn.count() && (await nameIn.inputValue()).trim() === '') {
        await nameIn.fill('E2E Test Biz');
      }
    }
    await page.locator('#cbNext').click();
    await page.waitForTimeout(120);
  }
  throw new Error('never reached step ' + key);
}
/** scrollY inside the preview iframe (same-origin). */
async function frameScroll(page) {
  const h = await page.locator('#cbFrame').elementHandle();
  const f = await h.contentFrame();
  return f.evaluate(() => window.scrollY);
}
/** Reach the launch step: fill the save-step email gate on the way. */
async function toLaunch(page) {
  await toStep(page, 'save');
  await page.locator('#cbEmail').fill('e2e@example.com');
  // Required clickwrap (compliance) — the client blocks advancing without it.
  const cbTerms = page.locator('#cbTerms');
  if (await cbTerms.count()) await cbTerms.check();
  await page.locator('#cbNext').click();
  await expect(page.locator('.cb-step.on')).toHaveAttribute('data-key', 'launch');
}

test('tagline lives in the contact step and the preview aims at the footer', async ({ page }) => {
  // Preview pane is display:none below 900px — scroll asserts are desktop-only.
  const canScroll = (page.viewportSize()?.width || 1280) > 900;
  const { frame } = await startDraft(page, 'comfort-pro');

  await toStep(page, 'contact');

  const tagline = page.locator('.cb-step.on input[data-path="brand.tagline"]');
  await expect(tagline).toHaveCount(1);
  await tagline.fill('Pipes fixed right, the first time');
  await expect(frame.locator('.t-foot-tagline')).toContainText('Pipes fixed right', { timeout: 10000 });

  // Footer scrolled into view by the step target (desktop — pane hidden on mobile).
  if (canScroll) {
    await expect(async () => {
      const top = await frame.locator('.t-foot').evaluate(
        (el) => el.getBoundingClientRect().top
      );
      expect(top).toBeLessThan(700);
    }).toPass({ timeout: 8000 });
  }
});

test('step changes drive the preview across pages; typing never scrolls it', async ({ page }) => {
  test.setTimeout(60000); // longest multi-navigation test in the spec
  // Preview pane is display:none below 900px — scroll asserts are desktop-only.
  const canScroll = (page.viewportSize()?.width || 1280) > 900;
  // Seed the sections this test scrolls to — blank drafts hide them.
  const { frame } = await startDraft(page, 'comfort-pro-full', {
    hero: { headline: 'We fix it' },
    services: { heading: 'Services' },
    faq: { heading: 'Questions' },
  });

  // hero(2) → services(3) on the home page: section scrolls into view.
  await toStep(page, 'services');
  if (canScroll) {
    await expect(async () => {
      const top = await frame.locator('[data-section="services"]').evaluate(
        (el) => el.getBoundingClientRect().top
      );
      expect(top).toBeGreaterThanOrEqual(-5);
      expect(top).toBeLessThan(600);
    }).toPass({ timeout: 8000 });
  }

  // Typing re-renders but must NOT move the user's scroll position.
  if (canScroll) {
    const y1 = await frameScroll(page);
    await page.locator('.cb-step.on input[data-path="services.heading"]').fill('We fix it fast');
    await page.waitForTimeout(2200); // debounce + render round-trip
    expect(await frameScroll(page)).toBeCloseTo(y1, 1);
  }

  // faq(6) only exists on the About PAGE — pill + frame follow it.
  await toStep(page, 'faq');
  await expect(page.locator('#cbPages button.on')).toHaveAttribute('data-slug', 'about', { timeout: 8000 });
  // Attached, not visible: the pane is display:none on mobile, and
  // below-the-fold sections are hidden pre-scroll on desktop.
  await expect(frame.locator('[data-section="faq"]')).toBeAttached({ timeout: 10000 });

  // Manual pill navigation still works — back to Home. The pills live in
  // .cb-right (display:none on mobile), so this part is desktop-only.
  if (canScroll) {
    const homeLoaded = page.locator('#cbFrame').evaluate((el) => new Promise((res) => {
      const t = setTimeout(() => res(true), 15000);
      el.addEventListener('load', () => { clearTimeout(t); res(true); }, { once: true });
    }));
    await page.locator('#cbPages button[data-slug=""]').click();
    await expect(page.locator('#cbPages button.on')).toHaveAttribute('data-slug', '');
    await homeLoaded;
    await expect(frame.locator('[data-section="hero"]')).toBeAttached({ timeout: 10000 });
  }
});

test('launch step scrolls, prices itemize, and the address box follows the plan', async ({ page }) => {
  const { code } = await startDraft(page, 'comfort-pro');

  // comfort-pro: launch is index 8 (… contact(6) save(7) launch(8)).
  await toLaunch(page);

  // The slide itself must scroll — the missing min-height:0 bug clipped it.
  const scrollable = await page.locator('#cbBody').evaluate((el) => {
    el.scrollTop = 400;
    return el.scrollTop > 0;
  });
  expect(scrollable).toBe(true);

  // Starter (default): path-style address. The host shown is app.baseURL's
  // (which differs from the local page URL), so read it off the prefix.
  await expect(page.locator('#cbAddrPre')).not.toHaveText('');
  const host = ((await page.locator('#cbAddrPre').textContent()) || '').replace(/\/$/, '');
  await expect(page.locator('#cbAMode')).toBeHidden();

  // Business: subdomain suffix + the own-domain toggle appears.
  await page.locator('.cb-plan[data-plan="business"]').click();
  await expect(page.locator('#cbAddrSuf')).toHaveText('.' + host);
  await expect(page.locator('#cbAMode')).toBeVisible();
  await expect(page.locator('#cbQuote')).toContainText('Due today');

  // "I have my own domain" → domain input, no suffix, no availability probe.
  await page.locator('#cbAMode button[data-am="domain"]').click();
  await expect(page.locator('#cbAddrSuf')).toHaveText('');
  await expect(page.locator('#cbAddr')).toHaveAttribute('placeholder', 'yourbusiness.com');
  await page.locator('#cbAddr').fill('acme-hvac.com');
  await expect(page.locator('#cbAddrStat')).toContainText('valid domain', { timeout: 5000 });
  // …but a bad domain is called out.
  await page.locator('#cbAddr').fill('notadomain');
  await expect(page.locator('#cbAddrStat')).toContainText('full domain', { timeout: 5000 });

  // Back to subdomain mode → live availability probe.
  await page.locator('#cbAMode button[data-am="sub"]').click();
  await page.locator('#cbAddr').fill('e2e-' + code.toLowerCase());
  await expect(page.locator('#cbAddrStat')).toContainText('Available', { timeout: 8000 });

  // Pro: domain input, no subdomain suffix, toggle gone.
  await page.locator('.cb-plan[data-plan="pro"]').click();
  await expect(page.locator('#cbAMode')).toBeHidden();
  await expect(page.locator('#cbAddrSuf')).toHaveText('');
  await expect(page.locator('#cbAddr')).toHaveAttribute('placeholder', 'yourbusiness.com');
});

test('launch validates before checkout and remembers selections after reload', async ({ page }) => {
  const { code } = await startDraft(page, 'comfort-pro');
  await toLaunch(page);

  // Empty address on Starter → inline error, no navigation.
  await page.locator('#cbNext').click();
  await expect(page.locator('#cbLaunchErr')).toContainText('Pick a web address', { timeout: 8000 });
  expect(page.url()).toContain('/create/');

  // Pick Business + type a handle → soft-saved in the background.
  await page.locator('.cb-plan[data-plan="business"]').click();
  await page.locator('#cbAddr').fill('e2e-' + code.toLowerCase());
  await page.locator('#cbCycle button[data-cy="yearly"]').click();
  const addrReq = page.waitForRequest((r) => r.url().endsWith('/address'), { timeout: 8000 });
  await (await addrReq).response(); // persist POST committed

  // Reload → same selections restored.
  await page.reload();
  const frame2 = page.frameLocator('#cbFrame');
  await expect(frame2.locator('.t-nav')).toBeAttached({ timeout: 15000 });
  await toLaunch(page);
  await expect(page.locator('.cb-plan[data-plan="business"]')).toHaveClass(/on/);
  await expect(page.locator('#cbAddr')).toHaveValue('e2e-' + code.toLowerCase());
  await expect(page.locator('#cbCycle button[data-cy="yearly"]')).toHaveClass(/on/);
});

test('status starts honest and repeater re-adds a row after removing the last one', async ({ page }) => {
  const { code } = await startDraft(page, 'comfort-pro');

  // Nothing saved yet — the pill must say Draft, not Autosaved.
  await expect(page.locator('#cbStatus')).toHaveText('Draft');

  await toStep(page, 'services');
  const items = page.locator('.cb-items').first();
  const rows = items.locator(':scope > .cb-item');
  await expect(rows).toHaveCount(1);

  // Remove the only row, then +Add — this used to throw cloning a
  // nonexistent last row, leaving the VA with a dead button.
  await rows.first().locator('[data-rm]').click();
  await expect(rows).toHaveCount(0);
  await items.locator('.cb-add').click();
  await expect(rows).toHaveCount(1);

  // Wait on the /step POST whose body carries the title — an earlier
  // queued save's response can resolve first and lose the race.
  const titleSave = page.waitForResponse(
    (r) => r.request().method() === 'POST' && r.url().endsWith('/step')
        && (r.request().postData() || '').includes('E2E Brake Job'),
    { timeout: 10000 }
  );
  await items.locator('input[data-path="services.items.0.title"]').fill('E2E Brake Job');
  await titleSave;
  await expect(page.locator('#cbStatus')).toHaveText('Autosaved', { timeout: 10000 });

  // …and the re-added row survives a full reload of the builder.
  await page.reload();
  await page.frameLocator('#cbFrame').locator('.t-nav')
    .waitFor({ state: 'attached', timeout: 15000 });
  await toStep(page, 'services');
  await expect(page.locator('input[data-path="services.items.0.title"]')).toHaveValue('E2E Brake Job');
  expect(code).toBeTruthy();
});

test('hero CTA /shop link resolves inside the preview', async ({ page }) => {
  const { frame } = await startDraft(page, 'mercantile-full');
  await toStep(page, 'hero');
  const step = page.locator('.cb-step.on');

  await step.locator('input[data-path="hero.primary_cta.label"]').fill('Shop the collection');
  await step.locator('input[data-path="hero.primary_cta.url"]').fill('/shop');

  // In preview mode the manifest page link must become ?page=shop —
  // otherwise it 404s at kfdigitals.com/shop.
  await expect(frame.locator('.t-hero-ctas a').first())
    .toHaveAttribute('href', '?page=shop', { timeout: 10000 });
});

test('service icon is a dropdown of the built-in set and updates the preview', async ({ page }) => {
  const { code, frame } = await startDraft(page, 'comfort-pro');
  await toStep(page, 'services');

  const sel = page.locator('select[data-path="services.items.0.icon"]');
  await expect(sel).toBeVisible();
  // Built-in icon set (key → glyph) rendered as options, plus the Auto choice.
  await expect(sel.locator('option')).toHaveCount(21); // 20 ICONS + Auto
  await expect(sel.locator('option[value="bolt"]')).toHaveCount(1);

  // Pick a glyph → autosave → preview card shows it. The card only renders
  // with a title (blank drafts hide empty items), so fill that first, then
  // force an immediate save (cbNext fires save() synchronously) and wait on
  // the response of a /step POST dispatched AFTER the change.
  await page.locator('input[data-path="services.items.0.title"]').fill('E2E Brake Job');
  await sel.selectOption('bolt');
  const saveReq = page.waitForRequest((r) => r.url().endsWith('/step'), { timeout: 8000 });
  await page.locator('#cbNext').click();
  await (await saveReq).response();
  await expect(frame.locator('.t-card-ico').first()).toHaveText('⚡', { timeout: 8000 });

  // …and it survives a reload.
  await page.reload();
  await expect(page.frameLocator('#cbFrame').locator('.t-nav')).toBeAttached({ timeout: 15000 });
  await toStep(page, 'services');
  await expect(page.locator('select[data-path="services.items.0.icon"]')).toHaveValue('bolt');
  expect(code).toBeTruthy();
});

test('builder only asks for fields the selected template renders', async ({ page }) => {
  await startDraft(page, 'climate-luxe');
  await toStep(page, 'services'); // climate-luxe uses the 'list' variant (no icons)

  // Item rows render, but there is no icon select for this variant.
  await expect(page.locator('input[data-path="services.items.0.title"]')).toBeVisible();
  await expect(page.locator('textarea[data-path="services.items.0.text"]')).toBeVisible();
  await expect(page.locator('select[data-path="services.items.0.icon"]')).toHaveCount(0);

  // Inputs don't stretch the full panel.
  const box = await page.locator('.cb-step.on .cb-input').first().boundingBox();
  expect(box && box.width).toBeLessThanOrEqual(360);
});

test('home link asks before leaving the builder', async ({ page }) => {
  await startDraft(page, 'comfort-pro');

  // Clicking Home opens the prompt instead of navigating.
  await page.locator('#cbHome').click();
  await expect(page.locator('#cbExit')).toBeVisible();
  expect(page.url()).toContain('/create/');

  // Keep building → modal closes, still in the builder.
  await page.locator('#cbExitStay').click();
  await expect(page.locator('#cbExit')).toBeHidden();
  expect(page.url()).toContain('/create/');

  // Save my progress → modal closes and lands on the Save step.
  await page.locator('#cbHome').click();
  await page.locator('#cbExitSave').click();
  await expect(page.locator('#cbExit')).toBeHidden();
  await expect(page.locator('.cb-step.on')).toHaveAttribute('data-key', 'save');

  // Leave anyway → actually navigates home.
  await page.locator('#cbHome').click();
  await page.locator('#cbExitLeave').click();
  await page.waitForURL((u) => !u.pathname.startsWith('/create/'));
});
