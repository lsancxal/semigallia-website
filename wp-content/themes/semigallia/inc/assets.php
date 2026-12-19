<?php
/**
 * Front-end styles and scripts.
 */

if (!defined('ABSPATH')) {
    exit;
}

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
    if (is_front_page() && semigallia_enqueue_front_bundles()) {
        semigallia_enqueue_front_scripts($theme_uri);

        return;
    }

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
    wp_register_style(
        'semigallia-toggle',
        $theme_uri . '/assets/css/toggle.css',
        array('semigallia-hero'),
        semigallia_asset_version('/assets/css/toggle.css')
    );

    $previous = array();
    $toggle_styles = array('semigallia-members', 'semigallia-events', 'semigallia-instagram');

    foreach ($styles as $handle => $path) {
        $dependencies = $previous;
        if (in_array($handle, $toggle_styles, true)) {
            $dependencies[] = 'semigallia-toggle';
        }
        wp_enqueue_style($handle, $theme_uri . $path, $dependencies, semigallia_asset_version($path));
        $previous = array($handle);
    }

    wp_enqueue_style(
        'semigallia-loader',
        $theme_uri . '/assets/css/loader.css',
        array('semigallia-base'),
        semigallia_asset_version('/assets/css/loader.css')
    );

    if (!function_exists('semigallia_back_to_top_enabled') || semigallia_back_to_top_enabled()) {
        wp_enqueue_style(
            'semigallia-back-to-top',
            $theme_uri . '/assets/css/back-to-top.css',
            array('semigallia-base'),
            semigallia_asset_version('/assets/css/back-to-top.css')
        );
    }

    semigallia_enqueue_front_scripts($theme_uri);
}
add_action('wp_enqueue_scripts', 'semigallia_enqueue_assets');

/**
 * Navigation and section behaviour. Neither script uses jQuery.
 */
function semigallia_enqueue_front_scripts(string $theme_uri): void
{
    $scripts = array(
        'semigallia-navigation' => '/assets/js/navigation.js',
        'semigallia-sections' => '/assets/js/sections.js',
    );

    if (is_front_page() && (!function_exists('semigallia_back_to_top_enabled') || semigallia_back_to_top_enabled())) {
        $scripts['semigallia-back-to-top'] = '/assets/js/back-to-top.js';
    }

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

/**
 * Skip styles and scripts for homepage sections that are switched off.
 */
function semigallia_dequeue_hidden_section_assets(): void
{
    if (!is_front_page() || !function_exists('semigallia_section_enabled')) {
        return;
    }

    $styles = array(
        'hero' => 'semigallia-hero',
        'about' => 'semigallia-about',
        'members' => 'semigallia-members',
        'events' => 'semigallia-events',
        'instagram' => 'semigallia-instagram',
        'contacts' => 'semigallia-contacts',
    );

    $hidden = array();
    foreach ($styles as $section => $handle) {
        if (!semigallia_section_enabled($section)) {
            $hidden[] = $handle;
            wp_dequeue_style($handle);
        }
    }

    // Later styles depend on the previous section file. Dropping a hidden
    // dependency stops WordPress from loading that file anyway.
    global $wp_styles;
    if ($hidden !== array() && $wp_styles instanceof WP_Dependencies) {
        foreach ($wp_styles->registered as $style) {
            if (!isset($style->deps) || !is_array($style->deps)) {
                continue;
            }
            $style->deps = array_values(array_diff($style->deps, $hidden));
        }
    }

    if (!semigallia_section_enabled('instagram')) {
        foreach (array('sbi_styles', 'sbi-tokens-local') as $handle) {
            wp_dequeue_style($handle);
        }
        foreach (array('sbi_scripts', 'sbi-scripts') as $handle) {
            wp_dequeue_script($handle);
        }
    }

    $members_visible = semigallia_section_enabled('members')
        && function_exists('semigallia_members_for_front')
        && semigallia_members_for_front() !== array();
    if (!$members_visible && !semigallia_section_enabled('events')) {
        wp_dequeue_script('semigallia-sections');
    }
    if (!$members_visible && !semigallia_section_enabled('events') && !semigallia_section_enabled('instagram')) {
        wp_dequeue_style('semigallia-toggle');
    }
}
add_action('wp_enqueue_scripts', 'semigallia_dequeue_hidden_section_assets', 999);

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
