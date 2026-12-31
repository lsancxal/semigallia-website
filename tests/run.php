<?php
/**
 * Focused checks for language selection, event dates, content defaults, and sanitization.
 *
 * Run inside the WordPress container:
 * php /tmp/semigallia-tests/run.php
 */

$semigallia_root = dirname(__DIR__);
$semigallia_wp_load = '/var/www/html/wp-load.php';
if (!is_readable($semigallia_wp_load)) {
    fwrite(STDERR, "WordPress is not available at {$semigallia_wp_load}.\n");
    exit(1);
}

require $semigallia_wp_load;

$semigallia_failures = 0;

/**
 * @param mixed $expected
 * @param mixed $actual
 */
function semigallia_assert_same($expected, $actual, string $label): void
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

$_GET = array();
$_COOKIE = array();
semigallia_assert_same('lv', semigallia_current_language(), 'language falls back to Latvian');

$_GET['lang'] = 'en';
semigallia_assert_same('en', semigallia_current_language(), 'URL language wins');

$_GET['lang'] = 'de';
$_COOKIE['semigallia_lang'] = 'en';
semigallia_assert_same('en', semigallia_current_language(), 'invalid URL language uses the saved cookie');

$_GET = array();
$_COOKIE['semigallia_lang'] = 'lv';
semigallia_assert_same('lv', semigallia_current_language(), 'saved Latvian cookie is reused');

$_COOKIE['semigallia_lang'] = 'fr';
semigallia_assert_same('lv', semigallia_current_language(), 'unsupported cookie falls back to Latvian');

semigallia_assert_same('upcoming', semigallia_event_timing('2026-12-20', '2026-12-21', '2026-12-19'), 'future event is upcoming');
semigallia_assert_same('current', semigallia_event_timing('2026-12-19', '2026-12-21', '2026-12-19'), 'event that includes today is current');
semigallia_assert_same('past', semigallia_event_timing('2026-12-10', '2026-12-18', '2026-12-19'), 'finished event is past');
semigallia_assert_same('current', semigallia_event_timing('2026-12-19', '', '2026-12-19'), 'one-day event uses the start date as the end');
semigallia_assert_same('', semigallia_event_timing('', '2026-12-21', '2026-12-19'), 'missing start date has no timing');

$semigallia_dates = semigallia_event_date_lines('2026-05-20', '2026-05-21', 'lv');
semigallia_assert_same('20–21', $semigallia_dates['days'], 'same-month event joins the day numbers');
semigallia_assert_same('MAIJS', $semigallia_dates['months'], 'Latvian month name is uppercase');

$semigallia_dates = semigallia_event_date_lines('2026-06-30', '2026-07-02', 'en');
semigallia_assert_same('30–2', $semigallia_dates['days'], 'cross-month event keeps both day numbers');
semigallia_assert_same('JUNE, JULY', $semigallia_dates['months'], 'English months stay separate across a month boundary');

$semigallia_settings = semigallia_sanitize_site_settings(
    array(
        'maintenance' => '1',
        'loader_preview' => 'yes',
        'loader_preview_duration' => '12',
        'back_to_top' => '1',
        'unknown' => 'drop-me',
    ),
    array('kept' => 'yes')
);
semigallia_assert_same(true, $semigallia_settings['maintenance'], 'maintenance accepts only the explicit on value');
semigallia_assert_same(false, $semigallia_settings['loader_preview'], 'loader preview rejects a non-1 value');
semigallia_assert_same('30', $semigallia_settings['loader_preview_duration'], 'unknown preview duration falls back to 30 seconds');
semigallia_assert_same(true, $semigallia_settings['back_to_top'], 'back to top accepts the explicit on value');
semigallia_assert_same('yes', $semigallia_settings['kept'], 'unrelated stored keys stay unchanged');
semigallia_assert_same(false, array_key_exists('unknown', $semigallia_settings), 'unknown posted keys are ignored');

$semigallia_parsed = semigallia_parse_event_date('12:06:2027');
semigallia_assert_same(true, $semigallia_parsed['ok'], 'a calendar date in DD:MM:YYYY is accepted');
semigallia_assert_same('2027-06-12', $semigallia_parsed['value'], 'an accepted date is stored as YYYY-MM-DD');
semigallia_assert_same('format', semigallia_parse_event_date('2027-06-12')['error'], 'an ISO date is rejected');
semigallia_assert_same('calendar', semigallia_parse_event_date('31:02:2027')['error'], 'an impossible calendar date is rejected');

semigallia_assert_same(true, semigallia_contacts_valid_email(''), 'an empty contact e-mail is allowed');
semigallia_assert_same(true, semigallia_contacts_valid_email('club@example.com'), 'a normal contact e-mail is accepted');
semigallia_assert_same(false, semigallia_contacts_valid_email('not-an-email'), 'an invalid contact e-mail is rejected');
semigallia_assert_same(true, semigallia_contacts_valid_facebook('https://www.facebook.com/semigallia'), 'an https Facebook profile is accepted');
semigallia_assert_same(false, semigallia_contacts_valid_facebook('http://www.facebook.com/semigallia'), 'an http Facebook profile is rejected');
semigallia_assert_same(true, semigallia_contacts_valid_phone('+371 2000 0000'), 'a telephone number with spaces is accepted');
semigallia_assert_same(false, semigallia_contacts_valid_phone('call-me'), 'a telephone value without enough digits is rejected');

