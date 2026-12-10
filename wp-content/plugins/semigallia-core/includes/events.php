<?php
/**
 * Events: a private post type, date validation, and the public selection.
 *
 * Dates are stored as Y-m-d. The editing screen accepts and displays DD:MM:YYYY.
 * Status is calculated from the WordPress timezone when the page is rendered.
 */

if (!defined('ABSPATH')) {
    exit;
}

const SEMIGALLIA_EVENT_TYPE = 'semigallia_event';

/**
 * Register the event record. It has no public URL.
 */
function semigallia_register_event_type(): void
{
    register_post_type(
        SEMIGALLIA_EVENT_TYPE,
        array(
            'labels' => array(
                'name' => 'Pasākumi',
                'singular_name' => 'Pasākums',
                'add_new' => 'Pievienot pasākumu',
                'add_new_item' => 'Pievienot pasākumu',
                'edit_item' => 'Labot pasākumu',
                'new_item' => 'Jauns pasākums',
                'view_item' => 'Skatīt pasākumu',
                'search_items' => 'Meklēt pasākumus',
                'not_found' => 'Pasākumu nav.',
                'not_found_in_trash' => 'Miskastē pasākumu nav.',
                'all_items' => 'Pasākumi',
                'menu_name' => 'Pasākumi',
                'item_published' => 'Pasākums ir publicēts.',
                'item_updated' => 'Pasākums ir saglabāts.',
            ),
            'public' => false,
            'publicly_queryable' => false,
            'exclude_from_search' => true,
            'show_ui' => true,
            'show_in_menu' => 'semigallia',
            'show_in_nav_menus' => false,
            'show_in_admin_bar' => false,
            'show_in_rest' => false,
            'has_archive' => false,
            'rewrite' => false,
            'query_var' => false,
            'supports' => array('title'),
            'capability_type' => array('semigallia_event', 'semigallia_events'),
            'map_meta_cap' => true,
            'capabilities' => array(
                'create_posts' => 'create_semigallia_events',
            ),
        )
    );
}
add_action('init', 'semigallia_register_event_type');

/**
 * Prompt for the Latvian event name in the title field.
 *
 * @param string  $text Placeholder.
 * @param WP_Post $post Post being edited.
 */
function semigallia_event_title_placeholder(string $text, $post): string
{
    if ($post instanceof WP_Post && $post->post_type === SEMIGALLIA_EVENT_TYPE) {
        return 'Pasākuma nosaukums (LV)';
    }

    return $text;
}
add_filter('enter_title_here', 'semigallia_event_title_placeholder', 10, 2);

/**
 * Full month name in the active site language, in uppercase.
 */
function semigallia_event_month_name(int $month, string $language): string
{
    $latvian = array(
        1 => 'janvāris',
        2 => 'februāris',
        3 => 'marts',
        4 => 'aprīlis',
        5 => 'maijs',
        6 => 'jūnijs',
        7 => 'jūlijs',
        8 => 'augusts',
        9 => 'septembris',
        10 => 'oktobris',
        11 => 'novembris',
        12 => 'decembris',
    );
    $english = array(
        1 => 'January',
        2 => 'February',
        3 => 'March',
        4 => 'April',
        5 => 'May',
        6 => 'June',
        7 => 'July',
        8 => 'August',
        9 => 'September',
        10 => 'October',
        11 => 'November',
        12 => 'December',
    );
    $names = $language === 'en' ? $english : $latvian;
    $name = $names[$month] ?? '';

    return $name === '' ? '' : mb_strtoupper($name, 'UTF-8');
}

/**
 * Today's calendar date in the WordPress timezone.
 */
function semigallia_event_today(): string
{
    return wp_date('Y-m-d');
}

/**
 * Stored Y-m-d value, or an empty string.
 */
function semigallia_event_meta_date(int $post_id, string $key): string
{
    $value = get_post_meta($post_id, $key, true);
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return '';
    }

    return $value;
}

/**
 * End date, falling back to the start date when the event lasts one day.
 */
function semigallia_event_effective_end(string $start, string $end): string
{
    return $end !== '' ? $end : $start;
}

/**
 * upcoming, current, or past. An incomplete record is upcoming only for admin display.
 */
function semigallia_event_timing(string $start, string $end, ?string $today = null): string
{
    if ($start === '') {
        return '';
    }

    $today = $today ?? semigallia_event_today();
    $effective_end = semigallia_event_effective_end($start, $end);
    if ($effective_end < $today) {
        return 'past';
    }
    if ($start <= $today) {
        return 'current';
    }

    return 'upcoming';
}

