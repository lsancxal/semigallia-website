<?php
/**
 * Front page: header and hero for the first approved stage.
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>
<main id="main">
    <?php get_template_part('template-parts/hero'); ?>
</main>
<?php
get_footer();
