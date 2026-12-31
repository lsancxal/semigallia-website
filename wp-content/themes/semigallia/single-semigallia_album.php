<?php
/**
 * Public album page. The site header and footer stay the same as the homepage.
 */

if (!defined('ABSPATH')) {
    exit;
}

$album = get_queried_object();
if (!$album instanceof WP_Post || $album->post_type !== SEMIGALLIA_ALBUM_TYPE) {
    get_header();
    get_footer();
    return;
}

$photos = semigallia_album_photo_ids($album->ID);
$title = semigallia_album_title($album->ID);
$year = semigallia_album_year_label($album->ID);
$description = semigallia_album_description($album->ID);
$photographer_html = semigallia_album_photographer_html($album->ID);
$share_url = semigallia_album_language_url($album->ID, semigallia_current_language());
$strings = array(
    'back' => semigallia_content('gallery_back'),
    'share' => semigallia_content('gallery_share'),
    'copied' => semigallia_content('gallery_copied'),
    'more' => semigallia_content('gallery_photos_more'),
    'close' => semigallia_content('gallery_close'),
    'prev' => semigallia_content('gallery_prev'),
    'next' => semigallia_content('gallery_next'),
    'loading' => semigallia_content('gallery_loading'),
    'error' => semigallia_content('gallery_error'),
    'progress' => semigallia_content('gallery_progress'),
);
$count = count($photos);
$initial_shown = min($count, 9);

