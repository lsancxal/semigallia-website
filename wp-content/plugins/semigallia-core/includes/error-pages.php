<?php
/**
 * Editable copy for the 404 and 503 pages.
 *
 * The public 503 response is a static HTML file so it can be served without
 * WordPress. Latvian and English each have a file. Saving these settings
 * rewrites both. When the theme directory cannot be written, the same files
 * are stored under uploads and maintenance mode serves that copy.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * @return array{title: string, description: string, button_label: string, button_url: string}
 */
function semigallia_error_page_defaults(string $page, string $language = 'lv'): array
{
    $language = $language === 'en' ? 'en' : 'lv';

    if ($page === '503') {
        if ($language === 'en') {
            return array(
                'title' => 'We\'re in the workshop right now',
                'description' => 'Our website is temporarily unavailable. Please check back a little later!',
                'button_label' => 'Visit our Instagram',
                'button_url' => 'https://www.instagram.com/rk_semigallia/',
            );
        }

        return array(
            'title' => 'Šobrīd esam darbnīcā',
            'description' => 'Mājaslapa īslaicīgi nav pieejama. Aicinām atgriezties nedaudz vēlāk!',
            'button_label' => 'Apmeklēt mūsu Instagram',
            'button_url' => 'https://www.instagram.com/rk_semigallia/',
        );
    }

    if ($language === 'en') {
        return array(
            'title' => 'It seems you\'ve lost your way in the forests of Zemgale...',
            'description' => 'The page you are looking for could not be found or is no longer available.',
            'button_label' => 'Return to homepage',
            'button_url' => '',
        );
    }

    return array(
        'title' => 'Šķiet, esi nomaldījies Zemgales mežos...',
        'description' => 'Meklētā lapa nav atrasta vai vairs nav pieejama.',
        'button_label' => 'Atgriezties sākumlapā',
        'button_url' => '',
    );
}

/**
 * Homepage address for one language. English uses the existing lang query argument.
 */
function semigallia_error_page_home_url(string $language): string
{
    $home = home_url('/');
    if ($language === 'en') {
        return add_query_arg('lang', 'en', $home);
    }

    return $home;
}

/**
 * One stored field. A legacy plain string belongs to Latvian only.
 */
function semigallia_error_page_stored_value(array $saved, string $field, string $language): string
{
    if (!isset($saved[$field])) {
        return '';
    }

    $value = $saved[$field];
    if (is_string($value)) {
        return $language === 'lv' ? $value : '';
    }

    if (is_array($value) && isset($value[$language]) && is_string($value[$language])) {
        return $value[$language];
    }

    return '';
}

/**
 * Option key for one error page. Numeric keys would be cast to integers.
 */
function semigallia_error_page_storage_key(string $page): string
{
    return $page === '503' ? 'page_503' : 'page_404';
}

/**
 * @return array<string, mixed>
 */
function semigallia_error_pages_option(): array
{
    $stored = get_option('semigallia_error_pages', array());

    return is_array($stored) ? $stored : array();
}

/**
 * Copy for one language. Missing English values use the English defaults.
 *
 * @return array{title: string, description: string, button_label: string, button_url: string}
 */
function semigallia_error_page(string $page, ?string $language = null): array
{
    $page = $page === '503' ? '503' : '404';
    if ($language === null) {
        $language = semigallia_current_language();
    }
    $language = $language === 'en' ? 'en' : 'lv';
    $defaults = semigallia_error_page_defaults($page, $language);
    $stored = semigallia_error_pages_option();
    $key = semigallia_error_page_storage_key($page);
    $saved = isset($stored[$key]) && is_array($stored[$key]) ? $stored[$key] : array();

    $title = sanitize_text_field(semigallia_error_page_stored_value($saved, 'title', $language));
    $description = sanitize_textarea_field(semigallia_error_page_stored_value($saved, 'description', $language));
    $button_label = sanitize_text_field(semigallia_error_page_stored_value($saved, 'button_label', $language));
    $button_url = semigallia_sanitize_error_page_url(semigallia_error_page_stored_value($saved, 'button_url', $language));

    if ($button_url === '') {
        $button_url = $page === '404' ? semigallia_error_page_home_url($language) : $defaults['button_url'];
    }

    return array(
        'title' => $title !== '' ? $title : $defaults['title'],
        'description' => $description !== '' ? $description : $defaults['description'],
        'button_label' => $button_label !== '' ? $button_label : $defaults['button_label'],
        'button_url' => $button_url,
    );
}

/**
 * Keep internal paths and http(s) addresses. Anything else is rejected.
 */
