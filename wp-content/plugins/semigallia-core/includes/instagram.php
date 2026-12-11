<?php
/**
 * Instagram section settings and the Smash Balloon feed.
 *
 * The plugin source is not modified. Account tokens stay in the Smash Balloon
 * tables inside the WordPress database, never in this repository.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Approved profile address used until an editor saves another Instagram URL.
 */
function semigallia_instagram_default_url(): string
{
    return 'https://www.instagram.com/rk_semigallia/';
}

/**
 * Accept only an https Instagram profile or post URL.
 */
function semigallia_instagram_valid_url(string $url): bool
{
    $url = esc_url_raw($url);
    $parts = wp_parse_url($url);
    if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https') {
        return false;
    }

    $host = strtolower((string) ($parts['host'] ?? ''));

    return $host === 'instagram.com' || $host === 'www.instagram.com';
}

/**
 * Stored Instagram settings. A missing group keeps the section visible.
 *
 * @return array{enabled: bool, url: string, feed_id: int}
 */
function semigallia_instagram_settings(): array
{
    $stored = get_option('semigallia_content');
    $group = is_array($stored) && isset($stored['instagram']) && is_array($stored['instagram']) ? $stored['instagram'] : array();
    $enabled = !array_key_exists('enabled', $group) || (string) $group['enabled'] !== '0';
    $url = isset($group['url']) && is_string($group['url']) ? $group['url'] : '';
    if (!semigallia_instagram_valid_url($url)) {
        $url = semigallia_instagram_default_url();
    }

    $feed_id = isset($group['feed_id']) ? absint($group['feed_id']) : 1;
    if ($feed_id < 1 || $feed_id > 50) {
        $feed_id = 1;
    }

    return array(
        'enabled' => $enabled,
        'url' => $url,
        'feed_id' => $feed_id,
    );
}

/**
 * Whether the public section and its menu item are shown.
 */
function semigallia_instagram_enabled(): bool
{
    return semigallia_instagram_settings()['enabled'];
}

/**
 * Hide the menu item while the section is switched off.
 *
 * @param WP_Post[] $items Menu items.
 * @return WP_Post[]
 */
function semigallia_hide_instagram_menu_item(array $items): array
{
    if (semigallia_instagram_enabled()) {
        return $items;
    }

    return array_values(
        array_filter(
            $items,
            static function ($item): bool {
                return !in_array('semigallia-nav-instagram', (array) $item->classes, true);
            }
        )
    );
}
add_filter('wp_nav_menu_objects', 'semigallia_hide_instagram_menu_item');

/**
 * Smash Balloon markup when a connected feed has posts.
 *
 * The free plugin's feed-builder shortcode accepts the feed id. Column counts,
 * the header, and the plugin buttons are not shortcode options on a new install,
 * so those are handled in the section stylesheet. An admin-only error is discarded.
 */
function semigallia_instagram_feed_html(): string
{
    if (!shortcode_exists('instagram-feed')) {
        return '';
    }

    $feed_id = semigallia_instagram_settings()['feed_id'];
    $html = do_shortcode('[instagram-feed feed="' . $feed_id . '"]');
    if (!is_string($html) || !str_contains($html, 'sbi_item')) {
        return '';
    }

    if (str_contains($html, 'sbi_mod_error')) {
        return '';
    }

    return $html;
}

/**
 * Six local stand-ins used only before an Instagram account is connected.
 *
 * @return array<int, array{src: string, alt: string}>
 */
function semigallia_instagram_placeholders(): array
{
    if (wp_get_environment_type() !== 'local') {
        return array();
    }

    $items = array();
    $theme_images = array(
        'hero.png',
        'brooch-v2.png',
        'brooch-texture.webp',
    );
    $index = 0;
    while (count($items) < 6) {
        $file = $theme_images[$index % count($theme_images)];
        $items[] = array(
            'src' => get_template_directory_uri() . '/assets/images/' . $file,
            'alt' => 'Semigallia',
        );
        $index++;
    }

    return $items;
}

/**
 * Instagram administration page.
 */
