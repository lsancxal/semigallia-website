<?php
/**
 * Standalone checks for shared photograph positioning.
 *
 * php tests/image-positioning.php
 */

$semigallia_failures = 0;
$semigallia_root = dirname(__DIR__);

/**
 * @param mixed $expected
 * @param mixed $actual
 */
function semigallia_position_assert_same($expected, $actual, string $label): void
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

if (!defined('ABSPATH')) {
    define('ABSPATH', $semigallia_root . '/');
}

function add_action(...$args): void
{
}

function add_filter(...$args): void
{
}

$semigallia_member_meta = array();
$semigallia_contacts_option = array();

function get_post_meta($post_id, $key, $single = false)
{
    global $semigallia_member_meta;

    return $semigallia_member_meta[$post_id][$key] ?? '';
}

function wp_attachment_is_image($attachment_id): bool
{
    return (int) $attachment_id > 0;
}

function semigallia_current_language(): string
{
    return 'lv';
}

function semigallia_content_option($refresh = false)
{
    global $semigallia_contacts_option;

    return $semigallia_contacts_option;
}

require $semigallia_root . '/wp-content/plugins/semigallia-core/includes/image-positioning.php';
require $semigallia_root . '/wp-content/plugins/semigallia-core/includes/members.php';
require $semigallia_root . '/wp-content/plugins/semigallia-core/includes/contacts.php';

$member_defaults = array('fit' => 'cover', 'x' => 50, 'y' => 18, 'zoom' => 100);
$center_defaults = array('fit' => 'cover', 'x' => 50, 'y' => 50, 'zoom' => 100);

semigallia_position_assert_same($member_defaults, semigallia_image_crop_defaults('member'), 'member defaults keep the approved 50/18 card crop');
semigallia_position_assert_same($center_defaults, semigallia_image_crop_defaults('contacts'), 'Contacts defaults stay centered');
semigallia_position_assert_same($center_defaults, semigallia_image_crop_defaults('hero'), 'Hero defaults stay centered');
semigallia_position_assert_same($center_defaults, semigallia_image_crop_defaults('album'), 'album defaults stay centered');
semigallia_position_assert_same($member_defaults, semigallia_sanitize_image_crop(array(), $member_defaults), 'missing member values restore the 50/18 defaults');
semigallia_position_assert_same($center_defaults, semigallia_sanitize_image_crop(array(), $center_defaults), 'missing Contacts values restore the centered defaults');
semigallia_position_assert_same(
    array('fit' => 'contain', 'x' => 12, 'y' => 80, 'zoom' => 140),
    semigallia_sanitize_image_crop(
        array('fit' => 'contain', 'x' => '12', 'y' => '80', 'zoom' => '140', 'email' => 'keep-out'),
        $center_defaults
    ),
    'unrelated posted keys are ignored while crop values are kept'
);

