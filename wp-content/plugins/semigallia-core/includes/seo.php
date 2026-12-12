<?php
/**
 * Homepage titles, descriptions, and sharing metadata.
 *
 * Latvian and English each have a stable address: /?lang=lv and /?lang=en.
 * The bare homepage follows the saved language cookie, so it is not a second canonical URL.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('WP_Sitemaps_Provider')) {
    $semigallia_sitemap_provider = ABSPATH . WPINC . '/sitemaps/class-wp-sitemaps-provider.php';
    if (is_readable($semigallia_sitemap_provider)) {
        require_once $semigallia_sitemap_provider;
    }
}

/**
 * Approved title and description for each language.
 *
 * @return array{title: array{lv: string, en: string}, description: array{lv: string, en: string}}
 */
function semigallia_seo_defaults(): array
{
    return array(
        'title' => array(
            'lv' => 'Semigallia – vēsturiskās rekonstrukcijas klubs',
            'en' => 'Semigallia – Historical Reenactment Club',
        ),
        'description' => array(
            'lv' => 'Semigallia ir vēsturiskās rekonstrukcijas klubs Latvijā, kas atdzīvina 13. gadsimta zemgaļu vēsturi, kultūru, amatniecību un dzīvesveidu.',
            'en' => 'Semigallia is a historical reenactment club in Latvia dedicated to recreating 13th-century Semigallian history, culture, crafts and everyday life.',
        ),
    );
}

/**
 * @return array<string, mixed>
 */
function semigallia_seo_option(): array
{
    $stored = get_option('semigallia_seo', array());

    return is_array($stored) ? $stored : array();
}

/**
 * Value shown in the administration field.
 */
function semigallia_seo_admin_text(string $field, string $language): string
{
    $defaults = semigallia_seo_defaults();
    $fallback = $defaults[$field][$language] ?? '';
    $stored = semigallia_seo_option();
    if (!isset($stored[$field]) || !is_array($stored[$field]) || !array_key_exists($language, $stored[$field])) {
        return $fallback;
    }

    $value = $stored[$field][$language];

    return is_string($value) ? $value : $fallback;
}

/**
 * Public title or description. An empty saved value uses the approved default.
 */
function semigallia_seo_text(string $field): string
{
    $language = function_exists('semigallia_current_language') && semigallia_current_language() === 'en' ? 'en' : 'lv';
    $value = trim(semigallia_seo_admin_text($field, $language));
    if ($value !== '') {
        return $value;
    }

    $defaults = semigallia_seo_defaults();

    return $defaults[$field][$language] ?? '';
}

/**
 * Stable homepage address for one language. Only the lang query is included.
 */
function semigallia_seo_language_url(string $language): string
{
    $language = $language === 'en' ? 'en' : 'lv';

    return add_query_arg('lang', $language, home_url('/'));
}

/**
 * Canonical address for the homepage currently being rendered.
 */
function semigallia_seo_canonical_url(): string
{
    $language = function_exists('semigallia_current_language') && semigallia_current_language() === 'en' ? 'en' : 'lv';

    return semigallia_seo_language_url($language);
}

/**
 * Selected sharing image, or 0 when the Hero photograph or logo should be used.
 */
function semigallia_seo_image_id(): int
{
    $stored = semigallia_seo_option();
    $image_id = isset($stored['image_id']) ? (int) $stored['image_id'] : 0;
    if ($image_id && wp_attachment_is_image($image_id)) {
        return $image_id;
    }

    return 0;
}

/**
 * Sharing image. A chosen image wins, then the Hero photograph, then the club logo.
 *
 * @return array{url: string, width: int, height: int}
 */
