<?php
/**
 * Test Improved Website Type Detection
 * 
 * This script tests the improved website type detection with specific sites
 * to validate the classification accuracy improvements
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    require_once('../../../wp-config.php');
}

// Ensure we're in WordPress context
if (!function_exists('wp_remote_get')) {
    die('WordPress not loaded');
}

echo "<h1>Improved Website Type Detection Test</h1>\n";

// Test cases with expected classifications
$test_cases = array(
    array(
        'url' => 'https://ilahsr.com',
        'expected' => 'educational',
        'description' => 'Educational institution website'
    ),
    array(
        'url' => 'https://www.pixelmattic.com/',
        'expected' => 'corporate',
        'description' => 'WordPress agency website'
    ),
    array(
        'url' => 'https://www.harvard.edu',
        'expected' => 'educational',
        'description' => 'University website (.edu domain)'
    ),
    array(
        'url' => 'https://www.shopify.com',
        'expected' => 'e-commerce',
        'description' => 'E-commerce platform'
    ),
    array(
        'url' => 'https://www.medium.com',
        'expected' => 'blog',
        'description' => 'Blog platform'
    )
);

try {
    foreach ($test_cases as $test_case) {
        echo "<h2>Testing: {$test_case['description']}</h2>\n";
        echo "<p><strong>URL:</strong> {$test_case['url']}</p>\n";
        echo "<p><strong>Expected:</strong> {$test_case['expected']}</p>\n";
        
        // Initialize the detector
        $detector = new \GA4_Insights\Website_Type_Detector();
        $html_analyzer = new \GA4_Insights\HTML_Analyzer();
        $classifier = new \GA4_Insights\Content_Classifier();
        
        // Extract domain for testing
        $parsed_url = parse_url($test_case['url']);
        $domain = $parsed_url['host'];
        
        echo "<h3>Analysis Results:</h3>\n";
        
        // Test URL classification
        $url_classification = $classifier->classify_by_url($test_case['url']);
        echo "<p><strong>URL Classification:</strong> {$url_classification['type']} (confidence: {$url_classification['confidence']}%)</p>\n";
        
        // Test HTML content analysis (if we can retrieve it)
        echo "<p><strong>Attempting HTML analysis...</strong></p>\n";
        
        $html_content = $html_analyzer->retrieve_html_content($test_case['url']);
        if (is_wp_error($html_content)) {
            echo "<p>❌ HTML retrieval failed: " . $html_content->get_error_message() . "</p>\n";
        } else {
            echo "<p>✓ HTML content retrieved successfully</p>\n";
            
            // Analyze HTML content
            $analysis_results = $html_analyzer->analyze_html_content($html_content);
            
            // Show keyword detection results
            if (isset($analysis_results['educational_keywords_found'])) {
                echo "<p><strong>Educational keywords found:</strong> {$analysis_results['educational_keywords_found']}</p>\n";
            }
            
            if (isset($analysis_results['agency_corporate_keywords_found'])) {
                echo "<p><strong>Agency/Corporate keywords found:</strong> {$analysis_results['agency_corporate_keywords_found']}</p>\n";
            }
            
            if (isset($analysis_results['negative_educational_indicators_found'])) {
                echo "<p><strong>Negative educational indicators found:</strong> {$analysis_results['negative_educational_indicators_found']}</p>\n";
            }
            
            if (isset($analysis_results['schema_org_types']) && !empty($analysis_results['schema_org_types'])) {
                echo "<p><strong>Schema.org types found:</strong> " . implode(', ', $analysis_results['schema_org_types']) . "</p>\n";
            }
            
            // Get detailed classification
            $detailed_classification = $classifier->get_detailed_classification($analysis_results, $test_case['url']);
            
            echo "<p><strong>Final Classification:</strong> {$detailed_classification['final_type']} (confidence: {$detailed_classification['confidence']}%)</p>\n";
            echo "<p><strong>Classification Method:</strong> {$detailed_classification['method']}</p>\n";
            
            // Show indicators
            if (!empty($detailed_classification['indicators'])) {
                echo "<h4>Detection Indicators:</h4>\n";
                foreach ($detailed_classification['indicators'] as $type => $indicators) {
                    if (!empty($indicators)) {
                        echo "<p><strong>" . ucfirst($type) . ":</strong></p>\n";
                        echo "<ul>\n";
                        foreach ($indicators as $indicator) {
                            echo "<li>" . esc_html($indicator) . "</li>\n";
                        }
                        echo "</ul>\n";
                    }
                }
            }
            
            // Check if classification matches expected
            $actual_type = $detailed_classification['final_type'];
            $expected_type = $test_case['expected'];
            
            if ($actual_type === $expected_type) {
                echo "<p style='color: green;'><strong>✅ PASS:</strong> Correctly classified as {$actual_type}</p>\n";
            } else {
                echo "<p style='color: red;'><strong>❌ FAIL:</strong> Expected {$expected_type}, got {$actual_type}</p>\n";
            }
        }
        
        echo "<hr>\n";
    }
    
    echo "<h2>Test Summary</h2>\n";
    echo "<p>The improved detection system now includes:</p>\n";
    echo "<ul>\n";
    echo "<li><strong>Enhanced Educational Detection:</strong> More keywords, domain bonuses, schema.org checks</li>\n";
    echo "<li><strong>Agency/Corporate Detection:</strong> New keywords and patterns for agency/corporate sites</li>\n";
    echo "<li><strong>Negative Indicators:</strong> Terms that reduce educational score when found</li>\n";
    echo "<li><strong>Improved Scoring:</strong> Better balance between different website types</li>\n";
    echo "<li><strong>Context Awareness:</strong> Considers the context of keywords, not just their presence</li>\n";
    echo "</ul>\n";
    
    echo "<h3>Key Improvements Made:</h3>\n";
    echo "<ol>\n";
    echo "<li><strong>Agency/Corporate Keywords:</strong> Added detection for 'agency', 'services', 'clients', 'portfolio', 'work', 'projects', 'solutions', 'consulting', etc.</li>\n";
    echo "<li><strong>Negative Educational Indicators:</strong> Terms like 'agency', 'services', 'clients' reduce educational score</li>\n";
    echo "<li><strong>URL Pattern Priority:</strong> Agency/corporate patterns get higher priority than educational</li>\n";
    echo "<li><strong>Domain Analysis:</strong> Enhanced domain keyword detection for agency/corporate sites</li>\n";
    echo "<li><strong>Balanced Scoring:</strong> Corporate indicators can override educational when both are present</li>\n";
    echo "</ol>\n";
    
} catch (Exception $e) {
    echo "<h2>❌ Error</h2>\n";
    echo "<p>An error occurred: " . esc_html($e->getMessage()) . "</p>\n";
} 