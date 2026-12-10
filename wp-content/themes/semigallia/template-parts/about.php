<?php
/**
 * About section on the front page.
 */

if (!defined('ABSPATH')) {
    exit;
}

$about_src = get_template_directory_uri() . '/assets/images/brooch-v2.png';
$ornament_src = get_template_directory_uri() . '/assets/images/ornaments/austras-koks-v2.svg';
?>
<section class="about" id="par-mums">
    <div class="about__layout">
        <div class="about__media">
            <div class="about__frame">
                <img
                    class="about__photo"
                    src="<?php echo esc_url($about_src); ?>"
                    alt="<?php echo esc_attr(semigallia_content('about_alt')); ?>"
                    width="1536"
                    height="1024"
                >
                <div class="about__wool" aria-hidden="true"></div>
            </div>
        </div>
        <div class="about__copy">
            <h2 id="about-title"><?php echo esc_html(semigallia_content('about_title')); ?></h2>
            <span class="about__rule" aria-hidden="true"></span>
            <div class="about__text"><?php echo semigallia_formatted_content('about_text'); ?></div>
        </div>
        <div class="about__symbol">
            <img
                class="about__mark"
                src="<?php echo esc_url($ornament_src); ?>"
                alt=""
                width="400"
                height="310"
                aria-hidden="true"
            >
        </div>
    </div>
</section>
