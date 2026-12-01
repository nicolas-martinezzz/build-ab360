<?php
declare(strict_types=1);

/**
 * /sitemap-resources.xml — every published article and eBook in every
 * language it is written in, with its hreflang alternates. robots.txt lists it
 * next to the static /sitemap.xml.
 */

require_once __DIR__ . "/_resources.php";

try {
    $items = resourcesPublished(resourcesDb());
} catch (Throwable $e) {
    error_log("[resources-sitemap] " . $e->getMessage());
    http_response_code(503);
    header("Retry-After: 300");
    exit;
}

header("Content-Type: application/xml; charset=utf-8");
header("Cache-Control: public, max-age=3600");

$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
    . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
foreach ($items as $item) {
    $locales = resourcesCompleteLocales($item);
    $lastmod = substr($item["updated_at"], 0, 10) ?: $item["published_at"];
    foreach ($locales as $locale) {
        $xml .= "  <url>\n    <loc>" . resourcesEsc(resourcesPageUrl($locale, $item["slug"])) . "</loc>\n"
            . "    <lastmod>" . resourcesEsc($lastmod) . "</lastmod>\n";
        foreach ($locales as $alt) {
            $xml .= '    <xhtml:link rel="alternate" hreflang="' . $alt . '" href="' . resourcesEsc(resourcesPageUrl($alt, $item["slug"])) . '"/>' . "\n";
        }
        $xml .= "  </url>\n";
    }
}
echo $xml . "</urlset>\n";
