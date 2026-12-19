<?php
/**
 * Semigallia theme setup.
 */

if (!defined('ABSPATH')) {
    exit;
}

require get_template_directory() . '/inc/content.php';
require get_template_directory() . '/inc/customizer.php';
require get_template_directory() . '/inc/navigation.php';
require get_template_directory() . '/inc/surfaces.php';
require get_template_directory() . '/inc/performance.php';

/**
 * Small logo used in the header, loader, and error pages. logo.png stays unchanged.
 *
 * @return array{srcset: string, png: string, width: int, height: int, sizes: string}
 */
function semigallia_logo_sources(string $class = 'brand__logo', bool $root_relative = false): array
{
    $png = get_theme_file_path('/assets/images/logo-320.png');
    if (is_string($png) && is_readable($png)) {
        return array(
            'srcset' => implode(', ', semigallia_logo_srcset_parts($root_relative)),
            'png' => semigallia_versioned_theme_url('/assets/images/logo-320.png', $root_relative),
            'width' => 320,
            'height' => 320,
            'sizes' => semigallia_logo_sizes($class),
        );
    }

    $original = get_theme_file_path('/assets/images/logo.png');
    $version = is_string($original) && is_readable($original) ? (string) filemtime($original) : '';

    return array(
        'srcset' => '',
        'png' => get_theme_file_uri('/assets/images/logo.png') . ($version !== '' ? '?ver=' . $version : ''),
        'width' => 640,
        'height' => 640,
        'sizes' => semigallia_logo_sizes($class),
    );
}

/**
 * Logo markup. WebP candidates cover the header, loader, and error-page sizes.
 */
function semigallia_logo_markup(string $class, bool $root_relative = false): string
{
    $sources = semigallia_logo_sources($class, $root_relative);
    $image = sprintf(
        '<img class="%1$s" src="%2$s" alt="" width="%3$d" height="%4$d" decoding="async">',
        esc_attr($class),
        esc_url($sources['png']),
        $sources['width'],
        $sources['height']
    );
    if ($sources['srcset'] === '') {
        return $image;
    }

    return '<picture><source type="image/webp" srcset="' . esc_attr($sources['srcset']) . '" sizes="' . esc_attr($sources['sizes']) . '">' . $image . '</picture>';
}

add_action('after_setup_theme', 'semigallia_setup');

/**
 * Register theme features.
 */
function semigallia_setup(): void
{
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support(
        'custom-logo',
        array(
            'height' => 640,
            'width' => 640,
            'flex-height' => true,
            'flex-width' => true,
        )
    );
    add_theme_support(
        'html5',
        array(
            'search-form',
            'comment-form',
            'comment-list',
            'gallery',
            'caption',
            'style',
            'script',
        )
    );

    register_nav_menus(
        array(
            'primary' => __('Primary menu', 'semigallia'),
        )
    );

    load_theme_textdomain('semigallia', get_template_directory() . '/languages');
}

/**
 * Mark the active language on the document element.
 *
 * @param string $output Existing language attributes.
 */
function semigallia_language_attributes(string $output): string
{
    if (function_exists('pll_current_language') && pll_current_language('slug')) {
        return $output;
    }

    $language = semigallia_current_language() === 'en' ? 'en' : 'lv';

    return 'lang="' . esc_attr($language) . '" dir="ltr"';
}
add_filter('language_attributes', 'semigallia_language_attributes');

/**
 * @param string[] $classes Body classes.
 * @return string[]
 */
function semigallia_body_class(array $classes): array
{
    $classes[] = 'lang-' . semigallia_current_language();

    return $classes;
}
add_filter('body_class', 'semigallia_body_class');

/**
 * Cache-bust a theme file from its modification time.
 */
function semigallia_asset_version(string $relative_path): string
{
    $modified = filemtime(get_template_directory() . $relative_path);

    return $modified ? (string) $modified : '0.1.0';
}

/**
 * Front-end styles and scripts. Each section keeps its own stylesheet.
 */
