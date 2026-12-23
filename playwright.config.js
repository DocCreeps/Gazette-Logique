import { defineConfig, devices } from '@playwright/test';
import { resolve } from 'node:path';

const port = 8124;
const reverbPort = port + 1;
const useReverb = process.env.E2E_REVERB === '1';
const baseURL = `http://127.0.0.1:${port}`;

const env = {
    APP_ENV: process.env.E2E_APP_ENV ?? 'testing',
    APP_KEY: 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
    APP_URL: baseURL,
    APP_DEBUG: 'false',
    BROADCAST_CONNECTION: useReverb ? 'reverb' : 'log',
    REVERB_APP_ID: '12345',
    REVERB_APP_KEY: 'e2e-key',
    REVERB_APP_SECRET: 'e2e-secret',
    REVERB_HOST: '127.0.0.1',
    REVERB_PORT: String(reverbPort),
    REVERB_SCHEME: 'http',
    REVERB_ALLOWED_ORIGINS: '127.0.0.1',
    VITE_REVERB_APP_KEY: 'e2e-key',
    VITE_REVERB_HOST: '127.0.0.1',
    VITE_REVERB_PORT: String(reverbPort),
    VITE_REVERB_SCHEME: 'http',
    // All browser contexts share the room, independently from the development server.
    CACHE_STORE: 'file',
    GAZETTE_CACHE_STORE: 'file',
    CACHE_FILE_PATH: resolve('test-results/cache'),
    CACHE_LOCK_PATH: resolve('test-results/locks'),
    CACHE_LIMITER: 'file',
    CSP_MODE: 'enforce',
    CSP_CONNECT_ORIGINS: useReverb ? `ws://127.0.0.1:${reverbPort}` : '',
    SESSION_DRIVER: 'cookie',
    SESSION_SECURE_COOKIE: 'false',
};

const servers = [{
    command: `php artisan serve --no-reload --host=127.0.0.1 --port=${port}`,
    url: baseURL + '/up',
    env,
}];

if (useReverb) {
    servers.push({
        command: `php artisan reverb:start --host=127.0.0.1 --port=${reverbPort}`,
        port: reverbPort,
        env,
    });
}

export default defineConfig({
    testDir: './tests/e2e',
    fullyParallel: false,
    workers: 1,
    forbidOnly: Boolean(process.env.CI),
    retries: process.env.CI ? 1 : 0,
    reporter: 'list',
    use: {
        ...devices['Desktop Chrome'],
        baseURL,
        trace: 'retain-on-failure',
    },
    webServer: servers,
});
