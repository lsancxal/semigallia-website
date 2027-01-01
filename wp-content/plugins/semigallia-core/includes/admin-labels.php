<?php
/**
 * Section headings and expand labels on the member and event lists.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Button-label settings for the member and event list screens.
 *
 * @return array<string, array{capability: string, post_type: string, title: string, more: string, less: string}>
 */
function semigallia_button_label_groups(): array
{
    return array(
        'members' => array(
            'capability' => 'edit_semigallia_members',
            'post_type' => SEMIGALLIA_MEMBER_TYPE,
            'title' => 'members_title',
            'more' => 'members_more',
            'less' => 'members_less',
        ),
        'events' => array(
            'capability' => 'edit_semigallia_events',
            'post_type' => SEMIGALLIA_EVENT_TYPE,
            'title' => 'events_title',
            'more' => 'events_more',
            'less' => 'events_less',
        ),
        'gallery' => array(
            'capability' => 'edit_semigallia_albums',
            'post_type' => SEMIGALLIA_ALBUM_TYPE,
            'title' => 'gallery_title',
            'more' => 'gallery_more',
            'less' => 'gallery_less',
        ),
    );
}

/**
 * "Pogu teksti" on the existing member and event list pages.
 */
function semigallia_render_button_label_section(): void
{
    global $pagenow;

    if ($pagenow !== 'edit.php') {
        return;
    }

    $post_type = isset($_GET['post_type']) ? sanitize_key(wp_unslash($_GET['post_type'])) : '';
    foreach (semigallia_button_label_groups() as $group => $config) {
        if ($post_type !== $config['post_type'] || !current_user_can($config['capability'])) {
            continue;
        }

        semigallia_admin_notices();
        semigallia_render_section_visibility_form($group);
        semigallia_render_section_heading($group, $config);
        semigallia_render_button_labels($group, $config);
        if ($group === 'gallery') {
            semigallia_render_gallery_album_labels();
            semigallia_render_gallery_lightbox_labels();
        }
        return;
    }

    if ($post_type === SEMIGALLIA_SPONSOR_TYPE && current_user_can('edit_semigallia_sponsors')) {
        semigallia_admin_notices();
        semigallia_render_section_visibility_form('sponsors');
        semigallia_render_section_heading(
            'sponsors',
            array(
                'capability' => 'edit_semigallia_sponsors',
                'post_type' => SEMIGALLIA_SPONSOR_TYPE,
                'title' => 'sponsors_title',
            )
        );
    }
}
add_action('all_admin_notices', 'semigallia_render_button_label_section');

/**
 * Section heading fields above the other settings on a list screen.
 *
 * @param array{capability: string, post_type: string, title: string, more?: string, less?: string} $config
 */
function semigallia_render_section_heading(string $group, array $config): void
{
    ?>
    <div class="semigallia-section-heading">
        <h2>Sadaļas virsraksts</h2>
        <p>Šis teksts redzams kā sadaļas virsraksts publiskajā lapā. Izvēlnes nosaukums, saite un izskats nemainās. Garāks virsraksts pāriet jaunā rindā. Ja lauku atstājat tukšu, paliek sākotnējais virsraksts.<?php echo $group === 'events' ? ' Pasākumu lapā var mainīt arī ievadu, tukšās sadaļas paziņojumu un statusu “Notiek šobrīd”.' : ''; ?></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_save_' . $group . '_heading', 'semigallia_heading_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_save_section_heading">
            <input type="hidden" name="semigallia_heading_group" value="<?php echo esc_attr($group); ?>">
            <?php
            $heading_fields = array(
                'title' => array('Sadaļas virsraksts', 'text'),
            );
            if ($group === 'events') {
                $heading_fields['intro'] = array('Ievads', 'textarea');
                $heading_fields['empty'] = array('Paziņojums, ja pasākumu nav', 'textarea');
                $heading_fields['now'] = array('Statuss “Notiek šobrīd”', 'text');
            }
            semigallia_render_language_fields(
                $group,
                $heading_fields,
                static function (string $name, string $language) use ($group, $config): string {
                    $keys = array(
                        'title' => $config['title'],
                        'intro' => 'events_intro',
                        'empty' => 'events_empty',
                        'now' => 'events_now',
                    );

                    return semigallia_admin_value($group, $name, $language, $keys[$name]);
                },
                'semigallia-' . $group
            );
            ?>
            <?php submit_button($group === 'events' ? 'Saglabāt sadaļas tekstus' : 'Saglabāt virsrakstu'); ?>
        </form>
    </div>
    <?php
}

