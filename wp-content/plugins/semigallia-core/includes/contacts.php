<?php
/**
 * Contacts section settings.
 *
 * The photograph and contact details are shared by both languages.
 * Hiding a contact keeps its saved value.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Approved defaults used until an editor saves the contacts group.
 *
 * @return array{email: string, facebook: string, instagram: string, phone: string}
 */
function semigallia_contacts_defaults(): array
{
    return array(
        'email' => 'semigalliabiedriba@gmail.com',
        'facebook' => '',
        'instagram' => 'https://www.instagram.com/rk_semigallia/',
        'phone' => '',
    );
}

/**
 * @return array<string, bool>
 */
function semigallia_contacts_default_visibility(): array
{
    return array(
        'email' => true,
        'facebook' => false,
        'instagram' => true,
        'phone' => false,
    );
}

/**
 * Accept a normal e-mail address. An empty value is allowed.
 */
function semigallia_contacts_valid_email(string $email): bool
{
    return $email === '' || is_email($email) !== false;
}

/**
 * Accept an https Facebook profile address. An empty value is allowed.
 */
function semigallia_contacts_valid_facebook(string $url): bool
{
    if ($url === '') {
        return true;
    }

    $parts = wp_parse_url($url);
    if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https') {
        return false;
    }

    $host = strtolower((string) ($parts['host'] ?? ''));

    return in_array($host, array('facebook.com', 'www.facebook.com', 'm.facebook.com'), true);
}

/**
 * Accept digits, spaces, and common telephone punctuation. An empty value is allowed.
 */
function semigallia_contacts_valid_phone(string $phone): bool
{
    if ($phone === '') {
        return true;
    }

    return (bool) preg_match('/^\+?[0-9][0-9\s().-]{4,30}$/', $phone);
}

/**
 * @param array<string, mixed> $group
 */
function semigallia_contacts_flag(array $group, string $type, bool $default): bool
{
    $key = 'show_' . $type;
    if (!isset($group[$key])) {
        return $default;
    }

    return (string) $group[$key] === '1';
}

/**
 * Short visible Facebook path, without using the mockup example as content.
 */
function semigallia_contacts_facebook_text(string $url): string
{
    $parts = wp_parse_url($url);
    $path = trim((string) ($parts['path'] ?? ''), '/');
    if ($path === '') {
        return $url;
    }

    return '/' . $path;
}

/**
 * Visible Instagram handle derived from the saved profile address.
 */
function semigallia_contacts_instagram_text(string $url): string
{
    $parts = wp_parse_url($url);
    $path = trim((string) ($parts['path'] ?? ''), '/');
    $handle = explode('/', $path)[0] ?? '';
    if ($handle !== '' && !in_array($handle, array('p', 'reel', 'reels', 'stories'), true)) {
        return '@' . $handle;
    }

    return $url;
}

/**
 * Telephone href with only digits and a leading plus.
 */
function semigallia_contacts_phone_href(string $phone): string
{
    $number = preg_replace('/[^0-9+]/', '', $phone);

    return 'tel:' . (is_string($number) ? $number : '');
}

/**
 * Stored contacts, with defaults when the group has not been saved.
 *
 * @return array<string, mixed>
 */
function semigallia_contacts_group(): array
{
    $stored = semigallia_content_option();
    if (!is_array($stored) || !isset($stored['contacts']) || !is_array($stored['contacts'])) {
        return array();
    }

    return $stored['contacts'];
}

/**
 * Contacts that are both visible and filled.
 *
 * @return list<array{type: string, href: string, text: string, external: bool}>
 */
