<?php
declare(strict_types=1);

/**
 * Articles and eBooks on the public site: read the published content and
 * render it as HTML.
 *
 * The panel writes these tables (public/admin/content-lib.php); this file only
 * reads them. The block JSON and the page shell are the contract between both
 * and the Next build (odd/tasks/resources-cms.md, C1-C5):
 *
 *   - resource-page.php serves /{locale}/resources/{slug}/ by filling the
 *     shell Next exports at /{locale}/resources/__shell__/.
 *   - resources.php answers the listing and the client-side fallback.
 *   - media.php serves the uploaded files at /media/<sha256>.<ext>.
 *
 * Every string that reaches the page is escaped here; the stored text is
 * plain text with two inline marks, **bold** and [label](url).
 */

if (realpath((string)($_SERVER["SCRIPT_FILENAME"] ?? "")) === __FILE__) {
    http_response_code(404);
    exit;
}

const RESOURCES_LOCALES        = ["es", "en", "ca"];
const RESOURCES_SLUG_PATTERN   = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';
const RESOURCES_CANONICAL_BASE = "https://yutopias.com";
const RESOURCES_SITE_NAME      = "Yūtopias Systems";
const RESOURCES_OG_LOCALES     = ["es" => "es_ES", "en" => "en_US", "ca" => "ca_ES"];
const RESOURCES_SLOT           = '<div id="resource-slot"></div>';
const RESOURCES_CHUNK_BYTES    = 1048576;

// ─── Database ────────────────────────────────────────────────────────────────

