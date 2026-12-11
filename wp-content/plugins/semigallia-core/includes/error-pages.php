<?php
/**
 * Editable copy for the 404 and 503 pages.
 *
 * The public 503 response is a static HTML file so it can be served without
 * WordPress. Latvian and English each have a file. Saving these settings
 * rewrites both. When the theme directory cannot be written, the same files
 * are stored under uploads and maintenance mode serves that copy.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * @return array{title: string, description: string, button_label: string, button_url: string}
 */
function semigallia_error_page_defaults(string $page, string $language = 'lv'): array
{
    $language = $language === 'en' ? 'en' : 'lv';

    if ($page === '503') {
        if ($language === 'en') {
            return array(
                'title' => 'We\'re in the workshop right now',
                'description' => 'Our website is temporarily unavailable. Please check back a little later!',
                'button_label' => 'Visit our Instagram',
                'button_url' => 'https://www.instagram.com/rk_semigallia/',
            );
        }

        return array(
            'title' => 'Šobrīd esam darbnīcā',
            'description' => 'Mājaslapa īslaicīgi nav pieejama. Aicinām atgriezties nedaudz vēlāk!',
            'button_label' => 'Apmeklēt mūsu Instagram',
            'button_url' => 'https://www.instagram.com/rk_semigallia/',
        );
    }

    if ($language === 'en') {
        return array(
            'title' => 'It seems you\'ve lost your way in the forests of Zemgale...',
            'description' => 'The page you are looking for could not be found or is no longer available.',
            'button_label' => 'Return to homepage',
            'button_url' => '',
        );
    }

    return array(
        'title' => 'Šķiet, esi nomaldījies Zemgales mežos...',
        'description' => 'Meklētā lapa nav atrasta vai vairs nav pieejama.',
        'button_label' => 'Atgriezties sākumlapā',
        'button_url' => '',
    );
}

/**
 * Homepage address for one language. English uses the existing lang query argument.
 */
function semigallia_error_page_home_url(string $language): string
{
    $home = home_url('/');
    if ($language === 'en') {
        return add_query_arg('lang', 'en', $home);
    }

    return $home;
}

/**
 * One stored field. A legacy plain string belongs to Latvian only.
 */
function semigallia_error_page_stored_value(array $saved, string $field, string $language): string
{
    if (!isset($saved[$field])) {
        return '';
    }

    $value = $saved[$field];
    if (is_string($value)) {
        return $language === 'lv' ? $value : '';
    }

    if (is_array($value) && isset($value[$language]) && is_string($value[$language])) {
        return $value[$language];
    }

    return '';
}

/**
 * Option key for one error page. Numeric keys would be cast to integers.
 */
function semigallia_error_page_storage_key(string $page): string
{
    return $page === '503' ? 'page_503' : 'page_404';
}

/**
 * @return array<string, mixed>
 */
function semigallia_error_pages_option(): array
{
    $stored = get_option('semigallia_error_pages', array());

    return is_array($stored) ? $stored : array();
}

/**
 * Copy for one language. Missing English values use the English defaults.
 *
 * @return array{title: string, description: string, button_label: string, button_url: string}
 */
function semigallia_error_page(string $page, ?string $language = null): array
{
    $page = $page === '503' ? '503' : '404';
    if ($language === null) {
        $language = function_exists('semigallia_current_language') ? semigallia_current_language() : 'lv';
    }
    $language = $language === 'en' ? 'en' : 'lv';
    $defaults = semigallia_error_page_defaults($page, $language);
    $stored = semigallia_error_pages_option();
    $key = semigallia_error_page_storage_key($page);
    $saved = isset($stored[$key]) && is_array($stored[$key]) ? $stored[$key] : array();

    $title = sanitize_text_field(semigallia_error_page_stored_value($saved, 'title', $language));
    $description = sanitize_textarea_field(semigallia_error_page_stored_value($saved, 'description', $language));
    $button_label = sanitize_text_field(semigallia_error_page_stored_value($saved, 'button_label', $language));
    $button_url = semigallia_sanitize_error_page_url(semigallia_error_page_stored_value($saved, 'button_url', $language));

    if ($button_url === '') {
        $button_url = $page === '404' ? semigallia_error_page_home_url($language) : $defaults['button_url'];
    }

    return array(
        'title' => $title !== '' ? $title : $defaults['title'],
        'description' => $description !== '' ? $description : $defaults['description'],
        'button_label' => $button_label !== '' ? $button_label : $defaults['button_label'],
        'button_url' => $button_url,
    );
}

