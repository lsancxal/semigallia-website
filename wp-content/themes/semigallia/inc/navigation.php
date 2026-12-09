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
    return array('home', 'about', 'members', 'instagram', 'contact');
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
        'instagram' => home_url('/#instagram'),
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

    return $classes;
}
add_filter('nav_menu_css_class', 'semigallia_menu_current_class', 10, 2);
