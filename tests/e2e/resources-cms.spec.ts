import { createHash } from "node:crypto";
import { expect, test, type BrowserContext, type Page } from "@playwright/test";
import { markToursSeen } from "./fixtures/panel-tours";

/**
 * Articles and eBooks managed from the panel, end to end on the staging stack
 * (`npm run staging`): the panel's API writes MySQL, the site's PHP renders it
 * into the page shell the Next build exports. See odd/tasks/resources-cms.md.
 *
 * Runs against the panel on its own origin, like admin.yutopias.com, logged in
 * with the staging seed user. It leaves the database as it found it: the new
 * article goes back to the state it had (someone may have published it on this
 * stack) and anything it creates is deleted.
 */

const ADMIN = process.env.STAGING_ADMIN_URL ?? "http://localhost:8082";
const DRAFT = "nadie-transforma-el-sector-solo";
const PUBLISHED = "adios-a-los-silos";
const EBOOK = "ab360-ebook";
const PNG_1X1 = Buffer.from(
  "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==",
  "base64",
);

type Json = Record<string, unknown> & { ok?: boolean; errors?: string[] };
type ListRow = { id: number; slug: string; status: string; title: string };

test.describe.configure({ mode: "serial" });

let adminContext: BrowserContext;
let admin: Page;
let csrf = "";
const created: number[] = [];
// What the new article was before the suite: the tests need it as a draft.
let draftWas = "draft";

async function call(
  action: string,
  init: { method?: "GET" | "POST"; query?: Record<string, string>; data?: unknown; raw?: Buffer } = {},
): Promise<{ status: number; json: Json }> {
  const qs = new URLSearchParams({ action, _csrf: csrf, ...(init.query ?? {}) });
  const url = `${ADMIN}/api.php?${qs}`;
  const res =
    init.method === "POST"
      ? await adminContext.request.post(url, init.raw
          ? { data: init.raw, headers: { "Content-Type": "application/octet-stream" } }
          : { data: init.data ?? {} })
      : await adminContext.request.get(url);
  return { status: res.status(), json: (await res.json()) as Json };
}

async function rows(): Promise<ListRow[]> {
  const { json } = await call("content_list");
  return json.data as ListRow[];
}

async function idOf(slug: string): Promise<number> {
  const row = (await rows()).find((r) => r.slug === slug);
  if (!row) throw new Error(`${slug} is not in the panel`);
  return row.id;
}

async function setStatus(slug: string, status: "draft" | "published") {
  const { status: code, json } = await call("content_status", {
    method: "POST",
    data: { id: await idOf(slug), status },
  });
  expect(code, JSON.stringify(json)).toBe(200);
}

test.beforeAll(async ({ browser }) => {
  adminContext = await browser.newContext();
  await markToursSeen(adminContext);
  admin = await adminContext.newPage();
  // The panel confirms publishing changes with the browser's own dialog.
  admin.on("dialog", (d) => void d.accept());
  await admin.goto(`${ADMIN}/login.php`);
  await admin.fill("#email", "dev@local.com");
  await admin.fill("#password", "dev123");
  await Promise.all([admin.waitForURL(/index\.php/), admin.click("button[type=submit]")]);
  csrf = String(await admin.evaluate("CSRF"));
  expect(csrf).toMatch(/^[a-f0-9]{32,}$/);
  draftWas = (await rows()).find((r) => r.slug === DRAFT)?.status ?? "draft";
  if (draftWas !== "draft") await setStatus(DRAFT, "draft");
});

test.afterAll(async () => {
  for (const id of created) {
    await call("content_delete", { method: "POST", data: { id } });
  }
  if ((await rows()).some((r) => r.slug === DRAFT && r.status !== draftWas)) {
    await setStatus(DRAFT, draftWas === "published" ? "published" : "draft");
  }
  await adminContext.close();
});

