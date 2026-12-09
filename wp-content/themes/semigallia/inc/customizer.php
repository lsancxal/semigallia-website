<?php
/**
 * Customizer fields for the header and hero copy.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function semigallia_customize_register(WP_Customize_Manager $wp_customize): void
{
    $wp_customize->add_section(
        'semigallia_hero',
        array(
            'title' => __('Semigallia header and hero', 'semigallia'),
            'priority' => 30,
        )
    );
    $wp_customize->add_section(
        'semigallia_about',
        array(
            'title' => __('Semigallia about', 'semigallia'),
            'priority' => 31,
        )
    );

    $managed = array_keys(semigallia_managed_fields());

    foreach (semigallia_content_defaults() as $key => $field) {
        if (in_array($key, $managed, true)) {
            continue;
        }

        $section = isset($field['section']) && $field['section'] === 'about'
            ? 'semigallia_about'
            : 'semigallia_hero';

        foreach (array('lv', 'en') as $language) {
            $setting_id = 'semigallia_' . $key . '_' . $language;
            $wp_customize->add_setting(
                $setting_id,
                array(
                    'default' => $field[$language],
                    'sanitize_callback' => $field['type'] === 'url'
                        ? 'semigallia_sanitize_link'
                        : ($field['type'] === 'textarea' ? 'sanitize_textarea_field' : 'sanitize_text_field'),
                    'transport' => 'refresh',
                )
            );

            $wp_customize->add_control(
                $setting_id,
                array(
                    'label' => $field['label'] . ' (' . strtoupper($language) . ')',
                    'section' => $section,
                    'type' => $field['type'] === 'textarea' ? 'textarea' : 'text',
                )
            );
        }
    }
}
add_action('customize_register', 'semigallia_customize_register');

/**
 * Allow in-page hashes and normal URLs.
 */
function semigallia_sanitize_link(string $value): string
{
    $value = trim(wp_unslash($value));
    if (str_starts_with($value, '#')) {
        return sanitize_text_field($value);
    }

    return esc_url_raw($value);
}
