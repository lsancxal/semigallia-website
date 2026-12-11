<?php
/**
 * Semigallia theme setup.
 */

if (!defined('ABSPATH')) {
    exit;
}

require get_template_directory() . '/inc/content.php';
require get_template_directory() . '/inc/customizer.php';
require get_template_directory() . '/inc/navigation.php';

add_action('after_setup_theme', 'semigallia_setup');

/**
 * Register theme features.
 */
function semigallia_setup(): void
{
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support(
        'custom-logo',
        array(
            'height' => 640,
            'width' => 640,
            'flex-height' => true,
            'flex-width' => true,
        )
    );
    add_theme_support(
        'html5',
        array(
            'search-form',
            'comment-form',
            'comment-list',
            'gallery',
            'caption',
            'style',
            'script',
        )
    );

    register_nav_menus(
        array(
            'primary' => __('Primary menu', 'semigallia'),
        )
    );

    load_theme_textdomain('semigallia', get_template_directory() . '/languages');
}

/**
 * Mark the active language on the document element.
 *
 * @param string $output Existing language attributes.
 */
function semigallia_language_attributes(string $output): string
{
    if (function_exists('pll_current_language') && pll_current_language('slug')) {
        return $output;
    }

    $language = semigallia_current_language() === 'en' ? 'en' : 'lv';

    return 'lang="' . esc_attr($language) . '" dir="ltr"';
}
add_filter('language_attributes', 'semigallia_language_attributes');

/**
 * @param string[] $classes Body classes.
 * @return string[]
 */
function semigallia_body_class(array $classes): array
{
    $classes[] = 'lang-' . semigallia_current_language();

    return $classes;
}
add_filter('body_class', 'semigallia_body_class');

/**
 * Cache-bust a theme file from its modification time.
 */
function semigallia_asset_version(string $relative_path): string
{
    $modified = filemtime(get_template_directory() . $relative_path);

    return $modified ? (string) $modified : '0.1.0';
}

/**
 * Front-end styles and scripts. Each section keeps its own stylesheet.
 */
function semigallia_enqueue_assets(): void
{
    $theme_uri = get_template_directory_uri();
    $styles = array(
        'semigallia-base' => '/assets/css/base.css',
        'semigallia-header' => '/assets/css/header.css',
        'semigallia-hero' => '/assets/css/hero.css',
        'semigallia-about' => '/assets/css/about.css',
        'semigallia-members' => '/assets/css/members.css',
        'semigallia-events' => '/assets/css/events.css',
        'semigallia-instagram' => '/assets/css/instagram.css',
        'semigallia-contacts' => '/assets/css/contacts.css',
    );
    $previous = array();

    foreach ($styles as $handle => $path) {
        wp_enqueue_style($handle, $theme_uri . $path, $previous, semigallia_asset_version($path));
        $previous = array($handle);
    }

    $scripts = array(
        'semigallia-navigation' => '/assets/js/navigation.js',
        'semigallia-sections' => '/assets/js/sections.js',
    );

    foreach ($scripts as $handle => $path) {
        wp_enqueue_script(
            $handle,
            $theme_uri . $path,
            array(),
            semigallia_asset_version($path),
            array(
                'in_footer' => true,
                'strategy' => 'defer',
            )
        );
    }
}
add_action('wp_enqueue_scripts', 'semigallia_enqueue_assets');

/**
 * The landing page does not use the block editor styles.
 */
function semigallia_trim_front_assets(): void
{
    if (!is_front_page()) {
        return;
    }

    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('wp-block-library-theme');
    wp_dequeue_style('classic-theme-styles');
    wp_dequeue_style('global-styles');
}
add_action('wp_enqueue_scripts', 'semigallia_trim_front_assets', 100);

/**
 * The club site does not use emoji images.
 */
function semigallia_disable_emojis(): void
{
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('admin_print_scripts', 'print_emoji_detection_script');
    remove_action('admin_print_styles', 'print_emoji_styles');
}
add_action('init', 'semigallia_disable_emojis');
