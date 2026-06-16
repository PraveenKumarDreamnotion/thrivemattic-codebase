<?php
/**
 * Test script for GA4 Insights max_allowed_packet fix
 * 
 * This script tests the compression and chunking functionality
 * to ensure it works correctly with large datasets.
 */

// Load WordPress
require_once('../../../wp-load.php');

// Ensure we're in the right context
if (!defined('ABSPATH')) {
    die('Direct access not allowed');
}

// Test the compression and chunking functionality
function test_max_packet_fix() {
    global $wpdb;
    
    echo "=== GA4 Insights Max Packet Fix Test ===\n\n";
    
    // Check MySQL settings
    $max_packet = $wpdb->get_var("SHOW VARIABLES LIKE 'max_allowed_packet'");
    $max_packet_size = $max_packet ? (int)$max_packet : 16 * 1024 * 1024;
    echo "MySQL max_allowed_packet: " . number_format($max_packet_size) . " bytes (" . number_format($max_packet_size / 1024 / 1024, 1) . " MB)\n\n";
    
    // Create test data (simulate large GA4 dataset)
    $test_data = array(
        'dimensionHeaders' => array(
            array('name' => 'date'),
            array('name' => 'pagePath'),
            array('name' => 'source')
        ),
        'metricHeaders' => array(
            array('name' => 'sessions', 'type' => 'TYPE_INTEGER'),
            array('name' => 'users', 'type' => 'TYPE_INTEGER'),
            array('name' => 'pageViews', 'type' => 'TYPE_INTEGER')
        ),
        'rows' => array()
    );
    
    // Generate large dataset
    for ($i = 0; $i < 10000; $i++) {
        $test_data['rows'][] = array(
            'dimensionValues' => array(
                array('value' => '20250101'),
                array('value' => '/page-' . $i),
                array('value' => 'google')
            ),
            'metricValues' => array(
                array('value' => rand(100, 10000)),
                array('value' => rand(50, 5000)),
                array('value' => rand(200, 20000))
            )
        );
    }
    
    $json_data = wp_json_encode($test_data);
    echo "Original data size: " . number_format(strlen($json_data)) . " bytes\n";
    
    // Test compression
    $ga4_insights = new \GA4_Insights\GA4_Insights();
    $compressed_data = $ga4_insights->compress_data_for_storage($json_data);
    echo "Compressed data size: " . number_format(strlen($compressed_data)) . " bytes\n";
    echo "Compression ratio: " . number_format((1 - strlen($compressed_data) / strlen($json_data)) * 100, 1) . "%\n\n";
    
    // Test decompression
    $decompressed_data = $ga4_insights->decompress_data_from_storage($compressed_data);
    echo "Decompressed data size: " . number_format(strlen($decompressed_data)) . " bytes\n";
    echo "Data integrity check: " . ($json_data === $decompressed_data ? "PASS" : "FAIL") . "\n\n";
    
    // Test chunking logic
    $chunk_size = min(512 * 1024, $max_packet_size * 0.1);
    echo "Chunk size: " . number_format($chunk_size) . " bytes\n";
    
    if (strlen($compressed_data) > $chunk_size) {
        echo "Data would be chunked into " . ceil(strlen($compressed_data) / $chunk_size) . " chunks\n";
    } else {
        echo "Data fits in single chunk\n";
    }
    
    echo "\n=== Test Complete ===\n";
}

// Run the test
test_max_packet_fix(); 