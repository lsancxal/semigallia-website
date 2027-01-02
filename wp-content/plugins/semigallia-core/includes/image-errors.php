<?php
/**
 * Structured image optimization errors, Latvian admin copy, and retry status.
 *
 * Processing stays in images.php. This module is the single source of truth for
 * error codes, descriptions, recommended actions, and diagnostic labels.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Stable error codes and Latvian administrator copy.
 *
 * @return array<string, array{reason: string, action: string}>
 */
function semigallia_image_error_catalog(): array
{
    return array(
        'missing_source' => array(
            'reason' => 'Oriģinālais attēla fails nav atrodams.',
            'action' => 'Pārbaudiet, vai oriģinālais fails joprojām ir multivides bibliotēkā, un izvēlieties attēlu vēlreiz.',
        ),
        'missing_derivative' => array(
            'reason' => 'Trūkst obligātā attēla izmēra.',
            'action' => 'Atkārtoti optimizējiet šo attēlu. Ja kļūda paliek, pārbaudiet diagnostikas tabulu.',
        ),
        'unreadable_source' => array(
            'reason' => 'Oriģinālo attēla failu neizdevās nolasīt.',
            'action' => 'Pārbaudiet failu un augšupielādējiet attēlu vēlreiz no oriģināla.',
        ),
        'corrupt' => array(
            'reason' => 'Attēla failu neizdevās nolasīt. Fails var būt bojāts.',
            'action' => 'Augšupielādējiet attēlu vēlreiz no oriģinālā faila.',
        ),
        'permission' => array(
            'reason' => 'Serverim nav nepieciešamo failu rakstīšanas tiesību.',
            'action' => 'Pārbaudiet mapes un faila rakstīšanas tiesības. Nemainiet tās no šīs lapas.',
        ),
        'unwritable_directory' => array(
            'reason' => 'Attēla mape nav rakstāma.',
            'action' => 'Pārbaudiet mapes rakstīšanas tiesības. Nemainiet tās no šīs lapas.',
        ),
        'unwritable_destination' => array(
            'reason' => 'Esošais attēla fails nav rakstāms.',
            'action' => 'Pārbaudiet faila rakstīšanas tiesības. Nemainiet tās no šīs lapas.',
        ),
        'unsupported' => array(
            'reason' => 'Fails nav JPEG, PNG vai WebP attēls.',
            'action' => 'Izvēlieties JPEG, PNG vai WebP attēlu.',
        ),
        'upload_size' => array(
            'reason' => 'Fails pārsniedz atļauto augšupielādes izmēru.',
            'action' => 'Samaziniet faila izmēru un augšupielādējiet to vēlreiz.',
        ),
        'decode' => array(
            'reason' => 'Attēlu neizdevās atvērt apstrādei.',
            'action' => 'Pārbaudiet failu un saglabājiet attēlu vēlreiz.',
        ),
        'resize' => array(
            'reason' => 'Attēla izmērus neizdevās izveidot.',
            'action' => 'Saglabājiet attēlu vēlreiz. Ja kļūda atkārtojas, izvēlieties citu failu.',
        ),
        'crop' => array(
            'reason' => 'Attēla apgriešanu neizdevās pabeigt.',
            'action' => 'Saglabājiet attēlu vēlreiz. Servera apgriešana šajā posmā netiek izmantota publiskajam banerim.',
        ),
        'quality' => array(
            'reason' => 'Kompresijas kvalitāti neizdevās piemērot.',
            'action' => 'Atkārtoti optimizējiet šo attēlu.',
        ),
        'webp_encode' => array(
            'reason' => 'WebP failu neizdevās izveidot.',
            'action' => 'Atkārtoti optimizējiet šo attēlu. Ja kļūda paliek, pārbaudiet servera WebP atbalstu.',
        ),
        'webp_unsupported' => array(
            'reason' => 'Serveris neatbalsta WebP attēla formātu.',
            'action' => 'Pārbaudiet servera attēlu apstrādes atbalstu.',
        ),
        'avif_encode' => array(
            'reason' => 'AVIF failu neizdevās izveidot.',
            'action' => 'AVIF netiek izmantots publiskajai piegādei. Atkārtojiet salīdzināšanu tikai tad, ja serveris to atbalsta.',
        ),
        'temp_file' => array(
            'reason' => 'Pagaidu attēla failu neizdevās izveidot vai aizstāt.',
            'action' => 'Atkārtoti optimizējiet šo attēlu.',
        ),
        'output_invalid' => array(
            'reason' => 'Izveidotais attēla fails nebija derīgs.',
            'action' => 'Atkārtoti optimizējiet šo attēlu.',
        ),
        'invalid_dimensions' => array(
            'reason' => 'Izveidotā attēla izmēri nesakrita ar pieprasītajiem.',
            'action' => 'Atkārtoti optimizējiet šo attēlu.',
        ),
        'replace_failed' => array(
            'reason' => 'Jauno attēla failu neizdevās saglabāt iepriekšējā vietā.',
            'action' => 'Atkārtoti optimizējiet šo attēlu. Iepriekšējais fails paliek, ja tas joprojām ir derīgs.',
        ),
        'metadata_update' => array(
            'reason' => 'Attēla metadatus neizdevās atjaunināt.',
            'action' => 'Atkārtoti optimizējiet šo attēlu.',
        ),
        'metadata_verification' => array(
            'reason' => 'Attēla metadatus neizdevās pārbaudīt pēc optimizācijas.',
            'action' => 'Atveriet diagnostiku un pārbaudiet katru attēla izmēru.',
        ),
        'profile_verification' => array(
            'reason' => 'Obligātie attēla izmēri neatbilst pašreizējam kompresijas profilam.',
            'action' => 'Atkārtoti optimizējiet šo attēlu un pārbaudiet ierakstīto kvalitāti diagnostikā.',
        ),
        'missing_quality' => array(
            'reason' => 'Ierakstītā kompresijas kvalitāte nav zināma.',
            'action' => 'Atkārtoti optimizējiet šo attēlu, lai ierakstītu faktisko kvalitāti.',
        ),
        'backup_failed' => array(
            'reason' => 'Rezerves kopiju neizdevās izveidot.',
            'action' => 'Nemēģiniet automātisku atjaunošanu. Pārbaudiet, vai pašreizējie faili joprojām ir lasāmi.',
        ),
        'restore_failed' => array(
            'reason' => 'Neizdevās pilnībā atjaunot attēla failus.',
            'action' => 'Nepieciešama administratora pārbaude. Nemēģiniet automātisku atkārtotu optimizāciju.',
        ),
        'geometry' => array(
            'reason' => 'Attēla izmēri pēc optimizācijas nesakrita ar iepriekšējo versiju.',
            'action' => 'Atkārtoti optimizējiet šo attēlu.',
        ),
        'processing_lock' => array(
            'reason' => 'Šis attēls jau tiek optimizēts.',
            'action' => 'Uzgaidiet, līdz pašreizējā optimizācija beidzas, un pēc tam atsvaidziniet diagnostiku.',
        ),
        'retry_cooldown' => array(
            'reason' => 'Automātiskā atkārtotā optimizācija ir atlikta.',
            'action' => 'Varat pieprasīt atkārtotu optimizāciju šim attēlam. Automātiskā rinda gaidīs nākamo atļauto laiku.',
        ),
        'retry_blocked' => array(
            'reason' => 'Atkārtota optimizācija ir bloķēta.',
            'action' => 'Novērsiet bloķēšanas iemeslu un tikai tad pieprasiet atkārtotu optimizāciju.',
        ),
        'invalid_context' => array(
            'reason' => 'Attēla lietojuma konteksts nav derīgs.',
            'action' => 'Atveriet diagnostiku no attiecīgās administrācijas lapas.',
        ),
        'invalid_attachment' => array(
            'reason' => 'Attēls nav atrasts.',
            'action' => 'Izvēlieties derīgu attēlu un mēģiniet vēlreiz.',
        ),
        'ajax_failure' => array(
            'reason' => 'Neizdevās saņemt atbildi no servera. Optimizācijas rezultātu nevar apstiprināt.',
            'action' => 'Atsvaidziniet lapu un pārbaudiet diagnostiku. Neuzskatiet darbību par veiksmīgu.',
        ),
        'memory' => array(
            'reason' => 'Serverim nepietika atmiņas attēla apstrādei.',
            'action' => 'Mēģiniet vēlreiz vēlāk.',
        ),
        'disk' => array(
            'reason' => 'Serverī nepietika vietas attēla failiem.',
            'action' => 'Atbrīvojiet vietu un saglabājiet attēlu vēlreiz.',
        ),
        'unexpected' => array(
            'reason' => 'Attēla optimizācija neizdevās. Precīzu kļūdas iemeslu neizdevās noteikt.',
            'action' => 'Atveriet diagnostiku un pārbaudiet tehnisko informāciju, ja tā ir pieejama.',
        ),
        'unknown' => array(
            'reason' => 'Attēla optimizācija neizdevās. Precīzu kļūdas iemeslu neizdevās noteikt.',
            'action' => 'Atveriet diagnostiku un pārbaudiet tehnisko informāciju, ja tā ir pieejama.',
        ),
    );
}

