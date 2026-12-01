import { test, expect } from '@playwright/test';

test.describe('Visitor Unauthenticated Access (/stories, /stories/[id])', () => {
  test('visitor browses free & locked stories on /stories and reads + downloads free story', async ({ page }) => {
    await page.route(/\/api\/v1\/children$/, async (route) => {
      await route.fulfill({ status: 401, contentType: 'application/json', body: JSON.stringify({ success: false, message: 'Unauthorized' }) });
    });
    await page.route(/\/api\/v1\/notifications(\?per_page=1)?$/, async (route) => {
      await route.fulfill({ status: 401, contentType: 'application/json', body: JSON.stringify({ success: false, message: 'Unauthorized' }) });
    });

    await page.route(/\/api\/v1\/stories$/, async (route) => {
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
                code: 'FREE-1',
                title: 'قصة الزائر المجانية',
                thumbnail_key: 't1.jpg',
                access_type: 'free',
                age_group: '5-9',
                level_name: 'المستوى 1',
                outcome_name: 'الفهم',
                indicator_name: 'الفكرة',
                is_locked: false,
                upgrade_required: false,
                reading_status: 'not_started',
              },
              {
                id: 2,
                code: 'PAID-2',
                title: 'قصة مدفوعة للزائر',
                thumbnail_key: 't2.jpg',
                access_type: 'paid',
                age_group: '10-12',
                level_name: 'المستوى 2',
                outcome_name: 'التحليل',
                indicator_name: 'الأحداث',
                is_locked: true,
                upgrade_required: true,
                reading_status: 'not_started',
              },
            ],
          },
          message: 'OK',
        }),
      });
    });

    await page.route(/\/api\/v1\/stories\/1$/, async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: {
            id: 1,
            code: 'FREE-1',
            title: 'قصة الزائر المجانية',
            thumbnail_key: 't1.jpg',
            cover_photo_key: 'c1.jpg',
            access_type: 'free',
            age_group: '5-9',
            level_name: 'المستوى 1',
            outcome_name: 'الفهم',
            indicator_name: 'الفكرة',
            has_pdf: true,
            is_locked: false,
            upgrade_required: false,
            reading_status: 'not_started',
            blocks: [
              { id: 1, block_type: 'text', content: 'مرحباً أيها الزائر في القصة المجانية.', media_key: null, sort_order: 1 },
            ],
          },
          message: 'OK',
        }),
      });
    });

    let pdfRequested = false;
    await page.route(/\/api\/v1\/stories\/1\/pdf-download$/, async (route) => {
      pdfRequested = true;
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: { download_url: 'https://s3.example.test/free-1.pdf', filename: 'FREE-1.pdf', disposition: 'attachment' },
          message: 'OK',
        }),
      });
    });

    await page.goto('/stories');
    await expect(page.getByText('قصة الزائر المجانية')).toBeVisible();
    await expect(page.getByText('قصة مدفوعة للزائر')).toBeVisible();

    await page.goto('/stories/1');
    await expect(page.getByRole('heading', { name: 'قصة الزائر المجانية' })).toBeVisible();
    await expect(page.getByText('مرحباً أيها الزائر في القصة المجانية.')).toBeVisible();
    await page.getByRole('button', { name: 'تحميل PDF' }).click();
    expect(pdfRequested).toBe(true);
  });
});