semigallia_assert_same('/', semigallia_sanitize_error_page_url('/'), 'an internal error-page path is kept');
semigallia_assert_same('', semigallia_sanitize_error_page_url('javascript:alert(1)'), 'a javascript error-page address is rejected');
semigallia_assert_same('Attēla vieta', semigallia_content_default('hero_placeholder', 'lv'), 'the hero placeholder has a Latvian default');
semigallia_assert_same(50, semigallia_sanitize_hero_focal_value('50'), 'a Hero focal center value is kept');
semigallia_assert_same(0, semigallia_sanitize_hero_focal_value('-3'), 'a Hero focal value below 0 is clamped');
semigallia_assert_same(100, semigallia_sanitize_hero_focal_value('120'), 'a Hero focal value above 100 is clamped');
semigallia_assert_same(27, semigallia_sanitize_hero_focal_value('', 27), 'an empty Hero focal value keeps the stored fallback');
semigallia_assert_same(27, semigallia_sanitize_hero_focal_value('nope', 27), 'an invalid Hero focal value keeps the stored fallback');
semigallia_assert_same('Happening now', semigallia_content_default('events_now', 'en'), 'the current-event status has an English default');
semigallia_assert_same('Back to top', semigallia_content_default('back_to_top', 'en'), 'the back-to-top label has an English default');
semigallia_assert_same('Mūsu draugi', semigallia_content_default('sponsors_title', 'lv'), 'the sponsors heading has a Latvian default');
semigallia_assert_same('Mūsu draugi', semigallia_content_default('nav_sponsors', 'lv'), 'the sponsors navigation label has a Latvian default');
semigallia_assert_same('Our friends', semigallia_content_default('nav_sponsors', 'en'), 'the sponsors navigation label has an English default');
semigallia_assert_same('Galerija', semigallia_content_default('gallery_title', 'lv'), 'the gallery heading has a Latvian default');
semigallia_assert_same('Gallery', semigallia_content_default('nav_gallery', 'en'), 'the gallery navigation label has an English default');
semigallia_assert_same('Rādīt visus albumus', semigallia_content_default('gallery_more', 'lv'), 'the gallery expand button has the Latvian default');
semigallia_assert_same('Show all albums', semigallia_content_default('gallery_more', 'en'), 'the gallery expand button has the English default');
semigallia_assert_same('Atpakaļ uz galeriju', semigallia_content_default('gallery_back', 'lv'), 'the album back link has the Latvian default');
semigallia_assert_same('Showing 9 of 24 photographs', semigallia_content_default('gallery_progress', 'en'), 'the album progress label has the English default');
semigallia_assert_same('Parādītas {shown} no {total} fotogrāfijām', semigallia_content_default('gallery_progress', 'lv'), 'the album progress label has the Latvian default');
semigallia_assert_same('Photographer', semigallia_content_default('gallery_photographer', 'en'), 'the photographer label has an English default');
$semigallia_album_type = get_post_type_object(SEMIGALLIA_ALBUM_TYPE);
semigallia_assert_same('Galerija', $semigallia_album_type instanceof WP_Post_Type ? $semigallia_album_type->labels->menu_name : '', 'the gallery admin menu uses Galerija');
semigallia_assert_same(true, $semigallia_album_type instanceof WP_Post_Type && $semigallia_album_type->public, 'albums are publicly queryable');
$_GET = array();
semigallia_assert_same('1 fotogrāfija', semigallia_gallery_photo_count_label(1), 'one Latvian photo uses the singular label');
semigallia_assert_same('3 fotogrāfijas', semigallia_gallery_photo_count_label(3), 'several Latvian photos use the plural label');
semigallia_assert_same('12 fotogrāfiju', semigallia_gallery_photo_count_label(12), 'Latvian photo counts from 10 to 20 use the genitive label');
semigallia_assert_same('Parādītas 9 no 24 fotogrāfijām', semigallia_gallery_progress_label(9, 24), 'the Latvian progress label fills the shown and total counts');
$_GET['lang'] = 'en';
semigallia_assert_same('1 photo', semigallia_gallery_photo_count_label(1), 'one English photo uses the singular label');
semigallia_assert_same('4 photos', semigallia_gallery_photo_count_label(4), 'several English photos use the plural label');
semigallia_assert_same('Showing 9 of 24 photographs', semigallia_gallery_progress_label(9, 24), 'the English progress label fills the shown and total counts');
$_GET = array();
semigallia_assert_same('gudvanga2026', semigallia_album_generated_slug('Gudvanga', '2026'), 'an album fragment joins the Latvian title and year');
semigallia_assert_same('zobensunlemess2026', semigallia_album_generated_slug('Zobens un Lemess', '2026'), 'spaces are removed from a generated album fragment');
semigallia_assert_same('kilkimzaiba2025', semigallia_album_generated_slug('Kilkim Zaiba', '2025'), 'a generated album fragment stays lowercase without punctuation');
$_GET = array();
semigallia_assert_same('2026. gads', semigallia_gallery_format_year('2026'), 'the Latvian year label uses the year and gads');
$_GET['lang'] = 'en';
semigallia_assert_same('2026', semigallia_gallery_format_year('2026'), 'the English year label is the year only');
$_GET = array();
$semigallia_sponsor_type = get_post_type_object(SEMIGALLIA_SPONSOR_TYPE);
semigallia_assert_same('Sponsori', $semigallia_sponsor_type instanceof WP_Post_Type ? $semigallia_sponsor_type->labels->menu_name : '', 'the sponsors admin menu uses Sponsori');
semigallia_assert_same('Sponsori', $semigallia_sponsor_type instanceof WP_Post_Type ? $semigallia_sponsor_type->labels->name : '', 'the sponsors admin list title uses Sponsori');
semigallia_assert_same('Pievienot sponsoru', $semigallia_sponsor_type instanceof WP_Post_Type ? $semigallia_sponsor_type->labels->add_new_item : '', 'the add sponsor screen uses Sponsori terminology');
semigallia_assert_same('Labot sponsoru', $semigallia_sponsor_type instanceof WP_Post_Type ? $semigallia_sponsor_type->labels->edit_item : '', 'the edit sponsor screen uses Sponsori terminology');
semigallia_assert_same('semigallia_sponsor', SEMIGALLIA_SPONSOR_TYPE, 'the sponsor post type identifier stays unchanged');
semigallia_assert_same(true, semigallia_sponsor_valid_url('https://example.com/sponsor'), 'an https sponsor address is accepted');
semigallia_assert_same(true, semigallia_sponsor_valid_url('http://example.com'), 'an http sponsor address is accepted');
semigallia_assert_same(false, semigallia_sponsor_valid_url('javascript:alert(1)'), 'a javascript sponsor address is rejected');
semigallia_assert_same(false, semigallia_sponsor_valid_url('ftp://example.com'), 'an ftp sponsor address is rejected');
semigallia_assert_same('', semigallia_sponsor_sanitize_url('not-a-url'), 'an invalid sponsor address is discarded');
semigallia_assert_same(true, semigallia_image_src_is_uncropped(array('wide.webp', 320, 80), array('wide.png', 640, 160)), 'an uncropped sponsor preview keeps the original aspect ratio');
semigallia_assert_same(false, semigallia_image_src_is_uncropped(array('square.webp', 150, 150), array('wide.png', 640, 160)), 'a cropped thumbnail is rejected for the sponsor preview');
semigallia_assert_same('', semigallia_uncropped_image_url(0, 'semigallia-sponsor-320'), 'a missing sponsor logo has no preview URL');
$semigallia_debug_expected = defined('SEMIGALLIA_IMAGE_DEBUG') && SEMIGALLIA_IMAGE_DEBUG;
semigallia_assert_same($semigallia_debug_expected, semigallia_image_debug_enabled(), 'image diagnostics follow the debug constant');
semigallia_assert_same('[path]photo.jpg', semigallia_image_log_safe_text(ABSPATH . 'photo.jpg'), 'diagnostic logs hide the WordPress filesystem root');
$semigallia_upload_dir = wp_get_upload_dir();
if (!empty($semigallia_upload_dir['basedir'])) {
    semigallia_assert_same('[path]/hero.jpg', semigallia_image_log_safe_text($semigallia_upload_dir['basedir'] . '/hero.jpg'), 'diagnostic logs hide the uploads directory');
}
$semigallia_sponsor_preview_post = new WP_Post((object) array('ID' => 0, 'post_type' => SEMIGALLIA_SPONSOR_TYPE, 'menu_order' => 0));
ob_start();
semigallia_sponsor_meta_box($semigallia_sponsor_preview_post);
$semigallia_sponsor_form = (string) ob_get_clean();
semigallia_assert_same(true, str_contains($semigallia_sponsor_form, 'Ieteicams izmantot PNG vai WebP formāta logotipu ar caurspīdīgu vai baltu fonu, bez liekām atstarpēm ap logotipu.'), 'the sponsor logo field keeps the Latvian helper text');
semigallia_assert_same(true, str_contains($semigallia_sponsor_form, 'semigallia-sponsor-logo-help'), 'the sponsor logo helper text stays associated with the upload control');
semigallia_assert_same(true, str_contains($semigallia_sponsor_form, 'Izvēlēties logotipu'), 'the add sponsor form still uses the logo selection control');
semigallia_assert_same('Lapa ielādējas', semigallia_content_default('loader_status', 'lv'), 'the loader status has a Latvian default');

