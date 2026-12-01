import { afterEach, describe, expect, it, vi } from "vitest";
import { cleanup, render, screen, waitFor } from "@testing-library/react";
import { NextIntlClientProvider } from "next-intl";
import { FooterLocaleSwitcher } from "./FooterLocaleSwitcher";

let currentPathname = "/";

// next-intl's Link and usePathname need the router; the mock renders what the
// real Link renders for these routes (locale prefix + path) and marks itself.
vi.mock("@/i18n/navigation", () => ({
  usePathname: () => currentPathname,
  Link: ({ children, href, locale, ...rest }: { children: React.ReactNode; href: string; locale: string }) => (
    <a {...rest} data-next-link="" href={`/${locale}${href}`}>
      {children}
    </a>
  ),
}));

const renderSwitcher = () =>
  render(
    <NextIntlClientProvider locale="es" messages={{}}>
      <FooterLocaleSwitcher ariaLabel="Idioma" localeCa="CA" localeEn="EN" localeEs="ES" />
    </NextIntlClientProvider>,
  );

const hrefOf = (name: string) => screen.getByRole("link", { name }).getAttribute("href");

afterEach(() => {
  cleanup();
  window.history.pushState({}, "", "/");
});

describe("FooterLocaleSwitcher", () => {
  it("keeps client-side links to the localized page on every other page", () => {
    currentPathname = "/programa";
    renderSwitcher();
    expect(hrefOf("ES")).toBe("/es/programa");
    expect(hrefOf("EN")).toBe("/en/program");
    expect(hrefOf("CA")).toBe("/ca/programa");
    expect(screen.getByRole("link", { name: "EN" }).hasAttribute("data-next-link")).toBe(true);
  });

  it("points at the same article, with a full page load, on an article page", async () => {
    // Every article is the one page shell PHP fills: the router only knows it.
    currentPathname = "/resources/__shell__";
    window.history.pushState({}, "", "/es/resources/mi-articulo/");
    renderSwitcher();
    await waitFor(() => expect(hrefOf("EN")).toBe("/en/resources/mi-articulo/"));
    expect(hrefOf("ES")).toBe("/es/resources/mi-articulo/");
    expect(hrefOf("CA")).toBe("/ca/resources/mi-articulo/");
    expect(screen.getByRole("link", { name: "EN" }).hasAttribute("data-next-link")).toBe(false);
    expect(screen.getByRole("link", { name: "ES" }).getAttribute("aria-current")).toBe("page");
  });
});
