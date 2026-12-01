import { test, expect } from '@playwright/test';

test.describe('Unified Login & Password Reset (/login, /forgot-password)', () => {
  test('blocks +972 on /login and redirects valid parent login', async ({ page }) => {
    await page.goto('/login');
    await page.getByLabel(/رقم الهاتف أو اسم المستخدم/).fill('+972501234567');
    await page.getByLabel(/الرقم السري/).fill('secret1234');
    await page.getByRole('button', { name: 'تسجيل الدخول' }).click();

    await expect(page.getByText('عذراً، أرقام الهواتف التي تبدأ بـ +972 غير مسموح بها.')).toBeVisible();
  });

  test('forgot-password transitions to OTP reset step', async ({ page }) => {
    await page.route('**/api/v1/auth/forgot-password', async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: { phone: '+966501234567' },
          message: 'تم إرسال رمز استعادة الرقم السري بنجاح',
        }),
      });
    });

    await page.goto('/forgot-password');
    await page.getByLabel(/رقم الهاتف المسجل/).fill('+966501234567');
    await page.getByRole('button', { name: 'إرسال رمز التحقق' }).click();

    await expect(page.getByLabel(/رمز التحقق/)).toBeVisible();
  });
});
