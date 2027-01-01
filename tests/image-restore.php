<?php
/**
 * Standalone checks for safe image backup, restore, and retry behaviour.
 *
 * These checks do not need WordPress. Run with:
 * php tests/image-restore.php
 */

$semigallia_failures = 0;
$semigallia_root = dirname(__DIR__);
$semigallia_restore_dir = sys_get_temp_dir() . '/semigallia-image-restore-' . getmypid();
$semigallia_restore_files = array();
$semigallia_restore_meta = array();
$semigallia_restore_post_meta = array();
$semigallia_restore_transients = array();

/**
 * @param mixed $expected
 * @param mixed $actual
 */
function semigallia_image_restore_assert_same($expected, $actual, string $label): void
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

function semigallia_image_restore_png(): string
{
    return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', true);
}

function semigallia_image_restore_write(string $path, string $bytes = ''): void
{
    file_put_contents($path, $bytes !== '' ? $bytes : semigallia_image_restore_png());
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

function wp_normalize_path($path): string
{
    return str_replace('\\', '/', (string) $path);
}

function untrailingslashit($value): string
{
    return rtrim((string) $value, '/\\');
}

function wp_json_encode($data)
{
    return json_encode($data);
}

function wp_basename($path): string
{
    return basename((string) $path);
}

function wp_mkdir_p($dir): bool
{
    return is_dir($dir) || mkdir($dir, 0777, true);
}

function is_admin(): bool
{
    return false;
}

/**
 * @return array<string, string>
 */
function wp_get_upload_dir(): array
{
    global $semigallia_restore_dir;

    return array(
        'basedir' => $semigallia_restore_dir,
        'path' => $semigallia_restore_dir,
        'baseurl' => 'http://example.test/uploads',
        'url' => 'http://example.test/uploads',
    );
}

function get_attached_file($attachment_id)
{
    global $semigallia_restore_files;

    return $semigallia_restore_files[$attachment_id] ?? '';
}

function wp_get_attachment_metadata($attachment_id)
{
    global $semigallia_restore_meta;

    return $semigallia_restore_meta[$attachment_id] ?? false;
}

/**
 * @param mixed $metadata
 */
function wp_update_attachment_metadata($attachment_id, $metadata): bool
{
    global $semigallia_restore_meta;
    $semigallia_restore_meta[$attachment_id] = $metadata;

    return true;
}

/**
 * @param mixed $default
 * @return mixed
 */
function get_post_meta($attachment_id, $key, $single = false)
{
    global $semigallia_restore_post_meta;

    return $semigallia_restore_post_meta[$attachment_id][$key] ?? '';
}

/**
 * @param mixed $value
 */
function update_post_meta($attachment_id, $key, $value): void
{
    global $semigallia_restore_post_meta;
    $semigallia_restore_post_meta[$attachment_id][$key] = $value;
}

function delete_post_meta($attachment_id, $key): void
{
    global $semigallia_restore_post_meta;
    unset($semigallia_restore_post_meta[$attachment_id][$key]);
}

function get_post_mime_type($attachment_id): string
{
    return 'image/png';
}

function wp_attachment_is_image($attachment_id): bool
{
    return true;
}

/**
 * @return array<string, string>
 */
function wp_check_filetype($file): array
{
    return array('ext' => 'png', 'type' => 'image/png');
}

function get_transient($key)
{
    global $semigallia_restore_transients;

    return $semigallia_restore_transients[$key] ?? false;
}

/**
 * @param mixed $value
 */
function set_transient($key, $value, $expiration = 0): void
{
    global $semigallia_restore_transients;
    $semigallia_restore_transients[$key] = $value;
}

function delete_transient($key): void
{
    global $semigallia_restore_transients;
    unset($semigallia_restore_transients[$key]);
}

function clean_attachment_cache($attachment_id): void
{
}

function wp_image_editor_supports($args = array()): bool
{
    return false;
}

if (!defined('MINUTE_IN_SECONDS')) {
    define('MINUTE_IN_SECONDS', 60);
}

mkdir($semigallia_restore_dir, 0777, true);

require $semigallia_root . '/wp-content/plugins/semigallia-core/includes/images.php';

$images = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/images.php');
$admin_fields = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/admin-fields.php');

$original = $semigallia_restore_dir . '/photo.png';
$thumb = $semigallia_restore_dir . '/photo-150x150.png';
$other = $semigallia_restore_dir . '/other-150x150.png';
semigallia_image_restore_write($original);
semigallia_image_restore_write($thumb);
semigallia_image_restore_write($other);
file_put_contents($other . '.rebuild.webp', 'other-temp');

$semigallia_restore_files[11] = $original;
$semigallia_restore_meta[11] = array(
    'width' => 1,
    'height' => 1,
    'file' => 'photo.png',
    'sizes' => array(
        'thumbnail' => array(
            'file' => 'photo-150x150.png',
            'width' => 1,
            'height' => 1,
            'mime-type' => 'image/png',
        ),
    ),
);

$copy_dest = $semigallia_restore_dir . '/copy.png';
semigallia_image_restore_assert_same(true, semigallia_image_safe_copy($original, $copy_dest, 11, 'test.copy'), 'a readable source copies to a writable destination');
semigallia_image_restore_assert_same(true, is_file($copy_dest), 'the copied file exists');
semigallia_image_restore_assert_same(true, semigallia_image_safe_copy($original, $copy_dest, 11, 'test.copy_same'), 'an unchanged destination is left in place');
semigallia_image_restore_assert_same(false, semigallia_image_safe_copy($semigallia_restore_dir . '/missing.png', $copy_dest, 11, 'test.missing'), 'a missing source is not copied');

chmod($original, 0000);
semigallia_image_restore_assert_same(false, is_readable($original), 'the unreadable fixture is not readable');
semigallia_image_restore_assert_same(false, semigallia_image_safe_copy($original, $semigallia_restore_dir . '/unreadable-copy.png', 11, 'test.unreadable'), 'an unreadable source is not copied');
chmod($original, 0644);

$locked = $semigallia_restore_dir . '/locked.png';
semigallia_image_restore_write($locked, semigallia_image_restore_png() . 'x');
chmod($locked, 0444);
semigallia_image_restore_assert_same(false, semigallia_image_safe_copy($original, $locked, 11, 'test.unwritable_file'), 'an unwritable destination file is not overwritten');
chmod($locked, 0644);

$subdir = $semigallia_restore_dir . '/readonly';
mkdir($subdir, 0777, true);
chmod($subdir, 0555);
semigallia_image_restore_assert_same(false, semigallia_image_safe_copy($original, $subdir . '/blocked.png', 11, 'test.unwritable_dir'), 'an unwritable destination directory rejects a copy');
chmod($subdir, 0755);

$backup = semigallia_backup_attachment_image_files(11);
semigallia_image_restore_assert_same(true, is_array($backup), 'a complete backup is created for a valid attachment');
semigallia_image_restore_assert_same(true, is_array($backup) && semigallia_attachment_image_backup_is_complete($backup, 11), 'every required backup file is readable and valid');
semigallia_image_restore_assert_same(true, is_file($original) && is_file($thumb), 'backup does not remove the original upload or derivatives');

file_put_contents($thumb, semigallia_image_restore_png() . 'changed');
$restored = is_array($backup) ? semigallia_restore_attachment_image_backup($backup, 11, $semigallia_restore_meta[11]) : false;
semigallia_image_restore_assert_same(true, $restored, 'a complete backup restores changed derivatives');
semigallia_image_restore_assert_same(true, semigallia_image_files_match($original, $semigallia_restore_dir . '/photo.png'), 'restoration keeps the original upload');
semigallia_image_restore_assert_same(semigallia_image_restore_png(), (string) file_get_contents($thumb), 'restoration puts the previous derivative back');
semigallia_image_restore_assert_same(false, is_dir($semigallia_restore_dir . '/.semigallia-hero-backup-11'), 'a successful restoration discards the backup');
semigallia_image_restore_assert_same(true, is_file($other . '.rebuild.webp'), 'restoration does not delete another attachment temporary file');
semigallia_image_restore_assert_same($semigallia_restore_meta[11]['sizes']['thumbnail']['file'], 'photo-150x150.png', 'successful restoration keeps matching metadata');

$backup = semigallia_backup_attachment_image_files(11);
file_put_contents($thumb, semigallia_image_restore_png() . 'partial');
chmod($thumb, 0444);
$partial = is_array($backup) ? semigallia_restore_attachment_image_backup($backup, 11, $semigallia_restore_meta[11]) : true;
semigallia_image_restore_assert_same(false, $partial, 'restoration fails when a required file cannot be written');
semigallia_image_restore_assert_same(true, is_dir($semigallia_restore_dir . '/.semigallia-hero-backup-11'), 'a failed restoration preserves the backup');
semigallia_image_restore_assert_same(true, is_file($original), 'a failed restoration keeps the original upload');
semigallia_image_restore_assert_same($semigallia_restore_meta[11], wp_get_attachment_metadata(11), 'failed restoration does not rewrite metadata');
chmod($thumb, 0644);
semigallia_image_restore_write($thumb);

if (is_array($backup) && isset($backup['__dir'])) {
    semigallia_discard_attachment_image_backup($backup);
}

$backup = semigallia_backup_attachment_image_files(11);
if (is_array($backup)) {
    $broken = $backup;
    $first = '';
    foreach ($broken as $key => $copy) {
        if ($key !== '__dir' && is_string($copy)) {
            $first = $copy;
            break;
        }
    }
    if ($first !== '') {
        unlink($first);
    }
    semigallia_image_restore_assert_same(false, semigallia_attachment_image_backup_is_complete($broken, 11), 'an incomplete backup is rejected');
    semigallia_image_restore_assert_same(false, semigallia_restore_attachment_image_backup($broken, 11, $semigallia_restore_meta[11]), 'restoration does not start from an incomplete backup');
    semigallia_image_restore_assert_same(true, is_file($original) && is_file($thumb), 'an incomplete backup leaves the current photographs in place');
    semigallia_discard_attachment_image_backup($backup);
}

chmod($semigallia_restore_dir, 0555);
semigallia_image_restore_assert_same(false, semigallia_backup_attachment_image_files(11), 'backup fails when the uploads directory is not writable');
chmod($semigallia_restore_dir, 0755);
semigallia_image_restore_assert_same(true, is_file($original), 'a failed backup keeps the original upload');

$replace_temp = $thumb . '.rebuild.webp';
$replace_final = $thumb;
file_put_contents($replace_temp, 'not-an-image');
semigallia_image_restore_assert_same(false, semigallia_replace_image_file($replace_temp, $replace_final, 11, 'test.replace'), 'an invalid temporary file does not replace a valid derivative');
semigallia_image_restore_assert_same(true, is_file($replace_final), 'a failed replacement keeps the existing derivative');
file_put_contents($replace_final, semigallia_image_restore_png() . 'old');
semigallia_image_restore_write($replace_temp);
semigallia_image_restore_assert_same(true, semigallia_replace_image_file($replace_temp, $replace_final, 11, 'test.replace_ok'), 'a valid temporary file can replace a derivative');
semigallia_image_restore_assert_same(true, !empty(semigallia_image_file_status($replace_final)['valid']), 'a successful replacement leaves a readable image');
semigallia_image_restore_assert_same(true, is_file($replace_final . '.previous.webp'), 'the previous derivative stays until cleanup');
semigallia_image_restore_assert_same(true, semigallia_cleanup_attachment_rebuild_temps(11), 'successful cleanup removes this attachment temporary files');
semigallia_image_restore_assert_same(false, is_file($replace_final . '.previous.webp'), 'cleanup removes the parked previous derivative');

$semigallia_restore_transients['semigallia_image_failed_11'] = 'failed';
semigallia_image_restore_assert_same(true, semigallia_image_retry_blocked(11), 'a failed attachment stays blocked by the existing cooldown');
unset($semigallia_restore_transients['semigallia_image_failed_11']);
$semigallia_restore_post_meta[11][SEMIGALLIA_IMAGE_ERROR_META] = array(
    'code' => 'permission',
    'restore_failed' => false,
);
$semigallia_restore_post_meta[11][SEMIGALLIA_IMAGE_SOURCE_META] = semigallia_image_source_fingerprint(11);
semigallia_image_restore_assert_same(true, semigallia_image_retry_blocked(11), 'a permission failure stops automatic retries');
$semigallia_restore_post_meta[11][SEMIGALLIA_IMAGE_ERROR_META] = array(
    'code' => 'restore_failed',
    'restore_failed' => true,
);
semigallia_image_restore_assert_same(true, semigallia_image_retry_blocked(11), 'a failed restoration stops automatic retries');
unset($semigallia_restore_post_meta[11][SEMIGALLIA_IMAGE_ERROR_META]);

semigallia_image_restore_assert_same(true, semigallia_begin_image_optimization(11), 'the first request can lock an attachment');
semigallia_image_restore_assert_same(false, semigallia_begin_image_optimization(11), 'a concurrent request cannot optimize the same attachment');
semigallia_end_image_optimization(11);
semigallia_image_restore_assert_same(true, semigallia_begin_image_optimization(11), 'the attachment can be optimized again after the lock is released');
semigallia_end_image_optimization(11);

semigallia_image_restore_assert_same(true, str_contains($images, 'semigallia_optimize_saved_image((int) $attachment_id, false)'), 'pending optimization reuses the existing retry path');
semigallia_image_restore_assert_same(true, str_contains($images, 'if (!is_admin() || wp_installing() || wp_doing_ajax())'), 'public requests never regenerate pending images');
semigallia_image_restore_assert_same(false, str_contains($images, 'semigallia_delete_album_banner_variant_files'), 'album banner rebuilds no longer delete valid derivatives first');
semigallia_image_restore_assert_same(false, str_contains($images, 'semigallia_delete_generated_attachment_files'), 'Hero rebuilds no longer delete valid derivatives first');
semigallia_image_restore_assert_same(true, str_contains($images, 'function semigallia_rebuild_hero_variants'), 'Hero regeneration still uses the shared rebuild path');
semigallia_image_restore_assert_same(true, str_contains($images, 'semigallia_restore_attachment_image_backup'), 'Hero and album rebuilds share restoration');
semigallia_image_restore_assert_same(true, str_contains($images, 'semigallia_image_safe_copy'), 'backup and restore reuse the shared copy helper');
semigallia_image_restore_assert_same(true, str_contains($admin_fields, 'Attēla optimizācija neizdevās. Vietnē tiek izmantota iepriekšējā attēla versija.'), 'the previous-version admin notice is available');
semigallia_image_restore_assert_same(true, str_contains($admin_fields, 'Attēla optimizācija neizdevās. Serverim nav nepieciešamo failu rakstīšanas tiesību.'), 'the permission admin notice is available');
semigallia_image_restore_assert_same(true, str_contains($admin_fields, 'Neizdevās pilnībā atjaunot attēla failus. Nepieciešama administratora pārbaude.'), 'the restoration admin notice is available');
semigallia_image_restore_assert_same(true, str_contains($images, "'original_failure_reason'"), 'rebuild logs keep the original failure reason');
semigallia_image_restore_assert_same(true, str_contains($images, '_semigallia_preview_384'), 'a missing optional preview size cannot loop after a successful optimization');

foreach (glob($semigallia_restore_dir . '/{,.}*', GLOB_BRACE) ?: array() as $leftover) {
    if (is_file($leftover)) {
        chmod($leftover, 0644);
        unlink($leftover);
    }
}
chmod($semigallia_restore_dir, 0755);
foreach (glob($semigallia_restore_dir . '/*') ?: array() as $leftover) {
    if (is_dir($leftover)) {
        chmod($leftover, 0755);
        foreach (glob($leftover . '/*') ?: array() as $nested) {
            if (is_file($nested)) {
                unlink($nested);
            }
        }
        rmdir($leftover);
    } elseif (is_file($leftover)) {
        unlink($leftover);
    }
}
rmdir($semigallia_restore_dir);

if ($semigallia_failures > 0) {
    fwrite(STDERR, $semigallia_failures . " check(s) failed.\n");
    exit(1);
}

echo "All image restore checks passed.\n";
