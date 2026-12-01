import type { ComponentProps } from "react";
import { Link } from "@/i18n/navigation";

type LocaleLinkProps = Omit<ComponentProps<"a">, "href"> & {
  /** Path without the locale prefix, already localized for `locale`. */
  localizedPath: string;
  locale: string;
  /** A plain anchor (full page load) instead of a client-side navigation. */
  fullLoad: boolean;
};

/**
 * A language-switcher link. Client-side navigation everywhere, except where
 * the target has no RSC payload (the article and eBook pages PHP renders).
 */
export const LocaleLink = ({ localizedPath, locale, fullLoad, ...rest }: LocaleLinkProps) =>
  fullLoad ? (
    <a {...rest} href={`/${locale}${localizedPath.replace(/\/?$/, "/")}`} hrefLang={locale} />
  ) : (
    <Link {...rest} href={localizedPath as never} locale={locale} />
  );
