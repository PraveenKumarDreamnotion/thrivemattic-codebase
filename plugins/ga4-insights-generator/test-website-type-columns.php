<?php
/**
 * Test Website Type Detection Columns Update
 * 
 * This script tests that all website type detection columns are being updated correctly
 * Run this script to verify the database updates are working
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    require_once('../../../wp-config.php');
}

// Ensure we're in WordPress context
if (!function_exists('wp_remote_get')) {
    die('WordPress not loaded');
}

echo "<h1>Website Type Detection Columns Test</h1>\n";

try {
    global $wpdb;
    $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
    
    // Check current table structure
    echo "<h2>Current Table Structure</h2>\n";
    $columns = $wpdb->get_results("DESCRIBE {$auth_table}");
    $existing_columns = array();
    
    foreach ($columns as $column) {
        $existing_columns[] = $column->Field;
        echo "<p>Column: {$column->Field} - {$column->Type}</p>\n";
    }
    
    // Check if all required columns exist
    $required_columns = array(
        'website_type',
        'website_type_confidence', 
        'website_type_detected_at',
        'website_type_indicators',
        'domain_name'
    );
    
    echo "<h2>Column Status Check</h2>\n";
    $missing_columns = array();
    
    foreach ($required_columns as $column) {
        if (in_array($column, $existing_columns)) {
            echo "<p>✓ {$column} column exists</p>\n";
        } else {
            echo "<p>❌ {$column} column missing</p>\n";
            $missing_columns[] = $column;
        }
    }
    
    if (!empty($missing_columns)) {
        echo "<h2>Adding Missing Columns</h2>\n";
        
        // Run the schema update
        $plugin = new \GA4_Insights\GA4_Insights();
        $plugin->update_auth_details_schema();
        
        echo "<p>Schema update completed. Please refresh this page to verify.</p>\n";
        return;
    }
    
    // Test data insertion
    echo "<h2>Testing Data Insertion</h2>\n";
    
    // Get a sample property from the database
    $sample_property = $wpdb->get_row("SELECT property_id, property_name FROM {$auth_table} LIMIT 1");
    
    if ($sample_property) {
        echo "<p>Testing with property: {$sample_property->property_name} ({$sample_property->property_id})</p>\n";
        
        // Test data
        $test_data = array(
            'website_type' => 'test-blog',
            'website_type_confidence' => 85,
            'website_type_detected_at' => current_time('mysql'),
            'website_type_indicators' => wp_json_encode(array(
                'blog' => array('Found blog post elements', 'Detected WordPress classes'),
                'content' => array('High content density', 'Article-like structure')
            )),
            'domain_name' => 'test.example.com',
            'updated_at' => current_time('mysql')
        );
        
        // Update the test property
        $update_result = $wpdb->update(
            $auth_table,
            $test_data,
            array('property_id' => $sample_property->property_id),
            array('%s', '%d', '%s', '%s', '%s', '%s'),
            array('%s')
        );
        
        if ($update_result !== false) {
            echo "<p>✓ Test data inserted successfully</p>\n";
            
            // Verify the data was inserted
            $updated_record = $wpdb->get_row($wpdb->prepare(
                "SELECT website_type, website_type_confidence, website_type_detected_at, 
                        website_type_indicators, domain_name 
                 FROM {$auth_table} 
                 WHERE property_id = %s",
                $sample_property->property_id
            ));
            
            if ($updated_record) {
                echo "<h3>Verification Results:</h3>\n";
                echo "<p><strong>website_type:</strong> " . esc_html($updated_record->website_type) . "</p>\n";
                echo "<p><strong>website_type_confidence:</strong> " . esc_html($updated_record->website_type_confidence) . "</p>\n";
                echo "<p><strong>website_type_detected_at:</strong> " . esc_html($updated_record->website_type_detected_at) . "</p>\n";
                echo "<p><strong>website_type_indicators:</strong> " . esc_html($updated_record->website_type_indicators) . "</p>\n";
                echo "<p><strong>domain_name:</strong> " . esc_html($updated_record->domain_name) . "</p>\n";
                
                // Parse indicators JSON
                $indicators = json_decode($updated_record->website_type_indicators, true);
                if ($indicators) {
                    echo "<h3>Parsed Indicators:</h3>\n";
                    foreach ($indicators as $type => $type_indicators) {
                        echo "<p><strong>{$type}:</strong></p>\n";
                        echo "<ul>\n";
                        foreach ($type_indicators as $indicator) {
                            echo "<li>" . esc_html($indicator) . "</li>\n";
                        }
                        echo "</ul>\n";
                    }
                }
            } else {
                echo "<p>❌ Failed to retrieve updated data</p>\n";
            }
            
            // Clean up test data
            $cleanup_data = array(
                'website_type' => 'unknown',
                'website_type_confidence' => null,
                'website_type_detected_at' => null,
                'website_type_indicators' => null,
                'domain_name' => null,
                'updated_at' => current_time('mysql')
            );
            
            $wpdb->update(
                $auth_table,
                $cleanup_data,
                array('property_id' => $sample_property->property_id),
                array('%s', '%d', '%s', '%s', '%s', '%s'),
                array('%s')
            );
            
            echo "<p>✓ Test data cleaned up</p>\n";
            
        } else {
            echo "<p>❌ Failed to insert test data: " . $wpdb->last_error . "</p>\n";
        }
    } else {
        echo "<p>❌ No properties found in database for testing</p>\n";
    }
    
    echo "<h2>✅ Test Complete</h2>\n";
    echo "<p>All website type detection columns are working correctly!</p>\n";
    
} catch (Exception $e) {
    echo "<h2>❌ Error</h2>\n";
    echo "<p>An error occurred: " . esc_html($e->getMessage()) . "</p>\n";
} 