test("the panel holds the site's content plus the new article", async () => {
  const bySlug = Object.fromEntries((await rows()).map((r) => [r.slug, r]));
  for (const slug of [PUBLISHED, "la-era-del-dato", "roi-de-la-sostenibilidad", "gemelo-digital-semantico", EBOOK]) {
    expect(bySlug[slug]?.status, slug).toBe("published");
  }
  expect(bySlug[DRAFT]?.title).toBe("Nadie transforma el sector solo");
});

test("the editor opens the draft with its content and publishes it from the panel", async ({ request }) => {
  await admin.goto(`${ADMIN}/index.php`);
  await admin.locator('.nav-item[data-section="contenido"]').click();
  const row = admin.locator("li.ce-row").filter({ hasText: "Nadie transforma el sector solo" });
  await expect(row).toContainText("Borrador");

  await admin.getByRole("button", { name: "Editar Nadie transforma el sector solo" }).click();
  const dialog = admin.locator("#ce-dialog");
  await expect(dialog).toBeVisible();
  await expect(dialog.getByLabel("Título", { exact: true }).first()).toHaveValue("Nadie transforma el sector solo");
  // Block texts are textarea values, not text nodes.
  await expect
    .poll(() => dialog.locator("textarea").evaluateAll((els) =>
      els.some((e) => (e as HTMLTextAreaElement).value.startsWith("En 2012, el Ayuntamiento de Barcelona y BIMSA"))))
    .toBe(true);

  // Scrolled down to the end of the text, as after reading it through.
  await admin.locator("#ce-body").evaluate((body) => { body.scrollTop = body.scrollHeight; });
  const save = admin.locator('#ce-foot [data-act="save"]');
  const outcome = admin.locator("#ce-foot-msg");

  await dialog.getByRole("button", { name: "Publicar", exact: true }).click();
  await expect(admin.locator("#ce-badge")).toHaveText("Publicado");
  // The outcome shows next to the buttons, wherever the editor is scrolled...
  await expect(outcome).toHaveText("Contenido publicado. Ya se puede ver en la web.");
  await expect(outcome).toBeInViewport();
  // ...and «Guardar cambios», now where «Publicar» was, has nothing to save.
  await expect(save).toHaveText("Guardar cambios");
  await expect(save).toBeDisabled();
  expect((await request.get(`/es/resources/${DRAFT}/`)).status()).toBe(200);

  await dialog.getByRole("button", { name: "Despublicar", exact: true }).click();
  await expect(admin.locator("#ce-badge")).toHaveText("Borrador");
  await expect(outcome).toHaveText("Contenido despublicado. Ya no se ve en la web.");
  expect((await request.get(`/es/resources/${DRAFT}/`)).status()).toBe(404);

  // A change can be saved again, and the old outcome goes away.
  const kicker = dialog.getByLabel("Antetítulo", { exact: true }).first();
  const original = await kicker.inputValue();
  await kicker.fill(`${original} `);
  await expect(save).toBeEnabled();
  await expect(outcome).toHaveCount(0);
  await kicker.fill(original);
  await admin.getByRole("button", { name: "Cerrar el editor" }).click();
  await expect(dialog).toBeHidden();
});

test("a new article can be saved as a draft before anything is typed", async () => {
  await admin.goto(`${ADMIN}/index.php`);
  await admin.locator('.nav-item[data-section="contenido"]').click();
  await admin.locator("#btn-new-article").click();
  await expect(admin.locator("#ce-title")).toHaveText("Nuevo artículo");
  await expect(admin.locator('#ce-foot [data-act="save"]')).toBeEnabled();
  await admin.getByRole("button", { name: "Cerrar el editor" }).click();
  await expect(admin.locator("#ce-dialog")).toBeHidden();
});

