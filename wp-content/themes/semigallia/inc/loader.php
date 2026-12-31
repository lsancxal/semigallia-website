<?php
/**
 * Homepage loader clock, preloads, and preview script.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Start the loading clock before stylesheets and footer scripts.
 *
 * The overlay appears only after 300 ms. Essential content dismisses it
 * without waiting for images or later plugin scripts.
 */
function semigallia_loader_head(): void
{
    if (is_admin()) {
        return;
    }

    $fonts = array(
        '/assets/fonts/cormorant-garamond-latin-700-normal.woff2',
        '/assets/fonts/source-sans-3-latin-wght-normal.woff2',
    );
    if (semigallia_current_language() !== 'en') {
        $fonts[] = '/assets/fonts/cormorant-garamond-latin-ext-700-normal.woff2';
        $fonts[] = '/assets/fonts/source-sans-3-latin-ext-wght-normal.woff2';
    }
    foreach ($fonts as $font) {
        echo '<link rel="preload" href="' . esc_url(semigallia_versioned_theme_url($font)) . '" as="font" type="font/woff2" crossorigin>' . "\n";
    }

    if (is_404()) {
        return;
    }

    $logo = semigallia_logo_sources('brand__logo');
    if ($logo['srcset'] !== '') {
        $fallback = strtok($logo['srcset'], ' ');
        echo '<link rel="preload" as="image" href="' . esc_url(is_string($fallback) ? $fallback : $logo['png']) . '" imagesrcset="' . esc_attr($logo['srcset']) . '" imagesizes="' . esc_attr($logo['sizes']) . '" type="image/webp">' . "\n";
    } else {
        echo '<link rel="preload" as="image" href="' . esc_url($logo['png']) . '">' . "\n";
    }

    if (is_front_page() && semigallia_section_enabled('hero')) {
        $hero_id = semigallia_hero_image_id();
        if ($hero_id) {
            $src = wp_get_attachment_image_url($hero_id, 'semigallia-hero-1920');
            $srcset = semigallia_hero_image_srcset($hero_id);
            $sizes = semigallia_hero_image_sizes();
            if (is_string($src) && $src !== '' && $srcset !== '') {
                echo '<link rel="preload" as="image" href="' . esc_url($src) . '" imagesrcset="' . esc_attr($srcset) . '" imagesizes="' . esc_attr($sizes) . '" fetchpriority="high">' . "\n";
            }
        }
    }

    if (semigallia_loader_preview_request()) {
        $duration = semigallia_loader_preview_duration();
        $preview = array(
            'duration' => $duration === 'until' ? null : (int) $duration * 1000,
        );
        echo '<script>window.semigalliaLoaderPreview = ' . wp_json_encode($preview) . ";</script>\n";
    }

    echo "<style>.semigallia-loader{display:none}html.is-loader-visible .semigallia-loader{display:flex;position:fixed;inset:0;z-index:100}</style>\n";
    echo <<<'HTML'
<script>
(function () {
    var root = document.documentElement;
    var preview = window.semigalliaLoaderPreview;

    if (preview && typeof preview === "object") {
        var previewFinished = false;
        var previewStarted = false;
        var previewTimer = 0;

        function previewReduced() {
            return window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        }

        function previewStatus() {
            var loader = document.getElementById("semigallia-loader");
            var status = loader ? loader.querySelector(".semigallia-loader__status") : null;

            if (status && status.textContent === "") {
                status.textContent = status.getAttribute("data-label") || "";
            }
        }

        function previewRemove() {
            var loader = document.getElementById("semigallia-loader");

            if (loader) {
                loader.remove();
            }

            root.classList.remove("is-loader-visible");
        }

        function previewFinish() {
            if (previewFinished) {
                return;
            }

            previewFinished = true;
            window.clearTimeout(previewTimer);

            var loader = document.getElementById("semigallia-loader");

            if (!loader || previewReduced()) {
                previewRemove();
                return;
            }

            loader.classList.add("is-closing");
            window.setTimeout(previewRemove, 500);
            loader.addEventListener("transitionend", function (event) {
                if (event.target === loader && event.propertyName === "opacity") {
                    previewRemove();
                }
            });
        }

        function previewShow() {
            if (previewFinished || previewStarted) {
                return;
            }

            previewStarted = true;
            root.classList.add("is-loader-visible");
            previewStatus();

            if (typeof preview.duration === "number" && preview.duration > 0) {
                previewTimer = window.setTimeout(previewFinish, preview.duration);
            }
        }

        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape") {
                previewFinish();
            }
        });
        document.addEventListener("semigallia-loader-mounted", previewShow);
        return;
    }

    var shown = false;
    var finished = false;
    var showTimer = window.setTimeout(show, 300);
    var failTimer = window.setTimeout(finish, 8000);

    function reduced() {
        return window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    }

    function statusText() {
        var loader = document.getElementById("semigallia-loader");
        var status = loader ? loader.querySelector(".semigallia-loader__status") : null;

        if (status && status.textContent === "") {
            status.textContent = status.getAttribute("data-label") || "";
        }
    }

    function show() {
        if (finished) {
            return;
        }

        shown = true;
        root.classList.add("is-loader-visible");
        statusText();
    }

    function removeLoader() {
        var loader = document.getElementById("semigallia-loader");

        if (loader) {
            loader.remove();
        }

        root.classList.remove("is-loader-visible");
    }

    function finish() {
        if (finished) {
            return;
        }

        finished = true;
        window.clearTimeout(showTimer);
        window.clearTimeout(failTimer);

        if (!shown) {
            return;
        }

        var loader = document.getElementById("semigallia-loader");

        if (!loader || reduced()) {
            removeLoader();
            return;
        }

        loader.classList.add("is-closing");
        window.setTimeout(removeLoader, 500);
        loader.addEventListener("transitionend", function (event) {
            if (event.target === loader && event.propertyName === "opacity") {
                removeLoader();
            }
        });
    }

    document.addEventListener("semigallia-loader-mounted", function () {
        if (shown && !finished) {
            statusText();
        }
    });
    document.addEventListener("semigallia-content-ready", finish);
    document.addEventListener("DOMContentLoaded", finish);
    window.addEventListener("pageshow", function (event) {
        if (event.persisted) {
            finish();
        }
    });
}());
</script>
HTML;
    echo "\n";
}
add_action('wp_head', 'semigallia_loader_head', 0);
