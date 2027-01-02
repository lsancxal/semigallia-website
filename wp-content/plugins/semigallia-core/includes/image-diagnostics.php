<?php
/**
 * Shared Latvian administration diagnostics for optimized photographs.
 *
 * Detailed file data is collected only when an editor expands the panel.
 * Public pages never load this component.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Contexts that may show image diagnostics.
 *
 * @return array<string, string>
 */
function semigallia_image_diagnostics_contexts(): array
{
    return array(
        'hero' => 'semigallia_edit_hero',
        'album_cover' => 'edit_semigallia_albums',
        'album_photo' => 'edit_semigallia_albums',
        'member' => 'edit_semigallia_members',
        'contacts' => 'semigallia_edit_contacts',
    );
}

/**
 * Whether the current user may inspect this diagnostics context.
 */
function semigallia_image_diagnostics_can_view(string $context): bool
{
    $contexts = semigallia_image_diagnostics_contexts();
    if (!isset($contexts[$context])) {
        return false;
    }

    return current_user_can($contexts[$context]) || current_user_can('semigallia_manage_content');
}

/**
 * Advanced experiments stay with administrators.
 */
function semigallia_image_diagnostics_can_experiment(): bool
{
    return current_user_can('manage_options');
}

/**
 * Human-readable byte size. Unknown stays unknown.
 */
function semigallia_image_diagnostics_size_label(int $bytes): string
{
    if ($bytes < 1) {
        return 'Nav zināms';
    }
    if (function_exists('size_format')) {
        $formatted = size_format($bytes, 1);
        if (is_string($formatted) && $formatted !== '') {
            return $formatted;
        }
    }

    return (string) $bytes . ' B';
}

/**
 * MIME label without a server path.
 */
function semigallia_image_diagnostics_format_label(string $mime): string
{
    $map = array(
        'image/jpeg' => 'JPEG',
        'image/png' => 'PNG',
        'image/webp' => 'WebP',
        'image/avif' => 'AVIF',
    );

    return $map[$mime] ?? ($mime !== '' ? $mime : 'Nav zināms');
}

/**
 * Latvian status for one recorded derivative state.
 */
function semigallia_image_diagnostics_status_label(string $state, string $error_code = ''): string
{
    if ($error_code === 'permission' || $error_code === 'unwritable_directory' || $error_code === 'unwritable_destination') {
        return 'Nav rakstīšanas tiesību';
    }
    if ($state === 'skipped') {
        return 'Nav nepieciešams';
    }
    if ($error_code === 'missing_source' || $state === 'missing') {
        return 'Fails nav atrasts';
    }

    $labels = array(
        'generated' => 'Optimizēts',
        'current' => 'Optimizēts',
        'pending' => 'Gaida optimizāciju',
        'processing' => 'Notiek optimizācija',
        'outdated' => 'Nepieciešama atkārtota optimizācija',
        'retained_fallback' => 'Izmantots rezerves fails',
        'retained_smaller_source' => 'Saglabāts mazākais fails',
        'unsupported' => 'Formāts netiek atbalstīts',
        'failed' => 'Optimizācija neizdevās',
        'blocked' => 'Atkārtota optimizācija bloķēta',
        'skipped' => 'Nav nepieciešams',
        'shared' => 'Kopīgs fails',
    );

    return $labels[$state] ?? 'Nav zināms';
}

/**
 * JPEG retain explanation only when the reason is known.
 */
function semigallia_image_diagnostics_retain_reason(array $outcome): string
{
    $reason = isset($outcome['retain_reason']) && is_string($outcome['retain_reason'])
        ? $outcome['retain_reason']
        : (isset($outcome['reason']) && is_string($outcome['reason']) ? $outcome['reason'] : '');

    $labels = array(
        'not_smaller' => 'WebP fails nebija mazāks par JPEG failu.',
        'webp_encode' => 'WebP failu neizdevās izveidot.',
        'webp_unsupported' => 'Serveris neatbalsta šo attēla formātu.',
        'unsupported' => 'Serveris neatbalsta šo attēla formātu.',
        'already_webp' => 'Attēls tika izveidots ar iepriekšējo kompresijas profilu.',
        'lost_transparency' => 'WebP failu neizdevās izveidot.',
    );

    if ($reason === '' || !isset($labels[$reason])) {
        return $reason === '' ? '' : 'Iemesls nav zināms.';
    }

    return $labels[$reason];
}

