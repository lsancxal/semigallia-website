<?php
/**
 * Club members: a private post type, its editing screen, and the public query.
 */

if (!defined('ABSPATH')) {
    exit;
}

const SEMIGALLIA_MEMBER_TYPE = 'semigallia_member';

/**
 * Register the member record. It has no public URL.
 */
function semigallia_register_member_type(): void
{
    register_post_type(
        SEMIGALLIA_MEMBER_TYPE,
        array(
            'labels' => array(
                'name' => 'Kluba biedri',
                'singular_name' => 'Biedrs',
                'add_new' => 'Pievienot biedru',
                'add_new_item' => 'Pievienot biedru',
                'edit_item' => 'Labot biedru',
                'new_item' => 'Jauns biedrs',
                'view_item' => 'Skatīt biedru',
                'search_items' => 'Meklēt biedrus',
                'not_found' => 'Biedru nav.',
                'not_found_in_trash' => 'Miskastē biedru nav.',
                'all_items' => 'Kluba biedri',
                'menu_name' => 'Kluba biedri',
                'item_published' => 'Biedrs ir publicēts.',
                'item_updated' => 'Biedrs ir saglabāts.',
            ),
            'public' => false,
            'publicly_queryable' => false,
            'exclude_from_search' => true,
            'show_ui' => true,
            'show_in_menu' => 'semigallia',
            'show_in_nav_menus' => false,
            'show_in_admin_bar' => false,
            'show_in_rest' => false,
            'has_archive' => false,
            'rewrite' => false,
            'query_var' => false,
            'supports' => array('title'),
            'capability_type' => array('semigallia_member', 'semigallia_members'),
            'map_meta_cap' => true,
            'capabilities' => array(
                'create_posts' => 'create_semigallia_members',
            ),
        )
    );

    add_image_size('semigallia-member', 640, 853, true);
}
add_action('init', 'semigallia_register_member_type');

/**
 * Prompt for the member name in the title field.
 *
 * @param string  $text Placeholder.
 * @param WP_Post $post Post being edited.
 */
function semigallia_member_title_placeholder(string $text, $post): string
{
    if ($post instanceof WP_Post && $post->post_type === SEMIGALLIA_MEMBER_TYPE) {
        return 'Biedra vārds';
    }

    return $text;
}
add_filter('enter_title_here', 'semigallia_member_title_placeholder', 10, 2);

/**
 * A member name is required. An empty name stays a draft.
 *
 * @param array<string, mixed> $data
 * @param array<string, mixed> $postarr
 * @return array<string, mixed>
 */
function semigallia_member_require_name(array $data, array $postarr): array
{
    if (($data['post_type'] ?? '') !== SEMIGALLIA_MEMBER_TYPE) {
        return $data;
    }

    $title = trim(wp_strip_all_tags((string) ($data['post_title'] ?? '')));
    if ($title === '' && ($data['post_status'] ?? '') !== 'auto-draft') {
        $data['post_status'] = 'draft';
        if (get_current_user_id()) {
            set_transient('semigallia_member_notice_' . get_current_user_id(), 'name', 30);
        }
    }

    return $data;
}
add_filter('wp_insert_post_data', 'semigallia_member_require_name', 10, 2);

/**
 * Published members in an order chosen once for this request.
 *
 * @return WP_Post[]
 */
function semigallia_members_for_front(): array
{
    static $members = null;
    if (is_array($members)) {
        return $members;
    }

    $members = get_posts(
        array(
            'post_type' => SEMIGALLIA_MEMBER_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'rand',
            'no_found_rows' => true,
            'update_post_term_cache' => false,
        )
    );

    return $members;
}

/**
 * One stored member field. English falls back to Latvian.
 */
function semigallia_member_text(int $post_id, string $field): string
{
    $language = semigallia_current_language();
    $value = get_post_meta($post_id, '_semigallia_' . $field . '_' . $language, true);
    if ((!is_string($value) || $value === '') && $language !== 'lv') {
        $value = get_post_meta($post_id, '_semigallia_' . $field . '_lv', true);
    }

    return is_string($value) ? $value : '';
}

/**
 * Craft labels for the active language, without empty entries.
 *
 * @return string[]
 */
function semigallia_member_crafts(int $post_id): array
{
    $labels = array();
    foreach (array('craft_1', 'craft_2') as $field) {
        $label = trim(semigallia_member_text($post_id, $field));
        if ($label !== '') {
            $labels[] = $label;
        }
    }

    return $labels;
}

/**
 * Valid image attachment, or 0.
 */
function semigallia_member_photo_id(int $post_id): int
{
    $photo_id = (int) get_post_meta($post_id, '_semigallia_photo_id', true);
    if ($photo_id && wp_attachment_is_image($photo_id)) {
        return $photo_id;
    }

    return 0;
}

/**
 * Member card crops. Missing settings keep the approved 50% / 18% card crop.
 * A legacy single crop becomes the desktop base and is inherited.
 *
 * @return array<string, array{fit: string, x: int, y: int, zoom: int}>
 */
