<?php
/**
 * Test script for property_name synchronization functionality
 * 
 * This script tests the property_name column addition and synchronization
 * between auth_details and user_reports tables.
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    require_once('../../../wp-load.php');
}

// Ensure we're in admin context
if (!current_user_can('manage_options')) {
    wp_die('Unauthorized access');
}

echo "<h1>GA4 Insights - Property Name Sync Test</h1>";

global $wpdb;

// Test 1: Check if property_name column exists in user_reports table
echo "<h2>Test 1: Check property_name column in user_reports table</h2>";
$user_reports_table = $wpdb->prefix . 'ga4_insights_user_reports';
$property_name_exists = $wpdb->get_var($wpdb->prepare(
    "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = %s 
    AND TABLE_NAME = %s 
    AND COLUMN_NAME = 'property_name'",
    DB_NAME,
    $user_reports_table
));

if ($property_name_exists) {
    echo "<p style='color: green;'>✅ property_name column exists in user_reports table</p>";
} else {
    echo "<p style='color: red;'>❌ property_name column does not exist in user_reports table</p>";
    
    // Try to add the column
    echo "<p>Attempting to add property_name column...</p>";
    $result = $wpdb->query("ALTER TABLE {$user_reports_table} ADD COLUMN property_name varchar(255) DEFAULT NULL AFTER session_key, ADD KEY property_name (property_name)");
    
    if ($result !== false) {
        echo "<p style='color: green;'>✅ Successfully added property_name column</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to add property_name column</p>";
    }
}

// Test 2: Check auth_details table structure
echo "<h2>Test 2: Check auth_details table structure</h2>";
$auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
$auth_columns = $wpdb->get_results($wpdb->prepare(
    "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = %s 
    AND TABLE_NAME = %s 
    AND COLUMN_NAME IN ('user_email', 'property_id', 'property_name', 'session_key')",
    DB_NAME,
    $auth_table
));

$required_columns = array('user_email', 'property_id', 'property_name', 'session_key');
$found_columns = array_column($auth_columns, 'COLUMN_NAME');

foreach ($required_columns as $column) {
    if (in_array($column, $found_columns)) {
        echo "<p style='color: green;'>✅ {$column} column exists in auth_details table</p>";
    } else {
        echo "<p style='color: red;'>❌ {$column} column missing in auth_details table</p>";
    }
}

// Test 3: Check sample data
echo "<h2>Test 3: Check sample data</h2>";
$sample_auth = $wpdb->get_row("SELECT user_email, property_id, property_name, session_key FROM {$auth_table} LIMIT 1");
if ($sample_auth) {
    echo "<p>Sample auth_details record:</p>";
    echo "<ul>";
    echo "<li>user_email: " . esc_html($sample_auth->user_email) . "</li>";
    echo "<li>property_id: " . esc_html($sample_auth->property_id) . "</li>";
    echo "<li>property_name: " . esc_html($sample_auth->property_name) . "</li>";
    echo "<li>session_key: " . esc_html($sample_auth->session_key) . "</li>";
    echo "</ul>";
} else {
    echo "<p style='color: orange;'>⚠️ No auth_details records found</p>";
}

// Test 4: Test Property_Sync class
echo "<h2>Test 4: Test Property_Sync class</h2>";
try {
    require_once(plugin_dir_path(__FILE__) . 'includes/class-ga4-insights-property-sync.php');
    $property_sync = new \GA4_Insights\Property_Sync();
    echo "<p style='color: green;'>✅ Property_Sync class loaded successfully</p>";
    
    // Test sync_all_existing_records method
    $sync_results = $property_sync->sync_all_existing_records();
    echo "<p>Sync results:</p>";
    echo "<ul>";
    echo "<li>Total processed: " . $sync_results['total_processed'] . "</li>";
    echo "<li>Successful updates: " . $sync_results['successful_updates'] . "</li>";
    echo "<li>Failed updates: " . $sync_results['failed_updates'] . "</li>";
    echo "</ul>";
    
    if (!empty($sync_results['errors'])) {
        echo "<p style='color: orange;'>Errors:</p>";
        echo "<ul>";
        foreach ($sync_results['errors'] as $error) {
            echo "<li>" . esc_html($error) . "</li>";
        }
        echo "</ul>";
    }
    
} catch (\Exception $e) {
    echo "<p style='color: red;'>❌ Error testing Property_Sync class: " . esc_html($e->getMessage()) . "</p>";
}

// Test 5: Check user_reports table for property_name data
echo "<h2>Test 5: Check user_reports table for property_name data</h2>";
$user_reports_with_property = $wpdb->get_var("SELECT COUNT(*) FROM {$user_reports_table} WHERE property_name IS NOT NULL");
$total_user_reports = $wpdb->get_var("SELECT COUNT(*) FROM {$user_reports_table}");

echo "<p>User reports with property_name: {$user_reports_with_property} / {$total_user_reports}</p>";

if ($user_reports_with_property > 0) {
    echo "<p style='color: green;'>✅ Some user_reports records have property_name set</p>";
} else {
    echo "<p style='color: orange;'>⚠️ No user_reports records have property_name set</p>";
}

echo "<h2>Test Complete</h2>";
echo "<p>Property name synchronization functionality has been tested.</p>";
echo "<p><a href='" . admin_url('admin.php?page=ga4-insights') . "'>Back to GA4 Insights</a></p>"; 