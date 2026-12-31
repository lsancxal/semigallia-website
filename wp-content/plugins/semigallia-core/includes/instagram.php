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
    $stored = semigallia_content_option();
    $group = is_array($stored) && isset($stored['instagram']) && is_array($stored['instagram']) ? $stored['instagram'] : array();
    $enabled = semigallia_section_enabled('instagram');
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
 * Smash Balloon markup when a connected feed has posts.
 *
 * The free plugin's feed-builder shortcode accepts the feed id. Column counts,
 * the header, and the plugin buttons are not shortcode options on a new install,
 * so those are handled in the section stylesheet. An admin-only error is discarded.
 */
function semigallia_instagram_feed_html(): string
{
    static $cached = null;
    if (is_string($cached)) {
        return $cached;
    }

    if (!shortcode_exists('instagram-feed')) {
        $cached = '';

        return $cached;
    }

    $feed_id = semigallia_instagram_settings()['feed_id'];
    $html = do_shortcode('[instagram-feed feed="' . $feed_id . '"]');
    if (!is_string($html) || !str_contains($html, 'sbi_item') || str_contains($html, 'sbi_mod_error')) {
        $cached = '';

        return $cached;
    }

    $cached = semigallia_instagram_ensure_image_dimensions($html);

    return $cached;
}

/**
 * Give Smash Balloon images explicit dimensions when the plugin omitted them.
 * External files keep the square tile ratio already used by the section CSS.
 */
function semigallia_instagram_ensure_image_dimensions(string $html): string
{
    if (!class_exists('WP_HTML_Tag_Processor')) {
        return $html;
    }

    $processor = new WP_HTML_Tag_Processor($html);
    while ($processor->next_tag('IMG')) {
        $width = $processor->get_attribute('width');
        $height = $processor->get_attribute('height');
        $has_dimensions = is_numeric($width) && (int) $width > 0 && is_numeric($height) && (int) $height > 0;
        if ($has_dimensions) {
            continue;
        }

        $src = $processor->get_attribute('src');
        $dimensions = is_string($src) ? semigallia_instagram_local_image_dimensions($src) : null;
        if ($dimensions !== null) {
            $processor->set_attribute('width', (string) $dimensions['width']);
            $processor->set_attribute('height', (string) $dimensions['height']);
            continue;
        }

        $style = $processor->get_attribute('style');
        $style = is_string($style) ? trim($style) : '';
        if (!str_contains($style, 'aspect-ratio')) {
            $processor->set_attribute('style', $style === '' ? 'aspect-ratio: 1 / 1' : rtrim($style, ';') . '; aspect-ratio: 1 / 1');
        }
    }

    return $processor->get_updated_html();
}

/**
 * Dimensions for a local Instagram cache file. External URLs return null.
 *
 * @return array{width: int, height: int}|null
 */
function semigallia_instagram_local_image_dimensions(string $src): ?array
{
    $path = wp_parse_url($src, PHP_URL_PATH);
    if (!is_string($path) || $path === '') {
        return null;
    }

    $uploads = wp_get_upload_dir();
    $baseurl = isset($uploads['baseurl']) ? (string) $uploads['baseurl'] : '';
    $basedir = isset($uploads['basedir']) ? (string) $uploads['basedir'] : '';
    $baseurl_path = $baseurl !== '' ? (string) wp_parse_url($baseurl, PHP_URL_PATH) : '';
    if ($basedir === '' || $baseurl_path === '' || !str_starts_with($path, $baseurl_path)) {
        return null;
    }

    $file = $basedir . substr($path, strlen($baseurl_path));
    if (!is_file($file)) {
        return null;
    }

    $info = wp_getimagesize($file);
    if (!is_array($info) || empty($info[0]) || empty($info[1])) {
        return null;
    }

    return array(
        'width' => (int) $info[0],
        'height' => (int) $info[1],
    );
}

/**
 * Six local stand-ins used only before an Instagram account is connected.
 *
 * @return array<int, array{src: string, alt: string, width: int, height: int}>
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
        'brooch-texture.png',
    );
    $index = 0;
    while (count($items) < 6) {
        $file = $theme_images[$index % count($theme_images)];
        $dimensions = function_exists('semigallia_theme_photo_dimensions')
            ? semigallia_theme_photo_dimensions($file)
            : null;
        $items[] = array(
            'src' => function_exists('semigallia_theme_photo_uri')
                ? semigallia_theme_photo_uri($file)
                : get_template_directory_uri() . '/assets/images/' . $file,
            'alt' => 'Semigallia',
            'width' => is_array($dimensions) ? $dimensions['width'] : 0,
            'height' => is_array($dimensions) ? $dimensions['height'] : 0,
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
        <?php
        semigallia_admin_notices(
            array(
                'url' => array('error', 'Profila adresei jābūt Instagram vietnes adresei, kas sākas ar https://www.instagram.com/.'),
            )
        );
        ?>
        <?php semigallia_render_section_visibility_form('instagram'); ?>
        <?php if (!$plugin_active) : ?>
            <div class="notice notice-warning"><p>Smash Balloon Social Photo Feed spraudnis nav aktīvs. Publiskajā lapā sadaļas teksts un poga paliek, bet Instagram ieraksti netiek ielādēti.</p></div>
        <?php else : ?>
            <div class="notice notice-info"><p>Spraudnī izveidojiet plūsmu un ierakstu skaitu iestatiet uz 6. Pēc tam šeit ierakstiet tās identifikatoru. Ja konts vēl nav pieslēgts, lokālajā vidē redzami pagaidu attēli.</p></div>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_save_instagram', 'semigallia_instagram_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_save_instagram">
            <?php
            semigallia_render_language_fields(
                'instagram',
                array(
                    'title' => array('Sadaļas virsraksts', 'text'),
                    'intro' => array('Apakšvirsraksts', 'textarea'),
                    'button' => array('Pogas teksts', 'text'),
                ),
                static function (string $name, string $language): string {
                    $keys = array(
                        'title' => 'instagram_title',
                        'intro' => 'instagram_intro',
                        'button' => 'instagram_button',
                    );

                    return semigallia_admin_value('instagram', $name, $language, $keys[$name]);
                },
                'semigallia-instagram'
            );
            ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="semigallia-instagram-url">Instagram profila adrese</label></th>
                    <td><input class="regular-text" type="url" name="instagram[url]" id="semigallia-instagram-url" value="<?php echo esc_attr($settings['url']); ?>"></td>
                </tr>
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
        semigallia_admin_redirect('semigallia-instagram', 'url');
    }

    $feed_id = isset($posted['feed_id']) ? absint($posted['feed_id']) : 1;
    if ($feed_id < 1 || $feed_id > 50) {
        $feed_id = 1;
    }

    semigallia_save_content_group(
        'instagram',
        semigallia_with_stored_enabled(
            'instagram',
            array(
                'title' => semigallia_posted_pair($posted, 'title', false),
                'intro' => semigallia_posted_pair($posted, 'intro', true),
                'button' => semigallia_posted_pair($posted, 'button', false),
                'url' => $url === '' ? semigallia_instagram_default_url() : $url,
                'feed_id' => (string) $feed_id,
            )
        )
    );

    semigallia_admin_redirect('semigallia-instagram', 'saved');
}
add_action('admin_post_semigallia_save_instagram', 'semigallia_save_instagram');
