import { test, expect } from '@playwright/test';

test.describe('Child Selection & Management (/select-child, /children)', () => {
  test('renders active and inactive children on /select-child', async ({ page }) => {
    await page.route('**/api/v1/children', async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: [
            { id: 1, name: 'أحمد', age: 8, age_group: '5-9', is_active: true, badges_count: 2 },
            { id: 2, name: 'سارة', age: 11, age_group: '10-12', is_active: false, badges_count: 0 },
          ],
          message: 'تم جلب قائمة الأطفال بنجاح',
        }),
      });
    });

    await page.goto('/select-child');
    await expect(page.getByText('أحمد', { exact: true })).toBeVisible();
    await expect(page.getByText('معطل', { exact: true })).toBeVisible();
  });
});
