<?php
/**
 * Plugin Name: TM Gutenberg Addon
 * Description: WYSIWYG editor styles, enhanced block controls, and custom block styles for the Thrivemattic design system. Works alongside tm-blocks plugin.
 * Version:     1.0.0
 * Author:      Thrivemattic
 * Text Domain: tm-gutenberg-addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'TMGA_VERSION' ) ) {
	return;
}

define( 'TMGA_VERSION', '20260528a' );
define( 'TMGA_PATH', plugin_dir_path( __FILE__ ) );
define( 'TMGA_URL', plugin_dir_url( __FILE__ ) );

require_once TMGA_PATH . 'inc/supports.php';
require_once TMGA_PATH . 'inc/enqueue.php';
require_once TMGA_PATH . 'inc/blocks.php';
