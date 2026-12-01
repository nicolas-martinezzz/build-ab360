<?php
declare(strict_types=1);

/**
 * JSON actions of the "Artículos & eBooks" section. api.php has already
 * checked the session and the CSRF token before calling contentApi().
 */

if (realpath((string)($_SERVER["SCRIPT_FILENAME"] ?? "")) === __FILE__) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . "/content-lib.php";

/** Where the public site lives, for the "Ver en la web" and preview links. */
function contentSiteBase(array $config): string
{
    $base = trim((string)($config["site_base_url"] ?? ""));
    return rtrim($base !== "" && preg_match('#^https?://#', $base) ? $base : "https://yutopias.com", "/");
}

/** @return array<string, mixed> */
function contentJsonBody(): array
{
    $body = json_decode((string)file_get_contents("php://input"), true);
    return is_array($body) ? $body : [];
}

function contentRequirePost(): void
{
    if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
        http_response_code(405);
        echo json_encode(["ok" => false, "errors" => ["Método no permitido."]]);
        exit;
    }
}

/** @param array<string, mixed> $data */
function contentReply(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * The page on the site where an item can be seen: its first complete locale,
 * Spanish first.
 *
 * @param array<string, mixed> $item
 */
function contentPublicPath(array $item, ?string $preferred = null): string
{
    $locales = $preferred !== null ? [$preferred, ...CONTENT_LOCALES] : CONTENT_LOCALES;
    foreach ($locales as $locale) {
        if (in_array($locale, CONTENT_LOCALES, true)
            && contentLocaleIsComplete($item["translations"][$locale], $item["type"])) {
            return "/$locale/resources/{$item["slug"]}/";
        }
    }
    return "/es/resources/{$item["slug"]}/";
}

function contentApi(PDO $pdo, string $action, array $config): void
{
    try {
        $migration = contentEnsureSchema($pdo);
        $siteBase = contentSiteBase($config);

        switch ($action) {
            case "content_list":
                contentReply([
                    "ok"       => true,
                    "data"     => contentList($pdo),
                    "siteBase" => $siteBase,
                    "seeded"   => $migration["seeded"],
                ]);

            case "content_get":
                $item = contentGet($pdo, (int)($_GET["id"] ?? 0));
                if ($item === null) {
                    contentReply(["ok" => false, "errors" => ["Ese contenido ya no existe."]], 404);
                }
                contentReply(["ok" => true, "data" => $item, "siteBase" => $siteBase]);

            case "content_save":
                contentRequirePost();
                $savedBy = trim((string)($_SESSION["admin_email"] ?? ""));
                $id = contentSave($pdo, contentJsonBody(), $savedBy !== "" ? $savedBy : null);
                $item = contentGet($pdo, $id);
                contentReply([
                    "ok"       => true,
                    "id"       => $id,
                    "data"     => $item,
                    "problems" => contentPublishProblems(contentSanitizeItem($item)),
                    "url"      => $siteBase . contentPublicPath($item),
                ]);

            case "content_versions":
                $itemId = (int)($_GET["id"] ?? 0);
                if (contentGet($pdo, $itemId) === null) {
                    contentReply(["ok" => false, "errors" => ["Ese contenido ya no existe."]], 404);
                }
                contentReply(["ok" => true, "data" => contentVersionList($pdo, $itemId)]);

            case "content_version_get":
                $version = contentVersionGet($pdo, (int)($_GET["id"] ?? 0));
                if ($version === null) {
                    contentReply(["ok" => false, "errors" => ["Esa versión ya no existe."]], 404);
                }
                contentReply(["ok" => true, "data" => $version["data"], "replaced_at" => $version["replaced_at"]]);

            case "content_status":
                contentRequirePost();
                $body = contentJsonBody();
                $problems = contentSetStatus($pdo, (int)($body["id"] ?? 0), (string)($body["status"] ?? ""));
                if ($problems !== []) {
                    contentReply(["ok" => false, "errors" => $problems], 422);
                }
                contentReply(["ok" => true]);

            case "content_delete":
                contentRequirePost();
                contentDelete($pdo, (int)(contentJsonBody()["id"] ?? 0));
                contentReply(["ok" => true]);

            case "content_preview":
                contentRequirePost();
                $body = contentJsonBody();
                $item = contentGet($pdo, (int)($body["id"] ?? 0));
                if ($item === null) {
                    contentReply(["ok" => false, "errors" => ["Guarda el contenido antes de previsualizarlo."]], 404);
                }
                $token = contentCreatePreview($pdo, $item["id"]);
                $locale = is_string($body["locale"] ?? null) ? $body["locale"] : null;
                contentReply([
                    "ok"  => true,
                    "url" => $siteBase . contentPublicPath($item, $locale) . "?preview=" . $token,
                ]);

            case "media_begin":
                contentRequirePost();
                contentReply(["ok" => true] + contentMediaBegin($pdo, contentJsonBody()));

            case "media_chunk":
                contentRequirePost();
                $bytes = (string)file_get_contents("php://input");
                contentMediaChunk($pdo, (int)($_GET["id"] ?? 0), (int)($_GET["seq"] ?? -1), $bytes);
                contentReply(["ok" => true]);

            case "media_finish":
                contentRequirePost();
                contentReply(["ok" => true, "media" => contentMediaFinish($pdo, (int)(contentJsonBody()["id"] ?? 0))]);

            case "media_list":
                contentReply(["ok" => true, "data" => contentMediaList($pdo, (string)($_GET["kind"] ?? "image"))]);

            case "media_raw":
                if (!contentMediaStream($pdo, (string)($_GET["h"] ?? ""))) {
                    contentReply(["ok" => false, "errors" => ["Archivo no encontrado."]], 404);
                }
                exit;

            default:
                contentReply(["ok" => false, "errors" => ["Acción desconocida."]], 400);
        }
    } catch (ContentInputError $e) {
        contentReply(["ok" => false, "errors" => $e->problems], 422);
    } catch (Throwable $e) {
        error_log("[content-api] $action: " . $e->getMessage());
        contentReply(["ok" => false, "errors" => ["Error del servidor. No se ha guardado nada; vuelve a intentarlo."]], 500);
    }
}