/**
 * Save one section heading without changing its other settings or the navigation labels.
 */
function semigallia_save_section_heading(): void
{
    $groups = semigallia_button_label_groups();
    $groups['sponsors'] = array(
        'capability' => 'edit_semigallia_sponsors',
        'post_type' => SEMIGALLIA_SPONSOR_TYPE,
        'title' => 'sponsors_title',
    );
    $group = isset($_POST['semigallia_heading_group']) ? sanitize_key(wp_unslash($_POST['semigallia_heading_group'])) : '';
    if (!isset($groups[$group])) {
        wp_die(esc_html('Nezināma sadaļa.'), esc_html('Pieeja liegta'), array('response' => 403));
    }

    semigallia_require_cap($groups[$group]['capability']);
    check_admin_referer('semigallia_save_' . $group . '_heading', 'semigallia_heading_nonce');

    $posted = isset($_POST[$group]) && is_array($_POST[$group]) ? wp_unslash($_POST[$group]) : array();
    $fields = array(
        'title' => semigallia_posted_pair($posted, 'title', false),
    );
    if ($group === 'events') {
        $fields['intro'] = semigallia_posted_pair($posted, 'intro', true);
        $fields['empty'] = semigallia_posted_pair($posted, 'empty', true);
        $fields['now'] = semigallia_posted_pair($posted, 'now', false);
    }
    semigallia_merge_content_group($group, $fields);

    wp_safe_redirect(
        add_query_arg(
            array(
                'post_type' => $groups[$group]['post_type'],
                'semigallia_notice' => 'saved',
            ),
            admin_url('edit.php')
        )
    );
    exit;
}
add_action('admin_post_semigallia_save_section_heading', 'semigallia_save_section_heading');

/**
 * Four independent labels: expand and collapse, in Latvian and English.
 *
 * @param array{capability: string, post_type: string, title: string, more: string, less: string} $config
 */
function semigallia_render_button_labels(string $group, array $config): void
{
    ?>
    <div class="semigallia-button-labels">
        <h2>Pogu teksti</h2>
        <p>Šeit varat mainīt pogas tekstu, kas atver un aizver pārējās kartītes. Latviešu un angļu teksts, kā arī abi pogas stāvokļi, tiek glabāti atsevišķi. Poga, tās vieta un darbība paliek nemainīgas. Ja lauku atstājat tukšu, lapā redzams sākotnējais teksts.</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_save_' . $group . '_buttons', 'semigallia_buttons_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_save_button_labels">
            <input type="hidden" name="semigallia_button_group" value="<?php echo esc_attr($group); ?>">
            <?php
            semigallia_render_language_fields(
                $group,
                array(
                    'more' => array('Izvēršanas pogas teksts', 'text'),
                    'less' => array('Sakļaušanas pogas teksts', 'text'),
                ),
                static function (string $name, string $language) use ($group, $config): string {
                    $default_key = $name === 'more' ? $config['more'] : $config['less'];

                    return semigallia_admin_value($group, $name, $language, $default_key);
                },
                'semigallia-' . $group
            );
            ?>
            <?php submit_button('Saglabāt pogu tekstus'); ?>
        </form>
    </div>
    <?php
}

/**
 * Save one section's button labels without changing any other content group.
 */
