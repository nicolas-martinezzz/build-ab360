import { describe, expect, it } from "vitest";
import { createRequire } from "node:module";
import fs from "node:fs";
import path from "node:path";

const require = createRequire(import.meta.url);
const { deployablePhp } = require("./deployable-php.js");

const ADMIN_DIR = path.resolve(import.meta.dirname, "../../public/admin");
const API_DIR = path.resolve(import.meta.dirname, "../../public/api");

describe("deployablePhp", () => {
    // public/admin/auth.local.php replaces the real auth.php with a login
    // bypass, and seed.local.php rebuilds a throwaway SQLite database. Shipping
    // either one would leave the admin panel open to anyone who finds the URL,
    // so this exclusion is the reason the function exists.
    it("never returns a .local. file", () => {
        const localFiles = fs
            .readdirSync(ADMIN_DIR)
            .filter((f) => f.includes(".local."));

        // Guards the guard: if the local-only files are ever renamed, this test
        // would otherwise keep passing while asserting nothing.
        expect(localFiles.length).toBeGreaterThan(0);
        expect(deployablePhp(ADMIN_DIR)).not.toContain(localFiles[0]);
        for (const f of localFiles) {
            expect(deployablePhp(ADMIN_DIR)).not.toContain(f);
        }
    });

    it("returns every other .php file of the directory, sorted", () => {
        const expected = fs
            .readdirSync(API_DIR)
            .filter((f) => f.endsWith(".php"))
            .sort();

        expect(expected.length).toBeGreaterThan(0);
        expect(deployablePhp(API_DIR)).toEqual(expected);
    });

    it("leaves out files that are not .php", () => {
        expect(deployablePhp(ADMIN_DIR).every((f) => f.endsWith(".php"))).toBe(true);
        // .htaccess lives in public/admin and is deployed separately, by name.
        expect(deployablePhp(ADMIN_DIR)).not.toContain(".htaccess");
    });
});
