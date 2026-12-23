import { expect, test } from '@playwright/test';

// Full user workflow through the real stack: browser -> nginx -> PHP -> ML service -> model.
test('dashboard loads real research data and API shows connected', async ({ page }) => {
  await page.goto('/');
  await expect(page.getByRole('heading', { name: 'Credit Card Fraud Detection' })).toBeVisible();
  await expect(page.getByTestId('api-status')).toContainText('connected');
  await expect(page.getByRole('cell', { name: 'xgboost' })).toBeVisible();
});

test('prediction of a real fraud sample returns a result and is stored', async ({ page }) => {
  await page.goto('/predict');
  // sample rows 6-8 are real fraud rows the saved model classifies as fraud
  await page.getByRole('button', { name: /Row 17407/ }).click();
  await page.getByTestId('predict-btn').click();
  await expect(page.getByTestId('prediction-result')).toBeVisible();
  await expect(page.getByTestId('label')).toHaveText('fraud');

  await page.goto('/results');
  await expect(page.getByTestId('results-table')).toBeVisible();
  await expect(page.getByTestId('results-table')).toContainText('fraud');
});
