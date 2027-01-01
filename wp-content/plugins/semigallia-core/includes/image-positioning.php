<?php
/**
 * Shared photograph positioning: crop sanitizing, public CSS variables,
 * and the administration editor used by Hero, albums, members, and Contacts.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Default crop for one editor context.
 *
 * @return array{fit: string, x: int, y: int, zoom: int}
 */
function semigallia_image_crop_defaults(string $context): array
{
    if ($context === 'member') {
        return array(
            'fit' => 'cover',
            'x' => 50,
            'y' => 18,
            'zoom' => 100,
        );
    }

    return array(
        'fit' => 'cover',
        'x' => 50,
        'y' => 50,
        'zoom' => 100,
    );
}

/**
 * Bound one crop to the allowed fit, position, and zoom values.
 *
 * @param array<string, mixed> $values
 * @param array{fit?: string, x?: int, y?: int, zoom?: int} $defaults
 * @return array{fit: string, x: int, y: int, zoom: int}
 */
function semigallia_sanitize_image_crop(array $values, array $defaults = array()): array
{
    $fallback = $defaults !== array() ? $defaults : semigallia_image_crop_defaults('hero');
    $crop = array(
        'fit' => ($values['fit'] ?? '') === 'contain' ? 'contain' : 'cover',
    );

    foreach (array('x' => 50, 'y' => 50, 'zoom' => 100) as $key => $generic) {
        $default = isset($fallback[$key]) ? (int) $fallback[$key] : $generic;
        $number = filter_var($values[$key] ?? null, FILTER_VALIDATE_INT);
        $min = $key === 'zoom' ? 100 : 0;
        $max = $key === 'zoom' ? 300 : 100;
        $crop[$key] = $number === false ? $default : max($min, min($max, $number));
    }

    return $crop;
}

/**
 * Sanitize one device crop. Kept for album banner readers.
 *
 * @param array<string, mixed> $values
 * @return array{fit: string, x: int, y: int, zoom: int}
 */
function semigallia_banner_crop(array $values): array
{
    return semigallia_sanitize_image_crop($values, semigallia_image_crop_defaults('album'));
}

/**
 * Device crop map. Missing tablet and mobile overrides inherit desktop.
 *
 * @param array<string, mixed> $saved
 * @param array{fit: string, x: int, y: int, zoom: int} $desktop
 * @return array<string, array{fit: string, x: int, y: int, zoom: int}>
 */
function semigallia_image_device_crops(array $saved, array $desktop): array
{
    $crops = array(
        'desktop' => semigallia_sanitize_image_crop($desktop, $desktop),
    );
    foreach (array('tablet', 'mobile') as $device) {
        if (isset($saved[$device]) && is_array($saved[$device])) {
            $crops[$device] = semigallia_sanitize_image_crop($saved[$device], $crops['desktop']);
        }
    }

    return $crops;
}

/**
 * Saved crops. A legacy single crop becomes the desktop base and is inherited.
 *
 * @param array<string, mixed> $saved
 * @param array{fit: string, x: int, y: int, zoom: int} $defaults
 * @return array<string, array{fit: string, x: int, y: int, zoom: int}>
 */
function semigallia_image_saved_device_crops(array $saved, array $defaults): array
{
    if (isset($saved['desktop']) && is_array($saved['desktop'])) {
        $desktop = semigallia_sanitize_image_crop($saved['desktop'], $defaults);

        return semigallia_image_device_crops($saved, $desktop);
    }

    return array(
        'desktop' => semigallia_sanitize_image_crop($saved, $defaults),
    );
}

/**
 * Whether any stored device uses contain fitting.
 *
 * @param array<string, array{fit?: string}> $crops
 */
function semigallia_image_crops_use_contain(array $crops): bool
{
    foreach ($crops as $crop) {
        if (is_array($crop) && ($crop['fit'] ?? '') === 'contain') {
            return true;
        }
    }

    return false;
}

/**
 * Posted device crops. Tablet and mobile are stored only when overridden.
 *
 * @param array<string, mixed> $posted
 * @return array<string, array{fit: string, x: int, y: int, zoom: int}>
 */
