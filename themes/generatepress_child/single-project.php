<?php
/**
 * The template for displaying single project posts
 *
 * @package GeneratePress
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

get_header(); ?>

    <div id="primary" <?php generate_do_element_classes( 'content' ); ?>>
        <main id="main" <?php generate_do_element_classes( 'main' ); ?>>
            <?php
            while ( have_posts() ) : the_post();
                ?>
                <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                    <div class="inside-article">
                        <header class="entry-header">
                            <?php 
                            // Display the title
                            // if ( generate_show_title() ) {
                            //     the_title( '<h1 class="entry-title">', '</h1>' );
                            // }
                            ?>
                        </header>

                        <?php
                        // Display featured image if it exists
                        if ( has_post_thumbnail() ) : ?>
                            <div class="featured-image">
                                <?php the_post_thumbnail('full'); ?>
                            </div>
                        <?php endif; ?>

                        <div class="project-meta">
                            <?php
                            // Project meta content here
                            ?>
                        </div>

                        <div class="entry-content">
                            <?php
                            // Display the content
                            the_content();

                            // Display page links if the post is paginated
                            wp_link_pages(array(
                                'before' => '<div class="page-links">' . esc_html__('Pages:', 'generatepress_child'),
                                'after'  => '</div>',
                            ));
                            ?>
                        </div>

                        <footer class="entry-footer">
                            <?php
                            // Add any footer content if needed
                            ?>
                        </footer>
                    </div>
                </article>

                <?php
                // If comments are open or we have at least one comment, load up the comment template
                // if ( comments_open() || get_comments_number() ) :
                //     comments_template();
                // endif;

            endwhile; ?>
        </main>
    </div>

    <?php
    generate_construct_sidebars();

get_footer(); 