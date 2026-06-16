<?php

class GA4_Insights_Public {

    public function share_report() {
        try {
            check_ajax_referer($this->plugin_name, 'nonce');

            // Get and validate inputs
            $emails = isset($_POST['emails']) ? json_decode(stripslashes($_POST['emails']), true) : [];
            $report_content = isset($_POST['report_content']) ? wp_kses_post($_POST['report_content']) : '';
            $property_name = isset($_POST['property_name']) ? sanitize_text_field($_POST['property_name']) : '';
            $associated_email = isset($_POST['associated_email']) ? sanitize_email($_POST['associated_email']) : '';

            if (empty($emails) || empty($report_content)) {
                wp_send_json_error(['message' => __('Missing required data', 'ga4-insights-generator')]);
                return;
            }

            // Validate email count
            if (count($emails) > 5) {
                wp_send_json_error(['message' => __('Maximum 5 email addresses allowed', 'ga4-insights-generator')]);
                return;
            }

            // Initialize email handler
            $email_handler = new Email_Handler();
            $success_count = 0;
            $errors = [];

            // Send to each email
            foreach ($emails as $email) {
                $email = sanitize_email($email);
                if (!is_email($email)) {
                    $errors[] = sprintf(__('Invalid email: %s', 'ga4-insights-generator'), $email);
                    continue;
                }

                $result = $email_handler->send_report(
                    $email,
                    $report_content,
                    '', // recipient name
                    $property_name,
                    false, // bypass_limit
                    $associated_email // Pass the associated email
                );

                if (is_wp_error($result)) {
                    $errors[] = $result->get_error_message();
                } else {
                    $success_count++;
                }
            }

            // Return appropriate response
            if ($success_count > 0) {
                $message = sprintf(__('Successfully sent report to %d recipient(s)', 'ga4-insights-generator'), $success_count);
                if (!empty($errors)) {
                    $message .= '. ' . __('Some emails failed: ', 'ga4-insights-generator') . implode(', ', $errors);
                }
                wp_send_json_success(['message' => $message]);
            } else {
                wp_send_json_error(['message' => __('Failed to send report: ', 'ga4-insights-generator') . implode(', ', $errors)]);
            }

        } catch (\Exception $e) {
            error_log('GA4 Insights - Exception in share_report: ' . $e->getMessage());
            wp_send_json_error(['message' => __('An unexpected error occurred while sharing the report.', 'ga4-insights-generator')]);
        }
    }

    /**
     * Handle AJAX report generation request
     */
    public function generate_report() {
        try {
            check_ajax_referer('ga4_insights_nonce', 'nonce');

            // Clear plugin-specific transients
            global $wpdb;
            $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM $wpdb->options WHERE option_name LIKE %s OR option_name LIKE %s",
                    '_transient_ga4_insights_%',
                    '_transient_timeout_ga4_insights_%'
                )
            );

            // Get retry count and request ID
            $retry_count = isset($_POST['retry_count']) ? intval($_POST['retry_count']) : 0;
            $request_id = sanitize_text_field($_POST['request_id'] ?? 'unknown');
            
            // Log retry attempt
            if ($retry_count > 0) {
                error_log(sprintf(
                    'GA4 Insights - Retry attempt %d for request ID: %s',
                    $retry_count,
                    $request_id
                ));
            }

            // Set aggressive no-cache headers
            nocache_headers();
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Cache-Control: post-check=0, pre-check=0', false);
            header('Pragma: no-cache');
            header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
            
            // Add Cloudflare-specific headers
            header('X-Cloudflare-Skip-Cache: 1');
            header('X-Accel-Buffering: no');
            
            // Add request tracking headers
            header('X-GA4-Request-ID: ' . $request_id);
            header('X-GA4-Retry-Count: ' . $retry_count);

            // Validate token before proceeding
            $token_data = get_transient('ga4_insights_google_token');
            if (!$token_data || empty($token_data['access_token'])) {
                $google_auth = new Google_Auth();
                $refresh_result = $google_auth->refresh_token();
                
                if (is_wp_error($refresh_result)) {
                    wp_send_json_error(array(
                        'message' => 'Session expired. Please reconnect your Google Analytics account.',
                        'code' => 'token_expired',
                        'request_id' => $request_id
                    ), 401);
                    return;
                }
                
                $token_data = get_transient('ga4_insights_google_token');
            }

            // Validate required parameters with detailed error messages
            $required_params = array('property_id', 'start_date', 'end_date');
            $missing_params = array();
            
            foreach ($required_params as $param) {
                if (empty($_POST[$param])) {
                    $missing_params[] = $param;
                }
            }
            
            if (!empty($missing_params)) {
                wp_send_json_error(array(
                    'message' => 'Missing required parameters: ' . implode(', ', $missing_params),
                    'code' => 'missing_params',
                    'params' => $missing_params
                ), 400);
                return;
            }