/** Same configuration file and fallbacks as the other endpoints in this folder. */
function resourcesDb(): PDO
{
    $configPath = getenv("NEWSLETTER_CONFIG_FILE") ?: dirname(dirname(__DIR__)) . "/private/newsletter-config.php";
    $config = [];
    if (is_file($configPath)) {
        $loaded = require $configPath;
        if (is_array($loaded)) {
            $config = $loaded;
        }
    }
    $host = (string)($config["db_host"] ?? getenv("NEWSLETTER_DB_HOST") ?: "");
    $port = (int)($config["db_port"] ?? getenv("NEWSLETTER_DB_PORT") ?: 3306);
    $name = (string)($config["db_name"] ?? getenv("NEWSLETTER_DB_NAME") ?: "");
    $user = (string)($config["db_user"] ?? getenv("NEWSLETTER_DB_USER") ?: "");
    $pass = (string)($config["db_password"] ?? getenv("NEWSLETTER_DB_PASSWORD") ?: "");
    if ($host === "" || $name === "" || $user === "") {
        throw new RuntimeException("Database not configured");
    }
    return new PDO(
        sprintf("mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4", $host, $port, $name),
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
}

/**
 * @param array<string, mixed> $row content_items row
 * @param array<int, array<string, mixed>> $translationRows
 * @return array<string, mixed>
 */
function resourcesHydrate(array $row, array $translationRows): array
{
    $translations = [];
    foreach ($translationRows as $tr) {
        $blocks = json_decode((string)$tr["blocks"], true);
        $translations[(string)$tr["locale"]] = [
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
        "type"             => $row["type"] === "ebook" ? "ebook" : "article",
        "status"           => (string)$row["status"],
        "published_at"     => substr((string)$row["published_at"], 0, 10),
        "updated_at"       => (string)$row["updated_at"],
        "reading_time_min" => (int)$row["reading_time_min"],
        "categories"       => is_array($categories) ? array_values(array_filter($categories, "is_string")) : [],
        "featured"         => (bool)(int)$row["featured"],
        "sort_order"       => (int)$row["sort_order"],
        "cover_src"        => (string)$row["cover_src"],
        "pdf_src"          => (string)$row["pdf_src"],
        "author_name"      => (string)$row["author_name"],
        "author_role"      => (string)$row["author_role"],
        "author_photo"     => (string)$row["author_photo"],
        "author_linkedin"  => (string)$row["author_linkedin"],
        "translations"     => $translations,
    ];
}

/**
 * Shown on the site when it has a title, an excerpt and, for an article, at
 * least one block. Same rule as contentLocaleIsComplete() in the panel.
 *
 * @param array<string, mixed> $item
 */
function resourcesLocaleIsComplete(array $item, string $locale): bool
{
    $tr = $item["translations"][$locale] ?? null;
    return is_array($tr)
        && trim($tr["title"]) !== ""
        && trim($tr["excerpt"]) !== ""
        && ($item["type"] === "ebook" || count($tr["blocks"]) > 0);
}

/**
 * @param array<string, mixed> $item
 * @return string[]
 */
function resourcesCompleteLocales(array $item): array
{
    return array_values(array_filter(RESOURCES_LOCALES, static fn($l) => resourcesLocaleIsComplete($item, $l)));
}

/**
 * The item behind a slug, if the site may show it: published, or a draft
 * opened with a valid preview token from the panel.
 *
 * @return array<string, mixed>|null
 */
function resourcesFind(PDO $pdo, string $slug, string $previewToken = ""): ?array
{
    if (!preg_match(RESOURCES_SLUG_PATTERN, $slug)) {
        return null;
    }
    // Until the panel's first run creates the tables this throws, and the
    // endpoints answer 503: "come back later", never "this page is gone".
    $stmt = $pdo->prepare("SELECT * FROM content_items WHERE slug = ?");
    $stmt->execute([$slug]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row === false) {
        return null;
    }
    if ($row["status"] !== "published") {
        if (!preg_match('/^[a-f0-9]{64}$/', $previewToken)) {
            return null;
        }
        $check = $pdo->prepare("SELECT 1 FROM content_previews WHERE token = ? AND item_id = ? AND expires_at > ?");
        $check->execute([$previewToken, $row["id"], gmdate("Y-m-d H:i:s")]);
        if ($check->fetchColumn() === false) {
            return null;
        }
    }
    $tr = $pdo->prepare("SELECT * FROM content_translations WHERE item_id = ?");
    $tr->execute([$row["id"]]);
    return resourcesHydrate($row, $tr->fetchAll(PDO::FETCH_ASSOC));
}

/**
 * Every published item, in the panel's order.
 *
 * @return array<int, array<string, mixed>>
 */
function resourcesPublished(PDO $pdo): array
{
    // Throws before the panel's first run, like resourcesFind().
    $rows = $pdo->query(
        "SELECT * FROM content_items WHERE status = 'published'
         ORDER BY sort_order DESC, published_at DESC, id DESC"
    )->fetchAll(PDO::FETCH_ASSOC);
    $byItem = [];
    foreach ($pdo->query(
        "SELECT t.* FROM content_translations t
         JOIN content_items i ON i.id = t.item_id WHERE i.status = 'published'"
    )->fetchAll(PDO::FETCH_ASSOC) as $tr) {
        $byItem[(int)$tr["item_id"]][] = $tr;
    }
    return array_map(static fn($row) => resourcesHydrate($row, $byItem[(int)$row["id"]] ?? []), $rows);
}

// ─── Labels (from the Next shell) ────────────────────────────────────────────

function resourcesShellPath(string $locale): string
{
    return dirname(__DIR__) . "/$locale/resources/__shell__/index.html";
}

/**
 * The page shell and the labels it carries. The labels come from
 * src/messages/{locale}.json through the build, so every visible string
 * still has a single home.
 *
 * @return array{html: string, labels: array<string, mixed>}
 */
function resourcesShell(string $locale): array
{
    $html = @file_get_contents(resourcesShellPath($locale));
    if ($html === false) {
        throw new RuntimeException("Missing page shell for $locale");
    }
    return ["html" => $html, "labels" => resourcesLabelsFrom($html)];
}

/** @return array<string, mixed> */
function resourcesLabelsFrom(string $html): array
{
    // Any attribute order: React writes them in the order of the JSX props.
    if (!preg_match('#<script\b(?=[^>]*\bid="resource-labels")[^>]*>(.*?)</script>#s', $html, $m)) {
        throw new RuntimeException("The page shell carries no labels");
    }
    $labels = json_decode(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, "UTF-8"), true);
    if (!is_array($labels)) {
        throw new RuntimeException("The page shell labels are not JSON");
    }
    return $labels;
}

/** @param array<string, mixed> $labels */
function resourcesLabel(array $labels, string $key): string
{
    $value = $labels[$key] ?? "";
    return is_string($value) ? $value : "";
}

/**
 * "22 de septiembre de 2025", formatted exactly as the site formats dates
 * (formatArticleDate). The shell carries the 15th of each month of 2000 in
 * the locale's own words; day and year are swapped in.
 *
 * @param array<string, mixed> $labels
 */
function resourcesFormatDate(string $isoDate, array $labels): string
{
    $date = DateTimeImmutable::createFromFormat("!Y-m-d", $isoDate);
    $patterns = $labels["datePatterns"] ?? null;
    // createFromFormat rolls "2026-13-40" over into 2027; that is not a date.
    if ($date === false || $date->format("Y-m-d") !== $isoDate || !is_array($patterns) || count($patterns) !== 12) {
        return $isoDate;
    }
    $pattern = (string)$patterns[(int)$date->format("n") - 1];
    $withDay = (string)preg_replace('/15/', (string)(int)$date->format("j"), $pattern, 1);
    return str_replace("2000", $date->format("Y"), $withDay);
}

// ─── HTML ────────────────────────────────────────────────────────────────────

function resourcesEsc(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, "UTF-8");
}

function resourcesIsExternal(string $url): bool
{
    return (bool)preg_match('#^https?://#i', $url) && !preg_match('#^https?://(www\.)?yutopias\.com(/|$)#i', $url);
}

function resourcesSafeLink(string $url): ?string
{
    if (preg_match('#^https?://[^\s<>"\']+$#i', $url) && filter_var($url, FILTER_VALIDATE_URL) !== false) {
        return $url;
    }
    if (preg_match('#^mailto:[^\s<>"\']+@[^\s<>"\']+$#i', $url)) {
        return $url;
    }
    if (preg_match('#^/(?!/)[A-Za-z0-9._~!$&\'()*+,;=:@%/?\#-]*$#', $url)) {
        return $url;
    }
    return null;
}