/**
 * Quality text that distinguishes configured, recorded, and unknown history.
 *
 * @param array<string, mixed> $outcome
 */
function semigallia_image_diagnostics_quality_label(array $outcome, int $configured): string
{
    $recorded = !empty($outcome['quality_recorded']) && isset($outcome['quality']);
    if ($recorded) {
        return (string) (int) $outcome['quality'];
    }
    if ($configured > 0) {
        return 'Nav zināms (iestatītā ' . $configured . ')';
    }

    return 'Nav zināms';
}

/**
 * Native encoder support. No packages are installed.
 *
 * @return array{webp: bool, avif: bool, editor: string}
 */
function semigallia_image_format_support(): array
{
    $webp = function_exists('semigallia_can_make_webp') && semigallia_can_make_webp();
    $avif = false;
    if (function_exists('wp_image_editor_supports')) {
        $avif = (bool) wp_image_editor_supports(array('mime_type' => 'image/avif'));
    }
    if (!$avif && function_exists('imageavif')) {
        $avif = true;
    }

    return array(
        'webp' => $webp,
        'avif' => $avif,
        'editor' => $avif || $webp ? 'wordpress' : 'none',
    );
}

/**
 * Size groups for one diagnostics context.
 *
 * @return array<string, array<int, string>>
 */
function semigallia_image_diagnostics_size_groups(string $context): array
{
    $groups = array(
        'Banera attēls' => array(),
        'Priekšskatījuma attēli' => array(),
        'Pilnekrāna attēli' => array(),
        'Citi izmantotie izmēri' => array('thumbnail', 'medium', 'medium_large', 'large'),
    );

    if ($context === 'hero') {
        $groups['Banera attēls'] = array(
            'semigallia-hero-480',
            'semigallia-hero-640',
            'semigallia-hero-768',
            'semigallia-hero-1280',
            'semigallia-hero-1920',
        );
        $groups['Citi izmantotie izmēri'] = array('thumbnail', 'medium', 'large');
    } elseif ($context === 'album_cover') {
        $groups['Banera attēls'] = array(
            'semigallia-album-banner-480',
            'semigallia-album-banner-768',
            'semigallia-album-banner-1280',
            'semigallia-album-banner-1920',
        );
        $groups['Priekšskatījuma attēli'] = array(
            'semigallia-gallery-cover-360',
            'semigallia-gallery-cover-480',
            'semigallia-gallery-cover-720',
            'semigallia-gallery-cover-800',
        );
    } elseif ($context === 'album_photo') {
        $groups['Priekšskatījuma attēli'] = array(
            'semigallia-gallery-preview-320',
            'semigallia-gallery-preview-384',
            'semigallia-gallery-preview-480',
            'medium_large',
            'semigallia-gallery-preview-960',
        );
        $groups['Pilnekrāna attēli'] = array(
            'semigallia-gallery-preview-480',
            'semigallia-gallery-preview-960',
            'semigallia-gallery-lightbox',
        );
        $groups['Citi izmantotie izmēri'] = array('thumbnail', 'medium');
    } elseif ($context === 'member') {
        $groups['Priekšskatījuma attēli'] = array('semigallia-member-360');
        $groups['Citi izmantotie izmēri'] = array('thumbnail', 'medium', 'large');
    } elseif ($context === 'contacts') {
        $groups['Citi izmantotie izmēri'] = array('thumbnail', 'medium', 'medium_large', 'large');
    }

    return $groups;
}

/**
 * Collect diagnostics for one attachment. Called only after the panel is expanded.
 *
 * @return array<string, mixed>
 */
