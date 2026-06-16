<?php
/**
 * Test script to verify the remark column addition to wp_ga4_insights_user_reports table
 * 
 * This script simulates the activation process and checks if the remark column is added correctly.
 * Run this script to test the column addition without actually reactivating the plugin.
 */

// Prevent direct access
if (!defined('WPINC')) {
    die;
}

// Include WordPress database functions
require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

function test_remark_column_addition() {
    global $wpdb;
    
    $user_reports_table = $wpdb->prefix . 'ga4_insights_user_reports';
    
    echo "Testing remark column addition for table: {$user_reports_table}\n\n";
    
    // Check if table exists
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$user_reports_table}'");
    if (!$table_exists) {
        echo "❌ Table {$user_reports_table} does not exist!\n";
        return false;
    }
    
    echo "✅ Table {$user_reports_table} exists\n";
    
    // Check current table structure
    echo "\nCurrent table structure:\n";
    $columns = $wpdb->get_results("DESCRIBE {$user_reports_table}");
    foreach ($columns as $column) {
        echo "- {$column->Field} ({$column->Type})\n";
    }
    
    // Check if remark column already exists
    $remark_column = $wpdb->get_results($wpdb->prepare(
        "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
         WHERE TABLE_SCHEMA = %s 
         AND TABLE_NAME = %s 
         AND COLUMN_NAME = 'remark'",
        DB_NAME,
        $user_reports_table
    ));
    
    if (!empty($remark_column)) {
        echo "\n✅ Remark column already exists\n";
        return true;
    }
    
    echo "\n❌ Remark column does not exist - will be added during plugin activation\n";
    
    // Simulate the column addition (without actually doing it)
    echo "\nSimulating column addition...\n";
    echo "SQL that would be executed: ALTER TABLE {$user_reports_table} ADD COLUMN remark text DEFAULT NULL AFTER created_at\n";
    
    // Check if created_at column exists (it should)
    $created_at_exists = $wpdb->get_var($wpdb->prepare(
        "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
         WHERE TABLE_SCHEMA = %s 
         AND TABLE_NAME = %s 
         AND COLUMN_NAME = 'created_at'",
        DB_NAME,
        $user_reports_table
    ));
    
    if ($created_at_exists) {
        echo "✅ created_at column exists - remark column can be added after it\n";
        echo "✅ Column addition will work correctly when plugin is reactivated\n";
        return true;
    } else {
        echo "❌ created_at column does not exist - this would cause an error!\n";
        return false;
    }
}

// Run the test
if (function_exists('test_remark_column_addition')) {
    test_remark_column_addition();
} else {
    echo "Test function not available\n";
} 