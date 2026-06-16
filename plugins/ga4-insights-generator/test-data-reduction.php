<?php
/**
 * Test script for GA4 Insights data reduction functionality
 * 
 * This script tests the data reduction methods to ensure they
 * work correctly and significantly reduce data size.
 */

// Load WordPress
require_once('../../../wp-load.php');

// Ensure we're in the right context
if (!defined('ABSPATH')) {
    die('Direct access not allowed');
}

// Test the data reduction functionality
function test_data_reduction() {
    echo "=== GA4 Insights Data Reduction Test ===\n\n";
    
    // Create large test data (simulate real GA4 dataset)
    $test_data = array(
        'dimensionHeaders' => array(
            array('name' => 'date'),
            array('name' => 'pagePath'),
            array('name' => 'pageTitle'),
            array('name' => 'source'),
            array('name' => 'medium')
        ),
        'metricHeaders' => array(
            array('name' => 'screenPageViews', 'type' => 'TYPE_INTEGER'),
            array('name' => 'totalUsers', 'type' => 'TYPE_INTEGER'),
            array('name' => 'activeUsers', 'type' => 'TYPE_INTEGER'),
            array('name' => 'newUsers', 'type' => 'TYPE_INTEGER'),
            array('name' => 'sessions', 'type' => 'TYPE_INTEGER'),
            array('name' => 'engagedSessions', 'type' => 'TYPE_INTEGER'),
            array('name' => 'averageSessionDuration', 'type' => 'TYPE_SECONDS'),
            array('name' => 'screenPageViewsPerSession', 'type' => 'TYPE_FLOAT'),
            array('name' => 'eventCount', 'type' => 'TYPE_INTEGER'),
            array('name' => 'conversions', 'type' => 'TYPE_INTEGER')
        ),
        'dateRanges' => array(
            array(
                'startDate' => '2025-01-01',
                'endDate' => '2025-01-31'
            )
        ),
        'rows' => array(),
        'advanced_metrics' => array(
            'user_engagement' => array(
                'total' => 150000,
                'breakdown' => array(
                    'high' => 50000,
                    'medium' => 70000,
                    'low' => 30000
                )
            ),
            'conversion_funnel' => array(
                'step1' => 100000,
                'step2' => 75000,
                'step3' => 50000,
                'step4' => 25000
            )
        )
    );
    
    // Generate large dataset with 5000 rows
    for ($i = 0; $i < 5000; $i++) {
        $test_data['rows'][] = array(
            'dimensionValues' => array(
                array('value' => '20250101'),
                array('value' => '/page-' . $i),
                array('value' => 'Page ' . $i . ' Title'),
                array('value' => 'google'),
                array('value' => 'organic')
            ),
            'metricValues' => array(
                array('value' => rand(100, 10000)),
                array('value' => rand(50, 5000)),
                array('value' => rand(30, 3000)),
                array('value' => rand(10, 1000)),
                array('value' => rand(200, 20000)),
                array('value' => rand(150, 15000)),
                array('value' => rand(60, 600)),
                array('value' => rand(1, 10)),
                array('value' => rand(500, 50000)),
                array('value' => rand(5, 500))
            )
        );
    }
    
    $original_size = strlen(wp_json_encode($test_data));
    echo "Original data size: " . number_format($original_size) . " bytes\n";
    echo "Original rows count: " . count($test_data['rows']) . "\n\n";
    
    // Test data reduction
    $ga4_insights = new \GA4_Insights\GA4_Insights();
    
    // Use reflection to access private methods for testing
    $reflection = new ReflectionClass($ga4_insights);
    
    $should_reduce_method = $reflection->getMethod('should_reduce_data');
    $should_reduce_method->setAccessible(true);
    
    $reduce_method = $reflection->getMethod('reduce_ga4_data_for_storage');
    $reduce_method->setAccessible(true);
    
    $log_stats_method = $reflection->getMethod('log_data_reduction_stats');
    $log_stats_method->setAccessible(true);
    
    // Test if data should be reduced
    $should_reduce = $should_reduce_method->invoke($ga4_insights, $test_data);
    echo "Should reduce data: " . ($should_reduce ? 'YES' : 'NO') . "\n";
    
    if ($should_reduce) {
        // Reduce the data
        $reduced_data = $reduce_method->invoke($ga4_insights, $test_data);
        
        $reduced_size = strlen(wp_json_encode($reduced_data));
        $reduction_percentage = (($original_size - $reduced_size) / $original_size) * 100;
        
        echo "Reduced data size: " . number_format($reduced_size) . " bytes\n";
        echo "Size reduction: " . number_format($reduction_percentage, 1) . "%\n";
        echo "Reduced rows count: " . count($reduced_data['rows']) . "\n";
        
        // Check metadata
        if (isset($reduced_data['_metadata'])) {
            echo "Metadata:\n";
            echo "  - Reduced: " . ($reduced_data['_metadata']['reduced'] ? 'YES' : 'NO') . "\n";
            echo "  - Original rows: " . $reduced_data['_metadata']['original_rows_count'] . "\n";
            echo "  - Reduced rows: " . $reduced_data['_metadata']['reduced_rows_count'] . "\n";
            echo "  - Reduction timestamp: " . $reduced_data['_metadata']['reduction_timestamp'] . "\n";
        }
        
        // Test compression on reduced data
        $compress_method = $reflection->getMethod('compress_data_for_storage');
        $compress_method->setAccessible(true);
        
        $reduced_json = wp_json_encode($reduced_data);
        $compressed_data = $compress_method->invoke($ga4_insights, $reduced_json);
        
        $compressed_size = strlen($compressed_data);
        $compression_percentage = (($reduced_size - $compressed_size) / $reduced_size) * 100;
        
        echo "\nCompression on reduced data:\n";
        echo "  - Compressed size: " . number_format($compressed_size) . " bytes\n";
        echo "  - Compression ratio: " . number_format($compression_percentage, 1) . "%\n";
        echo "  - Total reduction (original -> compressed): " . number_format((($original_size - $compressed_size) / $original_size) * 100, 1) . "%\n";
    }
    
    echo "\n=== Test Complete ===\n";
}

// Run the test
test_data_reduction(); 