import { mkdirSync } from 'node:fs';
import { dirname } from 'node:path';
import { authFile, login } from './support/auth';
import { test as setup } from './support/fixtures';

setup('autentica al usuario semilla', async ({ page }) => {
    await login(page);
    mkdirSync(dirname(authFile), { recursive: true });
    await page.context().storageState({ path: authFile });
});
