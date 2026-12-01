import { test, expect } from '@playwright/test';

test.describe('Story Details & Reading Tracking (/stories/[id])', () => {
  test('renders story without inline PDF viewer and logs start-reading on button click', async ({ page }) => {
    await page.route('**/api/v1/stories/1', async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: {
            id: 1,
            code: 'STORY-0010',
            title: 'قصة مجانية',
            access_type: 'free',
            age_group: '5-9',
            level_name: 'المستوى 1',
            outcome_name: 'المفردات',
            indicator_name: 'المعنى',
            has_pdf: true,
            is_locked: false,
            upgrade_required: false,
            reading_status: 'not_started',
            blocks: [{ id: 1, block_type: 'text', content: 'فقرة القصة', media_key: null }],
          },
          message: 'تم جلب تفاصيل القصة بنجاح',
        }),
      });
    });

    await page.route('**/api/v1/stories/1/start-reading', async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: { story_id: 1, child_id: 1, reading_status: 'in_progress' },
          message: 'تم تسجيل بدء القراءة بنجاح',
        }),
      });
    });

    await page.goto('/stories/1');
    await expect(page.getByText('حالة القراءة: لم تبدأ')).toBeVisible();
    // No embedded PDF viewer (BR-STORY-11)
    await expect(page.locator('iframe, embed, object')).toHaveCount(0);

    await page.getByRole('button', { name: 'بدء القراءة' }).click();
    await expect(page.getByText('حالة القراءة: قيد القراءة')).toBeVisible();
  });
});