/**
 * Keep internal paths and http(s) addresses. Anything else is rejected.
 */
function semigallia_sanitize_error_page_url(string $url): string
{
    $url = trim($url);
    if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url) || preg_match('/[\s<>"\'\\\\]/', $url)) {
        return '';
    }

    $relative = str_starts_with($url, '/') && !str_starts_with($url, '//');
    $relative = $relative || str_starts_with($url, '?') || str_starts_with($url, '#');
    if ($relative) {
        $path = preg_split('/[?#]/', $url, 2);
        if (!is_array($path) || str_contains((string) $path[0], ':')) {
            return '';
        }

        return $url;
    }

    $validated = wp_http_validate_url($url);
    if (!is_string($validated) || $validated === '') {
        return '';
    }

    $scheme = strtolower((string) wp_parse_url($validated, PHP_URL_SCHEME));
    if (!in_array($scheme, array('http', 'https'), true)) {
        return '';
    }

    return esc_url_raw($validated);
}

/**
 * A different host opens in a new tab. Relative and same-site links stay here.
 */
function semigallia_error_page_url_is_external(string $url): bool
{
    $host = wp_parse_url($url, PHP_URL_HOST);
    if (!is_string($host) || $host === '') {
        return false;
    }

    $site_host = wp_parse_url(home_url('/'), PHP_URL_HOST);

    return strtolower($host) !== strtolower((string) $site_host);
}

/**
 * Fixed attributes for an external button destination.
 */
function semigallia_error_page_link_attrs(string $url): string
{
    if (!semigallia_error_page_url_is_external($url)) {
        return '';
    }

    return ' target="_blank" rel="noopener noreferrer"';
}

/**
 * @param array<string, mixed> $posted
 * @return array{title: array{lv: string, en: string}, description: array{lv: string, en: string}, button_label: array{lv: string, en: string}, button_url: array{lv: string, en: string}}|WP_Error
 */
function semigallia_sanitize_error_page_fields(array $posted, string $page)
{
    $title = semigallia_posted_pair($posted, 'title', false);
    $description = semigallia_posted_pair($posted, 'description', true);
    $button_label = semigallia_posted_pair($posted, 'button_label', false);
    $button_url = array();

    foreach (array('lv', 'en') as $language) {
        if ($title[$language] === '' || $description[$language] === '' || $button_label[$language] === '') {
            return new WP_Error('semigallia_error_page_invalid', 'empty');
        }

        if (mb_strlen($title[$language]) > 500 || mb_strlen($button_label[$language]) > 200 || mb_strlen($description[$language]) > 5000) {
            return new WP_Error('semigallia_error_page_length', 'length');
        }

        $raw = '';
        if (isset($posted['button_url']) && is_array($posted['button_url']) && isset($posted['button_url'][$language])) {
            $raw = (string) $posted['button_url'][$language];
        }
        $clean = semigallia_sanitize_error_page_url($raw);
        if ($clean === '' || strlen($clean) > 2000) {
            return new WP_Error($clean === '' ? 'semigallia_error_page_url' : 'semigallia_error_page_length', 'url');
        }

        if ($page === '404') {
            $home = untrailingslashit(semigallia_error_page_home_url($language));
            $relative_home = $language === 'en' ? '/?lang=en' : '/';
            if ($clean === $relative_home || $clean === '?lang=en' || untrailingslashit($clean) === $home) {
                $clean = '';
            }
        }

        $button_url[$language] = $clean;
    }

    return array(
        'title' => $title,
        'description' => $description,
        'button_label' => $button_label,
        'button_url' => $button_url,
    );
}

