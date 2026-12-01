<?php
declare(strict_types=1);

require_once __DIR__ . "/../../public/admin/content-lib.php";

const PNG_1X1 = "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==";

function seededDb(): PDO
{
    $pdo = memoryDb();
    contentEnsureSchema($pdo);
    return $pdo;
}

/** @return array<string, mixed> a payload that can be published */
function publishable(array $overrides = []): array
{
    return array_replace([
        "slug"         => "prueba-de-contenido",
        "type"         => "article",
        "status"       => "published",
        "published_at" => "2026-11-30",
        "cover_src"    => "/media/" . str_repeat("a", 64) . ".jpg",
        "categories"   => ["estrategia", "inventada"],
        "translations" => [
            "es" => [
                "title"   => "Título",
                "excerpt" => "Entradilla",
                "blocks"  => [["type" => "paragraph", "text" => "Hola"]],
            ],
        ],
    ], $overrides);
}

/** @return array<string, mixed> */
function uploadBytes(PDO $pdo, string $bytes, string $kind, string $name = "archivo"): array
{
    $begin = contentMediaBegin($pdo, [
        "name" => $name, "size" => strlen($bytes), "kind" => $kind, "sha256" => hash("sha256", $bytes),
    ]);
    if ($begin["done"]) {
        return $begin["media"];
    }
    foreach (str_split($bytes, CONTENT_CHUNK_BYTES) as $seq => $chunk) {
        contentMediaChunk($pdo, $begin["id"], $seq, $chunk);
    }
    return contentMediaFinish($pdo, $begin["id"]);
}

test("schema: the first run seeds the five live items published and the new article as a draft", function () {
    $pdo = memoryDb();
    $result = contentEnsureSchema($pdo);
    expectSame(6, $result["seeded"]);

    $rows = $pdo->query("SELECT slug, type, status FROM content_items ORDER BY slug")->fetchAll();
    $bySlug = array_column($rows, null, "slug");
    expectSame("published", $bySlug["ab360-ebook"]["status"]);
    expectSame("ebook", $bySlug["ab360-ebook"]["type"]);
    foreach (["adios-a-los-silos", "gemelo-digital-semantico", "la-era-del-dato", "roi-de-la-sostenibilidad"] as $slug) {
        expectSame("published", $bySlug[$slug]["status"], $slug);
    }
    expectSame("draft", $bySlug["nadie-transforma-el-sector-solo"]["status"]);
});

test("schema: running again neither recreates nor reseeds", function () {
    $pdo = seededDb();
    $again = contentEnsureSchema($pdo);
    expectSame(["created" => false, "seeded" => 0], $again);
    expectSame(6, (int)$pdo->query("SELECT COUNT(*) FROM content_items")->fetchColumn());
});

test("schema: an item the team deleted is not brought back by the seed", function () {
    $pdo = seededDb();
    $id = (int)$pdo->query("SELECT id FROM content_items WHERE slug = 'la-era-del-dato'")->fetchColumn();
    contentDelete($pdo, $id);
    contentEnsureSchema($pdo);
    expectSame(false, $pdo->query("SELECT 1 FROM content_items WHERE slug = 'la-era-del-dato'")->fetchColumn());
    expectSame(0, (int)$pdo->query("SELECT COUNT(*) FROM content_translations WHERE item_id = $id")->fetchColumn());
});

test("seed: the migrated article keeps its translations and blocks", function () {
    $pdo = seededDb();
    $id = (int)$pdo->query("SELECT id FROM content_items WHERE slug = 'adios-a-los-silos'")->fetchColumn();
    $item = contentGet($pdo, $id);
    expectSame("/images/articles/adios-a-los-silos.jpg", $item["cover_src"]);
    expectTrue(count($item["translations"]["es"]["blocks"]) > 3, "es blocks");
    expectTrue($item["translations"]["en"]["title"] !== "", "en title");
    expectTrue($item["translations"]["ca"]["title"] !== "", "ca title");
});

