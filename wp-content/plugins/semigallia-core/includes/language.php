<?php
/**
 * Language choice from the URL, the saved cookie, and the Latvian fallback.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * First-party cookie that remembers an explicit language choice.
 */
function semigallia_language_cookie(): string
{
    return 'semigallia_lang';
}

/**
 * A supported language, or null.
 */
function semigallia_supported_language(string $language): ?string
{
    $language = sanitize_key($language);

    return ($language === 'en' || $language === 'lv') ? $language : null;
}

/**
 * Valid language named by this request, if the URL names one.
 */
function semigallia_requested_language(): ?string
{
    if (!isset($_GET['lang'])) {
        return null;
    }

    $language = wp_unslash($_GET['lang']);

    return semigallia_supported_language(is_string($language) ? $language : '');
}

/**
 * Previously selected language, if the cookie holds a supported value.
 */
function semigallia_persisted_language(): ?string
{
    $cookie = semigallia_language_cookie();
    if (!isset($_COOKIE[$cookie])) {
        return null;
    }

    $language = wp_unslash($_COOKIE[$cookie]);

    return semigallia_supported_language(is_string($language) ? $language : '');
}

/**
 * Remember an explicit language choice for later requests that do not name one.
 */
function semigallia_persist_language(): void
{
    if (function_exists('pll_current_language') && pll_current_language('slug')) {
        return;
    }

    $language = semigallia_requested_language();
    if ($language === null || headers_sent()) {
        return;
    }

    $cookie = semigallia_language_cookie();
    if (isset($_COOKIE[$cookie]) && semigallia_supported_language((string) wp_unslash($_COOKIE[$cookie])) === $language) {
        return;
    }

    $options = array(
        'expires' => time() + YEAR_IN_SECONDS,
        'path' => '/',
        'secure' => is_ssl(),
        'httponly' => true,
        'samesite' => 'Lax',
    );
    if (defined('COOKIE_DOMAIN') && is_string(COOKIE_DOMAIN) && COOKIE_DOMAIN !== '') {
        $options['domain'] = COOKIE_DOMAIN;
    }

    setcookie($cookie, $language, $options);
    $_COOKIE[$cookie] = $language;
}
add_action('init', 'semigallia_persist_language', 1);

/**
 * Keep a shared cache from serving one visitor's language to another.
 */
function semigallia_vary_language_cache(): void
{
    if (is_admin() || headers_sent()) {
        return;
    }

    $values = array();
    foreach (headers_list() as $header) {
        if (stripos($header, 'Vary:') !== 0) {
            continue;
        }
        foreach (explode(',', substr($header, 5)) as $part) {
            $part = trim($part);
            if ($part !== '' && !in_array($part, $values, true)) {
                $values[] = $part;
            }
        }
    }
    if (!in_array('Cookie', $values, true)) {
        $values[] = 'Cookie';
    }

    header('Vary: ' . implode(', ', $values));
}
add_action('send_headers', 'semigallia_vary_language_cache');

/**
 * Current language. An explicit URL choice wins, then the saved choice, then Latvian.
 * Polylang wins when it is configured.
 */
function semigallia_current_language(): string
{
    if (function_exists('pll_current_language')) {
        $language = pll_current_language('slug');
        if ($language === 'en' || $language === 'lv') {
            return $language;
        }
    }

    $requested = semigallia_requested_language();
    if ($requested !== null) {
        return $requested;
    }

    $persisted = semigallia_persisted_language();
    if ($persisted !== null) {
        return $persisted;
    }

    return 'lv';
}

/**
 * Stable homepage address for one language. Only the lang query is included.
 */
function semigallia_home_language_url(string $language): string
{
    $language = $language === 'en' ? 'en' : 'lv';

    return add_query_arg('lang', $language, home_url('/'));
}