/**
 * Normalize a stored or incoming code onto the catalog.
 */
function semigallia_image_error_code(string $code): string
{
    $aliases = array(
        'failed' => 'unknown',
        'invalid' => 'invalid_attachment',
        'blocked' => 'retry_blocked',
        'queued' => 'processing_lock',
        'directory_not_writable' => 'unwritable_directory',
        'not-a-real-code' => 'unknown',
    );
    $code = $aliases[$code] ?? $code;
    $catalog = semigallia_image_error_catalog();

    return isset($catalog[$code]) ? $code : 'unknown';
}

/**
 * Whether a registered size is intentionally skipped because the original is smaller.
 */
function semigallia_image_size_is_intentionally_skipped(int $original_width, int $target_width): bool
{
    return $original_width > 0 && $target_width > $original_width;
}

/**
 * Target width encoded in a registered Semigallia size name.
 */
function semigallia_image_registered_size_width(string $size_name): int
{
    if (preg_match('/-(\d+)$/', $size_name, $matches) === 1) {
        return (int) $matches[1];
    }

    return 0;
}

/**
 * Whether a code is too generic to replace a more specific stored cause.
 */
function semigallia_image_error_is_generic(string $code): bool
{
    return in_array(semigallia_image_error_code($code), array('unknown', 'webp_encode'), true);
}

