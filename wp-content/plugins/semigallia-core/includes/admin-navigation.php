<?php
/**
 * Navigation label administration page.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Navigation label administration page.
 */
function semigallia_render_navigation_page(): void
{
    semigallia_require_cap('semigallia_edit_navigation');

    $defaults = semigallia_content_defaults();
    $keys = function_exists('semigallia_nav_keys') ? semigallia_nav_keys() : array();
    ?>
    <div class="wrap semigallia-admin">
        <h1>Navigācija</h1>
        <p>Šeit varat mainīt izvēlnes nosaukumus latviešu un angļu valodā. Sadaļu virsraksti, saites un izvēlnes secība paliek nemainīgi. Ja lauku atstājat tukšu, lapā redzams sākotnējais nosaukums.</p>
        <?php semigallia_admin_notices(); ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_save_navigation', 'semigallia_navigation_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_save_navigation">
            <?php foreach ($keys as $key) : ?>
                <?php
                $field = 'nav_' . $key;
                if (!isset($defaults[$field]['lv'])) {
                    continue;
                }
                ?>
                <section class="semigallia-nav-item">
                    <h2><?php echo esc_html($defaults[$field]['lv']); ?></h2>
                    <table class="form-table" role="presentation">
                        <?php foreach (array('lv' => 'Nosaukums (LV)', 'en' => 'Nosaukums (EN)') as $language => $label) : ?>
                            <?php
                            $input_id = 'semigallia-nav-' . $key . '-' . $language;
                            $value = semigallia_admin_value('navigation', $key, $language, $field);
                            ?>
                            <tr>
                                <th scope="row"><label for="<?php echo esc_attr($input_id); ?>"><?php echo esc_html($label); ?></label></th>
                                <td>
                                    <input type="text" name="navigation[<?php echo esc_attr($key); ?>][<?php echo esc_attr($language); ?>]" id="<?php echo esc_attr($input_id); ?>" value="<?php echo esc_attr($value); ?>" class="regular-text">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </section>
            <?php endforeach; ?>
            <?php submit_button('Saglabāt navigāciju'); ?>
        </form>
    </div>
    <?php
}

/**
 * Save navigation labels without changing links or other content groups.
 */
function semigallia_save_navigation(): void
{
    semigallia_require_cap('semigallia_edit_navigation');
    check_admin_referer('semigallia_save_navigation', 'semigallia_navigation_nonce');

    $posted = isset($_POST['navigation']) && is_array($_POST['navigation']) ? wp_unslash($_POST['navigation']) : array();
    $defaults = semigallia_content_defaults();
    $group = array();

    foreach (semigallia_nav_keys() as $key) {
        if (!isset($defaults['nav_' . $key])) {
            continue;
        }
        $group[$key] = semigallia_posted_pair($posted, $key, false);
    }

    semigallia_save_content_group('navigation', $group);

    wp_safe_redirect(
        add_query_arg(
            array(
                'page' => 'semigallia-navigation',
                'semigallia_notice' => 'saved',
            ),
            admin_url('admin.php')
        )
    );
    exit;
}
add_action('admin_post_semigallia_save_navigation', 'semigallia_save_navigation');
