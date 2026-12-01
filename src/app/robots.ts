import type { MetadataRoute } from "next";

export const dynamic = "force-static";

export default function robots(): MetadataRoute.Robots {
  return {
    rules: {
      userAgent: "*",
      // The listing, the home cards and the related articles are filled from
      // this endpoint in the browser; crawlers that render need to reach it.
      allow: ["/", "/api/resources.php"],
      disallow: ["/api/", "/es/autodiagnostico/", "/en/autodiagnostic/", "/ca/autodiagnostic/"],
    },
    sitemap: ["https://yutopias.com/sitemap.xml", "https://yutopias.com/sitemap-resources.xml"],
  };
}
