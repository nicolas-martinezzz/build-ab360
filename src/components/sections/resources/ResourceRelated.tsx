"use client";

import { useEffect, useState } from "react";
import { SectionContainer } from "@/components/ui/SectionContainer";
import { fetchResourceList, pickRelated, slugFromPathname } from "@/lib/resources/api";
import type { ResourceItem } from "@/lib/resources/types";
import { ArticleCard } from "./ArticleCard";

interface ResourceRelatedProps {
  locale: string;
  labels: {
    title: string;
    featured: string;
    readMore: string;
    minRead: string;
    badgeArticle: string;
    categories: Record<string, string>;
  };
}

export const ResourceRelated = ({ locale, labels }: ResourceRelatedProps) => {
  const [related, setRelated] = useState<ResourceItem[]>([]);

  useEffect(() => {
    let cancelled = false;
    const current = slugFromPathname(window.location.pathname) ?? "";
    fetchResourceList(locale)
      .then((items) => {
        if (!cancelled) setRelated(pickRelated(items, current, 2));
      })
      .catch(() => {
        // Related articles are a nicety: without them the page stays as it is.
      });
    return () => {
      cancelled = true;
    };
  }, [locale]);

  if (related.length === 0) return null;

  return (
    <section aria-label={labels.title} className="bg-surface-light py-14 md:py-20">
      <SectionContainer>
        <h2 className="mb-8 text-[1.5rem] font-bold text-surface-bg">{labels.title}</h2>
        <ul className="grid list-none grid-cols-1 gap-6 p-0 sm:grid-cols-2">
          {related.map((item) => (
            <li className="flex" key={item.slug}>
              <ArticleCard
                categoryLabels={labels.categories}
                featuredLabel={labels.featured}
                item={item}
                locale={locale}
                minReadLabel={labels.minRead}
                readMoreLabel={labels.readMore}
                typeLabel={labels.badgeArticle}
              />
            </li>
          ))}
        </ul>
      </SectionContainer>
    </section>
  );
};
