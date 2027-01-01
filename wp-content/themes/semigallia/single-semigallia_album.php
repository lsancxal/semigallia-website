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
    'progress' => semigallia_content('gallery_progress'),
);
$count = count($photos);
$batch_sizes = semigallia_album_grid_batch_sizes();
$initial_shown = min($count, $batch_sizes['desktop']);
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
                            fetchpriority="high"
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
                    $alt = semigallia_album_photo_accessible_name($photo_id, $title, $index, $count, $photo_alts);
                    $defer = $index >= $batch_sizes['desktop'];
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
        <div class="album-lightbox" data-album-lightbox hidden>
            <div class="album-lightbox__backdrop" data-album-lightbox-close></div>
            <div class="album-lightbox__dialog bg-instagram" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr($title); ?>" data-album-lightbox-dialog>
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
                <p class="album-lightbox__counter" data-album-lightbox-counter aria-live="polite"></p>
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
