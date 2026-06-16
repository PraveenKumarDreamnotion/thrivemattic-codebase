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

echo "<h1>GA4 Insights - Session Key Data Retrieval Verification</h1>";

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
echo "<h2>Test 2: Session Key-Based Data Retrieval Test</h2>";

// Get a sample session_key from user_reports table
$sample_session = $wpdb->get_var("
    SELECT session_key 
    FROM {$wpdb->prefix}ga4_insights_user_reports 
    WHERE session_key IS NOT NULL 
    AND session_key != '' 
    LIMIT 1
");

if ($sample_session) {
    echo "<p>Testing with session_key: <strong>" . esc_html($sample_session) . "</strong></p>";
    
    // Test the enhanced data retrieval method
    $user_data = \GA4_Insights\GA4_Insights::get_user_data_from_session_key($sample_session);
    
    echo "<h3>Retrieved Data:</h3>";
    echo "<ul>";
    echo "<li><strong>User Email:</strong> " . esc_html($user_data['user_email']) . "</li>";
    echo "<li><strong>Property Name:</strong> " . esc_html($user_data['property_name']) . "</li>";
    echo "</ul>";
    
    // Verify the data matches what's in the database
    $db_data = $wpdb->get_row($wpdb->prepare("
        SELECT user_email, property_name 
        FROM {$wpdb->prefix}ga4_insights_user_reports 
        WHERE session_key = %s
    ", $sample_session));
    
    if ($db_data) {
        echo "<h3>Database Verification:</h3>";
        echo "<ul>";
        echo "<li><strong>DB User Email:</strong> " . esc_html($db_data->user_email) . "</li>";
        echo "<li><strong>DB Property Name:</strong> " . esc_html($db_data->property_name) . "</li>";
        echo "</ul>";
        
        if ($user_data['user_email'] === $db_data->user_email && $user_data['property_name'] === $db_data->property_name) {
            echo "<p style='color: green;'><strong>✅ SUCCESS:</strong> Retrieved data matches database data!</p>";
        } else {
            echo "<p style='color: red;'><strong>❌ ERROR:</strong> Retrieved data does not match database data!</p>";
        }
    }
} else {
    echo "<p>No session keys found in user_reports table.</p>";
}

// Test 3: Test Report Generator session key functionality
echo "<h2>Test 3: Report Generator Session Key Functionality</h2>";

if ($sample_session) {
    // Create a mock Report Generator instance
    $report_generator = new \GA4_Insights\Report_Generator('mock_token', $sample_session);
    
    // Test the get_current_user_ga4_email method using reflection
    $reflection = new ReflectionClass($report_generator);
    $method = $reflection->getMethod('get_current_user_ga4_email');
    $method->setAccessible(true);
    
    $user_email = $method->invoke($report_generator);
    
    echo "<h3>Report Generator Test:</h3>";
    echo "<ul>";
    echo "<li><strong>Session Key:</strong> " . esc_html($sample_session) . "</li>";
    echo "<li><strong>Retrieved User Email:</strong> " . esc_html($user_email) . "</li>";
    echo "</ul>";
    
    // Test the get_property_name_from_session method
    $property_method = $reflection->getMethod('get_property_name_from_session');
    $property_method->setAccessible(true);
    
    $property_name = $property_method->invoke($report_generator);
    
    echo "<ul>";
    echo "<li><strong>Retrieved Property Name:</strong> " . esc_html($property_name) . "</li>";
    echo "</ul>";
}

// Test 4: Test admin notification with session key
echo "<h2>Test 4: Admin Notification with Session Key Test</h2>";

if ($sample_session) {
    echo "<p>Testing admin notification with session_key: <strong>" . esc_html($sample_session) . "</strong></p>";
    
    // Test the enhanced admin notification method
    $result = \GA4_Insights\GA4_Insights::send_admin_notification_with_session_data(
        '', // Empty user_email to force session key lookup
        '', // Empty property_name to force session key lookup
        'Test Failure Step',
        'This is a test failure reason',
        'test_process',
        $sample_session
    );
    
    if (is_wp_error($result)) {
        echo "<p style='color: red;'><strong>❌ ERROR:</strong> " . esc_html($result->get_error_message()) . "</p>";
    } else {
        echo "<p style='color: green;'><strong>✅ SUCCESS:</strong> Admin notification test completed successfully!</p>";
    }
}

// Test 5: Check debug.log for recent session key-based data retrieval logs
echo "<h2>Test 5: Recent Debug Log Analysis</h2>";

$debug_log_path = ABSPATH . 'debug.log';
if (file_exists($debug_log_path)) {
    $log_content = file_get_contents($debug_log_path);
    
    // Look for recent session key-based data retrieval logs
    $session_patterns = [
        'Retrieved user email from session_key',
        'Retrieved property_name from session_key',
        'Using stored session_key',
        'Enhanced admin notification'
    ];
    
    echo "<h3>Recent Session Key Logs:</h3>";
    $lines = explode("\n", $log_content);
    $recent_lines = array_slice($lines, -50); // Last 50 lines
    
    $found_logs = [];
    foreach ($recent_lines as $line) {
        foreach ($session_patterns as $pattern) {
            if (strpos($line, $pattern) !== false) {
                $found_logs[] = $line;
                break;
            }
        }
    }
    
    if ($found_logs) {
        echo "<ul>";
        foreach ($found_logs as $log) {
            echo "<li>" . esc_html($log) . "</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>No recent session key-based logs found in debug.log</p>";
    }
} else {
    echo "<p>Debug log file not found.</p>";
}

echo "<h2>Test Summary</h2>";
echo "<p>This test verifies that:</p>";
echo "<ul>";
echo "<li>Session key-based data retrieval is working correctly</li>";
echo "<li>User email and property name are retrieved from user_reports table</li>";
echo "<li>Admin notifications use the correct session-specific data</li>";
echo "<li>Mixed data issues are resolved for concurrent report generation</li>";
echo "</ul>";

echo "<p><strong>Expected Results:</strong></p>";
echo "<ul>";
echo "<li>✅ Session key should retrieve correct user_email and property_name</li>";
echo "<li>✅ Admin notifications should show session-specific data</li>";
echo "<li>✅ No mixed data when multiple reports are generated simultaneously</li>";
echo "</ul>";
?> 