function semigallia_seo_image(): array
{
    $image_id = semigallia_seo_image_id();
    if ($image_id <= 0 && function_exists('semigallia_hero_image_id')) {
        $image_id = semigallia_hero_image_id();
    }

    if ($image_id > 0) {
        $source = wp_get_attachment_image_src($image_id, 'full');
        if (is_array($source) && is_string($source[0]) && $source[0] !== '') {
            return array(
                'url' => $source[0],
                'width' => (int) $source[1],
                'height' => (int) $source[2],
            );
        }
    }

    foreach (array('/assets/images/logo-320.webp', '/assets/images/logo-320.png', '/assets/images/logo.png') as $relative) {
        $path = get_theme_file_path($relative);
        if (!is_string($path) || !is_readable($path)) {
            continue;
        }
        $size = getimagesize($path);

        return array(
            'url' => get_theme_file_uri($relative),
            'width' => is_array($size) ? (int) $size[0] : 0,
            'height' => is_array($size) ? (int) $size[1] : 0,
        );
    }

    return array(
        'url' => '',
        'width' => 0,
        'height' => 0,
    );
}

/**
 * The homepage is the only page that receives these tags.
 */
function semigallia_seo_is_homepage(): bool
{
    return !is_admin() && is_front_page() && !is_404();
}

/**
 * Development and staging must not be indexed. Local and production stay unrestricted here.
 */
function semigallia_seo_environment_is_private(): bool
{
    return in_array(wp_get_environment_type(), array('development', 'staging'), true);
}

/**
 * @param array<string, string> $parts
 * @return array<string, string>
 */
function semigallia_seo_document_title(array $parts): array
{
    if (!semigallia_seo_is_homepage()) {
        return $parts;
    }

    $parts['title'] = semigallia_seo_text('title');
    $parts['tagline'] = '';
    $parts['site'] = '';

    return $parts;
}
add_filter('document_title_parts', 'semigallia_seo_document_title', 20);

/**
 * One title, one description, one canonical, and the sharing tags.
 */
function semigallia_seo_head(): void
{
    if (!semigallia_seo_is_homepage()) {
        return;
    }

    remove_action('wp_head', 'rel_canonical');

    $title = semigallia_seo_text('title');
    $description = semigallia_seo_text('description');
    $canonical = semigallia_seo_canonical_url();
    $language = function_exists('semigallia_current_language') && semigallia_current_language() === 'en' ? 'en' : 'lv';
    $locale = $language === 'en' ? 'en_US' : 'lv_LV';
    $alternate_locale = $language === 'en' ? 'lv_LV' : 'en_US';
    $image = semigallia_seo_image();

    echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
    echo '<link rel="canonical" href="' . esc_url($canonical) . '">' . "\n";
    foreach (array('lv', 'en') as $code) {
        echo '<link rel="alternate" hreflang="' . esc_attr($code) . '" href="' . esc_url(semigallia_seo_language_url($code)) . '">' . "\n";
    }
    echo '<link rel="alternate" hreflang="x-default" href="' . esc_url(semigallia_seo_language_url('lv')) . '">' . "\n";

    echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
    echo '<meta property="og:description" content="' . esc_attr($description) . '">' . "\n";
    echo '<meta property="og:url" content="' . esc_url($canonical) . '">' . "\n";
    echo '<meta property="og:type" content="website">' . "\n";
    echo '<meta property="og:site_name" content="Semigallia">' . "\n";
    echo '<meta property="og:locale" content="' . esc_attr($locale) . '">' . "\n";
    echo '<meta property="og:locale:alternate" content="' . esc_attr($alternate_locale) . '">' . "\n";
    if ($image['url'] !== '') {
        echo '<meta property="og:image" content="' . esc_url($image['url']) . '">' . "\n";
        if ($image['width'] > 0 && $image['height'] > 0) {
            echo '<meta property="og:image:width" content="' . esc_attr((string) $image['width']) . '">' . "\n";
            echo '<meta property="og:image:height" content="' . esc_attr((string) $image['height']) . '">' . "\n";
        }
    }

    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr($title) . '">' . "\n";
    echo '<meta name="twitter:description" content="' . esc_attr($description) . '">' . "\n";
    if ($image['url'] !== '') {
        echo '<meta name="twitter:image" content="' . esc_url($image['url']) . '">' . "\n";
    }

    $data = semigallia_seo_structured_data($title, $description, $canonical, $language, semigallia_seo_logo_url());
    echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
}
add_action('wp_head', 'semigallia_seo_head', 1);

