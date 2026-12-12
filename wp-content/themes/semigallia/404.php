<?php
/**
 * Missing pages. The site header, navigation, and loader are not used.
 */

if (!defined('ABSPATH')) {
    exit;
}

status_header(404);
nocache_headers();
header('Cache-Control: no-cache, must-revalidate, max-age=0, no-store, private');
if (function_exists('semigallia_vary_language_cache')) {
    semigallia_vary_language_cache();
}

$year = wp_date('Y');
$language = function_exists('semigallia_current_language') ? semigallia_current_language() : 'lv';
if (function_exists('semigallia_error_page')) {
    $error_page = semigallia_error_page('404', $language);
} else {
    $error_page = array(
        'title' => $language === 'en' ? 'It seems you\'ve lost your way in the forests of Zemgale...' : 'Šķiet, esi nomaldījies Zemgales mežos...',
        'description' => $language === 'en' ? 'The page you are looking for could not be found or is no longer available.' : 'Meklētā lapa nav atrasta vai vairs nav pieejama.',
        'button_label' => $language === 'en' ? 'Return to homepage' : 'Atgriezties sākumlapā',
        'button_url' => $language === 'en' ? add_query_arg('lang', 'en', home_url('/')) : home_url('/'),
    );
}
$external_link = function_exists('semigallia_error_page_url_is_external') && semigallia_error_page_url_is_external($error_page['button_url']);
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr($language); ?>">
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class('error-page error-page--404'); ?>>
<?php wp_body_open(); ?>
<main class="error-page__main" id="main">
    <div class="error-page__stage">
        <div class="error-page__content">
            <div class="error-page__identity">
                <?php echo semigallia_logo_markup('error-page__logo'); ?>
                <p class="error-page__brand">SEMIGALLIA</p>
            </div>
            <p class="error-page__code">404</p>
            <div class="error-page__message">
                <span class="error-page__rule" aria-hidden="true"></span>
                <h1 class="error-page__title"><?php echo esc_html($error_page['title']); ?></h1>
                <p class="error-page__text"><?php echo esc_html($error_page['description']); ?></p>
                <a class="button button--primary" href="<?php echo esc_url($error_page['button_url']); ?>"<?php echo $external_link ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html($error_page['button_label']); ?></a>
            </div>
        </div>
    </div>
</main>
<footer>
    <p class="site-legal">© <?php echo esc_html($year); ?> Semigallia</p>
</footer>
<script>
(function () {
    var page = document.querySelector(".error-page--404");
    var identity = document.querySelector(".error-page__identity");
    var message = document.querySelector(".error-page__message");
    var footer = document.querySelector("footer");

    if (!page || !identity || !message) {
        return;
    }

    function fits() {
        page.classList.remove("is-error-flow");
        var identityBox = identity.getBoundingClientRect();
        var messageBox = message.getBoundingClientRect();
        var limit = footer ? footer.getBoundingClientRect().top : window.innerHeight;

        if (identityBox.top < 8 || messageBox.bottom > limit - 12) {
            page.classList.add("is-error-flow");
        }
    }

    fits();
    window.addEventListener("resize", fits);
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(fits);
    }
}());
</script>
<?php wp_footer(); ?>
</body>
</html>
