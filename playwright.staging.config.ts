import { defineConfig, devices } from "@playwright/test";

// Local pre-production stack (docker-compose.staging.yml): Apache serving the
// static export with the PHP endpoints and MySQL behind them — what production
// actually runs. Bring it up with `npm run staging` first.
//
// There is deliberately no `webServer` block here: falling back to `next dev`
// would serve the pages but none of the PHP, so a forgotten stack would turn
// into a wall of confusing failures instead of one clear connection error.
const STAGING_BASE_URL = process.env.STAGING_BASE_URL ?? "http://localhost:8081";

// Tests that call the PHP endpoints directly (diagnostic-security, export) read
// this variable, because a bare fetch() has no access to `baseURL`. Playwright
// loads this config in the worker processes too, which is what carries it over.
process.env.PLAYWRIGHT_BASE_URL ??= STAGING_BASE_URL;

export default defineConfig({
  testDir: "./tests/e2e",
  // The -prod suites target the live site; they must never run against staging.
  testIgnore: ["**/*-prod.spec.ts"],
  fullyParallel: false,
  workers: 1,
  retries: 0,
  reporter: [["html", { open: "never" }], ["line"]],
  timeout: 60_000,
  use: {
    baseURL: STAGING_BASE_URL,
    trace: "retain-on-failure",
    screenshot: "only-on-failure",
  },
  projects: [
    {
      name: "chromium",
      use: { ...devices["Desktop Chrome"] },
    },
  ],
});
