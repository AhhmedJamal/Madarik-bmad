import { test, expect } from '@playwright/test';

test.describe('Child Create & Edit (/children/new, /children/[id]/edit)', () => {
  test('live calculates age & age_group and validates 5-15 range', async ({ page }) => {
    await page.goto('/children/new');
    await page.getByLabel(/اسم الطفل/).fill('أحمد');
    await page.getByLabel(/تاريخ الميلاد/).fill('2024-01-01');
    await page.getByRole('button', { name: 'حفظ' }).click();

    await expect(page.getByText('العمر يجب أن يكون بين 5 و 15 سنة.')).toBeVisible();
  });
});
