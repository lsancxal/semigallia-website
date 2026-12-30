<?php
/**
 * Linen backgrounds for the homepage sections that share the two existing linens.
 *
 * Hero and Instagram keep their own backgrounds and do not take a turn in the
 * sequence. The first rendered linen section is the lighter linen. Each later
 * rendered linen section switches to the other linen. Hidden sections are skipped.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * @param array<int, string> $rendered Section keys in homepage order.
 * @return array{sections: array<string, string>, footer: string}
 */
function semigallia_background_plan(array $rendered): array
{
    $linen_sections = array('about', 'members', 'gallery', 'events', 'sponsors', 'contacts');
    $sections = array();
    $index = 0;

    foreach ($rendered as $section) {
        if (!in_array($section, $linen_sections, true)) {
            continue;
        }

        $sections[$section] = $index % 2 === 0 ? 'bg-linen' : 'bg-linen-alt';
        $index++;
    }

    $last = $rendered === array() ? '' : (string) $rendered[array_key_last($rendered)];
    if ($last === 'instagram') {
        $footer = 'bg-instagram';
    } elseif (isset($sections[$last])) {
        $footer = $sections[$last];
    } else {
        $footer = 'bg-linen';
    }

    return array(
        'sections' => $sections,
        'footer' => $footer,
    );
}

/**
 * Sections that will print markup, in homepage order.
 *
 * @return array<int, string>
 */
function semigallia_rendered_front_sections(): array
{
    $order = array('hero', 'about', 'members', 'gallery', 'events', 'instagram', 'sponsors', 'contacts');
    $rendered = array();

    foreach ($order as $section) {
        if (!semigallia_section_will_render($section)) {
            continue;
        }
        $rendered[] = $section;
    }

    return $rendered;
}

/**
 * The same conditions the section templates use before they print markup.
 */
function semigallia_section_will_render(string $section): bool
{
    if (!semigallia_section_enabled($section)) {
        return false;
    }

    if ($section === 'members') {
        return semigallia_members_for_front() !== array();
    }

    if ($section === 'instagram') {
        return semigallia_instagram_enabled();
    }

    if ($section === 'sponsors') {
        return semigallia_sponsors_visible();
    }

    if ($section === 'gallery') {
        return semigallia_gallery_visible();
    }

    return true;
}

/**
 * @return array{sections: array<string, string>, footer: string}
 */
function semigallia_front_surfaces(): array
{
    static $plan = null;
    if ($plan !== null) {
        return $plan;
    }

    if (!is_front_page()) {
        $plan = array(
            'sections' => array(),
            'footer' => 'bg-linen',
        );

        return $plan;
    }

    $plan = semigallia_background_plan(semigallia_rendered_front_sections());

    return $plan;
}

/**
 * Shared linen class for one homepage section. Empty outside the front page.
 */
function semigallia_section_background(string $section): string
{
    $surfaces = semigallia_front_surfaces();

    return $surfaces['sections'][$section] ?? '';
}

/**
 * Footer surface. It follows the last section that is actually rendered.
 */
function semigallia_footer_background(): string
{
    return semigallia_front_surfaces()['footer'];
}
