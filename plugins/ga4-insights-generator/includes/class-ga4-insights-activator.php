<?php
/**
 * Fired during plugin activation.
 *
 * @since      1.0.0
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

namespace GA4_Insights;

class Activator {

    /**
     * Activate the plugin
     */
    public static function activate() {
        self::create_tables();
        
        // Schedule cleanup of expired GA4 data
        if (!wp_next_scheduled('ga4_insights_cleanup_data')) {
            wp_schedule_event(time(), 'hourly', 'ga4_insights_cleanup_data');
        }

        // Schedule check for expired subscriptions
        if (!wp_next_scheduled('ga4_insights_check_subscriptions')) {
            wp_schedule_event(time(), 'daily', 'ga4_insights_check_subscriptions');
        }

        self::add_user_status_columns();
        self::add_subscription_columns();
        self::add_reports_sent_column();
        self::add_last_report_columns();
        self::add_user_reports_status_columns();
        
        // Sync existing property_name data to user_reports table
        self::sync_existing_property_names();
    }

    /**
     * Create necessary database tables
     */
    private static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

        // Create reports table
        $sql_reports = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ga4_insights_reports (
            report_id bigint(20) NOT NULL AUTO_INCREMENT,
            user_email varchar(255) NOT NULL,
            report_data longtext NOT NULL,
            created_at datetime NOT NULL,
            status varchar(50) NOT NULL DEFAULT 'pending',
            source varchar(50) NOT NULL DEFAULT 'frontend',
            PRIMARY KEY  (report_id),
            KEY user_email (user_email),
            KEY status (status),
            KEY created_at (created_at),
            KEY source (source)
        ) $charset_collate;";
        
        dbDelta($sql_reports);

        // Add this after dbDelta($sql_reports) to verify table creation
        $table_name = $wpdb->prefix . 'ga4_insights_reports';
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            error_log('GA4 Insights - Failed to create reports table');
        }

        // Add active_generation column to reports table if it doesn't exist
        $active_generation_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'active_generation'",
            DB_NAME,
            $table_name
        ));

        if (empty($active_generation_column)) {
            $wpdb->query("ALTER TABLE {$wpdb->prefix}ga4_insights_reports 
                ADD COLUMN active_generation tinyint(1) NOT NULL DEFAULT 0,
                ADD COLUMN generation_started_at datetime DEFAULT NULL");
        }

        // Create GA4 data table
        $sql_ga4_data = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ga4_insights_data (
            data_id bigint(20) NOT NULL AUTO_INCREMENT,
            property_id varchar(255) NOT NULL,
            ga4_data longtext NOT NULL,
            comparison_data longtext,
            ai_insights longtext,
            days int NOT NULL,
            comparison tinyint(1) NOT NULL DEFAULT 0,
            fetch_date datetime NOT NULL,
            expiry_date datetime NOT NULL,
            PRIMARY KEY  (data_id),
            KEY property_id (property_id),
            KEY days (days),
            KEY comparison (comparison),
            KEY expiry_date (expiry_date)
        ) $charset_collate;";

        dbDelta($sql_ga4_data);

        // Check if ai_insights column exists and add it if it doesn't
        self::add_ai_insights_column();

        // Add comparison column if it doesn't exist
        self::add_comparison_column();

        // Create auth details table
        $sql_auth_details = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ga4_insights_auth_details (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_email varchar(255) NOT NULL,
            access_token text NOT NULL,
            refresh_token text,
            property_id varchar(255) NOT NULL,
            property_name varchar(255) NOT NULL,
            session_key varchar(255) DEFAULT NULL,
            token_expiry datetime NOT NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            name varchar(255) DEFAULT NULL,
            subscriber varchar(3) DEFAULT 'No',
            paid varchar(3) DEFAULT 'No',
            report_count int NOT NULL DEFAULT 0,
            subscriber_id varchar(255) DEFAULT NULL,
            subscriber_email varchar(255) DEFAULT NULL,
            website_type varchar(50) DEFAULT 'unknown',
            PRIMARY KEY  (id),
            KEY user_email (user_email),
            KEY property_id (property_id),
            KEY session_key (session_key),
            KEY report_count (report_count),
            KEY website_type (website_type)
        ) $charset_collate;";
        
        dbDelta($sql_auth_details);

        // Add new columns to auth_details table if they don't exist
        self::add_user_status_columns();
        
        // Add website_type column if it doesn't exist
        self::add_website_type_column();
        
        // Add session_key column if it doesn't exist
        self::add_session_key_column();

        // Create ga4_insights_subscribers_for_weekly_updates table
        $sql_subscriptions = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ga4_insights_subscribers_for_weekly_updates (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            subscriber_id varchar(255) NOT NULL,
            subscriber_email varchar(255) NOT NULL,
            designation varchar(255) NOT NULL,
            user_email varchar(255),
            property_name varchar(255),
            created_at datetime NOT NULL,
            last_report_status varchar(50),
            last_report_date datetime,
            last_report_error text,
            reports_sent int NOT NULL DEFAULT 0,
            PRIMARY KEY  (id),
            KEY subscriber_email (subscriber_email),
            KEY user_email (user_email),
            KEY reports_sent (reports_sent)
        ) $charset_collate;";
        
        dbDelta($sql_subscriptions);

        // Create email tracking table with proper schema
        $sql_email_tracking = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ga4_insights_email_tracking (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            email_address varchar(255) NOT NULL,
            created_at datetime NOT NULL,
            report_id bigint(20) DEFAULT NULL,
            status varchar(50) NOT NULL DEFAULT 'sent',
            PRIMARY KEY  (id),
            KEY email_address (email_address),
            KEY created_at (created_at),
            KEY report_id (report_id)
        ) $charset_collate;";
        
        dbDelta($sql_email_tracking);

        // Verify and update email tracking table columns
        self::verify_email_tracking_columns();

        // Add report count column if it doesn't exist
        self::add_report_count_column();

        // Run the column migration
        self::add_subscriber_id_column();

        // Add subscriber details columns
        self::add_subscriber_details_columns();

        // Create user reports table
        $sql_user_reports = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ga4_insights_user_reports (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_email varchar(255) NOT NULL,
            report_id bigint(20) DEFAULT NULL,
            session_key varchar(255) DEFAULT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY user_email (user_email),
            KEY report_id (report_id),
            KEY session_key (session_key),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        dbDelta($sql_user_reports);

        // Ensure session_key column exists in user reports table
        $user_reports_table = $wpdb->prefix . 'ga4_insights_user_reports';
        $session_key_exists = $wpdb->get_var($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = %s
             AND TABLE_NAME = %s
             AND COLUMN_NAME = 'session_key'",
            DB_NAME,
            $user_reports_table
        ));
        if (!$session_key_exists) {
            $wpdb->query("ALTER TABLE {$user_reports_table} ADD COLUMN session_key varchar(255) DEFAULT NULL AFTER report_id, ADD KEY session_key (session_key)");
        }

        // Add property_name column to user reports table if it doesn't exist
        self::add_property_name_column_to_user_reports();

        // Check if remark column exists
        $remark_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
             WHERE TABLE_SCHEMA = %s 
             AND TABLE_NAME = %s 
             AND COLUMN_NAME = 'remark'",
            DB_NAME,
            $user_reports_table
        ));
        // Add remark column if it doesn't exist
        if (empty($remark_column)) {
            $wpdb->query("ALTER TABLE {$user_reports_table} ADD COLUMN remark text DEFAULT NULL AFTER created_at");
            error_log('GA4 Insights - Added remark column to ' . $user_reports_table);
        }

        // Create GA4 custom options table
        $sql_options = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ga4_options (
            option_id bigint(20) NOT NULL AUTO_INCREMENT,
            option_name varchar(191) NOT NULL,
            option_value longtext NOT NULL,
            autoload varchar(20) NOT NULL DEFAULT 'no',
            PRIMARY KEY  (option_id),
            UNIQUE KEY option_name (option_name)
        ) $charset_collate;";
        dbDelta($sql_options);
    }

    /**
     * Verify and update email tracking table columns
     */
    private static function verify_email_tracking_columns() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_email_tracking';

        // Check if report_id column exists
        $report_id_exists = $wpdb->get_var($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'report_id'",
            DB_NAME,
            $table_name
        ));

        // Add report_id column if it doesn't exist
        if (!$report_id_exists) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN report_id bigint(20) DEFAULT NULL AFTER created_at, ADD KEY report_id (report_id)");
        }

        // Check if created_at column exists
        $created_at_exists = $wpdb->get_var($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'created_at'",
            DB_NAME,
            $table_name
        ));

        // Add created_at column if it doesn't exist
        if (!$created_at_exists) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN created_at datetime NOT NULL AFTER email_address");
        }
    }

    /**
     * Add ai_insights column to ga4_insights_data table if it doesn't exist
     */
    private static function add_ai_insights_column() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_data';

        // Check if column exists
        $column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'ai_insights'",
            DB_NAME,
            $table_name
        ));

        // If column doesn't exist, add it
        if (empty($column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN ai_insights longtext AFTER comparison_data");
        }
    }

    /**
     * Add comparison column to ga4_insights_data table if it doesn't exist
     */
    private static function add_comparison_column() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_data';

        // Check if column exists
        $column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'comparison'",
            DB_NAME,
            $table_name
        ));

        // If column doesn't exist, add it
        if (empty($column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN comparison tinyint(1) NOT NULL DEFAULT 0 AFTER days");
            $wpdb->query("ALTER TABLE {$table_name} ADD INDEX comparison (comparison)");
        }
    }

    /**
     * Add report count column to auth_details table if it doesn't exist
     */
    private static function add_report_count_column() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_auth_details';

        // Check if column exists
        $column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'report_count'",
            DB_NAME,
            $table_name
        ));

        // If column doesn't exist, add it
        if (empty($column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN report_count int NOT NULL DEFAULT 0");
            $wpdb->query("ALTER TABLE {$table_name} ADD INDEX report_count (report_count)");
        }
    }

    /**
     * Add user status columns to auth_details table if they don't exist
     */
    private static function add_user_status_columns() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_auth_details';

        // Add name column if it doesn't exist
        $name_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'name'",
            DB_NAME,
            $table_name
        ));

        if (empty($name_column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN name varchar(255) DEFAULT NULL AFTER user_email");
        }

        // Check if subscriber column exists
        $subscriber_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'subscriber'",
            DB_NAME,
            $table_name
        ));

        // Add subscriber column if it doesn't exist
        if (empty($subscriber_column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN subscriber varchar(3) DEFAULT 'No'");
        }

        // Check if paid column exists
        $paid_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'paid'",
            DB_NAME,
            $table_name
        ));

        // Add paid column if it doesn't exist
        if (empty($paid_column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN paid varchar(3) DEFAULT 'No'");
        }
    }

    /**
     * Add subscription columns to auth_details table if they don't exist
     */
    private static function add_subscription_columns() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_auth_details';

        // Add subscription type column
        $subscription_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'subscription'",
            DB_NAME,
            $table_name
        ));

        if (empty($subscription_column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN subscription varchar(10) DEFAULT NULL");
        }

        // Add from_date column
        $from_date_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'from_date'",
            DB_NAME,
            $table_name
        ));

        if (empty($from_date_column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN from_date datetime DEFAULT NULL");
        }

        // Add till_date column
        $till_date_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'till_date'",
            DB_NAME,
            $table_name
        ));

        if (empty($till_date_column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN till_date datetime DEFAULT NULL");
        }
    }

    /**
              * Add reports_sent column to ga4_insights_subscribers_for_weekly_updates table if it doesn't exist
         */
        private static function add_reports_sent_column() {
            global $wpdb;
            $table_name = $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates';

        // Check if column exists
        $column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'reports_sent'",
            DB_NAME,
            $table_name
        ));

        // If column doesn't exist, add it
        if (empty($column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN reports_sent int NOT NULL DEFAULT 0");
            $wpdb->query("ALTER TABLE {$table_name} ADD INDEX reports_sent (reports_sent)");
        }
    }

    /**
              * Add subscriber_id column to ga4_insights_subscribers_for_weekly_updates table if it doesn't exist
         */
        private static function add_subscriber_id_column() {
            global $wpdb;
            $table_name = $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates';

        // Check if subscriber_id column exists
        $column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'subscriber_id'",
            DB_NAME,
            $table_name
        ));

        // If column doesn't exist, add it and migrate data
        if (empty($column)) {
            // Add new column
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN subscriber_id varchar(255) AFTER email");
            
            // Migrate existing data
            $subscribers = $wpdb->get_results("SELECT id, email, property_name, user_email FROM {$table_name}");
            foreach ($subscribers as $subscriber) {
                if ($subscriber->email && $subscriber->property_name && $subscriber->user_email) {
                    // Generate new subscriber_id format
                    $parts = explode('@', $subscriber->email);
                    $user_parts = explode('@', $subscriber->user_email);
                    if (count($parts) === 2 && count($user_parts) === 2) {
                        $formatted_property = strtolower(preg_replace('/[^a-z0-9]/', '_', $subscriber->property_name));
                        $new_subscriber_id = $parts[0] . '+' . $formatted_property . '+' . $user_parts[0] . '@' . $user_parts[1];
                        
                        // Update the record
                        $wpdb->update(
                            $table_name,
                            array('subscriber_id' => $new_subscriber_id),
                            array('id' => $subscriber->id)
                        );
                    }
                }
            }

            // Drop old email column
            $wpdb->query("ALTER TABLE {$table_name} DROP COLUMN email");
        }
    }

    /**
     * Verify reports table exists
     */
    public static function verify_reports_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_reports';
        
        $table_exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(1) FROM information_schema.tables WHERE table_schema = %s AND table_name = %s",
                DB_NAME,
                $table_name
            )
        );

        if (!$table_exists) {
            self::create_tables();
        }

        return true;
    }

    /**
     * Add last report status columns if they don't exist
     */
    private static function add_last_report_columns() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates';

        // Check if last_report_status column exists
        $status_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'last_report_status'",
            DB_NAME,
            $table_name
        ));

        // Add columns if they don't exist
        if (empty($status_column)) {
            $wpdb->query("ALTER TABLE {$table_name} 
                ADD COLUMN last_report_status varchar(50) DEFAULT NULL,
                ADD COLUMN last_report_date datetime DEFAULT NULL,
                ADD COLUMN last_report_error text DEFAULT NULL");
        }
    }

    /**
     * Add user_reports_status columns to user_reports table if they don't exist
     */
    private static function add_user_reports_status_columns() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_user_reports';

        // Check if status column exists
        $status_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'status'",
            DB_NAME,
            $table_name
        ));

        // Add status column if it doesn't exist
        if (empty($status_column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN status varchar(50) DEFAULT NULL AFTER session_key");
            error_log('GA4 Insights - Added status column to ' . $table_name);
        }

        // Check if updated_to_admin column exists
        $updated_to_admin_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'updated_to_admin'",
            DB_NAME,
            $table_name
        ));

        // Add updated_to_admin column if it doesn't exist
        if (empty($updated_to_admin_column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN updated_to_admin tinyint(1) NOT NULL DEFAULT 0 AFTER status");
            error_log('GA4 Insights - Added updated_to_admin column to ' . $table_name);
        }
    }

    /**
     * Add subscriber details columns to auth_details table if they don't exist
     */
    private static function add_subscriber_details_columns() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_auth_details';

        // Check if subscriber_id column exists
        $subscriber_id_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'subscriber_id'",
            DB_NAME,
            $table_name
        ));

        // Add subscriber_id column if it doesn't exist
        if (empty($subscriber_id_column)) {
            $wpdb->query("ALTER TABLE {$table_name} 
                ADD COLUMN subscriber_id varchar(255) DEFAULT NULL,
                ADD COLUMN subscriber_email varchar(255) DEFAULT NULL");
        }
    }

    /**
     * Add website_type column to auth_details table if it doesn't exist
     */
    private static function add_website_type_column() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_auth_details';

        // Check if website_type column exists
        $website_type_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'website_type'",
            DB_NAME,
            $table_name
        ));

        // If column doesn't exist, add it
        if (empty($website_type_column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN website_type varchar(50) DEFAULT 'unknown'");
        }
        
        // Add website_type_confidence column if it doesn't exist
        $website_type_confidence_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'website_type_confidence'",
            DB_NAME,
            $table_name
        ));

        if (empty($website_type_confidence_column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN website_type_confidence int(3) DEFAULT NULL");
        }
        
        // Add website_type_detected_at column if it doesn't exist
        $website_type_detected_at_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'website_type_detected_at'",
            DB_NAME,
            $table_name
        ));

        if (empty($website_type_detected_at_column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN website_type_detected_at datetime DEFAULT NULL");
        }
        
        // Add website_type_indicators column if it doesn't exist
        $website_type_indicators_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'website_type_indicators'",
            DB_NAME,
            $table_name
        ));

        if (empty($website_type_indicators_column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN website_type_indicators text DEFAULT NULL");
        }
        
        // Add domain_name column if it doesn't exist
        self::add_domain_name_column();
    }

    /**
     * Add domain_name column to auth_details table if it doesn't exist
     */
    private static function add_domain_name_column() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_auth_details';

        // Check if domain_name column exists
        $domain_name_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'domain_name'",
            DB_NAME,
            $table_name
        ));

        // If column doesn't exist, add it
        if (empty($domain_name_column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN domain_name varchar(255) DEFAULT NULL");
            error_log('GA4 Insights - Added domain_name column to ' . $table_name);
        }
    }

    /**
     * Add session_key column to auth_details table if it doesn't exist
     */
    private static function add_session_key_column() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_auth_details';
        $session_key_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'session_key'",
            DB_NAME,
            $table_name
        ));
        if (empty($session_key_column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN session_key varchar(255) DEFAULT NULL AFTER property_name, ADD KEY session_key (session_key)");
        }
    }

    /**
     * Add property_name column to user_reports table if it doesn't exist
     */
    private static function add_property_name_column_to_user_reports() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_user_reports';

        // Check if property_name column exists
        $property_name_column = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s 
            AND TABLE_NAME = %s 
            AND COLUMN_NAME = 'property_name'",
            DB_NAME,
            $table_name
        ));

        // If column doesn't exist, add it
        if (empty($property_name_column)) {
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN property_name varchar(255) DEFAULT NULL AFTER session_key, ADD KEY property_name (property_name)");
            error_log('GA4 Insights - Added property_name column to ' . $table_name);
        }
    }

    /**
     * Sync existing property_name data from auth_details to user_reports table
     */
    private static function sync_existing_property_names() {
        try {
            $property_sync = new Property_Sync();
            $results = $property_sync->sync_all_existing_records();
            
            if ($results['total_processed'] > 0) {
                error_log("GA4 Insights - Property sync on activation completed. Processed: {$results['total_processed']}, Success: {$results['successful_updates']}, Failed: {$results['failed_updates']}");
            }
        } catch (\Exception $e) {
            error_log("GA4 Insights - Error during property sync on activation: " . $e->getMessage());
        }
    }
} 