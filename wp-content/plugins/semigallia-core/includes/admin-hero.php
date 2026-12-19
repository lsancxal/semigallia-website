<?php
/**
 * Hero administration page.
 */

if (!defined('ABSPATH')) {
    exit;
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
        <?php semigallia_render_section_visibility_form('hero'); ?>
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
        semigallia_with_stored_enabled(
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
        )
    );

    $webp_failed = false;
    if ($image_id && function_exists('semigallia_prepare_hero_image')) {
        try {
            $webp_failed = !semigallia_prepare_hero_image($image_id);
        } catch (Throwable $error) {
            error_log('Semigallia WebP: ' . $error->getMessage());
            $webp_failed = true;
        }
    }

    wp_safe_redirect(
        add_query_arg(
            array(
                'page' => 'semigallia',
                'semigallia_notice' => $image_error ? 'image' : ($webp_failed ? 'webp' : 'saved'),
            ),
            admin_url('admin.php')
        )
    );
    exit;
}
add_action('admin_post_semigallia_save_hero', 'semigallia_save_hero');
