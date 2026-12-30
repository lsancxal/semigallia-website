<?php
/**
 * Front page: header, hero, about, club members, gallery, events, Instagram, sponsors, and contacts.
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
    <?php get_template_part('template-parts/gallery'); ?>
    <?php get_template_part('template-parts/events'); ?>
    <?php get_template_part('template-parts/instagram'); ?>
    <?php get_template_part('template-parts/sponsors'); ?>
    <?php get_template_part('template-parts/contacts'); ?>
</main>
<?php
get_footer();
