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
$cover_id = semigallia_album_banner_id($album->ID);
$crops = semigallia_album_banner_crops($album->ID);
$crop_styles = array();
foreach ($crops as $device => $crop) {
    $crop_styles[] = sprintf(
        '--%1$s-position:%2$d%% %3$d%%;--%1$s-fit:%4$s;--%1$s-zoom:%5$s;--%1$s-fill:%6$s',
        $device, $crop['x'], $crop['y'], $crop['fit'], $crop['zoom'] / 100,
        $crop['fit'] === 'contain' ? 'block' : 'none'
    );
}
$cover = $cover_id ? semigallia_album_banner_image_src($cover_id) : null;
$cover_srcset = $cover_id ? semigallia_gallery_image_srcset($cover_id, semigallia_album_banner_size_names()) : '';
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
    'retry' => semigallia_content('gallery_retry'),
    'progress' => semigallia_content('gallery_progress'),
    'zoom' => semigallia_content('gallery_zoom'),
    'zoom_out' => semigallia_content('gallery_zoom_out'),
    'share_photo' => semigallia_content('gallery_share_photo'),
    'copied_photo' => semigallia_content('gallery_copied_photo'),
    'thumbs' => semigallia_content('gallery_thumbs'),
    'thumbs_hide' => semigallia_content('gallery_thumbs_hide'),
);
$count = count($photos);
$batch_sizes = semigallia_album_grid_batch_sizes();
$initial_shown = min($count, $batch_sizes['desktop']);
$direct_photo_attachment = semigallia_album_requested_photo_attachment_id($album->ID);
$direct_photo = $direct_photo_attachment > 0;
$direct_full = $direct_photo ? semigallia_gallery_image_src($direct_photo_attachment, 'semigallia-gallery-lightbox') : null;
$direct_srcset = $direct_photo ? semigallia_gallery_image_srcset($direct_photo_attachment, semigallia_album_lightbox_size_names()) : '';
$photo_alts = array();
foreach ($photos as $photo_id) {
    $photo_alts[] = (string) get_post_meta($photo_id, '_wp_attachment_image_alt', true);
}
$preview_sizes = semigallia_album_preview_sizes_attr();
$meta_parts = array();
if ($year !== '') {
    $meta_parts[] = '<span>' . esc_html($year) . '</span>';
}
if ($count > 0) {
    $meta_parts[] = '<span>' . esc_html(semigallia_gallery_photo_count_label($count)) . '</span>';
}
$photographer_part = $photographer_html !== ''
    ? '<span class="album-page__photographer">' . wp_kses($photographer_html, array('a' => array('href' => true, 'target' => true, 'rel' => true))) . '</span>'
    : '';

