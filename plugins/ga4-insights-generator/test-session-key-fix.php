<?php
/**
 * Test script to verify session key-based data retrieval for admin notifications
 * 
 * This script tests the enhanced functionality that retrieves user data from
 * the user_reports table using session_key when admin notifications are sent.
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    require_once('../../../wp-load.php');
}

// Ensure we're in admin context
if (!current_user_can('manage_options')) {
    wp_die('Unauthorized access');
}

echo "<h1>GA4 Insights - Session Key Data Retrieval Test</h1>";

global $wpdb;

// Test 1: Check current user_reports data
echo "<h2>Test 1: Current User Reports Data</h2>";

$user_reports = $wpdb->get_results("
    SELECT user_email, property_name, session_key, status, created_at 
    FROM {$wpdb->prefix}ga4_insights_user_reports 
    ORDER BY created_at DESC 
    LIMIT 10
");

if ($user_reports) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>User Email</th><th>Property Name</th><th>Session Key</th><th>Status</th><th>Created At</th></tr>";
    
    foreach ($user_reports as $report) {
        echo "<tr>";
        echo "<td>" . esc_html($report->user_email) . "</td>";
        echo "<td>" . esc_html($report->property_name) . "</td>";
        echo "<td>" . esc_html($report->session_key) . "</td>";
        echo "<td>" . esc_html($report->status) . "</td>";
        echo "<td>" . esc_html($report->created_at) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No user reports found.</p>";
}

// Test 2: Test session key-based data retrieval
echo "<h2>Test 2: Session Key Data Retrieval Test</h2>";

if ($user_reports) {
    $test_session_key = $user_reports[0]->session_key;
    echo "<p>Testing with session key: <strong>" . esc_html($test_session_key) . "</strong></p>";
    
    // Test the helper method
    $user_data = \GA4_Insights\GA4_Insights::get_user_data_from_session_key($test_session_key);
    
    echo "<h3>Retrieved User Data:</h3>";
    echo "<ul>";
    echo "<li><strong>User Email:</strong> " . esc_html($user_data['user_email']) . "</li>";
    echo "<li><strong>Property Name:</strong> " . esc_html($user_data['property_name']) . "</li>";
    echo "</ul>";
    
    if (!empty($user_data['user_email']) && !empty($user_data['property_name'])) {
        echo "<p style='color: green;'>✅ Session key data retrieval is working correctly!</p>";
    } else {
        echo "<p style='color: red;'>❌ Session key data retrieval failed!</p>";
    }
} else {
    echo "<p>No user reports available for testing.</p>";
}

// Test 3: Test admin notification with session key
echo "<h2>Test 3: Admin Notification with Session Key Test</h2>";

if ($user_reports) {
    $test_session_key = $user_reports[0]->session_key;
    echo "<p>Testing admin notification with session key: <strong>" . esc_html($test_session_key) . "</strong></p>";
    
    // Test the enhanced admin notification method
    $result = \GA4_Insights\GA4_Insights::send_admin_notification_with_session_data(
        '', // Empty user_email to test session key retrieval
        '', // Empty property_name to test session key retrieval
        'Test Failure Step',
        'This is a test notification to verify session key data retrieval',
        'test_process',
        $test_session_key
    );
    
    if (is_wp_error($result)) {
        echo "<p style='color: red;'>❌ Admin notification failed: " . esc_html($result->get_error_message()) . "</p>";
    } else {
        echo "<p style='color: green;'>✅ Admin notification sent successfully!</p>";
    }
} else {
    echo "<p>No user reports available for testing.</p>";
}

// Test 4: Check debug log for session key data retrieval
echo "<h2>Test 4: Debug Log Analysis</h2>";

$debug_log_path = WP_CONTENT_DIR . '/debug.log';
if (file_exists($debug_log_path)) {
    $log_content = file_get_contents($debug_log_path);
    
    // Look for session key data retrieval logs
    $session_logs = array();
    $lines = explode("\n", $log_content);
    
    foreach ($lines as $line) {
        if (strpos($line, '[SESSION DATA RETRIEVAL]') !== false || 
            strpos($line, '[ADMIN NOTIFICATION]') !== false) {
            $session_logs[] = $line;
        }
    }
    
    if ($session_logs) {
        echo "<h3>Recent Session Key Data Retrieval Logs:</h3>";
        echo "<div style='background: #f5f5f5; padding: 10px; max-height: 300px; overflow-y: auto;'>";
        foreach (array_slice($session_logs, -10) as $log) {
            echo "<div style='margin: 2px 0; font-family: monospace; font-size: 12px;'>" . esc_html($log) . "</div>";
        }
        echo "</div>";
    } else {
        echo "<p>No session key data retrieval logs found in debug.log</p>";
    }
} else {
    echo "<p>Debug log file not found at: " . esc_html($debug_log_path) . "</p>";
}

// Test 5: Verify Report Generator Session Key Storage
echo "<h2>Test 5: Report Generator Session Key Storage Test</h2>";

// Create a test report generator instance
$test_report_generator = new \GA4_Insights\Report_Generator('test_token', 'test_session_key_123');

// Use reflection to check if session_key is stored
$reflection = new ReflectionClass($test_report_generator);
$session_key_property = $reflection->getProperty('session_key');
$session_key_property->setAccessible(true);
$stored_session_key = $session_key_property->getValue($test_report_generator);

echo "<p><strong>Stored Session Key:</strong> " . esc_html($stored_session_key) . "</p>";

if ($stored_session_key === 'test_session_key_123') {
    echo "<p style='color: green;'>✅ Report Generator session key storage is working correctly!</p>";
} else {
    echo "<p style='color: red;'>❌ Report Generator session key storage failed!</p>";
}

echo "<h2>Summary</h2>";
echo "<p>This test verifies that:</p>";
echo "<ul>";
echo "<li>Session key-based data retrieval is working</li>";
echo "<li>Admin notifications can retrieve user data from session keys</li>";
echo "<li>Report Generator properly stores session keys</li>";
echo "<li>Debug logging captures session key data retrieval</li>";
echo "</ul>";

echo "<p><strong>Note:</strong> Check the debug.log file for detailed logs of the session key data retrieval process.</p>";
?> 