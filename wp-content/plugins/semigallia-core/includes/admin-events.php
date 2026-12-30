<?php
/**
 * Event editing screen, publishing checks, and list columns.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Parse a DD:MM:YYYY value.
 *
 * @return array{ok: bool, empty: bool, value: string, error: string}
 */
function semigallia_parse_event_date(string $raw): array
{
    $raw = trim($raw);
    if ($raw === '') {
        return array(
            'ok' => true,
            'empty' => true,
            'value' => '',
            'error' => '',
        );
    }

    if (!preg_match('/^(\d{2}):(\d{2}):(\d{4})$/', $raw, $matches)) {
        return array(
            'ok' => false,
            'empty' => false,
            'value' => '',
            'error' => 'format',
        );
    }

    $day = (int) $matches[1];
    $month = (int) $matches[2];
    $year = (int) $matches[3];
    if (!checkdate($month, $day, $year)) {
        return array(
            'ok' => false,
            'empty' => false,
            'value' => '',
            'error' => 'calendar',
        );
    }

    return array(
        'ok' => true,
        'empty' => false,
        'value' => sprintf('%04d-%02d-%02d', $year, $month, $day),
        'error' => '',
    );
}

/**
 * Display a stored date as DD:MM:YYYY without shifting the calendar day.
 */
function semigallia_format_admin_date(string $iso): string
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $iso, $matches)) {
        return '';
    }

    return $matches[3] . ':' . $matches[2] . ':' . $matches[1];
}

/**
 * Event fields under the Latvian title.
 *
 * @param WP_Post $post Post being edited.
 */
function semigallia_event_meta_box($post): void
{
    if (!$post instanceof WP_Post) {
        return;
    }

    wp_nonce_field('semigallia_save_event', 'semigallia_event_nonce');
    $name_en = get_post_meta($post->ID, '_semigallia_event_name_en', true);
    $place_lv = get_post_meta($post->ID, '_semigallia_event_place_lv', true);
    $place_en = get_post_meta($post->ID, '_semigallia_event_place_en', true);
    $start = semigallia_format_admin_date(semigallia_event_meta_date($post->ID, '_semigallia_event_start'));
    $end = semigallia_format_admin_date(semigallia_event_meta_date($post->ID, '_semigallia_event_end'));
    ?>
    <div class="semigallia-admin" data-semigallia-event-dates>
        <p>Abi nosaukumi un abas norises vietas ir obligāti, lai pasākumu publicētu. Nosaukums latviešu valodā ir pasākuma virsraksts. Pagātnes datumus var saglabāt.</p>
        <div class="semigallia-languages">
            <div class="semigallia-language">
                <h2>Latviešu</h2>
                <p>
                    <label for="semigallia-event-name-lv"><strong>Pasākuma nosaukums (LV)</strong></label><br>
                    <input type="text" class="widefat" id="semigallia-event-name-lv" name="post_title" value="<?php echo esc_attr($post->post_status === 'auto-draft' ? '' : $post->post_title); ?>" autocomplete="off">
                </p>
                <p>
                    <label for="semigallia-event-place-lv"><strong>Norises vieta (LV)</strong></label><br>
                    <input type="text" class="widefat" id="semigallia-event-place-lv" name="semigallia_event_place_lv" value="<?php echo esc_attr(is_string($place_lv) ? $place_lv : ''); ?>">
                </p>
            </div>
            <div class="semigallia-language">
                <h2>English</h2>
                <p>
                    <label for="semigallia-event-name-en"><strong>Pasākuma nosaukums (EN)</strong></label><br>
                    <input type="text" class="widefat" id="semigallia-event-name-en" name="semigallia_event_name_en" value="<?php echo esc_attr(is_string($name_en) ? $name_en : ''); ?>">
                </p>
                <p>
                    <label for="semigallia-event-place-en"><strong>Norises vieta (EN)</strong></label><br>
                    <input type="text" class="widefat" id="semigallia-event-place-en" name="semigallia_event_place_en" value="<?php echo esc_attr(is_string($place_en) ? $place_en : ''); ?>">
                </p>
            </div>
        </div>
        <p>
            <label for="semigallia-event-start"><strong>Sākuma datums</strong></label><br>
            <input type="text" id="semigallia-event-start" name="semigallia_event_start" value="<?php echo esc_attr($start); ?>" inputmode="numeric" autocomplete="off" spellcheck="false" maxlength="10" placeholder="12:06:2027">
        </p>
        <p class="description">Ievadiet datumu formātā DD:MM:GGGG (piemēram, 12:06:2027).</p>
        <p>
            <label for="semigallia-event-end"><strong>Beigu datums</strong></label><br>
            <input type="text" id="semigallia-event-end" name="semigallia_event_end" value="<?php echo esc_attr($end); ?>" inputmode="numeric" autocomplete="off" spellcheck="false" maxlength="10" placeholder="12:06:2027">
        </p>
        <p class="description">Ievadiet datumu formātā DD:MM:GGGG (piemēram, 12:06:2027).</p>
        <p class="description">Ja pasākums ilgst vienu dienu, beigu datumu var nenorādīt.</p>
        <?php
        semigallia_render_admin_notice(
            array(
                'type' => 'error',
                'title' => '',
                'id' => 'semigallia-event-errors',
                'hidden' => true,
                'inline' => true,
            )
        );
        ?>
    </div>
    <?php
}

