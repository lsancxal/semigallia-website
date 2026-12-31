<?php
/**
 * Shared administration fields and screen-level notices.
 */

if (!defined('ABSPATH')) {
    exit;
}


/**
 * @param array<string, mixed> $group
 */
function semigallia_group_text(array $group, string $field, string $language, string $fallback): string
{
    if (!isset($group[$field]) || !is_array($group[$field]) || !isset($group[$field][$language])) {
        return $fallback;
    }

    $value = $group[$field][$language];

    return is_string($value) ? $value : $fallback;
}

/**
 * Value shown in an administration field.
 *
 * Saved settings are used after the first save. Before that, a Customizer value is kept if one exists.
 */
function semigallia_admin_value(string $group, string $field, string $language, string $default_key): string
{
    $stored = semigallia_content_option();
    if (isset($stored[$group]) && is_array($stored[$group])) {
        return semigallia_group_text($stored[$group], $field, $language, semigallia_content_default($default_key, $language));
    }

    $customized = get_theme_mod('semigallia_' . $default_key . '_' . $language, null);
    if (is_string($customized) && $customized !== '') {
        return $customized;
    }

    return semigallia_content_default($default_key, $language);
}


/**
 * Approved default for a content key and language.
 */
function semigallia_content_default(string $key, string $language): string
{
    $defaults = semigallia_content_defaults();
    if (!isset($defaults[$key][$language]) || !is_string($defaults[$key][$language])) {
        return '';
    }

    return $defaults[$key][$language];
}

/**
 * Administration label. Section headings name the language because each page stores both.
 */
function semigallia_admin_field_label(string $label, string $name, string $language): string
{
    if ($name !== 'title') {
        return $label;
    }

    return $label . ' (' . strtoupper($language) . ')';
}

/**
 * Cache-bust a plugin asset from its modification time.
 */
function semigallia_plugin_asset_version(string $relative_path): string
{
    $path = plugin_dir_path(SEMIGALLIA_CORE_FILE) . ltrim($relative_path, '/');
    $modified = is_file($path) ? filemtime($path) : false;

    return $modified ? (string) $modified : '0.1.0';
}

/**
 * Shared administration script. Picker screens load the Media Library first.
 */
function semigallia_enqueue_admin_script(bool $with_media = false): void
{
    $dependencies = array();
    if ($with_media) {
        wp_enqueue_media();
        $dependencies[] = 'media-editor';
    }

    wp_enqueue_script(
        'semigallia-admin',
        plugins_url('assets/admin.js', SEMIGALLIA_CORE_FILE),
        $dependencies,
        semigallia_plugin_asset_version('assets/admin.js'),
        true
    );
}

/**
 * Return to one Semigallia administration screen.
 *
 * @param array<string, string> $args
 */
function semigallia_admin_redirect(string $page, string $notice, array $args = array()): void
{
    $query = array_merge(
        array(
            'page' => $page,
            'semigallia_notice' => $notice,
        ),
        $args
    );
    wp_safe_redirect(add_query_arg($query, admin_url('admin.php')));
    exit;
}

/**
 * Two language columns with the same field order.
 *
 * @param array<string, array{0: string, 1: string, 2?: string}> $fields
 * @param callable(string, string): string $value_for
 */