function semigallia_contacts_items(): array
{
    $group = semigallia_contacts_group();
    $defaults = semigallia_contacts_defaults();
    $visibility = semigallia_contacts_default_visibility();
    $saved = $group !== array();
    $items = array();

    $values = array(
        'email' => $saved ? (isset($group['email']) && is_string($group['email']) ? $group['email'] : '') : $defaults['email'],
        'facebook' => $saved ? (isset($group['facebook']) && is_string($group['facebook']) ? $group['facebook'] : '') : $defaults['facebook'],
        'instagram' => $saved ? (isset($group['instagram']) && is_string($group['instagram']) ? $group['instagram'] : '') : $defaults['instagram'],
        'phone' => $saved ? (isset($group['phone']) && is_string($group['phone']) ? $group['phone'] : '') : $defaults['phone'],
    );

    foreach (array('email', 'facebook', 'instagram', 'phone') as $type) {
        $value = trim($values[$type]);
        if ($value === '' || !semigallia_contacts_flag($group, $type, $visibility[$type])) {
            continue;
        }

        if ($type === 'email' && !semigallia_contacts_valid_email($value)) {
            continue;
        }
        if ($type === 'facebook' && !semigallia_contacts_valid_facebook($value)) {
            continue;
        }
        if ($type === 'instagram' && !semigallia_instagram_valid_url($value)) {
            continue;
        }
        if ($type === 'phone' && !semigallia_contacts_valid_phone($value)) {
            continue;
        }

        if ($type === 'email') {
            $items[] = array(
                'type' => $type,
                'href' => 'mailto:' . sanitize_email($value),
                'text' => $value,
                'external' => false,
            );
            continue;
        }

        if ($type === 'phone') {
            $items[] = array(
                'type' => $type,
                'href' => semigallia_contacts_phone_href($value),
                'text' => $value,
                'external' => false,
            );
            continue;
        }

        $items[] = array(
            'type' => $type,
            'href' => $value,
            'text' => $type === 'facebook' ? semigallia_contacts_facebook_text($value) : semigallia_contacts_instagram_text($value),
            'external' => true,
        );
    }

    return $items;
}

/**
 * Selected photograph, or 0 when the placeholder should be used.
 */
function semigallia_contacts_image_id(): int
{
    $group = semigallia_contacts_group();
    $image_id = isset($group['image_id']) ? (int) $group['image_id'] : 0;
    if ($image_id && wp_attachment_is_image($image_id)) {
        return $image_id;
    }

    return 0;
}

/**
 * Shared Contacts photograph crops. Missing settings keep the centered 4:3 crop.
 * A legacy single crop becomes the desktop base and is inherited.
 *
 * @return array<string, array{fit: string, x: int, y: int, zoom: int}>
 */
function semigallia_contacts_crops(): array
{
    $defaults = semigallia_image_crop_defaults('contacts');
    $group = semigallia_contacts_group();
    if (!isset($group['crop']) || !is_array($group['crop'])) {
        return array('desktop' => $defaults);
    }

    return semigallia_image_saved_device_crops($group['crop'], $defaults);
}

/**
 * Desktop Contacts crop, used as the inherited base.
 *
 * @return array{fit: string, x: int, y: int, zoom: int}
 */
function semigallia_contacts_crop(): array
{
    $crops = semigallia_contacts_crops();

    return $crops['desktop'];
}

/**
 * Values shown in the administration form.
 *
 * @return array<string, mixed>
 */
function semigallia_contacts_admin_settings(): array
{
    $group = semigallia_contacts_group();
    $defaults = semigallia_contacts_defaults();
    $visibility = semigallia_contacts_default_visibility();
    $saved = $group !== array();
    $settings = array(
        'image_id' => semigallia_contacts_image_id(),
    );

    foreach ($defaults as $type => $default) {
        $settings[$type] = $saved && isset($group[$type]) && is_string($group[$type]) ? $group[$type] : $default;
        $settings['show_' . $type] = semigallia_contacts_flag($group, $type, $visibility[$type]);
    }

    return $settings;
}

/**
 * Screen-reader name for a contact. It is not shown visually.
 */
function semigallia_contacts_accessible_label(string $type): string
{
    $labels = array(
        'email' => array('lv' => 'E-pasts', 'en' => 'Email'),
        'facebook' => array('lv' => 'Facebook', 'en' => 'Facebook'),
        'instagram' => array('lv' => 'Instagram', 'en' => 'Instagram'),
        'phone' => array('lv' => 'Tālrunis', 'en' => 'Phone'),
    );
    $language = semigallia_current_language();

    return $labels[$type][$language] ?? $labels[$type]['lv'];
}

