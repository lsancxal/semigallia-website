<?php
/**
 * Gallery albums: a public post type, stable /galerija/{slug}/ addresses,
 * and the published selection used by the homepage and album pages.
 *
 * Photo and cover files stay in the media library as attachment IDs.
 * Removing a photo or an album does not delete those files.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('semigallia_sanitize_image_crop')) {
    require_once __DIR__ . '/image-positioning.php';
}

const SEMIGALLIA_ALBUM_TYPE = 'semigallia_album';
const SEMIGALLIA_GALLERY_REWRITE_VERSION = '1';
const SEMIGALLIA_GALLERY_PHOTO_ID_META = '_semigallia_gallery_photo_id';
const SEMIGALLIA_GALLERY_PHOTO_ID_VERSION = '1';
const SEMIGALLIA_GALLERY_PHOTO_ID_LENGTH = 8;

/**
 * Register the album record. Public URLs use the galerija slug.
 */
function semigallia_register_album_type(): void
{
    register_post_type(
        SEMIGALLIA_ALBUM_TYPE,
        array(
            'labels' => array(
                'name' => 'Galerija',
                'singular_name' => 'Albums',
                'add_new' => 'Pievienot albumu',
                'add_new_item' => 'Pievienot albumu',
                'edit_item' => 'Labot albumu',
                'new_item' => 'Jauns albums',
                'view_item' => 'Skatīt albumu',
                'search_items' => 'Meklēt albumus',
                'not_found' => 'Albumu nav.',
                'not_found_in_trash' => 'Miskastē albumu nav.',
                'all_items' => 'Galerija',
                'menu_name' => 'Galerija',
                'item_published' => 'Albums ir publicēts.',
                'item_updated' => 'Albums ir saglabāts.',
            ),
            'public' => true,
            'publicly_queryable' => true,
            'exclude_from_search' => true,
            'show_ui' => true,
            'show_in_menu' => 'semigallia',
            'show_in_nav_menus' => false,
            'show_in_admin_bar' => false,
            'show_in_rest' => false,
            'has_archive' => false,
            'rewrite' => array(
                'slug' => 'galerija',
                'with_front' => false,
                'feeds' => false,
                'pages' => false,
            ),
            'query_var' => true,
            'supports' => array('title'),
            'capability_type' => array('semigallia_album', 'semigallia_albums'),
            'map_meta_cap' => true,
            'capabilities' => array(
                'create_posts' => 'create_semigallia_albums',
            ),
        )
    );
}
add_action('init', 'semigallia_register_album_type');

/**
 * Flush rewrite rules once after the album type is registered.
 */
function semigallia_gallery_maybe_flush_rewrites(): void
{
    if (get_option('semigallia_gallery_rewrite') === SEMIGALLIA_GALLERY_REWRITE_VERSION) {
        return;
    }

    flush_rewrite_rules(false);
    update_option('semigallia_gallery_rewrite', SEMIGALLIA_GALLERY_REWRITE_VERSION, false);
}
add_action('init', 'semigallia_gallery_maybe_flush_rewrites', 20);

/**
 * Query vars used when pretty permalinks are unavailable.
 *
 * @param string[] $vars
 * @return string[]
 */
function semigallia_gallery_query_vars(array $vars): array
{
    $vars[] = 'semigallia_album';
    $vars[] = 'photo';

    return $vars;
}
add_filter('query_vars', 'semigallia_gallery_query_vars');

/**
 * Path of the current request, without the site subdirectory.
 */
function semigallia_gallery_request_path(): string
{
    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash((string) $_SERVER['REQUEST_URI']) : '/';
    $path = wp_parse_url($request_uri, PHP_URL_PATH);
    $path = is_string($path) ? trim($path, '/') : '';
    $home_path = wp_parse_url(home_url('/'), PHP_URL_PATH);
    $home_path = is_string($home_path) ? trim($home_path, '/') : '';
    if ($home_path !== '' && str_starts_with($path, $home_path . '/')) {
        $path = substr($path, strlen($home_path) + 1);
    } elseif ($home_path !== '' && $path === $home_path) {
        $path = '';
    }

    return $path;
}

/**
 * Album slug from /galerija/{slug}/, or an empty string.
 */
function semigallia_gallery_requested_slug(): string
{
    $path = semigallia_gallery_request_path();
    if (!preg_match('#^galerija/([^/]+)/?$#', $path, $matches)) {
        return '';
    }

    return sanitize_title(rawurldecode($matches[1]));
}

/**
 * Map /galerija/{slug}/ onto the album query when rewrite rules did not.
 *
 * @param WP $wp
 */
function semigallia_gallery_parse_request($wp): void
{
    if (!($wp instanceof WP)) {
        return;
    }

    $slug = semigallia_gallery_requested_slug();
    if ($slug === '') {
        return;
    }

    $wp->query_vars['semigallia_album'] = $slug;
    $wp->query_vars['post_type'] = SEMIGALLIA_ALBUM_TYPE;
    $wp->query_vars['name'] = $slug;
    unset($wp->query_vars['pagename'], $wp->query_vars['page_id'], $wp->query_vars['error']);
}
add_action('parse_request', 'semigallia_gallery_parse_request', 1);

/**
 * Keep unpublished and incomplete albums off the public site.
 */
function semigallia_gallery_guard_public_album(): void
{
    if (is_admin() || !is_singular(SEMIGALLIA_ALBUM_TYPE)) {
        return;
    }

    $post = get_queried_object();
    if (!$post instanceof WP_Post) {
        return;
    }

    $can_preview = current_user_can('edit_post', $post->ID);
    if ($can_preview && $post->post_status !== 'publish') {
        return;
    }

    if ($post->post_status === 'publish' && semigallia_album_is_complete($post->ID) && semigallia_gallery_visible()) {
        return;
    }

    global $wp_query;
    $wp_query->set_404();
    status_header(404);
    nocache_headers();
}
add_action('template_redirect', 'semigallia_gallery_guard_public_album', 0);