/**
 * Static file names. Latvian stays at the original 503.html address.
 *
 * @return array{lv: string, en: string}
 */
function semigallia_error_page_503_names(): array
{
    return array(
        'lv' => '503.html',
        'en' => '503-en.html',
    );
}

/**
 * Writable directory used when the theme directory is read-only.
 */
function semigallia_error_page_503_fallback_dir(): string
{
    return WP_CONTENT_DIR . '/uploads/semigallia';
}

/**
 * Latest static file that maintenance mode should serve for one language.
 */
function semigallia_error_page_503_file(?string $language = null): string
{
    if ($language === null) {
        $language = function_exists('semigallia_current_language') && semigallia_current_language() === 'en' ? 'en' : 'lv';
    }
    $language = $language === 'en' ? 'en' : 'lv';
    $names = semigallia_error_page_503_names();
    $stored = semigallia_error_pages_option();
    $location = isset($stored['standalone_503']) ? (string) $stored['standalone_503'] : 'theme';
    $theme = get_theme_file_path('/' . $names[$language]);
    $theme = is_string($theme) ? $theme : '';
    $fallback = semigallia_error_page_503_fallback_dir() . '/' . $names[$language];
    $candidates = $location === 'content'
        ? array($fallback, $theme)
        : array($theme, $fallback);

    foreach ($candidates as $path) {
        if ($path !== '' && is_readable($path)) {
            return $path;
        }
    }

    if ($language === 'en') {
        return semigallia_error_page_503_file('lv');
    }

    return '';
}

/**
 * Replace a file without leaving a half-written page in its place.
 */
function semigallia_write_file_atomic(string $path, string $contents): bool
{
    $directory = dirname($path);
    if (!wp_mkdir_p($directory) || !is_writable($directory)) {
        return false;
    }

    if (file_exists($path) && !is_writable($path)) {
        return false;
    }

    $temporary = $directory . '/.' . wp_unique_id('semigallia-503-') . '.tmp';
    if (file_put_contents($temporary, $contents, LOCK_EX) === false) {
        return false;
    }

    if (@rename($temporary, $path)) {
        return true;
    }

    $backup = $path . '.bak';
    if (is_file($backup) && !@unlink($backup)) {
        @unlink($temporary);

        return false;
    }

    if (is_file($path) && !@rename($path, $backup)) {
        @unlink($temporary);

        return false;
    }

    if (!@rename($temporary, $path)) {
        if (is_file($backup)) {
            @rename($backup, $path);
        }
        @unlink($temporary);

        return false;
    }

    if (is_file($backup)) {
        @unlink($backup);
    }

    return true;
}

/**
 * Standalone maintenance page. The result does not need WordPress to be served.
 *
 * @param array{title: string, description: string, button_label: string, button_url: string} $content
 */
