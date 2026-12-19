<?php
/**
 * Shared administration fields and notices.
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
 * @param array<string, array{0: string, 1: string}> $extra Notice key to CSS class and message.
 */
function semigallia_admin_notices(array $extra = array()): void
{
    if (!isset($_GET['semigallia_notice'])) {
        return;
    }

    $notice = sanitize_key(wp_unslash($_GET['semigallia_notice']));
    $messages = array_merge(
        array(
            'saved' => array('notice-success', 'Izmaiņas ir saglabātas.'),
            'image' => array('notice-error', 'Izvēlētais fails nav derīgs attēls. Teksts ir saglabāts, bet attēls nav nomainīts.'),
            'webp' => array('notice-warning', 'Hero attēls ir saglabāts, bet WebP variantus neizdevās izveidot. Vietnē paliek iepriekšējais attēla formāts, un saites uz tukšiem failiem nav pievienotas.'),
        ),
        $extra
    );
    if (!isset($messages[$notice])) {
        return;
    }

    echo '<div class="notice ' . esc_attr($messages[$notice][0]) . ' is-dismissible"><p>' . esc_html($messages[$notice][1]) . '</p></div>';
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
