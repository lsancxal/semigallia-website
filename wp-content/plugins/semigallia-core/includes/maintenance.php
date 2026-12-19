<?php
/**
 * Maintenance mode, loader preview, and the public 503 response.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The homepage response that should force the loader for this administrator.
 */
function semigallia_loader_preview_request(): bool
{
    if (is_admin() || wp_doing_ajax() || wp_doing_cron() || is_404()) {
        return false;
    }

    if (!is_front_page() || !semigallia_loader_preview_enabled()) {
        return false;
    }

    return is_user_logged_in() && current_user_can('manage_options');
}

/**
 * Keep an administrator preview page out of shared caches.
 */
function semigallia_loader_preview_headers(): void
{
    if (!semigallia_loader_preview_request()) {
        return;
    }

    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }

    nocache_headers();
    header('Cache-Control: no-cache, must-revalidate, max-age=0, no-store, private');
    header('Vary: Cookie', false);
}
add_action('send_headers', 'semigallia_loader_preview_headers');

/**
 * Administrators, login, and internal admin requests stay available.
 */
function semigallia_maintenance_bypassed(): bool
{
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return true;
    }

    if (is_user_logged_in() && current_user_can('manage_options')) {
        return true;
    }

    $script = isset($_SERVER['SCRIPT_NAME']) ? basename((string) wp_unslash($_SERVER['SCRIPT_NAME'])) : '';

    return in_array($script, array('wp-login.php', 'wp-cron.php'), true);
}

/**
 * Show the existing static 503 page without changing the requested address.
 */
function semigallia_serve_maintenance_page(): void
{
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }

    status_header(503);
    nocache_headers();
    header('Cache-Control: no-cache, must-revalidate, max-age=0, no-store, private');
    semigallia_vary_language_cache();
    header('Retry-After: ' . HOUR_IN_SECONDS);
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Robots-Tag: noindex, nofollow');

    $file = semigallia_error_page_503_file();
    if (is_string($file) && is_readable($file)) {
        readfile($file);
        exit;
    }

    echo '<!DOCTYPE html><html lang="lv"><head><meta charset="utf-8"><title>503 — Semigallia</title></head><body><p>Šobrīd esam darbnīcā</p></body></html>';
    exit;
}

/**
 * Replace the public response while maintenance mode is on.
 */
function semigallia_maintenance_template(): void
{
    if (!semigallia_maintenance_enabled() || semigallia_maintenance_bypassed()) {
        return;
    }

    semigallia_serve_maintenance_page();
}
add_action('template_redirect', 'semigallia_maintenance_template', 0);

/**
 * Keep the public REST API from exposing the site during maintenance.
 *
 * @param WP_Error|null|true $result Existing authentication result.
 * @return WP_Error|null|true
 */
function semigallia_maintenance_rest($result)
{
    if ($result instanceof WP_Error || !semigallia_maintenance_enabled()) {
        return $result;
    }

    if (is_user_logged_in() && current_user_can('manage_options')) {
        return $result;
    }

    return new WP_Error(
        'semigallia_maintenance',
        'Tehniskā apkope',
        array('status' => 503)
    );
}
add_filter('rest_authentication_errors', 'semigallia_maintenance_rest');

/**
 * Keep REST maintenance responses from being cached.
 *
 * @param WP_HTTP_Response|WP_Error|mixed $response REST dispatch result.
 * @return WP_HTTP_Response|WP_Error|mixed
 */
function semigallia_maintenance_rest_response($response)
{
    if (!$response instanceof WP_REST_Response || $response->get_status() !== 503) {
        return $response;
    }

    $data = $response->get_data();
    if (!is_array($data) || ($data['code'] ?? '') !== 'semigallia_maintenance') {
        return $response;
    }

    $response->header('Retry-After', (string) HOUR_IN_SECONDS);
    $response->header('Cache-Control', 'no-cache, must-revalidate, max-age=0, no-store, private');

    return $response;
}
add_filter('rest_post_dispatch', 'semigallia_maintenance_rest_response');