function semigallia_error_page_503_markup(array $content, string $language = 'lv'): string
{
    $language = $language === 'en' ? 'en' : 'lv';
    $title = esc_html($content['title']);
    $description = esc_html($content['description']);
    $button_label = esc_html($content['button_label']);
    $button_url = esc_url($content['button_url']);
    $link_attrs = semigallia_error_page_link_attrs($content['button_url']);
    $year = esc_html(wp_date('Y'));
    $logo = '<img class="error-page__logo" src="/wp-content/themes/semigallia/assets/images/logo.png" alt="" width="640" height="640">';
    $logo_png = get_theme_file_path('/assets/images/logo-320.png');
    $logo_webp = get_theme_file_path('/assets/images/logo-320.webp');
    if (is_string($logo_png) && is_readable($logo_png)) {
        $logo = '<img class="error-page__logo" src="/wp-content/themes/semigallia/assets/images/logo-320.png" alt="" width="320" height="320">';
        if (is_string($logo_webp) && is_readable($logo_webp)) {
            $logo = '<picture><source srcset="/wp-content/themes/semigallia/assets/images/logo-320.webp" type="image/webp">' . $logo . '</picture>';
        }
    }

    return '<!DOCTYPE html>
<html lang="' . $language . '">
<!--
  Standalone maintenance page. It does not use WordPress, PHP, or JavaScript.
  Future hosting configuration, not applied on the production site from here:
  ErrorDocument 503 /wp-content/themes/semigallia/503.html
  Requests that already include lang=en can use the English file instead, without a redirect:
  /wp-content/themes/semigallia/503-en.html
-->
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>503 — Semigallia</title>
    <link rel="icon" href="/wp-content/themes/semigallia/assets/images/favicon/favicon.ico" sizes="any">
    <link rel="icon" href="/wp-content/themes/semigallia/assets/images/favicon/favicon-32.png" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="/wp-content/themes/semigallia/assets/images/favicon/apple-touch-icon.png" sizes="180x180">
    <link rel="stylesheet" href="/wp-content/themes/semigallia/assets/css/base.css">
    <link rel="stylesheet" href="/wp-content/themes/semigallia/assets/css/error.css">
</head>
<body class="error-page error-page--503">
<main class="error-page__main" id="main">
    <div class="error-page__stage">
        <div class="error-page__content">
            ' . $logo . '
            <p class="error-page__brand">SEMIGALLIA</p>
            <p class="error-page__code">503</p>
            <span class="error-page__rule" aria-hidden="true"></span>
            <h1 class="error-page__title">' . $title . '</h1>
            <p class="error-page__text">' . $description . '</p>
            <a class="button button--outline" href="' . $button_url . '"' . $link_attrs . '>
                <svg class="error-page__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <rect x="3.5" y="3.5" width="17" height="17" rx="5" fill="none" stroke="currentColor" stroke-width="1.6"/>
                    <circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.6"/>
                    <circle cx="17.2" cy="6.8" r="1" fill="currentColor"/>
                </svg>
                <span>' . $button_label . '</span>
            </a>
        </div>
    </div>
</main>
<footer>
    <p class="site-legal">© ' . $year . ' Semigallia</p>
</footer>
</body>
</html>
';
}

/**
 * Write both language files. A failed second write restores the first file.
 *
 * @param array<string, string> $files File name to HTML.
 */
function semigallia_write_error_page_503_set(string $directory, array $files): bool
{
    if (!wp_mkdir_p($directory) || !is_writable($directory)) {
        return false;
    }

    $previous = array();
    foreach ($files as $name => $contents) {
        $path = $directory . '/' . $name;
        if (is_file($path)) {
            $previous[$path] = (string) file_get_contents($path);
        }
    }

    $written = array();
    foreach ($files as $name => $contents) {
        $path = $directory . '/' . $name;
        if (!semigallia_write_file_atomic($path, $contents)) {
            foreach ($written as $path_written) {
                if (array_key_exists($path_written, $previous)) {
                    semigallia_write_file_atomic($path_written, $previous[$path_written]);
                } elseif (is_file($path_written)) {
                    unlink($path_written);
                }
            }

            return false;
        }
        $written[] = $path;
    }

    return true;
}

/**
 * Write both standalone pages. The previous files are left untouched on failure.
 *
 * @param array{lv: array{title: string, description: string, button_label: string, button_url: string}, en: array{title: string, description: string, button_label: string, button_url: string}} $content
 * @return array{ok: bool, location: string}
 */
