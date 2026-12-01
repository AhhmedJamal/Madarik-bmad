import { test, expect } from '@playwright/test';

test('displays active individual packages with manual-renewal notice and gateway selector', async ({ page }) => {
  await page.route('**/api/v1/packages?audience=individual', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        success: true,
        data: {
          packages: [
            {
              id: 1,
              name: 'باقة القارئ الصغير',
              description: 'وصول كامل للفئة 5-9',
              audience: 'individual',
              duration_type: 'months',
              duration_value: 1,
              age_groups: ['5-9'],
              price: 49,
              currency: 'SAR',
            },
          ],
        },
        message: 'تم جلب الباقات بنجاح',
      }),
    });
  });

  await page.goto('/packages');
  await expect(page.getByText('التجديد يدوي فقط')).toBeVisible();
  await expect(page.getByText('باقة القارئ الصغير')).toBeVisible();
  await expect(page.getByRole('button', { name: 'اشترك الآن' })).toBeVisible();
});
