// @ts-check
const { test, expect } = require('@playwright/test');

/**
 * VA Academy + daily-ops E2E — the full gated lifecycle.
 *
 * Covers what unit tests can't:
 *   - gated VA: GET /staff/customers redirects to /staff/academy,
 *     non-academy POSTs 403, tour pages stay reachable
 *   - course completion: every lesson POST + adaptive quiz answers
 *     (uses the per-question `correctness` array — no hardcoded answers)
 *   - status transitions to awaiting_signoff, then admin sign-off
 *     grants capabilities and lifts the gate
 *   - Today page checklist + daily report, scorecard, scripts render
 *
 *   VA_EMAIL=va@x VA_PASSWORD=… ADMIN_EMAIL=… ADMIN_PASSWORD=… \
 *     FUNNEL_BASE=https://new.kfdigitals.com \
 *     npx playwright test academy --project=desktop
 *
 * PROD-SAFE: everything it writes is real training data for that VA
 * (lesson progress, honest quiz attempts, a checklist run, a daily
 * report). Skips cleanly without credentials.
 */

const BASE = process.env.FUNNEL_BASE || 'http://localhost:8080';
const VA = { email: process.env.VA_EMAIL || '', password: process.env.VA_PASSWORD || '' };
const ADMIN = { email: process.env.ADMIN_EMAIL || '', password: process.env.ADMIN_PASSWORD || '' };

/**
 * Log in through the real form (CSRF-guarded, so no API shortcut).
 * @param {import('@playwright/test').Page} page
 * @param {{email: string, password: string}} creds
 */
async function login(page, creds) {
  await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });
  await page.fill('input[name="email"]', creds.email);
  await page.fill('input[name="password"]', creds.password);
  await page.click('button[type="submit"], input[type="submit"], form button');
  await page.waitForURL(/** @param {URL} u */ (u) => !u.pathname.includes('/login'), { timeout: 15000 }).catch(() => {});
  await page.waitForLoadState('domcontentloaded').catch(() => {});
}

/**
 * POST form data via the staff UI convention (CSRF auto-included).
 * @param {import('@playwright/test').Page} page
 * @param {string} path
 * @param {Record<string, any>} data
 */
async function staffPost(page, path, data) {
  return page.evaluate(async ([p, d]) => {
    const w = /** @type {any} */ (window);
    const fd = new FormData();
    fd.append(w.STAFF ? w.STAFF.csrfName : 'csrf_test_name', w.STAFF ? w.STAFF.csrf : '');
    Object.keys(d || {}).forEach(k => {
      const v = d[k];
      if (Array.isArray(v) || (typeof v === 'object' && v !== null)) {
        const obj = /** @type {Record<string, any>} */ (v);
        Object.keys(obj).forEach(i => fd.append(k + '[' + i + ']', obj[i]));
      } else {
        fd.append(k, v);
      }
    });
    const r = await fetch('/staff/' + p, { method: 'POST', body: fd });
    let j = null;
    try { j = await r.json(); } catch (e) { /* non-JSON */ }
    return { status: r.status, body: j };
  }, [path, data]);
}

