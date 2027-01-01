<?php
/**
 * Album editing screen, publishing checks, and list columns.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Prompt for the Latvian album title.
 *
 * @param string  $text Placeholder.
 * @param WP_Post $post Post being edited.
 */
function semigallia_album_title_placeholder(string $text, $post): string
{
    if ($post instanceof WP_Post && $post->post_type === SEMIGALLIA_ALBUM_TYPE) {
        return 'Albuma nosaukums';
    }

    return $text;
}
add_filter('enter_title_here', 'semigallia_album_title_placeholder', 10, 2);

/**
 * Album fields under the Latvian title.
 *
 * @param WP_Post $post Post being edited.
 */
function semigallia_album_meta_box($post): void
{
    if (!$post instanceof WP_Post) {
        return;
    }

    wp_nonce_field('semigallia_save_album', 'semigallia_album_nonce');
    $title_en = semigallia_album_title_en($post->ID);
    $description_lv = get_post_meta($post->ID, '_semigallia_album_description_lv', true);
    $description_en = get_post_meta($post->ID, '_semigallia_album_description_en', true);
    $photographer = semigallia_album_photographer($post->ID);
    $photographer_url = (string) get_post_meta($post->ID, '_semigallia_album_photographer_url', true);
    $year = semigallia_album_year($post->ID);
    $cover_id = semigallia_album_cover_id($post->ID);
    $banner_id = (int) get_post_meta($post->ID, '_semigallia_album_banner_id', true);
    $crops = semigallia_album_banner_crops($post->ID);
    $photos = semigallia_album_photo_ids($post->ID);
    $order = (int) $post->menu_order;
    ?>
    <div class="semigallia-admin" data-semigallia-album>
        <p>Lai albumu publicētu, vajag latviešu un angļu nosaukumu, gadu, vāka fotogrāfiju un vismaz vienu derīgu fotogrāfiju. Noņemot fotogrāfiju vai albumu, fails paliek multivides bibliotēkā.</p>
        <div class="semigallia-languages">
            <div class="semigallia-language">
                <h2>Latviešu</h2>
                <p>
                    <label for="semigallia-album-title-lv"><strong>Albuma nosaukums (LV)</strong></label><br>
                    <input type="text" class="widefat" id="semigallia-album-title-lv" name="post_title" value="<?php echo esc_attr($post->post_status === 'auto-draft' ? '' : $post->post_title); ?>" autocomplete="off">
                </p>
                <p>
                    <label for="semigallia-album-description-lv"><strong>Apraksts (LV) (nav obligāts)</strong></label><br>
                    <textarea class="widefat" id="semigallia-album-description-lv" name="semigallia_album_description_lv" rows="4"><?php echo esc_textarea(is_string($description_lv) ? $description_lv : ''); ?></textarea>
                </p>
            </div>
            <div class="semigallia-language">
                <h2>English</h2>
                <p>
                    <label for="semigallia-album-title-en"><strong>Albuma nosaukums (EN)</strong></label><br>
                    <input type="text" class="widefat" id="semigallia-album-title-en" name="semigallia_album_title_en" value="<?php echo esc_attr($title_en); ?>">
                </p>
                <p>
                    <label for="semigallia-album-description-en"><strong>Apraksts (EN) (nav obligāts)</strong></label><br>
                    <textarea class="widefat" id="semigallia-album-description-en" name="semigallia_album_description_en" rows="4"><?php echo esc_textarea(is_string($description_en) ? $description_en : ''); ?></textarea>
                </p>
            </div>
        </div>
        <p>
            <label for="semigallia-album-photographer"><strong>Fotogrāfs (nav obligāts)</strong></label><br>
            <input type="text" class="regular-text" id="semigallia-album-photographer" name="semigallia_album_photographer" value="<?php echo esc_attr($photographer); ?>">
        </p>
        <p>
            <label for="semigallia-album-photographer-url"><strong>Fotogrāfa saite (nav obligāta)</strong></label><br>
            <input type="url" class="regular-text" id="semigallia-album-photographer-url" name="semigallia_album_photographer_url" value="<?php echo esc_attr($photographer_url); ?>" inputmode="url">
        </p>
        <p class="description">Saite uz fotogrāfa mājaslapu, Instagram, Facebook vai citu profilu.</p>
        <p>
            <label for="semigallia-album-year"><strong>Gads</strong></label><br>
            <input type="text" class="small-text" id="semigallia-album-year" name="semigallia_album_year" value="<?php echo esc_attr($year); ?>" inputmode="numeric" maxlength="4" placeholder="2026">
        </p>
        <div class="semigallia-languages">
            <?php foreach (array('cover' => $cover_id, 'banner' => $banner_id) as $role => $image_id) :
                $label = $role === 'cover' ? 'Vāka fotogrāfija' : 'Banera fotogrāfija (nav obligāta)';
                $preview = $image_id ? wp_get_attachment_image_url($image_id, 'semigallia-album-banner-1280') : '';
                ?>
                <section data-semigallia-media data-semigallia-media-title="<?php echo esc_attr($label); ?>" data-semigallia-media-button="Izmantot fotogrāfiju" data-semigallia-media-preview-size="semigallia-album-banner-1280">
                    <h3><?php echo esc_html($label); ?></h3>
                    <input type="hidden" name="semigallia_album_<?php echo esc_attr($role); ?>_id" value="<?php echo (int) $image_id; ?>" data-semigallia-media-input>
                    <p>
                        <button type="button" class="button" data-semigallia-media-select>Izvēlēties fotogrāfiju</button>
                        <button type="button" class="button" data-semigallia-media-remove <?php echo $image_id ? '' : 'hidden'; ?>>Noņemt fotogrāfiju</button>
                    </p>
                    <img alt="" class="semigallia-banner-thumb" data-banner-source="<?php echo esc_attr($role); ?>" data-semigallia-media-preview <?php echo $preview ? 'src="' . esc_url($preview) . '"' : 'hidden'; ?>>
                </section>
            <?php endforeach; ?>
        </div>
        <p class="description">Vāks ir obligāts albuma kartītei. Ja banerim nav izvēlēts cits attēls, tajā redzama vāka fotogrāfija. Noņemot attēlu, fails paliek bibliotēkā.</p>
        <h3>Vāka attēla novietojums</h3>
        <p>Velc attēlu vai izmanto slīdņus. Lai redzētu visu attēlu, izvēlies “Ietilpināt rāmī” un 100% mērogu. Priekšskatījums rāda aptuvenu kadrējumu norādītajā ekrāna platumā.</p>
        <label>Priekšskatījums
            <select data-banner-device>
                <option value="desktop">Dators (1440 px)</option>
                <option value="tablet">Planšete (900 px)</option>
                <option value="mobile">Telefons (390 px)</option>
            </select>
        </label>
        <?php foreach (array('desktop', 'tablet', 'mobile') as $device) :
            $crop = $crops[$device] ?? $crops['desktop'];
            $prefix = 'semigallia_crop[' . $device . ']';
            ?>
            <div class="semigallia-focal" data-semigallia-focal data-crop="<?php echo esc_attr($device); ?>" <?php echo $device === 'desktop' ? '' : 'hidden'; ?>>
                <?php if ($device !== 'desktop') : ?>
                    <p><label><input type="checkbox" data-override name="<?php echo esc_attr($prefix); ?>[override]" value="1" <?php checked(isset($crops[$device])); ?>> Izmantot atsevišķu kadrējumu šai ierīcei</label></p>
                <?php endif; ?>
                <div class="semigallia-banner-preview">
                    <img alt="" data-fill draggable="false">
                    <img alt="" data-crop-image draggable="false">
                    <div class="semigallia-banner-overlay" aria-hidden="true">
                        <span>←<span> Atpakaļ uz galeriju</span></span>
                        <span><span>Dalīties</span><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 15V3m-4 4 4-4 4 4M5 11v8h14v-8"/></svg></span>
                        <strong data-title></strong>
                        <span data-description></span>
                        <small><span data-meta></span><span data-credit></span></small>
                    </div>
                </div>
                <fieldset>
                    <label>Attēla režīms
                        <select name="<?php echo esc_attr($prefix); ?>[fit]" data-fit>
                            <option value="cover">Aizpildīt rāmi</option>
                            <option value="contain" <?php selected($crop['fit'], 'contain'); ?>>Ietilpināt rāmī</option>
                        </select>
                    </label>
                    <?php foreach (array('x' => 'Horizontālais novietojums', 'y' => 'Vertikālais novietojums', 'zoom' => 'Mērogs') as $axis => $label) :
                        $id = 'crop-' . $device . '-' . $axis;
                        $limits = $axis === 'zoom' ? 'min="100" max="300"' : 'min="0" max="100"';
                        ?>
                        <div class="semigallia-focal-row">
                            <label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?></label>
                            <div class="semigallia-focal-controls">
                                <input type="range" id="<?php echo esc_attr($id); ?>" <?php echo $limits; ?> value="<?php echo (int) $crop[$axis]; ?>" data-semigallia-focal-<?php echo $axis; ?>>
                                <span class="semigallia-focal-value">
                                    <input type="number" aria-label="<?php echo esc_attr($label . ' procentos'); ?>" name="<?php echo esc_attr($prefix . '[' . $axis . ']'); ?>" <?php echo $limits; ?> required value="<?php echo (int) $crop[$axis]; ?>" data-semigallia-focal-<?php echo $axis; ?>-input> %
                                </span>
                            </div>
                            <p class="semigallia-focal-error" data-semigallia-focal-<?php echo $axis; ?>-error hidden></p>
                        </div>
                    <?php endforeach; ?>
                    <button type="button" class="button" data-semigallia-focal-reset>Atjaunot centru</button>
                    <button type="button" class="button" data-crop-reset>Atjaunot sākotnējos iestatījumus</button>
                </fieldset>
            </div>
        <?php endforeach; ?>
        <p>
            <strong>Albuma fotogrāfijas</strong>
        </p>
        <input type="hidden" name="semigallia_album_photos" value="<?php echo esc_attr(implode(',', $photos)); ?>" data-semigallia-album-photos>
        <p>
            <button type="button" class="button" data-semigallia-album-add>Pievienot fotogrāfijas</button>
        </p>
        <p class="description">Fotogrāfijas var pievienot vairākas reizē. Secību maina, velkot fotogrāfiju, vai ar pogām uz augšu un uz leju. Alternatīvo tekstu var labot šeit; tas paliek multivides bibliotēkā. Noņemšana izņem fotogrāfiju no albuma, bet atstāj failu bibliotēkā.</p>
        <ul class="semigallia-album-photos" data-semigallia-album-list>
            <?php foreach ($photos as $photo_id) : ?>
                <?php
                $thumb = wp_get_attachment_image_url($photo_id, 'thumbnail');
                $alt = (string) get_post_meta($photo_id, '_wp_attachment_image_alt', true);
                ?>
                <li class="semigallia-album-photo" data-id="<?php echo esc_attr((string) $photo_id); ?>" draggable="true">
                    <?php if (is_string($thumb) && $thumb !== '') : ?>
                        <img src="<?php echo esc_url($thumb); ?>" alt="<?php echo esc_attr($alt); ?>">
                    <?php endif; ?>
                    <p>
                        <label for="semigallia-album-photo-alt-<?php echo esc_attr((string) $photo_id); ?>">Alternatīvais teksts</label><br>
                        <input type="text" class="widefat" id="semigallia-album-photo-alt-<?php echo esc_attr((string) $photo_id); ?>" name="semigallia_album_photo_alt[<?php echo esc_attr((string) $photo_id); ?>]" value="<?php echo esc_attr($alt); ?>" data-semigallia-album-alt>
                    </p>
                    <span class="semigallia-album-photo__actions">
                        <button type="button" class="button" data-semigallia-album-up>Uz augšu</button>
                        <button type="button" class="button" data-semigallia-album-down>Uz leju</button>
                        <button type="button" class="button" data-semigallia-album-remove>Noņemt</button>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
        <p>
            <label for="semigallia-album-order"><strong>Secība</strong></label><br>
            <input type="number" class="small-text" id="semigallia-album-order" name="semigallia_album_order" value="<?php echo esc_attr((string) $order); ?>" step="1">
        </p>
        <p class="description">Mazāks skaitlis rādās agrāk sākumlapas galerijā.</p>
    </div>
    <?php
}