function semigallia_posted_device_crops(array $posted, array $defaults): array
{
    $desktop_posted = isset($posted['desktop']) && is_array($posted['desktop']) ? $posted['desktop'] : array();
    $crops = array(
        'desktop' => semigallia_sanitize_image_crop($desktop_posted, $defaults),
    );
    foreach (array('tablet', 'mobile') as $device) {
        if (!empty($posted[$device]['override']) && isset($posted[$device]) && is_array($posted[$device])) {
            $crops[$device] = semigallia_sanitize_image_crop($posted[$device], $crops['desktop']);
        }
    }

    return $crops;
}

/**
 * CSS custom properties for one crop.
 *
 * @param array{fit: string, x: int, y: int, zoom: int} $crop
 */
function semigallia_image_crop_custom_properties(array $crop, string $prefix = 'crop'): string
{
    return sprintf(
        '--%1$s-position:%2$d%% %3$d%%;--%1$s-fit:%4$s;--%1$s-zoom:%5$s;--%1$s-fill:%6$s',
        $prefix,
        $crop['x'],
        $crop['y'],
        $crop['fit'],
        $crop['zoom'] / 100,
        $crop['fit'] === 'contain' ? 'block' : 'none'
    );
}

/**
 * Device CSS custom properties for a public photograph frame.
 *
 * @param array<string, array{fit: string, x: int, y: int, zoom: int}> $crops
 */
function semigallia_image_device_crop_styles(array $crops): string
{
    $styles = array();
    foreach ($crops as $device => $crop) {
        $styles[] = semigallia_image_crop_custom_properties($crop, (string) $device);
    }

    return implode(';', $styles);
}

/**
 * Shared administration editor for Hero, albums, members, and Contacts.
 *
 * @param array<string, mixed> $args
 */