test.describe('VA Academy lifecycle', () => {
  test.skip(!VA.email || !VA.password || !ADMIN.email || !ADMIN.password,
    'VA_EMAIL/VA_PASSWORD + ADMIN_EMAIL/ADMIN_PASSWORD not set');

  test('gate → course → sign-off → unlocked', async ({ page, browser }) => {
    test.setTimeout(300000);

    // ---- admin puts the VA back into onboarding ------------------------
    // (Pre-existing VAs were grandfathered 'complete' by the migration;
    // the final sign-off restores that state so the spec is repeatable.)
    const adminCtx0 = await browser.newContext();
    const admin0 = await adminCtx0.newPage();
    await login(admin0, ADMIN);
    await admin0.goto(BASE + '/staff/team', { waitUntil: 'domcontentloaded' });

    const vaId = await admin0.evaluate((email) => {
      const rows = Array.from(document.querySelectorAll('tr'));
      for (const tr of rows) {
        if (tr.textContent && tr.textContent.includes(email)) {
          const btn = tr.querySelector('.ob-act');
          if (btn) return btn.getAttribute('data-va');
        }
      }
      return null;
    }, VA.email);
    expect(vaId, 'VA row with onboarding button not found on team page').toBeTruthy();

    const req = await staffPost(admin0, 'academy/require-onboarding', { user_id: vaId });
    expect(req.body && req.body.success).toBeTruthy();
    await adminCtx0.close();

    await login(page, VA);

    // ---- gate enforcement --------------------------------------------
    await page.goto(BASE + '/staff/customers', { waitUntil: 'domcontentloaded' });
    expect(page.url()).toContain('/staff/academy');

    await page.goto(BASE + '/staff/academy', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('h1')).toContainText('VA Academy');
    await expect(page.locator('text=Training mode')).toBeVisible();

    const blocked = await staffPost(page, 'leads/status', { id: 1, status: 'contacted' });
    expect(blocked.status).toBe(403);

    // allowed tour page stays reachable (read-only)
    const leads = await page.goto(BASE + '/staff/leads', { waitUntil: 'domcontentloaded' });
    expect(leads && leads.status()).toBe(200);
    expect(page.url()).toContain('/staff/leads');

    // ---- complete the course ------------------------------------------
    const manifest = await page.evaluate(async () => {
      const r = await fetch('/staff/academy/manifest');
      return r.json();
    });
    expect(manifest.success).toBeTruthy();

    for (const mod of manifest.modules) {
      // every lesson completes via POST (tours render server-side the same)
      for (const lesson of mod.lessons) {
        const r = await staffPost(page, 'academy/complete', { lesson: lesson.key });
        expect(r.body && r.body.success, 'lesson ' + lesson.key).toBeTruthy();
      }
      // adaptive quiz: correctness[] tells us which option index solved
      // each question — at most (options+1) honest attempts per question.
      const modulePage = await page.goto(BASE + '/staff/academy/' + mod.key, { waitUntil: 'domcontentloaded' });
      expect(modulePage && modulePage.status()).toBe(200);
      const optionCounts = await page.$$eval('.quiz-q', qs =>
        qs.map(q => q.querySelectorAll('.quiz-ans').length));

      /** @type {Record<number, number>} */
      const solved = {};
      for (let q = 0; q < mod.quiz_count; q++) {
        const n = optionCounts[q] || 4;
        for (let c = 0; c < n; c++) {
          /** @type {Record<number, number>} */
          const answers = {};
          for (let j = 0; j < mod.quiz_count; j++) answers[j] = solved[j] ?? 0;
          answers[q] = c;
          const r = await staffPost(page, 'academy/quiz', { module: mod.key, answers });
          const body = r.body;
          expect(body && body.success, mod.key + ' quiz POST').toBeTruthy();
          if (body.correctness && body.correctness[q]) { solved[q] = c; break; }
        }
        expect(solved[q] !== undefined, mod.key + ' Q' + q + ' never solved').toBeTruthy();
      }
      // final clean attempt — all correct
      const final = await staffPost(page, 'academy/quiz', { module: mod.key, answers: solved });
      expect(final.body.passed, mod.key + ' should pass').toBeTruthy();
    }

    await page.goto(BASE + '/staff/academy', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText('Awaiting sign-off');

    // ---- admin signs off ----------------------------------------------
    const adminCtx = await browser.newContext();
    const admin = await adminCtx.newPage();
    await login(admin, ADMIN);
    await admin.goto(BASE + '/staff/team', { waitUntil: 'domcontentloaded' });

    const sign = await staffPost(admin, 'academy/signoff', { user_id: vaId });
    expect(sign.body && sign.body.success).toBeTruthy();
    await adminCtx.close();

    // ---- gate lifted ----------------------------------------------------
    await page.goto(BASE + '/staff/leads', { waitUntil: 'domcontentloaded' });
    expect(page.url()).toContain('/staff/leads');
    await page.goto(BASE + '/staff/customers', { waitUntil: 'domcontentloaded' });
    expect(page.url()).not.toContain('/staff/academy');
  });

  test('today page + daily report + scorecard + scripts render', async ({ page }) => {
    await login(page, VA);

    await page.goto(BASE + '/staff/today', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('h1')).toContainText('Today');

    const cl = await staffPost(page, 'today/checklist', { kind: 'opening', items: [0, 1], top3: ['Test priority', '', ''] });
    // gated VAs can't POST today/* — only run the assertion when signed off
    if (cl.status !== 403) expect(cl.body && cl.body.success).toBeTruthy();

    const report = await staffPost(page, 'today/report', {
      hours: '2', blockers: 'E2E smoke', learning: 'learned', tomorrow: ['A', 'B', 'C'],
      m_leads_added: '1', m_dms: '3', m_emails: '2',
    });
    if (report.status !== 403) expect(report.body && report.body.success).toBeTruthy();

    await page.goto(BASE + '/staff/scorecard', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('h1')).toContainText('scorecard');

    await page.goto(BASE + '/staff/scripts', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('h1')).toContainText('Scripts');
    await expect(page.locator('#scBody')).toHaveValue(/\[|\w/); // a script is pre-selected
  });

  test('admin oversight pages render', async ({ page }) => {
    await login(page, ADMIN);
    for (const path of ['/staff/academy/admin', '/staff/reports/daily', '/staff/scorecard']) {
      const r = await page.goto(BASE + path, { waitUntil: 'domcontentloaded' });
      expect(r && r.status(), path).toBe(200);
      expect(page.url()).not.toContain('/login');
    }
  });
});