$_GET['lang'] = 'en';
semigallia_assert_same(true, str_contains(semigallia_seo_language_url('en'), 'lang=en'), 'the English homepage address keeps the language query');
semigallia_assert_same(true, str_contains(semigallia_seo_language_url('lv'), 'lang=lv'), 'the Latvian homepage address keeps the language query');
semigallia_assert_same(false, wp_is_random_content_redirect_enabled(), 'WordPress random content redirects stay off');

semigallia_assert_same(true, semigallia_webp_meets_size_threshold(1000, 950), 'a WebP that is exactly 5 percent smaller meets the threshold');
semigallia_assert_same(false, semigallia_webp_meets_size_threshold(1000, 951), 'a WebP that is smaller but under the 5 percent threshold is rejected');
semigallia_assert_same(false, semigallia_webp_meets_size_threshold(1000, 1000), 'a WebP that is not smaller is rejected');
semigallia_assert_same(false, semigallia_webp_meets_size_threshold(1000, 1100), 'a larger WebP is rejected');
semigallia_assert_same(true, semigallia_webp_meets_size_threshold(984555, 890086), 'the scaled Hero full size meets the 5 percent threshold');
semigallia_assert_same(false, semigallia_webp_meets_size_threshold(201743, 197492), 'the shared 768 Hero size stays below the 5 percent threshold');

$semigallia_upload_dir = wp_get_upload_dir();
$semigallia_test_dir = trailingslashit($semigallia_upload_dir['basedir']) . 'semigallia-tests';
if (!is_dir($semigallia_test_dir)) {
    wp_mkdir_p($semigallia_test_dir);
}

/**
 * @return array{0: int, 1: string}
 */
function semigallia_test_create_jpeg_attachment(string $directory, string $basename, int $width, int $height): array
{
    $path = trailingslashit($directory) . $basename;
    $image = imagecreatetruecolor($width, $height);
    $color = imagecolorallocate($image, 80, 90, 70);
    imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, $color);
    imagejpeg($image, $path, 82);
    imagedestroy($image);

    $attachment_id = wp_insert_attachment(
        array(
            'post_mime_type' => 'image/jpeg',
            'post_title' => $basename,
            'post_status' => 'inherit',
        ),
        $path
    );
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $metadata = wp_generate_attachment_metadata($attachment_id, $path);
    wp_update_attachment_metadata($attachment_id, $metadata);

    return array((int) $attachment_id, $path);
}

function semigallia_test_delete_attachment(int $attachment_id): void
{
    if ($attachment_id > 0) {
        wp_delete_attachment($attachment_id, true);
    }
}

$semigallia_empty = $semigallia_test_dir . '/empty.jpg';
file_put_contents($semigallia_empty, '');
$semigallia_empty_result = semigallia_write_webp_variant($semigallia_empty);
semigallia_assert_same('failed', $semigallia_empty_result['status'], 'an empty image file is an optimization failure');
semigallia_assert_same(false, semigallia_image_file_status($semigallia_empty)['valid'], 'an empty image file is not valid');

$semigallia_corrupt = $semigallia_test_dir . '/corrupt.jpg';
file_put_contents($semigallia_corrupt, 'not-an-image');
$semigallia_corrupt_result = semigallia_write_webp_variant($semigallia_corrupt);
semigallia_assert_same('failed', $semigallia_corrupt_result['status'], 'a corrupt image file is an optimization failure');

