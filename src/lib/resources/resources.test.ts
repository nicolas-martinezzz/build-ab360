import { afterEach, describe, expect, it, vi } from "vitest";
import { formatArticleDate } from "@/lib/dateFormat";
import { buildDatePatterns } from "./datePatterns";
import {
  fetchResourceFragment,
  fetchResourceList,
  pickHomeItems,
  pickRelated,
  slugFromPathname,
} from "./api";
import type { ResourceItem } from "./types";

const item = (slug: string, type: "article" | "ebook", extra: Partial<ResourceItem> = {}): ResourceItem => ({
  slug,
  type,
  title: slug,
  excerpt: "",
  kicker: "",
  categories: [],
  cover: null,
  author: { name: "", role: "" },
  publishedAt: "2025-01-01",
  readingTimeMin: 5,
  featured: false,
  url: `/es/resources/${slug}/`,
  ...extra,
});

const jsonResponse = (body: unknown, status = 200) =>
  new Response(JSON.stringify(body), { status, headers: { "Content-Type": "application/json" } });

afterEach(() => vi.unstubAllGlobals());

describe("buildDatePatterns", () => {
  it.each(["es", "en", "ca"])("matches formatArticleDate for the 15th (%s)", (locale) => {
    const patterns = buildDatePatterns(locale);
    expect(patterns).toHaveLength(12);
    patterns.forEach((pattern, month) => {
      const iso = `2000-${String(month + 1).padStart(2, "0")}-15`;
      expect(pattern).toBe(formatArticleDate(`${iso}T12:00:00Z`, locale));
    });
  });

  it("is not shifted by the machine time zone", () => {
    expect(buildDatePatterns("es")[0]).toBe("15 de enero de 2000");
  });
});

describe("slugFromPathname", () => {
  it("reads the slug of a resource URL", () => {
    expect(slugFromPathname("/es/resources/mi-articulo/")).toBe("mi-articulo");
    expect(slugFromPathname("/en/resources/mi-articulo")).toBe("mi-articulo");
  });
  it("returns null elsewhere", () => {
    expect(slugFromPathname("/es/resources/")).toBeNull();
    expect(slugFromPathname("/es/")).toBeNull();
  });
});

describe("pickRelated / pickHomeItems", () => {
  const items = [item("a", "article"), item("e", "ebook"), item("b", "article"), item("c", "article")];
  it("takes articles other than the current one", () => {
    expect(pickRelated(items, "a", 2).map((i) => i.slug)).toEqual(["b", "c"]);
  });
  it("home shows two articles and one ebook", () => {
    expect(pickHomeItems(items).map((i) => i.slug)).toEqual(["a", "b", "e"]);
  });
});

describe("fetchResourceList", () => {
  it("requests the locale and returns the items", async () => {
    const fetchMock = vi.fn().mockResolvedValue(jsonResponse({ ok: true, items: [item("a", "article")] }));
    vi.stubGlobal("fetch", fetchMock);
    const items = await fetchResourceList("ca");
    expect(String(fetchMock.mock.calls[0][0])).toBe("/api/resources.php?locale=ca");
    expect(items).toHaveLength(1);
  });
  it("throws when the request fails", async () => {
    vi.stubGlobal("fetch", vi.fn().mockResolvedValue(jsonResponse({ ok: false }, 500)));
    await expect(fetchResourceList("es")).rejects.toThrow();
  });
});

describe("fetchResourceFragment", () => {
  it("sends locale, slug and preview", async () => {
    const fetchMock = vi.fn().mockResolvedValue(
      jsonResponse({ ok: true, item: { slug: "x", type: "article", title: "T", documentTitle: "D", html: "<p>h</p>", pdfUrl: "" } }),
    );
    vi.stubGlobal("fetch", fetchMock);
    const fragment = await fetchResourceFragment("es", "x", "tok en");
    expect(String(fetchMock.mock.calls[0][0])).toBe("/api/resources.php?locale=es&slug=x&preview=tok%20en");
    expect(fragment?.html).toBe("<p>h</p>");
  });
  it("returns null on 404", async () => {
    vi.stubGlobal("fetch", vi.fn().mockResolvedValue(jsonResponse({ ok: false }, 404)));
    expect(await fetchResourceFragment("es", "x")).toBeNull();
  });
  it("throws on other failures", async () => {
    vi.stubGlobal("fetch", vi.fn().mockResolvedValue(jsonResponse({}, 500)));
    await expect(fetchResourceFragment("es", "x")).rejects.toThrow();
  });
});
