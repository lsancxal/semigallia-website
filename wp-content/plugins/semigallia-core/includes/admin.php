<?php
/**
 * Semigallia administration screens.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Top-level menu and the pages that are ready for a content manager.
 */
function semigallia_admin_menu(): void
{
    add_menu_page(
        'Semigallia',
        'Semigallia',
        'semigallia_manage_content',
        'semigallia',
        'semigallia_render_hero_page',
        'dashicons-flag',
        58
    );

    add_submenu_page(
        'semigallia',
        'Hero sadaļa',
        'Hero sadaļa',
        'semigallia_edit_hero',
        'semigallia',
        'semigallia_render_hero_page'
    );

    add_submenu_page(
        'semigallia',
        'Par Semigallia',
        'Par Semigallia',
        'semigallia_edit_about',
        'semigallia-about',
        'semigallia_render_about_page'
    );

    add_submenu_page(
        'semigallia',
        'Navigācija',
        'Navigācija',
        'semigallia_edit_navigation',
        'semigallia-navigation',
        'semigallia_render_navigation_page'
    );

    add_submenu_page(
        'semigallia',
        'Instagram',
        'Instagram',
        'semigallia_edit_instagram',
        'semigallia-instagram',
        'semigallia_render_instagram_page'
    );

    add_submenu_page(
        'semigallia',
        'Kontakti',
        'Kontakti',
        'semigallia_edit_contacts',
        'semigallia-contacts',
        'semigallia_render_contacts_page'
    );

    add_submenu_page(
        'semigallia',
        'Kļūdu lapas',
        'Kļūdu lapas',
        'manage_options',
        'semigallia-errors',
        'semigallia_render_error_pages_page'
    );

    add_submenu_page(
        'semigallia',
        'Mājaslapas iestatījumi',
        'Mājaslapas iestatījumi',
        'manage_options',
        'semigallia-settings',
        'semigallia_render_site_settings_page'
    );

    add_action('admin_menu', 'semigallia_sort_admin_submenu', PHP_INT_MAX);
}
add_action('admin_menu', 'semigallia_admin_menu');

/**
 * Latvian collation, or null when it cannot tell L and Ļ apart.
 *
 * @return Collator|null
 */
function semigallia_latvian_collator()
{
    static $resolved = false;
    static $collator = null;

    if ($resolved) {
        return $collator;
    }

    $resolved = true;
    if (!class_exists('Collator')) {
        return null;
    }

    $candidate = Collator::create('lv_LV');
    if (!$candidate instanceof Collator) {
        return null;
    }

    $candidate->setStrength(Collator::SECONDARY);
    $probe = $candidate->compare('Lūka', 'Ļoti');
    if ($probe === false || $probe >= 0) {
        return null;
    }

    $collator = $candidate;

    return $collator;
}

/**
 * Deterministic Latvian alphabet key used when intl collation is unavailable.
 */
function semigallia_latvian_sort_key(string $label): string
{
    $letters = array(
        'a', 'ā', 'b', 'c', 'č', 'd', 'e', 'ē', 'f', 'g', 'ģ', 'h', 'i', 'ī',
        'j', 'k', 'ķ', 'l', 'ļ', 'm', 'n', 'ņ', 'o', 'p', 'q', 'r', 's', 'š',
        't', 'u', 'ū', 'v', 'w', 'x', 'y', 'z', 'ž',
    );
    $codes = array();
    foreach ($letters as $index => $letter) {
        $codes[$letter] = sprintf('%02d', $index);
    }

    $label = mb_strtolower(wp_strip_all_tags($label), 'UTF-8');
    $characters = preg_split('//u', $label, -1, PREG_SPLIT_NO_EMPTY);
    if (!is_array($characters)) {
        return $label;
    }

    $key = '';
    foreach ($characters as $character) {
        if (isset($codes[$character])) {
            $key .= $codes[$character];
            continue;
        }
        if ($character === ' ') {
            $key .= '  ';
            continue;
        }
        if (preg_match('/^[0-9]$/', $character) === 1) {
            $key .= '.' . $character;
            continue;
        }
        $key .= '~' . $character;
    }

    return $key;
}

