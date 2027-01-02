<?php
/**
 * Standalone checks for homepage performance markup and assets.
 *
 * These checks do not need WordPress. Run with:
 * php tests/homepage-performance.php
 */

$semigallia_failures = 0;
$semigallia_root = dirname(__DIR__);
$semigallia_theme = $semigallia_root . '/wp-content/themes/semigallia';

/**
 * @param mixed $expected
 * @param mixed $actual
 */
function semigallia_perf_assert_same($expected, $actual, string $label): void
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

function semigallia_perf_read(string $path): string
{
    $contents = file_get_contents($path);

    return is_string($contents) ? $contents : '';
}

$hero = semigallia_perf_read($semigallia_theme . '/template-parts/hero.php');
$gallery = semigallia_perf_read($semigallia_theme . '/template-parts/gallery.php');
$loader = semigallia_perf_read($semigallia_theme . '/inc/loader.php');
$performance = semigallia_perf_read($semigallia_theme . '/inc/performance.php');
$logo = semigallia_perf_read($semigallia_theme . '/inc/logo.php');
$theme_images = semigallia_perf_read($semigallia_theme . '/inc/theme-images.php');
$base = semigallia_perf_read($semigallia_theme . '/assets/css/base.css');
$gallery_css = semigallia_perf_read($semigallia_theme . '/assets/css/gallery.css');
$sponsors_css = semigallia_perf_read($semigallia_theme . '/assets/css/sponsors.css');
$images = semigallia_perf_read($semigallia_root . '/wp-content/plugins/semigallia-core/includes/images.php');
$gallery_php = semigallia_perf_read($semigallia_root . '/wp-content/plugins/semigallia-core/includes/gallery.php');
$cache = semigallia_perf_read($semigallia_root . '/docker/apache/favicon.conf');
$album = semigallia_perf_read($semigallia_theme . '/single-semigallia_album.php');
$members = semigallia_perf_read($semigallia_theme . '/template-parts/members.php');
$sponsors = semigallia_perf_read($semigallia_theme . '/template-parts/sponsors.php');
$contacts = semigallia_perf_read($semigallia_theme . '/template-parts/contacts.php');
$instagram = semigallia_perf_read($semigallia_theme . '/template-parts/instagram.php');
$instagram_php = semigallia_perf_read($semigallia_root . '/wp-content/plugins/semigallia-core/includes/instagram.php');
$members_css = semigallia_perf_read($semigallia_theme . '/assets/css/members.css');
$contacts_css = semigallia_perf_read($semigallia_theme . '/assets/css/contacts.css');
$instagram_css = semigallia_perf_read($semigallia_theme . '/assets/css/instagram.css');
$loader_css = semigallia_perf_read($semigallia_theme . '/assets/css/loader.css');

