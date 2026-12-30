<?php
/**
 * Replace native WordPress post notices on Semigallia member, event, and sponsor screens.
 *
 * Native messages stay suppressed only for these post types. Other WordPress,
 * security, permission, update, and critical notices are left unchanged.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Semigallia custom post types that use the shared administration notices.
 *
 * @return string[]
 */
function semigallia_notice_post_types(): array
{
    return array(
        SEMIGALLIA_MEMBER_TYPE,
        SEMIGALLIA_EVENT_TYPE,
        SEMIGALLIA_SPONSOR_TYPE,
    );
}

/**
 * Whether a post type belongs to Semigallia administration.
 */
function semigallia_is_notice_post_type(string $post_type): bool
{
    return in_array($post_type, semigallia_notice_post_types(), true);
}

/**
 * Current Semigallia custom post type on this administration screen, or empty.
 */
function semigallia_current_notice_post_type(): string
{
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($screen && is_string($screen->post_type) && semigallia_is_notice_post_type($screen->post_type)) {
        return $screen->post_type;
    }

    $post_type = isset($_REQUEST['post_type']) ? sanitize_key(wp_unslash($_REQUEST['post_type'])) : '';
    if (semigallia_is_notice_post_type($post_type)) {
        return $post_type;
    }

    return '';
}

/**
 * Latvian labels for one Semigallia record type.
 *
 * @return array{created: string, updated: string, published: string, trashed: string, deleted: string, restored: string, locked: string, trashed_many: string, deleted_many: string, restored_many: string, updated_many: string, locked_many: string}
 */
function semigallia_cpt_notice_labels(string $post_type): array
{
    $labels = array(
        SEMIGALLIA_MEMBER_TYPE => array(
            'created' => 'Biedrs veiksmīgi pievienots',
            'updated' => 'Biedra informācija veiksmīgi saglabāta',
            'published' => 'Biedrs veiksmīgi publicēts',
            'trashed' => 'Biedrs pārvietots uz miskasti',
            'deleted' => 'Biedrs veiksmīgi dzēsts',
            'restored' => 'Biedrs veiksmīgi atjaunots',
            'locked' => 'Biedru neizdevās saglabāt',
            'trashed_many' => '%d biedri pārvietoti uz miskasti',
            'deleted_many' => '%d biedri veiksmīgi dzēsti',
            'restored_many' => '%d biedri veiksmīgi atjaunoti',
            'updated_many' => '%d biedru informācija veiksmīgi saglabāta',
            'locked_many' => '%d biedrus neizdevās saglabāt',
        ),
        SEMIGALLIA_EVENT_TYPE => array(
            'created' => 'Pasākums veiksmīgi pievienots',
            'updated' => 'Pasākuma informācija veiksmīgi saglabāta',
            'published' => 'Pasākums veiksmīgi publicēts',
            'trashed' => 'Pasākums pārvietots uz miskasti',
            'deleted' => 'Pasākums veiksmīgi dzēsts',
            'restored' => 'Pasākums veiksmīgi atjaunots',
            'locked' => 'Pasākumu neizdevās saglabāt',
            'trashed_many' => '%d pasākumi pārvietoti uz miskasti',
            'deleted_many' => '%d pasākumi veiksmīgi dzēsti',
            'restored_many' => '%d pasākumi veiksmīgi atjaunoti',
            'updated_many' => '%d pasākumu informācija veiksmīgi saglabāta',
            'locked_many' => '%d pasākumus neizdevās saglabāt',
        ),
        SEMIGALLIA_SPONSOR_TYPE => array(
            'created' => 'Sponsors veiksmīgi pievienots',
            'updated' => 'Sponsora informācija veiksmīgi saglabāta',
            'published' => 'Sponsors veiksmīgi publicēts',
            'trashed' => 'Sponsors pārvietots uz miskasti',
            'deleted' => 'Sponsors veiksmīgi dzēsts',
            'restored' => 'Sponsors veiksmīgi atjaunots',
            'locked' => 'Sponsoru neizdevās saglabāt',
            'trashed_many' => '%d sponsori pārvietoti uz miskasti',
            'deleted_many' => '%d sponsori veiksmīgi dzēsti',
            'restored_many' => '%d sponsori veiksmīgi atjaunoti',
            'updated_many' => '%d sponsoru informācija veiksmīgi saglabāta',
            'locked_many' => '%d sponsorus neizdevās saglabāt',
        ),
    );

    return $labels[$post_type] ?? array(
        'created' => '',
        'updated' => '',
        'published' => '',
        'trashed' => '',
        'deleted' => '',
        'restored' => '',
        'locked' => '',
        'trashed_many' => '',
        'deleted_many' => '',
        'restored_many' => '',
        'updated_many' => '',
        'locked_many' => '',
    );
}

