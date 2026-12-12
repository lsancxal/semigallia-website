<?php
/**
 * Plugin Name: Semigallia Core
 * Description: Club content management for Semigallia, including Hero, About, club members, events, and contacts.
 * Version: 0.4.0
 * Requires at least: 6.7
 * Requires PHP: 8.3
 * Author: Semigallia
 * Text Domain: semigallia-core
 */

if (!defined('ABSPATH')) {
    exit;
}

define('SEMIGALLIA_CORE_FILE', __FILE__);

require __DIR__ . '/includes/capabilities.php';
require __DIR__ . '/includes/images.php';
require __DIR__ . '/includes/admin.php';
require __DIR__ . '/includes/members.php';
require __DIR__ . '/includes/events.php';
require __DIR__ . '/includes/instagram.php';
require __DIR__ . '/includes/sections.php';
require __DIR__ . '/includes/contacts.php';
require __DIR__ . '/includes/error-pages.php';
require __DIR__ . '/includes/settings.php';
require __DIR__ . '/includes/seo.php';