test("a new article's address field starts empty and says it fills in from the title", async () => {
  await admin.goto(`${ADMIN}/index.php`);
  await admin.locator('.nav-item[data-section="contenido"]').click();
  await admin.locator("#btn-new-article").click();
  const slug = admin.locator("#ce-slug");
  const help = admin.locator("#ce-slug-url");
  await expect(slug).toHaveValue("");
  // No example inside the field: an existing article's address looked filled in.
  expect(await slug.getAttribute("placeholder")).toBeNull();
  await expect(help).toHaveText("Se rellena sola al escribir el título.");

  await admin.locator("#ce-dialog").getByLabel("Título", { exact: true }).first().fill("Prueba de dirección");
  await expect(slug).toHaveValue("prueba-de-direccion");
  await expect(help).toContainText("/es/resources/prueba-de-direccion/");
  // Once edited by hand it no longer follows the title.
  await slug.fill("");
  await expect(help).toHaveText("Escribe la dirección: letras minúsculas, números y guiones.");

  await admin.getByRole("button", { name: "Cerrar el editor" }).click();
  await expect(admin.locator("#ce-dialog")).toBeHidden();
});

test("a published article comes from the server with its content and SEO tags", async ({ request }) => {
  const res = await request.get(`/es/resources/${PUBLISHED}/`);
  expect(res.status()).toBe(200);
  const html = await res.text();
  expect(html).toContain("<h1");
  expect(html).toContain('data-slug="adios-a-los-silos"');
  expect(html).toContain('<link rel="canonical" href="https://yutopias.com/es/resources/adios-a-los-silos/">');
  expect(html).toContain('<meta property="og:image" content="https://yutopias.com/images/articles/adios-a-los-silos.jpg">');
  expect(html).toContain('"@type":"Article"');
  expect(html).not.toContain("noindex");
  expect(html.match(/<link rel="canonical"/g)).toHaveLength(1);
  expect(html).not.toMatch(/href="[^"]*__shell__/);
});

test("the language switchers on an article page lead to the same article", async ({ page }) => {
  await page.goto(`/es/resources/${PUBLISHED}/`);
  await page.waitForLoadState("networkidle");
  const hrefs = await page.$$eval("a[hreflang]", (as) => as.map((a) => a.getAttribute("href")));
  expect(hrefs.length).toBeGreaterThan(0);
  for (const href of hrefs) {
    expect(href).toMatch(new RegExp(`^/(es|en|ca)/resources/${PUBLISHED}/$`));
  }

  await page.getByRole("button", { name: /idioma|language/i }).click();
  await page.getByRole("option", { name: "English" }).click();
  await expect(page).toHaveURL(new RegExp(`/en/resources/${PUBLISHED}/$`));
  await expect(page.locator("#resource-slot h1")).toBeVisible();
});

test("after hydration the article stays and the head keeps one canonical and no noindex", async ({ page }) => {
  await page.goto(`/es/resources/${PUBLISHED}/`);
  const article = page.locator("#resource-slot article[data-resource]");
  await expect(article).toBeVisible();
  await page.waitForLoadState("networkidle");
  await expect(article.locator("h1")).toBeVisible();
  expect(await page.title()).toBe(await article.getAttribute("data-title"));
  await expect(page.locator('link[rel="canonical"]')).toHaveCount(1);
  await expect(page.locator('link[rel="canonical"]')).toHaveAttribute(
    "href",
    "https://yutopias.com/es/resources/adios-a-los-silos/",
  );
  await expect(page.locator('meta[name="robots"]')).toHaveCount(0);
});

test("going back to an article after a client-side navigation shows it again", async ({ page }) => {
  await page.goto(`/es/resources/${PUBLISHED}/`);
  await expect(page.locator("#resource-slot h1")).toBeVisible();
  await page.waitForLoadState("networkidle");
  const title = await page.locator("#resource-slot h1").textContent();

  // The shell's own back link is a client-side navigation, unlike the
  // breadcrumb inside the server-rendered article.
  await page.getByRole("link", { name: "Volver a Recursos" }).click();
  await expect(page).toHaveURL(/\/es\/resources\/?$/);
  await page.goBack();
  await expect(page).toHaveURL(new RegExp(`/es/resources/${PUBLISHED}/$`));
  await expect(page.locator("#resource-slot h1")).toHaveText(title ?? "");
});

