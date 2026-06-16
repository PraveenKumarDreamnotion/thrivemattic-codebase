<?php
/**
 * Debug Website Type Detection
 * 
 * This script helps debug the website type detection feature
 * Run this script to check current status and clear cache
 */

// Load WordPress
require_once('../../../wp-load.php');

// Check if user is logged in and has admin privileges
if (!current_user_can('manage_options')) {
    wp_die('You do not have sufficient permissions to access this page.');
}

echo "<h1>GA4 Website Type Detection Debug</h1>";

// Property ID to test (from the debug log)
$property_id = '367224855';
$full_property_id = 'properties/' . $property_id;

echo "<h2>Current Status</h2>";

// Check database for current website type
global $wpdb;
$auth_table = $wpdb->prefix . 'ga4_insights_auth_details';

$current_type = $wpdb->get_var($wpdb->prepare(
    "SELECT website_type FROM {$auth_table} WHERE property_id = %s",
    $full_property_id
));

echo "<p><strong>Property ID:</strong> {$full_property_id}</p>";
echo "<p><strong>Current website type in database:</strong> " . ($current_type ?: 'Not set') . "</p>";

// Check if cache exists
$cache_key = 'ga4_website_type_detection_' . $property_id;
$cache_exists = get_transient($cache_key);

echo "<p><strong>Detection cache exists:</strong> " . ($cache_exists ? 'Yes (24-hour cache active)' : 'No') . "</p>";

// Check if we can access the detection classes
echo "<h2>Class Availability</h2>";

if (class_exists('\GA4_Insights\Website_Type_Detector')) {
    echo "<p>✅ Website_Type_Detector class is available</p>";
} else {
    echo "<p>❌ Website_Type_Detector class is NOT available</p>";
}

if (class_exists('\GA4_Insights\HTML_Analyzer')) {
    echo "<p>✅ HTML_Analyzer class is available</p>";
} else {
    echo "<p>❌ HTML_Analyzer class is NOT available</p>";
}

if (class_exists('\GA4_Insights\Content_Classifier')) {
    echo "<p>✅ Content_Classifier class is available</p>";
} else {
    echo "<p>❌ Content_Classifier class is NOT available</p>";
}

// Handle cache clearing
if (isset($_POST['clear_cache'])) {
    echo "<h2>Cache Clearing</h2>";
    
    // Clear the transient
    $deleted = delete_transient($cache_key);
    echo "<p><strong>Cache cleared:</strong> " . ($deleted ? 'Yes' : 'No') . "</p>";
    
    // Also clear using the detector class if available
    if (class_exists('\GA4_Insights\Website_Type_Detector')) {
        $detector = new \GA4_Insights\Website_Type_Detector();
        $detector->clear_detection_cache($property_id);
        echo "<p>✅ Detection cache cleared via Website_Type_Detector class</p>";
    }
    
    echo "<p><strong>Cache status after clearing:</strong> " . (get_transient($cache_key) ? 'Still exists' : 'Cleared') . "</p>";
}

// Handle manual detection test
if (isset($_POST['test_detection'])) {
    echo "<h2>Manual Detection Test</h2>";
    
    if (class_exists('\GA4_Insights\Website_Type_Detector')) {
        try {
            $detector = new \GA4_Insights\Website_Type_Detector();
            $result = $detector->detect_website_type($property_id);
            
            if (is_wp_error($result)) {
                echo "<p><strong>Detection Error:</strong> " . esc_html($result->get_error_message()) . "</p>";
                echo "<p><strong>Error Code:</strong> " . esc_html($result->get_error_code()) . "</p>";
            } else {
                echo "<p><strong>Detection Result:</strong> " . esc_html($result) . "</p>";
                
                // Check if it was updated in database
                $updated_type = $wpdb->get_var($wpdb->prepare(
                    "SELECT website_type FROM {$auth_table} WHERE property_id = %s",
                    $full_property_id
                ));
                echo "<p><strong>Updated website type in database:</strong> " . ($updated_type ?: 'Not updated') . "</p>";
            }
        } catch (Exception $e) {
            echo "<p><strong>Exception:</strong> " . esc_html($e->getMessage()) . "</p>";
        }
    } else {
        echo "<p>❌ Website_Type_Detector class not available</p>";
    }
}

echo "<h2>Actions</h2>";
echo "<form method='post'>";
echo "<input type='submit' name='clear_cache' value='Clear Detection Cache' style='margin-right: 10px;'>";
echo "<input type='submit' name='test_detection' value='Test Detection Now'>";
echo "</form>";

echo "<h2>Admin Test Page</h2>";
echo "<p>You can also use the admin test page:</p>";
echo "<p><a href='" . admin_url('admin.php?page=ga4-insights-test-detection&property_id=' . $property_id) . "' target='_blank'>Open Admin Test Page</a></p>";

echo "<h2>Debug Log</h2>";
echo "<p>Check the debug.log file for detailed detection logs:</p>";
echo "<p><code>wp-content/debug.log</code></p>";

echo "<h2>Next Steps</h2>";
echo "<ol>";
echo "<li>Clear the detection cache using the button above</li>";
echo "<li>Generate a new GA4 report to trigger detection</li>";
echo "<li>Check the debug.log for detailed detection steps</li>";
echo "<li>Use the admin test page for manual testing</li>";
echo "</ol>";

echo "<p><strong>Note:</strong> The detection is cached for 24 hours to prevent repeated API calls. After clearing the cache, the next report generation will trigger a fresh detection attempt.</p>";
?> 