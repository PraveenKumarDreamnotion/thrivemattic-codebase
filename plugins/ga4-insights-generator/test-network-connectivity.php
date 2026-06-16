<?php
/**
 * Network Connectivity Test for GA4 Website Type Detection
 * 
 * This script tests network connectivity to Google Analytics APIs
 * and provides diagnostic information for troubleshooting
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    require_once('../../../wp-config.php');
}

// Ensure we're in WordPress context
if (!function_exists('wp_remote_get')) {
    die('WordPress not loaded');
}

echo "<h1>Network Connectivity Test for GA4 Website Type Detection</h1>\n";

// Test URLs
$test_urls = array(
    'Google Analytics Admin API' => 'https://analyticsadmin.googleapis.com',
    'Google Analytics Data API' => 'https://analyticsdata.googleapis.com',
    'Google OAuth' => 'https://oauth2.googleapis.com',
    'Google Discovery API' => 'https://www.googleapis.com',
    'General Internet' => 'https://www.google.com',
    'DNS Test' => 'https://8.8.8.8'
);

echo "<h2>Network Connectivity Tests</h2>\n";

foreach ($test_urls as $name => $url) {
    echo "<h3>Testing: {$name}</h3>\n";
    echo "<p><strong>URL:</strong> {$url}</p>\n";
    
    $start_time = microtime(true);
    
    $response = wp_remote_get($url, array(
        'timeout' => 10,
        'user-agent' => 'GA4-Insights-Network-Test/1.0'
    ));
    
    $end_time = microtime(true);
    $response_time = round(($end_time - $start_time) * 1000, 2);
    
    if (is_wp_error($response)) {
        $error_message = $response->get_error_message();
        $error_code = $response->get_error_code();
        
        echo "<p style='color: red;'><strong>❌ FAILED:</strong> {$error_message}</p>\n";
        echo "<p><strong>Error Code:</strong> {$error_code}</p>\n";
        
        // Provide specific guidance based on error type
        if (strpos($error_message, 'Could not resolve host') !== false || strpos($error_message, 'cURL error 6') !== false) {
            echo "<p><strong>Diagnosis:</strong> DNS resolution failed. This indicates a network connectivity issue.</p>\n";
            echo "<ul>\n";
            echo "<li>Check if the server has internet connectivity</li>\n";
            echo "<li>Verify DNS settings on the server</li>\n";
            echo "<li>Check firewall rules that might block outbound connections</li>\n";
            echo "<li>Contact your hosting provider if the issue persists</li>\n";
            echo "</ul>\n";
        } elseif (strpos($error_message, 'cURL error 7') !== false) {
            echo "<p><strong>Diagnosis:</strong> Connection failed. The server cannot establish a connection to the target.</p>\n";
            echo "<ul>\n";
            echo "<li>Check if the target service is accessible from your server</li>\n";
            echo "<li>Verify firewall rules allow outbound HTTPS connections</li>\n";
            echo "<li>Check if a proxy is required for outbound connections</li>\n";
            echo "</ul>\n";
        } elseif (strpos($error_message, 'cURL error 28') !== false) {
            echo "<p><strong>Diagnosis:</strong> Request timeout. The connection is taking too long to establish.</p>\n";
            echo "<ul>\n";
            echo "<li>Check network latency to the target</li>\n";
            echo "<li>Consider increasing timeout values</li>\n";
            echo "<li>Check if the target service is experiencing issues</li>\n";
            echo "</ul>\n";
        }
    } else {
        $status_code = wp_remote_retrieve_response_code($response);
        $headers = wp_remote_retrieve_headers($response);
        
        echo "<p style='color: green;'><strong>✅ SUCCESS:</strong> Status {$status_code}</p>\n";
        echo "<p><strong>Response Time:</strong> {$response_time}ms</p>\n";
        
        if ($status_code === 200) {
            echo "<p><strong>Status:</strong> OK - Service is accessible</p>\n";
        } elseif ($status_code === 403) {
            echo "<p><strong>Status:</strong> Forbidden - Service is accessible but requires authentication</p>\n";
        } else {
            echo "<p><strong>Status:</strong> HTTP {$status_code} - Service responded but with non-200 status</p>\n";
        }
    }
    
    echo "<hr>\n";
}

// Test DNS resolution specifically
echo "<h2>DNS Resolution Test</h2>\n";

$dns_hosts = array(
    'analyticsadmin.googleapis.com',
    'analyticsdata.googleapis.com',
    'oauth2.googleapis.com',
    'www.googleapis.com',
    'www.google.com'
);

foreach ($dns_hosts as $host) {
    echo "<h3>Testing DNS: {$host}</h3>\n";
    
    $start_time = microtime(true);
    $ip = gethostbyname($host);
    $end_time = microtime(true);
    $dns_time = round(($end_time - $start_time) * 1000, 2);
    
    if ($ip === $host) {
        echo "<p style='color: red;'><strong>❌ DNS Resolution Failed:</strong> Could not resolve {$host}</p>\n";
    } else {
        echo "<p style='color: green;'><strong>✅ DNS Resolution Success:</strong> {$host} → {$ip}</p>\n";
        echo "<p><strong>DNS Time:</strong> {$dns_time}ms</p>\n";
    }
}

// Test cURL functionality
echo "<h2>cURL Functionality Test</h2>\n";

if (function_exists('curl_version')) {
    $curl_info = curl_version();
    echo "<p><strong>cURL Version:</strong> {$curl_info['version']}</p>\n";
    echo "<p><strong>SSL Version:</strong> {$curl_info['ssl_version']}</p>\n";
    echo "<p><strong>Protocols:</strong> " . implode(', ', $curl_info['protocols']) . "</p>\n";
    
    // Test cURL directly
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://www.google.com');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $start_time = microtime(true);
    $result = curl_exec($ch);
    $end_time = microtime(true);
    $curl_time = round(($end_time - $start_time) * 1000, 2);
    
    if ($result === false) {
        $curl_error = curl_error($ch);
        $curl_errno = curl_errno($ch);
        echo "<p style='color: red;'><strong>❌ cURL Test Failed:</strong> {$curl_error} (Error {$curl_errno})</p>\n";
    } else {
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        echo "<p style='color: green;'><strong>✅ cURL Test Success:</strong> HTTP {$http_code}</p>\n";
        echo "<p><strong>cURL Time:</strong> {$curl_time}ms</p>\n";
    }
    
    curl_close($ch);
} else {
    echo "<p style='color: red;'><strong>❌ cURL Not Available:</strong> cURL extension is not installed</p>\n";
}

// Server environment information
echo "<h2>Server Environment</h2>\n";

echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>\n";
echo "<p><strong>Server Software:</strong> " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "</p>\n";
echo "<p><strong>Server Name:</strong> " . ($_SERVER['SERVER_NAME'] ?? 'Unknown') . "</p>\n";
echo "<p><strong>Server IP:</strong> " . ($_SERVER['SERVER_ADDR'] ?? 'Unknown') . "</p>\n";

// Check for common PHP settings that might affect network requests
echo "<h3>PHP Network Settings</h3>\n";

$network_settings = array(
    'allow_url_fopen' => ini_get('allow_url_fopen'),
    'default_socket_timeout' => ini_get('default_socket_timeout'),
    'max_execution_time' => ini_get('max_execution_time'),
    'memory_limit' => ini_get('memory_limit')
);

foreach ($network_settings as $setting => $value) {
    echo "<p><strong>{$setting}:</strong> {$value}</p>\n";
}

// Recommendations
echo "<h2>Recommendations</h2>\n";

echo "<h3>If DNS Resolution is Failing:</h3>\n";
echo "<ol>\n";
echo "<li><strong>Check Server Connectivity:</strong> Ensure the server has internet access</li>\n";
echo "<li><strong>Verify DNS Settings:</strong> Check if the server can resolve other domains</li>\n";
echo "<li><strong>Contact Hosting Provider:</strong> Some hosting providers restrict outbound connections</li>\n";
echo "<li><strong>Check Firewall Rules:</strong> Ensure outbound HTTPS (port 443) is allowed</li>\n";
echo "<li><strong>Use Fallback Methods:</strong> The plugin will use fallback detection when API is unavailable</li>\n";
echo "</ol>\n";

echo "<h3>If API Access is Working but Detection Fails:</h3>\n";
echo "<ol>\n";
echo "<li><strong>Check Google Analytics Permissions:</strong> Ensure the service account has proper access</li>\n";
echo "<li><strong>Verify Property ID:</strong> Make sure the property ID is correct</li>\n";
echo "<li><strong>Check API Quotas:</strong> Ensure you haven't exceeded API limits</li>\n";
echo "<li><strong>Review Error Logs:</strong> Check the debug log for specific error messages</li>\n";
echo "</ol>\n";

echo "<h3>Fallback Detection Methods:</h3>\n";
echo "<p>The GA4 Website Type Detection plugin includes several fallback methods:</p>\n";
echo "<ol>\n";
echo "<li><strong>Database Lookup:</strong> Check if website URL is stored in the database</li>\n";
echo "<li><strong>Property ID Analysis:</strong> Extract domain patterns from the property ID</li>\n";
echo "<li><strong>URL Pattern Detection:</strong> Analyze URL structure for website type indicators</li>\n";
echo "<li><strong>Generic Classification:</strong> Return 'unknown' if all methods fail</li>\n";
echo "</ol>\n";

echo "<p><strong>Note:</strong> Even when the Google Analytics API is unavailable, the plugin will attempt to classify websites using available fallback methods.</p>\n"; 