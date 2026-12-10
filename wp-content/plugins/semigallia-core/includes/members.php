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
 * Hide the members menu item while the public section is absent.
 *
 * @param WP_Post[] $items Menu items.
 * @return WP_Post[]
 */
function semigallia_hide_members_menu_item(array $items): array
{
    if (semigallia_members_for_front() !== array()) {
        return $items;
    }

    return array_values(
        array_filter(
            $items,
            static function ($item): bool {
                return !in_array('semigallia-nav-members', (array) $item->classes, true);
            }
        )
    );
}
add_filter('wp_nav_menu_objects', 'semigallia_hide_members_menu_item');

/**
 * One stored member field. English falls back to Latvian.
 */
function semigallia_member_text(int $post_id, string $field): string
{
    $language = function_exists('semigallia_current_language') ? semigallia_current_language() : 'lv';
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
    $fields = array(
        'craft_1' => 'Pirmais amats',
        'craft_2' => 'Otrais amats',
    );
    ?>
    <div class="semigallia-admin">
        <p>Vārds tiek ievadīts laukā virs šī bloka. Fotogrāfija ir viena abās valodās. Amati un apraksts var atšķirties.</p>
        <p>
            <label for="semigallia-member-photo"><strong>Fotogrāfija</strong></label>
        </p>
        <input type="hidden" id="semigallia-member-photo" name="semigallia_photo_id" value="<?php echo esc_attr((string) $photo_id); ?>">
        <p>
            <button type="button" class="button semigallia-member-select">Izvēlēties fotogrāfiju</button>
            <button type="button" class="button semigallia-member-remove" <?php echo $photo_id ? '' : 'hidden'; ?>>Noņemt fotogrāfiju</button>
        </p>
        <div class="semigallia-preview-frame semigallia-preview-frame--portrait">
            <img id="semigallia-member-preview" alt="" <?php echo $preview ? 'src="' . esc_url($preview) . '"' : 'hidden'; ?>>
        </div>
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
    if ($photo_id && !wp_attachment_is_image($photo_id)) {
        $photo_id = 0;
        set_transient('semigallia_member_notice_' . get_current_user_id(), 'image', 30);
    }
    update_post_meta($post_id, '_semigallia_photo_id', $photo_id);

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

    $notice = get_transient('semigallia_member_notice_' . get_current_user_id());
    if (!is_string($notice) || $notice === '') {
        return;
    }
    delete_transient('semigallia_member_notice_' . get_current_user_id());

    if ($notice === 'name') {
        echo '<div class="notice notice-error"><p>Biedra vārds ir obligāts. Ieraksts palika melnraksts.</p></div>';
        return;
    }
    if ($notice === 'image') {
        echo '<div class="notice notice-error"><p>Fotogrāfija netika pievienota, jo izvēlētais fails nav attēls.</p></div>';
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
    if (!in_array($hook_suffix, array('post.php', 'post-new.php'), true)) {
        return;
    }

    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== SEMIGALLIA_MEMBER_TYPE) {
        return;
    }

    wp_enqueue_style(
        'semigallia-admin',
        plugins_url('assets/admin.css', SEMIGALLIA_CORE_FILE),
        array(),
        '0.3.0'
    );
    wp_enqueue_media();
    wp_enqueue_script(
        'semigallia-member-admin',
        plugins_url('assets/member-admin.js', SEMIGALLIA_CORE_FILE),
        array(),
        '0.3.0',
        true
    );
}
add_action('admin_enqueue_scripts', 'semigallia_member_admin_assets');

/**
 * Local-only tools for the fictional member set.
 */
function semigallia_member_fixture_menu(): void
{
    if (wp_get_environment_type() !== 'local') {
        return;
    }

    add_submenu_page(
        'semigallia',
        'Testa biedri',
        'Testa biedri',
        'edit_semigallia_members',
        'semigallia-member-fixtures',
        'semigallia_render_member_fixtures'
    );
}
add_action('admin_menu', 'semigallia_member_fixture_menu');

/**
 * Explain and run the local test-member tools.
 */
