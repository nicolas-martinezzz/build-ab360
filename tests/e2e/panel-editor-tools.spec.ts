import { expect, test, type BrowserContext, type Page } from "@playwright/test";

/**
 * Editor tools of the panel, end to end on the staging stack (`npm run staging`).
 * See odd/tasks/panel-editor-tools.md. Logged in with the staging seed user,
 * on the panel's own origin. It creates its own item and deletes it afterwards.
 */

const ADMIN = process.env.STAGING_ADMIN_URL ?? "http://localhost:8082";

type Json = Record<string, unknown> & { ok?: boolean; errors?: string[] };

test.describe.configure({ mode: "serial" });

let adminContext: BrowserContext;
let admin: Page;
let csrf = "";
let itemId = 0;

const slug = `e2e-historial-${Date.now()}`;
const TITLES = ["Historial A", "Historial B", "Historial C"];

async function call(
  action: string,
  init: { method?: "GET" | "POST"; query?: Record<string, string>; data?: unknown } = {},
): Promise<{ status: number; json: Json }> {
  const qs = new URLSearchParams({ action, _csrf: csrf, ...(init.query ?? {}) });
  const url = `${ADMIN}/api.php?${qs}`;
  const res =
    init.method === "POST"
      ? await adminContext.request.post(url, { data: init.data ?? {} })
      : await adminContext.request.get(url);
  return { status: res.status(), json: (await res.json()) as Json };
}

test.beforeAll(async ({ browser }) => {
  adminContext = await browser.newContext();
  admin = await adminContext.newPage();
  // The panel confirms some actions with the browser's own dialog.
  admin.on("dialog", (d) => void d.accept());
  await admin.goto(`${ADMIN}/login.php`);
  await admin.fill("#email", "dev@local.com");
  await admin.fill("#password", "dev123");
  await Promise.all([admin.waitForURL(/index\.php/), admin.click("button[type=submit]")]);
  csrf = String(await admin.evaluate("CSRF"));
  expect(csrf).toMatch(/^[a-f0-9]{32,}$/);

  const created = await call("content_save", {
    method: "POST",
    data: {
      slug,
      type: "article",
      status: "published",
      published_at: "2026-11-30",
      cover_src: `/media/${"a".repeat(64)}.jpg`,
      categories: ["estrategia"],
      translations: {
        es: { title: TITLES[0], excerpt: "Entradilla", blocks: [{ type: "paragraph", text: "Texto de prueba" }] },
      },
    },
  });
  expect(created.status, JSON.stringify(created.json)).toBe(200);
  itemId = Number(created.json.id);
});

test.afterAll(async () => {
  if (itemId) await call("content_delete", { method: "POST", data: { id: itemId } });
  await adminContext.close();
});

test("version history: restoring an old version loads it as unsaved changes until it is saved", async ({ request }) => {
  await admin.goto(`${ADMIN}/index.php`);
  await admin.locator('.nav-item[data-section="contenido"]').click();
  await admin.getByRole("button", { name: `Editar ${TITLES[0]}` }).click();
  const dialog = admin.locator("#ce-dialog");
  const title = dialog.getByLabel("Título", { exact: true }).first();
  await expect(title).toHaveValue(TITLES[0]);

  // A new item has no history to open until it is saved: this one is saved already.
  const save = admin.locator('#ce-foot [data-act="save"]');
  for (const next of [TITLES[1], TITLES[2]]) {
    await title.fill(next);
    await save.click();
    await expect(admin.locator("#ce-foot-msg")).toBeVisible();
    await expect(save).toBeDisabled();
  }

  await dialog.getByRole("button", { name: "Historial", exact: true }).click();
  const history = admin.locator('[role="dialog"][aria-labelledby="ce-hist-title"]');
  const versions = history.locator(".ce-version");
  // Newest first: B (replaced by the second save), then A (replaced by the first).
  await expect(versions).toHaveCount(2);
  await expect(versions.nth(0)).toContainText(TITLES[1]);
  await expect(versions.nth(0)).toContainText("Publicado");
  await expect(versions.nth(0)).toContainText("dev@local.com");
  await expect(versions.nth(1)).toContainText(TITLES[0]);

  await versions.nth(1).getByRole("button", { name: "Restaurar" }).click();

  // Loaded in the editor, but not saved.
  await expect(history).toBeHidden();
  await expect(title).toHaveValue(TITLES[0]);
  await expect(admin.locator("#ce-state")).toHaveText("Cambios sin guardar");
  await expect(save).toBeEnabled();
  await expect(admin.locator("#ce-foot-msg")).toContainText("cargada. Revisa el contenido y guárdalo para aplicarla.");
  const stored = await call("content_get", { query: { id: String(itemId) } });
  expect((stored.json.data as { translations: { es: { title: string } } }).translations.es.title).toBe(TITLES[2]);

  await save.click();
  await expect(admin.locator("#ce-state")).toHaveText("Guardado");
  const html = await (await request.get(`/es/resources/${slug}/`)).text();
  expect(html).toContain(TITLES[0]);
  expect(html).not.toContain(TITLES[2]);

  await admin.getByRole("button", { name: "Cerrar el editor" }).click();
  await expect(dialog).toBeHidden();
});

test("version history: an item that was never changed has an empty list, and a missing version is a 404", async () => {
  const fresh = await call("content_save", {
    method: "POST",
    data: { slug: `${slug}-vacio`, type: "article", status: "draft", published_at: "2026-11-30" },
  });
  const freshId = Number(fresh.json.id);
  try {
    const list = await call("content_versions", { query: { id: String(freshId) } });
    expect(list.json.data).toEqual([]);
    const missing = await call("content_version_get", { query: { id: "999999999" } });
    expect(missing.status).toBe(404);
    expect(missing.json.errors?.[0]).toBe("Esa versión ya no existe.");
  } finally {
    await call("content_delete", { method: "POST", data: { id: freshId } });
  }
});

test("each language tab is spell-checked in its own language", async () => {
  await admin.goto(`${ADMIN}/index.php`);
  await admin.locator('.nav-item[data-section="contenido"]').click();
  await admin.locator("#btn-new-article").click();
  const panel = admin.locator("#ce-panel");
  for (const lang of ["es", "en", "ca"]) {
    await admin.locator(`#ce-tab-${lang}`).click();
    await expect(panel).toHaveAttribute("lang", lang);
    // A one-line field too: some browsers only check multi-line ones by default.
    const title = panel.getByLabel("Título", { exact: true });
    expect(await title.evaluate((el) => [(el as HTMLInputElement).spellcheck, el.closest("[lang]")?.getAttribute("lang")]))
      .toEqual([true, lang]);
  }
  // The address is not prose: it stays out of the spell-checker.
  expect(await admin.locator("#ce-slug").evaluate((el) => (el as HTMLInputElement).spellcheck)).toBe(false);
  await admin.getByRole("button", { name: "Cerrar el editor" }).click();
  await expect(admin.locator("#ce-dialog")).toBeHidden();
});