function semigallia_save_button_labels(): void
{
    $groups = semigallia_button_label_groups();
    $group = isset($_POST['semigallia_button_group']) ? sanitize_key(wp_unslash($_POST['semigallia_button_group'])) : '';
    if (!isset($groups[$group])) {
        wp_die(esc_html('Nezināma pogu tekstu grupa.'), esc_html('Pieeja liegta'), array('response' => 403));
    }

    semigallia_require_cap($groups[$group]['capability']);
    check_admin_referer('semigallia_save_' . $group . '_buttons', 'semigallia_buttons_nonce');

    $posted = isset($_POST[$group]) && is_array($_POST[$group]) ? wp_unslash($_POST[$group]) : array();
    semigallia_merge_content_group(
        $group,
        array(
            'more' => semigallia_posted_pair($posted, 'more', false),
            'less' => semigallia_posted_pair($posted, 'less', false),
        )
    );

    wp_safe_redirect(
        add_query_arg(
            array(
                'post_type' => $groups[$group]['post_type'],
                'semigallia_notice' => 'saved',
            ),
            admin_url('edit.php')
        )
    );
    exit;
}
add_action('admin_post_semigallia_save_button_labels', 'semigallia_save_button_labels');

/**
 * Album-page labels edited on the gallery list.
 *
 * @return array<string, array{0: string, 1: string}>
 */
function semigallia_gallery_album_label_fields(): array
{
    return array(
        'back' => array('Atpakaļsaite', 'gallery_back'),
        'share' => array('Dalīšanās poga', 'gallery_share'),
        'copied' => array('Paziņojums, ka saite nokopēta', 'gallery_copied'),
        'photos_more' => array('Poga “Rādīt vairāk”', 'gallery_photos_more'),
        'count_one' => array('Fotogrāfiju skaits vienskaitlī', 'gallery_count_one'),
        'count_few' => array('Fotogrāfiju skaits daudzskaitlī', 'gallery_count_few'),
        'count_many' => array('Fotogrāfiju skaits ģenitīvā', 'gallery_count_many'),
        'progress' => array('Ielādes progress', 'gallery_progress'),
        'photographer' => array('Fotogrāfa uzraksts', 'gallery_photographer'),
        'loading' => array('Ielādes paziņojums', 'gallery_loading'),
        'error' => array('Kļūdas paziņojums', 'gallery_error'),
        'retry' => array('Poga “Mēģināt vēlreiz”', 'gallery_retry'),
        'copied_photo' => array('Paziņojums, ka fotogrāfijas saite nokopēta', 'gallery_copied_photo'),
    );
}

/**
 * Lightbox control labels for screen readers, edited on the gallery list.
 *
 * @return array<string, array{0: string, 1: string}>
 */
function semigallia_gallery_lightbox_label_fields(): array
{
    return array(
        'close' => array('Aizvērt fotogrāfiju', 'gallery_close'),
        'prev' => array('Iepriekšējā fotogrāfija', 'gallery_prev'),
        'next' => array('Nākamā fotogrāfija', 'gallery_next'),
        'zoom' => array('Tuvināt fotogrāfiju', 'gallery_zoom'),
        'zoom_out' => array('Tālināt fotogrāfiju', 'gallery_zoom_out'),
        'share_photo' => array('Dalīties ar fotogrāfiju', 'gallery_share_photo'),
        'thumbs' => array('Rādīt sīktēlus', 'gallery_thumbs'),
        'thumbs_hide' => array('Paslēpt sīktēlus', 'gallery_thumbs_hide'),
    );
}

/**
 * Multilingual album-page labels on the gallery list.
 */
