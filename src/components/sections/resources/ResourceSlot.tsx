"use client";

import { useEffect, useMemo, useRef, useState } from "react";
import { createPortal } from "react-dom";
import { useTranslations } from "next-intl";
import { Link } from "@/i18n/navigation";
import { SITE_PATHS } from "@/config/routes";
import { fetchResourceFragment, slugFromPathname } from "@/lib/resources/api";
import { EbookLeadForm } from "./EbookLeadForm";

interface ResourceSlotProps {
  locale: string;
}

interface EbookMount {
  target: Element;
  pdfUrl: string;
  slug: string;
}

/**
 * The server HTML of this component is exactly `<div id="resource-slot"></div>`.
 * PHP fills the slot before the browser sees the page; React must never touch
 * what is inside it, so the markup is only ever set through `html`.
 */
export const ResourceSlot = ({ locale }: ResourceSlotProps) => {
  const t = useTranslations("resourcesPage");
  const slotRef = useRef<HTMLDivElement>(null);
  const [html, setHtml] = useState("");
  const [ebook, setEbook] = useState<EbookMount | null>(null);
  const [missing, setMissing] = useState(false);
  const [articleTitle, setArticleTitle] = useState("");
  // A stable object: React rewrites innerHTML whenever it sees a new one, which
  // would wipe a portal mounted inside the slot.
  const innerHtml = useMemo(() => ({ __html: html }), [html]);

  // Next commits the shell's <title> after the page hydrates, which would leave
  // every article titled like the shell, and indexed that way by crawlers that
  // render. While this page is mounted, the article's own title wins.
  useEffect(() => {
    if (articleTitle === "") return;
    const apply = () => {
      if (document.title !== articleTitle) document.title = articleTitle;
    };
    apply();
    const observer = new MutationObserver(apply);
    observer.observe(document.head, { childList: true, subtree: true, characterData: true });
    return () => observer.disconnect();
  }, [articleTitle]);

  useEffect(() => {
    const slot = slotRef.current;
    if (!slot) return;
    let cancelled = false;

    const adopt = () => {
      const article = slot.querySelector<HTMLElement>("article[data-resource]");
      if (!article) return;
      const title = article.dataset.title;
      if (title) setArticleTitle(title);
      const target = article.querySelector("[data-ebook-form]");
      if (article.dataset.type === "ebook" && target) {
        setEbook({ target, pdfUrl: article.dataset.pdf ?? "", slug: article.dataset.slug ?? "" });
      }
    };

    if (slot.childNodes.length > 0) {
      adopt();
      return;
    }

    const slug = slugFromPathname(window.location.pathname);
    if (!slug) {
      setMissing(true);
      return;
    }
    const preview = new URLSearchParams(window.location.search).get("preview");
    fetchResourceFragment(locale, slug, preview)
      .then((fragment) => {
        if (cancelled) return;
        if (!fragment) {
          setMissing(true);
          return;
        }
        setHtml(fragment.html);
      })
      .catch(() => {
        if (!cancelled) setMissing(true);
      });
    return () => {
      cancelled = true;
    };
  }, [locale]);

  // After a fetched fragment lands in the slot, run the same post-processing.
  useEffect(() => {
    if (html === "") return;
    const article = slotRef.current?.querySelector<HTMLElement>("article[data-resource]");
    if (!article) return;
    const title = article.dataset.title;
    if (title) setArticleTitle(title);
    const target = article.querySelector("[data-ebook-form]");
    if (article.dataset.type === "ebook" && target) {
      setEbook({ target, pdfUrl: article.dataset.pdf ?? "", slug: article.dataset.slug ?? "" });
    }
  }, [html]);

  return (
    <>
      <div dangerouslySetInnerHTML={innerHtml} id="resource-slot" ref={slotRef} suppressHydrationWarning />
      {ebook
        ? createPortal(
            <EbookLeadForm
              botBlockedMessage={t("ebook.botBlockedMessage")}
              companyPlaceholder={t("ebook.companyPlaceholder")}
              consentLabel={t("ebook.consentLabel")}
              consentLinkLabel={t("ebook.consentLinkLabel")}
              ctaButton={t("ebook.ctaButton")}
              downloadButton={t("ebook.downloadButton")}
              emailPlaceholder={t("ebook.emailPlaceholder")}
              errorMessage={t("ebook.errorMessage")}
              firstNamePlaceholder={t("ebook.firstNamePlaceholder")}
              initiallyExpanded
              lastNamePlaceholder={t("ebook.lastNamePlaceholder")}
              pdfUrl={ebook.pdfUrl}
              requiredNote={t("ebook.requiredNote")}
              sourceArticle={ebook.slug}
              submitButton={t("ebook.submitButton")}
              successTitle={t("ebook.successTitle")}
            />,
            ebook.target,
          )
        : null}
      {missing ? (
        <div className="bg-white py-16 text-center">
          <p className="text-surface-bg/70">{t("articlePage.notAvailable")}</p>
          <Link className="mt-4 inline-block font-semibold text-green-600 underline" href={SITE_PATHS.resources}>
            {t("articlePage.notAvailableLink")}
          </Link>
        </div>
      ) : null}
    </>
  );
};