/**
 * Public album address. The slug stays stable after the first save.
 */
function semigallia_album_url(int $post_id): string
{
    $slug = semigallia_album_slug($post_id);
    if ($slug === '') {
        return '';
    }

    return home_url('/galerija/' . $slug . '/');
}

/**
 * Permalink used by WordPress for a published album.
 *
 * @param string  $permalink Existing permalink.
 * @param WP_Post $post      Post.
 */
function semigallia_album_permalink(string $permalink, $post): string
{
    if (!$post instanceof WP_Post || $post->post_type !== SEMIGALLIA_ALBUM_TYPE) {
        return $permalink;
    }

    $url = semigallia_album_url($post->ID);

    return $url !== '' ? $url : $permalink;
}
add_filter('post_type_link', 'semigallia_album_permalink', 10, 2);

/**
 * Stored slug, falling back to the WordPress post name.
 */
function semigallia_album_slug(int $post_id): string
{
    $stored = get_post_meta($post_id, '_semigallia_album_slug', true);
    if (is_string($stored) && $stored !== '') {
        return sanitize_title($stored);
    }

    $post = get_post($post_id);
    if ($post instanceof WP_Post && $post->post_name !== '') {
        return $post->post_name;
    }

    return '';
}

/**
 * Normalize a URL fragment: lowercase, transliterate, remove spaces and punctuation.
 */
function semigallia_album_normalize_fragment(string $value): string
{
    $value = remove_accents($value);
    $value = strtolower($value);
    $value = preg_replace('/[^a-z0-9]+/', '', $value);

    return is_string($value) ? $value : '';
}

/**
 * Suggested fragment from the Latvian title and year, for example gudvanga2026.
 */
function semigallia_album_generated_slug(string $title, string $year): string
{
    $base = semigallia_album_normalize_fragment($title);
    $year = preg_match('/^\d{4}$/', $year) ? $year : '';
    if ($base === '' && $year === '') {
        return '';
    }

    return $base . $year;
}

/**
 * Next stored slug. Unpublished albums follow the Latvian title and year.
 * Published albums keep the slug already saved.
 */
function semigallia_album_next_slug(int $post_id, string $title, string $year, bool $published): string
{
    $existing = $post_id > 0 ? semigallia_album_slug($post_id) : '';
    if ($published && $existing !== '') {
        return $existing;
    }

    $generated = semigallia_album_generated_slug($title, $year);
    $slug = $generated !== '' ? $generated : ($existing !== '' ? $existing : 'albums');

    return semigallia_album_unique_slug($slug, $post_id);
}

/**
 * Unique album slug through WordPress, without a custom suffix scheme.
 */
function semigallia_album_unique_slug(string $slug, int $post_id): string
{
    $slug = semigallia_album_normalize_fragment($slug);
    if ($slug === '') {
        $slug = 'albums';
    }

    $post = $post_id > 0 ? get_post($post_id) : null;
    $status = $post instanceof WP_Post ? $post->post_status : 'draft';

    return wp_unique_post_slug($slug, $post_id, $status, SEMIGALLIA_ALBUM_TYPE, 0);
}

/**
 * Valid image attachment IDs stored on the album, in display order.
 *
 * @return int[]
 */
function semigallia_album_photo_ids(int $post_id): array
{
    $stored = get_post_meta($post_id, '_semigallia_album_photos', true);
    if (!is_array($stored)) {
        return array();
    }

    $candidate_ids = array();
    foreach ($stored as $photo_id) {
        $photo_id = (int) $photo_id;
        if ($photo_id > 0 && !in_array($photo_id, $candidate_ids, true)) {
            $candidate_ids[] = $photo_id;
        }
    }
    if ($candidate_ids !== array() && function_exists('_prime_post_caches')) {
        _prime_post_caches($candidate_ids, false, true);
    }

    $ids = array();
    foreach ($candidate_ids as $photo_id) {
        if (wp_attachment_is_image($photo_id)) {
            $ids[] = $photo_id;
        }
    }

    return $ids;
}

/**
 * Whether a public photograph identifier uses the required alphabet and length.
 *
 * @param mixed $value Candidate identifier.
 */
function semigallia_gallery_photo_id_is_valid($value): bool
{
    return is_string($value) && preg_match('/^[a-z0-9]{' . SEMIGALLIA_GALLERY_PHOTO_ID_LENGTH . '}$/', $value) === 1;
}

/**
 * Sanitize a requested photograph identifier. Invalid values become an empty string.
 *
 * @param mixed $value Raw query or stored value.
 */
function semigallia_gallery_sanitize_photo_id($value): string
{
    if (!is_string($value) && !is_int($value)) {
        return '';
    }

    $value = strtolower(trim((string) $value));

    return semigallia_gallery_photo_id_is_valid($value) ? $value : '';
}

/**
 * Photograph identifier named by this request, or an empty string.
 */
function semigallia_gallery_requested_photo_id(): string
{
    if (!isset($_GET['photo']) || is_array($_GET['photo'])) {
        return '';
    }

    $raw = function_exists('wp_unslash') ? wp_unslash((string) $_GET['photo']) : (string) $_GET['photo'];

    return semigallia_gallery_sanitize_photo_id($raw);
}

/**
 * Eight-character lowercase identifier from ASCII letters and digits.
 */
