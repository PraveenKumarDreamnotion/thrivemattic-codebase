<?php
/**
 * Plugin Name: WP Claude Assistant
 * Plugin URI: #
 * Description: WordPress coding assistant powered by Claude AI
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: #
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-claude-assistant
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 *
 * @package WPClaudeAssistant
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    die;
}

// Plugin version
define( 'WP_CLAUDE_ASSISTANT_VERSION', '1.0.0' );

// Plugin directory path
define( 'WP_CLAUDE_ASSISTANT_PATH', plugin_dir_path( __FILE__ ) );

// Plugin directory URL
define( 'WP_CLAUDE_ASSISTANT_URL', plugin_dir_url( __FILE__ ) );

/**
 * Class Autoloader
 */
spl_autoload_register( function ( $class ) {
    $prefix = 'WPClaudeAssistant\\';
    $base_dir = WP_CLAUDE_ASSISTANT_PATH . 'includes/';

    $len = strlen( $prefix );
    if ( strncmp( $prefix, $class, $len ) !== 0 ) {
        return;
    }

    $relative_class = substr( $class, $len );
    $file = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';

    if ( file_exists( $file ) ) {
        require $file;
    }
} );

// Initialize the plugin
if ( class_exists( 'WPClaudeAssistant\\Plugin' ) ) {
    add_action( 'plugins_loaded', array( 'WPClaudeAssistant\\Plugin', 'get_instance' ) );
}

// Activation hook
register_activation_hook( __FILE__, array( 'WPClaudeAssistant\\Plugin', 'activate' ) );

// Deactivation hook
register_deactivation_hook( __FILE__, array( 'WPClaudeAssistant\\Plugin', 'deactivate' ) ); 