semigallia_position_assert_same($member_defaults, semigallia_member_crop(7), 'a member without saved settings uses the legacy 50/18 crop');
semigallia_position_assert_same(array('desktop' => $member_defaults), semigallia_member_crops(7), 'a member without saved settings inherits the 50/18 desktop crop');
$semigallia_member_meta[11]['_semigallia_member_crop'] = array('fit' => 'cover', 'x' => 22, 'y' => 40, 'zoom' => 130);
$semigallia_member_meta[12]['_semigallia_member_crop'] = array('fit' => 'contain', 'x' => 70, 'y' => 10, 'zoom' => 110);
$semigallia_member_meta[11]['_semigallia_photo_id'] = 101;
$semigallia_member_meta[12]['_semigallia_photo_id'] = 202;
semigallia_position_assert_same(
    array('fit' => 'cover', 'x' => 22, 'y' => 40, 'zoom' => 130),
    semigallia_member_crop(11),
    'one member keeps an independent saved crop'
);
semigallia_position_assert_same(
    array('desktop' => array('fit' => 'cover', 'x' => 22, 'y' => 40, 'zoom' => 130)),
    semigallia_member_crops(11),
    'a legacy single member crop becomes the inherited desktop base'
);
semigallia_position_assert_same(
    array('fit' => 'contain', 'x' => 70, 'y' => 10, 'zoom' => 110),
    semigallia_member_crop(12),
    'another member keeps a different saved crop'
);
$semigallia_member_meta[11]['_semigallia_photo_id'] = 303;
semigallia_position_assert_same(
    array('fit' => 'cover', 'x' => 22, 'y' => 40, 'zoom' => 130),
    semigallia_member_crop(11),
    'replacing a member photograph keeps that member crop'
);
$semigallia_member_meta[13]['_semigallia_member_crop'] = array(
    'desktop' => array('fit' => 'cover', 'x' => 22, 'y' => 40, 'zoom' => 130),
    'tablet' => array('fit' => 'contain', 'x' => 8, 'y' => 90, 'zoom' => 160),
);
semigallia_position_assert_same(
    array('fit' => 'contain', 'x' => 8, 'y' => 90, 'zoom' => 160),
    semigallia_member_crops(13)['tablet'],
    'a member tablet override stays independent of desktop'
);
semigallia_position_assert_same(false, isset(semigallia_member_crops(13)['mobile']), 'a member without a mobile override inherits desktop');
$member_device_styles = semigallia_image_device_crop_styles(semigallia_member_crops(13));
semigallia_position_assert_same(true, str_contains($member_device_styles, '--desktop-position:22% 40%'), 'saved member desktop settings become public CSS variables');
semigallia_position_assert_same(true, str_contains($member_device_styles, '--tablet-position:8% 90%'), 'saved member tablet settings become public CSS variables');
semigallia_position_assert_same(false, str_contains($member_device_styles, '--mobile-'), 'an inherited member mobile crop does not emit a separate mobile override');
semigallia_position_assert_same(true, semigallia_image_crops_use_contain(semigallia_member_crops(13)), 'a member contain override still renders the public fill layer');
semigallia_position_assert_same(
    array('desktop' => array('fit' => 'contain', 'x' => 70, 'y' => 10, 'zoom' => 110)),
    semigallia_member_crops(12),
    'another member does not inherit a different member device crop'
);

semigallia_position_assert_same($center_defaults, semigallia_contacts_crop(), 'Contacts without saved crop settings stay centered');
$semigallia_contacts_option = array(
    'contacts' => array(
        'email' => 'club@example.com',
        'crop' => array('fit' => 'contain', 'x' => 18, 'y' => 82, 'zoom' => 125),
    ),
);
semigallia_position_assert_same(
    array('fit' => 'contain', 'x' => 18, 'y' => 82, 'zoom' => 125),
    semigallia_contacts_crop(),
    'saved Contacts crop settings are returned'
);
semigallia_position_assert_same(
    array('desktop' => array('fit' => 'contain', 'x' => 18, 'y' => 82, 'zoom' => 125)),
    semigallia_contacts_crops(),
    'a legacy single Contacts crop becomes the inherited desktop base'
);
$semigallia_contacts_option['contacts']['crop'] = array(
    'desktop' => array('fit' => 'cover', 'x' => 40, 'y' => 60, 'zoom' => 110),
    'mobile' => array('fit' => 'contain', 'x' => 12, 'y' => 88, 'zoom' => 140),
);
semigallia_position_assert_same(
    array('fit' => 'contain', 'x' => 12, 'y' => 88, 'zoom' => 140),
    semigallia_contacts_crops()['mobile'],
    'a Contacts mobile override is stored independently'
);
semigallia_position_assert_same(false, isset(semigallia_contacts_crops()['tablet']), 'Contacts tablet inherits desktop when it is not overridden');
$contacts_device_styles = semigallia_image_device_crop_styles(semigallia_contacts_crops());
semigallia_position_assert_same(true, str_contains($contacts_device_styles, '--desktop-position:40% 60%'), 'saved Contacts desktop settings become public CSS variables');
semigallia_position_assert_same(true, str_contains($contacts_device_styles, '--mobile-position:12% 88%'), 'saved Contacts mobile settings become public CSS variables');
semigallia_position_assert_same(false, str_contains($contacts_device_styles, '--tablet-'), 'an inherited Contacts tablet crop does not emit a separate tablet override');
semigallia_position_assert_same(
    semigallia_contacts_crops(),
    semigallia_contacts_crops(),
    'Contacts crop settings stay shared and do not depend on language'
);
semigallia_position_assert_same(
    'club@example.com',
    semigallia_contacts_group()['email'],
    'Contacts crop storage leaves unrelated contact fields unchanged'
);

