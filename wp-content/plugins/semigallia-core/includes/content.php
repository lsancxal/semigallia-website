<?php
/**
 * Stored homepage content, approved defaults, and public readers.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Default copy. Latvian matches the approved prototypes.
 * English is a placeholder until the club provides a translation.
 *
 * @return array<string, array<string, string>>
 */
function semigallia_content_defaults(): array
{
    static $defaults = null;
    if (is_array($defaults)) {
        return $defaults;
    }

    $defaults = array(
        'skip' => array(
            'label' => __('Skip link', 'semigallia'),
            'type' => 'text',
            'lv' => 'Pāriet uz saturu',
            'en' => 'Skip to content',
        ),
        'menu_label' => array(
            'label' => __('Menu button', 'semigallia'),
            'type' => 'text',
            'lv' => 'Izvēlne',
            'en' => 'Menu',
        ),
        'nav_label' => array(
            'label' => __('Navigation label', 'semigallia'),
            'type' => 'text',
            'lv' => 'Galvenā izvēlne',
            'en' => 'Primary navigation',
        ),
        'language_label' => array(
            'label' => __('Language label', 'semigallia'),
            'type' => 'text',
            'lv' => 'Valoda',
            'en' => 'Language',
        ),
        'tagline' => array(
            'label' => __('Tagline', 'semigallia'),
            'type' => 'text',
            'lv' => 'Vēsturiskās rekonstrukcijas klubs',
            'en' => 'Historical reenactment club',
        ),
        'nav_home' => array(
            'label' => __('Home link', 'semigallia'),
            'type' => 'text',
            'lv' => 'Sākums',
            'en' => 'Home',
        ),
        'nav_about' => array(
            'label' => __('About link', 'semigallia'),
            'type' => 'text',
            'lv' => 'Par mums',
            'en' => 'About',
        ),
        'nav_members' => array(
            'label' => __('Members link', 'semigallia'),
            'type' => 'text',
            'lv' => 'Biedri',
            'en' => 'Members',
        ),
        'nav_events' => array(
            'label' => __('Events link', 'semigallia'),
            'type' => 'text',
            'lv' => 'Pasākumi',
            'en' => 'Events',
        ),
        'nav_gallery' => array(
            'label' => __('Gallery link', 'semigallia'),
            'type' => 'text',
            'lv' => 'Galerija',
            'en' => 'Gallery',
        ),
        'nav_instagram' => array(
            'label' => __('Instagram link', 'semigallia'),
            'type' => 'text',
            'lv' => 'Instagram',
            'en' => 'Instagram',
        ),
        'nav_sponsors' => array(
            'label' => __('Sponsors link', 'semigallia'),
            'type' => 'text',
            'lv' => 'Mūsu draugi',
            'en' => 'Our friends',
        ),
        'nav_contact' => array(
            'label' => __('Contact link', 'semigallia'),
            'type' => 'text',
            'lv' => 'Kontakti',
            'en' => 'Contact',
        ),
        'hero_title' => array(
            'label' => __('Hero title', 'semigallia'),
            'type' => 'text',
            'lv' => '13. gadsimta vēsture atdzīvojas',
            'en' => '13th-century history comes alive',
        ),
        'hero_text' => array(
            'label' => __('Hero introduction', 'semigallia'),
            'type' => 'textarea',
            'lv' => 'Semigallia ir vēsturiskās rekonstrukcijas klubs, kas pēta un atdzīvina 13. gadsimta zemgaļu dzīvesveidu, amatus un kultūru.',
            'en' => 'Semigallia is a historical reenactment club that studies and brings to life the 13th-century Semigallian way of life, crafts, and culture.',
        ),
        'hero_primary_label' => array(
            'label' => __('Primary button', 'semigallia'),
            'type' => 'text',
            'lv' => 'Iepazīsti mūs',
            'en' => 'Discover us',
        ),
        'hero_primary_url' => array(
            'label' => __('Primary button link', 'semigallia'),
            'type' => 'url',
            'lv' => '#par-mums',
            'en' => '#par-mums',
        ),
        'hero_secondary_label' => array(
            'label' => __('Secondary button', 'semigallia'),
            'type' => 'text',
            'lv' => 'Sazinies ar mums',
            'en' => 'Contact us',
        ),
        'hero_secondary_url' => array(
            'label' => __('Secondary button link', 'semigallia'),
            'type' => 'url',
            'lv' => '#kontakti',
            'en' => '#kontakti',
        ),
        'hero_alt' => array(
            'label' => __('Hero photo description', 'semigallia'),
            'type' => 'text',
            'lv' => 'Semigallia kluba biedri 13. gadsimta tērpos pie jūras. Kadrā ir visi deviņi cilvēki.',
            'en' => 'Semigallia club members in 13th-century dress by the sea. All nine people are in the frame.',
        ),
        'hero_placeholder' => array(
            'label' => __('Hero photo placeholder', 'semigallia'),
            'type' => 'text',
            'lv' => 'Attēla vieta',
            'en' => 'Photo placeholder',
        ),
        'about_title' => array(
            'label' => __('About title', 'semigallia'),
            'type' => 'text',
            'lv' => 'Par Semigallia',
            'en' => 'About Semigallia',
        ),
        'about_text' => array(
            'label' => __('About text', 'semigallia'),
            'type' => 'textarea',
            'lv' => 'Mūs vieno interese par vēsturi, senajiem amatiem un vēlme izzināt mūsu senču dzīvesveidu. Pētām 13. gadsimta Zemgales materiālo kultūru, atjaunojam tērpus, izstrādājumus un ikdienas prasmes, kā arī piedalāmies vēstures izglītošanas pasākumos.',
            'en' => 'We are united by an interest in history, ancient crafts, and a wish to understand how our ancestors lived. We study the material culture of 13th-century Semigallia, reconstruct clothing, objects, and everyday skills, and take part in history education events.',
        ),
        'members_title' => array(
            'label' => __('Members heading', 'semigallia'),
            'type' => 'text',
            'lv' => 'Mūsu biedri',
            'en' => 'Our members',
        ),
        'events_title' => array(
            'label' => __('Events heading', 'semigallia'),
            'type' => 'text',
            'lv' => 'Kur mūs satikt?',
            'en' => 'Where to meet us?',
        ),
        'members_more' => array(
            'label' => __('Members expand button', 'semigallia'),
            'type' => 'text',
            'lv' => 'Apskatīt visus biedrus',
            'en' => 'View all members',
        ),
        'members_less' => array(
            'label' => __('Members collapse button', 'semigallia'),
            'type' => 'text',
            'lv' => 'Rādīt mazāk',
            'en' => 'Show less',
        ),
        'events_more' => array(
            'label' => __('Events expand button', 'semigallia'),
            'type' => 'text',
            'lv' => 'Parādīt visus',
            'en' => 'Show all',
        ),
        'events_less' => array(
            'label' => __('Events collapse button', 'semigallia'),
            'type' => 'text',
            'lv' => 'Rādīt mazāk',
            'en' => 'Show less',
        ),
        'events_intro' => array(
            'label' => __('Events introduction', 'semigallia'),
            'type' => 'textarea',
            'lv' => 'Satiec mūs vēsturiskās rekonstrukcijas festivālos un amatniecības pasākumos.',
            'en' => 'Meet us at historical reenactment festivals and traditional craft events.',
        ),
        'events_empty' => array(
            'label' => __('Events empty message', 'semigallia'),
            'type' => 'textarea',
            'lv' => 'Šobrīd nav ieplānotu publisku pasākumu. Informācija par gaidāmajiem pasākumiem tiks papildināta.',
            'en' => 'There are currently no scheduled public events. Information about upcoming events will be updated.',
        ),
        'events_now' => array(
            'label' => __('Events happening now', 'semigallia'),
            'type' => 'text',
            'lv' => 'Notiek šobrīd',
            'en' => 'Happening now',
        ),
        'gallery_title' => array(
            'label' => __('Gallery heading', 'semigallia'),
            'type' => 'text',
            'lv' => 'Galerija',
            'en' => 'Gallery',
        ),
        'gallery_more' => array(
            'label' => __('Gallery expand button', 'semigallia'),
            'type' => 'text',
            'lv' => 'Rādīt visus albumus',
            'en' => 'Show all albums',
        ),
        'gallery_less' => array(
            'label' => __('Gallery collapse button', 'semigallia'),
            'type' => 'text',
            'lv' => 'Rādīt mazāk',
            'en' => 'Show less',
        ),
        'gallery_back' => array(
            'label' => __('Gallery back link', 'semigallia'),
            'type' => 'text',
            'lv' => 'Atpakaļ uz galeriju',
            'en' => 'Back to gallery',
        ),
        'gallery_share' => array(
            'label' => __('Gallery share button', 'semigallia'),
            'type' => 'text',
            'lv' => 'Dalīties',
            'en' => 'Share',
        ),
        'gallery_copied' => array(
            'label' => __('Gallery copied notice', 'semigallia'),
            'type' => 'text',
            'lv' => 'Albuma saite ir nokopēta.',
            'en' => 'The album link was copied.',
        ),
        'gallery_photos_more' => array(
            'label' => __('Gallery load more photos', 'semigallia'),
            'type' => 'text',
            'lv' => 'Rādīt vairāk',
            'en' => 'Show more',
        ),
        'gallery_close' => array(
            'label' => __('Gallery lightbox close', 'semigallia'),
            'type' => 'text',
            'lv' => 'Aizvērt',
            'en' => 'Close',
        ),
        'gallery_prev' => array(
            'label' => __('Gallery previous photo', 'semigallia'),
            'type' => 'text',
            'lv' => 'Iepriekšējā fotogrāfija',
            'en' => 'Previous photo',
        ),
        'gallery_next' => array(
            'label' => __('Gallery next photo', 'semigallia'),
            'type' => 'text',
            'lv' => 'Nākamā fotogrāfija',
            'en' => 'Next photo',
        ),
        'gallery_count_one' => array(
            'label' => __('Gallery photo count singular', 'semigallia'),
            'type' => 'text',
            'lv' => '{count} fotogrāfija',
            'en' => '{count} photo',
        ),
        'gallery_count_few' => array(
            'label' => __('Gallery photo count plural', 'semigallia'),
            'type' => 'text',
            'lv' => '{count} fotogrāfijas',
            'en' => '{count} photos',
        ),
        'gallery_count_many' => array(
            'label' => __('Gallery photo count genitive', 'semigallia'),
            'type' => 'text',
            'lv' => '{count} fotogrāfiju',
            'en' => '{count} photos',
        ),
        'gallery_progress' => array(
            'label' => __('Gallery loading progress', 'semigallia'),
            'type' => 'text',
            'lv' => 'Parādītas {shown} no {total} fotogrāfijām',
            'en' => 'Showing {shown} of {total} photographs',
        ),
        'gallery_photographer' => array(
            'label' => __('Gallery photographer label', 'semigallia'),
            'type' => 'text',
            'lv' => 'Foto',
            'en' => 'Photo',
        ),
        'gallery_loading' => array(
            'label' => __('Gallery photo loading', 'semigallia'),
            'type' => 'text',
            'lv' => 'Ielādē fotogrāfiju',
            'en' => 'Loading photograph',
        ),
        'gallery_error' => array(
            'label' => __('Gallery photo error', 'semigallia'),
            'type' => 'text',
            'lv' => 'Fotogrāfiju neizdevās ielādēt.',
            'en' => 'The photograph could not be loaded.',
        ),
        'gallery_retry' => array(
            'label' => __('Gallery photo retry', 'semigallia'),
            'type' => 'text',
            'lv' => 'Mēģināt vēlreiz',
            'en' => 'Try again',
        ),
        'gallery_zoom' => array(
            'label' => __('Gallery photo zoom in', 'semigallia'),
            'type' => 'text',
            'lv' => 'Tuvināt',
            'en' => 'Zoom in',
        ),
        'gallery_zoom_out' => array(
            'label' => __('Gallery photo zoom out', 'semigallia'),
            'type' => 'text',
            'lv' => 'Tālināt',
            'en' => 'Zoom out',
        ),
        'gallery_share_photo' => array(
            'label' => __('Gallery photograph share button', 'semigallia'),
            'type' => 'text',
            'lv' => 'Dalīties ar fotogrāfiju',
            'en' => 'Share photograph',
        ),
        'gallery_copied_photo' => array(
            'label' => __('Gallery photograph copied notice', 'semigallia'),
            'type' => 'text',
            'lv' => 'Fotogrāfijas saite ir nokopēta.',
            'en' => 'The photograph link was copied.',
        ),
        'gallery_thumbs' => array(
            'label' => __('Gallery thumbnail strip', 'semigallia'),
            'type' => 'text',
            'lv' => 'Sīktēli',
            'en' => 'Thumbnails',
        ),
        'gallery_thumbs_hide' => array(
            'label' => __('Gallery hide thumbnail strip', 'semigallia'),
            'type' => 'text',
            'lv' => 'Paslēpt sīktēlus',
            'en' => 'Hide thumbnails',
        ),
        'back_to_top' => array(
            'label' => __('Back to top label', 'semigallia'),
            'type' => 'text',
            'lv' => 'Atgriezties lapas sākumā',
            'en' => 'Back to top',
        ),
        'loader_status' => array(
            'label' => __('Loader status', 'semigallia'),
            'type' => 'text',
            'lv' => 'Lapa ielādējas',
            'en' => 'Loading page',
        ),
        'instagram_title' => array(
            'label' => __('Instagram heading', 'semigallia'),
            'type' => 'text',
            'lv' => 'Instagram',
            'en' => 'Instagram',
        ),
        'instagram_intro' => array(
            'label' => __('Instagram introduction', 'semigallia'),
            'type' => 'textarea',
            'lv' => 'Ieskaties mūsu ikdienā, pasākumos un amatniecībā.',
            'en' => 'Take a look at our everyday life, events and craftsmanship.',
        ),
        'instagram_button' => array(
            'label' => __('Instagram button', 'semigallia'),
            'type' => 'text',
            'lv' => 'Seko mums Instagram',
            'en' => 'Follow us on Instagram',
        ),
        'sponsors_title' => array(
            'label' => __('Sponsors heading', 'semigallia'),
            'type' => 'text',
            'lv' => 'Mūsu draugi',
            'en' => 'Our friends',
        ),
        'sponsors_new_tab' => array(
            'label' => __('Sponsors new tab', 'semigallia'),
            'type' => 'text',
            'lv' => 'atveras jaunā cilnē',
            'en' => 'opens in a new tab',
        ),
        'contacts_title' => array(
            'label' => __('Contacts heading', 'semigallia'),
            'type' => 'text',
            'lv' => 'Kontakti',
            'en' => 'Contact',
        ),
        'contacts_intro' => array(
            'label' => __('Contacts introduction', 'semigallia'),
            'type' => 'textarea',
            'lv' => 'Vēlies pievienoties mūsu pulkam, sadarboties vai uzzināt vairāk par mums?',
            'en' => 'Would you like to join us, collaborate or learn more about us?',
        ),
    );

    return $defaults;
}

