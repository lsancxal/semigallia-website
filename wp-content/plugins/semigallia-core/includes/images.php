<?php
/**
 * Responsive image sizes and WebP variants for uploaded photographs.
 *
 * Originals stay in the media library. Intermediate files are created by
 * WordPress image editors. A WebP file is kept only when it is at least 5%
 * smaller. A valid JPEG or PNG that misses that threshold is a successful
 * optimization. Actual conversion failures keep the source file.
 */

if (!defined('ABSPATH')) {
    exit;
}

const SEMIGALLIA_IMAGE_VARIANT_VERSION = '5';
const SEMIGALLIA_HERO_VARIANT_META = '_semigallia_hero_variants';
const SEMIGALLIA_ALBUM_BANNER_VARIANT_META = '_semigallia_album_banner_variants';
const SEMIGALLIA_IMAGE_OUTCOME_META = '_semigallia_image_outcomes';
const SEMIGALLIA_IMAGE_ERROR_META = '_semigallia_image_error';
const SEMIGALLIA_IMAGE_SOURCE_META = '_semigallia_image_source';
const SEMIGALLIA_IMAGE_DELIVERY_META = '_semigallia_image_delivery';
const SEMIGALLIA_IMAGE_OPTIMIZED_AT_META = '_semigallia_image_optimized_at';

/**
 * Diagnostic image logging is off unless SEMIGALLIA_IMAGE_DEBUG is true.
 * The filter can enable the same logs without changing the constant.
 */
function semigallia_image_debug_enabled(): bool
{
    $enabled = defined('SEMIGALLIA_IMAGE_DEBUG') && SEMIGALLIA_IMAGE_DEBUG;

    return (bool) apply_filters('semigallia_image_debug', $enabled);
}

/**
 * Remove filesystem locations from a log string.
 */
function semigallia_image_log_safe_text(string $text): string
{
    $paths = array();
    if (defined('ABSPATH')) {
        $paths[] = ABSPATH;
        $paths[] = wp_normalize_path(ABSPATH);
    }
    if (function_exists('wp_get_upload_dir')) {
        $uploads = wp_get_upload_dir();
        foreach (array('basedir', 'path', 'baseurl', 'url') as $key) {
            if (!empty($uploads[$key]) && is_string($uploads[$key])) {
                $paths[] = $uploads[$key];
            }
        }
    }

    $paths = array_values(array_unique(array_filter($paths)));
    usort(
        $paths,
        static function (string $left, string $right): int {
            return strlen($right) <=> strlen($left);
        }
    );

    foreach ($paths as $path) {
        $text = str_replace($path, '[path]', $text);
        $trimmed = untrailingslashit($path);
        if ($trimmed !== '' && $trimmed !== $path) {
            $text = str_replace($trimmed, '[path]', $text);
        }
        $normalized = wp_normalize_path($path);
        if ($normalized !== $path) {
            $text = str_replace($normalized, '[path]', $text);
        }
    }

    return $text;
}

/**
 * Runtime facts that help identify a failed image stage.
 *
 * @return array<string, mixed>
 */
function semigallia_image_runtime_context(): array
{
    $jpeg_editor = '';
    $webp_editor = '';
    if (function_exists('_wp_image_editor_choose')) {
        $chosen_jpeg = _wp_image_editor_choose(array('mime_type' => 'image/jpeg'));
        $chosen_webp = _wp_image_editor_choose(array('mime_type' => 'image/webp'));
        $jpeg_editor = is_string($chosen_jpeg) ? $chosen_jpeg : '';
        $webp_editor = is_string($chosen_webp) ? $chosen_webp : '';
    }

    $imagick_webp = false;
    if (class_exists('Imagick')) {
        try {
            $formats = Imagick::queryFormats('WEBP');
            $imagick_webp = is_array($formats) && $formats !== array();
        } catch (Throwable $error) {
            $imagick_webp = false;
        }
    }

    return array(
        'memory_limit' => (string) ini_get('memory_limit'),
        'memory_usage' => memory_get_usage(true),
        'memory_peak' => memory_get_peak_usage(true),
        'max_execution_time' => (string) ini_get('max_execution_time'),
        'webp_supported' => function_exists('semigallia_can_make_webp') ? semigallia_can_make_webp() : false,
        'jpeg_editor' => $jpeg_editor,
        'webp_editor' => $webp_editor,
        'gd_loaded' => function_exists('imagecreatetruecolor'),
        'gd_webp' => function_exists('imagewebp'),
        'imagick_loaded' => class_exists('Imagick'),
        'imagick_webp' => $imagick_webp,
        'php_version' => PHP_VERSION,
        'environment' => function_exists('wp_get_environment_type') ? wp_get_environment_type() : '',
    );
}

/**
 * File facts without an absolute path.
 *
 * @return array<string, mixed>
 */
function semigallia_image_file_context(string $path): array
{
    $exists = $path !== '' && is_file($path);
    $directory = $path !== '' ? dirname($path) : '';
    $context = array(
        'filename' => $path !== '' ? basename($path) : '',
        'file_exists' => $exists,
        'file_size' => $exists ? (int) filesize($path) : 0,
        'file_readable' => $exists && is_readable($path),
        'file_writable' => $exists ? is_writable($path) : ($directory !== '' && is_writable($directory)),
        'directory_exists' => $directory !== '' && is_dir($directory),
        'directory_writable' => $directory !== '' && is_dir($directory) && is_writable($directory),
        'extension' => $path !== '' ? strtolower(pathinfo($path, PATHINFO_EXTENSION)) : '',
    );

    if ($exists) {
        $info = @getimagesize($path);
        if (is_array($info)) {
            $context['detected_mime'] = (string) ($info['mime'] ?? '');
            $context['width'] = (int) ($info[0] ?? 0);
            $context['height'] = (int) ($info[1] ?? 0);
            $context['bits'] = isset($info['bits']) ? (int) $info['bits'] : 0;
            $context['channels'] = isset($info['channels']) ? (int) $info['channels'] : 0;
        } else {
            $context['detected_mime'] = '';
            $context['getimagesize'] = false;
        }
    }

    return $context;
}

/**
 * Attachment facts used by the diagnostic log.
 *
 * @return array<string, mixed>
 */
function semigallia_image_attachment_context(int $attachment_id): array
{
    $context = array(
        'attachment_id' => $attachment_id,
        'post_mime_type' => $attachment_id > 0 ? (string) get_post_mime_type($attachment_id) : '',
        'is_image' => $attachment_id > 0 && wp_attachment_is_image($attachment_id),
        'variants_meta' => $attachment_id > 0 ? (string) get_post_meta($attachment_id, '_semigallia_variants', true) : '',
        'outcomes_meta' => $attachment_id > 0 ? get_post_meta($attachment_id, SEMIGALLIA_IMAGE_OUTCOME_META, true) : '',
    );

    $file = $attachment_id > 0 ? get_attached_file($attachment_id) : '';
    if (is_string($file) && $file !== '') {
        $context = array_merge($context, semigallia_image_file_context($file));
        $detected = wp_check_filetype($file);
        $context['checked_filetype'] = (string) ($detected['type'] ?? '');
        $context['checked_extension'] = (string) ($detected['ext'] ?? '');
    } else {
        $context['filename'] = '';
        $context['file_exists'] = false;
    }

    $metadata = $attachment_id > 0 ? wp_get_attachment_metadata($attachment_id) : null;
    if (is_array($metadata)) {
        $context['metadata_width'] = isset($metadata['width']) ? (int) $metadata['width'] : 0;
        $context['metadata_height'] = isset($metadata['height']) ? (int) $metadata['height'] : 0;
        $context['metadata_file'] = isset($metadata['file']) && is_string($metadata['file']) ? basename($metadata['file']) : '';
        $context['original_image'] = isset($metadata['original_image']) && is_string($metadata['original_image']) ? basename($metadata['original_image']) : '';
        $sizes = array();
        if (isset($metadata['sizes']) && is_array($metadata['sizes'])) {
            foreach ($metadata['sizes'] as $name => $size) {
                if (!is_string($name) || !is_array($size)) {
                    continue;
                }
                $sizes[$name] = array(
                    'file' => isset($size['file']) && is_string($size['file']) ? $size['file'] : '',
                    'width' => isset($size['width']) ? (int) $size['width'] : 0,
                    'height' => isset($size['height']) ? (int) $size['height'] : 0,
                    'mime_type' => isset($size['mime-type']) && is_string($size['mime-type']) ? $size['mime-type'] : '',
                );
            }
        }
        $context['metadata_sizes'] = $sizes;
    } else {
        $context['metadata'] = false;
    }

    return $context;
}

/**
 * WP_Error codes and messages, with paths removed.
 *
 * @param mixed $error
 * @return array<string, mixed>
 */
function semigallia_image_error_context($error): array
{
    if (!is_wp_error($error)) {
        return array();
    }

    $messages = array();
    foreach ($error->get_error_messages() as $message) {
        if (is_string($message)) {
            $messages[] = semigallia_image_log_safe_text($message);
        }
    }

    return array(
        'error_code' => (string) $error->get_error_code(),
        'error_codes' => $error->get_error_codes(),
        'error_message' => semigallia_image_log_safe_text($error->get_error_message()),
        'error_messages' => $messages,
    );
}

/**
 * Write one image diagnostic line. Failures can be forced even when debug is off.
 *
 * @param array<string, mixed> $context
 */
function semigallia_image_log(string $stage, array $context = array(), bool $always = false): void
{
    if (!$always && !semigallia_image_debug_enabled()) {
        return;
    }

    $payload = array_merge(
        semigallia_image_runtime_context(),
        $context,
        array('stage' => $stage)
    );
    $encoded = wp_json_encode($payload);
    if (!is_string($encoded) || $encoded === '') {
        $encoded = '{"stage":"' . $stage . '"}';
    }

    error_log('Semigallia WebP: ' . semigallia_image_log_safe_text($encoded));
}

/**
 * Record an exception without changing the existing fallback.
 *
 * @param array<string, mixed> $context
 */
function semigallia_image_log_exception(string $stage, Throwable $error, array $context = array()): void
{
    semigallia_image_log(
        $stage,
        array_merge(
            $context,
            array(
                'exception_class' => $error::class,
                'exception_message' => semigallia_image_log_safe_text($error->getMessage()),
                'exception_code' => $error->getCode(),
            )
        ),
        true
    );
}

/**
 * WordPress can write WebP with the active image editor.
 */
function semigallia_can_make_webp(): bool
{
    return wp_image_editor_supports(array('mime_type' => 'image/webp'));
}

/**
 * Administration language for image notices.
 *
 * Semigallia administration screens are Latvian, including when WordPress
 * reports an English locale. Latvian is the fallback. English copy remains in
 * the same helper so both languages stay available.
 */
function semigallia_image_admin_language(): string
{
    return 'lv';
}

/**
 * Latvian or English admin text.
 */
function semigallia_image_admin_text(string $latvian, string $english): string
{
    return semigallia_image_admin_language() === 'en' ? $english : $latvian;
}

/**
 * Keep a WebP file only when it is at least 5% smaller than the source.
 */
function semigallia_webp_meets_size_threshold(int $source_size, int $output_size): bool
{
    if ($source_size <= 0 || $output_size <= 0) {
        return false;
    }

    return ($output_size * 100) <= ($source_size * 95);
}

/**
 * Percentage size reduction from the source file to the WebP candidate.
 */
function semigallia_webp_size_reduction_percent(int $source_size, int $output_size): float
{
    if ($source_size <= 0 || $output_size <= 0) {
        return 0.0;
    }

    return round((($source_size - $output_size) * 100) / $source_size, 2);
}

/**
 * Decision fields recorded in diagnostic logs and optimization outcomes.
 *
 * @return array<string, mixed>
 */
function semigallia_webp_decision_fields(
    int $attachment_id,
    int $width,
    int $quality,
    string $source_format,
    int $source_size,
    int $webp_size,
    bool $threshold_met,
    string $selected_format,
    string $retain_reason
): array {
    return array(
        'attachment_id' => $attachment_id,
        'hero_variant_width' => $width,
        'quality' => $quality,
        'source_format' => $source_format,
        'source_size' => $source_size,
        'webp_size' => $webp_size,
        'reduction_percent' => semigallia_webp_size_reduction_percent($source_size, $webp_size),
        'threshold_met' => $threshold_met,
        'selected_format' => $selected_format,
        'retain_reason' => $retain_reason,
        'hero_regeneration' => semigallia_hero_rebuild_flag(),
        'hero_encoding' => $attachment_id > 0 ? (string) get_post_meta($attachment_id, SEMIGALLIA_HERO_VARIANT_META, true) : '',
    );
}

/**
 * Readable, non-empty image whose MIME type and dimensions match the file.
 *
 * @return array<string, mixed>
 */
function semigallia_image_file_status(string $path): array
{
    $status = array(
        'path' => $path,
        'exists' => $path !== '' && is_file($path),
        'readable' => $path !== '' && is_readable($path),
        'filesize' => ($path !== '' && is_file($path)) ? (int) filesize($path) : 0,
        'mime' => '',
        'width' => 0,
        'height' => 0,
        'valid' => false,
    );

    if (!$status['exists'] || !$status['readable'] || $status['filesize'] < 1) {
        return $status;
    }

    $info = @getimagesize($path);
    if (!is_array($info) || (int) ($info[0] ?? 0) < 1 || (int) ($info[1] ?? 0) < 1) {
        return $status;
    }

    $status['mime'] = (string) ($info['mime'] ?? '');
    $status['width'] = (int) $info[0];
    $status['height'] = (int) $info[1];
    $status['valid'] = in_array($status['mime'], array('image/jpeg', 'image/png', 'image/webp'), true);

    return $status;
}

/**
 * Whether two readable files contain the same bytes.
 */
function semigallia_image_files_match(string $left, string $right): bool
{
    if ($left === '' || $right === '' || !is_file($left) || !is_file($right) || !is_readable($left) || !is_readable($right)) {
        return false;
    }
    if ((int) filesize($left) !== (int) filesize($right)) {
        return false;
    }

    $left_hash = hash_file('sha256', $left);
    $right_hash = hash_file('sha256', $right);

    return is_string($left_hash) && $left_hash !== '' && $left_hash === $right_hash;
}

/**
 * Whether a destination can be created or overwritten.
 */
function semigallia_image_destination_writable(string $path): bool
{
    if ($path === '') {
        return false;
    }

    $directory = dirname($path);
    if (!is_dir($directory) || !is_writable($directory)) {
        return false;
    }

    return !is_file($path) || is_writable($path);
}

/**
 * Copy one file after validating source, destination, and the copied result.
 */
function semigallia_image_safe_copy(string $source, string $destination, int $attachment_id = 0, string $stage = 'copy'): bool
{
    $context = array(
        'attachment_id' => $attachment_id,
        'stage' => $stage,
        'source' => semigallia_image_file_context($source),
        'destination' => semigallia_image_file_context($destination),
    );

    if ($source === '' || !is_file($source) || !is_readable($source)) {
        semigallia_image_log($stage . '.source_unavailable', $context, true);

        return false;
    }

    if (is_file($destination) && semigallia_image_files_match($source, $destination)) {
        return true;
    }

    if (!semigallia_image_destination_writable($destination)) {
        semigallia_image_log($stage . '.destination_unwritable', $context, true);

        return false;
    }

    if (!copy($source, $destination)) {
        semigallia_image_log($stage . '.copy_failed', $context, true);

        return false;
    }

    clearstatcache(true, $destination);
    clearstatcache(true, $source);
    if (!is_file($destination) || !is_readable($destination) || (int) filesize($destination) !== (int) filesize($source)) {
        semigallia_image_log($stage . '.copy_unverified', $context, true);

        return false;
    }

    return true;
}

/**
 * Rename one file after validating the source and destination.
 */
function semigallia_image_safe_rename(string $source, string $destination, int $attachment_id = 0, string $stage = 'rename'): bool
{
    $context = array(
        'attachment_id' => $attachment_id,
        'stage' => $stage,
        'source' => semigallia_image_file_context($source),
        'destination' => semigallia_image_file_context($destination),
    );

    if ($source === '' || !is_file($source) || !is_readable($source)) {
        semigallia_image_log($stage . '.source_unavailable', $context, true);

        return false;
    }

    if (!semigallia_image_destination_writable($destination) || (is_file($source) && !is_writable($source))) {
        semigallia_image_log($stage . '.destination_unwritable', $context, true);

        return false;
    }

    if (!rename($source, $destination)) {
        semigallia_image_log($stage . '.rename_failed', $context, true);

        return false;
    }

    clearstatcache(true, $source);
    clearstatcache(true, $destination);
    if (!is_file($destination)) {
        semigallia_image_log($stage . '.rename_failed', $context, true);

        return false;
    }

    return true;
}

/**
 * Delete one file only when it exists and the result is checked.
 */
function semigallia_image_safe_unlink(string $path, int $attachment_id = 0, string $stage = 'unlink'): bool
{
    if ($path === '' || !is_file($path)) {
        return true;
    }

    $context = array(
        'attachment_id' => $attachment_id,
        'stage' => $stage,
        'file' => semigallia_image_file_context($path),
    );
    if (!is_writable($path) && !is_writable(dirname($path))) {
        semigallia_image_log($stage . '.unwritable', $context, true);

        return false;
    }

    if (!unlink($path)) {
        semigallia_image_log($stage . '.unlink_failed', $context, true);

        return false;
    }

    clearstatcache(true, $path);
    if (is_file($path)) {
        semigallia_image_log($stage . '.unlink_failed', $context, true);

        return false;
    }

    return true;
}

/**
 * Replace a live file with a validated temporary file. The previous file stays
 * beside it until the caller confirms the rebuild succeeded.
 */
function semigallia_replace_image_file(string $temporary, string $final, int $attachment_id = 0, string $stage = 'replace'): bool
{
    $temporary_status = semigallia_image_file_status($temporary);
    if (empty($temporary_status['valid'])) {
        semigallia_image_log(
            $stage . '.invalid_temporary',
            array(
                'attachment_id' => $attachment_id,
                'temporary' => semigallia_image_file_context($temporary),
            ),
            true
        );

        return false;
    }

    if (is_file($final) && semigallia_image_files_match($temporary, $final)) {
        return semigallia_image_safe_unlink($temporary, $attachment_id, $stage . '.unchanged');
    }

    if (!semigallia_image_destination_writable($final)) {
        semigallia_image_log(
            $stage . '.destination_unwritable',
            array(
                'attachment_id' => $attachment_id,
                'destination' => semigallia_image_file_context($final),
            ),
            true
        );

        return false;
    }

    $previous = $final . '.previous.webp';
    if (is_file($final)) {
        if (is_file($previous) && !semigallia_image_safe_unlink($previous, $attachment_id, $stage . '.stale_previous')) {
            return false;
        }
        if (!semigallia_image_safe_rename($final, $previous, $attachment_id, $stage . '.park_previous')) {
            return false;
        }
    }

    if (!semigallia_image_safe_rename($temporary, $final, $attachment_id, $stage . '.store')) {
        if (is_file($previous) && !is_file($final)) {
            semigallia_image_safe_rename($previous, $final, $attachment_id, $stage . '.restore_previous');
        }

        return false;
    }

    $stored = semigallia_image_file_status($final);

    return !empty($stored['valid']);
}

/**
 * Stored optimization outcomes keyed by filename.
 *
 * @return array<string, array<string, mixed>>
 */
function semigallia_image_outcomes(int $attachment_id): array
{
    $stored = get_post_meta($attachment_id, SEMIGALLIA_IMAGE_OUTCOME_META, true);
    if (!is_array($stored)) {
        return array();
    }

    $outcomes = array();
    foreach ($stored as $filename => $outcome) {
        if (is_string($filename) && is_array($outcome)) {
            $outcomes[$filename] = $outcome;
        }
    }

    return $outcomes;
}

/**
 * @param array<string, array<string, mixed>> $outcomes
 */
function semigallia_save_image_outcomes(int $attachment_id, array $outcomes): void
{
    foreach ($outcomes as $filename => $outcome) {
        if (!is_array($outcome)) {
            continue;
        }
        if (empty($outcome['state']) || !is_string($outcome['state'])) {
            $outcomes[$filename]['state'] = semigallia_image_outcome_state($outcome);
        }
    }

    update_post_meta($attachment_id, SEMIGALLIA_IMAGE_OUTCOME_META, $outcomes);
}

/**
 * Map an existing optimization result onto the recorded derivative state.
 *
 * @param array<string, mixed> $result
 */
function semigallia_image_outcome_state(array $result): string
{
    $status = isset($result['status']) && is_string($result['status']) ? $result['status'] : '';
    $reason = isset($result['reason']) && is_string($result['reason']) ? $result['reason'] : '';
    $error = isset($result['error_code']) && is_string($result['error_code']) ? $result['error_code'] : '';

    if ($status === 'failed') {
        if ($error === 'permission' || $reason === 'permission') {
            return 'blocked';
        }
        if ($error === 'unsupported' || $reason === 'unsupported' || $error === 'webp_unsupported') {
            return 'unsupported';
        }

        return 'failed';
    }
    if ($status === 'retained') {
        return 'retained_smaller_source';
    }
    if ($reason === 'already_webp' || $reason === 'reuse_existing') {
        return 'current';
    }
    if ($status === 'webp') {
        return 'generated';
    }

    return 'skipped';
}

/**
 * Fingerprint of the current attached source, used to ignore stale failure state.
 */
function semigallia_image_source_fingerprint(int $attachment_id): string
{
    $file = get_attached_file($attachment_id);
    if (!is_string($file) || $file === '' || !is_file($file)) {
        return '';
    }

    return basename($file) . ':' . (string) filesize($file) . ':' . (string) filemtime($file);
}