$posted = semigallia_posted_device_crops(
    array(
        'desktop' => array('fit' => 'cover', 'x' => 40, 'y' => 60, 'zoom' => 100),
        'tablet' => array('override' => '1', 'fit' => 'contain', 'x' => 10, 'y' => 20, 'zoom' => 150),
        'mobile' => array('fit' => 'cover', 'x' => 1, 'y' => 2, 'zoom' => 200),
    ),
    $center_defaults
);
semigallia_position_assert_same(true, isset($posted['tablet']), 'an enabled tablet override is stored');
semigallia_position_assert_same(false, isset($posted['mobile']), 'a disabled mobile override is not stored');

$members_php = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/members.php');
$contacts_php = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/contacts.php');
$hero_php = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/admin-hero.php');
$album_php = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/admin-gallery.php');
$editor_php = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/includes/image-positioning.php');
$members_public = (string) file_get_contents($semigallia_root . '/wp-content/themes/semigallia/template-parts/members.php');
$contacts_public = (string) file_get_contents($semigallia_root . '/wp-content/themes/semigallia/template-parts/contacts.php');
$members_css = (string) file_get_contents($semigallia_root . '/wp-content/themes/semigallia/assets/css/members.css');
$contacts_css = (string) file_get_contents($semigallia_root . '/wp-content/themes/semigallia/assets/css/contacts.css');

