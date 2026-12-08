<?php
/**
 * Semigallia theme setup.
 *
 * Visual design beyond this scaffold is intentionally deferred.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('after_setup_theme', 'semigallia_setup');

/**
 * Register the theme features required before the landing page is designed.
 */
function semigallia_setup(): void
{
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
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
