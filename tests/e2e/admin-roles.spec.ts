import type { Page } from '@playwright/test';
import { dismissSweetAlert, goto } from './support/auth';
import { expect, test } from './support/fixtures';

function uniqueRoleName(prefix: string): string {
    return `E2E ${prefix} ${Date.now()}-${Math.floor(Math.random() * 10_000)}`;
}

function roleRow(page: Page, name: string) {
    return page.locator('tbody tr', { hasText: name });
}

async function filterBy(page: Page, name: string): Promise<void> {
    const search = page.getByPlaceholder('Buscar');

    if (await search.count()) {
        await search.fill(name);
    }
}

async function createRole(page: Page, name: string): Promise<void> {
    await goto(page, '/admin/roles/create');
    await page.locator('input[name="name"]').fill(name);
    await page.getByRole('button', { name: 'Guardar' }).click();

    await expect(page).toHaveURL(/\/admin\/roles$/);
    await dismissSweetAlert(page);
    await filterBy(page, name);
    await expect(page.getByRole('cell', { name, exact: true })).toBeVisible();
}

test.describe('Modulo de roles', () => {
    test('el dashboard administrativo carga para un usuario autenticado', async ({ page }) => {
        await goto(page, '/admin');
        await expect(page.getByText('Hola desde admin')).toBeVisible();
        await expect(page.getByRole('link', { name: 'Roles y permisos' })).toBeVisible();
    });

    test('lista los roles del sistema sembrados', async ({ page }) => {
        await goto(page, '/admin/roles');

        for (const role of ['Paciente', 'Doctor', 'Recepcionista', 'Administrador', 'Super administrador']) {
            await expect(page.getByRole('cell', { name: role, exact: true })).toBeVisible();
        }
    });

    test('crea un rol personalizado', async ({ page }) => {
        const name = uniqueRoleName('Crear');

        await createRole(page, name);

        const row = roleRow(page, name);
        await expect(row.getByText('Personalizado')).toBeVisible();
        await expect(row.getByText('Protegido')).toHaveCount(0);
    });

    test('rechaza roles duplicados', async ({ page }) => {
        await goto(page, '/admin/roles/create');
        await page.locator('input[name="name"]').fill('Paciente');
        await page.getByRole('button', { name: 'Guardar' }).click();

        await expect(page).toHaveURL(/\/admin\/roles\/create$/);

        await goto(page, '/admin/roles');
        await filterBy(page, 'Paciente');
        await expect(page.getByRole('cell', { name: 'Paciente', exact: true })).toHaveCount(1);
    });

    test('los roles del sistema no se pueden editar ni eliminar', async ({ page }) => {
        await goto(page, '/admin/roles');

        const row = roleRow(page, 'Paciente');
        await expect(row.getByText('Protegido')).toBeVisible();
        await expect(row.getByText('Sistema')).toBeVisible();
        await expect(row.locator('a[href*="/edit"]')).toHaveCount(0);
        await expect(row.locator('form[action*="/roles/"]')).toHaveCount(0);

        const id = (await row.locator('td').first().innerText()).trim();
        await goto(page, `/admin/roles/${id}/edit`);

        await expect(page).toHaveURL(/\/admin\/roles$/);
        await dismissSweetAlert(page);
    });

    test('edita un rol personalizado', async ({ page }) => {
        const original = uniqueRoleName('Editar');
        const renamed = `${original} V2`;

        await createRole(page, original);

        await roleRow(page, original).locator('a[href*="/edit"]').click();

        await expect(page).toHaveURL(/\/admin\/roles\/\d+\/edit$/);
        await page.locator('input[name="name"]').fill(renamed);
        await page.getByRole('button', { name: 'Actualizar' }).click();

        await expect(page).toHaveURL(/\/admin\/roles$/);
        await dismissSweetAlert(page);
        await filterBy(page, renamed);
        await expect(page.getByRole('cell', { name: renamed, exact: true })).toBeVisible();
    });

    test('elimina un rol personalizado', async ({ page }) => {
        const name = uniqueRoleName('Eliminar');

        await createRole(page, name);

        await roleRow(page, name).locator('form[action*="/roles/"] button[type="submit"]').click();

        await expect(page).toHaveURL(/\/admin\/roles$/);
        await dismissSweetAlert(page);
        await filterBy(page, name);
        await expect(page.getByRole('cell', { name, exact: true })).toHaveCount(0);
    });
});