/**
 * Icon shared by every contact row.
 */
function semigallia_contacts_icon(string $type): string
{
    $icons = array(
        'email' => '<rect x="3.5" y="5.5" width="17" height="13" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M4 7l8 6 8-6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>',
        'facebook' => '<circle cx="12" cy="12" r="8.2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M13.2 17.2v-4.1h1.4l.2-1.7h-1.6V10.3c0-.5.2-.8.8-.8H14.8V8c-.3 0-.8-.1-1.3-.1-1.3 0-2.2.8-2.2 2.2v1.3H9.8v1.7h1.5v4.1h1.9z" fill="currentColor"/>',
        'instagram' => '<rect x="4" y="4" width="16" height="16" rx="4.5" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="3.4" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="16.6" cy="7.4" r="0.9" fill="currentColor"/>',
        'phone' => '<path d="M8.2 4.8h2.1l1 3.1-1.6 1a11.2 11.2 0 0 0 5.4 5.4l1-1.6 3.1 1v2.1c0 .7-.6 1.3-1.3 1.3A12.9 12.9 0 0 1 6.9 6.1c0-.7.6-1.3 1.3-1.3z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>',
    );

    $markup = $icons[$type] ?? '';

    return '<svg class="contacts__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $markup . '</svg>';
}

/**
 * Tags used by the contact icons.
 *
 * @return array<string, array<string, bool>>
 */
function semigallia_contacts_icon_allowed_html(): array
{
    return array(
        'svg' => array(
            'class' => true,
            'viewbox' => true,
            'aria-hidden' => true,
            'focusable' => true,
        ),
        'rect' => array(
            'x' => true,
            'y' => true,
            'width' => true,
            'height' => true,
            'rx' => true,
            'fill' => true,
            'stroke' => true,
            'stroke-width' => true,
        ),
        'path' => array(
            'd' => true,
            'fill' => true,
            'stroke' => true,
            'stroke-width' => true,
            'stroke-linejoin' => true,
        ),
        'circle' => array(
            'cx' => true,
            'cy' => true,
            'r' => true,
            'fill' => true,
            'stroke' => true,
            'stroke-width' => true,
        ),
    );
}

/**
 * Contacts administration page.
 */