function semigallia_image_diagnostics_payload(int $attachment_id, string $context): array
{
    $unknown = 'Nav zināms';
    $file = get_attached_file($attachment_id);
    $metadata = wp_get_attachment_metadata($attachment_id);
    $original = function_exists('semigallia_hero_raster_source_path')
        ? semigallia_hero_raster_source_path($attachment_id)
        : (is_string($file) ? $file : '');
    $original_status = $original !== '' ? semigallia_image_file_status($original) : array('valid' => false);
    $outcomes = function_exists('semigallia_image_outcomes') ? semigallia_image_outcomes($attachment_id) : array();
    $error = function_exists('semigallia_image_error') ? semigallia_image_error($attachment_id) : array();
    $support = semigallia_image_format_support();
    $retry = function_exists('semigallia_image_retry_status')
        ? semigallia_image_retry_status($attachment_id)
        : array('status' => 'available', 'blocking_reason' => '', 'next_retry_at' => '', 'persistent' => false);
    $blocked = !empty($retry['persistent']);
    $lock = (bool) get_transient('semigallia_image_lock_' . $attachment_id);

    $profile = $unknown;
    $profile_version = $unknown;
    if ($context === 'hero' || (function_exists('semigallia_hero_image_id') && $attachment_id === semigallia_hero_image_id())) {
        $profile = 'Hero';
        $profile_version = function_exists('semigallia_hero_variant_version') ? semigallia_hero_variant_version() : $unknown;
        $stored_profile = (string) get_post_meta($attachment_id, SEMIGALLIA_HERO_VARIANT_META, true);
    } elseif ($context === 'album_cover' || (function_exists('semigallia_is_album_cover_image') && semigallia_is_album_cover_image($attachment_id))) {
        $profile = 'Albuma baneris';
        $profile_version = function_exists('semigallia_album_banner_variant_version') ? semigallia_album_banner_variant_version() : $unknown;
        $stored_profile = (string) get_post_meta($attachment_id, SEMIGALLIA_ALBUM_BANNER_VARIANT_META, true);
    } else {
        $profile = 'Noklusējuma WebP 82';
        $profile_version = defined('SEMIGALLIA_IMAGE_VARIANT_VERSION') ? SEMIGALLIA_IMAGE_VARIANT_VERSION : $unknown;
        $stored_profile = (string) get_post_meta($attachment_id, '_semigallia_variants', true);
    }

    $status = 'Nav zināms';
    if ($lock) {
        $status = 'Notiek optimizācija';
    } elseif ($blocked) {
        $status = 'Atkārtota optimizācija bloķēta';
    } elseif (!empty($error['code'])) {
        $status = in_array(($error['code'] ?? ''), array('permission', 'unwritable_directory', 'unwritable_destination'), true)
            ? 'Nav rakstīšanas tiesību'
            : 'Optimizācija neizdevās';
    } elseif (($retry['status'] ?? '') === 'cooldown') {
        $status = 'Automātiskā atkārtotā optimizācija ir atlikta';
    } elseif ($stored_profile === '' || ($profile_version !== $unknown && $stored_profile !== $profile_version && $context !== 'member' && $context !== 'contacts' && $context !== 'album_photo')) {
        $status = $stored_profile === '' ? 'Gaida optimizāciju' : 'Nepieciešama atkārtota optimizācija';
    } elseif ($stored_profile !== '') {
        $status = 'Optimizēts';
    }

    $formats = array();
    if (!empty($original_status['mime'])) {
        $formats[] = semigallia_image_diagnostics_format_label((string) $original_status['mime']);
    }
    if ($support['webp']) {
        $formats[] = 'WebP';
    }
    $formats = array_values(array_unique($formats));

    $optimized_at = (string) get_post_meta($attachment_id, SEMIGALLIA_IMAGE_OPTIMIZED_AT_META, true);
    $directory = is_string($file) && $file !== '' ? dirname($file) : '';
    $sizes = is_array($metadata) && isset($metadata['sizes']) && is_array($metadata['sizes']) ? $metadata['sizes'] : array();
    $original_width = is_array($metadata) && isset($metadata['width']) ? (int) $metadata['width'] : (int) ($original_status['width'] ?? 0);
    $groups = array();
    $seen_files = array();
    $failure_copy = ($error !== array() && function_exists('semigallia_image_error_admin_copy'))
        ? semigallia_image_error_admin_copy($error)
        : array();

    foreach (semigallia_image_diagnostics_size_groups($context) as $group_label => $size_names) {
        $rows = array();
        foreach ($size_names as $size_name) {
            $size = $sizes[$size_name] ?? null;
            $target_width = function_exists('semigallia_image_registered_size_width')
                ? semigallia_image_registered_size_width($size_name)
                : 0;
            $skipped = function_exists('semigallia_image_size_is_intentionally_skipped')
                && semigallia_image_size_is_intentionally_skipped($original_width, $target_width);
            if (!is_array($size) || empty($size['file']) || !is_string($size['file'])) {
                if (in_array($size_name, array('thumbnail', 'medium', 'medium_large', 'large'), true)) {
                    continue;
                }
                $missing_status = 'Fails nav atrasts';
                $missing_reason = '';
                if ($skipped) {
                    $missing_status = 'Nav nepieciešams';
                    $missing_reason = 'Oriģinālais attēls ir mazāks par šo izmēru.';
                } elseif (!empty($error['size_name']) && $error['size_name'] === $size_name && !empty($failure_copy['reason'])) {
                    $missing_status = $failure_copy['reason'];
                } elseif (
                    !empty($failure_copy['reason'])
                    && in_array(($error['code'] ?? ''), array('missing_derivative', 'missing_quality', 'profile_verification', 'webp_encode'), true)
                    && str_contains($size_name, 'semigallia-')
                ) {
                    $missing_status = $failure_copy['reason'];
                }
                $rows[] = array(
                    'size' => $size_name,
                    'format' => $unknown,
                    'quality' => $unknown,
                    'filesize' => $unknown,
                    'status' => $missing_status,
                    'filename' => $unknown,
                    'shared' => '',
                    'dimensions' => $unknown,
                    'retain_reason' => $missing_reason,
                    'required' => !$skipped && !in_array($size_name, array('thumbnail', 'medium', 'medium_large', 'large'), true),
                );
                continue;
            }

            $filename = $size['file'];
            $path = $directory !== '' ? $directory . '/' . $filename : '';
            $file_status = $path !== '' ? semigallia_image_file_status($path) : array('valid' => false, 'exists' => false);
            $outcome = $outcomes[$filename] ?? array();
            $width = isset($size['width']) ? (int) $size['width'] : (int) ($file_status['width'] ?? 0);
            $configured = 82;
            if ($context === 'hero' && function_exists('semigallia_hero_webp_quality_for_width')) {
                $configured = semigallia_hero_webp_quality_for_width($width);
            } elseif ($context === 'album_cover' && function_exists('semigallia_album_banner_webp_quality_for_width')) {
                $configured = semigallia_album_banner_webp_quality_for_width($width);
            } elseif (function_exists('semigallia_webp_quality')) {
                $configured = semigallia_webp_quality();
            }

            $state = isset($outcome['state']) && is_string($outcome['state']) ? $outcome['state'] : '';
            if ($state === '' && !empty($file_status['valid'])) {
                $state = (($file_status['mime'] ?? '') === 'image/webp') ? 'current' : '';
            }
            if ($skipped) {
                $state = 'skipped';
            } elseif (empty($file_status['exists'])) {
                $state = 'missing';
            } elseif (empty($file_status['valid'])) {
                $state = 'failed';
            } elseif ($state === '' && (($file_status['mime'] ?? '') === 'image/jpeg' || ($file_status['mime'] ?? '') === 'image/png')) {
                if (isset($outcome['status']) && $outcome['status'] === 'retained') {
                    $state = (($outcome['reason'] ?? '') === 'not_smaller') ? 'retained_smaller_source' : 'retained_fallback';
                } elseif (!empty($file_status['valid'])) {
                    $state = 'retained_fallback';
                } else {
                    $state = 'outdated';
                }
            }

            $shared = '';
            if (isset($seen_files[$filename])) {
                $shared = 'Kopīgs fails ar ' . $seen_files[$filename];
            } else {
                $seen_files[$filename] = $size_name;
            }

            $retain = '';
            if ($skipped) {
                $retain = 'Oriģinālais attēls ir mazāks par šo izmēru.';
            } elseif (in_array($file_status['mime'] ?? '', array('image/jpeg', 'image/png'), true)) {
                $retain = semigallia_image_diagnostics_retain_reason($outcome);
                if ($retain === '') {
                    $retain = 'Iemesls nav zināms.';
                }
            }

            $row_status = $skipped
                ? 'Nav nepieciešams'
                : semigallia_image_diagnostics_status_label($state, (string) ($outcome['error_code'] ?? ''));
            if ($state === 'failed' && !empty($failure_copy['reason']) && (($error['size_name'] ?? '') === $size_name || ($error['size_name'] ?? '') === '')) {
                $row_status = $failure_copy['reason'];
            }

            $rows[] = array(
                'size' => $size_name,
                'format' => semigallia_image_diagnostics_format_label((string) ($file_status['mime'] ?? ($size['mime-type'] ?? ''))),
                'quality' => semigallia_image_diagnostics_quality_label($outcome, $configured),
                'filesize' => semigallia_image_diagnostics_size_label((int) ($file_status['filesize'] ?? 0)),
                'status' => $row_status,
                'filename' => $filename,
                'shared' => $shared,
                'dimensions' => ((int) ($file_status['width'] ?? 0) > 0)
                    ? ((int) $file_status['width'] . ' × ' . (int) $file_status['height'])
                    : $unknown,
                'retain_reason' => $retain,
                'required' => !in_array($size_name, array('thumbnail', 'medium', 'medium_large', 'large'), true),
                'bytes' => (int) ($file_status['filesize'] ?? 0),
                'profile_current' => $stored_profile !== '' && $stored_profile === $profile_version,
            );
        }
        if ($rows !== array()) {
            $groups[] = array(
                'label' => $group_label,
                'rows' => $rows,
            );
        }
    }

    return array(
        'filename' => is_string($file) && $file !== '' ? basename($file) : $unknown,
        'attachment_id' => $attachment_id,
        'original_dimensions' => !empty($original_status['valid'])
            ? ((int) $original_status['width'] . ' × ' . (int) $original_status['height'])
            : $unknown,
        'original_format' => !empty($original_status['mime'])
            ? semigallia_image_diagnostics_format_label((string) $original_status['mime'])
            : $unknown,
        'original_filesize' => semigallia_image_diagnostics_size_label((int) ($original_status['filesize'] ?? 0)),
        'status' => $status,
        'optimized_at' => $optimized_at !== '' ? $optimized_at : $unknown,
        'profile' => $profile,
        'profile_version' => $stored_profile !== '' ? $stored_profile : $unknown,
        'configured_profile_version' => $profile_version,
        'formats' => $formats !== array() ? implode(', ', $formats) : $unknown,
        'retry_blocked' => $blocked,
        'retry_status' => $retry['status'],
        'retry_blocking_reason' => $retry['blocking_reason'],
        'next_retry_at' => $retry['next_retry_at'] !== '' ? $retry['next_retry_at'] : $unknown,
        'previous_failure' => !empty($failure_copy['reason']) ? $failure_copy['reason'] : (isset($error['code']) && is_string($error['code']) ? $error['code'] : ''),
        'failure' => $error === array() ? array() : array(
            'reason' => $failure_copy['reason'] ?? 'Attēla optimizācija neizdevās. Precīzu kļūdas iemeslu neizdevās noteikt.',
            'stage' => isset($error['stage']) && is_string($error['stage']) && $error['stage'] !== '' ? $error['stage'] : $unknown,
            'timestamp' => isset($error['timestamp']) && is_string($error['timestamp']) ? $error['timestamp'] : $unknown,
            'retry_available' => ($retry['status'] ?? '') === 'available' || (($retry['status'] ?? '') === 'cooldown' && function_exists('semigallia_image_explicit_retry_allowed') && semigallia_image_explicit_retry_allowed($attachment_id)),
            'blocking_reason' => $retry['blocking_reason'] !== '' ? $retry['blocking_reason'] : $unknown,
            'action' => $failure_copy['action'] ?? '',
            'technical' => (function_exists('semigallia_image_error_can_view_technical') && semigallia_image_error_can_view_technical() && function_exists('semigallia_image_error_technical_fields'))
                ? semigallia_image_error_technical_fields($error)
                : array(),
        ),
        'fallback' => !empty($error['previous_kept']),
        'groups' => $groups,
        'can_reoptimize' => semigallia_image_diagnostics_can_view($context),
        'can_compare' => semigallia_image_diagnostics_can_experiment() && !empty($support['webp']) && !empty($support['avif']),
        'compare_unavailable' => empty($support['avif'])
            ? 'AVIF salīdzināšana nav pieejama, jo serveris neatbalsta šo attēla formātu.'
            : (semigallia_image_diagnostics_can_experiment() ? '' : 'Formātu salīdzināšana ir pieejama administratoram.'),
        'webp_supported' => !empty($support['webp']),
        'avif_supported' => !empty($support['avif']),
    );
}

