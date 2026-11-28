import { defineConfig } from '@playwright/test';

export default defineConfig({
  testDir: './tests/browser',
  workers: 1,
  use: { baseURL: process.env.TENTH_BROWSER_URL || 'http://127.0.0.1:8765', trace: 'retain-on-failure' },
  reporter: 'list',
});
