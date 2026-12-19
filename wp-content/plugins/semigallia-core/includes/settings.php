<?php
/**
 * Website-wide settings, including maintenance mode.
 *
 * Homepage section visibility stays with each section in semigallia_content.
 * Further site-wide settings belong in this option and on the Mājaslapas iestatījumi screen.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Allowed loader-preview durations. "until" stays up until Escape or leaving the page.
 *
 * @return array<string, string>
 */
function semigallia_loader_preview_durations(): array
{
    return array(
        '10' => '10 sekundes',
        '30' => '30 sekundes',
        '60' => '60 sekundes',
        'until' => 'Līdz lapas aizvēršanai vai testa pārtraukšanai',
    );
}

/**
 * Saved website settings with defaults for keys that have never been stored.
 *
 * @return array{maintenance: bool, loader_preview: bool, loader_preview_duration: string, back_to_top: bool}
 */
function semigallia_site_settings(): array
{
    $stored = get_option('semigallia_site_settings', array());
    if (!is_array($stored)) {
        $stored = array();
    }

    $duration = isset($stored['loader_preview_duration']) ? (string) $stored['loader_preview_duration'] : '30';
    if (!array_key_exists($duration, semigallia_loader_preview_durations())) {
        $duration = '30';
    }

    return array(
        'maintenance' => !empty($stored['maintenance']),
        'loader_preview' => !empty($stored['loader_preview']),
        'loader_preview_duration' => $duration,
        'back_to_top' => !array_key_exists('back_to_top', $stored) || !empty($stored['back_to_top']),
    );
}

/**
 * Whether the homepage shows the back to top button. A missing setting stays on.
 */
function semigallia_back_to_top_enabled(): bool
{
    return semigallia_site_settings()['back_to_top'];
}

/**
 * Whether public visitors should see the maintenance page.
 */
function semigallia_maintenance_enabled(): bool
{
    return semigallia_site_settings()['maintenance'];
}

/**
 * Whether an administrator has asked to hold the homepage loader.
 */
function semigallia_loader_preview_enabled(): bool
{
    return semigallia_site_settings()['loader_preview'];
}

/**
 * Saved preview duration key.
 */
function semigallia_loader_preview_duration(): string
{
    return semigallia_site_settings()['loader_preview_duration'];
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
    if (function_exists('semigallia_vary_language_cache')) {
        semigallia_vary_language_cache();
    }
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

/**
 * Website settings screen.
 */
function semigallia_render_site_settings_page(): void
{
    semigallia_require_cap('manage_options');

    $settings = semigallia_site_settings();
    $maintenance = $settings['maintenance'];
    $loader_preview = $settings['loader_preview'];
    $loader_duration = $settings['loader_preview_duration'];
    $back_to_top = $settings['back_to_top'];
    ?>
    <div class="wrap semigallia-admin">
        <h1>Mājaslapas iestatījumi</h1>
        <p>Šeit tiek pārvaldīti visas mājaslapas iestatījumi.</p>
        <?php semigallia_admin_notices(); ?>
        <div class="notice <?php echo $maintenance ? 'notice-warning' : 'notice-success'; ?>">
            <p>Vietnes stāvoklis: <strong><?php echo esc_html($maintenance ? 'Tehniskā apkope' : 'Pieejama'); ?></strong></p>
        </div>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_save_site_settings', 'semigallia_site_settings_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_save_site_settings">
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">Tehniskās apkopes režīms</th>
                    <td>
                        <input type="hidden" name="semigallia_site[maintenance]" value="0">
                        <label for="semigallia-maintenance">
                            <input type="checkbox" name="semigallia_site[maintenance]" id="semigallia-maintenance" value="1" <?php checked($maintenance); ?>>
                            Tehniskās apkopes režīms
                        </label>
                        <p class="description">Ieslēdzot šo režīmu, mājaslapas apmeklētājiem tiks rādīta 503 lapa.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Poga atgriešanai lapas sākumā</th>
                    <td>
                        <input type="hidden" name="semigallia_site[back_to_top]" value="0">
                        <label for="semigallia-back-to-top">
                            <input type="checkbox" name="semigallia_site[back_to_top]" id="semigallia-back-to-top" value="1" <?php checked($back_to_top); ?>>
                            Rādīt pogu atgriešanai lapas sākumā
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Ielādes animācijas testa režīms</th>
                    <td>
                        <input type="hidden" name="semigallia_site[loader_preview]" value="0">
                        <label for="semigallia-loader-preview">
                            <input type="checkbox" name="semigallia_site[loader_preview]" id="semigallia-loader-preview" value="1" <?php checked($loader_preview); ?>>
                            Ielādes animācijas testa režīms
                        </label>
                        <p class="description">Piespiedu kārtā parāda ielādes animāciju administratoriem.</p>
                    </td>
                </tr>
                <tr id="semigallia-loader-duration-row" <?php echo $loader_preview ? '' : 'hidden'; ?>>
                    <th scope="row"><label for="semigallia-loader-duration">Animācijas rādīšanas ilgums</label></th>
                    <td>
                        <select name="semigallia_site[loader_preview_duration]" id="semigallia-loader-duration">
                            <?php foreach (semigallia_loader_preview_durations() as $value => $label) : ?>
                                <option value="<?php echo esc_attr($value); ?>" <?php selected($loader_duration, $value); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
            </table>
            <?php submit_button('Saglabāt iestatījumus'); ?>
        </form>
        <script>
        (function () {
            var toggle = document.getElementById("semigallia-loader-preview");
            var row = document.getElementById("semigallia-loader-duration-row");

            if (!toggle || !row) {
                return;
            }

            toggle.addEventListener("change", function () {
                row.hidden = !toggle.checked;
            });
        }());
        </script>
    </div>
    <?php
}

/**
 * Save website settings. Only known keys are changed.
 */
function semigallia_save_site_settings(): void
{
    semigallia_require_cap('manage_options');
    check_admin_referer('semigallia_save_site_settings', 'semigallia_site_settings_nonce');

    $posted = isset($_POST['semigallia_site']) && is_array($_POST['semigallia_site'])
        ? wp_unslash($_POST['semigallia_site'])
        : array();
    $stored = get_option('semigallia_site_settings', array());
    if (!is_array($stored)) {
        $stored = array();
    }

    $duration = isset($posted['loader_preview_duration']) ? (string) $posted['loader_preview_duration'] : '30';
    if (!array_key_exists($duration, semigallia_loader_preview_durations())) {
        $duration = '30';
    }

    $stored['maintenance'] = isset($posted['maintenance']) && (string) $posted['maintenance'] === '1';
    $stored['loader_preview'] = isset($posted['loader_preview']) && (string) $posted['loader_preview'] === '1';
    $stored['loader_preview_duration'] = $duration;
    $stored['back_to_top'] = isset($posted['back_to_top']) && (string) $posted['back_to_top'] === '1';
    update_option('semigallia_site_settings', $stored, true);
    wp_cache_flush();

    wp_safe_redirect(
        add_query_arg(
            array(
                'page' => 'semigallia-settings',
                'semigallia_notice' => 'saved',
            ),
            admin_url('admin.php')
        )
    );
    exit;
}
add_action('admin_post_semigallia_save_site_settings', 'semigallia_save_site_settings');