/**
 * Club logo for structured data. The sharing image stays separate.
 */
function semigallia_seo_logo_url(): string
{
    foreach (array('assets/images/logo-320.webp', 'assets/images/logo-320.png', 'assets/images/logo.png') as $relative) {
        $path = get_theme_file_path($relative);
        if (!is_string($path) || !is_readable($path)) {
            continue;
        }

        return get_theme_file_uri($relative);
    }

    return '';
}

/**
 * Organization and WebSite data from the SEO text and the visible contacts.
 *
 * @param array{url: string, width: int, height: int} $image
 * @return array<string, mixed>
 */
function semigallia_seo_structured_data(string $title, string $description, string $canonical, string $language, string $logo_url): array
{
    $organization = array(
        '@type' => 'Organization',
        '@id' => $canonical . '#organization',
        'name' => 'Semigallia',
        'url' => $canonical,
        'description' => $description,
    );
    if ($logo_url !== '') {
        $organization['logo'] = $logo_url;
    }

    $same_as = array();
    if (function_exists('semigallia_contacts_items')) {
        foreach (semigallia_contacts_items() as $item) {
            if ($item['type'] === 'email') {
                $organization['email'] = $item['text'];
            } elseif ($item['type'] === 'phone') {
                $organization['telephone'] = $item['text'];
            } elseif ($item['external'] && $item['href'] !== '') {
                $same_as[] = $item['href'];
            }
        }
    }
    if ($same_as !== array()) {
        $organization['sameAs'] = $same_as;
    }

    return array(
        '@context' => 'https://schema.org',
        '@graph' => array(
            $organization,
            array(
                '@type' => 'WebSite',
                '@id' => $canonical . '#website',
                'url' => $canonical,
                'name' => $title,
                'description' => $description,
                'inLanguage' => $language,
                'publisher' => array(
                    '@id' => $canonical . '#organization',
                ),
            ),
        ),
    );
}

/**
 * Missing pages stay out of search results. Private environments do too.
 *
 * @param array<string, bool|string> $robots
 * @return array<string, bool|string>
 */
function semigallia_seo_robots(array $robots): array
{
    if (is_404() || is_page('sample-page') || is_single('hello-world') || semigallia_seo_environment_is_private()) {
        $robots['noindex'] = true;
        $robots['nofollow'] = true;
    }

    return $robots;
}
add_filter('wp_robots', 'semigallia_seo_robots');

/**
 * Keep the virtual robots.txt aligned with the environment.
 *
 * @param string $output
 * @param bool $public
 */
function semigallia_seo_robots_txt(string $output, bool $public): string
{
    if (semigallia_seo_environment_is_private()) {
        return "User-agent: *\nDisallow: /\n";
    }

    if (!$public) {
        return $output;
    }

    $sitemap = home_url('/wp-sitemap.xml');
    $output = preg_replace('/^Sitemap:.*$/m', '', $output);
    $output = is_string($output) ? rtrim($output) : '';

    return $output . "\n\nSitemap: " . $sitemap . "\n";
}

/**
 * Plain permalinks do not register robots.txt or sitemap paths.
 * Map those paths onto WordPress's own query variables so the native handlers still run.
 *
 * @param WP $wp
 */