function semigallia_render_instagram_page(): void
{
    semigallia_require_cap('semigallia_edit_instagram');

    $settings = semigallia_instagram_settings();
    $plugin_active = shortcode_exists('instagram-feed');
    ?>
    <div class="wrap semigallia-admin">
        <h1>Instagram</h1>
        <p>Šeit varat mainīt Instagram sadaļas tekstus un norādīt, kura Smash Balloon plūsma tiek rādīta. Konta pieslēgšana un ierakstu skaits tiek pārvaldīti Smash Balloon iestatījumos, nevis šajā lapā.</p>
        <?php semigallia_admin_notices(); ?>
        <?php if (isset($_GET['semigallia_notice']) && sanitize_key(wp_unslash($_GET['semigallia_notice'])) === 'url') : ?>
            <div class="notice notice-error"><p>Profila adresei jābūt Instagram vietnes adresei, kas sākas ar https://www.instagram.com/.</p></div>
        <?php endif; ?>
        <?php if (!$plugin_active) : ?>
            <div class="notice notice-warning"><p>Smash Balloon Social Photo Feed spraudnis nav aktīvs. Publiskajā lapā sadaļas teksts un poga paliek, bet Instagram ieraksti netiek ielādēti.</p></div>
        <?php else : ?>
            <div class="notice notice-info"><p>Spraudnī izveidojiet plūsmu un ierakstu skaitu iestatiet uz 6. Pēc tam šeit ierakstiet tās identifikatoru. Ja konts vēl nav pieslēgts, lokālajā vidē redzami pagaidu attēli.</p></div>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_save_instagram', 'semigallia_instagram_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_save_instagram">
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">Sadaļas redzamība</th>
                    <td>
                        <input type="hidden" name="instagram[enabled]" value="0">
                        <label for="semigallia-instagram-enabled">
                            <input type="checkbox" name="instagram[enabled]" id="semigallia-instagram-enabled" value="1" <?php checked($settings['enabled']); ?>>
                            Rādīt Instagram sadaļu un tās izvēlnes saiti
                        </label>
                    </td>
                </tr>
                <?php foreach (array('lv' => 'Sadaļas virsraksts (LV)', 'en' => 'Sadaļas virsraksts (EN)') as $language => $label) : ?>
                    <tr>
                        <th scope="row"><label for="semigallia-instagram-title-<?php echo esc_attr($language); ?>"><?php echo esc_html($label); ?></label></th>
                        <td><input class="regular-text" type="text" name="instagram[title][<?php echo esc_attr($language); ?>]" id="semigallia-instagram-title-<?php echo esc_attr($language); ?>" value="<?php echo esc_attr(semigallia_admin_value('instagram', 'title', $language, 'instagram_title')); ?>"></td>
                    </tr>
                <?php endforeach; ?>
                <?php foreach (array('lv' => 'Apakšvirsraksts (LV)', 'en' => 'Apakšvirsraksts (EN)') as $language => $label) : ?>
                    <tr>
                        <th scope="row"><label for="semigallia-instagram-intro-<?php echo esc_attr($language); ?>"><?php echo esc_html($label); ?></label></th>
                        <td><textarea class="large-text" rows="3" name="instagram[intro][<?php echo esc_attr($language); ?>]" id="semigallia-instagram-intro-<?php echo esc_attr($language); ?>"><?php echo esc_textarea(semigallia_admin_value('instagram', 'intro', $language, 'instagram_intro')); ?></textarea></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <th scope="row"><label for="semigallia-instagram-url">Instagram profila adrese</label></th>
                    <td><input class="regular-text" type="url" name="instagram[url]" id="semigallia-instagram-url" value="<?php echo esc_attr($settings['url']); ?>"></td>
                </tr>
                <?php foreach (array('lv' => 'Pogas teksts (LV)', 'en' => 'Pogas teksts (EN)') as $language => $label) : ?>
                    <tr>
                        <th scope="row"><label for="semigallia-instagram-button-<?php echo esc_attr($language); ?>"><?php echo esc_html($label); ?></label></th>
                        <td><input class="regular-text" type="text" name="instagram[button][<?php echo esc_attr($language); ?>]" id="semigallia-instagram-button-<?php echo esc_attr($language); ?>" value="<?php echo esc_attr(semigallia_admin_value('instagram', 'button', $language, 'instagram_button')); ?>"></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <th scope="row"><label for="semigallia-instagram-feed">Plūsmas identifikators</label></th>
                    <td>
                        <input class="small-text" type="number" min="1" max="50" step="1" name="instagram[feed_id]" id="semigallia-instagram-feed" value="<?php echo esc_attr((string) $settings['feed_id']); ?>">
                        <p class="description">Atbilst Smash Balloon shortcode parametram <code>feed</code>, piemēram, 1. Ierakstu skaits jāiestata pašā plūsmā uz 6, lai tas nesakristu ar citu skaitu.</p>
                    </td>
                </tr>
            </table>
            <?php submit_button('Saglabāt Instagram sadaļu'); ?>
        </form>
    </div>
    <?php
}

/**
 * Save Instagram settings. Tokens and passwords are not accepted here.
 */
function semigallia_save_instagram(): void
{
    semigallia_require_cap('semigallia_edit_instagram');
    check_admin_referer('semigallia_save_instagram', 'semigallia_instagram_nonce');

    $posted = isset($_POST['instagram']) && is_array($_POST['instagram']) ? wp_unslash($_POST['instagram']) : array();
    $url = isset($posted['url']) ? esc_url_raw((string) $posted['url']) : '';
    if ($url !== '' && !semigallia_instagram_valid_url($url)) {
        wp_safe_redirect(
            add_query_arg(
                array(
                    'page' => 'semigallia-instagram',
                    'semigallia_notice' => 'url',
                ),
                admin_url('admin.php')
            )
        );
        exit;
    }

    $feed_id = isset($posted['feed_id']) ? absint($posted['feed_id']) : 1;
    if ($feed_id < 1 || $feed_id > 50) {
        $feed_id = 1;
    }

    semigallia_save_content_group(
        'instagram',
        array(
            'enabled' => isset($posted['enabled']) && (string) $posted['enabled'] === '1' ? '1' : '0',
            'title' => semigallia_posted_pair($posted, 'title', false),
            'intro' => semigallia_posted_pair($posted, 'intro', true),
            'button' => semigallia_posted_pair($posted, 'button', false),
            'url' => $url === '' ? semigallia_instagram_default_url() : $url,
            'feed_id' => (string) $feed_id,
        )
    );

    wp_safe_redirect(
        add_query_arg(
            array(
                'page' => 'semigallia-instagram',
                'semigallia_notice' => 'saved',
            ),
            admin_url('admin.php')
        )
    );
    exit;
}
add_action('admin_post_semigallia_save_instagram', 'semigallia_save_instagram');
