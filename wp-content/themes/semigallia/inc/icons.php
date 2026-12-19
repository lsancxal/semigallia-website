<?php
/**
 * Favicon tags and the generated /favicon.ico response.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Theme favicon files generated from the club logo.
 *
 * @return array<string, string>
 */
function semigallia_favicon_files(): array
{
    return array(
        'ico' => 'favicon.ico',
        '16' => 'favicon-16.png',
        '32' => 'favicon-32.png',
        '48' => 'favicon-48.png',
        '180' => 'apple-touch-icon.png',
        '512' => 'site-icon.png',
    );
}

/**
 * Public URL for one generated favicon file.
 */
function semigallia_favicon_url(string $file): string
{
    return get_theme_file_uri('/assets/images/favicon/' . $file);
}

/**
 * Print the club logo as the favicon until an administrator sets a Site Icon.
 *
 * Appearance → Customize → Site Identity → Site Icon replaces these tags.
 * WordPress then prints its own icon tags, so these are omitted.
 */
function semigallia_default_site_icon(): void
{
    if (has_site_icon()) {
        return;
    }

    $files = semigallia_favicon_files();
    $icons = array(
        array(
            'rel' => 'icon',
            'file' => $files['ico'],
            'sizes' => 'any',
        ),
        array(
            'rel' => 'icon',
            'file' => $files['48'],
            'sizes' => '48x48',
            'type' => 'image/png',
        ),
        array(
            'rel' => 'icon',
            'file' => $files['32'],
            'sizes' => '32x32',
            'type' => 'image/png',
        ),
        array(
            'rel' => 'icon',
            'file' => $files['16'],
            'sizes' => '16x16',
            'type' => 'image/png',
        ),
        array(
            'rel' => 'apple-touch-icon',
            'file' => $files['180'],
            'sizes' => '180x180',
        ),
    );

    foreach ($icons as $icon) {
        printf(
            '<link rel="%1$s" href="%2$s" sizes="%3$s"%4$s />' . "\n",
            esc_attr($icon['rel']),
            esc_url(semigallia_favicon_url($icon['file'])),
            esc_attr($icon['sizes']),
            isset($icon['type']) ? ' type="' . esc_attr($icon['type']) . '"' : ''
        );
    }
}
add_action('wp_head', 'semigallia_default_site_icon', 99);
add_action('admin_head', 'semigallia_default_site_icon', 99);
add_action('login_head', 'semigallia_default_site_icon', 99);

/**
 * Serve the generated icon for /favicon.ico until a Site Icon is configured.
 *
 * With a Site Icon, WordPress redirects this request to the uploaded icon.
 */
function semigallia_favicon_ico(): void
{
    if (has_site_icon()) {
        return;
    }

    $relative = '/assets/images/favicon/' . semigallia_favicon_files()['ico'];
    $file = get_theme_file_path($relative);

    if (!is_readable($file)) {
        return;
    }

    header('Content-Type: image/x-icon');
    header('Content-Length: ' . (string) filesize($file));
    header('Cache-Control: public, max-age=604800');
    readfile($file);
    exit;
}
add_action('do_faviconico', 'semigallia_favicon_ico');
