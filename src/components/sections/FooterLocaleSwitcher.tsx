"use client";

import { useLocale } from "next-intl";
import { LocaleLink } from "@/components/ui/LocaleLink";
import { useSwitchablePathname } from "@/i18n/useSwitchablePathname";
import { getLocalizedPathname } from "@/i18n/slug-map";

type FooterLocaleSwitcherProps = {
  ariaLabel: string;
  localeEs: string;
  localeEn: string;
  localeCa: string;
};

const getLocaleLinkClassName = (isActive: boolean): string =>
  isActive
    ? "font-medium text-white"
    : "font-medium text-white/65 transition hover:text-white";

export const FooterLocaleSwitcher = ({
  ariaLabel,
  localeEs,
  localeEn,
  localeCa,
}: FooterLocaleSwitcherProps) => {
  const currentLocale = useLocale();
  const { pathname, isResourcePage } = useSwitchablePathname();

  return (
    <nav aria-label={ariaLabel} className="flex flex-wrap items-center gap-3 text-sm">
      <LocaleLink
        aria-current={currentLocale === "es" ? "page" : undefined}
        className={getLocaleLinkClassName(currentLocale === "es")}
        fullLoad={isResourcePage}
        locale="es"
        localizedPath={getLocalizedPathname(pathname, "es")}
      >
        {localeEs}
      </LocaleLink>
      <span aria-hidden className="text-white/25">
        |
      </span>
      <LocaleLink
        aria-current={currentLocale === "en" ? "page" : undefined}
        className={getLocaleLinkClassName(currentLocale === "en")}
        fullLoad={isResourcePage}
        locale="en"
        localizedPath={getLocalizedPathname(pathname, "en")}
      >
        {localeEn}
      </LocaleLink>
      <span aria-hidden className="text-white/25">
        |
      </span>
      <LocaleLink
        aria-current={currentLocale === "ca" ? "page" : undefined}
        className={getLocaleLinkClassName(currentLocale === "ca")}
        fullLoad={isResourcePage}
        locale="ca"
        localizedPath={getLocalizedPathname(pathname, "ca")}
      >
        {localeCa}
      </LocaleLink>
    </nav>
  );
};
