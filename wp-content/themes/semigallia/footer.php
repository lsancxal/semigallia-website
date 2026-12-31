<?php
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
<?php if ($semigallia_footer_back_to_top) : ?>
    <button class="back-to-top" type="button" hidden aria-hidden="true" aria-label="<?php echo esc_attr(semigallia_content('back_to_top')); ?>">
        <svg class="back-to-top__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <path d="M12 19V5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            <path d="M6 11l6-6 6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </button>
<?php endif; ?>
<script>
document.dispatchEvent(new Event("semigallia-content-ready"));
</script>
<?php wp_footer(); ?>
</body>
</html>
