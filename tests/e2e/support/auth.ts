import { expect, type Page } from '@playwright/test';

export const seededUser = {
    email: 'test@test.com',
    password: 'password',
};

export const authFile = 'storage/playwright/auth.json';

export const guestState = { cookies: [], origins: [] };

export async function goto(page: Page, url: string) {
    return page.goto(url, { waitUntil: 'domcontentloaded' });
}

export async function login(
    page: Page,
    email: string = seededUser.email,
    password: string = seededUser.password,
): Promise<void> {
    await goto(page, '/login');
    await page.getByLabel('Email').fill(email);
    await page.getByLabel('Password').fill(password);
    await page.getByRole('button', { name: 'Log in' }).click();
    await expect(page).toHaveURL(/\/admin$/);
}

export async function register(
    page: Page,
    name: string,
    email: string,
    password = 'Password123!',
): Promise<void> {
    await goto(page, '/register');
    await page.getByLabel('Name').fill(name);
    await page.getByLabel('Email').fill(email);
    await page.getByLabel('Password', { exact: true }).fill(password);
    await page.getByLabel('Confirm Password').fill(password);
    await page.getByRole('button', { name: 'Register' }).click();
    await expect(page).toHaveURL(/\/admin$/);
}

export async function dismissSweetAlert(page: Page): Promise<void> {
    const hasSweetAlert = await page.evaluate(
        () => typeof (window as unknown as { Swal?: unknown }).Swal !== 'undefined',
    );

    if (!hasSweetAlert) {
        return;
    }

    const confirmButton = page.locator('.swal2-confirm');

    try {
        await confirmButton.waitFor({ state: 'visible', timeout: 5_000 });
        await confirmButton.click();
        await confirmButton.waitFor({ state: 'hidden', timeout: 5_000 });
    } catch {
        // SweetAlert2 is loaded from a CDN; the suite must not depend on it.
    }
}
