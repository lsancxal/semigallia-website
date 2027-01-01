<?php
/**
 * Standalone checks for the album page redesign helpers and markup.
 *
 * These checks do not need WordPress. Run with:
 * php tests/album-page.php
 */

$semigallia_failures = 0;
$semigallia_root = dirname(__DIR__);

/**
 * @param mixed $expected
 * @param mixed $actual
 */
function semigallia_album_assert_same($expected, $actual, string $label): void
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

function __($text, $domain = null)
{
    return $text;
}

$semigallia_album_meta = array();
$semigallia_album_language = 'lv';

function metadata_exists($meta_type, $object_id, $meta_key): bool
{
    global $semigallia_album_meta;

    return isset($semigallia_album_meta[$object_id][$meta_key]);
}

function get_post_meta($post_id, $key, $single = false)
{
    global $semigallia_album_meta;

    return $semigallia_album_meta[$post_id][$key] ?? '';
}

function semigallia_current_language(): string
{
    global $semigallia_album_language;

    return $semigallia_album_language;
}

require $semigallia_root . '/wp-content/plugins/semigallia-core/includes/content.php';
require $semigallia_root . '/wp-content/plugins/semigallia-core/includes/image-positioning.php';
require $semigallia_root . '/wp-content/plugins/semigallia-core/includes/gallery.php';

semigallia_album_assert_same(array(50, 50), semigallia_album_cover_focal(21), 'a missing album focal point stays centered');

$semigallia_album_meta[21]['_semigallia_album_cover_focal_x'] = '18';
$semigallia_album_meta[21]['_semigallia_album_cover_focal_y'] = '72';
$default_crop = array('fit' => 'cover', 'x' => 18, 'y' => 72, 'zoom' => 100);
semigallia_album_assert_same(array('desktop' => $default_crop), semigallia_album_banner_crops(21), 'old focal point is inherited by all devices');
$semigallia_album_meta[21]['_semigallia_banner_crops'] = array('mobile' => array('fit' => 'contain', 'x' => -5, 'y' => 117, 'zoom' => 345));
semigallia_album_assert_same(array('fit' => 'contain', 'x' => 0, 'y' => 100, 'zoom' => 300), semigallia_album_banner_crops(21)['mobile'], 'mobile crop is independent and bounded');
semigallia_album_assert_same(array(18, 72), semigallia_album_cover_focal(21), 'a saved album focal point is returned');

$semigallia_album_meta[31]['_wp_attachment_image_alt'] = '';
semigallia_album_assert_same(
    'Kilkim Zaibu, 2. fotogrāfija no 11',
    semigallia_album_photo_accessible_name(31, 'Kilkim Zaibu', 1, 11, array('', 'Cits')),
    'an empty Latvian alt text uses the album title and photograph position'
);

$semigallia_album_language = 'en';
semigallia_album_assert_same(
    'Kilkim Zaibu, photo 2 of 11',
    semigallia_album_photo_accessible_name(31, 'Kilkim Zaibu', 1, 11, array('', 'Other')),
    'an empty English alt text uses the album title and photograph position'
);

$semigallia_album_language = 'lv';
$semigallia_album_meta[32]['_wp_attachment_image_alt'] = 'Vairogs';
semigallia_album_assert_same(
    'Vairogs',
    semigallia_album_photo_accessible_name(32, 'Kilkim Zaibu', 0, 11, array('Vairogs', 'Ugunskurs')),
    'a unique alt text stays unchanged'
);
semigallia_album_assert_same(
    'Vairogs, 1',
    semigallia_album_photo_accessible_name(32, 'Kilkim Zaibu', 0, 11, array('Vairogs', 'Vairogs')),
    'a repeated alt text adds the photograph position'
);

