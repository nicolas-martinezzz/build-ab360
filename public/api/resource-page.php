<?php
declare(strict_types=1);

/**
 * /{locale}/resources/{slug}/ — an article or eBook page, rendered from the
 * database on every request (public/.htaccess routes it here).
 *
 * The page is the shell Next exports at /{locale}/resources/__shell__/ with
 * this item's <head> tags and HTML put in, so the header, the footer and the
 * scripts are exactly the site's. A draft renders only with ?preview=<token>
 * from the panel, and is never indexed.
 */

require_once __DIR__ . "/_resources.php";

function resourcePageNotFound(): void
{
    http_response_code(404);
    header("Content-Type: text/html; charset=utf-8");
    header("Cache-Control: no-cache");
    $page = @file_get_contents(dirname(__DIR__) . "/404.html");
    echo $page !== false ? $page : "<!doctype html><title>404</title><h1>404</h1>";
    exit;
}

$locale = (string)($_GET["locale"] ?? "");
$slug = (string)($_GET["slug"] ?? "");
$preview = (string)($_GET["preview"] ?? "");

if (!in_array($locale, RESOURCES_LOCALES, true) || !preg_match(RESOURCES_SLUG_PATTERN, $slug)) {
    resourcePageNotFound();
}

try {
    $pdo = resourcesDb();
    $item = resourcesFind($pdo, $slug, $preview);
} catch (Throwable $e) {
    error_log("[resource-page] $locale/$slug: " . $e->getMessage());
    http_response_code(503);
    header("Retry-After: 60");
    header("Content-Type: text/plain; charset=utf-8");
    echo "Service temporarily unavailable.";
    exit;
}

if ($item === null) {
    resourcePageNotFound();
}

$isPreview = $item["status"] !== "published";

// Not written in this language: send the reader to one that is, Spanish first.
if (!resourcesLocaleIsComplete($item, $locale)) {
    $available = resourcesCompleteLocales($item);
    if ($available === []) {
        resourcePageNotFound();
    }
    $target = in_array("es", $available, true) ? "es" : $available[0];
    header("Cache-Control: no-cache");
    header("Location: /$target/resources/$slug/" . ($isPreview ? "?preview=" . rawurlencode($preview) : ""), true, 302);
    exit;
}

try {
    $shell = resourcesShell($locale);
    $html = resourcesFillShell($shell["html"], $item, $locale, $shell["labels"], $isPreview);
} catch (Throwable $e) {
    error_log("[resource-page] $locale/$slug: " . $e->getMessage());
    http_response_code(500);
    header("Content-Type: text/plain; charset=utf-8");
    echo "This page could not be rendered.";
    exit;
}

header("Content-Type: text/html; charset=utf-8");
header("X-Content-Type-Options: nosniff");
if ($isPreview) {
    header("Cache-Control: no-store");
    header("X-Robots-Tag: noindex, nofollow");
} else {
    // Revalidate every time: an edit in the panel must show on the next load.
    header("Cache-Control: no-cache");
}
echo $html;
