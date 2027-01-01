<?php
/**
 * Club members on the front page.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!semigallia_section_enabled('members')) {
    return;
}

$members = semigallia_members_for_front();
if ($members === array()) {
    return;
}

$strings = array(
    'title' => semigallia_content('members_title'),
    'more' => semigallia_content('members_more'),
    'less' => semigallia_content('members_less'),
);
$ornament = get_template_directory_uri() . '/assets/images/ornaments/laimas-slotina.svg';
$count = count($members);
?>
<section class="members <?php echo esc_attr(semigallia_section_background('members')); ?>" id="biedri" data-count="<?php echo esc_attr((string) $count); ?>">
    <div class="members__inner page-container">
        <h2 class="section-heading"><?php echo esc_html($strings['title']); ?></h2>
        <span class="section-rule section-rule--roomy" aria-hidden="true"></span>
        <div class="members__grid" id="members-list">
            <?php foreach ($members as $index => $member) : ?>
                <?php
                $name = get_the_title($member);
                $photo_id = semigallia_member_photo_id($member->ID);
                $crafts = semigallia_member_crafts($member->ID);
                $description = semigallia_member_text($member->ID, 'description');
                $defer_photo = $index >= 3;
                $crops = function_exists('semigallia_member_crops')
                    ? semigallia_member_crops($member->ID)
                    : array('desktop' => array('fit' => 'cover', 'x' => 50, 'y' => 18, 'zoom' => 100));
                $crop_style = function_exists('semigallia_image_device_crop_styles')
                    ? semigallia_image_device_crop_styles($crops)
                    : '';
                ?>
                <article class="member-card">
                    <div class="member-card__photo"<?php echo $crop_style !== '' ? ' style="' . esc_attr($crop_style) . '"' : ''; ?>>
                        <?php if ($photo_id) : ?>
                            <?php
                            if (function_exists('semigallia_image_crops_use_contain') ? semigallia_image_crops_use_contain($crops) : (($crops['desktop']['fit'] ?? '') === 'contain')) {
                                $fill = wp_get_attachment_image(
                                    $photo_id,
                                    'semigallia-member',
                                    false,
                                    array(
                                        'class' => 'member-card__fill',
                                        'alt' => '',
                                        'loading' => 'lazy',
                                        'decoding' => 'async',
                                        'sizes' => '(max-width: 599px) calc(100vw - 32px), (max-width: 767px) min(72rem, calc(100vw - 48px)), (max-width: 1099px) calc((min(72rem, 100vw - 48px) - 1.25rem) / 2), 360px',
                                    )
                                );
                                if ($defer_photo) {
                                    $fill = preg_replace('/\s(srcset|src|sizes)="([^"]*)"/', ' data-$1="$2"', $fill) ?? $fill;
                                }
                                echo $fill;
                            }
                            $photo = wp_get_attachment_image(
                                $photo_id,
                                'semigallia-member',
                                false,
                                array(
                                    'class' => 'member-card__image',
                                    'alt' => $name,
                                    'loading' => 'lazy',
                                    'decoding' => 'async',
                                    'sizes' => '(max-width: 599px) calc(100vw - 32px), (max-width: 767px) min(72rem, calc(100vw - 48px)), (max-width: 1099px) calc((min(72rem, 100vw - 48px) - 1.25rem) / 2), 360px',
                                )
                            );
                            if ($defer_photo) {
                                $photo = preg_replace('/\s(srcset|src|sizes)="([^"]*)"/', ' data-$1="$2"', $photo) ?? $photo;
                            }
                            echo $photo;
                            ?>
                        <?php else : ?>
                            <span class="member-card__placeholder" aria-hidden="true"></span>
                        <?php endif; ?>
                    </div>
                    <div class="member-card__body">
                        <h3><?php echo esc_html($name); ?></h3>
                        <?php if ($crafts !== array()) : ?>
                            <p class="member-card__crafts">
                                <?php foreach ($crafts as $craft) : ?>
                                    <span class="member-card__craft"><?php echo esc_html($craft); ?></span>
                                <?php endforeach; ?>
                            </p>
                        <?php endif; ?>
                        <?php if (trim($description) !== '') : ?>
                            <div class="member-card__text"><?php echo wp_kses_post(wpautop($description)); ?></div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if ($count > 2) : ?>
            <div class="members__more">
                <img class="members__ornament" src="<?php echo esc_url($ornament); ?>" alt="" width="280" height="76" aria-hidden="true">
                <button
                    type="button"
                    class="button semigallia-toggle members__toggle"
                    aria-expanded="false"
                    aria-controls="members-list"
                    data-label-collapsed="<?php echo esc_attr($strings['more']); ?>"
                    data-label-expanded="<?php echo esc_attr($strings['less']); ?>"
                >
                    <span class="members__toggle-label"><?php echo esc_html($strings['more']); ?></span>
                    <svg class="semigallia-toggle__chevron members__chevron" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                        <path d="M3 6.5 8 11.5 13 6.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
                <img class="members__ornament" src="<?php echo esc_url($ornament); ?>" alt="" width="280" height="76" aria-hidden="true">
            </div>
        <?php endif; ?>
    </div>
</section>
