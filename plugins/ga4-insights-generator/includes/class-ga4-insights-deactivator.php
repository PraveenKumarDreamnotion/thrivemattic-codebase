<?php
/**
 * Fired during plugin deactivation.
 *
 * @since      1.0.0
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

namespace GA4_Insights;

class Deactivator {

    /**
     * Cleanup tasks during plugin deactivation.
     *
     * @since    1.0.0
     */
    public static function deactivate() {
        // Clear any scheduled hooks
        wp_clear_scheduled_hook('ga4_insights_process_queue');
        wp_clear_scheduled_hook('ga4_insights_cleanup_reports');

        // Clear transients
        delete_transient('ga4_insights_google_token');
        
        // Optionally clear plugin data (commented out by default)
        /*
        ga4_delete_option('ga4_insights_openai_api_key');
        ga4_delete_option('ga4_insights_google_client_id');
        ga4_delete_option('ga4_insights_google_client_secret');
        ga4_delete_option('ga4_insights_report_retention_days');
        ga4_delete_option('ga4_insights_db_version');
        */

        // Log deactivation
        error_log('GA4 Insights Generator plugin deactivated at ' . current_time('mysql'));
    }
} 