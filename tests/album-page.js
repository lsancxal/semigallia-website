"use strict";

const fs = require("fs");
const path = require("path");

const root = path.join(__dirname, "..");
const script = fs.readFileSync(path.join(root, "wp-content/themes/semigallia/assets/js/gallery-album.js"), "utf8");
const album = fs.readFileSync(path.join(root, "wp-content/themes/semigallia/single-semigallia_album.php"), "utf8");
const css = fs.readFileSync(path.join(root, "wp-content/themes/semigallia/assets/css/gallery.css"), "utf8");
const baseCss = fs.readFileSync(path.join(root, "wp-content/themes/semigallia/assets/css/base.css"), "utf8");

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
assertSame(true, script.includes("event.shiftKey ? last : first"), "Shift+Tab stays inside the photograph viewer");
assertSame(true, script.includes("keepFocusInLightbox"), "focus that leaves the open dialog is returned to the viewer");
assertSame(true, script.includes("photos[current].focus()"), "closing the lightbox returns focus to the photograph");
assertSame(true, script.includes("revealThrough(next)"), "arrow keys can move onto photographs that are still hidden in the grid");
assertSame(true, script.includes('openPhoto(current - 1, "replace")'), "lightbox arrow keys still reach every album photograph");
assertSame(true, script.includes('String(index + 1) + " / " + String(photos.length)'), "the lightbox shows a readable photograph counter");
assertSame(true, album.includes("data-album-lightbox-counter"), "the album template includes the photograph counter");
assertSame(true, baseCss.includes("--icon-button-size: 48px"), "shared icon buttons keep a 48px interactive area");
assertSame(true, baseCss.includes("--icon-button-icon-size: 24px"), "shared icon buttons keep a 24px icon");
assertSame(true, css.includes("--album-lightbox-control: var(--icon-button-size)"), "viewer controls reuse the shared icon button size");
assertSame(true, album.includes("icon-button album-lightbox__tool"), "viewer tools use the shared icon button");
assertSame(true, album.includes("icon-button album-lightbox__nav"), "viewer navigation uses the shared icon button");
assertSame(false, css.includes("border-radius: 50%"), "viewer controls no longer use circular outlines");
assertSame(true, css.includes("--album-lightbox-nav-icon: 28px"), "mobile and tablet navigation icons are 28px");
assertSame(true, css.includes("--album-lightbox-nav-icon: 32px"), "desktop navigation icons are 32px");
assertSame(true, baseCss.includes("@media (hover: hover)"), "icon button hover applies only on hover-capable devices");
assertSame(true, baseCss.includes(".icon-button:focus-visible"), "icon buttons keep a visible keyboard focus indicator");
assertSame(true, css.includes("album-lightbox__icon--zoom-out"), "zoomed photographs still switch to the zoom-out icon");
assertSame(true, css.includes("--album-lightbox-photo-pad: 0.75rem"), "mobile viewer photographs keep a small padding");
assertSame(true, css.includes(".album-lightbox__nav--bar"), "mobile viewer navigation sits in the bottom bar");
assertSame(true, album.includes("data-photo-share"), "the viewer can share the current photograph");
assertSame(true, album.includes("data-album-lightbox-zoom"), "the viewer includes a zoom control");
assertSame(true, album.includes("data-album-lightbox-thumbs"), "the viewer includes a thumbnail strip");
assertSame(false, album.includes("data-album-lightbox-thumbs-toggle"), "the tablet thumbnail toggle is gone from the album template");
assertSame(false, script.includes("Math.abs(index - current) <= 4"), "the filmstrip no longer loads a fixed window of four neighbors");
assertSame(true, script.includes("IntersectionObserver"), "desktop filmstrip loading uses IntersectionObserver");
assertSame(true, script.includes("root: lightboxThumbs"), "the filmstrip observer uses the strip as its root");
assertSame(true, script.includes("function loadThumb(button)"), "filmstrip images still load through loadThumb");
assertSame(true, script.includes("return desktop.matches;"), "the filmstrip is shown and loaded only on desktop");
assertSame(true, script.includes("loadThumb(active)"), "the active thumbnail always loads");
assertSame(true, css.includes("justify-content: safe center"), "a short desktop filmstrip is centered without clipping overflow");
assertSame(true, css.includes("bottom: 0"), "the viewer is constrained to the bottom of the viewport");
assertSame(true, css.includes("height: auto"), "the viewer height follows its top and bottom edges");
assertSame(true, css.includes("min-height: 100dvh"), "the mobile viewer still uses dynamic viewport height");
assertSame(false, /(^|\n)\s*height: 100dvh;/.test(css), "the viewer no longer combines a top offset with unrestricted 100dvh");
assertSame(true, css.includes("safe-area-inset-top"), "the mobile viewer respects safe areas");
assertSame(false, css.includes("album-lightbox__thumbs-toggle"), "obsolete thumbnail toggle styles are gone");
assertSame(true, album.includes("bg-instagram"), "the viewer uses the existing dark olive linen surface");
assertSame(false, album.includes("album-lightbox__backdrop"), "the old framed lightbox backdrop is gone");
assertSame(true, script.includes("pending.decode"), "the current photograph stays visible until the next one decodes");
assertSame(true, script.includes("deferGridImages"), "a direct photograph URL does not load grid thumbnails first");
assertSame(true, script.includes('pending.fetchPriority = page.dataset.directPhoto === "1" && opening ? "high" : "auto"'), "a valid photograph URL gives the opened photograph high fetch priority");
assertSame(true, script.includes("preloadNeighbors"), "neighbor photographs preload only after the viewer opens");
assertSame(false, script.includes("is-chrome-hidden"), "viewer controls stay visible");
assertSame(false, script.includes("showChrome"), "control hiding helpers are gone");
assertSame(false, script.includes("chromeTimer"), "the idle hide timer is gone");
assertSame(false, css.includes("is-chrome-hidden"), "control hiding styles are gone");
assertSame(true, script.includes('addEventListener("pointercancel", cancelPointer)'), "a cancelled gesture does not navigate or zoom");
assertSame(true, script.includes("setZoom(scale > 1.01 ? 1 : 2)"), "double-tap and the zoom button still toggle zoom");
assertSame(true, script.includes("opening &&"), "photo changes do not refocus the close button");
assertSame(true, album.includes("fetchpriority=\"<?php echo $direct_photo ? 'low' : 'high'; ?>\""), "a normal album URL keeps the cover at high fetch priority");
assertSame(true, album.includes("semigallia_album_requested_photo_attachment_id"), "a photograph URL is accepted only when the identifier belongs to the album");
assertSame(true, album.includes("loading=\"eager\""), "the album cover is loaded eagerly");
assertSame(true, album.includes("semigallia_album_preview_sizes_attr"), "album thumbnails declare sizes for the new grid");
assertSame(true, album.includes("semigallia_album_banner_delivery"), "the album banner uses the shared delivery helper");
assertSame(false, script.includes("banner.srcset"), "album script does not replace the banner srcset");
assertSame(true, css.includes(".album-banner"), "album page CSS includes the cover banner");
assertSame(true, css.includes(".gallery__grid"), "homepage gallery CSS stays in the shared gallery stylesheet");

if (failures > 0) {
    console.error(failures + " check(s) failed.");
    process.exit(1);
}

console.log("All standalone album page script checks passed.");
