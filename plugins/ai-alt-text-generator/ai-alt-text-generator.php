<?php
/**
 * Plugin Name: AI Alt Text Generator
 * Plugin URI: https://thrivemattic.com/image-alt-text-generator/
 * Description: Automatically generates alt text for images using OpenAI's advanced image recognition.
 * Version: 1.0.0
 * Requires at least: 5.2
 * Requires PHP: 7.2
 * Author: thrivemattic
 * Author URI: https://thrivemattic.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ai-alt-text-generator
 * Domain Path: /languages
 *
 * @package AI_Alt_Text_Generator
 */

// Prevent direct access to this file
if (!defined('ABSPATH')) {
    exit;
}

// Plugin version
define('AIATG_VERSION', '1.0.0');
define('AIATG_DB_VERSION', '1.0.0');

// Plugin paths
define('AIATG_PLUGIN_FILE', __FILE__);
define('AIATG_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AIATG_PLUGIN_URL', plugin_dir_url(__FILE__));

// Add these lines to disable update checks for your plugin
add_filter('site_transient_update_plugins', function($transient) {
    if (isset($transient->response['ai-alt-text-generator/ai-alt-text-generator.php'])) {
        unset($transient->response['ai-alt-text-generator/ai-alt-text-generator.php']);
    }
    return $transient;
});

/**
 * Handle version upgrades
 */
function aiatg_check_version() {
    $installed_version = get_option('aiatg_version', '0');
    
    if (version_compare($installed_version, AIATG_VERSION, '<')) {
        // Perform upgrade tasks here
        aiatg_perform_upgrade($installed_version, AIATG_VERSION);
        
        // Update the version in the database
        update_option('aiatg_version', AIATG_VERSION);
    }
}
add_action('plugins_loaded', 'aiatg_check_version');

/**
 * Perform upgrade tasks
 *
 * @param string $old_version The previously installed version
 * @param string $new_version The new version being upgraded to
 */
function aiatg_perform_upgrade($old_version, $new_version) {
    // Add upgrade logic here when needed
    // Example:
    // if (version_compare($old_version, '1.1.0', '<')) {
    //     // Perform upgrade tasks for version 1.1.0
    // }
}

/**
 * Plugin activation hook
 */
function aiatg_activate() {
    // Set initial version on activation if not already set
    if (!get_option('aiatg_version')) {
        add_option('aiatg_version', AIATG_VERSION);
    }
    
    // Perform any other activation tasks
    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'aiatg_activate');

// Include required files
require_once AIATG_PLUGIN_DIR . 'includes/class-ai-alt-text-generator.php';

// Initialize the plugin
function aiatg_init() {
    $plugin = new AI_Alt_Text_Generator();
    $plugin->init();
}
add_action('plugins_loaded', 'aiatg_init');

// Deactivation hook
register_deactivation_hook(__FILE__, 'aiatg_deactivate');
function aiatg_deactivate() {
    // Add deactivation code here
}

// Uninstall hook
register_uninstall_hook(__FILE__, 'aiatg_uninstall');
function aiatg_uninstall() {
    delete_option('aiatg_openai_api_key');
} 