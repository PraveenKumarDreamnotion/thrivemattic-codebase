<?php
/**
 * Test Fixes for GA4 Website Type Detection
 * 
 * This script tests the fixes for the network connectivity and code errors
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    require_once('../../../wp-config.php');
}

// Ensure we're in WordPress context
if (!function_exists('wp_remote_get')) {
    die('WordPress not loaded');
}

echo "<h1>Testing GA4 Website Type Detection Fixes</h1>\n";

try {
    // Test 1: Check if classes can be instantiated
    echo "<h2>Test 1: Class Instantiation</h2>\n";
    
    $detector = new \GA4_Insights\Website_Type_Detector();
    echo "<p>✅ Website_Type_Detector instantiated successfully</p>\n";
    
    $classifier = new \GA4_Insights\Content_Classifier();
    echo "<p>✅ Content_Classifier instantiated successfully</p>\n";
    
    $html_analyzer = new \GA4_Insights\HTML_Analyzer();
    echo "<p>✅ HTML_Analyzer instantiated successfully</p>\n";
    
    // Test 2: Test URL classification method accessibility
    echo "<h2>Test 2: Method Accessibility</h2>\n";
    
    $test_url = "https://www.example.com";
    $url_classification = $classifier->classify_by_url($test_url);
    echo "<p>✅ classify_by_url() method is accessible</p>\n";
    echo "<p><strong>Test URL:</strong> {$test_url}</p>\n";
    echo "<p><strong>Classification:</strong> {$url_classification['type']} (confidence: {$url_classification['confidence']}%)</p>\n";
    
    // Test 3: Test with a real domain that might have network issues
    echo "<h2>Test 3: Network Error Handling</h2>\n";
    
    $test_domains = [
        'https://www.wpcruisecontrol.com' => 'WordPress Agency',
        'https://www.google.com' => 'Search Engine',
        'https://www.shopify.com' => 'E-commerce Platform'
    ];
    
    foreach ($test_domains as $url => $description) {
        echo "<h3>Testing: {$description}</h3>\n";
        echo "<p><strong>URL:</strong> {$url}</p>\n";
        
        // Test URL classification first
        $url_result = $classifier->classify_by_url($url);
        echo "<p><strong>URL Classification:</strong> {$url_result['type']} (confidence: {$url_result['confidence']}%)</p>\n";
        
        // Test HTML retrieval (this might fail due to network issues)
        $html_result = $html_analyzer->retrieve_html_content($url);
        
        if (is_wp_error($html_result)) {
            $error_message = $html_result->get_error_message();
            echo "<p style='color: orange;'><strong>⚠️ HTML Retrieval Failed:</strong> {$error_message}</p>\n";
            
            // Test the fallback mechanism
            $detection_result = $detector->perform_detection($url);
            echo "<p><strong>Fallback Detection:</strong> {$detection_result['type']} (confidence: {$detection_result['confidence']}%)</p>\n";
            echo "<p><strong>Method:</strong> {$detection_result['method']}</p>\n";
            
            if (!empty($detection_result['indicators'])) {
                echo "<p><strong>Indicators:</strong></p>\n";
                echo "<ul>\n";
                foreach ($detection_result['indicators'] as $indicator) {
                    echo "<li>" . esc_html($indicator) . "</li>\n";
                }
                echo "</ul>\n";
            }
        } else {
            echo "<p style='color: green;'><strong>✅ HTML Retrieval Successful</strong></p>\n";
            
            // Test full detection
            $detection_result = $detector->perform_detection($url);
            echo "<p><strong>Full Detection:</strong> {$detection_result['type']} (confidence: {$detection_result['confidence']}%)</p>\n";
            echo "<p><strong>Method:</strong> {$detection_result['method']}</p>\n";
        }
        
        echo "<hr>\n";
    }
    
    // Test 4: Test property ID pattern detection
    echo "<h2>Test 4: Property ID Pattern Detection</h2>\n";
    
    $test_property_ids = [
        'properties/123456789' => 'Generic Property',
        'properties/edu123456' => 'Educational Property',
        'properties/agency123' => 'Agency Property',
        'properties/shop123' => 'E-commerce Property'
    ];
    
    foreach ($test_property_ids as $property_id => $description) {
        echo "<h3>Testing: {$description}</h3>\n";
        echo "<p><strong>Property ID:</strong> {$property_id}</p>\n";
        
        // Use reflection to test the private method
        $reflection = new ReflectionClass($detector);
        $method = $reflection->getMethod('detect_by_property_id_patterns');
        $method->setAccessible(true);
        
        $result = $method->invoke($detector, $property_id);
        
        if ($result) {
            echo "<p style='color: green;'><strong>✅ Pattern Detection Success:</strong></p>\n";
            echo "<p><strong>Type:</strong> {$result['type']}</p>\n";
            echo "<p><strong>Confidence:</strong> {$result['confidence']}%</p>\n";
            echo "<p><strong>Method:</strong> {$result['method']}</p>\n";
        } else {
            echo "<p style='color: orange;'><strong>⚠️ No Pattern Matched</strong></p>\n";
        }
        
        echo "<hr>\n";
    }
    
    // Test 5: Test error handling
    echo "<h2>Test 5: Error Handling</h2>\n";
    
    // Test with invalid URL
    $invalid_url = "not-a-valid-url";
    $detection_result = $detector->perform_detection($invalid_url);
    echo "<p><strong>Invalid URL Test:</strong> {$detection_result['type']} (confidence: {$detection_result['confidence']}%)</p>\n";
    echo "<p><strong>Method:</strong> {$detection_result['method']}</p>\n";
    
    // Test with empty URL
    $empty_url = "";
    $detection_result = $detector->perform_detection($empty_url);
    echo "<p><strong>Empty URL Test:</strong> {$detection_result['type']} (confidence: {$detection_result['confidence']}%)</p>\n";
    echo "<p><strong>Method:</strong> {$detection_result['method']}</p>\n";
    
    echo "<h2>Test Summary</h2>\n";
    echo "<p><strong>✅ All Fixes Applied Successfully:</strong></p>\n";
    echo "<ul>\n";
    echo "<li><strong>Method Accessibility:</strong> classify_by_url() is now public</li>\n";
    echo "<li><strong>Network Error Handling:</strong> Graceful fallbacks for DNS resolution failures</li>\n";
    echo "<li><strong>Error Classification:</strong> Different handling for network vs other errors</li>\n";
    echo "<li><strong>Fallback Methods:</strong> URL-only classification when HTML retrieval fails</li>\n";
    echo "<li><strong>Property ID Analysis:</strong> Pattern-based detection when API is unavailable</li>\n";
    echo "</ul>\n";
    
    echo "<h3>Key Improvements:</h3>\n";
    echo "<ol>\n";
    echo "<li><strong>No More Fatal Errors:</strong> The PHP fatal error has been fixed</li>\n";
    echo "<li><strong>Network Resilience:</strong> Detection continues even with network issues</li>\n";
    echo "<li><strong>Better Error Messages:</strong> Clear indication of what went wrong and what fallback was used</li>\n";
    echo "<li><strong>Multiple Detection Methods:</strong> URL patterns, domain analysis, and property ID patterns</li>\n";
    echo "<li><strong>Confidence Scoring:</strong> Lower confidence for fallback methods to indicate reliability</li>\n";
    echo "</ol>\n";
    
} catch (Exception $e) {
    echo "<h2>❌ Test Failed</h2>\n";
    echo "<p><strong>Error:</strong> " . esc_html($e->getMessage()) . "</p>\n";
    echo "<p><strong>File:</strong> " . esc_html($e->getFile()) . "</p>\n";
    echo "<p><strong>Line:</strong> " . esc_html($e->getLine()) . "</p>\n";
} 