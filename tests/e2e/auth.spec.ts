import { goto, guestState, login, seededUser } from './support/auth';
import { expect, test } from './support/fixtures';

test.use({ storageState: guestState });

test.describe('Autenticacion', () => {
    test('un invitado es redirigido al login al pedir /admin', async ({ page }) => {
        await goto(page, '/admin');

        await expect(page).toHaveURL(/\/login$/);
        await expect(page.getByRole('button', { name: 'Log in' })).toBeVisible();
    });

    test('credenciales invalidas no permiten el acceso', async ({ page }) => {
        await goto(page, '/login');
        await page.getByLabel('Email').fill(seededUser.email);
        await page.getByLabel('Password').fill('credencial-invalida');
        await page.getByRole('button', { name: 'Log in' }).click();

        await expect(page).toHaveURL(/\/login$/);
        await expect(page.getByText('Whoops! Something went wrong.')).toBeVisible();
    });

    test('un usuario semilla inicia sesion y ve el dashboard', async ({ page }) => {
        await login(page);

        await expect(page.getByText('Hola desde admin')).toBeVisible();
        await expect(page.getByRole('link', { name: 'Roles y permisos' })).toBeVisible();
    });

    test('el formulario de login incluye token CSRF', async ({ page }) => {
        await goto(page, '/login');

        await expect(page.locator('input[name="_token"]')).toHaveCount(1);
        await expect(page.locator('meta[name="csrf-token"]')).toHaveCount(1);
    });
});
