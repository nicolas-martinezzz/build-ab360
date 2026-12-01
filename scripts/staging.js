#!/usr/bin/env node
/**
 * staging.js — build the site and bring up the local pre-production stack.
 *
 * Usage:
 *   node scripts/staging.js                build, assemble, start, check
 *   node scripts/staging.js --skip-build   reuse the current out/ (faster)
 *   node scripts/staging.js --no-up        only assemble .staging/
 *   node scripts/staging.js --reset        wipe the database volume first
 *
 * The webroot is assembled with the same rules scripts/deploy-production.js
 * applies, and the directory layout matches the server's, so a page that works
 * here is a page that works deployed. The layout the PHP expects:
 *
 *   /var/www/html/            the site       ← .staging/webroot
 *   /var/www/admin/httpdocs/  admin panel    ← .staging/admin
 *   /var/www/private/         config + mailer ← .staging/private
 *
 * public/api/*.php resolve their config as
 * dirname(dirname(__DIR__)) . "/private/newsletter-config.php", which is why
 * /private sits next to the webroot and not inside it.
 */

const { execSync } = require("child_process");
const fs = require("fs");
const path = require("path");
const { deployablePhp } = require("./lib/deployable-php");

const ROOT = path.resolve(__dirname, "..");
const OUT_DIR = path.join(ROOT, "out");
const PUBLIC_DIR = path.join(ROOT, "public");
const PRIVATE_DIR = path.join(ROOT, "private");
const STAGING_DIR = path.join(ROOT, ".staging");
const COMPOSE_FILE = "docker-compose.staging.yml";

// Top-level names of out/ that the production deploy syncs separately, under
// their own rules — see the `skip` set passed to syncDir in
// deploy-production.js. Copying them from out/ here would also drag in
// admin/auth.local.php, which Next copies into the export.
const OUT_SKIP = new Set(["api", "admin", "pdfs"]);

// These must match docker-compose.staging.yml. They are not secrets: the
// database only ever listens on this machine and holds invented data.
const DB_HOST = "db";
const DB_PORT = 3306;
const DB_NAME = "yutopias_staging";
const DB_USER = "yutopias";
const DB_PASSWORD = "staging";

const SITE_PORT = process.env.STAGING_SITE_PORT || "8081";
const ADMIN_PORT = process.env.STAGING_ADMIN_PORT || "8082";
const MAIL_UI_PORT = process.env.STAGING_MAIL_UI_PORT || "8025";

const args = process.argv.slice(2);
const flag = (name) => args.includes(name);

function log(message) {
    console.log(message);
}

function run(cmd, label) {
    log(`\n▶ ${label}`);
    execSync(cmd, { stdio: "inherit", cwd: ROOT });
}

function fail(message, hint) {
    console.error(`\n❌ ${message}`);
    if (hint) console.error(`   ${hint}`);
    process.exit(1);
}

// ─── Assemble ─────────────────────────────────────────────────────────────────

function copyPhp(fromDir, toDir) {
    fs.mkdirSync(toDir, { recursive: true });
    const files = deployablePhp(fromDir);
    for (const file of files) {
        fs.copyFileSync(path.join(fromDir, file), path.join(toDir, file));
    }
    return files.length;
}

