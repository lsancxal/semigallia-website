<?php
/**
 * Standalone 503 files written when error-page copy is saved.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Replace a file without leaving a half-written page in its place.
 */
function semigallia_write_file_atomic(string $path, string $contents): bool
{
    $directory = dirname($path);
    if (!wp_mkdir_p($directory) || !is_writable($directory)) {
        return false;
    }

    if (file_exists($path) && !is_writable($path)) {
        return false;
    }

    $temporary = $directory . '/.' . wp_unique_id('semigallia-503-') . '.tmp';
    if (file_put_contents($temporary, $contents, LOCK_EX) === false) {
        return false;
    }

    if (@rename($temporary, $path)) {
        return true;
    }

    $backup = $path . '.bak';
    if (is_file($backup) && !@unlink($backup)) {
        @unlink($temporary);

        return false;
    }

    if (is_file($path) && !@rename($path, $backup)) {
        @unlink($temporary);

        return false;
    }

    if (!@rename($temporary, $path)) {
        if (is_file($backup)) {
            @rename($backup, $path);
        }
        @unlink($temporary);

        return false;
    }

    if (is_file($backup)) {
        @unlink($backup);
    }

    return true;
}

/**
 * Standalone maintenance page. The result does not need WordPress to be served.
 *
 * @param array{title: string, description: string, button_label: string, button_url: string} $content
 */
function semigallia_error_page_503_markup(array $content, string $language = 'lv'): string
{
    $language = $language === 'en' ? 'en' : 'lv';
    $title = esc_html($content['title']);
    $description = esc_html($content['description']);
    $button_label = esc_html($content['button_label']);
    $button_url = esc_url($content['button_url']);
    $link_attrs = semigallia_error_page_link_attrs($content['button_url']);
    $year = esc_html(wp_date('Y'));
    $logo = '<img class="error-page__logo" src="/wp-content/themes/semigallia/assets/images/logo.png" alt="" width="640" height="640">';
    if (function_exists('semigallia_logo_markup')) {
        $logo = wp_kses(semigallia_logo_markup('error-page__logo', true), semigallia_logo_allowed_html());
    }

    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Values above are escaped; the rest is a fixed HTML document.
    return '<!DOCTYPE html>
<html lang="' . $language . '">
<!--
  Standalone maintenance page. It does not use WordPress, PHP, or JavaScript.
  Future hosting configuration, not applied on the production site from here:
  ErrorDocument 503 /wp-content/themes/semigallia/503.html
  Choose the file without a redirect. A valid lang query value wins, then the
  semigallia_lang cookie (en or lv), then 503.html.
  Use 503-en.html when the resolved language is English.
  Send Cache-Control: private, no-store and Vary: Cookie.
-->
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>503 — Semigallia</title>
    <link rel="icon" href="/wp-content/themes/semigallia/assets/images/favicon/favicon.ico" sizes="any">
    <link rel="icon" href="/wp-content/themes/semigallia/assets/images/favicon/favicon-32.png" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="/wp-content/themes/semigallia/assets/images/favicon/apple-touch-icon.png" sizes="180x180">
    <link rel="stylesheet" href="/wp-content/themes/semigallia/assets/css/base.css?ver=' . (string) (int) (@filemtime(get_theme_file_path('/assets/css/base.css')) ?: 1) . '">
    <link rel="stylesheet" href="/wp-content/themes/semigallia/assets/css/error.css?ver=' . (string) (int) (@filemtime(get_theme_file_path('/assets/css/error.css')) ?: 1) . '">
</head>
<body class="error-page error-page--503">
<main class="error-page__main" id="main">
    <div class="error-page__stage">
        <div class="error-page__content">
            ' . $logo . '
            <p class="error-page__brand">SEMIGALLIA</p>
            <p class="error-page__code">503</p>
            <span class="error-page__rule" aria-hidden="true"></span>
            <h1 class="error-page__title">' . $title . '</h1>
            <p class="error-page__text">' . $description . '</p>
            <a class="button button--outline" href="' . $button_url . '"' . $link_attrs . '>
                <svg class="error-page__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <rect x="3.5" y="3.5" width="17" height="17" rx="5" fill="none" stroke="currentColor" stroke-width="1.6"/>
                    <circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.6"/>
                    <circle cx="17.2" cy="6.8" r="1" fill="currentColor"/>
                </svg>
                <span>' . $button_label . '</span>
            </a>
        </div>
    </div>
</main>
<footer>
    <p class="site-legal">© ' . $year . ' Semigallia</p>
</footer>
</body>
</html>
';
}

