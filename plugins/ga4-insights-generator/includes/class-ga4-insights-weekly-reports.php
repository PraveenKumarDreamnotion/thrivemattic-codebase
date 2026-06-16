<?php
/**
 * Handle weekly report generation and sending
 *
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

namespace GA4_Insights;

use GA4_Insights\Encryption;

class Weekly_Reports {
    private $encryption;
    
    /**
     * Initialize the weekly reports functionality
     */
    public function __construct() {
        // Ensure all required classes are loaded
        if (!class_exists('GA4_Insights\Encryption')) {
            require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-ga4-insights-encryption.php';
        }
        if (!class_exists('GA4_Insights\Google_Auth')) {
            require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-ga4-insights-google-auth.php';
        }
        if (!class_exists('GA4_Insights\GA4_Insights')) {
            require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-ga4-insights.php';
        }
        
        $this->encryption = new Encryption();
        add_action('ga4_insights_weekly_report_cron', array($this, 'process_weekly_reports'));
        add_action('init', array($this, 'schedule_weekly_cron'));
    }

    /**
     * Schedule the weekly cron job
     */
    public function schedule_weekly_cron() {
        if (!wp_next_scheduled('ga4_insights_weekly_report_cron')) {
            $selected_day = ga4_get_option('ga4_insights_weekly_update_day', 'monday');
            $next_run = $this->get_next_run_time($selected_day);
            
            // Schedule the main weekly cron that will create individual subscriber jobs
            wp_schedule_event($next_run, 'weekly', 'ga4_insights_weekly_report_cron');
        }
        
        // Register the single subscriber report hook
        add_action('ga4_insights_process_single_subscriber', array($this, 'process_single_subscriber'), 10, 1);
    }

    /**
     * Calculate the next run time based on selected day and time
     */
    private function get_next_run_time($selected_day) {
        $days = array(
            'sunday' => 0,
            'monday' => 1,
            'tuesday' => 2,
            'wednesday' => 3,
            'thursday' => 4,
            'friday' => 5,
            'saturday' => 6
        );

        $selected_day_num = $days[$selected_day];
        
        // Get selected time (in IST)
        $selected_time = ga4_get_option('ga4_insights_weekly_update_time', '10:00');
        list($hours, $minutes) = explode(':', $selected_time);
        
        // Get current time in IST
        $ist_timezone = new \DateTimeZone('Asia/Kolkata');
        $current_date = new \DateTime('now', $ist_timezone);
        $current_day = (int)$current_date->format('w');
        
        // Calculate days until next run
        $days_until_next = $selected_day_num - $current_day;
        if ($days_until_next < 0) {
            $days_until_next += 7;
        } elseif ($days_until_next === 0) {
            // If it's the same day, check if the time has passed
            $current_time = $current_date->format('H:i');
            if ($current_time > $selected_time) {
                $days_until_next = 7; // Schedule for next week
            }
        }
        
        // Set the next run date
        $next_run_date = clone $current_date;
        $next_run_date->modify("+{$days_until_next} days");
        $next_run_date->setTime((int)$hours, (int)$minutes);
        
        // Convert IST to UTC for WordPress cron
        $utc_date = clone $next_run_date;
        $utc_date->setTimezone(new \DateTimeZone('UTC'));
        
        return $utc_date->getTimestamp();
    }

    /**
     * Check if a user is a paid subscriber
     * 
     * @param string $email The user's email address
     * @param string $property_name The GA4 property name
     * @return bool True if paid subscriber, false otherwise
     */
    private function is_paid_subscriber($email, $property_name) {
        global $wpdb;
        
        // First check in auth_details table
        $is_paid = $wpdb->get_var($wpdb->prepare(
            "SELECT paid 
            FROM {$wpdb->prefix}ga4_insights_auth_details 
            WHERE user_email = %s 
            AND property_name = %s 
            AND paid = 'Yes'
            LIMIT 1",
            $email,
            $property_name
        ));

        return $is_paid === 'Yes';
    }

    /**
     * Process weekly reports for subscribers
     */
    public function process_weekly_reports() {
        global $wpdb;
        
        // Get all subscribers with their auth details
        $subscribers = $wpdb->get_results(
            "SELECT DISTINCT s.*, a.access_token, a.refresh_token, a.property_id, a.paid 
            FROM {$wpdb->prefix}ga4_insights_subscribers_for_weekly_updates s 
            LEFT JOIN {$wpdb->prefix}ga4_insights_auth_details a 
            ON s.user_email = a.user_email 
            AND s.property_name = a.property_name"
        );

        if (empty($subscribers)) {
            return;
        }

        // Schedule individual reports for each subscriber
        foreach ($subscribers as $subscriber) {
            // Schedule a single event for this subscriber
            if (!wp_next_scheduled('ga4_insights_process_single_subscriber', array($subscriber->id))) {
                wp_schedule_single_event(
                    time() + rand(1, 300), // Random delay between 1-300 seconds to avoid server load
                    'ga4_insights_process_single_subscriber',
                    array($subscriber->id)
                );
                
                error_log(sprintf(
                    'GA4 Insights - Scheduled weekly report generation for subscriber: %s, Property: %s',
                    $subscriber->subscriber_email,
                    $subscriber->property_name
                ));
            }
        }
    }

    /**
     * Process report for a single subscriber
     *
     * @param int $subscriber_id The ID of the subscriber
     */
    public function process_single_subscriber($subscriber_id) {
        global $wpdb;

        $admin_notified = false; // Deduplication flag for admin notifications

        // Get subscriber details with their specific property details
        $subscriber = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT s.*, a.access_token, a.refresh_token, a.property_id, a.paid, s.reports_sent 
                FROM {$wpdb->prefix}ga4_insights_subscribers_for_weekly_updates s
                LEFT JOIN {$wpdb->prefix}ga4_insights_auth_details a 
                ON s.user_email = a.user_email 
                AND s.property_name = a.property_name
                WHERE s.id = %d",
                $subscriber_id
            ),
            ARRAY_A
        );

        if (!$subscriber) {
            error_log('GA4 Insights - Subscriber not found for ID: ' . $subscriber_id);
            return;
        }

        // Check if subscriber has reached free limit
        if ($subscriber['paid'] !== 'Yes' && (int)$subscriber['reports_sent'] >= 4) {
            // Update status in database
            $wpdb->update(
                $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates',
                array(
                    'last_report_status' => 'limit_reached',
                    'last_report_date' => current_time('mysql'),
                    'last_report_error' => 'Free report limit reached'
                ),
                array('id' => $subscriber_id)
            );

            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log(sprintf(
                    'GA4 Insights - Skipping weekly report for free subscriber (limit reached) - Email: %s, Property: %s, Reports Sent: %d',
                    $subscriber['subscriber_email'],
                    $subscriber['property_name'],
                    $subscriber['reports_sent']
                ));
            }
            
            // Return early - don't attempt to send any report
            return;
        }

        // Add token validation before attempting to use them
        if (empty($subscriber['access_token']) || empty($subscriber['refresh_token'])) {
            // Update status in database
            $wpdb->update(
                $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates',
                array(
                    'last_report_status' => 'auth_required',
                    'last_report_date' => current_time('mysql'),
                    'last_report_error' => 'Missing authentication tokens'
                ),
                array('id' => $subscriber_id)
            );

            error_log(sprintf(
                'GA4 Insights - Missing authentication tokens for subscriber: %s (Property: %s)',
                $subscriber['subscriber_email'],
                $subscriber['property_name']
            ));
            // Notify admin
            $email_handler = new Email_Handler();
            $email_handler->send_admin_notification(
                $subscriber['user_email'],
                $subscriber['property_name'],
                'Token Validation',
                'Missing authentication tokens',
                'weekly_generation'
            );
            return;
        }

        // Decrypt tokens before use
        try {
            $encryption = new Encryption();
            $subscriber['access_token'] = $encryption->decrypt($subscriber['access_token']);
            $subscriber['refresh_token'] = $encryption->decrypt($subscriber['refresh_token']);
            
            if (empty($subscriber['access_token']) || empty($subscriber['refresh_token'])) {
                throw new \Exception('Failed to decrypt authentication tokens');
            }
        } catch (\Exception $e) {
            // Update status in database
            $wpdb->update(
                $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates',
                array(
                    'last_report_status' => 'auth_error',
                    'last_report_date' => current_time('mysql'),
                    'last_report_error' => 'Failed to decrypt authentication tokens'
                ),
                array('id' => $subscriber_id)
            );

            error_log(sprintf(
                'GA4 Insights - Token decryption error for subscriber %s: %s',
                $subscriber['subscriber_email'],
                $e->getMessage()
            ));
            // Notify admin
            $email_handler = new Email_Handler();
            $email_handler->send_admin_notification(
                $subscriber['user_email'],
                $subscriber['property_name'],
                'Token Decryption',
                $e->getMessage(),
                'weekly_generation'
            );
            return;
        }

        try {
            $google_auth = new Google_Auth();
            $email_handler = new Email_Handler();
            $ga4_insights = new GA4_Insights();

            error_log('GA4 Insights - Processing report for subscriber: ' . $subscriber['subscriber_email'] . ' (Property: ' . $subscriber['property_name'] . ')');

            // Update status in database
            $wpdb->update(
                $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates',
                array('last_report_status' => 'processing'),
                array('id' => $subscriber['id'])
            );

            // Refresh access token
            $access_token = $google_auth->refresh_access_token_if_needed(
                $subscriber['access_token'],
                $subscriber['refresh_token']
            );

            if (is_wp_error($access_token)) {
                if ($access_token->get_error_code() === 'reauth_required') {
                    // Handle reauthorization required
                    $wpdb->update(
                        $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates',
                        array(
                            'last_report_status' => 'auth_required',
                            'last_report_error' => 'Google reauthorization required'
                        ),
                        array('id' => $subscriber['id'])
                    );
                    throw new \Exception('Google reauthorization required');
                }
                throw new \Exception('Failed to refresh access token: ' . $access_token->get_error_message());
            }

            // Check paid status
            $is_paid = $subscriber['paid'] === 'Yes';
            error_log(sprintf(
                'GA4 Insights - Checking paid status for weekly/manual report - User: %s, Property: %s, Status: %s',
                $subscriber['user_email'],
                $subscriber['property_name'],
                $is_paid ? 'Yes' : 'No'
            ));

            // Get report period
            $report_period = ga4_get_option('ga4_insights_subscriber_report_period', 7);
            
            // Define date ranges for both current and comparison periods
            $current_date_range = array(
                'startDate' => date('Y-m-d', strtotime("-{$report_period} days")),
                'endDate' => date('Y-m-d')
            );
            
            $comparison_date_range = array(
                'startDate' => date('Y-m-d', strtotime("-" . ($report_period * 2) . " days")),
                'endDate' => date('Y-m-d', strtotime("-" . $report_period . " days"))
            );

            error_log('GA4 Insights - Date ranges:');
            error_log('Current: ' . wp_json_encode($current_date_range));
            error_log('Comparison: ' . wp_json_encode($comparison_date_range));

            $website_type = $subscriber['website_type'] ?? 'general';

            // Current period data
            $ga4_data = $ga4_insights->get_ga4_data(
                $access_token, 
                $subscriber['property_id'], 
                $report_period,
                $is_paid,
                false, // Not comparison
                $current_date_range, // Add current date range
                $website_type
            );
            error_log('GA4 Insights - Current period basic metrics: ' . wp_json_encode($ga4_data['metrics']));

            // Comparison period data
            $comparison_data = $ga4_insights->get_ga4_data(
                $access_token, 
                $subscriber['property_id'], 
                $report_period,
                $is_paid,
                true, // Is comparison
                $comparison_date_range, // Add comparison date range
                $website_type
            );
            error_log('GA4 Insights - Comparison period basic metrics: ' . wp_json_encode($comparison_data['metrics']));

            // When preparing data for OpenAI insights
            $ga4_data['comparison_data'] = $comparison_data;

            // Add date ranges for context
            if (!isset($ga4_data['dateRanges'])) {
                $ga4_data['dateRanges'] = [$current_date_range];
            }
            if (!isset($comparison_data['dateRanges'])) {
                $comparison_data['dateRanges'] = [$comparison_date_range];
            }

            if ($is_paid) {
                // Current period advanced metrics
                $current_advanced = $google_auth->get_ga4_advanced_metrics(
                    $subscriber['property_id'],
                    $current_date_range,
                    $access_token,
                    $website_type
                );
                if (!is_wp_error($current_advanced)) {
                    $ga4_data['advanced_metrics'] = $current_advanced;
                    error_log('GA4 Insights - Current period advanced metrics: ' . wp_json_encode($ga4_data['advanced_metrics']));
                } else {
                    error_log('GA4 Insights - Error fetching current advanced metrics: ' . $current_advanced->get_error_message());
                }

                // Comparison period advanced metrics
                $comparison_advanced = $google_auth->get_ga4_advanced_metrics_comparison(
                    $subscriber['property_id'],
                    $comparison_date_range,
                    $access_token,
                    $website_type
                );
                if (!is_wp_error($comparison_advanced)) {
                    $comparison_data['advanced_metrics'] = $comparison_advanced;
                    error_log('GA4 Insights - Comparison period advanced metrics: ' . wp_json_encode($comparison_data['advanced_metrics']));
                } else {
                    error_log('GA4 Insights - Error fetching comparison advanced metrics: ' . $comparison_advanced->get_error_message());
                }

                // Log complete data structures
                error_log('GA4 Insights - Final data structures:');
                error_log('Current period complete data: ' . wp_json_encode([
                    'basic_metrics' => $ga4_data['metrics'],
                    'advanced_metrics' => $ga4_data['advanced_metrics'] ?? null
                ]));
                error_log('Comparison period complete data: ' . wp_json_encode([
                    'basic_metrics' => $comparison_data['metrics'],
                    'advanced_metrics' => $comparison_data['advanced_metrics'] ?? null
                ]));
            }

            // Generate report content with comparison data
            $report_generator = new \GA4_Insights\Report_Generator($access_token, '');
            $report_generator->set_property_details(array(
                'property_id' => $subscriber['property_id'],
                'property_name' => $subscriber['property_name'],
                'user_email' => $subscriber['user_email']
            ));
            $report_content = $report_generator->generate_report(
                $subscriber['property_id'],
                $ga4_data,
                $comparison_data,
                false, // is_frontend
                $subscriber['user_email'],
                $subscriber['property_name'],
                'weekly_generation',
                true // ai_traffic - include AI traffic insights in weekly reports
            );

            // Add debug logging
            error_log('GA4 Insights - Report Data Structure: ' . wp_json_encode([
                'has_advanced_metrics' => isset($ga4_data['advanced_metrics']),
                'is_paid' => $is_paid,
                'metrics_keys' => isset($ga4_data['advanced_metrics']) ? array_keys($ga4_data['advanced_metrics']) : []
            ]));

            if (empty($report_content) || (is_wp_error($report_content))) {
                $reason = is_wp_error($report_content) ? $report_content->get_error_message() : 'Empty report content';
                error_log(sprintf(
                    'GA4 Insights - Failed to generate report content for: %s, Property: %s',
                    $subscriber['subscriber_email'],
                    $subscriber['property_name']
                ));
                // Notify admin only if not already notified in this execution
                if (!$admin_notified) {
                    $email_handler->send_admin_notification(
                        $subscriber['user_email'],
                        $subscriber['property_name'],
                        'Report Generation',
                        $reason,
                        'weekly_generation'
                    );
                    $admin_notified = true;
                }
                return;
            }

            // Only proceed with sending if we have valid report content
            if (trim(strip_tags($report_content)) !== '') {
                // Set weekly update flag and manual report flag
                $email_handler->set_weekly_update(true);
                $email_handler->set_manual_report(true);
                
                // Set current user email and property for proper upgrade link and paid status check
                $email_handler->set_current_user_email($subscriber['user_email']);
                $email_handler->set_current_property($subscriber['property_name']);
                
                // --- Domain verification and subject replacement logic ---
                $property_id = $subscriber['property_id'];
                $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
                $domain_name = $wpdb->get_var($wpdb->prepare(
                    "SELECT domain_name FROM $auth_table WHERE property_id = %s",
                    $property_id
                ));
                $final_property_name = $subscriber['property_name'];
                if (!empty($domain_name)) {
                    // Remove protocol if present
                    $domain = preg_replace('#^https?://#', '', trim($domain_name));
                    $domain = rtrim($domain, '/');
                    $urls_to_check = [
                        'https://' . $domain . '/',
                        'http://' . $domain . '/',
                    ];
                    $domain_verified = false;
                    foreach ($urls_to_check as $url) {
                        error_log('[GA4 Insights] Domain verification: Checking HTTP(S) for ' . $url);
                        $response = wp_remote_get($url, ['timeout' => 5]);
                        if (!is_wp_error($response)) {
                            $code = wp_remote_retrieve_response_code($response);
                            error_log('[GA4 Insights] HTTP response code for ' . $url . ': ' . $code);
                            if (in_array($code, [200, 301, 302])) {
                                $domain_verified = true;
                                error_log('[GA4 Insights] Domain verification PASSED for ' . $domain);
                                break;
                            }
                        } else {
                            error_log('[GA4 Insights] HTTP request error for ' . $url . ': ' . $response->get_error_message());
                        }
                    }
                    if ($domain_verified) {
                        $final_property_name = $domain;
                    } else {
                        error_log('[GA4 Insights] Domain verification FAILED for ' . $domain);
                    }
                }
                // --- End domain verification logic ---
                $result = $email_handler->send_report(
                    $subscriber['subscriber_email'],
                    $report_content,
                    $subscriber['name'],
                    $final_property_name,
                    true,
                    $subscriber['user_email'],
                    $subscriber['property_name']
                );

                if (is_wp_error($result)) {
                    error_log(sprintf(
                        'GA4 Insights - Failed to send weekly report: %s, Error: %s',
                        $subscriber['subscriber_email'],
                        $result->get_error_message()
                    ));
                    // Update status to 'failed' if sending fails
                    $wpdb->update(
                        $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates',
                        array(
                            'last_report_status' => 'failed',
                            'last_report_date'   => current_time('mysql'),
                            'last_report_error'  => $result->get_error_message()
                        ),
                        array('id' => $subscriber['id'])
                    );
                    // Notify admin only if not already notified in this execution
                    if (!$admin_notified) {
                        $email_handler->send_admin_notification(
                            $subscriber['user_email'],
                            $subscriber['property_name'],
                            'Email Sending',
                            $result->get_error_message(),
                            'weekly_sharing'
                        );
                        $admin_notified = true;
                    }
                } else {
                    // Update report count and status only if report was actually sent
                    $this->update_report_status($subscriber, $report_content);
                }
            } else {
                error_log(sprintf(
                    'GA4 Insights - Empty report content generated for: %s, Property: %s',
                    $subscriber['subscriber_email'],
                    $subscriber['property_name']
                ));
            }

        } catch (\Exception $e) {
            error_log('GA4 Insights - Error in process_single_subscriber: ' . $e->getMessage());
            $wpdb->update(
                $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates',
                array(
                    'last_report_status' => 'failed',
                    'last_report_date' => current_time('mysql'),
                    'last_report_error' => $e->getMessage()
                ),
                array('id' => $subscriber['id'])
            );
            // Notify admin only if not already notified in this execution
            if (!$admin_notified) {
                $email_handler = new Email_Handler();
                $email_handler->send_admin_notification(
                    $subscriber['user_email'],
                    $subscriber['property_name'],
                    'Exception',
                    $e->getMessage(),
                    'weekly_generation'
                );
                $admin_notified = true;
            }
        }
    }

    /**
     * Process advanced metrics response to extract totals
     *
     * @param array $metrics_response The raw metrics response from GA4
     * @return array Processed metrics
     */
    private function process_advanced_metrics($metrics_response) {
        return is_array($metrics_response) ? $metrics_response : array();
    }

    /**
     * Update report status and counts after successful send
     */
    private function update_report_status($subscriber, $report_content) {
        global $wpdb;
        
        // Increment reports_sent in database
        $new_report_count = (int)$subscriber['reports_sent'] + 1;
        $wpdb->update(
            $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates',
            array(
                'reports_sent' => $new_report_count,
                'last_report_status' => 'success',
                'last_report_date' => current_time('mysql')
            ),
            array('id' => $subscriber['id'])
        );

        // Get all subscriptions for this email with their current status
        $all_subscriptions = $wpdb->get_results($wpdb->prepare(
            "SELECT s.*, a.paid, a.property_name as auth_property_name 
            FROM {$wpdb->prefix}ga4_insights_subscribers_for_weekly_updates s 
            LEFT JOIN {$wpdb->prefix}ga4_insights_auth_details a 
            ON s.user_email = a.user_email 
            AND s.property_name = a.property_name 
            WHERE s.subscriber_email = %s
            ORDER BY s.id ASC",
            $subscriber['subscriber_email']
        ));

        if ($all_subscriptions) {
            // Initialize arrays for merged data
            $brevo_attributes = array(
                'NAME' => $subscriber['name'],
                'DESIGNATION' => $subscriber['designation'],
                'SUBSCRIBER_ID' => array(),
                'PROPERTY_NAME' => array(),
                'USER_EMAIL' => array(),
                'REPORT_COUNT' => array(),
                'PAID' => array(),
                'TOOL' => 'GA4 Insights Generator'
            );

            // Get existing contact details from Brevo to check current highlighted accounts
            $brevo = new \GA4_Insights\Brevo();
            $contact_details = $brevo->get_contact_details($subscriber['subscriber_email']);
            $current_highlighted = !empty($contact_details['HIGHLIGHTED_ACCOUNTS']);

            // Build arrays maintaining order and values
            $has_highlighted_criteria = false; // Track if any subscription meets highlighting criteria
            foreach ($all_subscriptions as $sub) {
                $key = $sub->property_name . '_' . $sub->user_email;
                
                // Add values in the same order
                $brevo_attributes['SUBSCRIBER_ID'][] = $sub->subscriber_id;
                $brevo_attributes['PROPERTY_NAME'][] = $sub->property_name;
                $brevo_attributes['USER_EMAIL'][] = $sub->user_email;
                
                // For the current subscription being updated
                $current_report_count = ($sub->id === $subscriber['id']) ? $new_report_count : (int)$sub->reports_sent;
                $brevo_attributes['REPORT_COUNT'][] = $current_report_count;
                
                // Handle PAID status
                $paid_status = $sub->paid === 'Yes' ? 'Yes' : 'No';
                $brevo_attributes['PAID'][] = $paid_status;

                // Check if this subscription meets criteria for highlighting
                if ($current_report_count >= 4 && $paid_status === 'No') {
                    $has_highlighted_criteria = true;
                }
            }

            // Convert arrays to + separated strings
            foreach (['SUBSCRIBER_ID', 'PROPERTY_NAME', 'USER_EMAIL', 'REPORT_COUNT', 'PAID'] as $field) {
                if (!empty($brevo_attributes[$field])) {
                    $brevo_attributes[$field] = implode('+', array_values($brevo_attributes[$field]));
                }
            }

            // If there was a highlighted account but no subscription now meets criteria,
            // explicitly set HIGHLIGHTED_ACCOUNTS to empty string instead of null
            if ($current_highlighted && !$has_highlighted_criteria) {
                $brevo_attributes['HIGHLIGHTED_ACCOUNTS'] = ''; // Changed from null to empty string
            }

            // Debug log
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - Updating Brevo attributes after report:');
                error_log(print_r($brevo_attributes, true));
                error_log('Current highlighted: ' . ($current_highlighted ? 'Yes' : 'No'));
                error_log('Has highlighted criteria: ' . ($has_highlighted_criteria ? 'Yes' : 'No'));
            }

            // Update Brevo contact
            if (class_exists('GA4_Insights\\Brevo')) {
                // Ensure HIGHLIGHTED_ACCOUNTS is included in attributes even when empty
                if (!$has_highlighted_criteria && !isset($brevo_attributes['HIGHLIGHTED_ACCOUNTS'])) {
                    $brevo_attributes['HIGHLIGHTED_ACCOUNTS'] = '';
                }

                $brevo_result = $brevo->update_contact($subscriber['subscriber_email'], $brevo_attributes);
                
                if (is_wp_error($brevo_result)) {
                    error_log('GA4 Insights - Failed to update Brevo contact: ' . $brevo_result->get_error_message());
                }

                // Only update highlighted accounts if there are subscriptions meeting criteria
                if ($brevo_result === true && $has_highlighted_criteria) {
                    $this->update_highlighted_accounts($subscriber['subscriber_email']);
                }
            }
        }

        // Save report to database
        $this->save_report_to_database($subscriber, $report_content);
    }

    /**
     * Get next scheduled run information
     * 
     * @return array Schedule information
     */
    public function get_next_schedule_info() {
        $next_scheduled = wp_next_scheduled('ga4_insights_weekly_report_cron');
        
        if (!$next_scheduled) {
            return array(
                'status' => 'not_scheduled',
                'next_run' => null
            );
        }
        
        // Convert UTC to IST for display
        $ist_timezone = new \DateTimeZone('Asia/Kolkata');
        $next_run_date = new \DateTime('@' . $next_scheduled);
        $next_run_date->setTimezone($ist_timezone);
        
        return array(
            'status' => 'scheduled',
            'next_run' => $next_run_date->format('Y-m-d H:i:s (T)')
        );
    }

    /**
     * Sync subscriber data with Brevo
     *
     * @param string $subscriber_id Subscriber ID
     * @param int $report_count Report count
     * @param string $paid_status Paid status
     * @return void
     */
    private function sync_subscriber_with_brevo($subscriber_id, $report_count, $paid_status) {
        if (!class_exists('GA4_Insights\\Brevo')) {
            return;
        }

        $brevo = new \GA4_Insights\Brevo();
        
        // Get subscriber details from database
        global $wpdb;
        $subscriber = $wpdb->get_row($wpdb->prepare(
            "SELECT s.*, a.paid 
            FROM {$wpdb->prefix}ga4_insights_subscribers_for_weekly_updates s 
            LEFT JOIN {$wpdb->prefix}ga4_insights_auth_details a 
            ON s.user_email = a.user_email 
            AND s.property_name = a.property_name 
            WHERE s.subscriber_id = %s",
            $subscriber_id
        ));

        if ($subscriber) {
            $attributes = array(
                'NAME' => $subscriber['name'],
                'DESIGNATION' => $subscriber['designation'],
                'PROPERTY_NAME' => $subscriber['property_name'],
                'USER_EMAIL' => $subscriber['user_email'],
                'SUBSCRIBER_ID' => $subscriber_id,
                'SUBSCRIBER_EMAIL' => $subscriber['subscriber_email'],
                'REPORT_COUNT' => $report_count,
                'PAID' => $paid_status,
                'TOOL' => 'GA4 Insights Generator'
            );

            $brevo->update_contact_attributes($subscriber_id, $attributes);
        }
    }

    /**
     * Update highlighted accounts attribute in Brevo
     *
     * @param string $email Subscriber's email
     * @return void
     */
    private function update_highlighted_accounts($email) {
        try {
            if (!class_exists('GA4_Insights\\Brevo')) {
                return;
            }

            $brevo = new \GA4_Insights\Brevo();
            
            // Get existing contact details
            $contact_details = $brevo->get_contact_details($email);
            if (empty($contact_details)) {
                return;
            }

            // Get the arrays of properties, emails, paid status, and report counts
            $properties = explode('+', $contact_details['PROPERTY_NAME'] ?? '');
            $user_emails = explode('+', $contact_details['USER_EMAIL'] ?? '');
            $paid_statuses = explode('+', $contact_details['PAID'] ?? '');
            $report_counts = explode('+', $contact_details['REPORT_COUNT'] ?? '');

            // Build highlighted accounts list
            $highlighted = [];
            foreach ($properties as $index => $property) {
                if (isset($paid_statuses[$index]) && 
                    isset($report_counts[$index]) && 
                    isset($user_emails[$index]) && 
                    $paid_statuses[$index] === 'No' && 
                    (int)$report_counts[$index] >= 4) {
                    
                    $highlighted[] = sprintf(
                        'Property Name: %s | GA4 Associated Email: %s',
                        $property,
                        $user_emails[$index]
                    );
                }
            }

            // Update Brevo contact with highlighted accounts or remove if empty
            $attributes = [
                'HIGHLIGHTED_ACCOUNTS' => !empty($highlighted) ? implode(" <br> and <br> ", $highlighted) : null
            ];
            
            $brevo->update_contact_attributes($email, $attributes);

        } catch (\Exception $e) {
            error_log('GA4 Insights - Failed to update highlighted accounts: ' . $e->getMessage());
        }
    }

    /**
     * Save report to database
     *
     * @param string|array $user_email User's email address or subscriber data
     * @param string|array $report_content Report content
     * @param string $source Source of the report (default: 'subscriber')
     * @return int|false The report ID on success, false on failure
     */
    private function save_report_to_database($user_email, $report_content, $source = 'subscriber') {
        try {
            global $wpdb;
            
            // Extract email from user data if array
            $email = is_array($user_email) ? 
                (isset($user_email['user_email']) ? $user_email['user_email'] : '') : 
                $user_email;

            // Validate email
            $email = sanitize_email($email);
            if (empty($email)) {
                error_log('GA4 Insights - Invalid email address provided');
                return false;
            }

            // Standardize the report content format
            if (is_array($report_content)) {
                $report_data = array(
                    'content' => $report_content,
                    'format' => 'json',
                    'version' => '1.0'
                );
            } else {
                $report_data = array(
                    'content' => $report_content,
                    'format' => 'html',
                    'version' => '1.0'
                );
            }

            // Encode report data
            $encoded_report = wp_json_encode($report_data);
            if ($encoded_report === false) {
                error_log('GA4 Insights - JSON encoding failed: ' . json_last_error_msg());
                return false;
            }

            // Sanitize the data before insertion
            $data = array(
                'user_email' => $email,
                'report_data' => $encoded_report,
                'created_at' => current_time('mysql'),
                'status' => 'completed',
                'source' => sanitize_text_field($source)
            );

            // Insert report into database
            $result = $wpdb->insert(
                $wpdb->prefix . 'ga4_insights_reports',
                $data,
                array('%s', '%s', '%s', '%s', '%s')
            );

            if ($result === false) {
                error_log('GA4 Insights - Database insert failed: ' . $wpdb->last_error);
                return false;
            }

            // Track email sending
            $tracking_result = $wpdb->insert(
                $wpdb->prefix . 'ga4_insights_email_tracking',
                array(
                    'email_address' => $email,
                    'created_at' => current_time('mysql'),
                    'report_id' => $wpdb->insert_id,
                    'status' => 'sent'
                ),
                array('%s', '%s', '%d', '%s')
            );

            if ($tracking_result === false) {
                error_log('GA4 Insights - Failed to track email: ' . $wpdb->last_error);
            }

            return $wpdb->insert_id;

        } catch (\Exception $e) {
            error_log('GA4 Insights - Exception in save_report_to_database: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if a user is a paid subscriber
     *
     * @param string $user_email The user's email
     * @param string $property_id The GA4 property ID
     * @return bool True if the user is a paid subscriber, false otherwise
     */
    private function check_paid_status($user_email, $property_id) {
        global $wpdb;
        $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
        
        $paid_status = $wpdb->get_var($wpdb->prepare(
            "SELECT paid FROM {$auth_table} 
            WHERE user_email = %s 
            AND property_id = %s 
            ORDER BY updated_at DESC 
            LIMIT 1",
            $user_email,
            $property_id
        ));
        
        return $paid_status === 'Yes';
    }

    /**
     * Generate HTML report with both basic and advanced metrics
     */
    private function generate_report_html($report_data, $is_paid) {
        error_log('GA4 Insights - Starting HTML generation with data: ' . wp_json_encode([
            'is_paid' => $is_paid,
            'has_advanced_metrics' => isset($report_data['advanced_metrics']),
            'advanced_metrics_count' => isset($report_data['advanced_metrics']) ? count($report_data['advanced_metrics']) : 0
        ]));

        ob_start();
        ?>
        <div class="ga4-insights-report">
            <h2>Analytics Report for <?php echo esc_html($report_data['property_name']); ?></h2>
            <p>Period: <?php echo esc_html($report_data['date_range']['start']); ?> to <?php echo esc_html($report_data['date_range']['end']); ?></p>

            <h3>Key Metrics Overview</h3>
            <ul>
                <li>Total Users: <?php echo number_format($report_data['basic_metrics']['totalUsers']['total']); ?></li>
                <li>Sessions: <?php echo number_format($report_data['basic_metrics']['sessions']['total']); ?></li>
                <li>Page Views: <?php echo number_format($report_data['basic_metrics']['screenPageViews']['total']); ?></li>
                <li>Conversion Rate: <?php echo number_format($report_data['basic_metrics']['conversionRate']['total'], 2); ?>%</li>
            </ul>

            <?php if ($is_paid && !empty($report_data['advanced_metrics'])): ?>
                <h3>Advanced Analytics Insights</h3>
                <ul>
                    <?php
                    error_log('GA4 Insights - Processing advanced metrics for display: ' . 
                        wp_json_encode($report_data['advanced_metrics']));
                    ?>
                    
                    <?php 
                    // Display dynamic paid metrics based on website_type
                    if (!empty($report_data['advanced_metrics']['metrics']) && is_array($report_data['advanced_metrics']['metrics'])): 
                        foreach ($report_data['advanced_metrics']['metrics'] as $metric_key => $metric_data): 
                            $value = isset($metric_data['value']) ? (float)$metric_data['value'] : 0;
                            $label = isset($metric_data['label']) ? $metric_data['label'] : ucfirst(str_replace('_', ' ', $metric_key));
                            $format = isset($metric_data['format']) ? $metric_data['format'] : 'number';
                            $decimals = isset($metric_data['decimals']) ? (int)$metric_data['decimals'] : 0;
                            
                            // Format based on metric type
                            if ($format === 'currency') {
                                $formatted_value = '$' . number_format($value, $decimals);
                            } elseif ($format === 'percentage') {
                                $formatted_value = number_format($value, $decimals) . '%';
                            } elseif ($format === 'duration') {
                                $formatted_value = number_format($value / 60, 2) . ' minutes';
                            } else {
                                $formatted_value = number_format($value, $decimals);
                            }
                    ?>
                        <li><?php echo esc_html($label); ?>: <?php echo esc_html($formatted_value); ?></li>
                    <?php 
                        endforeach;
                    endif; 
                    ?>
                </ul>
            <?php else: ?>
                <?php error_log('GA4 Insights - Advanced metrics section not shown. Is paid: ' . 
                    ($is_paid ? 'Yes' : 'No') . ', Has metrics: ' . 
                    (!empty($report_data['advanced_metrics']) ? 'Yes' : 'No')); ?>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Format advanced metrics for display
     *
     * @param array $metrics The metrics to format
     * @return array Formatted metrics
     */
    private function format_advanced_metrics($metrics) {
        // This method is deprecated - paid metrics are now formatted dynamically
        // in generate_html_report() based on website_type
        // Keeping for backward compatibility but returning empty array
        return array();
    }

    /**
     * Process a single user's report
     * 
     * @param int $user_id The user ID to process
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    public function process_single_user($user_id) {
        try {
            global $wpdb;
            
            // Get user details
            $user = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}ga4_insights_auth_details WHERE id = %d",
                    $user_id
                ),
                ARRAY_A
            );

            if (!$user) {
                return new \WP_Error('user_not_found', 'User not found');
            }

            // Initialize GA4 Insights and Google Auth
            $ga4_insights = new GA4_Insights();
            $google_auth = new Google_Auth();
            $email_handler = new Email_Handler();

            // Get access token
            $access_token = $google_auth->refresh_access_token_if_needed(
                $this->encryption->decrypt($user['access_token']),
                $this->encryption->decrypt($user['refresh_token'])
            );

            if (is_wp_error($access_token)) {
                if ($access_token->get_error_code() === 'reauth_required') {
                    return new \WP_Error('reauth_required', 'Google reauthorization required');
                }
                return $access_token;
            }

            // Initialize Report Generator with access token
            $report_generator = new Report_Generator($access_token, '');

            // Get report period
            $report_period = get_option('ga4_insights_subscriber_report_period', 7);
            
            // Define date range for current period
            $current_date_range = array(
                'startDate' => date('Y-m-d', strtotime("-{$report_period} days")),
                'endDate' => date('Y-m-d')
            );

            // Get GA4 data - Always use free version (false) for manual reports from Users page
            $ga4_data = $ga4_insights->get_ga4_data(
                $access_token,
                $user['property_id'],
                $report_period,
                false, // Always use free version for manual reports from Users page
                false, // Not comparison data
                $current_date_range
            );

            if (is_wp_error($ga4_data)) {
                return $ga4_data;
            }

            // Generate report content - Always use free version for manual reports
            $report_content = $report_generator->generate_report(
                $user['property_id'],
                $ga4_data,
                null, // No comparison data for manual reports
                false, // is_frontend - false for manual reports from admin
                $user['user_email'],
                $user['property_name'],
                'manual_report',
                true // ai_traffic - include AI traffic insights in manual reports
            );

            if (empty(trim(strip_tags($report_content)))) {
                return new \WP_Error('empty_report', 'Empty report content generated');
            }

            // Send report directly to user's email
            $result = $email_handler->send_report(
                $user['user_email'], // Send to user's email directly
                $report_content,
                $user['name'] ?: $user['user_email'],
                $user['property_name'],
                true, // Always bypass email limit for manual reports from Users page
                $user['user_email'], // User email for reference
                $user['property_name'] // always the original property name
            );

            if (is_wp_error($result)) {
                return $result;
            }

            // Don't update reports_sent count or other tracking for manual reports
            return true;

        } catch (\Exception $e) {
            return new \WP_Error('report_error', $e->getMessage());
        }
    }
} 