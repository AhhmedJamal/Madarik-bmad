import { test, expect } from '@playwright/test';

test.describe('Subscription Status & History (/subscription, /subscription/history)', () => {
  test('renders active subscription and early-renewal warning modal', async ({ page }) => {
    await page.route('**/api/v1/subscription', async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: {
            status: 'active',
            remaining_days: 20,
            can_renew: true,
            manual_renewal_only: true,
            subscription: {
              id: 1,
              status: 'active',
              starts_at: '2026-11-15T00:00:00Z',
              ends_at: '2026-12-21T00:00:00Z',
              package: {
                name: 'باقة القارئ الصغير',
                duration_type: 'months',
                age_groups: ['5-9'],
                price: 49,
                currency: 'SAR',
              },
            },
          },
          message: 'تم جلب حالة الاشتراك بنجاح',
        }),
      });
    });

    await page.goto('/subscription');
    await expect(page.getByText('باقة القارئ الصغير')).toBeVisible();
    await expect(page.getByText('20 يوم')).toBeVisible();
    await page.getByRole('button', { name: 'تجديد الاشتراك' }).click();
    await expect(page.getByRole('dialog')).toBeVisible();
  });

  test('renders package history table', async ({ page }) => {
    await page.route('**/api/v1/subscription/history', async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: [
            {
              id: 1,
              package_name: 'باقة القارئ الصغير',
              duration_type: 'months',
              age_groups: ['5-9'],
              price: 49,
              currency: 'SAR',
              starts_at: '2026-11-15T00:00:00Z',
              ends_at: '2026-12-15T00:00:00Z',
              status: 'active',
              cancelled_reason: null,
              gateway: 'moyasar',
              transaction_id: 'PAY-994821',
            },
          ],
          message: 'تم جلب تاريخ الباقات بنجاح',
        }),
      });
    });

    await page.goto('/subscription/history');
    await expect(page.getByText('PAY-994821')).toBeVisible();
  });
});
