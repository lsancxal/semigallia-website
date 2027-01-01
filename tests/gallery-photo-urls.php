<?php
/**
 * Standalone checks for gallery photograph identifiers and album photo URLs.
 *
 * These checks do not need WordPress. Run with:
 * php tests/gallery-photo-urls.php
 */

$semigallia_failures = 0;
$semigallia_root = dirname(__DIR__);

/**
 * @param mixed $expected
 * @param mixed $actual
 */
function semigallia_photo_assert_same($expected, $actual, string $label): void
{
    global $semigallia_failures;

    if ($expected === $actual) {
        echo "ok  {$label}\n";
        return;
    }

    $semigallia_failures++;
    echo "fail  {$label}\n";
    echo '  expected ' . var_export($expected, true) . "\n";
    echo '  actual   ' . var_export($actual, true) . "\n";
}

if (!defined('ABSPATH')) {
    define('ABSPATH', $semigallia_root . '/');
}

function add_action(...$args): void
{
}

function add_filter(...$args): void
{
}

function wp_unslash($value)
{
    return $value;
}

function sanitize_text_field($value): string
{
    return trim(strip_tags((string) $value));
}

function sanitize_title($title): string
{
    return strtolower(trim((string) $title));
}

function home_url(string $path = ''): string
{
    return 'https://example.test' . $path;
}

function get_post_meta($post_id, $key, $single = false)
{
    if ((int) $post_id === 12 && $key === '_semigallia_album_slug') {
        return 'gudvanga2026';
    }

    return '';
}

function get_post($post_id)
{
    return null;
}

function add_query_arg($key, $value = null, $url = null): string
{
    if (is_array($key)) {
        $args = $key;
        $url = is_string($value) ? $value : '';
    } else {
        $args = array((string) $key => $value);
        $url = is_string($url) ? $url : '';
    }

    $parts = parse_url($url);
    $query = array();
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }
    foreach ($args as $name => $arg) {
        $query[$name] = $arg;
    }

    $built = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? 'example.test') . ($parts['path'] ?? '/');
    if ($query !== array()) {
        $built .= '?' . http_build_query($query);
    }

    return $built;
}

$_GET = array();

require $semigallia_root . '/wp-content/plugins/semigallia-core/includes/gallery.php';

semigallia_photo_assert_same(true, semigallia_gallery_photo_id_is_valid('df34d8k2'), 'the example photograph identifier is valid');
semigallia_photo_assert_same(false, semigallia_gallery_photo_id_is_valid('DF34D8K2'), 'uppercase identifiers are not stored as public identifiers');
semigallia_photo_assert_same(false, semigallia_gallery_photo_id_is_valid('df34d8k'), 'a short identifier is rejected');
semigallia_photo_assert_same(false, semigallia_gallery_photo_id_is_valid('df34d8k2x'), 'a long identifier is rejected');
semigallia_photo_assert_same(false, semigallia_gallery_photo_id_is_valid('df34-8k2'), 'punctuation is rejected');
semigallia_photo_assert_same(false, semigallia_gallery_photo_id_is_valid('123'), 'a WordPress attachment ID is not a public identifier');
semigallia_photo_assert_same('df34d8k2', semigallia_gallery_sanitize_photo_id('DF34D8K2'), 'a requested identifier is normalized to lowercase');
semigallia_photo_assert_same('', semigallia_gallery_sanitize_photo_id('photo.jpg'), 'a filename is rejected as a photograph identifier');
semigallia_photo_assert_same('', semigallia_gallery_sanitize_photo_id(array('df34d8k2')), 'an array query value is rejected');

$generated = array();
for ($index = 0; $index < 40; $index++) {
    $photo_id = semigallia_gallery_random_photo_id();
    semigallia_photo_assert_same(true, semigallia_gallery_photo_id_is_valid($photo_id), 'generated identifier ' . $index . ' uses eight lowercase letters or digits');
    $generated[$photo_id] = true;
}
semigallia_photo_assert_same(true, count($generated) > 1, 'generated identifiers are not a constant value');

