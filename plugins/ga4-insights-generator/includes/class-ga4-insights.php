<?php
/**
 * The core plugin class.
 *
 * @since      1.0.0
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

namespace GA4_Insights;

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

define('GA4_INSIGHTS_INACTIVITY_TIMEOUT', 150); // 150 seconds

class GA4_Insights {

    /**
     * The loader that's responsible for maintaining and registering all hooks that power
     * the plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var      GA4_Insights_Loader    $loader    Maintains and registers all hooks for the plugin.
     */
    protected $loader;

    /**
     * The unique identifier of this plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var      string    $plugin_name    The string used to uniquely identify this plugin.
     */
    protected $plugin_name;

    /**
     * The current version of the plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var      string    $version    The current version of the plugin.
     */
    protected $version;

    /**
     * The Google Auth instance.
     *
     * @since    1.0.0
     * @access   protected
     * @var      Google_Auth    $google_auth    Handles Google authentication.
     */
    protected $google_auth;

    private $encryption;

    /**
     * Define the core functionality of the plugin.
     *
     * @since    1.0.0
     */
    public function __construct() {
        if (defined('GA4_INSIGHTS_VERSION')) {
            $this->version = GA4_INSIGHTS_VERSION;
        } else {
            $this->version = '1.0.0';
        }
        $this->plugin_name = 'ga4-insights-generator';

        $this->load_dependencies();
        $this->set_locale();
        $this->define_admin_hooks();
        $this->define_public_hooks();
        $this->define_ajax_hooks();

        $this->encryption = new Encryption();

        // Add cookie consent plugin integrations
        add_filter('ga4_insights_has_cookie_consent', array($this, 'check_cookie_consent_plugins'));
        add_filter('ga4_insights_verify_consent', array($this, 'verify_cookie_consent'));

        // Register activation hook
        register_activation_hook(__FILE__, array($this, 'activate'));

        // Add AJAX handlers
        add_action('wp_ajax_ga4_insights_check_active_user', array($this, 'check_active_user_status'));
        add_action('wp_ajax_nopriv_ga4_insights_check_active_user', array($this, 'check_active_user_status'));

        add_action('ga4_insights_inactivity_cleanup_event', [__CLASS__, 'maybe_cleanup_signups']);
        self::schedule_inactivity_cleanup();
    }

    /**
     * Plugin activation hook
     */
    public function activate() {
        // Create or update database tables
        $this->create_database_tables();
        
        // Update schema for existing tables
        $this->update_database_schema();
    }

    /**
     * Create necessary database tables
     */
    private function create_database_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        // Create ga4_insights_subscribers_for_weekly_updates table if it doesn't exist
        $table_name = $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates';
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            email varchar(100) NOT NULL,
            subscriber_email varchar(100) NOT NULL,
            designation varchar(100) NOT NULL,
            user_email varchar(100) NOT NULL,
            property_name varchar(100) NOT NULL,
            reports_sent int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * Update database schema to add subscriber_email and website_type columns
     */
    private function update_database_schema() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates';

        // Check if table exists
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            return; // Table doesn't exist yet
        }

        // Check if subscriber_email column exists
        $column_exists = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME 
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'subscriber_email'",
            DB_NAME,
            $table_name
        ));

        // Add column if it doesn't exist
        if (empty($column_exists)) {
            $wpdb->query("ALTER TABLE $table_name 
                         ADD COLUMN subscriber_email varchar(100) NOT NULL 
                         AFTER email");
            
            // Update existing records to copy email to subscriber_email
            $wpdb->query("UPDATE $table_name 
                         SET subscriber_email = email 
                         WHERE subscriber_email = '' OR subscriber_email IS NULL");
            
            // Log the schema update
            error_log('GA4 Insights - Added subscriber_email column to ' . $table_name);
        }

        // Check if website_type column exists
        $website_type_exists = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME 
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'website_type'",
            DB_NAME,
            $table_name
        ));

        // Add website_type column if it doesn't exist
        if (empty($website_type_exists)) {
            $wpdb->query("ALTER TABLE $table_name ADD COLUMN website_type varchar(50) DEFAULT 'unknown'");
            error_log('GA4 Insights - Added website_type column to ' . $table_name);
        }
        
        // Update auth_details table schema
        $this->update_auth_details_schema();
    }

    /**
     * Update auth_details table schema to add missing columns
     */
    private function update_auth_details_schema() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_auth_details';

        // Check if table exists
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            return; // Table doesn't exist yet
        }

        // Check if domain_name column exists
        $domain_name_exists = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME 
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'domain_name'",
            DB_NAME,
            $table_name
        ));

        // Add domain_name column if it doesn't exist
        if (empty($domain_name_exists)) {
            $wpdb->query("ALTER TABLE $table_name ADD COLUMN domain_name varchar(255) DEFAULT NULL");
            error_log('GA4 Insights - Added domain_name column to ' . $table_name);
        }

        // Check if website_type column exists
        $website_type_exists = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME 
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'website_type'",
            DB_NAME,
            $table_name
        ));

        // Add website_type column if it doesn't exist
        if (empty($website_type_exists)) {
            $wpdb->query("ALTER TABLE $table_name ADD COLUMN website_type varchar(50) DEFAULT 'unknown'");
            error_log('GA4 Insights - Added website_type column to ' . $table_name);
        }

        // Check if website_type_confidence column exists
        $website_type_confidence_exists = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME 
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'website_type_confidence'",
            DB_NAME,
            $table_name
        ));

        // Add website_type_confidence column if it doesn't exist
        if (empty($website_type_confidence_exists)) {
            $wpdb->query("ALTER TABLE $table_name ADD COLUMN website_type_confidence int(3) DEFAULT NULL");
            error_log('GA4 Insights - Added website_type_confidence column to ' . $table_name);
        }

        // Check if website_type_detected_at column exists
        $website_type_detected_at_exists = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME 
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'website_type_detected_at'",
            DB_NAME,
            $table_name
        ));

        // Add website_type_detected_at column if it doesn't exist
        if (empty($website_type_detected_at_exists)) {
            $wpdb->query("ALTER TABLE $table_name ADD COLUMN website_type_detected_at datetime DEFAULT NULL");
            error_log('GA4 Insights - Added website_type_detected_at column to ' . $table_name);
        }

        // Check if website_type_indicators column exists
        $website_type_indicators_exists = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME 
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'website_type_indicators'",
            DB_NAME,
            $table_name
        ));

        // Add website_type_indicators column if it doesn't exist
        if (empty($website_type_indicators_exists)) {
            $wpdb->query("ALTER TABLE $table_name ADD COLUMN website_type_indicators text DEFAULT NULL");
            error_log('GA4 Insights - Added website_type_indicators column to ' . $table_name);
        }
    }

    /**
     * Load the required dependencies for this plugin.
     *
     * @since    1.0.0
     * @access   private
     */
    private function load_dependencies() {
        require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-loader.php';
        require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-i18n.php';
        require_once GA4_INSIGHTS_PLUGIN_DIR . 'admin/class-ga4-insights-admin.php';
        require_once GA4_INSIGHTS_PLUGIN_DIR . 'public/class-ga4-insights-public.php';
        require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-google-auth.php';
        require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-openai.php';
        require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-report-generator.php';
        require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-brevo.php';
        require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-ga4-insights-url-helper.php';
        
        // Website type detection classes
        require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-website-type-detector.php';
        require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-html-analyzer.php';
        require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-content-classifier.php';

        $this->loader = new Loader();
    }

    /**
     * Define the locale for this plugin for internationalization.
     *
     * @since    1.0.0
     * @access   private
     */
    private function set_locale() {
        $plugin_i18n = new I18n();
        $this->loader->add_action('plugins_loaded', $plugin_i18n, 'load_plugin_textdomain');
    }

    /**
     * Register all of the hooks related to the admin area functionality
     * of the plugin.
     *
     * @since    1.0.0
     * @access   private
     */
    private function define_admin_hooks() {
        $plugin_admin = new Admin($this->get_plugin_name(), $this->get_version());

        $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_styles');
        $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts');
        $this->loader->add_action('admin_menu', $plugin_admin, 'add_plugin_admin_menu');
        $this->loader->add_action('admin_menu', $this, 'add_verification_page');
        $this->loader->add_action('admin_init', $plugin_admin, 'register_settings');
    }

    /**
     * Register all of the hooks related to the public-facing functionality
     * of the plugin.
     *
     * @since    1.0.0
     * @access   private
     */
    private function define_public_hooks() {
        $plugin_public = new Frontend($this->get_plugin_name(), $this->get_version());

        $this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_styles');
        $this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_scripts');
        $this->loader->add_action('init', $plugin_public, 'register_shortcode');
    }

    /**
     * Register AJAX hooks
     */
    private function define_ajax_hooks() {
        $this->google_auth = new Google_Auth();
        
        // Add AJAX handlers for both logged-in and non-logged-in users
        add_action('wp_ajax_ga4_insights_auth_callback', array($this, 'handle_auth_callback'));
        add_action('wp_ajax_nopriv_ga4_insights_auth_callback', array($this, 'handle_auth_callback'));
        
        add_action('wp_ajax_ga4_insights_process_form', array($this, 'handle_auth_callback'));
        add_action('wp_ajax_nopriv_ga4_insights_process_form', array($this, 'handle_auth_callback'));
        
        add_action('wp_ajax_ga4_insights_get_properties', array($this, 'handle_get_properties'));
        add_action('wp_ajax_nopriv_ga4_insights_get_properties', array($this, 'handle_get_properties'));
        
        add_action('wp_ajax_ga4_insights_generate_report', array($this, 'handle_report_generation'));
        add_action('wp_ajax_nopriv_ga4_insights_generate_report', array($this, 'handle_report_generation'));

        // Add Google sign-up tracking handlers
        // add_action('wp_ajax_ga4_insights_track_signup', array($this, 'handle_track_signup'));
        // add_action('wp_ajax_nopriv_ga4_insights_track_signup', array($this, 'handle_track_signup'));
        
        add_action('wp_ajax_ga4_insights_check_signin_status', array($this, 'handle_check_signin_status'));
        add_action('wp_ajax_nopriv_ga4_insights_check_signin_status', array($this, 'handle_check_signin_status'));

        // Add real-time status checking for button control
        add_action('wp_ajax_ga4_insights_check_realtime_status', array($this, 'handle_check_realtime_status'));
        add_action('wp_ajax_nopriv_ga4_insights_check_realtime_status', array($this, 'handle_check_realtime_status'));

        // Add sign-out handler
        add_action('wp_ajax_ga4_insights_handle_signout', array($this, 'handle_signout'));
        add_action('wp_ajax_nopriv_ga4_insights_handle_signout', array($this, 'handle_signout'));

        // Add subscription form handler
        $plugin_public = new Frontend($this->get_plugin_name(), $this->get_version());
        add_action('wp_ajax_ga4_insights_subscribe', array($plugin_public, 'handle_subscribe'));
        add_action('wp_ajax_nopriv_ga4_insights_subscribe', array($plugin_public, 'handle_subscribe'));

        // Add cron hook for deleting signup records
        add_action('ga4_insights_delete_signup_record', array($this, 'delete_signup_record'));
    }

    /**
     * Run the loader to execute all of the hooks with WordPress.
     *
     * @since    1.0.0
     */
    public function run() {
        // Update database schema for existing installations
        $this->update_database_schema();
        
        // Ensure auth_details table has all required columns
        $this->update_auth_details_schema();
        
        $this->loader->run();
        $this->define_ajax_hooks();
    }

    /**
     * The name of the plugin used to uniquely identify it within the context of
     * WordPress and to define internationalization functionality.
     *
     * @since     1.0.0
     * @return    string    The name of the plugin.
     */
    public function get_plugin_name() {
        return $this->plugin_name;
    }

    /**
     * The reference to the class that orchestrates the hooks with the plugin.
     *
     * @since     1.0.0
     * @return    GA4_Insights_Loader    Orchestrates the hooks of the plugin.
     */
    public function get_loader() {
        return $this->loader;
    }

    /**
     * Retrieve the version number of the plugin.
     *
     * @since     1.0.0
     * @return    string    The version number of the plugin.
     */
    public function get_version() {
        return $this->version;
    }

    /**
     * Handle the OAuth callback and return GA4 properties
     */
    public function handle_auth_callback() {
        // Basic security headers
        nocache_headers();
        header('X-Content-Type-Options: nosniff');
        
        // Verify AJAX request
        if (!wp_doing_ajax()) {
            wp_send_json_error(array(
                'message' => 'Invalid request method',
                'code' => 'invalid_request'
            ));
            return;
        }

        // Simple header check
        if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || 
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
            wp_send_json_error(array(
                'message' => 'Invalid request headers',
                'code' => 'invalid_headers'
            ));
            return;
        }

        // Verify nonce
        check_ajax_referer($this->plugin_name, 'nonce');
        
        // Verify consent before processing
        if (!$this->verify_consent()) {
            wp_send_json_error(array(
                'message' => __('Consent is required to process analytics data.', 'ga4-insights-generator'),
                'code' => 'consent_required'
            ));
            return;
        }

        $auth_code = isset($_POST['auth_code']) ? sanitize_text_field($_POST['auth_code']) : '';
        
        if (empty($auth_code)) {
            wp_send_json_error(array(
                'message' => 'Missing authorization code',
                'code' => 'missing_code'
            ));
            return;
        }

        try {
            // Add rate limiting
            if ($this->is_rate_limited()) {
                wp_send_json_error(array(
                    'message' => 'Too many requests. Please try again later.',
                    'code' => 'rate_limited'
                ));
                return;
            }

            // Exchange code for token and get user info
            $result = $this->google_auth->get_token_and_user_info($auth_code);
            
            if (is_wp_error($result)) {
                wp_send_json_error(array(
                    'message' => $result->get_error_message(),
                    'code' => 'auth_error'
                ));
                return;
            }

            // Store user_email in user reports table before fetching properties
            if (!empty($result['user_info']['email'])) {
                global $wpdb;
                $user_email = sanitize_email($result['user_info']['email']);
                error_log('GA4 Insights - Attempting to insert user_email: ' . $user_email);
                $session_key = 'ga4_insights_user_email_' . md5($user_email . '_' . $_SERVER['REMOTE_ADDR'] . $_SERVER['HTTP_USER_AGENT']);
                $insert_result = $wpdb->insert(
                    $wpdb->prefix . 'ga4_insights_user_reports',
                    [
                        'user_email' => $user_email,
                        'session_key' => $session_key,
                        'created_at' => current_time('mysql'),
                    ],
                    [
                        '%s', '%s', '%s'
                    ]
                );
                error_log('GA4 Insights - Insert result: ' . var_export($insert_result, true));
                if (!empty($wpdb->last_error)) {
                    error_log('GA4 Insights - DB Error: ' . $wpdb->last_error);
                }
            }

            // Get GA4 properties
            $properties = $this->google_auth->get_ga4_properties();
            
            if (is_wp_error($properties)) {
                wp_send_json_error(array(
                    'message' => $properties->get_error_message(),
                    'code' => 'properties_error'
                ));
                return;
            }

            wp_send_json_success(array(
                'user' => $result['user_info'],
                'properties' => $properties
            ));

        } catch (\Exception $e) {
            error_log('GA4 Insights - Auth Callback Error: ' . $e->getMessage());
            wp_send_json_error(array(
                'message' => 'Authentication failed: ' . $e->getMessage(),
                'code' => 'system_error'
            ));
        }
    }

    /**
     * Check if the request is rate limited
     */
    private function is_rate_limited() {
        // No rate limiting - always return false
        return false;
    }

    /**
     * Check if user has exceeded report generation limit
     * 
     * @param string $user_email The user's email
     * @param string $property_id The GA4 property ID
     * @return bool|WP_Error True if limit not exceeded, WP_Error with message if exceeded
     */
    private function check_report_limit($user_email, $property_id, $session_key = null) {
        global $wpdb;
        $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
        
        // Get user data including property name and check subscription status
        $user_data = $wpdb->get_row($wpdb->prepare(
            "SELECT ad.report_count, ad.paid, ad.property_name,
            EXISTS(SELECT 1 FROM {$wpdb->prefix}ga4_insights_subscribers_for_weekly_updates sw 
                   WHERE sw.user_email = ad.user_email 
                   AND sw.property_name = ad.property_name) as is_subscribed
            FROM {$auth_table} ad
            WHERE ad.user_email = %s AND ad.property_id = %s",
            $user_email,
            $property_id
        ));

        // Immediately sync property_name to user_reports if available
        if ($user_data && !empty($user_data->property_name)) {
            $this->sync_property_name_to_user_reports($user_email, $property_id, $user_data->property_name, $session_key);
        }

        if (!$user_data) {
            return true;
        }

        // Change limit from 4 to 1
        if ($user_data->report_count >= 1) {
            $is_paid = $user_data->paid === 'Yes';
            $is_subscribed = (bool)$user_data->is_subscribed;
            
            if ($is_paid) {
                return new \WP_Error(
                    'paid_limit_reached',
                    __('You have reached the report generation limit. Please wait for your next weekly update or for support please <a href="https://thrivemattic.com/contact/" target="_blank">contact us</a>.', 'ga4-insights-generator')
                );
            } else {
                // Only show subscription message if not already subscribed
                if (!$is_subscribed) {
                    return new \WP_Error(
                        'free_limit_reached',
                        __('You have reached the free report limit. Get free weekly updates delivered to your inbox.', 'ga4-insights-generator'),
                        array(
                            'user_email' => $user_email,
                            'property_name' => $user_data->property_name
                        )
                    );
                } else {
                    // Get existing subscriber email
                    $subscriber_email = $wpdb->get_var($wpdb->prepare(
                        "SELECT subscriber_email FROM {$wpdb->prefix}ga4_insights_subscribers_for_weekly_updates 
                        WHERE user_email = %s AND property_name = %s 
                        LIMIT 1",
                        $user_email,
                        $user_data->property_name
                    ));

                    return new \WP_Error(
                        'free_limit_reached_subscribed',
                        sprintf(
                            __('You have reached the report generation limit. To update your subscriber email (%s), please <br><a href="https://thrivemattic.com/contact/" target="_blank">contact us</a>.', 'ga4-insights-generator'),
                            esc_html($subscriber_email)
                        ),
                        array(
                            'user_email' => $user_email,
                            'property_name' => $user_data->property_name,
                            'current_subscriber_email' => $subscriber_email
                        )
                    );
                }
            }
        }

        return true;
    }

    /**
     * Handle report generation for a selected property
     */
    public function handle_report_generation() {
        check_ajax_referer($this->plugin_name, 'nonce');
        // Check if single report mode is enabled
        $single_report_mode = ga4_get_option('ga4_insights_single_report_mode', true);
        if ($single_report_mode) {
            // Check for concurrent generations
            $active_count = $this->check_concurrent_generation();
            if ($active_count > 0) {
                wp_send_json([
                    'success' => true,
                    'concurrent' => true,
                    'message' => sprintf(
                        __('There are currently %d report(s) being generated. Your report will be processed shortly.', 'ga4-insights-generator'),
                        $active_count
                    )
                ]);
                return;
            }
        }

        // Set this report as active
        global $wpdb;
        
        // First, clean up any stale entries
        $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->prefix}ga4_insights_reports 
            SET active_generation = 0 
            WHERE status = 'completed' 
            OR generation_started_at < %s",
            date('Y-m-d H:i:s', strtotime('-1 minute'))
        ));

        // Insert new report entry
        $wpdb->insert(
            $wpdb->prefix . 'ga4_insights_reports',
            [
                'active_generation' => 1,
                'generation_started_at' => current_time('mysql'),
                'status' => 'pending',
                'user_email' => isset($_POST['user_email']) ? sanitize_email($_POST['user_email']) : '',
                'report_data' => '{}' // Initialize with empty JSON
            ],
            ['%d', '%s', '%s', '%s', '%s']
        );
        $report_id = $wpdb->insert_id;

        // Verify reports table exists
        if (!$this->verify_reports_table()) {
            wp_send_json_error('Database table not available');
            return;
        }

        $property_id = isset($_POST['property_id']) ? sanitize_text_field($_POST['property_id']) : '';
        $property_name = isset($_POST['property_name']) ? sanitize_text_field($_POST['property_name']) : '';
        $days = isset($_POST['days']) ? absint($_POST['days']) : 30;
        $comparison = isset($_POST['comparison']) ? filter_var($_POST['comparison'], FILTER_VALIDATE_BOOLEAN) : false;
        $ai_traffic = isset($_POST['ai_traffic']) ? filter_var($_POST['ai_traffic'], FILTER_VALIDATE_BOOLEAN) : true; // Default to true if not provided
        
        if (empty($property_id)) {
            wp_send_json_error('Missing property ID');
            return;
        }

        $user_email = isset($_POST['user_email']) ? sanitize_email($_POST['user_email']) : '';
        $session_key = isset($_POST['session_key']) ? sanitize_text_field($_POST['session_key']) : '';
        
        // Use session-based storage to prevent overwrites between users
        $session_email = $session_key ? get_transient($session_key) : '';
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

        // Set status to 'In Progress' in user reports table
        global $wpdb;
        if (!empty($user_email) && !empty($session_key)) {
            error_log('GA4 Insights [DIAG] - Attempting to set status to In Progress for user_email: ' . $user_email . ' | session_key: ' . $session_key);
            $result_in_progress = $wpdb->update(
                $wpdb->prefix . 'ga4_insights_user_reports',
                array('status' => 'In Progress'),
                array('user_email' => $user_email, 'session_key' => $session_key)
            );
            error_log('GA4 Insights [DIAG] - $wpdb->update (In Progress) result: ' . var_export($result_in_progress, true));
            if ($result_in_progress > 1) {
                error_log('GA4 Insights [WARN] - More than one row updated for In Progress! user_email=' . $user_email . ' | session_key=' . $session_key);
            }
            if (!empty($wpdb->last_error)) {
                error_log('GA4 Insights [DIAG] - $wpdb->last_error (In Progress): ' . $wpdb->last_error);
            }
        } else {
            error_log('GA4 Insights [ERROR] - user_email or session_key empty, skipping In Progress update.');
        }
        // Start observation
        if (function_exists('observation_of_report_generation')) {
            observation_of_report_generation($user_email, $session_key, $property_id);
            error_log('GA4 Insights - observation_of_report_generation called for user_email: ' . $user_email . ' | session_key: ' . $session_key . ' | property_id: ' . $property_id);
        } else {
            error_log('GA4 Insights - observation_of_report_generation function not found');
        }

        // Check report generation limit
        $limit_check = $this->check_report_limit($user_email, $property_id, $session_key);
        if (is_wp_error($limit_check)) {
            wp_send_json_error(array(
                'message' => $limit_check->get_error_message(),
                'code' => $limit_check->get_error_code(),
                'data' => $limit_check->get_error_data() // This will contain user_email and property_name
            ));
            return;
        }

        if (empty($access_token) || empty($user_email)) {
            error_log('GA4 Insights - Authentication data missing: access_token=' . !empty($access_token) . ', user_email=' . !empty($user_email));
            wp_send_json_error('Invalid authentication data');
            return;
        }

        // Now save the authentication details with property information
        global $wpdb;
        $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
        $current_time = current_time('mysql');
        $token_expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $auth_data = array(
            'user_email' => $user_email,
            'access_token' => $access_token,
            'refresh_token' => $token_data['refresh_token'] ?? '',
            'property_id' => $property_id,
            'property_name' => $property_name,
            'session_key' => $session_key,
            'token_expiry' => $token_expiry,
            'updated_at' => $current_time
        );

        // Store auth data using the encryption method
        $this->store_auth_data($auth_data);

        // Check paid status before fetching data
        $is_paid = $this->check_paid_status($user_email, $property_id);
        error_log(sprintf(
            'GA4 Insights - Checking paid status for weekly/manual report - User: %s, Property: %s, Status: %s',
            $user_email,
            $property_name,
            $is_paid ? 'Yes' : 'No'
        ));
        
        // Get GA4 data with advanced metrics if paid
        $ga4_data = $this->get_ga4_data($access_token, $property_id, $days, $is_paid);
        
        if (is_wp_error($ga4_data)) {
            wp_send_json_error($ga4_data->get_error_message());
            return;
        }

        // Get comparison data if needed
        $comparison_data = null;
        if ($comparison && !is_wp_error($ga4_data)) {
            $comparison_data = $this->get_ga4_data($access_token, $property_id, $days, $is_paid, true);
            if (is_wp_error($comparison_data)) {
                wp_send_json_error($comparison_data->get_error_message());
                return;
            }
        }

        // Store GA4 data in the database
        global $wpdb;
        $ga4_data_table = $wpdb->prefix . 'ga4_insights_data';
        
        // Log MySQL settings for debugging (with error handling)
        try {
            $this->log_mysql_settings();
        } catch (Exception $e) {
            error_log('GA4 Insights - Error logging MySQL settings: ' . $e->getMessage());
        }
        
        // Calculate expiry date (24 hours from now)
        $expiry_date = date('Y-m-d H:i:s', strtotime('+24 hours'));
        
        // Reduce data size BEFORE JSON encoding to minimize memory usage
        // Check row count first (most memory-efficient check)
        $should_reduce_ga4 = false;
        $should_reduce_comparison = false;
        
        if (isset($ga4_data['rows']) && is_array($ga4_data['rows']) && count($ga4_data['rows']) > 500) {
            $should_reduce_ga4 = true;
        } elseif ($this->should_reduce_data($ga4_data)) {
            $should_reduce_ga4 = true;
        }
        
        if ($comparison_data && isset($comparison_data['rows']) && is_array($comparison_data['rows']) && count($comparison_data['rows']) > 500) {
            $should_reduce_comparison = true;
        } elseif ($comparison_data && $this->should_reduce_data($comparison_data)) {
            $should_reduce_comparison = true;
        }
        
        // Store originals for logging only if needed
        $original_ga4_data = $should_reduce_ga4 ? $ga4_data : null;
        $original_comparison_data = $should_reduce_comparison ? $comparison_data : null;
        
        // Reduce GA4 data if it's large
        if ($should_reduce_ga4) {
            $ga4_data = $this->reduce_ga4_data_for_storage($ga4_data);
            if ($original_ga4_data) {
                $this->log_data_reduction_stats($original_ga4_data, $ga4_data);
                unset($original_ga4_data); // Free memory immediately
            }
        }
        
        // Reduce comparison data if it's large
        if ($should_reduce_comparison) {
            $comparison_data = $this->reduce_ga4_data_for_storage($comparison_data);
            if ($original_comparison_data) {
                $this->log_data_reduction_stats($original_comparison_data, $comparison_data);
                unset($original_comparison_data); // Free memory immediately
            }
        }
        
        // Free memory before JSON encoding
        if (function_exists('gc_collect_cycles')) {
            gc_collect_cycles();
        }
        
        // Compress and prepare GA4 data for storage
        // Use error suppression and memory check before encoding
        // NOTE: We keep $ga4_data and $comparison_data arrays for report generation below
        $memory_before = memory_get_usage(true);
        $ga4_data_json = @wp_json_encode($ga4_data);
        if ($ga4_data_json === false && json_last_error() !== JSON_ERROR_NONE) {
            error_log('GA4 Insights - JSON encoding failed, attempting reduction: ' . json_last_error_msg());
            // Force reduction and retry
            $ga4_data = $this->reduce_ga4_data_for_storage($ga4_data);
            $ga4_data_json = wp_json_encode($ga4_data);
        }
        
        $comparison_data_json = null;
        if ($comparison_data) {
            $comparison_data_json = @wp_json_encode($comparison_data);
            if ($comparison_data_json === false && json_last_error() !== JSON_ERROR_NONE) {
                error_log('GA4 Insights - Comparison JSON encoding failed, attempting reduction: ' . json_last_error_msg());
                $comparison_data = $this->reduce_ga4_data_for_storage($comparison_data);
                $comparison_data_json = wp_json_encode($comparison_data);
            }
        }
        
        // Log data sizes for debugging
        $ga4_size = strlen($ga4_data_json);
        $comparison_size = $comparison_data_json ? strlen($comparison_data_json) : 0;
        error_log("GA4 Insights - Data sizes before compression: GA4=" . number_format($ga4_size) . " bytes, Comparison=" . number_format($comparison_size) . " bytes");
        
        // Check data size and compress if necessary
        $ga4_data_compressed = $this->compress_data_for_storage($ga4_data_json);
        $comparison_data_compressed = $comparison_data_json ? $this->compress_data_for_storage($comparison_data_json) : null;
        
        // Log compressed sizes
        $ga4_compressed_size = strlen($ga4_data_compressed);
        $comparison_compressed_size = $comparison_data_compressed ? strlen($comparison_data_compressed) : 0;
        error_log("GA4 Insights - Data sizes after compression: GA4=" . number_format($ga4_compressed_size) . " bytes, Comparison=" . number_format($comparison_compressed_size) . " bytes");
        
        // Free JSON strings to save memory (we still have the arrays)
        unset($ga4_data_json, $comparison_data_json);
        if (function_exists('gc_collect_cycles')) {
            gc_collect_cycles();
        }
        
        // Store the data with compression handling
        $insert_result = $this->store_ga4_data_safely(
            $ga4_data_table,
            $property_id,
            $ga4_data_compressed,
            $comparison_data_compressed,
            $days,
            $comparison,
            $expiry_date
        );
        
        // Free compressed data after storage
        unset($ga4_data_compressed, $comparison_data_compressed);
        if (function_exists('gc_collect_cycles')) {
            gc_collect_cycles();
        }
        
        if (is_wp_error($insert_result)) {
            error_log('GA4 Insights - Failed to store GA4 data: ' . $insert_result->get_error_message());
            wp_send_json_error('Failed to store data: ' . $insert_result->get_error_message());
            return;
        }

        // Initialize report generator with the access token
        $report_generator = new \GA4_Insights\Report_Generator($access_token, $session_key);
        
        // After getting property_id and before generating report
        global $wpdb;
        $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
        
        // Get property details
        $property_details = $wpdb->get_row($wpdb->prepare(
            "SELECT user_email, property_name 
            FROM {$auth_table} 
            WHERE property_id = %s",
            $property_id
        ));
        
        // Generate report using the arrays (they are still in memory)
        $report_content = $report_generator->generate_report(
            $property_id,
            $ga4_data,
            $comparison_data,
            true,  // Is frontend
            $user_email,
            $property_name,
            '',  // process_type
            $ai_traffic  // ai_traffic parameter
        );
        
        // Free memory after report generation
        unset($ga4_data, $comparison_data);
        if (function_exists('gc_collect_cycles')) {
            gc_collect_cycles();
        }
        
        if (is_wp_error($report_content)) {
            error_log('GA4 Insights - Report generation failed: ' . $report_content->get_error_message());
            wp_send_json_error($report_content->get_error_message());
            return;
        }

        // --- Website Type Detection Integration ---
        try {
            // Clean property ID for API calls (remove "properties/" prefix if present)
            $clean_property_id = str_replace('properties/', '', $property_id);
            error_log('GA4 Insights - Clean property ID for website type detection: ' . $clean_property_id);
            
            // Always run detection (no caching)
            error_log('GA4 Insights - Running website type detection without cache for property: ' . $clean_property_id);
            
            $website_type_detector = new \GA4_Insights\Website_Type_Detector();
            $detection_result = $website_type_detector->detect_website_type($clean_property_id);
            
            if (is_wp_error($detection_result)) {
                $website_type = 'unknown';
                $confidence = 0;
                $indicators = array();
                $website_url = '';
                error_log('GA4 Insights - Website type detection failed: ' . $detection_result->get_error_message());
            } else {
                // Handle array result from detection
                if (is_array($detection_result)) {
                    $website_type = $detection_result['type'] ?? 'unknown';
                    $confidence = $detection_result['confidence'] ?? 0;
                    $indicators = $detection_result['indicators'] ?? array();
                    $website_url = $detection_result['website_url'] ?? '';
                    $detection_method = $detection_result['method'] ?? 'unknown';
                    $detected_at = $detection_result['detected_at'] ?? current_time('mysql');
                    
                    error_log('GA4 Insights - Website type detected: ' . $website_type . ' (confidence: ' . $confidence . '%) for property_id: ' . $clean_property_id);
                    error_log('GA4 Insights - Detection method: ' . $detection_method);
                } else {
                    // Fallback for string result (legacy)
                    $website_type = $detection_result;
                    $confidence = 50; // Default confidence
                    $indicators = array();
                    $website_url = '';
                    $detection_method = 'legacy';
                    $detected_at = current_time('mysql');
                    
                    error_log('GA4 Insights - Website type detected (legacy): ' . $website_type . ' (confidence: ' . $confidence . '%) for property_id: ' . $clean_property_id);
                }
            }

            // Prepare update data
            $update_data = array(
                'website_type' => $website_type,
                'website_type_confidence' => $confidence,
                'website_type_detected_at' => $detected_at,
                'website_type_indicators' => !empty($indicators) ? wp_json_encode($indicators) : null,
                'updated_at' => current_time('mysql')
            );
            
            // Add domain_name if we have a website URL
            if (!empty($website_url)) {
                $parsed_url = parse_url($website_url);
                if ($parsed_url && isset($parsed_url['host'])) {
                    $update_data['domain_name'] = $parsed_url['host'];
                }
            }

            // Log the SQL query for debugging
            $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
            $sql = $wpdb->prepare(
                "UPDATE {$auth_table} SET 
                website_type = %s, 
                website_type_confidence = %d, 
                website_type_detected_at = %s, 
                website_type_indicators = %s, 
                updated_at = %s" . 
                (!empty($update_data['domain_name']) ? ", domain_name = %s" : "") . 
                " WHERE property_id = %s",
                $update_data['website_type'],
                $update_data['website_type_confidence'],
                $update_data['website_type_detected_at'],
                $update_data['website_type_indicators'],
                $update_data['updated_at'],
                !empty($update_data['domain_name']) ? $update_data['domain_name'] : null,
                $property_id
            );
            error_log('GA4 Insights - SQL Query: ' . $sql);

            // Update the database with all website type detection data
            $update_result = $wpdb->update(
                $auth_table,
                $update_data,
                array('property_id' => $property_id),
                array('%s', '%d', '%s', '%s', '%s', '%s'),
                array('%s')
            );
            
            if ($update_result !== false) {
                error_log('GA4 Insights - Website type detection data updated in wp_ga4_insights_auth_details for property_id: ' . $property_id);
                error_log('GA4 Insights - Updated data: ' . wp_json_encode($update_data));
            } else {
                error_log('GA4 Insights - Failed to update website type detection data for property_id: ' . $property_id . '. DB error: ' . $wpdb->last_error);
            }
        } catch (\Exception $e) {
            error_log('GA4 Insights - Exception during website type detection: ' . $e->getMessage());
        }
        // --- End Website Type Detection Integration ---

        // Save report to database
        $report_data = array(
            'property_id' => $property_id,
            'days' => $days,
            'comparison' => $comparison,
            'status' => 'completed',
            'content' => $report_content
        );

        $wpdb->insert(
            $wpdb->prefix . 'ga4_insights_reports',
            array(
                'user_email' => $user_email,
                'report_data' => wp_json_encode($report_data),
                'status' => 'completed',
                'created_at' => current_time('mysql'),
                'source' => 'frontend'
            ),
            array('%s', '%s', '%s', '%s', '%s')
        );

        // Increment the report count
        $increment_result = $this->increment_report_count($user_email, $property_id);
        if (is_wp_error($increment_result)) {
            error_log('GA4 Insights - Failed to increment report count: ' . $increment_result->get_error_message());
        }

        // Get current property details
        $current_property = $wpdb->get_row($wpdb->prepare(
            "SELECT user_email, property_name 
            FROM {$auth_table} 
            WHERE property_id = %s 
            ORDER BY updated_at DESC 
            LIMIT 1",
            $property_id
        ));

        // After report generation is complete, update the active_generation status
        $wpdb->update(
            $wpdb->prefix . 'ga4_insights_reports',
            [
                'active_generation' => 0,
                'status' => 'completed'
            ],
            ['report_id' => $report_id],
            ['%d', '%s'],
            ['%d']
        );

        // Mark observation as successful
        if (isset($GLOBALS['interrupted'])) {
            $GLOBALS['interrupted'] = false;
        }

        // Set status to 'Finished' before sending success
        if (!empty($user_email) && !empty($session_key)) {
            error_log('GA4 Insights [DIAG] - Attempting to set status to Finished for user_email: ' . $user_email . ' | session_key: ' . $session_key);
            $result_finished = $wpdb->update(
                $wpdb->prefix . 'ga4_insights_user_reports',
                array('status' => 'Finished'),
                array('user_email' => $user_email, 'session_key' => $session_key)
            );
            error_log('GA4 Insights [DIAG] - $wpdb->update (Finished) result: ' . var_export($result_finished, true));
            if ($result_finished > 1) {
                error_log('GA4 Insights [WARN] - More than one row updated for Finished! user_email=' . $user_email . ' | session_key=' . $session_key);
            }
            if (!empty($wpdb->last_error)) {
                error_log('GA4 Insights [DIAG] - $wpdb->last_error (Finished): ' . $wpdb->last_error);
            }
        } else {
            error_log('GA4 Insights [ERROR] - user_email or session_key empty, skipping Finished update.');
        }

        wp_send_json_success(array(
            'content' => $report_content,
            'user_data' => array(
                'user_email' => $current_property ? $current_property->user_email : $user_email,
                'property_name' => $current_property ? $current_property->property_name : $property_name
            )
        ));
    }

    /**
     * Get GA4 data with advanced metrics for paid subscribers
     */
    public function get_ga4_data($access_token, $property_id, $report_period, $is_paid, $is_comparison = false, $date_range = null, ?string $website_type = null) {
        if (!$date_range) {
            $date_range = array(
                'startDate' => $is_comparison ? 
                    date('Y-m-d', strtotime("-" . ($report_period * 2) . " days")) :
                    date('Y-m-d', strtotime("-{$report_period} days")),
                'endDate' => $is_comparison ? 
                    date('Y-m-d', strtotime("-" . $report_period . " days")) :
                    date('Y-m-d')
            );
        }

        if ($is_paid && empty($website_type)) {
            $website_type = $this->resolve_website_type($property_id);
        }

        error_log(sprintf(
            'GA4 Insights - Fetching %s data with date range: %s to %s',
            $is_comparison ? 'comparison' : 'current',
            $date_range['startDate'],
            $date_range['endDate']
        ));

        // Ensure property ID is properly formatted (remove "properties/" if present)
        $property_id = str_replace('properties/', '', $property_id);
        
        $api_url = sprintf(
            'https://analyticsdata.googleapis.com/v1beta/properties/%s:runReport',
            $property_id
        );

        $request_body = array(
            'dateRanges' => array(
                array(
                    'startDate' => $date_range['startDate'],
                    'endDate' => $date_range['endDate']
                )
            ),
            'dimensions' => array(
                array('name' => 'date'),
                array('name' => 'pagePath'),
                array('name' => 'pageTitle')
            ),
            'metrics' => array(
                array('name' => 'screenPageViews'),
                array('name' => 'totalUsers'),
                array('name' => 'activeUsers'),
                array('name' => 'newUsers'),
                array('name' => 'sessions'),
                array('name' => 'engagedSessions'),
                array('name' => 'averageSessionDuration'),
                array('name' => 'screenPageViewsPerSession'),
                array('name' => 'eventCount'),
                array('name' => 'conversions')
            ),
            'metricAggregations' => ['TOTAL']
        );

        // Debug logging removed

        $response = wp_remote_post($api_url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $access_token,
                'Content-Type' => 'application/json'
            ),
            'body' => wp_json_encode($request_body),
            'timeout' => 15
        ));

        if (is_wp_error($response)) {
            error_log('GA4 Insights - API Error: ' . $response->get_error_message());
            return $response;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        // Check body size before decoding to prevent memory exhaustion
        $body_size = strlen($body);
        $max_body_size = 50 * 1024 * 1024; // 50MB limit
        
        if ($body_size > $max_body_size) {
            error_log(sprintf(
                'GA4 Insights - Response body too large: %s bytes (max: %s). Forcing data reduction.',
                number_format($body_size),
                number_format($max_body_size)
            ));
            // Force early reduction by limiting rows in request
            // This will be handled by the reduction logic later
        }
        
        // Decode JSON with memory management
        $data = @json_decode($body, true);
        
        // Free body memory immediately after decoding
        unset($body);
        if (function_exists('gc_collect_cycles')) {
            gc_collect_cycles();
        }
        
        // Check for JSON decode errors
        if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
            error_log('GA4 Insights - JSON decode error: ' . json_last_error_msg());
            return new \WP_Error(
                'ga4_json_error',
                sprintf(
                    __('GA4 API Response Error: %s', 'ga4-insights-generator'),
                    json_last_error_msg()
                )
            );
        }

        // Debug logging removed

        if ($response_code !== 200) {
            return new \WP_Error(
                'ga4_api_error',
                sprintf(
                    __('GA4 API Error (HTTP %d): %s', 'ga4-insights-generator'),
                    $response_code,
                    isset($data['error']['message']) ? $data['error']['message'] : 'Unknown error'
                )
            );
        }
        
        // Early reduction check - if rows count is very high, reduce immediately
        if (isset($data['rows']) && is_array($data['rows']) && count($data['rows']) > 1000) {
            error_log(sprintf(
                'GA4 Insights - Large dataset detected (%d rows), applying early reduction',
                count($data['rows'])
            ));
            
            // Log headers before reduction for debugging
            $has_metric_headers = isset($data['metricHeaders']) && !empty($data['metricHeaders']);
            $has_dimension_headers = isset($data['dimensionHeaders']) && !empty($data['dimensionHeaders']);
            
            // Store headers as backup (defensive programming)
            $backup_metric_headers = isset($data['metricHeaders']) ? $data['metricHeaders'] : null;
            $backup_dimension_headers = isset($data['dimensionHeaders']) ? $data['dimensionHeaders'] : null;
            
            error_log(sprintf(
                'GA4 Insights - Before reduction: metricHeaders=%s, dimensionHeaders=%s',
                $has_metric_headers ? 'yes' : 'no',
                $has_dimension_headers ? 'yes' : 'no'
            ));
            
            $data = $this->reduce_ga4_data_for_storage($data);
            
            // Verify headers are preserved after reduction
            $has_metric_headers_after = isset($data['metricHeaders']) && !empty($data['metricHeaders']);
            $has_dimension_headers_after = isset($data['dimensionHeaders']) && !empty($data['dimensionHeaders']);
            error_log(sprintf(
                'GA4 Insights - After reduction: metricHeaders=%s, dimensionHeaders=%s, rows=%d',
                $has_metric_headers_after ? 'yes' : 'no',
                $has_dimension_headers_after ? 'yes' : 'no',
                isset($data['rows']) ? count($data['rows']) : 0
            ));
            
            // Restore headers if they were lost (defensive - shouldn't happen but ensures data integrity)
            if (!$has_metric_headers_after && $backup_metric_headers !== null) {
                error_log('GA4 Insights - WARNING: metricHeaders were lost during reduction! Restoring from backup...');
                $data['metricHeaders'] = $backup_metric_headers;
            }
            if (!$has_dimension_headers_after && $backup_dimension_headers !== null) {
                error_log('GA4 Insights - WARNING: dimensionHeaders were lost during reduction! Restoring from backup...');
                $data['dimensionHeaders'] = $backup_dimension_headers;
            }
            
            // Free backup memory
            unset($backup_metric_headers, $backup_dimension_headers);
            
            if (function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }
        }

        // Add date ranges to the response data
        $data['dateRanges'] = array(
            array(
                'startDate' => $date_range['startDate'],
                'endDate' => $date_range['endDate']
            )
        );

        // If user is paid, fetch advanced metrics
        if ($is_paid) {
            try {
                // Initialize Google_Auth if not already done
                if (!isset($this->google_auth)) {
                    $this->google_auth = new Google_Auth();
                }

                $advanced_metrics = $this->google_auth->get_ga4_advanced_metrics($property_id, $date_range, $access_token, $website_type);

                if (!is_wp_error($advanced_metrics)) {
                    $data['advanced_metrics'] = $advanced_metrics;
                    error_log('GA4 Insights - Advanced metrics added to report: ' . wp_json_encode($advanced_metrics));
                } else {
                    error_log('GA4 Insights - Failed to fetch advanced metrics: ' . $advanced_metrics->get_error_message());
                }
            } catch (\Exception $e) {
                error_log('GA4 Insights - Exception while fetching advanced metrics: ' . $e->getMessage());
            }
        }

        return $data;
    }

    /**
     * Get GA4 comparison data
     *
     * @param string $access_token The Google OAuth access token
     * @param string $property_id The GA4 property ID
     * @param int $days Number of days to fetch data for
     * @param bool $is_paid Whether the user is a paid subscriber
     * @return array|WP_Error The GA4 comparison data or error
     */
    public function get_ga4_comparison_data($access_token, $property_id, $days, $is_paid = false) {
        $end_date = date('Y-m-d', strtotime("-{$days} days"));
        $start_date = date('Y-m-d', strtotime("-" . ($days * 2) . " days"));
        
        return $this->get_ga4_data($access_token, $property_id, $days, $is_paid, $start_date, $end_date);
    }

    /**
     * Clean up expired GA4 data
     */
    public function cleanup_expired_data() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_data';

        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$table_name} WHERE expiry_date <= %s",
            current_time('mysql')
        ));
    }

    /**
     * Handle getting GA4 properties
     */
    public function handle_get_properties() {
        check_ajax_referer($this->plugin_name, 'nonce');

        $properties = $this->google_auth->get_ga4_properties();
        
        if (is_wp_error($properties)) {
            wp_send_json_error($properties->get_error_message());
            return;
        }

        wp_send_json_success(array(
            'properties' => $properties
        ));
    }

    /**
     * Register all of the hooks related to the functionality
     */
    private function define_hooks() {
        // Existing hooks...

        // Add Email Handler class to loader
        require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-ga4-insights-email-handler.php';
    }

    public function get_analytics_data($property_id, $start_date, $end_date) {
        // Check if this method exists and verify the request parameters
        // Ensure we're requesting data in chronological order
    }

    /**
     * Verify reports table exists before generating report
     */
    private function verify_reports_table() {
        if (!class_exists('GA4_Insights\\Activator')) {
            require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-ga4-insights-activator.php';
        }
        return Activator::verify_reports_table();
    }

    /**
     * Set property details for the current instance
     *
     * @param array $details Property details including property_id
     */
    public function set_property_details($details) {
        $this->property_id = $details['property_id'] ?? null;
    }

    private function store_auth_data($auth_data) {
        global $wpdb;
        $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
        $current_time = current_time('mysql');
        
        // Check if user is a subscriber and get their details
        $subscriber = $wpdb->get_row($wpdb->prepare(
            "SELECT subscriber_id, subscriber_email, name 
            FROM {$wpdb->prefix}ga4_insights_subscribers_for_weekly_updates 
            WHERE user_email = %s AND property_name = %s",
            $auth_data['user_email'],
            $auth_data['property_name']
        ));
        
        $is_subscriber = !empty($subscriber);
        $user_name = $is_subscriber ? $subscriber->name : null;
        
        // Encrypt sensitive data
        $encrypted_data = array(
            'user_email' => $auth_data['user_email'],
            'name' => $user_name,
            'access_token' => $this->encryption->encrypt(trim($auth_data['access_token'])),
            'refresh_token' => $this->encryption->encrypt(trim($auth_data['refresh_token'])),
            'property_id' => $auth_data['property_id'],
            'property_name' => $auth_data['property_name'],
            'session_key' => $auth_data['session_key'] ?? null,
            'domain_name' => $auth_data['domain_name'] ?? null,
            'token_expiry' => $auth_data['token_expiry'],
            'updated_at' => $current_time,
            'subscriber' => $is_subscriber ? 'Yes' : 'No',
            'subscriber_id' => $is_subscriber ? $subscriber->subscriber_id : null,
            'subscriber_email' => $is_subscriber ? $subscriber->subscriber_email : null
        );
        
        // Check for existing record with same user_email, property_id, and subscriber_id
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT id, report_count, subscriber_id FROM {$auth_table}
            WHERE user_email = %s 
            AND property_id = %s 
            AND (subscriber_id = %s OR subscriber_id IS NULL)",
            $auth_data['user_email'],
            $auth_data['property_id'],
            $is_subscriber ? $subscriber->subscriber_id : null
        ));
        
        if ($existing) {
            // If subscriber_id is different and not null, create new record
            if ($is_subscriber && 
                $subscriber->subscriber_id !== $existing->subscriber_id && 
                $subscriber->subscriber_id !== null) {
                
                // Create new record with subscriber details
                $encrypted_data['created_at'] = $current_time;
                $encrypted_data['report_count'] = 0;
                $result = $wpdb->insert($auth_table, $encrypted_data);
            } else {
                // Update existing record but preserve report_count
                $result = $wpdb->update(
                    $auth_table,
                    $encrypted_data,
                    array('id' => $existing->id)
                );
            }
        } else {
            // New record - initialize report_count to 0
            $encrypted_data['created_at'] = $current_time;
            $encrypted_data['report_count'] = 0;
            $result = $wpdb->insert($auth_table, $encrypted_data);
        }
        
        // Sync property_name to user_reports table if auth data was successfully stored/updated
        if ($result !== false) {
            $this->sync_property_name_to_user_reports($auth_data['user_email'], $auth_data['property_id'], $auth_data['property_name']);
            
            // Trigger hook for Brevo integration
            do_action('ga4_insights_store_auth_data_after', $auth_data);
            do_action('ga4_insights_auth_data_stored', $auth_data);
        }
        
        return $result;
    }
    
    private function get_auth_data($user_email, $property_id) {
        global $wpdb;
        $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
        
        $data = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$auth_table} 
            WHERE user_email = %s AND property_id = %s",
            $user_email,
            $property_id
        ), ARRAY_A);
        
        if ($data) {
            try {
                // Decrypt sensitive data
                $data['access_token'] = $this->encryption->decrypt($data['access_token']);
                $data['refresh_token'] = $this->encryption->decrypt($data['refresh_token']);
                
                // Verify decryption was successful
                if (empty($data['access_token']) || empty($data['refresh_token'])) {
                    error_log('GA4 Insights - Failed to decrypt tokens');
                    return null;
                }
            } catch (\Exception $e) {
                error_log('GA4 Insights - Decryption error: ' . $e->getMessage());
                return null;
            }
        }
        
        return $data;
    }

    /**
     * Verify encryption and database storage
     *
     * @return array Results of verification tests
     */
    public function verify_encryption_storage() {
        global $wpdb;
        $results = array();
        
        // Test 1: Verify encryption functionality
        $encryption_test = $this->encryption->test_encryption();
        $results['encryption_test'] = is_wp_error($encryption_test) ? 
            array('status' => 'failed', 'message' => $encryption_test->get_error_message()) :
            array('status' => 'success', 'message' => 'Encryption functionality working correctly');
        
        // Test 2: Verify database storage
        $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
        $test_data = array(
            'user_email' => 'test@example.com',
            'access_token' => 'test_access_token_' . time(),
            'refresh_token' => 'test_refresh_token_' . time(),
            'property_id' => 'test_property_' . time(),
            'property_name' => 'Test Property',
            'token_expiry' => date('Y-m-d H:i:s', strtotime('+1 hour')),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        );
        
        // Store test data
        $store_result = $this->store_auth_data($test_data);
        
        // Retrieve stored data
        $stored_data = $this->get_auth_data($test_data['user_email'], $test_data['property_id']);
        
        // Verify stored data
        $verification_results = array();
        if ($stored_data) {
            // Verify access token was encrypted and can be decrypted
            $verification_results['access_token'] = 
                $this->encryption->is_encrypted($stored_data['access_token_encrypted']) &&
                $stored_data['access_token'] === $test_data['access_token'];
                
            // Verify refresh token was encrypted and can be decrypted
            $verification_results['refresh_token'] = 
                $this->encryption->is_encrypted($stored_data['refresh_token_encrypted']) &&
                $stored_data['refresh_token'] === $test_data['refresh_token'];
        }
        
        // Clean up test data
        $wpdb->delete($auth_table, array(
            'user_email' => $test_data['user_email'],
            'property_id' => $test_data['property_id']
        ));
        
        $results['storage_test'] = array(
            'status' => (!empty($verification_results) && !in_array(false, $verification_results)) ? 'success' : 'failed',
            'message' => (!empty($verification_results) && !in_array(false, $verification_results)) ? 
                'Database storage with encryption working correctly' : 
                'Failed to verify encrypted storage',
            'details' => $verification_results
        );
        
        return $results;
    }
    
    /**
     * Add verification admin page
     */
    public function add_verification_page() {
        add_submenu_page(
            'ga4-insights',
            'Encryption Verification',
            'Verify Encryption',
            'manage_options',
            'ga4-insights-verify',
            array($this, 'render_verification_page')
        );
    }
    
    /**
     * Render verification results page
     */
    public function render_verification_page() {
        $results = $this->verify_encryption_storage();
        
        // Check existing tokens
        $this->check_token_encryption();
        
        ?>
        <div class="wrap">
            <h1>GA4 Insights Encryption Verification</h1>
            
            <div class="notice notice-info">
                <p>Testing encryption functionality and database storage...</p>
            </div>
            
            <table class="widefat">
                <thead>
                    <tr>
                        <th>Test</th>
                        <th>Status</th>
                        <th>Message</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $test => $result): ?>
                    <tr>
                        <td><?php echo esc_html(ucwords(str_replace('_', ' ', $test))); ?></td>
                        <td>
                            <span class="dashicons 
                                <?php echo $result['status'] === 'success' ? 
                                    'dashicons-yes-alt' : 'dashicons-warning'; ?>"
                                style="color: <?php echo $result['status'] === 'success' ? 
                                    '#46b450' : '#dc3232'; ?>;">
                            </span>
                            <?php echo esc_html(ucfirst($result['status'])); ?>
                        </td>
                        <td><?php echo esc_html($result['message']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <?php if (isset($results['storage_test']['details'])): ?>
            <h2>Storage Test Details</h2>
            <pre><?php print_r($results['storage_test']['details']); ?></pre>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Check encryption status of existing tokens
     */
    public function check_token_encryption() {
        global $wpdb;
        $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
        
        $results = $wpdb->get_results("SELECT id, user_email, access_token, refresh_token FROM {$auth_table}", ARRAY_A);
        
        foreach ($results as $row) {
            if (!$this->encryption->is_encrypted($row['access_token'])) {
                error_log('GA4 Insights - Unencrypted access token found for: ' . $row['user_email']);
                
                // Re-encrypt the tokens
                $wpdb->update(
                    $auth_table,
                    array(
                        'access_token' => $this->encryption->encrypt($row['access_token']),
                        'refresh_token' => $this->encryption->encrypt($row['refresh_token'])
                    ),
                    array('id' => $row['id']),
                    array('%s', '%s'),
                    array('%d')
                );
            }
        }
    }

    /**
     * Check if user has given consent for analytics processing
     *
     * @return bool True if consent is given, false otherwise
     */
    private function verify_consent() {
        // Check for cookie consent plugin integration
        $has_consent = apply_filters('ga4_insights_verify_consent', false);
        
        if (!$has_consent) {
            // Check for direct consent
            $consent = isset($_POST['consent']) ? filter_var($_POST['consent'], FILTER_VALIDATE_BOOLEAN) : false;
            return $consent;
        }
        
        return true;
    }

    /**
     * Check if a supported cookie consent plugin is active
     */
    public function check_cookie_consent_plugins($has_plugin) {
        if ($has_plugin) return $has_plugin;
        
        // Check for GDPR Cookie Consent plugin
        if (class_exists('Cookie_Law_Info')) {
            return true;
        }
        
        // Check for Complianz GDPR plugin
        if (defined('cmplz_version')) {
            return true;
        }
        
        // Check for CookieYes plugin
        if (defined('CLI_VERSION')) {
            return true;
        }
        
        return false;
    }

    /**
     * Verify consent with integrated cookie consent plugins
     */
    public function verify_cookie_consent($has_consent) {
        if ($has_consent) return $has_consent;
        
        // Check GDPR Cookie Consent plugin
        if (class_exists('Cookie_Law_Info')) {
            $consent_data = get_option('cookielawinfo-settings');
            return !empty($consent_data['analytics_consent']);
        }
        
        // Check Complianz GDPR
        if (defined('cmplz_version')) {
            return function_exists('cmplz_has_consent') && cmplz_has_consent('statistics');
        }
        
        // Check CookieYes
        if (defined('CLI_VERSION')) {
            return isset($_COOKIE['cookieyes-analytics']) && $_COOKIE['cookieyes-analytics'] === 'yes';
        }
        
        return false;
    }

    /**
     * Increment the report generation count for a user
     *
     * @param string $user_email The user's email
     * @param string $property_id The GA4 property ID
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    private function increment_report_count($user_email, $property_id) {
        global $wpdb;
        $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
        
        $result = $wpdb->query($wpdb->prepare(
            "UPDATE {$auth_table} 
            SET report_count = report_count + 1,
                updated_at = %s
            WHERE user_email = %s 
            AND property_id = %s",
            current_time('mysql'),
            $user_email,
            $property_id
        ));

        if ($result === false) {
            return new \WP_Error(
                'update_failed',
                'Failed to update report count'
            );
        }

        return true;
    }

    private function check_email_limit($email_address) {
        // ... existing code ...
        
        if ($count >= 4) {
            if ($is_paid === 'Yes') {
                return new \WP_Error(
                    'paid_limit_reached',
                    __('You have reached the report generation limit. Please wait for your next weekly update or for support please <a href="https://thrivemattic.com/contact/" target="_blank">contact us</a>.', 'ga4-insights-generator')
                );
            } else {
                $upgrade_url = URL_Helper::get_encoded_upgrade_url($email_address, $this->property_name);
                $upgrade_link = !empty($upgrade_url) ? 
                    sprintf(' <a href="%s" target="_blank">%s</a>', 
                        esc_url($upgrade_url), 
                        esc_html__('Upgrade now', 'ga4-insights-generator')
                    ) : 
                    '';
                
                return new \WP_Error(
                    'free_limit_reached',
                    sprintf(
                        __('Email limit reached. Please upgrade to get weekly updates.%s', 'ga4-insights-generator'),
                        $upgrade_link
                    )
                );
            }
        }
        // ... rest of the code ...
    }

    /**
     * Hook into paid status changes
     */
    public function sync_paid_status_with_brevo($user_email, $paid_status) {
        global $wpdb;
        
        // Get all subscribers for this user
        $subscribers = $wpdb->get_results($wpdb->prepare(
            "SELECT s.* 
            FROM {$wpdb->prefix}ga4_insights_subscribers_for_weekly_updates s 
            WHERE s.user_email = %s",
            $user_email
        ));

        if (!empty($subscribers) && class_exists('GA4_Insights\\Brevo')) {
            $brevo = new \GA4_Insights\Brevo();
            
            foreach ($subscribers as $subscriber) {
                $attributes = array(
                    'NAME' => $subscriber->name,
                    'DESIGNATION' => $subscriber->designation,
                    'PROPERTY_NAME' => $subscriber->property_name,
                    'USER_EMAIL' => $subscriber->user_email,
                    'REPORT_COUNT' => $subscriber->reports_sent,
                    'PAID' => $paid_status,
                    'TOOL' => 'GA4 Insights Generator'
                );

                $brevo->update_contact_attributes($subscriber->email, $attributes);
            }
        }
    }

    /**
     * Update subscriber email for existing subscription
     * 
     * @param string $user_email GA4 account email
     * @param string $property_name Property name
     * @param string $new_subscriber_email New subscriber email
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    private function update_subscriber_email($user_email, $property_name, $new_subscriber_email) {
        global $wpdb;
        
        // Start transaction
        $wpdb->query('START TRANSACTION');
        
        try {
            // Update ga4_insights_subscribers_for_weekly_updates table
            $result1 = $wpdb->update(
                $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates',
                array('subscriber_email' => $new_subscriber_email),
                array(
                    'user_email' => $user_email,
                    'property_name' => $property_name
                )
            );

            // Update ga4_insights_auth_details table
            $result2 = $wpdb->update(
                $wpdb->prefix . 'ga4_insights_auth_details',
                array('subscriber_email' => $new_subscriber_email),
                array(
                    'user_email' => $user_email,
                    'property_name' => $property_name
                )
            );

            if ($result1 !== false && $result2 !== false) {
                $wpdb->query('COMMIT');
                return true;
            } else {
                throw new \Exception('Failed to update subscriber email');
            }
        } catch (\Exception $e) {
            $wpdb->query('ROLLBACK');
            return new \WP_Error('update_failed', $e->getMessage());
        }
    }

    /**
     * Sync property_name to user_reports table
     *
     * @param string $user_email The user email
     * @param string $property_id The property ID
     * @param string $property_name The property name
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    private function sync_property_name_to_user_reports($user_email, $property_id, $property_name, $session_key = null) {
        try {
            $property_sync = new Property_Sync();
            return $property_sync->sync_property_name($user_email, $property_id, $property_name, $session_key);
        } catch (\Exception $e) {
            error_log("GA4 Insights - Error syncing property_name: " . $e->getMessage());
            return new \WP_Error('sync_error', $e->getMessage());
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
        
        // Get user data including property name and check subscription status
        $user_data = $wpdb->get_row($wpdb->prepare(
            "SELECT ad.paid, ad.property_name 
            FROM {$auth_table} ad
            WHERE ad.user_email = %s AND ad.property_id = %s",
            $user_email,
            $property_id
        ));

        if (!$user_data) {
            return false;
        }

        return $user_data->paid === 'Yes';
    }

    private function check_concurrent_generation() {
        global $wpdb;
        
        // Clean up stale active generations (older than 1 minute)
        $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->prefix}ga4_insights_reports 
            SET active_generation = 0 
            WHERE active_generation = 1 
            AND generation_started_at < %s",
            date('Y-m-d H:i:s', strtotime('-1 minute'))
        ));

        // Check for active generations
        $active_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}ga4_insights_reports 
            WHERE active_generation = 1 
            AND status = 'pending'
            AND generation_started_at > %s",
            date('Y-m-d H:i:s', strtotime('-1 minute'))
        ));

        return (int)$active_count;
    }

    /**
     * Check if there is an active user generating a report
     */
    public function check_active_user_status() {
        check_ajax_referer($this->plugin_name, 'nonce');
        
        global $wpdb;
        
        // Clean up stale active generations (older than 1 minute)
        $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->prefix}ga4_insights_reports 
            SET active_generation = 0 
            WHERE active_generation = 1 
            AND generation_started_at < %s",
            date('Y-m-d H:i:s', strtotime('-1 minute'))
        ));

        // Check for active generations
        $active_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}ga4_insights_reports 
            WHERE active_generation = 1 
            AND status = 'pending'
            AND generation_started_at > %s",
            date('Y-m-d H:i:s', strtotime('-1 minute'))
        ));

        // Also check for any active Google sign-ins
        $active_signins = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}ga4_google_signups 
            WHERE created_at > %s",
            date('Y-m-d H:i:s', strtotime('-1 minute'))
        ));

        $is_active = ((int)$active_count > 0) || ((int)$active_signins > 0);

        wp_send_json_success(array(
            'is_active' => $is_active,
            'active_count' => (int)$active_count,
            'active_signins' => (int)$active_signins
        ));
    }

    /**
     * Handle real-time status checking for button control
     */
    public function handle_check_realtime_status() {
        check_ajax_referer($this->plugin_name, 'nonce');

        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_google_signups';
        
        // Get the latest signup within the last 24 hours
        $latest_signup = $wpdb->get_row(
            "SELECT * FROM $table_name 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ORDER BY created_at DESC LIMIT 1"
        );

        if ($latest_signup) {
            // Clean up old signups
            $wpdb->query(
                "DELETE FROM $table_name 
                WHERE created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)"
            );

            wp_send_json_success(array(
                'signed_in' => true,
                'signup_time' => $latest_signup->created_at
            ));
        } else {
            wp_send_json_success(array(
                'signed_in' => false
            ));
        }

        self::update_last_activity();
    }

    /**
     * Update the last activity timestamp for GA4 Insights report process
     */
    public static function update_last_activity() {
        set_transient('ga4_insights_last_activity', time(), GA4_INSIGHTS_INACTIVITY_TIMEOUT);
    }

    /**
     * Clean up Google signups table if inactivity exceeds timeout
     */
    public static function maybe_cleanup_signups() {
        $last_activity = get_transient('ga4_insights_last_activity');
        if (!$last_activity || (time() - $last_activity) > GA4_INSIGHTS_INACTIVITY_TIMEOUT) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'ga4_google_signups';
            // Check if the table exists before attempting to truncate
            $table_exists = $wpdb->get_var($wpdb->prepare(
                "SHOW TABLES LIKE %s",
                $table_name
            ));
            if ($table_exists === $table_name) {
                $wpdb->query("TRUNCATE TABLE $table_name");
            }
            // If the table does not exist, do nothing (prevents debug log error)
        }
    }

    /**
     * Schedule the inactivity cleanup event if not already scheduled
     */
    public static function schedule_inactivity_cleanup() {
        if (!wp_next_scheduled('ga4_insights_inactivity_cleanup_event')) {
            wp_schedule_event(time(), 'minute', 'ga4_insights_inactivity_cleanup_event');
        }
    }

    /**
     * Compress data for storage to avoid max_allowed_packet errors
     *
     * @param string $data The data to compress
     * @return string The compressed data with compression flag
     */
    private function compress_data_for_storage($data) {
        // Always compress large datasets to reduce size
        $compressed = gzcompress($data, 9); // Maximum compression
        
        if ($compressed === false) {
            error_log('GA4 Insights - Failed to compress data');
            return $data; // Return original if compression fails
        }
        
        // Encode as base64 for safe storage
        $encoded = base64_encode($compressed);
        
        // Add compression flag
        return 'COMPRESSED:' . $encoded;
    }

    /**
     * Decompress data that was stored with compression
     *
     * @param string $data The potentially compressed data
     * @return string The decompressed data
     */
    public function decompress_data_from_storage($data) {
        if (strpos($data, 'COMPRESSED:') === 0) {
            $compressed_data = substr($data, 11); // Remove 'COMPRESSED:' prefix
            $decoded = base64_decode($compressed_data);
            $decompressed = gzuncompress($decoded);
            
            if ($decompressed === false) {
                error_log('GA4 Insights - Failed to decompress data');
                return $data; // Return original if decompression fails
            }
            
            return $decompressed;
        }
        
        return $data; // Not compressed, return as-is
    }

    /**
     * Safely store GA4 data with chunking for very large datasets
     *
     * @param string $table_name The table name
     * @param string $property_id The property ID
     * @param string $ga4_data The GA4 data (potentially compressed)
     * @param string|null $comparison_data The comparison data (potentially compressed)
     * @param int $days The number of days
     * @param bool $comparison Whether this is comparison data
     * @param string $expiry_date The expiry date
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    private function store_ga4_data_safely($table_name, $property_id, $ga4_data, $comparison_data, $days, $comparison, $expiry_date) {
        global $wpdb;
        
        // Get MySQL max_allowed_packet setting with better error handling
        $max_packet_size = 16 * 1024 * 1024; // Default to 16MB
        
        try {
            $max_packet_result = $wpdb->get_var("SHOW VARIABLES LIKE 'max_allowed_packet'");
            if ($max_packet_result) {
                // Extract the numeric value from the result
                if (preg_match('/(\d+)/', $max_packet_result, $matches)) {
                    $max_packet_size = (int)$matches[1];
                }
            }
        } catch (Exception $e) {
            error_log('GA4 Insights - Error getting max_allowed_packet: ' . $e->getMessage());
        }
        
        // Use a much smaller chunk size to be safe, with minimum fallback
        $safe_chunk_size = max(1024 * 1024, min(512 * 1024, $max_packet_size * 0.1)); // At least 1MB, or 512KB or 10% of max_packet, whichever is smaller
        
        // Check if data exceeds safe chunk size
        $total_size = strlen($ga4_data) + ($comparison_data ? strlen($comparison_data) : 0);
        
        error_log("GA4 Insights - Total data size: " . number_format($total_size) . " bytes");
        error_log("GA4 Insights - Safe chunk size: " . number_format($safe_chunk_size) . " bytes");
        
        if ($total_size > $safe_chunk_size) {
            // Data is too large, we need to chunk it
            return $this->store_ga4_data_chunked($table_name, $property_id, $ga4_data, $comparison_data, $days, $comparison, $expiry_date, $safe_chunk_size);
        }
        
        // Try normal insert first
        $result = $wpdb->insert(
            $table_name,
            array(
                'property_id' => $property_id,
                'ga4_data' => $ga4_data,
                'comparison_data' => $comparison_data,
                'days' => $days,
                'comparison' => $comparison ? 1 : 0,
                'fetch_date' => current_time('mysql'),
                'expiry_date' => $expiry_date
            ),
            array('%s', '%s', '%s', '%d', '%d', '%s', '%s')
        );
        
        if ($result === false) {
            $error = $wpdb->last_error;
            if (strpos($error, 'max_allowed_packet') !== false) {
                // Fall back to chunked storage with smaller chunks
                return $this->store_ga4_data_chunked($table_name, $property_id, $ga4_data, $comparison_data, $days, $comparison, $expiry_date, $safe_chunk_size);
            }
            return new \WP_Error('insert_failed', $error);
        }
        
        return true;
    }

    /**
     * Store GA4 data using chunking for very large datasets
     *
     * @param string $table_name The table name
     * @param string $property_id The property ID
     * @param string $ga4_data The GA4 data
     * @param string|null $comparison_data The comparison data
     * @param int $days The number of days
     * @param bool $comparison Whether this is comparison data
     * @param string $expiry_date The expiry date
     * @param int $chunk_size The chunk size to use
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    private function store_ga4_data_chunked($table_name, $property_id, $ga4_data, $comparison_data, $days, $comparison, $expiry_date, $chunk_size = 512 * 1024) {
        global $wpdb;
        
        // Ensure chunk size is valid
        if ($chunk_size <= 0) {
            error_log("GA4 Insights - Invalid chunk size: {$chunk_size}, using default 1MB");
            $chunk_size = 1024 * 1024; // Default to 1MB
        }
        
        error_log("GA4 Insights - Starting chunked storage for property: {$property_id}");
        error_log("GA4 Insights - Chunk size: " . number_format($chunk_size) . " bytes");
        error_log("GA4 Insights - GA4 data size: " . number_format(strlen($ga4_data)) . " bytes");
        error_log("GA4 Insights - Comparison data size: " . number_format(strlen($comparison_data ?? '')) . " bytes");
        
        // Start transaction
        $wpdb->query('START TRANSACTION');
        
        try {
            // First, delete any existing data for this property
            $wpdb->delete(
                $table_name,
                array('property_id' => $property_id),
                array('%s')
            );
            
            // Also delete any existing chunked data
            $wpdb->query($wpdb->prepare(
                "DELETE FROM {$table_name} WHERE property_id LIKE %s",
                $property_id . '_chunk_%'
            ));
            
            // Split large data into smaller chunks
            $ga4_chunks = str_split($ga4_data, $chunk_size);
            $comparison_chunks = $comparison_data ? str_split($comparison_data, $chunk_size) : array();
            
            error_log("GA4 Insights - Created " . count($ga4_chunks) . " GA4 chunks and " . count($comparison_chunks) . " comparison chunks");
            
            // Store main data chunks
            foreach ($ga4_chunks as $index => $chunk) {
                $chunk_size_actual = strlen($chunk);
                error_log("GA4 Insights - Inserting GA4 chunk {$index} with size: " . number_format($chunk_size_actual) . " bytes");
                
                $result = $wpdb->insert(
                    $table_name,
                    array(
                        'property_id' => $property_id . '_chunk_' . $index,
                        'ga4_data' => $chunk,
                        'comparison_data' => isset($comparison_chunks[$index]) ? $comparison_chunks[$index] : null,
                        'days' => $days,
                        'comparison' => $comparison ? 1 : 0,
                        'fetch_date' => current_time('mysql'),
                        'expiry_date' => $expiry_date
                    ),
                    array('%s', '%s', '%s', '%d', '%d', '%s', '%s')
                );
                
                if ($result === false) {
                    $error = $wpdb->last_error;
                    error_log("GA4 Insights - Failed to insert GA4 chunk {$index}: {$error}");
                    throw new \Exception('Failed to insert chunk ' . $index . ': ' . $error);
                }
            }
            
            // Store remaining comparison chunks if any
            for ($i = count($ga4_chunks); $i < count($comparison_chunks); $i++) {
                $chunk_size_actual = strlen($comparison_chunks[$i]);
                error_log("GA4 Insights - Inserting comparison chunk {$i} with size: " . number_format($chunk_size_actual) . " bytes");
                
                $result = $wpdb->insert(
                    $table_name,
                    array(
                        'property_id' => $property_id . '_chunk_' . $i,
                        'ga4_data' => '',
                        'comparison_data' => $comparison_chunks[$i],
                        'days' => $days,
                        'comparison' => $comparison ? 1 : 0,
                        'fetch_date' => current_time('mysql'),
                        'expiry_date' => $expiry_date
                    ),
                    array('%s', '%s', '%s', '%d', '%d', '%s', '%s')
                );
                
                if ($result === false) {
                    $error = $wpdb->last_error;
                    error_log("GA4 Insights - Failed to insert comparison chunk {$i}: {$error}");
                    throw new \Exception('Failed to insert comparison chunk ' . $i . ': ' . $error);
                }
            }
            
            $wpdb->query('COMMIT');
            error_log("GA4 Insights - Successfully completed chunked storage for property: {$property_id}");
            return true;
            
        } catch (\Exception $e) {
            $wpdb->query('ROLLBACK');
            error_log("GA4 Insights - Chunked storage failed for property {$property_id}: " . $e->getMessage());
            return new \WP_Error('chunked_insert_failed', $e->getMessage());
        }
    }

    /**
     * Retrieve GA4 data with automatic decompression and chunk reassembly
     *
     * @param string $property_id The property ID
     * @return array|WP_Error The GA4 data array or WP_Error on failure
     */
    public function get_ga4_data_from_storage($property_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_data';
        
        // Check if data is chunked
        $chunked_data = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table_name} WHERE property_id LIKE %s ORDER BY property_id",
            $property_id . '_chunk_%'
        ));
        
        if (!empty($chunked_data)) {
            // Reassemble chunked data
            $ga4_data = '';
            $comparison_data = '';
            
            foreach ($chunked_data as $chunk) {
                $ga4_data .= $chunk->ga4_data;
                if ($chunk->comparison_data) {
                    $comparison_data .= $chunk->comparison_data;
                }
            }
            
            // Decompress if necessary
            $ga4_data = $this->decompress_data_from_storage($ga4_data);
            $comparison_data = $comparison_data ? $this->decompress_data_from_storage($comparison_data) : null;
            
            return array(
                'ga4_data' => json_decode($ga4_data, true),
                'comparison_data' => $comparison_data ? json_decode($comparison_data, true) : null
            );
        } else {
            // Get single record
            $data = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$table_name} WHERE property_id = %s",
                $property_id
            ));
            
            if (!$data) {
                return new \WP_Error('no_data_found', 'No data found for property: ' . $property_id);
            }
            
            // Decompress if necessary
            $ga4_data = $this->decompress_data_from_storage($data->ga4_data);
            $comparison_data = $data->comparison_data ? $this->decompress_data_from_storage($data->comparison_data) : null;
            
            return array(
                'ga4_data' => json_decode($ga4_data, true),
                'comparison_data' => $comparison_data ? json_decode($comparison_data, true) : null
            );
        }
    }

    /**
     * Check MySQL settings and log them for debugging
     */
    private function log_mysql_settings() {
        global $wpdb;
        
        // Get max_allowed_packet value with better error handling
        $max_packet_size = 16 * 1024 * 1024; // Default to 16MB
        
        try {
            $max_packet_result = $wpdb->get_var("SHOW VARIABLES LIKE 'max_allowed_packet'");
            if ($max_packet_result) {
                // Extract the numeric value from the result
                if (preg_match('/(\d+)/', $max_packet_result, $matches)) {
                    $max_packet_size = (int)$matches[1];
                }
            }
        } catch (Exception $e) {
            error_log('GA4 Insights - Error getting max_allowed_packet: ' . $e->getMessage());
        }
        
        error_log("GA4 Insights - MySQL max_allowed_packet: " . number_format($max_packet_size) . " bytes (" . number_format($max_packet_size / 1024 / 1024, 1) . " MB)");
        
        // Check other relevant settings with error handling
        try {
            $innodb_log_file_size_result = $wpdb->get_var("SHOW VARIABLES LIKE 'innodb_log_file_size'");
            if ($innodb_log_file_size_result) {
                // Extract numeric value safely
                if (preg_match('/(\d+)/', $innodb_log_file_size_result, $matches)) {
                    $innodb_log_file_size = (int)$matches[1];
                    error_log("GA4 Insights - MySQL innodb_log_file_size: " . number_format($innodb_log_file_size) . " bytes");
                }
            }
        } catch (Exception $e) {
            error_log('GA4 Insights - Error getting innodb_log_file_size: ' . $e->getMessage());
        }
        
        try {
            $max_connections_result = $wpdb->get_var("SHOW VARIABLES LIKE 'max_connections'");
            if ($max_connections_result) {
                // Extract numeric value safely
                if (preg_match('/(\d+)/', $max_connections_result, $matches)) {
                    $max_connections = (int)$matches[1];
                    error_log("GA4 Insights - MySQL max_connections: " . $max_connections);
                }
            }
        } catch (Exception $e) {
            error_log('GA4 Insights - Error getting max_connections: ' . $e->getMessage());
        }
    }

    /**
     * Reduce GA4 data size by keeping only essential information
     *
     * @param array $ga4_data The full GA4 data array
     * @return array The reduced GA4 data array
     */
    private function reduce_ga4_data_for_storage($ga4_data) {
        if (!is_array($ga4_data)) {
            return $ga4_data;
        }

        $reduced_data = array();

        // Keep essential headers
        if (isset($ga4_data['dimensionHeaders'])) {
            $reduced_data['dimensionHeaders'] = $ga4_data['dimensionHeaders'];
        }
        if (isset($ga4_data['metricHeaders'])) {
            $reduced_data['metricHeaders'] = $ga4_data['metricHeaders'];
        }

        // Keep date ranges
        if (isset($ga4_data['dateRanges'])) {
            $reduced_data['dateRanges'] = $ga4_data['dateRanges'];
        }

        // Reduce rows data - keep only top performing pages and essential metrics
        if (isset($ga4_data['rows']) && is_array($ga4_data['rows'])) {
            $reduced_rows = $this->reduce_rows_data($ga4_data['rows']);
            $reduced_data['rows'] = $reduced_rows;
        }

        // Keep totals if available
        if (isset($ga4_data['totals'])) {
            $reduced_data['totals'] = $ga4_data['totals'];
        }

        // Keep advanced metrics summary only (not full data)
        if (isset($ga4_data['advanced_metrics'])) {
            $reduced_data['advanced_metrics'] = $this->reduce_advanced_metrics($ga4_data['advanced_metrics']);
        }

        // Add metadata about reduction
        $reduced_data['_metadata'] = array(
            'reduced' => true,
            'original_rows_count' => isset($ga4_data['rows']) ? count($ga4_data['rows']) : 0,
            'reduced_rows_count' => isset($reduced_data['rows']) ? count($reduced_data['rows']) : 0,
            'reduction_timestamp' => current_time('mysql')
        );

        return $reduced_data;
    }

    /**
     * Reduce rows data by keeping only top performing pages
     * Memory-optimized version that processes data efficiently
     *
     * @param array $rows The full rows array
     * @return array The reduced rows array
     */
    private function reduce_rows_data($rows) {
        if (empty($rows) || !is_array($rows)) {
            return $rows;
        }

        $row_count = count($rows);
        
        // If rows are already small, just reduce metrics without sorting
        if ($row_count <= 100) {
            $reduced_rows = array();
            foreach ($rows as $row) {
                $reduced_row = array();
                
                if (isset($row['dimensionValues'])) {
                    $reduced_row['dimensionValues'] = $row['dimensionValues'];
                }

                if (isset($row['metricValues'])) {
                    $reduced_row['metricValues'] = array_slice($row['metricValues'], 0, 5);
                }

                $reduced_rows[] = $reduced_row;
            }
            
            unset($rows);
            if (function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }
            return $reduced_rows;
        }

        // For large datasets, use a more memory-efficient approach
        // Build an index of top rows without full sorting
        $row_scores = array();
        $max_rows_to_process = min(500, $row_count); // Limit processing
        
        foreach ($rows as $index => $row) {
            if ($index >= $max_rows_to_process) {
                break; // Stop early for very large datasets
            }
            
            $views = isset($row['metricValues'][0]['value']) ? (int)$row['metricValues'][0]['value'] : 0;
            $row_scores[$index] = $views;
        }

        // Sort only the indices, not the full rows
        arsort($row_scores);
        $top_indices = array_slice(array_keys($row_scores), 0, 100, true);

        // Build reduced rows from top indices
        $reduced_rows = array();
        foreach ($top_indices as $index) {
            if (!isset($rows[$index])) {
                continue;
            }
            
            $row = $rows[$index];
            $reduced_row = array();
            
            if (isset($row['dimensionValues'])) {
                $reduced_row['dimensionValues'] = $row['dimensionValues'];
            }

            if (isset($row['metricValues'])) {
                $reduced_row['metricValues'] = array_slice($row['metricValues'], 0, 5);
            }

            $reduced_rows[] = $reduced_row;
        }

        // Free memory
        unset($rows, $row_scores, $top_indices);
        if (function_exists('gc_collect_cycles')) {
            gc_collect_cycles();
        }

        return $reduced_rows;
    }

    /**
     * Reduce advanced metrics to summary only
     *
     * @param array $advanced_metrics The full advanced metrics array
     * @return array The reduced advanced metrics array
     */
    private function reduce_advanced_metrics($advanced_metrics) {
        if (!is_array($advanced_metrics)) {
            return $advanced_metrics;
        }

        $reduced_metrics = array();

        // Keep only summary data, not detailed breakdowns
        foreach ($advanced_metrics as $metric_key => $metric_data) {
            if (is_array($metric_data)) {
                // Keep only totals or summary data
                if (isset($metric_data['total'])) {
                    $reduced_metrics[$metric_key] = array('total' => $metric_data['total']);
                } elseif (isset($metric_data['summary'])) {
                    $reduced_metrics[$metric_key] = array('summary' => $metric_data['summary']);
                } else {
                    // Keep only first few items if it's an array
                    $reduced_metrics[$metric_key] = array_slice($metric_data, 0, 10);
                }
            } else {
                $reduced_metrics[$metric_key] = $metric_data;
            }
        }

        return $reduced_metrics;
    }

    /**
     * Check if data should be reduced based on size
     * Uses lightweight estimation to avoid memory exhaustion from JSON encoding
     *
     * @param array $data The data to check
     * @return bool Whether data should be reduced
     */
    private function should_reduce_data($data) {
        if (!is_array($data)) {
            return false;
        }

        // Early reduction based on row count (most memory-efficient check)
        if (isset($data['rows']) && is_array($data['rows'])) {
            $row_count = count($data['rows']);
            // If we have more than 500 rows, reduce immediately
            if ($row_count > 500) {
                return true;
            }
        }

        // Lightweight size estimation without full JSON encoding
        $estimated_size = $this->estimate_data_size($data);
        $threshold = 1024 * 1024; // 1MB threshold
        
        return $estimated_size > $threshold;
    }

    /**
     * Estimate data size without encoding to JSON (memory-efficient)
     *
     * @param mixed $data The data to estimate
     * @return int Estimated size in bytes
     */
    private function estimate_data_size($data) {
        if (!is_array($data)) {
            return strlen((string)$data);
        }

        $size = 0;
        $max_depth = 5; // Limit recursion depth
        $max_items = 100; // Limit items to check per array
        
        $estimate_recursive = function($item, $depth = 0) use (&$estimate_recursive, &$max_depth, &$max_items) {
            if ($depth > $max_depth) {
                return 100; // Estimate for deep nesting
            }

            if (is_array($item)) {
                $item_size = 0;
                $count = 0;
                foreach ($item as $key => $value) {
                    if ($count++ >= $max_items) {
                        // Estimate remaining items
                        $remaining = count($item) - $max_items;
                        $avg_item_size = $item_size / max(1, $count - 1);
                        $item_size += $remaining * $avg_item_size;
                        break;
                    }
                    $item_size += strlen((string)$key) + 2; // Key + separators
                    $item_size += $estimate_recursive($value, $depth + 1);
                }
                return $item_size + 50; // Array overhead
            } else {
                return strlen((string)$item) + 10; // Value + overhead
            }
        };

        return $estimate_recursive($data);
    }

    /**
     * Log data reduction statistics
     * Uses lightweight estimation to avoid memory exhaustion
     *
     * @param array $original_data The original data
     * @param array $reduced_data The reduced data
     */
    private function log_data_reduction_stats($original_data, $reduced_data) {
        // Use lightweight estimation instead of JSON encoding to save memory
        $original_size = $this->estimate_data_size($original_data);
        $reduced_size = $this->estimate_data_size($reduced_data);
        
        // Get row counts for more accurate reporting
        $original_rows = isset($original_data['rows']) && is_array($original_data['rows']) ? count($original_data['rows']) : 0;
        $reduced_rows = isset($reduced_data['rows']) && is_array($reduced_data['rows']) ? count($reduced_data['rows']) : 0;
        
        $reduction_percentage = $original_size > 0 ? (($original_size - $reduced_size) / $original_size) * 100 : 0;
        
        error_log(sprintf(
            'GA4 Insights - Data reduction: ~%s -> ~%s bytes (%.1f%% reduction), Rows: %d -> %d',
            number_format($original_size),
            number_format($reduced_size),
            $reduction_percentage,
            $original_rows,
            $reduced_rows
        ));
        
        // Free memory
        unset($original_size, $reduced_size);
        if (function_exists('gc_collect_cycles')) {
            gc_collect_cycles();
        }
    }

    /**
     * Get user data from session_key for admin notifications
     *
     * @param string $session_key The session key to look up
     * @return array Array containing user_email and property_name, or empty strings if not found
     */
    public static function get_user_data_from_session_key($session_key) {
        global $wpdb;
        
        error_log('GA4 Insights - [SESSION DATA RETRIEVAL] Starting user data retrieval from session_key: ' . $session_key);
        
        if (empty($session_key)) {
            error_log('GA4 Insights - [SESSION DATA RETRIEVAL] Session key is empty, cannot retrieve user data');
            return array('user_email' => '', 'property_name' => '');
        }
        
        try {
            // First try to get data from user_reports table
            error_log('GA4 Insights - [SESSION DATA RETRIEVAL] Querying user_reports table for session_key: ' . $session_key);
            
            $user_report_data = $wpdb->get_row($wpdb->prepare(
                "SELECT user_email, property_name 
                FROM {$wpdb->prefix}ga4_insights_user_reports 
                WHERE session_key = %s 
                ORDER BY created_at DESC 
                LIMIT 1",
                $session_key
            ));
            
            if ($user_report_data) {
                $user_email = $user_report_data->user_email ?? '';
                $property_name = $user_report_data->property_name ?? '';
                
                error_log('GA4 Insights - [SESSION DATA RETRIEVAL] Found user_reports record for session_key: ' . $session_key);
                error_log('GA4 Insights - [SESSION DATA RETRIEVAL] User email from user_reports: ' . $user_email);
                error_log('GA4 Insights - [SESSION DATA RETRIEVAL] Property name from user_reports: ' . $property_name);
                
                // If property_name is empty, try to get it from auth_details table
                if (empty($property_name) && !empty($user_email)) {
                    error_log('GA4 Insights - [SESSION DATA RETRIEVAL] Property name is empty, attempting fallback to auth_details table for user_email: ' . $user_email);
                    
                    $auth_data = $wpdb->get_row($wpdb->prepare(
                        "SELECT property_name 
                        FROM {$wpdb->prefix}ga4_insights_auth_details 
                        WHERE user_email = %s 
                        ORDER BY updated_at DESC 
                        LIMIT 1",
                        $user_email
                    ));
                    
                    if ($auth_data) {
                        $property_name = $auth_data->property_name ?? '';
                        error_log('GA4 Insights - [SESSION DATA RETRIEVAL] Retrieved property_name from auth_details fallback: ' . $property_name);
                    } else {
                        error_log('GA4 Insights - [SESSION DATA RETRIEVAL] No auth_details record found for user_email: ' . $user_email);
                    }
                }
                
                error_log('GA4 Insights - [SESSION DATA RETRIEVAL] Final user data retrieved: user_email=' . $user_email . ', property_name=' . $property_name);
                
                return array(
                    'user_email' => $user_email,
                    'property_name' => $property_name
                );
            }
            
            error_log('GA4 Insights - [SESSION DATA RETRIEVAL] No user_reports record found for session_key: ' . $session_key);
            return array('user_email' => '', 'property_name' => '');
            
        } catch (\Exception $e) {
            error_log('GA4 Insights - [SESSION DATA RETRIEVAL] Exception during user data retrieval from session_key ' . $session_key . ': ' . $e->getMessage());
            return array('user_email' => '', 'property_name' => '');
        }
    }

    /**
     * Send admin notification with enhanced data retrieval from session_key
     *
     * @param string $user_email The user's email address (if available)
     * @param string $property_name The GA4 property name (if available)
     * @param string $failure_step The step where failure occurred
     * @param string $reason The reason for failure
     * @param string $process_type The type of process that failed
     * @param string $session_key Optional session key to retrieve user data if user_email/property_name are empty
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    public static function send_admin_notification_with_session_data($user_email = '', $property_name = '', $failure_step = '', $reason = '', $process_type = 'unknown', $session_key = '') {
        error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] Starting enhanced admin notification process');
        error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] Initial parameters:');
        error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] - user_email: ' . $user_email);
        error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] - property_name: ' . $property_name);
        error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] - failure_step: ' . $failure_step);
        error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] - reason: ' . $reason);
        error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] - process_type: ' . $process_type);
        error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] - session_key: ' . $session_key);
        
        try {
            // If user_email or property_name are empty, try to get them from session_key
            if ((empty($user_email) || empty($property_name)) && !empty($session_key)) {
                error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] User email or property name is empty, attempting session_key data retrieval');
                
                $user_data = self::get_user_data_from_session_key($session_key);
                
                // Use retrieved data if original values are empty
                if (empty($user_email) && !empty($user_data['user_email'])) {
                    $user_email = $user_data['user_email'];
                    error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] Retrieved user_email from session_key: ' . $user_email);
                }
                
                if (empty($property_name) && !empty($user_data['property_name'])) {
                    $property_name = $user_data['property_name'];
                    error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] Retrieved property_name from session_key: ' . $property_name);
                }
            }
            
            error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] Final parameters for admin notification:');
            error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] - user_email: ' . $user_email);
            error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] - property_name: ' . $property_name);
            error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] - failure_step: ' . $failure_step);
            error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] - reason: ' . $reason);
            error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] - process_type: ' . $process_type);
            error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] - session_key: ' . $session_key);
            
            // Create email handler and send notification
            $email_handler = new \GA4_Insights\Email_Handler();
            $result = $email_handler->send_admin_notification($user_email, $property_name, $failure_step, $reason, $process_type, $session_key);
            
            if (is_wp_error($result)) {
                error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] Admin notification failed: ' . $result->get_error_message());
            } else {
                error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] Admin notification sent successfully');
            }
            
            return $result;
            
        } catch (\Exception $e) {
            error_log('GA4 Insights - [ENHANCED ADMIN NOTIFICATION] Exception during enhanced admin notification process: ' . $e->getMessage());
            return new \WP_Error('admin_notification_failed', $e->getMessage());
        }
    }

    private function resolve_website_type(string $property_id): string {
        global $wpdb;

        $clean_property_id = str_replace('properties/', '', $property_id);
        $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
        $subscribers_table = $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates';

        $website_type = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT website_type FROM {$auth_table} WHERE property_id = %s ORDER BY id DESC LIMIT 1",
                $clean_property_id
            )
        );

        if (!empty($website_type)) {
            return $website_type;
        }

        $website_type = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT website_type FROM {$subscribers_table} WHERE property_id = %s ORDER BY id DESC LIMIT 1",
                $clean_property_id
            )
        );

        if (!empty($website_type)) {
            return $website_type;
        }

        return 'general';
    }
} 