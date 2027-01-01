<?php
/**
 * Homepage robots rules, virtual sitemap routes, and language sitemap entries.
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

    if (
        defined('SEMIGALLIA_ALBUM_TYPE')
        && is_singular(SEMIGALLIA_ALBUM_TYPE)
        && function_exists('semigallia_gallery_requested_photo_id')
        && function_exists('semigallia_album_photo_attachment_id')
    ) {
        $photo_id = semigallia_gallery_requested_photo_id();
        $album_id = (int) get_queried_object_id();
        if ($photo_id !== '' && $album_id > 0 && semigallia_album_photo_attachment_id($album_id, $photo_id) > 0) {
            $robots['noindex'] = true;
        }
    }

    return $robots;
}
add_filter('wp_robots', 'semigallia_seo_robots');

/**
 * WordPress 7.2 can send /?random to a random public post.
 * This site has no public posts, and Hello world is not club content.
 */
function semigallia_disable_random_content_redirects(): bool
{
    return false;
}
add_filter('wp_enable_random_content_redirect', 'semigallia_disable_random_content_redirects');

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

    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash((string) $_SERVER['REQUEST_URI']) : '/';
    $path = wp_parse_url($request_uri, PHP_URL_PATH);
    $path = is_string($path) ? trim(sanitize_text_field($path), '/') : '';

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
    static $ids = null;
    if (is_array($ids)) {
        return $ids;
    }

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
     * Both homepage languages, then published gallery albums in both languages.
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

            $urls = array(
                array('loc' => semigallia_seo_language_url('lv')),
                array('loc' => semigallia_seo_language_url('en')),
            );
            if (function_exists('semigallia_albums_for_front')) {
                foreach (semigallia_albums_for_front() as $album) {
                    if (!$album instanceof WP_Post) {
                        continue;
                    }
                    foreach (array('lv', 'en') as $language) {
                        $loc = semigallia_album_language_url($album->ID, $language);
                        if ($loc !== '') {
                            $urls[] = array('loc' => $loc);
                        }
                    }
                }
            }

            return $urls;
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
