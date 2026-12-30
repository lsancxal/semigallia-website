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
    $focal = semigallia_hero_focal();
    $focal_x = $focal[0];
    $focal_y = $focal[1];
    $preview = $image_id ? wp_get_attachment_image_url($image_id, 'medium') : '';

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

            <div data-semigallia-media data-semigallia-media-title="Izvēlieties titulbildi" data-semigallia-media-button="Izmantot šo attēlu">
            <h2>Titulbilde</h2>
            <p class="description">Izvēlieties plašu fotogrāfiju, vēlams vismaz 2400 × 900 pikseļi. Datorā sadaļa ir aptuveni trīs reizes platāka nekā augsta, bet telefona kadrā attēls ir augstāks. Svarīgajai daļai jābūt tuvāk centram, lai tā paliktu redzama pēc apgriešanas. Ja attēlu noņemat, atgriežas pašreizējais fona vietturis.</p>
            <input type="hidden" name="hero[image_id]" id="semigallia-hero-image" value="<?php echo esc_attr((string) $image_id); ?>" data-semigallia-media-input>
            <p>
                <button type="button" class="button semigallia-media-select" data-semigallia-media-select>Izvēlēties attēlu</button>
                <button type="button" class="button semigallia-media-remove" data-semigallia-media-remove <?php echo $image_id ? '' : 'hidden'; ?>>Noņemt attēlu</button>
            </p>
            <div class="semigallia-preview-frame">
                <img id="semigallia-hero-preview" alt="" src="<?php echo esc_url($preview ? $preview : ''); ?>" <?php echo $preview ? '' : 'hidden'; ?> style="object-position: <?php echo esc_attr($focal_x . '% ' . $focal_y . '%'); ?>;" data-semigallia-media-preview>
            </div>

            <div class="semigallia-focal" data-semigallia-focal>
            <h2>Attēla fokusa punkts</h2>
            <p class="description" id="semigallia-focal-help">Nosaka, kura fotogrāfijas daļa paliek redzama, kad kadrs to apgriež. 50 un 50 ir centrs. Priekšskatījums rāda plato datora kadru, tāpēc horizontālā nobīde ir redzama tikai tad, kad kadrs apgriež fotogrāfijas malas. Kamēr attēls nav izvēlēts, šis iestatījums neko nemaina.</p>
            <div class="semigallia-focal-row">
                <label for="semigallia-focal-x">Horizontāli</label>
                <div class="semigallia-focal-controls">
                    <input type="range" id="semigallia-focal-x" min="0" max="100" step="1" value="<?php echo esc_attr((string) $focal_x); ?>" data-semigallia-focal-x aria-describedby="semigallia-focal-help">
                    <span class="semigallia-focal-value">
                        <label class="screen-reader-text" for="semigallia-focal-x-input">Horizontāli procentos</label>
                        <input type="number" name="hero[focal_x]" id="semigallia-focal-x-input" min="0" max="100" step="1" value="<?php echo esc_attr((string) $focal_x); ?>" inputmode="numeric" required data-semigallia-focal-x-input aria-describedby="semigallia-focal-help semigallia-focal-x-error">
                        <span class="semigallia-focal-unit" aria-hidden="true">%</span>
                    </span>
                </div>
                <p class="semigallia-focal-error" id="semigallia-focal-x-error" data-semigallia-focal-x-error hidden></p>
            </div>
            <div class="semigallia-focal-row">
                <label for="semigallia-focal-y">Vertikāli</label>
                <div class="semigallia-focal-controls">
                    <input type="range" id="semigallia-focal-y" min="0" max="100" step="1" value="<?php echo esc_attr((string) $focal_y); ?>" data-semigallia-focal-y aria-describedby="semigallia-focal-help">
                    <span class="semigallia-focal-value">
                        <label class="screen-reader-text" for="semigallia-focal-y-input">Vertikāli procentos</label>
                        <input type="number" name="hero[focal_y]" id="semigallia-focal-y-input" min="0" max="100" step="1" value="<?php echo esc_attr((string) $focal_y); ?>" inputmode="numeric" required data-semigallia-focal-y-input aria-describedby="semigallia-focal-help semigallia-focal-y-error">
                        <span class="semigallia-focal-unit" aria-hidden="true">%</span>
                    </span>
                </div>
                <p class="semigallia-focal-error" id="semigallia-focal-y-error" data-semigallia-focal-y-error hidden></p>
            </div>
            <p>
                <button type="button" class="button" data-semigallia-focal-reset>Atjaunot centru</button>
            </p>
            </div>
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
    $focal_x = array_key_exists('focal_x', $posted)
        ? semigallia_sanitize_hero_focal_value($posted['focal_x'], $previous_focal_x)
        : $previous_focal_x;
    $focal_y = array_key_exists('focal_y', $posted)
        ? semigallia_sanitize_hero_focal_value($posted['focal_y'], $previous_focal_y)
        : $previous_focal_y;

    semigallia_save_content_group(
        'hero',
        semigallia_with_stored_enabled(
            'hero',
            array(
                'title' => semigallia_posted_pair($posted, 'title', false),
                'text' => semigallia_posted_pair($posted, 'text', true),
                'alt' => semigallia_posted_pair($posted, 'alt', false),
                'placeholder' => semigallia_posted_pair($posted, 'placeholder', false),
                'primary_label' => semigallia_posted_pair($posted, 'primary_label', false),
                'secondary_label' => semigallia_posted_pair($posted, 'secondary_label', false),
                'image_id' => $image_id,
                'focal_x' => $focal_x,
                'focal_y' => $focal_y,
            )
        )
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
