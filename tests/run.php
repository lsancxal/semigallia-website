<?php
/**
 * Focused checks for language selection, event dates, and settings sanitization.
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

if ($semigallia_failures > 0) {
    fwrite(STDERR, $semigallia_failures . " check(s) failed.\n");
    exit(1);
}

echo "All checks passed.\n";