function semigallia_enqueue_assets(): void
{
    $theme_uri = get_template_directory_uri();
    if (is_front_page() && semigallia_enqueue_front_bundles()) {
        semigallia_enqueue_front_scripts($theme_uri);

        return;
    }

    $styles = array(
        'semigallia-base' => '/assets/css/base.css',
        'semigallia-header' => '/assets/css/header.css',
        'semigallia-hero' => '/assets/css/hero.css',
        'semigallia-about' => '/assets/css/about.css',
        'semigallia-members' => '/assets/css/members.css',
        'semigallia-events' => '/assets/css/events.css',
        'semigallia-instagram' => '/assets/css/instagram.css',
        'semigallia-contacts' => '/assets/css/contacts.css',
    );
    wp_register_style(
        'semigallia-toggle',
        $theme_uri . '/assets/css/toggle.css',
        array('semigallia-hero'),
        semigallia_asset_version('/assets/css/toggle.css')
    );

    $previous = array();
    $toggle_styles = array('semigallia-members', 'semigallia-events', 'semigallia-instagram');

    foreach ($styles as $handle => $path) {
        $dependencies = $previous;
        if (in_array($handle, $toggle_styles, true)) {
            $dependencies[] = 'semigallia-toggle';
        }
        wp_enqueue_style($handle, $theme_uri . $path, $dependencies, semigallia_asset_version($path));
        $previous = array($handle);
    }

    wp_enqueue_style(
        'semigallia-loader',
        $theme_uri . '/assets/css/loader.css',
        array('semigallia-base'),
        semigallia_asset_version('/assets/css/loader.css')
    );

    if (!function_exists('semigallia_back_to_top_enabled') || semigallia_back_to_top_enabled()) {
        wp_enqueue_style(
            'semigallia-back-to-top',
            $theme_uri . '/assets/css/back-to-top.css',
            array('semigallia-base'),
            semigallia_asset_version('/assets/css/back-to-top.css')
        );
    }

    semigallia_enqueue_front_scripts($theme_uri);
}
add_action('wp_enqueue_scripts', 'semigallia_enqueue_assets');

/**
 * Navigation and section behaviour. Neither script uses jQuery.
 */
function semigallia_enqueue_front_scripts(string $theme_uri): void
{
    $scripts = array(
        'semigallia-navigation' => '/assets/js/navigation.js',
        'semigallia-sections' => '/assets/js/sections.js',
    );

    if (is_front_page() && (!function_exists('semigallia_back_to_top_enabled') || semigallia_back_to_top_enabled())) {
        $scripts['semigallia-back-to-top'] = '/assets/js/back-to-top.js';
    }

    foreach ($scripts as $handle => $path) {
        wp_enqueue_script(
            $handle,
            $theme_uri . $path,
            array(),
            semigallia_asset_version($path),
            array(
                'in_footer' => true,
                'strategy' => 'defer',
            )
        );
    }
}

/**
 * Skip styles and scripts for homepage sections that are switched off.
 */
function semigallia_dequeue_hidden_section_assets(): void
{
    if (!is_front_page() || !function_exists('semigallia_section_enabled')) {
        return;
    }

    $styles = array(
        'hero' => 'semigallia-hero',
        'about' => 'semigallia-about',
        'members' => 'semigallia-members',
        'events' => 'semigallia-events',
        'instagram' => 'semigallia-instagram',
        'contacts' => 'semigallia-contacts',
    );

    $hidden = array();
    foreach ($styles as $section => $handle) {
        if (!semigallia_section_enabled($section)) {
            $hidden[] = $handle;
            wp_dequeue_style($handle);
        }
    }

    // Later styles depend on the previous section file. Dropping a hidden
    // dependency stops WordPress from loading that file anyway.
    global $wp_styles;
    if ($hidden !== array() && $wp_styles instanceof WP_Dependencies) {
        foreach ($wp_styles->registered as $style) {
            if (!isset($style->deps) || !is_array($style->deps)) {
                continue;
            }
            $style->deps = array_values(array_diff($style->deps, $hidden));
        }
    }

    if (!semigallia_section_enabled('instagram')) {
        foreach (array('sbi_styles', 'sbi-tokens-local') as $handle) {
            wp_dequeue_style($handle);
        }
        foreach (array('sbi_scripts', 'sbi-scripts') as $handle) {
            wp_dequeue_script($handle);
        }
    }

    $members_visible = semigallia_section_enabled('members')
        && function_exists('semigallia_members_for_front')
        && semigallia_members_for_front() !== array();
    if (!$members_visible && !semigallia_section_enabled('events')) {
        wp_dequeue_script('semigallia-sections');
    }
    if (!$members_visible && !semigallia_section_enabled('events') && !semigallia_section_enabled('instagram')) {
        wp_dequeue_style('semigallia-toggle');
    }
}
add_action('wp_enqueue_scripts', 'semigallia_dequeue_hidden_section_assets', 999);

