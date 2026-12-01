import { expect, test, type Page } from "@playwright/test";

/**
 * The site's intro and the panel's previews (see odd/tasks/resources-cms.md):
 * a preview opens straight on the content, a normal first visit plays the intro,
 * and the intro does not come back within the same tab.
 * The intro removes itself after a few seconds, so each page records whether
 * `.intro-stage` ever appeared.
 */

async function recordIntro(page: Page) {
  await page.addInitScript(() => {
    new MutationObserver(() => {
      if (document.querySelector(".intro-stage")) (window as unknown as { introShown?: boolean }).introShown = true;
    }).observe(document, { childList: true, subtree: true });
  });
}

const introShown = (page: Page) =>
  page.evaluate(() => (window as unknown as { introShown?: boolean }).introShown === true);

test("a ?preview= address never shows the intro", async ({ page }) => {
  await recordIntro(page);
  await page.goto("/es/?preview=abc");
  await page.waitForLoadState("networkidle");
  await expect(page.locator("#intro-shield")).toBeHidden();
  expect(await introShown(page)).toBe(false);
});

test("without ?preview= (even with ?nopreview=1) the intro shows", async ({ page }) => {
  await recordIntro(page);
  await page.goto("/es/?nopreview=1");
  await expect(page.locator(".intro-stage")).toBeVisible();
  expect(await introShown(page)).toBe(true);
});

test("in one tab the intro plays once: not again on the next page", async ({ page }) => {
  await recordIntro(page);
  await page.goto("/es/");
  await expect(page.locator(".intro-stage")).toBeVisible();
  // It removes itself after a few seconds.
  await expect(page.locator(".intro-stage")).toHaveCount(0, { timeout: 30_000 });

  await page.goto("/es/programa/");
  await page.waitForLoadState("networkidle");
  await expect(page.locator("#intro-shield")).toBeHidden();
  expect(await introShown(page)).toBe(false);
});
