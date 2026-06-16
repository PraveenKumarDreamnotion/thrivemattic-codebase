<?php
/**
 * The template for displaying posts within the loop.
 *
 * @package GeneratePress Child
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}
?>
<article id="post-<?php the_ID(); ?>" <?php post_class(); ?> <?php generate_do_microdata('article'); ?>>
    <div class="container">
		<div class="col-md-4">
        <?php
        if (has_post_thumbnail()) :
            ?>
            <a href="<?php the_permalink(); ?>" class="post-thumbnail">
                <?php the_post_thumbnail('medium'); ?>
            </a>
            <?php
        endif;
        ?>

        <header class="entry-header">
            <h2 class="entry-title">
                <a href="<?php the_permalink(); ?>" rel="bookmark"><?php the_title(); ?></a>
            </h2>
        </header>

        <div class="entry-summary">
            <?php the_excerpt(); ?>
        </div>
	</div>
    </div>
</article>
