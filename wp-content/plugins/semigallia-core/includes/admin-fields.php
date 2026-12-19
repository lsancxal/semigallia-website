<?php
/**
 * Shared administration fields and notices.
 */

if (!defined('ABSPATH')) {
    exit;
}


/**
 * @param array<string, mixed> $group
 */
function semigallia_group_text(array $group, string $field, string $language, string $fallback): string
{
    if (!isset($group[$field]) || !is_array($group[$field]) || !isset($group[$field][$language])) {
        return $fallback;
    }

    $value = $group[$field][$language];

    return is_string($value) ? $value : $fallback;
}

/**
 * Value shown in an administration field.
 *
 * Saved settings are used after the first save. Before that, a Customizer value is kept if one exists.
 */
function semigallia_admin_value(string $group, string $field, string $language, string $default_key): string
{
    $stored = semigallia_content_option();
    if (isset($stored[$group]) && is_array($stored[$group])) {
        return semigallia_group_text($stored[$group], $field, $language, semigallia_content_default($default_key, $language));
    }

    $customized = get_theme_mod('semigallia_' . $default_key . '_' . $language, null);
    if (is_string($customized) && $customized !== '') {
        return $customized;
    }

    return semigallia_content_default($default_key, $language);
}


/**
 * Approved default for a content key and language.
 */
function semigallia_content_default(string $key, string $language): string
{
    $defaults = semigallia_content_defaults();
    if (!isset($defaults[$key][$language]) || !is_string($defaults[$key][$language])) {
        return '';
    }

    return $defaults[$key][$language];
}

/**
 * Administration label. Section headings name the language because each page stores both.
 */
function semigallia_admin_field_label(string $label, string $name, string $language): string
{
    if ($name !== 'title') {
        return $label;
    }

    return $label . ' (' . strtoupper($language) . ')';
}

/**
 * Success and validation messages for the current screen.
 */
function semigallia_admin_notices(): void
{
    if (!isset($_GET['semigallia_notice'])) {
        return;
    }

    $notice = sanitize_key(wp_unslash($_GET['semigallia_notice']));
    if ($notice === 'saved') {
        echo '<div class="notice notice-success is-dismissible"><p>Izmaiņas ir saglabātas.</p></div>';
        return;
    }

    if ($notice === 'image') {
        echo '<div class="notice notice-error is-dismissible"><p>Izvēlētais fails nav derīgs attēls. Teksts ir saglabāts, bet attēls nav nomainīts.</p></div>';
        return;
    }

    if ($notice === 'webp') {
        echo '<div class="notice notice-warning is-dismissible"><p>Hero attēls ir saglabāts, bet WebP variantus neizdevās izveidot. Vietnē paliek iepriekšējais attēla formāts, un saites uz tukšiem failiem nav pievienotas.</p></div>';
    }
}

/**
 * Read a posted language pair.
 *
 * @param array<string, mixed> $source
 * @return array{lv: string, en: string}
 */
function semigallia_posted_pair(array $source, string $name, bool $multiline): array
{
    $pair = isset($source[$name]) && is_array($source[$name]) ? $source[$name] : array();
    $sanitize = $multiline ? 'sanitize_textarea_field' : 'sanitize_text_field';
    $values = array();

    foreach (array('lv', 'en') as $language) {
        $raw = $pair[$language] ?? '';
        $values[$language] = $sanitize(is_string($raw) ? $raw : '');
    }

    return $values;
}