semigallia_album_assert_same(
    array(
        'semigallia-album-banner-480',
        'semigallia-album-banner-768',
        'semigallia-album-banner-1280',
        'semigallia-album-banner-1920',
    ),
    semigallia_album_banner_size_names(),
    'the album banner uses the uncropped banner sizes'
);
semigallia_album_assert_same(
    array(
        'semigallia-gallery-preview-320',
        'semigallia-gallery-preview-384',
        'semigallia-gallery-preview-480',
        'medium_large',
        'semigallia-gallery-preview-960',
    ),
    semigallia_album_preview_size_names(),
    'album thumbnails use the 320, 384, 480, existing 768, and 960 preview sizes'
);
semigallia_album_assert_same('100vw', semigallia_album_banner_sizes_attr(), 'the album banner fills the viewport width');
semigallia_album_assert_same(
    true,
    str_contains(semigallia_album_preview_sizes_attr(), '/ 4'),
    'desktop album thumbnails use a four-column sizes hint'
);
semigallia_album_assert_same('Dalīties', semigallia_content_defaults()['gallery_share']['lv'], 'the share default matches the mockup label');
semigallia_album_assert_same('Foto', semigallia_content_defaults()['gallery_photographer']['lv'], 'the photographer default matches the mockup label');

$album_php = (string) file_get_contents($semigallia_root . '/wp-content/themes/semigallia/single-semigallia_album.php');
$album_css = (string) file_get_contents($semigallia_root . '/wp-content/themes/semigallia/assets/css/gallery.css');
$base_css = (string) file_get_contents($semigallia_root . '/wp-content/themes/semigallia/assets/css/base.css');
$album_js = (string) file_get_contents($semigallia_root . '/wp-content/themes/semigallia/assets/js/gallery-album.js');
$admin_php = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/admin-gallery.php');
$images_php = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/images.php');
$loader_php = (string) file_get_contents($semigallia_root . '/wp-content/themes/semigallia/inc/loader.php');
$gallery_php = (string) file_get_contents($semigallia_root . '/wp-content/themes/semigallia/template-parts/gallery.php');
$header_php = (string) file_get_contents($semigallia_root . '/wp-content/themes/semigallia/header.php');
$footer_php = (string) file_get_contents($semigallia_root . '/wp-content/themes/semigallia/footer.php');

