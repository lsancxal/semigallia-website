<?php
/**
 * Contacts section after the Instagram section.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!semigallia_section_enabled('contacts')) {
    return;
}

$title = semigallia_content('contacts_title');
$intro = semigallia_content('contacts_intro');
$items = semigallia_contacts_items();
$image_id = semigallia_contacts_image_id();
$placeholder = semigallia_theme_photo_uri('hero.png');
$placeholder_size = semigallia_theme_photo_dimensions('hero.png');
$crops = function_exists('semigallia_contacts_crops')
    ? semigallia_contacts_crops()
    : array('desktop' => array('fit' => 'cover', 'x' => 50, 'y' => 50, 'zoom' => 100));
$crop_style = function_exists('semigallia_image_device_crop_styles')
    ? semigallia_image_device_crop_styles($crops)
    : '';
?>
<section class="contacts <?php echo esc_attr(semigallia_section_background('contacts')); ?>" id="kontakti">
    <div class="contacts__inner page-container">
        <div class="contacts__layout">
            <div class="contacts__media"<?php echo $crop_style !== '' ? ' style="' . esc_attr($crop_style) . '"' : ''; ?>>
                <?php if ($image_id) : ?>
                    <?php
                    if (function_exists('semigallia_image_crops_use_contain') ? semigallia_image_crops_use_contain($crops) : (($crops['desktop']['fit'] ?? '') === 'contain')) {
                        echo wp_get_attachment_image(
                            $image_id,
                            'large',
                            false,
                            array(
                                'class' => 'contacts__fill',
                                'alt' => '',
                                'loading' => 'lazy',
                                'decoding' => 'async',
                                'sizes' => '(max-width: 599px) calc(100vw - 32px), (max-width: 767px) min(72rem, calc(100vw - 48px)), (max-width: 1099px) 42vw, 560px',
                            )
                        );
                    }
                    echo wp_get_attachment_image(
                        $image_id,
                        'large',
                        false,
                        array(
                            'class' => 'contacts__photo',
                            'alt' => $title,
                            'loading' => 'lazy',
                            'decoding' => 'async',
                            'sizes' => '(max-width: 599px) calc(100vw - 32px), (max-width: 767px) min(72rem, calc(100vw - 48px)), (max-width: 1099px) 42vw, 560px',
                        )
                    );
                    ?>
                <?php else : ?>
                    <img class="contacts__photo" src="<?php echo esc_url($placeholder); ?>" alt="<?php echo esc_attr($title); ?>"<?php echo is_array($placeholder_size) ? ' width="' . esc_attr((string) $placeholder_size['width']) . '" height="' . esc_attr((string) $placeholder_size['height']) . '"' : ''; ?> loading="lazy" decoding="async">
                <?php endif; ?>
            </div>
            <div class="contacts__content">
                <h2 class="section-heading section-heading--start"><?php echo esc_html($title); ?></h2>
                <span class="section-rule section-rule--start" aria-hidden="true"></span>
                <?php if ($intro !== '') : ?>
                    <p class="contacts__intro"><?php echo esc_html($intro); ?></p>
                <?php endif; ?>
                <?php if ($items !== array()) : ?>
                    <ul class="contacts__list">
                        <?php foreach ($items as $item) : ?>
                            <li>
                                <a class="contacts__link" href="<?php echo esc_url($item['href']); ?>"<?php echo $item['external'] ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                                    <?php echo wp_kses(semigallia_contacts_icon($item['type']), semigallia_contacts_icon_allowed_html()); ?>
                                    <span class="screen-reader-text"><?php echo esc_html(semigallia_contacts_accessible_label($item['type'])); ?>: </span>
                                    <span class="contacts__value"><?php echo esc_html($item['text']); ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