/**
 * Compare two visible menu labels in Latvian alphabetical order.
 */
function semigallia_latvian_compare(string $left, string $right): int
{
    $collator = semigallia_latvian_collator();
    if (is_object($collator)) {
        $result = $collator->compare($left, $right);
        if ($result !== false) {
            return $result;
        }
    }

    return strcmp(semigallia_latvian_sort_key($left), semigallia_latvian_sort_key($right));
}

/**
 * Sort the Semigallia submenu after every item has been registered.
 *
 * Only this submenu is reordered. Item contents and the top-level menu stay as registered.
 */
function semigallia_sort_admin_submenu(): void
{
    global $submenu;

    if (!isset($submenu['semigallia']) || !is_array($submenu['semigallia'])) {
        return;
    }

    $indexed = array();
    $position = 0;
    foreach ($submenu['semigallia'] as $item) {
        $indexed[] = array(
            'item' => $item,
            'position' => $position,
        );
        $position++;
    }

    usort(
        $indexed,
        static function (array $left, array $right): int {
            $left_label = isset($left['item'][0]) ? wp_strip_all_tags((string) $left['item'][0]) : '';
            $right_label = isset($right['item'][0]) ? wp_strip_all_tags((string) $right['item'][0]) : '';
            $compared = semigallia_latvian_compare($left_label, $right_label);
            if ($compared !== 0) {
                return $compared;
            }

            return $left['position'] <=> $right['position'];
        }
    );

    $submenu['semigallia'] = array_map(
        static function (array $entry) {
            return $entry['item'];
        },
        $indexed
    );
}

/**
 * Media Library and the small admin script, only on Semigallia screens.
 *
 * @param string $hook_suffix Current admin page.
 */
function semigallia_admin_assets(string $hook_suffix): void
{
    if (!in_array($hook_suffix, array('toplevel_page_semigallia', 'semigallia_page_semigallia-about', 'semigallia_page_semigallia-navigation', 'semigallia_page_semigallia-instagram', 'semigallia_page_semigallia-contacts', 'semigallia_page_semigallia-errors', 'semigallia_page_semigallia-settings'), true)) {
        return;
    }

    wp_enqueue_style(
        'semigallia-admin',
        plugins_url('assets/admin.css', SEMIGALLIA_CORE_FILE),
        array(),
        '0.4.2'
    );

    if (!in_array($hook_suffix, array('toplevel_page_semigallia', 'semigallia_page_semigallia-contacts'), true)) {
        return;
    }

    wp_enqueue_media();
    wp_enqueue_script(
        'semigallia-admin',
        plugins_url('assets/admin.js', SEMIGALLIA_CORE_FILE),
        array('jquery'),
        '0.2.1',
        true
    );
}
add_action('admin_enqueue_scripts', 'semigallia_admin_assets');

/**
 * Stop a request that lacks the required capability.
 */
function semigallia_require_cap(string $capability): void
{
    if (!current_user_can($capability)) {
        wp_die(
            esc_html('Jums nav atļauts pārvaldīt šo Semigallia saturu.'),
            esc_html('Pieeja liegta'),
            array('response' => 403)
        );
    }
}

/**
 * Stored content array, or an empty array when nothing has been saved yet.
 *
 * @return array<string, mixed>
 */
function semigallia_content_option(): array
{
    $stored = get_option('semigallia_content', array());

    return is_array($stored) ? $stored : array();
}

/**
 * Replace one content group without touching the other groups.
 *
 * @param array<string, mixed> $group
 */
function semigallia_save_content_group(string $name, array $group): void
{
    $stored = semigallia_content_option();
    $stored[$name] = $group;
    update_option('semigallia_content', $stored, true);
}

/**
 * Update selected fields in one group and leave the group's other fields unchanged.
 *
 * @param array<string, mixed> $fields
 */
function semigallia_merge_content_group(string $name, array $fields): void
{
    $stored = semigallia_content_option();
    $current = isset($stored[$name]) && is_array($stored[$name]) ? $stored[$name] : array();
    foreach ($fields as $key => $value) {
        $current[$key] = $value;
    }
    $stored[$name] = $current;
    update_option('semigallia_content', $stored, true);
}