function semigallia_gallery_random_photo_id(): string
{
    $alphabet = 'abcdefghijklmnopqrstuvwxyz0123456789';
    $max = strlen($alphabet) - 1;
    $id = '';
    for ($index = 0; $index < SEMIGALLIA_GALLERY_PHOTO_ID_LENGTH; $index++) {
        $id .= $alphabet[random_int(0, $max)];
    }

    return $id;
}

/**
 * Unused photograph identifier. Collisions regenerate until a free value is found.
 *
 * @param array<string, true> $taken Identifiers already used in the gallery.
 */
function semigallia_gallery_new_photo_id(array $taken = array()): string
{
    for ($attempt = 0; $attempt < 32; $attempt++) {
        $id = semigallia_gallery_random_photo_id();
        if (!isset($taken[$id]) && !semigallia_gallery_photo_id_in_use($id)) {
            return $id;
        }
    }

    return '';
}

/**
 * Whether another attachment already stores this public photograph identifier.
 */
function semigallia_gallery_photo_id_in_use(string $photo_id, int $attachment_id = 0): bool
{
    if (!semigallia_gallery_photo_id_is_valid($photo_id) || !function_exists('get_posts')) {
        return false;
    }

    $matches = get_posts(
        array(
            'post_type' => 'attachment',
            'post_status' => 'inherit',
            'posts_per_page' => 2,
            'fields' => 'ids',
            'no_found_rows' => true,
            'meta_key' => SEMIGALLIA_GALLERY_PHOTO_ID_META,
            'meta_value' => $photo_id,
        )
    );

    foreach ($matches as $match_id) {
        if ((int) $match_id !== $attachment_id) {
            return true;
        }
    }

    return false;
}

/**
 * Stored public identifier for one attachment, or an empty string.
 */
function semigallia_gallery_stored_photo_id(int $attachment_id): string
{
    if ($attachment_id <= 0 || !function_exists('get_post_meta')) {
        return '';
    }

    return semigallia_gallery_sanitize_photo_id(get_post_meta($attachment_id, SEMIGALLIA_GALLERY_PHOTO_ID_META, true));
}

/**
 * Public identifier for a gallery photograph. Existing valid identifiers stay unchanged.
 */
function semigallia_gallery_photo_public_id(int $attachment_id, bool $assign = true): string
{
    if ($attachment_id <= 0) {
        return '';
    }

    $stored = semigallia_gallery_stored_photo_id($attachment_id);
    if ($stored !== '' && !semigallia_gallery_photo_id_in_use($stored, $attachment_id)) {
        return $stored;
    }

    if (!$assign) {
        return '';
    }

    return semigallia_gallery_assign_photo_id($attachment_id);
}

/**
 * Persist a unique public identifier. A valid unique identifier is never replaced.
 */
function semigallia_gallery_assign_photo_id(int $attachment_id): string
{
    if ($attachment_id <= 0 || !function_exists('wp_attachment_is_image') || !wp_attachment_is_image($attachment_id)) {
        return '';
    }

    $stored = semigallia_gallery_stored_photo_id($attachment_id);
    if ($stored !== '' && !semigallia_gallery_photo_id_in_use($stored, $attachment_id)) {
        return $stored;
    }

    $photo_id = semigallia_gallery_new_photo_id();
    if ($photo_id === '') {
        return '';
    }

    update_post_meta($attachment_id, SEMIGALLIA_GALLERY_PHOTO_ID_META, $photo_id);

    return $photo_id;
}

/**
 * Assign identifiers to every photograph currently stored on gallery albums.
 * Existing unique identifiers stay unchanged, so the migration is idempotent.
 */
function semigallia_gallery_assign_missing_photo_ids(): void
{
    if (!function_exists('get_posts')) {
        return;
    }

    $albums = get_posts(
        array(
            'post_type' => SEMIGALLIA_ALBUM_TYPE,
            'post_status' => 'any',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'no_found_rows' => true,
        )
    );

    $seen = array();
    foreach ($albums as $album_id) {
        foreach (semigallia_album_photo_ids((int) $album_id) as $attachment_id) {
            $stored = semigallia_gallery_stored_photo_id($attachment_id);
            if ($stored !== '' && !isset($seen[$stored]) && !semigallia_gallery_photo_id_in_use($stored, $attachment_id)) {
                $seen[$stored] = $attachment_id;
                continue;
            }

            $assigned = semigallia_gallery_assign_photo_id($attachment_id);
            if ($assigned !== '') {
                $seen[$assigned] = $attachment_id;
            }
        }
    }
}

/**
 * Assign photograph identifiers once, then keep later requests on the stored values.
 */
function semigallia_gallery_maybe_assign_photo_ids(): void
{
    if (get_option('semigallia_gallery_photo_ids') === SEMIGALLIA_GALLERY_PHOTO_ID_VERSION) {
        return;
    }

    semigallia_gallery_assign_missing_photo_ids();
    update_option('semigallia_gallery_photo_ids', SEMIGALLIA_GALLERY_PHOTO_ID_VERSION, false);
}
add_action('init', 'semigallia_gallery_maybe_assign_photo_ids', 21);

/**
 * Valid photograph attachment named by this album request, or 0.
 * Invalid or foreign identifiers stay unused so the album page can load normally.
 */
function semigallia_album_requested_photo_attachment_id(int $album_id): int
{
    $photo_id = semigallia_gallery_requested_photo_id();
    if ($album_id <= 0 || $photo_id === '') {
        return 0;
    }

    return semigallia_album_photo_attachment_id($album_id, $photo_id);
}

/**
 * Album photograph that matches a public identifier, or 0.
 */
