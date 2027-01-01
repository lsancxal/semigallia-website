<?php
/**
 * Standalone Hero focal-point checks. Does not need WordPress.
 *
 * php tests/hero-focal.php
 */

$semigallia_failures = 0;
$semigallia_root = dirname(__DIR__);

/**
 * @param mixed $expected
 * @param mixed $actual
 */
function semigallia_focal_assert_same($expected, $actual, string $label): void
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

require $semigallia_root . '/wp-content/plugins/semigallia-core/includes/content.php';

semigallia_focal_assert_same(50, semigallia_sanitize_hero_focal_value('50'), 'a stored center value is kept');
semigallia_focal_assert_same(0, semigallia_sanitize_hero_focal_value('0'), 'the minimum focal value is kept');
semigallia_focal_assert_same(100, semigallia_sanitize_hero_focal_value('100'), 'the maximum focal value is kept');
semigallia_focal_assert_same(0, semigallia_sanitize_hero_focal_value('-4'), 'a value below 0 is clamped to 0');
semigallia_focal_assert_same(100, semigallia_sanitize_hero_focal_value('140'), 'a value above 100 is clamped to 100');
semigallia_focal_assert_same(22, semigallia_sanitize_hero_focal_value('', 22), 'an empty value keeps the fallback');
semigallia_focal_assert_same(22, semigallia_sanitize_hero_focal_value('   ', 22), 'a blank value keeps the fallback');
semigallia_focal_assert_same(22, semigallia_sanitize_hero_focal_value('abc', 22), 'an invalid value keeps the fallback');
semigallia_focal_assert_same(22, semigallia_sanitize_hero_focal_value('12.5', 22), 'a decimal value keeps the fallback');
semigallia_focal_assert_same(22, semigallia_sanitize_hero_focal_value(null, 22), 'a missing value keeps the fallback');
semigallia_focal_assert_same(18, semigallia_sanitize_hero_focal_value(18), 'an integer value is kept');
semigallia_focal_assert_same(0, semigallia_sanitize_hero_focal_value(-8), 'a negative integer is clamped to 0');
semigallia_focal_assert_same(100, semigallia_sanitize_hero_focal_value(140), 'an integer above 100 is clamped to 100');
semigallia_focal_assert_same(100, semigallia_sanitize_hero_focal_value('150', 33), 'an out-of-range posted number is clamped');
semigallia_focal_assert_same(40, semigallia_sanitize_hero_focal_value('40', 12), 'a valid posted number replaces the fallback');

$semigallia_hero_admin = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/admin-hero.php');
$semigallia_positioning = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/image-positioning.php');
$semigallia_hero_js = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/assets/admin.js');
$semigallia_hero_css = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/assets/admin.css');
$semigallia_public_hero = (string) file_get_contents($semigallia_root . '/wp-content/themes/semigallia/template-parts/hero.php');
$semigallia_public_css = (string) file_get_contents($semigallia_root . '/wp-content/themes/semigallia/assets/css/hero.css');
$semigallia_images = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/images.php');

semigallia_focal_assert_same(true, str_contains($semigallia_positioning, 'data-semigallia-focal-<?php echo $axis; ?>-input'), 'the shared editor includes numeric inputs for each crop axis');
semigallia_focal_assert_same(true, str_contains($semigallia_positioning, "'x' => 'Horizontālais novietojums'"), 'the shared editor includes a horizontal numeric input');
semigallia_focal_assert_same(true, str_contains($semigallia_positioning, "'y' => 'Vertikālais novietojums'"), 'the shared editor includes a vertical numeric input');
semigallia_focal_assert_same(true, str_contains($semigallia_hero_admin, "'name_prefix' => 'hero[crop]'"), 'Hero crop values are posted under hero[crop]');
semigallia_focal_assert_same(true, str_contains($semigallia_hero_admin, 'semigallia_render_image_positioning_editor'), 'the Hero page uses the shared positioning editor');
semigallia_focal_assert_same(true, str_contains($semigallia_positioning, 'Atjaunot centru'), 'the reset button uses the Latvian label');
semigallia_focal_assert_same(true, str_contains($semigallia_positioning, "Horizontālais novietojums"), 'the horizontal numeric input has a Latvian accessibility label');
semigallia_focal_assert_same(true, str_contains($semigallia_positioning, "Vertikālais novietojums"), 'the vertical numeric input has a Latvian accessibility label');
semigallia_focal_assert_same(true, str_contains($semigallia_positioning, '>%</span>') || str_contains($semigallia_positioning, '> %'), 'the percentage unit is shown next to the numeric inputs');
semigallia_focal_assert_same(true, str_contains($semigallia_hero_admin, 'semigallia_posted_device_crops'), 'Hero save sanitizes crop values on the server');
semigallia_focal_assert_same(false, str_contains($semigallia_hero_admin, 'Restore center'), 'the Hero admin form does not add an English reset label');
semigallia_focal_assert_same(true, str_contains($semigallia_hero_js, 'Ievadiet skaitli no 0 līdz 100.'), 'empty focal input uses a Latvian validation message');
semigallia_focal_assert_same(true, str_contains($semigallia_hero_js, 'Vērtībai jābūt no 0 līdz 100.'), 'out-of-range focal input uses a Latvian validation message');
semigallia_focal_assert_same(true, str_contains($semigallia_hero_css, '.semigallia-focal-controls'), 'the admin stylesheet aligns the slider and numeric input');
semigallia_focal_assert_same(true, str_contains($semigallia_hero_css, 'focus-visible'), 'the focal controls keep a visible keyboard focus style');
semigallia_focal_assert_same(true, str_contains($semigallia_public_hero, 'object-position: %1$d%% %2$d%%'), 'the public Hero still applies the saved focal point');
semigallia_focal_assert_same(true, str_contains($semigallia_public_hero, "'loading' => 'eager'"), 'the public Hero photograph stays eagerly loaded');
semigallia_focal_assert_same(true, str_contains($semigallia_public_hero, 'semigallia_hero_image_srcset'), 'the public Hero photograph keeps responsive candidates');
semigallia_focal_assert_same(true, str_contains($semigallia_public_css, 'object-fit: var(--crop-fit, cover)'), 'the public Hero photograph still uses cover fitting');
semigallia_focal_assert_same(true, str_contains($semigallia_public_css, 'aspect-ratio: 3 / 2'), 'the public mobile Hero frame stays 3 / 2');
semigallia_focal_assert_same(true, str_contains($semigallia_public_css, 'min-height: 32vw'), 'the public desktop Hero frame stays 32vw tall');
semigallia_focal_assert_same(true, str_contains($semigallia_public_css, 'min-height: 40vw'), 'the public tablet Hero frame stays 40vw tall');
semigallia_focal_assert_same(true, str_contains($semigallia_images, "add_image_size('semigallia-hero-1920', 1920, 0, false)"), 'Hero optimization still keeps uncropped responsive sizes');
semigallia_focal_assert_same(true, str_contains($semigallia_hero_css, 'aspect-ratio: 100 / 32'), 'the admin Hero desktop preview uses the public desktop proportion');
semigallia_focal_assert_same(true, str_contains($semigallia_hero_admin, 'Pielāgot fotogrāfijas novietojumu') || str_contains($semigallia_positioning, 'Pielāgot fotogrāfijas novietojumu'), 'Hero positioning stays collapsed under the Latvian summary');

