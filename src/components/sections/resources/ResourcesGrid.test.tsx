import { afterEach, describe, expect, it, vi } from "vitest";
import { cleanup, render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { ResourcesGrid } from "./ResourcesGrid";
import type { ResourceItem } from "@/lib/resources/types";

const labels = {
  featured: "Destacado",
  readMore: "Leer artículo",
  viewEbook: "Ver eBook",
  minRead: "min de lectura",
  noResults: "Sin resultados",
  tabArticles: "Artículos",
  tabEbooks: "eBooks",
  badgeArticle: "Artículo",
  badgeEbook: "eBook",
  tabsAriaLabel: "Tipo",
  filterAriaLabel: "Filtro",
  loading: "Cargando",
  error: "Error al cargar",
  categories: {
    all: "Todos",
    datos: "Datos",
    sostenibilidad: "Sostenibilidad",
    tecnologia: "Tecnología",
    estrategia: "Estrategia",
  },
};

const item = (slug: string, type: "article" | "ebook", categories: string[] = []): ResourceItem => ({
  slug,
  type,
  title: `Titulo ${slug}`,
  excerpt: "Entradilla",
  kicker: "",
  categories,
  cover: null,
  author: { name: "Ana", role: "CEO" },
  publishedAt: "2025-09-22",
  readingTimeMin: 6,
  featured: false,
  url: `/es/resources/${slug}/`,
});

const respond = (items: ResourceItem[], status = 200) =>
  vi.fn().mockResolvedValue(new Response(JSON.stringify({ ok: status === 200, items }), { status }));

afterEach(() => {
  cleanup();
  vi.unstubAllGlobals();
});

describe("ResourcesGrid", () => {
  it("shows a skeleton while loading, then the cards", async () => {
    vi.stubGlobal("fetch", respond([item("a", "article", ["datos"]), item("e", "ebook")]));
    render(<ResourcesGrid labels={labels} locale="es" />);
    expect(screen.getByRole("status", { name: "Cargando" })).toBeTruthy();
    expect(await screen.findByText("Titulo a")).toBeTruthy();
    expect(screen.queryByText("Titulo e")).toBeNull();
    expect(screen.getByRole("link", { name: /Titulo a/ }).getAttribute("href")).toBe("/es/resources/a/");
  });

  it("filters by tab and by category", async () => {
    vi.stubGlobal(
      "fetch",
      respond([item("a", "article", ["datos"]), item("b", "article", ["estrategia"]), item("e", "ebook")]),
    );
    render(<ResourcesGrid labels={labels} locale="es" />);
    await screen.findByText("Titulo a");
    await userEvent.click(screen.getByRole("button", { name: "Estrategia" }));
    expect(screen.queryByText("Titulo a")).toBeNull();
    expect(screen.getByText("Titulo b")).toBeTruthy();
    await userEvent.click(screen.getByRole("tab", { name: "eBooks" }));
    expect(screen.getByText("Titulo e")).toBeTruthy();
  });

  it("shows the error message when the request fails", async () => {
    vi.stubGlobal("fetch", respond([], 500));
    render(<ResourcesGrid labels={labels} locale="es" />);
    expect(await screen.findByText("Error al cargar")).toBeTruthy();
  });
});