semigallia_perf_assert_same(true, str_contains($hero, "'loading' => 'eager'"), 'the Hero photograph is not lazy-loaded');
semigallia_perf_assert_same(true, str_contains($hero, "'fetchpriority' => 'high'"), 'the Hero photograph keeps fetchpriority high');
semigallia_perf_assert_same(true, str_contains($hero, 'semigallia_hero_image_srcset'), 'the Hero photograph uses the registered responsive candidates');
semigallia_perf_assert_same(true, str_contains($hero, 'object-position: %1$d%% %2$d%%'), 'the Hero photograph still applies the saved focal point');
semigallia_perf_assert_same(false, str_contains($hero, "'loading' => 'lazy'"), 'the Hero photograph is not marked lazy');
semigallia_perf_assert_same(true, str_contains($performance, 'function semigallia_hero_image_sizes'), 'Hero sizes stay in one helper');
semigallia_perf_assert_same(true, str_contains($loader, 'imagesrcset'), 'the Hero preload uses the same responsive candidate list');
semigallia_perf_assert_same(true, str_contains($loader, 'semigallia_hero_image_srcset'), 'the Hero preload reuses the Hero srcset helper');
semigallia_perf_assert_same(true, str_contains($gallery, 'semigallia_gallery_cover_size_names'), 'album covers use the shared cover size list');
semigallia_perf_assert_same(true, str_contains($gallery, 'loading="lazy"'), 'homepage album covers stay lazy-loaded');
semigallia_perf_assert_same(true, str_contains($gallery_php, 'semigallia-gallery-cover-360'), 'album covers include a 360 pixel candidate');
semigallia_perf_assert_same(true, str_contains($gallery_php, 'semigallia-gallery-cover-720'), 'album covers include a 720 pixel candidate');
semigallia_perf_assert_same(true, str_contains($gallery_php, 'semigallia_gallery_registered_size_src'), 'album srcset uses only registered cover files');
semigallia_perf_assert_same(true, str_contains($images, "add_image_size('semigallia-gallery-cover-360', 360, 270, true)"), 'the 360 pixel album cover size is registered');
semigallia_perf_assert_same(true, str_contains($images, "add_image_size('semigallia-gallery-cover-720', 720, 540, true)"), 'the 720 pixel album cover size is registered');
semigallia_perf_assert_same(true, str_contains($images, "SEMIGALLIA_IMAGE_VARIANT_VERSION = '5'"), 'album cover regeneration uses variant version 5');
semigallia_perf_assert_same(true, str_contains($performance, "empty(\$sizes[\$size_name]['file'])"), 'Hero srcset skips missing registered sizes');
semigallia_perf_assert_same(true, str_contains($performance, 'semigallia_hero_variant_image_src'), 'Hero srcset uses the optimized Hero candidate helper');
semigallia_perf_assert_same(true, str_contains($performance, '(min-width: 1100px) 70px, 66px'), 'header logo sizes match the 66 pixel mobile slot');
semigallia_perf_assert_same(true, str_contains($logo, 'loading="lazy"'), 'the hidden loader logo is lazy-loaded');
semigallia_perf_assert_same(true, str_contains($images, "semigallia-gallery-lightbox"), 'lightbox images keep the existing 1600 pixel size');
semigallia_perf_assert_same(true, str_contains($album, 'semigallia-gallery-lightbox'), 'album pages still request the lightbox size');
semigallia_perf_assert_same(true, str_contains($album, 'loading="eager"'), 'the album cover banner is not lazy-loaded');
semigallia_perf_assert_same(true, str_contains($album, "\$direct_photo ? 'low' : 'high'"), 'the album cover keeps high fetch priority unless a photograph URL is open');
semigallia_perf_assert_same(true, str_contains($album, 'semigallia_album_banner_delivery'), 'the album cover banner uses the shared delivery helper');
semigallia_perf_assert_same(true, str_contains($album, 'semigallia_album_preview_size_names'), 'album thumbnails use the album preview size list');
semigallia_perf_assert_same(true, str_contains($loader, 'semigallia_album_banner_delivery'), 'the album cover preload reuses the shared banner delivery helper');
semigallia_perf_assert_same(true, str_contains($images, "add_image_size('semigallia-gallery-preview-384', 384, 0, false)"), 'album thumbnails include a 384 pixel candidate');
semigallia_perf_assert_same(true, str_contains($gallery_php, 'medium_large'), 'album thumbnails can reuse the existing uncropped 768 derivative');
semigallia_perf_assert_same(true, str_contains($loader, 'semigallia_album_requested_photo_attachment_id'), 'a valid photograph URL preloads the requested photograph instead of the cover');
semigallia_perf_assert_same(true, str_contains($images, "add_image_size('semigallia-album-banner-1920', 1920, 0, false)"), 'album banner sizes stay uncropped');
semigallia_perf_assert_same(true, str_contains($images, "add_image_size('semigallia-gallery-preview-320', 320, 0, false)"), 'album thumbnails include a 320 pixel candidate');
semigallia_perf_assert_same(true, str_contains($gallery, 'semigallia_gallery_cover_size_names'), 'homepage album cards still use the cropped cover size list');
semigallia_perf_assert_same(true, str_contains($performance, '132, 160, 198, 320'), 'logo candidates include 2x and 3x header sizes');
semigallia_perf_assert_same(true, is_file($semigallia_theme . '/assets/images/logo-132.webp'), 'the 132 pixel logo file is present');
semigallia_perf_assert_same(true, is_file($semigallia_theme . '/assets/images/logo-198.webp'), 'the 198 pixel logo file is present');
semigallia_perf_assert_same(true, is_file($semigallia_theme . '/assets/images/linen-grain.webp'), 'the linen WebP file is present');
semigallia_perf_assert_same(true, is_file($semigallia_theme . '/assets/images/linen-grain.png'), 'the linen PNG source stays available');
semigallia_perf_assert_same(true, filesize($semigallia_theme . '/assets/images/linen-grain.webp') < filesize($semigallia_theme . '/assets/images/linen-grain.png'), 'the linen WebP is smaller than the PNG source');
semigallia_perf_assert_same(true, str_contains($base, 'linen-grain.webp'), 'public CSS references the linen WebP');
semigallia_perf_assert_same(true, str_contains($base, 'linen-grain.png'), 'public CSS keeps the linen PNG fallback');
semigallia_perf_assert_same(true, str_contains($theme_images, 'semigallia_write_lossless_webp'), 'linen conversion can write a lossless WebP');
semigallia_perf_assert_same(true, str_contains($base, 'unicode-range: U+0000-00FF'), 'the latin Cormorant face declares a unicode range');
semigallia_perf_assert_same(true, str_contains($base, 'font-display: swap'), 'font faces keep swap display');
semigallia_perf_assert_same(false, str_contains($loader, 'as="font"'), 'public pages do not preload font files');
semigallia_perf_assert_same(false, str_contains($loader, 'cormorant-garamond-latin-700-normal.woff2'), 'the latin heading font is not preloaded');
semigallia_perf_assert_same(false, str_contains($loader, 'cormorant-garamond-latin-ext-700-normal.woff2'), 'the latin-ext heading font is not preloaded');
semigallia_perf_assert_same(false, str_contains($loader, 'source-sans-3-latin-wght-normal.woff2'), 'the latin body font is not preloaded');
semigallia_perf_assert_same(false, str_contains($loader, 'source-sans-3-latin-ext-wght-normal.woff2'), 'the latin-ext body font is not preloaded');
semigallia_perf_assert_same(true, is_file($semigallia_theme . '/assets/fonts/cormorant-garamond-latin-700-normal.woff2'), 'the latin heading font file stays in the theme');
semigallia_perf_assert_same(true, is_file($semigallia_theme . '/assets/fonts/cormorant-garamond-latin-ext-700-normal.woff2'), 'the latin-ext heading font file stays in the theme');
semigallia_perf_assert_same(true, is_file($semigallia_theme . '/assets/fonts/source-sans-3-latin-wght-normal.woff2'), 'the latin body font file stays in the theme');
semigallia_perf_assert_same(true, is_file($semigallia_theme . '/assets/fonts/source-sans-3-latin-ext-wght-normal.woff2'), 'the latin-ext body font file stays in the theme');
semigallia_perf_assert_same(true, str_contains($base, 'cormorant-garamond-latin-ext-700-normal.woff2'), 'CSS still loads the latin-ext heading font for Latvian text');
semigallia_perf_assert_same(true, str_contains($base, 'source-sans-3-latin-ext-wght-normal.woff2'), 'CSS still loads the latin-ext body font for Latvian text');
semigallia_perf_assert_same(false, str_contains($base, '.woff2?ver='), 'CSS font URLs stay unversioned');
semigallia_perf_assert_same(false, str_contains($loader, 'semigallia_logo_sources'), 'the header logo is not preloaded');
semigallia_perf_assert_same(false, str_contains($loader, 'logo-160.webp'), 'logo-160.webp is not named in a preload');
semigallia_perf_assert_same(true, str_contains($loader, 'semigallia_hero_image_srcset'), 'the Hero LCP preload stays');
semigallia_perf_assert_same(false, str_contains($loader, 'preconnect'), 'font delivery does not add a preconnect');
semigallia_perf_assert_same(false, str_contains($gallery_css, 'transition: box-shadow'), 'album cards no longer animate box-shadow');
semigallia_perf_assert_same(false, str_contains($sponsors_css, 'transition: box-shadow'), 'sponsor cards no longer animate box-shadow');
semigallia_perf_assert_same(false, str_contains($gallery_css, 'transition: all'), 'album cards do not use transition all');
semigallia_perf_assert_same(false, str_contains($sponsors_css, 'transition: all'), 'sponsor cards do not use transition all');
semigallia_perf_assert_same(true, str_contains($gallery_css, 'transition: opacity 200ms ease'), 'album card hover uses an opacity transition');
semigallia_perf_assert_same(true, str_contains($sponsors_css, 'prefers-reduced-motion: reduce'), 'sponsor cards still honour reduced motion');
semigallia_perf_assert_same(true, str_contains($cache, 'max-age=31536000, immutable'), 'versioned static files keep the long cache');
semigallia_perf_assert_same(true, str_contains($cache, 'max-age=604800'), 'unversioned static files keep the one-week cache');
semigallia_perf_assert_same(true, str_contains($cache, 'critical|deferred'), 'hashed front-page stylesheets use the long cache');
semigallia_perf_assert_same(true, str_contains($cache, 'private, no-store'), 'maintenance responses stay uncached');
semigallia_perf_assert_same(true, str_contains($logo, 'sizes='), 'logo markup keeps a sizes attribute');
semigallia_perf_assert_same(true, str_contains($logo, 'width="%3$d" height="%4$d"'), 'the lazy loader logo keeps explicit dimensions');
semigallia_perf_assert_same(true, str_contains($images, 'function semigallia_attachment_size_dimensions'), 'attachment dimensions come from metadata or the source file');
semigallia_perf_assert_same(true, str_contains($images, 'wp_get_attachment_image_attributes'), 'attachment images fill missing width and height');
semigallia_perf_assert_same(true, str_contains($images, 'sponsors__logo'), 'lazy sponsor logos keep each file’s own aspect ratio');
semigallia_perf_assert_same(true, str_contains($sponsors_css, ".sponsors__logo {\n    display: block;\n    flex: 0 1 auto;\n    width: 100%;\n    height: 100%;"), 'lazy sponsor logos have an explicit CSS width and height');
semigallia_perf_assert_same(false, str_contains($sponsors_css, ".sponsors__logo {\n    display: block;\n    flex: 0 1 auto;\n    width: auto;\n    height: auto;"), 'sponsor logo CSS no longer leaves width and height automatic');
semigallia_perf_assert_same(true, str_contains($sponsors_css, '.sponsors__logo:not([srcset])'), 'a sponsor logo without srcset keeps its own size');
semigallia_perf_assert_same(true, str_contains($sponsors_css, 'object-fit: scale-down'), 'a sponsor logo without srcset is not stretched to the card');
semigallia_perf_assert_same(true, str_contains($members, "'loading' => 'lazy'"), 'member photographs stay lazy-loaded');
semigallia_perf_assert_same(true, str_contains($sponsors, "'loading' => 'lazy'"), 'sponsor logos stay lazy-loaded');
semigallia_perf_assert_same(true, str_contains($contacts, "'loading' => 'lazy'"), 'the contacts photograph stays lazy-loaded');
semigallia_perf_assert_same(true, str_contains($contacts, 'semigallia_theme_photo_dimensions'), 'the contacts placeholder uses the file dimensions');
semigallia_perf_assert_same(false, str_contains($contacts, 'width="1200" height="900"'), 'the contacts placeholder no longer hardcodes one size');
semigallia_perf_assert_same(true, str_contains($gallery, 'width="<?php echo esc_attr((string) $cover[\'width\']); ?>"'), 'album covers keep width from the selected file');
semigallia_perf_assert_same(true, str_contains($album, 'width="<?php echo esc_attr((string) $preview[\'width\']); ?>"'), 'album photographs keep width from the selected file');
semigallia_perf_assert_same(true, str_contains($instagram, 'loading="lazy"'), 'Instagram placeholders stay lazy-loaded');
semigallia_perf_assert_same(false, str_contains($instagram, 'width="800"'), 'Instagram placeholders no longer share one hardcoded size');
semigallia_perf_assert_same(true, str_contains($instagram_php, 'semigallia_instagram_ensure_image_dimensions'), 'Smash Balloon images receive dimensions when the plugin omitted them');
semigallia_perf_assert_same(true, str_contains($members_css, 'aspect-ratio: 3 / 4'), 'member photographs keep the 3:4 slot ratio');
semigallia_perf_assert_same(true, str_contains($gallery_css, 'aspect-ratio: 4 / 3'), 'album images keep the 4:3 slot ratio');
semigallia_perf_assert_same(true, str_contains($contacts_css, 'aspect-ratio: 4 / 3'), 'the contacts photograph keeps the 4:3 slot ratio');
semigallia_perf_assert_same(true, str_contains($instagram_css, 'aspect-ratio: 1 / 1'), 'Instagram images keep the square slot ratio');
semigallia_perf_assert_same(true, str_contains($loader_css, 'aspect-ratio: 1'), 'the loader logo keeps a square ratio');
semigallia_perf_assert_same(false, str_contains($hero, "'loading' => 'lazy'"), 'the Hero photograph stays eager after the dimension fix');
semigallia_perf_assert_same(false, str_contains($loader, 'as="font"'), 'font preloads stay removed after the dimension fix');

if ($semigallia_failures > 0) {
    fwrite(STDERR, $semigallia_failures . " check(s) failed.\n");
    exit(1);
}

echo "All homepage performance checks passed.\n";
