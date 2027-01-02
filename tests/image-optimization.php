<?php
/**
 * Standalone checks for album image optimization, delivery, diagnostics, and AVIF isolation.
 *
 * These checks do not need WordPress. Run with:
 * php tests/image-optimization.php
 */

$semigallia_failures = 0;
$semigallia_root = dirname(__DIR__);

/**
 * @param mixed $expected
 * @param mixed $actual
 */
function semigallia_image_optimization_assert_same($expected, $actual, string $label): void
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

/**
 * @param mixed $value
 * @return mixed
 */
function apply_filters($hook, $value, ...$args)
{
    return $value;
}

function wp_image_editor_supports($args): bool
{
    return false;
}

$semigallia_opt_meta = array();

/**
 * @param mixed $default
 * @return mixed
 */
function get_post_meta($attachment_id, $key, $single = false)
{
    global $semigallia_opt_meta;

    return $semigallia_opt_meta[$attachment_id][$key] ?? '';
}

/**
 * @param mixed $value
 */
function update_post_meta($attachment_id, $key, $value): void
{
    global $semigallia_opt_meta;
    $semigallia_opt_meta[$attachment_id][$key] = $value;
}

function add_query_arg($key, $value, $url)
{
    $separator = str_contains((string) $url, '?') ? '&' : '?';

    return $url . $separator . rawurlencode((string) $key) . '=' . rawurlencode((string) $value);
}

require $semigallia_root . '/wp-content/plugins/semigallia-core/includes/images.php';

$images = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/images.php');
$diagnostics = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/image-diagnostics.php');
$gallery = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/gallery.php');
$plugin = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/semigallia-core.php');
$hero_admin = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/admin-hero.php');
$album_admin = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/admin-gallery.php');
$members = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/members.php');
$contacts = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/contacts.php');
$theme_album = (string) file_get_contents($semigallia_root . '/wp-content/themes/semigallia/single-semigallia_album.php');
$loader = (string) file_get_contents($semigallia_root . '/wp-content/themes/semigallia/inc/loader.php');
$js = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/assets/image-diagnostics.js');

