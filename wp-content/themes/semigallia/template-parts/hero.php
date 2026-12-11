<?php
/**
 * Front-page hero.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (function_exists('semigallia_section_enabled') && !semigallia_section_enabled('hero')) {
    return;
}

$hero_image_id = semigallia_hero_image_id();
$hero_focal = semigallia_hero_focal();
?>
<section class="hero">
    <div class="hero__photo"<?php echo $hero_image_id ? '' : ' role="img" aria-label="' . esc_attr(semigallia_content('hero_alt')) . '"'; ?>>
        <?php if ($hero_image_id) : ?>
            <?php
            echo wp_get_attachment_image(
                $hero_image_id,
                'semigallia-hero-1920',
                false,
                array(
                    'class' => 'hero__image',
                    'alt' => semigallia_content('hero_alt'),
                    'loading' => 'eager',
                    'fetchpriority' => 'high',
                    'decoding' => 'async',
                    'sizes' => '100vw',
                    'style' => sprintf('object-position: %1$d%% %2$d%%;', $hero_focal[0], $hero_focal[1]),
                )
            );
            ?>
        <?php else : ?>
            <span class="hero__placeholder"><?php echo esc_html(semigallia_current_language() === 'en' ? 'Photo placeholder' : 'Attēla vieta'); ?></span>
        <?php endif; ?>
    </div>
    <div class="hero__shade" aria-hidden="true"></div>
    <div class="hero__layout">
        <div class="hero__copy">
            <h1 id="hero-title"><?php echo esc_html(semigallia_content('hero_title')); ?></h1>
            <span class="hero__rule" aria-hidden="true"></span>
            <div class="hero__intro"><?php echo semigallia_formatted_content('hero_text'); ?></div>
        </div>
        <div class="hero__actions">
                <a class="button button--primary" href="<?php echo esc_url(semigallia_link('hero_primary_url')); ?>">
                    <?php echo esc_html(semigallia_content('hero_primary_label')); ?>
                    <svg class="icon icon--down" viewBox="0 0 20 20" aria-hidden="true" focusable="false">
                        <path d="M10 3.5v11" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        <path d="M5.5 11.2 10 15.5l4.5-4.3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <svg class="icon icon--forward" viewBox="0 0 20 20" aria-hidden="true" focusable="false">
                        <path d="M4 10h11" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        <path d="M11.2 5.5 15.5 10l-4.3 4.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
                <a class="button button--secondary" href="<?php echo esc_url(semigallia_link('hero_secondary_url')); ?>">
                    <svg class="icon icon--mail" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <rect x="1.75" y="4" width="20.5" height="16" rx="1.6" fill="none" stroke="currentColor" stroke-width="1.7"/>
                        <path d="M2.4 5.2 12 13.4 21.6 5.2" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                    </svg>
                    <?php echo esc_html(semigallia_content('hero_secondary_label')); ?>
                </a>
        </div>
    </div>
</section>