/**
 * The error page uses the shared base styles and its own layout only.
 *
 * @param bool $show Whether the admin bar is visible.
 */
function semigallia_hide_admin_bar_on_404(bool $show): bool
{
    if (is_404()) {
        return false;
    }

    return $show;
}
add_filter('show_admin_bar', 'semigallia_hide_admin_bar_on_404');

/**
 * @param array<string, string> $parts Document title parts.
 * @return array<string, string>
 */
function semigallia_error_document_title(array $parts): array
{
    if (is_404()) {
        $parts['title'] = '404';
    }

    return $parts;
}
add_filter('document_title_parts', 'semigallia_error_document_title');

/**
 * Drop the landing-page styles and the loader from missing pages.
 */
function semigallia_error_page_assets(): void
{
    if (!is_404()) {
        return;
    }

    $styles = array(
        'semigallia-header',
        'semigallia-hero',
        'semigallia-about',
        'semigallia-members',
        'semigallia-events',
        'semigallia-instagram',
        'semigallia-contacts',
        'semigallia-loader',
        'semigallia-toggle',
        'semigallia-critical',
        'semigallia-deferred',
    );

    foreach ($styles as $handle) {
        wp_dequeue_style($handle);
    }

    wp_dequeue_script('semigallia-navigation');
    wp_dequeue_script('semigallia-sections');
    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('wp-block-library-theme');
    wp_dequeue_style('classic-theme-styles');
    wp_dequeue_style('global-styles');
    wp_dequeue_style('sbi_styles');
    wp_dequeue_style('sbi-tokens-local');

    if (!wp_style_is('semigallia-base', 'enqueued')) {
        wp_enqueue_style(
            'semigallia-base',
            get_template_directory_uri() . '/assets/css/base.css',
            array(),
            semigallia_asset_version('/assets/css/base.css')
        );
    }

    wp_enqueue_style(
        'semigallia-error',
        get_template_directory_uri() . '/assets/css/error.css',
        array('semigallia-base'),
        semigallia_asset_version('/assets/css/error.css')
    );
}
add_action('wp_enqueue_scripts', 'semigallia_error_page_assets', 100);

/**
 * Plain permalinks otherwise show the homepage for an unknown address.
 * A real page, feed, or the front page itself is left unchanged.
 */
function semigallia_unknown_request_404(): void
{
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }

    if (is_favicon() || is_robots() || is_sitemap() || get_query_var('sitemap-stylesheet') || is_feed() || is_trackback() || is_singular() || is_archive() || is_search() || is_paged()) {
        return;
    }

    $path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $path = is_string($path) ? trim($path, '/') : '';

    if ($path === '' || $path === 'index.php') {
        return;
    }

    if (!is_front_page() && !is_home()) {
        return;
    }

    global $wp_query;

    $wp_query->set_404();
    status_header(404);
    nocache_headers();
    semigallia_error_page_assets();

    $template = get_query_template('404');

    if (is_string($template) && $template !== '') {
        include $template;
    }

    exit;
}
add_action('template_redirect', 'semigallia_unknown_request_404', 0);

/**
 * The landing page does not use the block editor styles.
 */
function semigallia_trim_front_assets(): void
{
    if (!is_front_page()) {
        return;
    }

    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('wp-block-library-theme');
    wp_dequeue_style('classic-theme-styles');
    wp_dequeue_style('global-styles');
}
add_action('wp_enqueue_scripts', 'semigallia_trim_front_assets', 100);

/**
 * The club site does not use emoji images.
 */
function semigallia_disable_emojis(): void
{
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('admin_print_scripts', 'print_emoji_detection_script');
    remove_action('admin_print_styles', 'print_emoji_styles');
}
add_action('init', 'semigallia_disable_emojis');

/**
 * Theme favicon files generated from the club logo.
 *
 * @return array<string, string>
 */
function semigallia_favicon_files(): array
{
    return array(
        'ico' => 'favicon.ico',
        '16' => 'favicon-16.png',
        '32' => 'favicon-32.png',
        '48' => 'favicon-48.png',
        '180' => 'apple-touch-icon.png',
        '512' => 'site-icon.png',
    );
}

