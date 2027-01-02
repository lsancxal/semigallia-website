<?php
/**
 * Standalone checks for structured image optimization error reporting.
 *
 * These checks do not need WordPress. Run with:
 * php tests/image-error-reporting.php
 */

$semigallia_failures = 0;
$semigallia_root = dirname(__DIR__);
$semigallia_error_meta = array();
$semigallia_error_transients = array();
$semigallia_error_options = array();
$semigallia_error_files = array();
$semigallia_can_manage = true;

/**
 * @param mixed $expected
 * @param mixed $actual
 */
function semigallia_image_error_reporting_assert_same($expected, $actual, string $label): void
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

/**
 * @param mixed $default
 * @return mixed
 */
function get_post_meta($attachment_id, $key, $single = false)
{
    global $semigallia_error_meta;

    return $semigallia_error_meta[$attachment_id][$key] ?? '';
}

/**
 * @param mixed $value
 */
function update_post_meta($attachment_id, $key, $value): void
{
    global $semigallia_error_meta;
    $semigallia_error_meta[$attachment_id][$key] = $value;
}

function delete_post_meta($attachment_id, $key): void
{
    global $semigallia_error_meta;
    unset($semigallia_error_meta[$attachment_id][$key]);
}

function get_transient($key)
{
    global $semigallia_error_transients;

    return $semigallia_error_transients[$key] ?? false;
}

function set_transient($key, $value, $expiration = 0): void
{
    global $semigallia_error_transients;
    $semigallia_error_transients[$key] = $value;
}

function delete_transient($key): void
{
    global $semigallia_error_transients;
    unset($semigallia_error_transients[$key]);
}

function get_option($key, $default = false)
{
    global $semigallia_error_options;

    return $semigallia_error_options[$key] ?? $default;
}

function get_attached_file($attachment_id)
{
    global $semigallia_error_files;

    return $semigallia_error_files[$attachment_id] ?? '';
}

function current_user_can($capability): bool
{
    global $semigallia_can_manage;

    return $capability === 'manage_options' ? $semigallia_can_manage : true;
}

function add_query_arg($key, $value, $url)
{
    $separator = str_contains((string) $url, '?') ? '&' : '?';

    return $url . $separator . rawurlencode((string) $key) . '=' . rawurlencode((string) $value);
}

require $semigallia_root . '/wp-content/plugins/semigallia-core/includes/images.php';
require_once $semigallia_root . '/wp-content/plugins/semigallia-core/includes/image-diagnostics.php';

$images = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/images.php');
$errors = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/image-errors.php');
$diagnostics = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/image-diagnostics.php');
$fields = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/admin-fields.php');
$notices = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/admin-notices.php');
$js = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/assets/image-diagnostics.js');
$plugin = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/semigallia-core.php');

$required_codes = array(
    'missing_source',
    'missing_derivative',
    'unreadable_source',
    'unwritable_directory',
    'unwritable_destination',
    'unsupported',
    'decode',
    'resize',
    'crop',
    'quality',
    'webp_encode',
    'avif_encode',
    'temp_file',
    'output_invalid',
    'invalid_dimensions',
    'replace_failed',
    'metadata_update',
    'metadata_verification',
    'profile_verification',
    'missing_quality',
    'backup_failed',
    'restore_failed',
    'processing_lock',
    'retry_cooldown',
    'retry_blocked',
    'invalid_context',
    'invalid_attachment',
    'ajax_failure',
    'unexpected',
);
$catalog = semigallia_image_error_catalog();
foreach ($required_codes as $code) {
    semigallia_image_error_reporting_assert_same(true, isset($catalog[$code]['reason'], $catalog[$code]['action']), 'catalog includes ' . $code);
}

semigallia_image_error_reporting_assert_same(
    'Attēla optimizācija neizdevās. Precīzu kļūdas iemeslu neizdevās noteikt.',
    $catalog['unknown']['reason'],
    'the unknown fallback uses the required Latvian sentence'
);
semigallia_image_error_reporting_assert_same(
    'Neizdevās saņemt atbildi no servera. Optimizācijas rezultātu nevar apstiprināt.',
    $catalog['ajax_failure']['reason'],
    'the AJAX fallback uses the required Latvian sentence'
);
semigallia_image_error_reporting_assert_same('Oriģinālais attēla fails nav atrodams.', $catalog['missing_source']['reason'], 'the missing original uses Oriģinālais');
semigallia_image_error_reporting_assert_same(false, str_contains($errors, 'Orig'), 'the catalog does not keep the misspelled original label');

$merged = semigallia_merge_image_error(
    array('code' => 'resize', 'detail' => 'WordPress could not create the missing image sizes.', 'stage' => 'ensure_subsizes'),
    array('code' => 'webp_encode', 'detail' => 'One or more image variants could not be optimized.')
);
semigallia_image_error_reporting_assert_same('resize', $merged['code'], 'a later generic encode failure keeps the original resize cause');
semigallia_image_error_reporting_assert_same('webp_encode', $merged['secondary_code'], 'the later generic failure is kept as a secondary code');

