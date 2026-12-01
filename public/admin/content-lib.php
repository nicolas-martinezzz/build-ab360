<?php
declare(strict_types=1);

/**
 * Articles and eBooks for the admin panel: schema, validation, storage and
 * uploads.
 *
 * The public site reads the same tables through public/api/_resources.php. The
 * table and column names, and the block JSON, are the contract between the two
 * (odd/tasks/resources-cms.md, C1-C5). scripts/db-setup-production.sql carries
 * the same DDL for a fresh database.
 *
 * Portable SQL on purpose: production and staging run MySQL, the local admin
 * (auth.local.php) runs SQLite, and the PHP tests run SQLite in memory.
 */

if (realpath((string)($_SERVER["SCRIPT_FILENAME"] ?? "")) === __FILE__) {
    http_response_code(404);
    exit;
}

const CONTENT_LOCALES      = ["es", "en", "ca"];
const CONTENT_TYPES        = ["article", "ebook"];
const CONTENT_STATUSES     = ["draft", "published"];
const CONTENT_CATEGORIES   = ["datos", "sostenibilidad", "tecnologia", "estrategia"];
const CONTENT_SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';
const CONTENT_MEDIA_PATH   = '#^/(?:media|images|pdfs)/[A-Za-z0-9][A-Za-z0-9._/-]*$#';

const CONTENT_SCHEMA_VERSION = "2";
const CONTENT_SEED_VERSION   = "1";

const CONTENT_MAX_BLOCKS     = 200;
const CONTENT_MAX_LIST_ITEMS = 50;
const CONTENT_MAX_VERSIONS   = 30;

const CONTENT_CHUNK_BYTES     = 1048576;
const CONTENT_MAX_IMAGE_BYTES = 8 * 1048576;
const CONTENT_MAX_PDF_BYTES   = 40 * 1048576;
const CONTENT_PREVIEW_TTL     = 7200;

/** Thrown for input the editor can fix; the message is shown to them as is. */
final class ContentInputError extends RuntimeException
{
    /** @param string[] $problems */
    public function __construct(public readonly array $problems)
    {
        parent::__construct(implode(" ", $problems));
    }
}

function contentIsSqlite(PDO $pdo): bool
{
    return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === "sqlite";
}

// ─── Schema ──────────────────────────────────────────────────────────────────

