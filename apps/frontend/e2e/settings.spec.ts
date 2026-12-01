import { test, expect } from '@playwright/test';

test.describe('Account Settings & Soft Deactivation (/settings)', () => {
  test('updates profile and password via PATCH and soft-deactivates account with confirmation modal', async ({ page }) => {
    await page.addInitScript(() => {
      localStorage.setItem('madarik_token', 'tok-settings-1');
      localStorage.setItem('madarik_active_child_id', '5');
    });

    await page.route(/\/api\/v1\/children$/, async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ success: true, data: [], message: 'OK' }),
      });
    });

    let patchProfileMethod = '';
    let patchPasswordMethod = '';
    await page.route(/\/api\/v1\/account$/, async (route) => {
      if (route.request().method() === 'GET') {
        await route.fulfill({
          status: 200,
          contentType: 'application/json',
          body: JSON.stringify({
            success: true,
            data: { id: 1, username: 'parent_1', phone: '+966501112233', role: 'parent', status: 'active' },
            message: 'OK',
          }),
        });
        return;
      }

      patchProfileMethod = route.request().method();
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          success: true,
          data: { id: 1, username: 'parent_updated', phone: '+966501112233', role: 'parent', status: 'active' },
          message: 'تم تحديث بيانات الحساب بنجاح',
        }),
      });
    });

    await page.route(/\/api\/v1\/account\/password$/, async (route) => {
      patchPasswordMethod = route.request().method();
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ success: true, data: null, message: 'تم تحديث كلمة المرور بنجاح' }),
      });
    });

    await page.route(/\/api\/v1\/account\/deactivate$/, async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ success: true, data: null, message: 'تم تعطيل الحساب بنجاح' }),
      });
    });

    await page.goto('/settings');
    await expect(page.getByRole('heading', { name: 'إعدادات الحساب' })).toBeVisible();

    await page.getByLabel('اسم المستخدم').fill('parent_updated');
    await page.getByRole('button', { name: 'حفظ البيانات' }).click();
    await expect(page.getByText('تم تحديث بيانات الحساب بنجاح')).toBeVisible();
    expect(patchProfileMethod).toBe('PATCH');

    await page.getByLabel('كلمة المرور الحالية').fill('oldpass123');
    await page.getByLabel('كلمة المرور الجديدة', { exact: true }).fill('newpass1234');
    await page.getByLabel('تأكيد كلمة المرور الجديدة').fill('newpass1234');
    await page.getByRole('button', { name: 'تحديث كلمة المرور' }).click();
    await expect(page.getByText('تم تحديث كلمة المرور بنجاح')).toBeVisible();
    expect(patchPasswordMethod).toBe('PATCH');

    await page.getByRole('button', { name: 'تعطيل الحساب' }).click();
    await expect(page.getByRole('dialog')).toBeVisible();
    await page.getByRole('button', { name: 'تأكيد تعطيل الحساب' }).click();

    await expect(page).toHaveURL(/\/login$/);
    const remainingToken = await page.evaluate(() => localStorage.getItem('madarik_token'));
    expect(remainingToken).toBeNull();
  });
});
