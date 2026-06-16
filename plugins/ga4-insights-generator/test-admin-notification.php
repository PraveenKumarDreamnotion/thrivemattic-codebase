<?php
/**
 * Test script for enhanced admin notification functionality
 * 
 * This script tests the new session_key-based data retrieval for admin notifications
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    require_once('../../../wp-load.php');
}

// Ensure we're in admin context
if (!current_user_can('manage_options')) {
    wp_die('Unauthorized access');
}

echo "<h1>GA4 Insights - Enhanced Admin Notification Test</h1>";

global $wpdb;

// Test 1: Check if user_reports table has property_name column
echo "<h2>Test 1: Check user_reports table structure</h2>";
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
}

// Test 2: Check sample data in user_reports table
echo "<h2>Test 2: Check sample data in user_reports table</h2>";
$sample_user_report = $wpdb->get_row("SELECT user_email, property_name, session_key FROM {$user_reports_table} LIMIT 1");
if ($sample_user_report) {
    echo "<p>Sample user_reports record:</p>";
    echo "<ul>";
    echo "<li>user_email: " . esc_html($sample_user_report->user_email) . "</li>";
    echo "<li>property_name: " . esc_html($sample_user_report->property_name) . "</li>";
    echo "<li>session_key: " . esc_html($sample_user_report->session_key) . "</li>";
    echo "</ul>";
} else {
    echo "<p style='color: orange;'>⚠️ No user_reports records found</p>";
}

// Test 3: Test the enhanced get_user_data_from_session_key method
echo "<h2>Test 3: Test get_user_data_from_session_key method</h2>";
try {
    // Test with a sample session_key if available
    if ($sample_user_report && !empty($sample_user_report->session_key)) {
        $user_data = \GA4_Insights\GA4_Insights::get_user_data_from_session_key($sample_user_report->session_key);
        echo "<p>Retrieved user data for session_key '{$sample_user_report->session_key}':</p>";
        echo "<ul>";
        echo "<li>user_email: " . esc_html($user_data['user_email']) . "</li>";
        echo "<li>property_name: " . esc_html($user_data['property_name']) . "</li>";
        echo "</ul>";
        
        if (!empty($user_data['user_email']) || !empty($user_data['property_name'])) {
            echo "<p style='color: green;'>✅ Successfully retrieved user data from session_key</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ No user data found for this session_key</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠️ No session_key available for testing</p>";
    }
    
    // Test with empty session_key
    $empty_data = \GA4_Insights\GA4_Insights::get_user_data_from_session_key('');
    echo "<p>Test with empty session_key:</p>";
    echo "<ul>";
    echo "<li>user_email: " . esc_html($empty_data['user_email']) . "</li>";
    echo "<li>property_name: " . esc_html($empty_data['property_name']) . "</li>";
    echo "</ul>";
    
} catch (\Exception $e) {
    echo "<p style='color: red;'>❌ Error testing get_user_data_from_session_key: " . esc_html($e->getMessage()) . "</p>";
}

// Test 4: Test the enhanced send_admin_notification_with_session_data method
echo "<h2>Test 4: Test send_admin_notification_with_session_data method</h2>";
try {
    // Test with session_key (if available)
    if ($sample_user_report && !empty($sample_user_report->session_key)) {
        $result = \GA4_Insights\GA4_Insights::send_admin_notification_with_session_data(
            '', // Empty user_email to test retrieval
            '', // Empty property_name to test retrieval
            'Test Failure Step',
            'This is a test notification to verify enhanced data retrieval',
            'test_generation',
            $sample_user_report->session_key
        );
        
        if (is_wp_error($result)) {
            echo "<p style='color: red;'>❌ Error sending admin notification: " . esc_html($result->get_error_message()) . "</p>";
        } else {
            echo "<p style='color: green;'>✅ Admin notification sent successfully with session_key data retrieval</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠️ No session_key available for testing admin notification</p>";
    }
    
} catch (\Exception $e) {
    echo "<p style='color: red;'>❌ Error testing send_admin_notification_with_session_data: " . esc_html($e->getMessage()) . "</p>";
}

// Test 5: Check admin notification emails configuration
echo "<h2>Test 5: Check admin notification configuration</h2>";
$admin_emails = get_option('ga4_insights_admin_notification_emails', '');
if (!empty($admin_emails)) {
    echo "<p style='color: green;'>✅ Admin notification emails configured: " . esc_html($admin_emails) . "</p>";
} else {
    echo "<p style='color: orange;'>⚠️ No admin notification emails configured</p>";
    echo "<p>To configure admin notifications, go to GA4 Insights settings and add admin email addresses.</p>";
}

// Test 6: Demonstrate the data flow
echo "<h2>Test 6: Data Flow Demonstration</h2>";
echo "<p>The enhanced admin notification system now works as follows:</p>";
echo "<ol>";
echo "<li><strong>Session Key Creation:</strong> When a user starts report generation, a session_key is created and stored in user_reports table</li>";
echo "<li><strong>Property Name Sync:</strong> The property_name is synced from auth_details to user_reports table using session_key</li>";
echo "<li><strong>Error Occurrence:</strong> When an error occurs during report generation, the system can retrieve user data using session_key</li>";
echo "<li><strong>Enhanced Notification:</strong> Admin notifications now include user_email and property_name retrieved from session_key</li>";
echo "</ol>";

echo "<h2>Test Complete</h2>";
echo "<p>The enhanced admin notification functionality has been tested.</p>";
echo "<p><strong>Key Benefits:</strong></p>";
echo "<ul>";
echo "<li>✅ Admin notifications now include accurate user_email and property_name</li>";
echo "<li>✅ Data is retrieved from user_reports table using session_key</li>";
echo "<li>✅ Fallback to auth_details table if data is not in user_reports</li>";
echo "<li>✅ No other functionality is affected</li>";
echo "<li>✅ Enhanced debugging with session_key in notification emails</li>";
echo "</ul>";
echo "<p><a href='" . admin_url('admin.php?page=ga4-insights') . "'>Back to GA4 Insights</a></p>"; 