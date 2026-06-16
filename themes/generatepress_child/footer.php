<?php
/**
 * The template for displaying the footer.
 *
 * @package GeneratePress Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Include the custom footer template
get_template_part( 'footer-custom' );

wp_footer();
?>
</body>
</html>
