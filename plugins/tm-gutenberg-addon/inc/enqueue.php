<?php
/**
 * Enqueue editor-only JS (block style registration, editor class injection).
 *
 * enqueue_block_editor_assets fires for every post type that supports the
 * block editor. The JS file registers wp.blocks.registerBlockStyle entries
 * so custom styles appear in the Styles panel of the block inspector.
 */
add_action( 'enqueue_block_editor_assets', function () {

	wp_enqueue_script(
		'tm-gutenberg-addon-editor',
		TMGA_URL . 'assets/editor.js',
		[ 'wp-blocks', 'wp-dom-ready', 'wp-edit-post', 'wp-hooks', 'wp-compose', 'wp-block-editor', 'wp-components', 'wp-element' ],
		TMGA_VERSION,
		true
	);

	/* tm-blocks.css is injected inline via block_editor_settings_all in
	   supports.php (with selector transforms). No separate enqueue needed. */

} );

/* Frontend: text-alignment classes + filter system */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style(
		'tm-gutenberg-addon-frontend',
		TMGA_URL . 'assets/frontend.css',
		[],
		TMGA_VERSION
	);

	wp_enqueue_script(
		'tm-gutenberg-addon-frontend',
		TMGA_URL . 'assets/frontend.js',
		[],
		TMGA_VERSION,
		true /* load in footer */
	);
} );

/* Early-hide body in embed mode BEFORE any HTML renders.
   Footer JS runs too late — the full page renders first, causing flash-of-content.
   Priority 1 puts this style at the very top of <head>. */
add_action( 'wp_head', function () {
	if ( empty( $_GET['tm_embed'] ) ) {
		return;
	}
	echo '<style id="tm-embed-mode-hide">'
	   . 'body{visibility:hidden!important;overflow:hidden!important;background:#fff!important;}'
	   . 'html{margin-top:0!important;background:#fff!important;}'
	   . '#wpadminbar{display:none!important;}'
	   . '</style>';
}, 1 );

/* Embed / share-button system — override theme's copy with plugin's version */
add_action( 'wp_enqueue_scripts', function () {
	wp_deregister_script( 'thrivemattic-embed' );
	wp_register_script(
		'thrivemattic-embed',
		TMGA_URL . 'assets/embed.js',
		[],
		TMGA_VERSION,
		true /* load in footer */
	);
	wp_enqueue_script( 'thrivemattic-embed' );
}, 5 );
