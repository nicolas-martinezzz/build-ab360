<?php
declare(strict_types=1);

require_once __DIR__ . "/../../public/admin/content-lib.php";
require_once __DIR__ . "/../../public/api/_resources.php";

/** @return array<string, mixed> the labels a Spanish shell carries */
function spanishLabels(): array
{
    $months = ["enero", "febrero", "marzo", "abril", "mayo", "junio", "julio", "agosto", "septiembre", "octubre", "noviembre", "diciembre"];
    return [
        "resources"      => "Recursos",
        "breadcrumb"     => "Ruta de navegación",
        "categories"     => ["datos" => "Datos", "sostenibilidad" => "Sostenibilidad", "tecnologia" => "Tecnología", "estrategia" => "Estrategia"],
        "authorBy"       => "Por",
        "publishedOn"    => "Publicado el",
        "minRead"        => "min de lectura",
        "followLinkedIn" => "Seguir en LinkedIn",
        "ebookBadge"     => "eBook",
        "ebookEyebrow"   => "EBOOK GRATUITO",
        "ebookCta"       => "Descargar ebook gratis",
        "datePatterns"   => array_map(static fn($m) => "15 de $m de 2000", $months),
    ];
}

function fakeShell(): string
{
    $labels = json_encode(spanishLabels(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
    return '<!DOCTYPE html><html lang="es"><head><meta charSet="utf-8"/><title>Recursos | Yūtopias Systems</title>'
        . '<meta name="description" content="shell"/><link rel="canonical" href="https://yutopias.com/es"/>'
        . '<link rel="alternate" hrefLang="en" href="https://yutopias.com/en"/><meta property="og:type" content="website"/>'
        . '<meta name="twitter:card" content="summary"/></head><body><header>chrome</header>'
        . '<main><div id="resource-slot"></div></main>'
        . '<script type="application/json" id="resource-labels">' . $labels . "</script></body></html>";
}

function itemBySlug(PDO $pdo, string $slug, string $token = ""): ?array
{
    return resourcesFind($pdo, $slug, $token);
}

function newArticleToken(PDO $pdo): string
{
    $id = (int)$pdo->query("SELECT id FROM content_items WHERE slug = 'nadie-transforma-el-sector-solo'")->fetchColumn();
    return contentCreatePreview($pdo, $id);
}

test("inline: text is escaped, **bold** and safe links become markup", function () {
    $html = resourcesInline("Uno <script>alert('x')</script> **dos** [tres](https://example.com/a?b=1&c=2) [cuatro](/es/contact/)");
    expectNotContains("<script>", $html);
    expectContains("&lt;script&gt;", $html);
    expectContains('<strong class="font-semibold text-surface-bg">dos</strong>', $html);
    expectContains('href="https://example.com/a?b=1&amp;c=2" target="_blank" rel="noopener noreferrer">tres</a>', $html);
    expectContains('href="/es/contact/">cuatro</a>', $html);
});

test("inline: a javascript: or protocol-relative link prints its label only", function () {
    $html = resourcesInline("[uno](javascript:alert(1)) [dos](//evil.example)");
    expectNotContains("<a", $html);
    expectContains("uno", $html);
    expectContains("dos", $html);
});

test("inline: quotes cannot break out of an attribute", function () {
    $html = resourcesInline('[x](https://example.com/"onmouseover="alert(1))');
    expectNotContains('"onmouseover', $html);
});

test("find: a draft needs a valid preview token for that very item", function () {
    $pdo = seededDb();
    expectSame(null, itemBySlug($pdo, "nadie-transforma-el-sector-solo"));
    expectSame(null, itemBySlug($pdo, "nadie-transforma-el-sector-solo", str_repeat("f", 64)));

    $otherId = (int)$pdo->query("SELECT id FROM content_items WHERE slug = 'la-era-del-dato'")->fetchColumn();
    $otherToken = contentCreatePreview($pdo, $otherId);
    expectSame(null, itemBySlug($pdo, "nadie-transforma-el-sector-solo", $otherToken));

    $token = newArticleToken($pdo);
    expectSame("nadie-transforma-el-sector-solo", itemBySlug($pdo, "nadie-transforma-el-sector-solo", $token)["slug"]);

    $pdo->prepare("UPDATE content_previews SET expires_at = ? WHERE token = ?")->execute(["2000-01-01 00:00:00", $token]);
    expectSame(null, itemBySlug($pdo, "nadie-transforma-el-sector-solo", $token));
});

test("find: published items need no token; unknown slugs give null", function () {
    $pdo = seededDb();
    expectSame("adios-a-los-silos", itemBySlug($pdo, "adios-a-los-silos")["slug"]);
    expectSame(null, itemBySlug($pdo, "no-existe"));
    expectSame(null, itemBySlug($pdo, "../etc/passwd"));
});

test("find: before the panel creates the tables the content is unavailable, not missing", function () {
    // A 404 would tell search engines the pages are gone; the endpoints turn
    // this into a 503 until the panel's first run creates and seeds the tables.
    expectThrows(PDOException::class, fn() => resourcesFind(memoryDb(), "adios-a-los-silos"));
    expectThrows(PDOException::class, fn() => resourcesPublished(memoryDb()));
});

test("list: only published items complete in the locale, in the panel's order", function () {
    $pdo = seededDb();
    $published = resourcesPublished($pdo);
    expectSame(5, count($published));
    $slugs = array_column($published, "slug");
    expectTrue(!in_array("nadie-transforma-el-sector-solo", $slugs, true), "draft excluded");
    $summary = resourcesSummary($published[0], "es");
    expectSame(["slug", "type", "title", "excerpt", "kicker", "categories", "cover", "author", "publishedAt", "readingTimeMin", "featured", "url"], array_keys($summary));
    expectContains("/es/resources/", $summary["url"]);
});

test("locales: the new article is complete in Spanish only", function () {
    $pdo = seededDb();
    $item = itemBySlug($pdo, "nadie-transforma-el-sector-solo", newArticleToken($pdo));
    expectSame(["es"], resourcesCompleteLocales($item));
});

test("date: formatted like the site, from the shell's patterns", function () {
    expectSame("22 de septiembre de 2025", resourcesFormatDate("2025-09-22", spanishLabels()));
    expectSame("1 de enero de 2026", resourcesFormatDate("2026-01-01", spanishLabels()));
    expectSame("2026-13-40", resourcesFormatDate("2026-13-40", spanishLabels()));
});

test("render: the new article shows every element of the mockup", function () {
    $pdo = seededDb();
    $item = itemBySlug($pdo, "nadie-transforma-el-sector-solo", newArticleToken($pdo));
    $html = resourcesRenderArticle($item, "es", spanishLabels());

    expectContains('data-slug="nadie-transforma-el-sector-solo"', $html);
    expectContains(">Nadie transforma el sector solo</h1>", $html);
    expectContains(">Estrategia · Cómo llegamos hasta aquí</p>", $html, "eyebrow");
    expectContains('href="/es/resources/">Recursos</a>', $html, "breadcrumb");
    expectContains("Por Juanjo Moreno · CEO", $html);
    expectContains('<time datetime="2026-11-30">30 de noviembre de 2026</time>', $html);
    expectContains("4 min de lectura", $html);
    expectContains('src="/images/articles/baro-de-viver.jpg"', $html);
    expectContains("Imagen: Territori 24 · Foto: Adrià Goula.", $html, "cover caption");
    expectContains(">LEED</span>", $html, "certification badge");
    expectContains(">-48 %</p>", $html, "stats");
    expectContains('<span class="text-green-300">mejor se ajustan coste, plazo, energía y carbono.</span>', $html, "statement accent");
    expectContains(">Lo que puedes hacer esta semana</h2>", $html);
    expectContains("<dt class=\"font-semibold text-surface-bg\">¿Construir sostenible cuesta más?</dt>", $html, "faq");
    expectContains('href="https://territori24.com/es/portfolio-items/baro-de-viver/" target="_blank" rel="noopener noreferrer">Territori 24</a>: coste, consumo y emisiones.', $html, "reference");
    expectContains('href="https://www.linkedin.com/in/juanjo-moreno/" target="_blank" rel="noopener noreferrer">Seguir en LinkedIn</a>', $html);
    expectContains('href="/es/contact/">Solicita un diagnóstico</a>', $html, "cta");
    expectNotContains("data-ebook-form", $html);
});

test("render: an eBook gets the box where the lead form is mounted, with its PDF", function () {
    $pdo = seededDb();
    $html = resourcesRenderArticle(itemBySlug($pdo, "ab360-ebook"), "es", spanishLabels());
    expectContains('data-type="ebook"', $html);
    expectContains('data-pdf="/pdfs/ab360-ebook.pdf"', $html);
    expectContains('<div class="mt-6" data-ebook-form=""></div>', $html);
    expectContains("aspect-[3/4]", $html);
});

test("render: hostile stored blocks are escaped or dropped", function () {
    $pdo = seededDb();
    $item = itemBySlug($pdo, "adios-a-los-silos");
    $item["translations"]["es"]["blocks"] = [
        ["type" => "paragraph", "text" => '<img src=x onerror="alert(1)">'],
        ["type" => "image", "src" => "javascript:alert(1)", "alt" => "", "caption" => ""],
        ["type" => "cta", "title" => "T", "text" => "", "buttonLabel" => "Go", "buttonUrl" => "javascript:alert(1)"],
        ["type" => "unknown", "text" => "<b>x</b>"],
        "not an array",
    ];
    $item["translations"]["es"]["title"] = '"><script>alert(1)</script>';
    $html = resourcesRenderArticle($item, "es", spanishLabels());
    expectNotContains("<script>", $html);
    expectNotContains("<img src=x", $html);
    expectNotContains("javascript:", $html);
    expectNotContains("<b>x</b>", $html);
    expectContains("&lt;img src=x onerror=&quot;alert(1)&quot;&gt;", $html);
});

test("shell: the article's head replaces the shell's and the slot is filled", function () {
    $pdo = seededDb();
    $item = itemBySlug($pdo, "nadie-transforma-el-sector-solo", newArticleToken($pdo));
    $page = resourcesFillShell(fakeShell(), $item, "es", spanishLabels(), false);

    expectContains("<title>Nadie transforma el sector solo | Yūtopias Systems</title>", $page);
    expectNotContains('content="shell"', $page);
    expectNotContains('href="https://yutopias.com/es"/>', $page);
    expectNotContains('content="website"', $page);
    expectNotContains('content="summary"', $page);
    expectContains('<link rel="canonical" href="https://yutopias.com/es/resources/nadie-transforma-el-sector-solo/">', $page);
    expectContains('<link rel="alternate" hreflang="es"', $page);
    expectNotContains('hreflang="en"', $page, "no English version exists");
    expectContains('<meta property="og:image" content="https://yutopias.com/images/articles/baro-de-viver.jpg">', $page);
    expectContains('"@type":"Article"', $page);
    expectContains('"@type":"FAQPage"', $page);
    expectNotContains("noindex", $page);
    expectContains('<div id="resource-slot"><article data-resource=""', $page);
    expectContains("<header>chrome</header>", $page);
    expectSame(1, substr_count($page, "<title>"));
});

test("shell: links the build pointed at the shell point at this article", function () {
    // The language switchers are built for the shell's own path; on the page
    // they must lead to the same article in the other language.
    $pdo = seededDb();
    $item = itemBySlug($pdo, "adios-a-los-silos");
    $shell = str_replace(
        "<header>chrome</header>",
        '<header><a href="/en/resources/__shell__/" hrefLang="en">EN</a><a aria-current="page" href="/es/resources/__shell__/">ES</a><a href="/es/resources/">Recursos</a></header>',
        fakeShell()
    );
    $page = resourcesFillShell($shell, $item, "es", spanishLabels(), false);
    expectContains('<a href="/en/resources/adios-a-los-silos/" hrefLang="en">EN</a>', $page);
    expectContains('<a aria-current="page" href="/es/resources/adios-a-los-silos/">ES</a>', $page);
    expectContains('<a href="/es/resources/">Recursos</a>', $page);
    expectNotContains("__shell__", $page);
});

test("shell: a preview is marked noindex", function () {
    $pdo = seededDb();
    $item = itemBySlug($pdo, "nadie-transforma-el-sector-solo", newArticleToken($pdo));
    expectContains('<meta name="robots" content="noindex, nofollow">', resourcesFillShell(fakeShell(), $item, "es", spanishLabels(), true));
});

test("shell: a shell without the slot is refused instead of served broken", function () {
    $pdo = seededDb();
    $item = itemBySlug($pdo, "adios-a-los-silos");
    expectThrows(RuntimeException::class, fn() => resourcesFillShell("<html><head></head><body></body></html>", $item, "es", spanishLabels(), false));
});

test("shell: labels are read back from the script the build writes", function () {
    expectSame(spanishLabels(), resourcesLabelsFrom(fakeShell()));
    expectThrows(RuntimeException::class, fn() => resourcesLabelsFrom("<html></html>"));
});

test("shell: the labels script is found whatever the order of its attributes", function () {
    // React writes attributes in prop order; a reordered JSX prop must not
    // silently break every article page.
    $json = '{"resources":"Recursos","text":"a < b"}';
    expectSame(["resources" => "Recursos", "text" => "a < b"], resourcesLabelsFrom('<script id="resource-labels" type="application/json">' . $json . "</script>"));
    expectSame(["resources" => "Recursos", "text" => "a < b"], resourcesLabelsFrom('<script type="application/json" id="resource-labels">' . $json . "</script>"));
});

test("json-ld: a title with </script> cannot close the script tag", function () {
    $pdo = seededDb();
    $item = itemBySlug($pdo, "adios-a-los-silos");
    $item["translations"]["es"]["title"] = "</script><script>alert(1)</script>";
    $tags = resourcesHeadTags($item, "es", false);
    expectSame(substr_count($tags, '<script type="application/ld+json">'), substr_count($tags, "</script>"), "only the JSON-LD scripts close");
    expectNotContains("<script>alert", $tags);
});

test("media: an uploaded file streams back byte for byte, only with its own extension", function () {
    $pdo = seededDb();
    $png = base64_decode(PNG_1X1);
    $media = uploadBytes($pdo, $png, "image");
    ob_start();
    $found = resourcesStreamMedia($pdo, $media["hash"], "png");
    $out = ob_get_clean();
    expectSame(true, $found);
    expectSame($png, $out);
    expectSame(false, resourcesStreamMedia($pdo, $media["hash"], "pdf"));
    expectSame(false, resourcesStreamMedia($pdo, "../../etc", "png"));
});
