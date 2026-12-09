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
}
add_action('admin_menu', 'semigallia_admin_menu');

/**
 * Media Library and the small admin script, only on Semigallia screens.
 *
 * @param string $hook_suffix Current admin page.
 */
function semigallia_admin_assets(string $hook_suffix): void
{
    if (!in_array($hook_suffix, array('toplevel_page_semigallia', 'semigallia_page_semigallia-about'), true)) {
        return;
    }

    wp_enqueue_style(
        'semigallia-admin',
        plugins_url('assets/admin.css', SEMIGALLIA_CORE_FILE),
        array(),
        '0.2.0'
    );

    if ($hook_suffix !== 'toplevel_page_semigallia') {
        return;
    }

    wp_enqueue_media();
    wp_enqueue_script(
        'semigallia-admin',
        plugins_url('assets/admin.js', SEMIGALLIA_CORE_FILE),
        array('jquery'),
        '0.2.0',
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
        'title' => array('Virsraksts', 'text'),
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
                                    <th scope="row"><label for="<?php echo esc_attr($input_id); ?>"><?php echo esc_html($field[0]); ?></label></th>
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
 * About administration page.
 */
function semigallia_render_about_page(): void
{
    semigallia_require_cap('semigallia_edit_about');

    $fields = array(
        'title' => array('Virsraksts', 'text'),
        'text' => array('Apraksts', 'textarea'),
    );
    ?>
    <div class="wrap semigallia-admin">
        <h1>Par Semigallia</h1>
        <p>Šeit varat mainīt sadaļas virsrakstu un aprakstu. Sakta, ornaments, krāsas un izkārtojums paliek nemainīgi. Tukša rinda aprakstā sāk jaunu rindkopu.</p>
        <?php semigallia_admin_notices(); ?>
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
                                    <th scope="row"><label for="<?php echo esc_attr($input_id); ?>"><?php echo esc_html($field[0]); ?></label></th>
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
        )
    );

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