test("seed: the new article carries every element of the mockup", function () {
    $pdo = seededDb();
    $id = (int)$pdo->query("SELECT id FROM content_items WHERE slug = 'nadie-transforma-el-sector-solo'")->fetchColumn();
    $item = contentGet($pdo, $id);
    $types = array_column($item["translations"]["es"]["blocks"], "type");
    foreach (["lead", "paragraph", "heading", "card", "stats", "statement", "steps", "faq", "references", "author", "cta"] as $type) {
        expectTrue(in_array($type, $types, true), "missing block $type");
    }
    expectSame("Cómo llegamos hasta aquí", $item["translations"]["es"]["kicker"]);
    expectSame("https://www.linkedin.com/in/juanjo-moreno/", $item["author_linkedin"]);
    expectSame([], contentPublishProblems(contentSanitizeItem($item)), "the draft can be published as it is");
});

test("blocks: unknown types and fields are dropped, known ones normalized", function () {
    $clean = contentSanitizeBlocks([
        ["type" => "script", "text" => "alert(1)"],
        ["type" => "paragraph", "text" => "  Hola\r\nmundo  ", "onclick" => "x"],
        ["type" => "heading", "level" => 7, "text" => "Línea\nuno"],
        ["type" => "list", "style" => "weird", "items" => ["a", ["nested"], "c"]],
        "not a block",
    ]);
    expectSame([
        ["type" => "paragraph", "text" => "Hola\nmundo"],
        ["type" => "heading", "level" => 2, "text" => "Línea uno"],
        ["type" => "list", "style" => "bullet", "items" => ["a", "", "c"]],
    ], $clean);
});

test("blocks: links that are not http(s), mailto or site-relative are emptied", function () {
    $clean = contentSanitizeBlocks([
        ["type" => "cta", "title" => "t", "text" => "", "buttonLabel" => "Ir", "buttonUrl" => "javascript:alert(1)"],
        ["type" => "cta", "title" => "t", "text" => "", "buttonLabel" => "Ir", "buttonUrl" => "//evil.example/x"],
        ["type" => "cta", "title" => "t", "text" => "", "buttonLabel" => "Ir", "buttonUrl" => "/es/contact/"],
        ["type" => "references", "title" => "R", "items" => [
            ["label" => "A", "url" => "https://example.com/a", "note" => ""],
            ["label" => "B", "url" => "ftp://example.com/b", "note" => ""],
        ]],
        ["type" => "image", "src" => "https://evil.example/x.jpg", "alt" => "", "caption" => ""],
        ["type" => "image", "src" => "/media/../admin/x.jpg", "alt" => "", "caption" => ""],
    ]);
    expectSame("", $clean[0]["buttonUrl"]);
    expectSame("", $clean[1]["buttonUrl"]);
    expectSame("/es/contact/", $clean[2]["buttonUrl"]);
    expectSame("https://example.com/a", $clean[3]["items"][0]["url"]);
    expectSame("", $clean[3]["items"][1]["url"]);
    expectSame("", $clean[4]["src"]);
    expectSame("", $clean[5]["src"]);
});

test("text: cutting never leaves half a UTF-8 character", function () {
    $cut = contentText(str_repeat("ñ", 10), 5);
    expectTrue((bool)preg_match('//u', $cut), "valid utf-8");
    expectSame("ññ", $cut);
});

test("save: a draft needs a valid slug and nothing else", function () {
    $pdo = seededDb();
    $error = expectThrows(ContentInputError::class, fn() => contentSave($pdo, ["slug" => "Con Tildes Ñ", "status" => "draft"]));
    expectContains("minúsculas", $error->getMessage());
    $id = contentSave($pdo, ["slug" => "borrador-vacio", "status" => "draft"]);
    expectSame("draft", contentGet($pdo, $id)["status"]);
});

