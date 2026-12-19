<?php
/**
 * Error-page administration screen.
 */

if (!defined('ABSPATH')) {
    exit;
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
        <?php
        semigallia_admin_notices(
            array(
                'reset' => array('notice-success', 'Noklusējuma vērtības ir atjaunotas.'),
                'invalid' => array('notice-error', 'Virsraksts, apraksts un pogas teksts ir jāaizpilda latviešu un angļu valodā.'),
                'url' => array('notice-error', 'Pogas saite nav derīga. Atļautas ir iekšējās relatīvās saites un http vai https adreses.'),
                'length' => array('notice-error', 'Teksts ir pārāk garš. Virsraksts var būt līdz 500 rakstzīmēm, pogas teksts līdz 200 un apraksts līdz 5000.'),
                'sync' => array('notice-error', '503 lapas saturs nav saglabāts, jo atsevišķās lapas neizdevās atjaunināt. Paliek iepriekšējās sekmīgi izveidotās lapas.'),
            )
        );
        semigallia_error_page_admin_notices();
        ?>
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
                <p class="description">Saglabājot izmaiņas, tiek atjauninātas abas atsevišķās 503 lapas, kas darbojas bez WordPress. Latviešu lapa ir 503.html, angļu lapa ir 503-en.html. Kad WordPress nav pieejams, serverim jāizvēlas fails bez novirzīšanas: vispirms derīgs lang parametrs, pēc tam sīkdatne semigallia_lang, un noklusējumā latviešu fails. Atbildei jābūt Cache-Control: private, no-store un Vary: Cookie.</p>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('semigallia_save_error_page', 'semigallia_error_page_nonce'); ?>
                <input type="hidden" name="action" value="semigallia_save_error_page">
                <input type="hidden" name="error_page" value="<?php echo esc_attr($page); ?>">
                <?php
                semigallia_render_language_fields(
                    'semigallia_error',
                    $fields,
                    static function (string $name, string $language) use ($page): string {
                        $content = semigallia_error_page($page, $language);

                        return $content[$name];
                    },
                    'semigallia-error-' . $page
                );
                ?>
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
            semigallia_admin_redirect('semigallia-errors', 'length');
        }
        if ($code === 'semigallia_error_page_url') {
            semigallia_admin_redirect('semigallia-errors', 'url');
        }
        semigallia_admin_redirect('semigallia-errors', 'invalid');
    }

    $stored = semigallia_error_pages_option();
    $notice = 'saved';

    if ($page === '503') {
        $sync = semigallia_sync_error_page_503(semigallia_error_page_503_sync_content($fields));
        if (!$sync['ok']) {
            semigallia_admin_redirect('semigallia-errors', 'sync');
        }
        $stored['standalone_503'] = $sync['location'];
        if ($sync['location'] === 'content') {
            $notice = 'standalone';
        }
    }

    $stored[semigallia_error_page_storage_key($page)] = $fields;
    update_option('semigallia_error_pages', $stored, true);

    semigallia_admin_redirect('semigallia-errors', $notice);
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
            semigallia_admin_redirect('semigallia-errors', 'sync');
        }
        $stored['standalone_503'] = $sync['location'];
        if ($sync['location'] === 'content') {
            $notice = 'standalone';
        }
    }

    unset($stored[semigallia_error_page_storage_key($page)]);
    update_option('semigallia_error_pages', $stored, true);
    semigallia_admin_redirect('semigallia-errors', $notice);
}
add_action('admin_post_semigallia_reset_error_page', 'semigallia_reset_error_page');
