import { test, expect } from '@playwright/test';

test.describe('Leveled Story Library (/dashboard, /stories)', () => {
  test('displays unlocked and locked stories with upgrade prompt', async ({ page }) => {
    await page.route('**/api/v1/stories**', async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: {
            has_active_subscription: false,
            package_age_groups: [],
            stories: [
              {
                id: 1,
                code: 'STORY-0001',
                title: 'العصفور والغيمة',
                access_type: 'free',
                age_group: '5-9',
                level_name: 'المستوى 1',
                outcome_name: 'المفردات',
                indicator_name: 'المعنى',
                is_locked: false,
                upgrade_required: false,
                reading_status: 'in_progress',
              },
              {
                id: 2,
                code: 'STORY-0002',
                title: 'رحلة النجوم',
                access_type: 'paid',
                age_group: '5-9',
                level_name: 'المستوى 1',
                outcome_name: 'الفهم',
                indicator_name: 'الفكرة',
                is_locked: true,
                upgrade_required: true,
                reading_status: 'not_started',
              },
            ],
          },
          message: 'تم جلب مكتبة القصص بنجاح',
        }),
      });
    });

    await page.goto('/stories');
    await expect(page.getByText('العصفور والغيمة')).toBeVisible();
    await expect(page.getByText('قيد القراءة')).toBeVisible();
    await page.getByRole('button', { name: 'ترقية الاشتراك لفتح القصة' }).click();
    await expect(page.getByRole('dialog')).toBeVisible();
  });
});
