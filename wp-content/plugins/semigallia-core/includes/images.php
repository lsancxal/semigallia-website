<?php
/**
 * Responsive image sizes and WebP variants for uploaded photographs.
 *
 * Originals stay in the media library. Intermediate files are created by
 * WordPress image editors. A failed variant is skipped and the upload continues.
 */

if (!defined('ABSPATH')) {
    exit;
}

const SEMIGALLIA_IMAGE_VARIANT_VERSION = '2';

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
        array('stage' => $stage),
        semigallia_image_runtime_context(),
        $context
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
}
add_action('after_setup_theme', 'semigallia_register_image_sizes', 5);

/**
 * Lossy WebP quality for generated variants. 1–100.
 */
function semigallia_webp_quality(): int
{
    $quality = (int) apply_filters('semigallia_webp_quality', 82);

    return max(1, min(100, $quality));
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
 * Write a WebP beside a JPEG or PNG subsize when it is smaller.
 * An existing WebP file is left unchanged. The source file is left for the caller.
 * Transparent images keep a higher quality, and the original format stays when
 * the WebP loses the alpha channel.
 */
function semigallia_write_webp_variant(string $path, int $attachment_id = 0): ?string
{
    $base_context = array_merge(
        array('attachment_id' => $attachment_id),
        semigallia_image_file_context($path)
    );

    if (!is_file($path)) {
        semigallia_image_log('write_webp_variant.missing_source', $base_context, true);

        return null;
    }

    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if ($extension === 'webp') {
        semigallia_image_log('write_webp_variant.already_webp', $base_context);

        return basename($path);
    }

    if (!semigallia_can_make_webp() || !in_array($extension, array('jpg', 'jpeg', 'png'), true)) {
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

        return null;
    }

    $editor = wp_get_image_editor($path);
    if (is_wp_error($editor)) {
        error_log('Semigallia WebP: ' . $editor->get_error_message() . ' (' . basename($path) . ')');
        semigallia_image_log(
            'write_webp_variant.editor',
            array_merge($base_context, semigallia_image_error_context($editor)),
            true
        );

        return null;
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
    $quality = $transparent ? max(semigallia_webp_quality(), 90) : semigallia_webp_quality();
    $editor->set_quality($quality);
    $target = substr($path, 0, -strlen($extension)) . 'webp';
    $target_context = array_merge(
        $editor_context,
        array(
            'quality' => $quality,
            'transparent' => $transparent,
            'output_filename' => basename($target),
            'output_exists_before' => is_file($target),
            'output_size_before' => is_file($target) ? (int) filesize($target) : 0,
        )
    );
    if (is_file($target)) {
        $existing = getimagesize($target);
        if (is_array($existing) && ($existing['mime'] ?? '') === 'image/webp') {
            semigallia_image_log(
                'write_webp_variant.reuse_existing',
                array_merge($target_context, semigallia_image_file_context($target))
            );

            return basename($target);
        }
        unlink($target);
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
            unlink($target);
        }

        return null;
    }

    $info = getimagesize($target);
    if (!is_array($info) || ($info['mime'] ?? '') !== 'image/webp' || (int) $info[0] < 1 || (int) $info[1] < 1) {
        unlink($target);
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

        return null;
    }

    if ($transparent && !semigallia_image_has_transparency($target)) {
        unlink($target);
        error_log('Semigallia WebP: ' . basename($target) . ' lost transparency.');
        semigallia_image_log('write_webp_variant.lost_transparency', $target_context, true);

        return null;
    }

    $source_size = (int) filesize($path);
    $output_size = (int) filesize($target);
    $size_limit = (int) ($source_size * 0.95);
    if ($output_size >= $size_limit) {
        unlink($target);
        semigallia_image_log(
            'write_webp_variant.not_smaller',
            array_merge(
                $target_context,
                array(
                    'source_size' => $source_size,
                    'output_size' => $output_size,
                    'size_limit' => $size_limit,
                    'output_width' => (int) $info[0],
                    'output_height' => (int) $info[1],
                )
            ),
            true
        );

        return null;
    }

    semigallia_image_log(
        'write_webp_variant.saved',
        array_merge(
            $target_context,
            array(
                'source_size' => $source_size,
                'output_size' => $output_size,
                'output_width' => (int) $info[0],
                'output_height' => (int) $info[1],
            )
        )
    );

    return basename($target);
}

/**
 * Point subsize metadata at a smaller WebP file. The uploaded original is not changed.
 *
 * @param array<string, mixed> $metadata
 * @return array<string, mixed>
 */
function semigallia_convert_subsizes_to_webp(array $metadata, int $attachment_id): array
{
    if ($attachment_id <= 0 || empty($metadata['sizes']) || !is_array($metadata['sizes'])) {
        semigallia_image_log(
            'convert_subsizes.no_sizes',
            array(
                'attachment_id' => $attachment_id,
                'has_sizes' => !empty($metadata['sizes']) && is_array($metadata['sizes']),
            ),
            $attachment_id > 0
        );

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
    semigallia_image_log(
        'convert_subsizes.start',
        array_merge(
            semigallia_image_attachment_context($attachment_id),
            array('directory_writable' => is_dir($directory) && is_writable($directory))
        )
    );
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
            if (is_string($replacement) && is_file($replacement)) {
                $metadata['sizes'][$name]['file'] = basename($replacement);
                $metadata['sizes'][$name]['mime-type'] = 'image/webp';
                semigallia_image_log(
                    'convert_subsizes.reuse_webp_file',
                    array_merge($size_context, semigallia_image_file_context($replacement))
                );
            } else {
                semigallia_image_log(
                    'convert_subsizes.missing_subsize',
                    array_merge($size_context, semigallia_image_file_context($path)),
                    true
                );
            }
            continue;
        }
        $webp = semigallia_write_webp_variant($path, $attachment_id);
        if ($webp === null) {
            semigallia_image_log(
                'convert_subsizes.variant_failed',
                array_merge($size_context, semigallia_image_file_context($path))
            );
            continue;
        }
        if (is_file($path) && basename($path) !== $webp) {
            unlink($path);
        }
        $metadata['sizes'][$name]['file'] = $webp;
        $metadata['sizes'][$name]['mime-type'] = 'image/webp';
        semigallia_image_log(
            'convert_subsizes.variant_ready',
            array_merge(
                $size_context,
                array(
                    'output_filename' => $webp,
                    'output_exists' => is_file($directory . '/' . $webp),
                    'output_size' => is_file($directory . '/' . $webp) ? (int) filesize($directory . '/' . $webp) : 0,
                )
            )
        );
    }

    return $metadata;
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
 * Optimize one saved photograph. A failed conversion does not block the save.
 */
function semigallia_optimize_saved_image(int $attachment_id): void
{
    if ($attachment_id <= 0) {
        return;
    }

    try {
        semigallia_optimize_attachment($attachment_id);
    } catch (Throwable $error) {
        semigallia_image_log_exception(
            'optimize_saved_image.exception',
            $error,
            semigallia_image_attachment_context($attachment_id)
        );
        update_post_meta($attachment_id, '_semigallia_variants', SEMIGALLIA_IMAGE_VARIANT_VERSION);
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

    if ((string) get_post_meta($attachment_id, '_semigallia_variants', true) === SEMIGALLIA_IMAGE_VARIANT_VERSION) {
        semigallia_image_log('optimize_attachment.already_current', $context);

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

        return false;
    }

    if (str_ends_with(strtolower($file), '.webp') && !empty($metadata['original_image'])) {
        $restored = dirname($file) . '/' . $metadata['original_image'];
        if (is_file($restored)) {
            update_attached_file($attachment_id, $restored);
            $filetype = wp_check_filetype($restored);
            if (!empty($filetype['type'])) {
                wp_update_post(array(
                    'ID' => $attachment_id,
                    'post_mime_type' => $filetype['type'],
                ));
            }
            $file = $restored;
            $metadata['file'] = _wp_relative_upload_path($restored);
            unset($metadata['original_image']);
        }
    }

    $directory = dirname($file);
    $previous_files = array();
    if (isset($metadata['sizes']) && is_array($metadata['sizes'])) {
        foreach ($metadata['sizes'] as $size) {
            if (empty($size['file'])) {
                continue;
            }
            $previous_files[] = $directory . '/' . $size['file'];
        }
    }

    $stored = $metadata;
    $metadata['sizes'] = array();
    wp_update_attachment_metadata($attachment_id, $metadata);

    require_once ABSPATH . 'wp-admin/includes/image.php';
    semigallia_image_log(
        'optimize_attachment.create_subsizes',
        array_merge(
            semigallia_image_attachment_context($attachment_id),
            semigallia_image_file_context($file),
            array(
                'requested_hero_widths' => ($attachment_id === semigallia_hero_image_id()) ? semigallia_hero_variant_widths() : array(),
            )
        )
    );
    $created = wp_create_image_subsizes($file, $attachment_id);
    if (is_wp_error($created) || !is_array($created)) {
        if (is_wp_error($created)) {
            error_log('Semigallia WebP: ' . $created->get_error_message() . ' (attachment ' . $attachment_id . ')');
        } else {
            error_log('Semigallia WebP: image subsizes were not created for attachment ' . $attachment_id . '.');
        }
        semigallia_image_log(
            'optimize_attachment.subsizes_failed',
            array_merge(
                semigallia_image_attachment_context($attachment_id),
                is_wp_error($created) ? semigallia_image_error_context($created) : array('created_type' => gettype($created))
            ),
            true
        );
        wp_update_attachment_metadata($attachment_id, $stored);
        update_post_meta($attachment_id, '_semigallia_variants', SEMIGALLIA_IMAGE_VARIANT_VERSION);

        return false;
    }

    $created_sizes = array();
    if (isset($created['sizes']) && is_array($created['sizes'])) {
        foreach ($created['sizes'] as $name => $size) {
            if (!is_string($name) || !is_array($size)) {
                continue;
            }
            $created_sizes[$name] = array(
                'file' => isset($size['file']) && is_string($size['file']) ? $size['file'] : '',
                'width' => isset($size['width']) ? (int) $size['width'] : 0,
                'height' => isset($size['height']) ? (int) $size['height'] : 0,
                'mime_type' => isset($size['mime-type']) && is_string($size['mime-type']) ? $size['mime-type'] : '',
            );
        }
    }
    semigallia_image_log(
        'optimize_attachment.subsizes_created',
        array_merge(
            semigallia_image_attachment_context($attachment_id),
            array('created_sizes' => $created_sizes)
        )
    );

    $created = semigallia_convert_subsizes_to_webp($created, $attachment_id);
    wp_update_attachment_metadata($attachment_id, $created);

    $current = wp_get_attachment_metadata($attachment_id);
    $new_files = array();
    if (is_array($current) && isset($current['sizes']) && is_array($current['sizes'])) {
        foreach ($current['sizes'] as $size) {
            if (empty($size['file'])) {
                continue;
            }
            $new_files[] = $directory . '/' . $size['file'];
        }
    }

    update_post_meta($attachment_id, '_semigallia_variants', SEMIGALLIA_IMAGE_VARIANT_VERSION);
    semigallia_image_log(
        'optimize_attachment.done',
        semigallia_image_attachment_context($attachment_id)
    );
    $keep = array_merge($new_files, array($file));
    if (!empty($stored['original_image'])) {
        $keep[] = $directory . '/' . $stored['original_image'];
    }
    if (is_array($current) && !empty($current['original_image'])) {
        $keep[] = $directory . '/' . $current['original_image'];
    }
    foreach ($previous_files as $path) {
        if (!in_array($path, $keep, true) && is_file($path)) {
            unlink($path);
        }
    }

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
 * The hero sizes exist as WebP files, so another save does not rebuild them.
 */
function semigallia_hero_variants_ready(int $attachment_id): bool
{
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
    foreach (semigallia_hero_variant_widths() as $target) {
        if ($width > 0 && $width < $target) {
            continue;
        }
        $size = $sizes['semigallia-hero-' . $target] ?? null;
        $size_file = is_array($size) && isset($size['file']) && is_string($size['file']) ? $size['file'] : '';
        $size_path = $size_file !== '' ? $directory . '/' . $size_file : '';
        if (!is_array($size) || $size_file === '') {
            semigallia_image_log(
                'hero_variants_ready.missing_size',
                array_merge(
                    semigallia_image_attachment_context($attachment_id),
                    array(
                        'requested_width' => $target,
                        'metadata_width' => $width,
                        'size_name' => 'semigallia-hero-' . $target,
                    )
                )
            );

            return false;
        }
        if (!str_ends_with(strtolower($size_file), '.webp') || !is_file($size_path)) {
            semigallia_image_log(
                'hero_variants_ready.not_webp',
                array_merge(
                    semigallia_image_attachment_context($attachment_id),
                    array(
                        'requested_width' => $target,
                        'requested_height' => isset($size['height']) ? (int) $size['height'] : 0,
                        'size_name' => 'semigallia-hero-' . $target,
                        'size_file' => $size_file,
                        'size_mime_type' => isset($size['mime-type']) && is_string($size['mime-type']) ? $size['mime-type'] : '',
                    ),
                    $size_path !== '' ? semigallia_image_file_context($size_path) : array()
                )
            );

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
 * Create missing hero WebP files. Existing valid files are not rebuilt.
 */
function semigallia_prepare_hero_image(int $attachment_id): bool
{
    $context = semigallia_image_attachment_context($attachment_id);
    semigallia_image_log('prepare_hero_image.start', $context);

    if ($attachment_id <= 0 || !wp_attachment_is_image($attachment_id)) {
        semigallia_image_log('prepare_hero_image.not_image', $context, true);

        return false;
    }

    if (semigallia_hero_variants_ready($attachment_id)) {
        delete_transient('semigallia_hero_webp_failed_' . $attachment_id);
        semigallia_image_log('prepare_hero_image.already_ready', $context);

        return true;
    }

    $failed_transient = get_transient('semigallia_hero_webp_failed_' . $attachment_id);
    if ($failed_transient) {
        if (!semigallia_image_debug_enabled()) {
            return false;
        }
        semigallia_image_log(
            'prepare_hero_image.retry_after_failure',
            array_merge(
                $context,
                array('failed_transient' => is_string($failed_transient) ? $failed_transient : 'set')
            ),
            true
        );
    }

    if (!semigallia_can_make_webp()) {
        error_log('Semigallia WebP: this PHP build cannot encode WebP.');
        semigallia_image_log('prepare_hero_image.webp_unsupported', $context, true);
        set_transient('semigallia_hero_webp_failed_' . $attachment_id, 'unsupported', 12 * HOUR_IN_SECONDS);

        return false;
    }

    $metadata = wp_get_attachment_metadata($attachment_id);
    $sizes = is_array($metadata) && isset($metadata['sizes']) && is_array($metadata['sizes']) ? $metadata['sizes'] : array();
    $width = is_array($metadata) && isset($metadata['width']) ? (int) $metadata['width'] : 0;
    $complete = true;
    foreach (semigallia_hero_variant_widths() as $target) {
        if ($width > 0 && $width < $target) {
            continue;
        }
        if (!isset($sizes['semigallia-hero-' . $target])) {
            $complete = false;
            break;
        }
    }

    if ($complete && is_array($metadata)) {
        semigallia_image_log(
            'prepare_hero_image.convert_existing',
            array_merge($context, array('metadata_width' => $width, 'hero_sizes_complete' => true))
        );
        $converted = semigallia_convert_subsizes_to_webp($metadata, $attachment_id);
        wp_update_attachment_metadata($attachment_id, $converted);
    } else {
        semigallia_image_log(
            'prepare_hero_image.rebuild',
            array_merge($context, array('metadata_width' => $width, 'hero_sizes_complete' => false))
        );
        delete_post_meta($attachment_id, '_semigallia_variants');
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
        semigallia_image_log('prepare_hero_image.ready', semigallia_image_attachment_context($attachment_id));

        return true;
    }

    error_log('Semigallia WebP: hero variants were not created for attachment ' . $attachment_id . '.');
    semigallia_image_log(
        'prepare_hero_image.failed',
        semigallia_image_attachment_context($attachment_id),
        true
    );
    set_transient('semigallia_hero_webp_failed_' . $attachment_id, 'failed', 12 * HOUR_IN_SECONDS);

    return false;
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

    $pending = get_posts(array(
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'post_mime_type' => array('image/jpeg', 'image/png', 'image/webp'),
        'posts_per_page' => 3,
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

    foreach ($pending as $attachment_id) {
        try {
            semigallia_optimize_attachment((int) $attachment_id);
        } catch (Throwable $error) {
            semigallia_image_log_exception(
                'optimize_pending_images.exception',
                $error,
                semigallia_image_attachment_context((int) $attachment_id)
            );
            update_post_meta((int) $attachment_id, '_semigallia_variants', SEMIGALLIA_IMAGE_VARIANT_VERSION);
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

    $stamp = $hero_id . ':' . SEMIGALLIA_IMAGE_VARIANT_VERSION;
    if (get_option('semigallia_hero_sizes_ready') === $stamp && semigallia_hero_variants_ready($hero_id)) {
        return;
    }

    if (semigallia_prepare_hero_image($hero_id)) {
        update_option('semigallia_hero_sizes_ready', $stamp, false);
    }
}
add_action('admin_init', 'semigallia_ensure_hero_mobile_sizes');
