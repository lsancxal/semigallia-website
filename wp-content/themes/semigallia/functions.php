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
require get_template_directory() . '/inc/surfaces.php';
require get_template_directory() . '/inc/performance.php';
require get_template_directory() . '/inc/theme-images.php';
require get_template_directory() . '/inc/logo.php';
require get_template_directory() . '/inc/assets.php';
require get_template_directory() . '/inc/icons.php';
require get_template_directory() . '/inc/errors.php';
require get_template_directory() . '/inc/loader.php';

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
