"use client";

import { useEffect, useState } from "react";
import Image from "next/image";
import { useLocale, useTranslations } from "next-intl";
import { LinkButton } from "@/components/ui/LinkButton";
import { SectionContainer } from "@/components/ui/SectionContainer";
import { formatArticleDate } from "@/lib/dateFormat";
import { fetchResourceList, pickHomeItems } from "@/lib/resources/api";
import { RESOURCE_CATEGORIES } from "@/lib/resources/types";
import type { ResourceCategory, ResourceItem } from "@/lib/resources/types";
import { SITE_PATHS } from "@/config/routes";

const isCategory = (value: string): value is ResourceCategory =>
  (RESOURCE_CATEGORIES as readonly string[]).includes(value);

export const BlogResourcesSection = () => {
  const t = useTranslations("home.blogResources");
  const locale = useLocale();
  // null while loading; an empty list when the request fails (the header stays).
  const [items, setItems] = useState<ResourceItem[] | null>(null);

  useEffect(() => {
    let cancelled = false;
    fetchResourceList(locale)
      .then((list) => {
        if (!cancelled) setItems(pickHomeItems(list));
      })
      .catch(() => {
        if (!cancelled) setItems([]);
      });
    return () => {
      cancelled = true;
    };
  }, [locale]);

  return (
    <section aria-labelledby="blog-resources-title" className="section-block bg-white">
      <SectionContainer>

        {/* Header */}
        <div className="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
          <div>
            <p className="type-eyebrow text-grey-dark">{t("eyebrow")}</p>
            <h2 className="figma-title-2 mt-4 text-surface-bg" id="blog-resources-title">
              {t("title")}
            </h2>
          </div>
          <LinkButton
            className="self-start md:self-auto"
            href={SITE_PATHS.resources}
            variant="outline"
          >
            {t("cta")}
          </LinkButton>
        </div>

        {/* Unified grid: articles + ebooks together */}
        {items === null ? (
          <ul aria-hidden className="mt-12 grid list-none grid-cols-1 gap-6 p-0 sm:grid-cols-2 lg:grid-cols-3">
            {[0, 1, 2].map((n) => (
              <li className="h-[22rem] animate-pulse rounded-[10px] bg-surface-light" key={n} />
            ))}
          </ul>
        ) : (
          <ul className="mt-12 grid list-none grid-cols-1 gap-6 p-0 sm:grid-cols-2 lg:grid-cols-3">
            {items.map((item) => {
              const isEbook = item.type === "ebook";
              return (
                <li key={item.slug}>
                  {/* Plain anchor: PHP serves these URLs, there is no RSC payload to soft-navigate to. */}
                  <a className="group block h-full" href={item.url}>
                    <article className="flex h-full flex-col overflow-hidden rounded-[10px] bg-white shadow-[var(--shadow-card)] transition hover:shadow-[var(--shadow-card-hover)]">
                      <div className="relative h-[13rem] w-full shrink-0 overflow-hidden bg-surface-light sm:h-[15rem]">
                        {item.cover ? (
                          <Image
                            alt={item.cover.alt}
                            className="object-cover transition duration-300 group-hover:scale-[1.02]"
                            fill
                            sizes="(max-width: 768px) 100vw, (max-width: 1024px) 50vw, 33vw"
                            src={item.cover.src}
                          />
                        ) : null}
                        <span className="absolute left-3 top-3 rounded-[5px] bg-green-500 px-4 py-1.5 figma-text-m font-semibold text-white shadow-[var(--shadow-card-sm)]">
                          {isEbook ? t("ebookBadge") : t("articleBadge")}
                        </span>
                      </div>
                      <div className="flex flex-1 flex-col gap-3 px-5 py-5">
                        {isEbook ? null : (
                          <p className="figma-text-m leading-none text-grey-dark">
                            {formatArticleDate(item.publishedAt, locale)} · {item.readingTimeMin} {t("minRead")}
                          </p>
                        )}
                        <h3 className="figma-card-title text-surface-bg transition group-hover:text-green-700">
                          {item.title}
                        </h3>
                        {isEbook ? (
                          <p className="figma-text-m mt-auto font-medium text-green-600">
                            {t("viewEbook")} <span aria-hidden>→</span>
                          </p>
                        ) : (
                          <>
                            <div className="flex flex-wrap gap-2">
                              {item.categories.slice(0, 2).map((cat) => (
                                <span
                                  className="rounded-[5px] bg-green-100 px-2.5 py-1 figma-text-m leading-none text-surface-bg"
                                  key={cat}
                                >
                                  {isCategory(cat) ? t(`categories.${cat}`) : cat}
                                </span>
                              ))}
                            </div>
                            <p className="figma-text-m mt-auto text-surface-bg/60">
                              {item.author.name} · {item.author.role}
                            </p>
                          </>
                        )}
                      </div>
                    </article>
                  </a>
                </li>
              );
            })}
          </ul>
        )}

      </SectionContainer>
    </section>
  );
};