function semigallia_render_image_positioning_editor(array $args): void
{
    $id_prefix = (string) ($args['id_prefix'] ?? 'semigallia-crop');
    $name_prefix = (string) ($args['name_prefix'] ?? 'semigallia_crop');
    $devices = !empty($args['devices']);
    $crops = isset($args['crops']) && is_array($args['crops']) ? $args['crops'] : array();
    $defaults = isset($args['defaults']) && is_array($args['defaults'])
        ? semigallia_sanitize_image_crop($args['defaults'], $args['defaults'])
        : semigallia_image_crop_defaults((string) ($args['context'] ?? 'hero'));
    $preview_class = (string) ($args['preview_class'] ?? 'semigallia-crop-preview');
    $has_image = !empty($args['has_image']);
    $preview_src = isset($args['preview_src']) ? (string) $args['preview_src'] : '';
    $reset_label = (string) ($args['reset_label'] ?? 'Atjaunot sākotnējos iestatījumus');
    $help = (string) ($args['help'] ?? 'Velc attēlu vai izmanto slīdņus. Lai redzētu visu attēlu, izvēlies “Ietilpināt rāmī” un 100% mērogu.');
    $device_keys = $devices ? array('desktop', 'tablet', 'mobile') : array('all');
    $desktop_crop = $crops['desktop'] ?? $crops['all'] ?? $defaults;
    ?>
    <div
        class="semigallia-positioning"
        data-semigallia-positioning
        data-positioning-defaults="<?php echo esc_attr(wp_json_encode($defaults)); ?>"
        <?php echo $has_image ? '' : 'hidden'; ?>
    >
        <details class="semigallia-positioning__details">
            <summary>Pielāgot fotogrāfijas novietojumu</summary>
            <p class="description"><?php echo esc_html($help); ?></p>
            <?php if ($devices) : ?>
                <label>Priekšskatījums
                    <select data-crop-device>
                        <option value="desktop">Dators (1440 px)</option>
                        <option value="tablet">Planšete (900 px)</option>
                        <option value="mobile">Telefons (390 px)</option>
                    </select>
                </label>
            <?php endif; ?>
            <?php foreach ($device_keys as $device) :
                $crop = $device === 'all'
                    ? ($crops['all'] ?? $desktop_crop)
                    : ($crops[$device] ?? $desktop_crop);
                $crop = semigallia_sanitize_image_crop(is_array($crop) ? $crop : array(), $defaults);
                $field_prefix = $devices ? $name_prefix . '[' . $device . ']' : $name_prefix;
                $panel_hidden = $devices && $device !== 'desktop';
                $fields_disabled = $devices && $device !== 'desktop' && !isset($crops[$device]);
                ?>
                <div
                    class="semigallia-focal"
                    data-semigallia-focal
                    <?php echo $devices ? 'data-crop="' . esc_attr($device) . '"' : ''; ?>
                    <?php echo $panel_hidden ? 'hidden' : ''; ?>
                >
                    <?php if ($devices && $device !== 'desktop') : ?>
                        <p>
                            <label>
                                <input
                                    type="checkbox"
                                    data-override
                                    name="<?php echo esc_attr($field_prefix); ?>[override]"
                                    value="1"
                                    <?php checked(isset($crops[$device])); ?>
                                >
                                Izmantot atsevišķu kadrējumu šai ierīcei
                            </label>
                        </p>
                    <?php endif; ?>
                    <div class="<?php echo esc_attr($preview_class); ?>">
                        <img alt="" data-fill draggable="false" <?php echo $preview_src !== '' ? 'src="' . esc_url($preview_src) . '"' : ''; ?>>
                        <img
                            alt=""
                            data-crop-image
                            draggable="false"
                            <?php echo $preview_src !== '' ? 'src="' . esc_url($preview_src) . '"' : 'hidden'; ?>
                            <?php echo $device === 'desktop' || $device === 'all' ? 'data-semigallia-media-preview' : ''; ?>
                        >
                        <?php
                        if (!empty($args['overlay']) && is_callable($args['overlay'])) {
                            call_user_func($args['overlay'], $device);
                        }
                        ?>
                    </div>
                    <fieldset<?php echo $fields_disabled ? ' disabled' : ''; ?>>
                        <label>Attēla režīms
                            <select name="<?php echo esc_attr($field_prefix); ?>[fit]" data-fit>
                                <option value="cover">Aizpildīt rāmi</option>
                                <option value="contain" <?php selected($crop['fit'], 'contain'); ?>>Ietilpināt rāmī</option>
                            </select>
                        </label>
                        <?php foreach (array('x' => 'Horizontālais novietojums', 'y' => 'Vertikālais novietojums', 'zoom' => 'Mērogs') as $axis => $label) :
                            $id = $id_prefix . '-' . $device . '-' . $axis;
                            $limits = $axis === 'zoom' ? 'min="100" max="300"' : 'min="0" max="100"';
                            ?>
                            <div class="semigallia-focal-row">
                                <label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?></label>
                                <div class="semigallia-focal-controls">
                                    <input type="range" id="<?php echo esc_attr($id); ?>" <?php echo $limits; ?> value="<?php echo (int) $crop[$axis]; ?>" data-semigallia-focal-<?php echo $axis; ?>>
                                    <span class="semigallia-focal-value">
                                        <input
                                            type="number"
                                            aria-label="<?php echo esc_attr($label . ' procentos'); ?>"
                                            name="<?php echo esc_attr($field_prefix . '[' . $axis . ']'); ?>"
                                            <?php echo $limits; ?>
                                            value="<?php echo (int) $crop[$axis]; ?>"
                                            data-semigallia-focal-<?php echo $axis; ?>-input
                                        > %
                                    </span>
                                </div>
                                <p class="semigallia-focal-error" data-semigallia-focal-<?php echo $axis; ?>-error hidden></p>
                            </div>
                        <?php endforeach; ?>
                        <button type="button" class="button" data-semigallia-focal-reset>Atjaunot centru</button>
                        <button type="button" class="button" data-crop-reset><?php echo esc_html($reset_label); ?></button>
                    </fieldset>
                </div>
            <?php endforeach; ?>
        </details>
    </div>
    <?php
}
