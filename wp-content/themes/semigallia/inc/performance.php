<?php
/**
 * Front-page delivery: one critical stylesheet, one deferred bundle,
 * and jQuery only when a public script still needs it.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Theme file URL, with a modification query and an optional root-relative path.
 */
function semigallia_versioned_theme_url(string $relative_path, bool $root_relative = false): string
{
    $relative_path = '/' . ltrim($relative_path, '/');
    $path = get_theme_file_path($relative_path);
    $url = get_theme_file_uri($relative_path);
    if ($root_relative) {
        $parsed = wp_parse_url($url, PHP_URL_PATH);
        $url = is_string($parsed) ? $parsed : $url;
    }
    if (is_string($path) && is_file($path)) {
        $url .= '?ver=' . (string) filemtime($path);
    }

    return $url;
}

/**
 * Logo widths written from logo.png. 132 and 198 cover the 66px header at 2x and 3x.
 *
 * @return array<int, int>
 */
function semigallia_logo_variant_widths(): array
{
    return array(80, 132, 160, 198, 320);
}

/**
 * WebP logo candidates. The 320px PNG remains the fallback image.
 *
 * @return array<int, string> Width to public URL.
 */
function semigallia_logo_srcset_parts(bool $root_relative = false): array
{
    $parts = array();
    foreach (semigallia_logo_variant_widths() as $width) {
        $relative = '/assets/images/logo-' . $width . '.webp';
        $path = get_theme_file_path($relative);
        if (!is_string($path) || !is_readable($path)) {
            continue;
        }
        $parts[] = semigallia_versioned_theme_url($relative, $root_relative) . ' ' . $width . 'w';
    }

    return $parts;
}

/**
 * Full-bleed Hero photograph. Mobile, tablet, and desktop frames all span the viewport.
 * Cover crops are width-limited for the current 3:2 mobile frame and the wide desktop frame,
 * so the selected candidate follows the viewport width and device pixel ratio.
 */
function semigallia_hero_image_sizes(): string
{
    return '100vw';
}

/**
 * Srcset from the registered Hero widths that exist on the attachment.
 */
function semigallia_hero_image_srcset(int $attachment_id): string
{
    if ($attachment_id <= 0) {
        return '';
    }

    $parts = array();
    $widths = function_exists('semigallia_hero_variant_widths')
        ? semigallia_hero_variant_widths()
        : array(480, 640, 768, 1280, 1920);

    $metadata = wp_get_attachment_metadata($attachment_id);
    $sizes = is_array($metadata) && isset($metadata['sizes']) && is_array($metadata['sizes']) ? $metadata['sizes'] : array();

    foreach ($widths as $width) {
        $size_name = 'semigallia-hero-' . (int) $width;
        if (empty($sizes[$size_name]['file']) || empty($sizes[$size_name]['width'])) {
            continue;
        }
        $src = function_exists('semigallia_hero_variant_image_src')
            ? semigallia_hero_variant_image_src($attachment_id, $size_name)
            : wp_get_attachment_image_src($attachment_id, $size_name);
        if (!is_array($src) || empty($src[0]) || empty($src[1])) {
            continue;
        }
        if ((int) $src[1] !== (int) $sizes[$size_name]['width']) {
            continue;
        }
        $parts[(int) $src[1]] = $src[0] . ' ' . (int) $src[1] . 'w';
    }

    if ($parts === array()) {
        $fallback = wp_get_attachment_image_srcset($attachment_id, 'semigallia-hero-1920');

        return is_string($fallback) ? $fallback : '';
    }

    ksort($parts);

    return implode(', ', $parts);
}

/**
 * Rendered logo size for each placement.
 */
function semigallia_logo_sizes(string $class): string
{
    if ($class === 'error-page__logo') {
        return '116px';
    }

    if ($class === 'semigallia-loader__logo') {
        return '(min-width: 1100px) 136px, 96px';
    }

    return '(min-width: 1100px) 70px, 66px';
}

/**
 * Combine source files into one stylesheet next to them in css/build.
 * Relative URLs gain one extra directory level. Returns the theme-relative path.
 *
 * @param string[] $filenames Files in assets/css, in cascade order.
 */
function semigallia_style_bundle_path(string $name, array $filenames): string
{
    $directory = get_template_directory() . '/assets/css';
    $build = $directory . '/build';
    $stamp = array();
    $sources = array();

    foreach ($filenames as $filename) {
        $path = $directory . '/' . $filename;
        if (!is_file($path)) {
            continue;
        }
        $stamp[] = $filename . ':' . (string) filemtime($path);
        $sources[] = $filename;
    }

    if ($sources === array()) {
        return '';
    }

    if (!wp_mkdir_p($build)) {
        return '';
    }

    $hash = substr(md5(implode('|', $stamp)), 0, 12);
    $filename = $name . '-' . $hash . '.css';
    $target = $build . '/' . $filename;
    if (is_file($target)) {
        return '/assets/css/build/' . $filename;
    }

    $css = array();
    foreach ($sources as $source_name) {
        $contents = file_get_contents($directory . '/' . $source_name);
        if (!is_string($contents)) {
            continue;
        }
        $contents = preg_replace('/url\((["\']?)\.\.\//', 'url($1../../', $contents);
        $css[] = '/* ' . $source_name . " */\n" . (is_string($contents) ? $contents : '');
    }

    if ($css === array() || file_put_contents($target, implode("\n", $css)) === false) {
        return '';
    }

    foreach (glob($build . '/' . $name . '-*.css') ?: array() as $old) {
        if ($old !== $target && is_file($old)) {
            unlink($old);
        }
    }

    return '/assets/css/build/' . $filename;
}

/**
 * Above-the-fold files, then the sections that are actually rendered.
 *
 * @return array{critical: string[], deferred: string[]}
 */