/**
 * Details box on the event editing screen.
 */
function semigallia_event_meta_boxes(): void
{
    add_meta_box(
        'semigallia-event-details',
        'Pasākuma dati',
        'semigallia_event_meta_box',
        SEMIGALLIA_EVENT_TYPE,
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'semigallia_event_meta_boxes');

/**
 * Stored fields are complete enough to publish, including a non-empty Latvian title.
 */
function semigallia_event_can_publish(int $post_id, string $title): bool
{
    if (trim(wp_strip_all_tags($title)) === '') {
        return false;
    }

    $name_en = get_post_meta($post_id, '_semigallia_event_name_en', true);
    $place_lv = get_post_meta($post_id, '_semigallia_event_place_lv', true);
    $place_en = get_post_meta($post_id, '_semigallia_event_place_en', true);

    return is_string($name_en) && trim($name_en) !== ''
        && is_string($place_lv) && trim($place_lv) !== ''
        && is_string($place_en) && trim($place_en) !== ''
        && semigallia_event_meta_date($post_id, '_semigallia_event_start') !== '';
}

/**
 * Validation messages for one save attempt.
 *
 * @return string[]
 */
function semigallia_event_request_errors(bool $publishing): array
{
    if (!isset($_POST['semigallia_event_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['semigallia_event_nonce'])), 'semigallia_save_event')) {
        return array();
    }

    $errors = array();
    $start = semigallia_parse_event_date(isset($_POST['semigallia_event_start']) ? sanitize_text_field(wp_unslash($_POST['semigallia_event_start'])) : '');
    $end = semigallia_parse_event_date(isset($_POST['semigallia_event_end']) ? sanitize_text_field(wp_unslash($_POST['semigallia_event_end'])) : '');

    if (!$start['ok'] && $start['error'] === 'format') {
        $errors[] = 'Sākuma datums nav formātā DD:MM:GGGG.';
    } elseif (!$start['ok']) {
        $errors[] = 'Sākuma datums kalendārā neeksistē.';
    }
    if (!$end['ok'] && $end['error'] === 'format') {
        $errors[] = 'Beigu datums nav formātā DD:MM:GGGG.';
    } elseif (!$end['ok']) {
        $errors[] = 'Beigu datums kalendārā neeksistē.';
    }
    if ($start['ok'] && !$start['empty'] && $end['ok'] && !$end['empty'] && $end['value'] < $start['value']) {
        $errors[] = 'Beigu datums nevar būt agrāks par sākuma datumu.';
    }

    if ($publishing) {
        $title = isset($_POST['post_title']) ? trim(sanitize_text_field(wp_unslash($_POST['post_title']))) : '';
        $name_en = isset($_POST['semigallia_event_name_en']) ? trim(sanitize_text_field(wp_unslash($_POST['semigallia_event_name_en']))) : '';
        $place_lv = isset($_POST['semigallia_event_place_lv']) ? trim(sanitize_text_field(wp_unslash($_POST['semigallia_event_place_lv']))) : '';
        $place_en = isset($_POST['semigallia_event_place_en']) ? trim(sanitize_text_field(wp_unslash($_POST['semigallia_event_place_en']))) : '';
        if ($title === '' || $name_en === '' || $place_lv === '' || $place_en === '' || !$start['ok'] || $start['empty']) {
            $errors[] = 'Pasākums netika publicēts, jo nav aizpildīti visi obligātie lauki.';
        }
    }

    return $errors;
}

/**
 * Keep an incomplete or invalid event as a draft.
 *
 * @param array<string, mixed> $data
 * @param array<string, mixed> $postarr
 * @return array<string, mixed>
 */
function semigallia_event_guard_status(array $data, array $postarr): array
{
    if (($data['post_type'] ?? '') !== SEMIGALLIA_EVENT_TYPE) {
        return $data;
    }
    if (($data['post_status'] ?? '') === 'auto-draft') {
        return $data;
    }
    $publishing = ($data['post_status'] ?? '') === 'publish';
    $nonce_ok = isset($_POST['semigallia_event_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['semigallia_event_nonce'])), 'semigallia_save_event');
    if (!$nonce_ok) {
        $action = isset($_REQUEST['action']) ? sanitize_key(wp_unslash($_REQUEST['action'])) : '';
        $editor_action = in_array($action, array('editpost', 'inline-save', 'bulk-edit'), true);
        $post_id = isset($postarr['ID']) ? (int) $postarr['ID'] : 0;
        if ($publishing && $editor_action && $post_id > 0 && !semigallia_event_can_publish($post_id, (string) ($data['post_title'] ?? ''))) {
            $data['post_status'] = 'draft';
            if (get_current_user_id()) {
                set_transient(
                    'semigallia_event_notice_' . get_current_user_id(),
                    array('Pasākums netika publicēts, jo nav aizpildīti visi obligātie lauki.'),
                    30
                );
            }
        }
        return $data;
    }

    $post_id = isset($postarr['ID']) ? (int) $postarr['ID'] : 0;
    $can_edit = $post_id > 0 ? current_user_can('edit_post', $post_id) : current_user_can('create_semigallia_events');
    if (!$can_edit) {
        return $data;
    }

    $errors = semigallia_event_request_errors($publishing);
    $GLOBALS['semigallia_event_errors'] = $errors;
    if ($errors !== array() && ($data['post_status'] ?? '') === 'publish') {
        $data['post_status'] = 'draft';
    }

    return $data;
}
add_filter('wp_insert_post_data', 'semigallia_event_guard_status', 10, 2);

/**
 * Store sanitized event fields. Invalid dates are not written.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post being saved.
 */
function semigallia_save_event(int $post_id, $post): void
{
    if (!$post instanceof WP_Post || $post->post_type !== SEMIGALLIA_EVENT_TYPE) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!isset($_POST['semigallia_event_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['semigallia_event_nonce'])), 'semigallia_save_event')) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $name_en = isset($_POST['semigallia_event_name_en']) ? sanitize_text_field(wp_unslash($_POST['semigallia_event_name_en'])) : '';
    $place_lv = isset($_POST['semigallia_event_place_lv']) ? sanitize_text_field(wp_unslash($_POST['semigallia_event_place_lv'])) : '';
    $place_en = isset($_POST['semigallia_event_place_en']) ? sanitize_text_field(wp_unslash($_POST['semigallia_event_place_en'])) : '';
    update_post_meta($post_id, '_semigallia_event_name_en', $name_en);
    update_post_meta($post_id, '_semigallia_event_place_lv', $place_lv);
    update_post_meta($post_id, '_semigallia_event_place_en', $place_en);

    $start = semigallia_parse_event_date(isset($_POST['semigallia_event_start']) ? sanitize_text_field(wp_unslash($_POST['semigallia_event_start'])) : '');
    $end = semigallia_parse_event_date(isset($_POST['semigallia_event_end']) ? sanitize_text_field(wp_unslash($_POST['semigallia_event_end'])) : '');
    $order_ok = !($start['ok'] && !$start['empty'] && $end['ok'] && !$end['empty'] && $end['value'] < $start['value']);

    if ($start['ok'] && $order_ok) {
        if ($start['empty']) {
            delete_post_meta($post_id, '_semigallia_event_start');
        } else {
            update_post_meta($post_id, '_semigallia_event_start', $start['value']);
        }
    }
    if ($end['ok'] && $order_ok) {
        if ($end['empty']) {
            delete_post_meta($post_id, '_semigallia_event_end');
        } else {
            update_post_meta($post_id, '_semigallia_event_end', $end['value']);
        }
    }

    $errors = isset($GLOBALS['semigallia_event_errors']) && is_array($GLOBALS['semigallia_event_errors'])
        ? $GLOBALS['semigallia_event_errors']
        : array();
    if ($errors !== array() && get_current_user_id()) {
        set_transient('semigallia_event_notice_' . get_current_user_id(), $errors, 30);
    }
}
add_action('save_post', 'semigallia_save_event', 10, 2);

/**
 * Show date and publishing errors after redirect.
 */
function semigallia_event_admin_notice(): void
{
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->post_type !== SEMIGALLIA_EVENT_TYPE) {
        return;
    }

    $notice = get_transient('semigallia_event_notice_' . get_current_user_id());
    if (!is_array($notice) || $notice === array()) {
        return;
    }
    delete_transient('semigallia_event_notice_' . get_current_user_id());

    $messages = array_values(array_filter(array_map('strval', $notice), static function (string $message): bool {
        return trim($message) !== '';
    }));
    if ($messages === array()) {
        return;
    }

    $title = array_shift($messages);
    semigallia_render_admin_notice(
        array(
            'type' => 'error',
            'title' => $title,
            'descriptions' => $messages,
        )
    );
}
add_action('admin_notices', 'semigallia_event_admin_notice');

/**
 * @param string[] $columns
 * @return string[]
 */
function semigallia_event_columns(array $columns): array
{
    $replacement = array();
    if (isset($columns['cb'])) {
        $replacement['cb'] = $columns['cb'];
    }
    $replacement['title'] = 'Pasākuma nosaukums';
    $replacement['semigallia_place'] = 'Norises vieta';
    $replacement['semigallia_start'] = 'Sākums';
    $replacement['semigallia_end'] = 'Beigas';
    $replacement['semigallia_publish'] = 'Publicēšana';
    $replacement['semigallia_timing'] = 'Statuss';

    return $replacement;
}
add_filter('manage_' . SEMIGALLIA_EVENT_TYPE . '_posts_columns', 'semigallia_event_columns');

/**
 * @param string $column Column key.
 * @param int    $post_id Post ID.
 */
function semigallia_event_column(string $column, int $post_id): void
{
    $start = semigallia_event_meta_date($post_id, '_semigallia_event_start');
    $end = semigallia_event_meta_date($post_id, '_semigallia_event_end');

    if ($column === 'semigallia_place') {
        $place = get_post_meta($post_id, '_semigallia_event_place_lv', true);
        echo esc_html(is_string($place) && trim($place) !== '' ? $place : '—');
        return;
    }
    if ($column === 'semigallia_start') {
        echo esc_html($start !== '' ? semigallia_format_admin_date($start) : '—');
        return;
    }
    if ($column === 'semigallia_end') {
        echo esc_html($end !== '' ? semigallia_format_admin_date($end) : '—');
        return;
    }
    if ($column === 'semigallia_publish') {
        $status = get_post_status($post_id);
        $labels = array(
            'publish' => 'Publicēts',
            'draft' => 'Melnraksts',
            'pending' => 'Gaida pārskatu',
            'private' => 'Privāts',
            'trash' => 'Miskaste',
        );
        echo esc_html($labels[$status] ?? (is_string($status) ? $status : '—'));
        return;
    }
    if ($column === 'semigallia_timing') {
        $timing = semigallia_event_timing($start, $end);
        $labels = array(
            'upcoming' => 'Gaidāms',
            'current' => 'Notiek šobrīd',
            'past' => 'Pagājis',
        );
        echo esc_html($labels[$timing] ?? '—');
    }
}
add_action('manage_' . SEMIGALLIA_EVENT_TYPE . '_posts_custom_column', 'semigallia_event_column', 10, 2);

/**
 * Date checks on the event editing screen.
 *
 * @param string $hook_suffix Current admin page.
 */
function semigallia_event_admin_assets(string $hook_suffix): void
{
    if (!in_array($hook_suffix, array('post.php', 'post-new.php', 'edit.php'), true)) {
        return;
    }

    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== SEMIGALLIA_EVENT_TYPE) {
        return;
    }

    wp_enqueue_style(
        'semigallia-admin',
        plugins_url('assets/admin.css', SEMIGALLIA_CORE_FILE),
        array(),
        semigallia_plugin_asset_version('assets/admin.css')
    );
    wp_enqueue_script(
        'semigallia-admin',
        plugins_url('assets/admin.js', SEMIGALLIA_CORE_FILE),
        array(),
        semigallia_plugin_asset_version('assets/admin.js'),
        true
    );

    if (!in_array($hook_suffix, array('post.php', 'post-new.php'), true)) {
        return;
    }

    wp_enqueue_script(
        'semigallia-event-admin',
        plugins_url('assets/event-admin.js', SEMIGALLIA_CORE_FILE),
        array(),
        semigallia_plugin_asset_version('assets/event-admin.js'),
        true
    );
}
add_action('admin_enqueue_scripts', 'semigallia_event_admin_assets');