/**
 * Remember the source that the last optimization or failure belonged to.
 */
function semigallia_store_image_source_fingerprint(int $attachment_id): void
{
    $fingerprint = semigallia_image_source_fingerprint($attachment_id);
    if ($fingerprint !== '') {
        update_post_meta($attachment_id, SEMIGALLIA_IMAGE_SOURCE_META, $fingerprint);
    }
}

/**
 * A replaced file must not inherit the previous failure cooldown.
 */
function semigallia_image_source_changed(int $attachment_id): bool
{
    $stored = (string) get_post_meta($attachment_id, SEMIGALLIA_IMAGE_SOURCE_META, true);
    $current = semigallia_image_source_fingerprint($attachment_id);

    return $current !== '' && $stored !== '' && $stored !== $current;
}

/**
 * Clear failure state after a new source or an explicit retry.
 */
function semigallia_clear_image_failure_state(int $attachment_id): void
{
    delete_transient('semigallia_hero_webp_failed_' . $attachment_id);
    delete_transient('semigallia_image_failed_' . $attachment_id);
    delete_post_meta($attachment_id, SEMIGALLIA_IMAGE_ERROR_META);
    if (function_exists('get_current_user_id')) {
        delete_user_meta(get_current_user_id(), 'semigallia_image_error_dismissed_' . $attachment_id);
    }
}

/**
 * Persist an actual optimization failure for admin feedback.
 *
 * @param array<string, mixed> $error
 */
function semigallia_store_image_error(int $attachment_id, array $error): void
{
    $existing = get_post_meta($attachment_id, SEMIGALLIA_IMAGE_ERROR_META, true);
    $existing = is_array($existing) ? $existing : array();
    if (function_exists('semigallia_merge_image_error')) {
        $error = semigallia_merge_image_error($existing, $error);
    }
    if (function_exists('semigallia_normalize_image_error')) {
        $error = semigallia_normalize_image_error($attachment_id, $error);
    }
    $error['attachment_id'] = $attachment_id;
    $error['source'] = semigallia_image_source_fingerprint($attachment_id);
    update_post_meta($attachment_id, SEMIGALLIA_IMAGE_ERROR_META, $error);
    semigallia_store_image_source_fingerprint($attachment_id);
    if (function_exists('semigallia_store_image_admin_notice') && function_exists('is_admin') && is_admin()) {
        semigallia_store_image_admin_notice($error);
    }
}

/**
 * @return array<string, mixed>
 */
function semigallia_image_error(int $attachment_id): array
{
    if (semigallia_image_source_changed($attachment_id)) {
        semigallia_clear_image_failure_state($attachment_id);

        return array();
    }

    $stored = get_post_meta($attachment_id, SEMIGALLIA_IMAGE_ERROR_META, true);

    return is_array($stored) ? $stored : array();
}

/**
 * Map a pipeline or WordPress error to an admin-safe reason.
 *
 * @param mixed $error
 * @return array{code: string, reason: string, next: string}
 */
function semigallia_image_admin_reason($error, string $fallback_code = 'unknown'): array
{
    $code = $fallback_code;
    $detail = '';

    if (is_wp_error($error)) {
        $code = (string) $error->get_error_code();
        $detail = (string) $error->get_error_message();
    } elseif (is_string($error) && $error !== '') {
        $detail = $error;
        if ($fallback_code === 'unknown' && function_exists('semigallia_image_error_code')) {
            $mapped_code = semigallia_image_error_code($error);
            if ($mapped_code !== 'unknown' || $error === 'unknown') {
                $code = $mapped_code;
            }
        }
    }

    $detail = semigallia_image_log_safe_text($detail);
    $haystack = strtolower($code . ' ' . $detail);

    if (str_contains($haystack, 'memory') || str_contains($haystack, 'allowed memory size')) {
        $code = 'memory';
    } elseif (str_contains($haystack, 'disk') || str_contains($haystack, 'no space') || str_contains($haystack, 'quota')) {
        $code = 'disk';
    } elseif (str_contains($haystack, 'permission') || str_contains($haystack, 'not writable') || $code === 'directory_not_writable') {
        $code = 'permission';
    } elseif (str_contains($haystack, 'upload_max') || str_contains($haystack, 'maximum upload') || $code === 'upload_size') {
        $code = 'upload_size';
    }

    $messages = array(
        'unsupported' => array(
            'lv' => 'Fails nav JPEG, PNG vai WebP attēls.',
            'en' => 'The file is not a JPEG, PNG, or WebP image.',
            'next_lv' => 'Izvēlieties JPEG, PNG vai WebP attēlu.',
            'next_en' => 'Choose a JPEG, PNG, or WebP image.',
        ),
        'corrupt' => array(
            'lv' => 'Attēla failu neizdevās nolasīt. Fails var būt bojāts.',
            'en' => 'The image file could not be read. The file may be corrupt.',
            'next_lv' => 'Augšupielādējiet attēlu vēlreiz no oriģinālā faila.',
            'next_en' => 'Upload the image again from the original file.',
        ),
        'upload_size' => array(
            'lv' => 'Fails pārsniedz atļauto augšupielādes izmēru.',
            'en' => 'The file exceeds the allowed upload size.',
            'next_lv' => 'Samaziniet faila izmēru un augšupielādējiet to vēlreiz.',
            'next_en' => 'Reduce the file size and upload it again.',
        ),
        'decode' => array(
            'lv' => 'Attēlu neizdevās atvērt apstrādei.',
            'en' => 'The image could not be opened for processing.',
            'next_lv' => 'Pārbaudiet failu un saglabājiet attēlu vēlreiz.',
            'next_en' => 'Check the file and save the image again.',
        ),
        'resize' => array(
            'lv' => 'Attēla izmērus neizdevās izveidot.',
            'en' => 'The image sizes could not be created.',
            'next_lv' => 'Saglabājiet attēlu vēlreiz. Ja kļūda atkārtojas, izvēlieties citu failu.',
            'next_en' => 'Save the image again. If the error repeats, choose another file.',
        ),
        'memory' => array(
            'lv' => 'Serverim nepietika atmiņas attēla apstrādei.',
            'en' => 'The server did not have enough memory to process the image.',
            'next_lv' => 'Mēģiniet mazāku attēlu vai saglabājiet vēlreiz vēlāk.',
            'next_en' => 'Try a smaller image, or save again later.',
        ),
        'disk' => array(
            'lv' => 'Serverī nepietika vietas attēla failiem.',
            'en' => 'The server did not have enough disk space for the image files.',
            'next_lv' => 'Atbrīvojiet vietu un saglabājiet attēlu vēlreiz.',
            'next_en' => 'Free some space and save the image again.',
        ),
        'permission' => array(
            'lv' => 'Serveris nevarēja ierakstīt attēla failus.',
            'en' => 'The server could not write the image files.',
            'next_lv' => 'Saglabājiet attēlu vēlreiz. Ja kļūda paliek, pārbaudiet mapes atļaujas.',
            'next_en' => 'Save the image again. If the error remains, check the folder permissions.',
        ),
        'webp_encode' => array(
            'lv' => 'WebP failu neizdevās izveidot.',
            'en' => 'The WebP file could not be created.',
            'next_lv' => '',
            'next_en' => '',
        ),
        'output_invalid' => array(
            'lv' => 'Izveidotais attēla fails nebija derīgs.',
            'en' => 'The generated image file was not valid.',
            'next_lv' => 'Saglabājiet attēlu vēlreiz.',
            'next_en' => 'Save the image again.',
        ),
        'missing_source' => array(
            'lv' => 'Attēla fails nav atrodams.',
            'en' => 'The image file could not be found.',
            'next_lv' => 'Izvēlieties attēlu vēlreiz.',
            'next_en' => 'Choose the image again.',
        ),
        'geometry' => array(
            'lv' => 'Attēla izmēri pēc optimizācijas nesakrita ar iepriekšējo versiju.',
            'en' => 'The optimized image sizes did not match the previous version.',
            'next_lv' => 'Saglabājiet attēlu vēlreiz.',
            'next_en' => 'Save the image again.',
        ),
        'restore_failed' => array(
            'lv' => 'Neizdevās pilnībā atjaunot attēla failus. Nepieciešama administratora pārbaude.',
            'en' => 'The image files could not be fully restored. An administrator needs to check them.',
            'next_lv' => '',
            'next_en' => '',
        ),
        'unknown' => array(
            'lv' => 'Attēla optimizācija neizdevās. Precīzu kļūdas iemeslu neizdevās noteikt.',
            'en' => 'Image optimization failed. The exact cause could not be determined.',
            'next_lv' => 'Atveriet diagnostiku un pārbaudiet tehnisko informāciju, ja tā ir pieejama.',
            'next_en' => 'Open diagnostics and check the technical information if it is available.',
        ),
    );

    if (function_exists('semigallia_image_error_catalog')) {
        $catalog = semigallia_image_error_catalog();
        $normalized = function_exists('semigallia_image_error_code') ? semigallia_image_error_code($code) : $code;
        if (isset($catalog[$normalized]) && !isset($messages[$code])) {
            $code = $normalized;
            $messages[$code] = array(
                'lv' => $catalog[$code]['reason'],
                'en' => $catalog[$code]['reason'],
                'next_lv' => $catalog[$code]['action'],
                'next_en' => $catalog[$code]['action'],
            );
        }
    }

    if (!isset($messages[$code])) {
        if ($detail !== '') {
            semigallia_image_log(
                'admin_reason.unmapped',
                array(
                    'error_code' => $code,
                    'error_message' => $detail,
                ),
                true
            );
        }
        $code = 'unknown';
    }

    $language = semigallia_image_admin_language();

    return array(
        'code' => $code,
        'reason' => $messages[$code][$language],
        'next' => $messages[$code]['next_' . $language],
    );
}

/**
 * Keep original_image when WordPress scaled the upload.
 *
 * @param array<string, mixed> $metadata
 * @param array<string, mixed> $stored
 * @return array<string, mixed>
 */
function semigallia_preserve_original_image_metadata(array $metadata, int $attachment_id, array $stored = array()): array
{
    if (!empty($metadata['original_image']) && is_string($metadata['original_image'])) {
        return $metadata;
    }

    if (!empty($stored['original_image']) && is_string($stored['original_image'])) {
        $metadata['original_image'] = $stored['original_image'];

        return $metadata;
    }

    $file = get_attached_file($attachment_id);
    if (!is_string($file) || $file === '') {
        return $metadata;
    }

    $basename = basename($file);
    if (!preg_match('/^(.+)-scaled\.(jpe?g|png|webp)$/i', $basename, $matches)) {
        return $metadata;
    }

    $original = dirname($file) . '/' . $matches[1] . '.' . $matches[2];
    if (is_file($original)) {
        $metadata['original_image'] = basename($original);
    }

    return $metadata;
}

/**
 * Layout-sized variants. Hero widths follow the full-bleed photograph.
 * Member sizes follow the 360px card at 1x and the existing 640px crop at 2x.
 * Sponsor sizes stay uncropped so logos keep their aspect ratio.
 */
function semigallia_register_image_sizes(): void
{
    add_image_size('semigallia-hero-480', 480, 0, false);
    add_image_size('semigallia-hero-640', 640, 0, false);
    add_image_size('semigallia-hero-768', 768, 0, false);
    add_image_size('semigallia-hero-1280', 1280, 0, false);
    add_image_size('semigallia-hero-1920', 1920, 0, false);
    add_image_size('semigallia-member-360', 360, 480, true);
    add_image_size('semigallia-sponsor-160', 160, 0, false);
    add_image_size('semigallia-sponsor-240', 240, 0, false);
    add_image_size('semigallia-sponsor-320', 320, 0, false);
    add_image_size('semigallia-sponsor-480', 480, 0, false);
    add_image_size('semigallia-gallery-cover-360', 360, 270, true);
    add_image_size('semigallia-gallery-cover-480', 480, 360, true);
    add_image_size('semigallia-gallery-cover-720', 720, 540, true);
    add_image_size('semigallia-gallery-cover-800', 800, 600, true);
    add_image_size('semigallia-gallery-preview-320', 320, 0, false);
    add_image_size('semigallia-gallery-preview-384', 384, 0, false);
    add_image_size('semigallia-gallery-preview-480', 480, 0, false);
    add_image_size('semigallia-gallery-preview-960', 960, 0, false);
    add_image_size('semigallia-gallery-lightbox', 1600, 0, false);
    add_image_size('semigallia-album-banner-480', 480, 0, false);
    add_image_size('semigallia-album-banner-768', 768, 0, false);
    add_image_size('semigallia-album-banner-1280', 1280, 0, false);
    add_image_size('semigallia-album-banner-1920', 1920, 0, false);
}
add_action('after_setup_theme', 'semigallia_register_image_sizes', 5);

/**
 * Width and height for one attachment size, from metadata or the source file.
 *
 * Missing sizes fall back to the full attachment. A shared ratio is not invented.
 *
 * @param string|int[] $size
 * @return array{width: int, height: int}|null
 */
function semigallia_attachment_size_dimensions(int $attachment_id, $size): ?array
{
    if ($attachment_id <= 0) {
        return null;
    }

    $metadata = wp_get_attachment_metadata($attachment_id);
    if (is_string($size) && is_array($metadata) && !empty($metadata['sizes'][$size]['width']) && !empty($metadata['sizes'][$size]['height'])) {
        return array(
            'width' => (int) $metadata['sizes'][$size]['width'],
            'height' => (int) $metadata['sizes'][$size]['height'],
        );
    }

    $src = wp_get_attachment_image_src($attachment_id, $size);
    if (is_array($src) && !empty($src[1]) && !empty($src[2])) {
        return array(
            'width' => (int) $src[1],
            'height' => (int) $src[2],
        );
    }

    if (is_array($metadata) && !empty($metadata['width']) && !empty($metadata['height'])) {
        return array(
            'width' => (int) $metadata['width'],
            'height' => (int) $metadata['height'],
        );
    }

    $file = get_attached_file($attachment_id);
    if (!is_string($file) || !is_file($file)) {
        return null;
    }

    $info = wp_getimagesize($file);
    if (!is_array($info) || empty($info[0]) || empty($info[1])) {
        return null;
    }

    return array(
        'width' => (int) $info[0],
        'height' => (int) $info[1],
    );
}

/**
 * Fill missing attachment image dimensions. Lazy sponsor logos also keep their
 * own aspect ratio, because that image uses height: auto.
 *
 * @param array<string, mixed> $attr
 * @param WP_Post $attachment
 * @param string|int[] $size
 * @return array<string, mixed>
 */
function semigallia_attachment_image_attributes(array $attr, $attachment, $size): array
{
    $attachment_id = $attachment instanceof WP_Post ? (int) $attachment->ID : 0;
    $width = isset($attr['width']) ? (int) $attr['width'] : 0;
    $height = isset($attr['height']) ? (int) $attr['height'] : 0;
    if ($width < 1 || $height < 1) {
        $dimensions = semigallia_attachment_size_dimensions($attachment_id, $size);
        if ($dimensions !== null) {
            $attr['width'] = $dimensions['width'];
            $attr['height'] = $dimensions['height'];
            $width = $dimensions['width'];
            $height = $dimensions['height'];
        }
    }

    $class = isset($attr['class']) ? (string) $attr['class'] : '';
    $loading = isset($attr['loading']) ? (string) $attr['loading'] : '';
    if ($loading === 'lazy' && $width > 0 && $height > 0 && str_contains($class, 'sponsors__logo')) {
        $ratio = 'aspect-ratio: ' . $width . ' / ' . $height;
        $style = isset($attr['style']) ? trim((string) $attr['style']) : '';
        if ($style === '') {
            $attr['style'] = $ratio;
        } elseif (!str_contains($style, 'aspect-ratio')) {
            $attr['style'] = rtrim($style, ';') . '; ' . $ratio;
        }
    }

    return $attr;
}
add_filter('wp_get_attachment_image_attributes', 'semigallia_attachment_image_attributes', 10, 3);

/**
 * Lossy WebP quality for generated variants. 1–100.
 */
function semigallia_webp_quality(): int
{
    $quality = (int) apply_filters('semigallia_webp_quality', 82);

    return max(1, min(100, $quality));
}

/**
 * Hero WebP quality for one registered width. Desktop 1920 stays at 82.
 *
 * @return array<int, int>
 */
function semigallia_hero_webp_quality_map(): array
{
    return array(
        480 => 75,
        640 => 75,
        768 => 75,
        1280 => 80,
        1920 => 82,
    );
}

/**
 * Lossy WebP quality for one Hero width. 1–100.
 */
function semigallia_hero_webp_quality_for_width(int $width): int
{
    $map = semigallia_hero_webp_quality_map();
    $quality = $map[$width] ?? semigallia_webp_quality();
    $quality = (int) apply_filters('semigallia_hero_webp_quality', $quality, $width);

    return max(1, min(100, $quality));
}

/**
 * Encoding fingerprint for Hero variants. A quality change invalidates Hero files only.
 */
function semigallia_hero_variant_version(): string
{
    $parts = array();
    foreach (semigallia_hero_variant_widths() as $width) {
        $parts[] = $width . 'q' . semigallia_hero_webp_quality_for_width($width);
    }

    return '1:' . implode(',', $parts);
}

/**
 * Whether the stored Hero encoding matches the current Hero quality settings.
 */
function semigallia_hero_encoding_is_current(int $attachment_id): bool
{
    if ($attachment_id <= 0) {
        return false;
    }

    return (string) get_post_meta($attachment_id, SEMIGALLIA_HERO_VARIANT_META, true) === semigallia_hero_variant_version();
}

/**
 * Remember that the current Hero photograph uses the current encoding settings.
 */
function semigallia_store_hero_variant_version(int $attachment_id): void
{
    if ($attachment_id > 0) {
        update_post_meta($attachment_id, SEMIGALLIA_HERO_VARIANT_META, semigallia_hero_variant_version());
    }
}

/**
 * Album-banner WebP quality. The 480 file can be shared with gallery previews
 * and lightbox candidates, so it stays at 82. Wider banner files reuse the
 * existing Hero quality profile.
 *
 * @return array<int, int>
 */
function semigallia_album_banner_webp_quality_map(): array
{
    return array(
        480 => 82,
        768 => semigallia_hero_webp_quality_for_width(768),
        1280 => semigallia_hero_webp_quality_for_width(1280),
        1920 => semigallia_hero_webp_quality_for_width(1920),
    );
}

/**
 * Lossy WebP quality for one album-banner width. 1–100.
 */
function semigallia_album_banner_webp_quality_for_width(int $width): int
{
    $map = semigallia_album_banner_webp_quality_map();
    $quality = $map[$width] ?? semigallia_webp_quality();
    $quality = (int) apply_filters('semigallia_album_banner_webp_quality', $quality, $width);

    return max(1, min(100, $quality));
}

/**
 * Encoding fingerprint for album-banner variants.
 */
function semigallia_album_banner_variant_version(): string
{
    $parts = array();
    foreach (semigallia_album_banner_variant_widths() as $width) {
        $parts[] = $width . 'q' . semigallia_album_banner_webp_quality_for_width($width);
    }

    return '2:' . implode(',', $parts);
}

/**
 * Widths the album banner actually uses.
 *
 * @return array<int, int>
 */
function semigallia_album_banner_variant_widths(): array
{
    return array(480, 768, 1280, 1920);
}

/**
 * Whether the stored album-banner encoding matches the current settings.
 */
function semigallia_album_banner_encoding_is_current(int $attachment_id): bool
{
    if ($attachment_id <= 0) {
        return false;
    }

    return (string) get_post_meta($attachment_id, SEMIGALLIA_ALBUM_BANNER_VARIANT_META, true) === semigallia_album_banner_variant_version();
}

/**
 * Remember that the current album cover uses the current banner encoding.
 */
function semigallia_store_album_banner_variant_version(int $attachment_id): void
{
    if ($attachment_id > 0) {
        update_post_meta($attachment_id, SEMIGALLIA_ALBUM_BANNER_VARIANT_META, semigallia_album_banner_variant_version());
    }
}

/**
 * Quality for one generated file. Hero and album-banner widths use their maps.
 * Other images stay at 82.
 */
function semigallia_variant_webp_quality(int $attachment_id, int $width): int
{
    $hero_width = in_array($width, semigallia_hero_variant_widths(), true);
    $current_hero = $attachment_id > 0
        && function_exists('semigallia_hero_image_id')
        && $attachment_id === semigallia_hero_image_id();

    if ($hero_width && ($current_hero || semigallia_hero_rebuild_flag())) {
        return semigallia_hero_webp_quality_for_width($width);
    }

    $banner_width = in_array($width, semigallia_album_banner_variant_widths(), true);
    $album_cover = $attachment_id > 0
        && function_exists('semigallia_is_album_cover_image')
        && semigallia_is_album_cover_image($attachment_id);

    if ($banner_width && ($album_cover || semigallia_album_banner_rebuild_flag())) {
        return semigallia_album_banner_webp_quality_for_width($width);
    }

    return semigallia_webp_quality();
}

/**
 * Hero rebuilds replace existing variants. Ordinary optimization reuses them.
 */
function semigallia_hero_rebuild_flag(?bool $set = null): bool
{
    static $flag = false;
    if ($set !== null) {
        $flag = $set;
    }

    return $flag;
}

/**
 * Album-banner rebuilds replace existing banner files. Ordinary optimization reuses them.
 */
function semigallia_album_banner_rebuild_flag(?bool $set = null): bool
{
    static $flag = false;
    if ($set !== null) {
        $flag = $set;
    }

    return $flag;
}

/**
 * Whether a Hero or album-banner rebuild is replacing existing variants.
 */
function semigallia_variant_rebuild_active(): bool
{
    return semigallia_hero_rebuild_flag() || semigallia_album_banner_rebuild_flag();
}

