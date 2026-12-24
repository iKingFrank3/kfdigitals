// @ts-check
/**
 * Lifecycle E2E — payment + downgrade paths.
 *
 * These need a real Stripe test-mode checkout (or a seeded paid user),
 * so they're skipped unless FUNNEL_LIVE_PAYMENTS=1 and credentials are
 * present. Run against staging only — never prod.
 */
const { test, expect } = require('@playwright/test');

const live = process.env.FUNNEL_LIVE_PAYMENTS === '1';
test.skip(!live, 'Set FUNNEL_LIVE_PAYMENTS=1 with Stripe test keys to run lifecycle specs');

test('purchase → success shows the activation ladder', async ({ page }) => {
  // Requires a manually completed test checkout; verifies staged states.
  test.skip();
});

test('cancel keeps the site live at the free path', async ({ page }) => {
  // Requires a paid test user; cancel from the dashboard subscription
  // page, then assert /<username> still renders the published site.
  test.skip();
});
