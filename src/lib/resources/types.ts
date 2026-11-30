export const RESOURCE_CATEGORIES = ["datos", "sostenibilidad", "tecnologia", "estrategia"] as const;

export type ResourceCategory = (typeof RESOURCE_CATEGORIES)[number];
export type ResourceType = "article" | "ebook";

/** One entry of the list endpoint (contract C2). */
export interface ResourceItem {
  slug: string;
  type: ResourceType;
  title: string;
  excerpt: string;
  kicker: string;
  categories: string[];
  cover: { src: string; alt: string } | null;
  author: { name: string; role: string };
  publishedAt: string;
  readingTimeMin: number;
  featured: boolean;
  url: string;
}

/** The fragment endpoint payload (contract C3). */
export interface ResourceFragment {
  slug: string;
  type: ResourceType;
  title: string;
  documentTitle: string;
  html: string;
  pdfUrl: string;
}