function semigallia_render_gallery_album_labels(): void
{
    $fields = array();
    foreach (semigallia_gallery_album_label_fields() as $name => $field) {
        $fields[$name] = array($field[0], 'text');
    }
    ?>
    <div class="semigallia-button-labels">
        <h2>Albuma lapas teksti</h2>
        <p>Šeit varat mainīt albuma lapas saites, pogas, skaita un progresa tekstus, fotogrāfa uzrakstu, kā arī ielādes un kļūdas paziņojumus. Skaita un progresa tekstos paliek vietturis {count}, {shown} vai {total}. Ja lauku atstājat tukšu, lapā redzams sākotnējais teksts.</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_save_gallery_album_labels', 'semigallia_gallery_labels_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_save_gallery_album_labels">
            <?php
            semigallia_render_language_fields(
                'gallery',
                $fields,
                static function (string $name, string $language): string {
                    $fields = semigallia_gallery_album_label_fields();

                    return semigallia_admin_value('gallery', $name, $language, $fields[$name][1]);
                },
                'semigallia-gallery-album'
            );
            ?>
            <?php submit_button('Saglabāt albuma lapas tekstus'); ?>
        </form>
    </div>
    <?php
}

/**
 * Screen-reader labels for the photograph lightbox.
 */
function semigallia_render_gallery_lightbox_labels(): void
{
    $fields = array();
    foreach (semigallia_gallery_lightbox_label_fields() as $name => $field) {
        $fields[$name] = array($field[0], 'text');
    }
    ?>
    <div class="semigallia-button-labels">
        <h2>Ekrāna lasītāja teksti</h2>
        <p>Šie teksti ir paredzēti ekrāna lasītājiem un lapā netiek rādīti. Tie nosauc fotogrāfijas aizvēršanas, tālummaiņas, dalīšanās, sīktēlu, iepriekšējās un nākamās fotogrāfijas pogas. Ja lauku atstājat tukšu, paliek sākotnējais teksts.</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_save_gallery_lightbox_labels', 'semigallia_gallery_lightbox_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_save_gallery_lightbox_labels">
            <?php
            semigallia_render_language_fields(
                'gallery',
                $fields,
                static function (string $name, string $language): string {
                    $fields = semigallia_gallery_lightbox_label_fields();

                    return semigallia_admin_value('gallery', $name, $language, $fields[$name][1]);
                },
                'semigallia-gallery-lightbox'
            );
            ?>
            <?php submit_button('Saglabāt ekrāna lasītāja tekstus'); ?>
        </form>
    </div>
    <?php
}

/**
 * Save one gallery label group without changing the other gallery fields.
 *
 * @param array<string, array{0: string, 1: string}> $label_fields
 */
function semigallia_save_gallery_label_fields(array $label_fields, string $nonce_action, string $nonce_name): void
{
    semigallia_require_cap('edit_semigallia_albums');
    check_admin_referer($nonce_action, $nonce_name);

    $posted = isset($_POST['gallery']) && is_array($_POST['gallery']) ? wp_unslash($_POST['gallery']) : array();
    $fields = array();
    foreach (array_keys($label_fields) as $name) {
        $fields[$name] = semigallia_posted_pair($posted, $name, false);
    }
    semigallia_merge_content_group('gallery', $fields);

    wp_safe_redirect(
        add_query_arg(
            array(
                'post_type' => SEMIGALLIA_ALBUM_TYPE,
                'semigallia_notice' => 'saved',
            ),
            admin_url('edit.php')
        )
    );
    exit;
}

/**
 * Save album-page labels without changing the gallery heading, homepage buttons, or lightbox labels.
 */
function semigallia_save_gallery_album_labels(): void
{
    semigallia_save_gallery_label_fields(
        semigallia_gallery_album_label_fields(),
        'semigallia_save_gallery_album_labels',
        'semigallia_gallery_labels_nonce'
    );
}
add_action('admin_post_semigallia_save_gallery_album_labels', 'semigallia_save_gallery_album_labels');

/**
 * Save lightbox screen-reader labels without changing the other gallery texts.
 */
function semigallia_save_gallery_lightbox_labels(): void
{
    semigallia_save_gallery_label_fields(
        semigallia_gallery_lightbox_label_fields(),
        'semigallia_save_gallery_lightbox_labels',
        'semigallia_gallery_lightbox_nonce'
    );
}
add_action('admin_post_semigallia_save_gallery_lightbox_labels', 'semigallia_save_gallery_lightbox_labels');
