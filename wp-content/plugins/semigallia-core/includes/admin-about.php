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

            <div class="semigallia-languages">
                <?php foreach (array('lv' => 'Latviešu valoda', 'en' => 'Angļu valoda') as $language => $heading) : ?>
                    <section class="semigallia-language">
                        <h2><?php echo esc_html($heading); ?></h2>
                        <table class="form-table" role="presentation">
                            <?php foreach ($fields as $name => $field) : ?>
                                <?php
                                $key = $name === 'title' ? 'about_title' : 'about_text';
                                $value = semigallia_admin_value('about', $name, $language, $key);
                                $input_id = 'semigallia-about-' . $name . '-' . $language;
                                ?>
                                <tr>
                                <th scope="row"><label for="<?php echo esc_attr($input_id); ?>"><?php echo esc_html(semigallia_admin_field_label($field[0], $name, $language)); ?></label></th>
                                <td>
                                        <?php if ($field[1] === 'textarea') : ?>
                                            <textarea name="about[<?php echo esc_attr($name); ?>][<?php echo esc_attr($language); ?>]" id="<?php echo esc_attr($input_id); ?>" rows="8" class="large-text"><?php echo esc_textarea($value); ?></textarea>
                                            <p class="description">Varat rakstīt vairākas rindkopas. Katra tukša rinda sāk jaunu rindkopu.</p>
                                        <?php else : ?>
                                            <input type="text" name="about[<?php echo esc_attr($name); ?>][<?php echo esc_attr($language); ?>]" id="<?php echo esc_attr($input_id); ?>" value="<?php echo esc_attr($value); ?>" class="regular-text">
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    </section>
                <?php endforeach; ?>
            </div>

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

    wp_safe_redirect(
        add_query_arg(
            array(
                'page' => 'semigallia-about',
                'semigallia_notice' => 'saved',
            ),
            admin_url('admin.php')
        )
    );
    exit;
}
add_action('admin_post_semigallia_save_about', 'semigallia_save_about');
