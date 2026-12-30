<?php
/**
 * SEO administration screen.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * SEO administration screen.
 */
function semigallia_seo_admin_menu(): void
{
    add_submenu_page(
        'semigallia',
        'SEO iestatījumi',
        'SEO iestatījumi',
        'semigallia_edit_seo',
        'semigallia-seo',
        'semigallia_render_seo_page'
    );
}
add_action('admin_menu', 'semigallia_seo_admin_menu');

/**
 * SEO administration page.
 */
function semigallia_render_seo_page(): void
{
    semigallia_require_cap('semigallia_edit_seo');

    $image_id = semigallia_seo_image_id();
    $preview = $image_id ? wp_get_attachment_image_url($image_id, 'medium') : '';
    $fields = array(
        'title' => array('Lapas nosaukums', 'text', '50–60'),
        'description' => array('Meta apraksts', 'textarea', '120–160'),
    );
    ?>
    <div class="wrap semigallia-admin">
        <h1>SEO iestatījumi</h1>
        <p>Šeit varat mainīt sākumlapas nosaukumu un aprakstu latviešu un angļu valodā, kā arī attēlu, kas redzams, kad saiti dala sociālajos tīklos.</p>
        <?php
        semigallia_admin_notices(
            array(
                'reset' => array('success', 'Noklusējuma vērtības ir atjaunotas.'),
            )
        );
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_save_seo', 'semigallia_seo_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_save_seo">
            <?php
            semigallia_render_language_fields(
                'seo',
                $fields,
                static function (string $name, string $language): string {
                    return semigallia_seo_admin_text($name, $language);
                },
                'semigallia-seo'
            );
            ?>

            <section class="semigallia-seo-share" data-semigallia-media data-semigallia-media-title="Izvēlieties sociālo tīklu attēlu" data-semigallia-media-button="Izmantot šo attēlu" data-semigallia-media-select-label="Nomainīt attēlu" data-semigallia-media-empty-label="Izvēlēties attēlu">
                <h2>Sociālo tīklu priekšskatījums</h2>
                <p class="description">Ieteicamais attēla izmērs ir 1200 × 630 pikseļi. Ja attēlu neizvēlaties, tiek izmantota Hero fotogrāfija. Ja tās nav, tiek izmantots kluba logo.</p>
                <input type="hidden" name="seo[image_id]" id="semigallia-seo-image" value="<?php echo esc_attr((string) $image_id); ?>" data-semigallia-media-input>
                <p>
                    <button type="button" class="button semigallia-seo-select" data-semigallia-media-select><?php echo esc_html($image_id ? 'Nomainīt attēlu' : 'Izvēlēties attēlu'); ?></button>
                    <button type="button" class="button semigallia-seo-remove" data-semigallia-media-remove <?php echo $image_id ? '' : 'hidden'; ?>>Noņemt attēlu</button>
                </p>
                <div class="semigallia-preview-frame semigallia-preview-frame--social">
                    <img id="semigallia-seo-preview" alt="" src="<?php echo esc_url($preview ? $preview : ''); ?>" <?php echo $preview ? '' : 'hidden'; ?> data-semigallia-media-preview>
                </div>
            </section>
            <?php submit_button('Saglabāt SEO iestatījumus'); ?>
        </form>

        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_reset_seo', 'semigallia_seo_reset_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_reset_seo">
            <?php submit_button('Atjaunot noklusējuma vērtības', 'secondary'); ?>
        </form>
    </div>
    <?php
}

/**
 * Save titles, descriptions, and the sharing image.
 */
function semigallia_save_seo(): void
{
    semigallia_require_cap('semigallia_edit_seo');
    check_admin_referer('semigallia_save_seo', 'semigallia_seo_nonce');

    $posted = isset($_POST['seo']) && is_array($_POST['seo']) ? wp_unslash($_POST['seo']) : array();
    $previous = semigallia_seo_option();
    $image_id = isset($posted['image_id']) ? absint($posted['image_id']) : 0;
    $image_error = false;
    if ($image_id && !wp_attachment_is_image($image_id)) {
        $image_error = true;
        $image_id = isset($previous['image_id']) ? absint($previous['image_id']) : 0;
        if ($image_id && !wp_attachment_is_image($image_id)) {
            $image_id = 0;
        }
    }

    update_option(
        'semigallia_seo',
        array(
            'title' => semigallia_posted_pair($posted, 'title', false),
            'description' => semigallia_posted_pair($posted, 'description', true),
            'image_id' => $image_id,
        ),
        false
    );

    if ($image_error) {
        semigallia_store_image_admin_notice(
            array(
                'kind' => 'upload',
                'code' => 'unsupported',
                'detail' => 'The selected file is not a valid image.',
                'previous_kept' => !empty($previous['image_id']),
                'attachment_id' => isset($previous['image_id']) ? absint($previous['image_id']) : 0,
            )
        );
        semigallia_admin_redirect('semigallia-seo', 'image');
    }

    if ($image_id && function_exists('semigallia_optimize_saved_image')) {
        $optimized = semigallia_optimize_saved_image($image_id, true);
        if (!$optimized) {
            $error = semigallia_image_error($image_id);
            semigallia_store_image_admin_notice(
                array_merge(
                    $error,
                    array(
                        'kind' => 'optimize',
                        'attachment_id' => $image_id,
                        'fallback' => true,
                    )
                )
            );
            semigallia_admin_redirect('semigallia-seo', 'optimize');
        }
        semigallia_admin_redirect('semigallia-seo', 'image_saved');
    }

    semigallia_admin_redirect('semigallia-seo', 'settings_saved');
}
add_action('admin_post_semigallia_save_seo', 'semigallia_save_seo');

/**
 * Restore the approved text and remove the sharing image. Other settings stay unchanged.
 */
function semigallia_reset_seo(): void
{
    semigallia_require_cap('semigallia_edit_seo');
    check_admin_referer('semigallia_reset_seo', 'semigallia_seo_reset_nonce');

    delete_option('semigallia_seo');
    semigallia_admin_redirect('semigallia-seo', 'reset');
}
add_action('admin_post_semigallia_reset_seo', 'semigallia_reset_seo');
