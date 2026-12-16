import { defineConfig, devices } from '@playwright/test';

const baseURL = process.env.CCD_E2E_BASE_URL || 'http://127.0.0.1:18081';

export default defineConfig({
  testDir: './tests',
  timeout: 60_000,
  expect: { timeout: 15_000 },
  fullyParallel: false,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 1 : 0,
  workers: 1,
  reporter: process.env.CI ? 'list' : 'html',
  use: {
    baseURL,
    // Staging (Railway) tem Basic auth de acesso; só envia credenciais à origem do baseURL.
    ...(process.env.CCD_STAGING_HTTP_USER && process.env.CCD_STAGING_HTTP_PASS && /railway\.app/.test(baseURL)
      ? {
          httpCredentials: {
            username: process.env.CCD_STAGING_HTTP_USER,
            password: process.env.CCD_STAGING_HTTP_PASS,
            origin: new URL(baseURL).origin,
          },
        }
      : {}),
    trace: 'on-first-retry',
    screenshot: 'only-on-failure',
  },
  projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
});