/**
 * During a Hero or album-banner rebuild, encode from the JPEG or PNG sibling instead of reusing an older WebP.
 */
function semigallia_hero_rebuild_raster_sibling(string $path): string
{
    if (!semigallia_variant_rebuild_active() || $path === '') {
        return '';
    }

    foreach (array('jpg', 'jpeg', 'png') as $extension) {
        $candidate = preg_replace('/\.webp$/i', '.' . $extension, $path);
        if (is_string($candidate) && $candidate !== $path && is_file($candidate) && !empty(semigallia_image_file_status($candidate)['valid'])) {
            return $candidate;
        }
    }

    return '';
}

/**
 * Whether a raster image contains transparent pixels.
 */
function semigallia_image_has_transparency(string $path): bool
{
    if (!is_file($path) || !function_exists('imagecreatefromstring')) {
        return false;
    }

    $bytes = file_get_contents($path);
    if (!is_string($bytes) || $bytes === '') {
        return false;
    }

    $image = @imagecreatefromstring($bytes);
    if ($image === false) {
        return false;
    }

    if (!imageistruecolor($image)) {
        imagepalettetotruecolor($image);
    }
    imagealphablending($image, false);
    imagesavealpha($image, true);

    $width = imagesx($image);
    $height = imagesy($image);
    $step_x = max(1, (int) floor($width / 24));
    $step_y = max(1, (int) floor($height / 24));
    $transparent = false;

    for ($y = 0; $y < $height && !$transparent; $y += $step_y) {
        for ($x = 0; $x < $width; $x += $step_x) {
            $alpha = (imagecolorat($image, $x, $y) & 0x7F000000) >> 24;
            if ($alpha > 0) {
                $transparent = true;
                break;
            }
        }
    }

    return $transparent;
}

/**
 * Result of optimizing one JPEG, PNG, or WebP file.
 *
 * @return array{status: string, file: string, mime: string, reason: string, error_code: string, error_message: string, filesize: int, width: int, height: int}
 */
function semigallia_image_optimization_result(string $status, string $path, string $reason = '', string $error_code = '', string $error_message = ''): array
{
    $file_status = semigallia_image_file_status($path);

    return array(
        'status' => $status,
        'file' => $path !== '' ? basename($path) : '',
        'mime' => (string) $file_status['mime'],
        'reason' => $reason,
        'error_code' => $error_code,
        'error_message' => semigallia_image_log_safe_text($error_message),
        'filesize' => (int) $file_status['filesize'],
        'width' => (int) $file_status['width'],
        'height' => (int) $file_status['height'],
    );
}

/**
 * Write a WebP beside a JPEG or PNG when it is at least 5% smaller.
 * A valid source file is kept when the WebP misses that threshold.
 * Transparent images keep a higher quality, and the original format stays when
 * the WebP loses the alpha channel.
 *
 * @return array{status: string, file: string, mime: string, reason: string, error_code: string, error_message: string, filesize: int, width: int, height: int}
 */
function semigallia_write_webp_variant(string $path, int $attachment_id = 0): array
{
    $base_context = array_merge(
        array('attachment_id' => $attachment_id),
        semigallia_image_file_context($path)
    );
    $source_status = semigallia_image_file_status($path);

    if (!$source_status['exists']) {
        semigallia_image_log('write_webp_variant.missing_source', $base_context, true);

        return semigallia_image_optimization_result('failed', $path, 'missing_source', 'missing_source', 'The source image file is missing.');
    }

    if (!$source_status['valid']) {
        semigallia_image_log('write_webp_variant.invalid_source', $base_context, true);

        return semigallia_image_optimization_result('failed', $path, 'corrupt', 'corrupt', 'The source image file is not a readable image.');
    }

    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if ($extension === 'webp' || $source_status['mime'] === 'image/webp') {
        $raster = semigallia_hero_rebuild_raster_sibling($path);
        if ($raster !== '') {
            return semigallia_write_webp_variant($raster, $attachment_id);
        }

        $quality = semigallia_variant_webp_quality($attachment_id, (int) $source_status['width']);
        $decision = semigallia_webp_decision_fields(
            $attachment_id,
            (int) $source_status['width'],
            $quality,
            'image/webp',
            (int) $source_status['filesize'],
            (int) $source_status['filesize'],
            true,
            'webp',
            ''
        );
        $decision['quality_recorded'] = false;
        $decision['configured_quality'] = $quality;
        $decision['state'] = 'current';
        semigallia_image_log('write_webp_variant.already_webp', array_merge($base_context, $decision));

        return array_merge(semigallia_image_optimization_result('webp', $path, 'already_webp'), $decision);
    }

    if (!in_array($extension, array('jpg', 'jpeg', 'png'), true)) {
        semigallia_image_log(
            'write_webp_variant.unsupported_source',
            array_merge(
                $base_context,
                array(
                    'webp_supported' => semigallia_can_make_webp(),
                    'extension' => $extension,
                )
            ),
            true
        );

        return semigallia_image_optimization_result('failed', $path, 'unsupported', 'unsupported', 'The source image format is not supported.');
    }

    if (!semigallia_can_make_webp()) {
        semigallia_image_log('write_webp_variant.webp_unsupported', $base_context, true);

        return semigallia_image_optimization_result('failed', $path, 'webp_encode', 'webp_unsupported', 'This PHP build cannot encode WebP.');
    }

    $directory = dirname($path);
    if (!is_dir($directory) || !is_writable($directory)) {
        semigallia_image_log('write_webp_variant.directory_not_writable', $base_context, true);

        return semigallia_image_optimization_result('failed', $path, 'permission', 'permission', 'The image directory is not writable.');
    }

    $free = @disk_free_space($directory);
    if (is_float($free) && $free < max(1048576, (int) $source_status['filesize'])) {
        semigallia_image_log(
            'write_webp_variant.disk_space',
            array_merge($base_context, array('disk_free_space' => $free)),
            true
        );

        return semigallia_image_optimization_result('failed', $path, 'disk', 'disk', 'The server does not have enough disk space.');
    }

    $editor = wp_get_image_editor($path);
    if (is_wp_error($editor)) {
        error_log('Semigallia WebP: ' . $editor->get_error_message() . ' (' . basename($path) . ')');
        semigallia_image_log(
            'write_webp_variant.editor',
            array_merge($base_context, semigallia_image_error_context($editor)),
            true
        );
        $mapped = semigallia_image_admin_reason($editor, 'decode');

        return semigallia_image_optimization_result('failed', $path, $mapped['code'], (string) $editor->get_error_code(), $editor->get_error_message());
    }

    $editor_size = $editor->get_size();
    $editor_context = array_merge(
        $base_context,
        array(
            'selected_editor' => $editor::class,
            'editor_width' => (int) ($editor_size['width'] ?? 0),
            'editor_height' => (int) ($editor_size['height'] ?? 0),
        )
    );
    semigallia_image_log('write_webp_variant.editor_ready', $editor_context);

    $transparent = semigallia_image_has_transparency($path);
    $base_quality = semigallia_variant_webp_quality($attachment_id, (int) $source_status['width']);
    $quality = $transparent ? max($base_quality, 90) : $base_quality;
    $editor->set_quality($quality);
    $replace_existing = semigallia_variant_rebuild_active();
    $final_target = substr($path, 0, -strlen($extension)) . 'webp';
    $target = $replace_existing ? $final_target . '.rebuild.webp' : $final_target;
    $target_context = array_merge(
        $editor_context,
        array(
            'quality' => $quality,
            'transparent' => $transparent,
            'replace_existing' => $replace_existing,
            'output_filename' => basename($final_target),
            'output_exists_before' => is_file($final_target),
            'output_size_before' => is_file($final_target) ? (int) filesize($final_target) : 0,
        )
    );
    if (is_file($target) && !semigallia_image_safe_unlink($target, $attachment_id, 'write_webp_variant.stale_temp')) {
        return semigallia_image_optimization_result('failed', $path, 'permission', 'permission', 'A temporary WebP file could not be replaced.');
    }
    if (!$replace_existing && is_file($final_target)) {
        $existing = semigallia_image_file_status($final_target);
        $source_size = (int) $source_status['filesize'];
        if ($existing['valid'] && $existing['mime'] === 'image/webp' && semigallia_webp_meets_size_threshold($source_size, (int) $existing['filesize'])) {
            $decision = semigallia_webp_decision_fields(
                $attachment_id,
                (int) $source_status['width'],
                $quality,
                (string) $source_status['mime'],
                $source_size,
                (int) $existing['filesize'],
                true,
                'webp',
                ''
            );
            semigallia_image_log(
                'write_webp_variant.reuse_existing',
                array_merge($target_context, semigallia_image_file_context($final_target), $decision)
            );

            return array_merge(semigallia_image_optimization_result('webp', $final_target, 'reuse_existing'), $decision);
        }
        if (!semigallia_image_safe_unlink($final_target, $attachment_id, 'write_webp_variant.removed_invalid_existing')) {
            return semigallia_image_optimization_result('failed', $path, 'permission', 'permission', 'The existing WebP file could not be replaced.');
        }
        semigallia_image_log('write_webp_variant.removed_invalid_existing', $target_context, true);
    }

    $saved = $editor->save($target, 'image/webp');
    if (is_wp_error($saved) || !is_file($target)) {
        if (is_wp_error($saved)) {
            error_log('Semigallia WebP: ' . $saved->get_error_message() . ' (' . basename($path) . ')');
        } else {
            error_log('Semigallia WebP: output file was not written (' . basename($path) . ').');
        }
        semigallia_image_log(
            'write_webp_variant.save',
            array_merge(
                $target_context,
                is_wp_error($saved) ? semigallia_image_error_context($saved) : array('save_result' => 'missing_output'),
                array(
                    'output_exists' => is_file($target),
                    'output_size' => is_file($target) ? (int) filesize($target) : 0,
                )
            ),
            true
        );
        if (is_file($target)) {
            semigallia_image_safe_unlink($target, $attachment_id, 'write_webp_variant.save_cleanup');
        }
        $message = is_wp_error($saved) ? $saved->get_error_message() : 'The WebP output file was not written.';
        $code = is_wp_error($saved) ? (string) $saved->get_error_code() : 'webp_encode';

        return semigallia_image_optimization_result('failed', $path, 'webp_encode', $code, $message);
    }

    $info = getimagesize($target);
    if (!is_array($info) || ($info['mime'] ?? '') !== 'image/webp' || (int) $info[0] < 1 || (int) $info[1] < 1) {
        semigallia_image_safe_unlink($target, $attachment_id, 'write_webp_variant.invalid_output');
        error_log('Semigallia WebP: ' . basename($target) . ' is not a usable image.');
        semigallia_image_log(
            'write_webp_variant.invalid_output',
            array_merge(
                $target_context,
                array(
                    'output_mime' => is_array($info) ? (string) ($info['mime'] ?? '') : '',
                    'output_width' => is_array($info) ? (int) ($info[0] ?? 0) : 0,
                    'output_height' => is_array($info) ? (int) ($info[1] ?? 0) : 0,
                )
            ),
            true
        );

        return semigallia_image_optimization_result('failed', $path, 'output_invalid', 'output_invalid', 'The generated WebP file was not valid.');
    }

    if ((int) $info[0] !== (int) $source_status['width'] || (int) $info[1] !== (int) $source_status['height']) {
        semigallia_image_safe_unlink($target, $attachment_id, 'write_webp_variant.dimension_mismatch');
        semigallia_image_log('write_webp_variant.dimension_mismatch', $target_context, true);

        return semigallia_image_optimization_result('failed', $path, 'output_invalid', 'output_invalid', 'The generated WebP file was not valid.');
    }

    if ($transparent && !semigallia_image_has_transparency($target)) {
        $lost_size = is_file($target) ? (int) filesize($target) : 0;
        semigallia_image_safe_unlink($target, $attachment_id, 'write_webp_variant.lost_transparency');
        error_log('Semigallia WebP: ' . basename($target) . ' lost transparency.');
        $decision = semigallia_webp_decision_fields(
            $attachment_id,
            (int) $source_status['width'],
            $quality,
            (string) $source_status['mime'],
            (int) $source_status['filesize'],
            $lost_size,
            false,
            $source_status['mime'] === 'image/png' ? 'png' : 'jpeg',
            'lost_transparency'
        );
        semigallia_image_log('write_webp_variant.lost_transparency', array_merge($target_context, $decision), true);

        return array_merge(semigallia_image_optimization_result('retained', $path, 'lost_transparency'), $decision);
    }

    $source_size = (int) $source_status['filesize'];
    $output_size = (int) filesize($target);
    $threshold_met = semigallia_webp_meets_size_threshold($source_size, $output_size);
    if (!$threshold_met) {
        semigallia_image_safe_unlink($target, $attachment_id, 'write_webp_variant.not_smaller');
        $decision = semigallia_webp_decision_fields(
            $attachment_id,
            (int) $source_status['width'],
            $quality,
            (string) $source_status['mime'],
            $source_size,
            $output_size,
            false,
            $source_status['mime'] === 'image/png' ? 'png' : 'jpeg',
            'not_smaller'
        );
        semigallia_image_log(
            'write_webp_variant.retained_source',
            array_merge(
                $target_context,
                $decision,
                array(
                    'source_size' => $source_size,
                    'output_size' => $output_size,
                    'size_limit' => (int) floor($source_size * 0.95),
                    'output_width' => (int) $info[0],
                    'output_height' => (int) $info[1],
                )
            )
        );

        return array_merge(semigallia_image_optimization_result('retained', $path, 'not_smaller'), $decision);
    }

    if ($replace_existing) {
        if (!semigallia_replace_image_file($target, $final_target, $attachment_id, 'write_webp_variant.replace')) {
            if (is_file($target)) {
                semigallia_image_safe_unlink($target, $attachment_id, 'write_webp_variant.replace_cleanup');
            }
            semigallia_image_log('write_webp_variant.replace_failed', $target_context, true);

            return semigallia_image_optimization_result('failed', $path, 'permission', 'permission', 'The generated WebP file could not be stored.');
        }
        $target = $final_target;
    }

    $decision = semigallia_webp_decision_fields(
        $attachment_id,
        (int) $source_status['width'],
        $quality,
        (string) $source_status['mime'],
        $source_size,
        $output_size,
        true,
        'webp',
        ''
    );
    semigallia_image_log(
        'write_webp_variant.saved',
        array_merge(
            $target_context,
            $decision,
            array(
                'source_size' => $source_size,
                'output_size' => $output_size,
                'output_width' => (int) $info[0],
                'output_height' => (int) $info[1],
            )
        )
    );

    return array_merge(semigallia_image_optimization_result('webp', $target, 'converted'), $decision);
}

/**
 * Apply one optimization result to a metadata size entry.
 *
 * @param array<string, mixed> $size
 * @param array<string, mixed> $result
 * @return array<string, mixed>
 */
function semigallia_apply_optimization_result_to_size(array $size, array $result): array
{
    $size['file'] = (string) ($result['file'] ?? ($size['file'] ?? ''));
    if (!empty($result['mime'])) {
        $size['mime-type'] = (string) $result['mime'];
    }
    if (!empty($result['filesize'])) {
        $size['filesize'] = (int) $result['filesize'];
    }
    if (!empty($result['width'])) {
        $size['width'] = (int) $result['width'];
    }
    if (!empty($result['height'])) {
        $size['height'] = (int) $result['height'];
    }

    return $size;
}

/**
 * Optimize each unique subsize file once. Shared size names reuse that result.
 * The uploaded original is not changed.
 *
 * @param array<string, mixed> $metadata
 * @return array<string, mixed>
 */
function semigallia_convert_subsizes_to_webp(array $metadata, int $attachment_id): array
{
    if ($attachment_id <= 0) {
        return $metadata;
    }

    $file = get_attached_file($attachment_id);
    if (!is_string($file)) {
        semigallia_image_log(
            'convert_subsizes.missing_attached_file',
            semigallia_image_attachment_context($attachment_id),
            true
        );

        return $metadata;
    }

    $directory = dirname($file);
    $outcomes = semigallia_image_outcomes($attachment_id);
    $results = array();
    $failed = false;

    semigallia_image_log(
        'convert_subsizes.start',
        array_merge(
            semigallia_image_attachment_context($attachment_id),
            array('directory_writable' => is_dir($directory) && is_writable($directory))
        )
    );

    if (!empty($metadata['sizes']) && is_array($metadata['sizes'])) {
        foreach ($metadata['sizes'] as $name => $size) {
            if (empty($size['file']) || !is_string($size['file'])) {
                semigallia_image_log(
                    'convert_subsizes.missing_size_file',
                    array(
                        'attachment_id' => $attachment_id,
                        'size_name' => is_string($name) ? $name : '',
                    ),
                    true
                );
                $failed = true;
                continue;
            }

            $path = $directory . '/' . $size['file'];
            $size_context = array(
                'attachment_id' => $attachment_id,
                'size_name' => is_string($name) ? $name : '',
                'requested_width' => isset($size['width']) ? (int) $size['width'] : 0,
                'requested_height' => isset($size['height']) ? (int) $size['height'] : 0,
                'size_mime_type' => isset($size['mime-type']) && is_string($size['mime-type']) ? $size['mime-type'] : '',
            );

            if (!is_file($path)) {
                $replacement = preg_replace('/\.(jpe?g|png)$/i', '.webp', $path);
                if (!semigallia_variant_rebuild_active() && is_string($replacement) && semigallia_image_file_status($replacement)['valid']) {
                    $result = semigallia_image_optimization_result('webp', $replacement, 'reuse_existing');
                    $results[$size['file']] = $result;
                    $metadata['sizes'][$name] = semigallia_apply_optimization_result_to_size($size, $result);
                    $outcomes[$result['file']] = $result;
                    semigallia_image_log(
                        'convert_subsizes.reuse_webp_file',
                        array_merge($size_context, semigallia_image_file_context($replacement))
                    );
                    continue;
                }

                semigallia_image_log(
                    'convert_subsizes.missing_subsize',
                    array_merge($size_context, semigallia_image_file_context($path)),
                    true
                );
                $failed = true;
                continue;
            }

            $cache_key = basename($path);
            if (!isset($results[$cache_key])) {
                $results[$cache_key] = semigallia_write_webp_variant($path, $attachment_id);
            }
            $result = $results[$cache_key];
            $outcomes[$cache_key] = $result;
            if (!empty($result['file'])) {
                $outcomes[(string) $result['file']] = $result;
            }

            if (($result['status'] ?? '') === 'failed') {
                $failed = true;
                semigallia_image_log(
                    'convert_subsizes.variant_failed',
                    array_merge($size_context, semigallia_image_file_context($path), $result)
                );
                continue;
            }

            $metadata['sizes'][$name] = semigallia_apply_optimization_result_to_size($size, $result);
            semigallia_image_log(
                ($result['status'] ?? '') === 'retained' ? 'convert_subsizes.variant_retained' : 'convert_subsizes.variant_ready',
                array_merge(
                    $size_context,
                    $result,
                    array(
                        'output_filename' => $result['file'],
                        'optimization_status' => $result['status'],
                        'optimization_reason' => $result['reason'],
                    )
                )
            );
        }
    } else {
        semigallia_image_log(
            'convert_subsizes.no_sizes',
            array(
                'attachment_id' => $attachment_id,
                'has_sizes' => false,
            )
        );
    }

    foreach ($results as $source_name => $result) {
        if (($result['status'] ?? '') !== 'webp' || ($result['file'] ?? '') === $source_name) {
            continue;
        }
        $source_path = $directory . '/' . $source_name;
        if (is_file($source_path) && realpath($source_path) !== realpath($file) && !semigallia_variant_rebuild_active()) {
            semigallia_image_safe_unlink($source_path, $attachment_id, 'convert_subsizes.remove_replaced_source');
        }
    }

    $metadata = semigallia_optimize_full_size_image($metadata, $attachment_id, $outcomes, $failed);
    $metadata = semigallia_ensure_hero_full_sizes($metadata, $attachment_id, $outcomes);
    $metadata = semigallia_preserve_original_image_metadata($metadata, $attachment_id);
    semigallia_save_image_outcomes($attachment_id, $outcomes);
    $metadata = semigallia_prefer_valid_hero_webp($metadata, $attachment_id);
    $metadata = semigallia_prefer_valid_gallery_webp($metadata, $attachment_id);
    if ($failed) {
        update_post_meta($attachment_id, '_semigallia_conversion_failed', '1');
    } else {
        delete_post_meta($attachment_id, '_semigallia_conversion_failed');
    }

    return $metadata;
}

/**
 * Optimize the attached full-size file with the same 5% rule.
 * The attached JPEG or PNG stays in place. A smaller WebP sibling may be added.
 *
 * @param array<string, mixed> $metadata
 * @param array<string, array<string, mixed>> $outcomes
 * @return array<string, mixed>
 */
function semigallia_optimize_full_size_image(array $metadata, int $attachment_id, array &$outcomes, bool &$failed): array
{
    $file = get_attached_file($attachment_id);
    if (!is_string($file) || !is_file($file)) {
        $failed = true;

        return $metadata;
    }

    $result = semigallia_write_webp_variant($file, $attachment_id);
    $outcomes[basename($file)] = $result;
    if (!empty($result['file'])) {
        $outcomes[(string) $result['file']] = $result;
    }
    if (($result['status'] ?? '') === 'failed') {
        $failed = true;
    }

    $metadata['filesize'] = is_file($file) ? (int) filesize($file) : (int) ($metadata['filesize'] ?? 0);

    return $metadata;
}

/**
 * Whether WordPress skips this Hero width because the source is already that size.
 *
 * @param array<string, mixed> $metadata
 */
