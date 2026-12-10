<?php
/**
 * Site header: brand, navigation, and language switcher.
 */

if (!defined('ABSPATH')) {
    exit;
}

$language = semigallia_current_language();
$logo_src = get_template_directory_uri() . '/assets/images/logo.png?ver=' . filemtime(get_template_directory() . '/assets/images/logo.png');
?>
<header class="site-header">
    <div class="site-header__inner">
        <a class="brand" href="<?php echo esc_url(semigallia_with_lang(home_url('/'))); ?>">
            <?php if (has_custom_logo()) : ?>
                <?php
                echo wp_get_attachment_image(
                    (int) get_theme_mod('custom_logo'),
                    'full',
                    false,
                    array(
                        'class' => 'brand__logo',
                        'alt' => '',
                    )
                );
                ?>
            <?php else : ?>
                <img
                    class="brand__logo"
                    src="<?php echo esc_url($logo_src); ?>"
                    alt=""
                    width="640"
                    height="640"
                >
            <?php endif; ?>
            <span class="brand__text">
                <span class="brand__name"><?php bloginfo('name'); ?></span>
                <span class="brand__tagline"><?php echo esc_html(semigallia_content('tagline')); ?></span>
            </span>
        </a>

        <button
            class="nav-toggle"
            type="button"
            aria-expanded="false"
            aria-controls="site-navigation"
        >
            <span class="screen-reader-text"><?php echo esc_html(semigallia_content('menu_label')); ?></span>
            <span class="nav-toggle__icon" aria-hidden="true"></span>
        </button>

        <div class="site-header__panel" id="site-navigation">
            <nav class="primary-nav" aria-label="<?php echo esc_attr(semigallia_content('nav_label')); ?>">
                <?php
                wp_nav_menu(
                    array(
                        'theme_location' => 'primary',
                        'container' => false,
                        'menu_class' => 'primary-nav__list',
                        'fallback_cb' => false,
                        'depth' => 1,
                    )
                );
                ?>
            </nav>
            <nav class="language-switcher" aria-label="<?php echo esc_attr(semigallia_content('language_label')); ?>">
                <?php foreach (array('lv' => 'LV', 'en' => 'EN') as $code => $label) : ?>
                    <a
                        class="language-switcher__link<?php echo $language === $code ? ' is-current' : ''; ?>"
                        href="<?php echo esc_url(semigallia_language_url($code)); ?>"
                        lang="<?php echo esc_attr($code); ?>"
                        hreflang="<?php echo esc_attr($code); ?>"
                        <?php echo $language === $code ? 'aria-current="true"' : ''; ?>
                    ><span class="language-switcher__label"><?php echo esc_html($label); ?></span></a>
                <?php endforeach; ?>
            </nav>
        </div>
    </div>
</header>
