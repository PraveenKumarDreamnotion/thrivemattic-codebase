<?php
/**
 * AI Share Database Class
 *
 * Handles all database operations for the AI Share plugin
 * Uses custom tables instead of WordPress default tables
 *
 * @package AI_Share
 * @since 1.0.0
 */

declare(strict_types=1);

// Prevent direct access
if (!defined('ABSPATH')) {
    exit('Direct access forbidden.');
}

/**
 * AI Share Database Class
 *
 * @since 1.0.0
 */
class AI_Share_Database {

    /**
     * Database table names
     *
     * @var array
     */
    private $tables = array();

    /**
     * Constructor
     */
    public function __construct() {
        global $wpdb;
        
        $this->tables = array(
            'settings' => $wpdb->prefix . 'ai_share_settings',
            'posts' => $wpdb->prefix . 'ai_share_posts',
            'analytics' => $wpdb->prefix . 'ai_share_analytics',
        );
    }

    /**
     * Create database tables
     *
     * @return void
     */
    public function create_tables(): void {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        // Settings table
        $settings_table = $this->tables['settings'];
        $settings_sql = "CREATE TABLE $settings_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            setting_key varchar(255) NOT NULL,
            setting_value longtext NOT NULL,
            setting_type varchar(50) DEFAULT 'string',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY setting_key (setting_key)
        ) $charset_collate;";