function assemble() {
    if (!fs.existsSync(OUT_DIR)) {
        fail("No existe out/.", "Ejecuta: npm run build  (o quita --skip-build)");
    }

    log("\n▶ Armando el webroot de staging");
    fs.rmSync(STAGING_DIR, { recursive: true, force: true });

    const webroot = path.join(STAGING_DIR, "webroot");
    const adminRoot = path.join(STAGING_DIR, "admin");
    const privateRoot = path.join(STAGING_DIR, "private");

    // 1. Static export, minus the directories handled below.
    fs.cpSync(OUT_DIR, webroot, {
        recursive: true,
        filter: (src) => !OUT_SKIP.has(path.basename(src)),
    });
    log("  ✓ out/ → .staging/webroot");

    // 2. PHP endpoints, filtered exactly as the deploy filters them.
    const apiCount = copyPhp(path.join(PUBLIC_DIR, "api"), path.join(webroot, "api"));
    log(`  ✓ public/api → .staging/webroot/api (${apiCount} endpoints)`);

    // 3. PDFs (lead magnets) — served straight from the webroot.
    const pdfsDir = path.join(PUBLIC_DIR, "pdfs");
    if (fs.existsSync(pdfsDir)) {
        fs.cpSync(pdfsDir, path.join(webroot, "pdfs"), { recursive: true });
        log("  ✓ public/pdfs → .staging/webroot/pdfs");
    }

    // 4. Admin panel on its own root, like admin.yutopias.com. The .local.php
    //    files are dropped here, so the panel runs the real MySQL-backed
    //    auth.php: login, bcrypt and session invalidation included.
    const adminCount = copyPhp(path.join(PUBLIC_DIR, "admin"), adminRoot);
    const adminHtaccess = path.join(PUBLIC_DIR, "admin", ".htaccess");
    if (fs.existsSync(adminHtaccess)) {
        fs.copyFileSync(adminHtaccess, path.join(adminRoot, ".htaccess"));
    }
    log(`  ✓ public/admin → .staging/admin (${adminCount} archivos + .htaccess)`);

    // 5. /private: the generated config and the mailer the endpoints require
    //    with dirname($configPath) . "/smtp_mailer.php".
    fs.mkdirSync(privateRoot, { recursive: true });
    const mailer = path.join(PRIVATE_DIR, "smtp_mailer.php");
    if (!fs.existsSync(mailer)) {
        fail(
            "Falta private/smtp_mailer.php.",
            "Los endpoints lo requieren para enviar email; sin él responden 500."
        );
    }
    fs.copyFileSync(mailer, path.join(privateRoot, "smtp_mailer.php"));
    fs.writeFileSync(path.join(privateRoot, "newsletter-config.php"), buildStagingConfig());
    log("  ✓ private/ → .staging/private (config de staging + smtp_mailer.php)");
}

// Same shape as buildPhpConfig() in deploy-production.js, pointed at the
// containers. app_env is "staging" so anything that ever branches on it can
// tell this apart from production.
function buildStagingConfig() {
    return `<?php
// Staging config — generated by scripts/staging.js. Do not edit by hand and do
// not deploy: it points at the containers of docker-compose.staging.yml.
return [
    "db_host"     => "${DB_HOST}",
    "db_port"     => ${DB_PORT},
    "db_name"     => "${DB_NAME}",
    "db_user"     => "${DB_USER}",
    "db_password" => "${DB_PASSWORD}",
    "ip_salt"     => "staging-ip-salt-not-a-secret",
    // Every message is caught by Mailpit (http://localhost:${MAIL_UI_PORT}), so these
    // addresses only decide what the headers look like in the inbox.
    "notify_to"         => "staging@example.com",
    "mail_from"         => "no-reply@yutopias.com",
    "notify_to_prod"    => "staging@example.com",
    "notify_to_staging" => "staging@example.com",
    "app_env"           => "staging",
    "export_api_key"    => "staging-export-key",
    // Where the panel's "Ver en la web" and preview links point.
    "site_base_url"     => "http://localhost:${SITE_PORT}",
];
`;
}

// ─── Bring up ─────────────────────────────────────────────────────────────────

function dockerAvailable() {
    try {
        execSync("docker compose version", { stdio: "ignore" });
        return true;
    } catch {
        return false;
    }
}

async function waitFor(label, url, isReady, timeoutMs = 120000, headers = {}) {
    const deadline = Date.now() + timeoutMs;
    let lastError = "sin respuesta";
    while (Date.now() < deadline) {
        try {
            const response = await fetch(url, { redirect: "follow", headers });
            if (isReady(response)) {
                log(`  ✓ ${label}`);
                return true;
            }
            lastError = `HTTP ${response.status}`;
        } catch (err) {
            lastError = err.message;
        }
        await new Promise((resolve) => setTimeout(resolve, 2000));
    }
    console.error(`  ✗ ${label} — ${lastError}`);
    return false;
}

