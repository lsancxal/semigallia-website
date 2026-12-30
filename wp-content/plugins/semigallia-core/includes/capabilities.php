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
        'semigallia_edit_navigation',
        'semigallia_edit_instagram',
        'semigallia_edit_contacts',
        'semigallia_edit_seo',
        'edit_semigallia_member',
        'read_semigallia_member',
        'delete_semigallia_member',
        'edit_semigallia_members',
        'edit_others_semigallia_members',
        'publish_semigallia_members',
        'read_private_semigallia_members',
        'delete_semigallia_members',
        'delete_private_semigallia_members',
        'delete_published_semigallia_members',
        'delete_others_semigallia_members',
        'edit_private_semigallia_members',
        'edit_published_semigallia_members',
        'create_semigallia_members',
        'edit_semigallia_event',
        'read_semigallia_event',
        'delete_semigallia_event',
        'edit_semigallia_events',
        'edit_others_semigallia_events',
        'publish_semigallia_events',
        'read_private_semigallia_events',
        'delete_semigallia_events',
        'delete_private_semigallia_events',
        'delete_published_semigallia_events',
        'delete_others_semigallia_events',
        'edit_private_semigallia_events',
        'edit_published_semigallia_events',
        'create_semigallia_events',
        'edit_semigallia_sponsor',
        'read_semigallia_sponsor',
        'delete_semigallia_sponsor',
        'edit_semigallia_sponsors',
        'edit_others_semigallia_sponsors',
        'publish_semigallia_sponsors',
        'read_private_semigallia_sponsors',
        'delete_semigallia_sponsors',
        'delete_private_semigallia_sponsors',
        'delete_published_semigallia_sponsors',
        'delete_others_semigallia_sponsors',
        'edit_private_semigallia_sponsors',
        'edit_published_semigallia_sponsors',
        'create_semigallia_sponsors',
        'edit_semigallia_album',
        'read_semigallia_album',
        'delete_semigallia_album',
        'edit_semigallia_albums',
        'edit_others_semigallia_albums',
        'publish_semigallia_albums',
        'read_private_semigallia_albums',
        'delete_semigallia_albums',
        'delete_private_semigallia_albums',
        'delete_published_semigallia_albums',
        'delete_others_semigallia_albums',
        'edit_private_semigallia_albums',
        'edit_published_semigallia_albums',
        'create_semigallia_albums',
    );
}

/**
 * Register the content manager role and grant Semigallia capabilities to administrators.
 *
 * Adding a capability is skipped when it is already present, so unrelated roles are left unchanged.
 */
function semigallia_register_content_role(): void
{
    $version = '3';
    $role = get_role('semigallia_content_manager');
    if (get_option('semigallia_caps_version') === $version && $role instanceof WP_Role) {
        return;
    }

    $content_caps = array(
        'read' => true,
        'upload_files' => true,
    );
    foreach (semigallia_content_capabilities() as $capability) {
        $content_caps[$capability] = true;
    }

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

    update_option('semigallia_caps_version', $version, true);
}
add_action('init', 'semigallia_register_content_role');