function semigallia_album_photo_attachment_id(int $album_id, string $photo_id): int
{
    $photo_id = semigallia_gallery_sanitize_photo_id($photo_id);
    if ($album_id <= 0 || $photo_id === '') {
        return 0;
    }

    foreach (semigallia_album_photo_ids($album_id) as $attachment_id) {
        if (semigallia_gallery_photo_public_id($attachment_id) === $photo_id) {
            return $attachment_id;
        }
    }

    return 0;
}

/**
 * Current album request URL. Other query arguments stay; the photo argument is optional.
 */
function semigallia_gallery_album_request_url(int $album_id, string $photo_id = ''): string
{
    $url = semigallia_album_url($album_id);
    if ($url === '') {
        return '';
    }

    $query = array();
    foreach ($_GET as $key => $value) {
        if (!is_string($key) || $key === 'photo' || is_array($value)) {
            continue;
        }
        $query[$key] = sanitize_text_field(wp_unslash((string) $value));
    }

    $photo_id = semigallia_gallery_sanitize_photo_id($photo_id);
    if ($photo_id !== '') {
        $query['photo'] = $photo_id;
    }

    return $query === array() ? $url : add_query_arg($query, $url);
}

/**
 * Keep a valid photograph query on a public album. Invalid identifiers return to the album URL.
 */
function semigallia_gallery_normalize_photo_query(): void
{
    if (is_admin() || !is_singular(SEMIGALLIA_ALBUM_TYPE) || is_404() || !isset($_GET['photo'])) {
        return;
    }

    $album_id = (int) get_queried_object_id();
    if ($album_id <= 0) {
        return;
    }

    $requested = semigallia_gallery_requested_photo_id();
    $raw = is_array($_GET['photo']) ? '' : (string) wp_unslash($_GET['photo']);
    $belongs = $requested !== '' && semigallia_album_photo_attachment_id($album_id, $requested) > 0;
    if ($belongs && $raw === $requested) {
        return;
    }

    $url = semigallia_gallery_album_request_url($album_id, $belongs ? $requested : '');
    if ($url === '') {
        return;
    }

    wp_safe_redirect($url, 302);
    exit;
}
add_action('template_redirect', 'semigallia_gallery_normalize_photo_query', 1);

/**
 * Keep a photograph query when WordPress rebuilds a canonical album URL.
 *
 * @param string $redirect_url  Canonical redirect target.
 * @param string $requested_url Original request URL.
 */
function semigallia_gallery_keep_photo_query_on_canonical(string $redirect_url, string $requested_url): string
{
    if ($redirect_url === '' || !is_singular(SEMIGALLIA_ALBUM_TYPE)) {
        return $redirect_url;
    }

    $photo_id = semigallia_gallery_requested_photo_id();
    if ($photo_id === '') {
        return $redirect_url;
    }

    return add_query_arg('photo', $photo_id, $redirect_url);
}
add_filter('redirect_canonical', 'semigallia_gallery_keep_photo_query_on_canonical', 10, 2);

/**
 * Stored cover attachment, or 0 when none is a valid image.
 */
function semigallia_album_cover_id(int $post_id): int
{
    $cover_id = (int) get_post_meta($post_id, '_semigallia_album_cover_id', true);
    if ($cover_id > 0 && wp_attachment_is_image($cover_id)) {
        return $cover_id;
    }

    return 0;
}

/**
 * Album-page banner photograph. The cover is the only source.
 */
function semigallia_album_banner_id(int $post_id): int
{
    return semigallia_album_cover_id($post_id);
}

/**
 * Missing device overrides inherit the original, shared focal point.
 *
 * @return array<string, array{fit: string, x: int, y: int, zoom: int}>
 */
function semigallia_album_banner_crops(int $post_id): array
{
    [$x, $y] = semigallia_album_cover_focal($post_id);
    $saved = get_post_meta($post_id, '_semigallia_banner_crops', true);
    $saved = is_array($saved) ? $saved : array();
    $desktop = semigallia_sanitize_image_crop(
        compact('x', 'y') + (array) ($saved['desktop'] ?? array()),
        semigallia_image_crop_defaults('album')
    );

    return semigallia_image_device_crops($saved, $desktop);
}

/**
 * Initial album-grid batch: three rows of the current column count.
 */
function semigallia_album_grid_rows(): int
{
    return 3;
}

/**
 * Photograph counts for the mobile, tablet, and desktop first batches.
 *
 * @return array{mobile: int, tablet: int, desktop: int}
 */
function semigallia_album_grid_batch_sizes(): array
{
    $rows = semigallia_album_grid_rows();

    return array(
        'mobile' => 2 * $rows,
        'tablet' => 3 * $rows,
        'desktop' => 4 * $rows,
    );
}

/**
 * Whether this attachment is stored as an album cover.
 */
function semigallia_is_album_cover_image(int $attachment_id): bool
{
    if ($attachment_id <= 0) {
        return false;
    }

    static $ids = null;
    if (!is_array($ids)) {
        $ids = array();
        $albums = get_posts(
            array(
                'post_type' => SEMIGALLIA_ALBUM_TYPE,
                'post_status' => 'any',
                'posts_per_page' => -1,
                'fields' => 'ids',
                'no_found_rows' => true,
            )
        );
        foreach ($albums as $album_id) {
            $cover_id = (int) get_post_meta((int) $album_id, '_semigallia_album_cover_id', true);
            if ($cover_id > 0) {
                $ids[$cover_id] = true;
            }
        }
    }

    return isset($ids[$attachment_id]);
}

/**
 * Album cover crop focus, in percentages. Missing values stay centered.
 *
 * @return array{0: int, 1: int}
 */