function semigallia_front_style_files(): array
{
    $enabled = static function (string $section): bool {
        return semigallia_section_enabled($section);
    };

    $critical = array('base.css', 'header.css');
    if ($enabled('hero')) {
        $critical[] = 'hero.css';
    }
    $critical[] = 'loader.css';
    if (semigallia_back_to_top_enabled()) {
        $critical[] = 'back-to-top.css';
    }

    $deferred = array();
    if ($enabled('about')) {
        $deferred[] = 'about.css';
    }

    $members = $enabled('members');
    $events = $enabled('events');
    $gallery = function_exists('semigallia_gallery_visible') && semigallia_gallery_visible();
    $instagram = $enabled('instagram');
    if ($members || $events || $gallery || $instagram) {
        $deferred[] = 'toggle.css';
    }
    if ($members) {
        $deferred[] = 'members.css';
    }
    if ($events) {
        $deferred[] = 'events.css';
    }
    if ($gallery) {
        $deferred[] = 'gallery.css';
    }
    if ($instagram) {
        $deferred[] = 'instagram.css';
    }
    if (semigallia_sponsors_visible()) {
        $deferred[] = 'sponsors.css';
    }
    if ($enabled('contacts')) {
        $deferred[] = 'contacts.css';
    }

    return array(
        'critical' => $critical,
        'deferred' => $deferred,
    );
}

/**
 * Replace the separate front-page styles with two bundles.
 * Returns false when the build directory cannot be written, so the caller
 * can keep the separate stylesheets.
 */
function semigallia_enqueue_front_bundles(): bool
{
    if (!is_front_page() || is_404()) {
        return false;
    }

    $files = semigallia_front_style_files();
    $critical = semigallia_style_bundle_path('critical', $files['critical']);
    if ($critical === '') {
        return false;
    }

    wp_enqueue_style(
        'semigallia-critical',
        get_theme_file_uri($critical),
        array(),
        semigallia_asset_version($critical)
    );

    $deferred = semigallia_style_bundle_path('deferred', $files['deferred']);
    if ($deferred !== '') {
        wp_enqueue_style(
            'semigallia-deferred',
            get_theme_file_uri($deferred),
            array('semigallia-critical'),
            semigallia_asset_version($deferred)
        );
    }

    return true;
}

/**
 * Below-fold and Smash Balloon styles download immediately but do not block
 * the first paint. The noscript copy keeps the page styled without JavaScript.
 *
 * @param string $html Printed link tag.
 */
function semigallia_defer_style_tag(string $html, string $handle): string
{
    $deferred = array('semigallia-deferred', 'sbi_styles', 'sbi-tokens-local');
    if (!is_front_page() || !in_array($handle, $deferred, true)) {
        return $html;
    }

    $async = $html;
    if (str_contains($html, "media='all'")) {
        $async = str_replace("media='all'", "media='print' onload=\"this.media='all'\"", $html);
    } elseif (str_contains($html, 'media="all"')) {
        $async = str_replace('media="all"', 'media="print" onload="this.media=\'all\'"', $html);
    } else {
        $async = str_replace("rel='stylesheet'", "rel='stylesheet' media='print' onload=\"this.media='all'\"", $html);
    }

    return $async . '<noscript>' . $html . '</noscript>';
}
add_filter('style_loader_tag', 'semigallia_defer_style_tag', 10, 2);

/**
 * Whether a queued script, other than jQuery itself, depends on jQuery.
 */
function semigallia_script_needs_jquery(string $handle, array &$seen = array()): bool
{
    global $wp_scripts;

    if (isset($seen[$handle]) || !$wp_scripts instanceof WP_Scripts) {
        return false;
    }
    $seen[$handle] = true;
    $script = $wp_scripts->registered[$handle] ?? null;
    if (!$script instanceof _WP_Dependency) {
        return false;
    }

    foreach ($script->deps as $dependency) {
        if (!is_string($dependency)) {
            continue;
        }
        if ($dependency === 'jquery' || $dependency === 'jquery-core') {
            return true;
        }
        if (semigallia_script_needs_jquery($dependency, $seen)) {
            return true;
        }
    }

    return false;
}

/**
 * Drop jQuery when the public page no longer has a dependent script.
 * A real Smash Balloon feed keeps jQuery and moves it to the footer.
 */
function semigallia_trim_public_jquery(): void
{
    if (is_admin()) {
        return;
    }

    $feed = semigallia_instagram_feed_html();
    $instagram = semigallia_section_enabled('instagram');
    if (!$instagram || $feed === '') {
        wp_dequeue_script('sbi_scripts');
        wp_dequeue_script('sbi-scripts');
        wp_dequeue_style('sbi_styles');
        wp_dequeue_style('sbi-tokens-local');
    }

    global $wp_scripts;
    if (!$wp_scripts instanceof WP_Scripts) {
        return;
    }

    $needed = false;
    foreach ($wp_scripts->queue as $handle) {
        if (!is_string($handle) || $handle === 'jquery' || $handle === 'jquery-core' || $handle === 'jquery-migrate') {
            continue;
        }
        $seen = array();
        if (semigallia_script_needs_jquery($handle, $seen)) {
            $needed = true;
            break;
        }
    }

    if (!$needed) {
        wp_dequeue_script('jquery');
        wp_dequeue_script('jquery-core');
        wp_dequeue_script('jquery-migrate');

        return;
    }

    foreach (array('jquery', 'jquery-core', 'jquery-migrate', 'sbi_scripts') as $handle) {
        if (isset($wp_scripts->registered[$handle])) {
            $wp_scripts->add_data($handle, 'group', 1);
        }
    }
}
add_action('wp_enqueue_scripts', 'semigallia_trim_public_jquery', 1001);
