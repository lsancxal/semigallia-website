<?php
/**
 * About section on the front page.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (function_exists('semigallia_section_enabled') && !semigallia_section_enabled('about')) {
    return;
}

$ornament_src = get_template_directory_uri() . '/assets/images/ornaments/austras-koks-v2.svg';
?>
<section class="about <?php echo esc_attr(semigallia_section_background('about')); ?>" id="par-mums">
    <div class="about__inner">
        <h2 class="section-heading" id="about-title"><?php echo esc_html(semigallia_content('about_title')); ?></h2>
        <span class="section-rule" aria-hidden="true"></span>
        <div class="about__stage">
            <img
                class="about__mark about__mark--start"
                src="<?php echo esc_url($ornament_src); ?>"
                alt=""
                width="400"
                height="310"
                aria-hidden="true"
            >
            <div class="about__text"><?php echo semigallia_formatted_content('about_text'); ?></div>
            <img
                class="about__mark about__mark--end"
                src="<?php echo esc_url($ornament_src); ?>"
                alt=""
                width="400"
                height="310"
                aria-hidden="true"
            >
        </div>
    </div>
</section>