function semigallia_render_language_fields(string $group, array $fields, callable $value_for, string $id_prefix): void
{
    ?>
    <div class="semigallia-languages">
        <?php foreach (array('lv' => 'Latviešu valoda', 'en' => 'Angļu valoda') as $language => $heading) : ?>
            <section class="semigallia-language">
                <h2><?php echo esc_html($heading); ?></h2>
                <table class="form-table" role="presentation">
                    <?php foreach ($fields as $name => $field) : ?>
                        <?php
                        $value = $value_for($name, $language);
                        $input_id = $id_prefix . '-' . $name . '-' . $language;
                        $count_id = isset($field[2]) ? $input_id . '-count' : '';
                        ?>
                        <tr>
                            <th scope="row"><label for="<?php echo esc_attr($input_id); ?>"><?php echo esc_html(semigallia_admin_field_label($field[0], $name, $language)); ?></label></th>
                            <td>
                                <?php if ($field[1] === 'textarea') : ?>
                                    <textarea name="<?php echo esc_attr($group); ?>[<?php echo esc_attr($name); ?>][<?php echo esc_attr($language); ?>]" id="<?php echo esc_attr($input_id); ?>" rows="5" class="large-text"<?php echo $count_id !== '' ? ' data-semigallia-count="' . esc_attr($count_id) . '"' : ''; ?>><?php echo esc_textarea($value); ?></textarea>
                                <?php else : ?>
                                    <input type="text" name="<?php echo esc_attr($group); ?>[<?php echo esc_attr($name); ?>][<?php echo esc_attr($language); ?>]" id="<?php echo esc_attr($input_id); ?>" value="<?php echo esc_attr($value); ?>" class="<?php echo $name === 'button_url' ? 'large-text' : 'regular-text'; ?>"<?php echo $count_id !== '' ? ' data-semigallia-count="' . esc_attr($count_id) . '"' : ''; ?>>
                                <?php endif; ?>
                                <?php if ($count_id !== '') : ?>
                                    <p class="description"><span id="<?php echo esc_attr($count_id); ?>">0</span> rakstzīmes. Ieteicamais garums: <?php echo esc_html($field[2]); ?>.</p>
                                <?php endif; ?>
                                <?php if ($name === 'button_url') : ?>
                                    <p class="description">Iekšēja saite, piemēram / vai /lapa, vai pilna http/https adrese.</p>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </section>
        <?php endforeach; ?>
    </div>
    <?php
}

/**
 * Success and validation messages for the current screen.
 *
 * @param array<string, array{0: string, 1: string}> $extra Notice key to type and message.
 */
function semigallia_admin_notices(array $extra = array()): void
{
    semigallia_render_image_admin_notice();

    if (!isset($_GET['semigallia_notice'])) {
        return;
    }

    $notice = sanitize_key(wp_unslash($_GET['semigallia_notice']));
    $messages = array_merge(
        array(
            'saved' => array('success', 'Izmaiņas ir saglabātas.'),
            'settings_saved' => array('success', 'Iestatījumi veiksmīgi saglabāti.'),
            'image_saved' => array('success', ''),
            'image' => array('error', ''),
            'optimize' => array('error', ''),
        ),
        $extra
    );
    if (!isset($messages[$notice])) {
        return;
    }

    if ($notice === 'image_saved') {
        semigallia_render_admin_notice(
            array(
                'type' => 'success',
                'title' => semigallia_image_admin_text('Attēls veiksmīgi saglabāts', 'Image saved successfully'),
                'description' => semigallia_image_admin_text('Attēls ir optimizēts un pieejams mājaslapā.', 'The image is optimized and available on the website.'),
            )
        );
        return;
    }

    if ($notice === 'image' || $notice === 'optimize') {
        return;
    }

    $type = $messages[$notice][0] === 'error' ? 'error' : 'success';
    semigallia_render_admin_notice_message($type, $messages[$notice][1]);
}

/**
 * Stored-dismissal URL for an image error notice.
 */
function semigallia_image_admin_error_dismiss_url(): string
{
    return wp_nonce_url(add_query_arg('semigallia_dismiss_image_error', '1'), 'semigallia_dismiss_image_error');
}

/**
 * Keep an actual image error visible until it is dismissed or resolved.
 */