get_header();
?>
<main id="main">
    <article
        class="album-page bg-linen"
        data-album-page
        data-progress-template="<?php echo esc_attr($strings['progress']); ?>"
        data-loading-label="<?php echo esc_attr($strings['loading']); ?>"
        data-error-label="<?php echo esc_attr($strings['error']); ?>"
    >
        <div class="album-page__inner page-container">
            <p class="album-page__back">
                <a class="semigallia-toggle" href="<?php echo esc_url(semigallia_gallery_home_url()); ?>">
                    <span class="album-page__back-icon" aria-hidden="true">←</span>
                    <?php echo esc_html($strings['back']); ?>
                </a>
            </p>
            <header class="album-page__header">
                <h1 class="section-heading"><?php echo esc_html($title); ?></h1>
                <span class="section-rule" aria-hidden="true"></span>
                <?php if ($year !== '') : ?>
                    <p class="album-page__meta">
                        <span><?php echo esc_html($year); ?></span>
                    </p>
                <?php endif; ?>
                <?php if ($photographer_html !== '') : ?>
                    <p class="album-page__photographer">
                        <?php echo wp_kses($photographer_html, array('a' => array('href' => true, 'target' => true, 'rel' => true))); ?>
                    </p>
                <?php endif; ?>
                <?php if ($description !== '') : ?>
                    <div class="album-page__description">
                        <?php echo wp_kses_post(wpautop($description)); ?>
                    </div>
                <?php endif; ?>
                <p class="album-page__share">
                    <button
                        type="button"
                        class="button semigallia-toggle"
                        data-album-share
                        data-share-url="<?php echo esc_url($share_url); ?>"
                        data-share-title="<?php echo esc_attr($title); ?>"
                        data-copied-label="<?php echo esc_attr($strings['copied']); ?>"
                    >
                        <svg class="album-page__share-icon" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                            <circle cx="12.2" cy="3.4" r="1.7" fill="none" stroke="currentColor" stroke-width="1.4"/>
                            <circle cx="3.8" cy="8" r="1.7" fill="none" stroke="currentColor" stroke-width="1.4"/>
                            <circle cx="12.2" cy="12.6" r="1.7" fill="none" stroke="currentColor" stroke-width="1.4"/>
                            <path d="M5.3 7.2 10.6 4.2M5.3 8.8 10.6 11.8" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                        </svg>
                        <?php echo esc_html($strings['share']); ?>
                    </button>
                    <span class="screen-reader-text" data-album-share-status aria-live="polite"></span>
                </p>
            </header>
            <div class="album-page__grid" id="album-photos">
                <?php foreach ($photos as $index => $photo_id) : ?>
                    <?php
                    $preview = semigallia_gallery_image_src($photo_id, 'semigallia-gallery-preview-480');
                    $full = semigallia_gallery_image_src($photo_id, 'semigallia-gallery-lightbox');
                    $srcset = semigallia_gallery_image_srcset($photo_id, array('semigallia-gallery-preview-480', 'semigallia-gallery-preview-960'));
                    $alt = (string) get_post_meta($photo_id, '_wp_attachment_image_alt', true);
                    if ($alt === '') {
                        $alt = $title;
                    }
                    $defer = $index >= 9;
                    $public_id = semigallia_gallery_photo_public_id($photo_id);
                    ?>
                    <button
                        type="button"
                        class="album-photo"
                        data-album-photo
                        data-photo-id="<?php echo esc_attr($public_id); ?>"
                        data-full="<?php echo esc_url(is_array($full) ? $full['url'] : ''); ?>"
                        data-alt="<?php echo esc_attr($alt); ?>"
                    >
                        <?php if (is_array($preview)) : ?>
                            <img
                                class="album-photo__image"
                                <?php if ($defer) : ?>
                                    data-src="<?php echo esc_url($preview['url']); ?>"
                                    <?php if ($srcset !== '') : ?>
                                        data-srcset="<?php echo esc_attr($srcset); ?>"
                                        data-sizes="(max-width: 767px) calc(100vw - 32px), (max-width: 1099px) calc((min(72rem, 100vw - 48px) - 1.25rem) / 2), calc((min(72rem, 100vw - 48px) - 2.5rem) / 3)"
                                    <?php endif; ?>
                                <?php else : ?>
                                    src="<?php echo esc_url($preview['url']); ?>"
                                    <?php if ($srcset !== '') : ?>
                                        srcset="<?php echo esc_attr($srcset); ?>"
                                        sizes="(max-width: 767px) calc(100vw - 32px), (max-width: 1099px) calc((min(72rem, 100vw - 48px) - 1.25rem) / 2), calc((min(72rem, 100vw - 48px) - 2.5rem) / 3)"
                                    <?php endif; ?>
                                <?php endif; ?>
                                alt="<?php echo esc_attr($alt); ?>"
                                <?php if ($preview['width'] > 0 && $preview['height'] > 0) : ?>
                                    width="<?php echo esc_attr((string) $preview['width']); ?>"
                                    height="<?php echo esc_attr((string) $preview['height']); ?>"
                                <?php endif; ?>
                                loading="lazy"
                                decoding="async"
                            >
                        <?php endif; ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <?php if ($count > 0) : ?>
                <p class="screen-reader-text" data-album-progress aria-live="polite">
                    <?php echo esc_html(semigallia_gallery_progress_label($initial_shown, $count)); ?>
                </p>
            <?php endif; ?>
            <?php if ($count > 3) : ?>
                <div class="album-page__more">
                    <button type="button" class="button semigallia-toggle" data-album-more>
                        <span class="semigallia-toggle__label"><?php echo esc_html($strings['more']); ?></span>
                        <svg class="semigallia-toggle__chevron" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                            <path d="M3 6.5 8 11.5 13 6.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </div>
            <?php endif; ?>
        </div>
        <div class="album-lightbox" data-album-lightbox hidden>
            <div class="album-lightbox__backdrop" data-album-lightbox-close></div>
            <div class="album-lightbox__dialog bg-instagram" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr($title); ?>">
                <button type="button" class="album-lightbox__close" data-album-lightbox-close>
                    <span class="screen-reader-text"><?php echo esc_html($strings['close']); ?></span>
                    <span aria-hidden="true">×</span>
                </button>
                <button type="button" class="album-lightbox__nav album-lightbox__nav--prev" data-album-lightbox-prev>
                    <span class="screen-reader-text"><?php echo esc_html($strings['prev']); ?></span>
                    <span aria-hidden="true">‹</span>
                </button>
                <div class="album-lightbox__stage">
                    <img class="album-lightbox__image" alt="" data-album-lightbox-image>
                    <p class="album-lightbox__status" data-album-lightbox-status aria-live="polite"></p>
                </div>
                <button type="button" class="album-lightbox__nav album-lightbox__nav--next" data-album-lightbox-next>
                    <span class="screen-reader-text"><?php echo esc_html($strings['next']); ?></span>
                    <span aria-hidden="true">›</span>
                </button>
            </div>
        </div>
    </article>
</main>
<?php
get_footer();