semigallia_image_optimization_assert_same(false, str_contains($images, "Resize a WebP original into album-banner sizes"), 'album banner reencoding is no longer limited to WebP originals');
semigallia_image_optimization_assert_same(true, str_contains($images, "array('image/jpeg', 'image/png', 'image/webp')"), 'album banner reencoding accepts JPEG, PNG, and WebP originals');
semigallia_image_optimization_assert_same(true, str_contains($images, 'The original upload is not rewritten'), 'banner reencoding does not rewrite the original upload');
semigallia_image_optimization_assert_same(true, str_contains($images, 'function semigallia_album_banner_required_derivatives_ready'), 'required banner derivatives are verified before a success stamp');
semigallia_image_optimization_assert_same(true, str_contains($images, 'function semigallia_album_banner_profile_failure_error'), 'a leftover older banner file is not treated as a successful profile rebuild');
semigallia_image_optimization_assert_same(true, str_contains($plugin, 'includes/image-errors.php'), 'structured image errors stay in a focused module');
semigallia_image_optimization_assert_same(true, str_contains($images, "'retained_fallback'"), 'a failed required derivative can record a usable fallback');
semigallia_image_optimization_assert_same(true, str_contains($images, "'quality_recorded'"), 'recorded encoding quality is stored separately from configured quality');
semigallia_image_optimization_assert_same(true, str_contains($images, 'function semigallia_reoptimize_selected_image'), 'one selected photograph can be reoptimized explicitly');
semigallia_image_optimization_assert_same(true, str_contains($images, 'function semigallia_image_explicit_retry_allowed'), 'a blocked image is retried only after the failure is validated');
semigallia_image_optimization_assert_same(true, str_contains($images, 'semigallia_image_safe_copy'), 'backup copies still use the safe copy helper');
semigallia_image_optimization_assert_same(false, str_contains($images, 'chmod('), 'image processing does not change file permissions');
semigallia_image_optimization_assert_same(82, semigallia_album_banner_webp_quality_for_width(480), 'the shared 480 pixel banner file stays at quality 82');
semigallia_image_optimization_assert_same(75, semigallia_album_banner_webp_quality_for_width(768), 'the 768 pixel banner stays at the evaluated quality 75');
semigallia_image_optimization_assert_same(80, semigallia_album_banner_webp_quality_for_width(1280), 'the 1280 pixel banner stays at quality 80');
semigallia_image_optimization_assert_same(82, semigallia_album_banner_webp_quality_for_width(1920), 'the 1920 pixel banner stays at quality 82');
semigallia_image_optimization_assert_same(75, semigallia_hero_webp_quality_for_width(768), 'Hero 768 quality stays 75');
semigallia_image_optimization_assert_same(array(480, 768, 1280, 1920), semigallia_album_banner_variant_widths(), 'album banners keep the 480, 768, 1280, and 1920 candidates');
semigallia_image_optimization_assert_same(false, in_array(640, semigallia_album_banner_variant_widths(), true), 'the Hero 640 pixel candidate was not added to album banners');
semigallia_image_optimization_assert_same(true, str_contains($gallery, 'function semigallia_album_banner_delivery'), 'banner preload and markup still share one delivery helper');
semigallia_image_optimization_assert_same(true, str_contains($theme_album, 'semigallia_album_banner_delivery'), 'the album template still uses the shared banner delivery helper');
semigallia_image_optimization_assert_same(true, str_contains($loader, 'semigallia_album_banner_delivery'), 'album preload still uses the shared banner delivery helper');
semigallia_image_optimization_assert_same(true, str_contains($theme_album, 'semigallia_album_requested_photo_attachment_id'), 'photograph URLs still change banner priority');
semigallia_image_optimization_assert_same(true, str_contains($images, 'function semigallia_versioned_image_url'), 'delivered image URLs can use a persisted fingerprint');
semigallia_image_optimization_assert_same(true, str_contains($images, 'Public requests do not hash files'), 'public delivery does not hash files on each request');
semigallia_image_optimization_assert_same(
    'https://example.test/banner.webp',
    semigallia_versioned_image_url('https://example.test/banner.webp', 7, 'banner.webp'),
    'an unchanged image without a stored fingerprint keeps its URL'
);
$semigallia_opt_meta[7][SEMIGALLIA_IMAGE_DELIVERY_META] = array('banner.webp' => 'abc123def456');
semigallia_image_optimization_assert_same(
    'https://example.test/banner.webp?ver=abc123def456',
    semigallia_versioned_image_url('https://example.test/banner.webp', 7, 'banner.webp'),
    'a stored fingerprint versions only that image URL'
);
semigallia_image_optimization_assert_same(
    'https://example.test/other.webp',
    semigallia_versioned_image_url('https://example.test/other.webp', 7, 'other.webp'),
    'an unchanged sibling file is not given another image fingerprint'
);
semigallia_image_optimization_assert_same('generated', semigallia_image_outcome_state(array('status' => 'webp', 'reason' => 'converted')), 'a newly written WebP is recorded as generated');
semigallia_image_optimization_assert_same('current', semigallia_image_outcome_state(array('status' => 'webp', 'reason' => 'already_webp')), 'an existing WebP is recorded as current');
semigallia_image_optimization_assert_same('retained_smaller_source', semigallia_image_outcome_state(array('status' => 'retained', 'reason' => 'not_smaller')), 'a retained JPEG is recorded as the smaller source');
semigallia_image_optimization_assert_same('failed', semigallia_image_outcome_state(array('status' => 'failed', 'reason' => 'webp_encode')), 'a failed encode is recorded as failed');
semigallia_image_optimization_assert_same('blocked', semigallia_image_outcome_state(array('status' => 'failed', 'reason' => 'permission', 'error_code' => 'permission')), 'a permission failure is recorded as blocked');
semigallia_image_optimization_assert_same(true, str_contains($plugin, 'includes/image-diagnostics.php'), 'diagnostics stay in the Semigallia Core plugin');
semigallia_image_optimization_assert_same(true, str_contains($diagnostics, 'Attēla optimizācijas informācija'), 'the diagnostics panel uses the requested Latvian label');
semigallia_image_optimization_assert_same(true, str_contains($js, 'Faila nosaukums'), 'diagnostics show the file name');
semigallia_image_optimization_assert_same(true, str_contains($diagnostics, 'Nav zināms'), 'unknown diagnostic values stay unknown');
semigallia_image_optimization_assert_same(true, str_contains($diagnostics, 'WebP fails nebija mazāks par JPEG failu.'), 'a known JPEG retain reason can be shown');
semigallia_image_optimization_assert_same(true, str_contains($diagnostics, 'Atkārtoti optimizēt attēlu'), 'diagnostics include the reoptimize action');
semigallia_image_optimization_assert_same(true, str_contains($diagnostics, 'Salīdzināt attēlu formātus'), 'diagnostics include the optional format comparison');
semigallia_image_optimization_assert_same(true, str_contains($hero_admin, "semigallia_render_image_diagnostics(\$image_id, 'hero')"), 'Hero editing shows the shared diagnostics panel');
semigallia_image_optimization_assert_same(true, str_contains($album_admin, "semigallia_render_image_diagnostics(\$cover_id, 'album_cover')"), 'album cover editing shows the shared diagnostics panel');
semigallia_image_optimization_assert_same(true, str_contains($album_admin, 'semigallia_render_album_photo_diagnostics'), 'album photographs use one on-demand diagnostics panel');
semigallia_image_optimization_assert_same(true, str_contains($album_admin, 'data-semigallia-album-list'), 'album photographs stay in the existing list');
semigallia_image_optimization_assert_same(false, (bool) preg_match('/data-semigallia-album-list[\\s\\S]*semigallia_render_image_diagnostics\\(\\$photo_id/', $album_admin), 'album diagnostics are not rendered under every thumbnail');
semigallia_image_optimization_assert_same(true, str_contains($members, "semigallia_render_image_diagnostics(\$photo_id, 'member')"), 'member editing shows independent diagnostics');
semigallia_image_optimization_assert_same(true, str_contains($contacts, "semigallia_render_image_diagnostics((int) \$settings['image_id'], 'contacts')"), 'Contacts shows one shared photograph diagnostic');
semigallia_image_optimization_assert_same(true, str_contains($js, 'Notiek optimizācija'), 'the reoptimize button shows a Latvian progress label');
semigallia_image_optimization_assert_same(true, str_contains($js, 'details.open'), 'detailed diagnostics load only after the panel is expanded');
semigallia_image_optimization_assert_same(true, str_contains($diagnostics, 'function semigallia_image_format_support'), 'WebP and AVIF support is detected with native WordPress or PHP');
semigallia_image_optimization_assert_same(true, str_contains($diagnostics, 'sys_get_temp_dir()'), 'format comparison writes temporary files');
semigallia_image_optimization_assert_same(true, str_contains($diagnostics, 'wp_delete_file'), 'format comparison removes temporary files');
semigallia_image_optimization_assert_same(false, str_contains($images, 'image/avif'), 'the stable image pipeline does not deliver AVIF');
semigallia_image_optimization_assert_same(false, str_contains($loader, 'image/avif'), 'album preload does not request AVIF');
semigallia_image_optimization_assert_same(true, str_contains($diagnostics, 'Vienādi kvalitātes skaitļi nenozīmē vienādu vizuālo kvalitāti.'), 'the comparison does not treat equal quality numbers as equal visual quality');
semigallia_image_optimization_assert_same(true, str_contains($images, "SEMIGALLIA_IMAGE_VARIANT_VERSION = '5'"), 'unrelated media keep variant version 5');
semigallia_image_optimization_assert_same(true, str_contains($images, 'semigallia_webp_meets_size_threshold'), 'the 5 percent WebP rule stays in place');
semigallia_image_optimization_assert_same(false, str_contains($images, 'semigallia-album-banner-640'), 'album banners do not register a 640 pixel size');

if ($semigallia_failures > 0) {
    fwrite(STDERR, $semigallia_failures . " check(s) failed.\n");
    exit(1);
}

echo "All image optimization checks passed.\n";
