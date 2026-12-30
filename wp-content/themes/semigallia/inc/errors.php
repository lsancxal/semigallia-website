<?php
/**
 * Missing-page response and error-page assets.
 */

if (!defined('ABSPATH')) {
    exit;
}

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
        'semigallia-gallery',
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
    wp_dequeue_script('semigallia-gallery');
    wp_dequeue_script('semigallia-gallery-album');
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

    if (function_exists('is_random') && is_random()) {
        return;
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash((string) $_SERVER['REQUEST_URI']) : '/';
    $path = wp_parse_url($request_uri, PHP_URL_PATH);
    $path = is_string($path) ? trim(sanitize_text_field($path), '/') : '';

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
