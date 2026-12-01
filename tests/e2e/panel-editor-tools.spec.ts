import { expect, test, type BrowserContext, type Page } from "@playwright/test";
import { sampleDocx } from "./fixtures/docx";
import { markToursSeen } from "./fixtures/panel-tours";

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
  await markToursSeen(adminContext);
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
  // One version per row: the next row does not cover the newest one's «Restaurar».
  const [first, second] = [await versions.nth(0).boundingBox(), await versions.nth(1).boundingBox()];
  expect(first!.y + first!.height).toBeLessThanOrEqual(second!.y + 1);
  await versions.nth(0).getByRole("button", { name: "Restaurar" }).click({ trial: true, timeout: 3000 });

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

test("drag and drop: dragging a block's handle reorders the blocks, and the arrows still work", async () => {
  const dragSlug = `e2e-arrastrar-${Date.now()}`;
  const made = await call("content_save", {
    method: "POST",
    data: {
      slug: dragSlug,
      type: "article",
      status: "draft",
      published_at: "2026-11-30",
      translations: {
        es: {
          title: "Arrastrar",
          blocks: ["A", "B", "C"].map((text) => ({ type: "paragraph", text })),
        },
      },
    },
  });
  expect(made.status, JSON.stringify(made.json)).toBe(200);
  const dragId = Number(made.json.id);
  try {
    // Tall enough for the three cards, so both handles are on screen at once.
    await admin.setViewportSize({ width: 1280, height: 1800 });
    await admin.goto(`${ADMIN}/index.php`);
    await admin.locator('.nav-item[data-section="contenido"]').click();
    await admin.getByRole("button", { name: "Editar Arrastrar" }).click();
    const texts = admin.locator("#ce-blocks .ce-block textarea");
    const values = () => texts.evaluateAll((els) => els.map((el) => (el as HTMLTextAreaElement).value));
    await expect(texts).toHaveCount(3);
    await expect.poll(values).toEqual(["A", "B", "C"]);

    // Drag C's handle above A (Sortable runs on mouse events here, not native drag).
    const handles = admin.getByRole("button", { name: "Arrastrar para mover el bloque" });
    await expect(handles).toHaveCount(3);
    await handles.nth(2).scrollIntoViewIfNeeded();
    const from = (await handles.nth(2).boundingBox())!;
    const to = (await handles.nth(0).boundingBox())!;
    await admin.mouse.move(from.x + from.width / 2, from.y + from.height / 2);
    await admin.mouse.down();
    await admin.mouse.move(from.x + from.width / 2, from.y - 20, { steps: 5 });
    await admin.mouse.move(to.x + to.width / 2, to.y - 10, { steps: 15 });
    await admin.mouse.move(to.x + to.width / 2, to.y - 4, { steps: 5 });
    await admin.mouse.up();

    await expect.poll(values).toEqual(["C", "A", "B"]);
    await expect(admin.locator("#ce-state")).toHaveText("Cambios sin guardar");

    await admin.locator('#ce-foot [data-act="save"]').click();
    await expect(admin.locator("#ce-state")).toHaveText("Guardado");
    const stored = await call("content_get", { query: { id: String(dragId) } });
    const blocks = (stored.json.data as { translations: { es: { blocks: { text: string }[] } } }).translations.es.blocks;
    expect(blocks.map((b) => b.text)).toEqual(["C", "A", "B"]);

    // Previous behaviour: the arrows still move a block.
    await admin.getByRole("button", { name: "Subir: Párrafo (bloque 3)" }).click();
    await expect.poll(values).toEqual(["C", "B", "A"]);

    await admin.getByRole("button", { name: "Cerrar el editor" }).click();
  } finally {
    await call("content_delete", { method: "POST", data: { id: dragId } });
  }
});

