// Usage: copy this file into frontend/ (so @playwright/test resolves), then: node _shots.mjs http://localhost:8080
import { chromium } from '@playwright/test';
const base = process.argv[2] ?? 'http://localhost:8080';
import { fileURLToPath } from 'node:url';
const out = fileURLToPath(new URL('../docs/evidence/', import.meta.url));
const browser = await chromium.launch({ channel: 'chromium' });
const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
await page.goto(base + '/dashboard'); await page.getByTestId('api-status').filter({ hasText: 'connected' }).waitFor();
await page.waitForSelector('table'); await page.screenshot({ path: out + 'ui-dashboard.png', fullPage: true });
await page.goto(base + '/predict'); await page.getByRole('button', { name: /Row 17407/ }).click();
await page.getByTestId('predict-btn').click(); await page.getByTestId('prediction-result').waitFor();
await page.screenshot({ path: out + 'ui-predict-result.png', fullPage: true });
await page.goto(base + '/results'); await page.getByTestId('results-table').waitFor();
await page.screenshot({ path: out + 'ui-results.png', fullPage: true });
await browser.close();