/**
 * Keep the first meaningful root cause when a later step reports a generic failure.
 *
 * @param array<string, mixed> $existing
 * @param array<string, mixed> $incoming
 * @return array<string, mixed>
 */
function semigallia_merge_image_error(array $existing, array $incoming): array
{
    if ($existing === array()) {
        return $incoming;
    }

    $existing_code = isset($existing['code']) && is_string($existing['code']) ? $existing['code'] : '';
    $incoming_code = isset($incoming['code']) && is_string($incoming['code']) ? $incoming['code'] : '';
    $merged = array_merge($existing, $incoming);

    if (
        $existing_code !== ''
        && !semigallia_image_error_is_generic($existing_code)
        && ($incoming_code === '' || semigallia_image_error_is_generic($incoming_code) || $incoming_code === 'restore_failed')
    ) {
        $merged['code'] = $existing_code;
        $merged['original_code'] = $existing['original_code'] ?? $existing_code;
        if ($incoming_code !== '' && $incoming_code !== $existing_code) {
            $merged['secondary_code'] = $incoming_code;
        }
        if (!empty($existing['detail']) && is_string($existing['detail'])) {
            $merged['detail'] = $existing['detail'];
        }
        if (!empty($existing['stage']) && empty($incoming['stage'])) {
            $merged['stage'] = $existing['stage'];
        }
        if (!empty($existing['size_name']) && empty($incoming['size_name'])) {
            $merged['size_name'] = $existing['size_name'];
        }
    }

    if (!empty($incoming['restore_failed']) || $incoming_code === 'restore_failed') {
        $merged['restore_failed'] = true;
        $merged['secondary_code'] = 'restore_failed';
        if ($existing_code !== '' && $existing_code !== 'restore_failed') {
            $merged['code'] = $existing_code;
            $merged['original_code'] = $existing['original_code'] ?? $existing_code;
        }
    }

    return $merged;
}

/**
 * Fill only meaningful structured fields. Unknown stays unset.
 *
 * @param array<string, mixed> $error
 * @return array<string, mixed>
 */
function semigallia_normalize_image_error(int $attachment_id, array $error): array
{
    $code = isset($error['code']) && is_string($error['code']) ? $error['code'] : 'unknown';
    $error['code'] = semigallia_image_error_code($code);
    $error['attachment_id'] = $attachment_id;
    if (empty($error['timestamp']) || !is_string($error['timestamp'])) {
        $error['timestamp'] = gmdate('c');
    }
    if (empty($error['event_id']) || !is_string($error['event_id'])) {
        $error['event_id'] = $attachment_id . ':' . $error['code'] . ':' . $error['timestamp'];
    }

    $file = function_exists('get_attached_file') ? get_attached_file($attachment_id) : '';
    if (is_string($file) && $file !== '') {
        $error['filename'] = basename($file);
        if (!array_key_exists('source_available', $error)) {
            $error['source_available'] = is_file($file);
        }
        if (!array_key_exists('source_readable', $error)) {
            $error['source_readable'] = is_readable($file);
        }
        $directory = dirname($file);
        if (!array_key_exists('directory_writable', $error) && is_dir($directory)) {
            $error['directory_writable'] = is_writable($directory);
        }
    }

    if (function_exists('semigallia_image_retry_status')) {
        $retry = semigallia_image_retry_status($attachment_id);
        $error['retry_status'] = $retry['status'];
        if ($retry['blocking_reason'] !== '') {
            $error['retry_blocking_reason'] = $retry['blocking_reason'];
        }
        if ($retry['next_retry_at'] !== '') {
            $error['next_retry_at'] = $retry['next_retry_at'];
        }
    }

    return $error;
}

