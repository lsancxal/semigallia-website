<?php
/**
 * Semigallia administration menu, sorting, and screen assets.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Top-level menu and the pages that are ready for a content manager.
 */
function semigallia_admin_menu(): void
{
    add_menu_page(
        'Semigallia',
        'Semigallia',
        'semigallia_manage_content',
        'semigallia',
        'semigallia_render_hero_page',
        'dashicons-flag',
        58
    );

    add_submenu_page(
        'semigallia',
        'Hero sadaļa',
        'Hero sadaļa',
        'semigallia_edit_hero',
        'semigallia',
        'semigallia_render_hero_page'
    );

    add_submenu_page(
        'semigallia',
        'Par Semigallia',
        'Par Semigallia',
        'semigallia_edit_about',
        'semigallia-about',
        'semigallia_render_about_page'
    );

    add_submenu_page(
        'semigallia',
        'Navigācija',
        'Navigācija',
        'semigallia_edit_navigation',
        'semigallia-navigation',
        'semigallia_render_navigation_page'
    );

    add_submenu_page(
        'semigallia',
        'Instagram',
        'Instagram',
        'semigallia_edit_instagram',
        'semigallia-instagram',
        'semigallia_render_instagram_page'
    );

    add_submenu_page(
        'semigallia',
        'Kontakti',
        'Kontakti',
        'semigallia_edit_contacts',
        'semigallia-contacts',
        'semigallia_render_contacts_page'
    );

    add_submenu_page(
        'semigallia',
        'Kļūdu lapas',
        'Kļūdu lapas',
        'manage_options',
        'semigallia-errors',
        'semigallia_render_error_pages_page'
    );

    add_submenu_page(
        'semigallia',
        'Mājaslapas iestatījumi',
        'Mājaslapas iestatījumi',
        'manage_options',
        'semigallia-settings',
        'semigallia_render_site_settings_page'
    );

    add_action('admin_menu', 'semigallia_sort_admin_submenu', PHP_INT_MAX);
}
add_action('admin_menu', 'semigallia_admin_menu');

/**
 * Latvian collation, or null when it cannot tell L and Ļ apart.
 *
 * @return Collator|null
 */
function semigallia_latvian_collator()
{
    static $resolved = false;
    static $collator = null;

    if ($resolved) {
        return $collator;
    }

    $resolved = true;
    if (!class_exists('Collator')) {
        return null;
    }

    $candidate = Collator::create('lv_LV');
    if (!$candidate instanceof Collator) {
        return null;
    }

    $candidate->setStrength(Collator::SECONDARY);
    $probe = $candidate->compare('Lūka', 'Ļoti');
    if ($probe === false || $probe >= 0) {
        return null;
    }

    $collator = $candidate;

    return $collator;
}

/**
 * Deterministic Latvian alphabet key used when intl collation is unavailable.
 */
function semigallia_latvian_sort_key(string $label): string
{
    $letters = array(
        'a', 'ā', 'b', 'c', 'č', 'd', 'e', 'ē', 'f', 'g', 'ģ', 'h', 'i', 'ī',
        'j', 'k', 'ķ', 'l', 'ļ', 'm', 'n', 'ņ', 'o', 'p', 'q', 'r', 's', 'š',
        't', 'u', 'ū', 'v', 'w', 'x', 'y', 'z', 'ž',
    );
    $codes = array();
    foreach ($letters as $index => $letter) {
        $codes[$letter] = sprintf('%02d', $index);
    }

    $label = mb_strtolower(wp_strip_all_tags($label), 'UTF-8');
    $characters = preg_split('//u', $label, -1, PREG_SPLIT_NO_EMPTY);
    if (!is_array($characters)) {
        return $label;
    }

    $key = '';
    foreach ($characters as $character) {
        if (isset($codes[$character])) {
            $key .= $codes[$character];
            continue;
        }
        if ($character === ' ') {
            $key .= '  ';
            continue;
        }
        if (preg_match('/^[0-9]$/', $character) === 1) {
            $key .= '.' . $character;
            continue;
        }
        $key .= '~' . $character;
    }

    return $key;
}

/**
 * Compare two visible menu labels in Latvian alphabetical order.
 */
function semigallia_latvian_compare(string $left, string $right): int
{
    $collator = semigallia_latvian_collator();
    if (is_object($collator)) {
        $result = $collator->compare($left, $right);
        if ($result !== false) {
            return $result;
        }
    }

    return strcmp(semigallia_latvian_sort_key($left), semigallia_latvian_sort_key($right));
}

/**
 * Sort the Semigallia submenu after every item has been registered.
 *
 * Only this submenu is reordered. Item contents and the top-level menu stay as registered.
 */
function semigallia_sort_admin_submenu(): void
{
    global $submenu;

    if (!isset($submenu['semigallia']) || !is_array($submenu['semigallia'])) {
        return;
    }

    $indexed = array();
    $position = 0;
    foreach ($submenu['semigallia'] as $item) {
        $indexed[] = array(
            'item' => $item,
            'position' => $position,
        );
        $position++;
    }

    usort(
        $indexed,
        static function (array $left, array $right): int {
            $left_label = isset($left['item'][0]) ? wp_strip_all_tags((string) $left['item'][0]) : '';
            $right_label = isset($right['item'][0]) ? wp_strip_all_tags((string) $right['item'][0]) : '';
            $compared = semigallia_latvian_compare($left_label, $right_label);
            if ($compared !== 0) {
                return $compared;
            }

            return $left['position'] <=> $right['position'];
        }
    );

    $submenu['semigallia'] = array_map(
        static function (array $entry) {
            return $entry['item'];
        },
        $indexed
    );
}

/**
 * Media Library and the small admin script, only on Semigallia screens.
 *
 * @param string $hook_suffix Current admin page.
 */
function semigallia_admin_assets(string $hook_suffix): void
{
    if (!in_array($hook_suffix, array('toplevel_page_semigallia', 'semigallia_page_semigallia-about', 'semigallia_page_semigallia-navigation', 'semigallia_page_semigallia-instagram', 'semigallia_page_semigallia-contacts', 'semigallia_page_semigallia-errors', 'semigallia_page_semigallia-settings', 'semigallia_page_semigallia-seo', 'semigallia_page_semigallia-member-fixtures'), true)) {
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

    if (!in_array($hook_suffix, array('toplevel_page_semigallia', 'semigallia_page_semigallia-contacts', 'semigallia_page_semigallia-seo'), true)) {
        return;
    }

    wp_enqueue_media();
}
add_action('admin_enqueue_scripts', 'semigallia_admin_assets');

/**
 * Stop a request that lacks the required capability.
 */
function semigallia_require_cap(string $capability): void
{
    if (!current_user_can($capability)) {
        wp_die(
            esc_html('Jums nav atļauts pārvaldīt šo Semigallia saturu.'),
            esc_html('Pieeja liegta'),
            array('response' => 403)
        );
    }
}
