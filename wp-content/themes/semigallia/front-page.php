<?php
/**
 * Front page: header, hero, about, and club members.
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>
<main id="main">
    <?php get_template_part('template-parts/hero'); ?>
    <?php get_template_part('template-parts/about'); ?>
    <?php get_template_part('template-parts/members'); ?>
</main>
<?php
get_footer();