function semigallia_member_crops(int $post_id): array
{
    $defaults = semigallia_image_crop_defaults('member');
    $saved = get_post_meta($post_id, '_semigallia_member_crop', true);
    if (!is_array($saved) || $saved === array()) {
        return array('desktop' => $defaults);
    }

    return semigallia_image_saved_device_crops($saved, $defaults);
}

/**
 * Desktop member crop, used as the inherited base.
 *
 * @return array{fit: string, x: int, y: int, zoom: int}
 */
function semigallia_member_crop(int $post_id): array
{
    $crops = semigallia_member_crops($post_id);

    return $crops['desktop'];
}

/**
 * Member details under the name field.
 *
 * @param WP_Post $post Post being edited.
 */
function semigallia_member_meta_box($post): void
{
    if (!$post instanceof WP_Post) {
        return;
    }

    wp_nonce_field('semigallia_save_member', 'semigallia_member_nonce');
    $photo_id = semigallia_member_photo_id($post->ID);
    $preview = $photo_id ? wp_get_attachment_image_url($photo_id, 'medium') : '';
    $crops = semigallia_member_crops($post->ID);
    $fields = array(
        'craft_1' => 'Pirmais amats',
        'craft_2' => 'Otrais amats',
    );
    ?>
    <div class="semigallia-admin" data-semigallia-media data-semigallia-media-title="Izvēlieties biedra fotogrāfiju" data-semigallia-media-button="Izmantot šo fotogrāfiju">
        <p>Vārds tiek ievadīts laukā virs šī bloka. Fotogrāfija ir viena abās valodās. Amati un apraksts var atšķirties.</p>
        <p>
            <label for="semigallia-member-photo"><strong>Fotogrāfija</strong></label>
        </p>
        <input type="hidden" id="semigallia-member-photo" name="semigallia_photo_id" value="<?php echo esc_attr((string) $photo_id); ?>" data-semigallia-media-input>
        <p>
            <button type="button" class="button semigallia-member-select" data-semigallia-media-select>Izvēlēties fotogrāfiju</button>
            <button type="button" class="button semigallia-member-remove" data-semigallia-media-remove <?php echo $photo_id ? '' : 'hidden'; ?>>Noņemt fotogrāfiju</button>
        </p>
        <?php
        semigallia_render_image_positioning_editor(
            array(
                'id_prefix' => 'semigallia-member-crop',
                'name_prefix' => 'semigallia_member_crop',
                'devices' => true,
                'crops' => $crops,
                'defaults' => semigallia_image_crop_defaults('member'),
                'preview_class' => 'semigallia-member-preview',
                'has_image' => $photo_id > 0,
                'preview_src' => is_string($preview) ? $preview : '',
                'reset_label' => 'Atjaunot noklusējuma iestatījumus',
                'help' => 'Velc attēlu vai izmanto slīdņus. Priekšskatījums rāda biedra kartītes 3:4 kadru norādītajā ekrāna platumā. Noklusējums ir 50% horizontāli un 18% vertikāli.',
            )
        );
        semigallia_render_image_diagnostics($photo_id, 'member');
        ?>
        <div class="semigallia-languages">
            <?php foreach (array('lv' => 'Latviešu valoda', 'en' => 'Angļu valoda') as $language => $heading) : ?>
                <section class="semigallia-language">
                    <h2><?php echo esc_html($heading); ?></h2>
                    <?php foreach ($fields as $field => $label) : ?>
                        <?php $stored = get_post_meta($post->ID, '_semigallia_' . $field . '_' . $language, true); ?>
                        <p>
                            <label for="<?php echo esc_attr($field . '-' . $language); ?>"><strong><?php echo esc_html($label); ?></strong></label><br>
                            <input
                                type="text"
                                class="widefat"
                                id="<?php echo esc_attr($field . '-' . $language); ?>"
                                name="semigallia_<?php echo esc_attr($field); ?>_<?php echo esc_attr($language); ?>"
                                value="<?php echo esc_attr(is_string($stored) ? $stored : ''); ?>"
                            >
                        </p>
                    <?php endforeach; ?>
                    <?php $description = get_post_meta($post->ID, '_semigallia_description_' . $language, true); ?>
                    <p>
                        <label for="description-<?php echo esc_attr($language); ?>"><strong>Apraksts</strong></label><br>
                        <textarea class="widefat" rows="8" id="description-<?php echo esc_attr($language); ?>" name="semigallia_description_<?php echo esc_attr($language); ?>"><?php echo esc_textarea(is_string($description) ? $description : ''); ?></textarea>
                    </p>
                    <p class="description">Tukša rinda sāk jaunu rindkopu. Ja angļu lauks ir tukšs, lapā rādās latviešu teksts.</p>
                </section>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}

/**
 * Editing box on the member screen.
 */
