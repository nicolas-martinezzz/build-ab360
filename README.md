# AB360

Multilingual marketing site and self-assessment tool, built with Next.js and
deployed as a static export.

## Stack

| | |
|---|---|
| Framework | Next.js 16 (App Router, Turbopack) |
| Language | TypeScript |
| Styling | Tailwind CSS 4 |
| i18n | next-intl — Spanish, English, Catalan |
| Output | Static export (`output: "export"`) |
| Unit tests | Vitest + Testing Library |
| E2E tests | Playwright |
| Backend | PHP endpoints in `public/api`, MySQL |

The site is fully static: there is no Node.js server in production. Form
submissions post to the PHP endpoints, which are deployed alongside the build.

## Getting started

```bash
npm install
cp .env.example .env    # then fill in the values
npm run dev             # http://localhost:3000
```

`.env` holds every deploy, database, and mail credential. It is gitignored and
must never be committed — `.env.example` documents the variables required.

## Project layout

```
src/
  app/[locale]/       Routes, grouped by (site) and (diagnostic)
  components/         sections/ (page blocks), ui/ (primitives), diagnostic/
  lib/                Pure logic, no React
  config/             Route definitions and constants
  messages/           i18n catalogues: es.json, en.json, ca.json
  i18n/               Routing, slug map, request config
public/
  api/                PHP endpoints (forms, diagnostic, export)
  admin/              Admin panel (PHP)
scripts/              Build checks and deployment
tests/e2e/            Playwright suites
```

Localized routes use translated slugs — `/es/programa`, `/en/program`,
`/ca/programa` — mapped in `src/i18n/slug-map.ts`.

See [conventions.md](conventions.md) for naming and component conventions.

## Commands

| Command | Purpose |
|---|---|
| `npm run dev` | Development server |
| `npm run build` | Production build into `out/` |
| `npm test` | Unit tests |
| `npm run test:php` | PHP tests (content panel and article rendering), SQLite in memory |
| `npm run lint` | ESLint |
| `npm run verify` | Full gate: lint, palette, JSON BOM, i18n parity, tests, PHP tests, build, asset weight |
| `npm run check:asset-weight` | After a build: fails if a page references an image over 3 MB, a video over 10 MB or a PDF over 25 MB |
| `npm run test:e2e` | Playwright suite |
| `npm run staging` | Local pre-production stack: build, assemble, start |
| `npm run test:e2e:staging` | Playwright suite against the staging stack |
| `npm run deploy` | Build output and PHP endpoints to production |
| `npm run ship` | Preflight checks, verify, then deploy |

Run `npm run verify` before pushing. It is the same gate the deploy runs.

### Automated checks

Beyond linting and tests, the build enforces three project-specific rules:

- **Palette** — flags colors outside the approved brand palette.
  `src/lib/diagnostic/report-html.ts` is exempt: it generates standalone
  email/PDF HTML, and mail clients strip CSS variables and Tailwind tokens, so
  literal hex values are required there.
- **JSON BOM** — rejects byte-order marks in message catalogues, which break
  JSON parsing.
- **i18n parity** — fails if the three locales do not define the same keys.

## Articles and eBooks

The team publishes articles and eBooks from the admin panel's **Artículos &
eBooks** section: texts in es/en/ca, cover, author, the eBook's PDF and the
article body as blocks. Nothing in this repository changes and nothing is
deployed: a saved change shows on the next page load.

How a page reaches the reader:

- The content lives in MySQL, in the `content_*` tables
  (`public/admin/content-lib.php` writes them; `scripts/db-setup-production.sql`
  documents them).
- `/{locale}/resources/{slug}/` is rewritten by `public/.htaccess` to
  `api/resource-page.php`. It takes the page shell the build exports at
  `/{locale}/resources/__shell__/`, puts the article's `<head>` tags and HTML
  in it (`api/_resources.php`) and returns a complete page, so search engines
  and link previews never depend on JavaScript.
- The listing and the home cards read `api/resources.php`.
- Uploaded images and PDFs are stored in the database in 1 MB chunks and served
  by `api/media.php` at `/media/<sha256>.<ext>`. A deploy cannot delete them.
- `/sitemap-resources.xml` lists every published page; `robots.txt` points to
  it next to `/sitemap.xml`.
- A draft is invisible on the site. The panel's preview opens it with a
  two-hour token and the page carries `noindex`.

**First run.** The panel creates the tables and loads the initial content the
first time the section is opened: the articles and the eBook that used to live
in `src/content/articles`, published, and "Nadie transforma el sector solo" as a
draft. Until then the article pages answer `503` (temporarily unavailable), not
`404`, so search engines keep them. After deploying this to a new environment,
open the section once.

`npm run dev` executes no PHP, so there the listing shows its error message and
article pages do not exist. Work on this feature on the staging stack;
`tests/e2e/resources-cms.spec.ts` covers it end to end there.

## Testing

Unit tests live next to the code they cover, as `*.test.ts`. End-to-end suites
are in `tests/e2e/`.

```bash
npm test                                          # unit
npm run test:php                                  # PHP (needs php with pdo_sqlite)
npx playwright test --project=chromium            # e2e against localhost
PROD_BASE_URL=https://example.com npx playwright test intro-prod --project=chromium
```

Suites ending in `-prod` run against a deployed site rather than localhost.
They default to production and accept `PROD_BASE_URL` / `ADMIN_BASE_URL` to
target staging or a preview instead.

