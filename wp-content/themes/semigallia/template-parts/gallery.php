<?php
/**
 * Public gallery albums on the front page.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!semigallia_gallery_visible()) {
    return;
}

$albums = semigallia_albums_for_front();
$strings = array(
    'title' => semigallia_content('gallery_title'),
    'more' => semigallia_content('gallery_more'),
    'less' => semigallia_content('gallery_less'),
);
$count = count($albums);
?>
<section class="gallery <?php echo esc_attr(semigallia_section_background('gallery')); ?>" id="galerija" data-count="<?php echo esc_attr((string) $count); ?>">
    <div class="gallery__inner page-container">
        <h2 class="section-heading"><?php echo esc_html($strings['title']); ?></h2>
        <span class="section-rule section-rule--roomy" aria-hidden="true"></span>
        <div class="gallery__grid" id="gallery-list">
            <?php foreach ($albums as $index => $album) : ?>
                <?php
                $cover_id = semigallia_album_cover_id($album->ID);
                $photo_count = count(semigallia_album_photo_ids($album->ID));
                $year = semigallia_album_year($album->ID);
                $title = semigallia_album_title($album->ID);
                $url = semigallia_album_public_url($album->ID);
                $defer_cover = $index >= 1;
                $cover = $cover_id ? semigallia_gallery_image_src($cover_id, 'semigallia-gallery-cover-480') : null;
                $srcset = $cover_id ? semigallia_gallery_image_srcset($cover_id, array('semigallia-gallery-cover-480', 'semigallia-gallery-cover-800')) : '';
                ?>
                <article class="album-card">
                    <a class="album-card__link" href="<?php echo esc_url($url); ?>">
                        <div class="album-card__cover">
                            <?php if (is_array($cover)) : ?>
                                <img
                                    class="album-card__image"
                                    <?php if ($defer_cover) : ?>
                                        data-src="<?php echo esc_url($cover['url']); ?>"
                                        <?php if ($srcset !== '') : ?>
                                            data-srcset="<?php echo esc_attr($srcset); ?>"
                                            data-sizes="(max-width: 767px) calc(100vw - 32px), (max-width: 1099px) calc((min(72rem, 100vw - 48px) - 1.25rem) / 2), calc((min(72rem, 100vw - 48px) - 2.5rem) / 3)"
                                        <?php endif; ?>
                                    <?php else : ?>
                                        src="<?php echo esc_url($cover['url']); ?>"
                                        <?php if ($srcset !== '') : ?>
                                            srcset="<?php echo esc_attr($srcset); ?>"
                                            sizes="(max-width: 767px) calc(100vw - 32px), (max-width: 1099px) calc((min(72rem, 100vw - 48px) - 1.25rem) / 2), calc((min(72rem, 100vw - 48px) - 2.5rem) / 3)"
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    alt=""
                                    width="<?php echo esc_attr((string) $cover['width']); ?>"
                                    height="<?php echo esc_attr((string) $cover['height']); ?>"
                                    loading="lazy"
                                    decoding="async"
                                >
                            <?php else : ?>
                                <span class="album-card__placeholder" aria-hidden="true"></span>
                            <?php endif; ?>
                        </div>
                        <div class="album-card__body">
                            <h3><?php echo esc_html($title); ?></h3>
                            <p class="album-card__meta">
                                <?php if ($year !== '') : ?>
                                    <span class="album-card__year"><?php echo esc_html($year); ?></span>
                                <?php endif; ?>
                                <span class="album-card__count">
                                    <svg class="album-card__icon" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                                        <rect x="1.5" y="3.5" width="13" height="10" rx="1.2" fill="none" stroke="currentColor" stroke-width="1.4"/>
                                        <circle cx="5.4" cy="7.1" r="1.15" fill="currentColor"/>
                                        <path d="M3.2 12.1 6.4 8.8l2.1 2.1 1.7-1.8 2.6 3" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <span><?php echo esc_html(semigallia_gallery_photo_count_label($photo_count)); ?></span>
                                </span>
                            </p>
                        </div>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if ($count > 1) : ?>
            <div class="gallery__more">
                <button
                    type="button"
                    class="button semigallia-toggle gallery__toggle"
                    aria-expanded="false"
                    aria-controls="gallery-list"
                    data-label-collapsed="<?php echo esc_attr($strings['more']); ?>"
                    data-label-expanded="<?php echo esc_attr($strings['less']); ?>"
                >
                    <span class="semigallia-toggle__label gallery__toggle-label"><?php echo esc_html($strings['more']); ?></span>
                    <svg class="semigallia-toggle__chevron" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                        <path d="M3 6.5 8 11.5 13 6.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </div>
        <?php endif; ?>
    </div>
</section>