function semigallia_member_add_meta_box(): void
{
    add_meta_box(
        'semigallia-member-details',
        'Biedra dati',
        'semigallia_member_meta_box',
        SEMIGALLIA_MEMBER_TYPE,
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'semigallia_member_add_meta_box');

/**
 * Save member fields after the native name and status have been saved.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Saved post.
 */
function semigallia_save_member(int $post_id, $post): void
{
    if (!$post instanceof WP_Post || $post->post_type !== SEMIGALLIA_MEMBER_TYPE) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!isset($_POST['semigallia_member_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['semigallia_member_nonce'])), 'semigallia_save_member')) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $photo_id = isset($_POST['semigallia_photo_id']) ? absint(wp_unslash($_POST['semigallia_photo_id'])) : 0;
    $previous_photo_id = (int) get_post_meta($post_id, '_semigallia_photo_id', true);
    $resolved_photo = semigallia_resolve_saved_image_id($photo_id, $previous_photo_id);
    $photo_id = $resolved_photo['id'];
    if ($resolved_photo['invalid']) {
        semigallia_store_unsupported_image_notice($photo_id);
    }
    update_post_meta($post_id, '_semigallia_photo_id', $photo_id);
    semigallia_optimize_saved_image_or_notice($photo_id);

    if (isset($_POST['semigallia_member_crop']) && is_array($_POST['semigallia_member_crop'])) {
        $posted_crop = wp_unslash($_POST['semigallia_member_crop']);
        $posted_crop = is_array($posted_crop) ? $posted_crop : array();
        $defaults = semigallia_image_crop_defaults('member');
        $saved_crop = isset($posted_crop['desktop']) && is_array($posted_crop['desktop'])
            ? semigallia_posted_device_crops($posted_crop, $defaults)
            : array('desktop' => semigallia_sanitize_image_crop($posted_crop, $defaults));
        update_post_meta($post_id, '_semigallia_member_crop', $saved_crop);
    }

    foreach (array('lv', 'en') as $language) {
        foreach (array('craft_1', 'craft_2') as $field) {
            $key = 'semigallia_' . $field . '_' . $language;
            $value = isset($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
            update_post_meta($post_id, '_semigallia_' . $field . '_' . $language, $value);
        }
        $description_key = 'semigallia_description_' . $language;
        $description = isset($_POST[$description_key]) ? wp_kses_post(wp_unslash($_POST[$description_key])) : '';
        update_post_meta($post_id, '_semigallia_description_' . $language, $description);
    }
}
add_action('save_post', 'semigallia_save_member', 10, 2);

/**
 * Explain a rejected name or photograph.
 */
function semigallia_member_admin_notice(): void
{
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->post_type !== SEMIGALLIA_MEMBER_TYPE) {
        return;
    }

    semigallia_render_image_admin_notice();

    $notice = get_transient('semigallia_member_notice_' . get_current_user_id());
    if (!is_string($notice) || $notice === '') {
        return;
    }
    delete_transient('semigallia_member_notice_' . get_current_user_id());

    if ($notice === 'name') {
        semigallia_render_admin_notice_message('error', 'Biedra vārds ir obligāts. Ieraksts palika melnraksts.');
    }
}
add_action('admin_notices', 'semigallia_member_admin_notice');

/**
 * @param string[] $columns
 * @return string[]
 */
function semigallia_member_columns(array $columns): array
{
    $reordered = array();
    foreach ($columns as $key => $label) {
        if ($key === 'title') {
            $reordered['semigallia_photo'] = 'Fotogrāfija';
            $reordered['title'] = 'Biedra vārds';
            $reordered['semigallia_crafts'] = 'Amati';
            continue;
        }
        $reordered[$key] = $label;
    }

    return $reordered;
}
add_filter('manage_' . SEMIGALLIA_MEMBER_TYPE . '_posts_columns', 'semigallia_member_columns');

/**
 * @param string $column Column key.
 * @param int    $post_id Post ID.
 */
function semigallia_member_column(string $column, int $post_id): void
{
    if ($column === 'semigallia_photo') {
        $photo_id = semigallia_member_photo_id($post_id);
        if ($photo_id) {
            echo wp_get_attachment_image($photo_id, array(48, 64), false, array('style' => 'width:48px;height:64px;object-fit:cover'));
        } else {
            echo '<span aria-hidden="true">—</span><span class="screen-reader-text">Nav fotogrāfijas</span>';
        }
        return;
    }

    if ($column === 'semigallia_crafts') {
        $labels = array();
        foreach (array('craft_1', 'craft_2') as $field) {
            $label = get_post_meta($post_id, '_semigallia_' . $field . '_lv', true);
            if (is_string($label) && trim($label) !== '') {
                $labels[] = trim($label);
            }
        }
        echo esc_html($labels === array() ? '—' : implode(' · ', $labels));
    }
}
add_action('manage_' . SEMIGALLIA_MEMBER_TYPE . '_posts_custom_column', 'semigallia_member_column', 10, 2);

/**
 * Media picker on the member editing screen.
 *
 * @param string $hook_suffix Current admin page.
 */
function semigallia_member_admin_assets(string $hook_suffix): void
{
    if (!semigallia_is_cpt_admin_screen($hook_suffix, SEMIGALLIA_MEMBER_TYPE)) {
        return;
    }

    semigallia_enqueue_admin_style();
    semigallia_enqueue_admin_script(in_array($hook_suffix, array('post.php', 'post-new.php'), true));
}
add_action('admin_enqueue_scripts', 'semigallia_member_admin_assets');

