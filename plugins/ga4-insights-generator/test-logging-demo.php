<?php
/**
 * Test script to demonstrate comprehensive logging for admin notifications
 * and session key-based data retrieval functionality
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    require_once('../../../wp-load.php');
}

// Ensure we're in admin context
if (!current_user_can('manage_options')) {
    wp_die('Unauthorized access');
}

echo "<h1>GA4 Insights - Comprehensive Logging Demo</h1>";

global $wpdb;

// Test 1: Demonstrate session key-based data retrieval logging
echo "<h2>Test 1: Session Key-Based Data Retrieval Logging</h2>";

// Get a sample session_key from user_reports table
$sample_session = $wpdb->get_var("SELECT session_key FROM {$wpdb->prefix}ga4_insights_user_reports WHERE session_key IS NOT NULL LIMIT 1");

if ($sample_session) {
    echo "<p>Testing with sample session_key: " . esc_html($sample_session) . "</p>";
    
    // Test the get_user_data_from_session_key method
    $user_data = \GA4_Insights\GA4_Insights::get_user_data_from_session_key($sample_session);
    
    echo "<p>Retrieved user data:</p>";
    echo "<ul>";
    echo "<li>user_email: " . esc_html($user_data['user_email']) . "</li>";
    echo "<li>property_name: " . esc_html($user_data['property_name']) . "</li>";
    echo "</ul>";
    
    echo "<p style='color: green;'>✅ Session key-based data retrieval test completed. Check debug.log for detailed logging.</p>";
} else {
    echo "<p style='color: orange;'>⚠️ No session_key available for testing</p>";
}

// Test 2: Demonstrate enhanced admin notification logging
echo "<h2>Test 2: Enhanced Admin Notification Logging</h2>";

if ($sample_session) {
    echo "<p>Testing enhanced admin notification with session_key: " . esc_html($sample_session) . "</p>";
    
    // Test the enhanced admin notification method
    $result = \GA4_Insights\GA4_Insights::send_admin_notification_with_session_data(
        '', // Empty user_email to test retrieval
        '', // Empty property_name to test retrieval
        'Test Failure Step',
        'This is a test notification to demonstrate comprehensive logging',
        'test_generation',
        $sample_session
    );
    
    if (is_wp_error($result)) {
        echo "<p style='color: red;'>❌ Admin notification failed: " . esc_html($result->get_error_message()) . "</p>";
    } else {
        echo "<p style='color: green;'>✅ Enhanced admin notification test completed. Check debug.log for detailed logging.</p>";
    }
} else {
    echo "<p style='color: orange;'>⚠️ No session_key available for admin notification test</p>";
}

// Test 3: Demonstrate observation function logging
echo "<h2>Test 3: Observation Function Logging</h2>";

if ($sample_session) {
    echo "<p>Testing observation function with session_key: " . esc_html($sample_session) . "</p>";
    
    // Get sample user_email and property_id
    $sample_data = $wpdb->get_row($wpdb->prepare(
        "SELECT user_email, property_name FROM {$wpdb->prefix}ga4_insights_user_reports WHERE session_key = %s LIMIT 1",
        $sample_session
    ));
    
    if ($sample_data) {
        // Simulate the observation function call
        echo "<p>Calling observation function with:</p>";
        echo "<ul>";
        echo "<li>user_email: " . esc_html($sample_data->user_email) . "</li>";
        echo "<li>session_key: " . esc_html($sample_session) . "</li>";
        echo "<li>property_name: " . esc_html($sample_data->property_name) . "</li>";
        echo "</ul>";
        
        // Note: We can't actually call the observation function here as it sets up shutdown functions
        // But we can demonstrate the logging that would occur
        echo "<p style='color: green;'>✅ Observation function logging demonstration completed. Check debug.log for detailed logging when actual interruptions occur.</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ No user data found for session_key</p>";
    }
} else {
    echo "<p style='color: orange;'>⚠️ No session_key available for observation function test</p>";
}

// Test 4: Show log categories and their purposes
echo "<h2>Test 4: Log Categories Overview</h2>";

echo "<p>The enhanced logging system uses the following categories:</p>";
echo "<ul>";
echo "<li><strong>[ADMIN NOTIFICATION]</strong> - Logs for admin notification email process</li>";
echo "<li><strong>[SESSION DATA RETRIEVAL]</strong> - Logs for session key-based data retrieval</li>";
echo "<li><strong>[ENHANCED ADMIN NOTIFICATION]</strong> - Logs for the enhanced notification method</li>";
echo "<li><strong>[OBSERVATION]</strong> - Logs for report generation observation and interruption handling</li>";
echo "<li><strong>[REPORT GENERATOR]</strong> - Logs for failure notification in report generation</li>";
echo "</ul>";

// Test 5: Demonstrate log file location and format
echo "<h2>Test 5: Log File Information</h2>";

$log_file = WP_CONTENT_DIR . '/debug.log';
if (file_exists($log_file)) {
    $log_size = filesize($log_file);
    echo "<p>Debug log file location: " . esc_html($log_file) . "</p>";
    echo "<p>Log file size: " . number_format($log_size) . " bytes</p>";
    
    if ($log_size > 0) {
        echo "<p>Recent log entries (last 10 lines):</p>";
        echo "<div style='background: #f5f5f5; padding: 10px; border-radius: 4px; font-family: monospace; font-size: 12px; max-height: 300px; overflow-y: auto;'>";
        
        $log_lines = file($log_file);
        $recent_lines = array_slice($log_lines, -10);
        foreach ($recent_lines as $line) {
            if (strpos($line, 'GA4 Insights') !== false) {
                echo esc_html(trim($line)) . "<br>";
            }
        }
        echo "</div>";
    }
} else {
    echo "<p style='color: orange;'>⚠️ Debug log file not found. Make sure WP_DEBUG_LOG is enabled.</p>";
}

// Test 6: Show what gets logged during admin notification process
echo "<h2>Test 6: Admin Notification Logging Details</h2>";

echo "<p>During an admin notification process, the following information is logged:</p>";
echo "<ol>";
echo "<li><strong>Initial Parameters</strong> - user_email, property_name, failure_step, reason, process_type, session_key</li>";
echo "<li><strong>Session Key Data Retrieval</strong> - Database queries and results for user data retrieval</li>";
echo "<li><strong>Admin Email Configuration</strong> - Available admin notification emails</li>";
echo "<li><strong>Email Sending Process</strong> - Success/failure status for each admin email</li>";
echo "<li><strong>Final Results</strong> - Overall notification process completion status</li>";
echo "</ol>";

echo "<h2>Test Complete</h2>";
echo "<p>The comprehensive logging system has been demonstrated.</p>";
echo "<p><strong>Key Benefits:</strong></p>";
echo "<ul>";
echo "<li>✅ Detailed tracking of session key-based data retrieval</li>";
echo "<li>✅ Complete admin notification email process logging</li>";
echo "<li>✅ Clear categorization of log entries for easy debugging</li>";
echo "<li>✅ Fallback mechanism logging for data retrieval</li>";
echo "<li>✅ Error handling and exception logging</li>";
echo "</ul>";
echo "<p><a href='" . admin_url('admin.php?page=ga4-insights') . "'>Back to GA4 Insights</a></p>"; 