function semigallia_sync_error_page_503(array $content): array
{
    $names = semigallia_error_page_503_names();
    $files = array(
        $names['lv'] => semigallia_error_page_503_markup($content['lv'], 'lv'),
        $names['en'] => semigallia_error_page_503_markup($content['en'], 'en'),
    );
    $theme = get_theme_file_path('/503.html');
    $theme_dir = is_string($theme) ? dirname($theme) : '';
    $fallback_dir = semigallia_error_page_503_fallback_dir();

    if ($theme_dir !== '' && semigallia_write_error_page_503_set($theme_dir, $files)) {
        foreach ($names as $name) {
            $fallback = $fallback_dir . '/' . $name;
            if (is_file($fallback)) {
                unlink($fallback);
            }
        }

        return array(
            'ok' => true,
            'location' => 'theme',
        );
    }

    if (semigallia_write_error_page_503_set($fallback_dir, $files)) {
        return array(
            'ok' => true,
            'location' => 'content',
        );
    }

    return array(
        'ok' => false,
        'location' => '',
    );
}

/**
 * Resolved Latvian and English 503 copy for the static files.
 *
 * @param array{title: array{lv: string, en: string}, description: array{lv: string, en: string}, button_label: array{lv: string, en: string}, button_url: array{lv: string, en: string}}|null $fields
 * @return array{lv: array{title: string, description: string, button_label: string, button_url: string}, en: array{title: string, description: string, button_label: string, button_url: string}}
 */
function semigallia_error_page_503_sync_content(?array $fields = null): array
{
    if ($fields === null) {
        return array(
            'lv' => semigallia_error_page_defaults('503', 'lv'),
            'en' => semigallia_error_page_defaults('503', 'en'),
        );
    }

    $content = array();
    foreach (array('lv', 'en') as $language) {
        $defaults = semigallia_error_page_defaults('503', $language);
        $url = semigallia_error_page_stored_value($fields, 'button_url', $language);
        $content[$language] = array(
            'title' => semigallia_error_page_stored_value($fields, 'title', $language),
            'description' => semigallia_error_page_stored_value($fields, 'description', $language),
            'button_label' => semigallia_error_page_stored_value($fields, 'button_label', $language),
            'button_url' => $url !== '' ? $url : $defaults['button_url'],
        );
    }

    return $content;
}

/**
 * Error-page copy screen.
 */
