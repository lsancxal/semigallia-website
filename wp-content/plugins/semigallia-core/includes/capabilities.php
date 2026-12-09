<?php
/**
 * Role and capabilities for Semigallia content management.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Capabilities that belong to Semigallia content management.
 *
 * @return string[]
 */
function semigallia_content_capabilities(): array
{
    return array(
        'semigallia_manage_content',
        'semigallia_edit_hero',
        'semigallia_edit_about',
    );
}

/**
 * Register the content manager role and grant Semigallia capabilities to administrators.
 *
 * Adding a capability is skipped when it is already present, so unrelated roles are left unchanged.
 */
function semigallia_register_content_role(): void
{
    $content_caps = array(
        'read' => true,
        'upload_files' => true,
    );
    foreach (semigallia_content_capabilities() as $capability) {
        $content_caps[$capability] = true;
    }

    $role = get_role('semigallia_content_manager');
    if (!$role instanceof WP_Role) {
        add_role('semigallia_content_manager', 'Semigallia satura pārvaldnieks', $content_caps);
        $role = get_role('semigallia_content_manager');
    }

    if ($role instanceof WP_Role) {
        foreach ($content_caps as $capability => $granted) {
            if ($granted && !$role->has_cap($capability)) {
                $role->add_cap($capability);
            }
        }
    }

    $administrator = get_role('administrator');
    if ($administrator instanceof WP_Role) {
        foreach (semigallia_content_capabilities() as $capability) {
            if (!$administrator->has_cap($capability)) {
                $administrator->add_cap($capability);
            }
        }
    }
}
add_action('init', 'semigallia_register_content_role');
