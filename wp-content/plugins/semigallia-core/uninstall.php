<?php
/**
 * Remove Semigallia options and the content manager role.
 *
 * Member and event records stay in the database so an accidental uninstall
 * does not delete club content.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

require_once __DIR__ . '/includes/capabilities.php';

$semigallia_options = array(
    'semigallia_content',
    'semigallia_site_settings',
    'semigallia_seo',
    'semigallia_error_pages',
    'semigallia_menu_seeded',
    'semigallia_events_nav_added',
    'semigallia_instagram_nav_added',
    'semigallia_sponsors_nav_added',
    'semigallia_gallery_nav_added',
    'semigallia_gallery_nav_placed',
    'semigallia_gallery_rewrite',
    'semigallia_gallery_photo_ids',
    'semigallia_caps_version',
    'semigallia_hero_sizes_ready',
);

foreach ($semigallia_options as $semigallia_option) {
    delete_option($semigallia_option);
}

$semigallia_role = get_role('semigallia_content_manager');
if ($semigallia_role instanceof WP_Role) {
    remove_role('semigallia_content_manager');
}

$semigallia_administrator = get_role('administrator');
if ($semigallia_administrator instanceof WP_Role) {
    foreach (semigallia_content_capabilities() as $semigallia_capability) {
        $semigallia_administrator->remove_cap($semigallia_capability);
    }
}
