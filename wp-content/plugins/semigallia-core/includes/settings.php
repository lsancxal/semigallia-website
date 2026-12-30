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
function semigallia_site_settings(bool $reset = false): array
{
    static $settings = null;
    if ($reset) {
        $settings = null;

        return array();
    }
    if (is_array($settings)) {
        return $settings;
    }

    $stored = get_option('semigallia_site_settings', array());
    if (!is_array($stored)) {
        $stored = array();
    }

    $duration = isset($stored['loader_preview_duration']) ? (string) $stored['loader_preview_duration'] : '30';
    if (!array_key_exists($duration, semigallia_loader_preview_durations())) {
        $duration = '30';
    }

    $settings = array(
        'maintenance' => !empty($stored['maintenance']),
        'loader_preview' => !empty($stored['loader_preview']),
        'loader_preview_duration' => $duration,
        'back_to_top' => !array_key_exists('back_to_top', $stored) || !empty($stored['back_to_top']),
    );

    return $settings;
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
        <?php if ($maintenance) : ?>
            <div class="notice notice-warning">
                <p>Vietnes stāvoklis: <strong>Tehniskā apkope</strong></p>
            </div>
        <?php else : ?>
            <?php
            semigallia_render_admin_notice(
                array(
                    'type' => 'success',
                    'title' => 'Vietnes stāvoklis',
                    'description' => 'Pieejama',
                    'dismissible' => false,
                )
            );
            ?>
        <?php endif; ?>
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
            <?php
            semigallia_render_language_fields(
                'site',
                array(
                    'back_to_top' => array('Pogas “Atgriezties lapas sākumā” nosaukums', 'text'),
                    'loader_status' => array('Ielādes paziņojums', 'text'),
                ),
                static function (string $name, string $language): string {
                    $key = $name === 'back_to_top' ? 'back_to_top' : 'loader_status';

                    return semigallia_admin_value('site', $name, $language, $key);
                },
                'semigallia-site'
            );
            ?>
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
 * Keep only the known website settings from a submitted form.
 *
 * @param array<string, mixed> $posted
 * @param array<string, mixed> $stored
 * @return array<string, mixed>
 */
function semigallia_sanitize_site_settings(array $posted, array $stored): array
{
    $duration = isset($posted['loader_preview_duration']) ? (string) $posted['loader_preview_duration'] : '30';
    if (!array_key_exists($duration, semigallia_loader_preview_durations())) {
        $duration = '30';
    }

    $stored['maintenance'] = isset($posted['maintenance']) && (string) $posted['maintenance'] === '1';
    $stored['loader_preview'] = isset($posted['loader_preview']) && (string) $posted['loader_preview'] === '1';
    $stored['loader_preview_duration'] = $duration;
    $stored['back_to_top'] = isset($posted['back_to_top']) && (string) $posted['back_to_top'] === '1';

    return $stored;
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

    $stored = semigallia_sanitize_site_settings($posted, $stored);
    update_option('semigallia_site_settings', $stored, true);
    semigallia_site_settings(true);

    $labels = isset($_POST['site']) && is_array($_POST['site']) ? wp_unslash($_POST['site']) : array();
    semigallia_merge_content_group(
        'site',
        array(
            'back_to_top' => semigallia_posted_pair($labels, 'back_to_top', false),
            'loader_status' => semigallia_posted_pair($labels, 'loader_status', false),
        )
    );

    semigallia_admin_redirect('semigallia-settings', 'settings_saved');
}
add_action('admin_post_semigallia_save_site_settings', 'semigallia_save_site_settings');
