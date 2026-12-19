<?php
/**
 * Front-page copy formatting and language URLs.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Plain text with paragraph breaks, safe to print.
 */
function semigallia_formatted_content(string $key): string
{
    return wp_kses_post(wpautop(esc_html(semigallia_content($key))));
}

/**
 * Keep the English query argument while Polylang is not handling URLs.
 */
function semigallia_with_lang(string $url): string
{
    if (function_exists('pll_current_language') && pll_current_language('slug')) {
        return $url;
    }

    if (semigallia_current_language() !== 'en') {
        return remove_query_arg('lang', $url);
    }

    return add_query_arg('lang', 'en', $url);
}

/**
 * Resolve a stored link. Hash links stay on the front page.
 */
function semigallia_link(string $key): string
{
    $url = semigallia_content($key);
    if (str_starts_with($url, '#')) {
        $url = home_url('/' . $url);
    }

    return semigallia_with_lang($url);
}

/**
 * Language switcher URL.
 */
function semigallia_language_url(string $language): string
{
    if (function_exists('pll_the_languages')) {
        $languages = pll_the_languages(
            array(
                'raw' => 1,
            )
        );
        if (is_array($languages) && !empty($languages[$language]['url'])) {
            return $languages[$language]['url'];
        }
    }

    $url = remove_query_arg('lang');
    if ($language === 'en' || $language === 'lv') {
        return add_query_arg('lang', $language, $url);
    }

    return $url;
}