$taken = array('aaaaaaaa' => true);
$fresh = semigallia_gallery_new_photo_id($taken);
semigallia_photo_assert_same(true, semigallia_gallery_photo_id_is_valid($fresh), 'collision handling still returns a valid identifier');
semigallia_photo_assert_same(false, isset($taken[$fresh]), 'a taken identifier is not reused');

$_GET['photo'] = 'Df34d8k2';
semigallia_photo_assert_same('df34d8k2', semigallia_gallery_requested_photo_id(), 'the photo query is sanitized');
$_GET['photo'] = 'nope';
semigallia_photo_assert_same('', semigallia_gallery_requested_photo_id(), 'an invalid photo query is discarded');
$_GET['photo'] = array('df34d8k2');
semigallia_photo_assert_same('', semigallia_gallery_requested_photo_id(), 'an array photo query is discarded');

$_GET = array(
    'lang' => 'en',
    'preview' => '1',
    'photo' => 'df34d8k2',
);

semigallia_photo_assert_same(
    'https://example.test/galerija/gudvanga2026/?lang=en&preview=1&photo=df34d8k2',
    semigallia_gallery_album_request_url(12, 'df34d8k2'),
    'a photograph URL keeps the album path, language, and other query arguments'
);
semigallia_photo_assert_same(
    'https://example.test/galerija/gudvanga2026/?lang=en&preview=1',
    semigallia_gallery_album_request_url(12),
    'removing the photograph identifier restores the album URL and keeps other arguments'
);
semigallia_photo_assert_same(
    'https://example.test/galerija/gudvanga2026/?lang=en&preview=1',
    semigallia_gallery_album_request_url(12, 'bad'),
    'an invalid photograph identifier is omitted from the album URL'
);

$gallery_php = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/gallery.php');
$admin_php = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/admin-gallery.php');
$album_php = (string) file_get_contents($semigallia_root . '/wp-content/themes/semigallia/single-semigallia_album.php');
$album_js = (string) file_get_contents($semigallia_root . '/wp-content/themes/semigallia/assets/js/gallery-album.js');
$labels_php = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/admin-labels.php');
$seo_php = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/seo-crawl.php');

