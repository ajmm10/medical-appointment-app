import { test as base, expect } from '@playwright/test';

const externalHosts = [
    'kit.fontawesome.com',
    'cdn.jsdelivr.net',
    'fonts.bunny.net',
    'fonts.googleapis.com',
    'fonts.gstatic.com',
];

const heavyLocalPaths = [/\/rappasoft\/.*\.css/, /\/images\/profile\.jpg/];

export const test = base.extend({
    page: async ({ page }, use) => {
        await page.route('**/*', async (route) => {
            const url = route.request().url();
            const hostname = new URL(url).hostname;

            if (
                externalHosts.some((host) => hostname === host || hostname.endsWith(`.${host}`)) ||
                heavyLocalPaths.some((pattern) => pattern.test(url))
            ) {
                await route.abort();
                return;
            }

            await route.continue();
        });

        await use(page);
    },
});

export { expect };