semigallia_position_assert_same(true, str_contains($members_php, 'semigallia_render_image_positioning_editor'), 'member editing uses the shared positioning editor');
semigallia_position_assert_same(true, str_contains($contacts_php, 'semigallia_render_image_positioning_editor'), 'Contacts editing uses the shared positioning editor');
semigallia_position_assert_same(true, str_contains($hero_php, 'semigallia_render_image_positioning_editor'), 'Hero editing uses the shared positioning editor');
semigallia_position_assert_same(true, str_contains($album_php, 'semigallia_render_image_positioning_editor'), 'album editing uses the shared positioning editor');
semigallia_position_assert_same(true, str_contains($members_php, "'devices' => true"), 'member positioning uses the shared device selector');
semigallia_position_assert_same(true, str_contains($contacts_php, "'devices' => true"), 'Contacts positioning uses the shared device selector');
semigallia_position_assert_same(true, str_contains($hero_php, "'devices' => true"), 'Hero positioning uses the shared device selector');
semigallia_position_assert_same(true, str_contains($album_php, "'devices' => true"), 'album positioning uses the shared device selector');
semigallia_position_assert_same(true, str_contains($editor_php, 'Dators (1440 px)'), 'the shared device selector keeps the desktop Latvian label');
semigallia_position_assert_same(true, str_contains($editor_php, 'Planšete (900 px)'), 'the shared device selector keeps the tablet Latvian label');
semigallia_position_assert_same(true, str_contains($editor_php, 'Telefons (390 px)'), 'the shared device selector keeps the mobile Latvian label');
semigallia_position_assert_same(false, str_contains($members_php, 'Hero'), 'member positioning help does not refer to the Hero section');
semigallia_position_assert_same(false, str_contains($contacts_php, 'Hero'), 'Contacts positioning help does not refer to the Hero section');
semigallia_position_assert_same(true, str_contains($members_php, 'semigallia-member-preview'), 'member previews use the member card frame');
semigallia_position_assert_same(true, str_contains($contacts_php, 'semigallia-contacts-preview'), 'Contacts previews use the Contacts photograph frame');
$admin_css = (string) file_get_contents($semigallia_root . '/wp-content/plugins/semigallia-core/assets/admin.css');
semigallia_position_assert_same(true, str_contains($admin_css, '.semigallia-member-preview') && str_contains($admin_css, 'aspect-ratio: 3 / 4'), 'the member preview keeps the 3:4 card photograph proportion');
semigallia_position_assert_same(true, str_contains($admin_css, '.semigallia-contacts-preview') && str_contains($admin_css, 'aspect-ratio: 4 / 3'), 'the Contacts preview keeps the 4:3 photograph proportion');
semigallia_position_assert_same(false, str_contains($members_php, 'semigallia-hero-preview'), 'member previews do not use Hero proportions');
semigallia_position_assert_same(false, str_contains($contacts_php, 'semigallia-banner-preview'), 'Contacts previews do not use album banner proportions');
semigallia_position_assert_same(true, str_contains($members_php, 'Atjaunot noklusējuma iestatījumus'), 'member reset restores the member defaults');
semigallia_position_assert_same(true, str_contains($members_php, 'Izvēlēties fotogrāfiju'), 'member editing keeps the existing select control');
semigallia_position_assert_same(true, str_contains($members_php, 'Noņemt fotogrāfiju'), 'member editing keeps the existing remove control');
semigallia_position_assert_same(true, str_contains($members_php, '_semigallia_member_crop'), 'member crop settings are stored on the member record');
semigallia_position_assert_same(false, str_contains($members_php, 'update_post_meta($photo_id'), 'member crop settings are not stored on the attachment');
semigallia_position_assert_same(true, str_contains($editor_php, 'Pielāgot fotogrāfijas novietojumu'), 'advanced positioning stays collapsed under the Latvian summary');
semigallia_position_assert_same(true, str_contains($editor_php, '<details class="semigallia-positioning__details">'), 'the shared editor uses a collapsed details element');
semigallia_position_assert_same(false, str_contains($editor_php, '<details class="semigallia-positioning__details" open'), 'the shared editor is collapsed by default');
semigallia_position_assert_same(true, str_contains($editor_php, '<?php echo $has_image ? \'\' : \'hidden\'; ?>'), 'the editor is hidden when no photograph is selected');
semigallia_position_assert_same(false, str_contains($members_php, 'data-semigallia-media-preview'), 'member editing does not keep a duplicate photograph preview');
semigallia_position_assert_same(false, str_contains($contacts_php, 'data-semigallia-media-preview'), 'Contacts editing does not keep a duplicate photograph preview');
semigallia_position_assert_same(true, str_contains($members_css, 'center 18%'), 'the public member card keeps the approved 18 percent fallback');
semigallia_position_assert_same(true, str_contains($members_css, 'aspect-ratio: 3 / 4'), 'the public member card keeps the 3:4 crop');
semigallia_position_assert_same(true, str_contains($contacts_css, 'aspect-ratio: 4 / 3'), 'the public Contacts photograph keeps the 4:3 crop');
semigallia_position_assert_same(true, str_contains($members_public, 'semigallia_image_device_crop_styles'), 'public member cards apply saved device crop settings');
semigallia_position_assert_same(true, str_contains($contacts_public, 'semigallia_image_device_crop_styles'), 'the public Contacts photograph applies saved device crop settings');
semigallia_position_assert_same(true, str_contains($members_css, '--tablet-fit, var(--desktop-fit, cover)'), 'member tablet crops inherit desktop until overridden');
semigallia_position_assert_same(true, str_contains($members_css, '@media (min-width: 1100px)'), 'member desktop crops use the existing 1100 pixel breakpoint');
semigallia_position_assert_same(true, str_contains($contacts_css, '--mobile-fit, var(--desktop-fit, cover)'), 'Contacts mobile crops inherit desktop until overridden');
semigallia_position_assert_same(true, str_contains($contacts_css, '@media (min-width: 768px)'), 'Contacts tablet crops use the existing 768 pixel breakpoint');
semigallia_position_assert_same(true, str_contains($members_public, "'loading' => 'lazy'"), 'member photographs stay lazy-loaded');
semigallia_position_assert_same(true, str_contains($contacts_public, "'loading' => 'lazy'"), 'the Contacts photograph stays lazy-loaded');
semigallia_position_assert_same(true, str_contains($members_public, 'srcset|src|sizes'), 'member photographs keep the existing srcset deferral');
semigallia_position_assert_same(true, str_contains($contacts_public, "'sizes' =>"), 'the Contacts photograph keeps the existing sizes attribute');
semigallia_position_assert_same(false, str_contains($members_php, "'devices' => false"), 'member positioning no longer uses a single-device editor');
semigallia_position_assert_same(false, str_contains($contacts_php, "'devices' => false"), 'Contacts positioning no longer uses a single-device editor');
semigallia_position_assert_same(true, str_contains($members_public, 'semigallia-member'), 'member photographs keep the existing member image size');
semigallia_position_assert_same(true, str_contains($contacts_public, "'large'"), 'the Contacts photograph keeps the existing large size');
semigallia_position_assert_same(false, str_contains($members_public, 'admin.js'), 'the public member section does not load the admin editor script');
semigallia_position_assert_same(false, is_file($semigallia_root . '/wp-content/themes/semigallia/assets/js/image-positioning.js'), 'public pages do not gain a positioning script');

if ($semigallia_failures > 0) {
    fwrite(STDERR, $semigallia_failures . " check(s) failed.\n");
    exit(1);
}

echo "All image positioning checks passed.\n";
