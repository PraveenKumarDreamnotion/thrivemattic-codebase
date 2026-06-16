<?php
/**
 * The public-facing functionality of the plugin.
 *
 * @since      1.0.0
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/public
 */

namespace GA4_Insights;

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

require_once dirname(__DIR__) . '/includes/observation-functions.php';

class Frontend {

    /**
     * The ID of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string    $plugin_name    The ID of this plugin.
     */
    private $plugin_name;

    /**
     * The version of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string    $version    The current version of this plugin.
     */
    private $version;

    /**
     * Initialize the class and set its properties.
     *
     * @since    1.0.0
     * @param    string    $plugin_name       The name of the plugin.
     * @param    string    $version    The version of this plugin.
     */
    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;

        // Add AJAX handlers
        add_action('wp_ajax_ga4_insights_process_form', array($this, 'process_form'));
        add_action('wp_ajax_nopriv_ga4_insights_process_form', array($this, 'process_form'));
        add_action('wp_ajax_ga4_insights_oauth_callback', array($this, 'handle_oauth_callback'));
        add_action('wp_ajax_nopriv_ga4_insights_oauth_callback', array($this, 'handle_oauth_callback'));
        add_action('wp_ajax_ga4_insights_share_report', array($this, 'handle_share_report'));
        add_action('wp_ajax_nopriv_ga4_insights_share_report', array($this, 'handle_share_report'));
        add_action('wp_ajax_ga4_insights_subscribe', array($this, 'handle_subscribe'));
        add_action('wp_ajax_nopriv_ga4_insights_subscribe', array($this, 'handle_subscribe'));
        add_action('wp_ajax_ga4_insights_get_saved_accounts', array($this, 'get_saved_accounts'));
        add_action('wp_ajax_nopriv_ga4_insights_get_saved_accounts', array($this, 'get_saved_accounts'));
        add_action('wp_ajax_ga4_insights_get_property_details', array($this, 'get_property_details'));
        add_action('wp_ajax_nopriv_ga4_insights_get_property_details', array($this, 'get_property_details'));
        add_action('wp_ajax_ga4_insights_handle_share_report', array($this, 'handle_share_report'));
        add_action('wp_ajax_ga4_insights_check_process_status', array($this, 'check_process_status'));
        add_action('wp_ajax_nopriv_ga4_insights_check_process_status', array($this, 'check_process_status'));
        add_action('wp_ajax_ga4_insights_get_final_report', array($this, 'get_final_report'));
        add_action('wp_ajax_nopriv_ga4_insights_get_final_report', array($this, 'get_final_report'));
    }

    /**
     * Register the stylesheets for the public-facing side of the site.
     *
     * @since    1.0.0
     */
    public function enqueue_styles() {
        // Enqueue plugin styles
        wp_enqueue_style(
            $this->plugin_name,
            plugin_dir_url(__FILE__) . 'css/ga4-insights-public.css',
            array(),
            $this->version,
            'all'
        );

        // Enqueue Dashicons for all users (including non-logged-in)
        if (!is_admin()) {
            wp_enqueue_style('dashicons');
        }
    }

    /**
     * Register the JavaScript for the public-facing side of the site.
     *
     * @since    1.0.0
     */
    public function enqueue_scripts() {
        wp_enqueue_script(
            $this->plugin_name,
            plugin_dir_url(__FILE__) . 'js/ga4-insights-public.js',
            array('jquery'),
            $this->version,
            false
        );

        // Enqueue AI traffic tracking script
        wp_enqueue_script(
            $this->plugin_name . '-ai-traffic',
            plugin_dir_url(__FILE__) . 'js/ga4-insights-ai-traffic.js',
            array(),
            $this->version,
            true // Load in footer to ensure gtag is available
        );

        wp_localize_script(
            $this->plugin_name,
            'ga4_insights_public',
            array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce($this->plugin_name),
                'google_client_id' => ga4_get_option('ga4_insights_google_client_id'),
                'upgrade_url' => ga4_get_option('ga4_insights_upgrade_page_url', ''),
                'messages' => array(
                    'consent_required' => __('Please provide consent to process analytics data.', 'ga4-insights-generator'),
                    'consent_enabled' => __('Analytics data processing enabled. Your preferences have been saved.', 'ga4-insights-generator'),
                    'consent_disabled' => __('Analytics data processing disabled. Your preferences have been saved.', 'ga4-insights-generator')
                )
            )
        );

        // Add subscribe form popup to footer
        add_action('wp_footer', function() {
            include plugin_dir_path(dirname(__FILE__)) . 'public/partials/ga4-insights-subscribe-form.php';
        });
    }

    /**
     * Register shortcode
     */
    public function register_shortcode() {
        add_shortcode('ga4_insights', array($this, 'render_frontend_form'));
    }

    /**
     * Render frontend form
     *
     * @param array $atts Shortcode attributes
     * @return string The form HTML
     */
    public function render_frontend_form($atts = array()) {
        // Parse attributes
        $atts = shortcode_atts(array(
            'days' => 30, // Default to 30 days
            'comparison' => 'false', // Default to no comparison
            'title' => '', // Add new title attribute with empty default
            'existing_user' => 'false', // Add new existing_user attribute
            'ai_traffic' => 'true', // Default to showing AI traffic
        ), $atts);

        // Validate days parameter
        $days = absint($atts['days']);
        if ($days < 1 || $days > 365) {
            $days = 30;
        }

        // Validate comparison parameter
        $comparison = filter_var($atts['comparison'], FILTER_VALIDATE_BOOLEAN);
        
        // Validate existing_user parameter
        $existing_user = filter_var($atts['existing_user'], FILTER_VALIDATE_BOOLEAN);
        
        // Validate ai_traffic parameter
        $ai_traffic = filter_var($atts['ai_traffic'], FILTER_VALIDATE_BOOLEAN);

        // Start output buffering
        ob_start();

        // Add title inside container if provided
        if (!empty($atts['title'])) {
            $title_html = '<h2 class="ga4-insights-title">' . esc_html($atts['title']) . '</h2>';
        } else {
            $title_html = '';
        }

        // Pass the existing_user parameter to the template
        $template_args = array(
            'existing_user' => $existing_user
        );

        // Include the main display template
        include plugin_dir_path(dirname(__FILE__)) . 'public/partials/ga4-insights-public-display.php';
        $html = ob_get_clean();

        // Add hidden inputs and title
        $inputs = sprintf(
            '<input type="hidden" id="ga4-insights-days" value="%d">
            <input type="hidden" id="ga4-insights-comparison" value="%s">
            <input type="hidden" id="ga4-insights-existing-user" value="%s">
            <input type="hidden" id="ga4-insights-ai-traffic" value="%s">',
            esc_attr($days),
            esc_attr($comparison ? 'true' : 'false'),
            esc_attr($existing_user ? 'true' : 'false'),
            esc_attr($ai_traffic ? 'true' : 'false')
        );

        // Insert title at the beginning of the container
        $html = str_replace('<div class="ga4-insights-container">', '<div class="ga4-insights-container">' . $title_html, $html);
        $html = str_replace('</div>', $inputs . '</div>', $html);

        // In the render_frontend_form method, after the form output, add a div for the logged-in email message
        $html = str_replace('</form>', '</form><div class="ga4-insights-logged-in-email" style="margin-top:10px;"></div>', $html);

        return $html;
    }

    /**
     * Process the form submission and generate report
     */
    public function process_form() {
        check_ajax_referer($this->plugin_name, 'nonce');

        $auth_code = isset($_POST['auth_code']) ? sanitize_text_field($_POST['auth_code']) : '';
        $property_id = isset($_POST['property_id']) ? sanitize_text_field($_POST['property_id']) : '';
        $property_name = isset($_POST['property_name']) ? sanitize_text_field($_POST['property_name']) : '';
        $days = isset($_POST['days']) ? absint($_POST['days']) : 30;
        $comparison = isset($_POST['comparison']) ? filter_var($_POST['comparison'], FILTER_VALIDATE_BOOLEAN) : false;
        
        if (empty($auth_code)) {
            wp_send_json_error('Authorization code is missing.');
        }

        // Exchange auth code for access token and get user info
        $google_auth = new Google_Auth();
        $auth_result = $google_auth->get_token_and_user_info($auth_code);
        
        if (is_wp_error($auth_result)) {
            wp_send_json_error($auth_result->get_error_message());
        }

        // Extract token data and user info
        $token_data = $auth_result['token_data'] ?? array();
        $user_info = $auth_result['user_info'] ?? array();
        
        if (empty($token_data) || empty($user_info)) {
            wp_send_json_error('Failed to get authentication data');
        }

        // Store user_email in session-based transient to prevent overwrites between users
        $session_key = 'ga4_insights_user_email_' . md5($user_info['email'] . '_' . $_SERVER['REMOTE_ADDR'] . '_' . $_SERVER['HTTP_USER_AGENT'] . '_' . microtime(true));
        set_transient($session_key, $user_info['email'], 3600); // Store for 1 hour
        error_log('GA4 Insights - Stored user_email in session: ' . $user_info['email'] . ' | Session key=' . $session_key);
        // Store token data in a session-keyed transient for this user/session
        if (!empty($session_key) && !empty($token_data)) {
            set_transient('ga4_token_' . $session_key, $token_data, 3600); // Store token for 1 hour
        }

        // Insert into user reports table with report_id and session_key
        global $wpdb;
        $user_email = sanitize_email($user_info['email']);
        $wpdb->insert(
            $wpdb->prefix . 'ga4_insights_user_reports',
            [
                'user_email' => $user_email,
                'report_id' => null,
                'session_key' => $session_key,
                'created_at' => current_time('mysql'),
            ],
            [
                '%s', '%d', '%s', '%s'
            ]
        );
        // Update status to Initiated
        $wpdb->update(
            $wpdb->prefix . 'ga4_insights_user_reports',
            array('status' => 'Initiated'),
            array('user_email' => $user_email, 'session_key' => $session_key)
        );
        error_log('GA4 Insights - Inserted user_email in process_form: ' . $user_email . ' | report_id: ' . var_export($wpdb->insert_id, true));
        error_log('GA4 Insights - Status set to Initiated for user_email: ' . $user_email . ' | session_key: ' . $session_key);
        error_log('GA4 Insights - About to call observation_of_report_generation for user_email: ' . $user_email . ' | session_key: ' . $session_key);
        // observation_of_report_generation($user_email, $session_key); // REMOVED
        if (!empty($wpdb->last_error)) {
            error_log('GA4 Insights - DB Error in process_form: ' . $wpdb->last_error);
        }

        wp_send_json_success(array(
            'user_info' => $user_info,
            'report_id' => null,
            'session_key' => $session_key
        ));
    }

    /**
     * Get GA4 properties for authenticated user
     */
    public function get_properties() {
        check_ajax_referer($this->plugin_name, 'nonce');

        $google_auth = new Google_Auth();
        $properties = $google_auth->get_ga4_properties();

        if (is_wp_error($properties)) {
            wp_send_json_error($properties->get_error_message());
        }

        wp_send_json_success(array(
            'properties' => $properties
        ));
    }

    /**
     * Handle the OAuth callback redirect
     */
    public function handle_oauth_callback() {
        try {
            $code = isset($_GET['code']) ? sanitize_text_field($_GET['code']) : '';
            if (empty($code)) {
                throw new \Exception('Authorization code is missing');
            }

            // Create the callback script
            $script = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>Google Auth Callback</title>
</head>
<body>
    <script>
        if (window.opener && !window.opener.closed) {
            window.opener.postMessage({
                type: 'ga4_oauth_callback',
                code: "{$code}"
            }, window.location.origin);
            setTimeout(function() {
                window.close();
            }, 100);
        }
    </script>
</body>
</html>
HTML;

            echo $script;
            exit;

        } catch (\Exception $e) {
            wp_die('Authentication Error: ' . esc_html($e->getMessage()));
        }
    }

    /**
     * Handle report generation for a selected property
     */
    public function handle_report_generation() {
        try {
            // Verify nonce first
            check_ajax_referer($this->plugin_name, 'nonce');

            // Validate required parameters
            $property_id = isset($_POST['property_id']) ? sanitize_text_field($_POST['property_id']) : '';
            $days = isset($_POST['days']) ? absint($_POST['days']) : 30;
            $user_email = isset($_POST['user_email']) ? sanitize_email($_POST['user_email']) : '';
            $session_key = isset($_POST['session_key']) ? sanitize_text_field($_POST['session_key']) : '';
            
            if (empty($property_id)) {
                wp_send_json_error([
                    'message' => 'Missing property ID',
                    'code' => 'missing_property'
                ]);
                return;
            }

            error_log('GA4 Insights - Report Generation Request: property_id=' . $property_id . ' | user_email=' . $user_email . ' | days=' . $days);

            // Use session-based storage to prevent overwrites between users
            $session_email = $session_key ? get_transient($session_key) : '';
            error_log('GA4 Insights - Report Generation: AJAX user_email=' . $user_email . ' | Session user_email=' . $session_email . ' | Session key=' . $session_key);
            
            if (empty($user_email) || empty($session_email) || $user_email !== $session_email) {
                error_log('GA4 Insights - User email mismatch or missing. Aborting report generation.');
                wp_send_json_error([
                    'message' => 'User email does not match the signed-in user or is missing.',
                    'code' => 'user_email_mismatch'
                ]);
                return;
            }

            // Retrieve token data for this session
            $token_data = get_transient('ga4_token_' . $session_key);
            if (empty($token_data) || empty($token_data['access_token'])) {
                error_log('GA4 Insights - No valid token found for session key: ' . $session_key);
                wp_send_json_error([
                    'message' => 'No valid Google token found for this session. Please sign in again.',
                    'code' => 'missing_token'
                ]);
                return;
            }
            $access_token = $token_data['access_token'];

            // Set status to 'In Progress'
            global $wpdb;
            error_log('GA4 Insights [DIAG] - Attempting to set status to In Progress for user_email: ' . $user_email . ' | session_key: ' . $session_key);
            $result_in_progress = $wpdb->update(
                $wpdb->prefix . 'ga4_insights_user_reports',
                array('status' => 'In Progress'),
                array('user_email' => $user_email, 'session_key' => $session_key)
            );
            error_log('GA4 Insights [DIAG] - $wpdb->update (In Progress) result: ' . var_export($result_in_progress, true));
            if (!empty($wpdb->last_error)) {
                error_log('GA4 Insights [DIAG] - $wpdb->last_error (In Progress): ' . $wpdb->last_error);
            }
            // Start observation
            observation_of_report_generation($user_email, $session_key, $property_id);
            error_log('GA4 Insights - observation_of_report_generation called for user_email: ' . $user_email . ' | session_key: ' . $session_key . ' | property_id: ' . $property_id);

            // Get GA4 data
            $ga4_insights = new \GA4_Insights\GA4_Insights();
            $ga4_data = $ga4_insights->get_ga4_data($access_token, $property_id, $days);
            
            if (is_wp_error($ga4_data)) {
                wp_send_json_error([
                    'message' => $ga4_data->get_error_message(),
                    'code' => 'ga4_data_error'
                ]);
                return;
            }

            // Generate report with async processing for frontend
            $report_generator = new \GA4_Insights\Report_Generator($access_token, $session_key);
            
            // Check if we should use async processing (for frontend requests)
            // Can be disabled by setting filter to false: add_filter('ga4_insights_use_async_processing', '__return_false');
            $use_async = apply_filters('ga4_insights_use_async_processing', true, $process_type);
            
            if ($use_async && $process_type === 'frontend_generation') {
                // Start async processing
                $async_result = $report_generator->generate_report_async(
                    $property_id,
                    $ga4_data,
                    null, // Comparison data optional
                    true, // Is frontend
                    $user_email,
                    '', // property_name will be determined in the function
                    'frontend_generation'
                );
                
                if (is_wp_error($async_result)) {
                    wp_send_json_error([
                        'message' => $async_result->get_error_message(),
                        'code' => 'async_generation_error'
                    ]);
                    return;
                }
                
                // Return process ID for frontend to poll
                wp_send_json_success([
                    'process_id' => $async_result['process_id'],
                    'status' => $async_result['status'],
                    'message' => 'Report generation started in background. Please wait...',
                    'async' => true
                ]);
                return;
            } else {
                // Use synchronous processing (for weekly reports or when async is disabled)
                $report_content = $report_generator->generate_report(
                    $property_id,
                    $ga4_data,
                    null, // Comparison data optional
                    true  // Is frontend
                );
            }

            if (is_wp_error($report_content)) {
                wp_send_json_error([
                    'message' => $report_content->get_error_message(),
                    'code' => 'report_generation_error'
                ]);
                return;
            }

            // Get property name for response ONLY from user_reports (no fallback)
            $property_name = $wpdb->get_var($wpdb->prepare(
                "SELECT property_name FROM {$wpdb->prefix}ga4_insights_user_reports WHERE session_key = %s LIMIT 1",
                $session_key
            ));

            // Mark observation as successful
            if (isset($GLOBALS['interrupted'])) {
                $GLOBALS['interrupted'] = false;
            }

            // Set status to 'Finished' only after all processing is complete and just before sending success
            error_log('GA4 Insights [DIAG] - Attempting to set status to Finished for user_email: ' . $user_email . ' | session_key: ' . $session_key);
            $result_finished = $wpdb->update(
                $wpdb->prefix . 'ga4_insights_user_reports',
                array('status' => 'Finished'),
                array('user_email' => $user_email, 'session_key' => $session_key)
            );
            error_log('GA4 Insights [DIAG] - $wpdb->update (Finished) result: ' . var_export($result_finished, true));
            if (!empty($wpdb->last_error)) {
                error_log('GA4 Insights [DIAG] - $wpdb->last_error (Finished): ' . $wpdb->last_error);
            }

            wp_send_json_success([
                'data' => $report_content,
                'property_name' => $property_name ?: ''
            ]);

        } catch (\Exception $e) {
            error_log('GA4 Insights - Error in handle_report_generation: ' . $e->getMessage());
            wp_send_json_error([
                'message' => 'An unexpected error occurred: ' . $e->getMessage(),
                'code' => 'unexpected_error'
            ]);
        }
    }

    /**
     * Clean report content for email
     * 
     * @param string $content The raw report content
     * @return string Cleaned content without CSS
     */
    private function clean_content_for_email($content) {
        // Current cleaning removes all classes which might affect the AI insights section
        $content = preg_replace('/\sclass="[^"]*"/', '', $content);
        $content = preg_replace('/\sstyle="[^"]*"/', '', $content);
        $content = preg_replace('/\s(id|data-\w+)="[^"]*"/', '', $content);
        return $content;
    }

    /**
     * Handle sharing report via email using Brevo
     */
    public function handle_share_report() {
        check_ajax_referer($this->plugin_name, 'nonce');

        $emails = json_decode(stripslashes($_POST['emails']));
        $report_content = wp_kses_post($_POST['report_content']);
        $property_name = sanitize_text_field($_POST['property_name'] ?? '');
        $user_email = sanitize_email($_POST['user_email'] ?? '');

        if (empty($report_content)) {
            wp_send_json_error(array('message' => __('Report content cannot be empty', 'ga4-insights-generator')));
            return;
        }

        $email_handler = new Email_Handler();
        $success_count = 0;
        $errors = [];
        $debug_errors = []; // GA4-DEBUG: real (unmasked) error messages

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
                $user_email // associated email
            );
            
            if (is_wp_error($result)) {
                $error_message = $result->get_error_message();
                $debug_errors[] = $error_message; // GA4-DEBUG: keep the real message

                // For frontend users, replace specific Brevo credits errors with generic message
                if (strpos($error_message, 'Could not check Brevo email credits') !== false ||
                    strpos($error_message, 'Brevo email not sent: No email credits available') !== false ||
                    strpos($error_message, 'Brevo email not sent: Your email credits are exhausted') !== false) {
                    $errors[] = __('Please try again after some time.', 'ga4-insights-generator');
                    // Log the actual error for debugging
                    error_log('GA4 Insights - Frontend share report error (masked): ' . $error_message);
                } else {
                    $errors[] = $error_message;
                }
            } else {
                $success_count++;
            }
        }

        if ($success_count > 0) {
            $message = sprintf(__('Successfully sent report to %d recipient(s)', 'ga4-insights-generator'), $success_count);
            if (!empty($errors)) {
                $message .= '. ' . __('Some emails failed: ', 'ga4-insights-generator') . implode(', ', $errors);
            }
            wp_send_json_success(array('message' => $message));
        } else {
            wp_send_json_error(array(
                'message' => __('Failed to send report: ', 'ga4-insights-generator') . implode(', ', $errors),
                'debug'   => array( // GA4-DEBUG: remove this block after debugging
                    'real_errors' => $debug_errors,
                    'brevo'       => \GA4_Insights\Brevo::$last_debug,
                ),
            ));
        }
    }

    /**
     * Handle subscription form submission
     */
    public function handle_subscribe() {
        check_ajax_referer('ga4_insights_subscribe', 'ga4_insights_subscribe_nonce');

        try {
            $user_email = sanitize_email($_POST['user_email']);
            $property_name = sanitize_text_field($_POST['property_name']);
            $subscriber_email = sanitize_email($_POST['subscriber_email']);
            $name = sanitize_text_field($_POST['name']);
            $designation = sanitize_text_field($_POST['designation']);
            $website_type = sanitize_text_field($_POST['website_type']);

            if (empty($name) || empty($subscriber_email) || empty($designation) || empty($website_type)) {
                wp_send_json_error([
                    'message' => __('Please fill in all required fields.', 'ga4-insights-generator')
                ]);
                return;
            }

            // Generate subscriber_id using && separator
            $subscriber_parts = explode('@', $subscriber_email);
            $user_parts = explode('@', $user_email);
            if (count($subscriber_parts) === 2 && count($user_parts) === 2) {
                $formatted_property = strtolower(preg_replace('/[^a-z0-9]/i', '_', $property_name));
                $subscriber_id = $subscriber_parts[0] . '&&' . $formatted_property . '&&' . $user_email;
            } else {
                $subscriber_id = $subscriber_email;
            }

            global $wpdb;

            // Get paid status
            $paid_status = $wpdb->get_var($wpdb->prepare(
                "SELECT paid FROM {$wpdb->prefix}ga4_insights_auth_details 
                WHERE user_email = %s AND property_name = %s 
                ORDER BY updated_at DESC LIMIT 1",
                $user_email,
                $property_name
            ));

            // Initialize Brevo handler
            $brevo = new \GA4_Insights\Brevo();

            // Prepare Brevo contact attributes
            $brevo_attributes = array(
                'NAME' => $name,
                'DESIGNATION' => $designation,
                'PROPERTY_NAME' => $property_name,
                'USER_EMAIL' => $user_email,
                'SUBSCRIBER_EMAIL' => $subscriber_email,
                'SUBSCRIBER_ID' => $subscriber_id,
                'PAID' => $paid_status === 'Yes' ? 'Yes' : 'No',
                'TOOL' => 'GA4 Insights Generator',
                'REPORT_COUNT' => 0,
                'WEBSITE_TYPE' => $website_type
            );

            // Create or update contact in Brevo with multiple GA4 account support
            $brevo_result = $brevo->create_or_update_contact($subscriber_email, $brevo_attributes);

            if (is_wp_error($brevo_result)) {
                wp_send_json_error([
                    'message' => __('Failed to update contact in Brevo', 'ga4-insights-generator'),
                    'debug'   => array( // GA4-DEBUG: remove this block after debugging
                        'real_error' => $brevo_result->get_error_message(),
                        'brevo'      => \GA4_Insights\Brevo::$last_debug,
                    ),
                ]);
                return;
            }

            // Update local database
            $this->update_local_subscription($subscriber_email, $subscriber_id, $name, $designation, $user_email, $property_name, $website_type);

            // Trigger hook for Brevo integration
            $subscription_data = array(
                'user_email' => $user_email,
                'property_name' => $property_name,
                'name' => $name,
                'subscriber' => 'Yes',
                'subscriber_id' => $subscriber_id,
                'subscriber_email' => $subscriber_email
            );
            do_action('ga4_insights_subscription_updated', $subscription_data);

            wp_send_json_success([
                'message' => __('Successfully subscribed for weekly updates!', 'ga4-insights-generator'),
                'updated' => false
            ]);

        } catch (\Exception $e) {
            wp_send_json_error([
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Update local subscription database
     */
    private function update_local_subscription($subscriber_email, $subscriber_id, $name, $designation, $user_email, $property_name, $website_type) {
        global $wpdb;
        
        // Check if subscription exists
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}ga4_insights_subscribers_for_weekly_updates 
            WHERE subscriber_email = %s AND property_name = %s",
            $subscriber_email,
            $property_name
        ));

        if ($existing) {
            // Update existing subscription
            $wpdb->update(
                $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates',
                array(
                    'name' => $name,
                    'subscriber_id' => $subscriber_id,
                    'designation' => $designation,
                    'website_type' => $website_type
                ),
                array('id' => $existing->id)
            );
        } else {
            // Create new subscription
            $wpdb->insert(
                $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates',
                array(
                    'name' => $name,
                    'subscriber_email' => $subscriber_email,
                    'subscriber_id' => $subscriber_id,
                    'designation' => $designation,
                    'user_email' => $user_email,
                    'property_name' => $property_name,
                    'website_type' => $website_type,
                    'created_at' => current_time('mysql'),
                    'reports_sent' => 0
                ),
                array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d')
            );
        }

        // Update auth details
        $update_result = $wpdb->update(
            $wpdb->prefix . 'ga4_insights_auth_details',
            array(
                'subscriber' => 'Yes',
                'subscriber_email' => $subscriber_email,
                'subscriber_id' => $subscriber_id,
                'website_type' => $website_type
            ),
            array(
                'user_email' => $user_email,
                'property_name' => $property_name
            )
        );
        
        // Trigger hook for Brevo integration if update was successful
        if ($update_result !== false) {
            $subscription_data = array(
                'user_email' => $user_email,
                'property_name' => $property_name,
                'name' => $name,
                'subscriber' => 'Yes',
                'subscriber_id' => $subscriber_id,
                'subscriber_email' => $subscriber_email
            );
            do_action('ga4_insights_update_local_subscription_after', $subscription_data);
        }
    }

    public function ga4_insights_shortcode($atts) {
        $atts = shortcode_atts(array(
            'days' => '30',
            'comparison' => 'true',
            'title' => ''
        ), $atts);

        ob_start();
        ?>
        <div class="ga4-insights-container">
            <?php if (!empty($atts['title'])): ?>
                <h2 class="ga4-insights-title"><?php echo esc_html($atts['title']); ?></h2>
            <?php endif; ?>
            <!-- Rest of the content -->
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Get saved GA4 accounts from the database
     */
    public function get_saved_accounts() {
        check_ajax_referer($this->plugin_name, 'nonce');

        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_auth_details';
        
        $accounts = $wpdb->get_results(
            "SELECT DISTINCT user_email, property_id, property_name, access_token, refresh_token 
            FROM {$table_name} 
            ORDER BY user_email ASC",
            ARRAY_A
        );

        if ($accounts) {
            wp_send_json_success(array('accounts' => $accounts));
        } else {
            wp_send_json_success(array('accounts' => array()));
        }
    }

    /**
     * Get property details from database
     */
    public function get_property_details() {
        check_ajax_referer($this->plugin_name, 'nonce');
        
        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        
        if (empty($email)) {
            wp_send_json_error('Email is required');
            return;
        }
        
        global $wpdb;
        $property_details = $wpdb->get_row($wpdb->prepare(
            "SELECT property_name, property_id 
            FROM {$wpdb->prefix}ga4_insights_auth_details 
            WHERE user_email = %s 
            ORDER BY updated_at DESC 
            LIMIT 1",
            $email
        ));
        
        if ($property_details) {
            wp_send_json_success(array(
                'property_name' => $property_details->property_name,
                'property_id' => $property_details->property_id
            ));
        } else {
            wp_send_json_error('Property details not found');
        }
    }
    
    /**
     * Check the status of a background process
     */
    public function check_process_status() {
        check_ajax_referer($this->plugin_name, 'nonce');
        
        $process_id = sanitize_text_field($_POST['process_id'] ?? '');
        
        if (empty($process_id)) {
            wp_send_json_error('Missing process ID');
            return;
        }
        
        $process_data = get_transient($process_id);
        
        if (!$process_data) {
            wp_send_json_error('Process not found or expired');
            return;
        }
        
        wp_send_json_success(array(
            'status' => $process_data['status'],
            'progress' => $this->get_progress_percentage($process_data),
            'message' => $this->get_status_message($process_data),
            'error' => $process_data['error'] ?? null
        ));
    }
    
    /**
     * Get the final report when processing is complete
     */
    public function get_final_report() {
        check_ajax_referer($this->plugin_name, 'nonce');
        
        $process_id = sanitize_text_field($_POST['process_id'] ?? '');
        
        if (empty($process_id)) {
            wp_send_json_error('Missing process ID');
            return;
        }
        
        $process_data = get_transient($process_id);
        
        if (!$process_data) {
            wp_send_json_error('Process not found or expired');
            return;
        }
        
        if ($process_data['status'] !== 'completed') {
            wp_send_json_error('Process not completed yet');
            return;
        }
        
        // Generate the final report HTML
        $report_generator = new \GA4_Insights\Report_Generator('', $process_data['session_key']);
        $report_html = $report_generator->get_report_with_ai_insights($process_id);
        
        if (is_wp_error($report_html)) {
            wp_send_json_error($report_html->get_error_message());
            return;
        }
        
        wp_send_json_success(array(
            'report_html' => $report_html,
            'status' => 'completed'
        ));
    }
    
    /**
     * Get progress percentage based on process status
     */
    private function get_progress_percentage($process_data) {
        switch ($process_data['status']) {
            case 'queued':
                return 10;
            case 'processing':
                return 50;
            case 'completed':
                return 100;
            case 'failed':
                return 0;
            default:
                return 0;
        }
    }
    
    /**
     * Get status message based on process status
     */
    private function get_status_message($process_data) {
        switch ($process_data['status']) {
            case 'queued':
                return 'Report generation queued. Please wait...';
            case 'processing':
                return 'Generating AI insights. This may take up to 2 minutes...';
            case 'completed':
                return 'Report generation completed successfully!';
            case 'failed':
                return 'Report generation failed. Please try again.';
            default:
                return 'Unknown status';
        }
    }
} 

if (!function_exists('observation_of_report_generation')) {
function observation_of_report_generation($user_email, $session_key, $property_id = '') {
    global $wpdb;
    error_log('GA4 Insights - [OBSERVATION] observation_of_report_generation called');
    error_log('GA4 Insights - [OBSERVATION] Parameters:');
    error_log('GA4 Insights - [OBSERVATION] - user_email: ' . $user_email);
    error_log('GA4 Insights - [OBSERVATION] - session_key: ' . $session_key);
    error_log('GA4 Insights - [OBSERVATION] - property_id: ' . $property_id);
    
    $GLOBALS['interrupted'] = true;
    register_shutdown_function(function() use ($user_email, $session_key, $property_id, $wpdb) {
        if (!empty($GLOBALS['interrupted'])) {
            error_log('GA4 Insights - [OBSERVATION] Report generation interrupted, updating user_reports status');
            
            $wpdb->update(
                $wpdb->prefix . 'ga4_insights_user_reports',
                array('status' => 'interrupted', 'remark' => 'Report generation interrupted (user refresh, navigation, or server issue)'),
                array('user_email' => $user_email, 'session_key' => $session_key)
            );
            error_log('GA4 Insights - [OBSERVATION] Updated user_reports status to interrupted for user_email: ' . $user_email . ' | session_key: ' . $session_key);
            
            // Try to get property_name from user_reports table first, then fallback to auth_details
            $property_name = '';
            error_log('GA4 Insights - [OBSERVATION] Starting property_name retrieval for interrupted report generation');
            
            if (!empty($session_key)) {
                error_log('GA4 Insights - [OBSERVATION] Session key available, attempting to retrieve property_name from user_reports table');
                
                // First try to get from user_reports table
                $user_report_data = $wpdb->get_row($wpdb->prepare(
                    "SELECT property_name FROM {$wpdb->prefix}ga4_insights_user_reports 
                    WHERE session_key = %s ORDER BY created_at DESC LIMIT 1",
                    $session_key
                ));
                
                if ($user_report_data && !empty($user_report_data->property_name)) {
                    $property_name = $user_report_data->property_name;
                    error_log('GA4 Insights - [OBSERVATION] Retrieved property_name from user_reports table: ' . $property_name);
                } else {
                    error_log('GA4 Insights - [OBSERVATION] No property_name found in user_reports table for session_key: ' . $session_key);
                    
                    if (!empty($property_id)) {
                        error_log('GA4 Insights - [OBSERVATION] Attempting fallback to auth_details table using property_id: ' . $property_id);
                        
                        // Fallback to auth_details table
                        $property_name = $wpdb->get_var($wpdb->prepare(
                            "SELECT property_name FROM {$wpdb->prefix}ga4_insights_auth_details WHERE property_id = %s ORDER BY updated_at DESC LIMIT 1",
                            $property_id
                        ));
                        
                        if ($property_name) {
                            error_log('GA4 Insights - [OBSERVATION] Retrieved property_name from auth_details table: ' . $property_name);
                        } else {
                            error_log('GA4 Insights - [OBSERVATION] No property_name found in auth_details table for property_id: ' . $property_id);
                        }
                    } else {
                        error_log('GA4 Insights - [OBSERVATION] No property_id available for fallback lookup');
                    }
                }
            } else {
                error_log('GA4 Insights - [OBSERVATION] No session_key available for property_name retrieval');
            }
            
            error_log('GA4 Insights - [OBSERVATION] Final property_name for admin notification: ' . $property_name);
            error_log('GA4 Insights - [OBSERVATION] Sending admin notification for interrupted report generation');
            
            $email_handler = new \GA4_Insights\Email_Handler();
            $notification_result = $email_handler->send_admin_notification(
                $user_email,
                $property_name,
                'Frontend Report Generation Interrupted',
                'Report generation was interrupted (user refresh, navigation, or server issue)',
                'frontend_generation',
                $session_key // Pass session_key for enhanced data retrieval
            );
            
            if (is_wp_error($notification_result)) {
                error_log('GA4 Insights - [OBSERVATION] Admin notification failed: ' . $notification_result->get_error_message());
            } else {
                error_log('GA4 Insights - [OBSERVATION] Admin notification sent successfully for interrupted report generation');
            }
        } else {
            error_log('GA4 Insights - [OBSERVATION] Report generation completed successfully, no interruption detected');
        }
    });
    // When report generation completes successfully, set $GLOBALS['interrupted'] = false;
    // This should be done at the end of the report generation process.
}
} 