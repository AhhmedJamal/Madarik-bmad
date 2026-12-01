import { test, expect } from '@playwright/test';

test.describe('In-App Notification Center & Topbar Bell (/notifications)', () => {
  test('renders unread count badge on topbar bell, marks single and all notifications as read', async ({ page }) => {
    await page.route(/\/api\/v1\/children$/, async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ success: true, data: [], message: 'OK' }),
      });
    });

    await page.route(/\/api\/v1\/notifications(\?per_page=1)?$/, async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: {
            unread_count: 2,
            notifications: [
              {
                id: 10,
                type: 'badge_awarded',
                title: 'مبروك! وسام جديد',
                body: 'حصلت على وسام القارئ المبتدئ',
                child_id: 1,
                is_read: false,
                read_at: null,
                created_at: '2026-12-01T10:00:00Z',
              },
              {
                id: 9,
                type: 'subscription_expiring_7d',
                title: 'تنبيه الاشتراك',
                body: 'يتبقى 7 أيام على انتهاء اشتراكك',
                child_id: null,
                is_read: false,
                read_at: null,
                created_at: '2026-11-30T10:00:00Z',
              },
            ],
          },
          message: 'OK',
        }),
      });
    });

    await page.route(/\/api\/v1\/notifications\/10\/read$/, async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: {
            notification: {
              id: 10,
              type: 'badge_awarded',
              title: 'مبروك! وسام جديد',
              body: 'حصلت على وسام القارئ المبتدئ',
              child_id: 1,
              is_read: true,
              read_at: '2026-12-01T12:00:00Z',
              created_at: '2026-12-01T10:00:00Z',
            },
            unread_count: 1,
          },
          message: 'OK',
        }),
      });
    });

    await page.route(/\/api\/v1\/notifications\/read-all$/, async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: { unread_count: 0 },
          message: 'OK',
        }),
      });
    });

    await page.goto('/notifications');
    await expect(page.getByRole('heading', { name: 'مركز الإشعارات' })).toBeVisible();
    await expect(page.getByTestId('topbar-unread-count')).toHaveText('2');

    await page.getByRole('button', { name: 'تحديد كمقروء' }).first().click();
    await expect(page.getByTestId('topbar-unread-count')).toHaveText('1');

    await page.getByRole('button', { name: 'تحديد الكل كمقروء' }).click();
    await expect(page.getByTestId('topbar-unread-count')).toHaveCount(0);
  });
});