/**
 * Collapsed diagnostics panel. Details load only after expand.
 */
function semigallia_render_image_diagnostics(int $attachment_id, string $context, string $panel_id = ''): void
{
    if (!semigallia_image_diagnostics_can_view($context)) {
        return;
    }

    $panel_id = $panel_id !== '' ? $panel_id : 'semigallia-image-diagnostics-' . $context;
    ?>
    <div
        class="semigallia-image-diagnostics"
        data-semigallia-image-diagnostics
        data-attachment-id="<?php echo esc_attr((string) max(0, $attachment_id)); ?>"
        data-context="<?php echo esc_attr($context); ?>"
        <?php echo $attachment_id > 0 ? '' : 'hidden'; ?>
    >
        <details class="semigallia-image-diagnostics__details">
            <summary>Attēla optimizācijas informācija</summary>
            <div class="semigallia-image-diagnostics__body" data-semigallia-image-diagnostics-body>
                <p class="description">Atveriet šo sadaļu, lai ielādētu šī attēla optimizācijas datus.</p>
            </div>
            <p class="semigallia-image-diagnostics__actions">
                <button type="button" class="button" data-semigallia-reoptimize>Atkārtoti optimizēt attēlu</button>
                <button type="button" class="button" data-semigallia-compare-formats hidden>Salīdzināt attēlu formātus</button>
            </p>
            <p class="description" data-semigallia-compare-unavailable hidden></p>
            <div class="semigallia-image-diagnostics__notice" data-semigallia-image-diagnostics-notice hidden></div>
            <div class="semigallia-image-diagnostics__compare" data-semigallia-image-compare hidden></div>
        </details>
    </div>
    <?php
}

