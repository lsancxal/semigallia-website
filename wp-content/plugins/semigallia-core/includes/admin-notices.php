<?php
/**
 * Shared Semigallia administration success and error notices.
 *
 * Independent of section business logic. Callers pass type, title, and optional
 * description. Warning and info notices stay outside this component. Native
 * WordPress success and error notices for Semigallia operations are replaced
 * in Semigallia administration scope.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Accessible dismiss label for Semigallia administration notices.
 */
function semigallia_admin_notice_dismiss_label(): string
{
    return 'Aizvērt paziņojumu';
}

/**
 * Split an existing Latvian notice sentence into a title and optional description.
 *
 * @return array{0: string, 1: string}
 */
function semigallia_admin_notice_copy(string $message): array
{
    $message = trim($message);
    $parts = preg_split('/(?<=\.)\s+/', $message, 2);
    if (is_array($parts) && isset($parts[0], $parts[1]) && $parts[0] !== '' && $parts[1] !== '') {
        return array($parts[0], $parts[1]);
    }

    return array($message, '');
}

/**
 * Inline check-circle or alert-circle icon for an administration notice.
 */
function semigallia_admin_notice_icon(string $type): string
{
    $path = $type === 'error'
        ? 'M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z'
        : 'M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z';

    return wp_kses(
        '<svg class="semigallia-admin-notice__icon" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="currentColor" d="' . $path . '"/></svg>',
        array(
            'svg' => array(
                'class' => true,
                'viewBox' => true,
                'viewbox' => true,
                'width' => true,
                'height' => true,
                'aria-hidden' => true,
                'focusable' => true,
            ),
            'path' => array(
                'fill' => true,
                'd' => true,
            ),
        )
    );
}

/**
 * Dismiss control with a visible X and a Latvian accessible name.
 */
function semigallia_render_admin_notice_dismiss(string $url = ''): void
{
    $label = semigallia_admin_notice_dismiss_label();
    if ($url !== '') {
        echo '<a class="notice-dismiss" href="' . esc_url($url) . '">';
        echo '<span class="screen-reader-text">' . esc_html($label) . '</span>';
        echo '</a>';
        return;
    }

    echo '<button type="button" class="notice-dismiss" data-semigallia-notice-dismiss>';
    echo '<span class="screen-reader-text">' . esc_html($label) . '</span>';
    echo '</button>';
}

/**
 * Render a success or error notice.
 *
 * @param array{
 *     type?: string,
 *     title?: string,
 *     description?: string,
 *     descriptions?: array<int, string>,
 *     dismissible?: bool,
 *     dismiss_url?: string,
 *     id?: string,
 *     hidden?: bool,
 *     inline?: bool,
 *     technical?: array<string, string>
 * } $notice
 */
function semigallia_render_admin_notice(array $notice): void
{
    $type = isset($notice['type']) && $notice['type'] === 'error' ? 'error' : 'success';
    $title = isset($notice['title']) && is_string($notice['title']) ? trim($notice['title']) : '';
    $hidden = !empty($notice['hidden']);
    if ($title === '' && !$hidden) {
        return;
    }

    $descriptions = array();
    if (isset($notice['description']) && is_string($notice['description']) && trim($notice['description']) !== '') {
        $descriptions[] = trim($notice['description']);
    }
    if (isset($notice['descriptions']) && is_array($notice['descriptions'])) {
        foreach ($notice['descriptions'] as $description) {
            if (is_string($description) && trim($description) !== '') {
                $descriptions[] = trim($description);
            }
        }
    }

    $dismissible = !array_key_exists('dismissible', $notice) || !empty($notice['dismissible']);
    $dismiss_url = isset($notice['dismiss_url']) && is_string($notice['dismiss_url']) ? $notice['dismiss_url'] : '';
    $id = isset($notice['id']) && is_string($notice['id']) ? $notice['id'] : '';
    $inline = !empty($notice['inline']);

    $classes = array(
        'semigallia-admin-notice',
        'semigallia-admin-notice--' . $type,
        'notice',
    );
    if ($inline) {
        $classes[] = 'inline';
    }

    $role = $type === 'error' ? 'alert' : 'status';
    echo '<div';
    if ($id !== '') {
        echo ' id="' . esc_attr($id) . '"';
    }
    echo ' class="' . esc_attr(implode(' ', $classes)) . '" role="' . esc_attr($role) . '"';
    if ($hidden) {
        echo ' hidden';
    }
    echo '>';
    echo semigallia_admin_notice_icon($type);
    echo '<div class="semigallia-admin-notice__content">';
    echo '<p class="semigallia-admin-notice__title">' . esc_html($title) . '</p>';
    foreach ($descriptions as $description) {
        echo '<p class="semigallia-admin-notice__description">' . esc_html($description) . '</p>';
    }
    if (isset($notice['technical']) && is_array($notice['technical']) && $notice['technical'] !== array()) {
        echo '<details class="semigallia-admin-notice__technical">';
        echo '<summary>Tehniskā informācija</summary>';
        echo '<dl class="semigallia-admin-notice__technical-fields">';
        foreach ($notice['technical'] as $label => $value) {
            if (!is_string($label) || $label === '') {
                continue;
            }
            echo '<dt>' . esc_html($label) . '</dt>';
            echo '<dd>' . esc_html(is_scalar($value) ? (string) $value : 'Nav zināms') . '</dd>';
        }
        echo '</dl>';
        echo '</details>';
    }
    echo '</div>';
    if ($dismissible) {
        semigallia_render_admin_notice_dismiss($dismiss_url);
    }
    echo '</div>';
}

/**
 * Render a notice from one existing Latvian message.
 *
 * @param array<string, mixed> $options
 */
function semigallia_render_admin_notice_message(string $type, string $message, array $options = array()): void
{
    $copy = semigallia_admin_notice_copy($message);
    $options['type'] = $type === 'error' ? 'error' : 'success';
    $options['title'] = $copy[0];
    if ($copy[1] !== '') {
        $options['description'] = $copy[1];
    }

    semigallia_render_admin_notice($options);
}