function semigallia_render_error_pages_page(): void
{
    semigallia_require_cap('manage_options');

    $pages = array(
        '404' => '404 — Lapa nav atrasta',
        '503' => '503 — Tehniskā apkope',
    );
    ?>
    <div class="wrap semigallia-admin">
        <h1>Kļūdu lapas</h1>
        <p>Šeit var mainīt 404 un 503 lapu virsrakstu, aprakstu un pogu latviešu un angļu valodā. Logo, kļūdas kods, fons un izkārtojums paliek nemainīgi.</p>
        <?php semigallia_admin_notices(); ?>
        <?php semigallia_error_page_admin_notices(); ?>
        <?php foreach ($pages as $page => $heading) : ?>
            <?php
            $page = (string) $page;
            $fields = array(
                'title' => array('Virsraksts', 'text'),
                'description' => array('Apraksts', 'textarea'),
                'button_label' => array('Pogas teksts', 'text'),
                'button_url' => array('Pogas saite', 'url'),
            );
            ?>
            <h2><?php echo esc_html($heading); ?></h2>
            <?php if ($page === '503') : ?>
                <p class="description">Saglabājot izmaiņas, tiek atjauninātas abas atsevišķās 503 lapas, kas darbojas bez WordPress. Latviešu lapa ir 503.html, angļu lapa ir 503-en.html. Servera kļūdu lapa var palikt latviešu fails, bet pieprasījumiem ar lang=en jāizmanto angļu fails, bez novirzīšanas.</p>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('semigallia_save_error_page', 'semigallia_error_page_nonce'); ?>
                <input type="hidden" name="action" value="semigallia_save_error_page">
                <input type="hidden" name="error_page" value="<?php echo esc_attr($page); ?>">
                <div class="semigallia-languages">
                    <?php foreach (array('lv' => 'Latviešu valoda', 'en' => 'Angļu valoda') as $language => $language_heading) : ?>
                        <?php $content = semigallia_error_page($page, $language); ?>
                        <section class="semigallia-language">
                            <h2><?php echo esc_html($language_heading); ?></h2>
                            <table class="form-table" role="presentation">
                                <?php foreach ($fields as $name => $field) : ?>
                                    <?php $input_id = 'semigallia-error-' . $page . '-' . $name . '-' . $language; ?>
                                    <tr>
                                        <th scope="row"><label for="<?php echo esc_attr($input_id); ?>"><?php echo esc_html($field[0]); ?></label></th>
                                        <td>
                                            <?php if ($field[1] === 'textarea') : ?>
                                                <textarea class="large-text" rows="4" name="semigallia_error[<?php echo esc_attr($name); ?>][<?php echo esc_attr($language); ?>]" id="<?php echo esc_attr($input_id); ?>"><?php echo esc_textarea($content[$name]); ?></textarea>
                                            <?php else : ?>
                                                <input class="<?php echo $name === 'button_url' ? 'large-text' : 'regular-text'; ?>" type="text" name="semigallia_error[<?php echo esc_attr($name); ?>][<?php echo esc_attr($language); ?>]" id="<?php echo esc_attr($input_id); ?>" value="<?php echo esc_attr($content[$name]); ?>">
                                            <?php endif; ?>
                                            <?php if ($name === 'button_url') : ?>
                                                <p class="description">Iekšēja saite, piemēram / vai /lapa, vai pilna http/https adrese.</p>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        </section>
                    <?php endforeach; ?>
                </div>
                <?php submit_button('Saglabāt ' . $page . ' lapu'); ?>
            </form>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm(<?php echo esc_attr(wp_json_encode('Atjaunot ' . $page . ' lapas noklusējuma vērtības? Saglabātais saturs tiks aizstāts.')); ?>);">
                <?php wp_nonce_field('semigallia_reset_error_page', 'semigallia_error_page_reset_nonce'); ?>
                <input type="hidden" name="action" value="semigallia_reset_error_page">
                <input type="hidden" name="error_page" value="<?php echo esc_attr($page); ?>">
                <?php submit_button('Atjaunot noklusējuma vērtības', 'secondary'); ?>
            </form>
        <?php endforeach; ?>
    </div>
    <?php
}

/**
 * Notices that belong only to this screen.
 */
function semigallia_error_page_admin_notices(): void
{
    if (!isset($_GET['semigallia_notice'])) {
        return;
    }

    $notice = sanitize_key(wp_unslash($_GET['semigallia_notice']));
    if ($notice === 'reset') {
        echo '<div class="notice notice-success is-dismissible"><p>Noklusējuma vērtības ir atjaunotas.</p></div>';
        return;
    }

    if ($notice === 'invalid') {
        echo '<div class="notice notice-error is-dismissible"><p>Virsraksts, apraksts un pogas teksts ir jāaizpilda latviešu un angļu valodā.</p></div>';
        return;
    }

    if ($notice === 'url') {
        echo '<div class="notice notice-error is-dismissible"><p>Pogas saite nav derīga. Atļautas ir iekšējās relatīvās saites un http vai https adreses.</p></div>';
        return;
    }

    if ($notice === 'length') {
        echo '<div class="notice notice-error is-dismissible"><p>Teksts ir pārāk garš. Virsraksts var būt līdz 500 rakstzīmēm, pogas teksts līdz 200 un apraksts līdz 5000.</p></div>';
        return;
    }

    if ($notice === 'sync') {
        echo '<div class="notice notice-error is-dismissible"><p>503 lapas saturs nav saglabāts, jo atsevišķās lapas neizdevās atjaunināt. Paliek iepriekšējās sekmīgi izveidotās lapas.</p></div>';
        return;
    }

    if ($notice === 'standalone') {
        $latvian = content_url('uploads/semigallia/503.html');
        $english = content_url('uploads/semigallia/503-en.html');
        echo '<div class="notice notice-warning is-dismissible"><p>503 lapas saturs ir saglabāts. Tēmas mape nav rakstāma, tāpēc atjauninātās lapas ir <a href="' . esc_url($latvian) . '">' . esc_html($latvian) . '</a> un <a href="' . esc_url($english) . '">' . esc_html($english) . '</a>. Tehniskās apkopes režīms izmanto šos failus. Servera kļūdu lapai tie ir jāizvieto kā atsevišķās 503 lapas.</p></div>';
    }
}