            // Prepare API request
            $property_id = sanitize_text_field($_POST['property_id']);
            $user_email = isset($_POST['user_email']) ? sanitize_email($_POST['user_email']) : '';
            $property_name = isset($_POST['property_name']) ? sanitize_text_field($_POST['property_name']) : $property_id;
            $api_url = "https://analyticsdata.googleapis.com/v1beta/properties/{$property_id}:runReport";
            
            $request_args = array(
                'method' => 'POST',
                'headers' => array(
                    'Authorization' => 'Bearer ' . $token_data['access_token'],
                    'Content-Type' => 'application/json'
                ),
                'body' => wp_json_encode(array(
                    'dateRanges' => array(
                        array(
                            'startDate' => sanitize_text_field($_POST['start_date']),
                            'endDate' => sanitize_text_field($_POST['end_date'])
                        )
                    ),
                    // Add your other report parameters here
                ))
            );

            // Initialize Google Auth and make request
            $google_auth = new Google_Auth();
            $report = $google_auth->get_ga4_data($api_url, $request_args);

            if (is_wp_error($report)) {
                $error_data = $report->get_error_data();
                // Send admin notification
                $email_handler = new \GA4_Insights\Email_Handler();
                $email_handler->send_admin_notification(
                    $user_email,
                    $property_name,
                    'GA4 Data Fetch',
                    $report->get_error_message(),
                    'frontend_generation'
                );
                wp_send_json_error(array(
                    'message' => $report->get_error_message(),
                    'code' => $report->get_error_code(),
                    'data' => $error_data
                ), isset($error_data['status']) ? $error_data['status'] : 500);
                return;
            }

            // Add request ID to response
            $report['request_id'] = $request_id;
            wp_send_json_success($report);

        } catch (\Exception $e) {
            error_log(sprintf(
                'GA4 Insights - Exception in generate_report: %s (Request ID: %s, Retry: %d)',
                $e->getMessage(),
                $request_id ?? 'unknown',
                $retry_count
            ));
            // Send admin notification
            $email_handler = new \GA4_Insights\Email_Handler();
            $email_handler->send_admin_notification(
                $user_email ?? '',
                $property_name ?? ($property_id ?? 'unknown'),
                'Frontend Report Generation',
                $e->getMessage(),
                'frontend_generation'
            );
            
            wp_send_json_error(array(
                'message' => 'An unexpected error occurred while generating the report.',
                'code' => 'server_error',
                'request_id' => $request_id ?? '',
                'retryable' => true,
                'retry_count' => $retry_count
            ), 500);
        }
    }

    /**
     * Validate date format (YYYY-MM-DD)
     */
    private function validate_date_format($date) {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $parts = explode('-', $date);
            return checkdate($parts[1], $parts[2], $parts[0]);
        }
        return false;
    }

    /**
     * Test AJAX connection
     */
    public function test_connection() {
        check_ajax_referer('ga4_insights_nonce', 'nonce');
        wp_send_json_success(['status' => 'connected']);
    }

    /**
     * Verify token validity
     */
    public function verify_token() {
        try {
            check_ajax_referer('ga4_insights_nonce', 'nonce');
            
            $token_data = get_transient('ga4_insights_google_token');
            
            if (!$token_data || empty($token_data['access_token'])) {
                wp_send_json_error(array(
                    'message' => 'Token expired or not found',
                    'code' => 'token_expired'
                ));
                return;
            }

            // Verify token with Google
            $response = wp_remote_get('https://www.googleapis.com/oauth2/v1/tokeninfo', array(
                'headers' => array(
                    'Authorization' => 'Bearer ' . $token_data['access_token']
                )
            ));

            if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
                // Token is invalid, try to refresh it
                $google_auth = new Google_Auth();
                $refresh_result = $google_auth->refresh_token();
                
                if (is_wp_error($refresh_result)) {
                    wp_send_json_error(array(
                        'message' => 'Session expired. Please reconnect your Google Analytics account.',
                        'code' => 'token_expired'
                    ));
                    return;
                }
            }

            wp_send_json_success(['status' => 'valid']);
            
        } catch (\Exception $e) {
            error_log('GA4 Insights - Token Verification Error: ' . $e->getMessage());
            wp_send_json_error(array(
                'message' => 'Failed to verify session',
                'code' => 'verification_error'
            ));
        }
    }

    /**
     * Constructor
     */
    public function __construct() {
        // Add existing actions
        add_action('wp_ajax_ga4_insights_test_connection', array($this, 'test_connection'));
        add_action('wp_ajax_nopriv_ga4_insights_test_connection', array($this, 'test_connection'));
        
        // Add token verification endpoint
        add_action('wp_ajax_ga4_insights_verify_token', array($this, 'verify_token'));
        
        // Add fallback URL to localized data
        add_filter('ga4_insights_public_localize_data', array($this, 'add_fallback_url'));
    }

    /**
     * Add fallback URL to localized data
     */
    public function add_fallback_url($data) {
        $data['fallback_url'] = admin_url('admin.php?page=ga4-insights-reports&noajax=1');
        return $data;
    }
} 