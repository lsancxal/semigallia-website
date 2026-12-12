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
    add_image_size('semigallia-hero-480', 480, 0, false);
    add_image_size('semigallia-hero-640', 640, 0, false);
    add_image_size('semigallia-hero-768', 768, 0, false);
    add_image_size('semigallia-hero-1280', 1280, 0, false);
    add_image_size('semigallia-hero-1920', 1920, 0, false);
    add_image_size('semigallia-member-360', 360, 480, true);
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
 * Write a WebP beside a JPEG or PNG subsize when it is smaller.
 * An existing WebP file is left unchanged. The source file is left for the caller.
 */
function semigallia_write_webp_variant(string $path): ?string
{
    if (!is_file($path)) {
        return null;
    }

    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if ($extension === 'webp') {
        return basename($path);
    }

    if (!semigallia_can_make_webp() || !in_array($extension, array('jpg', 'jpeg', 'png'), true)) {
        return null;
    }

    $editor = wp_get_image_editor($path);
    if (is_wp_error($editor)) {
        error_log('Semigallia WebP: ' . $editor->get_error_message() . ' (' . basename($path) . ')');

        return null;
    }

    $editor->set_quality(semigallia_webp_quality());
    $target = substr($path, 0, -strlen($extension)) . 'webp';
    if (is_file($target)) {
        $existing = getimagesize($target);
        if (is_array($existing) && ($existing['mime'] ?? '') === 'image/webp') {
            return basename($target);
        }
        unlink($target);
    }

    $saved = $editor->save($target, 'image/webp');
    if (is_wp_error($saved) || !is_file($target)) {
        if (is_wp_error($saved)) {
            error_log('Semigallia WebP: ' . $saved->get_error_message() . ' (' . basename($path) . ')');
        }
        if (is_file($target)) {
            unlink($target);
        }

        return null;
    }

    $info = getimagesize($target);
    if (!is_array($info) || ($info['mime'] ?? '') !== 'image/webp' || (int) $info[0] < 1 || (int) $info[1] < 1) {
        unlink($target);
        error_log('Semigallia WebP: ' . basename($target) . ' is not a usable image.');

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
            $replacement = preg_replace('/\.(jpe?g|png)$/i', '.webp', $path);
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
        unset(
            $sizes['semigallia-hero-480'],
            $sizes['semigallia-hero-640'],
            $sizes['semigallia-hero-768'],
            $sizes['semigallia-hero-1280'],
            $sizes['semigallia-hero-1920']
        );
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
        if (!is_array($size) || empty($size['file']) || !is_string($size['file'])) {
            return false;
        }
        if (!str_ends_with(strtolower($size['file']), '.webp') || !is_file($directory . '/' . $size['file'])) {
            return false;
        }
    }

    return true;
}

/**
 * Create missing hero WebP files. Existing valid files are not rebuilt.
 */
function semigallia_prepare_hero_image(int $attachment_id): bool
{
    if ($attachment_id <= 0 || !wp_attachment_is_image($attachment_id)) {
        return false;
    }

    if (semigallia_hero_variants_ready($attachment_id)) {
        delete_transient('semigallia_hero_webp_failed_' . $attachment_id);

        return true;
    }

    if (get_transient('semigallia_hero_webp_failed_' . $attachment_id)) {
        return false;
    }

    if (!semigallia_can_make_webp()) {
        error_log('Semigallia WebP: this PHP build cannot encode WebP.');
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
        $converted = semigallia_convert_subsizes_to_webp($metadata, $attachment_id);
        wp_update_attachment_metadata($attachment_id, $converted);
    } else {
        delete_post_meta($attachment_id, '_semigallia_variants');
        semigallia_optimize_attachment($attachment_id);
    }

    if (semigallia_hero_variants_ready($attachment_id)) {
        delete_transient('semigallia_hero_webp_failed_' . $attachment_id);

        return true;
    }

    error_log('Semigallia WebP: hero variants were not created for attachment ' . $attachment_id . '.');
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
    if (!is_admin() || wp_doing_ajax() || !function_exists('semigallia_hero_image_id')) {
        return;
    }

    $hero_id = semigallia_hero_image_id();
    if ($hero_id <= 0) {
        return;
    }

    semigallia_prepare_hero_image($hero_id);
}
add_action('admin_init', 'semigallia_ensure_hero_mobile_sizes');

/**
 * Lightweight header, loader, and error-page logo. The original logo.png is kept.
 */
