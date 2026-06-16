<?php
/**
 * GA4 Insights Generator
 *
 * @package           GA4_Insights_Generator
 * @author            Your Name
 * @copyright         2024 Your Name or Company Name
 * @license           GPL-2.0-or-later
 *
 * @wordpress-plugin
 * Plugin Name:       GA4 Insights Generator
 * Plugin URI:        https://example.com/plugins/ga4-insights-generator
 * Description:       Generate AI-powered insights from your Google Analytics 4 data
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Your Name
 * Author URI:        https://example.com
 * Text Domain:       ga4-insights-generator
 * License:           GPL v2 or later
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

/**
 * Currently plugin version and paths
 */
define('GA4_INSIGHTS_VERSION', '1.0.0');
define('GA4_INSIGHTS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('GA4_INSIGHTS_PLUGIN_URL', plugin_dir_url(__FILE__));

// Load required files
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-loader.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-i18n.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-encryption.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-activator.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-options.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-google-auth.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-openai.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-report-generator.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-paid-metrics-manager.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-website-type-detector.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-html-analyzer.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-content-classifier.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'admin/class-ga4-insights-admin.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'public/class-ga4-insights-public.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-weekly-reports.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-email-log-handler.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-property-sync.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-property-sync-admin.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-brevo-enhanced.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-brevo-hooks.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-background-processor.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-pattern-detector.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-ai-traffic.php';

/**
 * The code that runs during plugin activation.
 */
function activate_ga4_insights() {
    require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights.php';
    require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-activator.php';
    require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-email-log-handler.php';
    $plugin = new GA4_Insights\GA4_Insights();
    $plugin->activate();
    GA4_Insights\Activator::activate();
    // Create the email log table
    GA4_Insights\Email_Log_Handler::maybe_create_table();
}

register_activation_hook(__FILE__, 'activate_ga4_insights');

/**
 * Autoload classes
 */
spl_autoload_register(function ($class) {
    $prefix = 'GA4_Insights\\';
    $base_dir = GA4_INSIGHTS_PLUGIN_DIR . 'includes/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

/**
 * Deactivation hook
 */
function deactivate_ga4_insights() {
    require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-deactivator.php';
    GA4_Insights\Deactivator::deactivate();
}

register_deactivation_hook(__FILE__, 'deactivate_ga4_insights');

/**
 * Initialize the plugin
 */
function run_ga4_insights() {
    require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights.php';
    require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-email-handler.php';
    $plugin = new GA4_Insights\GA4_Insights();
    $plugin->run();
}

// Initialize Weekly Reports
new \GA4_Insights\Weekly_Reports();

// Initialize Property Sync Admin
new \GA4_Insights\Property_Sync_Admin();

// Initialize Brevo Hooks for enhanced integration
new \GA4_Insights\Brevo_Hooks();

// Initialize Background Processor for async API calls
new \GA4_Insights\Background_Processor();

run_ga4_insights();

// Add after plugin initialization

// Note: Website type detection is now handled directly during report generation
// instead of using background cron jobs to avoid processing all properties
// add_action('ga4_insights_detect_website_type', function($property_id) {
//     try {
//         $detector = new \GA4_Insights\Website_Type_Detector();
//         $result = $detector->detect_website_type($property_id);
//         
//         if (is_wp_error($result)) {
//             error_log('GA4 Insights - Website type detection failed for property ' . $property_id . ': ' . $result->get_error_message());
//         } else {
//             error_log('GA4 Insights - Website type detection completed for property ' . $property_id . ': ' . $result);
//         }
//     } catch (\Exception $e) {
//         error_log('GA4 Insights - Exception in website type detection cron: ' . $e->getMessage());
//     }
// });

if (isset($_GET['noajax']) && $_GET['noajax'] == '1') {
    add_action('admin_init', function() {
        if (!current_user_can('manage_options')) {
            return;
        }

        // Process report generation without AJAX
        if (isset($_GET['property_id']) && isset($_GET['start_date']) && isset($_GET['end_date'])) {
            $google_auth = new \GA4_Insights\Google_Auth();
            $report = $google_auth->get_ga4_data(
                "https://analyticsdata.googleapis.com/v1beta/properties/{$_GET['property_id']}:runReport",
                array(
                    'method' => 'POST',
                    'headers' => array(
                        'Authorization' => 'Bearer ' . get_transient('ga4_insights_google_token')['access_token'],
                        'Content-Type' => 'application/json'
                    ),
                    'body' => wp_json_encode(array(
                        'property_id' => sanitize_text_field($_GET['property_id']),
                        'date_range' => array(
                            'start_date' => sanitize_text_field($_GET['start_date']),
                            'end_date' => sanitize_text_field($_GET['end_date'])
                        )
                    ))
                )
            );

            if (!is_wp_error($report)) {
                // Store report in transient and redirect
                set_transient('ga4_insights_report_' . get_current_user_id(), $report, HOUR_IN_SECONDS);
                wp_redirect(admin_url('admin.php?page=ga4-insights-reports&report=ready'));
                exit;
            }
        }
    });
}

// TEMPORARY: Update email logs table schema to add credits column
/*
function ga4_insights_update_email_logs_table_schema() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'ga4_insights_email_logs';
    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        timestamp DATETIME NOT NULL,
        email_type VARCHAR(64) NOT NULL,
        recipient VARCHAR(255) NOT NULL,
        request_payload LONGTEXT,
        response_body LONGTEXT,
        status ENUM('success','failure','skipped_no_credits') NOT NULL,
        source VARCHAR(64) NOT NULL,
        credits INT(11) DEFAULT NULL,
        PRIMARY KEY (id)
    ) $charset_collate;";
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
    error_log('GA4 Insights: Email logs table schema updated (dbDelta run).');
}
// Call this ONCE, then remove or comment out after table is updated
add_action('init', 'ga4_insights_update_email_logs_table_schema');
*/ 