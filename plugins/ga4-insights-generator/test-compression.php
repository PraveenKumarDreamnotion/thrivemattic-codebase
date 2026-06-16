<?php
/**
 * Test script for GA4 Insights data compression functionality
 * 
 * This script tests the compression and decompression methods
 * to ensure they work correctly with large datasets.
 */

// Load WordPress
require_once('../../../wp-load.php');

// Ensure we're in the right context
if (!defined('ABSPATH')) {
    die('Direct access not allowed');
}

// Test data - simulate large GA4 dataset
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

// Generate large test dataset
for ($i = 0; $i < 10000; $i++) {
    $test_data['rows'][] = array(
        'dimensionValues' => array(
            array('value' => '2024-01-' . str_pad(($i % 30) + 1, 2, '0', STR_PAD_LEFT)),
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
$original_size = strlen($json_data);

echo "Original data size: " . number_format($original_size) . " bytes\n";

// Test compression
$ga4_insights = new \GA4_Insights\GA4_Insights();
$compressed_data = $ga4_insights->compress_data_for_storage($json_data);
$compressed_size = strlen($compressed_data);

echo "Compressed data size: " . number_format($compressed_size) . " bytes\n";
echo "Compression ratio: " . round((1 - $compressed_size / $original_size) * 100, 2) . "%\n";

// Test decompression
$decompressed_data = $ga4_insights->decompress_data_from_storage($compressed_data);
$decompressed_size = strlen($decompressed_data);

echo "Decompressed data size: " . number_format($decompressed_size) . " bytes\n";

// Verify data integrity
if ($json_data === $decompressed_data) {
    echo "✓ Data integrity verified - compression/decompression working correctly\n";
} else {
    echo "✗ Data integrity check failed\n";
}

// Test with small data (should not be compressed)
$small_data = '{"test": "small data"}';
$small_compressed = $ga4_insights->compress_data_for_storage($small_data);
$small_decompressed = $ga4_insights->decompress_data_from_storage($small_compressed);

echo "\nSmall data test:\n";
echo "Original: " . $small_data . "\n";
echo "Compressed: " . $small_compressed . "\n";
echo "Decompressed: " . $small_decompressed . "\n";

if ($small_data === $small_decompressed) {
    echo "✓ Small data test passed\n";
} else {
    echo "✗ Small data test failed\n";
}

echo "\nCompression test completed successfully!\n"; 