function semigallia_render_member_fixtures(): void
{
    if (wp_get_environment_type() !== 'local') {
        wp_die(esc_html('Testa biedri ir pieejami tikai lokālajā vidē.'), '', array('response' => 404));
    }
    if (!current_user_can('edit_semigallia_members')) {
        wp_die(esc_html('Jums nav atļauts pārvaldīt biedrus.'), '', array('response' => 403));
    }

    $notice = isset($_GET['semigallia_fixture']) ? sanitize_key(wp_unslash($_GET['semigallia_fixture'])) : '';
    ?>
    <div class="wrap semigallia-admin">
        <h1>Testa biedri</h1>
        <p>Šie ir izdomāti biedri tikai lokālajai pārbaudei. Īsti biedri netiek pārrakstīti. Atkārtota izveide nepievieno tos pašus ierakstus vēlreiz.</p>
        <?php if ($notice === 'created') : ?>
            <div class="notice notice-success"><p>Testa biedri ir izveidoti. Jau esošie testa ieraksti netika dublēti.</p></div>
        <?php elseif ($notice === 'removed') : ?>
            <div class="notice notice-success"><p>Testa biedri un viņu testa fotogrāfijas ir izdzēsti. Īstie biedri palika.</p></div>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_member_fixtures', 'semigallia_fixture_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_member_fixtures">
            <p>
                <button type="submit" class="button button-primary" name="semigallia_fixture_task" value="create">Izveidot testa biedrus</button>
                <button type="submit" class="button" name="semigallia_fixture_task" value="remove">Izdzēst testa biedrus</button>
            </p>
        </form>
    </div>
    <?php
}

/**
 * Create or remove fictional members. Production requests are refused.
 */
function semigallia_handle_member_fixtures(): void
{
    if (wp_get_environment_type() !== 'local') {
        wp_die(esc_html('Testa biedri ir pieejami tikai lokālajā vidē.'), '', array('response' => 404));
    }
    if (!current_user_can('edit_semigallia_members')) {
        wp_die(esc_html('Jums nav atļauts pārvaldīt biedrus.'), '', array('response' => 403));
    }
    check_admin_referer('semigallia_member_fixtures', 'semigallia_fixture_nonce');

    $task = isset($_POST['semigallia_fixture_task']) ? sanitize_key(wp_unslash($_POST['semigallia_fixture_task'])) : '';
    if ($task === 'remove') {
        semigallia_remove_member_fixtures();
        $result = 'removed';
    } else {
        semigallia_create_member_fixtures();
        $result = 'created';
    }

    wp_safe_redirect(add_query_arg('semigallia_fixture', $result, admin_url('admin.php?page=semigallia-member-fixtures')));
    exit;
}
add_action('admin_post_semigallia_member_fixtures', 'semigallia_handle_member_fixtures');

/**
 * @return array<string, array<string, string>>
 */
