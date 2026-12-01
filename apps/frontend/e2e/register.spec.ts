import { test, expect } from '@playwright/test';

test.describe('Registration & +972 Geofencing (/register)', () => {
  test('blocks +972 phone numbers client-side with Arabic error', async ({ page }) => {
    await page.goto('/register');
    await page.getByLabel(/اسم المستخدم/).fill('amal_parent');
    await page.getByLabel(/رقم الهاتف/).fill('+972501234567');
    await page.getByLabel(/^الرقم السري/).fill('secret1234');
    await page.getByLabel(/تأكيد الرقم السري/).fill('secret1234');
    await page.getByRole('button', { name: /إنشاء الحساب/ }).click();

    await expect(page.getByText('عذراً، أرقام الهواتف التي تبدأ بـ +972 غير مسموح بها.')).toBeVisible();
  });

  test('valid registration transitions to OTP verification step', async ({ page }) => {
    await page.route('**/api/v1/auth/register', async (route) => {
      await route.fulfill({
        status: 201,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: { username: 'amal_parent', phone: '+966501234567', role: 'free_client' },
          message: 'تم إنشاء الحساب وإرسال رمز التحقق بنجاح',
        }),
      });
    });

    await page.goto('/register');
    await page.getByLabel(/اسم المستخدم/).fill('amal_parent');
    await page.getByLabel(/رقم الهاتف/).fill('+966501234567');
    await page.getByLabel(/^الرقم السري/).fill('secret1234');
    await page.getByLabel(/تأكيد الرقم السري/).fill('secret1234');
    await page.getByRole('button', { name: /إنشاء الحساب/ }).click();

    await expect(page.getByRole('heading', { name: /تأكيد رقم الهاتف/ })).toBeVisible();
  });
});