function semigallia_hero_width_uses_full_size(array $metadata, int $target): bool
{
    $width = isset($metadata['width']) ? (int) $metadata['width'] : 0;
    $height = isset($metadata['height']) ? (int) $metadata['height'] : 0;

    return $width >= $target
        && $width > 0
        && $height > 0
        && image_resize_dimensions($width, $height, $target, 0, false) === false;
}

/**
 * Choose the optimized full-size file for a Hero size that reuses the attachment.
 *
 * @param array<string, array<string, mixed>> $outcomes
 * @return array{path: string, status: array<string, mixed>}|null
 */
function semigallia_optimized_full_size_choice(int $attachment_id, array $outcomes): ?array
{
    $file = get_attached_file($attachment_id);
    if (!is_string($file) || !is_file($file)) {
        return null;
    }

    $chosen = $file;
    $full_outcome = $outcomes[basename($file)] ?? array();
    if (($full_outcome['status'] ?? '') === 'webp' && !empty($full_outcome['file']) && is_string($full_outcome['file'])) {
        $candidate = dirname($file) . '/' . basename($full_outcome['file']);
        if (!empty(semigallia_image_file_status($candidate)['valid'])) {
            $chosen = $candidate;
        }
    }

    $status = semigallia_image_file_status($chosen);
    if (empty($status['valid'])) {
        return null;
    }

    return array(
        'path' => $chosen,
        'status' => $status,
    );
}

/**
 * Reuse the full-size attachment when WordPress skips a matching Hero width.
 * A converted WebP sibling is used when the 5% rule kept it. The upload stays.
 *
 * @param array<string, mixed> $metadata
 * @param array<string, array<string, mixed>> $outcomes
 * @return array<string, mixed>
 */
function semigallia_ensure_hero_full_sizes(array $metadata, int $attachment_id, array $outcomes = array()): array
{
    if ($attachment_id !== semigallia_hero_image_id() || $attachment_id <= 0) {
        return $metadata;
    }

    $width = isset($metadata['width']) ? (int) $metadata['width'] : 0;
    if (!isset($metadata['sizes']) || !is_array($metadata['sizes'])) {
        $metadata['sizes'] = array();
    }

    if ($outcomes === array()) {
        $outcomes = semigallia_image_outcomes($attachment_id);
    }

    $file = get_attached_file($attachment_id);
    $choice = semigallia_optimized_full_size_choice($attachment_id, $outcomes);

    foreach (semigallia_hero_variant_widths() as $target) {
        $size_name = 'semigallia-hero-' . $target;
        if ($width > 0 && $width < $target) {
            unset($metadata['sizes'][$size_name]);
            continue;
        }

        if (!semigallia_hero_width_uses_full_size($metadata, $target) || $choice === null) {
            continue;
        }

        $previous_file = isset($metadata['sizes'][$size_name]['file']) && is_string($metadata['sizes'][$size_name]['file'])
            ? $metadata['sizes'][$size_name]['file']
            : '';
        $status = $choice['status'];
        $metadata['sizes'][$size_name] = array(
            'file' => basename($choice['path']),
            'width' => (int) $status['width'],
            'height' => (int) $status['height'],
            'mime-type' => (string) $status['mime'],
            'filesize' => (int) $status['filesize'],
        );

        if ($previous_file === '' || !is_string($file) || $file === '') {
            continue;
        }

        $redundant = dirname($file) . '/' . $previous_file;
        if (
            is_file($redundant)
            && realpath($redundant) !== realpath($choice['path'])
            && realpath($redundant) !== realpath($file)
        ) {
            $still_used = false;
            foreach ($metadata['sizes'] as $name => $size) {
                if ($name !== $size_name && isset($size['file']) && (string) $size['file'] === $previous_file) {
                    $still_used = true;
                    break;
                }
            }
            if (!$still_used) {
                unlink($redundant);
            }
        }
    }

    return $metadata;
}

/**
 * Point named sizes at a valid WebP sibling when that file meets the 5% rule.
 *
 * @param array<string, mixed> $metadata
 * @param string[] $size_names
 * @return array<string, mixed>
 */
function semigallia_prefer_valid_optimized_webp(array $metadata, int $attachment_id, array $size_names, string $log_stage): array
{
    if ($attachment_id <= 0 || $size_names === array()) {
        return $metadata;
    }

    $file = get_attached_file($attachment_id);
    if (!is_string($file) || $file === '') {
        return $metadata;
    }

    $directory = dirname($file);
    if (!isset($metadata['sizes']) || !is_array($metadata['sizes'])) {
        return $metadata;
    }

    $outcomes = semigallia_image_outcomes($attachment_id);
    $changed = false;

    foreach ($size_names as $size_name) {
        if (!is_string($size_name) || $size_name === '') {
            continue;
        }
        $size = $metadata['sizes'][$size_name] ?? null;
        if (!is_array($size) || empty($size['file']) || !is_string($size['file'])) {
            continue;
        }

        $source_path = $directory . '/' . $size['file'];
        $source_status = semigallia_image_file_status($source_path);
        if (($source_status['mime'] ?? '') === 'image/webp') {
            continue;
        }
        if (!in_array($source_status['mime'] ?? '', array('image/jpeg', 'image/png'), true)) {
            continue;
        }

        $webp_path = preg_replace('/\.(jpe?g|png)$/i', '.webp', $source_path);
        if (!is_string($webp_path) || $webp_path === $source_path) {
            continue;
        }

        $webp_status = semigallia_image_file_status($webp_path);
        if (empty($webp_status['valid']) || ($webp_status['mime'] ?? '') !== 'image/webp') {
            continue;
        }
        if ((int) $webp_status['width'] !== (int) $source_status['width'] || (int) $webp_status['height'] !== (int) $source_status['height']) {
            continue;
        }
        if (!semigallia_webp_meets_size_threshold((int) $source_status['filesize'], (int) $webp_status['filesize'])) {
            continue;
        }

        $result = array_merge(
            semigallia_image_optimization_result('webp', $webp_path, 'reuse_existing'),
            semigallia_webp_decision_fields(
                $attachment_id,
                (int) $source_status['width'],
                semigallia_variant_webp_quality($attachment_id, (int) $source_status['width']),
                (string) $source_status['mime'],
                (int) $source_status['filesize'],
                (int) $webp_status['filesize'],
                true,
                'webp',
                ''
            )
        );
        $metadata['sizes'][$size_name] = semigallia_apply_optimization_result_to_size($size, $result);
        $outcomes[$size['file']] = $result;
        $outcomes[(string) $result['file']] = $result;
        $changed = true;
        semigallia_image_log(
            $log_stage,
            array_merge(
                array(
                    'attachment_id' => $attachment_id,
                    'size_name' => $size_name,
                ),
                $result
            )
        );
    }

    if ($changed) {
        semigallia_save_image_outcomes($attachment_id, $outcomes);
    }

    return $metadata;
}

/**
 * Point a Hero size at a valid WebP sibling when that file meets the 5% rule.
 *
 * @param array<string, mixed> $metadata
 * @return array<string, mixed>
 */
function semigallia_prefer_valid_hero_webp(array $metadata, int $attachment_id): array
{
    if ($attachment_id <= 0 || $attachment_id !== semigallia_hero_image_id()) {
        return $metadata;
    }

    $size_names = array();
    foreach (semigallia_hero_variant_widths() as $target) {
        $size_names[] = 'semigallia-hero-' . $target;
    }

    return semigallia_prefer_valid_optimized_webp($metadata, $attachment_id, $size_names, 'prefer_valid_hero_webp.selected');
}

/**
 * Gallery size names that public album pages may request.
 *
 * @return string[]
 */
function semigallia_gallery_optimized_size_names(): array
{
    $names = array(
        'semigallia-gallery-cover-360',
        'semigallia-gallery-cover-480',
        'semigallia-gallery-cover-720',
        'semigallia-gallery-cover-800',
        'semigallia-gallery-preview-320',
        'semigallia-gallery-preview-384',
        'semigallia-gallery-preview-480',
        'semigallia-gallery-preview-960',
        'semigallia-gallery-lightbox',
        'medium_large',
        'semigallia-album-banner-480',
        'semigallia-album-banner-768',
        'semigallia-album-banner-1280',
        'semigallia-album-banner-1920',
    );

    return $names;
}

/**
 * Point gallery and album-banner sizes at a valid WebP sibling when it meets the 5% rule.
 *
 * @param array<string, mixed> $metadata
 * @return array<string, mixed>
 */
function semigallia_prefer_valid_gallery_webp(array $metadata, int $attachment_id): array
{
    $gallery_image = function_exists('semigallia_is_gallery_image') && semigallia_is_gallery_image($attachment_id);
    $album_cover = function_exists('semigallia_is_album_cover_image') && semigallia_is_album_cover_image($attachment_id);
    if ($attachment_id <= 0 || (!$gallery_image && !$album_cover)) {
        return $metadata;
    }

    return semigallia_prefer_valid_optimized_webp(
        $metadata,
        $attachment_id,
        semigallia_gallery_optimized_size_names(),
        'prefer_valid_gallery_webp.selected'
    );
}

/**
 * Public URL and dimensions for one registered size.
 * A valid WebP sibling is used when it meets the 5% rule. Missing files are skipped.
 *
 * @return array{0: string, 1: int, 2: int}|false
 */
function semigallia_optimized_size_image_src(int $attachment_id, string $size_name)
{
    if ($attachment_id <= 0 || $size_name === '') {
        return false;
    }

    $metadata = wp_get_attachment_metadata($attachment_id);
    $size = is_array($metadata) && isset($metadata['sizes'][$size_name]) && is_array($metadata['sizes'][$size_name])
        ? $metadata['sizes'][$size_name]
        : null;
    if (!is_array($size) || empty($size['file']) || !is_string($size['file']) || empty($size['width'])) {
        return false;
    }

    $file = get_attached_file($attachment_id);
    $attached_url = wp_get_attachment_url($attachment_id);
    if (!is_string($file) || $file === '' || !is_string($attached_url) || $attached_url === '') {
        return false;
    }

    $directory = dirname($file);
    $chosen = $size['file'];
    $source_path = $directory . '/' . $chosen;
    $source_status = semigallia_image_file_status($source_path);
    if (in_array($source_status['mime'] ?? '', array('image/jpeg', 'image/png'), true)) {
        $webp_path = preg_replace('/\.(jpe?g|png)$/i', '.webp', $source_path);
        $webp_status = is_string($webp_path) ? semigallia_image_file_status($webp_path) : array('valid' => false);
        if (
            !empty($webp_status['valid'])
            && ($webp_status['mime'] ?? '') === 'image/webp'
            && (int) $webp_status['width'] === (int) $source_status['width']
            && (int) $webp_status['height'] === (int) $source_status['height']
            && semigallia_webp_meets_size_threshold((int) $source_status['filesize'], (int) $webp_status['filesize'])
        ) {
            $chosen = basename($webp_path);
        }
    }

    $chosen_path = $directory . '/' . $chosen;
    $chosen_status = semigallia_image_file_status($chosen_path);
    if (empty($chosen_status['valid'])) {
        return false;
    }

    $url = str_replace(wp_basename($attached_url), $chosen, $attached_url);
    if (!is_string($url) || $url === '') {
        return false;
    }

    $url = semigallia_versioned_image_url($url, $attachment_id, $chosen);

    return array($url, (int) $chosen_status['width'], (int) $chosen_status['height']);
}

/**
 * Append a stable delivery version from persisted metadata. Public requests do not hash files.
 */
function semigallia_versioned_image_url(string $url, int $attachment_id, string $filename): string
{
    if ($url === '' || $attachment_id <= 0 || $filename === '') {
        return $url;
    }

    $stored = get_post_meta($attachment_id, SEMIGALLIA_IMAGE_DELIVERY_META, true);
    if (!is_array($stored) || empty($stored[$filename]) || !is_string($stored[$filename])) {
        return $url;
    }

    $version = preg_replace('/[^a-f0-9]/', '', strtolower($stored[$filename]));
    if (!is_string($version) || $version === '') {
        return $url;
    }

    if (function_exists('add_query_arg')) {
        return (string) add_query_arg('ver', $version, $url);
    }

    $separator = str_contains($url, '?') ? '&' : '?';

    return $url . $separator . 'ver=' . rawurlencode($version);
}

/**
 * Remember content fingerprints for delivered files after a successful optimization.
 */
function semigallia_store_image_delivery_versions(int $attachment_id): void
{
    $file = get_attached_file($attachment_id);
    $metadata = wp_get_attachment_metadata($attachment_id);
    if (!is_string($file) || $file === '' || !is_array($metadata)) {
        return;
    }

    $directory = dirname($file);
    $versions = array();
    $candidates = array(basename($file));
    if (!empty($metadata['sizes']) && is_array($metadata['sizes'])) {
        foreach ($metadata['sizes'] as $size) {
            if (!empty($size['file']) && is_string($size['file'])) {
                $candidates[] = $size['file'];
                $webp = preg_replace('/\.(jpe?g|png)$/i', '.webp', $size['file']);
                if (is_string($webp) && $webp !== $size['file']) {
                    $candidates[] = $webp;
                }
            }
        }
    }

    foreach (array_unique($candidates) as $filename) {
        $path = $directory . '/' . $filename;
        if (!is_file($path) || !is_readable($path)) {
            continue;
        }
        $hash = hash_file('sha256', $path);
        if (is_string($hash) && $hash !== '') {
            $versions[$filename] = substr($hash, 0, 12);
        }
    }

    if ($versions !== array()) {
        update_post_meta($attachment_id, SEMIGALLIA_IMAGE_DELIVERY_META, $versions);
    }
}

/**
 * Public URL and dimensions for one registered Hero size.
 * A valid WebP sibling is used when it meets the 5% rule.
 *
 * @return array{0: string, 1: int, 2: int}|false
 */
function semigallia_hero_variant_image_src(int $attachment_id, string $size_name)
{
    return semigallia_optimized_size_image_src($attachment_id, $size_name);
}

/**
 * Debug summary of the current Hero size decisions.
 *
 * @return array<string, mixed>
 */
function semigallia_hero_variant_decision_summary(int $attachment_id): array
{
    $file = get_attached_file($attachment_id);
    $metadata = wp_get_attachment_metadata($attachment_id);
    $directory = is_string($file) && $file !== '' ? dirname($file) : '';
    $sizes = is_array($metadata) && isset($metadata['sizes']) && is_array($metadata['sizes']) ? $metadata['sizes'] : array();
    $outcomes = semigallia_image_outcomes($attachment_id);
    $variants = array();

    foreach (semigallia_hero_variant_widths() as $target) {
        $size_name = 'semigallia-hero-' . $target;
        $size = $sizes[$size_name] ?? null;
        $size_file = is_array($size) && isset($size['file']) && is_string($size['file']) ? $size['file'] : '';
        $outcome = $size_file !== '' ? ($outcomes[$size_file] ?? array()) : array();
        $path = $directory !== '' && $size_file !== '' ? $directory . '/' . $size_file : '';
        $status = $path !== '' ? semigallia_image_file_status($path) : array();
        $variants[$size_name] = array(
            'file' => $size_file,
            'mime' => (string) ($status['mime'] ?? ($size['mime-type'] ?? '')),
            'filesize' => (int) ($status['filesize'] ?? 0),
            'width' => (int) ($status['width'] ?? ($size['width'] ?? 0)),
            'quality' => isset($outcome['quality']) ? (int) $outcome['quality'] : semigallia_variant_webp_quality($attachment_id, $target),
            'source_format' => (string) ($outcome['source_format'] ?? ''),
            'source_size' => isset($outcome['source_size']) ? (int) $outcome['source_size'] : 0,
            'webp_size' => isset($outcome['webp_size']) ? (int) $outcome['webp_size'] : 0,
            'reduction_percent' => isset($outcome['reduction_percent']) ? (float) $outcome['reduction_percent'] : 0.0,
            'threshold_met' => isset($outcome['threshold_met']) ? (bool) $outcome['threshold_met'] : null,
            'selected_format' => (string) ($outcome['selected_format'] ?? ''),
            'retain_reason' => (string) ($outcome['retain_reason'] ?? ($outcome['reason'] ?? '')),
            'outcome_status' => (string) ($outcome['status'] ?? ''),
        );
    }

    return array(
        'attachment_id' => $attachment_id,
        'hero_encoding' => (string) get_post_meta($attachment_id, SEMIGALLIA_HERO_VARIANT_META, true),
        'hero_regeneration' => semigallia_hero_rebuild_flag(),
        'variants' => $variants,
    );
}

/**
 * Create missing registered subsizes without discarding existing files.
 *
 * @param array<string, mixed> $metadata
 * @return array<string, mixed>|false
 */
function semigallia_ensure_attachment_subsizes(int $attachment_id, array $metadata)
{
    $file = get_attached_file($attachment_id);
    if (!is_string($file) || !is_file($file)) {
        return false;
    }

    require_once ABSPATH . 'wp-admin/includes/image.php';
    $missing = function_exists('wp_get_missing_image_subsizes') ? wp_get_missing_image_subsizes($attachment_id) : array();
    if ($missing === array()) {
        return $metadata;
    }

    semigallia_image_log(
        'optimize_attachment.create_missing_subsizes',
        array_merge(
            semigallia_image_attachment_context($attachment_id),
            array('missing_sizes' => array_keys($missing))
        )
    );

    $updated = wp_update_image_subsizes($attachment_id);
    if (is_wp_error($updated) || !is_array($updated)) {
        return false;
    }

    return $updated;
}
add_filter('wp_generate_attachment_metadata', 'semigallia_convert_subsizes_to_webp', 10, 2);

/**
 * Skip the automatically generated 1536 and 2048 files. The hero sizes above
 * cover the rendered viewport, and smaller uploads never need those widths.
 *
 * @param array<string, array{width: int, height: int, crop: bool}> $sizes
 * @return array<string, array{width: int, height: int, crop: bool}>
 */
function semigallia_limit_image_sizes(array $sizes, array $image_meta, int $attachment_id): array
{
    unset($sizes['1536x1536'], $sizes['2048x2048']);

    $hero_id = semigallia_hero_image_id();
    $sponsor_logo = function_exists('semigallia_is_sponsor_logo') && semigallia_is_sponsor_logo($attachment_id);
    $gallery_image = function_exists('semigallia_is_gallery_image') && semigallia_is_gallery_image($attachment_id);
    $album_cover = function_exists('semigallia_is_album_cover_image') && semigallia_is_album_cover_image($attachment_id);
    if ($attachment_id === $hero_id && $hero_id > 0) {
        unset($sizes['semigallia-member'], $sizes['semigallia-member-360']);
    } else {
        unset(
            $sizes['semigallia-hero-480'],
            $sizes['semigallia-hero-640'],
            $sizes['semigallia-hero-768'],
            $sizes['semigallia-hero-1280'],
            $sizes['semigallia-hero-1920']
        );
    }

    if ($sponsor_logo) {
        unset($sizes['semigallia-member'], $sizes['semigallia-member-360']);
    } else {
        unset(
            $sizes['semigallia-sponsor-160'],
            $sizes['semigallia-sponsor-240'],
            $sizes['semigallia-sponsor-320'],
            $sizes['semigallia-sponsor-480']
        );
    }

    if (!$gallery_image) {
        unset(
            $sizes['semigallia-gallery-cover-360'],
            $sizes['semigallia-gallery-cover-480'],
            $sizes['semigallia-gallery-cover-720'],
            $sizes['semigallia-gallery-cover-800'],
            $sizes['semigallia-gallery-preview-320'],
            $sizes['semigallia-gallery-preview-384'],
            $sizes['semigallia-gallery-preview-480'],
            $sizes['semigallia-gallery-preview-960'],
            $sizes['semigallia-gallery-lightbox']
        );
    }

    if (!$album_cover) {
        unset(
            $sizes['semigallia-album-banner-480'],
            $sizes['semigallia-album-banner-768'],
            $sizes['semigallia-album-banner-1280'],
            $sizes['semigallia-album-banner-1920']
        );
    }

    return $sizes;
}
add_filter('intermediate_image_sizes_advanced', 'semigallia_limit_image_sizes', 10, 3);

/**
 * Whether an image source keeps the original aspect ratio.
 *
 * @param array{0?: string, 1?: int|float, 2?: int|float}|false $src Candidate source.
 * @param array{0?: string, 1?: int|float, 2?: int|float}|false $full Full-size source.
 */
function semigallia_image_src_is_uncropped($src, $full): bool
{
    if (!is_array($src) || empty($src[0]) || empty($src[1]) || empty($src[2])) {
        return false;
    }

    if (!is_array($full) || empty($full[1]) || empty($full[2])) {
        return true;
    }

    $full_ratio = (float) $full[1] / (float) $full[2];
    $src_ratio = (float) $src[1] / (float) $src[2];

    return abs($full_ratio - $src_ratio) <= 0.03;
}

/**
 * URL of an uncropped attachment preview.
 *
 * The preferred size is used when that file exists and is not cropped. Smaller
 * sponsor sizes, then medium and large, are fallbacks. Cropped thumbnails are
 * skipped. The original file is used only when no smaller uncropped size exists.
 */
function semigallia_uncropped_image_url(int $attachment_id, string $preferred_size = 'medium'): string
{
    if ($attachment_id <= 0) {
        return '';
    }

    $full = wp_get_attachment_image_src($attachment_id, 'full');
    $metadata = wp_get_attachment_metadata($attachment_id);
    $available = is_array($metadata) && isset($metadata['sizes']) && is_array($metadata['sizes']) ? $metadata['sizes'] : array();
    $candidates = array($preferred_size);
    if (str_starts_with($preferred_size, 'semigallia-sponsor-')) {
        $candidates[] = 'semigallia-sponsor-320';
        $candidates[] = 'semigallia-sponsor-240';
        $candidates[] = 'semigallia-sponsor-160';
    }
    $candidates[] = 'medium';
    $candidates[] = 'large';

    foreach (array_unique($candidates) as $size) {
        if (empty($available[$size]['file'])) {
            continue;
        }
        $src = wp_get_attachment_image_src($attachment_id, $size);
        if (semigallia_image_src_is_uncropped($src, $full) && is_array($src)) {
            return (string) $src[0];
        }
    }

    return is_array($full) && !empty($full[0]) ? (string) $full[0] : '';
}