/**
 * Album photograph diagnostics stay on demand for one selected photograph.
 *
 * @param array<int, int> $photo_ids
 */
function semigallia_render_album_photo_diagnostics(array $photo_ids): void
{
    if (!semigallia_image_diagnostics_can_view('album_photo')) {
        return;
    }
    ?>
    <div class="semigallia-album-photo-diagnostics" data-semigallia-album-photo-diagnostics>
        <p>
            <label for="semigallia-album-photo-diagnostics-id"><strong>Fotogrāfijas optimizācijas informācija</strong></label><br>
            <select id="semigallia-album-photo-diagnostics-id" data-semigallia-album-photo-diagnostics-select>
                <option value="">Izvēlieties fotogrāfiju</option>
                <?php foreach ($photo_ids as $photo_id) : ?>
                    <option value="<?php echo esc_attr((string) $photo_id); ?>"><?php echo esc_html('ID ' . $photo_id); ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <?php semigallia_render_image_diagnostics(0, 'album_photo', 'semigallia-image-diagnostics-album-photo'); ?>
    </div>
    <?php
}

/**
 * Validate an administration diagnostics request.
 *
 * @return array{ok: bool, attachment_id: int, context: string, message: string}
 */
function semigallia_image_diagnostics_request(): array
{
    $result = array(
        'ok' => false,
        'attachment_id' => 0,
        'context' => '',
        'message' => 'Pieprasījums nav derīgs.',
    );

    if (!is_user_logged_in()) {
        $result['message'] = 'Jums nav atļauts pārvaldīt šo Semigallia saturu.';

        return $result;
    }

    $nonce = isset($_REQUEST['nonce']) ? sanitize_text_field(wp_unslash((string) $_REQUEST['nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'semigallia_image_diagnostics')) {
        $result['message'] = 'Drošības pārbaude neizdevās.';

        return $result;
    }

    $context = isset($_REQUEST['context']) ? sanitize_key(wp_unslash((string) $_REQUEST['context'])) : '';
    if (!semigallia_image_diagnostics_can_view($context)) {
        $result['message'] = 'Jums nav atļauts pārvaldīt šo Semigallia saturu.';

        return $result;
    }

    $attachment_id = isset($_REQUEST['attachment_id']) ? absint($_REQUEST['attachment_id']) : 0;
    if ($attachment_id <= 0 || !wp_attachment_is_image($attachment_id)) {
        $result['message'] = 'Attēls nav atrasts.';

        return $result;
    }

    $result['ok'] = true;
    $result['attachment_id'] = $attachment_id;
    $result['context'] = $context;
    $result['message'] = '';

    return $result;
}

/**
 * Load diagnostics after the panel is expanded.
 */
function semigallia_ajax_image_diagnostics(): void
{
    $request = semigallia_image_diagnostics_request();
    if (!$request['ok']) {
        wp_send_json_error(array('message' => $request['message']), 403);
    }

    wp_send_json_success(semigallia_image_diagnostics_payload($request['attachment_id'], $request['context']));
}
add_action('wp_ajax_semigallia_image_diagnostics', 'semigallia_ajax_image_diagnostics');

/**
 * Reoptimize only the selected photograph.
 */
function semigallia_ajax_reoptimize_image(): void
{
    $request = semigallia_image_diagnostics_request();
    if (!$request['ok']) {
        wp_send_json_error(array('message' => $request['message']), 403);
    }

    $operation = isset($_REQUEST['operation']) ? sanitize_key(wp_unslash((string) $_REQUEST['operation'])) : '';
    if ($operation !== 'reoptimize') {
        wp_send_json_error(array('message' => 'Pieprasījums nav derīgs.'), 400);
    }

    $outcome = semigallia_reoptimize_selected_image($request['attachment_id']);
    $payload = semigallia_image_diagnostics_payload($request['attachment_id'], $request['context']);
    if (!empty($outcome['already'])) {
        wp_send_json_success(
            array(
                'message' => 'Attēlam jau ir pieejama optimizēta versija.',
                'diagnostics' => $payload,
            )
        );
    }
    if (!empty($outcome['queued'])) {
        wp_send_json_success(
            array(
                'message' => 'Attēls pievienots optimizācijas rindai.',
                'diagnostics' => $payload,
            )
        );
    }
    if (!empty($outcome['ok'])) {
        wp_send_json_success(
            array(
                'message' => 'Attēls veiksmīgi optimizēts.',
                'diagnostics' => $payload,
            )
        );
    }

    $error = isset($outcome['error']) && is_array($outcome['error']) ? $outcome['error'] : semigallia_image_error($request['attachment_id']);
    if ($error === array()) {
        $error = array(
            'code' => isset($outcome['code']) && is_string($outcome['code']) ? $outcome['code'] : 'unknown',
            'attachment_id' => $request['attachment_id'],
            'previous_kept' => !empty($outcome['previous_kept']),
        );
    } elseif (!empty($outcome['previous_kept'])) {
        $error['previous_kept'] = true;
    }
    $copy = function_exists('semigallia_image_error_admin_copy')
        ? semigallia_image_error_admin_copy($error)
        : array(
            'title' => 'Attēlu neizdevās optimizēt',
            'descriptions' => array('Attēla optimizācija neizdevās. Precīzu kļūdas iemeslu neizdevās noteikt.'),
        );
    $technical = array();
    if (function_exists('semigallia_image_error_can_view_technical') && semigallia_image_error_can_view_technical() && function_exists('semigallia_image_error_technical_fields')) {
        $technical = semigallia_image_error_technical_fields($error);
    }
    wp_send_json_error(
        array(
            'message' => $copy['title'],
            'title' => $copy['title'],
            'descriptions' => $copy['descriptions'],
            'technical' => $technical,
            'diagnostics' => $payload,
        )
    );
}
add_action('wp_ajax_semigallia_reoptimize_image', 'semigallia_ajax_reoptimize_image');

/**
 * Isolated WebP and AVIF comparison. Temporary files are removed afterwards.
 *
 * @return array<string, mixed>
 */
function semigallia_compare_image_formats(int $attachment_id, int $width): array
{
    $support = semigallia_image_format_support();
    $result = array(
        'supported' => !empty($support['webp']) && !empty($support['avif']),
        'rows' => array(),
        'message' => '',
    );
    if (!$result['supported']) {
        $result['message'] = 'AVIF salīdzināšana nav pieejama, jo serveris neatbalsta šo attēla formātu.';

        return $result;
    }

    $source = semigallia_hero_raster_source_path($attachment_id);
    $source_status = $source !== '' ? semigallia_image_file_status($source) : array('valid' => false);
    if (empty($source_status['valid'])) {
        $result['message'] = 'Oriģinālais attēls nav atrasts.';

        return $result;
    }

    $width = max(1, $width);
    $directory = sys_get_temp_dir();
    $token = 'semigallia-compare-' . $attachment_id . '-' . $width;
    $quality = 75;

    foreach (array('webp' => 'image/webp', 'avif' => 'image/avif') as $format => $mime) {
        $started = microtime(true);
        $memory_before = memory_get_usage(true);
        $editor = wp_get_image_editor($source);
        $row = array(
            'format' => strtoupper($format),
            'dimensions' => 'Nav zināms',
            'filesize' => 'Nav zināms',
            'savings' => 'Nav zināms',
            'duration' => 'Nav zināms',
            'memory' => 'Nav zināms',
            'valid' => false,
            'preview' => '',
        );
        if (is_wp_error($editor)) {
            $result['rows'][] = $row;
            continue;
        }
        $resized = $editor->resize($width, 0, false);
        if (is_wp_error($resized)) {
            $result['rows'][] = $row;
            continue;
        }
        $editor->set_quality($quality);
        $path = $directory . '/' . $token . '.' . $format;
        if (is_file($path)) {
            wp_delete_file($path);
        }
        $saved = $editor->save($path, $mime);
        $duration = microtime(true) - $started;
        $memory = memory_get_usage(true) - $memory_before;
        $info = is_file($path) ? getimagesize($path) : false;
        $valid = !is_wp_error($saved)
            && is_array($info)
            && ($info['mime'] ?? '') === $mime
            && (int) ($info[0] ?? 0) === $width;
        $bytes = $valid ? (int) filesize($path) : 0;
        $row['dimensions'] = $valid ? ((int) $info[0] . ' × ' . (int) $info[1]) : 'Nav zināms';
        $row['filesize'] = semigallia_image_diagnostics_size_label($bytes);
        $row['bytes'] = $bytes;
        $row['duration'] = number_format($duration, 3, '.', '') . ' s';
        $row['memory'] = $memory > 0 ? semigallia_image_diagnostics_size_label($memory) : 'Nav zināms';
        $row['valid'] = $valid;
        if ($valid) {
            $row['preview'] = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($path));
        }
        if (is_file($path)) {
            wp_delete_file($path);
        }
        $result['rows'][] = $row;
    }

    if (isset($result['rows'][0]['bytes'], $result['rows'][1]['bytes']) && $result['rows'][0]['bytes'] > 0 && $result['rows'][1]['bytes'] > 0) {
        $webp_bytes = (int) $result['rows'][0]['bytes'];
        $avif_bytes = (int) $result['rows'][1]['bytes'];
        $result['rows'][0]['savings'] = '—';
        $reduction = (($webp_bytes - $avif_bytes) * 100) / $webp_bytes;
        $result['rows'][1]['savings'] = number_format($reduction, 1, '.', '') . '%';
    }

    $result['message'] = 'Salīdzinājums nemaina saglabātos failus un publisko piegādi. Vienādi kvalitātes skaitļi nenozīmē vienādu vizuālo kvalitāti.';

    return $result;
}

/**
 * Explicit format comparison for administrators.
 */
function semigallia_ajax_compare_image_formats(): void
{
    $request = semigallia_image_diagnostics_request();
    if (!$request['ok']) {
        wp_send_json_error(array('message' => $request['message']), 403);
    }
    if (!semigallia_image_diagnostics_can_experiment()) {
        wp_send_json_error(array('message' => 'Formātu salīdzināšana ir pieejama administratoram.'), 403);
    }

    $width = isset($_REQUEST['width']) ? absint($_REQUEST['width']) : 768;
    if (!in_array($width, array(384, 480, 768, 1280), true)) {
        wp_send_json_error(array('message' => 'Pieprasījums nav derīgs.'), 400);
    }

    wp_send_json_success(semigallia_compare_image_formats($request['attachment_id'], $width));
}
add_action('wp_ajax_semigallia_compare_image_formats', 'semigallia_ajax_compare_image_formats');

/**
 * Diagnostics assets stay on Semigallia administration screens.
 */
function semigallia_image_diagnostics_assets(string $hook_suffix): void
{
    $screens = array(
        'toplevel_page_semigallia',
        'semigallia_page_semigallia-contacts',
    );
    $album = function_exists('semigallia_is_cpt_admin_screen') && defined('SEMIGALLIA_ALBUM_TYPE')
        && semigallia_is_cpt_admin_screen($hook_suffix, SEMIGALLIA_ALBUM_TYPE);
    $member = function_exists('semigallia_is_cpt_admin_screen') && defined('SEMIGALLIA_MEMBER_TYPE')
        && semigallia_is_cpt_admin_screen($hook_suffix, SEMIGALLIA_MEMBER_TYPE);
    if (!in_array($hook_suffix, $screens, true) && !$album && !$member) {
        return;
    }
    if (in_array($hook_suffix, array('edit.php'), true)) {
        return;
    }

    wp_enqueue_script(
        'semigallia-image-diagnostics',
        plugins_url('assets/image-diagnostics.js', SEMIGALLIA_CORE_FILE),
        array('semigallia-admin'),
        semigallia_plugin_asset_version('assets/image-diagnostics.js'),
        true
    );
    wp_localize_script(
        'semigallia-image-diagnostics',
        'semigalliaImageDiagnostics',
        array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('semigallia_image_diagnostics'),
        )
    );
}
add_action('admin_enqueue_scripts', 'semigallia_image_diagnostics_assets', 20);