semigallia_photo_assert_same(true, str_contains($gallery_php, "'_semigallia_gallery_photo_id'"), 'photograph identifiers are stored as attachment metadata');
semigallia_photo_assert_same(true, str_contains($gallery_php, 'semigallia_gallery_assign_missing_photo_ids'), 'existing photographs receive identifiers through a migration');
semigallia_photo_assert_same(true, str_contains($gallery_php, "\$vars[] = 'photo'"), 'the photo query remains a public album query argument');
semigallia_photo_assert_same(true, str_contains($admin_php, 'semigallia_gallery_photo_public_id($photo_id)'), 'saving an album assigns identifiers without regenerating stored ones');
semigallia_photo_assert_same(false, str_contains($admin_php, '_semigallia_gallery_photo_id'), 'the administration form does not expose photograph identifiers');
semigallia_photo_assert_same(true, str_contains($album_php, 'data-photo-id='), 'album photographs expose the public identifier to the lightbox');
semigallia_photo_assert_same(true, str_contains($gallery_php, 'semigallia_gallery_normalize_photo_query'), 'an invalid photograph query is removed on the album request');
semigallia_photo_assert_same(true, str_contains($album_php, 'data-photo-share'), 'the photograph viewer adds a photograph share button');
semigallia_photo_assert_same(true, str_contains($album_php, 'data-album-share'), 'album sharing stays on the album banner');
semigallia_photo_assert_same(true, str_contains($gallery_php, 'semigallia_gallery_requested_photo_id'), 'album SEO can read a direct photograph query');
semigallia_photo_assert_same(true, str_contains($gallery_php, "semigallia_album_photo_attachment_id(\$post_id, \$photo_id)"), 'a valid photograph URL can supply sharing metadata');
semigallia_photo_assert_same(true, str_contains($gallery_php, 'function semigallia_album_requested_photo_attachment_id'), 'invalid photograph identifiers do not become a requested album photograph');
semigallia_photo_assert_same(true, str_contains($gallery_php, 'esc_url($canonical)'), 'photograph URLs keep the album canonical address');
semigallia_photo_assert_same(true, str_contains($gallery_php, "semigallia_album_language_url(\$post_id, \$language)"), 'canonical policy stays on the album language URL');
semigallia_photo_assert_same(true, str_contains($seo_php, "\$robots['noindex'] = true;"), 'a valid photograph URL is not indexed as a duplicate album page');
semigallia_photo_assert_same(true, str_contains($seo_php, 'semigallia_album_photo_attachment_id($album_id, $photo_id) > 0'), 'only a valid photograph URL is kept out of the index');
semigallia_photo_assert_same(true, str_contains($album_js, 'history.pushState'), 'opening a photograph updates the URL without a reload');
semigallia_photo_assert_same(true, str_contains($album_js, 'history.replaceState'), 'photograph navigation replaces the current history entry');
semigallia_photo_assert_same(true, str_contains($album_js, 'popstate'), 'browser Back and Forward stay tied to the lightbox');
semigallia_photo_assert_same(true, str_contains($album_js, 'searchParams.delete("photo")'), 'closing the lightbox removes only the photo query argument');
semigallia_photo_assert_same(true, str_contains($album_js, 'photo.dataset.full'), 'the lightbox still loads the high-resolution file only for the opened photograph');
$album_fields_start = strpos($labels_php, 'function semigallia_gallery_album_label_fields');
$lightbox_fields_start = strpos($labels_php, 'function semigallia_gallery_lightbox_label_fields');
$album_fields = ($album_fields_start !== false && $lightbox_fields_start !== false)
    ? substr($labels_php, $album_fields_start, $lightbox_fields_start - $album_fields_start)
    : '';
semigallia_photo_assert_same(true, str_contains($labels_php, 'function semigallia_gallery_lightbox_label_fields'), 'lightbox screen-reader labels have their own gallery field list');
semigallia_photo_assert_same(false, str_contains($album_fields, 'gallery_close'), 'the album page text list no longer includes the close label');
semigallia_photo_assert_same(false, str_contains($album_fields, 'gallery_prev'), 'the album page text list no longer includes the previous label');
semigallia_photo_assert_same(false, str_contains($album_fields, 'gallery_next'), 'the album page text list no longer includes the next label');
semigallia_photo_assert_same(true, str_contains($labels_php, 'Šie teksti ir paredzēti ekrāna lasītājiem un lapā netiek rādīti.'), 'the lightbox label section says the texts are for screen readers');
semigallia_photo_assert_same(true, str_contains($labels_php, 'semigallia_save_gallery_lightbox_labels'), 'saving lightbox labels does not reuse the album page text form');
semigallia_photo_assert_same(true, str_contains($album_php, 'screen-reader-text'), 'the public lightbox still keeps the control labels for screen readers');
semigallia_photo_assert_same(true, str_contains($album_php, "semigallia_content('gallery_close')"), 'the public lightbox still reads the saved close label');
semigallia_photo_assert_same(true, str_contains($album_php, "semigallia_content('gallery_prev')"), 'the public lightbox still reads the saved previous label');
semigallia_photo_assert_same(true, str_contains($album_php, "semigallia_content('gallery_next')"), 'the public lightbox still reads the saved next label');

if ($semigallia_failures > 0) {
    fwrite(STDERR, $semigallia_failures . " check(s) failed.\n");
    exit(1);
}

echo "All standalone gallery photograph URL checks passed.\n";
