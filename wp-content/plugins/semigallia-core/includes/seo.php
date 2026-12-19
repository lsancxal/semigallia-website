<?php
/**
 * Homepage titles, descriptions, and sharing metadata.
 *
 * Latvian and English each have a stable address: /?lang=lv and /?lang=en.
 * The bare homepage follows the saved language cookie, so it is not a second canonical URL.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Approved title and description for each language.
 *
 * @return array{title: array{lv: string, en: string}, description: array{lv: string, en: string}}
 */
function semigallia_seo_defaults(): array
{
    return array(
        'title' => array(
            'lv' => 'Semigallia – vēsturiskās rekonstrukcijas klubs',
            'en' => 'Semigallia – Historical Reenactment Club',
        ),
        'description' => array(
            'lv' => 'Semigallia ir vēsturiskās rekonstrukcijas klubs Latvijā, kas atdzīvina 13. gadsimta zemgaļu vēsturi, kultūru, amatniecību un dzīvesveidu.',
            'en' => 'Semigallia is a historical reenactment club in Latvia dedicated to recreating 13th-century Semigallian history, culture, crafts and everyday life.',
        ),
    );
}

/**
 * @return array<string, mixed>
 */
function semigallia_seo_option(): array
{
    $stored = get_option('semigallia_seo', array());

    return is_array($stored) ? $stored : array();
}

/**
 * Value shown in the administration field.
 */
function semigallia_seo_admin_text(string $field, string $language): string
{
    $defaults = semigallia_seo_defaults();
    $fallback = $defaults[$field][$language] ?? '';
    $stored = semigallia_seo_option();
    if (!isset($stored[$field]) || !is_array($stored[$field]) || !array_key_exists($language, $stored[$field])) {
        return $fallback;
    }

    $value = $stored[$field][$language];

    return is_string($value) ? $value : $fallback;
}

/**
 * Public title or description. An empty saved value uses the approved default.
 */
function semigallia_seo_text(string $field): string
{
    $language = semigallia_current_language() === 'en' ? 'en' : 'lv';
    $value = trim(semigallia_seo_admin_text($field, $language));
    if ($value !== '') {
        return $value;
    }

    $defaults = semigallia_seo_defaults();

    return $defaults[$field][$language] ?? '';
}

/**
 * Stable homepage address for one language. Only the lang query is included.
 */
function semigallia_seo_language_url(string $language): string
{
    return semigallia_home_language_url($language);
}

/**
 * Canonical address for the homepage currently being rendered.
 */
function semigallia_seo_canonical_url(): string
{
    $language = semigallia_current_language() === 'en' ? 'en' : 'lv';

    return semigallia_seo_language_url($language);
}

/**
 * Selected sharing image, or 0 when the Hero photograph or logo should be used.
 */
function semigallia_seo_image_id(): int
{
    $stored = semigallia_seo_option();
    $image_id = isset($stored['image_id']) ? (int) $stored['image_id'] : 0;
    if ($image_id && wp_attachment_is_image($image_id)) {
        return $image_id;
    }

    return 0;
}

/**
 * Cached logo dimensions for one theme file.
 *
 * @return array{0: int, 1: int}
 */
function semigallia_seo_logo_size(string $path): array
{
    static $sizes = array();
    $stamp = $path . ':' . (string) filemtime($path);
    if (isset($sizes[$stamp])) {
        return $sizes[$stamp];
    }

    $size = getimagesize($path);
    $sizes[$stamp] = array(
        is_array($size) ? (int) $size[0] : 0,
        is_array($size) ? (int) $size[1] : 0,
    );

    return $sizes[$stamp];
}

/**
 * Sharing image. A chosen image wins, then the Hero photograph, then the club logo.
 *
 * @return array{url: string, width: int, height: int}
 */
function semigallia_seo_image(): array
{
    $image_id = semigallia_seo_image_id();
    if ($image_id <= 0) {
        $image_id = semigallia_hero_image_id();
    }

    if ($image_id > 0) {
        $source = wp_get_attachment_image_src($image_id, 'full');
        if (is_array($source) && is_string($source[0]) && $source[0] !== '') {
            return array(
                'url' => $source[0],
                'width' => (int) $source[1],
                'height' => (int) $source[2],
            );
        }
    }

    foreach (array('/assets/images/logo-320.webp', '/assets/images/logo-320.png', '/assets/images/logo.png') as $relative) {
        $path = get_theme_file_path($relative);
        if (!is_string($path) || !is_readable($path)) {
            continue;
        }
        $size = semigallia_seo_logo_size($path);

        return array(
            'url' => get_theme_file_uri($relative),
            'width' => $size[0],
            'height' => $size[1],
        );
    }

    return array(
        'url' => '',
        'width' => 0,
        'height' => 0,
    );
}

/**
 * The homepage is the only page that receives these tags.
 */
function semigallia_seo_is_homepage(): bool
{
    return !is_admin() && is_front_page() && !is_404();
}

/**
 * Development and staging must not be indexed. Local and production stay unrestricted here.
 */
