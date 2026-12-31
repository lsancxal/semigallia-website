<?php
/**
 * Theme logo, linen, and photograph variants written beside the source files.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * WordPress can write WebP when the club plugin image helper is available.
 */
function semigallia_theme_can_make_webp(): bool
{
    return semigallia_can_make_webp();
}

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
    foreach (semigallia_logo_variant_widths() as $width) {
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

        if (!semigallia_theme_can_make_webp()) {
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

/**
 * Theme photographs and logo variants are written in the administration area.
 * A public page never starts this work.
 */
function semigallia_prepare_theme_images(): void
{
    semigallia_write_logo_variants();
    semigallia_write_static_photo_variants();
    semigallia_write_linen_grain();
}

/**
 * Keep public requests away from theme image generation.
 */
function semigallia_prepare_theme_images_in_admin(): void
{
    if (!is_admin() || wp_doing_ajax()) {
        return;
    }

    semigallia_prepare_theme_images();
}
add_action('admin_init', 'semigallia_prepare_theme_images_in_admin');
add_action('after_switch_theme', 'semigallia_prepare_theme_images');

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
    if (!semigallia_theme_can_make_webp()) {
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

/**
 * Write a lossless WebP. Lossy encoding made this grain larger than the PNG.
 */
function semigallia_write_lossless_webp(string $source, string $target): bool
{
    if (!is_file($source) || !function_exists('imagecreatefromstring') || !function_exists('imagewebp')) {
        return false;
    }

    $bytes = file_get_contents($source);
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

    $quality = defined('IMG_WEBP_LOSSLESS') ? IMG_WEBP_LOSSLESS : 100;
    $saved = imagewebp($image, $target, $quality);
    imagedestroy($image);

    return $saved && is_file($target);
}

/**
 * Repeating linen grain. The PNG source stays; WebP is used only when smaller.
 */
function semigallia_write_linen_grain(): void
{
    $directory = get_theme_file_path('/assets/images');
    if (!is_string($directory) || !semigallia_theme_can_make_webp()) {
        return;
    }

    $source = $directory . '/linen-grain.png';
    $target = $directory . '/linen-grain.webp';
    $checked = $directory . '/linen-grain.webp.checked';
    if (!is_file($source)) {
        return;
    }
    if (is_file($target) && filemtime($target) >= filemtime($source) && filesize($target) < filesize($source)) {
        touch($checked);
        return;
    }
    if (is_file($checked) && filemtime($checked) >= filemtime($source) && !is_file($target)) {
        return;
    }

    if (!semigallia_write_lossless_webp($source, $target)) {
        $editor = wp_get_image_editor($source);
        if (is_wp_error($editor)) {
            return;
        }

        $editor->set_quality(90);
        $saved = $editor->save($target, 'image/webp');
        if (is_wp_error($saved) || !is_file($target)) {
            return;
        }
    }

    if (filesize($target) >= (int) (filesize($source) * 0.95)) {
        unlink($target);
    }
    touch($checked);
}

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

/**
 * Pixel size of the theme photograph that semigallia_theme_photo_uri() serves.
 *
 * @return array{width: int, height: int}|null
 */
function semigallia_theme_photo_dimensions(string $source_name): ?array
{
    $directory = get_theme_file_path('/assets/images');
    if (!is_string($directory)) {
        return null;
    }

    $variants = semigallia_static_photo_variants();
    $path = $directory . '/' . $source_name;
    if (isset($variants[$source_name])) {
        $webp = $directory . '/' . $variants[$source_name];
        if (is_file($webp)) {
            $path = $webp;
        }
    }

    if (!is_file($path)) {
        return null;
    }

    $info = function_exists('wp_getimagesize') ? wp_getimagesize($path) : getimagesize($path);
    if (!is_array($info) || empty($info[0]) || empty($info[1])) {
        return null;
    }

    return array(
        'width' => (int) $info[0],
        'height' => (int) $info[1],
    );
}
