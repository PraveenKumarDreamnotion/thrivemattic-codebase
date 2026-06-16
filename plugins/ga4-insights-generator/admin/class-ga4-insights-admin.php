<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @since      1.0.0
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/admin
 */

namespace GA4_Insights;

class Admin {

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
     * @param    string    $plugin_name       The name of this plugin.
     * @param    string    $version           The version of this plugin.
     */
    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;

        // Add admin menu
        add_action('admin_menu', array($this, 'add_plugin_admin_menu'));
        
        // Add admin scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_styles'));
        
        // Add AJAX actions
        add_action('init', array($this, 'add_ajax_actions'));

        // Add action to handle settings updates
        add_action('update_option_ga4_insights_weekly_update_day', array($this, 'reschedule_weekly_cron'), 10, 2);
        add_action('update_option_ga4_insights_weekly_update_time', array($this, 'reschedule_weekly_cron'), 10, 2);

        // Sync weekly update day/time to custom table after save
        add_action('update_option_ga4_insights_weekly_update_day', function($old, $new) {
            ga4_update_option('ga4_insights_weekly_update_day', $new);
        }, 10, 2);
        add_action('update_option_ga4_insights_weekly_update_time', function($old, $new) {
            ga4_update_option('ga4_insights_weekly_update_time', $new);
        }, 10, 2);
    }

    /**
     * Register the stylesheets for the admin area.
     *
     * @since    1.0.0
     */
    public function enqueue_styles() {
        wp_enqueue_style(
            $this->plugin_name,
            plugin_dir_url(__FILE__) . 'css/ga4-insights-admin.css',
            array(),
            $this->version,
            'all'
        );
    }

    /**
     * Register the JavaScript for the admin area.
     *
     * @since    1.0.0
     */
    public function enqueue_scripts($hook) {
        // Debug information
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('GA4 Insights: Enqueuing admin scripts on hook: ' . $hook);
        }

        // Only load on our plugin's admin pages
        if (strpos($hook, 'ga4-insights') === false) {
            return;
        }

        // Debug information
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('GA4 Insights: Loading admin scripts');
        }

        wp_enqueue_script(
            'ga4-insights-admin',
            plugin_dir_url(__FILE__) . 'js/ga4-insights-admin.js',
            array('jquery'),
            $this->version . '.' . time(),  // Add timestamp to prevent caching during debugging
            true  // Load in footer for better performance
        );

        // Add inline script to verify loading
        wp_add_inline_script(
            'ga4-insights-admin',
            'console.log("GA4 Insights: Admin script loaded successfully");',
            'before'
        );

        wp_localize_script(
            'ga4-insights-admin',
            'ga4_insights_admin',
            array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('ga4_insights_admin_nonce'),
                'i18n' => array(
                    'error' => __('An error occurred. Please try again.', 'ga4-insights-generator'),
                    'success' => __('Operation completed successfully.', 'ga4-insights-generator'),
                    'confirm_delete' => __('Are you sure you want to delete this report?', 'ga4-insights-generator')
                ),
                'debug' => defined('WP_DEBUG') && WP_DEBUG
            )
        );

        $localize_data = array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ga4_insights_nonce'),
            'bypass_cloudflare' => ga4_get_option('ga4_insights_bypass_cloudflare', false)
        );

        $localize_data = apply_filters('ga4_insights_public_localize_data', $localize_data);

        wp_localize_script(
            'ga4-insights-public',
            'ga4_insights_public',
            $localize_data
        );
    }

    /**
     * Add plugin admin menu.
     *
     * @since    1.0.0
     */
    public function add_plugin_admin_menu() {
        add_menu_page(
            __('GA4 Insights Generator', 'ga4-insights-generator'),
            __('GA4 Insights', 'ga4-insights-generator'),
            'manage_options',
            $this->plugin_name,
            array($this, 'display_plugin_admin_page'),
            'dashicons-chart-area',
            65
        );

        add_submenu_page(
            $this->plugin_name,
            __('Settings', 'ga4-insights-generator'),
            __('Settings', 'ga4-insights-generator'),
            'manage_options',
            $this->plugin_name . '-settings',
            array($this, 'display_plugin_admin_settings')
        );

        add_submenu_page(
            $this->plugin_name,
            __('Reports', 'ga4-insights-generator'),
            __('Reports', 'ga4-insights-generator'),
            'manage_options',
            $this->plugin_name . '-reports',
            array($this, 'display_plugin_admin_reports')
        );

        add_submenu_page(
            $this->plugin_name,
            __('Subscribers', 'ga4-insights-generator'),
            __('Subscribers', 'ga4-insights-generator'),
            'manage_options',
            $this->plugin_name . '-subscribers',
            array($this, 'display_plugin_admin_subscribers')
        );

        add_submenu_page(
            $this->plugin_name,
            __('Users', 'ga4-insights-generator'),
            __('Users', 'ga4-insights-generator'),
            'manage_options',
            $this->plugin_name . '-users',
            array($this, 'display_plugin_admin_users')
        );

        add_submenu_page(
            $this->plugin_name,
            __('Logs', 'ga4-insights-generator'),
            __('Logs', 'ga4-insights-generator'),
            'manage_options',
            $this->plugin_name . '-logs',
            array($this, 'display_plugin_admin_logs')
        );

        // Add test page for website type detection (only in debug mode)
        // if (defined('WP_DEBUG') && WP_DEBUG) {
        //     add_submenu_page(
        //         $this->plugin_name,
        //         __('Test Website Type Detection', 'ga4-insights-generator'),
        //         __('Test Detection', 'ga4-insights-generator'),
        //         'manage_options',
        //         'ga4-insights-test-detection',
        //         array($this, 'test_website_type_detection')
        //     );
        // }
    }

    /**
     * Register plugin settings.
     *
     * @since    1.0.0
     */
    public function register_settings() {
        register_setting(
            'ga4_insights_settings',
            'ga4_insights_openai_api_key',
            array(
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default' => ''
            )
        );

        register_setting(
            'ga4_insights_settings',
            'ga4_insights_google_client_id',
            array(
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default' => ''
            )
        );

        register_setting(
            'ga4_insights_settings',
            'ga4_insights_google_client_secret',
            array(
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default' => ''
            )
        );

        register_setting(
            'ga4_insights_settings',
            'ga4_insights_report_retention_days',
            array(
                'type' => 'integer',
                'sanitize_callback' => 'absint',
                'default' => 30
            )
        );

        // Add Brevo API settings
        register_setting(
            'ga4_insights_settings',
            'ga4_insights_brevo_api_key',
            array(
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default' => ''
            )
        );

        // Add sender email setting
        register_setting(
            'ga4_insights_settings',
            'ga4_insights_sender_email',
            array(
                'type' => 'string',
                'sanitize_callback' => 'sanitize_email',
                'default' => get_option('admin_email')
            )
        );

        // Add sender name setting
        register_setting(
            'ga4_insights_settings',
            'ga4_insights_sender_name',
            array(
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default' => 'thrivemattic'
            )
        );

        // Add Weekly Update Day setting
        register_setting(
            'ga4_insights_settings',
            'ga4_insights_weekly_update_day',
            array(
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default' => 'monday'
            )
        );

        // Add Weekly Update Time setting
        register_setting(
            'ga4_insights_settings',
            'ga4_insights_weekly_update_time',
            array(
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default' => '10:00'
            )
        );

        // Add this in the register_settings() method after the report_retention_days registration
        register_setting(
            'ga4_insights_settings',
            'ga4_insights_subscriber_report_period',
            array(
                'type' => 'integer',
                'sanitize_callback' => 'absint',
                'default' => 7
            )
        );

        // Add this in the register_settings() method, with the other settings registrations
        register_setting(
            'ga4_insights_settings',
            'ga4_insights_upgrade_page_url',
            array(
                'type' => 'string',
                'sanitize_callback' => 'esc_url_raw',
                'default' => ''
            )
        );

        // Add this in the register_settings() method, with the other settings registrations
        register_setting(
            'ga4_insights_settings',
            'ga4_insights_single_report_mode',
            array(
                'type' => 'boolean',
                'sanitize_callback' => 'rest_sanitize_boolean',
                'default' => true
            )
        );

        // Add admin notification emails setting
        register_setting(
            'ga4_insights_settings',
            'ga4_insights_admin_notification_emails',
            array(
                'type' => 'string',
                'sanitize_callback' => array($this, 'sanitize_admin_emails'),
                'default' => ''
            )
        );

        add_settings_section(
            'ga4_insights_api_settings',
            __('API Settings', 'ga4-insights-generator'),
            array($this, 'render_api_settings_section'),
            'ga4_insights_settings'
        );

        add_settings_field(
            'ga4_insights_openai_api_key',
            __('OpenAI API Key', 'ga4-insights-generator'),
            array($this, 'render_openai_api_key_field'),
            'ga4_insights_settings',
            'ga4_insights_api_settings'
        );

        add_settings_field(
            'ga4_insights_google_client_id',
            __('Google Client ID', 'ga4-insights-generator'),
            array($this, 'render_google_client_id_field'),
            'ga4_insights_settings',
            'ga4_insights_api_settings'
        );

        add_settings_field(
            'ga4_insights_google_client_secret',
            __('Google Client Secret', 'ga4-insights-generator'),
            array($this, 'render_google_client_secret_field'),
            'ga4_insights_settings',
            'ga4_insights_api_settings'
        );

        add_settings_field(
            'ga4_insights_report_retention_days',
            __('Report Retention (Days)', 'ga4-insights-generator'),
            array($this, 'render_report_retention_field'),
            'ga4_insights_settings',
            'ga4_insights_api_settings'
        );

        // Add this after the report_retention_days field registration
        add_settings_field(
            'ga4_insights_subscriber_report_period',
            __('Report Period For Subscriber (Days)', 'ga4-insights-generator'),
            array($this, 'render_subscriber_report_period_field'),
            'ga4_insights_settings',
            'ga4_insights_api_settings'
        );

        // Add Weekly Update Day field
        add_settings_field(
            'ga4_insights_weekly_update_day',
            __('Weekly Update Day', 'ga4-insights-generator'),
            array($this, 'render_weekly_update_day_field'),
            'ga4_insights_settings',
            'ga4_insights_api_settings'
        );

        // Add Weekly Update Time field
        add_settings_field(
            'ga4_insights_weekly_update_time',
            __('Weekly Update Time (IST)', 'ga4-insights-generator'),
            array($this, 'render_weekly_update_time_field'),
            'ga4_insights_settings',
            'ga4_insights_api_settings'
        );

        // Add this in the register_settings() method, with the other settings registrations
        add_settings_field(
            'ga4_insights_upgrade_page_url',
            __('Upgrade Page URL', 'ga4-insights-generator'),
            array($this, 'render_upgrade_page_url_field'),
            'ga4_insights_settings',
            'ga4_insights_api_settings'
        );

        // Add this in the register_settings() method, with the other settings registrations
        add_settings_field(
            'ga4_insights_single_report_mode',
            __('Allow Only One Report at a Time', 'ga4-insights-generator'),
            array($this, 'render_single_report_mode_field'),
            'ga4_insights_settings',
            'ga4_insights_api_settings'
        );

        // Add admin notification emails field
        add_settings_field(
            'ga4_insights_admin_notification_emails',
            __('Admin Notification Emails', 'ga4-insights-generator'),
            array($this, 'render_admin_notification_emails_field'),
            'ga4_insights_settings',
            'ga4_insights_api_settings'
        );

        // Add Brevo API settings
        add_settings_section(
            'ga4_insights_brevo_settings',
            __('Brevo Integration Settings', 'ga4-insights-generator'),
            array($this, 'render_brevo_settings_section'),
            'ga4_insights_settings'
        );

        add_settings_field(
            'ga4_insights_brevo_api_key',
            __('Brevo API Key', 'ga4-insights-generator'),
            array($this, 'render_brevo_api_key_field'),
            'ga4_insights_settings',
            'ga4_insights_brevo_settings'
        );

        // Add sender email setting
        add_settings_field(
            'ga4_insights_sender_email',
            __('Sender Email', 'ga4-insights-generator'),
            array($this, 'render_sender_email_field'),
            'ga4_insights_settings',
            'ga4_insights_api_settings'
        );

        // Add sender name field
        add_settings_field(
            'ga4_insights_sender_name',
            __('Sender Name', 'ga4-insights-generator'),
            array($this, 'render_sender_name_field'),
            'ga4_insights_settings',
            'ga4_insights_api_settings'
        );

        // Add Cloudflare integration settings
        $this->add_cloudflare_bypass_settings();
    }

    /**
     * Render the API settings section.
     *
     * @since    1.0.0
     */
    public function render_api_settings_section() {
        echo '<p>' . esc_html__('Configure your API settings below.', 'ga4-insights-generator') . '</p>';
    }

    /**
     * Render the OpenAI API key field.
     *
     * @since    1.0.0
     */
    public function render_openai_api_key_field() {
        $api_key = ga4_get_option('ga4_insights_openai_api_key');
        ?>
        <input type="password"
               name="ga4_insights_openai_api_key"
               id="ga4_insights_openai_api_key"
               value="<?php echo esc_attr($api_key); ?>"
               class="regular-text">
        <p class="description">
            <?php esc_html_e('Enter your OpenAI API key. Get one from https://platform.openai.com/api-keys', 'ga4-insights-generator'); ?>
        </p>
        <?php
    }

    /**
     * Render the Google Client ID field.
     *
     * @since    1.0.0
     */
    public function render_google_client_id_field() {
        $client_id = ga4_get_option('ga4_insights_google_client_id');
        ?>
        <input type="text"
               name="ga4_insights_google_client_id"
               id="ga4_insights_google_client_id"
               value="<?php echo esc_attr($client_id); ?>"
               class="regular-text">
        <p class="description">
            <?php esc_html_e('Enter your Google OAuth 2.0 Client ID', 'ga4-insights-generator'); ?>
        </p>
        <?php
    }

    /**
     * Render the Google Client Secret field.
     *
     * @since    1.0.0
     */
    public function render_google_client_secret_field() {
        $client_secret = ga4_get_option('ga4_insights_google_client_secret');
        ?>
        <input type="password"
               name="ga4_insights_google_client_secret"
               id="ga4_insights_google_client_secret"
               value="<?php echo esc_attr($client_secret); ?>"
               class="regular-text">
        <p class="description">
            <?php esc_html_e('Enter your Google OAuth 2.0 Client Secret', 'ga4-insights-generator'); ?>
        </p>
        <?php
    }

    /**
     * Render the report retention field.
     *
     * @since    1.0.0
     */
    public function render_report_retention_field() {
        $retention_days = ga4_get_option('ga4_insights_report_retention_days', 30);
        ?>
        <input type="number"
               name="ga4_insights_report_retention_days"
               id="ga4_insights_report_retention_days"
               value="<?php echo esc_attr($retention_days); ?>"
               class="small-text"
               min="1"
               max="365">
        <p class="description">
            <?php esc_html_e('Number of days to keep generated reports', 'ga4-insights-generator'); ?>
        </p>
        <?php
    }

    /**
     * Render the subscriber report period field.
     *
     * @since    1.0.0
     */
    public function render_subscriber_report_period_field() {
        $period_days = ga4_get_option('ga4_insights_subscriber_report_period', 7);
        ?>
        <input type="number"
               name="ga4_insights_subscriber_report_period"
               id="ga4_insights_subscriber_report_period"
               value="<?php echo esc_attr($period_days); ?>"
               class="small-text"
               min="1"
               max="90">
        <p class="description">
            <?php esc_html_e('Number of days of data to include in subscriber reports', 'ga4-insights-generator'); ?>
        </p>
        <?php
    }

    /**
     * Render Weekly Update Day field
     */
    public function render_weekly_update_day_field() {
        $selected_day = ga4_get_option('ga4_insights_weekly_update_day', 'monday');
        $days = array(
            'monday' => __('Monday', 'ga4-insights-generator'),
            'tuesday' => __('Tuesday', 'ga4-insights-generator'),
            'wednesday' => __('Wednesday', 'ga4-insights-generator'),
            'thursday' => __('Thursday', 'ga4-insights-generator'),
            'friday' => __('Friday', 'ga4-insights-generator'),
            'saturday' => __('Saturday', 'ga4-insights-generator'),
            'sunday' => __('Sunday', 'ga4-insights-generator')
        );
        
        // Get next schedule information
        $weekly_reports = new \GA4_Insights\Weekly_Reports();
        $schedule_info = $weekly_reports->get_next_schedule_info();
        ?>
        <select name="ga4_insights_weekly_update_day" id="ga4_insights_weekly_update_day">
            <?php foreach ($days as $value => $label) : ?>
                <option value="<?php echo esc_attr($value); ?>" <?php selected($selected_day, $value); ?>>
                    <?php echo esc_html($label); ?>
                </option>
            <?php endforeach; ?>
        </select>
        
        <?php if ($schedule_info['status'] === 'scheduled') : ?>
            <p class="description" style="color: #008000;">
                <?php echo sprintf(
                    __('Next scheduled run: %s', 'ga4-insights-generator'),
                    esc_html($schedule_info['next_run'])
                ); ?>
            </p>
        <?php else : ?>
            <p class="description" style="color: #cc0000;">
                <?php esc_html_e('Weekly reports are not currently scheduled.', 'ga4-insights-generator'); ?>
            </p>
        <?php endif; ?>
        <?php
    }

    /**
     * Render Weekly Update Time field
     */
    public function render_weekly_update_time_field() {
        $selected_time = ga4_get_option('ga4_insights_weekly_update_time', '10:00');
        ?>
        <input 
            type="time" 
            name="ga4_insights_weekly_update_time" 
            id="ga4_insights_weekly_update_time" 
            value="<?php echo esc_attr($selected_time); ?>"
        >
        <p class="description">
            <?php esc_html_e('Select the time (in IST) to send weekly updates to subscribers.', 'ga4-insights-generator'); ?>
        </p>
        <?php
    }

    /**
     * Render Brevo settings section
     */
    public function render_brevo_settings_section() {
        echo '<p>' . __('Configure your Brevo (formerly Sendinblue) API integration for subscriber management.', 'ga4-insights-generator') . '</p>';
    }

    /**
     * Render Brevo API key field
     */
    public function render_brevo_api_key_field() {
        $api_key = ga4_get_option('ga4_insights_brevo_api_key');
        ?>
        <input type="password" 
               name="ga4_insights_brevo_api_key" 
               value="<?php echo esc_attr($api_key); ?>" 
               class="regular-text"
               autocomplete="new-password">
        <p class="description">
            <?php _e('Enter your Brevo API v3 key. You can find this in your Brevo account under SMTP & API > API Keys.', 'ga4-insights-generator'); ?>
        </p>
        <?php
    }

    /**
     * Render sender email field
     */
    public function render_sender_email_field() {
        $sender_email = ga4_get_option('ga4_insights_sender_email', get_option('admin_email'));
        ?>
        <input type="email" 
               name="ga4_insights_sender_email" 
               value="<?php echo esc_attr($sender_email); ?>" 
               class="regular-text">
        <p class="description">
            <?php _e('Email address that will be used as the sender for report sharing. This email must be verified in your Brevo account.', 'ga4-insights-generator'); ?>
        </p>
        <?php
    }

    /**
     * Render sender name field
     */
    public function render_sender_name_field() {
        $sender_name = get_option('ga4_insights_sender_name', 'thrivemattic');
        ?>
        <input type="text"
               name="ga4_insights_sender_name"
               value="<?php echo esc_attr($sender_name); ?>"
               class="regular-text">
        <p class="description">
            <?php _e('Sender name that will appear in the "From" field of report emails. Default is "thrivemattic".', 'ga4-insights-generator'); ?>
        </p>
        <?php
    }

    /**
     * Render upgrade page URL field
     */
    public function render_upgrade_page_url_field() {
        $upgrade_url = ga4_get_option('ga4_insights_upgrade_page_url');
        ?>
        <input type="url"
               name="ga4_insights_upgrade_page_url"
               id="ga4_insights_upgrade_page_url"
               value="<?php echo esc_url($upgrade_url); ?>"
               class="regular-text">
        <p class="description">
            <?php esc_html_e('Enter the URL where users can upgrade to the premium version. This link will be used in email limits and other premium features promotions.', 'ga4-insights-generator'); ?>
        </p>
        <?php
    }

    /**
     * Render the single report mode field.
     */
    public function render_single_report_mode_field() {
        $value = ga4_get_option('ga4_insights_single_report_mode', true);
        ?>
        <input type="checkbox" name="ga4_insights_single_report_mode" id="ga4_insights_single_report_mode" value="1" <?php checked($value, true); ?> />
        <label for="ga4_insights_single_report_mode">
            <?php esc_html_e('Enable to allow only one report to be generated at a time. Disable to allow multiple concurrent reports.', 'ga4-insights-generator'); ?>
        </label>
        <?php
    }

    /**
     * Render the admin notification emails field.
     */
    public function render_admin_notification_emails_field() {
        $emails = get_option('ga4_insights_admin_notification_emails', '');
        ?>
        <input type="text"
               name="ga4_insights_admin_notification_emails"
               id="ga4_insights_admin_notification_emails"
               value="<?php echo esc_attr($emails); ?>"
               class="regular-text"
               placeholder="admin1@example.com, admin2@example.com, admin3@example.com">
        <p class="description">
            <?php esc_html_e('Enter up to 3 admin email addresses (comma-separated) to receive notifications when report generation or sharing fails.', 'ga4-insights-generator'); ?>
        </p>
        <?php
    }

    /**
     * Sanitize admin notification emails.
     * 
     * @param string $input The input string containing comma-separated emails
     * @return string Sanitized comma-separated email string
     */
    public function sanitize_admin_emails($input) {
        if (empty($input)) {
            return '';
        }

        // Split by comma and clean up
        $emails = array_map('trim', explode(',', $input));
        $emails = array_filter($emails); // Remove empty entries

        // Validate each email and limit to 3
        $valid_emails = array();
        foreach ($emails as $email) {
            if (is_email($email) && count($valid_emails) < 3) {
                $valid_emails[] = sanitize_email($email);
            }
        }

        return implode(', ', $valid_emails);
    }

    /**
     * Display the plugin admin page.
     *
     * @since    1.0.0
     */
    public function display_plugin_admin_page() {
        include_once 'partials/ga4-insights-admin-display.php';
    }

    /**
     * Display the plugin settings page.
     *
     * @since    1.0.0
     */
    public function display_plugin_admin_settings() {
        include_once 'partials/ga4-insights-admin-settings.php';
    }

    /**
     * Display the plugin reports page.
     *
     * @since    1.0.0
     */
    public function display_plugin_admin_reports() {
        include_once 'partials/ga4-insights-admin-reports.php';
    }

    /**
     * Display the subscribers admin page
     */
    public function display_plugin_admin_subscribers() {
        require_once plugin_dir_path(__FILE__) . 'partials/ga4-insights-admin-subscribers.php';
    }

    /**
     * Display the users admin page
     */
    public function display_plugin_admin_users() {
        require_once plugin_dir_path(__FILE__) . 'partials/ga4-insights-admin-users.php';
    }

    /**
     * Display the logs admin page
     */
    public function display_plugin_admin_logs() {
        require_once plugin_dir_path(__FILE__) . 'partials/ga4-insights-admin-logs.php';
    }

    /**
     * Handle get report AJAX request
     */
    public function get_report() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ga4_insights_admin_nonce')) {
            wp_send_json_error('Invalid nonce');
        }

        // Verify report ID
        $report_id = isset($_POST['report_id']) ? intval($_POST['report_id']) : 0;
        if (!$report_id) {
            wp_send_json_error('Invalid report ID');
        }

        // Get report data
        $report = $this->get_report_data($report_id);
        if (is_wp_error($report)) {
            wp_send_json_error($report->get_error_message());
        }

        wp_send_json_success($report);
    }

    /**
     * Add AJAX actions
     */
    public function add_ajax_actions() {
        add_action('wp_ajax_ga4_insights_get_report', array($this, 'get_report'));
        add_action('wp_ajax_ga4_insights_delete_report', array($this, 'delete_report'));
        add_action('wp_ajax_ga4_insights_delete_subscriber', array($this, 'delete_subscriber'));
        add_action('wp_ajax_ga4_insights_send_manual_report', array($this, 'handle_manual_report'));
        add_action('wp_ajax_ga4_insights_toggle_paid_status', array($this, 'toggle_paid_status'));
        add_action('wp_ajax_ga4_insights_update_subscription', array($this, 'update_subscription'));
        add_action('wp_ajax_ga4_insights_cancel_subscription', array($this, 'cancel_subscription'));
        add_action('wp_ajax_ga4_insights_check_expired_subscriptions', array($this, 'check_expired_subscriptions'));
    }

    /**
     * Handle delete report AJAX request
     */
    public function delete_report() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ga4_insights_admin_nonce')) {
            wp_send_json_error('Invalid nonce');
        }

        // Verify report ID
        $report_id = isset($_POST['report_id']) ? intval($_POST['report_id']) : 0;
        if (!$report_id) {
            wp_send_json_error('Invalid report ID');
        }

        global $wpdb;
        
        // Get report data first to handle PDF deletion
        $report = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT report_data FROM {$wpdb->prefix}ga4_insights_reports WHERE report_id = %d",
                $report_id
            )
        );

        if (!$report) {
            wp_send_json_error('Report not found');
        }

        // Delete associated PDF file if it exists
        $report_data = json_decode($report->report_data, true);
        if (!empty($report_data['pdf_path'])) {
            $pdf_path = wp_upload_dir()['basedir'] . '/ga4-insights/' . $report_data['pdf_path'];
            if (file_exists($pdf_path)) {
                unlink($pdf_path);
            }
        }

        // Delete the report from database
        $deleted = $wpdb->delete(
            $wpdb->prefix . 'ga4_insights_reports',
            array('report_id' => $report_id),
            array('%d')
        );

        if ($deleted === false) {
            wp_send_json_error('Failed to delete report from database');
        }

        wp_send_json_success('Report deleted successfully');
    }

    /**
     * Get report data from database
     *
     * @param int $report_id The ID of the report to fetch
     * @return array|WP_Error Report data or error
     */
    private function get_report_data($report_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'ga4_insights_reports';
        
        // Get report data
        $report = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$table_name} WHERE report_id = %d",
                $report_id
            ),
            ARRAY_A
        );
        
        if (!$report) {
            return new \WP_Error('report_not_found', __('Report not found', 'ga4-insights-generator'));
        }
        
        // Decode the JSON data
        if (isset($report['report_data'])) {
            $report_data = json_decode($report['report_data'], true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return new \WP_Error('json_decode_error', 'Error decoding report data');
            }
            
            // If the report content is stored in the report_data, return it directly
            if (isset($report_data['content'])) {
                return $report_data['content'];
            }
        }

        return new \WP_Error('missing_data', __('Report content is missing', 'ga4-insights-generator'));
    }

    /**
     * Get GA4 data for a property
     * 
     * @param string $access_token The access token
     * @param string $property_id The GA4 property ID
     * @return array|WP_Error The GA4 data or error
     */
    private function get_ga4_data($access_token, $property_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_data';
        
        // Get stored data using the new retrieval method
        $stored_data = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table_name} 
            WHERE property_id = %s 
            AND expiry_date > %s 
            ORDER BY fetch_date DESC 
            LIMIT 1",
            $property_id,
            current_time('mysql')
        ));

        if ($stored_data) {
            // Use the new decompression method
            $ga4_insights = new \GA4_Insights\GA4_Insights();
            $ga4_data = $ga4_insights->decompress_data_from_storage($stored_data->ga4_data);
            
            // Decode the decompressed data
            $ga4_data = json_decode($ga4_data, true);
            
            // Check if data was reduced and log information
            if (isset($ga4_data['_metadata']['reduced']) && $ga4_data['_metadata']['reduced']) {
                error_log(sprintf(
                    'GA4 Insights - Retrieved reduced GA4 data: %d/%d rows (%.1f%% kept)',
                    $ga4_data['_metadata']['reduced_rows_count'],
                    $ga4_data['_metadata']['original_rows_count'],
                    ($ga4_data['_metadata']['reduced_rows_count'] / $ga4_data['_metadata']['original_rows_count']) * 100
                ));
            }
            
            return $ga4_data;
        }

        // If no stored data, return error
        return new \WP_Error(
            'no_stored_data',
            __('No recent GA4 data available. Please generate a report from the frontend first.', 'ga4-insights-generator')
        );
    }

    /**
     * Get comparison data for a property
     * 
     * @param string $access_token The access token
     * @param string $property_id The GA4 property ID
     * @return array|WP_Error The GA4 comparison data or error
     */
    private function get_comparison_data($access_token, $property_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_data';
        
        // Get stored comparison data
        $stored_data = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table_name} 
            WHERE property_id = %s 
            AND comparison_data IS NOT NULL 
            AND expiry_date > %s 
            ORDER BY fetch_date DESC 
            LIMIT 1",
            $property_id,
            current_time('mysql')
        ));

        if ($stored_data) {
            // Use the new decompression method
            $ga4_insights = new \GA4_Insights\GA4_Insights();
            $comparison_data = $ga4_insights->decompress_data_from_storage($stored_data->comparison_data);
            
            // Decode the decompressed data
            $comparison_data = json_decode($comparison_data, true);
            
            // Check if data was reduced and log information
            if (isset($comparison_data['_metadata']['reduced']) && $comparison_data['_metadata']['reduced']) {
                error_log(sprintf(
                    'GA4 Insights - Retrieved reduced comparison data: %d/%d rows (%.1f%% kept)',
                    $comparison_data['_metadata']['reduced_rows_count'],
                    $comparison_data['_metadata']['original_rows_count'],
                    ($comparison_data['_metadata']['reduced_rows_count'] / $comparison_data['_metadata']['original_rows_count']) * 100
                ));
            }
            
            return $comparison_data;
        }

        // If no stored data, return error
        return new \WP_Error(
            'no_stored_comparison_data',
            __('No recent GA4 comparison data available. Please generate a report from the frontend first.', 'ga4-insights-generator')
        );
    }

    /**
     * Generate a report for a property
     * 
     * @param string $property_id The GA4 property ID
     * @param bool $comparison Whether to include comparison data
     * @return string|WP_Error The report HTML or error
     */
    public function generate_report($property_id, $comparison = true) {
        // Get access token for report generator
        $access_token = $this->google_auth->get_access_token();
        if (is_wp_error($access_token)) {
            return $access_token;
        }

        // Get current period data
        $current_data = $this->get_ga4_data($access_token, $property_id);
            if (is_wp_error($current_data)) {
                return $current_data;
            }

        // Get comparison data if requested
        $comparison_data = null;
        if ($comparison) {
            $comparison_data = $this->get_comparison_data($access_token, $property_id);
            if (is_wp_error($comparison_data)) {
                // Don't return error for comparison data, just proceed without it
                $comparison_data = null;
            }
        }

        // Generate report content with comparison data
        $report_generator = new \GA4_Insights\Report_Generator($access_token, '');
        $report_content = $report_generator->generate_report(
            $property_id, 
            $current_data,
            $comparison_data,
            false
        );
        
        if (is_wp_error($report_content)) {
            return new \WP_Error('report_generation_error', __('Failed to generate report', 'ga4-insights-generator'));
        }

        return $report_content;
    }

    public function get_ga4_report() {
        global $wpdb;

        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ga4_insights_admin_nonce')) {
            wp_send_json_error('Invalid nonce');
            return;
        }

        // Verify report ID
        $report_id = isset($_POST['report_id']) ? intval($_POST['report_id']) : 0;
        if (!$report_id) {
            wp_send_json_error('Invalid report ID');
            return;
        }

        // Get report data first to get property_id and days
        $reports_table = $wpdb->prefix . 'ga4_insights_reports';
        $report = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$reports_table} WHERE report_id = %d",
                $report_id
            )
        );

        if (!$report) {
            wp_send_json_error('Report not found');
            return;
        }

        $report_data = json_decode($report->report_data, true);
        if (!$report_data || !isset($report_data['property_id']) || !isset($report_data['days'])) {
            wp_send_json_error('Invalid report data');
            return;
        }

        $property_id = $report_data['property_id'];
        $days = intval($report_data['days']);
        
        // Get stored GA4 data
        $table_name = $wpdb->prefix . 'ga4_insights_data';
        
        // Get stored data
        $stored_data = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table_name} 
            WHERE property_id = %s 
            AND days = %d 
            AND comparison = %d
            AND expiry_date > %s 
            ORDER BY fetch_date DESC 
            LIMIT 1",
            $property_id,
            $days,
            isset($report_data['comparison']) && $report_data['comparison'] ? 1 : 0,
            current_time('mysql')
        ));
        
        if (!$stored_data) {
            wp_send_json_error('No recent GA4 data available. Please generate a new report.');
            return;
        }
        
        // Use the new decompression method
        $ga4_insights = new \GA4_Insights\GA4_Insights();
        $ga4_data = $ga4_insights->decompress_data_from_storage($stored_data->ga4_data);
        $comparison_data = $stored_data->comparison_data ? $ga4_insights->decompress_data_from_storage($stored_data->comparison_data) : null;
        $ai_insights = $stored_data->ai_insights ? json_decode($stored_data->ai_insights, true) : null;
        
        // Decode the decompressed data
        $ga4_data = json_decode($ga4_data, true);
        $comparison_data = $comparison_data ? json_decode($comparison_data, true) : null;
        
        // Check if data was reduced and log information
        if (isset($ga4_data['_metadata']['reduced']) && $ga4_data['_metadata']['reduced']) {
            error_log(sprintf(
                'GA4 Insights - Retrieved reduced data: %d/%d rows (%.1f%% kept)',
                $ga4_data['_metadata']['reduced_rows_count'],
                $ga4_data['_metadata']['original_rows_count'],
                ($ga4_data['_metadata']['reduced_rows_count'] / $ga4_data['_metadata']['original_rows_count']) * 100
            ));
        }
        
        if ($comparison_data && isset($comparison_data['_metadata']['reduced']) && $comparison_data['_metadata']['reduced']) {
            error_log(sprintf(
                'GA4 Insights - Retrieved reduced comparison data: %d/%d rows (%.1f%% kept)',
                $comparison_data['_metadata']['reduced_rows_count'],
                $comparison_data['_metadata']['original_rows_count'],
                ($comparison_data['_metadata']['reduced_rows_count'] / $comparison_data['_metadata']['original_rows_count']) * 100
            ));
        }
        
        // Initialize Google Auth
        $google_auth = new \GA4_Insights\Google_Auth();
        $access_token = $google_auth->get_access_token();
        
        if (is_wp_error($access_token)) {
            wp_send_json_error($access_token->get_error_message());
            return;
        }
        
        // Generate report HTML
        $report_generator = new \GA4_Insights\Report_Generator($access_token, '');
        $report_content = $report_generator->generate_report(
            $property_id, 
            $ga4_data,
            $comparison_data,
            false
        );
        
        if (is_wp_error($report_content)) {
            wp_send_json_error($report_content->get_error_message());
            return;
        }
        
        wp_send_json_success($report_content);
    }

    /**
     * Check email configuration and show admin notice if needed
     */
    public function check_email_configuration() {
        $config_status = Email_Handler::check_configuration();
        
        if (is_wp_error($config_status)) {
            add_action('admin_notices', function() use ($config_status) {
                ?>
                <div class="notice notice-warning">
                    <p>
                        <?php 
                        echo sprintf(
                            __('GA4 Insights: Email sharing feature requires configuration. %s', 'ga4-insights-generator'),
                            esc_html($config_status->get_error_message())
                        ); 
                        ?>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=ga4-insights-settings')); ?>">
                            <?php _e('Configure now', 'ga4-insights-generator'); ?>
                        </a>
                    </p>
                </div>
                <?php
            });
        }
    }

    /**
     * Delete a subscriber
     */
    public function delete_subscriber() {
        check_ajax_referer('ga4_insights_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
            return;
        }

        $id = intval($_POST['id']);
        $subscriber_id = sanitize_text_field($_POST['subscriber_id']);

        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates';

        // Delete from database
        $result = $wpdb->delete(
            $table_name,
            array('id' => $id),
            array('%d')
        );

        if ($result) {
            // Delete from Brevo if API key is configured
            if (class_exists('GA4_Insights\\Brevo')) {
                $brevo = new \GA4_Insights\Brevo();
                $brevo->delete_contact($subscriber_id);
            }
            wp_send_json_success();
        } else {
            wp_send_json_error('Failed to delete subscriber');
        }
    }

    /**
     * Handle manual report sending
     */
    public function handle_manual_report() {
        check_ajax_referer('ga4_insights_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }

        // Check if this is a user or subscriber report
        $user_id = isset($_POST['user_id']) ? absint($_POST['user_id']) : 0;
        $subscriber_id = isset($_POST['subscriber_id']) ? absint($_POST['subscriber_id']) : 0;

        try {
            global $wpdb;
            $weekly_reports = new \GA4_Insights\Weekly_Reports();
            $email_handler = new \GA4_Insights\Email_Handler();

            // Set manual report flag
            $email_handler->set_manual_report(true);

            if ($user_id) {
                // Get user details
                $user = $wpdb->get_row(
                    $wpdb->prepare(
                        "SELECT * FROM {$wpdb->prefix}ga4_insights_auth_details WHERE id = %d",
                        $user_id
                    ),
                    ARRAY_A
                );

                if (!$user) {
                    throw new \Exception('User not found');
                }

                // Set user email and property for email handler
                $email_handler->set_current_user_email($user['user_email']);
                $email_handler->set_current_property($user['property_name']);

                // Process user report
                $result = $weekly_reports->process_single_user($user_id);

                // Increment report_count for this user
                $wpdb->query(
                    $wpdb->prepare(
                        "UPDATE {$wpdb->prefix}ga4_insights_auth_details SET report_count = report_count + 1 WHERE id = %d",
                        $user_id
                    )
                );
            } elseif ($subscriber_id) {
                // Get subscriber details
                $subscriber = $wpdb->get_row(
                    $wpdb->prepare(
                        "SELECT s.*, a.* 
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
                    throw new \Exception('Subscriber not found');
                }

                // Set subscriber email and property for email handler
                $email_handler->set_current_user_email($subscriber['subscriber_email']);
                $email_handler->set_current_property($subscriber['property_name']);

                // Process subscriber report
                $result = $weekly_reports->process_single_subscriber($subscriber_id);
            } else {
                wp_send_json_error('Invalid user data');
                return;
            }

            if (is_wp_error($result)) {
                wp_send_json_error($result->get_error_message());
                return;
            }

            wp_send_json_success('Report sent successfully');

        } catch (\Exception $e) {
            error_log('GA4 Insights - Error in handle_manual_report: ' . $e->getMessage());
            wp_send_json_error($e->getMessage());
        }
    }

    /**
     * Reschedule the weekly cron when settings are updated
     */
    public function reschedule_weekly_cron($old_value, $new_value) {
        // Clear the existing schedule
        wp_clear_scheduled_hook('ga4_insights_weekly_report_cron');
        
        // Reschedule with new settings
        $weekly_reports = new \GA4_Insights\Weekly_Reports();
        $weekly_reports->schedule_weekly_cron();
    }

    /**
     * Helper to reschedule weekly cron after settings are saved via custom table
     */
    public static function reschedule_weekly_cron_after_save() {
        if (function_exists('wp_clear_scheduled_hook')) {
            wp_clear_scheduled_hook('ga4_insights_weekly_report_cron');
        }
        if (class_exists('\GA4_Insights\Weekly_Reports')) {
            $weekly_reports = new \GA4_Insights\Weekly_Reports();
            $weekly_reports->schedule_weekly_cron();
        }
    }

    /**
     * Handle toggling paid status
     */
    public function toggle_paid_status() {
        // Verify nonce
        check_ajax_referer('ga4_insights_toggle_paid_status', 'nonce');
        
        // Verify user capabilities
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }
        
        // Get and validate parameters
        $user_id = isset($_POST['user_id']) ? absint($_POST['user_id']) : 0;
        $status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';
        
        if (!$user_id || !in_array($status, ['Yes', 'No'])) {
            wp_send_json_error('Invalid parameters');
            return;
        }
        
        // Update the status in database
        global $wpdb;
        $result = $wpdb->update(
            $wpdb->prefix . 'ga4_insights_auth_details',
            array(
                'paid' => $status,
                'updated_at' => current_time('mysql')
            ),
            array('id' => $user_id),
            array('%s', '%s'),
            array('%d')
        );
        
        if ($result === false) {
            wp_send_json_error('Database update failed');
            return;
        }
        
        wp_send_json_success();
    }

    /**
     * Update user subscription
     */
    public function update_subscription() {
        check_ajax_referer('ga4_insights_update_subscription', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }
        
        $user_id = isset($_POST['user_id']) ? absint($_POST['user_id']) : 0;
        $subscription_type = isset($_POST['subscription_type']) ? sanitize_text_field($_POST['subscription_type']) : '';
        
        if (!$user_id || !in_array($subscription_type, ['monthly', 'yearly'])) {
            wp_send_json_error('Invalid parameters');
            return;
        }
        
        // Calculate dates
        $from_date = current_time('mysql');
        $till_date = date('Y-m-d H:i:s', strtotime($from_date . ' +1 ' . ($subscription_type === 'monthly' ? 'month' : 'year')));
        
        global $wpdb;
        $result = $wpdb->update(
            $wpdb->prefix . 'ga4_insights_auth_details',
            array(
                'paid' => 'Yes',
                'subscription' => $subscription_type,
                'from_date' => $from_date,
                'till_date' => $till_date,
                'updated_at' => current_time('mysql')
            ),
            array('id' => $user_id),
            array('%s', '%s', '%s', '%s', '%s'),
            array('%d')
        );
        
        if ($result === false) {
            wp_send_json_error('Database update failed');
            return;
        }
        
        wp_send_json_success();
    }

    /**
     * Cancel user subscription
     */
    public function cancel_subscription() {
        check_ajax_referer('ga4_insights_cancel_subscription', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }
        
        $user_id = isset($_POST['user_id']) ? absint($_POST['user_id']) : 0;
        
        if (!$user_id) {
            wp_send_json_error('Invalid parameters');
            return;
        }
        
        global $wpdb;
        $result = $wpdb->update(
            $wpdb->prefix . 'ga4_insights_auth_details',
            array(
                'paid' => 'No',
                'subscription' => null,
                'from_date' => null,
                'till_date' => null,
                'updated_at' => current_time('mysql')
            ),
            array('id' => $user_id),
            array('%s', '%s', '%s', '%s', '%s'),
            array('%d')
        );
        
        if ($result === false) {
            wp_send_json_error('Database update failed');
            return;
        }
        
        wp_send_json_success();
    }

    /**
     * Check for expired subscriptions
     */
    public function check_expired_subscriptions() {
        global $wpdb;
        
        $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->prefix}ga4_insights_auth_details 
            SET paid = 'No',
                subscription = NULL,
                from_date = NULL,
                till_date = NULL,
                updated_at = %s
            WHERE paid = 'Yes' 
            AND till_date IS NOT NULL 
            AND till_date <= %s",
            current_time('mysql'),
            current_time('mysql')
        ));
    }

    private function add_cloudflare_bypass_settings() {
        add_settings_section(
            'ga4_insights_cloudflare_section',
            __('Cloudflare Integration', 'ga4-insights-generator'),
            array($this, 'render_cloudflare_section'),
            'ga4_insights_settings'
        );

        add_settings_field(
            'ga4_insights_bypass_cloudflare',
            __('Bypass Cloudflare for GA4 API', 'ga4-insights-generator'),
            array($this, 'render_bypass_cloudflare_field'),
            'ga4_insights_settings',
            'ga4_insights_cloudflare_section'
        );

        register_setting(
            'ga4_insights_settings',
            'ga4_insights_bypass_cloudflare',
            array(
                'type' => 'boolean',
                'default' => false
            )
        );
    }

    public function render_cloudflare_section() {
        echo '<p>' . esc_html__('Configure how GA4 Insights interacts with Cloudflare.', 'ga4-insights-generator') . '</p>';
    }

    public function render_bypass_cloudflare_field() {
        $bypass_enabled = ga4_get_option('ga4_insights_bypass_cloudflare', false);
        ?>
        <label>
            <input type="checkbox" name="ga4_insights_bypass_cloudflare" value="1" <?php checked($bypass_enabled); ?>>
            <?php esc_html_e('Enable direct API requests (bypass Cloudflare proxy)', 'ga4-insights-generator'); ?>
        </label>
        <p class="description">
            <?php esc_html_e('When enabled, GA4 API requests will bypass the Cloudflare proxy. This may improve report generation reliability.', 'ga4-insights-generator'); ?>
        </p>
        <?php
    }
} 