/**
 * Keep srcset candidates within the widest size the layout uses.
 */
function semigallia_max_image_width(): int
{
    return 1920;
}
add_filter('max_srcset_image_width', 'semigallia_max_image_width');

/**
 * Whether automatic optimization must wait for the existing failure state.
 */
function semigallia_image_retry_blocked(int $attachment_id): bool
{
    if ($attachment_id <= 0 || semigallia_image_source_changed($attachment_id)) {
        return false;
    }

    $error = semigallia_image_error($attachment_id);
    $code = isset($error['code']) && is_string($error['code']) ? $error['code'] : '';
    if (
        !empty($error['restore_failed'])
        || in_array($code, array('permission', 'restore_failed', 'unwritable_directory', 'unwritable_destination', 'backup_failed'), true)
    ) {
        return true;
    }

    return (bool) get_transient('semigallia_image_failed_' . $attachment_id);
}

/**
 * Hold one attachment while it is being optimized.
 */
function semigallia_begin_image_optimization(int $attachment_id): bool
{
    if ($attachment_id <= 0) {
        return false;
    }

    $key = 'semigallia_image_lock_' . $attachment_id;
    $held = get_transient($key);
    if ($held) {
        $started = is_numeric($held) ? (int) $held : 0;
        if ($started > 0 && (time() - $started) < 5 * MINUTE_IN_SECONDS) {
            semigallia_image_log(
                'optimize.lock_held',
                array(
                    'attachment_id' => $attachment_id,
                    'retry_status' => 'concurrent',
                )
            );

            return false;
        }
        delete_transient($key);
    }

    set_transient($key, (string) time(), 5 * MINUTE_IN_SECONDS);

    return true;
}

/**
 * Release the optimization lock for one attachment.
 */
function semigallia_end_image_optimization(int $attachment_id): void
{
    if ($attachment_id > 0) {
        delete_transient('semigallia_image_lock_' . $attachment_id);
    }
}

/**
 * Optimize one saved photograph. A failed conversion does not block the save.
 */
function semigallia_optimize_saved_image(int $attachment_id, bool $explicit = false): bool
{
    if ($attachment_id <= 0) {
        return false;
    }

    if (!$explicit && semigallia_image_retry_blocked($attachment_id)) {
        semigallia_image_log(
            'optimize_saved_image.cooldown',
            array(
                'attachment_id' => $attachment_id,
                'retry_status' => 'blocked',
            )
        );

        return false;
    }

    if (!semigallia_begin_image_optimization($attachment_id)) {
        return false;
    }

    try {
        $optimized = semigallia_optimize_attachment($attachment_id);
        if (!$optimized && !get_transient('semigallia_image_failed_' . $attachment_id)) {
            set_transient('semigallia_image_failed_' . $attachment_id, 'failed', 12 * HOUR_IN_SECONDS);
        }

        return $optimized;
    } catch (Throwable $error) {
        semigallia_image_log_exception(
            'optimize_saved_image.exception',
            $error,
            semigallia_image_attachment_context($attachment_id)
        );
        semigallia_store_image_error(
            $attachment_id,
            array(
                'kind' => 'optimize',
                'code' => 'unexpected',
                'stage' => 'optimize_saved_image',
                'detail' => $error->getMessage(),
            )
        );
        set_transient('semigallia_image_failed_' . $attachment_id, 'failed', 12 * HOUR_IN_SECONDS);

        return false;
    } finally {
        semigallia_end_image_optimization($attachment_id);
    }
}

/**
 * Create missing variants for one attachment. Existing matching files are left alone.
 */
function semigallia_optimize_attachment(int $attachment_id): bool
{
    $context = semigallia_image_attachment_context($attachment_id);
    semigallia_image_log('optimize_attachment.start', $context);

    if ($attachment_id <= 0 || !wp_attachment_is_image($attachment_id)) {
        semigallia_image_log('optimize_attachment.not_image', $context, true);

        return false;
    }

    $mime = (string) get_post_mime_type($attachment_id);
    if (!in_array($mime, array('image/jpeg', 'image/png', 'image/webp'), true)) {
        semigallia_image_log(
            'optimize_attachment.unsupported_mime',
            array_merge($context, array('post_mime_type' => $mime)),
            true
        );

        return false;
    }

    $file = get_attached_file($attachment_id);
    $metadata = wp_get_attachment_metadata($attachment_id);
    if (!is_string($file) || !is_file($file) || !is_array($metadata)) {
        semigallia_image_log(
            'optimize_attachment.missing_source',
            array_merge(
                $context,
                array(
                    'attached_file_is_string' => is_string($file),
                    'attached_file_exists' => is_string($file) && is_file($file),
                    'metadata_is_array' => is_array($metadata),
                )
            ),
            true
        );
        semigallia_store_image_error(
            $attachment_id,
            array(
                'kind' => 'optimize',
                'code' => 'missing_source',
                'stage' => 'optimize_attachment',
                'detail' => 'The attached image file or metadata is missing.',
            )
        );

        return false;
    }

    if (semigallia_image_source_changed($attachment_id)) {
        semigallia_clear_image_failure_state($attachment_id);
        delete_post_meta($attachment_id, SEMIGALLIA_IMAGE_OUTCOME_META);
        delete_post_meta($attachment_id, '_semigallia_variants');
        delete_post_meta($attachment_id, SEMIGALLIA_HERO_VARIANT_META);
        delete_post_meta($attachment_id, SEMIGALLIA_ALBUM_BANNER_VARIANT_META);
        delete_post_meta($attachment_id, '_semigallia_preview_384');
    }

    $source_status = semigallia_image_file_status($file);
    if (!$source_status['valid']) {
        semigallia_store_image_error(
            $attachment_id,
            array(
                'kind' => 'optimize',
                'code' => 'unreadable_source',
                'stage' => 'optimize_attachment',
                'detail' => 'The attached image file is not a readable image.',
            )
        );

        return false;
    }

    $directory = dirname($file);
    if (!is_dir($directory) || !is_writable($directory)) {
        semigallia_store_image_error(
            $attachment_id,
            array(
                'kind' => 'optimize',
                'code' => 'unwritable_directory',
                'stage' => 'optimize_attachment',
                'directory_writable' => false,
                'detail' => 'The image directory is not writable.',
            )
        );

        return false;
    }

    if (
        function_exists('semigallia_hero_image_id')
        && $attachment_id === semigallia_hero_image_id()
        && !semigallia_hero_encoding_is_current($attachment_id)
    ) {
        return semigallia_rebuild_hero_variants($attachment_id);
    }

    if (
        function_exists('semigallia_is_album_cover_image')
        && semigallia_is_album_cover_image($attachment_id)
        && !semigallia_album_banner_encoding_is_current($attachment_id)
        && !semigallia_rebuild_album_banner_variants($attachment_id)
    ) {
        return false;
    }

    $metadata = wp_get_attachment_metadata($attachment_id);
    if (!is_array($metadata)) {
        return false;
    }

    $stored = $metadata;
    $metadata = semigallia_preserve_original_image_metadata($metadata, $attachment_id, $stored);
    $ensured = semigallia_ensure_attachment_subsizes($attachment_id, $metadata);
    if ($ensured === false) {
        semigallia_image_log(
            'optimize_attachment.subsizes_failed',
            semigallia_image_attachment_context($attachment_id),
            true
        );
        semigallia_store_image_error(
            $attachment_id,
            array(
                'kind' => 'optimize',
                'code' => 'resize',
                'detail' => 'WordPress could not create the missing image sizes.',
            )
        );

        return false;
    }

    $created = semigallia_convert_subsizes_to_webp($ensured, $attachment_id);
    $created = semigallia_preserve_original_image_metadata($created, $attachment_id, $stored);
    wp_update_attachment_metadata($attachment_id, $created);

    $failed = (string) get_post_meta($attachment_id, '_semigallia_conversion_failed', true) === '1';
    if ($failed) {
        $derivative_failure = function_exists('semigallia_image_first_derivative_failure')
            ? semigallia_image_first_derivative_failure($attachment_id)
            : array();
        semigallia_store_image_error(
            $attachment_id,
            array_merge(
                array(
                    'kind' => 'optimize',
                    'code' => 'webp_encode',
                    'stage' => 'convert_subsizes',
                    'detail' => 'One or more image variants could not be optimized.',
                ),
                $derivative_failure
            )
        );
        semigallia_image_log(
            'optimize_attachment.failed',
            semigallia_image_attachment_context($attachment_id),
            true
        );

        return false;
    }

    update_post_meta($attachment_id, '_semigallia_variants', SEMIGALLIA_IMAGE_VARIANT_VERSION);
    if (function_exists('semigallia_hero_image_id') && $attachment_id === semigallia_hero_image_id()) {
        semigallia_store_hero_variant_version($attachment_id);
    }
    if (function_exists('semigallia_is_album_cover_image') && semigallia_is_album_cover_image($attachment_id)) {
        if (!semigallia_album_banner_required_derivatives_ready($attachment_id)) {
            semigallia_store_image_error(
                $attachment_id,
                semigallia_album_banner_profile_failure_error($attachment_id)
            );

            return false;
        }
        semigallia_store_album_banner_variant_version($attachment_id);
    }
    if (function_exists('semigallia_is_gallery_image') && semigallia_is_gallery_image($attachment_id)) {
        update_post_meta($attachment_id, '_semigallia_preview_384', semigallia_image_source_fingerprint($attachment_id));
    }
    semigallia_store_image_source_fingerprint($attachment_id);
    semigallia_store_image_delivery_versions($attachment_id);
    update_post_meta($attachment_id, SEMIGALLIA_IMAGE_OPTIMIZED_AT_META, gmdate('c'));
    delete_post_meta($attachment_id, SEMIGALLIA_IMAGE_ERROR_META);
    delete_transient('semigallia_image_failed_' . $attachment_id);
    if (function_exists('clean_attachment_cache')) {
        clean_attachment_cache($attachment_id);
    }
    semigallia_image_log(
        'optimize_attachment.done',
        semigallia_image_attachment_context($attachment_id)
    );

    return true;
}

/**
 * Widths the hero photograph actually uses. Smaller sources skip the wider ones.
 *
 * @return array<int, int>
 */
function semigallia_hero_variant_widths(): array
{
    return array(480, 640, 768, 1280, 1920);
}

/**
 * Whether one optimized file is valid and matches its recorded outcome.
 *
 * @param array<string, mixed> $size
 * @param array<string, array<string, mixed>> $outcomes
 */
function semigallia_optimized_size_ready(array $size, string $directory, array $outcomes, int $attachment_id, string $size_name): bool
{
    $size_file = isset($size['file']) && is_string($size['file']) ? $size['file'] : '';
    $size_path = $size_file !== '' ? $directory . '/' . $size_file : '';
    $status = $size_path !== '' ? semigallia_image_file_status($size_path) : array('valid' => false);
    $outcome = $outcomes[$size_file] ?? array();
    $outcome_status = isset($outcome['status']) && is_string($outcome['status']) ? $outcome['status'] : '';
    $meta_mime = isset($size['mime-type']) && is_string($size['mime-type']) ? $size['mime-type'] : '';
    $meta_width = isset($size['width']) ? (int) $size['width'] : 0;
    $meta_height = isset($size['height']) ? (int) $size['height'] : 0;

    $consistent = $status['valid']
        && ($meta_mime === '' || $meta_mime === $status['mime'])
        && ($meta_width === 0 || $meta_width === (int) $status['width'])
        && ($meta_height === 0 || $meta_height === (int) $status['height']);

    if ($consistent && $status['mime'] === 'image/webp' && ($outcome_status === '' || $outcome_status === 'webp')) {
        return true;
    }

    if ($consistent && in_array($status['mime'], array('image/jpeg', 'image/png'), true) && $outcome_status === 'retained') {
        return true;
    }

    $stage = 'hero_variants_ready.unprocessed';
    if ($outcome_status === 'failed' || !$status['valid']) {
        $stage = 'hero_variants_ready.failed';
    } elseif ($status['valid'] && in_array($status['mime'], array('image/jpeg', 'image/png'), true) && $outcome_status !== 'retained') {
        $stage = 'hero_variants_ready.unprocessed';
    }

    semigallia_image_log(
        $stage,
        array_merge(
            semigallia_image_attachment_context($attachment_id),
            array(
                'size_name' => $size_name,
                'size_file' => $size_file,
                'size_mime_type' => $meta_mime,
                'outcome_status' => $outcome_status,
                'file_valid' => !empty($status['valid']),
            ),
            $size_path !== '' ? semigallia_image_file_context($size_path) : array()
        )
    );

    return false;
}

/**
 * Raster source used to rebuild Hero variants. Generated WebP files are never the source.
 */
function semigallia_hero_raster_source_path(int $attachment_id): string
{
    $candidates = array();
    if (function_exists('wp_get_original_image_path')) {
        $original = wp_get_original_image_path($attachment_id);
        if (is_string($original) && $original !== '') {
            $candidates[] = $original;
        }
    }

    $attached = get_attached_file($attachment_id);
    if (is_string($attached) && $attached !== '') {
        $candidates[] = $attached;
        $directory = dirname($attached);
        $stem = preg_replace('/\.webp$/i', '', $attached);
        if (is_string($stem) && $stem !== $attached) {
            $candidates[] = $stem . '.jpg';
            $candidates[] = $stem . '.jpeg';
            $candidates[] = $stem . '.png';
        }
        $metadata = wp_get_attachment_metadata($attachment_id);
        if (is_array($metadata) && !empty($metadata['original_image']) && is_string($metadata['original_image'])) {
            $candidates[] = $directory . '/' . wp_basename($metadata['original_image']);
        }
    }

    $webp_fallback = '';
    foreach (array_unique($candidates) as $candidate) {
        if (!is_string($candidate) || $candidate === '' || preg_match('/-\d+x\d+\.(jpe?g|png|webp)$/i', $candidate)) {
            continue;
        }
        $status = semigallia_image_file_status($candidate);
        if (!$status['valid']) {
            continue;
        }
        if (in_array($status['mime'], array('image/jpeg', 'image/png'), true)) {
            return $candidate;
        }
        if ($status['mime'] === 'image/webp' && $webp_fallback === '') {
            $webp_fallback = $candidate;
        }
    }

    return $webp_fallback;
}

/**
 * Collect generated attachment files that a rebuild may replace.
 *
 * @return array<int, string>
 */
function semigallia_attachment_generated_files(int $attachment_id): array
{
    $files = array();
    $attached = get_attached_file($attachment_id);
    $metadata = wp_get_attachment_metadata($attachment_id);
    if (!is_string($attached) || $attached === '') {
        return $files;
    }

    $directory = dirname($attached);
    $files[] = $attached;
    $webp_sibling = preg_replace('/\.(jpe?g|png)$/i', '.webp', $attached);
    if (is_string($webp_sibling)) {
        $files[] = $webp_sibling;
    }

    if (is_array($metadata) && !empty($metadata['sizes']) && is_array($metadata['sizes'])) {
        foreach ($metadata['sizes'] as $size) {
            if (empty($size['file']) || !is_string($size['file'])) {
                continue;
            }
            $path = $directory . '/' . $size['file'];
            $files[] = $path;
            $jpeg = preg_replace('/\.webp$/i', '.jpg', $path);
            $png = preg_replace('/\.webp$/i', '.png', $path);
            $webp = preg_replace('/\.(jpe?g|png)$/i', '.webp', $path);
            if (is_string($jpeg)) {
                $files[] = $jpeg;
            }
            if (is_string($png)) {
                $files[] = $png;
            }
            if (is_string($webp)) {
                $files[] = $webp;
            }
        }
    }

    $unique = array();
    foreach ($files as $file) {
        if (is_string($file) && $file !== '' && is_file($file)) {
            $unique[$file] = $file;
        }
    }

    return array_values($unique);
}

/**
 * Backup directory for one attachment rebuild.
 */
function semigallia_attachment_image_backup_directory(int $attachment_id): string
{
    $attached = get_attached_file($attachment_id);
    if (!is_string($attached) || $attached === '') {
        return '';
    }

    return dirname($attached) . '/.semigallia-hero-backup-' . $attachment_id;
}

/**
 * Whether every required backup copy exists, is readable, and is a valid image.
 *
 * @param array<string, string> $backup
 */
function semigallia_attachment_image_backup_is_complete(array $backup, int $attachment_id): bool
{
    $directory = isset($backup['__dir']) ? (string) $backup['__dir'] : '';
    unset($backup['__dir']);
    if ($directory === '' || !is_dir($directory) || !is_readable($directory) || $backup === array()) {
        return false;
    }

    foreach ($backup as $original => $copy) {
        if (!is_string($original) || !is_string($copy) || $copy === '') {
            return false;
        }
        $status = semigallia_image_file_status($copy);
        if (empty($status['valid'])) {
            semigallia_image_log(
                'backup.incomplete',
                array(
                    'attachment_id' => $attachment_id,
                    'original' => basename($original),
                    'backup' => semigallia_image_file_context($copy),
                ),
                true
            );

            return false;
        }
    }

    return true;
}

/**
 * Temporary rebuild files that belong to one attachment.
 *
 * @return array<int, string>
 */
function semigallia_attachment_rebuild_temp_files(int $attachment_id): array
{
    $files = array();
    foreach (semigallia_attachment_generated_files($attachment_id) as $file) {
        foreach (array($file . '.rebuild.webp', $file . '.previous.webp') as $temp) {
            if (is_file($temp)) {
                $files[] = $temp;
            }
        }
        $webp = preg_replace('/\.(jpe?g|png)$/i', '.webp', $file);
        if (is_string($webp) && $webp !== $file) {
            foreach (array($webp . '.rebuild.webp', $webp . '.previous.webp') as $temp) {
                if (is_file($temp)) {
                    $files[] = $temp;
                }
            }
        }
    }

    return array_values(array_unique($files));
}

/**
 * Remove this attachment's rebuild temps after a successful rebuild or restore.
 */
function semigallia_cleanup_attachment_rebuild_temps(int $attachment_id): bool
{
    $cleaned = true;
    foreach (semigallia_attachment_rebuild_temp_files($attachment_id) as $temp) {
        if (!semigallia_image_safe_unlink($temp, $attachment_id, 'rebuild.cleanup_temp')) {
            $cleaned = false;
        }
    }

    return $cleaned;
}

/**
 * Whether the previous generated files are still present and readable.
 *
 * @param array<string, mixed>|false $metadata
 */
function semigallia_previous_attachment_files_available(int $attachment_id, $metadata): bool
{
    $attached = get_attached_file($attachment_id);
    if (!is_string($attached) || empty(semigallia_image_file_status($attached)['valid'])) {
        return false;
    }
    if (!is_array($metadata) || empty($metadata['sizes']) || !is_array($metadata['sizes'])) {
        return true;
    }

    $directory = dirname($attached);
    foreach ($metadata['sizes'] as $size) {
        if (empty($size['file']) || !is_string($size['file'])) {
            continue;
        }
        $path = $directory . '/' . $size['file'];
        if (empty(semigallia_image_file_status($path)['valid'])) {
            $webp = preg_replace('/\.(jpe?g|png)$/i', '.webp', $path);
            if (!is_string($webp) || empty(semigallia_image_file_status($webp)['valid'])) {
                return false;
            }
        }
    }

    return true;
}

/**
 * Copy current generated files so a failed rebuild can restore them.
 *
 * @return array<string, string>|false
 */
function semigallia_backup_attachment_image_files(int $attachment_id)
{
    $attached = get_attached_file($attachment_id);
    if (!is_string($attached) || $attached === '' || empty(semigallia_image_file_status($attached)['valid'])) {
        semigallia_image_log(
            'backup.missing_original',
            array(
                'attachment_id' => $attachment_id,
                'attached' => is_string($attached) ? semigallia_image_file_context($attached) : array(),
            ),
            true
        );

        return false;
    }

    $directory = dirname($attached);
    if (!is_dir($directory) || !is_writable($directory)) {
        semigallia_image_log(
            'backup.directory_unwritable',
            array(
                'attachment_id' => $attachment_id,
                'directory' => semigallia_image_file_context($attached),
            ),
            true
        );

        return false;
    }

    $backup_dir = semigallia_attachment_image_backup_directory($attachment_id);
    if ($backup_dir !== '' && is_dir($backup_dir)) {
        $leftovers = glob($backup_dir . '/*');
        if (is_array($leftovers) && $leftovers !== array()) {
            semigallia_image_log(
                'backup.previous_backup_preserved',
                array(
                    'attachment_id' => $attachment_id,
                    'backup_preserved' => true,
                ),
                true
            );

            return false;
        }
    }

    if ($backup_dir === '' || (!is_dir($backup_dir) && !wp_mkdir_p($backup_dir)) || !is_dir($backup_dir) || !is_writable($backup_dir)) {
        semigallia_image_log(
            'backup.directory_failed',
            array(
                'attachment_id' => $attachment_id,
                'backup_result' => false,
            ),
            true
        );

        return false;
    }

    $backup = array();
    foreach (semigallia_attachment_generated_files($attachment_id) as $file) {
        $source_status = semigallia_image_file_status($file);
        if (empty($source_status['valid'])) {
            semigallia_image_log(
                'backup.invalid_source',
                array(
                    'attachment_id' => $attachment_id,
                    'source' => semigallia_image_file_context($file),
                ),
                true
            );
            semigallia_discard_attachment_image_backup($backup, $backup_dir);

            return false;
        }

        $copy = $backup_dir . '/' . basename($file);
        if (!semigallia_image_safe_copy($file, $copy, $attachment_id, 'backup.copy')) {
            semigallia_discard_attachment_image_backup($backup, $backup_dir);

            return false;
        }
        $copied = semigallia_image_file_status($copy);
        if (empty($copied['valid']) || (int) $copied['filesize'] !== (int) $source_status['filesize']) {
            semigallia_discard_attachment_image_backup($backup, $backup_dir);

            return false;
        }
        $backup[$file] = $copy;
    }

    $backup['__dir'] = $backup_dir;
    if (!semigallia_attachment_image_backup_is_complete($backup, $attachment_id)) {
        semigallia_discard_attachment_image_backup($backup, $backup_dir);

        return false;
    }

    semigallia_image_log(
        'backup.ready',
        array(
            'attachment_id' => $attachment_id,
            'backup_result' => true,
            'backup_files' => count($backup) - 1,
        )
    );

    return $backup;
}

