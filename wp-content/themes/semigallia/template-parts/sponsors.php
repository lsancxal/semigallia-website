<?php
/**
 * Sponsors section before Contacts.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!semigallia_sponsors_visible()) {
    return;
}

$sponsors = semigallia_sponsors_for_front();
$title = semigallia_content('sponsors_title');
$new_tab = semigallia_content('sponsors_new_tab');
$count = count($sponsors);
?>
<section class="sponsors <?php echo esc_attr(semigallia_section_background('sponsors')); ?>" id="draugi" data-count="<?php echo esc_attr((string) $count); ?>">
    <div class="sponsors__inner page-container">
        <h2 class="section-heading"><?php echo esc_html($title); ?></h2>
        <span class="section-rule section-rule--roomy" aria-hidden="true"></span>
        <ul class="sponsors__list">
            <?php foreach ($sponsors as $sponsor) : ?>
                <?php
                $name = get_the_title($sponsor);
                $logo_id = semigallia_sponsor_logo_id($sponsor->ID);
                $url = semigallia_sponsor_url($sponsor->ID);
                $label = trim($name . ' (' . $new_tab . ')');
                ?>
                <li class="sponsors__item">
                    <a class="sponsors__link" href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr($label); ?>">
                        <?php
                        $logo = wp_get_attachment_image(
                            $logo_id,
                            'semigallia-sponsor-320',
                            false,
                            array(
                                'class' => 'sponsors__logo',
                                'alt' => $name,
                                'loading' => 'lazy',
                                'decoding' => 'async',
                                'sizes' => '(max-width: 599px) calc(((100vw - 32px - 1.25rem) / 2) - 2rem), (max-width: 767px) calc(((min(72rem, 100vw - 48px) - 1.25rem) / 2) - 2rem), (max-width: 1099px) calc(((min(72rem, 100vw - 48px) - 2.5rem) / 3) - 2.5rem), calc(((min(72rem, 100vw - 48px) - 3.75rem) / 4) - 3rem)',
                            )
                        );
                        // WordPress prefixes lazy-image sizes with auto, which stretches a
                        // low-resolution logo to the card. Keep the layout sizes only.
                        echo str_replace('sizes="auto, ', 'sizes="', $logo);
                        ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