function semigallia_seo_virtual_routes($wp): void
{
    if (!($wp instanceof WP)) {
        return;
    }

    $path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $path = is_string($path) ? trim($path, '/') : '';

    if ($path === 'robots.txt') {
        $wp->query_vars['robots'] = '1';
        return;
    }

    if ($path === 'wp-sitemap.xml') {
        $wp->query_vars['sitemap'] = 'index';
        return;
    }

    if ($path === 'wp-sitemap.xsl') {
        $wp->query_vars['sitemap-stylesheet'] = 'sitemap';
        return;
    }

    if ($path === 'wp-sitemap-index.xsl') {
        $wp->query_vars['sitemap-stylesheet'] = 'index';
        return;
    }

    if (preg_match('/^wp-sitemap-([a-z]+)-([a-z\d_-]+)-(\d+)\.xml$/', $path, $matches)) {
        $wp->query_vars['sitemap'] = $matches[1];
        $wp->query_vars['sitemap-subtype'] = $matches[2];
        $wp->query_vars['paged'] = $matches[3];
        return;
    }

    if (preg_match('/^wp-sitemap-([a-z]+)-(\d+)\.xml$/', $path, $matches)) {
        $wp->query_vars['sitemap'] = $matches[1];
        $wp->query_vars['paged'] = $matches[2];
    }
}
add_action('parse_request', 'semigallia_seo_virtual_routes');
add_filter('robots_txt', 'semigallia_seo_robots_txt', 10, 2);

/**
 * Author archives are not public club pages.
 *
 * @param WP_Sitemaps_Provider|false $provider
 * @return WP_Sitemaps_Provider|false
 */
function semigallia_seo_sitemap_provider($provider, string $name)
{
    if ($name === 'users') {
        return false;
    }

    return $provider;
}
add_filter('wp_sitemaps_add_provider', 'semigallia_seo_sitemap_provider', 10, 2);

/**
 * Default WordPress categories and tags are not club pages.
 *
 * @param array<string, WP_Taxonomy> $taxonomies
 * @return array<string, WP_Taxonomy>
 */
function semigallia_seo_sitemap_taxonomies(array $taxonomies): array
{
    unset($taxonomies['category'], $taxonomies['post_tag'], $taxonomies['post_format']);

    return $taxonomies;
}
add_filter('wp_sitemaps_taxonomies', 'semigallia_seo_sitemap_taxonomies');

/**
 * The front page address depends on the language cookie, so the sitemap lists the two explicit URLs instead.
 *
 * @param array<string, mixed> $args
 * @return array<string, mixed>
 */
function semigallia_seo_placeholder_ids(): array
{
    $ids = array();
    foreach (array('page' => 'sample-page', 'post' => 'hello-world') as $type => $slug) {
        $found = get_posts(array(
            'name' => $slug,
            'post_type' => $type,
            'post_status' => 'publish',
            'numberposts' => 1,
            'fields' => 'ids',
        ));
        foreach ($found as $id) {
            $ids[] = (int) $id;
        }
    }

    return $ids;
}

/**
 * @param array<string, mixed> $args
 * @return array<string, mixed>
 */
function semigallia_seo_sitemap_query_args(array $args, string $post_type): array
{
    $excluded = isset($args['post__not_in']) && is_array($args['post__not_in']) ? $args['post__not_in'] : array();
    if ($post_type === 'page') {
        $front = (int) get_option('page_on_front');
        if ($front > 0) {
            $excluded[] = $front;
        }
    }
    $args['post__not_in'] = array_merge($excluded, semigallia_seo_placeholder_ids());

    return $args;
}
add_filter('wp_sitemaps_posts_query_args', 'semigallia_seo_sitemap_query_args', 10, 2);

/**
 * The posts homepage address follows the language cookie, so it is not listed.
 * The two language addresses are published by the Semigallia provider instead.
 *
 * @param array<int, array<string, string>>|null $url_list
 * @return array<int, array<string, string>>|null
 */