/**
 * Public URL for one generated favicon file.
 */
function semigallia_favicon_url(string $file): string
{
    return get_theme_file_uri('/assets/images/favicon/' . $file);
}

/**
 * Print the club logo as the favicon until an administrator sets a Site Icon.
 *
 * Appearance → Customize → Site Identity → Site Icon replaces these tags.
 * WordPress then prints its own icon tags, so these are omitted.
 */
function semigallia_default_site_icon(): void
{
    if (has_site_icon()) {
        return;
    }

    $files = semigallia_favicon_files();
    $icons = array(
        array(
            'rel' => 'icon',
            'file' => $files['ico'],
            'sizes' => 'any',
        ),
        array(
            'rel' => 'icon',
            'file' => $files['48'],
            'sizes' => '48x48',
            'type' => 'image/png',
        ),
        array(
            'rel' => 'icon',
            'file' => $files['32'],
            'sizes' => '32x32',
            'type' => 'image/png',
        ),
        array(
            'rel' => 'icon',
            'file' => $files['16'],
            'sizes' => '16x16',
            'type' => 'image/png',
        ),
        array(
            'rel' => 'apple-touch-icon',
            'file' => $files['180'],
            'sizes' => '180x180',
        ),
    );

    foreach ($icons as $icon) {
        printf(
            '<link rel="%1$s" href="%2$s" sizes="%3$s"%4$s />' . "\n",
            esc_attr($icon['rel']),
            esc_url(semigallia_favicon_url($icon['file'])),
            esc_attr($icon['sizes']),
            isset($icon['type']) ? ' type="' . esc_attr($icon['type']) . '"' : ''
        );
    }
}
add_action('wp_head', 'semigallia_default_site_icon', 99);
add_action('admin_head', 'semigallia_default_site_icon', 99);
add_action('login_head', 'semigallia_default_site_icon', 99);

/**
 * Serve the generated icon for /favicon.ico until a Site Icon is configured.
 *
 * With a Site Icon, WordPress redirects this request to the uploaded icon.
 */
function semigallia_favicon_ico(): void
{
    if (has_site_icon()) {
        return;
    }

    $relative = '/assets/images/favicon/' . semigallia_favicon_files()['ico'];
    $file = get_theme_file_path($relative);

    if (!is_readable($file)) {
        return;
    }

    header('Content-Type: image/x-icon');
    header('Content-Length: ' . (string) filesize($file));
    header('Cache-Control: public, max-age=604800');
    readfile($file);
    exit;
}
add_action('do_faviconico', 'semigallia_favicon_ico');

/**
 * Start the loading clock before stylesheets and footer scripts.
 *
 * The overlay appears only after 300 ms. Essential content dismisses it
 * without waiting for images or later plugin scripts.
 */
function semigallia_loader_head(): void
{
    if (is_admin() || is_404()) {
        return;
    }

    $logo = semigallia_logo_sources('brand__logo');
    if ($logo['srcset'] !== '') {
        $fallback = strtok($logo['srcset'], ' ');
        echo '<link rel="preload" as="image" href="' . esc_url(is_string($fallback) ? $fallback : $logo['png']) . '" imagesrcset="' . esc_attr($logo['srcset']) . '" imagesizes="' . esc_attr($logo['sizes']) . '" type="image/webp">' . "\n";
    } else {
        echo '<link rel="preload" as="image" href="' . esc_url($logo['png']) . '">' . "\n";
    }

    if (
        is_front_page()
        && function_exists('semigallia_section_enabled')
        && semigallia_section_enabled('hero')
        && function_exists('semigallia_hero_image_id')
    ) {
        $hero_id = semigallia_hero_image_id();
        if ($hero_id) {
            $src = wp_get_attachment_image_url($hero_id, 'semigallia-hero-1920');
            $srcset = wp_get_attachment_image_srcset($hero_id, 'semigallia-hero-1920');
            if (is_string($src) && $src !== '') {
                echo '<link rel="preload" as="image" href="' . esc_url($src) . '"';
                if (is_string($srcset) && $srcset !== '') {
                    echo ' imagesrcset="' . esc_attr($srcset) . '" imagesizes="100vw"';
                }
                echo ' fetchpriority="high">' . "\n";
            }
        }
    }

    if (function_exists('semigallia_loader_preview_request') && semigallia_loader_preview_request()) {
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