function semigallia_sanitize_error_page_url(string $url): string
{
    $url = trim($url);
    if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url) || preg_match('/[\s<>"\'\\\\]/', $url)) {
        return '';
    }

    $relative = str_starts_with($url, '/') && !str_starts_with($url, '//');
    $relative = $relative || str_starts_with($url, '?') || str_starts_with($url, '#');
    if ($relative) {
        $path = preg_split('/[?#]/', $url, 2);
        if (!is_array($path) || str_contains((string) $path[0], ':')) {
            return '';
        }

        return $url;
    }

    $validated = wp_http_validate_url($url);
    if (!is_string($validated) || $validated === '') {
        return '';
    }

    $scheme = strtolower((string) wp_parse_url($validated, PHP_URL_SCHEME));
    if (!in_array($scheme, array('http', 'https'), true)) {
        return '';
    }

    return esc_url_raw($validated);
}

/**
 * A different host opens in a new tab. Relative and same-site links stay here.
 */
function semigallia_error_page_url_is_external(string $url): bool
{
    $host = wp_parse_url($url, PHP_URL_HOST);
    if (!is_string($host) || $host === '') {
        return false;
    }

    $site_host = wp_parse_url(home_url('/'), PHP_URL_HOST);

    return strtolower($host) !== strtolower((string) $site_host);
}

/**
 * Fixed attributes for an external button destination.
 */
function semigallia_error_page_link_attrs(string $url): string
{
    if (!semigallia_error_page_url_is_external($url)) {
        return '';
    }

    return ' target="_blank" rel="noopener noreferrer"';
}

/**
 * @param array<string, mixed> $posted
 * @return array{title: array{lv: string, en: string}, description: array{lv: string, en: string}, button_label: array{lv: string, en: string}, button_url: array{lv: string, en: string}}|WP_Error
 */
function semigallia_sanitize_error_page_fields(array $posted, string $page)
{
    $title = semigallia_posted_pair($posted, 'title', false);
    $description = semigallia_posted_pair($posted, 'description', true);
    $button_label = semigallia_posted_pair($posted, 'button_label', false);
    $button_url = array();

    foreach (array('lv', 'en') as $language) {
        if ($title[$language] === '' || $description[$language] === '' || $button_label[$language] === '') {
            return new WP_Error('semigallia_error_page_invalid', 'empty');
        }

        if (mb_strlen($title[$language]) > 500 || mb_strlen($button_label[$language]) > 200 || mb_strlen($description[$language]) > 5000) {
            return new WP_Error('semigallia_error_page_length', 'length');
        }

        $raw = '';
        if (isset($posted['button_url']) && is_array($posted['button_url']) && isset($posted['button_url'][$language])) {
            $raw = (string) $posted['button_url'][$language];
        }
        $clean = semigallia_sanitize_error_page_url($raw);
        if ($clean === '' || strlen($clean) > 2000) {
            return new WP_Error($clean === '' ? 'semigallia_error_page_url' : 'semigallia_error_page_length', 'url');
        }

        if ($page === '404') {
            $home = untrailingslashit(semigallia_error_page_home_url($language));
            $relative_home = $language === 'en' ? '/?lang=en' : '/';
            if ($clean === $relative_home || $clean === '?lang=en' || untrailingslashit($clean) === $home) {
                $clean = '';
            }
        }

        $button_url[$language] = $clean;
    }

    return array(
        'title' => $title,
        'description' => $description,
        'button_label' => $button_label,
        'button_url' => $button_url,
    );
}

/**
 * Static file names. Latvian stays at the original 503.html address.
 *
 * @return array{lv: string, en: string}
 */
function semigallia_error_page_503_names(): array
{
    return array(
        'lv' => '503.html',
        'en' => '503-en.html',
    );
}

/**
 * Writable directory used when the theme directory is read-only.
 */
function semigallia_error_page_503_fallback_dir(): string
{
    return WP_CONTENT_DIR . '/uploads/semigallia';
}

/**
 * Latest static file that maintenance mode should serve for one language.
 */
function semigallia_error_page_503_file(?string $language = null): string
{
    if ($language === null) {
        $language = semigallia_current_language() === 'en' ? 'en' : 'lv';
    }
    $language = $language === 'en' ? 'en' : 'lv';
    $names = semigallia_error_page_503_names();
    $stored = semigallia_error_pages_option();
    $location = isset($stored['standalone_503']) ? (string) $stored['standalone_503'] : 'theme';
    $theme = get_theme_file_path('/' . $names[$language]);
    $theme = is_string($theme) ? $theme : '';
    $fallback = semigallia_error_page_503_fallback_dir() . '/' . $names[$language];
    $candidates = $location === 'content'
        ? array($fallback, $theme)
        : array($theme, $fallback);

    foreach ($candidates as $path) {
        if ($path !== '' && is_readable($path)) {
            return $path;
        }
    }

    if ($language === 'en') {
        return semigallia_error_page_503_file('lv');
    }

    return '';
}
