<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<footer class="site-footer <?php echo esc_attr(semigallia_footer_background()); ?>">
    <p class="site-legal">© <?php echo esc_html(wp_date('Y')); ?> Semigallia</p>
</footer>
<script>
document.dispatchEvent(new Event("semigallia-content-ready"));
</script>
<?php wp_footer(); ?>
</body>
</html>