/**
 * @param array<string, mixed> $group
 */
function semigallia_group_text(array $group, string $field, string $language, string $fallback): string
{
    if (!isset($group[$field]) || !is_array($group[$field]) || !isset($group[$field][$language])) {
        return $fallback;
    }

    $value = $group[$field][$language];

    return is_string($value) ? $value : $fallback;
}

/**
 * Value shown in an administration field.
 *
 * Saved settings are used after the first save. Before that, a Customizer value is kept if one exists.
 */
function semigallia_admin_value(string $group, string $field, string $language, string $default_key): string
{
    $stored = semigallia_content_option();
    if (isset($stored[$group]) && is_array($stored[$group])) {
        return semigallia_group_text($stored[$group], $field, $language, semigallia_content_default($default_key, $language));
    }

    $customized = get_theme_mod('semigallia_' . $default_key . '_' . $language, null);
    if (is_string($customized) && $customized !== '') {
        return $customized;
    }

    return semigallia_content_default($default_key, $language);
}

/**
 * Hero administration page.
 */
function semigallia_render_hero_page(): void
{
    semigallia_require_cap('semigallia_edit_hero');

    $stored = semigallia_content_option();
    $hero = isset($stored['hero']) && is_array($stored['hero']) ? $stored['hero'] : array();
    $image_id = isset($hero['image_id']) ? (int) $hero['image_id'] : 0;
    if ($image_id && !wp_attachment_is_image($image_id)) {
        $image_id = 0;
    }
    $focal_x = isset($hero['focal_x']) ? (int) $hero['focal_x'] : 50;
    $focal_y = isset($hero['focal_y']) ? (int) $hero['focal_y'] : 50;
    $preview = $image_id ? wp_get_attachment_image_url($image_id, 'medium') : '';

    $fields = array(
        'title' => array('Sadaļas virsraksts', 'text'),
        'text' => array('Apraksts', 'textarea'),
        'alt' => array('Attēla alternatīvais teksts', 'text'),
        'primary_label' => array('Pirmās pogas nosaukums', 'text'),
        'secondary_label' => array('Otrās pogas nosaukums', 'text'),
    );
    ?>
    <div class="wrap semigallia-admin">
        <h1>Hero sadaļa</h1>
        <p>Šeit varat mainīt sākuma attēla tekstu latviešu un angļu valodā. Izskats, krāsas un pogu saites paliek nemainīgas.</p>
        <?php semigallia_admin_notices(); ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_save_hero', 'semigallia_hero_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_save_hero">
            <table class="form-table" role="presentation">
                <?php semigallia_render_section_visibility_fields('hero', 'Rādīt Hero sadaļu'); ?>
            </table>

            <div class="semigallia-languages">
                <?php foreach (array('lv' => 'Latviešu valoda', 'en' => 'Angļu valoda') as $language => $heading) : ?>
                    <section class="semigallia-language">
                        <h2><?php echo esc_html($heading); ?></h2>
                        <table class="form-table" role="presentation">
                            <?php foreach ($fields as $name => $field) : ?>
                                <?php
                                $value = semigallia_admin_value('hero', $name, $language, semigallia_hero_default_key($name));
                                $input_id = 'semigallia-hero-' . $name . '-' . $language;
                                ?>
                                <tr>
                                <th scope="row"><label for="<?php echo esc_attr($input_id); ?>"><?php echo esc_html(semigallia_admin_field_label($field[0], $name, $language)); ?></label></th>
                                <td>
                                        <?php if ($field[1] === 'textarea') : ?>
                                            <textarea name="hero[<?php echo esc_attr($name); ?>][<?php echo esc_attr($language); ?>]" id="<?php echo esc_attr($input_id); ?>" rows="5" class="large-text"><?php echo esc_textarea($value); ?></textarea>
                                        <?php else : ?>
                                            <input type="text" name="hero[<?php echo esc_attr($name); ?>][<?php echo esc_attr($language); ?>]" id="<?php echo esc_attr($input_id); ?>" value="<?php echo esc_attr($value); ?>" class="regular-text">
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    </section>
                <?php endforeach; ?>
            </div>

            <h2>Titulbilde</h2>
            <p class="description">Izvēlieties plašu fotogrāfiju, vēlams vismaz 2400 × 900 pikseļi. Datorā sadaļa ir aptuveni trīs reizes platāka nekā augsta, bet telefona kadrā attēls ir augstāks. Svarīgajai daļai jābūt tuvāk centram, lai tā paliktu redzama pēc apgriešanas. Ja attēlu noņemat, atgriežas pašreizējais fona vietturis.</p>
            <input type="hidden" name="hero[image_id]" id="semigallia-hero-image" value="<?php echo esc_attr((string) $image_id); ?>">
            <p>
                <button type="button" class="button semigallia-media-select">Izvēlēties attēlu</button>
                <button type="button" class="button semigallia-media-remove" <?php echo $image_id ? '' : 'hidden'; ?>>Noņemt attēlu</button>
            </p>
            <div class="semigallia-preview-frame">
                <img id="semigallia-hero-preview" alt="" src="<?php echo esc_url($preview ? $preview : ''); ?>" <?php echo $preview ? '' : 'hidden'; ?> style="object-position: <?php echo esc_attr($focal_x . '% ' . $focal_y . '%'); ?>;">
            </div>

            <h2>Attēla fokusa punkts</h2>
            <p class="description">Nosaka, kura fotogrāfijas daļa paliek redzama, kad kadrs to apgriež. 50 un 50 ir centrs. Kamēr attēls nav izvēlēts, šis iestatījums neko nemaina.</p>
            <p>
                <label for="semigallia-focal-x">Horizontāli: <strong id="semigallia-focal-x-label"><?php echo esc_html((string) $focal_x); ?></strong></label><br>
                <input type="range" name="hero[focal_x]" id="semigallia-focal-x" min="0" max="100" value="<?php echo esc_attr((string) $focal_x); ?>">
            </p>
            <p>
                <label for="semigallia-focal-y">Vertikāli: <strong id="semigallia-focal-y-label"><?php echo esc_html((string) $focal_y); ?></strong></label><br>
                <input type="range" name="hero[focal_y]" id="semigallia-focal-y" min="0" max="100" value="<?php echo esc_attr((string) $focal_y); ?>">
            </p>

            <?php submit_button('Saglabāt hero sadaļu'); ?>
        </form>
    </div>
    <?php
}