function semigallia_member_fixture_definitions(): array
{
    $short = 'Pēta 13. gadsimta Zemgales amatus un piedalās kluba pasākumos. Labprāt rāda senos paņēmienus apmeklētājiem.';
    $medium = "Pēta 13. gadsimta Zemgales materiālo kultūru un atjauno senos darba paņēmienus.\n\nKluba pasākumos rāda, kā amats iekļāvās ikdienā, un palīdz sagatavot tērpus un rīkus.";
    $long = "Pēta 13. gadsimta Zemgales materiālo kultūru un salīdzina atradumus ar rakstītajiem avotiem.\n\nVairākus gadus atjauno sava amata rīkus un pārbauda, kā tie darbojas praksē. Kluba pasākumos stāsta par darba gaitu no izejmateriāla līdz gatavam priekšmetam.\n\nPalīdz citiem biedriem sagatavoties uzstāšanās reizēm un seko, lai izmantotie paņēmieni būtu saprotami arī apmeklētājiem. Apraksts ir garāks parasti, lai pārbaudītu, ka kartīte aug kopā ar tekstu un nepaslēpj rindkopas.";

    return array(
        'dace-ausekle' => array(
            'name' => 'Dace Ausekle',
            'photo' => 'wool',
            'craft_1_lv' => 'Aušana',
            'craft_1_en' => 'Weaving',
            'craft_2_lv' => 'Tekstils',
            'craft_2_en' => 'Textiles',
            'description_lv' => $medium,
            'description_en' => "Studies 13th-century Semigallian material culture and reconstructs old working methods.\n\nAt club events she shows how the craft belonged to daily life and helps prepare clothing and tools.",
        ),
        'janis-kalejs' => array(
            'name' => 'Jānis Kalējs',
            'photo' => 'bronze',
            'craft_1_lv' => 'Kalēja amats',
            'craft_1_en' => 'Smithing',
            'craft_2_lv' => 'Metālapstrāde',
            'craft_2_en' => 'Metalwork',
            'description_lv' => $short,
            'description_en' => 'Studies 13th-century Semigallian crafts and takes part in club events. He enjoys showing old methods to visitors.',
        ),
        'elina-vitola' => array(
            'name' => 'Elīna Vītola',
            'photo' => 'linen',
            'craft_1_lv' => 'Pirtīža',
            'craft_1_en' => 'Beadwork',
            'craft_2_lv' => '',
            'craft_2_en' => '',
            'description_lv' => $medium,
            'description_en' => "Studies 13th-century Semigallian material culture and reconstructs old working methods.\n\nAt club events she shows how the craft belonged to daily life and helps prepare clothing and tools.",
        ),
        'martins-loksausa' => array(
            'name' => 'Mārtiņš Loksauša',
            'photo' => 'wool',
            'craft_1_lv' => 'Loka saušana',
            'craft_1_en' => 'Bow making',
            'craft_2_lv' => 'Karavīra prasmes',
            'craft_2_en' => 'Warrior skills',
            'description_lv' => $long,
            'description_en' => "Studies 13th-century Semigallian material culture and compares finds with written sources.\n\nFor several years he has reconstructed the tools of his craft and tested how they work in practice. At club events he explains the work from raw material to finished object.\n\nHe helps other members prepare for demonstrations and keeps the methods understandable for visitors. This description is intentionally long so the card can grow with the text.",
        ),
        'kristine-perkona' => array(
            'name' => 'Kristīne Pērkona',
            'photo' => '',
            'craft_1_lv' => 'Dzīvesveids',
            'craft_1_en' => 'Daily life',
            'craft_2_lv' => 'Pētniecība',
            'craft_2_en' => 'Research',
            'description_lv' => $medium,
            'description_en' => "Studies 13th-century Semigallian material culture and reconstructs old working methods.\n\nAt club events she shows how the craft belonged to daily life and helps prepare clothing and tools.",
        ),
        'arvids-zobenkalns' => array(
            'name' => 'Arvīds Zobenkalns',
            'photo' => 'bronze',
            'craft_1_lv' => 'Ieroču pārzināšana',
            'craft_1_en' => 'Arms',
            'craft_2_lv' => '',
            'craft_2_en' => '',
            'description_lv' => $short,
            'description_en' => 'Studies 13th-century Semigallian crafts and takes part in club events. He enjoys showing old methods to visitors.',
        ),
        'reinis-tass' => array(
            'name' => 'Reinis Tāss',
            'photo' => 'linen',
            'craft_1_lv' => '',
            'craft_1_en' => '',
            'craft_2_lv' => '',
            'craft_2_en' => '',
            'description_lv' => $medium,
            'description_en' => "Studies 13th-century Semigallian material culture and reconstructs old working methods.\n\nAt club events he shows how the craft belonged to daily life and helps prepare clothing and tools.",
        ),
        'liga-dzilna' => array(
            'name' => 'Līga Dzilna',
            'photo' => 'wool',
            'craft_1_lv' => 'Dziju krāsošana',
            'craft_1_en' => 'Yarn dyeing',
            'craft_2_lv' => 'Tekstils',
            'craft_2_en' => 'Textiles',
            'description_lv' => $long,
            'description_en' => "Studies 13th-century Semigallian material culture and compares finds with written sources.\n\nFor several years she has reconstructed the tools of her craft and tested how they work in practice. At club events she explains the work from raw material to finished object.\n\nShe helps other members prepare for demonstrations and keeps the methods understandable for visitors. This description is intentionally long so the card can grow with the text.",
        ),
        'sanita-dizozola' => array(
            'name' => 'Sanita Dižozola',
            'photo' => 'bronze',
            'craft_1_lv' => 'Rotas',
            'craft_1_en' => 'Jewellery',
            'craft_2_lv' => '',
            'craft_2_en' => '',
            'description_lv' => $medium,
            'description_en' => '',
        ),
        'andris-apse' => array(
            'name' => 'Andris Apse',
            'photo' => 'linen',
            'craft_1_lv' => 'Agu apstrāde',
            'craft_1_en' => '',
            'craft_2_lv' => 'Apavi',
            'craft_2_en' => '',
            'description_lv' => $short,
            'description_en' => 'Studies 13th-century Semigallian crafts and takes part in club events. He enjoys showing old methods to visitors.',
        ),
        'toms-nomalis' => array(
            'name' => 'Toms Nomalis',
            'photo' => '',
            'craft_1_lv' => 'Kokapstrāde',
            'craft_1_en' => 'Woodwork',
            'craft_2_lv' => '',
            'craft_2_en' => '',
            'description_lv' => $short,
            'description_en' => 'Studies 13th-century Semigallian crafts and takes part in club events. He enjoys showing old methods to visitors.',
        ),
        'ilze-darza' => array(
            'name' => 'Ilze Dārza',
            'photo' => 'wool',
            'craft_1_lv' => 'Augu krāsvielas',
            'craft_1_en' => 'Plant dyes',
            'craft_2_lv' => 'Dārzs',
            'craft_2_en' => 'Garden',
            'description_lv' => $medium,
            'description_en' => "Studies 13th-century Semigallian material culture and reconstructs old working methods.\n\nAt club events she shows how the craft belonged to daily life and helps prepare clothing and tools.",
        ),
        'oskars-cipins' => array(
            'name' => 'Oskars Čipinš',
            'photo' => 'bronze',
            'craft_1_lv' => '',
            'craft_1_en' => '',
            'craft_2_lv' => '',
            'craft_2_en' => '',
            'description_lv' => $long,
            'description_en' => "Studies 13th-century Semigallian material culture and compares finds with written sources.\n\nFor several years he has reconstructed the tools of his craft and tested how they work in practice. At club events he explains the work from raw material to finished object.\n\nHe helps other members prepare for demonstrations and keeps the methods understandable for visitors. This description is intentionally long so the card can grow with the text.",
        ),
        'baiba-stiklene' => array(
            'name' => 'Baiba Annemarija Stiklene-Loksauša',
            'photo' => 'linen',
            'craft_1_lv' => 'Stikla krelles',
            'craft_1_en' => 'Glass beads',
            'craft_2_lv' => '',
            'craft_2_en' => '',
            'description_lv' => $medium,
            'description_en' => "Studies 13th-century Semigallian material culture and reconstructs old working methods.\n\nAt club events she shows how the craft belonged to daily life and helps prepare clothing and tools.",
        ),
        'edgars-logistiks' => array(
            'name' => 'Edgars Loģistiks',
            'photo' => 'wool',
            'craft_1_lv' => 'Nometnes iekārtošana',
            'craft_1_en' => 'Camp setup',
            'craft_2_lv' => 'Loģistika',
            'craft_2_en' => 'Logistics',
            'description_lv' => $medium,
            'description_en' => "Studies 13th-century Semigallian material culture and reconstructs old working methods.\n\nAt club events he shows how the craft belonged to daily life and helps prepare clothing and tools.",
        ),
    );
}