/** @return string[] */
function contentSchemaStatements(bool $sqlite): array
{
    if ($sqlite) {
        return [
            "CREATE TABLE IF NOT EXISTS content_meta (k TEXT PRIMARY KEY, v TEXT NOT NULL)",
            "CREATE TABLE IF NOT EXISTS content_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug TEXT NOT NULL UNIQUE,
                type TEXT NOT NULL DEFAULT 'article',
                status TEXT NOT NULL DEFAULT 'draft',
                published_at TEXT NOT NULL,
                reading_time_min INTEGER NOT NULL DEFAULT 0,
                categories TEXT NOT NULL DEFAULT '[]',
                featured INTEGER NOT NULL DEFAULT 0,
                sort_order INTEGER NOT NULL DEFAULT 0,
                cover_src TEXT NOT NULL DEFAULT '',
                pdf_src TEXT NOT NULL DEFAULT '',
                author_name TEXT NOT NULL DEFAULT '',
                author_role TEXT NOT NULL DEFAULT '',
                author_photo TEXT NOT NULL DEFAULT '',
                author_linkedin TEXT NOT NULL DEFAULT '',
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS content_translations (
                item_id INTEGER NOT NULL,
                locale TEXT NOT NULL,
                title TEXT NOT NULL DEFAULT '',
                kicker TEXT NOT NULL DEFAULT '',
                excerpt TEXT NOT NULL DEFAULT '',
                seo_title TEXT NOT NULL DEFAULT '',
                seo_description TEXT NOT NULL DEFAULT '',
                cover_alt TEXT NOT NULL DEFAULT '',
                cover_caption TEXT NOT NULL DEFAULT '',
                blocks TEXT NOT NULL DEFAULT '[]',
                PRIMARY KEY (item_id, locale)
            )",
            "CREATE TABLE IF NOT EXISTS content_media (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                hash TEXT NOT NULL,
                kind TEXT NOT NULL,
                mime TEXT NOT NULL DEFAULT '',
                ext TEXT NOT NULL DEFAULT '',
                size_bytes INTEGER NOT NULL,
                width INTEGER NOT NULL DEFAULT 0,
                height INTEGER NOT NULL DEFAULT 0,
                original_name TEXT NOT NULL DEFAULT '',
                complete INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE INDEX IF NOT EXISTS idx_content_media_hash ON content_media (hash, complete)",
            "CREATE TABLE IF NOT EXISTS content_media_chunks (
                media_id INTEGER NOT NULL,
                seq INTEGER NOT NULL,
                data BLOB NOT NULL,
                PRIMARY KEY (media_id, seq)
            )",
            "CREATE TABLE IF NOT EXISTS content_previews (
                token TEXT PRIMARY KEY,
                item_id INTEGER NOT NULL,
                expires_at TEXT NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS content_versions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                item_id INTEGER NOT NULL,
                replaced_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                status TEXT NOT NULL DEFAULT 'draft',
                title TEXT NOT NULL DEFAULT '',
                saved_by TEXT NULL,
                data TEXT NOT NULL
            )",
            "CREATE INDEX IF NOT EXISTS idx_content_versions_item ON content_versions (item_id, id)",
        ];
    }

    $engine = "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    return [
        "CREATE TABLE IF NOT EXISTS content_meta (
            k VARCHAR(64) NOT NULL,
            v VARCHAR(255) NOT NULL,
            PRIMARY KEY (k)
        ) $engine",
        "CREATE TABLE IF NOT EXISTS content_items (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            slug VARCHAR(120) NOT NULL,
            type ENUM('article','ebook') NOT NULL DEFAULT 'article',
            status ENUM('draft','published') NOT NULL DEFAULT 'draft',
            published_at DATE NOT NULL,
            reading_time_min SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            categories VARCHAR(255) NOT NULL DEFAULT '[]',
            featured TINYINT(1) NOT NULL DEFAULT 0,
            sort_order SMALLINT NOT NULL DEFAULT 0,
            cover_src VARCHAR(255) NOT NULL DEFAULT '',
            pdf_src VARCHAR(255) NOT NULL DEFAULT '',
            author_name VARCHAR(120) NOT NULL DEFAULT '',
            author_role VARCHAR(120) NOT NULL DEFAULT '',
            author_photo VARCHAR(255) NOT NULL DEFAULT '',
            author_linkedin VARCHAR(255) NOT NULL DEFAULT '',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_content_slug (slug),
            KEY idx_content_status (status, type)
        ) $engine",
        "CREATE TABLE IF NOT EXISTS content_translations (
            item_id BIGINT UNSIGNED NOT NULL,
            locale ENUM('es','en','ca') NOT NULL,
            title VARCHAR(300) NOT NULL DEFAULT '',
            kicker VARCHAR(160) NOT NULL DEFAULT '',
            excerpt TEXT NOT NULL,
            seo_title VARCHAR(300) NOT NULL DEFAULT '',
            seo_description VARCHAR(500) NOT NULL DEFAULT '',
            cover_alt VARCHAR(300) NOT NULL DEFAULT '',
            cover_caption VARCHAR(500) NOT NULL DEFAULT '',
            blocks MEDIUMTEXT NOT NULL,
            PRIMARY KEY (item_id, locale),
            CONSTRAINT fk_content_tr_item FOREIGN KEY (item_id)
                REFERENCES content_items (id) ON DELETE CASCADE
        ) $engine",
        "CREATE TABLE IF NOT EXISTS content_media (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            hash CHAR(64) NOT NULL,
            kind ENUM('image','pdf') NOT NULL,
            mime VARCHAR(64) NOT NULL DEFAULT '',
            ext VARCHAR(8) NOT NULL DEFAULT '',
            size_bytes INT UNSIGNED NOT NULL,
            width SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            height SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            original_name VARCHAR(255) NOT NULL DEFAULT '',
            complete TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_content_media_hash (hash, complete)
        ) $engine",
        "CREATE TABLE IF NOT EXISTS content_media_chunks (
            media_id BIGINT UNSIGNED NOT NULL,
            seq INT UNSIGNED NOT NULL,
            data MEDIUMBLOB NOT NULL,
            PRIMARY KEY (media_id, seq),
            CONSTRAINT fk_content_chunk_media FOREIGN KEY (media_id)
                REFERENCES content_media (id) ON DELETE CASCADE
        ) $engine",
        "CREATE TABLE IF NOT EXISTS content_previews (
            token CHAR(64) NOT NULL,
            item_id BIGINT UNSIGNED NOT NULL,
            expires_at DATETIME NOT NULL,
            PRIMARY KEY (token),
            KEY idx_content_preview_item (item_id),
            CONSTRAINT fk_content_preview_item FOREIGN KEY (item_id)
                REFERENCES content_items (id) ON DELETE CASCADE
        ) $engine",
        "CREATE TABLE IF NOT EXISTS content_versions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            item_id BIGINT UNSIGNED NOT NULL,
            replaced_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            status ENUM('draft','published') NOT NULL DEFAULT 'draft',
            title VARCHAR(300) NOT NULL DEFAULT '',
            saved_by VARCHAR(190) NULL,
            data MEDIUMTEXT NOT NULL,
            PRIMARY KEY (id),
            KEY idx_content_versions_item (item_id, id),
            CONSTRAINT fk_content_version_item FOREIGN KEY (item_id)
                REFERENCES content_items (id) ON DELETE CASCADE
        ) $engine",
    ];
}

function contentMetaGet(PDO $pdo, string $key): ?string
{
    $stmt = $pdo->prepare("SELECT v FROM content_meta WHERE k = ?");
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();
    return $value === false ? null : (string)$value;
}

function contentMetaSet(PDO $pdo, string $key, string $value): void
{
    $pdo->prepare("REPLACE INTO content_meta (k, v) VALUES (?, ?)")->execute([$key, $value]);
}

/**
 * Creates the tables on first use and seeds them once.
 *
 * Idempotent and cheap after the first run: one SELECT. The seed runs once per
 * CONTENT_SEED_VERSION, so an item the team deletes is not brought back.
 *
 * @return array{created: bool, seeded: int}
 */
function contentEnsureSchema(PDO $pdo, ?callable $seedLoader = null): array
{
    $version = null;
    try {
        $version = contentMetaGet($pdo, "schema_version");
    } catch (PDOException) {
        $version = null;
    }

    $created = false;
    if ($version !== CONTENT_SCHEMA_VERSION) {
        foreach (contentSchemaStatements(contentIsSqlite($pdo)) as $sql) {
            $pdo->exec($sql);
        }
        contentMetaSet($pdo, "schema_version", CONTENT_SCHEMA_VERSION);
        $created = true;
    }

    $seeded = 0;
    if (contentMetaGet($pdo, "seed_version") !== CONTENT_SEED_VERSION) {
        $loader = $seedLoader ?? static fn(): array => require __DIR__ . "/content-seed.php";
        $seeded = contentSeed($pdo, $loader());
        contentMetaSet($pdo, "seed_version", CONTENT_SEED_VERSION);
    }

    return ["created" => $created, "seeded" => $seeded];
}

