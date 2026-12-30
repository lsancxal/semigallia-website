<?php
/**
 * Sponsors: a private post type, its editing screen, and the public query.
 *
 * The public section is titled “Mūsu draugi”. Logos and website addresses are
 * shared by both languages. The sponsor name is used in administration and as
 * the accessible name of the public link.
 */

if (!defined('ABSPATH')) {
    exit;
}

const SEMIGALLIA_SPONSOR_TYPE = 'semigallia_sponsor';

/**
 * Register the sponsor record. It has no public URL.
 */
function semigallia_register_sponsor_type(): void
{
    register_post_type(
        SEMIGALLIA_SPONSOR_TYPE,
        array(
            'labels' => array(
                'name' => 'Sponsori',
                'singular_name' => 'Sponsors',
                'add_new' => 'Pievienot sponsoru',
                'add_new_item' => 'Pievienot sponsoru',
                'edit_item' => 'Labot sponsoru',
                'new_item' => 'Jauns sponsors',
                'view_item' => 'Skatīt sponsoru',
                'search_items' => 'Meklēt sponsorus',
                'not_found' => 'Sponsoru nav.',
                'not_found_in_trash' => 'Miskastē sponsoru nav.',
                'all_items' => 'Sponsori',
                'menu_name' => 'Sponsori',
                'item_published' => 'Sponsors ir publicēts.',
                'item_updated' => 'Sponsors ir saglabāts.',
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
            'capability_type' => array('semigallia_sponsor', 'semigallia_sponsors'),
            'map_meta_cap' => true,
            'capabilities' => array(
                'create_posts' => 'create_semigallia_sponsors',
            ),
        )
    );
}
add_action('init', 'semigallia_register_sponsor_type');

/**
 * Prompt for the sponsor name in the title field.
 *
 * @param string  $text Placeholder.
 * @param WP_Post $post Post being edited.
 */
function semigallia_sponsor_title_placeholder(string $text, $post): string
{
    if ($post instanceof WP_Post && $post->post_type === SEMIGALLIA_SPONSOR_TYPE) {
        return 'Sponsora nosaukums';
    }

    return $text;
}
add_filter('enter_title_here', 'semigallia_sponsor_title_placeholder', 10, 2);

/**
 * Accept only an http or https address with a host.
 */
function semigallia_sponsor_valid_url(string $url): bool
{
    $url = trim($url);
    if (!preg_match('#^https?://#i', $url)) {
        return false;
    }

    $url = esc_url_raw($url, array('http', 'https'));
    if ($url === '') {
        return false;
    }

    $parts = wp_parse_url($url);
    if (!is_array($parts)) {
        return false;
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host = strtolower((string) ($parts['host'] ?? ''));

    return ($scheme === 'http' || $scheme === 'https') && $host !== '';
}

/**
 * Sanitized website address, or an empty string when the value is not usable.
 */
function semigallia_sponsor_sanitize_url(string $url): string
{
    $url = trim($url);
    if (!semigallia_sponsor_valid_url($url)) {
        return '';
    }

    return esc_url_raw($url, array('http', 'https'));
}

/**
 * Valid image attachment, or 0.
 */
function semigallia_sponsor_logo_id(int $post_id): int
{
    $logo_id = (int) get_post_meta($post_id, '_semigallia_logo_id', true);
    if ($logo_id && wp_attachment_is_image($logo_id)) {
        return $logo_id;
    }

    return 0;
}

/**
 * Stored website address, or an empty string.
 */
function semigallia_sponsor_url(int $post_id): string
{
    $url = get_post_meta($post_id, '_semigallia_sponsor_url', true);

    return is_string($url) ? semigallia_sponsor_sanitize_url($url) : '';
}

/**
 * Whether this attachment is stored as a sponsor logo.
 */
function semigallia_is_sponsor_logo(int $attachment_id): bool
{
    if ($attachment_id <= 0) {
        return false;
    }

    $found = get_posts(
        array(
            'post_type' => SEMIGALLIA_SPONSOR_TYPE,
            'post_status' => 'any',
            'posts_per_page' => 1,
            'fields' => 'ids',
            'no_found_rows' => true,
            'meta_key' => '_semigallia_logo_id',
            'meta_value' => (string) $attachment_id,
        )
    );

    return $found !== array();
}

/**
 * A published sponsor is public only when the name, logo, and URL are complete.
 */
function semigallia_sponsor_is_complete(int $post_id): bool
{
    $name = trim(wp_strip_all_tags(get_the_title($post_id)));

    return $name !== '' && semigallia_sponsor_logo_id($post_id) > 0 && semigallia_sponsor_url($post_id) !== '';
}

/**
 * Keep an incomplete sponsor as a draft.
 *
 * @param array<string, mixed> $data
 * @param array<string, mixed> $postarr
 * @return array<string, mixed>
 */
function semigallia_sponsor_require_complete(array $data, array $postarr): array
{
    if (($data['post_type'] ?? '') !== SEMIGALLIA_SPONSOR_TYPE) {
        return $data;
    }

    if (($data['post_status'] ?? '') === 'auto-draft' || ($data['post_status'] ?? '') === 'trash') {
        return $data;
    }

    $title = trim(wp_strip_all_tags((string) ($data['post_title'] ?? '')));
    $post_id = isset($postarr['ID']) ? (int) $postarr['ID'] : 0;
    $logo_id = isset($_POST['semigallia_logo_id']) ? absint(wp_unslash($_POST['semigallia_logo_id'])) : ($post_id ? semigallia_sponsor_logo_id($post_id) : 0);
    $url = isset($_POST['semigallia_sponsor_url']) ? (string) wp_unslash($_POST['semigallia_sponsor_url']) : ($post_id ? (string) get_post_meta($post_id, '_semigallia_sponsor_url', true) : '');
    $notice = '';

    if ($title === '') {
        $notice = 'name';
    } elseif (!$logo_id || !wp_attachment_is_image($logo_id)) {
        $notice = 'logo';
    } elseif (!semigallia_sponsor_valid_url($url)) {
        $notice = 'url';
    }

    if ($notice !== '' && ($data['post_status'] ?? '') === 'publish') {
        $data['post_status'] = 'draft';
        if (get_current_user_id()) {
            set_transient('semigallia_sponsor_notice_' . get_current_user_id(), $notice, 30);
        }
    }

    return $data;
}
add_filter('wp_insert_post_data', 'semigallia_sponsor_require_complete', 10, 2);

/**
 * Published sponsors that have a name, a logo, and a valid website address.
 *
 * @return WP_Post[]
 */
function semigallia_sponsors_for_front(): array
{
    static $sponsors = null;
    if (is_array($sponsors)) {
        return $sponsors;
    }

    $posts = get_posts(
        array(
            'post_type' => SEMIGALLIA_SPONSOR_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => array(
                'menu_order' => 'ASC',
                'title' => 'ASC',
            ),
            'no_found_rows' => true,
            'update_post_term_cache' => false,
        )
    );

    $sponsors = array();
    foreach ($posts as $post) {
        if ($post instanceof WP_Post && semigallia_sponsor_is_complete($post->ID)) {
            $sponsors[] = $post;
        }
    }

    return $sponsors;
}

/**
 * Whether the public sponsors section and its menu item are shown.
 */
function semigallia_sponsors_visible(): bool
{
    return semigallia_section_enabled('sponsors') && semigallia_sponsors_for_front() !== array();
}

/**
 * Sponsor details under the name field.
 *
 * @param WP_Post $post Post being edited.
 */
function semigallia_sponsor_meta_box($post): void
{
    if (!$post instanceof WP_Post) {
        return;
    }

    wp_nonce_field('semigallia_save_sponsor', 'semigallia_sponsor_nonce');
    $logo_id = semigallia_sponsor_logo_id($post->ID);
    $preview = $logo_id ? semigallia_uncropped_image_url($logo_id, 'semigallia-sponsor-320') : '';
    $url = get_post_meta($post->ID, '_semigallia_sponsor_url', true);
    $url = is_string($url) ? $url : '';
    $order = (int) $post->menu_order;
    ?>
    <div class="semigallia-admin" data-semigallia-media data-semigallia-media-title="Izvēlieties sponsora logotipu" data-semigallia-media-button="Izmantot šo logotipu" data-semigallia-media-preview-size="semigallia-sponsor-320">
        <p>Nosaukums tiek ievadīts laukā virs šī bloka. Tas paliek administrācijā un pieejamības nosaukumā, publiskajā lapā zem logotipa netiek rādīts. Logotips un vietnes adrese ir vienādi abās valodās.</p>
        <p>
            <label for="semigallia-sponsor-logo"><strong>Logotips</strong></label>
        </p>
        <input type="hidden" id="semigallia-sponsor-logo" name="semigallia_logo_id" value="<?php echo esc_attr((string) $logo_id); ?>" data-semigallia-media-input>
        <p>
            <button type="button" class="button semigallia-member-select" data-semigallia-media-select aria-describedby="semigallia-sponsor-logo-help">Izvēlēties logotipu</button>
            <button type="button" class="button semigallia-member-remove" data-semigallia-media-remove <?php echo $logo_id ? '' : 'hidden'; ?>>Noņemt logotipu</button>
        </p>
        <p class="description" id="semigallia-sponsor-logo-help">Ieteicams izmantot PNG vai WebP formāta logotipu ar caurspīdīgu vai baltu fonu, bez liekām atstarpēm ap logotipu.</p>
        <div class="semigallia-preview-frame semigallia-preview-frame--logo">
            <img id="semigallia-sponsor-preview" alt="" <?php echo $preview ? 'src="' . esc_url($preview) . '"' : 'hidden'; ?> data-semigallia-media-preview>
        </div>
        <p>
            <label for="semigallia-sponsor-url"><strong>Vietnes adrese</strong></label><br>
            <input type="url" class="widefat" id="semigallia-sponsor-url" name="semigallia_sponsor_url" value="<?php echo esc_attr($url); ?>" placeholder="https://example.com">
        </p>
        <p class="description">Adresei jāsākas ar http:// vai https://. Nederīga adrese netiek saglabāta, un ieraksts paliek melnraksts.</p>
        <p>
            <label for="semigallia-sponsor-order"><strong>Secība</strong></label><br>
            <input type="number" class="small-text" id="semigallia-sponsor-order" name="semigallia_sponsor_order" value="<?php echo esc_attr((string) $order); ?>" step="1">
        </p>
        <p class="description">Mazāks skaitlis rādās agrāk publiskajā lapā.</p>
    </div>
    <?php
}

/**
 * Editing box on the sponsor screen.
 */
function semigallia_sponsor_add_meta_box(): void
{
    add_meta_box(
        'semigallia-sponsor-details',
        'Sponsora dati',
        'semigallia_sponsor_meta_box',
        SEMIGALLIA_SPONSOR_TYPE,
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'semigallia_sponsor_add_meta_box');

/**
 * Save sponsor fields after the native name and status have been saved.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Saved post.
 */
function semigallia_save_sponsor(int $post_id, $post): void
{
    if (!$post instanceof WP_Post || $post->post_type !== SEMIGALLIA_SPONSOR_TYPE) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!isset($_POST['semigallia_sponsor_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['semigallia_sponsor_nonce'])), 'semigallia_save_sponsor')) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $logo_id = isset($_POST['semigallia_logo_id']) ? absint(wp_unslash($_POST['semigallia_logo_id'])) : 0;
    $previous_logo_id = (int) get_post_meta($post_id, '_semigallia_logo_id', true);
    if ($logo_id && !wp_attachment_is_image($logo_id)) {
        $logo_id = $previous_logo_id && wp_attachment_is_image($previous_logo_id) ? $previous_logo_id : 0;
        semigallia_store_image_admin_notice(
            array(
                'kind' => 'upload',
                'code' => 'unsupported',
                'detail' => 'The selected file is not a valid image.',
                'previous_kept' => $logo_id > 0,
                'attachment_id' => $logo_id,
            )
        );
    }
    update_post_meta($post_id, '_semigallia_logo_id', $logo_id);
    if ($logo_id) {
        $optimized = semigallia_optimize_saved_image($logo_id, true);
        if (!$optimized) {
            $error = semigallia_image_error($logo_id);
            semigallia_store_image_admin_notice(
                array_merge(
                    $error,
                    array(
                        'kind' => 'optimize',
                        'attachment_id' => $logo_id,
                        'fallback' => true,
                    )
                )
            );
        }
    }

    $raw_url = isset($_POST['semigallia_sponsor_url']) ? (string) wp_unslash($_POST['semigallia_sponsor_url']) : '';
    $url = semigallia_sponsor_sanitize_url($raw_url);
    if (trim($raw_url) !== '' && $url === '') {
        set_transient('semigallia_sponsor_notice_' . get_current_user_id(), 'url', 30);
    }
    update_post_meta($post_id, '_semigallia_sponsor_url', $url);

    if (isset($_POST['semigallia_sponsor_order'])) {
        global $wpdb;
        $order = (int) wp_unslash($_POST['semigallia_sponsor_order']);
        $wpdb->update(
            $wpdb->posts,
            array('menu_order' => $order),
            array('ID' => $post_id),
            array('%d'),
            array('%d')
        );
        clean_post_cache($post_id);
    }
}
add_action('save_post', 'semigallia_save_sponsor', 10, 2);

/**
 * Explain a rejected name, logo, or website address.
 */
function semigallia_sponsor_admin_notice(): void
{
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->post_type !== SEMIGALLIA_SPONSOR_TYPE) {
        return;
    }

    semigallia_render_image_admin_notice();

    $notice = get_transient('semigallia_sponsor_notice_' . get_current_user_id());
    if (!is_string($notice) || $notice === '') {
        return;
    }
    delete_transient('semigallia_sponsor_notice_' . get_current_user_id());

    $messages = array(
        'name' => 'Sponsora nosaukums ir obligāts. Ieraksts palika melnraksts.',
        'logo' => 'Logotips ir obligāts. Ieraksts palika melnraksts.',
        'url' => 'Vietnes adresei jābūt derīgai http vai https adresei. Ieraksts palika melnraksts.',
    );
    if (!isset($messages[$notice])) {
        return;
    }

    echo '<div class="notice notice-error"><p>' . esc_html($messages[$notice]) . '</p></div>';
}
add_action('admin_notices', 'semigallia_sponsor_admin_notice');

/**
 * @param string[] $columns
 * @return string[]
 */
function semigallia_sponsor_columns(array $columns): array
{
    $reordered = array();
    foreach ($columns as $key => $label) {
        if ($key === 'title') {
            $reordered['semigallia_logo'] = 'Logotips';
            $reordered['title'] = 'Sponsora nosaukums';
            $reordered['semigallia_url'] = 'Vietne';
            $reordered['semigallia_order'] = 'Secība';
            continue;
        }
        $reordered[$key] = $label;
    }

    return $reordered;
}
add_filter('manage_' . SEMIGALLIA_SPONSOR_TYPE . '_posts_columns', 'semigallia_sponsor_columns');

/**
 * @param string $column Column key.
 * @param int    $post_id Post ID.
 */
function semigallia_sponsor_column(string $column, int $post_id): void
{
    if ($column === 'semigallia_logo') {
        $logo_id = semigallia_sponsor_logo_id($post_id);
        if ($logo_id) {
            echo wp_get_attachment_image($logo_id, array(80, 48), false, array('style' => 'width:80px;height:48px;object-fit:contain'));
        } else {
            echo '<span aria-hidden="true">—</span><span class="screen-reader-text">Nav logotipa</span>';
        }
        return;
    }

    if ($column === 'semigallia_url') {
        $url = semigallia_sponsor_url($post_id);
        echo $url !== '' ? esc_html($url) : '—';
        return;
    }

    if ($column === 'semigallia_order') {
        echo esc_html((string) (int) get_post_field('menu_order', $post_id));
    }
}
add_action('manage_' . SEMIGALLIA_SPONSOR_TYPE . '_posts_custom_column', 'semigallia_sponsor_column', 10, 2);

/**
 * Sort the sponsor list by the saved display order.
 *
 * @param WP_Query $query Current query.
 */
function semigallia_sponsor_admin_order($query): void
{
    if (!is_admin() || !$query instanceof WP_Query || !$query->is_main_query()) {
        return;
    }

    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->post_type !== SEMIGALLIA_SPONSOR_TYPE || $screen->base !== 'edit') {
        return;
    }

    if ($query->get('orderby')) {
        return;
    }

    $query->set('orderby', 'menu_order title');
    $query->set('order', 'ASC');
}
add_action('pre_get_posts', 'semigallia_sponsor_admin_order');

/**
 * Media picker on the sponsor editing screen.
 *
 * @param string $hook_suffix Current admin page.
 */
function semigallia_sponsor_admin_assets(string $hook_suffix): void
{
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== SEMIGALLIA_SPONSOR_TYPE) {
        return;
    }

    if (!in_array($hook_suffix, array('post.php', 'post-new.php', 'edit.php'), true)) {
        return;
    }

    wp_enqueue_style(
        'semigallia-admin',
        plugins_url('assets/admin.css', SEMIGALLIA_CORE_FILE),
        array(),
        semigallia_plugin_asset_version('assets/admin.css')
    );

    if (!in_array($hook_suffix, array('post.php', 'post-new.php'), true)) {
        return;
    }

    wp_enqueue_media();
    wp_enqueue_script(
        'semigallia-admin',
        plugins_url('assets/admin.js', SEMIGALLIA_CORE_FILE),
        array(),
        semigallia_plugin_asset_version('assets/admin.js'),
        true
    );
}
add_action('admin_enqueue_scripts', 'semigallia_sponsor_admin_assets');
