<?php
declare(strict_types=1);
/**
 * GA4 Insights Generator - Custom Options API
 *
 * Stores all GA4 plugin options in a custom table instead of wp_options.
 * Handles migration from wp_options on first access.
 *
 * @package    GA4_Insights_Generator
 */

if (!defined('ABSPATH')) {
    exit;
}

class GA4_Insights_Options {
    private static $table = '';

    /**
     * Ensure the custom options table exists
     */
    private static function ensure_table() {
        global $wpdb;
        $table = $wpdb->prefix . 'ga4_options';
        $charset_collate = $wpdb->get_charset_collate();
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        $sql = "CREATE TABLE IF NOT EXISTS $table (
            option_id bigint(20) NOT NULL AUTO_INCREMENT,
            option_name varchar(191) NOT NULL,
            option_value longtext NOT NULL,
            autoload varchar(20) NOT NULL DEFAULT 'no',
            PRIMARY KEY  (option_id),
            UNIQUE KEY option_name (option_name)
        ) $charset_collate;";
        dbDelta($sql);
    }

    public static function table_name(): string {
        global $wpdb;
        if (!self::$table) {
            self::$table = $wpdb->prefix . 'ga4_options';
        }
        return self::$table;
    }

    /**
     * Get an option from the custom table (migrates from wp_options if needed)
     */
    public static function get(string $option_name, $default = false) {
        self::ensure_table();
        global $wpdb;
        $table = self::table_name();
        $row = $wpdb->get_row($wpdb->prepare("SELECT option_value FROM $table WHERE option_name = %s", $option_name));
        if ($row) {
            $value = maybe_unserialize($row->option_value);
            return $value;
        }
        // Migrate from wp_options if exists
        $wp_value = get_option($option_name, null);
        if ($wp_value !== null) {
            self::update($option_name, $wp_value);
            delete_option($option_name);
            return $wp_value;
        }
        return $default;
    }

    /**
     * Update or add an option in the custom table
     */
    public static function update(string $option_name, $value, string $autoload = 'no'): bool {
        self::ensure_table();
        global $wpdb;
        $table = self::table_name();
        $serialized = maybe_serialize($value);
        $exists = $wpdb->get_var($wpdb->prepare("SELECT option_id FROM $table WHERE option_name = %s", $option_name));
        if ($exists) {
            $result = $wpdb->update($table, [
                'option_value' => $serialized,
                'autoload' => $autoload,
            ], [
                'option_name' => $option_name,
            ]);
        } else {
            $result = $wpdb->insert($table, [
                'option_name' => $option_name,
                'option_value' => $serialized,
                'autoload' => $autoload,
            ]);
        }
        return $result !== false;
    }

    /**
     * Delete an option from the custom table
     */
    public static function delete(string $option_name): bool {
        self::ensure_table();
        global $wpdb;
        $table = self::table_name();
        $result = $wpdb->delete($table, ['option_name' => $option_name]);
        return $result !== false;
    }

    /**
     * Check if an option exists in the custom table
     */
    public static function exists(string $option_name): bool {
        self::ensure_table();
        global $wpdb;
        $table = self::table_name();
        $exists = $wpdb->get_var($wpdb->prepare("SELECT option_id FROM $table WHERE option_name = %s", $option_name));
        return (bool)$exists;
    }

    // --- Transient API ---

    /**
     * Set a transient (option with timeout)
     */
    public static function set_transient(string $transient, $value, int $expiration): bool {
        self::ensure_table();
        $timeout = time() + $expiration;
        self::update('_transient_timeout_' . $transient, $timeout);
        return self::update('_transient_' . $transient, $value);
    }

    /**
     * Get a transient
     */
    public static function get_transient(string $transient) {
        self::ensure_table();
        $timeout = self::get('_transient_timeout_' . $transient);
        if ($timeout !== false && $timeout < time()) {
            self::delete('_transient_' . $transient);
            self::delete('_transient_timeout_' . $transient);
            return false;
        }
        return self::get('_transient_' . $transient);
    }

    /**
     * Delete a transient
     */
    public static function delete_transient(string $transient): bool {
        self::ensure_table();
        $a = self::delete('_transient_' . $transient);
        $b = self::delete('_transient_timeout_' . $transient);
        return $a && $b;
    }
}

// Convenience wrappers for plugin code
function ga4_get_option(string $option_name, $default = false) {
    return GA4_Insights_Options::get($option_name, $default);
}
function ga4_update_option(string $option_name, $value, string $autoload = 'no'): bool {
    return GA4_Insights_Options::update($option_name, $value, $autoload);
}
function ga4_delete_option(string $option_name): bool {
    return GA4_Insights_Options::delete($option_name);
}
function ga4_option_exists(string $option_name): bool {
    return GA4_Insights_Options::exists($option_name);
}
function ga4_set_transient(string $transient, $value, int $expiration): bool {
    return GA4_Insights_Options::set_transient($transient, $value, $expiration);
}
function ga4_get_transient(string $transient) {
    return GA4_Insights_Options::get_transient($transient);
}
function ga4_delete_transient(string $transient): bool {
    return GA4_Insights_Options::delete_transient($transient);
} 