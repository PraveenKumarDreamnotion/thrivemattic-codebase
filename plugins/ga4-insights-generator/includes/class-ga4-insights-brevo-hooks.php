<?php
/**
 * Brevo Hooks Handler for GA4 Insights Generator
 * Integrates enhanced Brevo functionality with existing plugin hooks
 *
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

namespace GA4_Insights;

class Brevo_Hooks {
    /**
     * Enhanced Brevo instance
     */
    private $brevo_enhanced;

    /**
     * Constructor
     */
    public function __construct() {
        $this->brevo_enhanced = new Brevo_Enhanced();
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Hook into auth data storage to handle new rows
        add_action('ga4_insights_auth_data_stored', array($this, 'handle_auth_data_stored'), 10, 1);
        
        // Hook into subscription updates
        add_action('ga4_insights_subscription_updated', array($this, 'handle_subscription_updated'), 10, 1);
        
        // Hook into the existing store_auth_data method
        add_action('ga4_insights_store_auth_data_after', array($this, 'handle_store_auth_data_after'), 10, 1);
        
        // Hook into the existing update_local_subscription method
        add_action('ga4_insights_update_local_subscription_after', array($this, 'handle_update_local_subscription_after'), 10, 1);
    }

    /**
     * Handle auth data stored event
     *
     * @param array $auth_data The auth data that was stored
     */
    public function handle_auth_data_stored($auth_data) {
        try {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - Brevo Hooks: Auth data stored event triggered');
                error_log('Auth Data: ' . print_r($auth_data, true));
            }

            $result = $this->brevo_enhanced->handle_new_auth_details($auth_data);
            
            if (is_wp_error($result)) {
                error_log('GA4 Insights - Brevo Hooks: Failed to handle new auth details: ' . $result->get_error_message());
            } else {
                error_log('GA4 Insights - Brevo Hooks: Successfully handled new auth details for Brevo list 15');
            }
        } catch (\Exception $e) {
            error_log('GA4 Insights - Brevo Hooks: Exception in handle_auth_data_stored: ' . $e->getMessage());
        }
    }

    /**
     * Handle subscription updated event
     *
     * @param array $subscription_data The subscription data that was updated
     */
    public function handle_subscription_updated($subscription_data) {
        try {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - Brevo Hooks: Subscription updated event triggered');
                error_log('Subscription Data: ' . print_r($subscription_data, true));
            }

            $result = $this->brevo_enhanced->handle_subscription_update($subscription_data);
            
            if (is_wp_error($result)) {
                error_log('GA4 Insights - Brevo Hooks: Failed to handle subscription update: ' . $result->get_error_message());
            } else {
                error_log('GA4 Insights - Brevo Hooks: Successfully handled subscription update for Brevo list 15');
            }
        } catch (\Exception $e) {
            error_log('GA4 Insights - Brevo Hooks: Exception in handle_subscription_updated: ' . $e->getMessage());
        }
    }

    /**
     * Handle after store_auth_data method execution
     * This is called after the store_auth_data method completes successfully
     *
     * @param array $auth_data The auth data that was stored
     */
    public function handle_store_auth_data_after($auth_data) {
        try {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - Brevo Hooks: Store auth data after event triggered');
                error_log('Auth Data: ' . print_r($auth_data, true));
            }

            $result = $this->brevo_enhanced->handle_new_auth_details($auth_data);
            
            if (is_wp_error($result)) {
                error_log('GA4 Insights - Brevo Hooks: Failed to handle store auth data after: ' . $result->get_error_message());
            } else {
                error_log('GA4 Insights - Brevo Hooks: Successfully handled store auth data after for Brevo list 15');
            }
        } catch (\Exception $e) {
            error_log('GA4 Insights - Brevo Hooks: Exception in handle_store_auth_data_after: ' . $e->getMessage());
        }
    }

    /**
     * Handle after update_local_subscription method execution
     * This is called after the update_local_subscription method completes successfully
     *
     * @param array $subscription_data The subscription data that was updated
     */
    public function handle_update_local_subscription_after($subscription_data) {
        try {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - Brevo Hooks: Update local subscription after event triggered');
                error_log('Subscription Data: ' . print_r($subscription_data, true));
            }

            $result = $this->brevo_enhanced->handle_subscription_update($subscription_data);
            
            if (is_wp_error($result)) {
                error_log('GA4 Insights - Brevo Hooks: Failed to handle update local subscription after: ' . $result->get_error_message());
            } else {
                error_log('GA4 Insights - Brevo Hooks: Successfully handled update local subscription after for Brevo list 15');
            }
        } catch (\Exception $e) {
            error_log('GA4 Insights - Brevo Hooks: Exception in handle_update_local_subscription_after: ' . $e->getMessage());
        }
    }
}
