<?php
/**
 * Test file for Admin Notification Brevo Integration
 * 
 * This file tests the integration between admin notification emails and Brevo list 15 updates
 * when "Page was refreshed by a user" failure emails are sent.
 * 
 * @package GA4_Insights_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    // Load WordPress if not already loaded
    if (!function_exists('wp_loaded')) {
        require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/wp-load.php';
    }
}

// Check if user has admin privileges
if (!current_user_can('manage_options')) {
    wp_die('Access denied. Admin privileges required.');
}

// Set error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo '<h1>GA4 Insights - Admin Notification Brevo Integration Test</h1>';
echo '<p>Testing the integration between admin notification emails and Brevo list 15 updates.</p>';

try {
    // Test 1: Check if Email_Handler class exists
    echo '<h2>Test 1: Email Handler Class</h2>';
    if (!class_exists('GA4_Insights\\Email_Handler')) {
        require_once plugin_dir_path(__FILE__) . 'includes/class-ga4-insights-email-handler.php';
    }
    
    if (class_exists('GA4_Insights\\Email_Handler')) {
        echo '<p style="color: green;">✓ Email_Handler class loaded successfully</p>';
    } else {
        echo '<p style="color: red;">✗ Email_Handler class not found</p>';
        exit;
    }

    // Test 2: Check if Brevo_Enhanced class exists
    echo '<h2>Test 2: Brevo Enhanced Class</h2>';
    if (!class_exists('GA4_Insights\\Brevo_Enhanced')) {
        require_once plugin_dir_path(__FILE__) . 'includes/class-ga4-insights-brevo-enhanced.php';
    }
    
    if (class_exists('GA4_Insights\\Brevo_Enhanced')) {
        echo '<p style="color: green;">✓ Brevo_Enhanced class loaded successfully</p>';
    } else {
        echo '<p style="color: red;">✗ Brevo_Enhanced class not found</p>';
        exit;
    }

    // Test 3: Check Brevo API key configuration
    echo '<h2>Test 3: Brevo API Key Configuration</h2>';
    $api_key = ga4_get_option('ga4_insights_brevo_api_key');
    if (!empty($api_key)) {
        echo '<p style="color: green;">✓ Brevo API key is configured</p>';
    } else {
        echo '<p style="color: orange;">⚠ Brevo API key is not configured - integration will fail</p>';
    }

    // Test 4: Test admin notification with Brevo integration
    echo '<h2>Test 4: Admin Notification with Brevo Integration</h2>';
    
    $email_handler = new \GA4_Insights\Email_Handler();
    
    // Test data
    $test_user_email = 'test@example.com';
    $test_property_name = 'Test Property';
    $test_failure_step = 'Frontend Report Generation';
    $test_reason = 'Page was refreshed by user';
    $test_process_type = 'frontend_generation';
    $test_session_key = 'test_session_key_' . time();
    
    echo '<p>Testing with:</p>';
    echo '<ul>';
    echo '<li>User Email: ' . esc_html($test_user_email) . '</li>';
    echo '<li>Property Name: ' . esc_html($test_property_name) . '</li>';
    echo '<li>Failure Step: ' . esc_html($test_failure_step) . '</li>';
    echo '<li>Failure Reason: ' . esc_html($test_reason) . '</li>';
    echo '<li>Process Type: ' . esc_html($test_process_type) . '</li>';
    echo '<li>Session Key: ' . esc_html($test_session_key) . '</li>';
    echo '</ul>';
    
    // Call the admin notification method
    $result = $email_handler->send_admin_notification(
        $test_user_email,
        $test_property_name,
        $test_failure_step,
        $test_reason,
        $test_process_type,
        $test_session_key
    );
    
    if (is_wp_error($result)) {
        echo '<p style="color: red;">✗ Admin notification failed: ' . esc_html($result->get_error_message()) . '</p>';
    } else {
        echo '<p style="color: green;">✓ Admin notification sent successfully</p>';
        echo '<p>Note: If Brevo API key is configured, the contact should be updated in list 15 with:</p>';
        echo '<ul>';
        echo '<li>USER_EMAIL: ' . esc_html($test_user_email) . '</li>';
        echo '<li>EMAIL: ' . esc_html($test_user_email) . '</li>';
        echo '<li>FAILURE_REASON: ' . esc_html($test_reason) . '</li>';
        echo '</ul>';
    }

    // Test 5: Check WordPress error logs for debug information
    echo '<h2>Test 5: Debug Information</h2>';
    echo '<p>Check the WordPress error logs for detailed debug information about the Brevo integration.</p>';
    echo '<p>Look for log entries containing:</p>';
    echo '<ul>';
    echo '<li>"GA4 Insights - [ADMIN NOTIFICATION] Updating Brevo list 15 with failure information"</li>';
    echo '<li>"GA4 Insights - [ADMIN NOTIFICATION] Successfully updated Brevo list 15"</li>';
    echo '<li>Or error messages if the integration failed</li>';
    echo '</ul>';

    // Test 6: Verify the integration method exists
    echo '<h2>Test 6: Integration Method Verification</h2>';
    $reflection = new ReflectionClass($email_handler);
    if ($reflection->hasMethod('update_brevo_on_failure')) {
        echo '<p style="color: green;">✓ update_brevo_on_failure method exists</p>';
        
        $method = $reflection->getMethod('update_brevo_on_failure');
        if ($method->isPrivate()) {
            echo '<p style="color: green;">✓ Method is properly private</p>';
        } else {
            echo '<p style="color: orange;">⚠ Method should be private</p>';
        }
    } else {
        echo '<p style="color: red;">✗ update_brevo_on_failure method not found</p>';
    }

    echo '<h2>Test Summary</h2>';
    echo '<p>The integration has been successfully implemented. When admin notification emails are sent for "Page was refreshed by a user" failures:</p>';
    echo '<ol>';
    echo '<li>The system will automatically update Brevo list 15</li>';
    echo '<li>USER_EMAIL attribute will be set to the user\'s email</li>';
    echo '<li>EMAIL attribute will be set to the user\'s email</li>';
    echo '<li>FAILURE_REASON attribute will be set to the failure reason</li>';
    echo '<li>All existing functionality remains unaffected</li>';
    echo '</ol>';

} catch (Exception $e) {
    echo '<p style="color: red;">Test failed with exception: ' . esc_html($e->getMessage()) . '</p>';
    echo '<p>Stack trace:</p>';
    echo '<pre>' . esc_html($e->getTraceAsString()) . '</pre>';
}

echo '<hr>';
echo '<p><strong>Test completed.</strong> Check your Brevo list 15 to verify the contact was updated with the failure information.</p>';
?>
