import { defineConfig, devices } from "@playwright/test";

// Local pre-production stack (docker-compose.staging.yml): Apache serving the
// static export with the PHP endpoints and MySQL behind them — what production
// actually runs. Bring it up with `npm run staging` first.
//
// There is deliberately no `webServer` block here: falling back to `next dev`
// would serve the pages but none of the PHP, so a forgotten stack would turn
// into a wall of confusing failures instead of one clear connection error.
// The host, not only the port, changes what the client does. On a local
// hostname the app stubs its own submits: the three lead forms write to
// localStorage instead of posting (FooterNewsletterForm.tsx:29,
// programa/BootcampLeadForm.tsx:53, resources/EbookLeadForm.tsx:52), and the
// diagnostic persists remotely ONLY on a *.yutopias.com host
// (src/lib/diagnostic/api.ts:5-11). So on localhost the browser never submits
// anything, and the suites that assert a submit skip themselves.
//
// To exercise those paths for real, map the staging host to the loopback
// interface once (hosts file: `127.0.0.1  staging.yutopias.com`) and run
// `STAGING_BASE_URL=http://staging.yutopias.com:8081 npm run test:e2e:staging`.
// The staging vhost already accepts that origin.
const STAGING_BASE_URL = process.env.STAGING_BASE_URL ?? "http://localhost:8081";

// Tests that call the PHP endpoints directly (diagnostic-security, export) read
// this variable, because a bare fetch() has no access to `baseURL`. Playwright
// loads this config in the worker processes too, which is what carries it over.
process.env.PLAYWRIGHT_BASE_URL ??= STAGING_BASE_URL;

export default defineConfig({
  testDir: "./tests/e2e",
  // Suites that reach a remote host are excluded by name, not by convention:
  // `-prod` in the filename is not enough, because production-audit.spec.ts and
  // forms.spec.ts also target the live site. A suite that submits a form must
  // run here only once it honours the base URL under test — forms.spec.ts now
  // does, which is why it is not on this list.
  testIgnore: [
    // Smoke tests pinned to the live domain by design.
    "**/*-prod.spec.ts",
    // Audits production, including admin.yutopias.com via ADMIN_BASE_URL, and
    // submits a wrong password there — which eats the panel's rate limit.
    "**/production-audit.spec.ts",
    // Needs the production EXPORT_API_KEY; the staging stack uses its own, so
    // it would only produce confusing 401s.
    "**/export.spec.ts",
  ],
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