function resourcesAnchor(string $url, string $innerHtml, string $class): string
{
    $external = resourcesIsExternal($url) ? ' target="_blank" rel="noopener noreferrer"' : "";
    return '<a class="' . $class . '" href="' . resourcesEsc($url) . '"' . $external . ">" . $innerHtml . "</a>";
}

/** **bold** on text that is already escaped. */
function resourcesBold(string $escaped): string
{
    return (string)preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/u', '<strong class="font-semibold text-surface-bg">$1</strong>', $escaped);
}

/**
 * Plain text with **bold**, [label](url) and line breaks, escaped.
 * A link whose URL is not safe is printed as its label alone.
 */
function resourcesInline(string $raw): string
{
    $out = "";
    $offset = 0;
    if (preg_match_all('/\[([^\]\n]{1,300})\]\(([^()\s]{1,500})\)/u', $raw, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
        foreach ($matches as $match) {
            [$whole, $start] = $match[0];
            $out .= resourcesBold(resourcesEsc(substr($raw, $offset, $start - $offset)));
            $label = resourcesBold(resourcesEsc($match[1][0]));
            $url = resourcesSafeLink($match[2][0]);
            $out .= $url === null
                ? $label
                : resourcesAnchor($url, $label, "font-medium text-green-600 underline underline-offset-2 hover:text-green-500");
            $offset = $start + strlen($whole);
        }
    }
    $out .= resourcesBold(resourcesEsc(substr($raw, $offset)));
    return str_replace("\n", "<br>", $out);
}

function resourcesStr(mixed $value): string
{
    return is_string($value) ? trim($value) : "";
}

/** @return array<int, mixed> */
function resourcesArr(mixed $value): array
{
    return is_array($value) ? array_values($value) : [];
}

/**
 * One block of C1 as HTML; empty string for an empty or unknown block.
 *
 * @param array<string, mixed> $block
 * @param array<string, mixed> $item
 * @param array<string, mixed> $labels
 */
function resourcesBlock(array $block, array $item, array $labels): string
{
    $text = resourcesStr($block["text"] ?? "");

    switch ($block["type"] ?? "") {
        case "paragraph":
            return $text === "" ? "" : '<p class="leading-[1.6] text-surface-bg/80 sm:leading-[1.75]">' . resourcesInline($text) . "</p>";

        case "lead":
            return $text === "" ? "" : '<p class="text-lg leading-relaxed text-surface-bg sm:text-xl">' . resourcesInline($text) . "</p>";

        case "heading":
            if ($text === "") {
                return "";
            }
            return (int)($block["level"] ?? 2) === 3
                ? '<h3 class="mt-3 text-[1.2rem] font-semibold leading-tight text-surface-bg">' . resourcesEsc($text) . "</h3>"
                : '<h2 class="mt-4 text-[1.2rem] font-bold leading-tight text-surface-bg sm:text-[1.35rem] md:text-[1.5rem]">' . resourcesEsc($text) . "</h2>";

        case "list":
            $items = array_filter(array_map("resourcesStr", resourcesArr($block["items"] ?? [])), static fn($s) => $s !== "");
            if ($items === []) {
                return "";
            }
            $ordered = ($block["style"] ?? "") === "number";
            $li = "";
            foreach ($items as $entry) {
                $li .= '<li class="' . ($ordered ? "list-decimal" : "list-disc") . ' leading-relaxed text-surface-bg/80">' . resourcesInline($entry) . "</li>";
            }
            $tag = $ordered ? "ol" : "ul";
            return "<$tag class=\"flex flex-col gap-2 pl-4 sm:gap-2.5 sm:pl-6\">$li</$tag>";

        case "quote":
            if ($text === "") {
                return "";
            }
            $by = resourcesStr($block["attribution"] ?? "");
            return '<blockquote class="border-l-4 border-green-500 pl-5 italic text-surface-bg/70"><p>' . resourcesInline($text) . "</p>"
                . ($by !== "" ? '<footer class="mt-2 text-sm font-medium not-italic text-surface-bg/50">— ' . resourcesEsc($by) . "</footer>" : "")
                . "</blockquote>";

        case "callout":
            return $text === "" ? "" : '<div class="rounded-[10px] bg-green-50 px-6 py-5 text-surface-bg/80">' . resourcesInline($text) . "</div>";

        case "image":
            $src = resourcesStr($block["src"] ?? "");
            if (!preg_match('#^/(?:media|images|pdfs)/[A-Za-z0-9][A-Za-z0-9._/-]*$#', $src) || str_contains($src, "..")) {
                return "";
            }
            $caption = resourcesStr($block["caption"] ?? "");
            return '<figure class="flex flex-col gap-2"><img alt="' . resourcesEsc(resourcesStr($block["alt"] ?? "")) . '" class="h-auto w-full rounded-[10px]" decoding="async" loading="lazy" src="' . resourcesEsc($src) . '">'
                . ($caption !== "" ? '<figcaption class="text-xs leading-snug text-surface-bg/55">' . resourcesEsc($caption) . "</figcaption>" : "")
                . "</figure>";

        case "stats":
            $tiles = "";
            $count = 0;
            foreach (resourcesArr($block["items"] ?? []) as $stat) {
                $value = resourcesStr(is_array($stat) ? ($stat["value"] ?? "") : "");
                $label = resourcesStr(is_array($stat) ? ($stat["label"] ?? "") : "");
                if ($value === "" && $label === "") {
                    continue;
                }
                $count++;
                $tiles .= '<div class="rounded-[10px] bg-surface-light px-5 py-5">'
                    . '<p class="whitespace-nowrap text-[2rem] font-bold leading-none text-green-600">' . resourcesEsc($value) . "</p>"
                    . ($label !== "" ? '<p class="mt-2 text-sm leading-snug text-surface-bg/70">' . resourcesEsc($label) . "</p>" : "")
                    . "</div>";
            }
            if ($count === 0) {
                return "";
            }
            $cols = match ($count) {
                1 => "",
                2, 4 => " sm:grid-cols-2",
                default => " sm:grid-cols-3",
            };
            return '<div class="grid grid-cols-1 gap-3' . $cols . '">' . $tiles . "</div>";

        case "card":
            $badgeTitle = resourcesStr($block["badgeTitle"] ?? "");
            $badgeSubtitle = resourcesStr($block["badgeSubtitle"] ?? "");
            $badgeNote = resourcesStr($block["badgeNote"] ?? "");
            $eyebrow = resourcesStr($block["eyebrow"] ?? "");
            $footnote = resourcesStr($block["footnote"] ?? "");
            if ($text === "" && $badgeTitle === "" && $eyebrow === "") {
                return "";
            }
            $badge = $badgeTitle === "" ? "" :
                '<div class="flex h-24 w-24 shrink-0 flex-col items-center justify-center rounded-full border-4 border-green-300 bg-surface-bg px-2 text-center">'
                . '<span class="text-lg font-bold leading-none text-white">' . resourcesEsc($badgeTitle) . "</span>"
                . ($badgeSubtitle !== "" ? '<span class="mt-1 text-[0.625rem] font-semibold uppercase leading-none tracking-[0.12em] text-green-300">' . resourcesEsc($badgeSubtitle) . "</span>" : "")
                . ($badgeNote !== "" ? '<span class="mt-1 text-[0.5625rem] leading-none text-white/70">' . resourcesEsc($badgeNote) . "</span>" : "")
                . "</div>";
            return '<div class="flex flex-col gap-5 rounded-[12px] border border-surface-bg/10 bg-white p-5 sm:flex-row sm:items-center sm:p-6">' . $badge
                . '<div class="flex min-w-0 flex-col gap-2">'
                . ($eyebrow !== "" ? '<p class="text-[0.6875rem] font-semibold uppercase tracking-[0.12em] text-green-600">' . resourcesEsc($eyebrow) . "</p>" : "")
                . ($text !== "" ? '<p class="text-sm leading-relaxed text-surface-bg/80">' . resourcesInline($text) . "</p>" : "")
                . ($footnote !== "" ? '<p class="text-xs leading-snug text-surface-bg/50">' . resourcesInline($footnote) . "</p>" : "")
                . "</div></div>";

        case "statement":
            $accent = resourcesStr($block["accent"] ?? "");
            if ($text === "" && $accent === "") {
                return "";
            }
            return '<div class="rounded-[12px] bg-surface-bg px-6 py-7 sm:px-8"><p class="text-[1.25rem] font-bold leading-snug text-white sm:text-[1.5rem]">'
                . resourcesEsc($text)
                . ($accent !== "" ? ($text !== "" ? " " : "") . '<span class="text-green-300">' . resourcesEsc($accent) . "</span>" : "")
                . "</p></div>";

        case "steps":
            $items = array_filter(array_map("resourcesStr", resourcesArr($block["items"] ?? [])), static fn($s) => $s !== "");
            if ($items === []) {
                return "";
            }
            $title = resourcesStr($block["title"] ?? "");
            $li = "";
            foreach ($items as $entry) {
                $li .= '<li class="list-decimal pl-1 leading-relaxed text-surface-bg/80">' . resourcesInline($entry) . "</li>";
            }
            return '<section class="rounded-[12px] bg-surface-light px-6 py-6 sm:px-8 sm:py-7">'
                . ($title !== "" ? '<h2 class="text-[1.15rem] font-bold leading-tight text-surface-bg">' . resourcesEsc($title) . "</h2>" : "")
                . '<ol class="mt-4 flex flex-col gap-3 pl-5">' . $li . "</ol></section>";

        case "faq":
            $rows = "";
            foreach (resourcesArr($block["items"] ?? []) as $qa) {
                $q = resourcesStr(is_array($qa) ? ($qa["q"] ?? "") : "");
                $a = resourcesStr(is_array($qa) ? ($qa["a"] ?? "") : "");
                if ($q === "" || $a === "") {
                    continue;
                }
                $rows .= '<div class="py-4"><dt class="font-semibold text-surface-bg">' . resourcesEsc($q) . "</dt>"
                    . '<dd class="mt-1 leading-relaxed text-surface-bg/75">' . resourcesInline($a) . "</dd></div>";
            }
            if ($rows === "") {
                return "";
            }
            $title = resourcesStr($block["title"] ?? "");
            return "<section>"
                . ($title !== "" ? '<h2 class="text-[1.2rem] font-bold leading-tight text-surface-bg sm:text-[1.35rem]">' . resourcesEsc($title) . "</h2>" : "")
                . '<dl class="mt-3 divide-y divide-surface-bg/10 border-y border-surface-bg/10">' . $rows . "</dl></section>";

        case "references":
            $li = "";
            foreach (resourcesArr($block["items"] ?? []) as $ref) {
                $label = resourcesStr(is_array($ref) ? ($ref["label"] ?? "") : "");
                $url = resourcesStr(is_array($ref) ? ($ref["url"] ?? "") : "");
                $note = resourcesStr(is_array($ref) ? ($ref["note"] ?? "") : "");
                if ($label === "") {
                    continue;
                }
                $safe = preg_match('#^https?://#i', $url) ? resourcesSafeLink($url) : null;
                $head = $safe === null
                    ? resourcesEsc($label)
                    : resourcesAnchor($safe, resourcesEsc($label), "text-surface-bg underline underline-offset-2 hover:text-green-600");
                $li .= '<li class="ml-4 list-disc">' . $head . ($note !== "" ? ": " . resourcesEsc($note) : "") . "</li>";
            }
            if ($li === "") {
                return "";
            }
            $title = resourcesStr($block["title"] ?? "");
            return '<section class="mt-2">'
                . ($title !== "" ? '<h2 class="text-base font-bold text-surface-bg">' . resourcesEsc($title) . "</h2>" : "")
                . '<ul class="mt-3 flex flex-col gap-1.5 text-sm leading-snug text-surface-bg/70">' . $li . "</ul></section>";

        case "author":
            $bio = resourcesStr($block["bio"] ?? "");
            $name = $item["author_name"];
            if ($name === "" && $bio === "") {
                return "";
            }
            $photo = $item["author_photo"] !== ""
                ? '<img alt="" class="h-14 w-14 shrink-0 rounded-full object-cover" decoding="async" loading="lazy" src="' . resourcesEsc($item["author_photo"]) . '">'
                : "";
            $linkedin = $item["author_linkedin"] !== "" && resourcesLabel($labels, "followLinkedIn") !== ""
                ? resourcesAnchor($item["author_linkedin"], resourcesEsc(resourcesLabel($labels, "followLinkedIn")), "mt-2 inline-block text-sm font-semibold text-green-600 underline underline-offset-2 hover:text-green-500")
                : "";
            return '<aside class="mt-2 flex gap-4 rounded-[12px] border border-surface-bg/10 bg-white p-5 sm:p-6">' . $photo
                . '<div class="min-w-0">'
                . ($name !== "" ? '<p class="font-semibold text-surface-bg">' . resourcesEsc($name) . "</p>" : "")
                . ($bio !== "" ? '<p class="mt-1 text-sm leading-relaxed text-surface-bg/70">' . resourcesInline($bio) . "</p>" : "")
                . $linkedin . "</div></aside>";

        case "cta":
            $title = resourcesStr($block["title"] ?? "");
            $button = resourcesStr($block["buttonLabel"] ?? "");
            $url = resourcesSafeLink(resourcesStr($block["buttonUrl"] ?? ""));
            if ($title === "" && $text === "") {
                return "";
            }
            return '<section class="mt-4 rounded-[12px] bg-surface-bg px-6 py-8 sm:px-10 sm:py-10">'
                . ($title !== "" ? '<h2 class="text-[1.5rem] font-bold leading-tight text-white sm:text-[1.75rem]">' . resourcesEsc($title) . "</h2>" : "")
                . ($text !== "" ? '<p class="mt-3 leading-relaxed text-white/70">' . resourcesEsc($text) . "</p>" : "")
                . ($button !== "" && $url !== null
                    ? resourcesAnchor($url, resourcesEsc($button), "mt-6 inline-flex h-11 items-center rounded-[5px] bg-green-500 px-6 text-sm font-semibold text-white transition hover:bg-green-400")
                    : "")
                . "</section>";

        default:
            return "";
    }
}

/** @param array<string, mixed> $item */
function resourcesDocumentTitle(array $item, string $locale): string
{
    $tr = $item["translations"][$locale];
    $title = $tr["seo_title"] !== "" ? $tr["seo_title"] : $tr["title"];
    // The layout's template ("%s | Yūtopias Systems"), unless the title has it.
    return str_contains($title, RESOURCES_SITE_NAME) ? $title : $title . " | " . RESOURCES_SITE_NAME;
}

/**
 * The whole article: header, cover, blocks and, for an eBook, the box where
 * the client mounts the lead form (C5).
 *
 * @param array<string, mixed> $item
 * @param array<string, mixed> $labels
 */
function resourcesRenderArticle(array $item, string $locale, array $labels): string
{
    $tr = $item["translations"][$locale];
    $isEbook = $item["type"] === "ebook";
    $categories = is_array($labels["categories"] ?? null) ? $labels["categories"] : [];
    $categoryNames = array_values(array_filter(array_map(
        static fn($c) => is_string($categories[$c] ?? null) ? $categories[$c] : "",
        $item["categories"]
    ), static fn($s) => $s !== ""));

    // Header
    $resourcesUrl = "/$locale/resources/";
    $crumbs = '<li><a class="transition hover:text-white" href="' . resourcesEsc($resourcesUrl) . '">' . resourcesEsc(resourcesLabel($labels, "resources")) . "</a></li>";
    if ($categoryNames !== []) {
        $crumbs .= '<li aria-hidden="true">›</li><li>' . resourcesEsc($categoryNames[0]) . "</li>";
    }
    $header = '<nav aria-label="' . resourcesEsc(resourcesLabel($labels, "breadcrumb")) . '"><ol class="flex flex-wrap items-center gap-1.5 text-sm text-white/60">' . $crumbs . "</ol></nav>";

    $eyebrowParts = $isEbook ? [] : $categoryNames;
    if ($tr["kicker"] !== "") {
        $eyebrowParts[] = $tr["kicker"];
    }
    if ($isEbook) {
        $header .= '<span class="mt-5 inline-block rounded-[5px] bg-green-100 px-2.5 py-1 text-[0.8125rem] font-semibold leading-none text-green-600">' . resourcesEsc(resourcesLabel($labels, "ebookBadge")) . "</span>";
    }
    if ($eyebrowParts !== []) {
        $header .= '<p class="mt-5 text-[0.75rem] font-semibold uppercase tracking-[0.12em] text-green-300">' . resourcesEsc(implode(" · ", $eyebrowParts)) . "</p>";
    }
    $header .= '<h1 class="mt-3 text-[1.75rem] font-bold leading-[1.2] text-white sm:text-[2.25rem] md:text-[2.75rem]">' . resourcesEsc($tr["title"]) . "</h1>";
    $header .= '<p class="mt-4 text-base leading-relaxed text-white/70 sm:text-lg">' . resourcesEsc($tr["excerpt"]) . "</p>";

    if (!$isEbook && ($item["author_name"] !== "" || $item["published_at"] !== "")) {
        $by = trim($item["author_name"] . ($item["author_role"] !== "" ? " · " . $item["author_role"] : ""));
        $meta = [];
        $meta[] = "<span>" . resourcesEsc(resourcesLabel($labels, "publishedOn")) . ' <time datetime="' . resourcesEsc($item["published_at"]) . '">' . resourcesEsc(resourcesFormatDate($item["published_at"], $labels)) . "</time></span>";
        if ($item["reading_time_min"] > 0) {
            $meta[] = "<span>" . $item["reading_time_min"] . " " . resourcesEsc(resourcesLabel($labels, "minRead")) . "</span>";
        }
        $avatar = $item["author_photo"] !== ""
            ? '<img alt="" class="h-11 w-11 shrink-0 rounded-full object-cover" decoding="async" src="' . resourcesEsc($item["author_photo"]) . '">'
            : "";
        $header .= '<div class="mt-6 flex items-center gap-3 text-sm text-white/60">' . $avatar . '<div class="flex flex-col gap-0.5">'
            . ($by !== "" ? '<span class="font-semibold text-white/85">' . resourcesEsc(resourcesLabel($labels, "authorBy")) . " " . resourcesEsc($by) . "</span>" : "")
            . '<span class="flex flex-wrap gap-x-2">' . implode('<span aria-hidden="true">·</span>', $meta) . "</span>"
            . "</div></div>";
    }

    // Body
    $body = "";
    if ($item["cover_src"] !== "") {
        $frame = $isEbook ? "aspect-[3/4] max-w-[320px]" : "h-[14rem] sm:h-[18rem] md:h-[24rem]";
        $body .= '<figure class="flex flex-col gap-2"><div class="relative w-full overflow-hidden rounded-[10px] ' . $frame . '">'
            . '<img alt="' . resourcesEsc($tr["cover_alt"]) . '" class="absolute inset-0 h-full w-full object-cover" fetchpriority="high" src="' . resourcesEsc($item["cover_src"]) . '">'
            . "</div>"
            . ($tr["cover_caption"] !== "" ? '<figcaption class="text-xs leading-snug text-surface-bg/55">' . resourcesEsc($tr["cover_caption"]) . "</figcaption>" : "")
            . "</figure>";
    }
    foreach ($tr["blocks"] as $block) {
        if (is_array($block)) {
            $body .= resourcesBlock($block, $item, $labels);
        }
    }
    if ($isEbook) {
        $body .= '<div class="mt-4 rounded-[10px] border border-green-200 bg-green-50 px-6 py-8 sm:px-10" id="ebook-cta">'
            . '<p class="text-[0.6875rem] font-semibold uppercase tracking-[0.12em] text-green-600">' . resourcesEsc(resourcesLabel($labels, "ebookEyebrow")) . "</p>"
            . '<p class="mt-2 text-lg font-bold text-surface-bg">' . resourcesEsc(resourcesLabel($labels, "ebookCta")) . "</p>"
            . '<div class="mt-6" data-ebook-form=""></div></div>';
    }

    $container = "mx-auto min-w-0 w-full max-w-6xl px-4 sm:px-6 lg:px-8";
    return '<article data-resource="" data-slug="' . resourcesEsc($item["slug"]) . '" data-type="' . $item["type"] . '"'
        . ' data-title="' . resourcesEsc(resourcesDocumentTitle($item, $locale)) . '"'
        . ' data-pdf="' . resourcesEsc($isEbook ? $item["pdf_src"] : "") . '">'
        . '<header class="bg-surface-bg pb-10 pt-12 md:pb-14 md:pt-20"><div class="' . $container . '"><div class="mx-auto max-w-3xl">' . $header . "</div></div></header>"
        . '<div class="bg-white py-12 md:py-16"><div class="' . $container . '"><div class="mx-auto flex max-w-3xl flex-col gap-6">' . $body . "</div></div></div>"
        . "</article>";
}

function resourcesAbsolute(string $path): string
{
    return preg_match('#^https?://#i', $path) ? $path : RESOURCES_CANONICAL_BASE . $path;
}

function resourcesPageUrl(string $locale, string $slug): string
{
    return RESOURCES_CANONICAL_BASE . "/$locale/resources/$slug/";
}

/**
 * Everything the <head> needs: title, description, canonical, hreflang,
 * Open Graph, Twitter and JSON-LD (Article, and FAQPage when there are FAQs).
 *
 * @param array<string, mixed> $item
 */
function resourcesHeadTags(array $item, string $locale, bool $preview): string
{
    $tr = $item["translations"][$locale];
    $title = $tr["seo_title"] !== "" ? $tr["seo_title"] : $tr["title"];
    $description = $tr["seo_description"] !== "" ? $tr["seo_description"] : $tr["excerpt"];
    $url = resourcesPageUrl($locale, $item["slug"]);
    $locales = resourcesCompleteLocales($item);

    $tags = ['<meta name="description" content="' . resourcesEsc($description) . '">'];
    if ($preview) {
        $tags[] = '<meta name="robots" content="noindex, nofollow">';
    }
    $tags[] = '<link rel="canonical" href="' . resourcesEsc($url) . '">';
    foreach ($locales as $alt) {
        $tags[] = '<link rel="alternate" hreflang="' . $alt . '" href="' . resourcesEsc(resourcesPageUrl($alt, $item["slug"])) . '">';
    }
    if ($locales !== []) {
        $default = in_array("es", $locales, true) ? "es" : $locales[0];
        $tags[] = '<link rel="alternate" hreflang="x-default" href="' . resourcesEsc(resourcesPageUrl($default, $item["slug"])) . '">';
    }

    $og = [
        "og:title"       => $title,
        "og:description" => $description,
        "og:url"         => $url,
        "og:site_name"   => RESOURCES_SITE_NAME,
        "og:locale"      => RESOURCES_OG_LOCALES[$locale],
        "og:type"        => "article",
        "article:published_time" => $item["published_at"],
    ];
    if ($item["cover_src"] !== "") {
        $og["og:image"] = resourcesAbsolute($item["cover_src"]);
        $og["og:image:alt"] = $tr["cover_alt"];
    }
    foreach ($og as $property => $content) {
        if ($content !== "") {
            $tags[] = '<meta property="' . $property . '" content="' . resourcesEsc($content) . '">';
        }
    }
    $twitter = [
        "twitter:card"        => "summary_large_image",
        "twitter:site"        => "@yutopias",
        "twitter:title"       => $title,
        "twitter:description" => $description,
    ];
    if ($item["cover_src"] !== "") {
        $twitter["twitter:image"] = resourcesAbsolute($item["cover_src"]);
    }
    foreach ($twitter as $name => $content) {
        $tags[] = '<meta name="' . $name . '" content="' . resourcesEsc($content) . '">';
    }

    $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
    if ($item["type"] === "article") {
        $article = [
            "@context"         => "https://schema.org",
            "@type"            => "Article",
            "headline"         => $tr["title"],
            "description"      => $tr["excerpt"],
            "datePublished"    => $item["published_at"],
            "dateModified"     => substr($item["updated_at"], 0, 10) ?: $item["published_at"],
            "inLanguage"       => $locale,
            "mainEntityOfPage" => ["@type" => "WebPage", "@id" => $url],
            "publisher"        => [
                "@type" => "Organization",
                "name"  => RESOURCES_SITE_NAME,
                "url"   => RESOURCES_CANONICAL_BASE,
                "logo"  => ["@type" => "ImageObject", "url" => RESOURCES_CANONICAL_BASE . "/icon.png"],
            ],
        ];
        if ($item["cover_src"] !== "") {
            $article["image"] = resourcesAbsolute($item["cover_src"]);
        }
        if ($item["author_name"] !== "") {
            $article["author"] = array_filter([
                "@type"    => "Person",
                "name"     => $item["author_name"],
                "jobTitle" => $item["author_role"],
                "sameAs"   => $item["author_linkedin"],
            ], static fn($v) => $v !== "");
        }
        $tags[] = '<script type="application/ld+json">' . json_encode($article, $jsonFlags) . "</script>";
    }

    $faq = [];
    foreach ($tr["blocks"] as $block) {
        if (!is_array($block) || ($block["type"] ?? "") !== "faq") {
            continue;
        }
        foreach (resourcesArr($block["items"] ?? []) as $qa) {
            $q = resourcesStr(is_array($qa) ? ($qa["q"] ?? "") : "");
            $a = resourcesStr(is_array($qa) ? ($qa["a"] ?? "") : "");
            if ($q !== "" && $a !== "") {
                $faq[] = ["@type" => "Question", "name" => $q, "acceptedAnswer" => ["@type" => "Answer", "text" => $a]];
            }
        }
    }
    if ($faq !== []) {
        $tags[] = '<script type="application/ld+json">' . json_encode(
            ["@context" => "https://schema.org", "@type" => "FAQPage", "mainEntity" => $faq],
            $jsonFlags
        ) . "</script>";
    }

    return implode("", $tags);
}

/**
 * The shell with this item's head and body in it.
 *
 * @param array<string, mixed> $item
 */
function resourcesFillShell(string $shell, array $item, string $locale, array $labels, bool $preview): string
{
    $headEnd = stripos($shell, "</head>");
    if ($headEnd === false || substr_count($shell, RESOURCES_SLOT) !== 1) {
        throw new RuntimeException("The page shell does not match the expected markup");
    }
    $head = substr($shell, 0, $headEnd);
    $rest = substr($shell, $headEnd);

    // Whatever SEO tags the shell carries are the shell's, not this article's.
    $head = (string)preg_replace(
        [
            '#<meta\s+name="(?:description|robots)"[^>]*>#i',
            '#<link\s+rel="(?:canonical|alternate)"[^>]*>#i',
            '#<meta\s+(?:property|name)="(?:og|article|twitter):[^"]*"[^>]*>#i',
        ],
        "",
        $head
    );
    $title = "<title>" . resourcesEsc(resourcesDocumentTitle($item, $locale)) . "</title>";
    $tags = resourcesHeadTags($item, $locale, $preview);
    $head = preg_match('#<title>.*?</title>#s', $head)
        ? (string)preg_replace('#<title>.*?</title>#s', str_replace(['\\', '$'], ['\\\\', '\\$'], $title . $tags), $head, 1)
        : (string)preg_replace('#<head([^>]*)>#i', '<head$1>' . str_replace(['\\', '$'], ['\\\\', '\\$'], $title . $tags), $head, 1);

    // The language switchers were built for the shell's own path; here they
    // lead to this article. The slug matched RESOURCES_SLUG_PATTERN already.
    $rest = (string)preg_replace(
        '#href="/(es|en|ca)/resources/__shell__/"#',
        'href="/$1/resources/' . $item["slug"] . '/"',
        $rest
    );

    $html = resourcesRenderArticle($item, $locale, $labels);
    return $head . str_replace(RESOURCES_SLOT, '<div id="resource-slot">' . $html . "</div>", $rest);
}

/**
 * What the listing cards need (C2).
 *
 * @param array<string, mixed> $item
 * @return array<string, mixed>
 */
function resourcesSummary(array $item, string $locale): array
{
    $tr = $item["translations"][$locale];
    return [
        "slug"           => $item["slug"],
        "type"           => $item["type"],
        "title"          => $tr["title"],
        "excerpt"        => $tr["excerpt"],
        "kicker"         => $tr["kicker"],
        "categories"     => $item["categories"],
        "cover"          => $item["cover_src"] !== "" ? ["src" => $item["cover_src"], "alt" => $tr["cover_alt"]] : null,
        "author"         => ["name" => $item["author_name"], "role" => $item["author_role"]],
        "publishedAt"    => $item["published_at"],
        "readingTimeMin" => $item["reading_time_min"],
        "featured"       => $item["featured"],
        "url"            => "/$locale/resources/{$item["slug"]}/",
    ];
}

/** Streams a finished upload; false when it does not exist. */
function resourcesStreamMedia(PDO $pdo, string $hash, string $ext): bool
{
    if (!preg_match('/^[a-f0-9]{64}$/', $hash)) {
        return false;
    }
    $stmt = $pdo->prepare("SELECT id, mime, ext, size_bytes, original_name FROM content_media WHERE hash = ? AND complete = 1 LIMIT 1");
    $stmt->execute([$hash]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row === false || $row["ext"] !== $ext) {
        return false;
    }

    $etag = '"' . $hash . '"';
    header("Cache-Control: public, max-age=31536000, immutable");
    header("ETag: $etag");
    header("X-Content-Type-Options: nosniff");
    if (trim((string)($_SERVER["HTTP_IF_NONE_MATCH"] ?? "")) === $etag) {
        http_response_code(304);
        return true;
    }
    header("Content-Type: " . $row["mime"]);
    header("Content-Length: " . (int)$row["size_bytes"]);
    if ($row["ext"] === "pdf") {
        $name = preg_replace('/[^A-Za-z0-9._-]+/', "-", (string)$row["original_name"]) ?: "documento.pdf";
        header('Content-Disposition: inline; filename="' . $name . '"');
    }

    $chunk = $pdo->prepare("SELECT data FROM content_media_chunks WHERE media_id = ? AND seq = ?");
    $chunks = (int)ceil((int)$row["size_bytes"] / RESOURCES_CHUNK_BYTES);
    for ($seq = 0; $seq < $chunks; $seq++) {
        $chunk->execute([$row["id"], $seq]);
        $data = $chunk->fetchColumn();
        $chunk->closeCursor();
        echo is_resource($data) ? stream_get_contents($data) : (string)$data;
        flush();
    }
    return true;
}
