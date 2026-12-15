import { defineConfig } from '@playwright/test';

const baseURL = process.env.OJS_BASE_URL || 'http://localhost/ojs/';

export default defineConfig({
  testDir: './tests/e2e',
  timeout: 60000,
  retries: 1,
  use: {
    baseURL,
    headless: true,
    ignoreHTTPSErrors: true,
    screenshot: 'only-on-failure',
    trace: 'retain-on-failure',
  },
  projects: [
    { name: 'ojs35', use: { baseURL } },
  ],
});
