<?php
/**
 * Editable front-page copy for Latvian and English.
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
    return array(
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
        'nav_instagram' => array(
            'label' => __('Instagram link', 'semigallia'),
            'type' => 'text',
            'lv' => 'Instagram',
            'en' => 'Instagram',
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
        'about_title' => array(
            'label' => __('About title', 'semigallia'),
            'type' => 'text',
            'section' => 'about',
            'lv' => 'Par Semigallia',
            'en' => 'About Semigallia',
        ),
        'about_text' => array(
            'label' => __('About text', 'semigallia'),
            'type' => 'textarea',
            'section' => 'about',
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
}

/**
 * Current language. Polylang wins when it is configured.
 */
function semigallia_current_language(): string
{
    if (function_exists('pll_current_language')) {
        $language = pll_current_language('slug');
        if ($language === 'en' || $language === 'lv') {
            return $language;
        }
    }

    if (isset($_GET['lang'])) {
        $language = sanitize_key(wp_unslash($_GET['lang']));
        if ($language === 'en' || $language === 'lv') {
            return $language;
        }
    }

    return 'lv';
}

/**
 * Content keys edited in the Semigallia administration menu.
 *
 * @return array<string, array{0: string, 1: string}>
 */
function semigallia_managed_fields(): array
{
    $fields = array(
        'hero_title' => array('hero', 'title'),
        'hero_text' => array('hero', 'text'),
        'hero_alt' => array('hero', 'alt'),
        'hero_primary_label' => array('hero', 'primary_label'),
        'hero_secondary_label' => array('hero', 'secondary_label'),
        'about_title' => array('about', 'title'),
        'about_text' => array('about', 'text'),
        'members_title' => array('members', 'title'),
        'members_more' => array('members', 'more'),
        'members_less' => array('members', 'less'),
        'events_title' => array('events', 'title'),
        'events_more' => array('events', 'more'),
        'events_less' => array('events', 'less'),
        'instagram_title' => array('instagram', 'title'),
        'instagram_intro' => array('instagram', 'intro'),
        'instagram_button' => array('instagram', 'button'),
        'contacts_title' => array('contacts', 'title'),
        'contacts_intro' => array('contacts', 'intro'),
    );

    if (function_exists('semigallia_nav_keys')) {
        foreach (semigallia_nav_keys() as $key) {
            $fields['nav_' . $key] = array('navigation', $key);
        }
    }

    return $fields;
}

/**
 * One saved language value, or null when that value has not been stored.
 */
function semigallia_stored_text(string $group, string $field, string $language): ?string
{
    $stored = get_option('semigallia_content');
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
function semigallia_content(string $key): string
{
    $defaults = semigallia_content_defaults();
    if (!isset($defaults[$key])) {
        return '';
    }

    $language = semigallia_current_language();
    $default = $defaults[$key][$language];
    $managed = semigallia_managed_fields();

    $stored_option = get_option('semigallia_content');
    if (isset($managed[$key]) && is_array($stored_option)) {
        $group = $managed[$key][0];
        $field = $managed[$key][1];
        $stored = semigallia_stored_text($group, $field, $language);
        if (is_string($stored) && $stored !== '') {
            return $stored;
        }

        if ($language === 'en') {
            $latvian = semigallia_stored_text($group, $field, 'lv');
            if (is_string($latvian) && $latvian !== '') {
                return $latvian;
            }
        }

        if (!isset($stored_option[$group]) || !is_array($stored_option[$group])) {
            $customized = get_theme_mod('semigallia_' . $key . '_' . $language, '');
            if (is_string($customized) && $customized !== '') {
                return $customized;
            }
        }

        return $default;
    }

    $value = get_theme_mod('semigallia_' . $key . '_' . $language, $default);

    return is_string($value) ? $value : $default;
}

/**
 * Selected Hero photograph, or 0 when none is available.
 */
function semigallia_hero_image_id(): int
{
    $stored = get_option('semigallia_content');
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
 * Hero crop focus, in percentages. The default is the center.
 *
 * @return array{0: int, 1: int}
 */
function semigallia_hero_focal(): array
{
    $stored = get_option('semigallia_content');
    $horizontal = 50;
    $vertical = 50;

    if (is_array($stored)) {
        $horizontal = isset($stored['hero']['focal_x']) ? (int) $stored['hero']['focal_x'] : 50;
        $vertical = isset($stored['hero']['focal_y']) ? (int) $stored['hero']['focal_y'] : 50;
    }

    return array(
        max(0, min(100, $horizontal)),
        max(0, min(100, $vertical)),
    );
}

/**
 * Plain text with paragraph breaks, safe to print.
 */
function semigallia_formatted_content(string $key): string
{
    return wp_kses_post(wpautop(esc_html(semigallia_content($key))));
}

/**
 * Keep the English query argument while Polylang is not handling URLs.
 */
function semigallia_with_lang(string $url): string
{
    if (function_exists('pll_current_language') && pll_current_language('slug')) {
        return $url;
    }

    if (semigallia_current_language() !== 'en') {
        return remove_query_arg('lang', $url);
    }

    return add_query_arg('lang', 'en', $url);
}

/**
 * Resolve a stored link. Hash links stay on the front page.
 */
function semigallia_link(string $key): string
{
    $url = semigallia_content($key);
    if (str_starts_with($url, '#')) {
        $url = home_url('/' . $url);
    }

    return semigallia_with_lang($url);
}

/**
 * Language switcher URL.
 */
function semigallia_language_url(string $language): string
{
    if (function_exists('pll_the_languages')) {
        $languages = pll_the_languages(
            array(
                'raw' => 1,
            )
        );
        if (is_array($languages) && !empty($languages[$language]['url'])) {
            return $languages[$language]['url'];
        }
    }

    $url = remove_query_arg('lang');
    if ($language === 'en') {
        return add_query_arg('lang', 'en', $url);
    }

    return $url;
}
