import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
  testDir: './e2e',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  timeout: 30_000,
  expect: { timeout: 5_000 },
  reporter: [['list']],
  use: {
    baseURL: 'http://127.0.0.1:18030',
    headless: true,
    channel: 'chrome',
    locale: 'pt-BR',
    trace: 'off',
  },
  webServer: {
    command: 'touch database/e2e.sqlite && php artisan migrate:fresh --seed --force && php artisan serve --host=127.0.0.1 --port=18030',
    url: 'http://127.0.0.1:18030',
    reuseExistingServer: false,
    timeout: 120_000,
    env: {
      APP_ENV: 'testing',
      APP_DEBUG: 'false',
      APP_LOCALE: 'pt_BR',
      APP_FALLBACK_LOCALE: 'pt_BR',
      DB_CONNECTION: 'sqlite',
      DB_DATABASE: 'database/e2e.sqlite',
      KEMORA_RATE_LIMIT: '1000',
      APP_URL: 'http://127.0.0.1:18030',
      SESSION_DRIVER: 'file',
      CACHE_STORE: 'file',
      QUEUE_CONNECTION: 'sync',
      MAIL_MAILER: 'log',
    },
  },
  projects: [
    { name: 'chrome', use: { ...devices['Desktop Chrome'], channel: 'chrome' } },
  ],
});