$semigallia_missing_result = semigallia_write_webp_variant($semigallia_test_dir . '/missing.jpg');
semigallia_assert_same('failed', $semigallia_missing_result['status'], 'a missing source file is an optimization failure');
semigallia_assert_same('missing_source', $semigallia_missing_result['reason'], 'a missing source file reports the missing_source reason');

$semigallia_previous_hero = semigallia_content_option();
$semigallia_saved_focal = isset($semigallia_previous_hero['hero']) && is_array($semigallia_previous_hero['hero']) ? $semigallia_previous_hero['hero'] : array();
$semigallia_saved_focal['focal_x'] = 18;
$semigallia_saved_focal['focal_y'] = 82;
semigallia_save_content_group('hero', $semigallia_saved_focal);
semigallia_content_option(true);
semigallia_assert_same(array(18, 82), semigallia_hero_focal(), 'saved Hero focal values are preserved');
$semigallia_saved_focal['focal_x'] = semigallia_sanitize_hero_focal_value('', 18);
$semigallia_saved_focal['focal_y'] = semigallia_sanitize_hero_focal_value('bad', 82);
semigallia_save_content_group('hero', $semigallia_saved_focal);
semigallia_content_option(true);
semigallia_assert_same(array(18, 82), semigallia_hero_focal(), 'invalid Hero focal posts keep the previously saved values');
if (isset($semigallia_previous_hero['hero']) && is_array($semigallia_previous_hero['hero'])) {
    semigallia_save_content_group('hero', $semigallia_previous_hero['hero']);
    semigallia_content_option(true);
}
list($semigallia_small_id, $semigallia_small_path) = semigallia_test_create_jpeg_attachment($semigallia_test_dir, 'hero-small.jpg', 640, 800);
semigallia_assert_same(82, semigallia_variant_webp_quality($semigallia_small_id, 640), 'a newly uploaded photograph keeps quality 82 before it becomes the Hero');
semigallia_assert_same(false, semigallia_hero_encoding_is_current($semigallia_small_id), 'a newly uploaded photograph does not yet have the Hero encoding stamp');
$semigallia_hero_group = isset($semigallia_previous_hero['hero']) && is_array($semigallia_previous_hero['hero']) ? $semigallia_previous_hero['hero'] : array();
$semigallia_hero_group['image_id'] = $semigallia_small_id;
semigallia_save_content_group('hero', $semigallia_hero_group);
semigallia_assert_same(75, semigallia_variant_webp_quality($semigallia_small_id, 640), 'the uploaded photograph uses Hero quality after it becomes the Hero');
semigallia_optimize_attachment($semigallia_small_id);
$semigallia_small_meta = wp_get_attachment_metadata($semigallia_small_id);
semigallia_assert_same(true, isset($semigallia_small_meta['sizes']['semigallia-hero-480']), 'a 640 pixel Hero image receives the 480 Hero size');
semigallia_assert_same(false, isset($semigallia_small_meta['sizes']['semigallia-hero-1920']), 'an image smaller than 1920 does not get a 1920 Hero subsize');
semigallia_assert_same(true, semigallia_prepare_hero_image($semigallia_small_id, true), 'an image smaller than 1920 can become Hero-ready');
semigallia_assert_same(true, semigallia_hero_encoding_is_current($semigallia_small_id), 'preparing a newly selected Hero photograph stores the current encoding stamp');
$semigallia_small_src = semigallia_hero_variant_image_src($semigallia_small_id, 'semigallia-hero-640');
semigallia_assert_same(true, is_array($semigallia_small_src) && !empty($semigallia_small_src[0]), 'the public Hero candidate helper returns the 640 pixel file');
$semigallia_small_meta = wp_get_attachment_metadata($semigallia_small_id);
semigallia_assert_same(true, isset($semigallia_small_meta['sizes']['semigallia-hero-640']['file']), 'a 640 pixel Hero source satisfies the 640 size from the full-size attachment');
semigallia_assert_same(false, isset($semigallia_small_meta['sizes']['semigallia-hero-768']), 'an image smaller than 768 does not get a 768 Hero subsize');

$semigallia_small_outcomes = semigallia_image_outcomes($semigallia_small_id);
$semigallia_small_has_decision = false;
foreach ($semigallia_small_outcomes as $semigallia_outcome) {
    if (in_array($semigallia_outcome['status'] ?? '', array('webp', 'retained'), true)) {
        $semigallia_small_has_decision = true;
        break;
    }
}
semigallia_assert_same(true, $semigallia_small_has_decision, 'optimization records a successful WebP or retained-source outcome');

$semigallia_unprocessed_ready = false;
if (!empty($semigallia_small_meta['sizes']['medium']['file'])) {
    $semigallia_medium_file = (string) $semigallia_small_meta['sizes']['medium']['file'];
    $semigallia_medium_outcome = $semigallia_small_outcomes[$semigallia_medium_file]['status'] ?? '';
    $semigallia_unprocessed_ready = ($semigallia_medium_outcome === '');
}
semigallia_assert_same(false, $semigallia_unprocessed_ready, 'processed sizes are not left without an optimization outcome');

delete_post_meta($semigallia_small_id, SEMIGALLIA_IMAGE_OUTCOME_META);
$semigallia_small_meta = wp_get_attachment_metadata($semigallia_small_id);
if (!empty($semigallia_small_meta['sizes']['medium'])) {
    $semigallia_medium_path_ready = semigallia_optimized_size_ready(
        $semigallia_small_meta['sizes']['medium'],
        dirname($semigallia_small_path),
        array(),
        $semigallia_small_id,
        'medium'
    );
    $semigallia_medium_mime = (string) ($semigallia_small_meta['sizes']['medium']['mime-type'] ?? '');
    if ($semigallia_medium_mime === 'image/jpeg') {
        semigallia_assert_same(false, $semigallia_medium_path_ready, 'an unprocessed JPEG is not treated as optimized');
    } else {
        semigallia_assert_same(true, $semigallia_medium_path_ready, 'an existing WebP without older outcome metadata stays ready');
    }
}

