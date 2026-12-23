import { defineConfig } from '@playwright/test';

export default defineConfig({
  testDir: './e2e',
  timeout: 60_000,
  retries: 0,
  reporter: [['list'], ['html', { open: 'never' }]],
  use: { channel: 'chromium', baseURL: process.env['E2E_BASE_URL'] ?? 'http://localhost:8080', trace: 'retain-on-failure', screenshot: 'only-on-failure' },
});