/**
 * Restore generated files and metadata after a failed rebuild.
 *
 * @param array<string, string> $backup
 * @param array<string, mixed>|false $metadata
 */
function semigallia_restore_attachment_image_backup(array $backup, int $attachment_id, $metadata): bool
{
    $directory = isset($backup['__dir']) ? (string) $backup['__dir'] : '';
    $files = $backup;
    unset($files['__dir']);

    if (!semigallia_attachment_image_backup_is_complete($backup, $attachment_id)) {
        semigallia_image_log(
            'restore.incomplete_backup',
            array(
                'attachment_id' => $attachment_id,
                'restoration_result' => false,
                'backup_preserved' => $directory !== '' && is_dir($directory),
            ),
            true
        );

        return false;
    }

    $unrestored = array();
    foreach ($files as $original => $copy) {
        if (!is_string($original) || !is_string($copy)) {
            $unrestored[] = is_string($original) ? basename($original) : '';
            continue;
        }
        if (is_file($original) && semigallia_image_files_match($copy, $original) && !empty(semigallia_image_file_status($original)['valid'])) {
            continue;
        }
        if (!semigallia_image_safe_copy($copy, $original, $attachment_id, 'restore.copy')) {
            $unrestored[] = basename($original);
            continue;
        }
        $restored = semigallia_image_file_status($original);
        if (empty($restored['valid']) || !semigallia_image_files_match($copy, $original)) {
            $unrestored[] = basename($original);
        }
    }

    if ($unrestored !== array()) {
        semigallia_image_log(
            'restore.failed',
            array(
                'attachment_id' => $attachment_id,
                'restoration_result' => false,
                'backup_preserved' => true,
                'unrestored_files' => $unrestored,
            ),
            true
        );

        return false;
    }

    foreach (semigallia_attachment_generated_files($attachment_id) as $current) {
        if (isset($files[$current]) || !is_file($current)) {
            continue;
        }
        $source = semigallia_hero_raster_source_path($attachment_id);
        if ($source !== '' && realpath($current) === realpath($source)) {
            continue;
        }
        $attached = get_attached_file($attachment_id);
        if (is_string($attached) && realpath($current) === realpath($attached)) {
            continue;
        }
        if (function_exists('wp_get_original_image_path')) {
            $original_path = wp_get_original_image_path($attachment_id);
            if (is_string($original_path) && is_file($original_path) && realpath($current) === realpath($original_path)) {
                continue;
            }
        }
        if (!semigallia_image_safe_unlink($current, $attachment_id, 'restore.remove_extra')) {
            semigallia_image_log(
                'restore.extra_file_kept',
                array(
                    'attachment_id' => $attachment_id,
                    'file' => semigallia_image_file_context($current),
                    'backup_preserved' => true,
                ),
                true
            );

            return false;
        }
    }

    if (is_array($metadata) && semigallia_previous_attachment_files_available($attachment_id, $metadata)) {
        wp_update_attachment_metadata($attachment_id, $metadata);
    } elseif (is_array($metadata)) {
        semigallia_image_log(
            'restore.metadata_skipped',
            array(
                'attachment_id' => $attachment_id,
                'restoration_result' => false,
                'backup_preserved' => true,
            ),
            true
        );

        return false;
    }

    if (!semigallia_cleanup_attachment_rebuild_temps($attachment_id)) {
        semigallia_image_log(
            'restore.temp_cleanup_failed',
            array(
                'attachment_id' => $attachment_id,
                'backup_preserved' => true,
            ),
            true
        );

        return false;
    }

    if (!semigallia_discard_attachment_image_backup($backup, $directory)) {
        semigallia_image_log(
            'restore.backup_cleanup_failed',
            array(
                'attachment_id' => $attachment_id,
                'restoration_result' => true,
                'backup_preserved' => true,
            ),
            true
        );

        return false;
    }

    semigallia_image_log(
        'restore.done',
        array(
            'attachment_id' => $attachment_id,
            'restoration_result' => true,
            'backup_preserved' => false,
        )
    );

    return true;
}

/**
 * Remove a rebuild backup directory after a successful rebuild or restore.
 *
 * @param array<string, string> $backup
 */
function semigallia_discard_attachment_image_backup(array $backup, string $directory = ''): bool
{
    if ($directory === '' && isset($backup['__dir'])) {
        $directory = (string) $backup['__dir'];
    }
    unset($backup['__dir']);

    $discarded = true;
    foreach ($backup as $copy) {
        if (is_string($copy) && is_file($copy) && !semigallia_image_safe_unlink($copy, 0, 'backup.discard')) {
            $discarded = false;
        }
    }

    if ($directory !== '' && is_dir($directory)) {
        $leftovers = glob($directory . '/*');
        if (is_array($leftovers)) {
            foreach ($leftovers as $leftover) {
                if (is_file($leftover) && !semigallia_image_safe_unlink($leftover, 0, 'backup.discard_leftover')) {
                    $discarded = false;
                }
            }
        }
        if ($discarded && !rmdir($directory) && is_dir($directory)) {
            $discarded = false;
        }
    }

    return $discarded;
}

/**
 * Record a rebuild failure, restore the previous files, and keep the original reason.
 *
 * @param array<string, string>|false $backup
 * @param array<string, mixed>|false $previous
 */
function semigallia_finish_failed_attachment_rebuild(int $attachment_id, $backup, $previous, string $code, string $detail, string $stage): bool
{
    $restored = false;
    $previous_available = semigallia_previous_attachment_files_available($attachment_id, $previous);
    if (is_array($backup)) {
        $restored = semigallia_restore_attachment_image_backup($backup, $attachment_id, is_array($previous) ? $previous : false);
        $previous_available = $restored && semigallia_previous_attachment_files_available($attachment_id, $previous);
    }

    $kind = 'optimize';
    $restore_failed = is_array($backup) && !$restored;
    if ($restore_failed) {
        $kind = 'restore';
    }

    semigallia_store_image_error(
        $attachment_id,
        array(
            'kind' => $kind,
            'code' => $code,
            'detail' => $detail,
            'original_code' => $code,
            'stage' => $stage,
            'previous_kept' => $previous_available,
            'previous_available' => $previous_available,
            'backup_result' => is_array($backup) ? 'created' : 'unavailable',
            'restoration_result' => $restore_failed ? 'failed' : (is_array($backup) ? 'restored' : 'not_attempted'),
            'restore_failed' => $restore_failed,
            'secondary_code' => $restore_failed ? 'restore_failed' : '',
        )
    );
    set_transient(
        'semigallia_image_failed_' . $attachment_id,
        $restore_failed || in_array($code, array('permission', 'unwritable_directory', 'unwritable_destination', 'backup_failed'), true) ? 'blocked' : $code,
        12 * HOUR_IN_SECONDS
    );
    if (function_exists('clean_attachment_cache')) {
        clean_attachment_cache($attachment_id);
    }
    semigallia_image_log(
        $stage,
        array_merge(
            semigallia_image_attachment_context($attachment_id),
            array(
                'original_failure_reason' => $code,
                'original_failure_detail' => $detail,
                'restoration_result' => $restored,
                'backup_preserved' => is_array($backup) && !$restored,
                'previous_kept' => $previous_available,
                'retry_status' => $notice_code === 'restore_failed' || $code === 'permission' ? 'blocked' : 'cooldown',
            )
        ),
        true
    );

    return false;
}

/**
 * Confirm rebuilt Hero sizes keep the previous width, height, and aspect ratio.
 *
 * @param array<string, mixed> $previous
 */
function semigallia_hero_rebuild_geometry_matches(int $attachment_id, array $previous): bool
{
    $metadata = wp_get_attachment_metadata($attachment_id);
    if (!is_array($metadata)) {
        return false;
    }

    $full = wp_get_attachment_image_src($attachment_id, 'full');
    $width = isset($metadata['width']) ? (int) $metadata['width'] : 0;

    foreach (semigallia_hero_variant_widths() as $target) {
        if ($width > 0 && $width < $target) {
            continue;
        }

        $size_name = 'semigallia-hero-' . $target;
        $size = $metadata['sizes'][$size_name] ?? null;
        if (!is_array($size)) {
            return false;
        }

        $src = wp_get_attachment_image_src($attachment_id, $size_name);
        if (!semigallia_image_src_is_uncropped($src, $full)) {
            return false;
        }

        $previous_size = isset($previous['sizes'][$size_name]) && is_array($previous['sizes'][$size_name])
            ? $previous['sizes'][$size_name]
            : array();
        $previous_width = isset($previous_size['width']) ? (int) $previous_size['width'] : 0;
        $previous_height = isset($previous_size['height']) ? (int) $previous_size['height'] : 0;
        $current_width = isset($size['width']) ? (int) $size['width'] : 0;
        $current_height = isset($size['height']) ? (int) $size['height'] : 0;
        if ($previous_width > 0 && $previous_height > 0 && ($current_width !== $previous_width || $current_height !== $previous_height)) {
            return false;
        }
        if ($current_width !== $target && !semigallia_hero_width_uses_full_size($metadata, $target)) {
            return false;
        }
    }

    return true;
}

/**
 * Resize a WebP original into Hero sizes at the Hero quality. The original file is not rewritten.
 *
 * @param array<string, mixed> $metadata
 * @return array<string, mixed>
 */
function semigallia_reencode_hero_webp_sizes_from_original(array $metadata, int $attachment_id, string $source): array
{
    $source_status = semigallia_image_file_status($source);
    if (($source_status['mime'] ?? '') !== 'image/webp') {
        return $metadata;
    }

    $attached = get_attached_file($attachment_id);
    if (!is_string($attached) || $attached === '') {
        return $metadata;
    }

    $directory = dirname($attached);
    $width = isset($metadata['width']) ? (int) $metadata['width'] : 0;
    if (!isset($metadata['sizes']) || !is_array($metadata['sizes'])) {
        $metadata['sizes'] = array();
    }

    foreach (semigallia_hero_variant_widths() as $target) {
        if ($width > 0 && $width < $target) {
            continue;
        }
        if (semigallia_hero_width_uses_full_size($metadata, $target)) {
            continue;
        }

        $size_name = 'semigallia-hero-' . $target;
        $editor = wp_get_image_editor($source);
        if (is_wp_error($editor)) {
            continue;
        }
        $resized = $editor->resize($target, 0, false);
        if (is_wp_error($resized)) {
            continue;
        }

        $editor->set_quality(semigallia_hero_webp_quality_for_width($target));
        $current_file = isset($metadata['sizes'][$size_name]['file']) && is_string($metadata['sizes'][$size_name]['file'])
            ? $metadata['sizes'][$size_name]['file']
            : '';
        $final = $current_file !== '' ? $directory . '/' . preg_replace('/\.(jpe?g|png|webp)$/i', '.webp', $current_file) : '';
        if (!is_string($final) || $final === '') {
            $final = $directory . '/' . preg_replace('/\.[^.]+$/', '', basename($attached)) . '-' . $target . 'x0.webp';
        }
        $temp = $final . '.rebuild.webp';
        if (is_file($temp) && !semigallia_image_safe_unlink($temp, $attachment_id, 'reencode_hero.stale_temp')) {
            continue;
        }
        $saved = $editor->save($temp, 'image/webp');
        $status = is_file($temp) ? semigallia_image_file_status($temp) : array('valid' => false);
        if (is_wp_error($saved) || empty($status['valid']) || ($status['mime'] ?? '') !== 'image/webp') {
            if (is_file($temp)) {
                semigallia_image_safe_unlink($temp, $attachment_id, 'reencode_hero.invalid_temp');
            }
            continue;
        }
        if ((int) $status['width'] !== $target) {
            semigallia_image_safe_unlink($temp, $attachment_id, 'reencode_hero.dimension_mismatch');
            continue;
        }
        if (is_file($final) && (realpath($final) === realpath($source) || realpath($final) === realpath($attached))) {
            continue;
        }
        if (!semigallia_replace_image_file($temp, $final, $attachment_id, 'reencode_hero.replace')) {
            if (is_file($temp)) {
                semigallia_image_safe_unlink($temp, $attachment_id, 'reencode_hero.replace_cleanup');
            }
            continue;
        }

        $metadata['sizes'][$size_name] = array(
            'file' => basename($final),
            'width' => (int) $status['width'],
            'height' => (int) $status['height'],
            'mime-type' => 'image/webp',
            'filesize' => (int) $status['filesize'],
        );
    }

    return $metadata;
}

/**
 * Rebuild Hero variants from the original upload. Old files stay if the rebuild fails.
 */
function semigallia_rebuild_hero_variants(int $attachment_id): bool
{
    $context = array_merge(
        semigallia_image_attachment_context($attachment_id),
        array(
            'hero_regeneration' => true,
            'hero_encoding' => (string) get_post_meta($attachment_id, SEMIGALLIA_HERO_VARIANT_META, true),
        )
    );
    semigallia_image_log('rebuild_hero_variants.start', $context);

    $previous = wp_get_attachment_metadata($attachment_id);
    $source = semigallia_hero_raster_source_path($attachment_id);
    if ($source === '' || !is_file($source) || !is_readable($source)) {
        return semigallia_finish_failed_attachment_rebuild(
            $attachment_id,
            false,
            is_array($previous) ? $previous : false,
            'missing_source',
            'The original Hero upload is missing.',
            'rebuild_hero_variants.missing_source'
        );
    }

    $backup = semigallia_backup_attachment_image_files($attachment_id);
    if ($backup === false) {
        return semigallia_finish_failed_attachment_rebuild(
            $attachment_id,
            false,
            is_array($previous) ? $previous : false,
            'backup_failed',
            'The current Hero files could not be backed up.',
            'rebuild_hero_variants.backup_failed'
        );
    }

    semigallia_hero_rebuild_flag(true);
    $failed = false;
    $reason = 'webp_encode';
    $detail = 'Hero variants could not be rebuilt from the original upload.';

    try {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $ensured = wp_update_image_subsizes($attachment_id);
        if (is_wp_error($ensured) || !is_array($ensured)) {
            $failed = true;
            $reason = 'resize';
            $detail = 'WordPress could not create the missing Hero image sizes.';
        } else {
            $generated = semigallia_preserve_original_image_metadata($ensured, $attachment_id, is_array($previous) ? $previous : array());
            $generated = semigallia_convert_subsizes_to_webp($generated, $attachment_id);
            $generated = semigallia_reencode_hero_webp_sizes_from_original($generated, $attachment_id, $source);
            $generated = semigallia_ensure_hero_full_sizes($generated, $attachment_id);
            $generated = semigallia_prefer_valid_hero_webp($generated, $attachment_id);
            wp_update_attachment_metadata($attachment_id, $generated);
        }

        if (!$failed && (string) get_post_meta($attachment_id, '_semigallia_conversion_failed', true) === '1') {
            $failed = true;
            $derivative_failure = function_exists('semigallia_image_first_derivative_failure')
                ? semigallia_image_first_derivative_failure($attachment_id)
                : array();
            $reason = isset($derivative_failure['code']) && is_string($derivative_failure['code'])
                ? $derivative_failure['code']
                : 'webp_encode';
            $detail = 'One or more Hero variants could not be optimized.';
        } elseif (!$failed && !semigallia_hero_rebuild_geometry_matches($attachment_id, is_array($previous) ? $previous : array())) {
            $failed = true;
            $reason = 'geometry';
            $detail = 'The rebuilt Hero sizes did not keep the previous geometry.';
        } elseif (!$failed) {
            semigallia_hero_rebuild_flag(false);
            if (!semigallia_hero_variants_ready_files($attachment_id)) {
                $failed = true;
                $derivative_failure = function_exists('semigallia_image_first_derivative_failure')
                    ? semigallia_image_first_derivative_failure($attachment_id)
                    : array();
                $reason = isset($derivative_failure['code']) && is_string($derivative_failure['code'])
                    ? $derivative_failure['code']
                    : 'missing_derivative';
                $detail = 'The rebuilt Hero files were not ready.';
            }
        }
    } catch (Throwable $error) {
        $failed = true;
        $reason = 'unknown';
        $detail = $error->getMessage();
        semigallia_image_log_exception('rebuild_hero_variants.exception', $error, $context);
    }

    semigallia_hero_rebuild_flag(false);

    if ($failed) {
        return semigallia_finish_failed_attachment_rebuild(
            $attachment_id,
            $backup,
            is_array($previous) ? $previous : false,
            $reason,
            $detail,
            'rebuild_hero_variants.failed'
        );
    }

    if (!semigallia_previous_attachment_files_available($attachment_id, wp_get_attachment_metadata($attachment_id))) {
        return semigallia_finish_failed_attachment_rebuild(
            $attachment_id,
            $backup,
            is_array($previous) ? $previous : false,
            'output_invalid',
            'The rebuilt Hero files could not be verified.',
            'rebuild_hero_variants.unverified'
        );
    }

    update_post_meta($attachment_id, '_semigallia_variants', SEMIGALLIA_IMAGE_VARIANT_VERSION);
    semigallia_store_hero_variant_version($attachment_id);
    semigallia_store_image_source_fingerprint($attachment_id);
    semigallia_store_image_delivery_versions($attachment_id);
    update_post_meta($attachment_id, SEMIGALLIA_IMAGE_OPTIMIZED_AT_META, gmdate('c'));
    delete_post_meta($attachment_id, SEMIGALLIA_IMAGE_ERROR_META);
    delete_post_meta($attachment_id, '_semigallia_conversion_failed');
    delete_transient('semigallia_image_failed_' . $attachment_id);
    delete_transient('semigallia_hero_webp_failed_' . $attachment_id);
    semigallia_cleanup_attachment_rebuild_temps($attachment_id);
    if (!semigallia_discard_attachment_image_backup($backup)) {
        semigallia_image_log(
            'rebuild_hero_variants.backup_cleanup_failed',
            array(
                'attachment_id' => $attachment_id,
                'backup_preserved' => true,
            ),
            true
        );
    }
    if (function_exists('clean_attachment_cache')) {
        clean_attachment_cache($attachment_id);
    }
    semigallia_image_log(
        'rebuild_hero_variants.done',
        array_merge(
            semigallia_image_attachment_context($attachment_id),
            semigallia_hero_variant_decision_summary($attachment_id),
            array(
                'hero_regeneration' => true,
                'replacement_result' => true,
                'backup_preserved' => false,
            )
        )
    );

    return true;
}

/**
 * File readiness without the encoding-version gate. Used while a rebuild is finishing.
 */
function semigallia_hero_variants_ready_files(int $attachment_id): bool
{
    $file = get_attached_file($attachment_id);
    $metadata = wp_get_attachment_metadata($attachment_id);
    if (!is_string($file) || !is_file($file) || !is_array($metadata)) {
        return false;
    }

    $width = isset($metadata['width']) ? (int) $metadata['width'] : 0;
    $directory = dirname($file);
    $sizes = isset($metadata['sizes']) && is_array($metadata['sizes']) ? $metadata['sizes'] : array();
    $outcomes = semigallia_image_outcomes($attachment_id);

    foreach (semigallia_hero_variant_widths() as $target) {
        if ($width > 0 && $width < $target) {
            continue;
        }

        $size_name = 'semigallia-hero-' . $target;
        $size = $sizes[$size_name] ?? null;
        $size_file = is_array($size) && isset($size['file']) && is_string($size['file']) ? $size['file'] : '';
        if (!is_array($size) || $size_file === '') {
            return false;
        }

        if (!semigallia_optimized_size_ready($size, $directory, $outcomes, $attachment_id, $size_name)) {
            return false;
        }
    }

    return true;
}

/**
 * Hero sizes are ready when each needed file is a valid WebP or an intentionally retained source file.
 */