semigallia_album_assert_same(true, str_contains($album_php, 'class="album-banner"'), 'the album page renders a full-width cover banner');
semigallia_album_assert_same(true, str_contains($album_php, 'get_header()'), 'the album page keeps the site header');
semigallia_album_assert_same(true, str_contains($album_php, 'get_footer()'), 'the album page keeps the site footer');
semigallia_album_assert_same(true, strpos($album_php, 'album-page__description') > strpos($album_php, 'class="album-banner__copy"') && strpos($album_php, 'album-page__description') < strpos($album_php, 'class="album-page__meta"'), 'optional description sits inside the banner above metadata');
semigallia_album_assert_same(true, str_contains($album_php, 'semigallia_gallery_photo_count_label'), 'album metadata uses the pluralized photograph count');
semigallia_album_assert_same(true, str_contains($album_php, 'data-album-share'), 'the album banner keeps the share action');
semigallia_album_assert_same(true, str_contains($album_php, 'semigallia_gallery_home_url'), 'the album banner keeps the back link');
semigallia_album_assert_same(true, str_contains($album_css, 'object-position: var(--crop-position)'), 'the album cover applies the saved focal point');
semigallia_album_assert_same(true, str_contains($album_php, 'data-album-lightbox-dialog'), 'the existing lightbox dialog stays on the album page');
semigallia_album_assert_same(true, str_contains($album_php, 'data-photo-share'), 'the photograph viewer can share the current photograph');
semigallia_album_assert_same(true, str_contains($album_php, 'data-album-share'), 'album sharing stays on the cover banner');
semigallia_album_assert_same(false, str_contains($album_php, 'album-lightbox__backdrop'), 'the photograph viewer no longer uses the old framed backdrop');
$lightbox_start = strpos($album_php, 'data-album-lightbox');
$lightbox_markup = $lightbox_start === false ? '' : substr($album_php, $lightbox_start);
semigallia_album_assert_same(false, str_contains($lightbox_markup, 'photographer'), 'the viewer does not show a photographer credit');
semigallia_album_assert_same(true, str_contains($album_css, 'min-height: clamp(240px, 72vw, 300px)'), 'the mobile album banner follows the mockup height');
semigallia_album_assert_same(true, str_contains($album_css, 'min-height: clamp(340px, 24.5vw, 420px)'), 'the desktop album banner follows the mockup height');
semigallia_album_assert_same(true, str_contains($album_css, 'nth-child(n + 7)'), 'the mobile album grid starts with six photographs');
semigallia_album_assert_same(true, str_contains($album_css, 'nth-child(n + 10)'), 'the tablet album grid starts with nine photographs');
semigallia_album_assert_same(true, str_contains($album_css, 'nth-child(n + 13)'), 'the desktop album grid starts with twelve photographs');
semigallia_album_assert_same(true, str_contains($album_css, '/ 4)'), 'the desktop album grid uses four columns');
semigallia_album_assert_same(true, str_contains($album_css, '.gallery:not(.is-paged) .album-card:nth-child(n + 4)'), 'the homepage gallery still starts with three desktop cards');
semigallia_album_assert_same(array('mobile' => 6, 'tablet' => 9, 'desktop' => 12), semigallia_album_grid_batch_sizes(), 'album batches are three rows of the current column count');
semigallia_album_assert_same(true, str_contains($album_js, 'return columnCount() * rows;'), 'progressive loading derives the batch from columns and rows');
semigallia_album_assert_same(true, str_contains($album_js, 'const rows = 3;'), 'album batches keep three rows');
semigallia_album_assert_same(true, str_contains($album_php, '$batch_sizes[\'desktop\']'), 'the album page uses the desktop batch for the first server-rendered photographs');
semigallia_album_assert_same(true, str_contains($album_js, 'if (shown < batchSize())'), 'a breakpoint change does not hide photographs that are already visible');
semigallia_album_assert_same(true, str_contains($album_js, 'event.key === "Tab"'), 'the lightbox keeps keyboard focus inside the dialog');
semigallia_album_assert_same(true, str_contains($admin_php, 'semigallia_album_cover_focal_x'), 'album editing stores a horizontal cover focal point');
semigallia_album_assert_same(true, str_contains($admin_php, 'semigallia_album_cover_focal_y'), 'album editing stores a vertical cover focal point');
semigallia_album_assert_same(true, str_contains($admin_php, 'semigallia_render_image_positioning_editor'), 'album editing uses the shared positioning editor');
semigallia_album_assert_same(false, str_contains($admin_php, 'Banera fotogrāfija'), 'the optional banner photograph selector is gone');
$semigallia_positioning = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/image-positioning.php');
semigallia_album_assert_same(true, str_contains($semigallia_positioning, 'Horizontālais novietojums'), 'the album horizontal placement label uses the requested Latvian wording');
semigallia_album_assert_same(true, str_contains($semigallia_positioning, 'Vertikālais novietojums'), 'the album vertical placement label uses the requested Latvian wording');
semigallia_album_assert_same(true, str_contains($semigallia_positioning, 'Atjaunot centru'), 'the album placement reset keeps the requested Latvian wording');
semigallia_album_assert_same(true, str_contains($base_css, '--icon-button-size: 48px'), 'shared icon buttons keep a 48px interactive area');
semigallia_album_assert_same(true, str_contains($base_css, '--icon-button-icon-size: 24px'), 'shared icon buttons keep a 24px icon');
semigallia_album_assert_same(true, str_contains($album_css, '--album-lightbox-control: var(--icon-button-size)'), 'viewer controls reuse the shared icon button size');
semigallia_album_assert_same(true, str_contains($album_php, 'icon-button album-lightbox__tool'), 'viewer tools use the shared icon button');
semigallia_album_assert_same(true, str_contains($album_php, 'icon-button album-lightbox__nav'), 'viewer navigation uses the shared icon button');
semigallia_album_assert_same(false, str_contains($album_css, 'border-radius: 50%'), 'viewer controls no longer use circular outlines');
semigallia_album_assert_same(true, str_contains($album_css, '--album-lightbox-nav-icon: 28px'), 'mobile and tablet navigation icons are 28px');
semigallia_album_assert_same(true, str_contains($album_css, '--album-lightbox-nav-icon: 32px'), 'desktop navigation icons are 32px');
semigallia_album_assert_same(true, str_contains($base_css, '@media (hover: hover)'), 'icon button hover applies only on hover-capable devices');
semigallia_album_assert_same(true, str_contains($base_css, '.icon-button:focus-visible'), 'icon buttons keep a visible keyboard focus indicator');
semigallia_album_assert_same(true, str_contains($album_php, 'aria-pressed="false"'), 'the zoom control keeps an accessible pressed state');
semigallia_album_assert_same(true, str_contains($album_css, 'album-lightbox__icon--zoom-out'), 'zoomed photographs still switch to the zoom-out icon');
semigallia_album_assert_same(true, str_contains($album_css, '--album-lightbox-photo-pad: 0.75rem'), 'the mobile viewer uses a small photograph padding');
semigallia_album_assert_same(true, str_contains($album_php, 'data-album-lightbox-counter'), 'the lightbox includes a photograph counter');
semigallia_album_assert_same(true, str_contains($album_php, 'data-album-lightbox-zoom'), 'the viewer includes a zoom control');
semigallia_album_assert_same(true, str_contains($album_php, 'data-album-lightbox-retry'), 'the viewer includes a retry control');
semigallia_album_assert_same(true, str_contains($album_php, 'data-album-lightbox-thumbs'), 'the viewer includes a desktop thumbnail strip');
semigallia_album_assert_same(false, str_contains($album_php, 'data-album-lightbox-thumbs-toggle'), 'the tablet thumbnail toggle markup is gone');
semigallia_album_assert_same(false, str_contains($album_js, 'Math.abs(index - current) <= 4'), 'the filmstrip no longer loads a fixed neighbor window');
semigallia_album_assert_same(true, str_contains($album_js, 'IntersectionObserver'), 'desktop filmstrip loading uses IntersectionObserver');
semigallia_album_assert_same(true, str_contains($album_js, 'root: lightboxThumbs'), 'the filmstrip observer uses the strip as its root');
semigallia_album_assert_same(true, str_contains($album_css, 'justify-content: safe center'), 'a short desktop filmstrip is centered without clipping overflow');
semigallia_album_assert_same(true, str_contains($album_css, 'bottom: 0'), 'the viewer is constrained to the bottom of the viewport');
semigallia_album_assert_same(true, str_contains($album_css, 'height: auto'), 'the viewer height follows its top and bottom edges');
semigallia_album_assert_same(true, str_contains($album_css, 'min-height: 100dvh'), 'the mobile viewer still uses dynamic viewport height');
semigallia_album_assert_same(false, (bool) preg_match('/(^|\n)\s*height: 100dvh;/', $album_css), 'the viewer no longer combines a top offset with unrestricted 100dvh');
semigallia_album_assert_same(true, str_contains($album_css, 'safe-area-inset-top'), 'the mobile viewer respects safe areas');
semigallia_album_assert_same(false, str_contains($album_css, 'album-lightbox__thumbs-toggle'), 'obsolete thumbnail toggle styles are gone');
semigallia_album_assert_same(false, str_contains($album_js, 'is-chrome-hidden'), 'viewer controls stay visible');
semigallia_album_assert_same(false, str_contains($album_js, 'showChrome'), 'control hiding helpers are gone');
semigallia_album_assert_same(false, str_contains($album_css, 'is-chrome-hidden'), 'control hiding styles are gone');
semigallia_album_assert_same(true, str_contains($album_js, 'addEventListener("pointercancel", cancelPointer)'), 'a cancelled gesture does not navigate or zoom');
semigallia_album_assert_same(false, str_contains($album_php, 'data-album-lightbox-chrome'), 'unused chrome hiding attributes are gone');
semigallia_album_assert_same(
    array(
        'semigallia-gallery-preview-320',
        'semigallia-gallery-preview-480',
    ),
    semigallia_album_strip_size_names(),
    'filmstrip thumbnails use preview sizes rather than the lightbox file'
);
semigallia_album_assert_same(true, str_contains($album_php, 'semigallia_album_lightbox_size_names'), 'viewer photographs use responsive lightbox candidates');
semigallia_album_assert_same(true, str_contains($album_php, "\$direct_photo ? 'low' : 'high'"), 'a valid photograph URL lowers cover fetch priority');
semigallia_album_assert_same(true, str_contains($album_php, 'fetchpriority="high"'), 'a valid photograph URL gives the opened photograph high fetch priority');
semigallia_album_assert_same(true, str_contains($loader_php, 'semigallia_album_requested_photo_attachment_id'), 'album preloads distinguish a valid photograph URL from a normal album URL');
semigallia_album_assert_same(true, str_contains($loader_php, 'semigallia_album_banner_delivery'), 'a normal album URL still preloads the cover from the shared banner delivery helper');
semigallia_album_assert_same(true, str_contains($album_php, 'semigallia_album_banner_delivery'), 'the album banner image uses the same delivery helper as the preload');
semigallia_album_assert_same(true, str_contains($album_php, 'semigallia_album_preview_image_src'), 'album thumbnails prefer a registered preview file');
semigallia_album_assert_same(true, str_contains($images_php, "add_image_size('semigallia-gallery-preview-384', 384, 0, false)"), 'the 384 pixel album preview size is registered');
semigallia_album_assert_same(true, str_contains($images_php, 'function semigallia_optimized_size_image_src'), 'gallery candidates reuse the shared optimized size helper');
semigallia_album_assert_same(true, str_contains($images_php, 'function semigallia_rebuild_album_banner_variants'), 'outdated album banners rebuild from the original upload');
semigallia_album_assert_same(true, str_contains($images_php, "SEMIGALLIA_IMAGE_VARIANT_VERSION = '5'"), 'album image work does not bump the global variant version');
semigallia_album_assert_same(false, str_contains($album_js, 'album-banner'), 'album script does not rewrite the banner image source');
semigallia_album_assert_same(true, str_contains($album_php, 'if ($direct_photo && is_array($direct_full))'), 'a normal album URL does not load a lightbox photograph until the viewer opens');
semigallia_album_assert_same(
    array(
        'semigallia-gallery-preview-480',
        'semigallia-gallery-preview-960',
        'semigallia-gallery-lightbox',
    ),
    semigallia_album_lightbox_size_names(),
    'viewer photographs reuse the existing uncropped gallery sizes'
);
semigallia_album_assert_same('100vw', semigallia_album_lightbox_sizes_attr(), 'viewer photographs fill the viewport width');
semigallia_album_assert_same('Mēģināt vēlreiz', semigallia_content_defaults()['gallery_retry']['lv'], 'the retry label has a Latvian default');
semigallia_album_assert_same('Try again', semigallia_content_defaults()['gallery_retry']['en'], 'the retry label has an English default');
semigallia_album_assert_same(true, str_contains($album_js, 'String(index + 1) + " / " + String(photos.length)'), 'the lightbox counter uses a readable current / total format');
semigallia_album_assert_same(true, str_contains($album_js, 'revealThrough(next)'), 'keyboard navigation can reveal photographs that are still hidden in the grid');
semigallia_album_assert_same(true, str_contains($album_js, 'photos[current].focus()'), 'closing the lightbox returns focus to the photograph');
semigallia_album_assert_same(true, str_contains($admin_php, 'Kartītes kadrējums paliek neatkarīgs'), 'the album cover help says the card crop stays independent');
semigallia_album_assert_same(true, str_contains($images_php, "SEMIGALLIA_IMAGE_VARIANT_VERSION = '5'"), 'unrelated image variants keep version 5');
semigallia_album_assert_same(true, str_contains($gallery_php, 'album-card'), 'the homepage gallery still renders album cards');
semigallia_album_assert_same(true, str_contains($header_php, 'template-parts/site-header'), 'the shared header template is unchanged by the album banner');
semigallia_album_assert_same(true, is_file($semigallia_root . '/wp-content/themes/semigallia/footer.php'), 'the shared footer template remains in the theme');
semigallia_album_assert_same(false, str_contains($footer_php, 'album-banner'), 'the footer does not include album banner markup');

if ($semigallia_failures > 0) {
    fwrite(STDERR, $semigallia_failures . " check(s) failed.\n");
    exit(1);
}

echo "All standalone album page checks passed.\n";
