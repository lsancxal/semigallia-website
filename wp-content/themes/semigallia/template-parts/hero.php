<?php
/**
 * Front-page hero.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!semigallia_section_enabled('hero')) {
    return;
}

$hero_image_id = semigallia_hero_image_id();
$hero_focal = semigallia_hero_focal();
$hero_crops = function_exists('semigallia_hero_crops') ? semigallia_hero_crops() : array();
$hero_saved_crops = function_exists('semigallia_hero_has_saved_crops') && semigallia_hero_has_saved_crops();
$hero_crop_style = $hero_saved_crops ? semigallia_image_device_crop_styles($hero_crops) : '';
?>
<section class="hero">
    <div class="hero__photo"<?php echo $hero_image_id ? '' : ' role="img" aria-label="' . esc_attr(semigallia_content('hero_alt')) . '"'; ?><?php echo $hero_crop_style !== '' ? ' style="' . esc_attr($hero_crop_style) . '"' : ''; ?>>
        <?php if ($hero_image_id) : ?>
            <?php
            $hero_srcset = semigallia_hero_image_srcset($hero_image_id);
            $hero_attrs = array(
                'class' => 'hero__image',
                'alt' => semigallia_content('hero_alt'),
                'loading' => 'eager',
                'fetchpriority' => 'high',
                'decoding' => 'async',
                'sizes' => semigallia_hero_image_sizes(),
            );
            if (!$hero_saved_crops) {
                $hero_attrs['style'] = sprintf('object-position: %1$d%% %2$d%%;', $hero_focal[0], $hero_focal[1]);
            }
            if ($hero_srcset !== '') {
                $hero_attrs['srcset'] = $hero_srcset;
            }
            if ($hero_saved_crops && in_array('contain', array_column($hero_crops, 'fit'), true)) {
                $fill_attrs = $hero_attrs;
                $fill_attrs['class'] = 'hero__fill';
                $fill_attrs['alt'] = '';
                unset($fill_attrs['fetchpriority']);
                echo wp_get_attachment_image(
                    $hero_image_id,
                    'semigallia-hero-1920',
                    false,
                    $fill_attrs
                );
            }
            echo wp_get_attachment_image(
                $hero_image_id,
                'semigallia-hero-1920',
                false,
                $hero_attrs
            );
            ?>
        <?php else : ?>
            <span class="hero__placeholder"><?php echo esc_html(semigallia_content('hero_placeholder')); ?></span>
        <?php endif; ?>
    </div>
    <div class="hero__shade" aria-hidden="true"></div>
    <div class="hero__layout page-container">
        <div class="hero__copy">
            <h1 id="hero-title"><?php echo esc_html(semigallia_content('hero_title')); ?></h1>
            <span class="hero__rule" aria-hidden="true"></span>
            <div class="hero__intro"><?php echo wp_kses_post(semigallia_formatted_content('hero_text')); ?></div>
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
