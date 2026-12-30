<?php
/**
 * Primary menu setup and translated labels.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Menu keys in display order.
 *
 * @return string[]
 */
function semigallia_nav_keys(): array
{
    return array('home', 'about', 'members', 'gallery', 'events', 'instagram', 'sponsors', 'contact');
}

/**
 * Create the primary menu once, when the location is empty.
 */
function semigallia_seed_primary_menu(): void
{
    if (get_option('semigallia_menu_seeded')) {
        return;
    }

    $locations = get_theme_mod('nav_menu_locations', array());
    if (!empty($locations['primary'])) {
        update_option('semigallia_menu_seeded', 1);
        return;
    }

    $menu_id = wp_create_nav_menu('Primary');
    if (is_wp_error($menu_id)) {
        return;
    }

    $anchors = array(
        'home' => home_url('/'),
        'about' => home_url('/#par-mums'),
        'members' => home_url('/#biedri'),
        'gallery' => home_url('/#galerija'),
        'events' => home_url('/#events'),
        'instagram' => home_url('/#instagram'),
        'sponsors' => home_url('/#draugi'),
        'contact' => home_url('/#kontakti'),
    );

    foreach (semigallia_nav_keys() as $key) {
        $item_id = wp_update_nav_menu_item(
            $menu_id,
            0,
            array(
                'menu-item-title' => semigallia_content_defaults()['nav_' . $key]['lv'],
                'menu-item-url' => $anchors[$key],
                'menu-item-status' => 'publish',
            )
        );
        if (!is_wp_error($item_id) && $item_id) {
            update_post_meta($item_id, '_menu_item_classes', array('semigallia-nav-' . $key));
        }
    }

    $locations['primary'] = $menu_id;
    set_theme_mod('nav_menu_locations', $locations);
    update_option('semigallia_menu_seeded', 1);
}
add_action('init', 'semigallia_seed_primary_menu');

/**
 * Add the events item to an already seeded menu, directly after members.
 *
 * New installs receive the item from the seed. This runs once for existing menus.
 */
function semigallia_ensure_events_nav_item(): void
{
    if (get_option('semigallia_events_nav_added')) {
        return;
    }

    $locations = get_theme_mod('nav_menu_locations', array());
    $menu_id = isset($locations['primary']) ? (int) $locations['primary'] : 0;
    if ($menu_id <= 0) {
        return;
    }

    $items = wp_get_nav_menu_items($menu_id);
    if (!is_array($items)) {
        return;
    }

    foreach ($items as $item) {
        if (in_array('semigallia-nav-events', (array) $item->classes, true)) {
            update_option('semigallia_events_nav_added', 1, false);
            return;
        }
    }

    $members_order = 0;
    foreach ($items as $item) {
        if (in_array('semigallia-nav-members', (array) $item->classes, true)) {
            $members_order = (int) $item->menu_order;
            break;
        }
    }

    foreach ($items as $item) {
        if ((int) $item->menu_order > $members_order) {
            wp_update_post(
                array(
                    'ID' => (int) $item->ID,
                    'menu_order' => (int) $item->menu_order + 1,
                )
            );
        }
    }

    $item_id = wp_update_nav_menu_item(
        $menu_id,
        0,
        array(
            'menu-item-title' => 'Pasākumi',
            'menu-item-url' => home_url('/#events'),
            'menu-item-status' => 'publish',
            'menu-item-position' => $members_order + 1,
        )
    );
    if (is_wp_error($item_id) || !$item_id) {
        return;
    }

    update_post_meta($item_id, '_menu_item_classes', array('semigallia-nav-events'));
    update_option('semigallia_events_nav_added', 1, false);
}
add_action('init', 'semigallia_ensure_events_nav_item', 20);

/**
 * Whether a menu item is the Gallery section link.
 *
 * @param WP_Post $item Menu item.
 */
