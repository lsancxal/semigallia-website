<?php
/**
 * Homepage section visibility.
 *
 * Each section stores enabled in its existing semigallia_content group.
 * A missing value stays visible, which preserves sections saved before this
 * control existed. Instagram uses the same key and is not stored twice.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Public sections that can be hidden without removing their saved content.
 *
 * Hero has no menu item of its own. Sākums stays available so the header
 * still opens the homepage when the hero is hidden.
 *
 * @return array<string, string>
 */
function semigallia_section_nav_classes(): array
{
    return array(
        'about' => 'semigallia-nav-about',
        'members' => 'semigallia-nav-members',
        'events' => 'semigallia-nav-events',
        'instagram' => 'semigallia-nav-instagram',
        'contacts' => 'semigallia-nav-contact',
    );
}

/**
 * Whether a homepage section is shown. Unknown sections stay visible.
 */
function semigallia_section_enabled(string $section): bool
{
    if (!in_array($section, array('hero', 'about', 'members', 'events', 'instagram', 'contacts'), true)) {
        return true;
    }

    $stored = get_option('semigallia_content');
    $group = is_array($stored) && isset($stored[$section]) && is_array($stored[$section]) ? $stored[$section] : array();

    return !array_key_exists('enabled', $group) || (string) $group['enabled'] !== '0';
}

/**
 * Checkbox value from a section form. The hidden 0 field makes an unchecked box explicit.
 *
 * @param array<string, mixed> $posted
 */
function semigallia_posted_section_enabled(array $posted): string
{
    return isset($posted['enabled']) && (string) $posted['enabled'] === '1' ? '1' : '0';
}

/**
 * The same visibility row used by every section form.
 */
function semigallia_render_section_visibility_fields(string $section, string $sentence): void
{
    $id = 'semigallia-' . $section . '-enabled';
    ?>
    <tr>
        <th scope="row">Sadaļas redzamība</th>
        <td>
            <input type="hidden" name="<?php echo esc_attr($section); ?>[enabled]" value="0">
            <label for="<?php echo esc_attr($id); ?>">
                <input type="checkbox" name="<?php echo esc_attr($section); ?>[enabled]" id="<?php echo esc_attr($id); ?>" value="1" <?php checked(semigallia_section_enabled($section)); ?>>
                <?php echo esc_html($sentence); ?>
            </label>
        </td>
    </tr>
    <?php
}

/**
 * Visibility form for the member and event list screens.
 *
 * @param array{capability: string, post_type: string} $config
 */
function semigallia_render_section_visibility_form(string $group, array $config, string $sentence): void
{
    if (!current_user_can($config['capability'])) {
        return;
    }
    ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('semigallia_save_' . $group . '_visibility', 'semigallia_visibility_nonce'); ?>
        <input type="hidden" name="action" value="semigallia_save_section_visibility">
        <input type="hidden" name="semigallia_visibility_group" value="<?php echo esc_attr($group); ?>">
        <table class="form-table" role="presentation">
            <?php semigallia_render_section_visibility_fields($group, $sentence); ?>
        </table>
        <?php submit_button('Saglabāt redzamību'); ?>
    </form>
    <?php
}

/**
 * Save visibility without replacing the section's other saved fields.
 */
function semigallia_save_section_visibility(): void
{
    $groups = semigallia_button_label_groups();
    $group = isset($_POST['semigallia_visibility_group']) ? sanitize_key(wp_unslash($_POST['semigallia_visibility_group'])) : '';
    if (!isset($groups[$group])) {
        wp_die(esc_html('Nezināma sadaļa.'), esc_html('Pieeja liegta'), array('response' => 403));
    }

    semigallia_require_cap($groups[$group]['capability']);
    check_admin_referer('semigallia_save_' . $group . '_visibility', 'semigallia_visibility_nonce');

    $posted = isset($_POST[$group]) && is_array($_POST[$group]) ? wp_unslash($_POST[$group]) : array();
    semigallia_merge_content_group(
        $group,
        array(
            'enabled' => semigallia_posted_section_enabled($posted),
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
add_action('admin_post_semigallia_save_section_visibility', 'semigallia_save_section_visibility');

/**
 * Remove menu items whose sections are hidden.
 *
 * The members item is also removed when the section is visible but has no
 * published members, which is the existing empty-section behavior.
 * The home item is never removed.
 *
 * @param WP_Post[] $items Menu items.
 * @return WP_Post[]
 */
function semigallia_hide_disabled_section_menu_items(array $items): array
{
    $remove = array();
    foreach (semigallia_section_nav_classes() as $section => $class) {
        if (!semigallia_section_enabled($section)) {
            $remove[] = $class;
        }
    }

    if (
        semigallia_section_enabled('members')
        && function_exists('semigallia_members_for_front')
        && semigallia_members_for_front() === array()
        && !in_array('semigallia-nav-members', $remove, true)
    ) {
        $remove[] = 'semigallia-nav-members';
    }

    if ($remove === array()) {
        return $items;
    }

    return array_values(
        array_filter(
            $items,
            static function ($item) use ($remove): bool {
                $classes = is_object($item) ? (array) $item->classes : array();
                foreach ($remove as $class) {
                    if (in_array($class, $classes, true)) {
                        return false;
                    }
                }

                return true;
            }
        )
    );
}
add_filter('wp_nav_menu_objects', 'semigallia_hide_disabled_section_menu_items');