test("a draft is not on the site until previewed, and a preview is never indexed", async ({ request }) => {
  expect((await request.get(`/es/resources/${DRAFT}/`)).status()).toBe(404);

  const { json } = await call("content_preview", { method: "POST", data: { id: await idOf(DRAFT), locale: "es" } });
  const url = new URL(String(json.url));
  const res = await request.get(url.pathname + url.search);
  expect(res.status()).toBe(200);
  expect(res.headers()["x-robots-tag"]).toContain("noindex");
  const html = await res.text();
  expect(html).toContain('<meta name="robots" content="noindex, nofollow">');
  expect(html).toContain("Nadie transforma el sector solo");
  for (const piece of [">LEED</span>", ">-48 %</p>", "Lo que puedes hacer esta semana", "¿Construir sostenible cuesta más?", "Seguir en LinkedIn", "Solicita un diagnóstico"]) {
    expect(html, piece).toContain(piece);
  }
  expect(html).toContain('"@type":"FAQPage"');

  const list = (await (await request.get("/api/resources.php?locale=es")).json()) as { items: { slug: string }[] };
  expect(list.items.map((i) => i.slug)).not.toContain(DRAFT);
});

test("a preview from the panel opens straight on the article, without the site's intro", async ({ page }) => {
  const { json } = await call("content_preview", { method: "POST", data: { id: await idOf(DRAFT), locale: "es" } });
  const url = new URL(String(json.url));
  // The intro removes itself after a few seconds: record whether it ever showed.
  await page.addInitScript(() => {
    new MutationObserver(() => {
      if (document.querySelector(".intro-stage")) (window as unknown as { introShown?: boolean }).introShown = true;
    }).observe(document, { childList: true, subtree: true });
  });
  // A fresh page, like the new tab the panel opens: nothing in sessionStorage.
  await page.goto(url.pathname + url.search);
  await expect(page.locator("#resource-slot h1")).toHaveText("Nadie transforma el sector solo");
  await page.waitForLoadState("networkidle");
  await expect(page.locator("#intro-shield")).toBeHidden();
  expect(await page.evaluate(() => (window as unknown as { introShown?: boolean }).introShown)).toBeUndefined();
});

test("a first visit to a published article still opens with the site's intro", async ({ page }) => {
  await page.goto(`/es/resources/${PUBLISHED}/`);
  await expect(page.locator(".intro-stage")).toBeVisible();
});

test("publishing from the panel puts the article on the site, in the listing and the sitemap", async ({ page, request }) => {
  await setStatus(DRAFT, "published");

  expect((await request.get(`/es/resources/${DRAFT}/`)).status()).toBe(200);
  const english = await request.get(`/en/resources/${DRAFT}/`, { maxRedirects: 0 });
  expect(english.status()).toBe(302);
  expect(english.headers()["location"]).toBe(`/es/resources/${DRAFT}/`);

  await page.goto("/es/resources/");
  await expect(page.locator(`a[href="/es/resources/${DRAFT}/"]`).first()).toBeVisible();
  const sitemap = await (await request.get("/sitemap-resources.xml")).text();
  expect(sitemap).toContain(`https://yutopias.com/es/resources/${DRAFT}/`);
  expect(sitemap).not.toContain(`https://yutopias.com/en/resources/${DRAFT}/`);

  await setStatus(DRAFT, "draft");
  expect((await request.get(`/es/resources/${DRAFT}/`)).status()).toBe(404);
});

test("an eBook page mounts the lead form inside the box the server rendered", async ({ page }) => {
  await page.goto(`/es/resources/${EBOOK}/`);
  await expect(page.locator('#resource-slot article[data-type="ebook"]')).toBeVisible();
  await expect(page.locator("[data-ebook-form] form")).toBeVisible();
});

