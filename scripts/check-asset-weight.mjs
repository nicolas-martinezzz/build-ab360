#!/usr/bin/env node
// Fails when a page of the static export references a local file heavier than
// its limit. A 96 MB GIF used to ride along in every page's prefetch payload
// (the menu links «La solución», whose hero preloaded it), and nothing caught it.
//
// Run after `next build`: it reads the pages and RSC payloads in out/ and
// checks the size of every image, video or PDF they point to.
import { existsSync, readdirSync, readFileSync, statSync } from "node:fs";
import { extname, join, relative } from "node:path";

const OUT = "out";
const MB = 1024 * 1024;
const LIMITS = {
  image: { bytes: 3 * MB, exts: [".gif", ".png", ".jpg", ".jpeg", ".webp", ".avif"] },
  video: { bytes: 10 * MB, exts: [".mp4", ".webm", ".mov"] },
  pdf: { bytes: 25 * MB, exts: [".pdf"] },
};
// A root-relative path ending in one of the extensions above, as it appears in
// HTML attributes and in RSC payloads (inside quotes or JSON strings).
const REFERENCE = /["'(\s,]\/((?!_next\/)[^"'()\s,?#\\]+\.(?:gif|png|jpe?g|webp|avif|mp4|webm|mov|pdf))(?=[?#"'),\s\\])/gi;

if (!existsSync(OUT)) {
  console.error("check-asset-weight: out/ not found. Run `next build` first.");
  process.exit(1);
}

const pages = [];
const walk = (dir) => {
  for (const entry of readdirSync(dir, { withFileTypes: true })) {
    const path = join(dir, entry.name);
    if (entry.isDirectory()) walk(path);
    else if (/\.(html|txt)$/.test(entry.name)) pages.push(path);
  }
};
walk(OUT);

const kindOf = (ext) => Object.entries(LIMITS).find(([, l]) => l.exts.includes(ext))?.[0];
const referencedBy = new Map();
for (const page of pages) {
  for (const match of readFileSync(page, "utf8").matchAll(REFERENCE)) {
    const asset = decodeURIComponent(match[1]);
    if (!referencedBy.has(asset)) referencedBy.set(asset, new Set());
    referencedBy.get(asset).add(relative(OUT, page).replaceAll("\\", "/"));
  }
}

const tooHeavy = [];
for (const [asset, from] of referencedBy) {
  const file = join(OUT, asset);
  if (!existsSync(file)) continue;
  const kind = kindOf(extname(asset).toLowerCase());
  const size = statSync(file).size;
  if (kind && size > LIMITS[kind].bytes) tooHeavy.push({ asset, size, kind, from: [...from] });
}

if (tooHeavy.length === 0) {
  console.log(`Asset weight check passed (${referencedBy.size} files referenced by ${pages.length} pages and payloads).`);
  process.exit(0);
}
console.error("Asset weight check failed: these files are too heavy for a web page.");
for (const { asset, size, kind, from } of tooHeavy) {
  const shown = from.slice(0, 3).join(", ") + (from.length > 3 ? `, +${from.length - 3} more` : "");
  console.error(`  /${asset}: ${(size / MB).toFixed(1)} MB (limit for ${kind}: ${LIMITS[kind].bytes / MB} MB) — referenced by ${shown}`);
}
process.exit(1);