function semigallia_is_gallery_nav_item($item): bool
{
    if (!is_object($item)) {
        return false;
    }

    $classes = (array) $item->classes;
    if (in_array('semigallia-nav-gallery', $classes, true)) {
        return true;
    }

    $object = isset($item->object) ? (string) $item->object : '';
    if ($object === 'semigallia_album' || $object === 'semigallia_album_type') {
        return true;
    }

    $url = isset($item->url) ? (string) $item->url : '';
    $path = wp_parse_url($url, PHP_URL_PATH);
    $path = is_string($path) ? trim($path, '/') : '';
    $fragment = wp_parse_url($url, PHP_URL_FRAGMENT);

    return $fragment === 'galerija' || $path === 'galerija' || str_starts_with($path, 'galerija/');
}

/**
 * Place one menu item immediately after another and keep the remaining order.
 *
 * @param WP_Post[] $items Menu items.
 */
function semigallia_place_nav_item_after(array $items, int $item_id, int $after_id): void
{
    $ordered = array();
    $moving = null;
    foreach ($items as $item) {
        if ((int) $item->ID === $item_id) {
            $moving = $item;
            continue;
        }
        $ordered[] = $item;
    }
    if (!$moving) {
        return;
    }

    $placed = array();
    $inserted = false;
    foreach ($ordered as $item) {
        $placed[] = $item;
        if ((int) $item->ID === $after_id) {
            $placed[] = $moving;
            $inserted = true;
        }
    }
    if (!$inserted) {
        $placed[] = $moving;
    }

    $position = 1;
    foreach ($placed as $item) {
        if ((int) $item->menu_order !== $position) {
            wp_update_post(
                array(
                    'ID' => (int) $item->ID,
                    'menu_order' => $position,
                )
            );
        }
        $position++;
    }
}

/**
 * Add the gallery item to an already seeded menu, directly after members.
 *
 * New installs receive the item from the seed. Existing menus keep one Gallery
 * link, placed before Events.
 */
function semigallia_ensure_gallery_nav_item(): void
{
    $locations = get_theme_mod('nav_menu_locations', array());
    $menu_id = isset($locations['primary']) ? (int) $locations['primary'] : 0;
    if ($menu_id <= 0) {
        return;
    }

    $items = wp_get_nav_menu_items($menu_id);
    if (!is_array($items)) {
        return;
    }

    $gallery_ids = array();
    $members_id = 0;
    foreach ($items as $item) {
        if (in_array('semigallia-nav-members', (array) $item->classes, true)) {
            $members_id = (int) $item->ID;
        }
        if (semigallia_is_gallery_nav_item($item)) {
            $gallery_ids[] = (int) $item->ID;
        }
    }

    if ($gallery_ids === array()) {
        $members_order = 0;
        foreach ($items as $item) {
            if ((int) $item->ID === $members_id) {
                $members_order = (int) $item->menu_order;
                break;
            }
        }

        foreach ($items as $item) {
            if ((int) $item->menu_order > $members_order) {
                wp_update_post(
                    array(
                        'ID' => (int) $item->ID,
                        'menu_order' => (int) $item->menu_order + 1,
                    )
                );
            }
        }

        $item_id = wp_update_nav_menu_item(
            $menu_id,
            0,
            array(
                'menu-item-title' => 'Galerija',
                'menu-item-url' => home_url('/#galerija'),
                'menu-item-status' => 'publish',
                'menu-item-position' => $members_order + 1,
            )
        );
        if (is_wp_error($item_id) || !$item_id) {
            return;
        }

        update_post_meta($item_id, '_menu_item_classes', array('semigallia-nav-gallery'));
        $gallery_ids[] = (int) $item_id;
    } else {
        update_post_meta($gallery_ids[0], '_menu_item_classes', array('semigallia-nav-gallery'));
        foreach (array_slice($gallery_ids, 1) as $extra_id) {
            wp_delete_post($extra_id, true);
        }
        $gallery_ids = array($gallery_ids[0]);
    }

    $items = wp_get_nav_menu_items($menu_id);
    if (is_array($items) && $members_id > 0 && isset($gallery_ids[0])) {
        semigallia_place_nav_item_after($items, $gallery_ids[0], $members_id);
    }

    update_option('semigallia_gallery_nav_added', 1, false);
}
add_action('init', 'semigallia_ensure_gallery_nav_item', 21);

