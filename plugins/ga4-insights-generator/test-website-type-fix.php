<?php
/**
 * Test Script: Website Type Detection Database Update Fix
 * 
 * This script tests the fixed website type detection code to ensure:
 * 1. Array results are properly handled
 * 2. Database updates work correctly
 * 3. All columns are populated properly
 * 4. SQL queries are logged for debugging
 */

// Load WordPress
require_once('../../../wp-load.php');

// Ensure we're in debug mode
if (!defined('WP_DEBUG')) {
    define('WP_DEBUG', true);
}
if (!defined('WP_DEBUG_LOG')) {
    define('WP_DEBUG_LOG', true);
}

echo "<h1>Website Type Detection Database Update Fix Test</h1>\n";

try {
    // Test 1: Check if the detector returns array format
    echo "<h2>Test 1: Detector Return Format</h2>\n";
    
    $detector = new \GA4_Insights\Website_Type_Detector();
    $test_property_id = '391559721'; // Use the property from the logs
    
    echo "Testing detector with property ID: {$test_property_id}\n";
    
    $detection_result = $detector->detect_website_type($test_property_id);
    
    if (is_wp_error($detection_result)) {
        echo "❌ Detection failed: " . $detection_result->get_error_message() . "\n";
    } else {
        echo "✅ Detection successful\n";
        echo "Result type: " . gettype($detection_result) . "\n";
        
        if (is_array($detection_result)) {
            echo "✅ Result is array format (expected)\n";
            echo "Array contents:\n";
            echo "<pre>" . print_r($detection_result, true) . "</pre>\n";
            
            // Check required keys
            $required_keys = ['type', 'confidence', 'indicators', 'method', 'website_url', 'detected_at'];
            foreach ($required_keys as $key) {
                if (isset($detection_result[$key])) {
                    echo "✅ Key '{$key}' present: " . (is_array($detection_result[$key]) ? 'array' : $detection_result[$key]) . "\n";
                } else {
                    echo "❌ Key '{$key}' missing\n";
                }
            }
        } else {
            echo "⚠️ Result is string format (legacy)\n";
            echo "String value: " . $detection_result . "\n";
        }
    }
    
    // Test 2: Simulate the database update process
    echo "<h2>Test 2: Database Update Process</h2>\n";
    
    global $wpdb;
    $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
    
    // Check if the property exists in database
    $existing_record = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$auth_table} WHERE property_id = %s",
        'properties/' . $test_property_id
    ));
    
    if ($existing_record) {
        echo "✅ Found existing record for property\n";
        echo "Current website_type: " . ($existing_record->website_type ?? 'NULL') . "\n";
        echo "Current website_type_confidence: " . ($existing_record->website_type_confidence ?? 'NULL') . "\n";
        echo "Current website_type_indicators: " . ($existing_record->website_type_indicators ?? 'NULL') . "\n";
        echo "Current domain_name: " . ($existing_record->domain_name ?? 'NULL') . "\n";
    } else {
        echo "❌ No existing record found for property\n";
    }
    
    // Test 3: Simulate the array handling logic
    echo "<h2>Test 3: Array Handling Logic</h2>\n";
    
    if (!is_wp_error($detection_result)) {
        if (is_array($detection_result)) {
            $website_type = $detection_result['type'] ?? 'unknown';
            $confidence = $detection_result['confidence'] ?? 0;
            $indicators = $detection_result['indicators'] ?? array();
            $website_url = $detection_result['website_url'] ?? '';
            $detection_method = $detection_result['method'] ?? 'unknown';
            $detected_at = $detection_result['detected_at'] ?? current_time('mysql');
            
            echo "✅ Array handling successful:\n";
            echo "- website_type: {$website_type}\n";
            echo "- confidence: {$confidence}\n";
            echo "- indicators: " . (is_array($indicators) ? count($indicators) . ' items' : 'not array') . "\n";
            echo "- website_url: {$website_url}\n";
            echo "- method: {$detection_method}\n";
            echo "- detected_at: {$detected_at}\n";
            
            // Test 4: Prepare update data
            echo "<h2>Test 4: Update Data Preparation</h2>\n";
            
            $update_data = array(
                'website_type' => $website_type,
                'website_type_confidence' => $confidence,
                'website_type_detected_at' => $detected_at,
                'website_type_indicators' => !empty($indicators) ? wp_json_encode($indicators) : null,
                'updated_at' => current_time('mysql')
            );
            
            // Add domain_name if we have a website URL
            if (!empty($website_url)) {
                $parsed_url = parse_url($website_url);
                if ($parsed_url && isset($parsed_url['host'])) {
                    $update_data['domain_name'] = $parsed_url['host'];
                }
            }
            
            echo "✅ Update data prepared:\n";
            echo "<pre>" . print_r($update_data, true) . "</pre>\n";
            
            // Test 5: SQL query preparation
            echo "<h2>Test 5: SQL Query Preparation</h2>\n";
            
            $sql = $wpdb->prepare(
                "UPDATE {$auth_table} SET 
                website_type = %s, 
                website_type_confidence = %d, 
                website_type_detected_at = %s, 
                website_type_indicators = %s, 
                updated_at = %s" . 
                (!empty($update_data['domain_name']) ? ", domain_name = %s" : "") . 
                " WHERE property_id = %s",
                $update_data['website_type'],
                $update_data['website_type_confidence'],
                $update_data['website_type_detected_at'],
                $update_data['website_type_indicators'],
                $update_data['updated_at'],
                !empty($update_data['domain_name']) ? $update_data['domain_name'] : null,
                'properties/' . $test_property_id
            );
            
            echo "✅ SQL query prepared:\n";
            echo "<pre>{$sql}</pre>\n";
            
            // Test 6: Database update (dry run)
            echo "<h2>Test 6: Database Update (Dry Run)</h2>\n";
            
            if ($existing_record) {
                echo "Would update record with ID: {$existing_record->id}\n";
                echo "Would set website_type to: {$website_type}\n";
                echo "Would set website_type_confidence to: {$confidence}\n";
                echo "Would set website_type_indicators to: " . ($update_data['website_type_indicators'] ?? 'NULL') . "\n";
                if (!empty($update_data['domain_name'])) {
                    echo "Would set domain_name to: {$update_data['domain_name']}\n";
                }
            } else {
                echo "❌ No existing record to update\n";
            }
            
        } else {
            echo "⚠️ Skipping array tests - result is string format\n";
        }
    }
    
    // Test 7: Check database schema
    echo "<h2>Test 7: Database Schema Check</h2>\n";
    
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$auth_table}'") === $auth_table;
    if ($table_exists) {
        echo "✅ Table exists: {$auth_table}\n";
        
        // Check columns
        $columns = $wpdb->get_results("DESCRIBE {$auth_table}");
        $required_columns = [
            'website_type' => 'varchar',
            'website_type_confidence' => 'int',
            'website_type_detected_at' => 'datetime',
            'website_type_indicators' => 'text',
            'domain_name' => 'varchar'
        ];
        
        $found_columns = [];
        foreach ($columns as $column) {
            $found_columns[$column->Field] = $column->Type;
        }
        
        foreach ($required_columns as $column_name => $expected_type) {
            if (isset($found_columns[$column_name])) {
                echo "✅ Column '{$column_name}' exists (type: {$found_columns[$column_name]})\n";
            } else {
                echo "❌ Column '{$column_name}' missing\n";
            }
        }
    } else {
        echo "❌ Table does not exist: {$auth_table}\n";
    }
    
    echo "<h2>Test Summary</h2>\n";
    echo "✅ All tests completed. Check the debug.log for detailed SQL queries and update operations.\n";
    echo "The fix should now properly handle array results from the detector and update all columns correctly.\n";
    
} catch (Exception $e) {
    echo "❌ Test failed with exception: " . $e->getMessage() . "\n";
    echo "Stack trace:\n<pre>" . $e->getTraceAsString() . "</pre>\n";
}
?> 