<?php
declare(strict_types=1);

/**
 * Published articles and eBooks as JSON, read-only.
 *
 *   GET ?locale=es            the listing (C2): every item complete in that locale
 *   GET ?locale=es&slug=x     one item's rendered HTML (C3), for the page when it
 *                             is reached by client-side navigation; add
 *                             &preview=<token> for a draft
 */

require_once __DIR__ . "/_resources.php";

$allowedOrigins = ["https://yutopias.com", "https://staging.yutopias.com", "https://simulab.yutopias.com"];
$origin = (string)($_SERVER["HTTP_ORIGIN"] ?? "");
if (in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: $origin");
    header("Vary: Origin");
}
header("Content-Type: application/json; charset=utf-8");
header("X-Content-Type-Options: nosniff");

function resourcesReply(array $data, int $status = 200, string $cache = "no-cache"): void
{
    http_response_code($status);
    header("Cache-Control: $cache");
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "OPTIONS") {
    header("Access-Control-Allow-Methods: GET, OPTIONS");
    http_response_code(204);
    exit;
}
if (($_SERVER["REQUEST_METHOD"] ?? "GET") !== "GET") {
    resourcesReply(["ok" => false, "error" => "Method Not Allowed"], 405);
}

$locale = (string)($_GET["locale"] ?? "");
if (!in_array($locale, RESOURCES_LOCALES, true)) {
    resourcesReply(["ok" => false, "error" => "Unknown locale"], 400);
}

try {
    $pdo = resourcesDb();

    if (isset($_GET["slug"])) {
        $preview = (string)($_GET["preview"] ?? "");
        $item = resourcesFind($pdo, (string)$_GET["slug"], $preview);
        if ($item === null || !resourcesLocaleIsComplete($item, $locale)) {
            resourcesReply(["ok" => false, "error" => "Not found"], 404);
        }
        $labels = resourcesShell($locale)["labels"];
        resourcesReply([
            "ok"   => true,
            "item" => [
                "slug"          => $item["slug"],
                "type"          => $item["type"],
                "title"         => $item["translations"][$locale]["title"],
                "documentTitle" => resourcesDocumentTitle($item, $locale),
                "html"          => resourcesRenderArticle($item, $locale, $labels),
                "pdfUrl"        => $item["type"] === "ebook" && $item["pdf_src"] !== "" ? $item["pdf_src"] : null,
            ],
        ], 200, $item["status"] === "published" ? "no-cache" : "no-store");
    }

    $items = array_values(array_map(
        static fn($item) => resourcesSummary($item, $locale),
        array_filter(resourcesPublished($pdo), static fn($item) => resourcesLocaleIsComplete($item, $locale))
    ));
    resourcesReply(["ok" => true, "items" => $items]);
} catch (Throwable $e) {
    error_log("[resources] " . $e->getMessage());
    resourcesReply(["ok" => false, "error" => "Unavailable"], 503);
}
