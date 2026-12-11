<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<footer class="site-footer">
    <p class="site-legal">© <?php echo esc_html(wp_date('Y')); ?> Semigallia</p>
</footer>
<script>
document.dispatchEvent(new Event("semigallia-content-ready"));
</script>
<?php wp_footer(); ?>
</body>
</html>
