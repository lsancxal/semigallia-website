<?php
/**
 * Front page: header, hero, about, club members, and events.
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
    <?php get_template_part('template-parts/events'); ?>
</main>
<?php
get_footer();
