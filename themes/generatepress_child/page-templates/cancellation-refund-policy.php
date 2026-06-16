<?php
/**
 * Template Name: Cancellation & Refund Policy
 *
 * @package GeneratePress_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

get_header(); ?>

    <div id="primary" <?php generate_do_element_classes( 'content' ); ?>>
        <main id="main" <?php generate_do_element_classes( 'main' ); ?>>
            <?php
            while ( have_posts() ) :
                the_post();
                ?>

                <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                <div class="inside-article" style="max-width: 1280px;margin: auto;">
                        <?php get_template_part( 'template-parts/policy-header' ); ?>

                        <div class="entry-content policy-content">
                            <?php
                            the_content();

                            wp_link_pages(
                                array(
                                    'before' => '<div class="page-links">' . __( 'Pages:', 'generatepress-child' ),
                                    'after'  => '</div>',
                                )
                            );
                            ?>
                        </div>
                    </div>
                </article>

                <?php
            endwhile;
            ?>
        </main>
    </div>

<?php
generate_construct_sidebars();
get_footer(); 