/**
 * Content keys edited in the Semigallia administration menu.
 *
 * @return array<string, array{0: string, 1: string}>
 */
function semigallia_managed_fields(): array
{
    static $fields = null;
    static $includes_nav = false;
    $nav_ready = function_exists('semigallia_nav_keys');
    if (is_array($fields) && ($includes_nav || !$nav_ready)) {
        return $fields;
    }

    $fields = array(
        'hero_title' => array('hero', 'title'),
        'hero_text' => array('hero', 'text'),
        'hero_alt' => array('hero', 'alt'),
        'hero_placeholder' => array('hero', 'placeholder'),
        'hero_primary_label' => array('hero', 'primary_label'),
        'hero_secondary_label' => array('hero', 'secondary_label'),
        'about_title' => array('about', 'title'),
        'about_text' => array('about', 'text'),
        'members_title' => array('members', 'title'),
        'members_more' => array('members', 'more'),
        'members_less' => array('members', 'less'),
        'events_title' => array('events', 'title'),
        'events_intro' => array('events', 'intro'),
        'events_empty' => array('events', 'empty'),
        'events_now' => array('events', 'now'),
        'events_more' => array('events', 'more'),
        'events_less' => array('events', 'less'),
        'gallery_title' => array('gallery', 'title'),
        'gallery_more' => array('gallery', 'more'),
        'gallery_less' => array('gallery', 'less'),
        'gallery_back' => array('gallery', 'back'),
        'gallery_share' => array('gallery', 'share'),
        'gallery_copied' => array('gallery', 'copied'),
        'gallery_photos_more' => array('gallery', 'photos_more'),
        'gallery_close' => array('gallery', 'close'),
        'gallery_prev' => array('gallery', 'prev'),
        'gallery_next' => array('gallery', 'next'),
        'gallery_count_one' => array('gallery', 'count_one'),
        'gallery_count_few' => array('gallery', 'count_few'),
        'gallery_count_many' => array('gallery', 'count_many'),
        'gallery_progress' => array('gallery', 'progress'),
        'gallery_photographer' => array('gallery', 'photographer'),
        'gallery_loading' => array('gallery', 'loading'),
        'gallery_error' => array('gallery', 'error'),
        'gallery_retry' => array('gallery', 'retry'),
        'gallery_zoom' => array('gallery', 'zoom'),
        'gallery_zoom_out' => array('gallery', 'zoom_out'),
        'gallery_share_photo' => array('gallery', 'share_photo'),
        'gallery_copied_photo' => array('gallery', 'copied_photo'),
        'gallery_thumbs' => array('gallery', 'thumbs'),
        'gallery_thumbs_hide' => array('gallery', 'thumbs_hide'),
        'back_to_top' => array('site', 'back_to_top'),
        'loader_status' => array('site', 'loader_status'),
        'instagram_title' => array('instagram', 'title'),
        'instagram_intro' => array('instagram', 'intro'),
        'instagram_button' => array('instagram', 'button'),
        'sponsors_title' => array('sponsors', 'title'),
        'contacts_title' => array('contacts', 'title'),
        'contacts_intro' => array('contacts', 'intro'),
    );

    if ($nav_ready) {
        foreach (semigallia_nav_keys() as $key) {
            $fields['nav_' . $key] = array('navigation', $key);
        }
        $includes_nav = true;
    }

    return $fields;
}