/**
 * Details box on the album editing screen.
 */
function semigallia_album_add_meta_box(): void
{
    add_meta_box(
        'semigallia-album-details',
        'Albuma dati',
        'semigallia_album_meta_box',
        SEMIGALLIA_ALBUM_TYPE,
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'semigallia_album_add_meta_box');

/**
 * Posted photo IDs, keeping only unique positive integers.
 *
 * @return int[]
 */
function semigallia_album_posted_photo_ids(): array
{
    $raw = isset($_POST['semigallia_album_photos']) ? (string) wp_unslash($_POST['semigallia_album_photos']) : '';
    $ids = array();
    foreach (preg_split('/[,\s]+/', $raw) ?: array() as $value) {
        $photo_id = absint($value);
        if ($photo_id > 0 && !in_array($photo_id, $ids, true)) {
            $ids[] = $photo_id;
        }
    }

    return $ids;
}

/**
 * Keep an incomplete album as a draft.
 *
 * @param array<string, mixed> $data
 * @param array<string, mixed> $postarr
 * @return array<string, mixed>
 */
function semigallia_album_require_complete(array $data, array $postarr): array
{
    if (($data['post_type'] ?? '') !== SEMIGALLIA_ALBUM_TYPE) {
        return $data;
    }
    if (($data['post_status'] ?? '') === 'auto-draft' || ($data['post_status'] ?? '') === 'trash') {
        return $data;
    }

    $nonce_ok = isset($_POST['semigallia_album_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['semigallia_album_nonce'])), 'semigallia_save_album');
    $post_id = isset($postarr['ID']) ? (int) $postarr['ID'] : 0;
    $title = trim(wp_strip_all_tags((string) ($data['post_title'] ?? '')));
    $title_en = $nonce_ok && isset($_POST['semigallia_album_title_en'])
        ? trim(sanitize_text_field(wp_unslash($_POST['semigallia_album_title_en'])))
        : ($post_id ? semigallia_album_title_en($post_id) : '');
    $year = $nonce_ok && isset($_POST['semigallia_album_year'])
        ? sanitize_text_field(wp_unslash($_POST['semigallia_album_year']))
        : ($post_id ? semigallia_album_year($post_id) : '');
    $cover_id = $nonce_ok && isset($_POST['semigallia_album_cover_id'])
        ? absint(wp_unslash($_POST['semigallia_album_cover_id']))
        : ($post_id ? semigallia_album_cover_id($post_id) : 0);
    if ($cover_id && !wp_attachment_is_image($cover_id)) {
        $cover_id = 0;
    }
    $photos = $nonce_ok ? semigallia_album_posted_photo_ids() : ($post_id ? semigallia_album_photo_ids($post_id) : array());
    $valid_photos = array();
    foreach ($photos as $photo_id) {
        if (wp_attachment_is_image($photo_id)) {
            $valid_photos[] = $photo_id;
        }
    }

    $notice = '';
    if ($title === '') {
        $notice = 'title';
    } elseif ($title_en === '') {
        $notice = 'title_en';
    } elseif (!preg_match('/^\d{4}$/', $year)) {
        $notice = 'year';
    } elseif ($cover_id <= 0) {
        $notice = 'cover';
    } elseif ($valid_photos === array()) {
        $notice = 'photos';
    }

    if ($notice !== '' && ($data['post_status'] ?? '') === 'publish') {
        $data['post_status'] = 'draft';
        if (get_current_user_id()) {
            set_transient('semigallia_album_notice_' . get_current_user_id(), $notice, 30);
        }
    }

    $published = $post_id && get_post_status($post_id) === 'publish';
    $year_for_slug = preg_match('/^\d{4}$/', $year) ? $year : '';
    $data['post_name'] = semigallia_album_next_slug($post_id, $title, $year_for_slug, $published);

    return $data;
}
add_filter('wp_insert_post_data', 'semigallia_album_require_complete', 10, 2);

/**
 * Optimize one saved gallery image and keep the existing admin notice pattern.
 */
function semigallia_album_optimize_image(int $attachment_id): void
{
    if ($attachment_id <= 0 || !wp_attachment_is_image($attachment_id)) {
        return;
    }

    semigallia_optimize_saved_image_or_notice($attachment_id);
}

/**
 * Save album fields. Media files are not deleted when a photo is removed.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Saved post.
 */
function semigallia_save_album(int $post_id, $post): void
{
    if (!$post instanceof WP_Post || $post->post_type !== SEMIGALLIA_ALBUM_TYPE) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!isset($_POST['semigallia_album_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['semigallia_album_nonce'])), 'semigallia_save_album')) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $title_en = isset($_POST['semigallia_album_title_en']) ? sanitize_text_field(wp_unslash($_POST['semigallia_album_title_en'])) : '';
    update_post_meta($post_id, '_semigallia_album_title_en', $title_en);

    $description_lv = isset($_POST['semigallia_album_description_lv']) ? sanitize_textarea_field(wp_unslash($_POST['semigallia_album_description_lv'])) : '';
    $description_en = isset($_POST['semigallia_album_description_en']) ? sanitize_textarea_field(wp_unslash($_POST['semigallia_album_description_en'])) : '';
    update_post_meta($post_id, '_semigallia_album_description_lv', $description_lv);
    update_post_meta($post_id, '_semigallia_album_description_en', $description_en);

    $photographer = isset($_POST['semigallia_album_photographer']) ? sanitize_text_field(wp_unslash($_POST['semigallia_album_photographer'])) : '';
    update_post_meta($post_id, '_semigallia_album_photographer', $photographer);

    $photographer_url = isset($_POST['semigallia_album_photographer_url'])
        ? semigallia_sponsor_sanitize_url(wp_unslash((string) $_POST['semigallia_album_photographer_url']))
        : '';
    update_post_meta($post_id, '_semigallia_album_photographer_url', $photographer_url);

    $year = isset($_POST['semigallia_album_year']) ? sanitize_text_field(wp_unslash($_POST['semigallia_album_year'])) : '';
    if (preg_match('/^\d{4}$/', $year)) {
        update_post_meta($post_id, '_semigallia_album_year', $year);
    } else {
        delete_post_meta($post_id, '_semigallia_album_year');
    }

    $existing_slug = semigallia_album_slug($post_id);
    $published = $post->post_status === 'publish';
    $slug = semigallia_album_next_slug($post_id, get_the_title($post_id), semigallia_album_year($post_id), $published);
    update_post_meta($post_id, '_semigallia_album_slug', $slug);
    if ($existing_slug !== '' && $existing_slug !== $slug) {
        add_post_meta($post_id, '_wp_old_slug', $existing_slug);
    }
    if ($post->post_name !== $slug) {
        global $wpdb;
        $wpdb->update(
            $wpdb->posts,
            array('post_name' => $slug),
            array('ID' => $post_id),
            array('%s'),
            array('%d')
        );
        clean_post_cache($post_id);
    }

    $cover_id = isset($_POST['semigallia_album_cover_id']) ? absint(wp_unslash($_POST['semigallia_album_cover_id'])) : 0;
    $previous_cover_id = (int) get_post_meta($post_id, '_semigallia_album_cover_id', true);
    $resolved_cover = semigallia_resolve_saved_image_id($cover_id, $previous_cover_id);
    $cover_id = $resolved_cover['id'];
    if ($resolved_cover['invalid']) {
        semigallia_store_unsupported_image_notice($cover_id);
    }
    update_post_meta($post_id, '_semigallia_album_cover_id', $cover_id);

    $banner_id = (int) get_post_meta($post_id, '_semigallia_album_banner_id', true);
    if (isset($_POST['semigallia_album_banner_id'])) {
        $resolved = semigallia_resolve_saved_image_id(absint(wp_unslash($_POST['semigallia_album_banner_id'])), $banner_id);
        $banner_id = $resolved['id'];
        if ($resolved['invalid']) {
            semigallia_store_unsupported_image_notice($banner_id);
        }
        update_post_meta($post_id, '_semigallia_album_banner_id', $banner_id);
    }

    if (isset($_POST['semigallia_crop']['desktop']) && is_array($_POST['semigallia_crop']['desktop'])) {
        $posted = wp_unslash($_POST['semigallia_crop']);
        $base = semigallia_banner_crop($posted['desktop']);
        update_post_meta($post_id, '_semigallia_album_cover_focal_x', $base['x']);
        update_post_meta($post_id, '_semigallia_album_cover_focal_y', $base['y']);
        unset($base['x'], $base['y']);
        $crops = array('desktop' => $base);
        foreach (array('tablet', 'mobile') as $device) {
            if (!empty($posted[$device]['override']) && is_array($posted[$device])) {
                $crops[$device] = semigallia_banner_crop($posted[$device]);
            }
        }
        update_post_meta($post_id, '_semigallia_banner_crops', $crops);
    }

    $photos = array();
    foreach (semigallia_album_posted_photo_ids() as $photo_id) {
        if (wp_attachment_is_image($photo_id)) {
            $photos[] = $photo_id;
        }
    }
    update_post_meta($post_id, '_semigallia_album_photos', $photos);
    foreach ($photos as $photo_id) {
        semigallia_gallery_photo_public_id($photo_id);
    }

    $posted_alts = isset($_POST['semigallia_album_photo_alt']) && is_array($_POST['semigallia_album_photo_alt'])
        ? wp_unslash($_POST['semigallia_album_photo_alt'])
        : array();
    foreach ($photos as $photo_id) {
        if (!current_user_can('edit_post', $photo_id)) {
            continue;
        }
        $raw_alt = $posted_alts[$photo_id] ?? $posted_alts[(string) $photo_id] ?? null;
        if (!is_string($raw_alt)) {
            continue;
        }
        update_post_meta($photo_id, '_wp_attachment_image_alt', sanitize_text_field($raw_alt));
    }

    $optimize_ids = $photos;
    if ($banner_id && wp_attachment_is_image($banner_id)) {
        $optimize_ids[] = $banner_id;
    }
    if ($cover_id) {
        $optimize_ids[] = $cover_id;
    }
    foreach (array_unique($optimize_ids) as $attachment_id) {
        semigallia_album_optimize_image((int) $attachment_id);
    }

    if (isset($_POST['semigallia_album_order'])) {
        global $wpdb;
        $order = (int) wp_unslash($_POST['semigallia_album_order']);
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
add_action('save_post', 'semigallia_save_album', 10, 2);

/**
 * Explain a rejected title, year, or photo list.
 */
function semigallia_album_admin_notice(): void
{
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->post_type !== SEMIGALLIA_ALBUM_TYPE) {
        return;
    }

    semigallia_render_image_admin_notice();

    $notice = get_transient('semigallia_album_notice_' . get_current_user_id());
    if (!is_string($notice) || $notice === '') {
        return;
    }
    delete_transient('semigallia_album_notice_' . get_current_user_id());

    $messages = array(
        'title' => 'Albuma nosaukums latviešu valodā ir obligāts. Ieraksts palika melnraksts.',
        'title_en' => 'Albuma nosaukums angļu valodā ir obligāts. Ieraksts palika melnraksts.',
        'year' => 'Gadam jābūt četriem cipariem. Ieraksts palika melnraksts.',
        'cover' => 'Publicētam albumam vajag vāka fotogrāfiju. Ieraksts palika melnraksts.',
        'photos' => 'Publicētam albumam vajag vismaz vienu derīgu fotogrāfiju. Ieraksts palika melnraksts.',
    );
    if (!isset($messages[$notice])) {
        return;
    }

    semigallia_render_admin_notice_message('error', $messages[$notice]);
}
add_action('admin_notices', 'semigallia_album_admin_notice');

/**
 * @param string[] $columns
 * @return string[]
 */
function semigallia_album_columns(array $columns): array
{
    $reordered = array();
    if (isset($columns['cb'])) {
        $reordered['cb'] = $columns['cb'];
    }
    $reordered['semigallia_cover'] = 'Vāks';
    $reordered['title'] = 'Albuma nosaukums';
    $reordered['semigallia_year'] = 'Gads';
    $reordered['semigallia_photos'] = 'Fotogrāfijas';
    $reordered['semigallia_order'] = 'Secība';
    $reordered['semigallia_publish'] = 'Publicēšana';

    return $reordered;
}
add_filter('manage_' . SEMIGALLIA_ALBUM_TYPE . '_posts_columns', 'semigallia_album_columns');

/**
 * @param string $column Column key.
 * @param int    $post_id Post ID.
 */
function semigallia_album_column(string $column, int $post_id): void
{
    if ($column === 'semigallia_cover') {
        $cover_id = semigallia_album_cover_id($post_id);
        if ($cover_id) {
            echo wp_get_attachment_image($cover_id, array(80, 60), false, array('style' => 'width:80px;height:60px;object-fit:cover'));
        } else {
            echo '<span aria-hidden="true">—</span><span class="screen-reader-text">Nav vāka</span>';
        }
        return;
    }
    if ($column === 'semigallia_year') {
        $year = semigallia_album_year($post_id);
        echo esc_html($year !== '' ? $year : '—');
        return;
    }
    if ($column === 'semigallia_photos') {
        echo esc_html((string) count(semigallia_album_photo_ids($post_id)));
        return;
    }
    if ($column === 'semigallia_order') {
        echo esc_html((string) (int) get_post_field('menu_order', $post_id));
        return;
    }
    if ($column === 'semigallia_publish') {
        echo esc_html(semigallia_admin_post_status_label(get_post_status($post_id)));
    }
}
add_action('manage_' . SEMIGALLIA_ALBUM_TYPE . '_posts_custom_column', 'semigallia_album_column', 10, 2);

/**
 * Sort the album list by the saved display order.
 *
 * @param WP_Query $query Current query.
 */
function semigallia_album_admin_order($query): void
{
    semigallia_order_admin_list_by_menu_order($query, SEMIGALLIA_ALBUM_TYPE);
}
add_action('pre_get_posts', 'semigallia_album_admin_order');

/**
 * Media picker and photo manager on the album screens.
 *
 * @param string $hook_suffix Current admin page.
 */
function semigallia_album_admin_assets(string $hook_suffix): void
{
    if (!semigallia_is_cpt_admin_screen($hook_suffix, SEMIGALLIA_ALBUM_TYPE)) {
        return;
    }

    semigallia_enqueue_admin_style();

    if (!in_array($hook_suffix, array('post.php', 'post-new.php'), true)) {
        return;
    }

    semigallia_enqueue_admin_script(true);
    wp_enqueue_script(
        'semigallia-gallery-admin',
        plugins_url('assets/gallery-admin.js', SEMIGALLIA_CORE_FILE),
        array('media-editor', 'semigallia-admin'),
        semigallia_plugin_asset_version('assets/gallery-admin.js'),
        true
    );
}
add_action('admin_enqueue_scripts', 'semigallia_album_admin_assets');