function semigallia_seo_sitemap_pages($url_list, string $post_type, int $page_num)
{
    if ($url_list !== null || $post_type !== 'page' || get_option('show_on_front') !== 'posts') {
        return $url_list;
    }

    $excluded = semigallia_seo_placeholder_ids();
    $front = (int) get_option('page_on_front');
    if ($front > 0) {
        $excluded[] = $front;
    }

    $query = new WP_Query(array(
        'post_type' => 'page',
        'post_status' => 'publish',
        'orderby' => 'ID',
        'order' => 'ASC',
        'posts_per_page' => wp_sitemaps_get_max_urls('post'),
        'paged' => max(1, $page_num),
        'post__not_in' => $excluded,
        'no_found_rows' => true,
        'ignore_sticky_posts' => true,
        'update_post_term_cache' => false,
        'update_post_meta_cache' => false,
    ));

    $urls = array();
    foreach ($query->posts as $post) {
        if (!($post instanceof WP_Post)) {
            continue;
        }
        $urls[] = array(
            'loc' => get_permalink($post),
            'lastmod' => wp_date(DATE_W3C, strtotime($post->post_modified_gmt)),
        );
    }

    return $urls;
}
add_filter('wp_sitemaps_posts_pre_url_list', 'semigallia_seo_sitemap_pages', 10, 3);

/**
 * @param int|null $max
 */
function semigallia_seo_sitemap_page_count($max, string $post_type)
{
    if ($post_type !== 'page' || get_option('show_on_front') !== 'posts') {
        return $max;
    }

    $query = new WP_Query(array(
        'post_type' => 'page',
        'post_status' => 'publish',
        'posts_per_page' => 1,
        'fields' => 'ids',
        'post__not_in' => semigallia_seo_placeholder_ids(),
        'ignore_sticky_posts' => true,
    ));
    $count = (int) $query->found_posts;
    if ($count < 1) {
        return 0;
    }

    return (int) ceil($count / wp_sitemaps_get_max_urls('post'));
}
add_filter('wp_sitemaps_posts_pre_max_num_pages', 'semigallia_seo_sitemap_page_count', 10, 2);

/**
 * Keep sitemap addresses on the path form that robots.txt publishes.
 *
 * @param array<string, string> $entry
 * @return array<string, string>
 */
function semigallia_seo_sitemap_index_entry(array $entry): array
{
    if (!isset($entry['loc']) || !is_string($entry['loc'])) {
        return $entry;
    }

    $query = wp_parse_url($entry['loc'], PHP_URL_QUERY);
    if (!is_string($query) || $query === '') {
        return $entry;
    }

    parse_str($query, $args);
    if (!isset($args['sitemap']) || !is_string($args['sitemap']) || $args['sitemap'] === '' || $args['sitemap'] === 'index') {
        return $entry;
    }

    $parts = array($args['sitemap']);
    if (isset($args['sitemap-subtype']) && is_string($args['sitemap-subtype']) && $args['sitemap-subtype'] !== '') {
        $parts[] = $args['sitemap-subtype'];
    }
    if (isset($args['paged']) && (string) $args['paged'] !== '') {
        $parts[] = (string) $args['paged'];
    }
    $entry['loc'] = home_url('/wp-sitemap-' . implode('-', $parts) . '.xml');

    return $entry;
}
add_filter('wp_sitemaps_index_entry', 'semigallia_seo_sitemap_index_entry');

if (class_exists('WP_Sitemaps_Provider')) {
    /**
     * Both homepage languages, and no other addresses.
     */
    class Semigallia_Language_Sitemap_Provider extends WP_Sitemaps_Provider
    {
        public function __construct()
        {
            $this->name = 'semigallia';
            $this->object_type = 'homepage';
        }

        /**
         * @return array<int, array{loc: string}>
         */
        public function get_url_list($page_num, $object_subtype = '')
        {
            if ((int) $page_num !== 1) {
                return array();
            }

            return array(
                array('loc' => semigallia_seo_language_url('lv')),
                array('loc' => semigallia_seo_language_url('en')),
            );
        }

        /**
         * @return int
         */
        public function get_max_num_pages($object_subtype = '')
        {
            return 1;
        }
    }

    /**
     * @param WP_Sitemaps $sitemaps
     */
    function semigallia_seo_register_sitemap($sitemaps): void
    {
        if (!is_object($sitemaps) || !isset($sitemaps->registry)) {
            return;
        }

        $sitemaps->registry->add_provider('semigallia', new Semigallia_Language_Sitemap_Provider());
    }
    add_action('wp_sitemaps_init', 'semigallia_seo_register_sitemap');
}

