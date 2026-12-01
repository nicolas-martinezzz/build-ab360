import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { cleanup, render, screen, waitFor } from "@testing-library/react";
import { NextIntlClientProvider } from "next-intl";
import { renderToStaticMarkup } from "react-dom/server";
import messages from "@/messages/es.json";
import { ResourceSlot } from "./ResourceSlot";

// next-intl's Link needs the request/router context, which this unit does not
// exercise.
vi.mock("@/i18n/navigation", () => ({
  Link: ({ children, href }: { children: React.ReactNode; href: string }) => <a href={href}>{children}</a>,
}));

const wrap = (ui: React.ReactNode) => (
  <NextIntlClientProvider locale="es" messages={messages}>
    {ui}
  </NextIntlClientProvider>
);

const phpArticle = (type: "article" | "ebook") =>
  `<div id="resource-slot"><article data-resource="" data-slug="mi-slug" data-type="${type}" data-title="Titulo del documento" data-pdf="/media/abc.pdf"><p id="php-p">Hola</p>${
    type === "ebook" ? '<div class="mt-6" data-ebook-form=""></div>' : ""
  }</article></div>`;

const hydrateFilled = (type: "article" | "ebook") => {
  const container = document.createElement("div");
  container.innerHTML = phpArticle(type);
  document.body.appendChild(container);
  render(wrap(<ResourceSlot locale="es" />), { container, hydrate: true });
  return container;
};

const jsonResponse = (body: unknown, status = 200) =>
  new Response(JSON.stringify(body), { status, headers: { "Content-Type": "application/json" } });

beforeEach(() => {
  document.title = "";
  window.history.pushState({}, "", "/es/resources/mi-slug/");
});
afterEach(() => {
  cleanup();
  document.body.innerHTML = "";
  vi.unstubAllGlobals();
});

describe("ResourceSlot server markup", () => {
  it("is exactly the empty slot", () => {
    expect(renderToStaticMarkup(wrap(<ResourceSlot locale="es" />))).toBe('<div id="resource-slot"></div>');
  });
});

describe("ResourceSlot with PHP content", () => {
  it("leaves what PHP rendered and sets the document title", async () => {
    const fetchMock = vi.fn();
    vi.stubGlobal("fetch", fetchMock);
    const container = hydrateFilled("article");
    await waitFor(() => expect(document.title).toBe("Titulo del documento"));
    expect(container.querySelector("#php-p")?.textContent).toBe("Hola");
    expect(fetchMock).not.toHaveBeenCalled();
  });

  it("keeps the article's title when the shell's metadata is applied after hydration", async () => {
    // Next commits the shell's <title> after the page hydrates; without this
    // every article would end up titled "Recursos | AB360 | ...".
    vi.stubGlobal("fetch", vi.fn());
    hydrateFilled("article");
    await waitFor(() => expect(document.title).toBe("Titulo del documento"));
    document.title = "Recursos | AB360 | Yūtopias Systems";
    await waitFor(() => expect(document.title).toBe("Titulo del documento"));
  });

  it("stops guarding the title once the page is left", async () => {
    vi.stubGlobal("fetch", vi.fn());
    hydrateFilled("article");
    await waitFor(() => expect(document.title).toBe("Titulo del documento"));
    cleanup();
    document.title = "Otra página";
    await new Promise((resolve) => setTimeout(resolve, 20));
    expect(document.title).toBe("Otra página");
  });

  it("mounts the lead form into the eBook placeholder with the pdf", async () => {
    vi.stubGlobal("fetch", vi.fn());
    const container = hydrateFilled("ebook");
    const target = container.querySelector("[data-ebook-form]") as HTMLElement;
    await waitFor(() => expect(target.querySelector("form")).not.toBeNull());
    expect(target.querySelector("form")?.getAttribute("name")).toBe("ebook-subscription");
    expect(container.querySelector("#php-p")?.textContent).toBe("Hola");
  });
});

describe("ResourceSlot when the slot is empty", () => {
  it("fetches the fragment with locale, slug and preview and renders it", async () => {
    window.history.pushState({}, "", "/es/resources/mi-slug/?preview=tok");
    const fetchMock = vi.fn().mockResolvedValue(
      jsonResponse({
        ok: true,
        item: {
          slug: "mi-slug",
          type: "article",
          title: "T",
          documentTitle: "Doc title",
          html: '<article data-resource="" data-slug="mi-slug" data-type="article" data-title="Doc title" data-pdf=""><p id="frag">Fragmento</p></article>',
          pdfUrl: "",
        },
      }),
    );
    vi.stubGlobal("fetch", fetchMock);
    render(wrap(<ResourceSlot locale="es" />));
    await waitFor(() => expect(document.getElementById("frag")?.textContent).toBe("Fragmento"));
    expect(String(fetchMock.mock.calls[0][0])).toBe("/api/resources.php?locale=es&slug=mi-slug&preview=tok");
    // The title follows one render later, through the title guard.
    await waitFor(() => expect(document.title).toBe("Doc title"));
  });

  it("mounts the form for an eBook fragment", async () => {
    vi.stubGlobal(
      "fetch",
      vi.fn().mockResolvedValue(
        jsonResponse({
          ok: true,
          item: {
            slug: "mi-slug",
            type: "ebook",
            title: "T",
            documentTitle: "D",
            html: '<article data-resource="" data-slug="mi-slug" data-type="ebook" data-title="D" data-pdf="/media/x.pdf"><div data-ebook-form=""></div></article>',
            pdfUrl: "/media/x.pdf",
          },
        }),
      ),
    );
    render(wrap(<ResourceSlot locale="es" />));
    await waitFor(() => expect(document.querySelector("[data-ebook-form] form")).not.toBeNull());
  });

  it("shows the not-available message on 404", async () => {
    vi.stubGlobal("fetch", vi.fn().mockResolvedValue(jsonResponse({ ok: false }, 404)));
    render(wrap(<ResourceSlot locale="es" />));
    expect(await screen.findByText(messages.resourcesPage.articlePage.notAvailable)).toBeTruthy();
    expect(
      screen.getByRole("link", { name: messages.resourcesPage.articlePage.notAvailableLink }).getAttribute("href"),
    ).toBe("/resources");
  });

  it("shows the not-available message when the request fails", async () => {
    vi.stubGlobal("fetch", vi.fn().mockRejectedValue(new Error("offline")));
    render(wrap(<ResourceSlot locale="es" />));
    expect(await screen.findByText(messages.resourcesPage.articlePage.notAvailable)).toBeTruthy();
  });
});