function semigallia_seo_environment_is_private(): bool
{
    return in_array(wp_get_environment_type(), array('development', 'staging'), true);
}

/**
 * @param array<string, string> $parts
 * @return array<string, string>
 */
function semigallia_seo_document_title(array $parts): array
{
    if (!semigallia_seo_is_homepage()) {
        return $parts;
    }

    $parts['title'] = semigallia_seo_text('title');
    $parts['tagline'] = '';
    $parts['site'] = '';

    return $parts;
}
add_filter('document_title_parts', 'semigallia_seo_document_title', 20);

/**
 * One title, one description, one canonical, and the sharing tags.
 */
function semigallia_seo_head(): void
{
    if (!semigallia_seo_is_homepage()) {
        return;
    }

    remove_action('wp_head', 'rel_canonical');

    $title = semigallia_seo_text('title');
    $description = semigallia_seo_text('description');
    $canonical = semigallia_seo_canonical_url();
    $language = semigallia_current_language() === 'en' ? 'en' : 'lv';
    $locale = $language === 'en' ? 'en_US' : 'lv_LV';
    $alternate_locale = $language === 'en' ? 'lv_LV' : 'en_US';
    $image = semigallia_seo_image();

    echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
    echo '<link rel="canonical" href="' . esc_url($canonical) . '">' . "\n";
    foreach (array('lv', 'en') as $code) {
        echo '<link rel="alternate" hreflang="' . esc_attr($code) . '" href="' . esc_url(semigallia_seo_language_url($code)) . '">' . "\n";
    }
    echo '<link rel="alternate" hreflang="x-default" href="' . esc_url(semigallia_seo_language_url('lv')) . '">' . "\n";

    echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
    echo '<meta property="og:description" content="' . esc_attr($description) . '">' . "\n";
    echo '<meta property="og:url" content="' . esc_url($canonical) . '">' . "\n";
    echo '<meta property="og:type" content="website">' . "\n";
    echo '<meta property="og:site_name" content="Semigallia">' . "\n";
    echo '<meta property="og:locale" content="' . esc_attr($locale) . '">' . "\n";
    echo '<meta property="og:locale:alternate" content="' . esc_attr($alternate_locale) . '">' . "\n";
    if ($image['url'] !== '') {
        echo '<meta property="og:image" content="' . esc_url($image['url']) . '">' . "\n";
        if ($image['width'] > 0 && $image['height'] > 0) {
            echo '<meta property="og:image:width" content="' . esc_attr((string) $image['width']) . '">' . "\n";
            echo '<meta property="og:image:height" content="' . esc_attr((string) $image['height']) . '">' . "\n";
        }
    }

    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr($title) . '">' . "\n";
    echo '<meta name="twitter:description" content="' . esc_attr($description) . '">' . "\n";
    if ($image['url'] !== '') {
        echo '<meta name="twitter:image" content="' . esc_url($image['url']) . '">' . "\n";
    }

    $data = semigallia_seo_structured_data($title, $description, $canonical, $language, semigallia_seo_logo_url());
    echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
}
add_action('wp_head', 'semigallia_seo_head', 1);

/**
 * Club logo for structured data. The sharing image stays separate.
 */
function semigallia_seo_logo_url(): string
{
    foreach (array('assets/images/logo-320.webp', 'assets/images/logo-320.png', 'assets/images/logo.png') as $relative) {
        $path = get_theme_file_path($relative);
        if (!is_string($path) || !is_readable($path)) {
            continue;
        }

        return get_theme_file_uri($relative);
    }

    return '';
}

/**
 * Organization and WebSite data from the SEO text and the visible contacts.
 *
 * @param array{url: string, width: int, height: int} $image
 * @return array<string, mixed>
 */
function semigallia_seo_structured_data(string $title, string $description, string $canonical, string $language, string $logo_url): array
{
    $organization = array(
        '@type' => 'Organization',
        '@id' => $canonical . '#organization',
        'name' => 'Semigallia',
        'url' => $canonical,
        'description' => $description,
    );
    if ($logo_url !== '') {
        $organization['logo'] = $logo_url;
    }

    $same_as = array();
    foreach (semigallia_contacts_items() as $item) {
        if ($item['type'] === 'email') {
            $organization['email'] = $item['text'];
        } elseif ($item['type'] === 'phone') {
            $organization['telephone'] = $item['text'];
        } elseif ($item['external'] && $item['href'] !== '') {
            $same_as[] = $item['href'];
        }
    }
    if ($same_as !== array()) {
        $organization['sameAs'] = $same_as;
    }

    return array(
        '@context' => 'https://schema.org',
        '@graph' => array(
            $organization,
            array(
                '@type' => 'WebSite',
                '@id' => $canonical . '#website',
                'url' => $canonical,
                'name' => $title,
                'description' => $description,
                'inLanguage' => $language,
                'publisher' => array(
                    '@id' => $canonical . '#organization',
                ),
            ),
        ),
    );
}