        // Posts table
        $posts_table = $this->tables['posts'];
        $posts_sql = "CREATE TABLE $posts_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            post_id bigint(20) unsigned NOT NULL,
            post_type varchar(50) NOT NULL,
            enabled tinyint(1) DEFAULT 0,
            custom_prompt text DEFAULT NULL,
            share_count int(11) DEFAULT 0,
            last_shared datetime DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY post_id (post_id),
            KEY post_type (post_type),
            KEY enabled (enabled)
        ) $charset_collate;";

        // Analytics table
        $analytics_table = $this->tables['analytics'];
        $analytics_sql = "CREATE TABLE $analytics_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            post_id bigint(20) unsigned NOT NULL,
            user_ip varchar(45) DEFAULT NULL,
            user_agent text DEFAULT NULL,
            referer text DEFAULT NULL,
            shared_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY post_id (post_id),
            KEY shared_at (shared_at)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        
        dbDelta($settings_sql);
        dbDelta($posts_sql);
        dbDelta($analytics_sql);

        // Insert default settings
        $this->insert_default_settings();
    }

    /**
     * Insert default settings
     *
     * @return void
     */
    private function insert_default_settings(): void {
        $default_settings = array(
            'prompt' => 'Please analyze this content and provide insights:',
            'enable_posts' => '1',
            'enable_pages' => '1',
            'enable_cpts' => '0',
            'button_position' => 'below',
            'button_style' => 'default',
            'button_text' => 'Share with AI',
            'enable_analytics' => '0',
            'chatgpt_url' => 'https://chat.openai.com/',
        );

        foreach ($default_settings as $key => $value) {
            $this->set_setting($key, $value);
        }
    }

    /**
     * Get setting value
     *
     * @param string $key Setting key.
     * @param mixed  $default Default value if setting doesn't exist.
     * @return mixed
     */
    public function get_setting(string $key, $default = null) {
        global $wpdb;

        $table = $this->tables['settings'];
        $result = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT setting_value FROM $table WHERE setting_key = %s",
                $key
            )
        );

        if (null === $result) {
            return $default;
        }

        return $result;
    }

    /**
     * Set setting value
     *
     * @param string $key Setting key.
     * @param mixed  $value Setting value.
     * @return bool
     */
    public function set_setting(string $key, $value): bool {
        global $wpdb;

        $table = $this->tables['settings'];
        
        $result = $wpdb->replace(
            $table,
            array(
                'setting_key' => $key,
                'setting_value' => $value,
                'setting_type' => gettype($value),
            ),
            array('%s', '%s', '%s')
        );

        return false !== $result;
    }

    /**
     * Delete setting
     *
     * @param string $key Setting key.
     * @return bool
     */
    public function delete_setting(string $key): bool {
        global $wpdb;

        $table = $this->tables['settings'];
        
        $result = $wpdb->delete(
            $table,
            array('setting_key' => $key),
            array('%s')
        );

        return false !== $result;
    }

    /**
     * Get post settings
     *
     * @param int $post_id Post ID.
     * @return array|null
     */
    public function get_post_settings(int $post_id): ?array {
        global $wpdb;

        $table = $this->tables['posts'];
        $result = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE post_id = %d",
                $post_id
            ),
            ARRAY_A
        );

        return $result ?: null;
    }

    /**
     * Set post settings
     *
     * @param int   $post_id Post ID.
     * @param array $settings Settings array.
     * @return bool
     */
    public function set_post_settings(int $post_id, array $settings): bool {
        global $wpdb;

        $table = $this->tables['posts'];
        
        // Get post type
        $post_type = get_post_type($post_id);
        
        $data = array(
            'post_id' => $post_id,
            'post_type' => $post_type,
            'enabled' => isset($settings['enabled']) ? (int) $settings['enabled'] : 0,
            'custom_prompt' => isset($settings['custom_prompt']) ? $settings['custom_prompt'] : null,
        );

        $result = $wpdb->replace(
            $table,
            $data,
            array('%d', '%s', '%d', '%s')
        );

        return false !== $result;
    }

    /**
     * Delete post settings
     *
     * @param int $post_id Post ID.
     * @return bool
     */
    public function delete_post_settings(int $post_id): bool {
        global $wpdb;

        $table = $this->tables['posts'];
        
        $result = $wpdb->delete(
            $table,
            array('post_id' => $post_id),
            array('%d')
        );

        return false !== $result;
    }

    /**
     * Check if post has AI Share enabled
     *
     * @param int $post_id Post ID.
     * @return bool
     */
    public function is_post_enabled(int $post_id): bool {
        $settings = $this->get_post_settings($post_id);
        
        if (!$settings) {
            return false;
        }

        return (bool) $settings['enabled'];
    }

    /**
     * Get enabled posts by type
     *
     * @param string $post_type Post type.
     * @return array
     */
    public function get_enabled_posts(string $post_type): array {
        global $wpdb;

        $table = $this->tables['posts'];
        
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT post_id FROM $table WHERE post_type = %s AND enabled = 1",
                $post_type
            ),
            ARRAY_A
        );

        return array_column($results, 'post_id');
    }

    /**
     * Record share analytics
     *
     * @param int    $post_id Post ID.
     * @param string $user_ip User IP address.
     * @param string $user_agent User agent string.
     * @param string $referer Referer URL.
     * @return bool
     */
    public function record_share(int $post_id, string $user_ip = '', string $user_agent = '', string $referer = ''): bool {
        global $wpdb;

        $table = $this->tables['analytics'];
        
        $result = $wpdb->insert(
            $table,
            array(
                'post_id' => $post_id,
                'user_ip' => $user_ip,
                'user_agent' => $user_agent,
                'referer' => $referer,
            ),
            array('%d', '%s', '%s', '%s')
        );

        if ($result) {
            // Update share count in posts table
            $this->increment_share_count($post_id);
        }

        return false !== $result;
    }

    /**
     * Increment share count for a post
     *
     * @param int $post_id Post ID.
     * @return bool
     */
    private function increment_share_count(int $post_id): bool {
        global $wpdb;

        $table = $this->tables['posts'];
        
        $result = $wpdb->query(
            $wpdb->prepare(
                "UPDATE $table SET share_count = share_count + 1, last_shared = NOW() WHERE post_id = %d",
                $post_id
            )
        );

        return false !== $result;
    }

    /**
     * Get share analytics for a post
     *
     * @param int $post_id Post ID.
     * @param int $limit Number of records to return.
     * @return array
     */
    public function get_post_analytics(int $post_id, int $limit = 10): array {
        global $wpdb;

        $table = $this->tables['analytics'];
        
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE post_id = %d ORDER BY shared_at DESC LIMIT %d",
                $post_id,
                $limit
            ),
            ARRAY_A
        );

        return $results ?: array();
    }

    /**
     * Get total shares for a post
     *
     * @param int $post_id Post ID.
     * @return int
     */
    public function get_post_share_count(int $post_id): int {
        global $wpdb;

        $table = $this->tables['analytics'];
        
        $count = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $table WHERE post_id = %d",
                $post_id
            )
        );

        return (int) $count;
    }

    /**
     * Get all settings
     *
     * @return array
     */
    public function get_all_settings(): array {
        global $wpdb;

        $table = $this->tables['settings'];
        
        $results = $wpdb->get_results(
            "SELECT setting_key, setting_value FROM $table",
            ARRAY_A
        );

        $settings = array();
        foreach ($results as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        return $settings;
    }

    /**
     * Clean up old analytics data
     *
     * @param string $cutoff_date Date string in Y-m-d H:i:s format.
     * @return int Number of deleted records.
     */
    public function cleanup_old_analytics(string $cutoff_date): int {
        global $wpdb;

        $table = $this->tables['analytics'];
        
        $result = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM $table WHERE shared_at < %s",
                $cutoff_date
            )
        );

        return (int) $result;
    }

    /**
     * Get table names
     *
     * @return array
     */
    public function get_tables(): array {
        return $this->tables;
    }

    /**
     * Check if tables exist
     *
     * @return bool
     */
    public function tables_exist(): bool {
        global $wpdb;

        foreach ($this->tables as $table) {
            $result = $wpdb->get_var(
                $wpdb->prepare(
                    "SHOW TABLES LIKE %s",
                    $table
                )
            );

            if (!$result) {
                return false;
            }
        }

        return true;
    }

    /**
     * Drop all plugin tables
     *
     * @return void
     */
    public function drop_tables(): void {
        global $wpdb;

        foreach ($this->tables as $table) {
            $wpdb->query("DROP TABLE IF EXISTS $table");
        }
    }
}
