<?php
/**
 * Front page: header, hero, and the about section.
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>
<main id="main">
    <?php get_template_part('template-parts/hero'); ?>
    <?php get_template_part('template-parts/about'); ?>
</main>
<?php
get_footer();
