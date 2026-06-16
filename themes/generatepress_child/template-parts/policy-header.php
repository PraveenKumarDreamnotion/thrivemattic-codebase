<?php
/**
 * Template part for displaying policy page header with last updated date
 *
 * @package GeneratePress_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

$last_modified = get_the_modified_date('F j, Y');
?>

<div class="policy-header">
    <h1 class="policy-title entry-title"><?php the_title(); ?></h1>
    <div class="policy-meta">
        <span class="last-updated">Last Updated: <?php echo esc_html($last_modified); ?></span>
    </div>
</div> 