async function main() {
    log("🧪 Staging local (preproducción)\n");

    if (!flag("--skip-build")) {
        run("npm run build", "Compilando el sitio (next build)");
    } else {
        log("▶ Reutilizando el out/ actual (--skip-build)");
    }

    assemble();

    if (flag("--no-up")) {
        log("\n✅ .staging/ armado. Nada levantado (--no-up).");
        return;
    }

    if (!dockerAvailable()) {
        fail(
            "Docker no responde.",
            "Arranca Docker Desktop y vuelve a ejecutar: npm run staging"
        );
    }

    if (flag("--reset")) {
        run(
            `docker compose -f ${COMPOSE_FILE} down -v`,
            "Borrando el stack y el volumen de la base de datos (--reset)"
        );
    }

    run(`docker compose -f ${COMPOSE_FILE} up -d --build`, "Levantando el stack");

    log("\n▶ Comprobando el entorno");
    const siteOk = await waitFor(
        `Sitio      http://localhost:${SITE_PORT}`,
        `http://localhost:${SITE_PORT}/es/`,
        (r) => r.ok
    );
    // A GET to an endpoint must answer 405: that proves PHP runs AND that the
    // Origin gate let the request through. A 403 here means the vhost is not
    // translating the local Origin; a 404 means the endpoint never reached the
    // webroot. The header is what a browser on the staging page sends, and
    // what the vhost condition looks for.
    const apiOk = await waitFor(
        `API        http://localhost:${SITE_PORT}/api/diagnostic.php`,
        `http://localhost:${SITE_PORT}/api/diagnostic.php`,
        (r) => r.status === 405,
        120000,
        { Origin: `http://localhost:${SITE_PORT}` }
    );
    const adminOk = await waitFor(
        `Admin      http://localhost:${ADMIN_PORT}`,
        `http://localhost:${ADMIN_PORT}/`,
        (r) => r.ok
    );
    const mailOk = await waitFor(
        `Mailpit    http://localhost:${MAIL_UI_PORT}`,
        `http://localhost:${MAIL_UI_PORT}/`,
        (r) => r.ok,
        30000
    );

    if (!siteOk || !apiOk || !adminOk || !mailOk) {
        fail(
            "El stack arrancó pero alguna comprobación falló.",
            `Mira los logs: npm run staging:logs`
        );
    }

    log("\n✅ Staging listo.");
    log(`   🌐 Sitio    http://localhost:${SITE_PORT}`);
    log(`   🔐 Admin    http://localhost:${ADMIN_PORT}   (dev@local.com / dev123)`);
    log(`   📬 Mailpit  http://localhost:${MAIL_UI_PORT}`);
    log(`   🗄️  MySQL    127.0.0.1:${process.env.STAGING_DB_PORT || "3307"}   (yutopias / staging / ${DB_NAME})`);
    log(`\n   E2E contra staging:  npm run test:e2e:staging`);
    log(`   Apagar:              npm run staging:down`);
    // The client decides by hostname whether to call the API: the lead forms
    // write to localStorage on localhost and the diagnostic only persists on a
    // *.yutopias.com host. Surfaced here because a form that silently does not
    // post looks like a broken environment.
    log(`\n   ⚠  En "localhost" los formularios y el diagnóstico NO llaman a la API:`);
    log(`      el cliente los deriva a localStorage (FooterNewsletterForm.tsx:29,`);
    log(`      src/lib/diagnostic/api.ts:5). Para probar ese camino, agregá a tu`);
    log(`      hosts "127.0.0.1  staging.yutopias.com" y entrá por`);
    log(`      http://staging.yutopias.com:${SITE_PORT}  (ver README, sección Staging).`);
}

main().catch((err) => {
    console.error("\n❌ Error:", err.message);
    process.exit(1);
});
