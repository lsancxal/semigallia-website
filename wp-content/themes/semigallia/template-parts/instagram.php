<?php
/**
 * Instagram section after the events section.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!semigallia_instagram_enabled()) {
    return;
}

$settings = semigallia_instagram_settings();
$strings = array(
    'title' => semigallia_content('instagram_title'),
    'intro' => semigallia_content('instagram_intro'),
    'button' => semigallia_content('instagram_button'),
);
$feed_html = semigallia_instagram_feed_html();
$placeholders = $feed_html === '' ? semigallia_instagram_placeholders() : array();
?>
<section class="instagram bg-instagram" id="instagram">
    <div class="instagram__inner page-container">
        <h2 class="section-heading section-heading--light"><?php echo esc_html($strings['title']); ?></h2>
        <span class="section-rule" aria-hidden="true"></span>
        <p class="instagram__intro"><?php echo esc_html($strings['intro']); ?></p>
        <?php if ($feed_html !== '' || $placeholders !== array()) : ?>
            <div class="instagram__stage">
                <span class="instagram__sign instagram__sign--jumis" aria-hidden="true"></span>
                <span class="instagram__sign instagram__sign--usins" aria-hidden="true"></span>
        <?php endif; ?>
        <?php if ($feed_html !== '') : ?>
            <div class="instagram__feed">
                <?php echo $feed_html; ?>
            </div>
        <?php elseif ($placeholders !== array()) : ?>
            <div class="instagram__grid">
                <?php foreach ($placeholders as $item) : ?>
                    <a class="instagram__item" href="<?php echo esc_url($settings['url']); ?>" target="_blank" rel="noopener noreferrer">
                        <img
                            src="<?php echo esc_url($item['src']); ?>"
                            alt="<?php echo esc_attr($item['alt']); ?>"
                            <?php if (!empty($item['width']) && !empty($item['height'])) : ?>
                                width="<?php echo esc_attr((string) $item['width']); ?>"
                                height="<?php echo esc_attr((string) $item['height']); ?>"
                            <?php else : ?>
                                style="aspect-ratio: 1 / 1;"
                            <?php endif; ?>
                            loading="lazy"
                            decoding="async"
                        >
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($feed_html !== '' || $placeholders !== array()) : ?>
            </div>
        <?php endif; ?>
        <p class="instagram__action">
            <a class="semigallia-toggle instagram__follow" href="<?php echo esc_url($settings['url']); ?>" target="_blank" rel="noopener noreferrer">
                <svg class="instagram__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <rect x="3.5" y="3.5" width="17" height="17" rx="5" fill="none" stroke="currentColor" stroke-width="1.6"/>
                    <circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.6"/>
                    <circle cx="17.2" cy="6.8" r="1" fill="currentColor"/>
                </svg>
                <span><?php echo esc_html($strings['button']); ?></span>
            </a>
        </p>
    </div>
</section>
