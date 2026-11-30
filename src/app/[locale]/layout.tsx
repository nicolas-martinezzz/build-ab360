import type { Metadata, Viewport } from "next";
import { notFound } from "next/navigation";
import { NextIntlClientProvider } from "next-intl";
import { getMessages, setRequestLocale } from "next-intl/server";
import { Inter, Montserrat, Special_Elite } from "next/font/google";
import type { ReactNode } from "react";
import { routing } from "@/i18n/routing";
import { CookieConsentBanner } from "@/components/CookieConsentBanner";
import { IntroOverlayLoader } from "@/components/ui/IntroOverlayLoader";

const montserrat = Montserrat({
  subsets: ["latin", "latin-ext"],
  variable: "--font-montserrat",
  display: "swap",
  adjustFontFallback: true,
});

const inter = Inter({
  subsets: ["latin", "latin-ext"],
  variable: "--font-inter",
  display: "swap",
  adjustFontFallback: true,
});

const specialElite = Special_Elite({
  subsets: ["latin"],
  weight: "400",
  variable: "--font-special-elite",
  display: "swap",
  adjustFontFallback: false,
});

type Props = {
  children: ReactNode;
  params: Promise<{ locale: string }>;
};

export const viewport: Viewport = {
  width: "device-width",
  initialScale: 1,
  themeColor: "#1c1e2e",
};

export const dynamic = "force-static";

export function generateStaticParams() {
  return routing.locales.map((locale) => ({ locale }));
}

export async function generateMetadata({
  params,
}: {
  params: Promise<{ locale: string }>;
}): Promise<Metadata> {
  const { locale } = await params;
  if (!routing.locales.includes(locale as (typeof routing.locales)[number])) {
    notFound();
  }

  const messages: { metadata?: { title?: string; description?: string } } =
    (await import(`@/messages/${locale}.json`)).default;

  const localeMap: Record<string, string> = { es: "es_ES", en: "en_US", ca: "ca_ES" };

  return {
    metadataBase: new URL("https://yutopias.com"),
    title: {
      default: messages.metadata?.title ?? "Yūtopias Systems",
      template: "%s | Yūtopias Systems",
    },
    description: messages.metadata?.description,
    alternates: {
      canonical: `https://yutopias.com/${locale}`,
      languages: {
        es: "/es",
        en: "/en",
        ca: "/ca",
        "x-default": "/es",
      },
    },
    openGraph: {
      siteName: "Yūtopias Systems",
      locale: localeMap[locale] ?? "es_ES",
      type: "website",
    },
    twitter: {
      card: "summary_large_image",
      site: "@yutopias",
    },
  };
}

export default async function LocaleLayout({ children, params }: Props) {
  const { locale } = await params;

  if (!routing.locales.includes(locale as (typeof routing.locales)[number])) {
    notFound();
  }

  setRequestLocale(locale);
  const messages = await getMessages();

  return (
    <html
      className={`${montserrat.variable} ${inter.variable} ${specialElite.variable}`}
      data-scroll-behavior="smooth"
      lang={locale}
      suppressHydrationWarning
    >
      <body
        className="min-h-screen antialiased pb-[env(safe-area-inset-bottom,0px)]"
        style={{ background: 'var(--color-black)' }}
        suppressHydrationWarning
      >
        {/*
          Pre-hydration shield: a server-rendered fixed overlay that blocks ALL
          page content from being visible before React mounts the IntroOverlay.
          z-index 9998 (overlay is 9999, so it renders above this).
          — For returning visitors: the inline script below removes it immediately.
          — For new visitors: IntroOverlay mounts above it and removes it on mount.
        */}
        <div
          id="intro-shield"
          style={{ position: 'fixed', inset: 0, background: 'var(--color-black)', zIndex: 9998 }}
          suppressHydrationWarning
        />
        {/*
          Synchronous intro-shield boot for returning visitors. Injected via
          innerHTML so the browser parses and executes it synchronously in the
          server-rendered HTML (before first paint — no black flash), while on
          client-side locale re-renders React only re-assigns innerHTML:
          scripts inserted that way are NOT executed and never appear as React
          <script> elements, so the "Encountered a script tag while rendering
          React component" crash cannot happen (see odd/tasks/bootcamp-zero-programa.md T10).
          A preview from the panel (?preview=…) counts as a returning visit: the
          panel opens each one in a new tab, which would play the intro every time.
        */}
        <div
          suppressHydrationWarning
          dangerouslySetInnerHTML={{
            __html:
              "<script>(function(){try{var s=document.getElementById('intro-shield');if(/[?&]preview=/.test(location.search))sessionStorage.setItem('intro-seen','1');if(sessionStorage.getItem('intro-seen')){if(s)s.style.display='none';document.body.style.background='';}}catch(e){}})()</script>",
          }}
        />
        <NextIntlClientProvider messages={messages}>
          <IntroOverlayLoader />
          {children}
          <CookieConsentBanner />
        </NextIntlClientProvider>
      </body>
    </html>
  );
}
