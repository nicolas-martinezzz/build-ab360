import type { Metadata } from "next";
import { getTranslations, setRequestLocale } from "next-intl/server";
import { SectionContainer } from "@/components/ui/SectionContainer";
import { Link } from "@/i18n/navigation";
import { ResourceRelated } from "@/components/sections/resources/ResourceRelated";
import { ResourceSlot } from "@/components/sections/resources/ResourceSlot";
import { SITE_PATHS } from "@/config/routes";
import { buildDatePatterns } from "@/lib/resources/datePatterns";

type Props = { params: Promise<{ locale: string; slug: string }> };

// Every real article is served by PHP (api/resource-page.php) from this shell.
export function generateStaticParams() {
  return [{ slug: "__shell__" }];
}

export const dynamicParams = false;

// Title only. PHP replaces the whole head metadata of each article; anything
// the shell declared (canonical, description, robots, og/twitter) would be
// re-inserted by React after hydration, so the layout defaults are nulled too.
export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params;
  setRequestLocale(locale);
  const t = await getTranslations("resourcesPage.metadata");
  return {
    title: t("title"),
    description: null,
    alternates: null,
    openGraph: null,
    twitter: null,
  };
}

export default async function ResourceShellPage({ params }: Props) {
  const { locale } = await params;
  setRequestLocale(locale);

  const t = await getTranslations("resourcesPage");

  const labels = {
    resources: t("articlePage.resourcesCrumb"),
    breadcrumb: t("articlePage.breadcrumbLabel"),
    categories: {
      datos: t("categories.datos"),
      sostenibilidad: t("categories.sostenibilidad"),
      tecnologia: t("categories.tecnologia"),
      estrategia: t("categories.estrategia"),
    },
    authorBy: t("articlePage.authorBy"),
    publishedOn: t("articlePage.publishedOn"),
    minRead: t("articlePage.minRead"),
    followLinkedIn: t("articlePage.followLinkedIn"),
    ebookBadge: t("grid.badgeEbook"),
    ebookEyebrow: t("ebook.eyebrow"),
    ebookCta: t("ebook.ctaButton"),
    datePatterns: buildDatePatterns(locale),
  };

  return (
    <>
      <script
        dangerouslySetInnerHTML={{ __html: JSON.stringify(labels).replace(/</g, "\\u003c") }}
        type="application/json"
        id="resource-labels"
      />
      {/* Back navigation */}
      <div className="border-b border-surface-bg/10 bg-surface-light">
        <SectionContainer className="py-3">
          <Link
            className="flex w-fit items-center gap-1.5 text-sm text-surface-bg/60 transition hover:text-surface-bg"
            href={SITE_PATHS.resources}
          >
            <span aria-hidden>←</span>
            {t("articlePage.backToResources")}
          </Link>
        </SectionContainer>
      </div>

      <ResourceSlot locale={locale} />

      <ResourceRelated
        labels={{
          title: t("articlePage.relatedTitle"),
          featured: t("grid.featured"),
          readMore: t("grid.readMore"),
          minRead: t("grid.minRead"),
          badgeArticle: t("grid.badgeArticle"),
          categories: labels.categories,
        }}
        locale={locale}
      />
    </>
  );
}