/**
 * Drop request caches after stored content changes.
 */
function semigallia_reset_content_cache(): void
{
    semigallia_content_option(true);
    semigallia_content('', true);
}

/**
 * One saved language value, or null when that value has not been stored.
 */
function semigallia_stored_text(string $group, string $field, string $language): ?string
{
    $stored = semigallia_content_option();
    if (!is_array($stored) || !isset($stored[$group][$field][$language])) {
        return null;
    }

    $value = $stored[$group][$field][$language];

    return is_string($value) ? $value : null;
}

/**
 * Copy for the active language.
 *
 * Saved Semigallia settings win. Until the first save, Customizer values and the approved defaults are used.
 * An empty English value falls back to Latvian, then to the approved English default.
 */
function semigallia_content(string $key, bool $reset = false): string
{
    static $resolved = array();
    if ($reset) {
        $resolved = array();

        return '';
    }

    $defaults = semigallia_content_defaults();
    if (!isset($defaults[$key])) {
        return '';
    }

    $language = semigallia_current_language();
    $cache_key = $key . '|' . $language;
    if (isset($resolved[$cache_key])) {
        return $resolved[$cache_key];
    }

    $default = $defaults[$key][$language];
    $managed = semigallia_managed_fields();

    $stored_option = semigallia_content_option();
    if (isset($managed[$key]) && is_array($stored_option)) {
        $group = $managed[$key][0];
        $field = $managed[$key][1];
        $stored = semigallia_stored_text($group, $field, $language);
        if (is_string($stored) && $stored !== '') {
            $resolved[$cache_key] = $stored;

            return $stored;
        }

        if ($language === 'en') {
            $latvian = semigallia_stored_text($group, $field, 'lv');
            if (is_string($latvian) && $latvian !== '') {
                $resolved[$cache_key] = $latvian;

                return $latvian;
            }
        }

        if (!isset($stored_option[$group]) || !is_array($stored_option[$group])) {
            $customized = get_theme_mod('semigallia_' . $key . '_' . $language, '');
            if (is_string($customized) && $customized !== '') {
                $resolved[$cache_key] = $customized;

                return $customized;
            }
        }

        $resolved[$cache_key] = $default;

        return $default;
    }

    $value = get_theme_mod('semigallia_' . $key . '_' . $language, $default);
    $resolved[$cache_key] = is_string($value) ? $value : $default;

    return $resolved[$cache_key];
}