/**
 * Title for one record operation.
 */
function semigallia_cpt_operation_title(string $post_type, string $operation, int $count = 1): string
{
    $labels = semigallia_cpt_notice_labels($post_type);
    $count = max(1, $count);
    if ($count === 1) {
        return $labels[$operation] ?? '';
    }

    $many_key = $operation . '_many';
    if (!isset($labels[$many_key]) || $labels[$many_key] === '') {
        return $labels[$operation] ?? '';
    }

    return sprintf($labels[$many_key], $count);
}

/**
 * Optional description for trash, restore, and locked results.
 */
function semigallia_cpt_operation_description(string $operation, int $count = 1): string
{
    if ($operation === 'trashed') {
        return $count === 1
            ? 'Ierakstu var atjaunot no miskastes.'
            : 'Ierakstus var atjaunot no miskastes.';
    }
    if ($operation === 'locked') {
        return $count === 1
            ? 'Kāds cits lietotājs pašlaik rediģē šo ierakstu.'
            : 'Kāds cits lietotājs pašlaik rediģē šos ierakstus.';
    }

    return '';
}

/**
 * Hide native editor notices for Semigallia records.
 *
 * WordPress skips a falsy message, so an empty string prevents the native markup.
 *
 * @param array<string, array<int, string|false>> $messages
 * @return array<string, array<int, string|false>>
 */
function semigallia_suppress_native_post_updated_messages(array $messages): array
{
    $empty = array_fill(0, 11, '');
    foreach (semigallia_notice_post_types() as $post_type) {
        $messages[$post_type] = $empty;
    }

    return $messages;
}
add_filter('post_updated_messages', 'semigallia_suppress_native_post_updated_messages');

/**
 * Record whether this save created, published, or updated a Semigallia record.
 */
function semigallia_mark_cpt_operation_redirect(string $location, int $post_id): string
{
    $post = get_post($post_id);
    if (!$post instanceof WP_Post || !semigallia_is_notice_post_type($post->post_type)) {
        return $location;
    }

    $original = isset($_POST['original_post_status']) ? sanitize_key(wp_unslash($_POST['original_post_status'])) : '';
    $operation = 'updated';
    if (in_array($original, array('auto-draft', 'new'), true)) {
        $operation = 'created';
    } elseif ($post->post_status === 'publish' && $original !== '' && $original !== 'publish') {
        $operation = 'published';
    }

    return add_query_arg('semigallia_op', $operation, $location);
}
add_filter('redirect_post_location', 'semigallia_mark_cpt_operation_redirect', 10, 2);

/**
 * Captured list-screen result counts for the current request.
 *
 * @param array<string, int>|null $counts
 * @return array<string, int>
 */
function semigallia_bulk_notice_counts(?array $counts = null): array
{
    static $stored = array();
    if (is_array($counts)) {
        $stored = $counts;
    }

    return $stored;
}

/**
 * Keep Semigallia list results, then hide the native bulk notice query arguments.
 *
 * WordPress still prints a native notice when bulk message text is emptied, so
 * the counts are captured and removed before edit.php reads them.
 */
function semigallia_capture_cpt_bulk_notice_counts(): void
{
    $post_type = isset($_REQUEST['post_type']) ? sanitize_key(wp_unslash($_REQUEST['post_type'])) : '';
    if (!semigallia_is_notice_post_type($post_type)) {
        return;
    }

    $counts = array();
    foreach (array('updated', 'locked', 'deleted', 'trashed', 'untrashed') as $key) {
        if (!isset($_REQUEST[$key])) {
            continue;
        }
        $counts[$key] = absint(wp_unslash($_REQUEST[$key]));
        unset($_REQUEST[$key], $_GET[$key], $_POST[$key]);
    }

    semigallia_bulk_notice_counts($counts);
}
add_action('load-edit.php', 'semigallia_capture_cpt_bulk_notice_counts');

