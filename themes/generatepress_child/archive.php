<?php
/**
 * The template for displaying archive pages
 *
 * @package GeneratePress Child
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

get_header();

?>

<div id="primary" class="content-area">
    <main id="main" class="site-main">

    <?php if (have_posts()) : ?>
        <header class="page-header">
            <h1 class="page-title">
                <?php post_type_archive_title(); ?>
            </h1>
        </header>

        <div class="blog-archive-grid">
            <?php
            /* Start the Loop */
            while (have_posts()) :
                the_post();
                get_template_part('content', get_post_format());
            endwhile;
            ?>
        </div>

        <?php the_posts_navigation(); ?>

    <?php else : ?>

        <?php get_template_part('template-parts/content', 'none'); ?>

    <?php endif; ?>

    </main>
</div>

<?php
get_sidebar();
get_footer();
?>
