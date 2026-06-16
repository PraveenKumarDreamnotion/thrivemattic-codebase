<?php
/**
 * Database Schema Update Script
 * 
 * This script manually updates the database schema to add the missing domain_name column
 * to the ga4_insights_auth_details table.
 * 
 * Usage: Run this script in the browser or via CLI to update the database schema.
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    // If running via CLI or direct access, load WordPress
    if (!file_exists('../../../wp-load.php')) {
        die('WordPress not found. Please run this script from the plugin directory.');
    }
    require_once('../../../wp-load.php');
}

echo "<h1>GA4 Insights - Database Schema Update</h1>\n";

try {
    global $wpdb;
    
    // Check if auth_details table exists
    $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$auth_table}'") === $auth_table;
    
    if (!$table_exists) {
        echo "<p>❌ Auth details table does not exist. Please activate the plugin first.</p>\n";
        exit;
    }
    
    echo "<p>✓ Auth details table exists</p>\n";
    
    // Check if domain_name column exists
    $columns = $wpdb->get_results("DESCRIBE {$auth_table}");
    $has_domain_name = false;
    $has_website_type = false;
    
    foreach ($columns as $column) {
        if ($column->Field === 'domain_name') {
            $has_domain_name = true;
        }
        if ($column->Field === 'website_type') {
            $has_website_type = true;
        }
    }
    
    echo "<h2>Current Schema Status</h2>\n";
    echo "<p>domain_name column: " . ($has_domain_name ? "✓ Exists" : "❌ Missing") . "</p>\n";
    echo "<p>website_type column: " . ($has_website_type ? "✓ Exists" : "❌ Missing") . "</p>\n";
    
    // Add missing columns
    $updates_made = false;
    
    if (!$has_domain_name) {
        echo "<h2>Adding domain_name column</h2>\n";
        $result = $wpdb->query("ALTER TABLE {$auth_table} ADD COLUMN domain_name varchar(255) DEFAULT NULL");
        if ($result !== false) {
            echo "<p>✓ Successfully added domain_name column</p>\n";
            $updates_made = true;
        } else {
            echo "<p>❌ Failed to add domain_name column: " . $wpdb->last_error . "</p>\n";
        }
    }
    
    if (!$has_website_type) {
        echo "<h2>Adding website_type column</h2>\n";
        $result = $wpdb->query("ALTER TABLE {$auth_table} ADD COLUMN website_type varchar(50) DEFAULT 'unknown'");
        if ($result !== false) {
            echo "<p>✓ Successfully added website_type column</p>\n";
            $updates_made = true;
        } else {
            echo "<p>❌ Failed to add website_type column: " . $wpdb->last_error . "</p>\n";
        }
    }
    
    // Verify the update
    echo "<h2>Verification</h2>\n";
    $columns_after = $wpdb->get_results("DESCRIBE {$auth_table}");
    $has_domain_name_after = false;
    $has_website_type_after = false;
    
    foreach ($columns_after as $column) {
        if ($column->Field === 'domain_name') {
            $has_domain_name_after = true;
        }
        if ($column->Field === 'website_type') {
            $has_website_type_after = true;
        }
    }
    
    echo "<p>domain_name column: " . ($has_domain_name_after ? "✓ Exists" : "❌ Still missing") . "</p>\n";
    echo "<p>website_type column: " . ($has_website_type_after ? "✓ Exists" : "❌ Still missing") . "</p>\n";
    
    // Show table structure
    echo "<h2>Current Table Structure</h2>\n";
    echo "<pre>\n";
    foreach ($columns_after as $column) {
        echo sprintf("%-20s %-20s %-10s %-10s %-10s %-10s\n", 
            $column->Field, 
            $column->Type, 
            $column->Null, 
            $column->Key, 
            $column->Default, 
            $column->Extra
        );
    }
    echo "</pre>\n";
    
    if ($updates_made) {
        echo "<h2>Update Summary</h2>\n";
        echo "<p>✅ Database schema has been updated successfully!</p>\n";
        echo "<p>The website type detection feature should now work correctly for multiple report generation.</p>\n";
    } else {
        echo "<h2>Update Summary</h2>\n";
        echo "<p>ℹ️ No updates were needed. The database schema is already up to date.</p>\n";
    }
    
    // Test the fallback method
    echo "<h2>Testing Fallback Method</h2>\n";
    if (class_exists('GA4_Insights\Website_Type_Detector')) {
        $detector = new \GA4_Insights\Website_Type_Detector();
        
        // Test with reflection to access private method
        $reflection = new \ReflectionClass($detector);
        $method = $reflection->getMethod('get_website_url_from_database');
        $method->setAccessible(true);
        
        // Test with a dummy property ID
        $test_result = $method->invoke($detector, 'test_property_123');
        echo "<p>✓ Fallback method test completed. Result: " . ($test_result ? $test_result : 'false (no URL found)') . "</p>\n";
    } else {
        echo "<p>❌ Website_Type_Detector class not found</p>\n";
    }
    
} catch (\Exception $e) {
    echo "<h2>Error</h2>\n";
    echo "<p><strong>Exception:</strong> " . esc_html($e->getMessage()) . "</p>\n";
    echo "<p><strong>File:</strong> " . esc_html($e->getFile()) . "</p>\n";
    echo "<p><strong>Line:</strong> " . esc_html($e->getLine()) . "</p>\n";
}

echo "<hr>\n";
echo "<p><em>Update completed at: " . current_time('mysql') . "</em></p>\n";
echo "<p><a href='" . admin_url('admin.php?page=ga4-insights-admin') . "' class='button'>Back to Admin</a></p>\n";
?> 