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
    <div class="sponsors__inner">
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
                        echo wp_get_attachment_image(
                            $logo_id,
                            'semigallia-sponsor-320',
                            false,
                            array(
                                'class' => 'sponsors__logo',
                                'alt' => $name,
                                'loading' => 'lazy',
                                'decoding' => 'async',
                                'sizes' => '(max-width: 767px) calc((90vw - 1.25rem) / 2), (max-width: 1099px) calc((90vw - 2.5rem) / 3), 220px',
                            )
                        );
                        ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
