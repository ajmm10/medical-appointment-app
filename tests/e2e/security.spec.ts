import { authFile, goto, guestState, register } from './support/auth';
import { expect, test } from './support/fixtures';

test.describe('Controles de seguridad observables en HTTP', () => {
    test.describe('invitado', () => {
        test.use({ storageState: guestState });

        test('el panel administrativo exige autenticacion', async ({ page }) => {
            await goto(page, '/admin/roles');

            await expect(page).toHaveURL(/\/login$/);
        });

        test('KNOWN FINDING F-01: un usuario recien registrado accede a /admin/roles', async ({ page }) => {
            test.fail(
                true,
                'Hallazgo F-01: las rutas /admin/* solo exigen autenticacion, no un rol administrativo.',
            );

            await register(page, 'Usuario E2E', `e2e-${Date.now()}@example.com`);
            const response = await goto(page, '/admin/roles');

            expect(response?.status()).toBe(403);
        });
    });

    test.describe('autenticado', () => {
        test.use({ storageState: authFile });

        test('el login establece una cookie de sesion HttpOnly y SameSite=Lax', async ({ page, context }) => {
            await goto(page, '/admin');

            const sessionCookie = (await context.cookies()).find((cookie) => cookie.name.includes('session'));

            expect(sessionCookie, 'No se encontro la cookie de sesion').toBeDefined();
            expect(sessionCookie?.httpOnly).toBe(true);
            expect(sessionCookie?.sameSite).toBe('Lax');
        });

        test('un POST autenticado sin token CSRF es rechazado con 419', async ({ page }) => {
            const response = await page.request.post('/admin/roles', {
                form: { name: 'CSRF E2E' },
                maxRedirects: 0,
            });

            expect(response.status()).toBe(419);
        });
    });

    // Era el hallazgo F-02, marcado con test.fail() mientras no se enviaban.
    // Ahora las manda SecurityHeaders, así que pasa a ser una prueba normal: si
    // alguien quita el middleware, esto se pone en rojo.
    test('F-02 corregido: manda las cabeceras de seguridad', async ({ request }) => {
        const response = await request.get('/login');
        const headers = response.headers();

        expect(headers['content-security-policy']).toBeTruthy();
        expect(headers['x-frame-options']).toBe('DENY');
        expect(headers['x-content-type-options']).toBe('nosniff');
        expect(headers['referrer-policy']).toBe('strict-origin-when-cross-origin');
    });
});