test("save: two items cannot share a slug", function () {
    $pdo = seededDb();
    $error = expectThrows(ContentInputError::class, fn() => contentSave($pdo, ["slug" => "la-era-del-dato", "status" => "draft"]));
    expectContains("la-era-del-dato", $error->getMessage());
});

test("save: publishing asks for a cover, a complete language and, for an eBook, its PDF", function () {
    $pdo = seededDb();
    $error = expectThrows(ContentInputError::class, fn() => contentSave($pdo, [
        "slug" => "sin-nada", "type" => "ebook", "status" => "published",
    ]));
    expectSame([
        "Falta la imagen de portada.",
        "Un eBook necesita su PDF.",
        "Ningún idioma está completo: hace falta al menos el título y la entradilla.",
    ], $error->problems);
});

test("save: what is stored is what get() returns, categories filtered", function () {
    $pdo = seededDb();
    $id = contentSave($pdo, publishable());
    $item = contentGet($pdo, $id);
    expectSame("published", $item["status"]);
    expectSame(["estrategia"], $item["categories"]);
    expectSame("Título", $item["translations"]["es"]["title"]);
    expectSame([["type" => "paragraph", "text" => "Hola"]], $item["translations"]["es"]["blocks"]);
    expectSame("", $item["translations"]["en"]["title"]);
});

test("save: updating replaces the translations instead of duplicating them", function () {
    $pdo = seededDb();
    $id = contentSave($pdo, publishable());
    contentSave($pdo, publishable(["id" => $id, "translations" => ["es" => ["title" => "Otro", "excerpt" => "E", "blocks" => [["type" => "lead", "text" => "L"]]]]]));
    expectSame(3, (int)$pdo->query("SELECT COUNT(*) FROM content_translations WHERE item_id = $id")->fetchColumn());
    expectSame("Otro", contentGet($pdo, $id)["translations"]["es"]["title"]);
});

test("status: publishing an incomplete draft reports why and changes nothing", function () {
    $pdo = seededDb();
    $id = contentSave($pdo, ["slug" => "a-medias", "status" => "draft"]);
    $problems = contentSetStatus($pdo, $id, "published");
    expectTrue(in_array("Falta la imagen de portada.", $problems, true), "cover problem");
    expectSame("draft", contentGet($pdo, $id)["status"]);
    expectSame([], contentSetStatus($pdo, contentSave($pdo, publishable(["status" => "draft"])), "published"));
});

test("list: rows carry their complete locales and their problems", function () {
    $pdo = seededDb();
    $rows = array_column(contentList($pdo), null, "slug");
    expectSame(["es", "en", "ca"], $rows["adios-a-los-silos"]["locales"]);
    expectSame(["es"], $rows["nadie-transforma-el-sector-solo"]["locales"]);
    expectSame([], $rows["nadie-transforma-el-sector-solo"]["problems"]);
});

test("preview: a token is 64 hex characters bound to the item", function () {
    $pdo = seededDb();
    $id = (int)$pdo->query("SELECT id FROM content_items WHERE slug = 'nadie-transforma-el-sector-solo'")->fetchColumn();
    $token = contentCreatePreview($pdo, $id);
    expectTrue((bool)preg_match('/^[a-f0-9]{64}$/', $token), "token shape");
    $row = $pdo->query("SELECT item_id, expires_at FROM content_previews WHERE token = '$token'")->fetch();
    expectSame($id, (int)$row["item_id"]);
    expectTrue($row["expires_at"] > gmdate("Y-m-d H:i:s"), "expires in the future");
});

test("media: an image is accepted from its bytes, measured and deduplicated", function () {
    $pdo = seededDb();
    $png = base64_decode(PNG_1X1);
    $media = uploadBytes($pdo, $png, "image", "C:\\fotos\\portada.png");
    expectSame("image/png", $media["mime"]);
    expectSame([1, 1], [$media["width"], $media["height"]]);
    expectSame("portada.png", $media["name"]);
    expectSame("/media/" . hash("sha256", $png) . ".png", $media["url"]);

    $again = contentMediaBegin($pdo, ["name" => "x.png", "size" => strlen($png), "kind" => "image", "sha256" => hash("sha256", $png)]);
    expectSame(true, $again["done"]);
    expectSame($media["id"], $again["media"]["id"]);
});