function semigallia_album_cover_focal(int $post_id): array
{
    $horizontal = metadata_exists('post', $post_id, '_semigallia_album_cover_focal_x')
        ? semigallia_sanitize_hero_focal_value(get_post_meta($post_id, '_semigallia_album_cover_focal_x', true), 50)
        : 50;
    $vertical = metadata_exists('post', $post_id, '_semigallia_album_cover_focal_y')
        ? semigallia_sanitize_hero_focal_value(get_post_meta($post_id, '_semigallia_album_cover_focal_y', true), 50)
        : 50;

    return array($horizontal, $vertical);
}

/**
 * Format a four-digit year for the active language.
 */
function semigallia_gallery_format_year(string $year): string
{
    if (!preg_match('/^\d{4}$/', $year)) {
        return '';
    }

    return semigallia_current_language() === 'en' ? $year : $year . '. gads';
}

/**
 * Public year label. Latvian uses “2026. gads”; English uses “2026”.
 */
function semigallia_album_year_label(int $post_id): string
{
    return semigallia_gallery_format_year(semigallia_album_year($post_id));
}

/**
 * Four-digit year, or an empty string.
 */
function semigallia_album_year(int $post_id): string
{
    $year = get_post_meta($post_id, '_semigallia_album_year', true);
    if (!is_string($year) && !is_int($year)) {
        return '';
    }

    $year = (string) $year;

    return preg_match('/^\d{4}$/', $year) ? $year : '';
}

/**
 * Stored English album title, or an empty string.
 */
function semigallia_album_title_en(int $post_id): string
{
    $english = get_post_meta($post_id, '_semigallia_album_title_en', true);

    return is_string($english) ? trim($english) : '';
}

/**
 * Album title for the active language. English falls back to Latvian.
 */
function semigallia_album_title(int $post_id): string
{
    $latvian = trim(wp_strip_all_tags(get_the_title($post_id)));
    $english = semigallia_album_title_en($post_id);

    return semigallia_preferred_language_text($latvian, $english);
}

/**
 * Optional photographer credit, or an empty string.
 */
function semigallia_album_photographer(int $post_id): string
{
    $photographer = get_post_meta($post_id, '_semigallia_album_photographer', true);

    return is_string($photographer) ? trim($photographer) : '';
}

/**
 * Optional photographer URL. Only http and https addresses are kept.
 */
function semigallia_album_photographer_url(int $post_id): string
{
    $url = get_post_meta($post_id, '_semigallia_album_photographer_url', true);
    if (!is_string($url) || $url === '') {
        return '';
    }

    return function_exists('semigallia_sponsor_sanitize_url')
        ? semigallia_sponsor_sanitize_url($url)
        : '';
}

/**
 * Photographer credit. A missing name hides the credit. A valid URL links the name only.
 */
function semigallia_album_photographer_html(int $post_id): string
{
    $name = semigallia_album_photographer($post_id);
    if ($name === '') {
        return '';
    }

    $label = semigallia_content('gallery_photographer');
    $url = semigallia_album_photographer_url($post_id);
    $name_html = esc_html($name);
    if ($url !== '') {
        $name_html = '<a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer">' . $name_html . '</a>';
    }

    return esc_html($label) . ': ' . $name_html;
}

/**
 * Optional album description for the active language.
 */
function semigallia_album_description(int $post_id): string
{
    $language = semigallia_current_language() === 'en' ? 'en' : 'lv';
    $description = get_post_meta($post_id, '_semigallia_album_description_' . $language, true);

    return is_string($description) ? trim($description) : '';
}

/**
 * A published album needs both titles, a year, a cover, a stable slug, and one photo.
 */
function semigallia_album_is_complete(int $post_id): bool
{
    $title = trim(wp_strip_all_tags(get_the_title($post_id)));

    return $title !== ''
        && semigallia_album_title_en($post_id) !== ''
        && semigallia_album_year($post_id) !== ''
        && semigallia_album_cover_id($post_id) > 0
        && semigallia_album_slug($post_id) !== ''
        && semigallia_album_photo_ids($post_id) !== array();
}

/**
 * Published complete albums in the saved display order.
 *
 * @return WP_Post[]
 */
function semigallia_albums_for_front(): array
{
    static $albums = null;
    if (is_array($albums)) {
        return $albums;
    }

    $posts = get_posts(
        array(
            'post_type' => SEMIGALLIA_ALBUM_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => array(
                'menu_order' => 'ASC',
                'title' => 'ASC',
            ),
            'no_found_rows' => true,
            'update_post_term_cache' => false,
        )
    );

    $albums = array();
    foreach ($posts as $post) {
        if ($post instanceof WP_Post && semigallia_album_is_complete($post->ID)) {
            $albums[] = $post;
        }
    }

    return $albums;
}

/**
 * Whether the homepage gallery section and its menu item are shown.
 */
function semigallia_gallery_visible(): bool
{
    return semigallia_section_enabled('gallery') && semigallia_albums_for_front() !== array();
}

/**
 * Whether this attachment is stored as an album cover or album photo.
 */
function semigallia_is_gallery_image(int $attachment_id): bool
{
    if ($attachment_id <= 0) {
        return false;
    }

    static $ids = null;
    if (!is_array($ids)) {
        $ids = array();
        $albums = get_posts(
            array(
                'post_type' => SEMIGALLIA_ALBUM_TYPE,
                'post_status' => 'any',
                'posts_per_page' => -1,
                'fields' => 'ids',
                'no_found_rows' => true,
            )
        );
        if ($albums !== array()) {
            update_meta_cache('post', array_map('intval', $albums));
        }
        foreach ($albums as $album_id) {
            $cover_id = (int) get_post_meta((int) $album_id, '_semigallia_album_cover_id', true);
            if ($cover_id > 0) {
                $ids[$cover_id] = true;
            }
            foreach (semigallia_album_photo_ids((int) $album_id) as $photo_id) {
                $ids[$photo_id] = true;
            }
        }
    }

    return isset($ids[$attachment_id]);
}

