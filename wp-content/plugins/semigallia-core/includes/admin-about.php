<?php
/**
 * About administration page.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * About administration page.
 */
function semigallia_render_about_page(): void
{
    semigallia_require_cap('semigallia_edit_about');

    $fields = array(
        'title' => array('Sadaļas virsraksts', 'text'),
        'text' => array('Apraksts', 'textarea'),
    );
    ?>
    <div class="wrap semigallia-admin">
        <h1>Par Semigallia</h1>
        <p>Šeit varat mainīt sadaļas virsrakstu un aprakstu. Tukša rinda aprakstā sāk jaunu rindkopu.</p>
        <?php semigallia_admin_notices(); ?>
        <?php semigallia_render_section_visibility_form('about'); ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_save_about', 'semigallia_about_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_save_about">

            <?php
            semigallia_render_language_fields(
                'about',
                $fields,
                static function (string $name, string $language): string {
                    $key = $name === 'title' ? 'about_title' : 'about_text';

                    return semigallia_admin_value('about', $name, $language, $key);
                },
                'semigallia-about'
            );
            ?>
            <p class="description">Varat rakstīt vairākas rindkopas. Katra tukša rinda sāk jaunu rindkopu.</p>

            <?php submit_button('Saglabāt sadaļu Par Semigallia'); ?>
        </form>
    </div>
    <?php
}

/**
 * Save the About page.
 */
function semigallia_save_about(): void
{
    semigallia_require_cap('semigallia_edit_about');
    check_admin_referer('semigallia_save_about', 'semigallia_about_nonce');

    $posted = isset($_POST['about']) && is_array($_POST['about']) ? wp_unslash($_POST['about']) : array();

    semigallia_save_content_group(
        'about',
        semigallia_with_stored_enabled(
            'about',
            array(
                'title' => semigallia_posted_pair($posted, 'title', false),
                'text' => semigallia_posted_pair($posted, 'text', true),
            )
        )
    );

    semigallia_admin_redirect('semigallia-about', 'saved');
}
add_action('admin_post_semigallia_save_about', 'semigallia_save_about');