semigallia_optimize_attachment($semigallia_small_id);
$semigallia_repeat_meta = wp_get_attachment_metadata($semigallia_small_id);
semigallia_assert_same($semigallia_small_meta['sizes']['medium']['file'] ?? '', $semigallia_repeat_meta['sizes']['medium']['file'] ?? '', 'repeated optimization reuses the existing medium file');

set_transient('semigallia_image_failed_' . $semigallia_small_id, 'failed', 12 * HOUR_IN_SECONDS);
semigallia_assert_same(false, semigallia_optimize_saved_image($semigallia_small_id, false), 'the failure cooldown blocks an ordinary retry');
semigallia_assert_same(true, semigallia_optimize_saved_image($semigallia_small_id, true), 'an explicit retry ignores the failure cooldown');

semigallia_store_image_source_fingerprint($semigallia_small_id);
update_post_meta($semigallia_small_id, SEMIGALLIA_IMAGE_SOURCE_META, 'old-source');
set_transient('semigallia_image_failed_' . $semigallia_small_id, 'failed', 12 * HOUR_IN_SECONDS);
semigallia_assert_same(true, semigallia_image_source_changed($semigallia_small_id), 'a replaced source is detected from the stored fingerprint');
semigallia_assert_same(true, semigallia_optimize_saved_image($semigallia_small_id, false), 'a replaced source is not blocked by a stale failure cooldown');

semigallia_assert_same('lv', semigallia_image_admin_language(), 'image admin notices follow the Latvian administration screens');
semigallia_assert_same('Attēls veiksmīgi saglabāts', semigallia_image_admin_text('Attēls veiksmīgi saglabāts', 'Image saved successfully'), 'the success title stays Latvian in the Latvian administration');
semigallia_assert_same('Attēls ir optimizēts un pieejams mājaslapā.', semigallia_image_admin_text('Attēls ir optimizēts un pieejams mājaslapā.', 'The image is optimized and available on the website.'), 'the success description stays Latvian in the Latvian administration');

$semigallia_reason = semigallia_image_admin_reason('corrupt', 'corrupt');
semigallia_assert_same('corrupt', $semigallia_reason['code'], 'a corrupt image maps to the corrupt admin reason');
semigallia_assert_same('Attēla failu neizdevās nolasīt. Fails var būt bojāts.', $semigallia_reason['reason'], 'a corrupt image reason is Latvian');
semigallia_assert_same('Augšupielādējiet attēlu vēlreiz no oriģinālā faila.', $semigallia_reason['next'], 'a corrupt image keeps the Latvian next step');
$semigallia_unknown = semigallia_image_admin_reason('something unexpected', 'not-a-real-code');
semigallia_assert_same('unknown', $semigallia_unknown['code'], 'an unmapped failure uses the generic admin reason');
semigallia_assert_same('Attēla optimizācija neizdevās nezināma iemesla dēļ.', $semigallia_unknown['reason'], 'an unmapped failure uses the Latvian generic reason');
$semigallia_encode = semigallia_image_admin_reason('The WebP output file was not written.', 'webp_encode');
semigallia_assert_same('webp_encode', $semigallia_encode['code'], 'a WebP encoding failure maps to the encode admin reason');
semigallia_assert_same('WebP failu neizdevās izveidot.', $semigallia_encode['reason'], 'a mapped failure keeps the localized reason without the raw English detail');
semigallia_assert_same('', $semigallia_encode['next'], 'a WebP encoding failure does not repeat the fallback instruction');
semigallia_assert_same(false, str_contains($semigallia_encode['reason'], 'The WebP output file was not written.'), 'a mapped failure does not append the raw English pipeline message');
$semigallia_invalid_output = semigallia_image_admin_reason('The generated WebP file was not valid.', 'output_invalid');
semigallia_assert_same('Saglabājiet attēlu vēlreiz.', $semigallia_invalid_output['next'], 'an invalid generated file keeps the retry instruction without repeating the fallback');