/**
 * Map a Hero form field to its approved default key.
 */
function semigallia_hero_default_key(string $name): string
{
    $keys = array(
        'title' => 'hero_title',
        'text' => 'hero_text',
        'alt' => 'hero_alt',
        'primary_label' => 'hero_primary_label',
        'secondary_label' => 'hero_secondary_label',
    );

    return $keys[$name] ?? '';
}

/**
 * Approved default for a content key and language.
 */
function semigallia_content_default(string $key, string $language): string
{
    if (!function_exists('semigallia_content_defaults')) {
        return '';
    }

    $defaults = semigallia_content_defaults();
    if (!isset($defaults[$key][$language]) || !is_string($defaults[$key][$language])) {
        return '';
    }

    return $defaults[$key][$language];
}

/**
 * Administration label. Section headings name the language because each page stores both.
 */
function semigallia_admin_field_label(string $label, string $name, string $language): string
{
    if ($name !== 'title') {
        return $label;
    }

    return $label . ' (' . strtoupper($language) . ')';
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
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_save_about', 'semigallia_about_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_save_about">
            <table class="form-table" role="presentation">
                <?php semigallia_render_section_visibility_fields('about', 'Rādīt Par Semigallia sadaļu un tās izvēlnes saiti'); ?>
            </table>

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
 * Success and validation messages for the current screen.
 */
function semigallia_admin_notices(): void
{
    if (!isset($_GET['semigallia_notice'])) {
        return;
    }

    $notice = sanitize_key(wp_unslash($_GET['semigallia_notice']));
    if ($notice === 'saved') {
        echo '<div class="notice notice-success is-dismissible"><p>Izmaiņas ir saglabātas.</p></div>';
        return;
    }

    if ($notice === 'image') {
        echo '<div class="notice notice-error is-dismissible"><p>Izvēlētais fails nav derīgs attēls. Teksts ir saglabāts, bet attēls nav nomainīts.</p></div>';
    }
}

/**
 * Read a posted language pair.
 *
 * @param array<string, mixed> $source
 * @return array{lv: string, en: string}
 */
function semigallia_posted_pair(array $source, string $name, bool $multiline): array
{
    $pair = isset($source[$name]) && is_array($source[$name]) ? $source[$name] : array();
    $sanitize = $multiline ? 'sanitize_textarea_field' : 'sanitize_text_field';
    $values = array();

    foreach (array('lv', 'en') as $language) {
        $raw = $pair[$language] ?? '';
        $values[$language] = $sanitize(is_string($raw) ? $raw : '');
    }

    return $values;
}

/**
 * Save the Hero page.
 */
function semigallia_save_hero(): void
{
    semigallia_require_cap('semigallia_edit_hero');
    check_admin_referer('semigallia_save_hero', 'semigallia_hero_nonce');

    $posted = isset($_POST['hero']) && is_array($_POST['hero']) ? wp_unslash($_POST['hero']) : array();
    $current = semigallia_content_option();
    $previous = isset($current['hero']) && is_array($current['hero']) ? $current['hero'] : array();

    $image_id = isset($posted['image_id']) ? absint($posted['image_id']) : 0;
    $image_error = false;
    if ($image_id && !wp_attachment_is_image($image_id)) {
        $image_error = true;
        $image_id = isset($previous['image_id']) ? absint($previous['image_id']) : 0;
        if ($image_id && !wp_attachment_is_image($image_id)) {
            $image_id = 0;
        }
    }

    $focal_x = isset($posted['focal_x']) ? (int) $posted['focal_x'] : 50;
    $focal_y = isset($posted['focal_y']) ? (int) $posted['focal_y'] : 50;

    semigallia_save_content_group(
        'hero',
        array(
            'title' => semigallia_posted_pair($posted, 'title', false),
            'text' => semigallia_posted_pair($posted, 'text', true),
            'alt' => semigallia_posted_pair($posted, 'alt', false),
            'primary_label' => semigallia_posted_pair($posted, 'primary_label', false),
            'secondary_label' => semigallia_posted_pair($posted, 'secondary_label', false),
            'image_id' => $image_id,
            'focal_x' => max(0, min(100, $focal_x)),
            'focal_y' => max(0, min(100, $focal_y)),
            'enabled' => semigallia_posted_section_enabled($posted),
        )
    );

    if ($image_id && function_exists('semigallia_optimize_attachment')) {
        delete_post_meta($image_id, '_semigallia_variants');
        try {
            semigallia_optimize_attachment($image_id);
        } catch (Throwable $error) {
            update_post_meta($image_id, '_semigallia_variants', SEMIGALLIA_IMAGE_VARIANT_VERSION);
        }
    }

    wp_safe_redirect(
        add_query_arg(
            array(
                'page' => 'semigallia',
                'semigallia_notice' => $image_error ? 'image' : 'saved',
            ),
            admin_url('admin.php')
        )
    );
    exit;
}
add_action('admin_post_semigallia_save_hero', 'semigallia_save_hero');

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
        array(
            'title' => semigallia_posted_pair($posted, 'title', false),
            'text' => semigallia_posted_pair($posted, 'text', true),
            'enabled' => semigallia_posted_section_enabled($posted),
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

/**
 * Navigation label administration page.
 */
function semigallia_render_navigation_page(): void
{
    semigallia_require_cap('semigallia_edit_navigation');

    $defaults = function_exists('semigallia_content_defaults') ? semigallia_content_defaults() : array();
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
    $defaults = function_exists('semigallia_content_defaults') ? semigallia_content_defaults() : array();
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
        $visibility_sentence = $group === 'events'
            ? 'Rādīt Pasākumi sadaļu un tās izvēlnes saiti'
            : 'Rādīt Mūsu biedri sadaļu un tās izvēlnes saiti';
        semigallia_render_section_visibility_form($group, $config, $visibility_sentence);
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
