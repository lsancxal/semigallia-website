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
    $crops = semigallia_hero_crops();
    $preview = $image_id ? wp_get_attachment_image_url($image_id, 'semigallia-hero-1280') : '';
    if ($image_id && (!is_string($preview) || $preview === '')) {
        $preview = wp_get_attachment_image_url($image_id, 'medium');
    }

    $fields = array(
        'title' => array('Sadaļas virsraksts', 'text'),
        'text' => array('Apraksts', 'textarea'),
        'alt' => array('Attēla alternatīvais teksts', 'text'),
        'placeholder' => array('Attēla vietturis', 'text'),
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

            <?php
            semigallia_render_language_fields(
                'hero',
                $fields,
                static function (string $name, string $language): string {
                    return semigallia_admin_value('hero', $name, $language, semigallia_hero_default_key($name));
                },
                'semigallia-hero'
            );
            ?>

            <div data-semigallia-media data-semigallia-media-title="Izvēlieties titulbildi" data-semigallia-media-button="Izmantot šo attēlu" data-semigallia-media-preview-size="semigallia-hero-1280">
            <h2>Titulbilde</h2>
            <p class="description">Izvēlieties plašu fotogrāfiju, vēlams vismaz 2400 × 900 pikseļi. Datorā sadaļa ir aptuveni trīs reizes platāka nekā augsta, bet telefona kadrā attēls ir augstāks. Svarīgajai daļai jābūt tuvāk centram, lai tā paliktu redzama pēc apgriešanas. Ja attēlu noņemat, atgriežas pašreizējais fona vietturis.</p>
            <input type="hidden" name="hero[image_id]" id="semigallia-hero-image" value="<?php echo esc_attr((string) $image_id); ?>" data-semigallia-media-input>
            <p>
                <button type="button" class="button semigallia-media-select" data-semigallia-media-select>Izvēlēties attēlu</button>
                <button type="button" class="button semigallia-media-remove" data-semigallia-media-remove <?php echo $image_id ? '' : 'hidden'; ?>>Noņemt attēlu</button>
            </p>
            <?php
            semigallia_render_image_positioning_editor(
                array(
                    'id_prefix' => 'semigallia-hero-crop',
                    'name_prefix' => 'hero[crop]',
                    'devices' => true,
                    'crops' => $crops,
                    'defaults' => semigallia_image_crop_defaults('hero'),
                    'preview_class' => 'semigallia-hero-preview',
                    'has_image' => $image_id > 0,
                    'preview_src' => is_string($preview) ? $preview : '',
                    'help' => 'Velc attēlu vai izmanto slīdņus. Priekšskatījums rāda Hero kadru norādītajā ekrāna platumā. Kamēr jaunie iestatījumi nav saglabāti, publiskā sadaļa paliek ar pašreizējo fokusa punktu.',
                    'overlay' => static function (): void {
                        ?>
                        <div class="semigallia-hero-overlay" aria-hidden="true">
                            <strong data-hero-title></strong>
                            <span data-hero-text></span>
                        </div>
                        <?php
                    },
                )
            );
            semigallia_render_image_diagnostics($image_id, 'hero');
            ?>
            </div>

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
        'placeholder' => 'hero_placeholder',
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

    $previous_focal_x = array_key_exists('focal_x', $previous)
        ? semigallia_sanitize_hero_focal_value($previous['focal_x'], 50)
        : 50;
    $previous_focal_y = array_key_exists('focal_y', $previous)
        ? semigallia_sanitize_hero_focal_value($previous['focal_y'], 50)
        : 50;
    $crops = isset($previous['crops']) && is_array($previous['crops']) ? $previous['crops'] : array();
    $focal_x = $previous_focal_x;
    $focal_y = $previous_focal_y;

    if (isset($posted['crop']['desktop']) && is_array($posted['crop']['desktop'])) {
        $crops = semigallia_posted_device_crops($posted['crop'], semigallia_image_crop_defaults('hero'));
        $focal_x = $crops['desktop']['x'];
        $focal_y = $crops['desktop']['y'];
    } else {
        $focal_x = array_key_exists('focal_x', $posted)
            ? semigallia_sanitize_hero_focal_value($posted['focal_x'], $previous_focal_x)
            : $previous_focal_x;
        $focal_y = array_key_exists('focal_y', $posted)
            ? semigallia_sanitize_hero_focal_value($posted['focal_y'], $previous_focal_y)
            : $previous_focal_y;
    }

    $group = array(
        'title' => semigallia_posted_pair($posted, 'title', false),
        'text' => semigallia_posted_pair($posted, 'text', true),
        'alt' => semigallia_posted_pair($posted, 'alt', false),
        'placeholder' => semigallia_posted_pair($posted, 'placeholder', false),
        'primary_label' => semigallia_posted_pair($posted, 'primary_label', false),
        'secondary_label' => semigallia_posted_pair($posted, 'secondary_label', false),
        'image_id' => $image_id,
        'focal_x' => $focal_x,
        'focal_y' => $focal_y,
    );
    if ($crops !== array()) {
        $group['crops'] = $crops;
    }

    semigallia_save_content_group(
        'hero',
        semigallia_with_stored_enabled('hero', $group)
    );

    $previous_id = isset($previous['image_id']) ? absint($previous['image_id']) : 0;
    if ($image_error) {
        semigallia_store_image_admin_notice(
            array(
                'kind' => 'upload',
                'code' => 'unsupported',
                'detail' => 'The selected file is not a valid image.',
                'previous_kept' => $previous_id > 0,
                'attachment_id' => $previous_id,
            )
        );
        semigallia_admin_redirect('semigallia', 'image');
    }

    $optimized = true;
    if ($image_id && function_exists('semigallia_prepare_hero_image')) {
        try {
            $optimized = semigallia_prepare_hero_image($image_id, true);
        } catch (Throwable $error) {
            error_log('Semigallia WebP: ' . $error->getMessage());
            if (function_exists('semigallia_image_log_exception')) {
                semigallia_image_log_exception(
                    'save_hero.exception',
                    $error,
                    function_exists('semigallia_image_attachment_context') ? semigallia_image_attachment_context($image_id) : array('attachment_id' => $image_id)
                );
            }
            semigallia_store_image_error(
                $image_id,
                array(
                    'kind' => 'optimize',
                    'code' => 'unknown',
                    'detail' => $error->getMessage(),
                    'fallback' => true,
                )
            );
            $optimized = false;
        }
    }

    if ($image_id && !$optimized) {
        $error = semigallia_image_error($image_id);
        semigallia_store_image_admin_notice(
            array_merge(
                $error,
                array(
                    'kind' => 'optimize',
                    'attachment_id' => $image_id,
                    'fallback' => true,
                )
            )
        );
        semigallia_admin_redirect('semigallia', 'optimize');
    }

    if ($image_id) {
        semigallia_admin_redirect('semigallia', 'image_saved');
    }

    semigallia_admin_redirect('semigallia', 'saved');
}
add_action('admin_post_semigallia_save_hero', 'semigallia_save_hero');