$semigallia_saved_copy = semigallia_admin_notice_copy('Izmaiņas ir saglabātas.');
semigallia_assert_same('Izmaiņas ir saglabātas.', $semigallia_saved_copy[0], 'a one-sentence save notice stays the title');
semigallia_assert_same('', $semigallia_saved_copy[1], 'a one-sentence save notice has no description');
semigallia_assert_same('Biedrs veiksmīgi pievienots', semigallia_cpt_operation_title(SEMIGALLIA_MEMBER_TYPE, 'created'), 'creating a member uses the Latvian created notice');
semigallia_assert_same('Biedra informācija veiksmīgi saglabāta', semigallia_cpt_operation_title(SEMIGALLIA_MEMBER_TYPE, 'updated'), 'updating a member uses the Latvian saved notice');
semigallia_assert_same('Biedrs veiksmīgi publicēts', semigallia_cpt_operation_title(SEMIGALLIA_MEMBER_TYPE, 'published'), 'publishing a member uses the Latvian published notice');
semigallia_assert_same('Biedrs pārvietots uz miskasti', semigallia_cpt_operation_title(SEMIGALLIA_MEMBER_TYPE, 'trashed'), 'trashing a member is distinct from deletion');
semigallia_assert_same('Biedrs veiksmīgi dzēsts', semigallia_cpt_operation_title(SEMIGALLIA_MEMBER_TYPE, 'deleted'), 'permanently deleting a member uses the Latvian deleted notice');
semigallia_assert_same('Biedrs veiksmīgi atjaunots', semigallia_cpt_operation_title(SEMIGALLIA_MEMBER_TYPE, 'restored'), 'restoring a member uses the Latvian restored notice');
semigallia_assert_same('Pasākums veiksmīgi pievienots', semigallia_cpt_operation_title(SEMIGALLIA_EVENT_TYPE, 'created'), 'creating an event uses the Latvian created notice');
semigallia_assert_same('Pasākuma informācija veiksmīgi saglabāta', semigallia_cpt_operation_title(SEMIGALLIA_EVENT_TYPE, 'updated'), 'updating an event uses the Latvian saved notice');
semigallia_assert_same('Pasākums veiksmīgi dzēsts', semigallia_cpt_operation_title(SEMIGALLIA_EVENT_TYPE, 'deleted'), 'permanently deleting an event uses the Latvian deleted notice');
semigallia_assert_same('Sponsors veiksmīgi pievienots', semigallia_cpt_operation_title(SEMIGALLIA_SPONSOR_TYPE, 'created'), 'creating a sponsor uses the Latvian created notice');
semigallia_assert_same('Sponsora informācija veiksmīgi saglabāta', semigallia_cpt_operation_title(SEMIGALLIA_SPONSOR_TYPE, 'updated'), 'updating a sponsor uses the Latvian saved notice');
semigallia_assert_same('Sponsors veiksmīgi dzēsts', semigallia_cpt_operation_title(SEMIGALLIA_SPONSOR_TYPE, 'deleted'), 'permanently deleting a sponsor uses the Latvian deleted notice');
semigallia_assert_same('3 biedri pārvietoti uz miskasti', semigallia_cpt_operation_title(SEMIGALLIA_MEMBER_TYPE, 'trashed', 3), 'a bulk member trash notice keeps the Latvian plural');
semigallia_assert_same('Ierakstu var atjaunot no miskastes.', semigallia_cpt_operation_description('trashed'), 'a trash notice explains that the record can be restored');
semigallia_assert_same('Kāds cits lietotājs pašlaik rediģē šo ierakstu.', semigallia_cpt_operation_description('locked'), 'a locked record notice shows the actual reason');
$semigallia_suppressed_messages = semigallia_suppress_native_post_updated_messages(
    array(
        'post' => array(1 => 'Post updated.'),
        SEMIGALLIA_MEMBER_TYPE => array(1 => 'Post updated.'),
    )
);
semigallia_assert_same('Post updated.', $semigallia_suppressed_messages['post'][1], 'native post notices stay unchanged outside Semigallia post types');
semigallia_assert_same('', $semigallia_suppressed_messages[SEMIGALLIA_MEMBER_TYPE][1], 'native member update notices are suppressed');
semigallia_assert_same('', $semigallia_suppressed_messages[SEMIGALLIA_EVENT_TYPE][6], 'native event publish notices are suppressed');
semigallia_assert_same('', $semigallia_suppressed_messages[SEMIGALLIA_SPONSOR_TYPE][10], 'native sponsor draft notices are suppressed');
$semigallia_split_copy = semigallia_admin_notice_copy('E-pasta adrese nav derīga. Pārējās izmaiņas ir saglabātas, bet e-pasts nav nomainīts.');
semigallia_assert_same('E-pasta adrese nav derīga.', $semigallia_split_copy[0], 'a two-sentence validation notice uses the first sentence as the title');
semigallia_assert_same('Pārējās izmaiņas ir saglabātas, bet e-pasts nav nomainīts.', $semigallia_split_copy[1], 'a two-sentence validation notice keeps the remaining sentence as the description');

ob_start();
semigallia_render_admin_notice(
    array(
        'type' => 'error',
        'title' => semigallia_image_admin_text('Attēlu neizdevās optimizēt', 'The image could not be optimized'),
        'description' => 'The image was saved, but optimization failed.',
        'descriptions' => array('Save the image again.'),
        'dismiss_url' => 'https://example.test/wp-admin/?semigallia_dismiss_image_error=1',
    )
);
$semigallia_error_html = (string) ob_get_clean();
semigallia_assert_same(true, str_contains($semigallia_error_html, 'role="alert"'), 'an optimization error is announced as an alert');
semigallia_assert_same(true, str_contains($semigallia_error_html, 'semigallia-admin-notice--error'), 'an optimization error uses the error notice component');
semigallia_assert_same(true, str_contains($semigallia_error_html, 'semigallia-admin-notice__icon'), 'an optimization error includes the shared status icon');
semigallia_assert_same(true, str_contains($semigallia_error_html, 'notice-dismiss'), 'an optimization error reuses the success dismiss control');
semigallia_assert_same(true, str_contains($semigallia_error_html, 'screen-reader-text'), 'an optimization error keeps a screen-reader dismiss label');
semigallia_assert_same(true, str_contains($semigallia_error_html, 'Aizvērt paziņojumu'), 'an optimization error dismiss label is Latvian');
semigallia_assert_same(false, str_contains($semigallia_error_html, '>Aizvērt paziņojumu</a>'), 'an optimization error does not show the dismiss label as visible text');
semigallia_assert_same(false, str_contains($semigallia_error_html, '/var/www/html'), 'an admin error notice does not expose an absolute path');

ob_start();
semigallia_render_admin_notice(
    array(
        'type' => 'success',
        'title' => semigallia_image_admin_text('Attēls veiksmīgi saglabāts', 'Image saved successfully'),
        'description' => semigallia_image_admin_text('Attēls ir optimizēts un pieejams mājaslapā.', 'The image is optimized and available on the website.'),
    )
);
$semigallia_success_html = (string) ob_get_clean();
semigallia_assert_same(true, str_contains($semigallia_success_html, 'role="status"'), 'a success notice is announced as a status');
semigallia_assert_same(true, str_contains($semigallia_success_html, 'Attēls veiksmīgi saglabāts'), 'the success notice uses the approved Latvian title');
semigallia_assert_same(true, str_contains($semigallia_success_html, 'Attēls ir optimizēts un pieejams mājaslapā.'), 'the success notice uses the approved Latvian description');
semigallia_assert_same(true, str_contains($semigallia_success_html, 'semigallia-admin-notice--success'), 'the success notice uses the shared notice component');
semigallia_assert_same(true, str_contains($semigallia_success_html, 'semigallia-admin-notice__icon'), 'the success notice includes the shared status icon');
semigallia_assert_same(true, str_contains($semigallia_success_html, 'data-semigallia-notice-dismiss'), 'the success notice keeps the dismissible control');
semigallia_assert_same(false, str_contains($semigallia_success_html, 'Image saved successfully'), 'the success notice does not fall back to English in the Latvian administration');