test("media: a PDF over one chunk is reassembled in order", function () {
    $pdo = seededDb();
    $pdf = "%PDF-1.4\n" . random_bytes(CONTENT_CHUNK_BYTES + 12345);
    $media = uploadBytes($pdo, $pdf, "pdf", "guia.pdf");
    expectSame("application/pdf", $media["mime"]);
    expectSame(strlen($pdf), $media["size"]);
    expectSame(2, (int)$pdo->query("SELECT COUNT(*) FROM content_media_chunks WHERE media_id = {$media["id"]}")->fetchColumn());
    $joined = contentMediaReadChunk($pdo, $media["id"], 0) . contentMediaReadChunk($pdo, $media["id"], 1);
    expectSame(hash("sha256", $pdf), hash("sha256", $joined));
});

test("media: an SVG claimed as an image is refused and leaves nothing behind", function () {
    $pdo = seededDb();
    $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';
    $error = expectThrows(ContentInputError::class, fn() => uploadBytes($pdo, $svg, "image"));
    expectContains("no es una imagen", $error->getMessage());
    expectSame(0, (int)$pdo->query("SELECT COUNT(*) FROM content_media")->fetchColumn());
    expectSame(0, (int)$pdo->query("SELECT COUNT(*) FROM content_media_chunks")->fetchColumn());
});

test("media: an image sent as the PDF of an eBook is refused", function () {
    $pdo = seededDb();
    expectThrows(ContentInputError::class, fn() => uploadBytes($pdo, base64_decode(PNG_1X1), "pdf"));
});

test("media: bytes that do not match the announced hash are refused", function () {
    $pdo = seededDb();
    $png = base64_decode(PNG_1X1);
    $begin = contentMediaBegin($pdo, ["name" => "x.png", "size" => strlen($png), "kind" => "image", "sha256" => str_repeat("b", 64)]);
    contentMediaChunk($pdo, $begin["id"], 0, $png);
    $error = expectThrows(ContentInputError::class, fn() => contentMediaFinish($pdo, $begin["id"]));
    expectContains("dañado", $error->getMessage());
});

test("media: a short chunk and an oversized file are refused", function () {
    $pdo = seededDb();
    $begin = contentMediaBegin($pdo, ["name" => "x.pdf", "size" => 10, "kind" => "pdf", "sha256" => str_repeat("c", 64)]);
    expectThrows(ContentInputError::class, fn() => contentMediaChunk($pdo, $begin["id"], 0, "short"));
    expectThrows(ContentInputError::class, fn() => contentMediaChunk($pdo, $begin["id"], 1, str_repeat("x", 10)));
    expectThrows(ContentInputError::class, fn() => contentMediaBegin($pdo, [
        "name" => "big.jpg", "size" => CONTENT_MAX_IMAGE_BYTES + 1, "kind" => "image", "sha256" => str_repeat("d", 64),
    ]));
});

test("schema: scripts/db-setup-production.sql carries the same content_* tables as the library", function () {
    $sql = (string)file_get_contents(__DIR__ . "/../db-setup-production.sql");
    $normalize = static fn(string $s): string => trim((string)preg_replace('/\s+/', " ", $s));
    preg_match_all('/CREATE TABLE IF NOT EXISTS content_[a-z_]+ \(.*?\) ENGINE=[^;]+;/s', $sql, $m);
    $fromFile = array_map(static fn($s) => $normalize(rtrim($s, ";")), $m[0]);
    $fromLib = array_map($normalize, contentSchemaStatements(false));
    expectSame($fromLib, $fromFile);
});
