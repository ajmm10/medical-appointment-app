import { defineConfig, devices } from '@playwright/test';

const baseURL = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8000';

export default defineConfig({
    testDir: './tests/e2e',
    fullyParallel: false,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 2 : 0,
    workers: process.env.CI ? 1 : undefined,
    timeout: 45_000,
    expect: {
        timeout: 10_000,
    },
    reporter: [
        ['list'],
        ['html', { outputFolder: 'storage/playwright/report', open: 'never' }],
        ['junit', { outputFile: 'storage/playwright/junit.xml' }],
    ],
    use: {
        baseURL,
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        video: 'retain-on-failure',
        ignoreHTTPSErrors: true,
    },
    projects: [
        {
            name: 'setup',
            testMatch: /.*\.setup\.ts/,
        },
        {
            name: 'chromium',
            use: {
                ...devices['Desktop Chrome'],
                storageState: 'storage/playwright/auth.json',
            },
            dependencies: ['setup'],
            testIgnore: /.*\.setup\.ts/,
        },
    ],
    webServer: process.env.E2E_BASE_URL
        ? undefined
        : {
              command: 'node scripts/e2e-server.mjs',
              url: `${baseURL}/up`,
              timeout: 180_000,
              reuseExistingServer: !process.env.CI,
              stdout: 'pipe',
              stderr: 'pipe',
          },
});
