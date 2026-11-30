<?php
declare(strict_types=1);

/**
 * /media/<sha256>.<ext> — images and PDFs uploaded from the panel.
 *
 * They live in the database (content_media / content_media_chunks), so no
 * deploy can delete them. The name is the hash of the bytes, so a file never
 * changes under its URL and browsers may keep it for a year.
 */

require_once __DIR__ . "/_resources.php";

$hash = (string)($_GET["h"] ?? "");
$ext = (string)($_GET["e"] ?? "");

try {
    $found = resourcesStreamMedia(resourcesDb(), $hash, $ext);
} catch (Throwable $e) {
    error_log("[media] $hash.$ext: " . $e->getMessage());
    http_response_code(503);
    header("Retry-After: 60");
    exit;
}

if (!$found) {
    http_response_code(404);
    header("Content-Type: text/plain; charset=utf-8");
    header("Cache-Control: no-cache");
    echo "Not found";
}