$rollback = semigallia_merge_image_error(
    array('code' => 'webp_encode', 'detail' => 'The WebP file could not be created.'),
    array('code' => 'restore_failed', 'restore_failed' => true, 'detail' => 'Restore failed.')
);
semigallia_image_error_reporting_assert_same('webp_encode', $rollback['code'], 'a restoration failure does not replace the original processing error');
semigallia_image_error_reporting_assert_same(true, !empty($rollback['restore_failed']), 'the restoration failure is preserved beside the original error');

$semigallia_error_files[121] = sys_get_temp_dir() . '/IMG-20260826-WA0051-1.jpg';
file_put_contents($semigallia_error_files[121], 'fixture');
semigallia_store_image_error(
    121,
    array(
        'kind' => 'optimize',
        'code' => 'missing_quality',
        'stage' => 'profile_verification',
        'size_name' => 'semigallia-album-banner-768',
        'detail' => 'Recorded quality is unknown.',
    )
);
semigallia_store_image_error(
    121,
    array(
        'kind' => 'optimize',
        'code' => 'webp_encode',
        'detail' => 'A required album banner derivative was not processed with the current profile.',
    )
);
$stored = semigallia_image_error(121);
semigallia_image_error_reporting_assert_same('missing_quality', $stored['code'] ?? '', 'storing a generic follow-up keeps the original missing-quality cause');
semigallia_image_error_reporting_assert_same('semigallia-album-banner-768', $stored['size_name'] ?? '', 'the failed derivative stays identified');
semigallia_image_error_reporting_assert_same('IMG-20260826-WA0051-1.jpg', $stored['filename'] ?? '', 'the stored error keeps the original filename');

$copy = semigallia_image_error_admin_copy($stored);
semigallia_image_error_reporting_assert_same(true, str_contains($copy['reason'], 'Ierakstītā kompresijas kvalitāte nav zināma.'), 'the administrator reason uses the stored cause');
semigallia_image_error_reporting_assert_same(true, str_contains($copy['reason'], 'semigallia-album-banner-768'), 'the administrator reason names the affected derivative');

$technical = semigallia_image_error_technical_fields($stored);
semigallia_image_error_reporting_assert_same('121', $technical['Attēla ID'], 'technical fields include the attachment ID');
semigallia_image_error_reporting_assert_same('missing_quality', $technical['Kļūdas kods'], 'technical fields include the stable error code');
semigallia_image_error_reporting_assert_same(false, str_contains(implode(' ', $technical), sys_get_temp_dir()), 'technical fields do not expose an absolute server path');

$semigallia_can_manage = false;
semigallia_image_error_reporting_assert_same(false, semigallia_image_error_can_view_technical(), 'content managers cannot view detailed technical errors');
$semigallia_can_manage = true;
semigallia_image_error_reporting_assert_same(true, semigallia_image_error_can_view_technical(), 'administrators can view detailed technical errors');

semigallia_image_error_reporting_assert_same(true, semigallia_image_size_is_intentionally_skipped(1200, 1280), 'a 1280 pixel size is skipped for a 1200 pixel original');
semigallia_image_error_reporting_assert_same(true, semigallia_image_size_is_intentionally_skipped(1200, 1920), 'a 1920 pixel size is skipped for a 1200 pixel original');
semigallia_image_error_reporting_assert_same(false, semigallia_image_size_is_intentionally_skipped(1200, 768), 'a 768 pixel size is required for a 1200 pixel original');
semigallia_image_error_reporting_assert_same(1280, semigallia_image_registered_size_width('semigallia-album-banner-1280'), 'the registered banner width is read from the size name');

semigallia_image_error_reporting_assert_same('Nav nepieciešams', semigallia_image_diagnostics_status_label('skipped'), 'an intentionally skipped size is not reported as missing');
semigallia_image_error_reporting_assert_same('Saglabāts mazākais fails', semigallia_image_diagnostics_status_label('retained_smaller_source'), 'a retained smaller JPEG keeps its successful status');
semigallia_image_error_reporting_assert_same('Izmantots rezerves fails', semigallia_image_diagnostics_status_label('retained_fallback'), 'a valid JPEG fallback keeps its own status');
semigallia_image_error_reporting_assert_same('Optimizēts', semigallia_image_diagnostics_status_label('current'), 'a successful derivative keeps its status');
semigallia_image_error_reporting_assert_same(
    'Nav zināms (iestatītā 75)',
    semigallia_image_diagnostics_quality_label(array('quality_recorded' => false), 75),
    'configured quality is not shown as verified historical quality'
);
semigallia_image_error_reporting_assert_same(
    '75',
    semigallia_image_diagnostics_quality_label(array('quality_recorded' => true, 'quality' => 75), 75),
    'recorded quality is shown only when it was stored'
);