/**
 * Inserts the seed items whose slug does not exist yet, through the same
 * validation the editor uses.
 *
 * @param array<int, array<string, mixed>> $items
 */
function contentSeed(PDO $pdo, array $items): int
{
    $inserted = 0;
    foreach ($items as $payload) {
        $slug = (string)($payload["slug"] ?? "");
        $exists = $pdo->prepare("SELECT 1 FROM content_items WHERE slug = ?");
        $exists->execute([$slug]);
        if ($exists->fetchColumn() !== false) {
            continue;
        }
        unset($payload["id"]);
        contentSave($pdo, $payload);
        $inserted++;
    }
    return $inserted;
}

// ─── Validation ──────────────────────────────────────────────────────────────

/**
 * Field kinds per block type. A nested array describes the fields of each
 * entry of an `items` list.
 *
 * @return array<string, array<string, string|array<string, string>>>
 */
function contentBlockSpec(): array
{
    return [
        "paragraph"  => ["text" => "text"],
        "lead"       => ["text" => "text"],
        "heading"    => ["level" => "level", "text" => "line"],
        "list"       => ["style" => "listStyle", "items" => "textList"],
        "quote"      => ["text" => "text", "attribution" => "line"],
        "callout"    => ["text" => "text"],
        "image"      => ["src" => "media", "alt" => "line", "caption" => "line"],
        "stats"      => ["items" => ["value" => "short", "label" => "line"]],
        "card"       => [
            "badgeTitle" => "short", "badgeSubtitle" => "short", "badgeNote" => "short",
            "eyebrow" => "line", "text" => "text", "footnote" => "text",
        ],
        "statement"  => ["text" => "text", "accent" => "text"],
        "steps"      => ["title" => "line", "items" => "textList"],
        "faq"        => ["title" => "line", "items" => ["q" => "line", "a" => "text"]],
        "references" => ["title" => "line", "items" => ["label" => "line", "url" => "url", "note" => "line"]],
        "author"     => ["bio" => "text"],
        "cta"        => ["title" => "line", "text" => "text", "buttonLabel" => "short", "buttonUrl" => "link"],
    ];
}

function contentCut(string $value, int $max): string
{
    if (strlen($value) <= $max) {
        return $value;
    }
    // Cut on a character boundary: the last bytes may be half a UTF-8 sequence.
    $cut = substr($value, 0, $max);
    while ($cut !== "" && !preg_match('//u', $cut)) {
        $cut = substr($cut, 0, -1);
    }
    return $cut;
}

