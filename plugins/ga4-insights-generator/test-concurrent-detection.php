<?php
/**
 * Test Concurrent Website Type Detection
 * 
 * This script tests the concurrent detection fix
 * Run this script to verify the fix works correctly
 */

// Load WordPress
require_once('../../../wp-load.php');

// Check if user is logged in and has admin privileges
if (!current_user_can('manage_options')) {
    wp_die('You do not have sufficient permissions to access this page.');
}

echo "<h1>GA4 Concurrent Website Type Detection Test</h1>";

// Test properties (from the debug log)
$test_properties = array(
    '420463941',
    '425416616',
    '367224855'
);

echo "<h2>Test Properties</h2>";
foreach ($test_properties as $property_id) {
    echo "<p><strong>Property ID:</strong> {$property_id}</p>";
}

// Check current cache status
echo "<h2>Current Cache Status</h2>";
foreach ($test_properties as $property_id) {
    $cache_key = 'ga4_website_type_detection_' . $property_id;
    $cache_value = get_transient($cache_key);
    $cache_status = $cache_value ? $cache_value : 'No cache';
    echo "<p><strong>{$property_id}:</strong> {$cache_status}</p>";
}

// Handle cache clearing
if (isset($_POST['clear_all_caches'])) {
    echo "<h2>Cache Clearing</h2>";
    
    if (class_exists('\GA4_Insights\Website_Type_Detector')) {
        $detector = new \GA4_Insights\Website_Type_Detector();
        $result = $detector->clear_all_detection_caches();
        echo "<p><strong>All caches cleared:</strong> " . ($result ? 'Yes' : 'No') . "</p>";
    } else {
        echo "<p>❌ Website_Type_Detector class not available</p>";
    }
}

// Handle concurrent test
if (isset($_POST['test_concurrent'])) {
    echo "<h2>Concurrent Detection Test</h2>";
    
    if (class_exists('\GA4_Insights\Website_Type_Detector')) {
        $detector = new \GA4_Insights\Website_Type_Detector();
        
        // Test the first property
        $property_id = $test_properties[0];
        echo "<p><strong>Testing property:</strong> {$property_id}</p>";
        
        // Check if detection is in progress
        $in_progress = $detector->is_detection_in_progress($property_id);
        echo "<p><strong>Detection in progress:</strong> " . ($in_progress ? 'Yes' : 'No') . "</p>";
        
        // Try detection
        $result = $detector->detect_website_type_with_concurrent_handling($property_id);
        
        if (is_wp_error($result)) {
            echo "<p><strong>Detection Error:</strong> " . esc_html($result->get_error_message()) . "</p>";
            echo "<p><strong>Error Code:</strong> " . esc_html($result->get_error_code()) . "</p>";
        } else {
            echo "<p><strong>Detection Result:</strong> " . esc_html($result) . "</p>";
        }
        
        // Check cache status after detection
        $cache_key = 'ga4_website_type_detection_' . $property_id;
        $cache_value = get_transient($cache_key);
        echo "<p><strong>Cache status after detection:</strong> " . ($cache_value ?: 'No cache') . "</p>";
        
    } else {
        echo "<p>❌ Website_Type_Detector class not available</p>";
    }
}

// Handle database check
if (isset($_POST['check_database'])) {
    echo "<h2>Database Status</h2>";
    
    global $wpdb;
    $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
    
    foreach ($test_properties as $property_id) {
        $full_property_id = 'properties/' . $property_id;
        
        $current_type = $wpdb->get_var($wpdb->prepare(
            "SELECT website_type FROM {$auth_table} WHERE property_id = %s",
            $full_property_id
        ));
        
        echo "<p><strong>{$property_id}:</strong> " . ($current_type ?: 'Not set') . "</p>";
    }
}

echo "<h2>Actions</h2>";
echo "<form method='post'>";
echo "<input type='submit' name='clear_all_caches' value='Clear All Detection Caches' style='margin-right: 10px;'>";
echo "<input type='submit' name='test_concurrent' value='Test Concurrent Detection' style='margin-right: 10px;'>";
echo "<input type='submit' name='check_database' value='Check Database Status'>";
echo "</form>";

echo "<h2>What This Fix Does</h2>";
echo "<ol>";
echo "<li><strong>Shorter Initial Cache:</strong> Uses 5-minute cache instead of 24-hour for concurrent requests</li>";
echo "<li><strong>Cache After Success:</strong> Only sets 24-hour cache after successful detection and database update</li>";
echo "<li><strong>Better Error Handling:</strong> Removes cache on detection failure to allow retries</li>";
echo "<li><strong>Concurrent Handling:</strong> Detects if another process is already running detection</li>";
echo "<li><strong>Wait Mechanism:</strong> Waits for other processes to complete instead of failing</li>";
echo "</ol>";

echo "<h2>Expected Behavior</h2>";
echo "<ul>";
echo "<li>Multiple reports for the same property will not block each other</li>";
echo "<li>First request sets a 5-minute 'in_progress' cache</li>";
echo "<li>Other requests wait for completion instead of failing</li>";
echo "<li>Successful detection sets 24-hour 'completed' cache</li>";
echo "<li>Failed detection removes cache to allow retries</li>";
echo "</ul>";

echo "<h2>Debug Log</h2>";
echo "<p>Check the debug.log file for detailed detection logs:</p>";
echo "<p><code>wp-content/debug.log</code></p>";

echo "<p><strong>Note:</strong> This fix ensures that website type detection works correctly even when multiple reports are generated simultaneously for the same property.</p>";
?> 