function semigallia_render_image_admin_notice(): void
{
    if (isset($_GET['semigallia_dismiss_image_error']) && check_admin_referer('semigallia_dismiss_image_error')) {
        $ids = array(semigallia_hero_image_id(), semigallia_contacts_image_id(), semigallia_seo_image_id());
        foreach ($ids as $attachment_id) {
            if ($attachment_id > 0) {
                update_user_meta(get_current_user_id(), 'semigallia_image_error_dismissed_' . $attachment_id, '1');
            }
        }
        $posted = get_transient('semigallia_image_admin_notice_' . get_current_user_id());
        if (is_array($posted) && !empty($posted['attachment_id'])) {
            update_user_meta(get_current_user_id(), 'semigallia_image_error_dismissed_' . (int) $posted['attachment_id'], '1');
        }
        delete_transient('semigallia_image_admin_notice_' . get_current_user_id());
    }

    $notice = get_transient('semigallia_image_admin_notice_' . get_current_user_id());
    if (!is_array($notice)) {
        $hero_id = function_exists('semigallia_hero_image_id') ? semigallia_hero_image_id() : 0;
        $error = $hero_id > 0 ? semigallia_image_error($hero_id) : array();
        if ($error === array()) {
            return;
        }
        $notice = array_merge($error, array('attachment_id' => $hero_id, 'kind' => $error['kind'] ?? 'optimize'));
    }

    $attachment_id = isset($notice['attachment_id']) ? (int) $notice['attachment_id'] : 0;
    if ($attachment_id > 0 && get_user_meta(get_current_user_id(), 'semigallia_image_error_dismissed_' . $attachment_id, true) === '1') {
        return;
    }

    $kind = isset($notice['kind']) && is_string($notice['kind']) ? $notice['kind'] : 'optimize';
    $mapped = semigallia_image_admin_reason($notice['detail'] ?? ($notice['code'] ?? 'unknown'), isset($notice['code']) && is_string($notice['code']) ? $notice['code'] : 'unknown');
    $previous_kept = !empty($notice['previous_kept']);

    if ($kind === 'upload') {
        $body = $mapped['reason'];
        if ($previous_kept) {
            $body .= ' ' . semigallia_image_admin_text('Iepriekšējais attēls paliek vietnē.', 'The previous image remains on the website.');
        } else {
            $body .= ' ' . semigallia_image_admin_text('Attēls netika pievienots.', 'The image was not added.');
        }
        $descriptions = array($body);
        if ($mapped['next'] !== '') {
            $descriptions[] = $mapped['next'];
        }
        semigallia_render_admin_notice(
            array(
                'type' => 'error',
                'title' => semigallia_image_admin_text('Attēlu neizdevās augšupielādēt', 'The image could not be uploaded'),
                'descriptions' => $descriptions,
                'dismiss_url' => semigallia_image_admin_error_dismiss_url(),
            )
        );
        return;
    }

    if ($mapped['code'] === 'webp_encode') {
        semigallia_render_admin_notice(
            array(
                'type' => 'error',
                'title' => semigallia_image_admin_text('Attēlu neizdevās optimizēt', 'The image could not be optimized'),
                'description' => semigallia_image_admin_text(
                    'Attēls tika saglabāts, bet optimizācija neizdevās. WebP failu neizdevās izveidot. Vietnē paliek pašreizējais derīgais attēla fails.',
                    'The image was saved, but optimization failed. The WebP file could not be created. The website keeps the current valid image file.'
                ),
                'dismiss_url' => semigallia_image_admin_error_dismiss_url(),
            )
        );
        return;
    }

    $fallback = !empty($notice['fallback']);
    $body = semigallia_image_admin_text(
        'Attēls tika saglabāts, bet optimizācija neizdevās. ' . $mapped['reason'],
        'The image was saved, but optimization failed. ' . $mapped['reason']
    );
    $body .= ' ' . ($fallback
        ? semigallia_image_admin_text('Vietnē paliek pašreizējais derīgais attēla fails.', 'The website keeps the current valid image file.')
        : semigallia_image_admin_text('Vietne nerāda saites uz trūkstošiem failiem.', 'The website does not link to missing files.'));

    $descriptions = array($body);
    if ($mapped['next'] !== '') {
        $descriptions[] = $mapped['next'];
    }
    semigallia_render_admin_notice(
        array(
            'type' => 'error',
            'title' => semigallia_image_admin_text('Attēlu neizdevās optimizēt', 'The image could not be optimized'),
            'descriptions' => $descriptions,
            'dismiss_url' => semigallia_image_admin_error_dismiss_url(),
        )
    );
}

/**
 * Store the admin notice for the next screen.
 *
 * @param array<string, mixed> $notice
 */
function semigallia_store_image_admin_notice(array $notice): void
{
    set_transient('semigallia_image_admin_notice_' . get_current_user_id(), $notice, 10 * MINUTE_IN_SECONDS);
    if (!empty($notice['attachment_id'])) {
        delete_user_meta(get_current_user_id(), 'semigallia_image_error_dismissed_' . (int) $notice['attachment_id']);
    }
}

/**
 * Read a posted language pair.
 *
 * @param array<string, mixed> $source
 * @return array{lv: string, en: string}
 */
function semigallia_posted_pair(array $source, string $name, bool $multiline): array
{
    $pair = isset($source[$name]) && is_array($source[$name]) ? $source[$name] : array();
    $sanitize = $multiline ? 'sanitize_textarea_field' : 'sanitize_text_field';
    $values = array();

    foreach (array('lv', 'en') as $language) {
        $raw = $pair[$language] ?? '';
        $values[$language] = $sanitize(is_string($raw) ? $raw : '');
    }

    return $values;
}
