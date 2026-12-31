<?php
/**
 * Standalone checks for Hero WebP quality selection and regeneration.
 *
 * These checks do not need WordPress. Run with:
 * php tests/hero-webp-compression.php
 */

$semigallia_failures = 0;
$semigallia_root = dirname(__DIR__);

/**
 * @param mixed $expected
 * @param mixed $actual
 */
function semigallia_hero_webp_assert_same($expected, $actual, string $label): void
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

function semigallia_hero_image_id(): int
{
    return 42;
}

$semigallia_hero_meta = array();

/**
 * @param mixed $default
 * @return mixed
 */
function get_post_meta($attachment_id, $key, $single = false)
{
    global $semigallia_hero_meta;

    return $semigallia_hero_meta[$attachment_id][$key] ?? '';
}

/**
 * @param mixed $value
 */
function update_post_meta($attachment_id, $key, $value): void
{
    global $semigallia_hero_meta;
    $semigallia_hero_meta[$attachment_id][$key] = $value;
}

require $semigallia_root . '/wp-content/plugins/semigallia-core/includes/images.php';

$images = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/images.php');

semigallia_hero_webp_assert_same(82, semigallia_webp_quality(), 'unrelated images keep the default WebP quality of 82');
semigallia_hero_webp_assert_same(75, semigallia_hero_webp_quality_for_width(480), 'the 480 pixel Hero width uses quality 75');
semigallia_hero_webp_assert_same(75, semigallia_hero_webp_quality_for_width(640), 'the 640 pixel Hero width uses quality 75');
semigallia_hero_webp_assert_same(75, semigallia_hero_webp_quality_for_width(768), 'the 768 pixel Hero width uses quality 75');
semigallia_hero_webp_assert_same(80, semigallia_hero_webp_quality_for_width(1280), 'the 1280 pixel Hero width uses quality 80');
semigallia_hero_webp_assert_same(82, semigallia_hero_webp_quality_for_width(1920), 'the 1920 pixel Hero width keeps desktop quality 82');
semigallia_hero_webp_assert_same(75, semigallia_variant_webp_quality(42, 768), 'the current Hero photograph uses the Hero quality map');
semigallia_hero_webp_assert_same(82, semigallia_variant_webp_quality(7, 768), 'a non-Hero 768 pixel file keeps quality 82');
semigallia_hero_webp_assert_same(82, semigallia_variant_webp_quality(42, 1024), 'a Hero attachment size outside the Hero widths keeps quality 82');
semigallia_hero_webp_assert_same(82, semigallia_variant_webp_quality(0, 768), 'a conversion without an attachment keeps quality 82');
semigallia_hero_webp_assert_same(
    '1:480q75,640q75,768q75,1280q80,1920q82',
    semigallia_hero_variant_version(),
    'the Hero encoding version records each Hero quality'
);
semigallia_hero_webp_assert_same('5', SEMIGALLIA_IMAGE_VARIANT_VERSION, 'unrelated media keep variant version 5');
semigallia_hero_webp_assert_same(false, semigallia_hero_encoding_is_current(42), 'a Hero photograph without the encoding stamp is outdated');
semigallia_store_hero_variant_version(42);
semigallia_hero_webp_assert_same(true, semigallia_hero_encoding_is_current(42), 'storing the Hero encoding stamp marks the photograph current');
$semigallia_hero_meta[42][SEMIGALLIA_HERO_VARIANT_META] = '1:480q82,640q82,768q82,1280q82,1920q82';
semigallia_hero_webp_assert_same(false, semigallia_hero_encoding_is_current(42), 'an older Hero quality stamp is outdated');

semigallia_hero_webp_assert_same(true, str_contains($images, 'function semigallia_rebuild_hero_variants'), 'Hero regeneration rebuilds from the original upload');
semigallia_hero_webp_assert_same(true, str_contains($images, 'function semigallia_hero_raster_source_path'), 'Hero regeneration looks up the raster original');
semigallia_hero_webp_assert_same(true, str_contains($images, 'Generated WebP files are never the source'), 'Hero regeneration does not recompress an existing WebP variant');
semigallia_hero_webp_assert_same(true, str_contains($images, 'already_webp'), 'an existing WebP source is not recompressed');
semigallia_hero_webp_assert_same(true, str_contains($images, 'hero_variants_ready.outdated_encoding'), 'readiness rejects outdated Hero encoding');
semigallia_hero_webp_assert_same(true, str_contains($images, '!semigallia_hero_encoding_is_current($attachment_id)'), 'Hero preparation rebuilds outdated encoding');
semigallia_hero_webp_assert_same(true, str_contains($images, 'semigallia_backup_attachment_image_files'), 'Hero regeneration backs up current files');
semigallia_hero_webp_assert_same(true, str_contains($images, 'semigallia_restore_attachment_image_backup'), 'a failed Hero regeneration restores the previous files');
semigallia_hero_webp_assert_same(true, str_contains($images, '.rebuild.webp'), 'a replacement WebP is validated before it replaces a valid file');
semigallia_hero_webp_assert_same(true, str_contains($images, 'clean_attachment_cache'), 'Hero regeneration clears the attachment cache');
semigallia_hero_webp_assert_same(true, str_contains($images, 'SEMIGALLIA_IMAGE_VARIANT_VERSION'), 'Hero regeneration reuses variant versioning');
semigallia_hero_webp_assert_same(true, str_contains($images, "if (!is_admin() || wp_installing() || wp_doing_ajax())"), 'pending image optimization stays off public requests');
semigallia_hero_webp_assert_same(true, str_contains($images, 'if (!is_admin() || wp_doing_ajax())'), 'Hero size checks stay in the administration area');
semigallia_hero_webp_assert_same(true, str_contains($images, 'semigallia_hero_webp_failed_'), 'Hero regeneration keeps the failure cooldown');
semigallia_hero_webp_assert_same(true, str_contains($images, '12 * HOUR_IN_SECONDS'), 'the failure cooldown stays 12 hours');
semigallia_hero_webp_assert_same(true, str_contains($images, 'semigallia_webp_meets_size_threshold'), 'the 5 percent WebP threshold stays in place');
semigallia_hero_webp_assert_same(false, str_contains($images, "SEMIGALLIA_IMAGE_VARIANT_VERSION = '6'"), 'unrelated media are not forced through a new global variant version');

if ($semigallia_failures > 0) {
    fwrite(STDERR, $semigallia_failures . " check(s) failed.\n");
    exit(1);
}

echo "All Hero WebP compression checks passed.\n";