/**
 * Keep a single Gallery link in the public menu.
 *
 * Album pages can otherwise show the section link and a second item for the
 * current album or the galerija path.
 *
 * @param WP_Post[] $items Menu items.
 * @return WP_Post[]
 */
function semigallia_unique_gallery_nav_items(array $items): array
{
    $section_item = null;
    foreach ($items as $item) {
        $classes = is_object($item) ? (array) $item->classes : array();
        $url = is_object($item) && isset($item->url) ? (string) $item->url : '';
        if (in_array('semigallia-nav-gallery', $classes, true) || wp_parse_url($url, PHP_URL_FRAGMENT) === 'galerija') {
            $section_item = $item;
            break;
        }
    }

    $kept = array();
    $seen_gallery = false;
    foreach ($items as $item) {
        if (!semigallia_is_gallery_nav_item($item)) {
            $kept[] = $item;
            continue;
        }
        if ($seen_gallery) {
            continue;
        }
        $seen_gallery = true;
        $kept[] = $section_item ? $section_item : $item;
    }

    return $kept;
}
add_filter('wp_nav_menu_objects', 'semigallia_unique_gallery_nav_items', 20);

/**
 * Add the Instagram item to an already seeded menu, directly after events.
 *
 * New installs receive the item from the seed. This runs once for existing menus.
 */
function semigallia_ensure_instagram_nav_item(): void
{
    if (get_option('semigallia_instagram_nav_added')) {
        return;
    }

    $locations = get_theme_mod('nav_menu_locations', array());
    $menu_id = isset($locations['primary']) ? (int) $locations['primary'] : 0;
    if ($menu_id <= 0) {
        return;
    }

    $items = wp_get_nav_menu_items($menu_id);
    if (!is_array($items)) {
        return;
    }

    foreach ($items as $item) {
        if (in_array('semigallia-nav-instagram', (array) $item->classes, true)) {
            update_option('semigallia_instagram_nav_added', 1, false);
            return;
        }
    }

    $events_order = 0;
    foreach ($items as $item) {
        if (in_array('semigallia-nav-events', (array) $item->classes, true)) {
            $events_order = (int) $item->menu_order;
            break;
        }
    }

    foreach ($items as $item) {
        if ((int) $item->menu_order > $events_order) {
            wp_update_post(
                array(
                    'ID' => (int) $item->ID,
                    'menu_order' => (int) $item->menu_order + 1,
                )
            );
        }
    }

    $item_id = wp_update_nav_menu_item(
        $menu_id,
        0,
        array(
            'menu-item-title' => 'Instagram',
            'menu-item-url' => home_url('/#instagram'),
            'menu-item-status' => 'publish',
            'menu-item-position' => $events_order + 1,
        )
    );
    if (is_wp_error($item_id) || !$item_id) {
        return;
    }

    update_post_meta($item_id, '_menu_item_classes', array('semigallia-nav-instagram'));
    update_option('semigallia_instagram_nav_added', 1, false);
}
add_action('init', 'semigallia_ensure_instagram_nav_item', 22);

/**
 * Add the sponsors item to an already seeded menu, directly after Instagram.
 *
 * New installs receive the item from the seed. This runs once for existing menus.
 */