/**
 * SEO administration screen.
 */
function semigallia_seo_admin_menu(): void
{
    add_submenu_page(
        'semigallia',
        'SEO iestatījumi',
        'SEO iestatījumi',
        'semigallia_edit_seo',
        'semigallia-seo',
        'semigallia_render_seo_page'
    );
}
add_action('admin_menu', 'semigallia_seo_admin_menu');

/**
 * SEO administration page.
 */
function semigallia_render_seo_page(): void
{
    semigallia_require_cap('semigallia_edit_seo');

    $image_id = semigallia_seo_image_id();
    $preview = $image_id ? wp_get_attachment_image_url($image_id, 'medium') : '';
    $fields = array(
        'title' => array('Lapas nosaukums', 'text', '50–60'),
        'description' => array('Meta apraksts', 'textarea', '120–160'),
    );
    ?>
    <div class="wrap semigallia-admin">
        <h1>SEO iestatījumi</h1>
        <p>Šeit varat mainīt sākumlapas nosaukumu un aprakstu latviešu un angļu valodā, kā arī attēlu, kas redzams, kad saiti dala sociālajos tīklos.</p>
        <?php semigallia_seo_admin_notices(); ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_save_seo', 'semigallia_seo_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_save_seo">
            <div class="semigallia-languages">
                <?php foreach (array('lv' => 'Latviešu valoda', 'en' => 'Angļu valoda') as $language => $heading) : ?>
                    <section class="semigallia-language">
                        <h2><?php echo esc_html($heading); ?></h2>
                        <table class="form-table" role="presentation">
                            <?php foreach ($fields as $name => $field) : ?>
                                <?php
                                $value = semigallia_seo_admin_text($name, $language);
                                $input_id = 'semigallia-seo-' . $name . '-' . $language;
                                $count_id = $input_id . '-count';
                                ?>
                                <tr>
                                    <th scope="row"><label for="<?php echo esc_attr($input_id); ?>"><?php echo esc_html($field[0]); ?></label></th>
                                    <td>
                                        <?php if ($field[1] === 'textarea') : ?>
                                            <textarea name="seo[<?php echo esc_attr($name); ?>][<?php echo esc_attr($language); ?>]" id="<?php echo esc_attr($input_id); ?>" rows="5" class="large-text" data-semigallia-count="<?php echo esc_attr($count_id); ?>"><?php echo esc_textarea($value); ?></textarea>
                                        <?php else : ?>
                                            <input type="text" name="seo[<?php echo esc_attr($name); ?>][<?php echo esc_attr($language); ?>]" id="<?php echo esc_attr($input_id); ?>" value="<?php echo esc_attr($value); ?>" class="regular-text" data-semigallia-count="<?php echo esc_attr($count_id); ?>">
                                        <?php endif; ?>
                                        <p class="description"><span id="<?php echo esc_attr($count_id); ?>">0</span> rakstzīmes. Ieteicamais garums: <?php echo esc_html($field[2]); ?>.</p>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    </section>
                <?php endforeach; ?>
            </div>

            <section class="semigallia-seo-share">
                <h2>Sociālo tīklu priekšskatījums</h2>
                <p class="description">Ieteicamais attēla izmērs ir 1200 × 630 pikseļi. Ja attēlu neizvēlaties, tiek izmantota Hero fotogrāfija. Ja tās nav, tiek izmantots kluba logo.</p>
                <input type="hidden" name="seo[image_id]" id="semigallia-seo-image" value="<?php echo esc_attr((string) $image_id); ?>">
                <p>
                    <button type="button" class="button semigallia-seo-select"><?php echo esc_html($image_id ? 'Nomainīt attēlu' : 'Izvēlēties attēlu'); ?></button>
                    <button type="button" class="button semigallia-seo-remove" <?php echo $image_id ? '' : 'hidden'; ?>>Noņemt attēlu</button>
                </p>
                <div class="semigallia-preview-frame semigallia-preview-frame--social">
                    <img id="semigallia-seo-preview" alt="" src="<?php echo esc_url($preview ? $preview : ''); ?>" <?php echo $preview ? '' : 'hidden'; ?>>
                </div>
            </section>
            <?php submit_button('Saglabāt SEO iestatījumus'); ?>
        </form>

        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_reset_seo', 'semigallia_seo_reset_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_reset_seo">
            <?php submit_button('Atjaunot noklusējuma vērtības', 'secondary'); ?>
        </form>
    </div>
    <?php
}

