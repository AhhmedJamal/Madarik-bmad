import { test, expect } from '@playwright/test';

test('root layout renders Arabic RTL shell with Madarik heading', async ({ page }) => {
  await page.goto('/');
  const html = page.locator('html');
  await expect(html).toHaveAttribute('lang', 'ar');
  await expect(html).toHaveAttribute('dir', 'rtl');
  await expect(page.getByRole('heading', { name: 'مدارك القراءة' })).toBeVisible();
});
