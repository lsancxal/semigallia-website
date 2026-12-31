<?php
/**
 * Header, loader, and error-page logo markup.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Small logo used in the header, loader, and error pages. logo.png stays unchanged.
 *
 * @return array{srcset: string, png: string, width: int, height: int, sizes: string}
 */
function semigallia_logo_sources(string $class = 'brand__logo', bool $root_relative = false): array
{
    $png = get_theme_file_path('/assets/images/logo-320.png');
    if (is_string($png) && is_readable($png)) {
        return array(
            'srcset' => implode(', ', semigallia_logo_srcset_parts($root_relative)),
            'png' => semigallia_versioned_theme_url('/assets/images/logo-320.png', $root_relative),
            'width' => 320,
            'height' => 320,
            'sizes' => semigallia_logo_sizes($class),
        );
    }

    $original = get_theme_file_path('/assets/images/logo.png');
    $version = is_string($original) && is_readable($original) ? (string) filemtime($original) : '';

    return array(
        'srcset' => '',
        'png' => get_theme_file_uri('/assets/images/logo.png') . ($version !== '' ? '?ver=' . $version : ''),
        'width' => 640,
        'height' => 640,
        'sizes' => semigallia_logo_sizes($class),
    );
}

/**
 * Tags used by the generated logo markup.
 *
 * @return array<string, array<string, bool>>
 */
function semigallia_logo_allowed_html(): array
{
    return array(
        'picture' => array(),
        'source' => array(
            'type' => true,
            'srcset' => true,
            'sizes' => true,
        ),
        'img' => array(
            'class' => true,
            'src' => true,
            'srcset' => true,
            'sizes' => true,
            'alt' => true,
            'width' => true,
            'height' => true,
            'decoding' => true,
            'loading' => true,
        ),
    );
}

/**
 * Logo markup. WebP candidates cover the header, loader, and error-page sizes.
 */
function semigallia_logo_markup(string $class, bool $root_relative = false): string
{
    $sources = semigallia_logo_sources($class, $root_relative);
    $loading = $class === 'semigallia-loader__logo' ? ' loading="lazy"' : '';
    $image = sprintf(
        '<img class="%1$s" src="%2$s" alt="" width="%3$d" height="%4$d" decoding="async"%5$s%6$s>',
        esc_attr($class),
        esc_url($sources['png']),
        $sources['width'],
        $sources['height'],
        $sources['srcset'] === '' ? '' : ' sizes="' . esc_attr($sources['sizes']) . '"',
        $loading
    );
    if ($sources['srcset'] === '') {
        return $image;
    }

    return '<picture><source type="image/webp" srcset="' . esc_attr($sources['srcset']) . '" sizes="' . esc_attr($sources['sizes']) . '">' . $image . '</picture>';
}