test("an upload is served from /media with its type and a year of cache", async ({ request }) => {
  const sha256 = createHash("sha256").update(PNG_1X1).digest("hex");
  const begin = await call("media_begin", {
    method: "POST",
    data: { name: "e2e.png", size: PNG_1X1.length, kind: "image", sha256 },
  });
  expect(begin.status, JSON.stringify(begin.json)).toBe(200);
  let url = "";
  if (begin.json.done) {
    url = String((begin.json.media as { url: string }).url);
  } else {
    const id = String(begin.json.id);
    expect((await call("media_chunk", { method: "POST", query: { id, seq: "0" }, raw: PNG_1X1 })).status).toBe(200);
    const finish = await call("media_finish", { method: "POST", data: { id: Number(id) } });
    url = String((finish.json.media as { url: string }).url);
  }
  expect(url).toBe(`/media/${sha256}.png`);

  const res = await request.get(url);
  expect(res.status()).toBe(200);
  expect(res.headers()["content-type"]).toBe("image/png");
  expect(res.headers()["cache-control"]).toContain("immutable");
  expect(Buffer.compare(await res.body(), PNG_1X1)).toBe(0);
  expect((await request.get(`/media/${sha256}.jpg`)).status()).toBe(404);
});

test("text typed in the panel cannot inject markup into the page", async ({ page, request }) => {
  const saved = await call("content_save", {
    method: "POST",
    data: {
      slug: "e2e-prueba-de-escape",
      type: "article",
      status: "published",
      published_at: "2026-11-30",
      cover_src: "/images/articles/la-era-del-dato.jpg",
      categories: ["datos"],
      translations: {
        es: {
          title: '<script>window.__xss = 1</script>"',
          excerpt: "<img src=x onerror=\"window.__xss = 2\">",
          blocks: [
            { type: "paragraph", text: "[clic](javascript:window.__xss=3) **seguro**" },
            { type: "cta", title: "T", text: "", buttonLabel: "Ir", buttonUrl: "javascript:window.__xss=4" },
          ],
        },
      },
    },
  });
  expect(saved.status, JSON.stringify(saved.json)).toBe(200);
  created.push(Number(saved.json.id));

  const html = await (await request.get("/es/resources/e2e-prueba-de-escape/")).text();
  expect(html).not.toContain("<script>window.__xss");
  expect(html).not.toContain("<img src=x");
  expect(html).not.toContain("javascript:");
  await page.goto("/es/resources/e2e-prueba-de-escape/");
  await page.waitForLoadState("networkidle");
  expect(await page.evaluate(() => (window as unknown as { __xss?: number }).__xss)).toBeUndefined();
});

test("server routes: the shell and the library are private, URLs end in a slash", async ({ request }) => {
  expect((await request.get("/es/resources/__shell__/")).status()).toBe(404);
  expect((await request.get("/api/_resources.php")).status()).toBe(404);
  const noSlash = await request.get(`/es/resources/${PUBLISHED}`, { maxRedirects: 0 });
  expect(noSlash.status()).toBe(301);
  expect(noSlash.headers()["location"]).toMatch(new RegExp(`/es/resources/${PUBLISHED}/$`));
  expect((await request.get("/es/resources/no-existe/")).status()).toBe(404);
});

// ── Save and publish feedback in the editor (probes from the S5 verification) ──

/** A draft complete enough to publish, made through the API and deleted in afterAll. */
async function makeProbeItem(): Promise<{ id: number; title: string }> {
  const slug = `e2e-sonda-${Date.now()}-${created.length}`;
  const title = `Sonda ${slug.slice(-6)}`;
  const saved = await call("content_save", {
    method: "POST",
    data: {
      slug,
      type: "article",
      status: "draft",
      published_at: "2026-11-30",
      cover_src: `/media/${"a".repeat(64)}.jpg`,
      categories: ["estrategia"],
      translations: { es: { title, excerpt: "Entradilla", blocks: [{ type: "paragraph", text: "Texto de prueba" }] } },
    },
  });
  expect(saved.status, JSON.stringify(saved.json)).toBe(200);
  const id = Number(saved.json.id);
  created.push(id);
  return { id, title };
}

