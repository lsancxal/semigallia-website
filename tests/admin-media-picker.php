<?php
/**
 * Standalone checks that Semigallia image pickers load the Media Library first.
 *
 * These checks do not need WordPress. Run with:
 * php tests/admin-media-picker.php
 */

$semigallia_failures = 0;
$semigallia_root = dirname(__DIR__);

/**
 * @param mixed $expected
 * @param mixed $actual
 */
function semigallia_picker_assert_same($expected, $actual, string $label): void
{
    global $semigallia_failures;

    if ($expected === $actual) {
        echo "ok  {$label}\n";
        return;
    }

    $semigallia_failures++;
    echo "fail  {$label}\n";
    echo '  expected ' . var_export($expected, true) . "\n";
    echo '  actual   ' . var_export($actual, true) . "\n";
}

$semigallia_plugin = $semigallia_root . '/wp-content/plugins/semigallia-core';
$semigallia_fields = (string) file_get_contents($semigallia_plugin . '/includes/admin-fields.php');
$semigallia_menu = (string) file_get_contents($semigallia_plugin . '/includes/admin-menu.php');
$semigallia_members = (string) file_get_contents($semigallia_plugin . '/includes/members.php');
$semigallia_sponsors = (string) file_get_contents($semigallia_plugin . '/includes/sponsors.php');
$semigallia_gallery = (string) file_get_contents($semigallia_plugin . '/includes/admin-gallery.php');
$semigallia_events = (string) file_get_contents($semigallia_plugin . '/includes/admin-events.php');
$semigallia_hero = (string) file_get_contents($semigallia_plugin . '/includes/admin-hero.php');
$semigallia_contacts = (string) file_get_contents($semigallia_plugin . '/includes/contacts.php');
$semigallia_seo = (string) file_get_contents($semigallia_plugin . '/includes/admin-seo.php');
$semigallia_admin_js = (string) file_get_contents($semigallia_plugin . '/assets/admin.js');
$semigallia_gallery_js = (string) file_get_contents($semigallia_plugin . '/assets/gallery-admin.js');

semigallia_picker_assert_same(true, str_contains($semigallia_fields, 'function semigallia_enqueue_admin_script(bool $with_media = false): void'), 'the shared admin script helper accepts a Media Library flag');
semigallia_picker_assert_same(true, (bool) preg_match('/if \(\$with_media\) \{\s*wp_enqueue_media\(\);\s*\$dependencies\[\] = \'media-editor\';/s', $semigallia_fields), 'picker screens enqueue the Media Library before the admin script');
semigallia_picker_assert_same(true, str_contains($semigallia_fields, "'semigallia-admin'"), 'the helper still enqueues the shared admin script');
semigallia_picker_assert_same(true, str_contains($semigallia_menu, "semigallia_enqueue_admin_script(\n        in_array(\$hook_suffix, array('toplevel_page_semigallia', 'semigallia_page_semigallia-contacts', 'semigallia_page_semigallia-seo'), true)"), 'Hero, Contacts, and SEO screens request the Media Library through the helper');
semigallia_picker_assert_same(true, str_contains($semigallia_members, "semigallia_enqueue_admin_script(in_array(\$hook_suffix, array('post.php', 'post-new.php'), true));"), 'member editing screens request the Media Library through the helper');
semigallia_picker_assert_same(true, str_contains($semigallia_sponsors, "semigallia_enqueue_admin_script(in_array(\$hook_suffix, array('post.php', 'post-new.php'), true));"), 'sponsor editing screens request the Media Library through the helper');
semigallia_picker_assert_same(true, str_contains($semigallia_gallery, 'semigallia_enqueue_admin_script(true);'), 'album editing screens request the Media Library through the helper');
semigallia_picker_assert_same(true, str_contains($semigallia_gallery, "array('media-editor', 'semigallia-admin')"), 'the album photo manager depends on the Media Library script');
semigallia_picker_assert_same(true, str_contains($semigallia_events, 'semigallia_enqueue_admin_script();'), 'event screens keep the shared admin script without the Media Library');
semigallia_picker_assert_same(false, str_contains($semigallia_menu, "plugins_url('assets/admin.js'"), 'Semigallia menu screens no longer enqueue the admin script on their own');
semigallia_picker_assert_same(false, str_contains($semigallia_members, "plugins_url('assets/admin.js'"), 'member screens no longer enqueue the admin script on their own');
semigallia_picker_assert_same(false, str_contains($semigallia_sponsors, "plugins_url('assets/admin.js'"), 'sponsor screens no longer enqueue the admin script on their own');
semigallia_picker_assert_same(false, str_contains($semigallia_gallery, "plugins_url('assets/admin.js'"), 'album screens no longer enqueue the admin script on their own');
semigallia_picker_assert_same(true, str_contains($semigallia_hero, 'Izvēlēties attēlu'), 'the Hero picker keeps the Latvian select label');
semigallia_picker_assert_same(true, str_contains($semigallia_contacts, 'Izvēlēties attēlu'), 'the Contacts picker keeps the Latvian select label');
semigallia_picker_assert_same(true, str_contains($semigallia_seo, 'Izvēlēties attēlu'), 'the SEO picker keeps the Latvian select label');
semigallia_picker_assert_same(true, str_contains($semigallia_members, 'Izvēlēties fotogrāfiju'), 'the member picker keeps the Latvian select label');
semigallia_picker_assert_same(true, str_contains($semigallia_admin_js, 'if (!selectButton || !input || !preview)'), 'the shared picker binds even when the Media Library script is not ready yet');
semigallia_picker_assert_same(false, str_contains($semigallia_admin_js, '!selectButton || !input || !preview || !window.wp || !wp.media'), 'the shared picker no longer skips the click handler when wp.media is missing at load');
semigallia_picker_assert_same(true, str_contains($semigallia_admin_js, 'if (!window.wp || !wp.media)'), 'the shared picker still requires wp.media when the button is clicked');
semigallia_picker_assert_same(true, str_contains($semigallia_admin_js, '"Izvēlieties attēlu"'), 'the shared picker keeps the Latvian media-frame title');
semigallia_picker_assert_same(true, str_contains($semigallia_admin_js, '"Izmantot šo attēlu"'), 'the shared picker keeps the Latvian media-frame button');
semigallia_picker_assert_same(false, str_contains($semigallia_gallery_js, 'if (!window.wp || !wp.media) {' . "\n" . '        return;'), 'the album photo manager no longer exits before binding when wp.media is missing at load');

if ($semigallia_failures > 0) {
    fwrite(STDERR, $semigallia_failures . " check(s) failed.\n");
    exit(1);
}

echo "All admin media picker checks passed.\n";
