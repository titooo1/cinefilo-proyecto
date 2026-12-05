// @ts-check
import { defineConfig, devices } from '@playwright/test';

/**
 * Configuración E2E determinista para CINEFILO.
 * Un solo navegador y un solo worker: las pruebas comparten la base MySQL.
 */
export default defineConfig({
  testDir: './tests/e2e',
  fullyParallel: false,
  forbidOnly: !!process.env.CI,
  retries: 0,
  workers: 1,
  // Margen para la secuencia visual de ~6.3 s con spinners antes del boleto.
  timeout: 75_000,
  expect: { timeout: 15_000 },
  reporter: 'list',
  use: {
    baseURL: 'http://localhost/cinefi',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  projects: [
    {
      name: 'chromium',
      use: { ...devices['Desktop Chrome'] },
    },
  ],
});
