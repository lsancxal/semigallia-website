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
    static $events = null;
    if (is_array($events)) {
        return $events;
    }

    $today = semigallia_event_today();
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
            'meta_query' => array(
                'relation' => 'OR',
                array(
                    'key' => '_semigallia_event_end',
                    'value' => $today,
                    'compare' => '>=',
                    'type' => 'DATE',
                ),
                array(
                    'relation' => 'AND',
                    array(
                        'relation' => 'OR',
                        array(
                            'key' => '_semigallia_event_end',
                            'compare' => 'NOT EXISTS',
                        ),
                        array(
                            'key' => '_semigallia_event_end',
                            'value' => '',
                            'compare' => '=',
                        ),
                    ),
                    array(
                        'key' => '_semigallia_event_start',
                        'value' => $today,
                        'compare' => '>=',
                        'type' => 'DATE',
                    ),
                ),
            ),
        )
    );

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

    $events = array_merge($current, $future);

    return $events;
}

/**
 * Event name for the active language. The other language is used only if this one is empty.
 */
function semigallia_event_name(int $post_id): string
{
    $language = semigallia_current_language();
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
    $language = semigallia_current_language();
    $latvian = get_post_meta($post_id, '_semigallia_event_place_lv', true);
    $english = get_post_meta($post_id, '_semigallia_event_place_en', true);
    $latvian = is_string($latvian) ? $latvian : '';
    $english = is_string($english) ? $english : '';

    if ($language === 'en') {
        return $english !== '' ? $english : $latvian;
    }

    return $latvian !== '' ? $latvian : $english;
}