function semigallia_ensure_sponsors_nav_item(): void
{
    if (get_option('semigallia_sponsors_nav_added')) {
        return;
    }

    $locations = get_theme_mod('nav_menu_locations', array());
    $menu_id = isset($locations['primary']) ? (int) $locations['primary'] : 0;
    if ($menu_id <= 0) {
        return;
    }

    $items = wp_get_nav_menu_items($menu_id);
    if (!is_array($items)) {
        return;
    }

    foreach ($items as $item) {
        if (in_array('semigallia-nav-sponsors', (array) $item->classes, true)) {
            update_option('semigallia_sponsors_nav_added', 1, false);
            return;
        }
    }

    $instagram_order = 0;
    foreach ($items as $item) {
        if (in_array('semigallia-nav-instagram', (array) $item->classes, true)) {
            $instagram_order = (int) $item->menu_order;
            break;
        }
    }

    foreach ($items as $item) {
        if ((int) $item->menu_order > $instagram_order) {
            wp_update_post(
                array(
                    'ID' => (int) $item->ID,
                    'menu_order' => (int) $item->menu_order + 1,
                )
            );
        }
    }

    $item_id = wp_update_nav_menu_item(
        $menu_id,
        0,
        array(
            'menu-item-title' => 'Mūsu draugi',
            'menu-item-url' => home_url('/#draugi'),
            'menu-item-status' => 'publish',
            'menu-item-position' => $instagram_order + 1,
        )
    );
    if (is_wp_error($item_id) || !$item_id) {
        return;
    }

    update_post_meta($item_id, '_menu_item_classes', array('semigallia-nav-sponsors'));
    update_option('semigallia_sponsors_nav_added', 1, false);
}
add_action('init', 'semigallia_ensure_sponsors_nav_item', 23);

/**
 * Show the label for the active language.
 *
 * @param string   $title Menu item title.
 * @param WP_Post  $item  Menu item.
 */
function semigallia_translate_menu_title(string $title, $item): string
{
    $classes = is_object($item) ? (array) $item->classes : array();
    foreach ($classes as $class) {
        if (!is_string($class) || !str_starts_with($class, 'semigallia-nav-')) {
            continue;
        }
        $key = 'nav_' . substr($class, strlen('semigallia-nav-'));
        $translated = semigallia_content($key);
        if ($translated !== '') {
            return $translated;
        }
    }

    return $title;
}
add_filter('nav_menu_item_title', 'semigallia_translate_menu_title', 10, 2);

/**
 * Preserve the active language on menu links.
 *
 * @param array<string, string> $attributes Link attributes.
 * @return array<string, string>
 */
function semigallia_menu_link_language(array $attributes): array
{
    if (!empty($attributes['href'])) {
        $attributes['href'] = semigallia_with_lang($attributes['href']);
    }

    return $attributes;
}
add_filter('nav_menu_link_attributes', 'semigallia_menu_link_language');

/**
 * Only the home link is current on the front page.
 * Hash links share the home URL, so WordPress marks every item current.
 *
 * @param string[] $classes Menu classes.
 * @param WP_Post  $item    Menu item.
 * @return string[]
 */
function semigallia_menu_current_class(array $classes, $item): array
{
    $key = '';
    foreach ((array) $item->classes as $class) {
        if (is_string($class) && str_starts_with($class, 'semigallia-nav-')) {
            $key = substr($class, strlen('semigallia-nav-'));
        }
    }

    $classes = array_values(
        array_diff(
            $classes,
            array(
                'current-menu-item',
                'current_page_item',
                'current-menu-ancestor',
                'current-menu-parent',
                'menu-item-home',
            )
        )
    );

    if ($key === 'home' && (is_front_page() || is_home())) {
        $classes[] = 'current-menu-item';
    }

    if ($key === 'gallery' && defined('SEMIGALLIA_ALBUM_TYPE') && is_singular(SEMIGALLIA_ALBUM_TYPE)) {
        $classes[] = 'current-menu-item';
    }

    return $classes;
}
add_filter('nav_menu_css_class', 'semigallia_menu_current_class', 10, 2);
