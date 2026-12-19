<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<footer class="site-footer <?php echo esc_attr(semigallia_footer_background()); ?>">
    <p class="site-legal">© <?php echo esc_html(wp_date('Y')); ?> Semigallia</p>
</footer>
<?php if (is_front_page() && function_exists('semigallia_back_to_top_enabled') && semigallia_back_to_top_enabled()) : ?>
    <button class="back-to-top" type="button" hidden aria-hidden="true" aria-label="<?php echo esc_attr(semigallia_current_language() === 'en' ? 'Back to top' : 'Atgriezties lapas sākumā'); ?>">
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