/**
 * Whether a Semigallia validation error is already waiting for this user.
 */
function semigallia_cpt_has_validation_error(string $post_type): bool
{
    $user_id = get_current_user_id();
    if ($user_id <= 0) {
        return false;
    }

    if ($post_type === SEMIGALLIA_MEMBER_TYPE) {
        $notice = get_transient('semigallia_member_notice_' . $user_id);
        return is_string($notice) && $notice !== '';
    }
    if ($post_type === SEMIGALLIA_SPONSOR_TYPE) {
        $notice = get_transient('semigallia_sponsor_notice_' . $user_id);
        return is_string($notice) && $notice !== '';
    }
    if ($post_type === SEMIGALLIA_EVENT_TYPE) {
        $notice = get_transient('semigallia_event_notice_' . $user_id);
        return is_array($notice) && $notice !== array();
    }

    return false;
}

/**
 * Editor operation from the redirect marker or the native message code.
 */
function semigallia_cpt_editor_operation(): string
{
    if (isset($_GET['semigallia_op'])) {
        $operation = sanitize_key(wp_unslash($_GET['semigallia_op']));
        if (in_array($operation, array('created', 'updated', 'published'), true)) {
            return $operation;
        }
    }

    if (!isset($_GET['message'])) {
        return '';
    }

    $code = absint(wp_unslash($_GET['message']));
    if ($code === 6) {
        return 'published';
    }
    if (in_array($code, array(1, 4, 5, 7, 8, 9, 10), true)) {
        return 'updated';
    }

    return '';
}

/**
 * Shared success notice after a Semigallia record save.
 */
function semigallia_render_cpt_editor_notice(string $post_type): void
{
    if (!isset($_GET['message']) && !isset($_GET['semigallia_op'])) {
        return;
    }
    if (semigallia_cpt_has_validation_error($post_type)) {
        return;
    }

    $operation = semigallia_cpt_editor_operation();
    $title = semigallia_cpt_operation_title($post_type, $operation);
    if ($title === '') {
        return;
    }

    semigallia_render_admin_notice(
        array(
            'type' => 'success',
            'title' => $title,
        )
    );
}

/**
 * Shared notices for list trash, restore, delete, bulk update, and locked records.
 */
function semigallia_render_cpt_list_notices(string $post_type): void
{
    $counts = semigallia_bulk_notice_counts();
    $map = array(
        'updated' => array('updated', 'success'),
        'trashed' => array('trashed', 'success'),
        'untrashed' => array('restored', 'success'),
        'deleted' => array('deleted', 'success'),
        'locked' => array('locked', 'error'),
    );

    foreach ($map as $count_key => $notice) {
        $count = isset($counts[$count_key]) ? (int) $counts[$count_key] : 0;
        if ($count <= 0) {
            continue;
        }

        $title = semigallia_cpt_operation_title($post_type, $notice[0], $count);
        if ($title === '') {
            continue;
        }

        $rendered = array(
            'type' => $notice[1],
            'title' => $title,
        );
        $description = semigallia_cpt_operation_description($notice[0], $count);
        if ($description !== '') {
            $rendered['description'] = $description;
        }
        semigallia_render_admin_notice($rendered);
    }
}

/**
 * Replace native Semigallia record notices with the shared component.
 */
function semigallia_render_cpt_operation_notices(): void
{
    $post_type = semigallia_current_notice_post_type();
    if ($post_type === '') {
        return;
    }

    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen) {
        return;
    }

    if ($screen->base === 'post') {
        semigallia_render_cpt_editor_notice($post_type);
        return;
    }

    if ($screen->base === 'edit') {
        semigallia_render_cpt_list_notices($post_type);
    }
}
add_action('admin_notices', 'semigallia_render_cpt_operation_notices', 1);
