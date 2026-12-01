import { test, expect } from '@playwright/test';

test.describe('Child Analytics & All-Children Results (/results, /results/children)', () => {
  test('renders P-23 4 KPI cards and activity table on /results', async ({ page }) => {
    await page.route('**/api/v1/children', async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: [
            { id: 1, name: 'ليلى', age: 8, age_group: '5-9', is_active: true, badges_count: 2 },
          ],
          message: 'OK',
        }),
      });
    });

    await page.route(/\/api\/v1\/results\/child(\?.*)?$/, async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: {
            child: { id: 1, name: 'ليلى', age: 8, age_group: '5-9', badges_count: 2 },
            kpis: {
              stories_read: 4,
              quizzes_completed: 3,
              average_score: 92.5,
              earned_badges: 2,
            },
            records: [
              {
                story_id: 10,
                story_title: 'مغامرة الغابة',
                level_name: 'المستوى 1',
                outcome_name: 'الفهم',
                indicator_name: 'الفكرة',
                reading_status: 'completed',
                attempts_count: 1,
                highest_score_percentage: 95,
                last_activity_at: '2026-12-01T09:00:00Z',
              },
            ],
          },
          message: 'OK',
        }),
      });
    });

    await page.goto('/results');
    await expect(page.getByRole('heading', { name: /نتائج الطفل — ليلى/ })).toBeVisible();
    await expect(page.getByText('القصص المقروءة')).toBeVisible();
    await expect(page.getByText('92.5%')).toBeVisible();
    await expect(page.getByText('مغامرة الغابة')).toBeVisible();
    await expect(page.getByText('95%')).toBeVisible();
  });

  test('renders P-24 all-children cards ordered by latest activity and navigates to /results', async ({ page }) => {
    await page.route(/\/api\/v1\/children$/, async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ success: true, data: [], message: 'OK' }),
      });
    });

    await page.route(/\/api\/v1\/results\/children$/, async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: {
            children: [
              {
                id: 2,
                name: 'الأحدث نشاطاً',
                age: 9,
                age_group: '5-9',
                is_active: true,
                stories_read: 5,
                quizzes_completed: 4,
                average_score: 88,
                badges_count: 2,
                last_activity_at: '2026-12-01T11:00:00Z',
              },
              {
                id: 1,
                name: 'الأقدم نشاطاً',
                age: 11,
                age_group: '10-12',
                is_active: true,
                stories_read: 2,
                quizzes_completed: 1,
                average_score: 70,
                badges_count: 1,
                last_activity_at: '2026-11-28T11:00:00Z',
              },
            ],
          },
          message: 'OK',
        }),
      });
    });

    await page.route('**/api/v1/children/2/switch', async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ success: true, data: { id: 2 }, message: 'OK' }),
      });
    });

    await page.route(/\/api\/v1\/results\/child(\?.*)?$/, async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: {
            child: { id: 2, name: 'الأحدث نشاطاً', age: 9, age_group: '5-9', badges_count: 2 },
            kpis: { stories_read: 5, quizzes_completed: 4, average_score: 88, earned_badges: 2 },
            records: [],
          },
          message: 'OK',
        }),
      });
    });

    await page.goto('/results/children');
    const headings = page.locator('article h2');
    await expect(headings.nth(0)).toHaveText('الأحدث نشاطاً');
    await expect(headings.nth(1)).toHaveText('الأقدم نشاطاً');

    await page.getByRole('button', { name: 'عرض التفاصيل' }).first().click();
    await expect(page).toHaveURL(/\/results$/);
    await expect(page.getByRole('heading', { name: /نتائج الطفل — الأحدث نشاطاً/ })).toBeVisible();
  });
});
