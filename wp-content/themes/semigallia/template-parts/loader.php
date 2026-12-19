<?php
/**
 * Full-screen loader. It stays hidden unless the head script reveals it.
 */

if (!defined('ABSPATH')) {
    exit;
}

$status = semigallia_content('loader_status');
?>
<div id="semigallia-loader" class="semigallia-loader">
    <div class="semigallia-loader__mark">
        <svg class="semigallia-loader__arc" viewBox="0 0 120 120" aria-hidden="true" focusable="false">
            <circle cx="60" cy="60" r="56" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" pathLength="100" stroke-dasharray="26 74"></circle>
        </svg>
        <?php echo wp_kses(semigallia_logo_markup('semigallia-loader__logo'), semigallia_logo_allowed_html()); ?>
    </div>
    <p class="semigallia-loader__name" aria-hidden="true">SEMIGALLIA</p>
    <p class="semigallia-loader__status screen-reader-text" role="status" data-label="<?php echo esc_attr($status); ?>"></p>
</div>
<script>
document.dispatchEvent(new Event("semigallia-loader-mounted"));
</script>