/**
 * Active-language text. The other language is used only when the preferred value is empty.
 */
function semigallia_preferred_language_text(string $latvian, string $english): string
{
    if (semigallia_current_language() === 'en') {
        return $english !== '' ? $english : $latvian;
    }

    return $latvian !== '' ? $latvian : $english;
}

/**
 * Selected Hero photograph, or 0 when none is available.
 */
function semigallia_hero_image_id(): int
{
    $stored = semigallia_content_option();
    if (!is_array($stored)) {
        return 0;
    }

    $image_id = isset($stored['hero']['image_id']) ? (int) $stored['hero']['image_id'] : 0;
    if ($image_id && wp_attachment_is_image($image_id)) {
        return $image_id;
    }

    return 0;
}

/**
 * Sanitize one Hero focal percentage.
 *
 * Integers from 0 to 100 are kept. Out-of-range numbers are clamped.
 * Empty and non-integer values keep the fallback so a stored point is not replaced with 0.
 *
 * @param mixed $value Posted or stored value.
 */
function semigallia_sanitize_hero_focal_value($value, int $fallback = 50): int
{
    $fallback = max(0, min(100, $fallback));

    if (is_int($value)) {
        return max(0, min(100, $value));
    }

    if (is_float($value)) {
        if (!is_finite($value) || floor($value) !== $value) {
            return $fallback;
        }

        return max(0, min(100, (int) $value));
    }

    if (!is_string($value) && !is_numeric($value)) {
        return $fallback;
    }

    $text = trim((string) $value);
    if ($text === '' || !preg_match('/^-?\d+$/', $text)) {
        return $fallback;
    }

    return max(0, min(100, (int) $text));
}