/**
 * Replace {name} tokens in a managed gallery label.
 *
 * @param array<string, string|int> $tokens
 */
function semigallia_gallery_fill_label(string $template, array $tokens): string
{
    foreach ($tokens as $name => $value) {
        $template = str_replace('{' . $name . '}', (string) $value, $template);
    }

    return $template;
}

/**
 * Latvian and English photo-count labels.
 */
function semigallia_gallery_photo_count_label(int $count): string
{
    $count = max(0, $count);
    if (semigallia_current_language() === 'en') {
        $template = $count === 1
            ? semigallia_content('gallery_count_one')
            : semigallia_content('gallery_count_many');

        return semigallia_gallery_fill_label($template, array('count' => $count));
    }

    $mod10 = $count % 10;
    $mod100 = $count % 100;
    if ($mod10 === 1 && $mod100 !== 11) {
        $template = semigallia_content('gallery_count_one');
    } elseif ($mod10 >= 2 && $mod10 <= 9 && ($mod100 < 11 || $mod100 > 19)) {
        $template = semigallia_content('gallery_count_few');
    } else {
        $template = semigallia_content('gallery_count_many');
    }

    return semigallia_gallery_fill_label($template, array('count' => $count));
}

/**
 * Progress text for the album photo grid.
 */
function semigallia_gallery_progress_label(int $shown, int $total): string
{
    return semigallia_gallery_fill_label(
        semigallia_content('gallery_progress'),
        array(
            'shown' => max(0, $shown),
            'total' => max(0, $total),
        )
    );
}

/**
 * Attachment source for one registered size, with width and height.
 *
 * @return array{url: string, width: int, height: int}|null
 */
function semigallia_gallery_image_src(int $attachment_id, string $size): ?array
{
    if ($attachment_id <= 0) {
        return null;
    }

    $registered = semigallia_gallery_registered_size_src($attachment_id, $size);
    if ($registered !== null) {
        return $registered;
    }

    $src = wp_get_attachment_image_src($attachment_id, 'large');
    if (!is_array($src) || empty($src[0])) {
        $src = wp_get_attachment_image_src($attachment_id, 'full');
    }
    if (!is_array($src) || empty($src[0])) {
        return null;
    }

    $width = (int) $src[1];
    $height = (int) $src[2];
    if (($width < 1 || $height < 1) && function_exists('semigallia_attachment_size_dimensions')) {
        $dimensions = semigallia_attachment_size_dimensions($attachment_id, 'full');
        if ($dimensions !== null) {
            $width = $dimensions['width'];
            $height = $dimensions['height'];
        }
    }

    return array(
        'url' => (string) $src[0],
        'width' => $width,
        'height' => $height,
    );
}

/**
 * Intermediate file for one registered size. Missing sizes do not fall back to the original.
 *
 * @return array{url: string, width: int, height: int}|null
 */
function semigallia_gallery_registered_size_src(int $attachment_id, string $size): ?array
{
    $metadata = wp_get_attachment_metadata($attachment_id);
    if (!is_array($metadata) || empty($metadata['sizes'][$size]['file']) || empty($metadata['sizes'][$size]['width'])) {
        return null;
    }

    $src = function_exists('semigallia_optimized_size_image_src')
        ? semigallia_optimized_size_image_src($attachment_id, $size)
        : wp_get_attachment_image_src($attachment_id, $size);
    if (!is_array($src) || empty($src[0]) || empty($src[1])) {
        return null;
    }

    $expected = (int) $metadata['sizes'][$size]['width'];
    if ((int) $src[1] !== $expected) {
        return null;
    }

    $height = (int) $src[2];
    if ($height < 1 && !empty($metadata['sizes'][$size]['height'])) {
        $height = (int) $metadata['sizes'][$size]['height'];
    }
    if ($height < 1) {
        return null;
    }

    return array(
        'url' => (string) $src[0],
        'width' => (int) $src[1],
        'height' => $height,
    );
}

/**
 * Cover candidates for homepage album cards.
 *
 * @return array<int, string>
 */
function semigallia_gallery_cover_size_names(): array
{
    return array(
        'semigallia-gallery-cover-360',
        'semigallia-gallery-cover-480',
        'semigallia-gallery-cover-720',
        'semigallia-gallery-cover-800',
    );
}

/**
 * Rendered album-card width at the current layout breakpoints.
 */
function semigallia_gallery_cover_sizes_attr(): string
{
    return '(max-width: 767px) calc(100vw - 32px), (max-width: 1099px) calc((min(72rem, 100vw - 48px) - 1.25rem) / 2), calc((min(72rem, 100vw - 48px) - 2.5rem) / 3)';
}

/**
 * Srcset from the named sizes that exist on the attachment.
 *
 * @param string[] $sizes
 */
function semigallia_gallery_image_srcset(int $attachment_id, array $sizes): string
{
    $parts = array();
    foreach ($sizes as $size) {
        $src = semigallia_gallery_registered_size_src($attachment_id, $size);
        if ($src === null) {
            continue;
        }
        if ($size === 'medium_large' && function_exists('semigallia_image_src_is_uncropped')) {
            $full = wp_get_attachment_image_src($attachment_id, 'full');
            $candidate = array($src['url'], $src['width'], $src['height']);
            if (!semigallia_image_src_is_uncropped($candidate, $full)) {
                continue;
            }
        }
        $parts[$src['width']] = $src['url'] . ' ' . $src['width'] . 'w';
    }
    ksort($parts);

    return implode(', ', $parts);
}

/**
 * Uncropped cover candidates for the album-page banner.
 *
 * @return array<int, string>
 */