async function openProbeEditor(title: string) {
  await admin.goto(`${ADMIN}/index.php`);
  await admin.locator('.nav-item[data-section="contenido"]').click();
  await admin.getByRole("button", { name: `Editar ${title}` }).click();
  await expect(admin.locator("#ce-dialog").getByLabel("Título", { exact: true }).first()).toHaveValue(title);
}

async function closeProbeEditor() {
  await admin.evaluate(() => { CE.uploads = 0; });
  await admin.getByRole("button", { name: "Cerrar el editor" }).click();
  await expect(admin.locator("#ce-dialog")).toBeHidden();
}

test("a failed save shows the error next to the buttons and leaves save enabled", async () => {
  const { title } = await makeProbeItem();
  await openProbeEditor(title);
  try {
    const kicker = admin.locator("#ce-dialog").getByLabel("Antetítulo", { exact: true }).first();
    await kicker.fill("Cambio");
    await admin.route("**/api.php?action=content_save*", (route) =>
      route.fulfill({ status: 422, contentType: "application/json", body: JSON.stringify({ ok: false, errors: ["Falta algo."] }) }));
    const save = admin.locator('#ce-foot [data-act="save"]');
    await save.click();
    const outcome = admin.locator("#ce-foot-msg");
    await expect(outcome).toHaveText("No se ha podido guardar. Revisa el aviso de arriba.");
    await expect(outcome).toHaveClass(/error/);
    await expect(save).toBeEnabled();
  } finally {
    await admin.unroute("**/api.php?action=content_save*");
    await closeProbeEditor();
  }
});

test("a click forced on the disabled save button sends no request", async () => {
  const { title } = await makeProbeItem();
  await openProbeEditor(title);
  try {
    const saves: string[] = [];
    const onRequest = (r: import("@playwright/test").Request) => { if (r.url().includes("action=content_save")) saves.push(r.url()); };
    admin.on("request", onRequest);
    const save = admin.locator('#ce-foot [data-act="save"]');
    await expect(save).toBeDisabled();
    await save.click({ force: true });
    await admin.waitForTimeout(500);
    admin.off("request", onRequest);
    expect(saves).toHaveLength(0);
  } finally {
    await closeProbeEditor();
  }
});

test("saving while a file is still uploading waits, with the notice next to the buttons", async () => {
  const { title } = await makeProbeItem();
  await openProbeEditor(title);
  try {
    await admin.locator("#ce-dialog").getByLabel("Antetítulo", { exact: true }).first().fill("Cambio");
    await admin.evaluate(() => { CE.uploads = 1; });
    await admin.locator('#ce-foot [data-act="save"]').click();
    await expect(admin.locator("#ce-foot-msg")).toHaveText("Espera a que termine la subida del archivo antes de guardar.");
  } finally {
    await closeProbeEditor();
  }
});

test("after publishing, «Guardar cambios» says the changes are already on the web", async () => {
  const { title } = await makeProbeItem();
  await openProbeEditor(title);
  try {
    const dialog = admin.locator("#ce-dialog");
    await dialog.getByRole("button", { name: "Publicar", exact: true }).click();
    await expect(admin.locator("#ce-badge")).toHaveText("Publicado");
    await dialog.getByLabel("Antetítulo", { exact: true }).first().fill("Cambio publicado");
    const save = admin.locator('#ce-foot [data-act="save"]');
    await expect(save).toHaveText("Guardar cambios");
    await save.click();
    await expect(admin.locator("#ce-foot-msg")).toHaveText("Cambios guardados. Ya se ven en la web.");
  } finally {
    await closeProbeEditor();
  }
});