/**
 * Hero crop focus, in percentages. The default is the center.
 *
 * @return array{0: int, 1: int}
 */
function semigallia_hero_focal(): array
{
    $stored = semigallia_content_option();
    $horizontal = 50;
    $vertical = 50;

    if (is_array($stored) && isset($stored['hero']) && is_array($stored['hero'])) {
        $horizontal = array_key_exists('focal_x', $stored['hero'])
            ? semigallia_sanitize_hero_focal_value($stored['hero']['focal_x'], 50)
            : 50;
        $vertical = array_key_exists('focal_y', $stored['hero'])
            ? semigallia_sanitize_hero_focal_value($stored['hero']['focal_y'], 50)
            : 50;
    }

    return array($horizontal, $vertical);
}

/**
 * Whether Hero crop settings have been saved after the shared editor landed.
 */
function semigallia_hero_has_saved_crops(): bool
{
    $stored = semigallia_content_option();

    return is_array($stored)
        && isset($stored['hero']['crops'])
        && is_array($stored['hero']['crops'])
        && isset($stored['hero']['crops']['desktop'])
        && is_array($stored['hero']['crops']['desktop']);
}

/**
 * Hero crops. Unsaved settings keep the legacy focal point, cover fit, and 100% zoom.
 *
 * @return array<string, array{fit: string, x: int, y: int, zoom: int}>
 */
