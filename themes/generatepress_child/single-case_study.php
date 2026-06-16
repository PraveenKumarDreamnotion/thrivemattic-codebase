<?php
/**
 * Template: Single Case Study
 *
 * Layout is fully block-driven via Gutenberg patterns.
 * The tm-blocks plugin handles: GP header/footer hiding,
 * full-width layout, design system CSS, fonts.
 * No hardcoded layout here — only the_content() rendering.
 */

get_header();
?>
<main id="main" class="site-main">
	<?php
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
	?>
</main>
<?php
get_footer();
