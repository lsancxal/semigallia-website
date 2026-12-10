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
 * Front-end assets.
 */
function semigallia_enqueue_assets(): void
{
    $theme_dir = get_template_directory();
    $theme_uri = get_template_directory_uri();
    $styles = array(
        'semigallia-base' => '/assets/css/base.css',
        'semigallia-header' => '/assets/css/header.css',
        'semigallia-hero' => '/assets/css/hero.css',
        'semigallia-about' => '/assets/css/about.css',
        'semigallia-members' => '/assets/css/members.css',
        'semigallia-events' => '/assets/css/events.css',
    );
    $dependencies = array();

    foreach ($styles as $handle => $path) {
        wp_enqueue_style(
            $handle,
            $theme_uri . $path,
            $dependencies,
            (string) filemtime($theme_dir . $path)
        );
        $dependencies = array($handle);
    }

    wp_enqueue_script(
        'semigallia-navigation',
        $theme_uri . '/assets/js/navigation.js',
        array(),
        (string) filemtime($theme_dir . '/assets/js/navigation.js'),
        true
    );

    wp_enqueue_script(
        'semigallia-members',
        $theme_uri . '/assets/js/members.js',
        array(),
        (string) filemtime($theme_dir . '/assets/js/members.js'),
        true
    );

    wp_enqueue_script(
        'semigallia-events',
        $theme_uri . '/assets/js/events.js',
        array(),
        (string) filemtime($theme_dir . '/assets/js/events.js'),
        true
    );
}
add_action('wp_enqueue_scripts', 'semigallia_enqueue_assets');
