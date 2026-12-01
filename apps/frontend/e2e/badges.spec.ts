import { test, expect } from '@playwright/test';

test.describe('Milestone Badges Showcase & Quiz Auto-Award (/badges, /stories/[id]/quiz)', () => {
  test('displays newly awarded badge banner on quiz submission and renders /badges showcase', async ({ page }) => {
    await page.route('**/api/v1/children', async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: [
            { id: 1, name: 'ليلى', age: 8, age_group: '5-9', is_active: true, badges_count: 1 },
          ],
          message: 'OK',
        }),
      });
    });

    await page.route('**/api/v1/stories/1/quiz', async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: {
            quiz_id: 1,
            story_id: 1,
            story_title: 'قصة الأوسمة',
            max_score: 1,
            attempts_count: 0,
            highest_score: 0,
            questions: [
              { id: 10, question_type: 'tf', question_text: 'هل القراءة مفيدة؟', options: ['صح', 'خطأ'] },
            ],
          },
          message: 'OK',
        }),
      });
    });

    await page.route('**/api/v1/stories/1/quiz/start', async (route) => {
      await route.fulfill({
        status: 201,
        contentType: 'application/json',
        body: JSON.stringify({ success: true, data: { attempt_id: 77 }, message: 'OK' }),
      });
    });

    await page.route('**/api/v1/stories/1/quiz/submit', async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: {
            score: 1,
            max_score: 1,
            percentage: 100,
            attempts_count: 1,
            previous_highest_score: 0,
            highest_score: 1,
            newly_awarded_badges: [
              { id: 1, name: 'القارئ المبتدئ', description: 'أتممت أول اختبار فهم قرائي بنجاح' },
            ],
            badges_count: 1,
          },
          message: 'OK',
        }),
      });
    });

    await page.route('**/api/v1/badges', async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: {
            badges_count: 1,
            earned_badges: [
              {
                id: 1,
                name: 'القارئ المبتدئ',
                description: 'أتممت أول اختبار فهم قرائي بنجاح',
                awarded_at: '2026-12-01T10:00:00Z',
              },
            ],
            milestones: [
              {
                id: 1,
                name: 'القارئ المبتدئ',
                description: 'أتممت أول اختبار فهم قرائي بنجاح',
                icon_key: 'badge-1',
                required_quizzes_count: 1,
                earned: true,
              },
              {
                id: 2,
                name: 'قارئ نشيط',
                description: 'أتممت 3 اختبارات بنجاح',
                icon_key: 'badge-3',
                required_quizzes_count: 3,
                earned: false,
              },
            ],
          },
          message: 'OK',
        }),
      });
    });

    await page.goto('/stories/1/quiz');
    await page.getByLabel('صح', { exact: true }).check();
    await page.getByRole('button', { name: 'إرسال الإجابات' }).click();

    await expect(page.getByText('تهانينا! لقد حصلت على وسام جديد:')).toBeVisible();
    await expect(page.getByText('القارئ المبتدئ')).toBeVisible();

    await page.getByRole('link', { name: 'عرض جميع الأوسمة ←' }).click();
    await expect(page).toHaveURL(/\/badges$/);
    await expect(page.getByRole('heading', { name: 'الأوسمة والإنجازات' })).toBeVisible();
    await expect(page.getByText('أوسمتي المكتسبة (1)')).toBeVisible();
    await expect(page.getByText('يتطلب 3 اختبارات')).toBeVisible();
  });
});
