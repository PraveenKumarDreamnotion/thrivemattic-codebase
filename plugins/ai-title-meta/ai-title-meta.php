<?php
/**
 * Plugin Name: AI Title Meta
 * Plugin URI: https://thrivemattic.com
 * Description: A WordPress plugin that integrates with OpenAI API to generate meta titles.
 * Version: 1.0.0
 * Author: thrivemattic (Dreamnotion Innovations LLP)
 * Author URI: https://dreamnotion.com
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: ai-title-meta
 * Domain Path: /languages
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

// Define plugin constants
define('AI_TITLE_META_VERSION', '1.0.0');
define('AI_TITLE_META_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AI_TITLE_META_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * The code that runs during plugin activation.
 */
function activate_ai_title_meta() {
    // Activation code here
}

/**
 * The code that runs during plugin deactivation.
 */
function deactivate_ai_title_meta() {
    // Deactivation code here
}

register_activation_hook(__FILE__, 'activate_ai_title_meta');
register_deactivation_hook(__FILE__, 'deactivate_ai_title_meta');

/**
 * Load the plugin text domain for translation.
 */
function ai_title_meta_load_textdomain() {
    load_plugin_textdomain('ai-title-meta', false, dirname(plugin_basename(__FILE__)) . '/languages/');
}
add_action('plugins_loaded', 'ai_title_meta_load_textdomain');

/**
 * Include the main AI Title Meta class.
 */
require_once AI_TITLE_META_PLUGIN_DIR . 'includes/class-ai-title-meta.php';

/**
 * Begins execution of the plugin.
 */
function run_ai_title_meta() {
    $plugin = new AI_Title_Meta();
    $plugin->run();
}
run_ai_title_meta();