function semigallia_render_contacts_page(): void
{
    semigallia_require_cap('semigallia_edit_contacts');

    $settings = semigallia_contacts_admin_settings();
    $preview = $settings['image_id'] ? wp_get_attachment_image_url($settings['image_id'], 'medium') : '';
    $fields = array(
        'email' => array('E-pasta adrese', 'email', 'Rādīt e-pastu'),
        'facebook' => array('Facebook profila saite', 'url', 'Rādīt Facebook'),
        'instagram' => array('Instagram profila saite', 'url', 'Rādīt Instagram'),
        'phone' => array('Tālruņa numurs', 'text', 'Rādīt tālruni'),
    );
    ?>
    <div class="wrap semigallia-admin">
        <h1>Kontakti</h1>
        <p>Šeit varat mainīt kontaktu sadaļas virsrakstu un aprakstu abās valodās. Fotogrāfija un kontaktinformācija ir kopīga. Izslēgts slēdzis paslēpj kontaktu, bet saglabāto vērtību nedzēš.</p>
        <?php
        semigallia_admin_notices(
            array(
                'email' => array('error', 'E-pasta adrese nav derīga. Pārējās izmaiņas ir saglabātas, bet e-pasts nav nomainīts.'),
                'facebook' => array('error', 'Facebook saitei jābūt https adresē facebook.com. Pārējās izmaiņas ir saglabātas, bet Facebook saite nav nomainīta.'),
                'instagram' => array('error', 'Instagram saitei jābūt https adresē instagram.com. Pārējās izmaiņas ir saglabātas, bet Instagram saite nav nomainīta.'),
                'phone' => array('error', 'Tālruņa numurā drīkst būt cipari, atstarpes, plusa zīme un iekavas. Pārējās izmaiņas ir saglabātas, bet numurs nav nomainīts.'),
            )
        );
        ?>
        <?php semigallia_render_section_visibility_form('contacts'); ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('semigallia_save_contacts', 'semigallia_contacts_nonce'); ?>
            <input type="hidden" name="action" value="semigallia_save_contacts">
            <?php
            semigallia_render_language_fields(
                'contacts',
                array(
                    'title' => array('Sadaļas virsraksts', 'text'),
                    'intro' => array('Apraksts', 'textarea'),
                ),
                static function (string $name, string $language): string {
                    $key = $name === 'title' ? 'contacts_title' : 'contacts_intro';

                    return semigallia_admin_value('contacts', $name, $language, $key);
                },
                'semigallia-contacts'
            );
            ?>

            <div data-semigallia-media data-semigallia-media-title="Izvēlieties kontaktu fotogrāfiju" data-semigallia-media-button="Izmantot šo attēlu">
            <h2>Fotogrāfija</h2>
            <p class="description">Fotogrāfija ir kopīga abām valodām. Ja attēlu noņemat, publiskajā lapā atgriežas pagaidu attēls.</p>
            <input type="hidden" name="contacts[image_id]" id="semigallia-contact-image" value="<?php echo esc_attr((string) $settings['image_id']); ?>" data-semigallia-media-input>
            <p>
                <button type="button" class="button semigallia-contact-select" data-semigallia-media-select>Izvēlēties attēlu</button>
                <button type="button" class="button semigallia-contact-remove" data-semigallia-media-remove <?php echo $settings['image_id'] ? '' : 'hidden'; ?>>Noņemt attēlu</button>
            </p>
            <?php
            semigallia_render_image_positioning_editor(
                array(
                    'id_prefix' => 'semigallia-contacts-crop',
                    'name_prefix' => 'contacts[crop]',
                    'devices' => true,
                    'crops' => semigallia_contacts_crops(),
                    'defaults' => semigallia_image_crop_defaults('contacts'),
                    'preview_class' => 'semigallia-contacts-preview',
                    'has_image' => $settings['image_id'] > 0,
                    'preview_src' => is_string($preview) ? $preview : '',
                    'help' => 'Velc attēlu vai izmanto slīdņus. Priekšskatījums rāda kontaktu sadaļas 4:3 kadru norādītajā ekrāna platumā. Iestatījumi ir kopīgi latviešu un angļu lapai.',
                )
            );
            semigallia_render_image_diagnostics((int) $settings['image_id'], 'contacts');
            ?>
            </div>

            <h2>Kontaktinformācija</h2>
            <table class="form-table" role="presentation">
                <?php foreach ($fields as $type => $field) : ?>
                    <tr>
                        <th scope="row"><label for="semigallia-contacts-<?php echo esc_attr($type); ?>"><?php echo esc_html($field[0]); ?></label></th>
                        <td>
                            <input class="regular-text" type="<?php echo esc_attr($field[1]); ?>" name="contacts[<?php echo esc_attr($type); ?>]" id="semigallia-contacts-<?php echo esc_attr($type); ?>" value="<?php echo esc_attr((string) $settings[$type]); ?>">
                            <input type="hidden" name="contacts[show_<?php echo esc_attr($type); ?>]" value="0">
                            <p>
                                <label for="semigallia-contacts-show-<?php echo esc_attr($type); ?>">
                                    <input type="checkbox" name="contacts[show_<?php echo esc_attr($type); ?>]" id="semigallia-contacts-show-<?php echo esc_attr($type); ?>" value="1" <?php checked($settings['show_' . $type]); ?>>
                                    <?php echo esc_html($field[2]); ?>
                                </label>
                            </p>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <?php submit_button('Saglabāt kontaktu sadaļu'); ?>
        </form>
    </div>
    <?php
}

/**
 * Save contacts. An invalid value is left unchanged and reported.
 */
