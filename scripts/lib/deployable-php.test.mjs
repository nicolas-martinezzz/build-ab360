import { afterAll, beforeAll, describe, expect, it } from "vitest";
import { createRequire } from "node:module";
import fs from "node:fs";
import os from "node:os";
import path from "node:path";

const require = createRequire(import.meta.url);
const { deployablePhp } = require("./deployable-php.js");

// The fixture is built here rather than read from public/admin. The two files
// that prove the rule — auth.local.php and seed.local.php — are gitignored, so
// a test that reads the real directory passes on a developer machine and fails
// on a clean checkout, taking `npm run verify` and the deploy that runs it down
// with it.
const FIXTURE_FILES = [
    "api.php",
    "auth.php",
    "login.php",
    // Local-only: auth.local.php replaces the real auth.php with a login
    // bypass. Shipping it would leave the admin panel open to anyone who finds
    // the URL, which is why this exclusion exists at all.
    "auth.local.php",
    "seed.local.php",
    ".htaccess",
    "notes.md",
];

let fixture;

beforeAll(() => {
    fixture = fs.mkdtempSync(path.join(os.tmpdir(), "deployable-php-"));
    for (const name of FIXTURE_FILES) {
        fs.writeFileSync(path.join(fixture, name), "<?php\n");
    }
});

afterAll(() => {
    fs.rmSync(fixture, { recursive: true, force: true });
});

describe("deployablePhp", () => {
    it("never returns a .local. file", () => {
        const result = deployablePhp(fixture);
        expect(result).not.toContain("auth.local.php");
        expect(result).not.toContain("seed.local.php");
    });

    it("returns every other .php file, sorted", () => {
        expect(deployablePhp(fixture)).toEqual(["api.php", "auth.php", "login.php"]);
    });

    it("leaves out files that are not .php", () => {
        const result = deployablePhp(fixture);
        expect(result).not.toContain(".htaccess");
        expect(result).not.toContain("notes.md");
    });

    // Sanity check against the real endpoint directory: every file there is
    // tracked, so this holds on a clean checkout too.
    it("returns the whole public/api endpoint set", () => {
        const apiDir = path.resolve(import.meta.dirname, "../../public/api");
        const expected = fs
            .readdirSync(apiDir)
            .filter((f) => f.endsWith(".php"))
            .sort();

        expect(expected.length).toBeGreaterThan(0);
        expect(deployablePhp(apiDir)).toEqual(expected);
    });
});
