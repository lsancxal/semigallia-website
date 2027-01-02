<?php
/**
 * Plugin Name: Semigallia Core
 * Description: Club content management for Semigallia, including Hero, About, club members, events, gallery albums, sponsors, and contacts.
 * Version: 0.6.0
 * Requires at least: 6.7
 * Requires PHP: 8.5
 * Author: Semigallia
 * Text Domain: semigallia-core
 */

if (!defined('ABSPATH')) {
    exit;
}

define('SEMIGALLIA_CORE_FILE', __FILE__);

require __DIR__ . '/includes/capabilities.php';
require __DIR__ . '/includes/language.php';
require __DIR__ . '/includes/content.php';
require __DIR__ . '/includes/image-positioning.php';
require __DIR__ . '/includes/images.php';
require __DIR__ . '/includes/image-errors.php';
require __DIR__ . '/includes/image-diagnostics.php';
require __DIR__ . '/includes/admin-menu.php';
require __DIR__ . '/includes/admin-notices.php';
require __DIR__ . '/includes/admin-fields.php';
require __DIR__ . '/includes/admin-hero.php';
require __DIR__ . '/includes/admin-about.php';
require __DIR__ . '/includes/admin-navigation.php';
require __DIR__ . '/includes/admin-labels.php';
require __DIR__ . '/includes/members.php';
if (wp_get_environment_type() === 'local') {
    require __DIR__ . '/includes/members-fixtures.php';
}
require __DIR__ . '/includes/events.php';
require __DIR__ . '/includes/admin-events.php';
require __DIR__ . '/includes/gallery.php';
require __DIR__ . '/includes/admin-gallery.php';
require __DIR__ . '/includes/instagram.php';
require __DIR__ . '/includes/sponsors.php';
require __DIR__ . '/includes/admin-cpt-notices.php';
require __DIR__ . '/includes/sections.php';
require __DIR__ . '/includes/contacts.php';
require __DIR__ . '/includes/error-pages.php';
require __DIR__ . '/includes/error-pages-503.php';
require __DIR__ . '/includes/admin-error-pages.php';
require __DIR__ . '/includes/settings.php';
require __DIR__ . '/includes/maintenance.php';
require __DIR__ . '/includes/seo.php';
require __DIR__ . '/includes/seo-crawl.php';
require __DIR__ . '/includes/admin-seo.php';
