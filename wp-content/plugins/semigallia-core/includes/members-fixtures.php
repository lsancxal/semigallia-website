<?php
/**
 * Local-only fictional members. This file is loaded only when WP_ENVIRONMENT_TYPE is local.
 */

if (!defined('ABSPATH')) {
    exit;
}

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
            <?php semigallia_render_admin_notice_message('success', 'Testa biedri ir izveidoti. Jau esošie testa ieraksti netika dublēti.'); ?>
        <?php elseif ($notice === 'removed') : ?>
            <?php semigallia_render_admin_notice_message('success', 'Testa biedri un viņu testa fotogrāfijas ir izdzēsti. Īstie biedri palika.'); ?>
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
