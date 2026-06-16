<?php
/**
 * Test No-Cache Website Type Detection
 * 
 * This script tests that website type detection works without any caching
 * Run this script to verify the no-cache implementation works correctly
 */

// Load WordPress
require_once('../../../wp-load.php');

// Check if user is logged in and has admin privileges
if (!current_user_can('manage_options')) {
    wp_die('You do not have sufficient permissions to access this page.');
}

echo "<h1>GA4 No-Cache Website Type Detection Test</h1>";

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

// Check current database status
echo "<h2>Current Database Status</h2>";
global $wpdb;
$auth_table = $wpdb->prefix . 'ga4_insights_auth_details';

foreach ($test_properties as $property_id) {
    $full_property_id = 'properties/' . $property_id;
    
    $current_type = $wpdb->get_var($wpdb->prepare(
        "SELECT website_type FROM {$auth_table} WHERE property_id = %s",
        $full_property_id
    ));
    
    $current_domain = $wpdb->get_var($wpdb->prepare(
        "SELECT domain_name FROM {$auth_table} WHERE property_id = %s",
        $full_property_id
    ));
    
    echo "<p><strong>Property {$property_id}:</strong><br>";
    echo "Website Type: " . ($current_type ?: 'Not set') . "<br>";
    echo "Domain: " . ($current_domain ?: 'Not set') . "</p>";
}

// Test detection without cache
echo "<h2>Testing Detection Without Cache</h2>";

foreach ($test_properties as $property_id) {
    echo "<h3>Testing Property: {$property_id}</h3>";
    
    try {
        // Load the Website_Type_Detector class
        require_once('includes/class-website-type-detector.php');
        $detector = new \GA4_Insights\Website_Type_Detector();
        
        // Test detection
        $start_time = microtime(true);
        $result = $detector->detect_website_type($property_id);
        $end_time = microtime(true);
        
        $execution_time = round(($end_time - $start_time) * 1000, 2);
        
        if (is_wp_error($result)) {
            echo "<p style='color: red;'>❌ Detection failed: " . $result->get_error_message() . "</p>";
        } else {
            echo "<p style='color: green;'>✅ Detection successful: {$result}</p>";
        }
        
        echo "<p>Execution time: {$execution_time}ms</p>";
        
        // Check if result was stored in database
        $full_property_id = 'properties/' . $property_id;
        $stored_type = $wpdb->get_var($wpdb->prepare(
            "SELECT website_type FROM {$auth_table} WHERE property_id = %s",
            $full_property_id
        ));
        
        if ($stored_type) {
            echo "<p style='color: green;'>✅ Result stored in database: {$stored_type}</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ Result not stored in database</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Exception: " . $e->getMessage() . "</p>";
    }
    
    echo "<hr>";
}

// Test multiple concurrent detections
echo "<h2>Testing Multiple Concurrent Detections</h2>";

echo "<p>Testing multiple detections for the same property to ensure no caching blocks them...</p>";

$test_property = '420463941';
echo "<h3>Testing Multiple Detections for Property: {$test_property}</h3>";

for ($i = 1; $i <= 3; $i++) {
    echo "<h4>Detection Attempt {$i}</h4>";
    
    try {
        $detector = new \GA4_Insights\Website_Type_Detector();
        
        $start_time = microtime(true);
        $result = $detector->detect_website_type($test_property);
        $end_time = microtime(true);
        
        $execution_time = round(($end_time - $start_time) * 1000, 2);
        
        if (is_wp_error($result)) {
            echo "<p style='color: red;'>❌ Detection {$i} failed: " . $result->get_error_message() . "</p>";
        } else {
            echo "<p style='color: green;'>✅ Detection {$i} successful: {$result}</p>";
        }
        
        echo "<p>Execution time: {$execution_time}ms</p>";
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Exception in detection {$i}: " . $e->getMessage() . "</p>";
    }
}

// Check for any remaining transients
echo "<h2>Checking for Remaining Transients</h2>";

$transients = $wpdb->get_col(
    "SELECT option_name FROM {$wpdb->options} 
     WHERE option_name LIKE '_transient_ga4_website_type_detection_%'"
);

if (empty($transients)) {
    echo "<p style='color: green;'>✅ No website type detection transients found</p>";
} else {
    echo "<p style='color: orange;'>⚠️ Found " . count($transients) . " transients:</p>";
    foreach ($transients as $transient) {
        echo "<p>- {$transient}</p>";
    }
}

echo "<h2>Test Complete</h2>";
echo "<p>The no-cache implementation should now allow website type detection to run immediately every time a report is generated.</p>";
echo "<p>Check the debug.log file for detection logs when you generate reports.</p>";
?> 