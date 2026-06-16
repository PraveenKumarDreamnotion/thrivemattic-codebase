<?php
/**
 * Uninstall AI Share Plugin
 *
 * @package AI_Share
 * @since 1.0.0
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Include WordPress database functions
require_once ABSPATH . 'wp-admin/includes/upgrade.php';

// Get database prefix
global $wpdb;

// Define table names
$settings_table = $wpdb->prefix . 'ai_share_settings';
$posts_table = $wpdb->prefix . 'ai_share_posts';
$analytics_table = $wpdb->prefix . 'ai_share_analytics';

// Drop custom tables
$wpdb->query("DROP TABLE IF EXISTS {$settings_table}");
$wpdb->query("DROP TABLE IF EXISTS {$posts_table}");
$wpdb->query("DROP TABLE IF EXISTS {$analytics_table}");

// Clear any cached data
wp_cache_flush();

// Remove any scheduled events
wp_clear_scheduled_hook('ai_share_cleanup_analytics');

// Delete any transients
delete_transient('ai_share_analytics_cache');
delete_transient('ai_share_settings_cache');

// Remove any custom capabilities (if added)
$admin_role = get_role('administrator');
if ($admin_role) {
    $admin_role->remove_cap('manage_ai_share');
    $admin_role->remove_cap('view_ai_share_analytics');
}

// Clean up any remaining options (if any were stored in wp_options)
delete_option('ai_share_version');
delete_option('ai_share_activated');

// Remove any custom post meta (if any were stored in wp_postmeta)
$wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_ai_share_%'");

// Log uninstall for debugging
if (defined('WP_DEBUG') && WP_DEBUG) {
    error_log('AI Share plugin uninstalled successfully');
}
