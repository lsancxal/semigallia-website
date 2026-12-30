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
semigallia_assert_same('Happening now', semigallia_content_default('events_now', 'en'), 'the current-event status has an English default');
semigallia_assert_same('Back to top', semigallia_content_default('back_to_top', 'en'), 'the back-to-top label has an English default');
semigallia_assert_same('Mūsu draugi', semigallia_content_default('sponsors_title', 'lv'), 'the sponsors heading has a Latvian default');
semigallia_assert_same('Mūsu draugi', semigallia_content_default('nav_sponsors', 'lv'), 'the sponsors navigation label has a Latvian default');
semigallia_assert_same('Our friends', semigallia_content_default('nav_sponsors', 'en'), 'the sponsors navigation label has an English default');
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
semigallia_assert_same(false, semigallia_image_debug_enabled(), 'image diagnostics stay off unless they are enabled');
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

if ($semigallia_failures > 0) {
    fwrite(STDERR, $semigallia_failures . " check(s) failed.\n");
    exit(1);
}

echo "All checks passed.\n";