/**
 * Reuse one generated portrait per tone.
 */
function semigallia_fixture_photo(string $tone): int
{
    $existing = get_posts(
        array(
            'post_type' => 'attachment',
            'post_status' => 'inherit',
            'posts_per_page' => 1,
            'fields' => 'ids',
            'meta_key' => '_semigallia_fixture_image',
            'meta_value' => $tone,
            'no_found_rows' => true,
        )
    );
    if ($existing !== array()) {
        return (int) $existing[0];
    }

    if (!function_exists('imagecreatetruecolor') || !function_exists('imagejpeg')) {
        return 0;
    }

    $colors = array(
        'wool' => array(59, 38, 24),
        'bronze' => array(170, 96, 29),
        'linen' => array(216, 196, 171),
    );
    $rgb = $colors[$tone] ?? $colors['wool'];
    $image = imagecreatetruecolor(640, 853);
    if ($image === false) {
        return 0;
    }
    $fill = imagecolorallocate($image, $rgb[0], $rgb[1], $rgb[2]);
    imagefilledrectangle($image, 0, 0, 639, 852, $fill);
    $light = imagecolorallocate($image, 247, 237, 225);
    imagefilledellipse($image, 320, 300, 180, 220, $light);

    $upload = wp_upload_dir();
    if (!empty($upload['error'])) {
        imagedestroy($image);
        return 0;
    }
    wp_mkdir_p($upload['path']);
    $filename = wp_unique_filename($upload['path'], 'semigallia-fixture-' . $tone . '.jpg');
    $path = trailingslashit($upload['path']) . $filename;
    imagejpeg($image, $path, 82);
    imagedestroy($image);

    $file_type = wp_check_filetype($filename, null);
    $attachment_id = wp_insert_attachment(
        array(
            'post_mime_type' => $file_type['type'] ?: 'image/jpeg',
            'post_title' => 'Testa fotogrāfija ' . $tone,
            'post_status' => 'inherit',
        ),
        $path
    );
    if (!$attachment_id || is_wp_error($attachment_id)) {
        return 0;
    }

    require_once ABSPATH . 'wp-admin/includes/image.php';
    $metadata = wp_generate_attachment_metadata($attachment_id, $path);
    wp_update_attachment_metadata($attachment_id, $metadata);
    update_post_meta($attachment_id, '_semigallia_fixture_image', $tone);

    return (int) $attachment_id;
}