$semigallia_error_meta[121][SEMIGALLIA_IMAGE_SOURCE_META] = semigallia_image_source_fingerprint(121);
$semigallia_error_transients['semigallia_image_failed_121'] = 'missing_quality';
$semigallia_error_options['_transient_timeout_semigallia_image_failed_121'] = time() + 3600;
$retry = semigallia_image_retry_status(121);
semigallia_image_error_reporting_assert_same('cooldown', $retry['status'], 'an ordinary failure uses a temporary cooldown');
semigallia_image_error_reporting_assert_same('missing_quality', $retry['blocking_reason'], 'the cooldown keeps the original blocking reason');
semigallia_image_error_reporting_assert_same(true, $retry['next_retry_at'] !== '', 'the next automatic retry time is available during cooldown');
semigallia_image_error_reporting_assert_same(false, $retry['persistent'], 'a cooldown is not a persistent retry block');

unset($semigallia_error_transients['semigallia_image_failed_121']);
$semigallia_error_meta[121][SEMIGALLIA_IMAGE_ERROR_META] = array(
    'code' => 'permission',
    'restore_failed' => false,
);
$blocked = semigallia_image_retry_status(121);
semigallia_image_error_reporting_assert_same('blocked', $blocked['status'], 'a permission failure is a persistent retry block');
semigallia_image_error_reporting_assert_same('permission', $blocked['blocking_reason'], 'the persistent block keeps the original permission reason');
semigallia_image_error_reporting_assert_same(true, $blocked['persistent'], 'permission blocking is persistent');

$semigallia_error_meta[121][SEMIGALLIA_IMAGE_ERROR_META] = array(
    'code' => 'resize',
    'restore_failed' => true,
    'secondary_code' => 'restore_failed',
);
$restore_block = semigallia_image_retry_status(121);
semigallia_image_error_reporting_assert_same('restore_failed', $restore_block['blocking_reason'], 'a restoration failure remains visible as the blocking reason');

semigallia_image_error_reporting_assert_same(true, str_contains($plugin, 'includes/image-errors.php'), 'the plugin loads the shared error module');
semigallia_image_error_reporting_assert_same(true, str_contains($images, 'semigallia_merge_image_error'), 'stored errors reuse the shared merge helper');
semigallia_image_error_reporting_assert_same(false, str_contains($images, "semigallia_clear_image_failure_state(\$attachment_id);\n    \$optimized = semigallia_optimize_saved_image"), 'explicit reoptimization does not clear the stored error before the retry');
semigallia_image_error_reporting_assert_same(true, str_contains($images, "'code' => \$code"), 'rebuild restoration keeps the original failure code');
semigallia_image_error_reporting_assert_same(true, str_contains($diagnostics, 'Pēdējās kļūdas iemesls') || str_contains($js, 'Pēdējās kļūdas iemesls'), 'diagnostics expose the last failure reason');
semigallia_image_error_reporting_assert_same(true, str_contains($diagnostics, "'failure'"), 'the diagnostics payload includes the unresolved failure');
semigallia_image_error_reporting_assert_same(true, str_contains($diagnostics, 'Nav nepieciešams'), 'diagnostics can mark an intentionally skipped size');
semigallia_image_error_reporting_assert_same(false, str_contains($diagnostics, "\$state = 'blocked'"), 'an attachment retry block does not overwrite derivative statuses');
semigallia_image_error_reporting_assert_same(true, str_contains($fields, 'static $rendered'), 'image admin notices are rendered once per request identity');
semigallia_image_error_reporting_assert_same(true, str_contains($notices, 'Tehniskā informācija'), 'the shared notice component can show technical details');
semigallia_image_error_reporting_assert_same(true, str_contains($fields, 'semigallia_image_error_can_view_technical'), 'technical notice details stay behind a capability check');
semigallia_image_error_reporting_assert_same(false, (bool) preg_match('/function semigallia_ajax_reoptimize_image\(\): void[\s\S]*?: \'Optimizācija neizdevās\'/', $diagnostics), 'the AJAX reoptimize response no longer uses the generic failure sentence');
semigallia_image_error_reporting_assert_same(true, str_contains($diagnostics, 'semigallia_image_error_admin_copy($error)'), 'the AJAX reoptimize response uses the shared Latvian error copy');
semigallia_image_error_reporting_assert_same(true, str_contains($js, 'Neizdevās saņemt atbildi no servera. Optimizācijas rezultātu nevar apstiprināt.'), 'the admin script uses the required network failure sentence');
semigallia_image_error_reporting_assert_same(true, str_contains($js, 'data.failure'), 'the admin script renders the diagnostics failure summary');
semigallia_image_error_reporting_assert_same(true, str_contains($js, 'Tehniskā informācija'), 'the admin script can show collapsed technical details');
semigallia_image_error_reporting_assert_same(true, str_contains($js, 'details.open') || str_contains($js, 'renderDiagnostics(panel, data.diagnostics)'), 'a failed reoptimization refreshes diagnostics without requiring a reload');
semigallia_image_error_reporting_assert_same(false, str_contains($images, 'chmod('), 'error reporting does not change filesystem permissions');

@unlink($semigallia_error_files[121]);

if ($semigallia_failures > 0) {
    fwrite(STDERR, $semigallia_failures . " check(s) failed.\n");
    exit(1);
}

echo "All image error reporting checks passed.\n";