/**
 * Two display lines: day numbers, then full uppercase month names.
 *
 * @return array{days: string, months: string}
 */
function semigallia_event_date_lines(string $start, string $end, string $language): array
{
    $start_date = DateTimeImmutable::createFromFormat('!Y-m-d', $start);
    if (!$start_date instanceof DateTimeImmutable) {
        return array('days' => '', 'months' => '');
    }

    $effective = semigallia_event_effective_end($start, $end);
    $end_date = DateTimeImmutable::createFromFormat('!Y-m-d', $effective);
    if (!$end_date instanceof DateTimeImmutable) {
        $end_date = $start_date;
    }

    $start_day = $start_date->format('j');
    $end_day = $end_date->format('j');
    $start_month = semigallia_event_month_name((int) $start_date->format('n'), $language);
    $end_month = semigallia_event_month_name((int) $end_date->format('n'), $language);
    $same_month = $start_date->format('Y-m') === $end_date->format('Y-m');

    if ($start_date->format('Y-m-d') === $end_date->format('Y-m-d')) {
        return array(
            'days' => $start_day,
            'months' => $start_month,
        );
    }

    return array(
        'days' => $start_day . '–' . $end_day,
        'months' => $same_month ? $start_month : $start_month . ', ' . $end_month,
    );
}

/**
 * Published events that are happening now or still in the future.
 * Current events come first. Both groups follow the start date.
 *
 * @return WP_Post[]
 */
function semigallia_events_for_front(): array
{
    $posts = get_posts(
        array(
            'post_type' => SEMIGALLIA_EVENT_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'meta_key' => '_semigallia_event_start',
            'orderby' => 'meta_value',
            'order' => 'ASC',
            'no_found_rows' => true,
            'update_post_term_cache' => false,
        )
    );

    $today = semigallia_event_today();
    $current = array();
    $future = array();

    foreach ($posts as $post) {
        if (!$post instanceof WP_Post) {
            continue;
        }
        $start = semigallia_event_meta_date($post->ID, '_semigallia_event_start');
        $end = semigallia_event_meta_date($post->ID, '_semigallia_event_end');
        if ($start === '') {
            continue;
        }
        $timing = semigallia_event_timing($start, $end, $today);
        if ($timing === 'past') {
            continue;
        }
        if ($timing === 'current') {
            $current[] = $post;
        } else {
            $future[] = $post;
        }
    }

    return array_merge($current, $future);
}

/**
 * Event name for the active language. The other language is used only if this one is empty.
 */
function semigallia_event_name(int $post_id): string
{
    $language = function_exists('semigallia_current_language') ? semigallia_current_language() : 'lv';
    $latvian = get_the_title($post_id);
    $english = get_post_meta($post_id, '_semigallia_event_name_en', true);
    $english = is_string($english) ? $english : '';

    if ($language === 'en') {
        return $english !== '' ? $english : $latvian;
    }

    return $latvian !== '' ? $latvian : $english;
}

/**
 * Event place for the active language. The other language is used only if this one is empty.
 */
function semigallia_event_place(int $post_id): string
{
    $language = function_exists('semigallia_current_language') ? semigallia_current_language() : 'lv';
    $latvian = get_post_meta($post_id, '_semigallia_event_place_lv', true);
    $english = get_post_meta($post_id, '_semigallia_event_place_en', true);
    $latvian = is_string($latvian) ? $latvian : '';
    $english = is_string($english) ? $english : '';

    if ($language === 'en') {
        return $english !== '' ? $english : $latvian;
    }

    return $latvian !== '' ? $latvian : $english;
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
        <p>Pasākuma nosaukums latviski ir virsraksta lauks. Abi nosaukumi un abas norises vietas ir obligāti, lai pasākumu publicētu. Pagātnes datumus var saglabāt.</p>
        <div class="semigallia-languages">
            <div class="semigallia-language">
                <h2>Latviešu</h2>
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
        <div id="semigallia-event-errors" class="notice notice-error inline" hidden></div>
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

    echo '<div class="notice notice-error"><p>' . esc_html(implode(' ', array_map('strval', $notice))) . '</p></div>';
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
    if (!in_array($hook_suffix, array('post.php', 'post-new.php'), true)) {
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
        '0.4.0'
    );
    wp_enqueue_script(
        'semigallia-event-admin',
        plugins_url('assets/event-admin.js', SEMIGALLIA_CORE_FILE),
        array(),
        '0.4.0',
        true
    );
}
add_action('admin_enqueue_scripts', 'semigallia_event_admin_assets');