test.describe("guided tours", () => {
  // A fresh browser: nothing has been seen yet, so the tours start by themselves.
  async function freshPanel(browser: import("@playwright/test").Browser, seen: string[] = []) {
    const ctx = await browser.newContext();
    if (seen.length) {
      await ctx.addInitScript((keys) => keys.forEach((k) => localStorage.setItem(k, "1")), seen);
    }
    const page = await ctx.newPage();
    await page.goto(`${ADMIN}/login.php`);
    await page.fill("#email", "dev@local.com");
    await page.fill("#password", "dev123");
    await Promise.all([page.waitForURL(/index\.php/), page.click("button[type=submit]")]);
    return { ctx, page };
  }

  test("the list tour starts by itself once, can be walked to the end and does not come back", async ({ browser }) => {
    const { ctx, page } = await freshPanel(browser);
    try {
      await page.locator('.nav-item[data-section="contenido"]').click();
      const pop = page.locator(".driver-popover");
      await expect(pop).toBeVisible();
      await expect(pop.locator(".driver-popover-progress-text")).toContainText(/^1 de \d+$/);
      await expect(pop.getByRole("button", { name: "Anterior" })).toBeDisabled();
      const total = Number((await pop.locator(".driver-popover-progress-text").innerText()).split(" de ")[1]);
      for (let step = 1; step < total; step++) {
        await pop.getByRole("button", { name: "Siguiente" }).click();
        await expect(pop.locator(".driver-popover-progress-text")).toHaveText(`${step + 1} de ${total}`);
      }
      await pop.getByRole("button", { name: "Entendido" }).click();
      await expect(pop).toBeHidden();
      expect(await page.evaluate(() => localStorage.getItem("ce-tour-list-v1"))).toBe("1");

      await page.reload();
      await page.locator('.nav-item[data-section="contenido"]').click();
      await expect(page.locator("#ct-list .ce-row").first()).toBeVisible();
      await page.waitForTimeout(800);
      await expect(page.locator(".driver-popover")).toHaveCount(0);

      // «¿Cómo funciona?» shows it again.
      await page.getByRole("button", { name: "¿Cómo funciona?" }).click();
      await expect(page.locator(".driver-popover")).toBeVisible();
      await page.keyboard.press("Escape");
      await expect(page.locator(".driver-popover")).toHaveCount(0);
    } finally {
      await ctx.close();
    }
  });

  test("the editor tour starts the first time the editor opens, and the ? button repeats it", async ({ browser }) => {
    const { ctx, page } = await freshPanel(browser, ["ce-tour-list-v1"]);
    try {
      await page.locator('.nav-item[data-section="contenido"]').click();
      await page.locator("#btn-new-article").click();
      const pop = page.locator(".driver-popover");
      await expect(pop).toBeVisible();
      await expect(pop.locator(".driver-popover-title")).toHaveText("Datos generales");
      // Escape closes the tour, not the editor behind it.
      await page.keyboard.press("Escape");
      await expect(pop).toHaveCount(0);
      await expect(page.locator("#ce-dialog")).toBeVisible();
      expect(await page.evaluate(() => localStorage.getItem("ce-tour-editor-v1"))).toBe("1");

      await page.getByRole("button", { name: "Ver el recorrido del editor" }).click();
      await expect(pop).toBeVisible();
      await page.keyboard.press("Escape");
      await page.getByRole("button", { name: "Cerrar el editor" }).click();
      await expect(page.locator("#ce-dialog")).toBeHidden();
    } finally {
      await ctx.close();
    }
  });
});

test("Word import: a .docx becomes blocks in the open tab, and what it cannot import is reported", async () => {
  await admin.goto(`${ADMIN}/index.php`);
  await admin.locator('.nav-item[data-section="contenido"]').click();
  await admin.locator("#btn-new-article").click();
  const dialog = admin.locator("#ce-dialog");
  try {
    const input = dialog.locator("#ce-docx");
    await input.setInputFiles({
      name: "guia.docx",
      mimeType: "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
      buffer: sampleDocx(),
    });

    await expect(admin.locator("#ce-foot-msg")).toContainText("Importados 7 bloques");
    const msg = admin.locator("#ce-msg");
    await expect(msg).toContainText("Importados 7 bloques de «guia.docx». Revisa el texto y guárdalo.");
    await expect(msg).toContainText("No se han importado 1 imagen ni 1 tabla: añádelas a mano.");
    await expect(admin.locator("#ce-state")).toHaveText("Cambios sin guardar");

    const es = await admin.evaluate(() => CE.item.translations.es);
    expect(es.title).toBe("Guía de prueba");
    expect(es.blocks).toEqual([
      { type: "heading", level: 2, text: "Primera sección" },
      { type: "paragraph", text: "Texto con **negrita** y un [enlace](https://example.com/)" },
      { type: "paragraph", text: "Mira esto aquí" },
      { type: "list", style: "bullet", items: ["Uno", "Dos"] },
      { type: "list", style: "number", items: ["Primero", "Segundo"] },
      { type: "heading", level: 3, text: "Apartado" },
      { type: "quote", text: "Una cita", attribution: "" },
    ]);

    // A file that is not a Word document is refused with a clear message, and nothing changes.
    await input.setInputFiles({ name: "roto.docx", mimeType: "application/octet-stream", buffer: Buffer.from("no es un zip") });
    await expect(msg).toContainText("No se ha podido leer el archivo");
    expect(await admin.evaluate(() => CE.item.translations.es.blocks.length)).toBe(7);
  } finally {
    // Nothing was saved, so there is nothing to delete: just leave the editor.
    await admin.getByRole("button", { name: "Cerrar el editor" }).click();
    await expect(dialog).toBeHidden();
  }
});
