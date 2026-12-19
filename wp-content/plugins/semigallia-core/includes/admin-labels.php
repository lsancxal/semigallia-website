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

        if (isset($_GET['semigallia_notice']) && sanitize_key(wp_unslash($_GET['semigallia_notice'])) === 'saved') {
            echo '<div class="notice notice-success is-dismissible"><p>Izmaiņas ir saglabātas.</p></div>';
        }
        semigallia_render_section_visibility_form($group);
        semigallia_render_section_heading($group, $config);
        semigallia_render_button_labels($group, $config);
        return;
    }
}
add_action('all_admin_notices', 'semigallia_render_button_label_section');

/**
 * Section heading fields above the other settings on a list screen.
 *
 * @param array{capability: string, post_type: string, title: string, more: string, less: string} $config
 */
function semigallia_render_section_heading(string $group, array $config): void
{
    ?>
    <div class="semigallia-section-heading">
        <h2>Sadaļas virsraksts</h2>
        <p>Šis teksts redzams kā sadaļas virsraksts publiskajā lapā. Izvēlnes nosaukums, saite un izskats nemainās. Garāks virsraksts pāriet jaunā rindā. Ja lauku atstājat tukšu, paliek sākotnējais virsraksts.</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_save_' . $group . '_heading', 'semigallia_heading_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_save_section_heading">
            <input type="hidden" name="semigallia_heading_group" value="<?php echo esc_attr($group); ?>">
            <table class="form-table" role="presentation">
                <?php foreach (array('lv' => 'Sadaļas virsraksts (LV)', 'en' => 'Sadaļas virsraksts (EN)') as $language => $label) : ?>
                    <?php
                    $input_id = 'semigallia-' . $group . '-title-' . $language;
                    $value = semigallia_admin_value($group, 'title', $language, $config['title']);
                    ?>
                    <tr>
                        <th scope="row"><label for="<?php echo esc_attr($input_id); ?>"><?php echo esc_html($label); ?></label></th>
                        <td>
                            <input type="text" name="<?php echo esc_attr($group); ?>[title][<?php echo esc_attr($language); ?>]" id="<?php echo esc_attr($input_id); ?>" value="<?php echo esc_attr($value); ?>" class="regular-text">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <?php submit_button('Saglabāt virsrakstu'); ?>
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
    $group = isset($_POST['semigallia_heading_group']) ? sanitize_key(wp_unslash($_POST['semigallia_heading_group'])) : '';
    if (!isset($groups[$group])) {
        wp_die(esc_html('Nezināma sadaļa.'), esc_html('Pieeja liegta'), array('response' => 403));
    }

    semigallia_require_cap($groups[$group]['capability']);
    check_admin_referer('semigallia_save_' . $group . '_heading', 'semigallia_heading_nonce');

    $posted = isset($_POST[$group]) && is_array($_POST[$group]) ? wp_unslash($_POST[$group]) : array();
    semigallia_merge_content_group(
        $group,
        array(
            'title' => semigallia_posted_pair($posted, 'title', false),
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
add_action('admin_post_semigallia_save_section_heading', 'semigallia_save_section_heading');

/**
 * Four independent labels: expand and collapse, in Latvian and English.
 *
 * @param array{capability: string, post_type: string, title: string, more: string, less: string} $config
 */
function semigallia_render_button_labels(string $group, array $config): void
{
    $fields = array(
        array('more', 'lv', 'Izvēršanas pogas teksts (LV)'),
        array('more', 'en', 'Izvēršanas pogas teksts (EN)'),
        array('less', 'lv', 'Sakļaušanas pogas teksts (LV)'),
        array('less', 'en', 'Sakļaušanas pogas teksts (EN)'),
    );
    ?>
    <div class="semigallia-button-labels">
        <h2>Pogu teksti</h2>
        <p>Šeit varat mainīt pogas tekstu, kas atver un aizver pārējās kartītes. Latviešu un angļu teksts, kā arī abi pogas stāvokļi, tiek glabāti atsevišķi. Poga, tās vieta un darbība paliek nemainīgas. Ja lauku atstājat tukšu, lapā redzams sākotnējais teksts.</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_save_' . $group . '_buttons', 'semigallia_buttons_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_save_button_labels">
            <input type="hidden" name="semigallia_button_group" value="<?php echo esc_attr($group); ?>">
            <table class="form-table" role="presentation">
                <?php foreach ($fields as $field) : ?>
                    <?php
                    $input_id = 'semigallia-' . $group . '-' . $field[0] . '-' . $field[1];
                    $default_key = $field[0] === 'more' ? $config['more'] : $config['less'];
                    $value = semigallia_admin_value($group, $field[0], $field[1], $default_key);
                    ?>
                    <tr>
                        <th scope="row"><label for="<?php echo esc_attr($input_id); ?>"><?php echo esc_html($field[2]); ?></label></th>
                        <td>
                            <input type="text" name="<?php echo esc_attr($group); ?>[<?php echo esc_attr($field[0]); ?>][<?php echo esc_attr($field[1]); ?>]" id="<?php echo esc_attr($input_id); ?>" value="<?php echo esc_attr($value); ?>" class="regular-text">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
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