`npm run dev` serves the pages but executes no PHP, so anything that posts to
`public/api` — every form, the diagnostic, the admin panel — can only be tested
end to end on the staging stack below.

## Staging (local pre-production)

A Docker stack that runs what the server runs: Apache serving the static export
with the PHP endpoints, MySQL with the production schema, and a mail catcher in
place of the server's Postfix. Requires Docker Desktop.

```bash
npm run staging         # build, assemble the webroot, start, check
```

| | |
|---|---|
| Site | http://localhost:8081 |
| Admin | http://localhost:8082 — `dev@local.com` / `dev123` |
| Mail | http://localhost:8025 (Mailpit — nothing leaves the machine) |
| MySQL | `127.0.0.1:3307` — `yutopias` / `staging` / `yutopias_staging` |

| Command | Purpose |
|---|---|
| `npm run staging` | Full cycle: `next build`, assemble, start, health checks |
| `npm run staging:fast` | Same without rebuilding — reuses the current `out/` |
| `npm run staging:reset` | Wipes the database volume and seeds it again |
| `npm run staging:logs` | Follows Apache, PHP and MySQL logs |
| `npm run staging:down` | Stops the stack (keeps the data) |
| `npm run test:e2e:staging` | Playwright against the stack (see exclusions below) |

Ports are overridable: `STAGING_SITE_PORT`, `STAGING_ADMIN_PORT`,
`STAGING_MAIL_UI_PORT`, `STAGING_DB_PORT`. PHP and MySQL versions come from
`STAGING_PHP_VERSION` and `STAGING_MYSQL_VERSION` in
`docker-compose.staging.yml` — align them with the hosting provider's.

**What makes it a rehearsal and not a different app.** `scripts/staging.js`
assembles the webroot with the same rules as `scripts/deploy-production.js`
(both call `scripts/lib/deployable-php.js`, which is what keeps
`admin/auth.local.php` — a login bypass — out of any webroot), the directory
layout matches the server's so the PHP resolves `/private` exactly as it does
there, `public/.htaccess` applies, and the schema is created from the same
`scripts/db-setup-production.sql` production was set up with.

Two things differ, both on purpose:

- **Origin header.** The endpoints answer 403 to any origin that is not the
  live domain. The staging vhost translates a `localhost` origin to
  `https://staging.yutopias.com`, so the PHP running here stays byte-identical
  to what deploys. A forged origin is *not* translated, which keeps the origin
  check itself testable.
- **Mail.** `private/smtp_mailer.php` opens a socket to `127.0.0.1:25`; inside
  the container that port is forwarded to Mailpit. The mailer is untouched and
  no message can reach a real inbox.

The database is seeded by `scripts/db-seed-staging.sql` with invented data.
Production data is never copied into it: those are real leads with real names
and email addresses.

**Which suites `npm run test:e2e:staging` runs.** It excludes the three that
reach a remote host: `*-prod` (pinned to the live domain by design),
`production-audit` (audits production, and submits a wrong password to
`admin.yutopias.com`, which eats that panel's rate limit) and `export` (needs
the production API key). Everything else runs against the stack.

### One limit worth knowing: the app stubs itself out on localhost

The client decides by hostname whether to call the API at all. The three lead
forms write to `localStorage` instead of posting when `location.hostname` is
`localhost` or `127.0.0.1` (`FooterNewsletterForm.tsx:29`,
`programa/BootcampLeadForm.tsx:53`, `resources/EbookLeadForm.tsx:52`), and the
diagnostic persists remotely only on a `*.yutopias.com` host
(`src/lib/diagnostic/api.ts:5-11`).

So on `http://localhost:8081` the **browser** never submits anything, and the
tests that assert a submit skip themselves with that reason. The endpoints
themselves are fully exercised — by `diagnostic-security.spec.ts` and by any
direct call — so this only affects the browser-level submit path.

To exercise that path too, map the staging host to the loopback interface once
(add `127.0.0.1  staging.yutopias.com` to your hosts file — needs admin) and
run:

```bash
STAGING_BASE_URL=http://staging.yutopias.com:8081 npm run test:e2e:staging
```

The staging vhost already accepts that origin, and the hostname satisfies both
client-side checks, so forms and diagnostic then post for real — into the
staging database, with the mail caught by Mailpit. Browse the same URL manually
and the forms behave like production.

> **The default Playwright config is not local.** `npx playwright test forms`
> and `npx playwright test production-audit` target **production**: they insert
> rows into `newsletter_subscribers`, `bootcamp_leads` and `ebook_leads` and
> send real email. Run them through `npm run test:e2e:staging`, or set
> `PLAYWRIGHT_BASE_URL` yourself.

## Deployment

`npm run ship` is the intended path. It refuses to deploy unless the working
tree is clean and the branch is in sync with origin, so production can only
receive a commit that is already pushed. It then runs `npm run verify` and
hands off to the deploy script.

The deploy uploads the static build over SFTP, syncing `out/` to the remote
webroot and deleting remote files that no longer exist locally. PHP endpoints,
PDFs, and the admin panel are uploaded separately; database credentials are
written to a config file stored outside the webroot.

Every server detail — host, port, user, SSH key, remote paths, public URLs —
comes from environment variables. Nothing about the infrastructure is hardcoded
in this repository.

> `public/.htaccess` is synced to the webroot on every deploy, so server rewrite
> and access rules must be edited there, not directly on the server, or the next
> deploy will overwrite them.