/**
 * Current automatic retry state for one attachment.
 *
 * @return array{status: string, blocking_reason: string, next_retry_at: string, persistent: bool}
 */
function semigallia_image_retry_status(int $attachment_id): array
{
    $status = array(
        'status' => 'available',
        'blocking_reason' => '',
        'next_retry_at' => '',
        'persistent' => false,
    );
    if ($attachment_id <= 0) {
        return $status;
    }

    if (function_exists('get_transient') && get_transient('semigallia_image_lock_' . $attachment_id)) {
        $status['status'] = 'processing';
        $status['blocking_reason'] = 'processing_lock';

        return $status;
    }

    $error = function_exists('semigallia_image_error') ? semigallia_image_error($attachment_id) : array();
    $code = isset($error['code']) && is_string($error['code']) ? $error['code'] : '';
    if (!empty($error['restore_failed']) || in_array($code, array('permission', 'restore_failed', 'unwritable_directory', 'unwritable_destination'), true)) {
        $status['status'] = 'blocked';
        $status['blocking_reason'] = !empty($error['restore_failed']) ? 'restore_failed' : $code;
        $status['persistent'] = true;

        return $status;
    }

    $failed = function_exists('get_transient') ? get_transient('semigallia_image_failed_' . $attachment_id) : false;
    if ($failed) {
        $status['status'] = 'cooldown';
        $status['blocking_reason'] = is_string($failed) && $failed !== '' ? $failed : 'retry_cooldown';
        if (function_exists('get_option')) {
            $timeout = (int) get_option('_transient_timeout_semigallia_image_failed_' . $attachment_id);
            if ($timeout > 0) {
                $status['next_retry_at'] = gmdate('c', $timeout);
            }
        }
    }

    return $status;
}

/**
 * Administrator-facing title, reason, and recommended action.
 *
 * @param array<string, mixed> $error
 * @return array{title: string, reason: string, action: string, descriptions: array<int, string>}
 */
function semigallia_image_error_admin_copy(array $error): array
{
    $catalog = semigallia_image_error_catalog();
    $code = isset($error['code']) && is_string($error['code']) ? semigallia_image_error_code($error['code']) : 'unknown';
    $copy = $catalog[$code] ?? $catalog['unknown'];
    $filename = isset($error['filename']) && is_string($error['filename']) && $error['filename'] !== ''
        ? $error['filename']
        : '';
    $size_name = isset($error['size_name']) && is_string($error['size_name']) ? $error['size_name'] : '';
    $reason = $copy['reason'];
    if ($filename !== '') {
        $reason = $filename . ': ' . $reason;
    }
    if ($size_name !== '') {
        $reason .= ' Neveiksmīgais izmērs: ' . $size_name . '.';
    }
    if (!empty($error['restore_failed']) || (($error['secondary_code'] ?? '') === 'restore_failed')) {
        $reason .= ' ' . $catalog['restore_failed']['reason'];
    }
    if (!empty($error['previous_kept'])) {
        $reason .= ' Tiek izmantota iepriekšējā pārbaudītā attēla versija.';
    }

    $descriptions = array($reason, $copy['action']);
    if (!empty($error['retry_blocking_reason']) && is_string($error['retry_blocking_reason'])) {
        $block = $catalog[semigallia_image_error_code($error['retry_blocking_reason'])]['reason'] ?? $error['retry_blocking_reason'];
        $descriptions[] = 'Bloķēšanas iemesls: ' . $block;
    }
    if (!empty($error['next_retry_at']) && is_string($error['next_retry_at'])) {
        $descriptions[] = 'Nākamais automātiskais mēģinājums: ' . $error['next_retry_at'];
    }

    return array(
        'title' => 'Attēlu neizdevās optimizēt',
        'reason' => $reason,
        'action' => $copy['action'],
        'descriptions' => $descriptions,
    );
}

/**
 * Technical fields for administrators. Absolute paths are never included.
 *
 * @param array<string, mixed> $error
 * @return array<string, string>
 */
