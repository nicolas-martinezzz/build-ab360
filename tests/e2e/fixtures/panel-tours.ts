import type { BrowserContext } from "@playwright/test";

/** The guided tours start by themselves the first time: tests that are not about them skip them. */
export async function markToursSeen(context: BrowserContext) {
  await context.addInitScript(() => {
    try {
      localStorage.setItem("ce-tour-list-v1", "1");
      localStorage.setItem("ce-tour-editor-v1", "1");
    } catch {
      /* storage blocked: the tour just runs */
    }
  });
}