function semigallia_hero_crops(): array
{
    [$x, $y] = semigallia_hero_focal();
    $desktop = semigallia_sanitize_image_crop(
        array(
            'fit' => 'cover',
            'x' => $x,
            'y' => $y,
            'zoom' => 100,
        ),
        semigallia_image_crop_defaults('hero')
    );
    if (!semigallia_hero_has_saved_crops()) {
        return array('desktop' => $desktop);
    }

    $stored = semigallia_content_option();
    $saved = is_array($stored) && isset($stored['hero']['crops']) && is_array($stored['hero']['crops'])
        ? $stored['hero']['crops']
        : array();
    $desktop = semigallia_sanitize_image_crop(
        (array) ($saved['desktop'] ?? array()) + array('x' => $x, 'y' => $y),
        $desktop
    );

    return semigallia_image_device_crops($saved, $desktop);
}

/**
 * Stored content array, or an empty array when nothing has been saved yet.
 *
 * @return array<string, mixed>
 */
function semigallia_content_option(bool $reset = false): array
{
    static $stored = null;
    if ($reset) {
        $stored = null;

        return array();
    }
    if (is_array($stored)) {
        return $stored;
    }

    $option = get_option('semigallia_content', array());
    $stored = is_array($option) ? $option : array();

    return $stored;
}

/**
 * Replace one content group without touching the other groups.
 *
 * @param array<string, mixed> $group
 */
function semigallia_save_content_group(string $name, array $group): void
{
    $stored = semigallia_content_option();
    $stored[$name] = $group;
    update_option('semigallia_content', $stored, true);
    semigallia_reset_content_cache();
}

/**
 * Update selected fields in one group and leave the group's other fields unchanged.
 *
 * @param array<string, mixed> $fields
 */
function semigallia_merge_content_group(string $name, array $fields): void
{
    $stored = semigallia_content_option();
    $current = isset($stored[$name]) && is_array($stored[$name]) ? $stored[$name] : array();
    foreach ($fields as $key => $value) {
        $current[$key] = $value;
    }
    $stored[$name] = $current;
    update_option('semigallia_content', $stored, true);
    semigallia_reset_content_cache();
}
