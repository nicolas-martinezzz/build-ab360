<?php
declare(strict_types=1);

require_once __DIR__ . "/../../public/admin/content-lib.php";

/** @return array<string, mixed> a draft payload with a recognisable title */
function versionPayload(string $title, array $overrides = []): array
{
    return array_replace([
        "slug"         => "con-historial",
        "type"         => "article",
        "status"       => "draft",
        "published_at" => "2026-11-30",
        "translations" => ["es" => ["title" => $title, "excerpt" => "Entradilla"]],
    ], $overrides);
}

function versionsDb(): PDO
{
    $pdo = memoryDb();
    contentEnsureSchema($pdo);
    return $pdo;
}

test("versions: creating an item stores no version", function () {
    $pdo = versionsDb();
    $id = contentSave($pdo, versionPayload("Uno"));
    expectSame([], contentVersionList($pdo, $id));
});

test("versions: updating keeps the previous state, with its status and who saved", function () {
    $pdo = versionsDb();
    $id = contentSave($pdo, versionPayload("Uno"));
    contentSave($pdo, versionPayload("Dos", ["id" => $id]), "ana@example.com");

    $list = contentVersionList($pdo, $id);
    expectSame(1, count($list));
    expectSame("Uno", $list[0]["title"]);
    expectSame("draft", $list[0]["status"]);
    expectSame("ana@example.com", $list[0]["saved_by"]);
    expectTrue($list[0]["replaced_at"] !== "", "replaced_at is filled");

    $version = contentVersionGet($pdo, $list[0]["id"]);
    expectSame("Uno", $version["data"]["translations"]["es"]["title"]);
    expectSame($id, $version["data"]["id"]);
});

test("versions: saved_by is NULL when nobody is known", function () {
    $pdo = versionsDb();
    $id = contentSave($pdo, versionPayload("Uno"));
    contentSave($pdo, versionPayload("Dos", ["id" => $id]));
    expectSame(null, contentVersionList($pdo, $id)[0]["saved_by"]);
});

test("versions: the list is newest first and each holds the state it replaced", function () {
    $pdo = versionsDb();
    $id = contentSave($pdo, versionPayload("Uno"));
    foreach (["Dos", "Tres", "Cuatro"] as $title) {
        contentSave($pdo, versionPayload($title, ["id" => $id]));
    }
    $titles = array_column(contentVersionList($pdo, $id), "title");
    expectSame(["Tres", "Dos", "Uno"], $titles);
});

test("versions: a status-only change does not store a version", function () {
    $pdo = versionsDb();
    $id = contentSave($pdo, versionPayload("Uno", [
        "cover_src"    => "/media/" . str_repeat("a", 64) . ".jpg",
        "translations" => ["es" => [
            "title" => "Uno", "excerpt" => "Entradilla", "blocks" => [["type" => "paragraph", "text" => "Hola"]],
        ]],
    ]));
    expectSame([], contentSetStatus($pdo, $id, "published"));
    expectSame([], contentVersionList($pdo, $id));
});

test("versions: only the 30 most recent are kept", function () {
    $pdo = versionsDb();
    $id = contentSave($pdo, versionPayload("v0"));
    for ($i = 1; $i <= 33; $i++) {
        contentSave($pdo, versionPayload("v$i", ["id" => $id]));
    }
    $list = contentVersionList($pdo, $id);
    expectSame(30, count($list));
    expectSame("v32", $list[0]["title"]);
    expectSame("v3", $list[29]["title"]);
});

test("versions: pruning one item leaves another item's history alone", function () {
    $pdo = versionsDb();
    $a = contentSave($pdo, versionPayload("a0", ["slug" => "item-a"]));
    $b = contentSave($pdo, versionPayload("b0", ["slug" => "item-b"]));
    contentSave($pdo, versionPayload("b1", ["slug" => "item-b", "id" => $b]));
    for ($i = 1; $i <= 32; $i++) {
        contentSave($pdo, versionPayload("a$i", ["slug" => "item-a", "id" => $a]));
    }
    expectSame(30, count(contentVersionList($pdo, $a)));
    expectSame(1, count(contentVersionList($pdo, $b)));
});

test("versions: deleting the item deletes its versions", function () {
    $pdo = versionsDb();
    $id = contentSave($pdo, versionPayload("Uno"));
    contentSave($pdo, versionPayload("Dos", ["id" => $id]));
    contentDelete($pdo, $id);
    expectSame(0, (int)$pdo->query("SELECT COUNT(*) FROM content_versions")->fetchColumn());
});

test("versions: a version that does not exist is null", function () {
    expectSame(null, contentVersionGet(versionsDb(), 999));
});

test("versions: a rejected save stores no version", function () {
    $pdo = versionsDb();
    $id = contentSave($pdo, versionPayload("Uno"));
    expectThrows(ContentInputError::class, fn() => contentSave($pdo, versionPayload("Dos", ["id" => $id, "slug" => "Mal Slug"])));
    expectSame([], contentVersionList($pdo, $id));
});

test("versions: a database created before the table gets it the next time the panel opens", function () {
    $pdo = versionsDb();
    $pdo->exec("DROP TABLE content_versions");
    contentMetaSet($pdo, "schema_version", "1");

    contentEnsureSchema($pdo);
    expectSame(0, (int)$pdo->query("SELECT COUNT(*) FROM content_versions")->fetchColumn());
    expectSame(CONTENT_SCHEMA_VERSION, contentMetaGet($pdo, "schema_version"));
});

test("versions: content_versions exists in both dialects", function () {
    foreach ([true, false] as $sqlite) {
        $found = array_filter(contentSchemaStatements($sqlite), static fn($s) => str_contains($s, "CREATE TABLE IF NOT EXISTS content_versions ("));
        expectSame(1, count($found), $sqlite ? "sqlite" : "mysql");
    }
});