/**
 * Messages for the SEO screen only.
 */
function semigallia_seo_admin_notices(): void
{
    if (!isset($_GET['semigallia_notice'])) {
        return;
    }

    $notice = sanitize_key(wp_unslash($_GET['semigallia_notice']));
    if ($notice === 'saved') {
        echo '<div class="notice notice-success is-dismissible"><p>Izmaiņas ir saglabātas.</p></div>';
        return;
    }
    if ($notice === 'reset') {
        echo '<div class="notice notice-success is-dismissible"><p>Noklusējuma vērtības ir atjaunotas.</p></div>';
        return;
    }
    if ($notice === 'image') {
        echo '<div class="notice notice-error is-dismissible"><p>Izvēlētais fails nav derīgs attēls. Teksts ir saglabāts, bet attēls nav nomainīts.</p></div>';
    }
}

/**
 * Save titles, descriptions, and the sharing image.
 */
function semigallia_save_seo(): void
{
    semigallia_require_cap('semigallia_edit_seo');
    check_admin_referer('semigallia_save_seo', 'semigallia_seo_nonce');

    $posted = isset($_POST['seo']) && is_array($_POST['seo']) ? wp_unslash($_POST['seo']) : array();
    $previous = semigallia_seo_option();
    $image_id = isset($posted['image_id']) ? absint($posted['image_id']) : 0;
    $image_error = false;
    if ($image_id && !wp_attachment_is_image($image_id)) {
        $image_error = true;
        $image_id = isset($previous['image_id']) ? absint($previous['image_id']) : 0;
        if ($image_id && !wp_attachment_is_image($image_id)) {
            $image_id = 0;
        }
    }

    update_option(
        'semigallia_seo',
        array(
            'title' => semigallia_posted_pair($posted, 'title', false),
            'description' => semigallia_posted_pair($posted, 'description', true),
            'image_id' => $image_id,
        ),
        false
    );

    if ($image_id && function_exists('semigallia_optimize_attachment')) {
        delete_post_meta($image_id, '_semigallia_variants');
        try {
            semigallia_optimize_attachment($image_id);
        } catch (Throwable $error) {
            update_post_meta($image_id, '_semigallia_variants', SEMIGALLIA_IMAGE_VARIANT_VERSION);
        }
    }

    semigallia_seo_redirect($image_error ? 'image' : 'saved');
}
add_action('admin_post_semigallia_save_seo', 'semigallia_save_seo');

/**
 * Restore the approved text and remove the sharing image. Other settings stay unchanged.
 */
function semigallia_reset_seo(): void
{
    semigallia_require_cap('semigallia_edit_seo');
    check_admin_referer('semigallia_reset_seo', 'semigallia_seo_reset_nonce');

    delete_option('semigallia_seo');
    semigallia_seo_redirect('reset');
}
add_action('admin_post_semigallia_reset_seo', 'semigallia_reset_seo');

/**
 * Return to the SEO screen.
 */
function semigallia_seo_redirect(string $notice): void
{
    wp_safe_redirect(
        add_query_arg(
            array(
                'page' => 'semigallia-seo',
                'semigallia_notice' => $notice,
            ),
            admin_url('admin.php')
        )
    );
    exit;
}
