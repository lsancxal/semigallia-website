<?php
/**
 * Site footer: olive linen, Laima ornament, and copyright.
 */

if (!defined('ABSPATH')) {
    exit;
}

$semigallia_footer_back_to_top = is_front_page() && semigallia_back_to_top_enabled();
?>
<footer class="site-footer bg-instagram<?php echo $semigallia_footer_back_to_top ? ' site-footer--back-to-top' : ''; ?>">
    <div class="site-footer__inner page-container">
        <div class="site-footer__mark" aria-hidden="true">
            <span class="site-footer__rule"></span>
            <span class="site-footer__ornament"></span>
            <span class="site-footer__rule"></span>
        </div>
        <p class="site-legal">© <?php echo esc_html(wp_date('Y')); ?> Semigallia</p>
    </div>
</footer>
