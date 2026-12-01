import type { ResourceFragment, ResourceItem } from "./types";

const endpoint = (): string => process.env.NEXT_PUBLIC_RESOURCES_ENDPOINT ?? "/api/resources.php";

export const fetchResourceList = async (locale: string): Promise<ResourceItem[]> => {
  const response = await fetch(`${endpoint()}?locale=${encodeURIComponent(locale)}`);
  if (!response.ok) throw new Error(`resources list: ${response.status}`);
  const body = (await response.json()) as { ok?: boolean; items?: ResourceItem[] };
  if (!body.ok || !Array.isArray(body.items)) throw new Error("resources list: bad payload");
  return body.items;
};

/** Resolves to null when the item does not exist (or is not visible). */
export const fetchResourceFragment = async (
  locale: string,
  slug: string,
  preview?: string | null,
): Promise<ResourceFragment | null> => {
  const query =
    `locale=${encodeURIComponent(locale)}&slug=${encodeURIComponent(slug)}` +
    (preview ? `&preview=${encodeURIComponent(preview)}` : "");
  const response = await fetch(`${endpoint()}?${query}`);
  if (response.status === 404) return null;
  if (!response.ok) throw new Error(`resources fragment: ${response.status}`);
  const body = (await response.json()) as { ok?: boolean; item?: ResourceFragment };
  if (!body.ok || !body.item) throw new Error("resources fragment: bad payload");
  return body.item;
};

/** `/es/resources/some-slug/` -> `some-slug`. */
export const slugFromPathname = (pathname: string): string | null => {
  const match = /^\/[a-z]{2}\/resources\/([^/]+)\/?$/.exec(pathname);
  return match ? decodeURIComponent(match[1]) : null;
};

export const pickRelated = (items: ResourceItem[], currentSlug: string, count: number): ResourceItem[] =>
  items.filter((i) => i.type === "article" && i.slug !== currentSlug).slice(0, count);

/** Home: the two latest articles and one eBook, in the list's own order. */
export const pickHomeItems = (items: ResourceItem[]): ResourceItem[] => [
  ...items.filter((i) => i.type === "article").slice(0, 2),
  ...items.filter((i) => i.type === "ebook").slice(0, 1),
];