function semigallia_hero_variants_ready(int $attachment_id): bool
{
    if (!semigallia_hero_encoding_is_current($attachment_id)) {
        semigallia_image_log(
            'hero_variants_ready.outdated_encoding',
            semigallia_image_attachment_context($attachment_id)
        );

        return false;
    }

    $file = get_attached_file($attachment_id);
    $metadata = wp_get_attachment_metadata($attachment_id);
    if (!is_string($file) || !is_file($file) || !is_array($metadata)) {
        semigallia_image_log(
            'hero_variants_ready.missing_source',
            array_merge(
                semigallia_image_attachment_context($attachment_id),
                array(
                    'attached_file_is_string' => is_string($file),
                    'attached_file_exists' => is_string($file) && is_file($file),
                    'metadata_is_array' => is_array($metadata),
                )
            )
        );

        return false;
    }

    $width = isset($metadata['width']) ? (int) $metadata['width'] : 0;
    $directory = dirname($file);
    $sizes = isset($metadata['sizes']) && is_array($metadata['sizes']) ? $metadata['sizes'] : array();
    $outcomes = semigallia_image_outcomes($attachment_id);

    foreach (semigallia_hero_variant_widths() as $target) {
        if ($width > 0 && $width < $target) {
            continue;
        }

        $size_name = 'semigallia-hero-' . $target;
        $size = $sizes[$size_name] ?? null;
        $size_file = is_array($size) && isset($size['file']) && is_string($size['file']) ? $size['file'] : '';
        if (!is_array($size) || $size_file === '') {
            semigallia_image_log(
                'hero_variants_ready.missing_size',
                array_merge(
                    semigallia_image_attachment_context($attachment_id),
                    array(
                        'requested_width' => $target,
                        'metadata_width' => $width,
                        'size_name' => $size_name,
                    )
                )
            );

            return false;
        }

        if (!semigallia_optimized_size_ready($size, $directory, $outcomes, $attachment_id, $size_name)) {
            return false;
        }
    }

    semigallia_image_log(
        'hero_variants_ready.ok',
        semigallia_image_attachment_context($attachment_id)
    );

    return true;
}

/**
 * Whether a required Hero size can be satisfied by the full-size attachment.
 *
 * @param array<string, mixed> $metadata
 */
function semigallia_hero_size_available(array $metadata, int $target): bool
{
    $sizes = isset($metadata['sizes']) && is_array($metadata['sizes']) ? $metadata['sizes'] : array();
    if (isset($sizes['semigallia-hero-' . $target])) {
        return true;
    }

    return semigallia_hero_width_uses_full_size($metadata, $target);
}

/**
 * Create missing hero variants. Existing valid files are reused.
 * Ordinary admin requests honour the failure cooldown. An explicit save may retry.
 */
function semigallia_prepare_hero_image(int $attachment_id, bool $explicit = false): bool
{
    $context = semigallia_image_attachment_context($attachment_id);
    semigallia_image_log('prepare_hero_image.start', $context);

    if ($attachment_id <= 0 || !wp_attachment_is_image($attachment_id)) {
        semigallia_image_log('prepare_hero_image.not_image', $context, true);

        return false;
    }

    if (semigallia_image_source_changed($attachment_id)) {
        semigallia_clear_image_failure_state($attachment_id);
        delete_post_meta($attachment_id, SEMIGALLIA_IMAGE_OUTCOME_META);
        delete_post_meta($attachment_id, '_semigallia_variants');
        delete_post_meta($attachment_id, SEMIGALLIA_HERO_VARIANT_META);
        delete_post_meta($attachment_id, SEMIGALLIA_ALBUM_BANNER_VARIANT_META);
    }

    if (semigallia_hero_variants_ready($attachment_id)) {
        delete_transient('semigallia_hero_webp_failed_' . $attachment_id);
        delete_post_meta($attachment_id, SEMIGALLIA_IMAGE_ERROR_META);
        semigallia_image_log(
            'prepare_hero_image.already_ready',
            array_merge($context, semigallia_hero_variant_decision_summary($attachment_id))
        );

        return true;
    }

    $failed_transient = get_transient('semigallia_hero_webp_failed_' . $attachment_id);
    if (($failed_transient || semigallia_image_retry_blocked($attachment_id)) && !$explicit) {
        semigallia_image_log(
            'prepare_hero_image.cooldown',
            array_merge(
                $context,
                array(
                    'failed_transient' => is_string($failed_transient) ? $failed_transient : 'set',
                    'retry_status' => 'blocked',
                )
            )
        );

        return false;
    }

    if ($explicit) {
        delete_transient('semigallia_hero_webp_failed_' . $attachment_id);
    }

    if (!semigallia_begin_image_optimization($attachment_id)) {
        return false;
    }

    if (!semigallia_hero_encoding_is_current($attachment_id)) {
        semigallia_image_log(
            'prepare_hero_image.rebuild_encoding',
            $context
        );
        $rebuilt = semigallia_rebuild_hero_variants($attachment_id);
        if ($rebuilt && semigallia_hero_variants_ready($attachment_id)) {
            delete_transient('semigallia_hero_webp_failed_' . $attachment_id);
            delete_post_meta($attachment_id, SEMIGALLIA_IMAGE_ERROR_META);
            semigallia_image_log(
                'prepare_hero_image.ready',
                array_merge(
                    semigallia_image_attachment_context($attachment_id),
                    semigallia_hero_variant_decision_summary($attachment_id),
                    array('hero_regeneration' => true)
                )
            );
            semigallia_end_image_optimization($attachment_id);

            return true;
        }

        $stored_error = semigallia_image_error($attachment_id);
        if ($stored_error === array()) {
            semigallia_store_image_error(
                $attachment_id,
                array(
                    'kind' => 'optimize',
                    'code' => 'unknown',
                    'detail' => 'Hero image optimization did not produce a ready set of files.',
                )
            );
        }

        error_log('Semigallia WebP: hero variants were not created for attachment ' . $attachment_id . '.');
        semigallia_image_log(
            'prepare_hero_image.failed',
            semigallia_image_attachment_context($attachment_id),
            true
        );
        set_transient('semigallia_hero_webp_failed_' . $attachment_id, 'failed', 12 * HOUR_IN_SECONDS);
        set_transient('semigallia_image_failed_' . $attachment_id, 'failed', 12 * HOUR_IN_SECONDS);
        semigallia_end_image_optimization($attachment_id);

        return false;
    }

    $metadata = wp_get_attachment_metadata($attachment_id);
    $width = is_array($metadata) && isset($metadata['width']) ? (int) $metadata['width'] : 0;
    $complete = is_array($metadata);
    if ($complete) {
        foreach (semigallia_hero_variant_widths() as $target) {
            if ($width > 0 && $width < $target) {
                continue;
            }
            if (!semigallia_hero_size_available($metadata, $target)) {
                $complete = false;
                break;
            }
        }
    }

    if ($complete && is_array($metadata)) {
        semigallia_image_log(
            'prepare_hero_image.convert_existing',
            array_merge($context, array('metadata_width' => $width, 'hero_sizes_complete' => true))
        );
        $converted = semigallia_convert_subsizes_to_webp($metadata, $attachment_id);
        $converted = semigallia_prefer_valid_hero_webp($converted, $attachment_id);
        $converted = semigallia_preserve_original_image_metadata($converted, $attachment_id, $metadata);
        wp_update_attachment_metadata($attachment_id, $converted);
        if ((string) get_post_meta($attachment_id, '_semigallia_conversion_failed', true) !== '1') {
            update_post_meta($attachment_id, '_semigallia_variants', SEMIGALLIA_IMAGE_VARIANT_VERSION);
            semigallia_store_hero_variant_version($attachment_id);
            semigallia_store_image_source_fingerprint($attachment_id);
            semigallia_store_image_delivery_versions($attachment_id);
            update_post_meta($attachment_id, SEMIGALLIA_IMAGE_OPTIMIZED_AT_META, gmdate('c'));
        }
    } else {
        semigallia_image_log(
            'prepare_hero_image.ensure_sizes',
            array_merge($context, array('metadata_width' => $width, 'hero_sizes_complete' => false))
        );
        $optimized = semigallia_optimize_attachment($attachment_id);
        if (!$optimized) {
            semigallia_image_log(
                'prepare_hero_image.optimize_failed',
                semigallia_image_attachment_context($attachment_id),
                true
            );
        }
    }

    if (semigallia_hero_variants_ready($attachment_id)) {
        delete_transient('semigallia_hero_webp_failed_' . $attachment_id);
        delete_post_meta($attachment_id, SEMIGALLIA_IMAGE_ERROR_META);
        semigallia_image_log(
            'prepare_hero_image.ready',
            array_merge(
                semigallia_image_attachment_context($attachment_id),
                semigallia_hero_variant_decision_summary($attachment_id)
            )
        );
        semigallia_end_image_optimization($attachment_id);

        return true;
    }

    $stored_error = semigallia_image_error($attachment_id);
    if ($stored_error === array()) {
        semigallia_store_image_error(
            $attachment_id,
            array(
                'kind' => 'optimize',
                'code' => 'unknown',
                'detail' => 'Hero image optimization did not produce a ready set of files.',
            )
        );
    }

    error_log('Semigallia WebP: hero variants were not created for attachment ' . $attachment_id . '.');
    semigallia_image_log(
        'prepare_hero_image.failed',
        semigallia_image_attachment_context($attachment_id),
        true
    );
    set_transient('semigallia_hero_webp_failed_' . $attachment_id, 'failed', 12 * HOUR_IN_SECONDS);
    set_transient('semigallia_image_failed_' . $attachment_id, 'failed', 12 * HOUR_IN_SECONDS);
    semigallia_end_image_optimization($attachment_id);

    return false;
}

/**
 * Whether WordPress skips this album-banner width because the source is already that size.
 *
 * @param array<string, mixed> $metadata
 */
function semigallia_album_banner_width_uses_full_size(array $metadata, int $target): bool
{
    return semigallia_hero_width_uses_full_size($metadata, $target);
}

/**
 * Confirm rebuilt album-banner sizes keep the previous width, height, and aspect ratio.
 *
 * @param array<string, mixed> $previous
 */
function semigallia_album_banner_rebuild_geometry_matches(int $attachment_id, array $previous): bool
{
    $metadata = wp_get_attachment_metadata($attachment_id);
    if (!is_array($metadata)) {
        return false;
    }

    $full = wp_get_attachment_image_src($attachment_id, 'full');
    $width = isset($metadata['width']) ? (int) $metadata['width'] : 0;

    foreach (semigallia_album_banner_variant_widths() as $target) {
        if ($width > 0 && $width < $target) {
            continue;
        }

        $size_name = 'semigallia-album-banner-' . $target;
        $size = $metadata['sizes'][$size_name] ?? null;
        if (!is_array($size)) {
            return false;
        }

        $src = wp_get_attachment_image_src($attachment_id, $size_name);
        if (!semigallia_image_src_is_uncropped($src, $full)) {
            return false;
        }

        $previous_size = isset($previous['sizes'][$size_name]) && is_array($previous['sizes'][$size_name])
            ? $previous['sizes'][$size_name]
            : array();
        $previous_width = isset($previous_size['width']) ? (int) $previous_size['width'] : 0;
        $previous_height = isset($previous_size['height']) ? (int) $previous_size['height'] : 0;
        $current_width = isset($size['width']) ? (int) $size['width'] : 0;
        $current_height = isset($size['height']) ? (int) $size['height'] : 0;
        if ($previous_width > 0 && $previous_height > 0 && ($current_width !== $previous_width || $current_height !== $previous_height)) {
            return false;
        }
        if ($current_width !== $target && !semigallia_album_banner_width_uses_full_size($metadata, $target)) {
            return false;
        }
    }

    return true;
}

/**
 * Whether a stored banner derivative already records the current profile.
 *
 * @param array<string, mixed> $outcome
 */
function semigallia_album_banner_derivative_is_current(array $outcome, int $width): bool
{
    $recorded = !empty($outcome['quality_recorded']) && isset($outcome['quality']);
    $quality = $recorded ? (int) $outcome['quality'] : 0;
    $state = isset($outcome['state']) && is_string($outcome['state']) ? $outcome['state'] : '';

    return $recorded
        && $quality === semigallia_album_banner_webp_quality_for_width($width)
        && in_array($state, array('generated', 'current', 'retained_smaller_source', 'retained_fallback'), true);
}

/**
 * Record one album-banner derivative outcome without inventing historical quality.
 *
 * @param array<string, array<string, mixed>> $outcomes
 * @param array<string, mixed> $fields
 */
function semigallia_record_album_banner_outcome(array &$outcomes, string $filename, array $fields): void
{
    if ($filename === '') {
        return;
    }

    $existing = isset($outcomes[$filename]) && is_array($outcomes[$filename]) ? $outcomes[$filename] : array();
    $outcomes[$filename] = array_merge($existing, $fields);
}

/**
 * Resize a JPEG, PNG, or WebP original into album-banner sizes at the banner quality.
 * The original upload is not rewritten. A current derivative is reused.
 *
 * @param array<string, mixed> $metadata
 * @return array<string, mixed>
 */
function semigallia_reencode_album_banner_webp_sizes_from_original(array $metadata, int $attachment_id, string $source): array
{
    $source_status = semigallia_image_file_status($source);
    if (empty($source_status['valid']) || !in_array($source_status['mime'] ?? '', array('image/jpeg', 'image/png', 'image/webp'), true)) {
        return $metadata;
    }

    $attached = get_attached_file($attachment_id);
    if (!is_string($attached) || $attached === '') {
        return $metadata;
    }

    $directory = dirname($attached);
    $width = isset($metadata['width']) ? (int) $metadata['width'] : 0;
    if (!isset($metadata['sizes']) || !is_array($metadata['sizes'])) {
        $metadata['sizes'] = array();
    }

    $outcomes = semigallia_image_outcomes($attachment_id);
    $required_failed = false;

    foreach (semigallia_album_banner_variant_widths() as $target) {
        $size_name = 'semigallia-album-banner-' . $target;
        if ($width > 0 && $width < $target) {
            semigallia_record_album_banner_outcome(
                $outcomes,
                $size_name,
                array(
                    'status' => 'skipped',
                    'state' => 'skipped',
                    'reason' => 'source_smaller',
                    'quality_recorded' => false,
                )
            );
            continue;
        }
        if (semigallia_album_banner_width_uses_full_size($metadata, $target)) {
            continue;
        }

        $quality = semigallia_album_banner_webp_quality_for_width($target);
        $current_file = isset($metadata['sizes'][$size_name]['file']) && is_string($metadata['sizes'][$size_name]['file'])
            ? $metadata['sizes'][$size_name]['file']
            : '';
        $final = $current_file !== '' ? $directory . '/' . preg_replace('/\.(jpe?g|png|webp)$/i', '.webp', $current_file) : '';
        if (!is_string($final) || $final === '') {
            $final = $directory . '/' . preg_replace('/\.[^.]+$/', '', basename($attached)) . '-' . $target . 'x0.webp';
        }
        $final_name = basename($final);
        $existing = is_file($final) ? semigallia_image_file_status($final) : array('valid' => false);
        $existing_outcome = $outcomes[$final_name] ?? ($current_file !== '' ? ($outcomes[$current_file] ?? array()) : array());

        if (
            !empty($existing['valid'])
            && ($existing['mime'] ?? '') === 'image/webp'
            && (int) $existing['width'] === $target
            && semigallia_album_banner_derivative_is_current(is_array($existing_outcome) ? $existing_outcome : array(), $target)
        ) {
            semigallia_record_album_banner_outcome(
                $outcomes,
                $final_name,
                array(
                    'status' => 'webp',
                    'state' => 'current',
                    'reason' => 'reuse_existing',
                    'quality' => $quality,
                    'quality_recorded' => true,
                    'configured_quality' => $quality,
                    'file' => $final_name,
                    'mime' => 'image/webp',
                    'filesize' => (int) $existing['filesize'],
                    'width' => (int) $existing['width'],
                    'height' => (int) $existing['height'],
                )
            );
            $metadata['sizes'][$size_name] = array(
                'file' => $final_name,
                'width' => (int) $existing['width'],
                'height' => (int) $existing['height'],
                'mime-type' => 'image/webp',
                'filesize' => (int) $existing['filesize'],
            );
            continue;
        }

        if (!semigallia_can_make_webp()) {
            $required_failed = true;
            $fallback_ok = !empty($existing['valid']);
            semigallia_record_album_banner_outcome(
                $outcomes,
                $final_name !== '' ? $final_name : $size_name,
                array(
                    'status' => $fallback_ok ? 'retained' : 'failed',
                    'state' => $fallback_ok ? 'retained_fallback' : 'unsupported',
                    'reason' => 'webp_unsupported',
                    'error_code' => 'webp_unsupported',
                    'quality_recorded' => false,
                    'configured_quality' => $quality,
                )
            );
            continue;
        }

        $editor = wp_get_image_editor($source);
        if (is_wp_error($editor)) {
            $required_failed = true;
            semigallia_record_album_banner_outcome(
                $outcomes,
                $final_name,
                array(
                    'status' => !empty($existing['valid']) ? 'retained' : 'failed',
                    'state' => !empty($existing['valid']) ? 'retained_fallback' : 'failed',
                    'reason' => 'decode',
                    'error_code' => (string) $editor->get_error_code(),
                    'quality_recorded' => false,
                    'configured_quality' => $quality,
                )
            );
            continue;
        }
        $resized = $editor->resize($target, 0, false);
        if (is_wp_error($resized)) {
            $required_failed = true;
            semigallia_record_album_banner_outcome(
                $outcomes,
                $final_name,
                array(
                    'status' => !empty($existing['valid']) ? 'retained' : 'failed',
                    'state' => !empty($existing['valid']) ? 'retained_fallback' : 'failed',
                    'reason' => 'resize',
                    'error_code' => (string) $resized->get_error_code(),
                    'quality_recorded' => false,
                    'configured_quality' => $quality,
                )
            );
            continue;
        }

        $editor->set_quality($quality);
        $temp = $final . '.rebuild.webp';
        if (is_file($temp) && !semigallia_image_safe_unlink($temp, $attachment_id, 'reencode_album_banner.stale_temp')) {
            $required_failed = true;
            semigallia_record_album_banner_outcome(
                $outcomes,
                $final_name,
                array(
                    'status' => !empty($existing['valid']) ? 'retained' : 'failed',
                    'state' => 'blocked',
                    'reason' => 'permission',
                    'error_code' => 'permission',
                    'quality_recorded' => false,
                    'configured_quality' => $quality,
                )
            );
            continue;
        }
        $saved = $editor->save($temp, 'image/webp');
        $status = is_file($temp) ? semigallia_image_file_status($temp) : array('valid' => false);
        if (is_wp_error($saved) || empty($status['valid']) || ($status['mime'] ?? '') !== 'image/webp') {
            if (is_file($temp)) {
                semigallia_image_safe_unlink($temp, $attachment_id, 'reencode_album_banner.invalid_temp');
            }
            $required_failed = true;
            semigallia_record_album_banner_outcome(
                $outcomes,
                $final_name,
                array(
                    'status' => !empty($existing['valid']) ? 'retained' : 'failed',
                    'state' => !empty($existing['valid']) ? 'retained_fallback' : 'failed',
                    'reason' => 'webp_encode',
                    'error_code' => is_wp_error($saved) ? (string) $saved->get_error_code() : 'output_invalid',
                    'quality_recorded' => false,
                    'configured_quality' => $quality,
                )
            );
            continue;
        }
        if ((int) $status['width'] !== $target) {
            semigallia_image_safe_unlink($temp, $attachment_id, 'reencode_album_banner.dimension_mismatch');
            $required_failed = true;
            semigallia_record_album_banner_outcome(
                $outcomes,
                $final_name,
                array(
                    'status' => !empty($existing['valid']) ? 'retained' : 'failed',
                    'state' => !empty($existing['valid']) ? 'retained_fallback' : 'failed',
                    'reason' => 'output_invalid',
                    'error_code' => 'output_invalid',
                    'quality_recorded' => false,
                    'configured_quality' => $quality,
                )
            );
            continue;
        }
        if (is_file($final) && (realpath($final) === realpath($source) || realpath($final) === realpath($attached))) {
            semigallia_image_safe_unlink($temp, $attachment_id, 'reencode_album_banner.protect_original');
            continue;
        }

        $retain_existing = !empty($existing['valid'])
            && ($existing['mime'] ?? '') === 'image/webp'
            && (int) $existing['filesize'] > 0
            && (int) $status['filesize'] >= (int) $existing['filesize']
            && semigallia_album_banner_derivative_is_current(is_array($existing_outcome) ? $existing_outcome : array(), $target);
        if ($retain_existing) {
            semigallia_image_safe_unlink($temp, $attachment_id, 'reencode_album_banner.keep_smaller');
            semigallia_record_album_banner_outcome(
                $outcomes,
                $final_name,
                array(
                    'status' => 'webp',
                    'state' => 'retained_smaller_source',
                    'reason' => 'not_smaller',
                    'quality' => $quality,
                    'quality_recorded' => true,
                    'configured_quality' => $quality,
                    'file' => $final_name,
                    'mime' => 'image/webp',
                    'filesize' => (int) $existing['filesize'],
                    'width' => (int) $existing['width'],
                    'height' => (int) $existing['height'],
                )
            );
            continue;
        }

        if (!semigallia_replace_image_file($temp, $final, $attachment_id, 'reencode_album_banner.replace')) {
            if (is_file($temp)) {
                semigallia_image_safe_unlink($temp, $attachment_id, 'reencode_album_banner.replace_cleanup');
            }
            $required_failed = true;
            $fallback = is_file($final) ? semigallia_image_file_status($final) : array('valid' => false);
            semigallia_record_album_banner_outcome(
                $outcomes,
                $final_name,
                array(
                    'status' => !empty($fallback['valid']) ? 'retained' : 'failed',
                    'state' => !empty($fallback['valid']) ? 'retained_fallback' : 'failed',
                    'reason' => 'permission',
                    'error_code' => 'permission',
                    'quality_recorded' => false,
                    'configured_quality' => $quality,
                )
            );
            continue;
        }

        $stored = semigallia_image_file_status($final);
        if (empty($stored['valid']) || ($stored['mime'] ?? '') !== 'image/webp' || (int) $stored['width'] !== $target) {
            $required_failed = true;
            semigallia_record_album_banner_outcome(
                $outcomes,
                $final_name,
                array(
                    'status' => 'failed',
                    'state' => 'failed',
                    'reason' => 'output_invalid',
                    'error_code' => 'output_invalid',
                    'quality_recorded' => false,
                    'configured_quality' => $quality,
                )
            );
            continue;
        }

        $metadata['sizes'][$size_name] = array(
            'file' => $final_name,
            'width' => (int) $stored['width'],
            'height' => (int) $stored['height'],
            'mime-type' => 'image/webp',
            'filesize' => (int) $stored['filesize'],
        );
        semigallia_record_album_banner_outcome(
            $outcomes,
            $final_name,
            array(
                'status' => 'webp',
                'state' => 'generated',
                'reason' => 'converted',
                'quality' => $quality,
                'quality_recorded' => true,
                'configured_quality' => $quality,
                'file' => $final_name,
                'mime' => 'image/webp',
                'filesize' => (int) $stored['filesize'],
                'width' => (int) $stored['width'],
                'height' => (int) $stored['height'],
                'source_format' => (string) $source_status['mime'],
            )
        );
    }

    semigallia_save_image_outcomes($attachment_id, $outcomes);
    if ($required_failed) {
        update_post_meta($attachment_id, '_semigallia_conversion_failed', '1');
    }

    return $metadata;
}

