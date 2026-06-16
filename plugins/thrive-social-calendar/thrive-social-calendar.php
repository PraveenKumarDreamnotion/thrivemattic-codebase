<?php
/**
 * Plugin Name: Thrive Social Calendar
 * Plugin URI: https://example.com/thrive-social-calendar
 * Description: Generate social media content using OpenAI
 * Version: 1.0.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Your Name
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: thrive-social-calendar
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// Define plugin constants
define('TSC_VERSION', '1.0.0');
define('TSC_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TSC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('TSC_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Activation hook
register_activation_hook(__FILE__, 'tsc_activate');

function tsc_activate() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'tsc_api_keys';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        api_key varchar(255) NOT NULL,
        is_valid tinyint(1) DEFAULT 0,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    $submissions_table = $wpdb->prefix . 'tsc_submissions';
    $sql .= "CREATE TABLE IF NOT EXISTS $submissions_table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        contact_name varchar(100) NOT NULL,
        contact_email varchar(100) NOT NULL,
        business_data longtext NOT NULL,
        audience_data longtext NOT NULL,
        brand_data longtext NOT NULL,
        social_data longtext NOT NULL,
        generated_content longtext,
        status varchar(20) DEFAULT 'pending',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

// Load required files in correct order
require_once TSC_PLUGIN_DIR . 'includes/class-openai.php';
require_once TSC_PLUGIN_DIR . 'includes/class-loader.php';
require_once TSC_PLUGIN_DIR . 'admin/class-admin.php';

// Initialize the plugin
function tsc_init() {
    $loader = new TSC_Loader();
    $admin = new TSC_Admin();
    
    // Initialize components
    $loader->init();
    $admin->init();
}
add_action('plugins_loaded', 'tsc_init');

// Add settings link to plugins page
function tsc_plugin_action_links($links) {
    $settings_link = '<a href="' . admin_url('admin.php?page=thrive-social-settings') . '">' . 
        __('Settings', 'thrive-social-calendar') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
}
add_filter('plugin_action_links_' . TSC_PLUGIN_BASENAME, 'tsc_plugin_action_links'); 