function semigallia_image_error_technical_fields(array $error): array
{
    $unknown = 'Nav zināms';
    $yes_no = static function ($value) use ($unknown): string {
        if ($value === true || $value === 1 || $value === '1') {
            return 'Jā';
        }
        if ($value === false || $value === 0 || $value === '0') {
            return 'Nē';
        }

        return $unknown;
    };

    $fields = array(
        'Attēla ID' => isset($error['attachment_id']) ? (string) (int) $error['attachment_id'] : $unknown,
        'Kļūdas kods' => isset($error['code']) && is_string($error['code']) ? $error['code'] : $unknown,
        'Apstrādes posms' => isset($error['stage']) && is_string($error['stage']) && $error['stage'] !== '' ? $error['stage'] : $unknown,
        'Attēla versija' => isset($error['size_name']) && is_string($error['size_name']) && $error['size_name'] !== '' ? $error['size_name'] : $unknown,
        'Attēla izmēri' => isset($error['target_width']) ? ((int) $error['target_width'] . ' px') : $unknown,
        'Attēla formāts' => isset($error['target_format']) && is_string($error['target_format']) ? $error['target_format'] : $unknown,
        'Kompresijas kvalitāte' => isset($error['quality']) ? (string) (int) $error['quality'] : $unknown,
        'Oriģināla pieejamība' => array_key_exists('source_available', $error) ? $yes_no($error['source_available']) : $unknown,
        'Faila rakstīšanas tiesības' => array_key_exists('destination_writable', $error) ? $yes_no($error['destination_writable']) : $unknown,
        'Direktorijas rakstīšanas tiesības' => array_key_exists('directory_writable', $error) ? $yes_no($error['directory_writable']) : $unknown,
        'Rezerves kopijas statuss' => isset($error['backup_result']) && is_string($error['backup_result']) ? $error['backup_result'] : $unknown,
        'Atjaunošanas statuss' => isset($error['restoration_result']) && is_string($error['restoration_result']) ? $error['restoration_result'] : $unknown,
        'Atkārtotas optimizācijas statuss' => isset($error['retry_status']) && is_string($error['retry_status']) ? $error['retry_status'] : $unknown,
        'Bloķēšanas iemesls' => isset($error['retry_blocking_reason']) && is_string($error['retry_blocking_reason']) ? $error['retry_blocking_reason'] : $unknown,
        'Nākamais automātiskais mēģinājums' => isset($error['next_retry_at']) && is_string($error['next_retry_at']) ? $error['next_retry_at'] : $unknown,
        'Kļūdas laiks' => isset($error['timestamp']) && is_string($error['timestamp']) ? $error['timestamp'] : $unknown,
    );

    return $fields;
}

/**
 * Whether the current user may see detailed technical error fields.
 */
function semigallia_image_error_can_view_technical(): bool
{
    return function_exists('current_user_can') && current_user_can('manage_options');
}

/**
 * First unresolved required-derivative failure, if one was recorded.
 *
 * @return array<string, mixed>
 */
function semigallia_image_first_derivative_failure(int $attachment_id): array
{
    if (!function_exists('semigallia_image_outcomes')) {
        return array();
    }

    foreach (semigallia_image_outcomes($attachment_id) as $filename => $outcome) {
        if (!is_array($outcome)) {
            continue;
        }
        $state = isset($outcome['state']) && is_string($outcome['state']) ? $outcome['state'] : '';
        $status = isset($outcome['status']) && is_string($outcome['status']) ? $outcome['status'] : '';
        if (!in_array($state, array('failed', 'blocked', 'unsupported'), true) && $status !== 'failed') {
            continue;
        }

        return array(
            'filename' => is_string($filename) ? $filename : '',
            'size_name' => isset($outcome['size_name']) && is_string($outcome['size_name']) ? $outcome['size_name'] : '',
            'code' => isset($outcome['error_code']) && is_string($outcome['error_code'])
                ? $outcome['error_code']
                : (isset($outcome['reason']) && is_string($outcome['reason']) ? $outcome['reason'] : 'missing_derivative'),
            'stage' => isset($outcome['reason']) && is_string($outcome['reason']) ? $outcome['reason'] : 'derivative',
            'quality' => isset($outcome['configured_quality']) ? (int) $outcome['configured_quality'] : null,
            'target_width' => isset($outcome['width']) ? (int) $outcome['width'] : null,
            'target_format' => isset($outcome['mime']) && is_string($outcome['mime']) ? $outcome['mime'] : 'image/webp',
        );
    }

    return array();
}
