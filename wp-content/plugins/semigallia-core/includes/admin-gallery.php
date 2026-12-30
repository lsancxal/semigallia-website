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
    $slug = semigallia_album_slug($post->ID);
    $generated_slug = semigallia_album_generated_slug($post->post_status === 'auto-draft' ? '' : $post->post_title, $year);
    $slug_custom = (string) get_post_meta($post->ID, '_semigallia_album_slug_custom', true) === '1';
    $published = $post->post_status === 'publish';
    $cover_id = semigallia_album_cover_id($post->ID);
    $cover_preview = $cover_id ? wp_get_attachment_image_url($cover_id, 'semigallia-gallery-cover-480') : '';
    if ($cover_id && !$cover_preview) {
        $cover_preview = wp_get_attachment_image_url($cover_id, 'medium');
    }
    $photos = semigallia_album_photo_ids($post->ID);
    $order = (int) $post->menu_order;
    ?>
    <div class="semigallia-admin" data-semigallia-album data-slug-published="<?php echo $published ? '1' : '0'; ?>" data-slug-custom="<?php echo $slug_custom ? '1' : '0'; ?>" data-slug-generated="<?php echo esc_attr($generated_slug); ?>">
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
        <p>
            <label for="semigallia-album-slug"><strong>Adreses fragments</strong></label><br>
            <input type="text" class="regular-text" id="semigallia-album-slug" name="semigallia_album_slug" value="<?php echo esc_attr($slug !== '' ? $slug : $generated_slug); ?>" autocomplete="off" data-semigallia-album-slug>
        </p>
        <p class="description">Adreses fragments tiek automātiski veidots no albuma nosaukuma latviešu valodā un gada, piemēram, gudvanga2026.</p>
        <div data-semigallia-media data-semigallia-media-title="Izvēlieties albuma vāka fotogrāfiju" data-semigallia-media-button="Izmantot šo fotogrāfiju">
            <p>
                <label for="semigallia-album-cover"><strong>Vāka fotogrāfija</strong></label>
            </p>
            <input type="hidden" id="semigallia-album-cover" name="semigallia_album_cover_id" value="<?php echo esc_attr((string) $cover_id); ?>" data-semigallia-media-input>
            <p>
                <button type="button" class="button" data-semigallia-media-select>Izvēlēties vāka fotogrāfiju</button>
                <button type="button" class="button" data-semigallia-media-remove <?php echo $cover_id ? '' : 'hidden'; ?>>Noņemt vāka fotogrāfiju</button>
            </p>
            <p class="description">Vāka fotogrāfija ir obligāta, lai albumu publicētu. Vāka noņemšana failu no bibliotēkas neizdzēš.</p>
            <div class="semigallia-preview-frame semigallia-preview-frame--cover">
                <img alt="" <?php echo $cover_preview ? 'src="' . esc_url($cover_preview) . '"' : 'hidden'; ?> data-semigallia-media-preview>
            </div>
        </div>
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

    $posted_slug = $nonce_ok && isset($_POST['semigallia_album_slug'])
        ? semigallia_album_normalize_fragment(wp_unslash((string) $_POST['semigallia_album_slug']))
        : '';
    $existing_slug = $post_id ? semigallia_album_slug($post_id) : '';
    $published = $post_id && get_post_status($post_id) === 'publish';
    $year_for_slug = preg_match('/^\d{4}$/', $year) ? $year : '';
    $generated = semigallia_album_generated_slug($title, $year_for_slug);
    $custom = $post_id && (string) get_post_meta($post_id, '_semigallia_album_slug_custom', true) === '1';
    if ($published && $existing_slug !== '' && ($posted_slug === '' || $posted_slug === $existing_slug)) {
        $slug = $existing_slug;
    } elseif ($posted_slug !== '' && $posted_slug !== $generated) {
        $slug = $posted_slug;
    } elseif ($custom && $posted_slug !== '') {
        $slug = $posted_slug;
    } elseif ($generated !== '') {
        $slug = $generated;
    } elseif ($existing_slug !== '') {
        $slug = $existing_slug;
    } else {
        $slug = $posted_slug;
    }
    if ($slug !== '') {
        $data['post_name'] = $published && $slug === $existing_slug
            ? $existing_slug
            : semigallia_album_unique_slug($slug, $post_id);
    }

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

    $optimized = semigallia_optimize_saved_image($attachment_id, true);
    if ($optimized) {
        return;
    }

    $error = semigallia_image_error($attachment_id);
    semigallia_store_image_admin_notice(
        array_merge(
            $error,
            array(
                'kind' => 'optimize',
                'attachment_id' => $attachment_id,
                'fallback' => true,
            )
        )
    );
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

    $posted_slug = isset($_POST['semigallia_album_slug']) ? semigallia_album_normalize_fragment(wp_unslash((string) $_POST['semigallia_album_slug'])) : '';
    $existing_slug = semigallia_album_slug($post_id);
    $published = $post->post_status === 'publish';
    $generated = semigallia_album_generated_slug(get_the_title($post_id), semigallia_album_year($post_id));
    $custom = (string) get_post_meta($post_id, '_semigallia_album_slug_custom', true) === '1';
    if ($published && $existing_slug !== '' && ($posted_slug === '' || $posted_slug === $existing_slug)) {
        $slug = $existing_slug;
    } elseif ($posted_slug !== '' && $generated !== '' && $posted_slug !== $generated) {
        $slug = $posted_slug;
        $custom = true;
    } elseif ($custom && $posted_slug !== '') {
        $slug = $posted_slug;
    } elseif (!$published && $generated !== '') {
        $slug = $generated;
        $custom = false;
    } elseif ($posted_slug !== '') {
        $slug = $posted_slug;
    } elseif ($existing_slug !== '') {
        $slug = $existing_slug;
    } else {
        $slug = $generated !== '' ? $generated : 'albums';
    }
    if (!($published && $slug === $existing_slug)) {
        $slug = semigallia_album_unique_slug($slug !== '' ? $slug : 'albums', $post_id);
    }
    update_post_meta($post_id, '_semigallia_album_slug', $slug);
    update_post_meta($post_id, '_semigallia_album_slug_custom', $custom ? '1' : '0');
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
    if ($published || $existing_slug !== '') {
        update_post_meta($post_id, '_semigallia_album_slug_locked', '1');
    }

    $cover_id = isset($_POST['semigallia_album_cover_id']) ? absint(wp_unslash($_POST['semigallia_album_cover_id'])) : 0;
    $previous_cover_id = (int) get_post_meta($post_id, '_semigallia_album_cover_id', true);
    if ($cover_id && !wp_attachment_is_image($cover_id)) {
        $cover_id = $previous_cover_id && wp_attachment_is_image($previous_cover_id) ? $previous_cover_id : 0;
        semigallia_store_image_admin_notice(
            array(
                'kind' => 'upload',
                'code' => 'unsupported',
                'detail' => 'The selected file is not a valid image.',
                'previous_kept' => $cover_id > 0,
                'attachment_id' => $cover_id,
            )
        );
    }
    update_post_meta($post_id, '_semigallia_album_cover_id', $cover_id);

    $photos = array();
    foreach (semigallia_album_posted_photo_ids() as $photo_id) {
        if (wp_attachment_is_image($photo_id)) {
            $photos[] = $photo_id;
        }
    }
    update_post_meta($post_id, '_semigallia_album_photos', $photos);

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
        $status = get_post_status($post_id);
        $labels = array(
            'publish' => 'Publicēts',
            'draft' => 'Melnraksts',
            'pending' => 'Gaida pārskatu',
            'private' => 'Privāts',
            'trash' => 'Miskaste',
        );
        echo esc_html($labels[$status] ?? (is_string($status) ? $status : '—'));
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
    if (!is_admin() || !$query instanceof WP_Query || !$query->is_main_query()) {
        return;
    }

    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->post_type !== SEMIGALLIA_ALBUM_TYPE || $screen->base !== 'edit') {
        return;
    }

    if ($query->get('orderby')) {
        return;
    }

    $query->set('orderby', 'menu_order title');
    $query->set('order', 'ASC');
}
add_action('pre_get_posts', 'semigallia_album_admin_order');

/**
 * Media picker and photo manager on the album screens.
 *
 * @param string $hook_suffix Current admin page.
 */
function semigallia_album_admin_assets(string $hook_suffix): void
{
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== SEMIGALLIA_ALBUM_TYPE) {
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
    wp_enqueue_script(
        'semigallia-gallery-admin',
        plugins_url('assets/gallery-admin.js', SEMIGALLIA_CORE_FILE),
        array(),
        semigallia_plugin_asset_version('assets/gallery-admin.js'),
        true
    );
}
add_action('admin_enqueue_scripts', 'semigallia_album_admin_assets');