function semigallia_write_logo_variants(): void
{
    $source = get_theme_file_path('/assets/images/logo.png');
    $directory = get_theme_file_path('/assets/images');
    if (!is_string($source) || !is_readable($source) || !is_string($directory)) {
        return;
    }

    $source_time = (int) filemtime($source);
    foreach (array(80, 160, 320) as $width) {
        $webp = $directory . '/logo-' . $width . '.webp';
        $png = $directory . '/logo-' . $width . '.png';
        $webp_ready = is_file($webp) && filemtime($webp) >= $source_time;
        $png_ready = $width !== 320 || (is_file($png) && filemtime($png) >= $source_time);
        if ($webp_ready && $png_ready) {
            continue;
        }

        $editor = wp_get_image_editor($source);
        if (is_wp_error($editor)) {
            return;
        }

        $size = $editor->get_size();
        $longest = max((int) ($size['width'] ?? 0), (int) ($size['height'] ?? 0));
        if ($longest > $width) {
            $editor->resize($width, $width, false);
        }
        $editor->set_quality(90);

        if ($width === 320) {
            $png_saved = $editor->save($png, 'image/png');
            if (is_wp_error($png_saved) || !is_file($png)) {
                continue;
            }
            $editor = wp_get_image_editor($png);
            if (is_wp_error($editor)) {
                continue;
            }
            $editor->set_quality(90);
        }

        if (!semigallia_can_make_webp()) {
            continue;
        }

        $saved = $editor->save($webp, 'image/webp');
        if (is_wp_error($saved) || !is_file($webp)) {
            continue;
        }

        if ($width === 320 && filesize($webp) >= filesize($png)) {
            unlink($webp);
        }
    }
}
add_action('init', 'semigallia_write_logo_variants', 30);

/**
 * Theme photographs that are served as WebP. The source file is kept.
 *
 * @return array<string, string>
 */
function semigallia_static_photo_variants(): array
{
    return array(
        'hero.png' => 'hero.webp',
        'brooch-v2.png' => 'brooch-v2.webp',
        'brooch-texture.png' => 'brooch-texture.webp',
    );
}

/**
 * The texture file was stored as PNG bytes under a WebP name.
 * Keep those bytes as a PNG so the optimized file can replace the public name.
 */
function semigallia_restore_mislabeled_texture(): void
{
    $directory = get_theme_file_path('/assets/images');
    if (!is_string($directory)) {
        return;
    }

    $labeled = $directory . '/brooch-texture.webp';
    $png = $directory . '/brooch-texture.png';
    if (!is_file($labeled) || is_file($png)) {
        return;
    }

    $magic = file_get_contents($labeled, false, null, 0, 8);
    if ($magic !== "\x89PNG\r\n\x1a\n") {
        return;
    }

    rename($labeled, $png);
}

/**
 * Write same-size WebP copies of the static photographs used on the homepage.
 * Sources are not resized or replaced.
 */
function semigallia_write_static_photo_variants(): void
{
    semigallia_restore_mislabeled_texture();
    if (!semigallia_can_make_webp()) {
        return;
    }

    $directory = get_theme_file_path('/assets/images');
    if (!is_string($directory)) {
        return;
    }

    foreach (semigallia_static_photo_variants() as $source_name => $target_name) {
        $source = $directory . '/' . $source_name;
        $target = $directory . '/' . $target_name;
        if (!is_file($source)) {
            continue;
        }
        if (is_file($target) && filemtime($target) >= filemtime($source) && filesize($target) < filesize($source)) {
            continue;
        }

        $editor = wp_get_image_editor($source);
        if (is_wp_error($editor)) {
            continue;
        }

        $editor->set_quality(85);
        $saved = $editor->save($target, 'image/webp');
        if (is_wp_error($saved) || !is_file($target)) {
            continue;
        }

        if (filesize($target) >= (int) (filesize($source) * 0.95)) {
            unlink($target);
        }
    }
}
add_action('init', 'semigallia_write_static_photo_variants', 30);

/**
 * Repeating linen grain. The PNG source stays; WebP is used only when smaller.
 */
function semigallia_write_linen_grain(): void
{
    $directory = get_theme_file_path('/assets/images');
    if (!is_string($directory) || !semigallia_can_make_webp()) {
        return;
    }

    $source = $directory . '/linen-grain.png';
    $target = $directory . '/linen-grain.webp';
    $checked = $directory . '/linen-grain.webp.checked';
    if (!is_file($source)) {
        return;
    }
    if (is_file($checked) && filemtime($checked) >= filemtime($source)) {
        return;
    }
    if (is_file($target) && filemtime($target) >= filemtime($source) && filesize($target) < filesize($source)) {
        return;
    }

    $editor = wp_get_image_editor($source);
    if (is_wp_error($editor)) {
        return;
    }

    $editor->set_quality(90);
    $saved = $editor->save($target, 'image/webp');
    if (is_wp_error($saved) || !is_file($target)) {
        return;
    }

    if (filesize($target) >= (int) (filesize($source) * 0.95)) {
        unlink($target);
    }
    touch($checked);
}
add_action('init', 'semigallia_write_linen_grain', 30);

/**
 * Public URL for a theme photograph. WebP is used when the variant exists.
 */
function semigallia_theme_photo_uri(string $source_name): string
{
    $directory = get_theme_file_path('/assets/images');
    $variants = semigallia_static_photo_variants();
    $file = $source_name;
    $path = is_string($directory) ? $directory . '/' . $source_name : '';
    if (isset($variants[$source_name]) && is_string($directory)) {
        $webp = $directory . '/' . $variants[$source_name];
        if (is_file($webp)) {
            $file = $variants[$source_name];
            $path = $webp;
        }
    }

    $uri = get_template_directory_uri() . '/assets/images/' . $file;
    if ($path !== '' && is_file($path)) {
        $uri .= '?ver=' . (string) filemtime($path);
    }

    return $uri;
}