ob_start();
semigallia_render_admin_notice_message('success', 'Izmaiņas ir saglabātas.');
$semigallia_saved_html = (string) ob_get_clean();
semigallia_assert_same(true, str_contains($semigallia_saved_html, 'Izmaiņas ir saglabātas.'), 'a save confirmation uses the shared success notice');
semigallia_assert_same(false, str_contains($semigallia_saved_html, 'semigallia-admin-notice__description'), 'a one-sentence save confirmation omits the optional description');

ob_start();
semigallia_render_admin_notice(
    array(
        'type' => 'error',
        'title' => '<script>alert(1)</script>',
        'description' => '"><img src=x onerror=alert(1)>',
    )
);
$semigallia_escaped_html = (string) ob_get_clean();
semigallia_assert_same(false, str_contains($semigallia_escaped_html, '<script>alert(1)</script>'), 'notice titles are escaped');
semigallia_assert_same(false, str_contains($semigallia_escaped_html, '<img src=x'), 'notice descriptions are escaped');

ob_start();
semigallia_render_admin_notice(
    array(
        'type' => 'success',
        'title' => 'Vietnes stāvoklis',
        'description' => 'Pieejama',
        'dismissible' => false,
    )
);
$semigallia_status_html = (string) ob_get_clean();
semigallia_assert_same(false, str_contains($semigallia_status_html, 'notice-dismiss'), 'a persistent status notice can omit the dismiss control');

ob_start();
semigallia_render_admin_notice(
    array(
        'type' => 'error',
        'title' => semigallia_image_admin_text('Attēlu neizdevās augšupielādēt', 'The image could not be uploaded'),
        'description' => 'The image could not be uploaded. The previous image remains on the website.',
        'descriptions' => array('Choose a JPEG, PNG, or WebP image.'),
        'dismiss_url' => 'https://example.test/wp-admin/?semigallia_dismiss_image_error=1',
    )
);
$semigallia_upload_html = (string) ob_get_clean();
semigallia_assert_same(true, str_contains($semigallia_upload_html, 'Attēlu neizdevās augšupielādēt'), 'the upload failure notice uses the approved Latvian title');
semigallia_assert_same(true, str_contains($semigallia_error_html, 'Attēlu neizdevās optimizēt'), 'the optimization failure notice uses the approved Latvian title');

semigallia_store_image_admin_notice(
    array(
        'kind' => 'optimize',
        'code' => 'webp_encode',
        'detail' => 'The WebP output file was not written.',
        'attachment_id' => 0,
        'fallback' => true,
    )
);
ob_start();
semigallia_render_image_admin_notice();
$semigallia_webp_html = (string) ob_get_clean();
delete_transient('semigallia_image_admin_notice_' . get_current_user_id());
semigallia_assert_same(true, str_contains($semigallia_webp_html, 'Attēlu neizdevās optimizēt'), 'the WebP encoding failure notice uses the approved Latvian title');
semigallia_assert_same(true, str_contains($semigallia_webp_html, 'Attēls tika saglabāts, bet optimizācija neizdevās. WebP failu neizdevās izveidot. Vietnē paliek pašreizējais derīgais attēla fails.'), 'the WebP encoding failure notice uses the approved Latvian description');
semigallia_assert_same(false, str_contains($semigallia_webp_html, 'Saglabājiet attēlu vēlreiz. Vietnē paliek pašreizējais derīgais fails.'), 'the WebP encoding failure notice omits the repeated fallback instruction');
semigallia_assert_same(true, str_contains($semigallia_webp_html, 'notice-dismiss'), 'the WebP encoding failure notice reuses the success dismiss control');

list($semigallia_wide_id) = semigallia_test_create_jpeg_attachment($semigallia_test_dir, 'hero-wide.jpg', 2200, 1400);
semigallia_optimize_attachment($semigallia_wide_id);
semigallia_assert_same(false, isset(wp_get_attachment_metadata($semigallia_wide_id)['sizes']['semigallia-hero-1920']), 'an existing library photograph has no Hero sizes before it is selected');
semigallia_assert_same(false, semigallia_hero_encoding_is_current($semigallia_wide_id), 'an existing library photograph does not have the Hero encoding stamp');
$semigallia_hero_group = isset($semigallia_previous_hero['hero']) && is_array($semigallia_previous_hero['hero']) ? $semigallia_previous_hero['hero'] : array();
$semigallia_hero_group['image_id'] = $semigallia_wide_id;
semigallia_save_content_group('hero', $semigallia_hero_group);
semigallia_optimize_attachment($semigallia_wide_id);
$semigallia_wide_meta = wp_get_attachment_metadata($semigallia_wide_id);
semigallia_assert_same(true, isset($semigallia_wide_meta['sizes']['semigallia-hero-1920']['file']), 'an image wider than 1920 receives a 1920 Hero subsize');
semigallia_assert_same(1920, (int) ($semigallia_wide_meta['sizes']['semigallia-hero-1920']['width'] ?? 0), 'the wider image Hero 1920 size is not upscaled past 1920');
semigallia_assert_same(true, semigallia_prepare_hero_image($semigallia_wide_id, true), 'a wider Hero image becomes ready');
semigallia_assert_same(true, semigallia_hero_encoding_is_current($semigallia_wide_id), 'an existing attachment stores the Hero encoding stamp after it becomes the Hero');
semigallia_assert_same(75, semigallia_variant_webp_quality($semigallia_wide_id, 768), 'an existing attachment uses Hero quality 75 for the 768 pixel width');

