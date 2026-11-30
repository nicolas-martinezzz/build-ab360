import Image from "next/image";
import { formatArticleDate } from "@/lib/dateFormat";
import type { ResourceItem } from "@/lib/resources/types";

interface ArticleCardProps {
  item: ResourceItem;
  locale: string;
  featuredLabel: string;
  readMoreLabel: string;
  minReadLabel: string;
  categoryLabels: Record<string, string>;
  typeLabel?: string;
}

// A plain anchor on purpose: these URLs are served by PHP and have no RSC
// payload, so a soft navigation through next-intl's Link would 404 first.
export const ArticleCard = ({
  item,
  locale,
  featuredLabel,
  readMoreLabel,
  minReadLabel,
  categoryLabels,
  typeLabel,
}: ArticleCardProps) => {
  const date = formatArticleDate(item.publishedAt, locale);
  const badge = typeLabel ?? (item.featured ? featuredLabel : null);

  return (
    <article className="group flex h-full w-full flex-col overflow-hidden rounded-[10px] bg-white shadow-[var(--shadow-card)] transition hover:shadow-[var(--shadow-card-hover)]">
      <a className="flex flex-1 flex-col" href={item.url}>
        <div className="relative aspect-[16/9] w-full shrink-0 overflow-hidden bg-surface-light">
          {item.cover ? (
            <Image
              alt={item.cover.alt}
              className="object-cover transition duration-300 group-hover:scale-[1.02]"
              fill
              sizes="(max-width: 768px) 100vw, (max-width: 1200px) 50vw, 33vw"
              src={item.cover.src}
            />
          ) : null}
          {badge ? (
            <span className="absolute left-3 top-3 rounded-[5px] bg-green-500 px-4 py-1.5 figma-text-m font-semibold text-white shadow-[var(--shadow-card-sm)]">
              {badge}
            </span>
          ) : null}
        </div>
        <div className="flex flex-1 flex-col px-5 pb-5 pt-4">
          <p className="figma-text-m leading-[1.4] text-grey-dark">
            <time dateTime={item.publishedAt}>{date}</time> · {item.readingTimeMin} {minReadLabel}
          </p>
          <h3 className="figma-card-title mt-2 text-surface-bg transition group-hover:text-green-600">
            {item.title}
          </h3>
          <p className="figma-text-m mt-2 line-clamp-2 leading-relaxed text-surface-bg/70">
            {item.excerpt}
          </p>
          <div className="mt-3 flex flex-wrap gap-2">
            {item.categories.map((cat) => (
              <span
                className="rounded-[5px] bg-green-100 px-2.5 py-1 figma-text-m leading-none text-surface-bg"
                key={cat}
              >
                {categoryLabels[cat] ?? cat}
              </span>
            ))}
          </div>
          <p className="figma-text-m mt-auto pt-3 font-medium text-green-600">
            {readMoreLabel} <span aria-hidden>→</span>
          </p>
        </div>
      </a>
    </article>
  );
};
