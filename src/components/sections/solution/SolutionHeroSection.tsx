import { getLocale, getTranslations } from "next-intl/server";
import { HeroBackdropGif } from "@/components/sections/home/HeroBackdropGif";
import { LinkButton } from "@/components/ui/LinkButton";
import { MediaBackdrop } from "@/components/ui/MediaBackdrop";
import { SectionContainer } from "@/components/ui/SectionContainer";
import { SITE_ASSETS } from "@/config/assets";
import { getDiagnosticPathByLocale } from "@/config/routes";

export const SolutionHeroSection = async () => {
  const [locale, t] = await Promise.all([getLocale(), getTranslations("solutionPage.hero")]);

  return (
    <section
      aria-labelledby="solution-hero-heading"
      className="relative flex min-h-screen min-h-dvh items-center py-24 md:py-32 lg:py-36"
    >
      <div className="absolute inset-0 overflow-hidden">
        <div
          aria-hidden
          className="absolute inset-0 hidden bg-gradient-to-br from-surface-bg via-surface-bg to-green-900/40 motion-reduce:block"
        />
        {/* The home hero's footage as video: the 96 MB GIF it replaces was preloaded by every page that links here. */}
        <HeroBackdropGif mp4={SITE_ASSETS.home.heroBackgroundMp4} webm={SITE_ASSETS.home.heroBackgroundWebm} />
        <MediaBackdrop opacity={0.8} />
      </div>

      <SectionContainer className="relative z-10">
        <div className="flex flex-wrap items-center gap-4">
          <p className="type-eyebrow text-white">{t("eyebrow")}</p>
          <span className="figma-text-m rounded-[5px] border border-green-200 bg-white px-2.5 py-1 text-green-500">
            {t("badge")}
          </span>
        </div>

        <h1
          className="figma-title-1 mt-4 max-w-[62.5625rem] text-white [overflow-wrap:anywhere]"
          id="solution-hero-heading"
        >
          {t("headline")}
        </h1>

        <p className="figma-text-m mt-3 font-semibold text-green-400">
          {t.rich("collaborators", {
            lasalle: (chunks) => (
              <a
                className="underline underline-offset-2 hover:opacity-80"
                href="https://www.salleurl.edu/es/la-salle-y-la-investigacion"
                rel="noopener noreferrer"
                target="_blank"
              >
                {chunks}
              </a>
            ),
            sngular: (chunks) => (
              <a
                className="underline underline-offset-2 hover:opacity-80"
                href="https://www.sngular.com/es/insights/364/ab360-una-plataforma-pionera-de-inteligencia-colaborativa-para-la-edificacion-sostenible"
                rel="noopener noreferrer"
                target="_blank"
              >
                {chunks}
              </a>
            ),
            accio: (chunks) => (
              <a
                className="underline underline-offset-2 hover:opacity-80"
                href="https://www.accio.gencat.cat/ca/serveis/innovacio/"
                rel="noopener noreferrer"
                target="_blank"
              >
                {chunks}
              </a>
            ),
          })}
        </p>

        <p className="figma-text-l mt-5 max-w-[52.5rem] whitespace-pre-line text-white">
          {t("body")}
        </p>

        <p className="figma-text-l-bold mt-4 text-white">
          {t("ctaLabel")}
        </p>
        <LinkButton
          className="mt-3 w-full max-w-sm sm:w-auto"
          href={getDiagnosticPathByLocale(locale)}
          variant="primary"
        >
          {t("cta")}
        </LinkButton>
        <p className="figma-text-m mt-4 italic text-white/60">
          {t("hint")}
        </p>
      </SectionContainer>
    </section>
  );
};