get_header();
?>
<main id="main">
    <article
        class="album-page bg-linen"
        data-album-page
        data-progress-template="<?php echo esc_attr($strings['progress']); ?>"
        data-loading-label="<?php echo esc_attr($strings['loading']); ?>"
        data-error-label="<?php echo esc_attr($strings['error']); ?>"
        data-retry-label="<?php echo esc_attr($strings['retry']); ?>"
        data-zoom-label="<?php echo esc_attr($strings['zoom']); ?>"
        data-zoom-out-label="<?php echo esc_attr($strings['zoom_out']); ?>"
        data-thumbs-label="<?php echo esc_attr($strings['thumbs']); ?>"
        data-thumbs-hide-label="<?php echo esc_attr($strings['thumbs_hide']); ?>"
        data-album-title="<?php echo esc_attr($title); ?>"
        data-album-year="<?php echo esc_attr($year); ?>"
        data-direct-photo="<?php echo $direct_photo ? '1' : '0'; ?>"
    >
        <header class="album-banner">
            <div class="album-banner__photo" style="<?php echo esc_attr(implode(';', $crop_styles)); ?>">
                <?php if (is_array($cover)) : ?>
                    <?php
                    $layers = in_array('contain', array_column($crops, 'fit'), true) ? array('fill', 'image') : array('image');
                    foreach ($layers as $layer) :
                        ?>
                        <img
                            class="album-banner__<?php echo esc_attr($layer); ?>"
                            src="<?php echo esc_url($cover['url']); ?>"
                            <?php if ($cover_srcset !== '') : ?>
                                srcset="<?php echo esc_attr($cover_srcset); ?>"
                                sizes="<?php echo esc_attr(semigallia_album_banner_sizes_attr()); ?>"
                            <?php endif; ?>
                            alt="<?php echo $layer === 'image' ? esc_attr($title) : ''; ?>"
                            <?php if ($cover['width'] > 0 && $cover['height'] > 0) : ?>
                                width="<?php echo esc_attr((string) $cover['width']); ?>"
                                height="<?php echo esc_attr((string) $cover['height']); ?>"
                            <?php endif; ?>
                            loading="eager"
                            fetchpriority="<?php echo $direct_photo ? 'low' : 'high'; ?>"
                            decoding="async"
                        >
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="album-banner__shade" aria-hidden="true"></div>
            <div class="album-banner__bar">
                <a class="album-banner__back" href="<?php echo esc_url(semigallia_gallery_home_url()); ?>">
                    <svg class="album-banner__back-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                        <path d="M20 12H4m7-7-7 7 7 7"/>
                    </svg>
                    <span class="album-banner__back-label"><?php echo esc_html($strings['back']); ?></span>
                </a>
                <button
                    type="button"
                    class="album-banner__share"
                    data-album-share
                    data-share-url="<?php echo esc_url($share_url); ?>"
                    data-share-title="<?php echo esc_attr($title); ?>"
                    data-copied-label="<?php echo esc_attr($strings['copied']); ?>"
                >
                    <svg class="album-banner__share-icon album-banner__share-icon--nodes" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                        <circle cx="12.2" cy="3.4" r="1.7" fill="none" stroke="currentColor" stroke-width="1.4"/>
                        <circle cx="3.8" cy="8" r="1.7" fill="none" stroke="currentColor" stroke-width="1.4"/>
                        <circle cx="12.2" cy="12.6" r="1.7" fill="none" stroke="currentColor" stroke-width="1.4"/>
                        <path d="M5.3 7.2 10.6 4.2M5.3 8.8 10.6 11.8" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                    </svg>
                    <svg class="album-banner__share-icon album-banner__share-icon--out" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                        <path d="M8 2.4v7.2" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <path d="M5.2 4.8 8 2.2l2.8 2.6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M3.4 7.4v5.2h9.2V7.4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span class="album-banner__share-label"><?php echo esc_html($strings['share']); ?></span>
                </button>
                <span class="screen-reader-text" data-album-share-status aria-live="polite"></span>
            </div>
            <div class="album-banner__copy">
                <h1 class="section-heading section-heading--light"><?php echo esc_html($title); ?></h1>
                <span class="section-rule" aria-hidden="true"></span>
                <?php if ($description !== '') : ?>
                    <div class="album-page__description">
                        <?php echo wp_kses_post(wpautop($description)); ?>
                    </div>
                <?php endif; ?>
                <?php if ($meta_parts !== array() || $photographer_part !== '') : ?>
                    <p class="album-page__meta">
                        <?php echo implode('<span class="album-page__meta-sep" aria-hidden="true">•</span>', $meta_parts); ?>
                        <?php if ($photographer_part !== '') : ?>
                            <?php if ($meta_parts !== array()) : ?>
                                <span class="album-page__meta-sep album-page__meta-sep--photo" aria-hidden="true">•</span>
                            <?php endif; ?>
                            <?php echo $photographer_part; ?>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </div>
        </header>
        <div class="album-page__inner page-container">
            <div class="album-page__grid" id="album-photos">
                <?php foreach ($photos as $index => $photo_id) : ?>
                    <?php
                    $preview = semigallia_gallery_image_src($photo_id, 'semigallia-gallery-preview-480');
                    $full = semigallia_gallery_image_src($photo_id, 'semigallia-gallery-lightbox');
                    $srcset = semigallia_gallery_image_srcset($photo_id, semigallia_album_preview_size_names());
                    $full_srcset = semigallia_gallery_image_srcset($photo_id, semigallia_album_lightbox_size_names());
                    $thumb = semigallia_gallery_image_src($photo_id, 'semigallia-gallery-preview-320');
                    $thumb_srcset = semigallia_gallery_image_srcset($photo_id, semigallia_album_strip_size_names());
                    $alt = semigallia_album_photo_accessible_name($photo_id, $title, $index, $count, $photo_alts);
                    $defer = $direct_photo || $index >= $batch_sizes['desktop'];
                    $public_id = semigallia_gallery_photo_public_id($photo_id);
                    ?>
                    <button
                        type="button"
                        class="album-photo"
                        data-album-photo
                        data-photo-id="<?php echo esc_attr($public_id); ?>"
                        data-full="<?php echo esc_url(is_array($full) ? $full['url'] : ''); ?>"
                        data-full-srcset="<?php echo esc_attr($full_srcset); ?>"
                        data-full-sizes="<?php echo esc_attr(semigallia_album_lightbox_sizes_attr()); ?>"
                        data-full-width="<?php echo esc_attr((string) (is_array($full) ? $full['width'] : 0)); ?>"
                        data-full-height="<?php echo esc_attr((string) (is_array($full) ? $full['height'] : 0)); ?>"
                        data-thumb="<?php echo esc_url(is_array($thumb) ? $thumb['url'] : (is_array($preview) ? $preview['url'] : '')); ?>"
                        data-thumb-srcset="<?php echo esc_attr($thumb_srcset); ?>"
                        data-thumb-sizes="<?php echo esc_attr(semigallia_album_strip_sizes_attr()); ?>"
                        data-alt="<?php echo esc_attr($alt); ?>"
                    >
                        <?php if (is_array($preview)) : ?>
                            <img
                                class="album-photo__image"
                                <?php if ($defer) : ?>
                                    data-src="<?php echo esc_url($preview['url']); ?>"
                                    <?php if ($srcset !== '') : ?>
                                        data-srcset="<?php echo esc_attr($srcset); ?>"
                                        data-sizes="<?php echo esc_attr($preview_sizes); ?>"
                                    <?php endif; ?>
                                <?php else : ?>
                                    src="<?php echo esc_url($preview['url']); ?>"
                                    <?php if ($srcset !== '') : ?>
                                        srcset="<?php echo esc_attr($srcset); ?>"
                                        sizes="<?php echo esc_attr($preview_sizes); ?>"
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
            <?php if ($count > $batch_sizes['mobile']) : ?>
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
        <div class="album-lightbox bg-instagram" data-album-lightbox hidden>
            <div class="album-lightbox__dialog" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr($title); ?>" data-album-lightbox-dialog>
                <div class="album-lightbox__top" data-album-lightbox-chrome>
                    <div class="album-lightbox__meta">
                        <p class="album-lightbox__title"><?php echo esc_html($title); ?></p>
                        <?php if ($year !== '') : ?>
                            <p class="album-lightbox__year"><?php echo esc_html($year); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="album-lightbox__tools">
                        <button type="button" class="album-lightbox__tool" data-album-lightbox-zoom aria-pressed="false">
                            <span class="screen-reader-text" data-album-lightbox-zoom-label><?php echo esc_html($strings['zoom']); ?></span>
                            <svg class="album-lightbox__icon album-lightbox__icon--zoom-in" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <circle cx="10.5" cy="10.5" r="6.2" fill="none" stroke="currentColor" stroke-width="1.6"/>
                                <path d="M15.2 15.2 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                                <path d="M10.5 7.8v5.4M7.8 10.5h5.4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                            </svg>
                            <svg class="album-lightbox__icon album-lightbox__icon--zoom-out" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <circle cx="10.5" cy="10.5" r="6.2" fill="none" stroke="currentColor" stroke-width="1.6"/>
                                <path d="M15.2 15.2 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                                <path d="M7.8 10.5h5.4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                            </svg>
                        </button>
                        <button
                            type="button"
                            class="album-lightbox__tool"
                            data-photo-share
                            data-copied-label="<?php echo esc_attr($strings['copied_photo']); ?>"
                        >
                            <span class="screen-reader-text"><?php echo esc_html($strings['share_photo']); ?></span>
                            <svg class="album-lightbox__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <circle cx="17.2" cy="6.2" r="2.3" fill="none" stroke="currentColor" stroke-width="1.6"/>
                                <circle cx="6.8" cy="12" r="2.3" fill="none" stroke="currentColor" stroke-width="1.6"/>
                                <circle cx="17.2" cy="17.8" r="2.3" fill="none" stroke="currentColor" stroke-width="1.6"/>
                                <path d="M8.8 10.9 15.1 7.4M8.8 13.1 15.1 16.6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                            </svg>
                        </button>
                        <button type="button" class="album-lightbox__tool album-lightbox__close" data-album-lightbox-close>
                            <span class="screen-reader-text"><?php echo esc_html($strings['close']); ?></span>
                            <svg class="album-lightbox__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <path d="M6.2 6.2 17.8 17.8M17.8 6.2 6.2 17.8" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                            </svg>
                        </button>
                    </div>
                </div>
                <button type="button" class="album-lightbox__nav album-lightbox__nav--prev album-lightbox__nav--side" data-album-lightbox-prev data-album-lightbox-chrome>
                    <span class="screen-reader-text"><?php echo esc_html($strings['prev']); ?></span>
                    <svg class="album-lightbox__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path d="M14.5 5.5 8 12l6.5 6.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
                <div class="album-lightbox__stage" data-album-lightbox-stage>
                    <div class="album-lightbox__frame" data-album-lightbox-frame>
                        <img
                            class="album-lightbox__image"
                            alt=""
                            data-album-lightbox-image
                            decoding="async"
                            <?php if ($direct_photo && is_array($direct_full)) : ?>
                                src="<?php echo esc_url($direct_full['url']); ?>"
                                <?php if ($direct_srcset !== '') : ?>
                                    srcset="<?php echo esc_attr($direct_srcset); ?>"
                                    sizes="<?php echo esc_attr(semigallia_album_lightbox_sizes_attr()); ?>"
                                <?php endif; ?>
                                <?php if ($direct_full['width'] > 0 && $direct_full['height'] > 0) : ?>
                                    width="<?php echo esc_attr((string) $direct_full['width']); ?>"
                                    height="<?php echo esc_attr((string) $direct_full['height']); ?>"
                                <?php endif; ?>
                                loading="eager"
                                fetchpriority="high"
                            <?php endif; ?>
                        >
                    </div>
                    <div class="album-lightbox__status-wrap">
                        <p class="album-lightbox__status" data-album-lightbox-status aria-live="polite"></p>
                        <button type="button" class="album-lightbox__retry" data-album-lightbox-retry hidden>
                            <?php echo esc_html($strings['retry']); ?>
                        </button>
                    </div>
                </div>
                <button type="button" class="album-lightbox__nav album-lightbox__nav--next album-lightbox__nav--side" data-album-lightbox-next data-album-lightbox-chrome>
                    <span class="screen-reader-text"><?php echo esc_html($strings['next']); ?></span>
                    <svg class="album-lightbox__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path d="M9.5 5.5 16 12l-6.5 6.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
                <div class="album-lightbox__bottom" data-album-lightbox-chrome>
                    <button type="button" class="album-lightbox__nav album-lightbox__nav--prev album-lightbox__nav--bar" data-album-lightbox-prev>
                        <span class="screen-reader-text"><?php echo esc_html($strings['prev']); ?></span>
                        <svg class="album-lightbox__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M14.5 5.5 8 12l6.5 6.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                    <p class="album-lightbox__counter" data-album-lightbox-counter aria-live="polite"></p>
                    <button type="button" class="album-lightbox__nav album-lightbox__nav--next album-lightbox__nav--bar" data-album-lightbox-next>
                        <span class="screen-reader-text"><?php echo esc_html($strings['next']); ?></span>
                        <svg class="album-lightbox__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M9.5 5.5 16 12l-6.5 6.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                    <button
                        type="button"
                        class="album-lightbox__thumbs-toggle"
                        data-album-lightbox-thumbs-toggle
                        aria-pressed="false"
                        hidden
                    >
                        <span class="screen-reader-text" data-album-lightbox-thumbs-label><?php echo esc_html($strings['thumbs']); ?></span>
                        <svg class="album-lightbox__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <rect x="3.5" y="6.5" width="5" height="5" rx="0.6" fill="none" stroke="currentColor" stroke-width="1.5"/>
                            <rect x="9.5" y="6.5" width="5" height="5" rx="0.6" fill="none" stroke="currentColor" stroke-width="1.5"/>
                            <rect x="15.5" y="6.5" width="5" height="5" rx="0.6" fill="none" stroke="currentColor" stroke-width="1.5"/>
                            <rect x="3.5" y="12.5" width="5" height="5" rx="0.6" fill="none" stroke="currentColor" stroke-width="1.5"/>
                            <rect x="9.5" y="12.5" width="5" height="5" rx="0.6" fill="none" stroke="currentColor" stroke-width="1.5"/>
                            <rect x="15.5" y="12.5" width="5" height="5" rx="0.6" fill="none" stroke="currentColor" stroke-width="1.5"/>
                        </svg>
                    </button>
                </div>
                <div class="album-lightbox__thumbs" data-album-lightbox-thumbs hidden></div>
                <span class="screen-reader-text" data-photo-share-status aria-live="polite"></span>
            </div>
        </div>
    </article>
</main>
<?php
get_footer();