/**
 * Insert any missing fictional members. Existing fixture keys are left as they are.
 */
function semigallia_create_member_fixtures(): void
{
    foreach (semigallia_member_fixture_definitions() as $key => $member) {
        $found = get_posts(
            array(
                'post_type' => SEMIGALLIA_MEMBER_TYPE,
                'post_status' => array('publish', 'draft', 'pending', 'private', 'trash'),
                'posts_per_page' => 1,
                'fields' => 'ids',
                'meta_key' => '_semigallia_fixture',
                'meta_value' => $key,
                'no_found_rows' => true,
            )
        );
        if ($found !== array()) {
            continue;
        }

        $post_id = wp_insert_post(
            array(
                'post_type' => SEMIGALLIA_MEMBER_TYPE,
                'post_status' => 'publish',
                'post_title' => $member['name'],
            ),
            true
        );
        if (is_wp_error($post_id) || !$post_id) {
            continue;
        }

        update_post_meta($post_id, '_semigallia_fixture', $key);
        $photo_id = $member['photo'] !== '' ? semigallia_fixture_photo($member['photo']) : 0;
        update_post_meta($post_id, '_semigallia_photo_id', $photo_id);
        foreach (array('craft_1_lv', 'craft_1_en', 'craft_2_lv', 'craft_2_en', 'description_lv', 'description_en') as $field) {
            update_post_meta($post_id, '_semigallia_' . $field, $member[$field]);
        }
    }
}

/**
 * Delete fictional members and their generated portraits. Other records stay.
 */
function semigallia_remove_member_fixtures(): void
{
    $posts = get_posts(
        array(
            'post_type' => SEMIGALLIA_MEMBER_TYPE,
            'post_status' => array('publish', 'draft', 'pending', 'private', 'trash'),
            'posts_per_page' => -1,
            'fields' => 'ids',
            'meta_key' => '_semigallia_fixture',
            'no_found_rows' => true,
        )
    );
    foreach ($posts as $post_id) {
        wp_delete_post((int) $post_id, true);
    }

    $images = get_posts(
        array(
            'post_type' => 'attachment',
            'post_status' => 'inherit',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'meta_key' => '_semigallia_fixture_image',
            'no_found_rows' => true,
        )
    );
    foreach ($images as $attachment_id) {
        wp_delete_attachment((int) $attachment_id, true);
    }
}
