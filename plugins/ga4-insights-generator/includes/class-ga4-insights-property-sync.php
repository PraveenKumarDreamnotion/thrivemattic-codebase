<?php
/**
 * Handle synchronization of property_name between auth_details and user_reports tables
 *
 * @since      1.0.0
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

namespace GA4_Insights;

class Property_Sync {

    /**
     * Initialize the property synchronization functionality
     */
    public function __construct() {
        // Hook into WordPress database update actions
        add_action('wp_after_insert_post', array($this, 'maybe_sync_property_name'), 10, 4);
        
        // Hook into direct database updates
        add_action('wp_after_insert_post', array($this, 'maybe_sync_property_name'), 10, 4);
    }

    /**
     * Sync property_name from auth_details to user_reports table
     *
     * @param string $user_email The user email
     * @param string $property_id The property ID
     * @param string $property_name The property name
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    public function sync_property_name($user_email, $property_id, $property_name, $session_key = null) {
        global $wpdb;
        
        if (empty($user_email) || empty($property_id) || empty($property_name)) {
            return new \WP_Error('invalid_params', 'User email, property ID, and property name are required');
        }

        try {
            // Update user_reports table for the provided session_key if given
            $user_reports_table = $wpdb->prefix . 'ga4_insights_user_reports';
            if ($session_key) {
                $result = $wpdb->update(
                    $user_reports_table,
                    array('property_name' => $property_name),
                    array('session_key' => $session_key)
                );
                if ($result !== false) {
                    error_log("GA4 Insights - Synced property_name '{$property_name}' to user_reports table for session_key: {$session_key}");
                    return true;
                } else {
                    error_log("GA4 Insights - Failed to sync property_name to user_reports table for session_key: {$session_key}");
                    return new \WP_Error('sync_failed', 'Failed to update user_reports table');
                }
            }
            // fallback to old logic if session_key not provided
            $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
            $session_key_db = $wpdb->get_var($wpdb->prepare(
                "SELECT session_key FROM {$auth_table} 
                WHERE user_email = %s AND property_id = %s",
                $user_email,
                $property_id
            ));
            if ($session_key_db) {
                $result = $wpdb->update(
                    $user_reports_table,
                    array('property_name' => $property_name),
                    array('session_key' => $session_key_db)
                );
                if ($result !== false) {
                    error_log("GA4 Insights - Synced property_name '{$property_name}' to user_reports table for session_key: {$session_key_db}");
                    return true;
                } else {
                    error_log("GA4 Insights - Failed to sync property_name to user_reports table for session_key: {$session_key_db}");
                    return new \WP_Error('sync_failed', 'Failed to update user_reports table');
                }
            } else {
                error_log("GA4 Insights - No session_key found for user_email: {$user_email}, property_id: {$property_id}");
                return new \WP_Error('no_session_key', 'No session key found for the given user and property');
            }
        } catch (\Exception $e) {
            error_log("GA4 Insights - Exception during property_name sync: " . $e->getMessage());
            return new \WP_Error('sync_exception', $e->getMessage());
        }
    }

    /**
     * Hook into auth_details table updates to automatically sync property_name
     *
     * @param int $post_id The post ID (not used in this context)
     * @param \WP_Post $post The post object (not used in this context)
     * @param bool $update Whether this is an update
     * @param \WP_Post|null $post_before The post before the update
     */
    public function maybe_sync_property_name($post_id, $post, $update, $post_before = null) {
        // This is a placeholder for potential future integration
        // Currently, we'll handle sync directly in the store_auth_data method
    }

    /**
     * Sync property_name for all existing user_reports records
     *
     * @return array Results of the sync operation
     */
    public function sync_all_existing_records() {
        global $wpdb;
        $results = array(
            'total_processed' => 0,
            'successful_updates' => 0,
            'failed_updates' => 0,
            'errors' => array()
        );

        $user_reports_table = $wpdb->prefix . 'ga4_insights_user_reports';
        $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';

        // Get all user_reports records that don't have property_name set
        $records = $wpdb->get_results(
            "SELECT ur.id, ur.user_email, ur.session_key, ad.property_name, ad.property_id
            FROM {$user_reports_table} ur
            LEFT JOIN {$auth_table} ad ON ur.session_key = ad.session_key
            WHERE ur.property_name IS NULL AND ur.session_key IS NOT NULL"
        );

        foreach ($records as $record) {
            $results['total_processed']++;
            
            if (!empty($record->property_name) && !empty($record->session_key)) {
                $update_result = $wpdb->update(
                    $user_reports_table,
                    array('property_name' => $record->property_name),
                    array('id' => $record->id)
                );

                if ($update_result !== false) {
                    $results['successful_updates']++;
                } else {
                    $results['failed_updates']++;
                    $results['errors'][] = "Failed to update record ID: {$record->id}";
                }
            } else {
                $results['failed_updates']++;
                $results['errors'][] = "No property_name found for record ID: {$record->id}";
            }
        }

        error_log("GA4 Insights - Property sync completed. Processed: {$results['total_processed']}, Success: {$results['successful_updates']}, Failed: {$results['failed_updates']}");
        
        return $results;
    }
} 