function semigallia_album_banner_size_names(): array
{
    return array(
        'semigallia-album-banner-480',
        'semigallia-album-banner-768',
        'semigallia-album-banner-1280',
        'semigallia-album-banner-1920',
    );
}

/**
 * Full-bleed album banner. The selected candidate follows the viewport width.
 */
function semigallia_album_banner_sizes_attr(): string
{
    return '100vw';
}

/**
 * Best available banner source. Missing banner sizes fall back to an existing uncropped file.
 *
 * @return array{url: string, width: int, height: int}|null
 */
function semigallia_album_banner_image_src(int $attachment_id): ?array
{
    $names = array_reverse(semigallia_album_banner_size_names());
    foreach ($names as $size) {
        $src = semigallia_gallery_registered_size_src($attachment_id, $size);
        if ($src !== null) {
            return $src;
        }
    }

    $fallback = semigallia_gallery_registered_size_src($attachment_id, 'semigallia-gallery-lightbox');
    if ($fallback !== null) {
        return $fallback;
    }

    return semigallia_gallery_image_src($attachment_id, 'semigallia-gallery-lightbox');
}

/**
 * Shared banner delivery values for the album image and its preload.
 *
 * @return array{url: string, width: int, height: int, srcset: string, sizes: string}|null
 */
function semigallia_album_banner_delivery(int $attachment_id): ?array
{
    $src = semigallia_album_banner_image_src($attachment_id);
    if ($src === null) {
        return null;
    }

    return array(
        'url' => $src['url'],
        'width' => $src['width'],
        'height' => $src['height'],
        'srcset' => semigallia_gallery_image_srcset($attachment_id, semigallia_album_banner_size_names()),
        'sizes' => semigallia_album_banner_sizes_attr(),
    );
}

/**
 * Album-page thumbnail candidates for the 2, 3, and 4 column grid.
 *
 * @return array<int, string>
 */
function semigallia_album_preview_size_names(): array
{
    return array(
        'semigallia-gallery-preview-320',
        'semigallia-gallery-preview-384',
        'semigallia-gallery-preview-480',
        'medium_large',
        'semigallia-gallery-preview-960',
    );
}

/**
 * Best registered preview file. Missing preview sizes do not fall back to a large original.
 *
 * @return array{url: string, width: int, height: int}|null
 */
function semigallia_album_preview_image_src(int $attachment_id): ?array
{
    foreach (array('semigallia-gallery-preview-480', 'semigallia-gallery-preview-384', 'semigallia-gallery-preview-320', 'semigallia-gallery-preview-960') as $size) {
        $src = semigallia_gallery_registered_size_src($attachment_id, $size);
        if ($src !== null) {
            return $src;
        }
    }

    return semigallia_gallery_image_src($attachment_id, 'semigallia-gallery-preview-480');
}

/**
 * Rendered album thumbnail width at the current layout breakpoints.
 */
function semigallia_album_preview_sizes_attr(): string
{
    return '(max-width: 767px) calc((min(72rem, 100vw - 32px) - 0.7rem) / 2), (max-width: 1099px) calc((min(72rem, 100vw - 48px) - 1.5rem) / 3), calc((min(72rem, 100vw - 48px) - 2.4rem) / 4)';
}

/**
 * Uncropped candidates for the fullscreen photograph viewer.
 *
 * @return array<int, string>
 */
function semigallia_album_lightbox_size_names(): array
{
    return array(
        'semigallia-gallery-preview-480',
        'semigallia-gallery-preview-960',
        'semigallia-gallery-lightbox',
    );
}

/**
 * The viewer photograph fills the viewport width.
 */
function semigallia_album_lightbox_sizes_attr(): string
{
    return '100vw';
}

/**
 * Compact candidates for the viewer thumbnail strip.
 *
 * @return array<int, string>
 */
function semigallia_album_strip_size_names(): array
{
    return array(
        'semigallia-gallery-preview-320',
        'semigallia-gallery-preview-480',
    );
}

/**
 * Thumbnail strip images stay near the rendered control size.
 */
function semigallia_album_strip_sizes_attr(): string
{
    return '72px';
}

/**
 * Accessible photograph name. Empty or repeated alt text stays unique in the album.
 *
 * @param array<int, string> $album_alts
 */
function semigallia_album_photo_accessible_name(int $photo_id, string $album_title, int $index, int $total, array $album_alts = array()): string
{
    $alt = trim((string) get_post_meta($photo_id, '_wp_attachment_image_alt', true));
    $position = $index + 1;
    $language = function_exists('semigallia_current_language') ? semigallia_current_language() : 'lv';
    $numbered = $language === 'en'
        ? $album_title . ', photo ' . $position . ' of ' . $total
        : $album_title . ', ' . $position . '. fotogrāfija no ' . $total;

    if ($alt === '') {
        return $numbered;
    }

    $duplicates = 0;
    foreach ($album_alts as $other) {
        if (trim((string) $other) === $alt) {
            $duplicates++;
        }
    }
    if ($duplicates > 1) {
        return $alt . ', ' . $position;
    }

    return $alt;
}

/**
 * Homepage address of the gallery section, keeping the active language.
 */
function semigallia_gallery_home_url(): string
{
    return semigallia_with_lang(home_url('/#galerija'));
}

/**
 * Album address with the active language query when English is selected.
 */
function semigallia_album_public_url(int $post_id): string
{
    $url = semigallia_album_url($post_id);

    return $url === '' ? '' : semigallia_with_lang($url);
}

/**
 * Language-specific album address used by SEO tags.
 */
function semigallia_album_language_url(int $post_id, string $language): string
{
    $url = semigallia_album_url($post_id);
    if ($url === '') {
        return '';
    }

    $language = $language === 'en' ? 'en' : 'lv';

    return add_query_arg('lang', $language, $url);
}