/**
 * Write both language files. A failed second write restores the first file.
 *
 * @param array<string, string> $files File name to HTML.
 */
function semigallia_write_error_page_503_set(string $directory, array $files): bool
{
    if (!wp_mkdir_p($directory) || !is_writable($directory)) {
        return false;
    }

    $previous = array();
    foreach ($files as $name => $contents) {
        $path = $directory . '/' . $name;
        if (is_file($path)) {
            $previous[$path] = (string) file_get_contents($path);
        }
    }

    $written = array();
    foreach ($files as $name => $contents) {
        $path = $directory . '/' . $name;
        if (!semigallia_write_file_atomic($path, $contents)) {
            foreach ($written as $path_written) {
                if (array_key_exists($path_written, $previous)) {
                    semigallia_write_file_atomic($path_written, $previous[$path_written]);
                } elseif (is_file($path_written)) {
                    unlink($path_written);
                }
            }

            return false;
        }
        $written[] = $path;
    }

    return true;
}

/**
 * Write both standalone pages. The previous files are left untouched on failure.
 *
 * @param array{lv: array{title: string, description: string, button_label: string, button_url: string}, en: array{title: string, description: string, button_label: string, button_url: string}} $content
 * @return array{ok: bool, location: string}
 */
function semigallia_sync_error_page_503(array $content): array
{
    $names = semigallia_error_page_503_names();
    $files = array(
        $names['lv'] => semigallia_error_page_503_markup($content['lv'], 'lv'),
        $names['en'] => semigallia_error_page_503_markup($content['en'], 'en'),
    );
    $theme = get_theme_file_path('/503.html');
    $theme_dir = is_string($theme) ? dirname($theme) : '';
    $fallback_dir = semigallia_error_page_503_fallback_dir();

    if ($theme_dir !== '' && semigallia_write_error_page_503_set($theme_dir, $files)) {
        foreach ($names as $name) {
            $fallback = $fallback_dir . '/' . $name;
            if (is_file($fallback)) {
                unlink($fallback);
            }
        }

        return array(
            'ok' => true,
            'location' => 'theme',
        );
    }

    if (semigallia_write_error_page_503_set($fallback_dir, $files)) {
        return array(
            'ok' => true,
            'location' => 'content',
        );
    }

    return array(
        'ok' => false,
        'location' => '',
    );
}

/**
 * Resolved Latvian and English 503 copy for the static files.
 *
 * @param array{title: array{lv: string, en: string}, description: array{lv: string, en: string}, button_label: array{lv: string, en: string}, button_url: array{lv: string, en: string}}|null $fields
 * @return array{lv: array{title: string, description: string, button_label: string, button_url: string}, en: array{title: string, description: string, button_label: string, button_url: string}}
 */
function semigallia_error_page_503_sync_content(?array $fields = null): array
{
    if ($fields === null) {
        return array(
            'lv' => semigallia_error_page_defaults('503', 'lv'),
            'en' => semigallia_error_page_defaults('503', 'en'),
        );
    }

    $content = array();
    foreach (array('lv', 'en') as $language) {
        $defaults = semigallia_error_page_defaults('503', $language);
        $url = semigallia_error_page_stored_value($fields, 'button_url', $language);
        $content[$language] = array(
            'title' => semigallia_error_page_stored_value($fields, 'title', $language),
            'description' => semigallia_error_page_stored_value($fields, 'description', $language),
            'button_label' => semigallia_error_page_stored_value($fields, 'button_label', $language),
            'button_url' => $url !== '' ? $url : $defaults['button_url'],
        );
    }

    return $content;
}
