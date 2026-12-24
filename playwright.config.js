// @ts-check
const { defineConfig } = require('@playwright/test');

/**
 * Funnel E2E — targets any environment via FUNNEL_BASE:
 *   FUNNEL_BASE=http://localhost:8080 npx playwright test
 *   FUNNEL_BASE=https://new.kfdigitals.com npx playwright test
 */
module.exports = defineConfig({
  testDir: './tests/e2e',
  timeout: 30_000,
  retries: 0,
  use: {
    baseURL: process.env.FUNNEL_BASE || 'http://localhost:8080',
    screenshot: 'only-on-failure',
    trace: 'retain-on-failure',
  },
  projects: [
    { name: 'desktop', use: { viewport: { width: 1280, height: 800 } } },
    { name: 'mobile', use: { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true } },
  ],
});