/**
 * Whether cover fitting crops an axis.
 *
 * @return array{0: bool, 1: bool}
 */
function semigallia_focal_cover_axes(float $image_ratio, float $frame_ratio): array
{
    return array($image_ratio > $frame_ratio, $image_ratio < $frame_ratio);
}

$semigallia_placeholder = semigallia_focal_cover_axes(606 / 857, 3 / 1);
semigallia_focal_assert_same(false, $semigallia_placeholder[0], 'the current portrait Hero placeholder has no horizontal crop in the 3:1 admin preview');
semigallia_focal_assert_same(true, $semigallia_placeholder[1], 'the current portrait Hero placeholder is cropped vertically in the 3:1 admin preview');

$semigallia_photo = 3600 / 2400;
semigallia_focal_assert_same(false, semigallia_focal_cover_axes($semigallia_photo, 3 / 1)[0], 'a 3:2 Hero photo has no horizontal crop in the admin preview');
semigallia_focal_assert_same(true, semigallia_focal_cover_axes($semigallia_photo, 3 / 1)[1], 'a 3:2 Hero photo is cropped vertically in the admin preview');
semigallia_focal_assert_same(false, semigallia_focal_cover_axes($semigallia_photo, 100 / 32)[0], 'a 3:2 Hero photo has no horizontal crop on the public desktop frame');
semigallia_focal_assert_same(true, semigallia_focal_cover_axes($semigallia_photo, 100 / 32)[1], 'a 3:2 Hero photo is cropped vertically on the public desktop frame');
semigallia_focal_assert_same(false, semigallia_focal_cover_axes($semigallia_photo, 100 / 40)[0], 'a 3:2 Hero photo has no horizontal crop on the public tablet frame');
semigallia_focal_assert_same(true, semigallia_focal_cover_axes($semigallia_photo, 100 / 40)[1], 'a 3:2 Hero photo is cropped vertically on the public tablet frame');
semigallia_focal_assert_same(false, semigallia_focal_cover_axes($semigallia_photo, 3 / 2)[0], 'a 3:2 Hero photo fills the public mobile frame without cropping');
semigallia_focal_assert_same(false, semigallia_focal_cover_axes($semigallia_photo, 3 / 2)[1], 'a 3:2 Hero photo fills the public mobile frame without vertical cropping');

$semigallia_wide = 3840 / 2160;
semigallia_focal_assert_same(false, semigallia_focal_cover_axes($semigallia_wide, 3 / 1)[0], 'a 16:9 Hero photo has no horizontal crop in the admin preview');
semigallia_focal_assert_same(true, semigallia_focal_cover_axes($semigallia_wide, 3 / 2)[0], 'a 16:9 Hero photo is cropped horizontally on the public mobile frame');
semigallia_focal_assert_same(true, semigallia_focal_cover_axes(3.5, 3 / 1)[0], 'an ultrawide Hero photo is cropped horizontally in the admin preview');
semigallia_focal_assert_same(true, semigallia_focal_cover_axes(2400 / 900, 100 / 40)[0], 'a 2400 by 900 Hero photo is cropped horizontally on the public tablet frame');

if ($semigallia_failures > 0) {
    fwrite(STDERR, $semigallia_failures . " check(s) failed.\n");
    exit(1);
}

echo "All standalone Hero focal checks passed.\n";
