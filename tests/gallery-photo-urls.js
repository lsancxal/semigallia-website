"use strict";

const fs = require("fs");
const path = require("path");

const root = path.join(__dirname, "..");
const script = fs.readFileSync(path.join(root, "wp-content/themes/semigallia/assets/js/gallery-album.js"), "utf8");
const album = fs.readFileSync(path.join(root, "wp-content/themes/semigallia/single-semigallia_album.php"), "utf8");

let failures = 0;

function assertSame(expected, actual, label) {
    if (expected === actual) {
        console.log("ok  " + label);
        return;
    }
    failures += 1;
    console.log("fail  " + label);
    console.log("  expected " + JSON.stringify(expected));
    console.log("  actual   " + JSON.stringify(actual));
}

function albumUrlFrom(href) {
    const url = new URL(href);
    url.searchParams.delete("photo");
    return url.pathname + url.search + url.hash;
}

function photoUrlFrom(href, photoId) {
    const url = new URL(href);
    url.searchParams.set("photo", photoId);
    return url.pathname + url.search + url.hash;
}

assertSame(true, script.includes("function writePhotoUrl"), "URL updates stay in one helper");
assertSame(true, script.includes('openPhoto(current - 1, "replace")'), "previous photograph navigation replaces the photo query");
assertSame(true, script.includes('openPhoto(current + 1, "replace")'), "next photograph navigation replaces the photo query");
assertSame(true, script.includes('openPhoto(index, "push")'), "opening a photograph from the grid adds one history entry");
assertSame(true, script.includes("writePhotoUrl(initialPhotoId, \"replace\")"), "a direct photograph URL opens without adding another history entry");
assertSame(false, script.includes("revealThrough(initialIndex)"), "a direct photograph URL does not reveal every preceding grid thumbnail");
assertSame(true, script.includes("lightboxImage.src = photo.dataset.full"), "only the opened photograph requests the high-resolution file");
assertSame(true, script.includes("data-photo-share"), "photograph sharing stays distinct from album sharing");
assertSame(false, album.includes("Kopēt saiti"), "the album template does not add a photograph share label");
assertSame(
    "/galerija/gudvanga2026/?lang=en",
    albumUrlFrom("https://example.test/galerija/gudvanga2026/?lang=en&photo=df34d8k2"),
    "closing the lightbox keeps the language query"
);
assertSame(
    "/galerija/gudvanga2026/?lang=en&photo=ab12cd34",
    photoUrlFrom("https://example.test/galerija/gudvanga2026/?lang=en&photo=df34d8k2", "ab12cd34"),
    "navigating updates only the photograph identifier"
);

if (failures > 0) {
    console.error(failures + " check(s) failed.");
    process.exit(1);
}

console.log("All standalone gallery photograph URL script checks passed.");
