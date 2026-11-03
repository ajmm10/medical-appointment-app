import { spawn, spawnSync } from 'node:child_process';
import { existsSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const host = process.env.E2E_HOST ?? '127.0.0.1';
const port = process.env.E2E_PORT ?? '8000';
const baseUrl = `http://${host}:${port}`;
const sqliteDatabase = join(root, 'database', 'e2e.sqlite');

function resolvePhpBinary() {
    const candidates = [
        process.env.PHP_BINARY,
        'C:\\laragon\\bin\\php\\php-8.4.21-Win32-vs17-x64\\php.exe',
        'php',
    ].filter(Boolean);

    for (const candidate of candidates) {
        if (candidate === 'php' || existsSync(candidate)) {
            return candidate;
        }
    }

    throw new Error('PHP binary not found. Set PHP_BINARY to the php executable.');
}

const php = resolvePhpBinary();

if (!existsSync(sqliteDatabase)) {
    writeFileSync(sqliteDatabase, '');
}

const env = {
    ...process.env,
    APP_ENV: 'local',
    APP_DEBUG: 'true',
    APP_URL: baseUrl,
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: sqliteDatabase,
    CACHE_STORE: 'file',
    SESSION_DRIVER: 'file',
    QUEUE_CONNECTION: 'sync',
    MAIL_MAILER: 'array',
    BCRYPT_ROUNDS: '4',
};

function run(command, args) {
    const result = spawnSync(command, args, {
        cwd: root,
        env,
        stdio: 'inherit',
        shell: false,
    });

    if (result.status !== 0) {
        process.exit(result.status ?? 1);
    }
}

run(php, ['artisan', 'config:clear', '--no-interaction']);
run(php, ['artisan', 'migrate:fresh', '--seed', '--force', '--no-interaction']);

const server = spawn(php, ['artisan', 'serve', `--host=${host}`, `--port=${port}`, '--no-reload'], {
    cwd: root,
    env,
    stdio: 'inherit',
    shell: false,
});

let shuttingDown = false;

function shutdown() {
    if (shuttingDown) {
        return;
    }

    shuttingDown = true;

    if (server.exitCode === null && server.pid) {
        if (process.platform === 'win32') {
            spawnSync('taskkill', ['/pid', String(server.pid), '/T', '/F'], {
                stdio: 'ignore',
                shell: false,
            });
        } else {
            server.kill('SIGTERM');
        }
    }
}

process.on('SIGINT', () => {
    shutdown();
    process.exit(0);
});
process.on('SIGTERM', () => {
    shutdown();
    process.exit(0);
});
process.on('exit', shutdown);

server.on('exit', (code) => {
    if (!shuttingDown) {
        process.exit(code ?? 0);
    }
});

async function waitForServer() {
    const deadline = Date.now() + 120_000;

    while (Date.now() < deadline) {
        try {
            const response = await fetch(`${baseUrl}/up`);

            if (response.ok) {
                console.log(`[e2e] Laravel is ready at ${baseUrl}`);
                return;
            }
        } catch {
            // Server is still booting.
        }

        await new Promise((resolvePromise) => setTimeout(resolvePromise, 500));
    }

    throw new Error(`Laravel did not become ready at ${baseUrl}`);
}

await waitForServer();
