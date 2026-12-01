import { test, expect } from '@playwright/test';

test.describe('Quiz Player & Attempts History (/stories/[id]/quiz, /attempts)', () => {
  test('solves MCQ & T&F quiz and displays graded result', async ({ page }) => {
    await page.route('**/api/v1/stories/1/quiz', async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: {
            quiz_id: 1,
            story_id: 1,
            story_title: 'قصة الاختبار',
            max_score: 2,
            attempts_count: 0,
            highest_score: 0,
            questions: [
              { id: 10, question_type: 'mcq', question_text: 'سؤال؟', options: ['أ', 'ب', 'ج', 'د'] },
              { id: 11, question_type: 'tf', question_text: 'صح أم خطأ؟', options: ['صح', 'خطأ'] },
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
        body: JSON.stringify({ success: true, data: { attempt_id: 99 }, message: 'OK' }),
      });
    });

    await page.route('**/api/v1/stories/1/quiz/submit', async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: {
            score: 2,
            max_score: 2,
            percentage: 100,
            attempts_count: 1,
            previous_highest_score: 0,
            highest_score: 2,
          },
          message: 'OK',
        }),
      });
    });

    await page.goto('/stories/1/quiz');
    await page.getByLabel('أ', { exact: true }).check();
    await page.getByLabel('صح', { exact: true }).check();
    await page.getByRole('button', { name: 'إرسال الإجابات' }).click();

    await expect(page.getByText('نتيجتك: 2 من 2 (100%)')).toBeVisible();
  });

  test('renders attempt history table on /attempts', async ({ page }) => {
    await page.route('**/api/v1/attempts', async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: [
            {
              quiz_id: 1,
              story_id: 1,
              story_title: 'قصة الاختبار',
              level_name: 'المستوى 1',
              outcome_name: 'الفهم',
              indicator_name: 'الفكرة',
              attempts_count: 2,
              last_score: 1,
              highest_score: 2,
              max_score: 2,
              last_attempt_at: '2026-12-01T10:00:00Z',
            },
          ],
          message: 'OK',
        }),
      });
    });

    await page.goto('/attempts');
    await expect(page.getByText('قصة الاختبار')).toBeVisible();
  });
});
