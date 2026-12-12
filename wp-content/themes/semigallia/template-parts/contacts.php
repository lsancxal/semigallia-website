<?php
/**
 * Contacts section after the Instagram section.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (function_exists('semigallia_section_enabled') && !semigallia_section_enabled('contacts')) {
    return;
}

$title = semigallia_content('contacts_title');
$intro = semigallia_content('contacts_intro');
$items = function_exists('semigallia_contacts_items') ? semigallia_contacts_items() : array();
$image_id = function_exists('semigallia_contacts_image_id') ? semigallia_contacts_image_id() : 0;
$placeholder = function_exists('semigallia_theme_photo_uri')
    ? semigallia_theme_photo_uri('hero.png')
    : get_template_directory_uri() . '/assets/images/hero.png';
?>
<section class="contacts <?php echo esc_attr(semigallia_section_background('contacts')); ?>" id="kontakti">
    <div class="contacts__inner">
        <div class="contacts__layout">
            <div class="contacts__media">
                <?php if ($image_id) : ?>
                    <?php
                    echo wp_get_attachment_image(
                        $image_id,
                        'large',
                        false,
                        array(
                            'class' => 'contacts__photo',
                            'alt' => $title,
                            'loading' => 'lazy',
                            'decoding' => 'async',
                            'sizes' => '(max-width: 767px) 90vw, (max-width: 1099px) 42vw, 560px',
                        )
                    );
                    ?>
                <?php else : ?>
                    <img class="contacts__photo" src="<?php echo esc_url($placeholder); ?>" alt="<?php echo esc_attr($title); ?>" width="1200" height="900" loading="lazy" decoding="async">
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
                                    <?php echo semigallia_contacts_icon($item['type']); ?>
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