/**
 * Album document title.
 *
 * @param array<string, string> $parts
 * @return array<string, string>
 */
function semigallia_gallery_document_title(array $parts): array
{
    if (!is_singular(SEMIGALLIA_ALBUM_TYPE)) {
        return $parts;
    }

    $post_id = (int) get_queried_object_id();
    $title = semigallia_album_title($post_id);
    if ($title !== '') {
        $parts['title'] = $title;
        $parts['site'] = 'Semigallia';
        $parts['tagline'] = '';
    }

    return $parts;
}
add_filter('document_title_parts', 'semigallia_gallery_document_title', 20);

/**
 * Canonical, language alternates, and sharing tags for a public album.
 */
function semigallia_gallery_seo_head(): void
{
    if (!is_singular(SEMIGALLIA_ALBUM_TYPE) || is_404()) {
        return;
    }

    $post_id = (int) get_queried_object_id();
    if ($post_id <= 0 || !semigallia_album_is_complete($post_id)) {
        return;
    }

    remove_action('wp_head', 'rel_canonical');

    $language = semigallia_current_language() === 'en' ? 'en' : 'lv';
    $title = semigallia_album_title($post_id);
    $year = semigallia_album_year($post_id);
    $description = semigallia_album_description($post_id);
    if ($description === '') {
        $description = $language === 'en'
            ? $title . ($year !== '' ? ' (' . $year . ')' : '') . '. Photo album of the Semigallia historical reenactment club.'
            : $title . ($year !== '' ? ' (' . $year . ')' : '') . '. Semigallia vēsturiskās rekonstrukcijas kluba fotoalbums.';
    }
    $canonical = semigallia_album_language_url($post_id, $language);
    $cover_id = semigallia_album_cover_id($post_id);
    $image = $cover_id ? semigallia_gallery_image_src($cover_id, 'semigallia-gallery-lightbox') : null;
    $photo_id = semigallia_gallery_requested_photo_id();
    $photo_attachment = $photo_id !== '' ? semigallia_album_photo_attachment_id($post_id, $photo_id) : 0;
    if ($photo_attachment > 0) {
        $photo_image = semigallia_gallery_image_src($photo_attachment, 'semigallia-gallery-lightbox');
        if (is_array($photo_image)) {
            $image = $photo_image;
        }
        $photo_ids = semigallia_album_photo_ids($post_id);
        $photo_index = array_search($photo_attachment, $photo_ids, true);
        $photo_alts = array();
        foreach ($photo_ids as $album_photo_id) {
            $photo_alts[] = (string) get_post_meta($album_photo_id, '_wp_attachment_image_alt', true);
        }
        if ($photo_index !== false) {
            $title = semigallia_album_photo_accessible_name(
                $photo_attachment,
                $title,
                (int) $photo_index,
                count($photo_ids),
                $photo_alts
            );
        }
    }
    $locale = $language === 'en' ? 'en_US' : 'lv_LV';
    $alternate_locale = $language === 'en' ? 'lv_LV' : 'en_US';

    echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
    echo '<link rel="canonical" href="' . esc_url($canonical) . '">' . "\n";
    foreach (array('lv', 'en') as $code) {
        echo '<link rel="alternate" hreflang="' . esc_attr($code) . '" href="' . esc_url(semigallia_album_language_url($post_id, $code)) . '">' . "\n";
    }
    echo '<link rel="alternate" hreflang="x-default" href="' . esc_url(semigallia_album_language_url($post_id, 'lv')) . '">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
    echo '<meta property="og:description" content="' . esc_attr($description) . '">' . "\n";
    echo '<meta property="og:url" content="' . esc_url($canonical) . '">' . "\n";
    echo '<meta property="og:type" content="article">' . "\n";
    echo '<meta property="og:site_name" content="Semigallia">' . "\n";
    echo '<meta property="og:locale" content="' . esc_attr($locale) . '">' . "\n";
    echo '<meta property="og:locale:alternate" content="' . esc_attr($alternate_locale) . '">' . "\n";
    if (is_array($image)) {
        echo '<meta property="og:image" content="' . esc_url($image['url']) . '">' . "\n";
        if ($image['width'] > 0 && $image['height'] > 0) {
            echo '<meta property="og:image:width" content="' . esc_attr((string) $image['width']) . '">' . "\n";
            echo '<meta property="og:image:height" content="' . esc_attr((string) $image['height']) . '">' . "\n";
        }
    }
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr($title) . '">' . "\n";
    echo '<meta name="twitter:description" content="' . esc_attr($description) . '">' . "\n";
    if (is_array($image)) {
        echo '<meta name="twitter:image" content="' . esc_url($image['url']) . '">' . "\n";
    }
}
add_action('wp_head', 'semigallia_gallery_seo_head', 1);

/**
 * Redirect a previous album fragment to the current public URL.
 */
function semigallia_gallery_redirect_old_slug(): void
{
    $slug = semigallia_gallery_requested_slug();
    if ($slug === '' || is_singular(SEMIGALLIA_ALBUM_TYPE)) {
        return;
    }

    $albums = get_posts(
        array(
            'post_type' => SEMIGALLIA_ALBUM_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'fields' => 'ids',
            'no_found_rows' => true,
            'meta_key' => '_wp_old_slug',
            'meta_value' => $slug,
        )
    );
    if ($albums === array()) {
        return;
    }

    $url = semigallia_gallery_album_request_url((int) $albums[0], semigallia_gallery_requested_photo_id());
    if ($url === '') {
        return;
    }

    wp_safe_redirect($url, 301);
    exit;
}
add_action('template_redirect', 'semigallia_gallery_redirect_old_slug', -1);
