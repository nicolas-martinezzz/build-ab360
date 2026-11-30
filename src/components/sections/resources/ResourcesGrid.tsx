"use client";

import { useEffect, useState } from "react";
import { ArticleCard } from "./ArticleCard";
import { fetchResourceList } from "@/lib/resources/api";
import { RESOURCE_CATEGORIES } from "@/lib/resources/types";
import type { ResourceCategory, ResourceItem } from "@/lib/resources/types";

type ContentTab = "articles" | "ebooks";

interface ResourcesGridProps {
  locale: string;
  labels: {
    featured: string;
    readMore: string;
    viewEbook: string;
    minRead: string;
    noResults: string;
    tabArticles: string;
    tabEbooks: string;
    badgeArticle: string;
    badgeEbook: string;
    tabsAriaLabel: string;
    filterAriaLabel: string;
    loading: string;
    error: string;
    categories: Record<string, string>;
  };
}

type LoadState =
  | { status: "loading" }
  | { status: "error" }
  | { status: "ready"; items: ResourceItem[] };

export const ResourcesGrid = ({
  locale,
  labels,
}: ResourcesGridProps) => {
  const [state, setState] = useState<LoadState>({ status: "loading" });
  const [activeTab, setActiveTab] = useState<ContentTab>("articles");
  const [activeCategory, setActiveCategory] = useState<ResourceCategory | "all">("all");

  useEffect(() => {
    let cancelled = false;
    fetchResourceList(locale)
      .then((items) => {
        if (!cancelled) setState({ status: "ready", items });
      })
      .catch(() => {
        if (!cancelled) setState({ status: "error" });
      });
    return () => {
      cancelled = true;
    };
  }, [locale]);

  const items = state.status === "ready" ? state.items : [];
  const pool = items.filter((i) => i.type === (activeTab === "ebooks" ? "ebook" : "article"));
  const activeItems =
    activeCategory === "all"
      ? pool
      : pool.filter((a) => a.categories.includes(activeCategory));

  return (
    <div className="flex flex-col gap-8">
      {/* Top-level tabs: Artículos / Ebooks */}
      <div aria-label={labels.tabsAriaLabel} className="flex gap-2 border-b border-surface-bg/10" role="tablist">
        <button
          aria-controls="resources-tabpanel"
          aria-selected={activeTab === "articles"}
          className={`border-b-2 px-5 py-2.5 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-green-500 focus-visible:outline-offset-2 ${
            activeTab === "articles"
              ? "border-green-500 text-surface-bg"
              : "border-transparent text-surface-bg/50 hover:text-surface-bg/80"
          }`}
          onClick={() => { setActiveTab("articles"); setActiveCategory("all"); }}
          role="tab"
          type="button"
        >
          {labels.tabArticles}
        </button>
        <button
          aria-controls="resources-tabpanel"
          aria-selected={activeTab === "ebooks"}
          className={`border-b-2 px-5 py-2.5 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-green-500 focus-visible:outline-offset-2 ${
            activeTab === "ebooks"
              ? "border-green-500 text-surface-bg"
              : "border-transparent text-surface-bg/50 hover:text-surface-bg/80"
          }`}
          onClick={() => { setActiveTab("ebooks"); setActiveCategory("all"); }}
          role="tab"
          type="button"
        >
          {labels.tabEbooks}
        </button>
      </div>

      {/* Category filter */}
      <div aria-label={labels.filterAriaLabel} className="flex flex-wrap gap-2" role="group">
          <button
            aria-pressed={activeCategory === "all"}
            className={`rounded-full px-4 py-2 text-sm font-medium transition focus-visible:ring-2 focus-visible:ring-green-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface-light ${
              activeCategory === "all"
                ? "bg-surface-bg text-white"
                : "bg-white text-surface-bg hover:bg-green-50"
            }`}
            onClick={() => setActiveCategory("all")}
            type="button"
          >
            {labels.categories["all"]}
          </button>
          {RESOURCE_CATEGORIES.map((cat) => (
            <button
              aria-pressed={activeCategory === cat}
              className={`rounded-full px-4 py-2 text-sm font-medium transition focus-visible:ring-2 focus-visible:ring-green-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface-light ${
                activeCategory === cat
                  ? "bg-surface-bg text-white"
                  : "bg-white text-surface-bg hover:bg-green-50"
              }`}
              key={cat}
              onClick={() => setActiveCategory(cat)}
              type="button"
            >
              {labels.categories[cat] ?? cat}
            </button>
          ))}
      </div>

      {/* Grid */}
      <div id="resources-tabpanel" role="tabpanel">
        {state.status === "loading" ? (
          <ul
            aria-label={labels.loading}
            aria-busy="true"
            className="grid list-none grid-cols-1 gap-6 p-0 sm:grid-cols-2 lg:grid-cols-3"
            role="status"
          >
            {[0, 1, 2].map((n) => (
              <li aria-hidden className="h-[22rem] animate-pulse rounded-[10px] bg-white" key={n} />
            ))}
          </ul>
        ) : state.status === "error" ? (
          <p className="py-12 text-center text-surface-bg/60" role="alert">{labels.error}</p>
        ) : activeItems.length === 0 ? (
          <p className="py-12 text-center text-surface-bg/60">{labels.noResults}</p>
        ) : (
          <ul className="grid list-none grid-cols-1 gap-6 p-0 sm:grid-cols-2 lg:grid-cols-3">
            {activeItems.map((item) => (
              <li className="flex" key={item.slug}>
                <ArticleCard
                  item={item}
                  categoryLabels={labels.categories}
                  featuredLabel={labels.featured}
                  locale={locale}
                  minReadLabel={labels.minRead}
                  readMoreLabel={item.type === "ebook" ? labels.viewEbook : labels.readMore}
                  typeLabel={item.type === "ebook" ? labels.badgeEbook : labels.badgeArticle}
                />
              </li>
            ))}
          </ul>
        )}
      </div>
    </div>
  );
};
