"use client";

import { useEffect, useState } from "react";
import { usePathname } from "@/i18n/navigation";

// Every article and eBook page is the same shell, filled by PHP
// (public/api/resource-page.php): the router only knows this path.
const RESOURCE_SHELL = /^\/resources\/__shell__\/?$/;
const RESOURCE_PAGE = /^\/(?:es|en|ca)\/resources\/([a-z0-9]+(?:-[a-z0-9]+)*)\/?$/;

/**
 * The pathname the language switchers localize.
 *
 * On every page it is next-intl's own. On an article or eBook page the real
 * slug comes from the address bar once mounted, and `isResourcePage` asks the
 * switcher for a full page load: those pages have no RSC payload a
 * client-side navigation could fetch.
 */
export const useSwitchablePathname = (): { pathname: string; isResourcePage: boolean } => {
  const pathname = usePathname();
  const isResourcePage = RESOURCE_SHELL.test(pathname);
  const [slug, setSlug] = useState<string | null>(null);

  useEffect(() => {
    if (!isResourcePage) return;
    setSlug(RESOURCE_PAGE.exec(window.location.pathname)?.[1] ?? null);
  }, [isResourcePage]);

  return {
    pathname: isResourcePage && slug ? `/resources/${slug}` : pathname,
    isResourcePage,
  };
};
