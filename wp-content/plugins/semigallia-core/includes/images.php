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
 * WordPress can write WebP with the active image editor.
 */
function semigallia_can_make_webp(): bool
{
    return wp_image_editor_supports(array('mime_type' => 'image/webp'));
}

/**
 * Layout-sized variants. Hero widths follow the full-bleed photograph.
 * Member sizes follow the 360px card at 1x and the existing 640px crop at 2x.
 */
function semigallia_register_image_sizes(): void
{
    add_image_size('semigallia-hero-768', 768, 0, false);
    add_image_size('semigallia-hero-1280', 1280, 0, false);
    add_image_size('semigallia-hero-1920', 1920, 0, false);
    add_image_size('semigallia-member-360', 360, 480, true);
}
add_action('after_setup_theme', 'semigallia_register_image_sizes', 5);

/**
 * Write a WebP next to a JPEG subsize when it is meaningfully smaller.
 * The source file is left in place for the caller.
 */
function semigallia_write_webp_variant(string $path): ?string
{
    if (!semigallia_can_make_webp() || !is_file($path)) {
        return null;
    }

    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if (!in_array($extension, array('jpg', 'jpeg'), true)) {
        return null;
    }

    $editor = wp_get_image_editor($path);
    if (is_wp_error($editor)) {
        return null;
    }

    $editor->set_quality(82);
    $target = substr($path, 0, -strlen($extension)) . 'webp';
    $saved = $editor->save($target, 'image/webp');
    if (is_wp_error($saved) || !is_file($target)) {
        return null;
    }

    if (filesize($target) >= (int) (filesize($path) * 0.95)) {
        unlink($target);

        return null;
    }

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
        return $metadata;
    }

    $file = get_attached_file($attachment_id);
    if (!is_string($file)) {
        return $metadata;
    }

    $directory = dirname($file);
    foreach ($metadata['sizes'] as $name => $size) {
        if (empty($size['file']) || !is_string($size['file'])) {
            continue;
        }
        $path = $directory . '/' . $size['file'];
        if (!is_file($path)) {
            $replacement = preg_replace('/\.(jpe?g)$/i', '.webp', $path);
            if (is_string($replacement) && is_file($replacement)) {
                $metadata['sizes'][$name]['file'] = basename($replacement);
                $metadata['sizes'][$name]['mime-type'] = 'image/webp';
            }
            continue;
        }
        $webp = semigallia_write_webp_variant($path);
        if ($webp === null) {
            continue;
        }
        if (is_file($path) && basename($path) !== $webp) {
            unlink($path);
        }
        $metadata['sizes'][$name]['file'] = $webp;
        $metadata['sizes'][$name]['mime-type'] = 'image/webp';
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

    $hero_id = function_exists('semigallia_hero_image_id') ? semigallia_hero_image_id() : 0;
    if ($attachment_id === $hero_id && $hero_id > 0) {
        unset($sizes['semigallia-member'], $sizes['semigallia-member-360']);
    } else {
        unset($sizes['semigallia-hero-768'], $sizes['semigallia-hero-1280'], $sizes['semigallia-hero-1920']);
    }

    return $sizes;
}
add_filter('intermediate_image_sizes_advanced', 'semigallia_limit_image_sizes', 10, 3);

/**
 * Keep srcset candidates within the widest size the layout uses.
 */
function semigallia_max_image_width(): int
{
    return 1920;
}
add_filter('max_srcset_image_width', 'semigallia_max_image_width');

/**
 * Create missing variants for one attachment. Existing matching files are left alone.
 */
function semigallia_optimize_attachment(int $attachment_id): bool
{
    if ($attachment_id <= 0 || !wp_attachment_is_image($attachment_id)) {
        return false;
    }

    $mime = (string) get_post_mime_type($attachment_id);
    if (!in_array($mime, array('image/jpeg', 'image/png', 'image/webp'), true)) {
        return false;
    }

    if ((string) get_post_meta($attachment_id, '_semigallia_variants', true) === SEMIGALLIA_IMAGE_VARIANT_VERSION) {
        return false;
    }

    $file = get_attached_file($attachment_id);
    $metadata = wp_get_attachment_metadata($attachment_id);
    if (!is_string($file) || !is_file($file) || !is_array($metadata)) {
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
    $created = wp_create_image_subsizes($file, $attachment_id);
    if (is_wp_error($created) || !is_array($created)) {
        wp_update_attachment_metadata($attachment_id, $stored);
        update_post_meta($attachment_id, '_semigallia_variants', SEMIGALLIA_IMAGE_VARIANT_VERSION);

        return false;
    }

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
 * Generate variants that are not current yet. A few attachments per request
 * keeps a large library from stalling the first page view.
 */
function semigallia_optimize_pending_images(): void
{
    if (wp_installing() || wp_doing_ajax()) {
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
            update_post_meta((int) $attachment_id, '_semigallia_variants', SEMIGALLIA_IMAGE_VARIANT_VERSION);
        }
    }
}
add_action('init', 'semigallia_optimize_pending_images', 30);

/**
 * Lightweight header, loader, and error-page logo. The original logo.png is kept.
 */
function semigallia_write_logo_variants(): void
{
    $source = get_theme_file_path('/assets/images/logo.png');
    $png = get_theme_file_path('/assets/images/logo-320.png');
    $webp = get_theme_file_path('/assets/images/logo-320.webp');
    if (!is_string($source) || !is_readable($source) || !is_string($png) || !is_string($webp)) {
        return;
    }

    $source_time = (int) filemtime($source);
    if (is_file($png) && is_file($webp) && filemtime($png) >= $source_time && filemtime($webp) >= $source_time) {
        return;
    }

    $editor = wp_get_image_editor($source);
    if (is_wp_error($editor)) {
        return;
    }

    $size = $editor->get_size();
    $longest = max((int) ($size['width'] ?? 0), (int) ($size['height'] ?? 0));
    if ($longest > 320) {
        $editor->resize(320, 320, false);
    }
    $editor->set_quality(90);

    $png_saved = $editor->save($png, 'image/png');
    if (is_wp_error($png_saved)) {
        return;
    }

    if (!semigallia_can_make_webp()) {
        return;
    }

    $webp_editor = wp_get_image_editor($png);
    if (is_wp_error($webp_editor)) {
        return;
    }
    $webp_editor->set_quality(90);
    $webp_saved = $webp_editor->save($webp, 'image/webp');
    if (is_wp_error($webp_saved) || !is_file($webp)) {
        return;
    }

    if (filesize($webp) >= filesize($png)) {
        unlink($webp);
    }
}
add_action('init', 'semigallia_write_logo_variants', 30);