function semigallia_save_contacts(): void
{
    semigallia_require_cap('semigallia_edit_contacts');
    check_admin_referer('semigallia_save_contacts', 'semigallia_contacts_nonce');

    $posted = isset($_POST['contacts']) && is_array($_POST['contacts']) ? wp_unslash($_POST['contacts']) : array();
    $previous = semigallia_contacts_group();
    $defaults = semigallia_contacts_defaults();
    $notice = 'saved';

    $email = isset($posted['email']) ? sanitize_email((string) $posted['email']) : '';
    if (!semigallia_contacts_valid_email($email)) {
        $email = isset($previous['email']) && is_string($previous['email']) ? $previous['email'] : $defaults['email'];
        $notice = 'email';
    }

    $facebook = isset($posted['facebook']) ? esc_url_raw((string) $posted['facebook']) : '';
    if (!semigallia_contacts_valid_facebook($facebook)) {
        $facebook = isset($previous['facebook']) && is_string($previous['facebook']) ? $previous['facebook'] : '';
        $notice = 'facebook';
    }

    $instagram = isset($posted['instagram']) ? esc_url_raw((string) $posted['instagram']) : '';
    if ($instagram !== '' && !semigallia_instagram_valid_url($instagram)) {
        $instagram = isset($previous['instagram']) && is_string($previous['instagram']) ? $previous['instagram'] : $defaults['instagram'];
        $notice = 'instagram';
    }

    $phone = isset($posted['phone']) ? sanitize_text_field((string) $posted['phone']) : '';
    if (!semigallia_contacts_valid_phone($phone)) {
        $phone = isset($previous['phone']) && is_string($previous['phone']) ? $previous['phone'] : '';
        $notice = 'phone';
    }

    $image_id = isset($posted['image_id']) ? absint($posted['image_id']) : 0;
    if ($image_id && !wp_attachment_is_image($image_id)) {
        $image_id = isset($previous['image_id']) ? absint($previous['image_id']) : 0;
        if ($image_id && !wp_attachment_is_image($image_id)) {
            $image_id = 0;
        }
        if ($notice === 'saved') {
            $notice = 'image';
        }
    }

    $flags = array();
    foreach (array_keys(semigallia_contacts_default_visibility()) as $type) {
        $flags['show_' . $type] = isset($posted['show_' . $type]) && (string) $posted['show_' . $type] === '1' ? '1' : '0';
    }

    $crop_defaults = semigallia_image_crop_defaults('contacts');
    $crop = isset($previous['crop']) && is_array($previous['crop'])
        ? semigallia_image_saved_device_crops($previous['crop'], $crop_defaults)
        : array('desktop' => $crop_defaults);
    if (isset($posted['crop']) && is_array($posted['crop'])) {
        $crop = isset($posted['crop']['desktop']) && is_array($posted['crop']['desktop'])
            ? semigallia_posted_device_crops($posted['crop'], $crop_defaults)
            : array('desktop' => semigallia_sanitize_image_crop($posted['crop'], $crop_defaults));
    }

    semigallia_save_content_group(
        'contacts',
        semigallia_with_stored_enabled(
            'contacts',
            array_merge(
                array(
                    'title' => semigallia_posted_pair($posted, 'title', false),
                    'intro' => semigallia_posted_pair($posted, 'intro', true),
                    'image_id' => $image_id,
                    'crop' => $crop,
                    'email' => $email,
                    'facebook' => $facebook,
                    'instagram' => $instagram,
                    'phone' => $phone,
                ),
                $flags
            )
        )
    );

    if ($notice === 'image') {
        semigallia_store_image_admin_notice(
            array(
                'kind' => 'upload',
                'code' => 'unsupported',
                'detail' => 'The selected file is not a valid image.',
                'previous_kept' => !empty($previous['image_id']),
                'attachment_id' => $image_id,
            )
        );
    } elseif ($image_id) {
        $optimized = semigallia_optimize_saved_image($image_id, true);
        if ($optimized) {
            if ($notice === 'saved') {
                $notice = 'image_saved';
            }
        } else {
            $error = semigallia_image_error($image_id);
            semigallia_store_image_admin_notice(
                array_merge(
                    $error,
                    array(
                        'kind' => 'optimize',
                        'attachment_id' => $image_id,
                        'fallback' => true,
                    )
                )
            );
            $notice = 'optimize';
        }
    }

    semigallia_admin_redirect('semigallia-contacts', $notice);
}
add_action('admin_post_semigallia_save_contacts', 'semigallia_save_contacts');