/**
 * Save one error page without changing the other page or unrelated settings.
 */
function semigallia_save_error_page(): void
{
    semigallia_require_cap('manage_options');
    check_admin_referer('semigallia_save_error_page', 'semigallia_error_page_nonce');

    $page = isset($_POST['error_page']) ? (string) wp_unslash($_POST['error_page']) : '';
    if (!in_array($page, array('404', '503'), true)) {
        wp_die(esc_html('Nezināma kļūdu lapa.'), esc_html('Pieeja liegta'), array('response' => 400));
    }

    $posted = isset($_POST['semigallia_error']) && is_array($_POST['semigallia_error'])
        ? wp_unslash($_POST['semigallia_error'])
        : array();
    $fields = semigallia_sanitize_error_page_fields($posted, $page);
    if ($fields instanceof WP_Error) {
        $code = $fields->get_error_code();
        if ($code === 'semigallia_error_page_length') {
            semigallia_error_page_redirect('length');
        }
        if ($code === 'semigallia_error_page_url') {
            semigallia_error_page_redirect('url');
        }
        semigallia_error_page_redirect('invalid');
    }

    $stored = semigallia_error_pages_option();
    $notice = 'saved';

    if ($page === '503') {
        $sync = semigallia_sync_error_page_503(semigallia_error_page_503_sync_content($fields));
        if (!$sync['ok']) {
            semigallia_error_page_redirect('sync');
        }
        $stored['standalone_503'] = $sync['location'];
        if ($sync['location'] === 'content') {
            $notice = 'standalone';
        }
    }

    $stored[semigallia_error_page_storage_key($page)] = $fields;
    update_option('semigallia_error_pages', $stored, true);

    semigallia_error_page_redirect($notice);
}
add_action('admin_post_semigallia_save_error_page', 'semigallia_save_error_page');

/**
 * Restore one page to its built-in copy.
 */
function semigallia_reset_error_page(): void
{
    semigallia_require_cap('manage_options');
    check_admin_referer('semigallia_reset_error_page', 'semigallia_error_page_reset_nonce');

    $page = isset($_POST['error_page']) ? (string) wp_unslash($_POST['error_page']) : '';
    if (!in_array($page, array('404', '503'), true)) {
        wp_die(esc_html('Nezināma kļūdu lapa.'), esc_html('Pieeja liegta'), array('response' => 400));
    }

    $stored = semigallia_error_pages_option();
    $notice = 'reset';

    if ($page === '503') {
        $sync = semigallia_sync_error_page_503(semigallia_error_page_503_sync_content(null));
        if (!$sync['ok']) {
            semigallia_error_page_redirect('sync');
        }
        $stored['standalone_503'] = $sync['location'];
        if ($sync['location'] === 'content') {
            $notice = 'standalone';
        }
    }

    unset($stored[semigallia_error_page_storage_key($page)]);
    update_option('semigallia_error_pages', $stored, true);
    semigallia_error_page_redirect($notice);
}
add_action('admin_post_semigallia_reset_error_page', 'semigallia_reset_error_page');

/**
 * @param string $notice saved, reset, invalid, length, sync, or standalone.
 */
function semigallia_error_page_redirect(string $notice): void
{
    wp_safe_redirect(
        add_query_arg(
            array(
                'page' => 'semigallia-errors',
                'semigallia_notice' => $notice,
            ),
            admin_url('admin.php')
        )
    );
    exit;
}