list($semigallia_equal_id) = semigallia_test_create_jpeg_attachment($semigallia_test_dir, 'hero-equal.jpg', 1920, 1200);
$semigallia_hero_group = isset($semigallia_previous_hero['hero']) && is_array($semigallia_previous_hero['hero']) ? $semigallia_previous_hero['hero'] : array();
$semigallia_hero_group['image_id'] = $semigallia_equal_id;
semigallia_save_content_group('hero', $semigallia_hero_group);
semigallia_optimize_attachment($semigallia_equal_id);
semigallia_assert_same(true, semigallia_prepare_hero_image($semigallia_equal_id, true), 'a 1920 pixel Hero source becomes ready');
$semigallia_equal_meta = wp_get_attachment_metadata($semigallia_equal_id);
semigallia_assert_same(true, isset($semigallia_equal_meta['sizes']['semigallia-hero-1920']['file']), 'a 1920 pixel source satisfies the 1920 Hero size');
semigallia_assert_same(1920, (int) ($semigallia_equal_meta['sizes']['semigallia-hero-1920']['width'] ?? 0), 'the equal-width Hero size is not upscaled');
$semigallia_equal_1920 = (string) ($semigallia_equal_meta['sizes']['semigallia-hero-1920']['file'] ?? '');
semigallia_assert_same(true, str_starts_with($semigallia_equal_1920, 'hero-equal'), 'the 1920 Hero size reuses the full-size attachment');

if (isset($semigallia_previous_hero['hero']) && is_array($semigallia_previous_hero['hero'])) {
    semigallia_save_content_group('hero', $semigallia_previous_hero['hero']);
}

if (get_post(100) instanceof WP_Post && wp_attachment_is_image(100) && semigallia_hero_image_id() === 100) {
    $semigallia_original_before = '/var/www/html/wp-content/uploads/2026/12/IMG-20261025-WA0276.jpg';
    semigallia_assert_same(true, is_file($semigallia_original_before), 'the original Hero upload is present before optimization');
    delete_transient('semigallia_hero_webp_failed_100');
    $semigallia_prepared = semigallia_prepare_hero_image(100, true);
    semigallia_assert_same(true, $semigallia_prepared, 'attachment 100 becomes ready after the permanent fix');
    semigallia_assert_same(true, semigallia_hero_variants_ready(100), 'attachment 100 Hero variants are ready');
    $semigallia_hero_meta = wp_get_attachment_metadata(100);
    semigallia_assert_same(true, is_file($semigallia_original_before), 'the original Hero upload is preserved');
    semigallia_assert_same('IMG-20261025-WA0276.jpg', (string) ($semigallia_hero_meta['original_image'] ?? ''), 'scaled Hero metadata keeps the original image name');
    semigallia_assert_same(true, isset($semigallia_hero_meta['sizes']['semigallia-hero-1920']['file']), 'a 1920 pixel Hero source satisfies the 1920 size');
    $semigallia_hero_1920 = (string) $semigallia_hero_meta['sizes']['semigallia-hero-1920']['file'];
    semigallia_assert_same(true, str_starts_with($semigallia_hero_1920, 'IMG-20261025-WA0276-scaled'), 'the 1920 Hero size reuses the full-size attachment instead of a duplicate resize');
    semigallia_assert_same(
        (string) ($semigallia_hero_meta['sizes']['large']['file'] ?? ''),
        (string) ($semigallia_hero_meta['sizes']['semigallia-hero-768']['file'] ?? ''),
        'shared 768 files stay shared after optimization'
    );
    $semigallia_srcset = (string) wp_get_attachment_image_srcset(100, 'semigallia-hero-1920');
    semigallia_assert_same(true, str_contains($semigallia_srcset, '.jpg') && str_contains($semigallia_srcset, '.webp'), 'the Hero srcset can mix JPEG and WebP files');
    $semigallia_outcomes_100 = semigallia_image_outcomes(100);
    $semigallia_retained_jpeg = false;
    foreach (array('semigallia-hero-480', 'semigallia-hero-640', 'semigallia-hero-768') as $semigallia_hero_size) {
        $semigallia_file = (string) ($semigallia_hero_meta['sizes'][$semigallia_hero_size]['file'] ?? '');
        if (str_ends_with($semigallia_file, '.jpg') && (($semigallia_outcomes_100[$semigallia_file]['status'] ?? '') === 'retained')) {
            $semigallia_retained_jpeg = true;
        }
        if ($semigallia_file !== '') {
            semigallia_assert_same(
                true,
                semigallia_optimized_size_ready(
                    $semigallia_hero_meta['sizes'][$semigallia_hero_size],
                    dirname((string) get_attached_file(100)),
                    $semigallia_outcomes_100,
                    100,
                    $semigallia_hero_size
                ),
                $semigallia_hero_size . ' is ready after optimization'
            );
        }
    }
    semigallia_assert_same(true, $semigallia_retained_jpeg || semigallia_hero_encoding_is_current(100), 'attachment 100 keeps a retained JPEG or a current Hero encoding');
    $semigallia_retained_size = $semigallia_hero_meta['sizes']['semigallia-hero-480'] ?? array();
    semigallia_assert_same(
        true,
        semigallia_optimized_size_ready(
            $semigallia_retained_size,
            dirname((string) get_attached_file(100)),
            $semigallia_outcomes_100,
            100,
            'semigallia-hero-480'
        ),
        'an intentionally retained JPEG is ready'
    );
    semigallia_assert_same(
        false,
        semigallia_optimized_size_ready(
            $semigallia_retained_size,
            dirname((string) get_attached_file(100)),
            array(),
            100,
            'semigallia-hero-480'
        ),
        'an unprocessed JPEG is not treated as optimized'
    );
    semigallia_assert_same(true, semigallia_prepare_hero_image(100, false), 'a later ordinary Hero check reuses the successful result');
    update_option('semigallia_hero_sizes_ready', '100:' . SEMIGALLIA_IMAGE_VARIANT_VERSION . ':' . semigallia_hero_variant_version(), false);
}

semigallia_test_delete_attachment($semigallia_small_id);
semigallia_test_delete_attachment($semigallia_wide_id);
semigallia_test_delete_attachment($semigallia_equal_id);
@unlink($semigallia_empty);
@unlink($semigallia_corrupt);

if ($semigallia_failures > 0) {
    fwrite(STDERR, $semigallia_failures . " check(s) failed.\n");
    exit(1);
}

echo "All checks passed.\n";