function contentText(mixed $value, int $max = 5000): string
{
    if (!is_string($value) && !is_int($value) && !is_float($value)) {
        return "";
    }
    $text = str_replace(["\r\n", "\r"], "\n", (string)$value);
    // Drop control characters except the newline and tab.
    $text = (string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', "", $text);
    return contentCut(trim($text), $max);
}

function contentLine(mixed $value, int $max = 500): string
{
    return contentText((string)preg_replace('/\s*\n\s*/', " ", contentText($value, $max * 2)), $max);
}

function contentIsHttpUrl(string $url): bool
{
    return (bool)preg_match('#^https?://[^\s<>"\']+$#i', $url)
        && filter_var($url, FILTER_VALIDATE_URL) !== false;
}

function contentIsSafeLink(string $url): bool
{
    if ($url === "") {
        return false;
    }
    if (contentIsHttpUrl($url)) {
        return true;
    }
    if (preg_match('#^mailto:[^\s<>"\']+@[^\s<>"\']+$#i', $url)) {
        return true;
    }
    // Site-relative, but never protocol-relative ("//evil.example").
    return (bool)preg_match('#^/(?!/)[A-Za-z0-9._~!$&\'()*+,;=:@%/?\#-]*$#', $url);
}

function contentIsMediaPath(string $src): bool
{
    return (bool)preg_match(CONTENT_MEDIA_PATH, $src) && !str_contains($src, "..");
}

/** @param string|array<string, string> $kind */
function contentField(mixed $value, string|array $kind): mixed
{
    if (is_array($kind)) {
        $rows = [];
        foreach (array_slice(is_array($value) ? array_values($value) : [], 0, CONTENT_MAX_LIST_ITEMS) as $row) {
            $clean = [];
            foreach ($kind as $name => $subKind) {
                $clean[$name] = contentField(is_array($row) ? ($row[$name] ?? "") : "", $subKind);
            }
            $rows[] = $clean;
        }
        return $rows;
    }

    return match ($kind) {
        "text"      => contentText($value),
        "line"      => contentLine($value),
        "short"     => contentLine($value, 80),
        "level"     => ((int)$value === 3) ? 3 : 2,
        "listStyle" => $value === "number" ? "number" : "bullet",
        "textList"  => array_map(
            static fn($item) => contentText($item, 2000),
            array_slice(is_array($value) ? array_values($value) : [], 0, CONTENT_MAX_LIST_ITEMS)
        ),
        "media" => contentIsMediaPath(contentLine($value, 255)) ? contentLine($value, 255) : "",
        "url"   => contentIsHttpUrl(contentLine($value, 500)) ? contentLine($value, 500) : "",
        "link"  => contentIsSafeLink(contentLine($value, 500)) ? contentLine($value, 500) : "",
        default => "",
    };
}

/**
 * Keeps known block types and known fields only. Anything else is dropped, so
 * the stored JSON always matches C1 whatever the browser sent.
 *
 * @return array<int, array<string, mixed>>
 */
function contentSanitizeBlocks(mixed $blocks): array
{
    $spec = contentBlockSpec();
    $clean = [];
    foreach (array_slice(is_array($blocks) ? array_values($blocks) : [], 0, CONTENT_MAX_BLOCKS) as $block) {
        $type = is_array($block) ? (string)($block["type"] ?? "") : "";
        if (!isset($spec[$type])) {
            continue;
        }
        $row = ["type" => $type];
        foreach ($spec[$type] as $field => $kind) {
            $row[$field] = contentField($block[$field] ?? "", $kind);
        }
        $clean[] = $row;
    }
    return $clean;
}

/**
 * @param array<string, mixed> $tr
 * @return array<string, mixed>
 */
function contentSanitizeTranslation(array $tr): array
{
    return [
        "title"           => contentLine($tr["title"] ?? "", 300),
        "kicker"          => contentLine($tr["kicker"] ?? "", 160),
        "excerpt"         => contentText($tr["excerpt"] ?? "", 1000),
        "seo_title"       => contentLine($tr["seo_title"] ?? "", 300),
        "seo_description" => contentLine($tr["seo_description"] ?? "", 500),
        "cover_alt"       => contentLine($tr["cover_alt"] ?? "", 300),
        "cover_caption"   => contentLine($tr["cover_caption"] ?? "", 500),
        "blocks"          => contentSanitizeBlocks($tr["blocks"] ?? []),
    ];
}

/**
 * Normalizes what the editor sends into the stored shape.
 *
 * @param array<string, mixed> $input
 * @return array<string, mixed>
 */
function contentSanitizeItem(array $input): array
{
    $categories = array_values(array_unique(array_filter(
        is_array($input["categories"] ?? null) ? $input["categories"] : [],
        static fn($c) => is_string($c) && in_array($c, CONTENT_CATEGORIES, true)
    )));

    $date = contentLine($input["published_at"] ?? "", 10);
    $dateObj = DateTimeImmutable::createFromFormat("!Y-m-d", $date);
    if ($dateObj === false || $dateObj->format("Y-m-d") !== $date) {
        $date = gmdate("Y-m-d");
    }

    $translations = [];
    $rawTranslations = is_array($input["translations"] ?? null) ? $input["translations"] : [];
    foreach (CONTENT_LOCALES as $locale) {
        $translations[$locale] = contentSanitizeTranslation(
            is_array($rawTranslations[$locale] ?? null) ? $rawTranslations[$locale] : []
        );
    }

    $cover = contentLine($input["cover_src"] ?? "", 255);
    $pdf = contentLine($input["pdf_src"] ?? "", 255);
    $photo = contentLine($input["author_photo"] ?? "", 255);
    $linkedin = contentLine($input["author_linkedin"] ?? "", 255);

    return [
        "slug"             => strtolower(contentLine($input["slug"] ?? "", 120)),
        "type"             => in_array($input["type"] ?? "", CONTENT_TYPES, true) ? $input["type"] : "article",
        "status"           => in_array($input["status"] ?? "", CONTENT_STATUSES, true) ? $input["status"] : "draft",
        "published_at"     => $date,
        "reading_time_min" => max(0, min(240, (int)($input["reading_time_min"] ?? 0))),
        "categories"       => $categories,
        "featured"         => !empty($input["featured"]),
        "sort_order"       => max(-999, min(999, (int)($input["sort_order"] ?? 0))),
        "cover_src"        => contentIsMediaPath($cover) ? $cover : "",
        "pdf_src"          => contentIsMediaPath($pdf) ? $pdf : "",
        "author_name"      => contentLine($input["author_name"] ?? "", 120),
        "author_role"      => contentLine($input["author_role"] ?? "", 120),
        "author_photo"     => contentIsMediaPath($photo) ? $photo : "",
        "author_linkedin"  => contentIsHttpUrl($linkedin) ? $linkedin : "",
        "translations"     => $translations,
    ];
}

/**
 * A locale is shown on the site when it has a title, an excerpt and, for an
 * article, at least one block. Same rule as resourcesLocaleIsComplete() on the
 * public side.
 *
 * @param array<string, mixed> $tr
 */
function contentLocaleIsComplete(array $tr, string $type): bool
{
    return trim((string)($tr["title"] ?? "")) !== ""
        && trim((string)($tr["excerpt"] ?? "")) !== ""
        && ($type === "ebook" || count((array)($tr["blocks"] ?? [])) > 0);
}

/**
 * Why an item cannot be saved at all (whatever its status).
 *
 * @param array<string, mixed> $item sanitized
 * @return string[]
 */
function contentSaveProblems(array $item): array
{
    if ($item["slug"] === "") {
        return ["Falta la dirección (slug) del contenido."];
    }
    if (!preg_match(CONTENT_SLUG_PATTERN, $item["slug"])) {
        return ["La dirección (slug) sólo puede tener minúsculas sin tildes, números y guiones: por ejemplo nadie-transforma-el-sector-solo."];
    }
    return [];
}

/**
 * Why an item cannot be published yet. Empty means it can.
 *
 * @param array<string, mixed> $item sanitized
 * @return string[]
 */
function contentPublishProblems(array $item): array
{
    $problems = contentSaveProblems($item);
    if ($item["cover_src"] === "") {
        $problems[] = "Falta la imagen de portada.";
    }
    if ($item["type"] === "ebook" && $item["pdf_src"] === "") {
        $problems[] = "Un eBook necesita su PDF.";
    }
    $complete = array_filter(
        CONTENT_LOCALES,
        static fn(string $l) => contentLocaleIsComplete($item["translations"][$l], $item["type"])
    );
    if ($complete === []) {
        $problems[] = $item["type"] === "ebook"
            ? "Ningún idioma está completo: hace falta al menos el título y la entradilla."
            : "Ningún idioma está completo: hace falta al menos el título, la entradilla y un bloque de contenido.";
    }
    return $problems;
}

// ─── Storage ─────────────────────────────────────────────────────────────────

/**
 * Inserts or updates an item and its three translations.
 *
 * @param array<string, mixed> $input as sent by the editor (or the seed)
 * @return int item id
 * @throws ContentInputError when the editor has something to fix
 */
function contentSave(PDO $pdo, array $input, ?string $savedBy = null): int
{
    $item = contentSanitizeItem($input);
    $id = (int)($input["id"] ?? 0);

    $problems = $item["status"] === "published" ? contentPublishProblems($item) : contentSaveProblems($item);
    if ($problems !== []) {
        throw new ContentInputError($problems);
    }

    $clash = $pdo->prepare("SELECT id FROM content_items WHERE slug = ? AND id <> ?");
    $clash->execute([$item["slug"], $id]);
    if ($clash->fetchColumn() !== false) {
        throw new ContentInputError(["Ya hay otro contenido con la dirección \"{$item["slug"]}\". Cambia el slug."]);
    }

    $columns = [
        "slug"             => $item["slug"],
        "type"             => $item["type"],
        "status"           => $item["status"],
        "published_at"     => $item["published_at"],
        "reading_time_min" => $item["reading_time_min"],
        "categories"       => json_encode($item["categories"]),
        "featured"         => $item["featured"] ? 1 : 0,
        "sort_order"       => $item["sort_order"],
        "cover_src"        => $item["cover_src"],
        "pdf_src"          => $item["pdf_src"],
        "author_name"      => $item["author_name"],
        "author_role"      => $item["author_role"],
        "author_photo"     => $item["author_photo"],
        "author_linkedin"  => $item["author_linkedin"],
    ];

    $pdo->beginTransaction();
    try {
        if ($id > 0) {
            $exists = $pdo->prepare("SELECT 1 FROM content_items WHERE id = ?");
            $exists->execute([$id]);
            if ($exists->fetchColumn() === false) {
                throw new ContentInputError(["Ese contenido ya no existe: puede que otra persona lo haya borrado."]);
            }
            contentVersionSnapshot($pdo, $id, $savedBy);
            $set = implode(", ", array_map(static fn($c) => "$c = ?", array_keys($columns)));
            $pdo->prepare("UPDATE content_items SET $set, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
                ->execute([...array_values($columns), $id]);
        } else {
            $names = implode(", ", array_keys($columns));
            $marks = implode(", ", array_fill(0, count($columns), "?"));
            $pdo->prepare("INSERT INTO content_items ($names) VALUES ($marks)")->execute(array_values($columns));
            $id = (int)$pdo->lastInsertId();
        }

        $pdo->prepare("DELETE FROM content_translations WHERE item_id = ?")->execute([$id]);
        $insert = $pdo->prepare(
            "INSERT INTO content_translations
                (item_id, locale, title, kicker, excerpt, seo_title, seo_description, cover_alt, cover_caption, blocks)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        foreach (CONTENT_LOCALES as $locale) {
            $tr = $item["translations"][$locale];
            $insert->execute([
                $id, $locale, $tr["title"], $tr["kicker"], $tr["excerpt"], $tr["seo_title"],
                $tr["seo_description"], $tr["cover_alt"], $tr["cover_caption"],
                json_encode($tr["blocks"], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return $id;
}

/**
 * @param array<string, mixed> $row content_items row
 * @param array<int, array<string, mixed>> $translationRows
 * @return array<string, mixed>
 */
function contentHydrate(array $row, array $translationRows): array
{
    $translations = [];
    foreach (CONTENT_LOCALES as $locale) {
        $translations[$locale] = contentSanitizeTranslation([]);
    }
    foreach ($translationRows as $tr) {
        $locale = (string)$tr["locale"];
        if (!in_array($locale, CONTENT_LOCALES, true)) {
            continue;
        }
        $blocks = json_decode((string)$tr["blocks"], true);
        $translations[$locale] = [
            "title"           => (string)$tr["title"],
            "kicker"          => (string)$tr["kicker"],
            "excerpt"         => (string)$tr["excerpt"],
            "seo_title"       => (string)$tr["seo_title"],
            "seo_description" => (string)$tr["seo_description"],
            "cover_alt"       => (string)$tr["cover_alt"],
            "cover_caption"   => (string)$tr["cover_caption"],
            "blocks"          => is_array($blocks) ? $blocks : [],
        ];
    }

    $categories = json_decode((string)$row["categories"], true);
    return [
        "id"               => (int)$row["id"],
        "slug"             => (string)$row["slug"],
        "type"             => (string)$row["type"],
        "status"           => (string)$row["status"],
        "published_at"     => substr((string)$row["published_at"], 0, 10),
        "reading_time_min" => (int)$row["reading_time_min"],
        "categories"       => is_array($categories) ? $categories : [],
        "featured"         => (bool)(int)$row["featured"],
        "sort_order"       => (int)$row["sort_order"],
        "cover_src"        => (string)$row["cover_src"],
        "pdf_src"          => (string)$row["pdf_src"],
        "author_name"      => (string)$row["author_name"],
        "author_role"      => (string)$row["author_role"],
        "author_photo"     => (string)$row["author_photo"],
        "author_linkedin"  => (string)$row["author_linkedin"],
        "updated_at"       => (string)$row["updated_at"],
        "translations"     => $translations,
    ];
}

/** @return array<string, mixed>|null */
function contentGet(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM content_items WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row === false) {
        return null;
    }
    $tr = $pdo->prepare("SELECT * FROM content_translations WHERE item_id = ?");
    $tr->execute([$id]);
    return contentHydrate($row, $tr->fetchAll(PDO::FETCH_ASSOC));
}

/**
 * Rows for the panel's list: one per item, with the locales that are complete
 * and whatever still blocks publication.
 *
 * @return array<int, array<string, mixed>>
 */
function contentList(PDO $pdo): array
{
    $rows = $pdo->query("SELECT * FROM content_items ORDER BY sort_order DESC, published_at DESC, id DESC")
        ->fetchAll(PDO::FETCH_ASSOC);
    $byItem = [];
    foreach ($pdo->query("SELECT * FROM content_translations")->fetchAll(PDO::FETCH_ASSOC) as $tr) {
        $byItem[(int)$tr["item_id"]][] = $tr;
    }

    $list = [];
    foreach ($rows as $row) {
        $item = contentHydrate($row, $byItem[(int)$row["id"]] ?? []);
        $complete = array_values(array_filter(
            CONTENT_LOCALES,
            static fn(string $l) => contentLocaleIsComplete($item["translations"][$l], $item["type"])
        ));
        $title = "";
        foreach (CONTENT_LOCALES as $locale) {
            if ($item["translations"][$locale]["title"] !== "") {
                $title = $item["translations"][$locale]["title"];
                break;
            }
        }
        $list[] = [
            "id"           => $item["id"],
            "slug"         => $item["slug"],
            "type"         => $item["type"],
            "status"       => $item["status"],
            "title"        => $title,
            "published_at" => $item["published_at"],
            "updated_at"   => $item["updated_at"],
            "featured"     => $item["featured"],
            "sort_order"   => $item["sort_order"],
            "cover_src"    => $item["cover_src"],
            "locales"      => $complete,
            "problems"     => contentPublishProblems(contentSanitizeItem($item)),
        ];
    }
    return $list;
}

/**
 * Keeps the item as it is now, before an update overwrites it, and drops the
 * versions beyond CONTENT_MAX_VERSIONS. Runs inside contentSave's transaction.
 */
function contentVersionSnapshot(PDO $pdo, int $id, ?string $savedBy): void
{
    $item = contentGet($pdo, $id);
    if ($item === null) {
        return;
    }
    $title = "";
    foreach (CONTENT_LOCALES as $locale) {
        $title = (string)($item["translations"][$locale]["title"] ?? "");
        if ($title !== "") {
            break;
        }
    }
    $pdo->prepare("INSERT INTO content_versions (item_id, status, title, saved_by, data) VALUES (?, ?, ?, ?, ?)")
        ->execute([
            $id, $item["status"], contentCut($title, 300), $savedBy,
            json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

    $cutoff = $pdo->prepare("SELECT id FROM content_versions WHERE item_id = ? ORDER BY id DESC LIMIT 1 OFFSET " . CONTENT_MAX_VERSIONS);
    $cutoff->execute([$id]);
    $oldest = $cutoff->fetchColumn();
    if ($oldest !== false) {
        $pdo->prepare("DELETE FROM content_versions WHERE item_id = ? AND id <= ?")->execute([$id, (int)$oldest]);
    }
}

/**
 * The versions an item has, newest first, without their data.
 *
 * @return array<int, array{id: int, replaced_at: string, status: string, title: string, saved_by: ?string}>
 */
function contentVersionList(PDO $pdo, int $itemId): array
{
    $stmt = $pdo->prepare(
        "SELECT id, replaced_at, status, title, saved_by FROM content_versions WHERE item_id = ? ORDER BY id DESC"
    );
    $stmt->execute([$itemId]);
    return array_map(static fn(array $r): array => [
        "id"          => (int)$r["id"],
        "replaced_at" => (string)$r["replaced_at"],
        "status"      => (string)$r["status"],
        "title"       => (string)$r["title"],
        "saved_by"    => $r["saved_by"] === null ? null : (string)$r["saved_by"],
    ], $stmt->fetchAll(PDO::FETCH_ASSOC));
}

/**
 * One version with the item as it was.
 *
 * @return ?array<string, mixed>
 */
function contentVersionGet(PDO $pdo, int $versionId): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM content_versions WHERE id = ?");
    $stmt->execute([$versionId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $data = $row === false ? null : json_decode((string)$row["data"], true);
    if (!is_array($data)) {
        return null;
    }
    return [
        "id"          => (int)$row["id"],
        "item_id"     => (int)$row["item_id"],
        "replaced_at" => (string)$row["replaced_at"],
        "status"      => (string)$row["status"],
        "title"       => (string)$row["title"],
        "saved_by"    => $row["saved_by"] === null ? null : (string)$row["saved_by"],
        "data"        => $data,
    ];
}

/** @return string[] problems that kept it from changing; empty on success */
function contentSetStatus(PDO $pdo, int $id, string $status): array
{
    $item = contentGet($pdo, $id);
    if ($item === null) {
        return ["Ese contenido ya no existe."];
    }
    if (!in_array($status, CONTENT_STATUSES, true)) {
        return ["Estado desconocido."];
    }
    if ($status === "published") {
        $problems = contentPublishProblems(contentSanitizeItem($item));
        if ($problems !== []) {
            return $problems;
        }
    }
    $pdo->prepare("UPDATE content_items SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
        ->execute([$status, $id]);
    return [];
}

function contentDelete(PDO $pdo, int $id): void
{
    // Children first: SQLite does not enforce the cascade without a pragma.
    $pdo->beginTransaction();
    try {
        $pdo->prepare("DELETE FROM content_previews WHERE item_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM content_versions WHERE item_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM content_translations WHERE item_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM content_items WHERE id = ?")->execute([$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** A one-off token that lets the site render this item while it is a draft. */
function contentCreatePreview(PDO $pdo, int $id): string
{
    $pdo->prepare("DELETE FROM content_previews WHERE expires_at < ?")->execute([gmdate("Y-m-d H:i:s")]);
    $token = bin2hex(random_bytes(32));
    $pdo->prepare("INSERT INTO content_previews (token, item_id, expires_at) VALUES (?, ?, ?)")
        ->execute([$token, $id, gmdate("Y-m-d H:i:s", time() + CONTENT_PREVIEW_TTL)]);
    return $token;
}

// ─── Media ───────────────────────────────────────────────────────────────────

/**
 * What the bytes are, read from their signature, never from the name or the
 * type the browser claims. SVG is not accepted: it can carry script.
 *
 * @return array{kind: string, mime: string, ext: string}|null
 */
function contentSniffMedia(string $head): ?array
{
    if (str_starts_with($head, "\xFF\xD8\xFF")) {
        return ["kind" => "image", "mime" => "image/jpeg", "ext" => "jpg"];
    }
    if (str_starts_with($head, "\x89PNG\r\n\x1A\n")) {
        return ["kind" => "image", "mime" => "image/png", "ext" => "png"];
    }
    if (str_starts_with($head, "GIF87a") || str_starts_with($head, "GIF89a")) {
        return ["kind" => "image", "mime" => "image/gif", "ext" => "gif"];
    }
    if (strlen($head) >= 12 && substr($head, 0, 4) === "RIFF" && substr($head, 8, 4) === "WEBP") {
        return ["kind" => "image", "mime" => "image/webp", "ext" => "webp"];
    }
    $pdfAt = strpos(substr($head, 0, 1024), "%PDF-");
    if ($pdfAt !== false) {
        return ["kind" => "pdf", "mime" => "application/pdf", "ext" => "pdf"];
    }
    return null;
}

/** @param array<string, mixed> $row */
function contentMediaUrl(array $row): string
{
    return "/media/" . $row["hash"] . "." . $row["ext"];
}

/**
 * @param array<string, mixed> $row content_media row
 * @return array<string, mixed>
 */
function contentMediaDto(array $row): array
{
    return [
        "id"     => (int)$row["id"],
        "hash"   => (string)$row["hash"],
        "kind"   => (string)$row["kind"],
        "mime"   => (string)$row["mime"],
        "size"   => (int)$row["size_bytes"],
        "width"  => (int)$row["width"],
        "height" => (int)$row["height"],
        "name"   => (string)$row["original_name"],
        "url"    => contentMediaUrl($row),
    ];
}

/**
 * Starts an upload. The browser sends the file in CONTENT_CHUNK_BYTES pieces
 * afterwards, so no upload_max_filesize/post_max_size on the server can stop a
 * big PDF. When the same bytes were uploaded before, nothing is sent again.
 *
 * @param array<string, mixed> $meta {name, size, kind, sha256}
 * @return array<string, mixed>
 */
function contentMediaBegin(PDO $pdo, array $meta): array
{
    $kind = ($meta["kind"] ?? "") === "pdf" ? "pdf" : "image";
    $size = (int)($meta["size"] ?? 0);
    $hash = strtolower((string)($meta["sha256"] ?? ""));
    $name = contentLine(basename(str_replace("\\", "/", (string)($meta["name"] ?? ""))), 255);
    $max = $kind === "pdf" ? CONTENT_MAX_PDF_BYTES : CONTENT_MAX_IMAGE_BYTES;

    if (!preg_match('/^[a-f0-9]{64}$/', $hash)) {
        throw new ContentInputError(["No se pudo identificar el archivo. Vuelve a intentarlo."]);
    }
    if ($size <= 0) {
        throw new ContentInputError(["El archivo está vacío."]);
    }
    if ($size > $max) {
        $mb = (int)($max / 1048576);
        throw new ContentInputError([$kind === "pdf"
            ? "El PDF pesa más de $mb MB. Comprímelo antes de subirlo."
            : "La imagen pesa más de $mb MB. Redúcela antes de subirla."]);
    }

    $done = $pdo->prepare("SELECT * FROM content_media WHERE hash = ? AND complete = 1 LIMIT 1");
    $done->execute([$hash]);
    $existing = $done->fetch(PDO::FETCH_ASSOC);
    if ($existing !== false) {
        return ["done" => true, "media" => contentMediaDto($existing)];
    }

    // Abandoned uploads (a closed tab mid-way) are cleared after a day.
    $stale = $pdo->prepare("SELECT id FROM content_media WHERE complete = 0 AND created_at < ?");
    $stale->execute([gmdate("Y-m-d H:i:s", time() - 86400)]);
    foreach ($stale->fetchAll(PDO::FETCH_COLUMN) as $staleId) {
        $pdo->prepare("DELETE FROM content_media_chunks WHERE media_id = ?")->execute([$staleId]);
        $pdo->prepare("DELETE FROM content_media WHERE id = ?")->execute([$staleId]);
    }

    $pdo->prepare(
        "INSERT INTO content_media (hash, kind, size_bytes, original_name, complete, created_at)
         VALUES (?, ?, ?, ?, 0, ?)"
    )->execute([$hash, $kind, $size, $name, gmdate("Y-m-d H:i:s")]);

    return [
        "done"      => false,
        "id"        => (int)$pdo->lastInsertId(),
        "chunkSize" => CONTENT_CHUNK_BYTES,
        "chunks"    => (int)ceil($size / CONTENT_CHUNK_BYTES),
    ];
}

/** @return array<string, mixed> the pending upload row */
function contentPendingMedia(PDO $pdo, int $id): array
{
    $stmt = $pdo->prepare("SELECT * FROM content_media WHERE id = ? AND complete = 0");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row === false) {
        throw new ContentInputError(["La subida ya no existe. Vuelve a elegir el archivo."]);
    }
    return $row;
}

function contentMediaChunk(PDO $pdo, int $id, int $seq, string $bytes): void
{
    $row = contentPendingMedia($pdo, $id);
    $chunks = (int)ceil((int)$row["size_bytes"] / CONTENT_CHUNK_BYTES);
    if ($seq < 0 || $seq >= $chunks) {
        throw new ContentInputError(["Trozo de archivo fuera de rango."]);
    }
    $expected = $seq < $chunks - 1
        ? CONTENT_CHUNK_BYTES
        : (int)$row["size_bytes"] - CONTENT_CHUNK_BYTES * ($chunks - 1);
    if (strlen($bytes) !== $expected) {
        throw new ContentInputError(["Un trozo del archivo llegó incompleto. Vuelve a intentarlo."]);
    }

    // A retried chunk replaces the earlier copy.
    $pdo->prepare("DELETE FROM content_media_chunks WHERE media_id = ? AND seq = ?")->execute([$id, $seq]);
    $insert = $pdo->prepare("INSERT INTO content_media_chunks (media_id, seq, data) VALUES (?, ?, ?)");
    $insert->bindValue(1, $id, PDO::PARAM_INT);
    $insert->bindValue(2, $seq, PDO::PARAM_INT);
    $insert->bindValue(3, $bytes, PDO::PARAM_LOB);
    $insert->execute();
}

function contentMediaReadChunk(PDO $pdo, int $id, int $seq): ?string
{
    $stmt = $pdo->prepare("SELECT data FROM content_media_chunks WHERE media_id = ? AND seq = ?");
    $stmt->execute([$id, $seq]);
    $data = $stmt->fetchColumn();
    if ($data === false) {
        return null;
    }
    return is_resource($data) ? (string)stream_get_contents($data) : (string)$data;
}

/**
 * Checks the assembled bytes against what begin() announced and what the
 * signature says, then makes the file public.
 *
 * @return array<string, mixed> the media
 */
function contentMediaFinish(PDO $pdo, int $id): array
{
    $row = contentPendingMedia($pdo, $id);
    $chunks = (int)ceil((int)$row["size_bytes"] / CONTENT_CHUNK_BYTES);

    $ctx = hash_init("sha256");
    $size = 0;
    $head = "";
    for ($seq = 0; $seq < $chunks; $seq++) {
        // One chunk in memory at a time, whatever the file size.
        $data = contentMediaReadChunk($pdo, $id, $seq);
        if ($data === null) {
            throw new ContentInputError(["Faltan partes del archivo. Vuelve a subirlo."]);
        }
        if ($seq === 0) {
            $head = $data;
        }
        hash_update($ctx, $data);
        $size += strlen($data);
    }
    $hash = hash_final($ctx);

    $discard = static function () use ($pdo, $id): void {
        $pdo->prepare("DELETE FROM content_media_chunks WHERE media_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM content_media WHERE id = ?")->execute([$id]);
    };

    if ($size !== (int)$row["size_bytes"] || $hash !== $row["hash"]) {
        $discard();
        throw new ContentInputError(["El archivo llegó dañado. Vuelve a subirlo."]);
    }

    $type = contentSniffMedia($head);
    if ($type === null || $type["kind"] !== $row["kind"]) {
        $discard();
        throw new ContentInputError([$row["kind"] === "pdf"
            ? "Ese archivo no es un PDF."
            : "Ese archivo no es una imagen JPG, PNG, WebP o GIF."]);
    }

    $width = 0;
    $height = 0;
    if ($type["kind"] === "image") {
        $info = @getimagesizefromstring($head);
        if (is_array($info)) {
            $width = min(65535, (int)$info[0]);
            $height = min(65535, (int)$info[1]);
        }
    }

    // Same bytes finished by someone else in the meantime: keep theirs.
    $done = $pdo->prepare("SELECT * FROM content_media WHERE hash = ? AND complete = 1 LIMIT 1");
    $done->execute([$hash]);
    $existing = $done->fetch(PDO::FETCH_ASSOC);
    if ($existing !== false) {
        $discard();
        return contentMediaDto($existing);
    }

    $pdo->prepare("UPDATE content_media SET complete = 1, mime = ?, ext = ?, width = ?, height = ? WHERE id = ?")
        ->execute([$type["mime"], $type["ext"], $width, $height, $id]);

    $fresh = $pdo->prepare("SELECT * FROM content_media WHERE id = ?");
    $fresh->execute([$id]);
    return contentMediaDto($fresh->fetch(PDO::FETCH_ASSOC));
}

/** @return array<int, array<string, mixed>> newest first */
function contentMediaList(PDO $pdo, string $kind, int $limit = 60): array
{
    $stmt = $pdo->prepare(
        "SELECT * FROM content_media WHERE complete = 1 AND kind = ? ORDER BY id DESC LIMIT " . max(1, min(200, $limit))
    );
    $stmt->execute([$kind === "pdf" ? "pdf" : "image"]);
    return array_map("contentMediaDto", $stmt->fetchAll(PDO::FETCH_ASSOC));
}

/**
 * Streams a finished file (the panel uses it for thumbnails; the site has its
 * own copy in public/api/media.php).
 */
function contentMediaStream(PDO $pdo, string $hash): bool
{
    if (!preg_match('/^[a-f0-9]{64}$/', $hash)) {
        return false;
    }
    $stmt = $pdo->prepare("SELECT * FROM content_media WHERE hash = ? AND complete = 1 LIMIT 1");
    $stmt->execute([$hash]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row === false) {
        return false;
    }
    header("Content-Type: " . $row["mime"]);
    header("Content-Length: " . (int)$row["size_bytes"]);
    header("Cache-Control: private, max-age=86400");
    header("X-Content-Type-Options: nosniff");
    $chunks = (int)ceil((int)$row["size_bytes"] / CONTENT_CHUNK_BYTES);
    for ($seq = 0; $seq < $chunks; $seq++) {
        echo contentMediaReadChunk($pdo, (int)$row["id"], $seq) ?? "";
    }
    return true;
}
