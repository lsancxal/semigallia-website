"use strict";

const fs = require("fs");
const path = require("path");

const root = path.join(__dirname, "..");
const script = fs.readFileSync(path.join(root, "wp-content/themes/semigallia/assets/js/gallery-album.js"), "utf8");
const album = fs.readFileSync(path.join(root, "wp-content/themes/semigallia/single-semigallia_album.php"), "utf8");
const css = fs.readFileSync(path.join(root, "wp-content/themes/semigallia/assets/css/gallery.css"), "utf8");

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

assertSame(true, script.includes("function batchSize()"), "album progressive loading keeps one batch helper");
assertSame(true, script.includes("return columnCount() * rows;"), "album batches are columns times three rows");
assertSame(true, script.includes("const rows = 3;"), "album batches keep three rows");
assertSame(true, script.includes("return 4;"), "desktop albums use four columns");
assertSame(true, script.includes("return 3;"), "tablet albums use three columns");
assertSame(true, script.includes("return 2;"), "mobile albums use two columns");
assertSame(false, script.includes("return 16;"), "desktop albums no longer reveal sixteen photographs at a time");
assertSame(true, script.includes("if (shown < batchSize())"), "already revealed photographs stay visible after a breakpoint change");
assertSame(true, script.includes("photo.hidden = index >= shown"), "hidden photographs stay in the page until they are revealed");
assertSame(true, script.includes("lightboxImage.alt = photo.dataset.alt || \"\""), "the lightbox image uses the photograph accessible name");
assertSame(true, script.includes("data-album-lightbox-dialog"), "opening a photograph updates the lightbox dialog label");
assertSame(true, script.includes("event.key === \"Tab\""), "the lightbox traps Tab focus");
assertSame(true, script.includes("keepFocusInLightbox"), "focus that leaves the open dialog is returned to the close button");
assertSame(true, script.includes("photos[current].focus()"), "closing the lightbox returns focus to the photograph");
assertSame(true, script.includes("revealThrough(next)"), "arrow keys can move onto photographs that are still hidden in the grid");
assertSame(true, script.includes('openPhoto(current - 1, "replace")'), "lightbox arrow keys still reach every album photograph");
assertSame(true, script.includes('String(index + 1) + " / " + String(photos.length)'), "the lightbox shows a readable photograph counter");
assertSame(true, album.includes("data-album-lightbox-counter"), "the album template includes the photograph counter");
assertSame(true, css.includes("--album-lightbox-close-size: 48px"), "the close button interactive area is 48px");
assertSame(true, css.includes("font-size: 2rem"), "the close icon stays at the existing visual size");
assertSame(true, css.includes("--album-lightbox-pad-x: 48px"), "mobile lightbox padding leaves room for the 48px controls");
assertSame(true, css.includes("--album-lightbox-pad-y: 56px;\n        --album-lightbox-close-inset: 4px;\n        width: 100%;"), "the mobile lightbox dialog uses the full viewport width");
assertSame(true, album.includes("fetchpriority=\"high\""), "the album cover requests high fetch priority");
assertSame(true, album.includes("loading=\"eager\""), "the album cover is loaded eagerly");
assertSame(true, album.includes("semigallia_album_preview_sizes_attr"), "album thumbnails declare sizes for the new grid");
assertSame(true, css.includes(".album-banner"), "album page CSS includes the cover banner");
assertSame(true, css.includes(".gallery__grid"), "homepage gallery CSS stays in the shared gallery stylesheet");

if (failures > 0) {
    console.error(failures + " check(s) failed.");
    process.exit(1);
}

console.log("All standalone album page script checks passed.");