/**
 * Required album-banner derivatives exist, are readable, and record the current profile.
 */
function semigallia_album_banner_required_derivatives_ready(int $attachment_id): bool
{
    $file = get_attached_file($attachment_id);
    $metadata = wp_get_attachment_metadata($attachment_id);
    if (!is_string($file) || $file === '' || !is_array($metadata)) {
        return false;
    }

    $directory = dirname($file);
    $width = isset($metadata['width']) ? (int) $metadata['width'] : 0;
    $outcomes = semigallia_image_outcomes($attachment_id);

    foreach (semigallia_album_banner_variant_widths() as $target) {
        if ($width > 0 && $width < $target) {
            continue;
        }
        if (semigallia_album_banner_width_uses_full_size($metadata, $target)) {
            continue;
        }

        $size_name = 'semigallia-album-banner-' . $target;
        $size = $metadata['sizes'][$size_name] ?? null;
        if (!is_array($size) || empty($size['file']) || !is_string($size['file'])) {
            return false;
        }

        $path = $directory . '/' . $size['file'];
        $status = semigallia_image_file_status($path);
        if (empty($status['valid'])) {
            return false;
        }

        $outcome = $outcomes[$size['file']] ?? array();
        $state = isset($outcome['state']) && is_string($outcome['state']) ? $outcome['state'] : '';
        if (in_array($state, array('failed', 'blocked', 'unsupported'), true)) {
            return false;
        }
        if (($status['mime'] ?? '') === 'image/webp' && !semigallia_album_banner_derivative_is_current($outcome, $target)) {
            return false;
        }
    }

    return true;
}

/**
 * Describe why required album-banner derivatives are not ready.
 *
 * @return array<string, mixed>
 */
function semigallia_album_banner_profile_failure_error(int $attachment_id): array
{
    $error = array(
        'kind' => 'optimize',
        'code' => 'profile_verification',
        'stage' => 'profile_verification',
        'detail' => 'A required album banner derivative was not processed with the current profile.',
    );
    $derivative = function_exists('semigallia_image_first_derivative_failure')
        ? semigallia_image_first_derivative_failure($attachment_id)
        : array();
    if ($derivative !== array()) {
        return array_merge($error, $derivative, array('stage' => 'profile_verification'));
    }

    $file = get_attached_file($attachment_id);
    $metadata = wp_get_attachment_metadata($attachment_id);
    if (!is_string($file) || $file === '' || !is_array($metadata)) {
        $error['code'] = 'missing_source';

        return $error;
    }

    $directory = dirname($file);
    $width = isset($metadata['width']) ? (int) $metadata['width'] : 0;
    $outcomes = semigallia_image_outcomes($attachment_id);

    foreach (semigallia_album_banner_variant_widths() as $target) {
        if (function_exists('semigallia_image_size_is_intentionally_skipped') && semigallia_image_size_is_intentionally_skipped($width, $target)) {
            continue;
        }
        if ($width > 0 && $width < $target) {
            continue;
        }
        if (semigallia_album_banner_width_uses_full_size($metadata, $target)) {
            continue;
        }

        $size_name = 'semigallia-album-banner-' . $target;
        $size = $metadata['sizes'][$size_name] ?? null;
        if (!is_array($size) || empty($size['file']) || !is_string($size['file'])) {
            $error['code'] = 'missing_derivative';
            $error['size_name'] = $size_name;
            $error['target_width'] = $target;

            return $error;
        }

        $path = $directory . '/' . $size['file'];
        $status = semigallia_image_file_status($path);
        if (empty($status['valid'])) {
            $error['code'] = empty($status['exists']) ? 'missing_derivative' : 'output_invalid';
            $error['size_name'] = $size_name;
            $error['target_width'] = $target;

            return $error;
        }

        $outcome = $outcomes[$size['file']] ?? array();
        if (($status['mime'] ?? '') === 'image/webp' && (empty($outcome['quality_recorded']) || !isset($outcome['quality']))) {
            $error['code'] = 'missing_quality';
            $error['size_name'] = $size_name;
            $error['target_width'] = $target;
            $error['target_format'] = 'image/webp';

            return $error;
        }
        if (($status['mime'] ?? '') === 'image/webp' && !semigallia_album_banner_derivative_is_current($outcome, $target)) {
            $error['code'] = 'profile_verification';
            $error['size_name'] = $size_name;
            $error['target_width'] = $target;
            $error['quality'] = semigallia_album_banner_webp_quality_for_width($target);

            return $error;
        }
    }

    return $error;
}

/**
 * Rebuild album-banner variants from the original upload. Old files stay if the rebuild fails.
 */
function semigallia_rebuild_album_banner_variants(int $attachment_id): bool
{
    $context = array_merge(
        semigallia_image_attachment_context($attachment_id),
        array(
            'album_banner_regeneration' => true,
            'album_banner_encoding' => (string) get_post_meta($attachment_id, SEMIGALLIA_ALBUM_BANNER_VARIANT_META, true),
        )
    );
    semigallia_image_log('rebuild_album_banner_variants.start', $context);

    $previous = wp_get_attachment_metadata($attachment_id);
    $source = semigallia_hero_raster_source_path($attachment_id);
    if ($source === '' || !is_file($source) || !is_readable($source)) {
        return semigallia_finish_failed_attachment_rebuild(
            $attachment_id,
            false,
            is_array($previous) ? $previous : false,
            'missing_source',
            'The original album cover upload is missing.',
            'rebuild_album_banner_variants.missing_source'
        );
    }

    $backup = semigallia_backup_attachment_image_files($attachment_id);
    if ($backup === false) {
        return semigallia_finish_failed_attachment_rebuild(
            $attachment_id,
            false,
            is_array($previous) ? $previous : false,
            'backup_failed',
            'The current album cover files could not be backed up.',
            'rebuild_album_banner_variants.backup_failed'
        );
    }

    semigallia_album_banner_rebuild_flag(true);
    $failed = false;
    $reason = 'webp_encode';
    $detail = 'Album banner variants could not be rebuilt from the original upload.';

    try {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $ensured = wp_update_image_subsizes($attachment_id);
        if (is_wp_error($ensured) || !is_array($ensured)) {
            $failed = true;
            $reason = 'resize';
            $detail = 'WordPress could not create the missing album banner sizes.';
        } else {
            $generated = semigallia_preserve_original_image_metadata($ensured, $attachment_id, is_array($previous) ? $previous : array());
            $generated = semigallia_convert_subsizes_to_webp($generated, $attachment_id);
            $generated = semigallia_reencode_album_banner_webp_sizes_from_original($generated, $attachment_id, $source);
            $generated = semigallia_prefer_valid_gallery_webp($generated, $attachment_id);
            wp_update_attachment_metadata($attachment_id, $generated);
        }

        if (!$failed && (string) get_post_meta($attachment_id, '_semigallia_conversion_failed', true) === '1') {
            $failed = true;
            $derivative_failure = function_exists('semigallia_image_first_derivative_failure')
                ? semigallia_image_first_derivative_failure($attachment_id)
                : array();
            $reason = isset($derivative_failure['code']) && is_string($derivative_failure['code'])
                ? $derivative_failure['code']
                : 'webp_encode';
            $detail = 'One or more album banner variants could not be optimized.';
        } elseif (!$failed && !semigallia_album_banner_rebuild_geometry_matches($attachment_id, is_array($previous) ? $previous : array())) {
            $failed = true;
            $reason = 'geometry';
            $detail = 'The rebuilt album banner sizes did not keep the previous geometry.';
        }
    } catch (Throwable $error) {
        $failed = true;
        $reason = 'unknown';
        $detail = $error->getMessage();
        semigallia_image_log_exception('rebuild_album_banner_variants.exception', $error, $context);
    }

    semigallia_album_banner_rebuild_flag(false);

    if ($failed) {
        return semigallia_finish_failed_attachment_rebuild(
            $attachment_id,
            $backup,
            is_array($previous) ? $previous : false,
            $reason,
            $detail,
            'rebuild_album_banner_variants.failed'
        );
    }

    if (!semigallia_previous_attachment_files_available($attachment_id, wp_get_attachment_metadata($attachment_id))) {
        return semigallia_finish_failed_attachment_rebuild(
            $attachment_id,
            $backup,
            is_array($previous) ? $previous : false,
            'output_invalid',
            'The rebuilt album banner files could not be verified.',
            'rebuild_album_banner_variants.unverified'
        );
    }

    if (!semigallia_album_banner_required_derivatives_ready($attachment_id)) {
        return semigallia_finish_failed_attachment_rebuild(
            $attachment_id,
            $backup,
            is_array($previous) ? $previous : false,
            (string) (semigallia_album_banner_profile_failure_error($attachment_id)['code'] ?? 'profile_verification'),
            'A required album banner derivative was not processed with the current profile.',
            'rebuild_album_banner_variants.profile_unverified'
        );
    }

    semigallia_cleanup_attachment_rebuild_temps($attachment_id);
    if (!semigallia_discard_attachment_image_backup($backup)) {
        semigallia_image_log(
            'rebuild_album_banner_variants.backup_cleanup_failed',
            array(
                'attachment_id' => $attachment_id,
                'backup_preserved' => true,
            ),
            true
        );
    }
    if (function_exists('clean_attachment_cache')) {
        clean_attachment_cache($attachment_id);
    }
    semigallia_image_log(
        'rebuild_album_banner_variants.done',
        array_merge(
            semigallia_image_attachment_context($attachment_id),
            array(
                'replacement_result' => true,
                'backup_preserved' => false,
            )
        )
    );

    return true;
}

/**
 * Whether a gallery photograph still needs the 384 pixel preview size.
 */
function semigallia_gallery_preview_384_needed(int $attachment_id): bool
{
    if ($attachment_id <= 0 || !function_exists('semigallia_is_gallery_image') || !semigallia_is_gallery_image($attachment_id)) {
        return false;
    }

    $metadata = wp_get_attachment_metadata($attachment_id);
    if (!is_array($metadata)) {
        return true;
    }

    $width = isset($metadata['width']) ? (int) $metadata['width'] : 0;
    if ($width > 0 && $width < 384) {
        return false;
    }

    if ((string) get_post_meta($attachment_id, '_semigallia_preview_384', true) === semigallia_image_source_fingerprint($attachment_id)) {
        return false;
    }

    return empty($metadata['sizes']['semigallia-gallery-preview-384']['file']);
}

/**
 * Whether a blocked retry can be attempted again after checking the stored failure.
 */
function semigallia_image_explicit_retry_allowed(int $attachment_id): bool
{
    if ($attachment_id <= 0) {
        return false;
    }

    $error = semigallia_image_error($attachment_id);
    $code = isset($error['code']) && is_string($error['code']) ? $error['code'] : '';
    $file = get_attached_file($attachment_id);
    $directory = is_string($file) && $file !== '' ? dirname($file) : '';

    if (!empty($error['restore_failed']) || $code === 'restore_failed') {
        $metadata = wp_get_attachment_metadata($attachment_id);
        if (!semigallia_previous_attachment_files_available($attachment_id, is_array($metadata) ? $metadata : false)) {
            return false;
        }
        $backup_dir = semigallia_attachment_image_backup_directory($attachment_id);
        if ($backup_dir !== '' && is_dir($backup_dir) && !is_readable($backup_dir)) {
            return false;
        }

        return is_string($file) && is_file($file) && is_readable($file);
    }

    if (in_array($code, array('permission', 'unwritable_directory', 'unwritable_destination', 'backup_failed'), true)) {
        return $directory !== '' && is_dir($directory) && is_writable($directory);
    }

    return true;
}

/**
 * Whether the selected photograph already has a current optimized version.
 */
function semigallia_selected_image_already_optimized(int $attachment_id): bool
{
    if ($attachment_id <= 0) {
        return false;
    }

    $metadata = wp_get_attachment_metadata($attachment_id);
    if (!semigallia_previous_attachment_files_available($attachment_id, is_array($metadata) ? $metadata : false)) {
        return false;
    }

    if (function_exists('semigallia_hero_image_id') && $attachment_id === semigallia_hero_image_id()) {
        return semigallia_hero_encoding_is_current($attachment_id);
    }

    if (function_exists('semigallia_is_album_cover_image') && semigallia_is_album_cover_image($attachment_id)) {
        return semigallia_album_banner_encoding_is_current($attachment_id)
            && semigallia_album_banner_required_derivatives_ready($attachment_id);
    }

    return (string) get_post_meta($attachment_id, '_semigallia_variants', true) === SEMIGALLIA_IMAGE_VARIANT_VERSION
        && (
            !function_exists('semigallia_is_gallery_image')
            || !semigallia_is_gallery_image($attachment_id)
            || !semigallia_gallery_preview_384_needed($attachment_id)
        );
}

/**
 * Reoptimize one selected photograph. Public requests never call this.
 *
 * @return array{ok: bool, queued: bool, already: bool, previous_kept: bool, code: string}
 */
function semigallia_reoptimize_selected_image(int $attachment_id): array
{
    $result = array(
        'ok' => false,
        'queued' => false,
        'already' => false,
        'previous_kept' => false,
        'code' => 'failed',
        'error' => array(),
    );

    if ($attachment_id <= 0 || !wp_attachment_is_image($attachment_id)) {
        $result['code'] = 'invalid_attachment';
        $result['error'] = array(
            'code' => 'invalid_attachment',
            'attachment_id' => $attachment_id,
        );

        return $result;
    }

    if (semigallia_image_retry_blocked($attachment_id) && !semigallia_image_explicit_retry_allowed($attachment_id)) {
        $metadata = wp_get_attachment_metadata($attachment_id);
        $result['previous_kept'] = semigallia_previous_attachment_files_available($attachment_id, is_array($metadata) ? $metadata : false);
        $stored = semigallia_image_error($attachment_id);
        $result['code'] = 'retry_blocked';
        $result['error'] = $stored !== array() ? $stored : array('code' => 'retry_blocked', 'attachment_id' => $attachment_id);

        return $result;
    }

    if (get_transient('semigallia_image_lock_' . $attachment_id)) {
        $result['queued'] = true;
        $result['code'] = 'processing_lock';
        $result['error'] = array(
            'code' => 'processing_lock',
            'attachment_id' => $attachment_id,
        );

        return $result;
    }

    if (semigallia_selected_image_already_optimized($attachment_id) && !semigallia_image_retry_blocked($attachment_id)) {
        $result['ok'] = true;
        $result['already'] = true;
        $result['code'] = 'already';

        return $result;
    }

    if (function_exists('semigallia_is_album_cover_image') && semigallia_is_album_cover_image($attachment_id)) {
        delete_post_meta($attachment_id, SEMIGALLIA_ALBUM_BANNER_VARIANT_META);
    }
    if (function_exists('semigallia_hero_image_id') && $attachment_id === semigallia_hero_image_id()) {
        delete_post_meta($attachment_id, SEMIGALLIA_HERO_VARIANT_META);
    }

    $optimized = semigallia_optimize_saved_image($attachment_id, true);
    if ($optimized && semigallia_selected_image_already_optimized($attachment_id)) {
        semigallia_clear_image_failure_state($attachment_id);
        $result['ok'] = true;
        $result['code'] = 'optimized';

        return $result;
    }

    $metadata = wp_get_attachment_metadata($attachment_id);
    $stored = semigallia_image_error($attachment_id);
    $result['previous_kept'] = semigallia_previous_attachment_files_available($attachment_id, is_array($metadata) ? $metadata : false);
    $result['queued'] = (bool) get_transient('semigallia_image_lock_' . $attachment_id);
    $result['code'] = $result['queued']
        ? 'processing_lock'
        : (isset($stored['code']) && is_string($stored['code']) ? $stored['code'] : 'unknown');
    $result['error'] = $stored !== array() ? $stored : array(
        'code' => $result['code'],
        'attachment_id' => $attachment_id,
        'previous_kept' => $result['previous_kept'],
    );

    return $result;
}

/**
 * Album covers and gallery photographs that still need background processing.
 *
 * @return array<int, int>
 */
function semigallia_pending_gallery_attachment_ids(int $limit): array
{
    $ids = array();
    if ($limit <= 0 || !defined('SEMIGALLIA_ALBUM_TYPE')) {
        return $ids;
    }

    $albums = get_posts(
        array(
            'post_type' => SEMIGALLIA_ALBUM_TYPE,
            'post_status' => 'any',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'no_found_rows' => true,
        )
    );

    foreach ($albums as $album_id) {
        $cover_id = function_exists('semigallia_album_cover_id') ? semigallia_album_cover_id((int) $album_id) : 0;
        if ($cover_id > 0 && !semigallia_album_banner_encoding_is_current($cover_id) && !semigallia_image_retry_blocked($cover_id)) {
            $ids[$cover_id] = $cover_id;
        }
        if (!function_exists('semigallia_album_photo_ids')) {
            continue;
        }
        foreach (semigallia_album_photo_ids((int) $album_id) as $photo_id) {
            if (semigallia_gallery_preview_384_needed((int) $photo_id) && !semigallia_image_retry_blocked((int) $photo_id)) {
                $ids[(int) $photo_id] = (int) $photo_id;
            }
        }
        if (count($ids) >= $limit) {
            break;
        }
    }

    return array_slice(array_values($ids), 0, $limit);
}

/**
 * Generate variants that are not current yet.
 * Public page views never do this work.
 */
function semigallia_optimize_pending_images(): void
{
    if (!is_admin() || wp_installing() || wp_doing_ajax()) {
        return;
    }

    $hero_id = function_exists('semigallia_hero_image_id') ? semigallia_hero_image_id() : 0;
    if ($hero_id > 0 && !semigallia_hero_encoding_is_current($hero_id)) {
        try {
            semigallia_prepare_hero_image($hero_id, false);
        } catch (Throwable $error) {
            semigallia_image_log_exception(
                'optimize_pending_images.hero_exception',
                $error,
                semigallia_image_attachment_context($hero_id)
            );
        }
    }

    $candidates = get_posts(array(
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'post_mime_type' => array('image/jpeg', 'image/png', 'image/webp'),
        'posts_per_page' => 20,
        'fields' => 'ids',
        'no_found_rows' => true,
        'meta_query' => array(
            'relation' => 'OR',
            array(
                'key' => '_semigallia_variants',
                'compare' => 'NOT EXISTS',
            ),
            array(
                'key' => '_semigallia_variants',
                'value' => SEMIGALLIA_IMAGE_VARIANT_VERSION,
                'compare' => '!=',
            ),
        ),
    ));

    $pending = array();
    foreach ($candidates as $candidate_id) {
        $candidate_id = (int) $candidate_id;
        if ($candidate_id > 0 && !semigallia_image_retry_blocked($candidate_id)) {
            $pending[] = $candidate_id;
        }
        if (count($pending) >= 3) {
            break;
        }
    }

    $remaining = 3 - count($pending);
    if ($remaining > 0) {
        foreach (semigallia_pending_gallery_attachment_ids($remaining) as $gallery_id) {
            if (!in_array($gallery_id, $pending, true)) {
                $pending[] = $gallery_id;
            }
        }
    }

    foreach ($pending as $attachment_id) {
        try {
            semigallia_optimize_saved_image((int) $attachment_id, false);
        } catch (Throwable $error) {
            semigallia_image_log_exception(
                'optimize_pending_images.exception',
                $error,
                semigallia_image_attachment_context((int) $attachment_id)
            );
            semigallia_store_image_error(
                (int) $attachment_id,
                array(
                    'kind' => 'optimize',
                    'code' => 'unknown',
                    'detail' => $error->getMessage(),
                )
            );
            set_transient('semigallia_image_failed_' . (int) $attachment_id, 'failed', 12 * HOUR_IN_SECONDS);
        }
    }
}
add_action('init', 'semigallia_optimize_pending_images', 30);

/**
 * The current hero photograph gets its WebP files in the administration area.
 * A public page never starts this work.
 */
function semigallia_ensure_hero_mobile_sizes(): void
{
    if (!is_admin() || wp_doing_ajax()) {
        return;
    }

    $hero_id = semigallia_hero_image_id();
    if ($hero_id <= 0) {
        return;
    }

    $stamp = $hero_id . ':' . SEMIGALLIA_IMAGE_VARIANT_VERSION . ':' . semigallia_hero_variant_version();
    if (get_option('semigallia_hero_sizes_ready') === $stamp && semigallia_hero_variants_ready($hero_id)) {
        return;
    }

    if (get_transient('semigallia_hero_webp_failed_' . $hero_id) && !semigallia_image_source_changed($hero_id)) {
        return;
    }

    if (semigallia_prepare_hero_image($hero_id, false)) {
        update_option('semigallia_hero_sizes_ready', $stamp, false);
    }
}
add_action('admin_init', 'semigallia_ensure_hero_mobile_sizes');

require_once __DIR__ . '/image-errors.php';
