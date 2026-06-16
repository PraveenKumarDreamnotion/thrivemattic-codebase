<?php
/**
 * Handle OpenAI API integration and insight generation.
 *
 * @since      1.0.0
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

namespace GA4_Insights;

class OpenAI {
    /**
     * OpenAI API key
     *
     * @var string
     */
    private $api_key;

    /**
     * OpenAI API endpoint
     *
     * @var string
     */
    private $api_endpoint = 'https://api.openai.com/v1/chat/completions';

    private $session_key; // Add session_key property
    
    /**
     * Last request ID for response correlation
     *
     * @var string
     */
    private $last_request_id;

    /**
     * Constructor.
     */
    public function __construct($session_key = '') {
        $this->api_key = ga4_get_option('ga4_insights_openai_api_key', '');
        $this->api_endpoint = 'https://api.openai.com/v1/chat/completions';
        $this->session_key = $session_key; // Store session_key
    }

    /**
     * Store AI insights in WordPress options
     */
    private function store_insights($property_id, $insights) {
        $key = 'ga4_insights_ai_analysis_' . $property_id;
        $data = array(
            'insights' => [
                'overview' => $insights['overview'] ?? [],
                'metrics' => $insights['metrics'] ?? []
            ],
            'timestamp' => time(),
            'property_id' => $property_id
        );
        error_log('GA4 Insights - Storing insights: ' . json_encode($data));
        ga4_update_option($key, $data, 'no');
    }

    /**
     * Get stored AI insights
     */
    public function get_stored_insights($property_id) {
        if (empty($property_id)) {
            error_log('GA4 Insights - Empty property ID when getting stored insights');
            return null;
        }

        $key = 'ga4_insights_ai_analysis_' . $property_id;
        $data = ga4_get_option($key);
        
        if (!$data || !isset($data['insights'])) {
            error_log('GA4 Insights - No stored insights found for property: ' . $property_id);
            return null;
        }

        // Check if insights are less than 24 hours old
        if (time() - $data['timestamp'] > 24 * 60 * 60) {
            error_log('GA4 Insights - Stored insights expired for property: ' . $property_id);
            ga4_delete_option($key);
            return null;
        }

        // Validate insights structure
        if (!isset($data['insights']['overview']) || !isset($data['insights']['metrics'])) {
            error_log('GA4 Insights - Invalid insights structure for property: ' . $property_id);
            return null;
        }

        return $data['insights'];
    }

    /**
     * Generate insights for all metrics in a single OpenAI request
     */
    public function generate_insights($analytics_data, $property_id) {
        try {
        // Check for stored insights first
        $stored_insights = $this->get_stored_insights($property_id);
        if ($stored_insights) {
                return ['insights' => $stored_insights];
        }

        // Extract metrics
        $current_metrics = $this->extract_period_metrics($analytics_data);
        $comparison_metrics = isset($analytics_data['comparison_data']) ? 
            $this->extract_period_metrics($analytics_data['comparison_data']) : 
            null;

            // If OpenAI key exists, try to get AI-generated insights
            if (!empty($this->api_key)) {
                $metrics_data = [];
                foreach ($current_metrics as $metric_name => $current_value) {
                    $previous_value = $comparison_metrics[$metric_name] ?? null;
                    $percentage_change = $this->calculate_percentage_change($current_value, $previous_value);
                    
                    $metrics_data[$metric_name] = [
                        'label' => $this->get_metric_label($metric_name),
                        'current' => $this->format_metric_value($metric_name, $current_value),
                        'previous' => $previous_value ? $this->format_metric_value($metric_name, $previous_value) : null,
                        'change' => $percentage_change
                    ];
                }

                // Filter out zero-value metrics before generating OpenAI content
                $metrics_data = $this->filter_zero_value_metrics($metrics_data);
                
                // If all metrics were filtered out, return fallback insights
                if (empty($metrics_data)) {
                    error_log('GA4 Insights - All metrics have zero values. Using fallback insights.');
                    return $this->generate_fallback_insights($current_metrics, $comparison_metrics);
                }

                // Get both overview and metrics insights in one request
                $prompt = $this->build_metrics_prompt($metrics_data);
                $result = $this->get_ai_insights($prompt);
                
                if (!is_wp_error($result)) {
                    // Store the complete insights for future use
                    $this->store_insights($property_id, $result);
                    return ['insights' => $result];
                }
            }

            // Fallback to predefined insights
            return $this->generate_fallback_insights($current_metrics, $comparison_metrics);
        } catch (\Exception $e) {
            error_log('GA4 Insights - Error in generate_insights: ' . $e->getMessage());
            return $this->generate_fallback_insights($current_metrics, $comparison_metrics);
        }
    }

    /**
     * Build prompt for all metrics
     */
    private function build_metrics_prompt($metrics_data) {
        $prompt = "Analyze these Google Analytics 4 metrics and provide:\n";
        $prompt .= "1. Five key overview insights about overall performance\n";
        $prompt .= "2. For each metric, provide:\n";
        $prompt .= "   - Description of current state and trend\n";
        $prompt .= "   - Recommended Action\n";
        $prompt .= "   - Expected Impact\n\n";
        $prompt .= "Metrics data:\n";

        foreach ($metrics_data as $metric_name => $data) {
            $prompt .= "\n{$data['label']}:\n";
            $prompt .= "- Current: {$data['current']}\n";
            if ($data['previous']) {
                $prompt .= "- Previous: {$data['previous']}\n";
                $prompt .= "- Change: " . ($data['change'] > 0 ? "+" : "") . number_format($data['change'], 2) . "%\n";
            }
        }

        $prompt .= "\nProvide response in the exact JSON format specified, with both overview insights and individual metric analyses.";
        return $prompt;
    }

    /**
     * Get AI-generated insights from OpenAI
     */
    private function get_ai_insights($prompt) {
        try {
            $messages = [
                [
                    'role' => 'system',
                    'content' => "You are an analytics expert. Analyze GA4 metrics and provide insights in this exact JSON format:\n" .
                        "{\n" .
                        "  \"overview\": [\"insight1\", \"insight2\", \"insight3\", \"insight4\", \"insight5\"],\n" .
                        "  \"metrics\": {\n" .
                        "    \"metricName\": {\n" .
                        "      \"description\": \"current state and trend\",\n" .
                        "      \"action\": \"recommended action\",\n" .
                        "      \"impact\": \"expected impact\"\n" .
                        "    }\n" .
                        "  }\n" .
                        "}\n" .
                        "Keep each section (description, action, impact) around 300 characters each. Make insights actionable and specific."
                ],
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ];

            $response = $this->make_api_request($messages);
            if (is_wp_error($response)) {
                return $response;
            }

            // Get the content from OpenAI response
            $content = $response['choices'][0]['message']['content'];
            
            // If content contains numbered insights (1., 2., etc.), convert to array format
            if (preg_match_all('/\d+\.\s+([^\n]+)/', $content, $matches)) {
                $overview_insights = $matches[1];
                
                // Create properly formatted insights array
                $formatted_insights = [
                    'overview' => array_slice($overview_insights, 0, 5), // Ensure exactly 5 insights
                    'metrics' => []
                ];

                error_log('GA4 Insights - Formatted insights: ' . json_encode($formatted_insights));
                return $formatted_insights;
            }

            // Try to parse as JSON if not in numbered format
            $insights = json_decode($content, true);
            if (json_last_error() === JSON_ERROR_NONE && isset($insights['overview']) && isset($insights['metrics'])) {
                return $insights;
            }

            error_log('GA4 Insights - Invalid response format from OpenAI: ' . $content);
            return new \WP_Error('invalid_format', 'Invalid response format from OpenAI');

        } catch (\Exception $e) {
            error_log('GA4 Insights - Error getting AI insights: ' . $e->getMessage());
            return new \WP_Error('ai_insight_error', $e->getMessage());
        }
    }

    /**
     * Generate fallback insights
     */
    private function generate_fallback_insights($current_metrics, $comparison_metrics) {
        $insights = [
            'overview' => [
                "Page views show strong user engagement with multiple page visits per session.",
                "High engaged session rate indicates quality user interactions.",
                "Key content pages demonstrate significant user time investment.",
                "Strong returning user base suggests good retention rates.",
                "Opportunity identified to improve conversion optimization."
            ],
            'metrics' => []
        ];

        foreach ($current_metrics as $metric_name => $current_value) {
            $previous_value = $comparison_metrics[$metric_name] ?? null;
            $percentage_change = $this->calculate_percentage_change($current_value, $previous_value);
            
            $insights['metrics'][$metric_name] = $this->get_metric_specific_fallback(
                $metric_name,
                $this->format_metric_value($metric_name, $current_value),
                $previous_value,
                $percentage_change
            );
        }

        return $insights;
    }

    /**
     * Extract metrics for a specific period
     */
    private function extract_period_metrics($period_data) {
        $metrics = [];
        
        if (isset($period_data['metricHeaders']) && isset($period_data['rows'])) {
            foreach ($period_data['metricHeaders'] as $index => $header) {
                $metric_name = $header['name'];
                $total_value = 0.0; // Initialize as float
                
                // Sum up values for each metric
                foreach ($period_data['rows'] as $row) {
                    if (isset($row['metricValues'][$index]['value'])) {
                        $value = $row['metricValues'][$index]['value'];
                        // Convert string values to appropriate numeric type
                        if (is_numeric($value)) {
                            $total_value += (float)$value;
                        }
                    }
                }
                
                // Store the value based on metric type
                switch ($metric_name) {
                    case 'averageSessionDuration':
                        // Keep full precision for duration
                        $metrics[$metric_name] = $total_value;
                        break;
                        
                    case 'bounceRate':
                    case 'engagement_rate':
                        // Keep 2 decimal places for rates
                        $metrics[$metric_name] = round($total_value, 2);
                        break;
                        
                    default:
                        // For count metrics, round to whole numbers
                        $metrics[$metric_name] = round($total_value);
                }
            }

            // Add calculated metrics if they exist
            if (isset($period_data['calculated_metrics'])) {
                foreach ($period_data['calculated_metrics'] as $metric_name => $value) {
                    // Convert and store with appropriate precision
                    switch ($metric_name) {
                        case 'ecommerceConversionRate':
                            $metrics[$metric_name] = round((float)$value, 2);
                            break;
                            
                        default:
                            $metrics[$metric_name] = round((float)$value);
                    }
                }
            }
        }

        // Log extracted metrics for debugging
        error_log('GA4 Insights - Extracted metrics for period: ' . json_encode($metrics, JSON_PRETTY_PRINT));
        
        return $metrics;
    }

    /**
     * Format analytics data for the prompt.
     *
     * @param array $data Raw analytics data
     * @return string Formatted data string
     */
    private function format_analytics_data($data) {
        $formatted = "Analytics Data Summary:\n\n";

        // Format metrics data
        if (isset($data['metricHeaders']) && isset($data['rows'])) {
            $formatted .= "Overall Metrics:\n";
            $page_metrics = array();
            
            // First pass: collect page-specific metrics
            foreach ($data['rows'] as $row) {
                $page_path = '';
                $page_title = '';
                foreach ($data['dimensionHeaders'] as $dimIndex => $header) {
                    if ($header['name'] === 'pagePath') {
                        $page_path = $row['dimensionValues'][$dimIndex]['value'];
                    } elseif ($header['name'] === 'pageTitle') {
                        $page_title = $row['dimensionValues'][$dimIndex]['value'];
                    }
                }
                
                if (!empty($page_path)) {
                    if (!isset($page_metrics[$page_path])) {
                        $page_metrics[$page_path] = array(
                            'title' => $page_title,
                            'pageviews' => 0,
                            'users' => 0,
                            'bounceRate' => 0,
                            'avgDuration' => 0
                        );
                    }
                    
                    foreach ($data['metricHeaders'] as $metricIndex => $header) {
                        $value = floatval($row['metricValues'][$metricIndex]['value']);
                        switch ($header['name']) {
                            case 'screenPageViews':
                                $page_metrics[$page_path]['pageviews'] += $value;
                                break;
                            case 'activeUsers':
                                $page_metrics[$page_path]['users'] += $value;
                                break;
                            case 'bounceRate':
                                $page_metrics[$page_path]['bounceRate'] = $value;
                                break;
                            case 'averageSessionDuration':
                                $page_metrics[$page_path]['avgDuration'] = $value;
                                break;
                        }
                    }
                }
            }

            // Add overall metrics first (only non-zero values)
            foreach ($data['metricHeaders'] as $index => $header) {
                if (!in_array($header['name'], ['screenPageViews', 'activeUsers', 'bounceRate', 'averageSessionDuration'])) {
                    $metric_name = $header['name'];
                    $total = 0;
                    
                    foreach ($data['rows'] as $row) {
                        if (isset($row['metricValues'][$index])) {
                            $value = floatval($row['metricValues'][$index]['value']);
                            $total += $value;
                        }
                    }
                    
                    // Only include metrics with non-zero values
                    if (abs($total) > 0.0001) {
                        $formatted .= "- " . $this->get_metric_label($metric_name) . ": " . $this->format_metric_value($metric_name, $total) . "\n";
                    }
                }
            }

            // Add top pages section
            if (!empty($page_metrics)) {
                $formatted .= "\nTop Pages by Pageviews:\n";
                // Sort pages by pageviews
                uasort($page_metrics, function($a, $b) {
                    return $b['pageviews'] - $a['pageviews'];
                });
                
                $count = 0;
                foreach ($page_metrics as $path => $metrics) {
                    if ($count++ >= 10) break; // Only show top 10 pages
                    $formatted .= sprintf(
                        "- %s (Path: %s)\n  Pageviews: %d | Users: %d | Bounce Rate: %.1f%% | Avg. Duration: %s\n",
                        $metrics['title'] ?: $path,
                        $path,
                        $metrics['pageviews'],
                        $metrics['users'],
                        $metrics['bounceRate'],
                        $this->format_duration($metrics['avgDuration'])
                    );
                }
            }
        }

        // Add date range information
        if (isset($data['dateRanges'][0])) {
            $formatted .= "\nDate Range:\n";
            $formatted .= "- Start Date: " . $data['dateRanges'][0]['startDate'] . "\n";
            $formatted .= "- End Date: " . $data['dateRanges'][0]['endDate'] . "\n";
        }

        return $formatted;
    }

    /**
     * Format metric value based on metric type
     */
    private function format_metric_value($metric_name, $value) {
        if (is_string($value)) {
            $value = str_replace(',', '', $value); // Remove commas
            $value = floatval($value);
        }
        
        switch ($metric_name) {
            case 'bounceRate':
            case 'engagement_rate':
                return number_format($value, 2) . '%';
            
            case 'averageSessionDuration':
                return $this->format_duration($value);
            
            case 'screenPageViews':
            case 'sessions':
            case 'totalUsers':
            case 'activeUsers':
            case 'newUsers':
            case 'conversions':
                return number_format(round($value)); // Round and format whole numbers
            
            case 'ecommerceConversionRate':
                return number_format($value, 2) . '%';
            
            case 'purchaseRevenue':
                return '$' . number_format($value, 2);
            
            default:
                // For unknown metrics, keep 2 decimal places if it's not a whole number
                return fmod($value, 1) !== 0.0 
                    ? number_format($value, 2) 
                    : number_format($value);
        }
    }

    /**
     * Format duration in seconds to human-readable format
     *
     * @param float $seconds Duration in seconds
     * @return string Formatted duration
     */
    private function format_duration($seconds) {
        // Ensure we're working with a float
        $seconds = (float)$seconds;
        
        // Calculate minutes and remaining seconds
        // Use intdiv() for integer division of minutes
        $total_seconds = round($seconds); // Round to nearest second first
        $minutes = intdiv($total_seconds, 60);
        $remaining_seconds = $total_seconds % 60;
        
        // Format the output
        return sprintf('%d min %d sec', $minutes, $remaining_seconds);
    }

    /**
     * Get human-readable label for a metric
     *
     * @param string $metric_name The metric name
     * @return string Human-readable label
     */
    private function get_metric_label($metric_name) {
        $labels = [
            'totalUsers' => 'Total Users',
            'newUsers' => 'New Users',
            'sessions' => 'Sessions',
            'bounceRate' => 'Bounce Rate',
            'averageSessionDuration' => 'Average Session Duration',
            'screenPageViews' => 'Page Views',
            'pageviews' => 'Page Views',
            'conversions' => 'Conversions',
            'transactions' => 'Transactions',
            'purchaseRevenue' => 'Purchase Revenue',
            'addToCarts' => 'Add to Carts',
            'itemViews' => 'Item Views',
            'engagedSessions' => 'Engaged Sessions',
            'engagementRate' => 'Engagement Rate',
            'activeUsers' => 'Active Users'
        ];

        return $labels[$metric_name] ?? ucfirst(str_replace('_', ' ', $metric_name));
    }

    /**
     * Log OpenAI API request and response details
     *
     * @param array $request_data The request data sent to OpenAI
     * @param array|WP_Error $response The response received from OpenAI
     * @param string $context Additional context for the log entry
     */
    private function log_api_interaction($request_data, $response, $context = '') {
        if (!defined('WP_DEBUG') || !WP_DEBUG) {
            return;
        }

        $log_data = [
            'timestamp' => current_time('mysql'),
            'context' => $context,
            'request' => [
                'model' => $request_data['model'] ?? 'unknown',
                'messages_count' => count($request_data['messages'] ?? []),
                'max_completion_tokens' => $request_data['max_completion_tokens'] ?? 0,
                // Note: temperature removed for GPT-5 compatibility (only supports default value of 1)
                'reasoning_effort' => $request_data['reasoning_effort'] ?? 'not_set',
                'verbosity' => $request_data['verbosity'] ?? 'not_set',
            ]
        ];

        // Log first message content (usually system prompt) with sensitive data removed
        if (!empty($request_data['messages'])) {
            $first_message = $request_data['messages'][0];
            $log_data['request']['first_message'] = [
                'role' => $first_message['role'],
                'content_length' => strlen($first_message['content'])
            ];
        }

        // Log response data
        if (is_wp_error($response)) {
            $log_data['response'] = [
                'status' => 'error',
                'error_code' => $response->get_error_code(),
                'error_message' => $response->get_error_message()
            ];
        } else {
            $log_data['response'] = [
                'status' => 'success',
                'choices_count' => count($response['choices'] ?? []),
                'content_length' => isset($response['choices'][0]['message']['content']) 
                    ? strlen($response['choices'][0]['message']['content']) 
                    : 0,
                'usage' => $response['usage'] ?? []
            ];
        }

        error_log('GA4 Insights - OpenAI API Interaction: ' . PHP_EOL . 
            json_encode($log_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Make a request to the OpenAI API.
     *
     * @param array $messages The messages to send to the API
     * @param bool $is_metric_request Whether this is a single metric request
     * @return array|WP_Error Response data or error
     */
    private function make_api_request($messages, $is_metric_request = false, &$admin_notified = null) {
        if (empty($this->api_key)) {
            $error = new \WP_Error('no_api_key', 'OpenAI API key is not configured');
            if ($admin_notified !== null && !$admin_notified) {
                $this->send_failure_notification('', '', 'API Key Missing', $error->get_error_message(), 'frontend_generation', '', $admin_notified);
            } else if ($admin_notified === null) {
                $this->send_failure_notification('', '', 'API Key Missing', $error->get_error_message(), 'frontend_generation');
            }
            return $error;
        }

        $request_data = [
            'model' => 'gpt-5', // Upgraded to GPT-5 for enhanced data analysis
            'messages' => $messages,
            // Note: GPT-5 only supports default temperature (1), custom values are not supported
            // CRITICAL: For Analytics Overview with reasoning_effort="high", we need extra tokens
            // Reasoning can consume 2000+ tokens, so we allocate 4000 total (2000 reasoning + 2000 content)
            'max_completion_tokens' => $is_metric_request ? 800 : 4000, // GPT-5 parameter: 4000 for Analytics Overview to account for high reasoning effort consuming tokens
            // Note: frequency_penalty and presence_penalty not supported by GPT-5 - removed for compatibility
            // Note: top_p may not be supported by GPT-5 - removed for compatibility
            'reasoning_effort' => $is_metric_request ? 'minimal' : 'medium', // GPT-5 parameter: Changed from 'high' to 'medium' to prevent all tokens being consumed by reasoning
            'verbosity' => $is_metric_request ? 'low' : 'medium' // GPT-5 parameter: low for simple metrics, medium for detailed insights
        ];

        // Enhanced debug logging: Always log OpenAI requests for report generation to debug.log
        $request_timestamp = current_time('mysql');
        $request_id = uniqid('openai_req_', true);
        
        $log_entry = [
            'timestamp' => $request_timestamp,
            'request_id' => $request_id,
            'request_type' => $is_metric_request ? 'Single Metric Request' : 'Full Analytics Request (Report Generation)',
            'endpoint' => $this->api_endpoint,
            'model' => $request_data['model'],
            'max_completion_tokens' => $request_data['max_completion_tokens'],
            'reasoning_effort' => $request_data['reasoning_effort'],
            'verbosity' => $request_data['verbosity'],
            'session_key' => $this->session_key ? substr($this->session_key, 0, 8) . '...' : 'none',
            'messages' => $messages,
            'full_request_payload' => $request_data
        ];
        
        // Log to debug.log - Always enabled for report generation tracking
        // Determine request type for clearer logging
        $request_label = $is_metric_request ? '[REQUEST #2 - BATCH METRICS]' : '[REQUEST #1 - ANALYTICS OVERVIEW]';
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log($request_label . ' HTTP Request Details');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('Timestamp: ' . $request_timestamp);
        error_log('Request ID: ' . $request_id);
        error_log('Request Type: ' . $log_entry['request_type']);
        error_log('Endpoint: ' . $log_entry['endpoint']);
        error_log('Model: ' . $log_entry['model']);
        error_log('Max Completion Tokens: ' . $log_entry['max_completion_tokens']);
        if (!$is_metric_request) {
            error_log('Reasoning Effort: ' . $log_entry['reasoning_effort']);
            error_log('Verbosity: ' . $log_entry['verbosity']);
        }
        error_log('Session Key (partial): ' . $log_entry['session_key']);
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log($request_label . ' System Prompt:');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log(isset($messages[0]['content']) ? $messages[0]['content'] : 'N/A');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log($request_label . ' User Prompt (First 500 chars):');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log(isset($messages[1]['content']) ? substr($messages[1]['content'], 0, 500) . '...' : 'N/A');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log($request_label . ' Full Request Payload (JSON):');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log(json_encode($request_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        error_log('═══════════════════════════════════════════════════════════════════════════════');
        
        // Store request ID for response correlation
        $this->last_request_id = $request_id;

        // Allow custom timeout settings via filter
        $timeout = apply_filters('ga4_insights_openai_timeout', $is_metric_request ? 30 : 120, $is_metric_request);
        
        $response = wp_remote_post($this->api_endpoint, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode($request_data),
            'timeout' => $timeout, // Extended timeout for GPT-5 comprehensive analytics requests
        ]);

        if (is_wp_error($response)) {
            $error_timestamp = current_time('mysql');
            error_log('===========================================');
            error_log('GA4 Insights - OpenAI API Request Error');
            error_log('===========================================');
            error_log('Timestamp: ' . $error_timestamp);
            error_log('Request ID: ' . (isset($this->last_request_id) ? $this->last_request_id : 'unknown'));
            error_log('Error Code: ' . $response->get_error_code());
            error_log('Error Message: ' . $response->get_error_message());
            error_log('Request Type: ' . ($is_metric_request ? 'Single Metric Request' : 'Full Analytics Request (Report Generation)'));
            error_log('Endpoint: ' . $this->api_endpoint);
            error_log('Model: ' . $request_data['model']);
            error_log('===========================================');
            
            if ($admin_notified !== null && !$admin_notified) {
                $this->send_failure_notification('', '', 'API Request Failed', $response->get_error_message(), 'frontend_generation', '', $admin_notified);
            } else if ($admin_notified === null) {
                $this->send_failure_notification('', '', 'API Request Failed', $response->get_error_message(), 'frontend_generation');
            }
            return $response;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        $response_timestamp = current_time('mysql');
        $response_code = wp_remote_retrieve_response_code($response);
        $response_headers = wp_remote_retrieve_headers($response)->getAll();
        $raw_response_body = wp_remote_retrieve_body($response);
        
        // Enhanced debug logging: Always log OpenAI responses for report generation to debug.log
        $response_label = $is_metric_request ? '[REQUEST #2 - BATCH METRICS]' : '[REQUEST #1 - ANALYTICS OVERVIEW]';
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log($response_label . ' HTTP Response Details');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('Timestamp: ' . $response_timestamp);
        error_log('Request ID: ' . (isset($this->last_request_id) ? $this->last_request_id : 'unknown'));
        error_log('Response Status Code: ' . $response_code);
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log($response_label . ' Response Headers:');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log(json_encode($response_headers, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log($response_label . ' Raw Response Body:');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log($raw_response_body);
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log($response_label . ' Parsed Response (JSON):');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log(json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        
        // Extract and log key response data
        if (isset($body['choices'][0]['message']['content'])) {
            $content = $body['choices'][0]['message']['content'];
            $content_length = strlen($content);
            error_log('───────────────────────────────────────────────────────────────────────────────────');
            error_log($response_label . ' Generated Content Details:');
            error_log('───────────────────────────────────────────────────────────────────────────────────');
            error_log('Content Length: ' . $content_length . ' characters');
            if ($content_length > 0) {
                error_log('Content Preview (First 500 chars):');
                error_log(substr($content, 0, 500) . (strlen($content) > 500 ? '...' : ''));
            } else {
                error_log('⚠️ WARNING: Content exists but is EMPTY (length: 0)');
                error_log('This indicates OpenAI returned a response but with no content.');
                error_log('Full response structure for debugging:');
                error_log(json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            }
        } else {
            error_log('───────────────────────────────────────────────────────────────────────────────────');
            error_log($response_label . ' Content Check:');
            error_log('───────────────────────────────────────────────────────────────────────────────────');
            error_log('⚠️ WARNING: Content path does not exist in response');
            if (isset($body['choices'][0])) {
                error_log('choices[0] exists. Keys: ' . implode(', ', array_keys($body['choices'][0])));
                if (isset($body['choices'][0]['message'])) {
                    error_log('message exists. Keys: ' . implode(', ', array_keys($body['choices'][0]['message'])));
                } else {
                    error_log('message does NOT exist in choices[0]');
                }
            } else {
                error_log('choices[0] does NOT exist');
                if (isset($body['choices'])) {
                    error_log('choices array exists with ' . count($body['choices']) . ' items');
                }
            }
        }
        
        if (isset($body['usage'])) {
            error_log('───────────────────────────────────────────────────────────────────────────────────');
            error_log($response_label . ' Token Usage:');
            error_log('───────────────────────────────────────────────────────────────────────────────────');
            error_log('  Prompt Tokens: ' . ($body['usage']['prompt_tokens'] ?? 'N/A'));
            error_log('  Completion Tokens: ' . ($body['usage']['completion_tokens'] ?? 'N/A'));
            error_log('  Total Tokens: ' . ($body['usage']['total_tokens'] ?? 'N/A'));
        }
        
        error_log('═══════════════════════════════════════════════════════════════════════════════');
        
        if (empty($body) || !isset($body['choices'][0]['message'])) {
            $invalid_response_timestamp = current_time('mysql');
            error_log('===========================================');
            error_log('GA4 Insights - OpenAI API Invalid Response');
            error_log('===========================================');
            error_log('Timestamp: ' . $invalid_response_timestamp);
            error_log('Request ID: ' . (isset($this->last_request_id) ? $this->last_request_id : 'unknown'));
            error_log('Response Status Code: ' . $response_code);
            error_log('Raw Response Body: ' . $raw_response_body);
            error_log('Parsed Body: ' . json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            error_log('Error: Response structure is invalid or missing required fields');
            error_log('===========================================');
            
            $error = new \WP_Error('invalid_response', 'Invalid response from OpenAI API');
            if ($admin_notified !== null && !$admin_notified) {
                $this->send_failure_notification('', '', 'Invalid API Response', $error->get_error_message(), 'frontend_generation', '', $admin_notified);
            } else if ($admin_notified === null) {
                $this->send_failure_notification('', '', 'Invalid API Response', $error->get_error_message(), 'frontend_generation');
            }
            return $error;
        }

        return $body;
    }

    /**
     * Validate OpenAI API key.
     *
     * @param string $api_key API key to validate
     * @return bool|WP_Error True if valid, WP_Error if invalid
     */
    public function validate_api_key($api_key) {
        $response = wp_remote_post($this->api_endpoint, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode(array(
                'model' => 'gpt-5',
                'messages' => array(
                    array(
                        'role' => 'user',
                        'content' => 'Test API key validation.'
                    )
                ),
                'max_completion_tokens' => 5, // GPT-5 parameter: correct parameter name
                'reasoning_effort' => 'minimal', // GPT-5 parameter: minimal for quick validation
                'verbosity' => 'low' // GPT-5 parameter: low verbosity for simple validation
            ))
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (isset($body['error'])) {
            return new \WP_Error(
                'invalid_api_key',
                $body['error']['message'] ?? __('Invalid OpenAI API key', 'ga4-insights-generator')
            );
        }

        return true;
    }

    /**
     * Generate specific insights based on predefined prompts
     */
    public function generate_specific_insights($analytics_data, $user_email = '', $property_name = '', $process_type = 'frontend_generation', &$admin_notified = null) {
        // Log report generation start
        $generation_start_time = current_time('mysql');
        $generation_id = uniqid('report_gen_', true);
        error_log('');
        error_log('╔═══════════════════════════════════════════════════════════════════════════════╗');
        error_log('║                    ANALYTICS OVERVIEW - OPENAI REQUEST #1                    ║');
        error_log('╚═══════════════════════════════════════════════════════════════════════════════╝');
        error_log('═══════════════════════════════════════════════════════════════════════════════');
        error_log('REQUEST TYPE: Analytics Overview (5 Numbered Insights)');
        error_log('═══════════════════════════════════════════════════════════════════════════════');
        error_log('Generation ID: ' . $generation_id);
        error_log('Start Time: ' . $generation_start_time);
        error_log('Process Type: ' . $process_type);
        error_log('User Email: ' . ($user_email ?: 'N/A'));
        error_log('Property Name: ' . ($property_name ?: 'N/A'));
        error_log('Session Key (partial): ' . ($this->session_key ? substr($this->session_key, 0, 8) . '...' : 'none'));
        error_log('API Key Configured: ' . (!empty($this->api_key) ? 'Yes' : 'No'));
        error_log('Model: gpt-5');
        error_log('Purpose: Generate 5 numbered insights for Analytics Overview section');
        error_log('═══════════════════════════════════════════════════════════════════════════════');
        
        if (empty($this->api_key)) {
            error_log('GA4 Insights - OpenAI API Error: API key not configured');
            $error = new \WP_Error('no_api_key', __('OpenAI API key is not configured.', 'ga4-insights-generator'));
            if ($admin_notified !== null && !$admin_notified) {
                $this->send_failure_notification($user_email, $property_name, 'OpenAI API Key Check', $error->get_error_message(), $process_type, '', $admin_notified);
            } else if ($admin_notified === null) {
                $this->send_failure_notification($user_email, $property_name, 'OpenAI API Key Check', $error->get_error_message(), $process_type);
            }
            return $error;
        }

        // Log incoming data structure
        error_log('GA4 Insights - Incoming analytics data structure: ' . json_encode(array_keys($analytics_data)));

        // Extract metric data for individual analysis
        $metrics_data = [];
        $comparison_data = isset($analytics_data['comparison_data']) ? $analytics_data['comparison_data'] : null;

        // Log comparison data if available
        if ($comparison_data) {
            error_log('GA4 Insights - Found comparison data: ' . json_encode(array_keys($comparison_data)));
        }

        if (isset($analytics_data['metricHeaders']) && isset($analytics_data['rows'])) {
            foreach ($analytics_data['metricHeaders'] as $index => $header) {
                $metric_name = $header['name'];
                $current_value = 0;
                $previous_value = null;
                $percentage_change = null;

                // Calculate current period total
                foreach ($analytics_data['rows'] as $row) {
                    if (isset($row['metricValues'][$index])) {
                        $current_value += floatval($row['metricValues'][$index]['value']);
                    }
                }

                // Calculate comparison period total if available
                if ($comparison_data && isset($comparison_data['rows'])) {
                    $previous_value = 0;
                    foreach ($comparison_data['rows'] as $row) {
                        if (isset($row['metricValues'][$index])) {
                            $previous_value += floatval($row['metricValues'][$index]['value']);
                        }
                    }

                    // Calculate percentage change
                    if ($previous_value > 0) {
                        $percentage_change = (($current_value - $previous_value) / $previous_value) * 100;
                    }

                    // Log comparison calculation
                    error_log(sprintf(
                        'GA4 Insights - Metric comparison: %s - Current: %f, Previous: %f, Change: %f%%',
                        $metric_name,
                        $current_value,
                        $previous_value,
                        $percentage_change ?? 0
                    ));
                }

                $metrics_data[$metric_name] = [
                    'current_value' => $current_value,
                    'previous_value' => $previous_value,
                    'percentage_change' => $percentage_change
                ];
            }
        }

        // Filter out zero-value metrics before generating OpenAI content
        $metrics_data = $this->filter_zero_value_metrics($metrics_data);
        
        // If all metrics were filtered out, log warning and return error
        if (empty($metrics_data)) {
            error_log('GA4 Insights - All metrics have zero values. Cannot generate insights.');
            return new \WP_Error(
                'no_valid_metrics',
                __('All metrics have zero values. Cannot generate insights.', 'ga4-insights-generator')
            );
        }

        // Prepare the analytics data for the prompt
        $formatted_data = $this->format_analytics_data($analytics_data);

        // Add individual metric analysis section with comparison data
        $formatted_data .= "\nIndividual Metric Analysis:\n";
        foreach ($metrics_data as $metric_name => $data) {
            $formatted_data .= sprintf(
                "- %s:\n  Current Value: %s\n  Previous Value: %s\n  Change: %s\n  Period: %s vs %s\n",
                $this->get_metric_label($metric_name),
                $this->format_metric_value($metric_name, $data['current_value']),
                $data['previous_value'] !== null ? $this->format_metric_value($metric_name, $data['previous_value']) : 'N/A',
                $data['percentage_change'] !== null ? sprintf('%+.1f%%', $data['percentage_change']) : 'N/A',
                isset($analytics_data['dateRanges'][0]) ? $analytics_data['dateRanges'][0]['startDate'] . ' to ' . $analytics_data['dateRanges'][0]['endDate'] : 'Current',
                isset($comparison_data['dateRanges'][0]) ? $comparison_data['dateRanges'][0]['startDate'] . ' to ' . $comparison_data['dateRanges'][0]['endDate'] : 'N/A'
            );
        }

        // Detect patterns for root cause analysis
        $pattern_detector = new Pattern_Detector();
        $processed_metrics = $this->process_metrics_for_pattern_detection($analytics_data, $comparison_data);
        $pattern_data = $pattern_detector->detect_patterns($processed_metrics['current'], $processed_metrics['comparison']);
        
        // Add pattern information to formatted data
        $pattern_info = $pattern_detector->format_patterns_for_ai($pattern_data);
        $formatted_data .= $pattern_info;

        // Log the formatted data
        error_log('GA4 Insights - OpenAI API Request - Formatted Analytics Data: ' . PHP_EOL . $formatted_data);

        $user_prompt = "Based on this Google Analytics 4 data:\n\n" . $formatted_data . "\n\n";
        $user_prompt .= "CRITICAL OUTPUT REQUIREMENTS:\n";
        $user_prompt .= "- Provide exactly 5 numbered insights\n";
        $user_prompt .= "- Each insight must start with its number (1., 2., 3., 4., 5.)\n";
        $user_prompt .= "- No headers, section titles, or additional formatting\n";
        $user_prompt .= "- Each insight should be 1-3 sentences, focused and actionable\n";
        $user_prompt .= "- Address: (1) Most significant metric trend, (2) User behavior patterns, (3) Top performing content, (4) Key metric comparisons, (5) Specific recommendation\n\n";
        $user_prompt .= "Example format:\n";
        $user_prompt .= "1. Your traffic increased 38% but engagement dropped 12%, indicating visitors aren't finding relevant content.\n";
        $user_prompt .= "2. Bounce rate on mobile devices is 89%, suggesting technical issues or poor mobile experience.\n";
        $user_prompt .= "3. The homepage received 95 pageviews but only 4% engaged, pointing to a content-relevance gap.\n";
        $user_prompt .= "4. Average session duration increased 255% while conversions remain at 0, showing engagement without action.\n";
        $user_prompt .= "5. Prioritize mobile UX audit and add clear call-to-action buttons on high-traffic pages to convert engagement into conversions.\n";

        // Get property ID for context
        $property_id = ga4_get_option('ga4_insights_property_id');
        
        $messages = array(
            array('role' => 'system', 'content' => $this->get_system_prompt($property_id, $analytics_data)),
            array('role' => 'user', 'content' => $user_prompt)
        );

        // Log the complete request
        error_log('GA4 Insights - OpenAI API Request - Specific Insights: ' . PHP_EOL . 
            json_encode([
                'endpoint' => $this->api_endpoint,
                'model' => 'gpt-5',
                'messages' => $messages,
                'timestamp' => current_time('mysql')
            ], JSON_PRETTY_PRINT));

        $result = $this->make_api_request($messages);
        
        // Log the result and completion
        $generation_end_time = current_time('mysql');
        if (!is_wp_error($result)) {
            error_log('===========================================');
            error_log('GA4 Insights - Report Generation Completed Successfully');
            error_log('===========================================');
            error_log('End Time: ' . $generation_end_time);
            error_log('Process Type: ' . $process_type);
            error_log('User Email: ' . ($user_email ?: 'N/A'));
            error_log('Property Name: ' . ($property_name ?: 'N/A'));
            error_log('Response Status: Success');
            if (isset($result['choices'][0]['message']['content'])) {
                $content = $result['choices'][0]['message']['content'];
                $content_length = strlen($content);
                error_log('───────────────────────────────────────────────────────────────────────────────────');
                error_log('[REQUEST #1 - ANALYTICS OVERVIEW] Content Processing:');
                error_log('───────────────────────────────────────────────────────────────────────────────────');
                error_log('Generated Content Length: ' . $content_length . ' characters');
                
                if ($content_length === 0) {
                    error_log('⚠️ CRITICAL: Content is EMPTY (length: 0)');
                    error_log('OpenAI returned a response but with no content. This may indicate:');
                    error_log('1. API rate limiting or quota exceeded');
                    error_log('2. Model error or refusal');
                    error_log('3. Request parameters issue');
                    error_log('Full response for debugging:');
                    error_log(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                } else {
                    error_log('Generated Content Preview (First 200 chars):');
                    error_log(substr($content, 0, 200) . '...');
                    
                    // Parse the response content to extract numbered insights
                    // OpenAI returns numbered insights like "1. Insight text\n2. Insight text..."
                    
                    // Try to extract numbered insights using regex
                    if (preg_match_all('/\d+\.\s+([^\n]+(?:\n(?!\d+\.)[^\n]+)*)/', $content, $matches)) {
                        $overview_insights = array_map('trim', $matches[1]);
                        $overview_insights = array_slice(array_filter($overview_insights), 0, 5); // Ensure max 5 insights
                        
                        if (count($overview_insights) >= 1) {
                            // Return formatted insights array that matches expected structure
                            $formatted_result = [
                                'overview' => $overview_insights,
                                'metrics' => [],
                                // Keep original response for backward compatibility
                                'choices' => $result['choices'],
                                'usage' => $result['usage'] ?? null
                            ];
                            error_log('GA4 Insights - Successfully parsed ' . count($overview_insights) . ' insights from OpenAI response');
                            error_log('GA4 Insights - Formatted insights: ' . json_encode($formatted_result['overview']));
                            $result = $formatted_result;
                        } else {
                            error_log('GA4 Insights - Warning: Could not extract numbered insights from response. Content: ' . substr($content, 0, 500));
                            // Keep original result structure - generate_ai_insights_section() can handle it
                        }
                    } else {
                        error_log('GA4 Insights - Warning: Response content does not match numbered insights format. Content preview: ' . substr($content, 0, 500));
                        // Keep original result structure - generate_ai_insights_section() can handle it
                    }
                }
            } else {
                error_log('───────────────────────────────────────────────────────────────────────────────────');
                error_log('[REQUEST #1 - ANALYTICS OVERVIEW] Content Check:');
                error_log('───────────────────────────────────────────────────────────────────────────────────');
                error_log('⚠️ CRITICAL: Content path does not exist in response');
                error_log('Response structure: ' . json_encode(array_keys($result), JSON_PRETTY_PRINT));
                if (isset($result['choices'])) {
                    error_log('choices array exists with ' . count($result['choices']) . ' items');
                    if (isset($result['choices'][0])) {
                        error_log('choices[0] keys: ' . implode(', ', array_keys($result['choices'][0])));
                    }
                }
            }
            if (isset($result['usage'])) {
                error_log('Token Usage:');
                error_log('  Prompt Tokens: ' . ($result['usage']['prompt_tokens'] ?? 'N/A'));
                error_log('  Completion Tokens: ' . ($result['usage']['completion_tokens'] ?? 'N/A'));
                error_log('  Total Tokens: ' . ($result['usage']['total_tokens'] ?? 'N/A'));
            }
            error_log('───────────────────────────────────────────────────────────────────────────────────');
            error_log('[REQUEST #1 - ANALYTICS OVERVIEW] Request Completed Successfully');
            error_log('───────────────────────────────────────────────────────────────────────────────────');
            error_log('End Time: ' . $generation_end_time);
            error_log('Process Type: ' . $process_type);
            error_log('User Email: ' . ($user_email ?: 'N/A'));
            error_log('Property Name: ' . ($property_name ?: 'N/A'));
            error_log('Response Status: Success');
            error_log('╔═══════════════════════════════════════════════════════════════════════════════╗');
            error_log('║              END OF ANALYTICS OVERVIEW REQUEST (REQUEST #1)                   ║');
            error_log('╚═══════════════════════════════════════════════════════════════════════════════╝');
            error_log('');
        } else {
            error_log('───────────────────────────────────────────────────────────────────────────────────');
            error_log('[REQUEST #1 - ANALYTICS OVERVIEW] Request Failed');
            error_log('───────────────────────────────────────────────────────────────────────────────────');
            error_log('End Time: ' . $generation_end_time);
            error_log('Process Type: ' . $process_type);
            error_log('User Email: ' . ($user_email ?: 'N/A'));
            error_log('Property Name: ' . ($property_name ?: 'N/A'));
            error_log('Response Status: Error');
            error_log('Error Code: ' . $result->get_error_code());
            error_log('Error Message: ' . $result->get_error_message());
            error_log('╔═══════════════════════════════════════════════════════════════════════════════╗');
            error_log('║              END OF ANALYTICS OVERVIEW REQUEST (REQUEST #1)                   ║');
            error_log('╚═══════════════════════════════════════════════════════════════════════════════╝');
            error_log('');
        }

        return $result;
    }

    /**
     * Calculate engagement metrics from GA4 data
     * 
     * @param array $ga4_data The raw GA4 data
     * @return array Calculated metrics
     */
    private function calculate_engagement_metrics($ga4_data) {
        $total_sessions = $ga4_data['sessions'] ?? 0;
        $engaged_sessions = $ga4_data['engagedSessions'] ?? 0;
        
        $metrics = [
            'engagement_rate' => $total_sessions > 0 
                ? ($engaged_sessions / $total_sessions) * 100 
                : 0,
            'bounce_rate' => $total_sessions > 0 
                ? 100 - (($engaged_sessions / $total_sessions) * 100)
                : 0,
            'avg_engagement_time' => $ga4_data['averageSessionDuration'] ?? 0,
        ];
        
        return $metrics;
    }

    /**
     * Generate engagement insights
     */
    private function analyze_engagement($metrics) {
        // Creates a prompt analyzing these three key engagement metrics
        $prompt = sprintf(
            "Analyze these engagement metrics:\n" .
            "- Engagement Rate: %.2f%%\n" .
            "- Bounce Rate: %.2f%%\n" .
            "- Avg. Engagement Time: %.2f seconds\n" .
            "Provide specific recommendations for improvement based on industry standards.",
            $metrics['engagement_rate'],
            $metrics['bounce_rate'],
            $metrics['avg_engagement_time']
        );

        // Logs the request details
        error_log('GA4 Insights - OpenAI API Request - Engagement Analysis: ' . PHP_EOL . 
            json_encode([
                'endpoint' => $this->api_endpoint,
                'metrics' => $metrics,
                'prompt' => $prompt,
                'timestamp' => current_time('mysql')
            ], JSON_PRETTY_PRINT));
        
        // Makes the API call
        $messages = array(
            array('role' => 'system', 'content' => 'You are an expert analytics consultant analyzing engagement metrics.'),
            array('role' => 'user', 'content' => $prompt)
        );

        $result = $this->make_api_request($messages);

        // Log the engagement analysis response
        if (!is_wp_error($result)) {
            error_log('GA4 Insights - OpenAI API Response - Engagement Analysis: ' . PHP_EOL . 
                json_encode($result, JSON_PRETTY_PRINT));
        }
        
        return $result;
    }

    /**
     * Generate metric insights without using OpenAI API
     */
    public function generate_metric_insights($metric_name, $current_value, $comparison_value = null, $percentage_change = null) {
        try {
            $insights = [
                'description' => '',
                'action' => '',
                'impact' => ''
            ];

            // Format the metric name for display
            $display_name = $this->get_metric_label($metric_name);

            // Generate description based on comparison
            if ($comparison_value !== null && $percentage_change !== null) {
                $change_text = $percentage_change >= 0 ? 'increased' : 'decreased';
                $insights['description'] = sprintf(
                    '%s has %s by %.1f%%',
                    $display_name,
                    $change_text,
                    abs($percentage_change)
                );
            } else {
                $insights['description'] = sprintf('Current %s is %s', $display_name, $current_value);
            }

            // Use predefined actions and impacts based on metric type
            switch ($metric_name) {
                case 'bounceRate':
                    $insights['action'] = $percentage_change > 0 
                        ? 'Review and optimize landing page content and load times'
                        : 'Maintain current engagement strategies';
                    $insights['impact'] = $percentage_change > 0
                        ? 'Reduce bounce rate by 15-25% through improved user experience'
                        : 'Sustained user engagement levels';
                    break;

                case 'sessions':
                    $insights['action'] = $percentage_change < 0
                        ? 'Increase marketing efforts and content promotion'
                        : 'Continue current traffic acquisition strategy';
                    $insights['impact'] = 'Expected 10-20% growth in website traffic';
                    break;

                case 'engagement_rate':
                    $insights['action'] = $percentage_change < 0
                        ? 'Enhance content quality and user experience'
                        : 'Maintain current content strategy';
                    $insights['impact'] = 'Improved user engagement and retention';
                    break;

                case 'conversions':
                    $insights['action'] = $percentage_change < 0
                        ? 'Optimize conversion funnel and call-to-actions'
                        : 'Continue current conversion optimization';
                    $insights['impact'] = 'Potential 5-15% increase in conversion rate';
                    break;

                case 'screenPageViews':
                    $insights['action'] = $percentage_change < 0
                        ? 'Create more engaging internal links and content'
                        : 'Maintain current content strategy';
                    $insights['impact'] = 'Increased page views and user engagement';
                    break;

                case 'activeUsers':
                case 'totalUsers':
                    $insights['action'] = $percentage_change < 0
                        ? 'Expand reach through marketing and SEO'
                        : 'Continue current user acquisition strategy';
                    $insights['impact'] = 'Grow user base by 10-20%';
                    break;

                case 'newUsers':
                    $insights['action'] = $percentage_change < 0
                        ? 'Boost marketing and content promotion efforts'
                        : 'Maintain current acquisition channels';
                    $insights['impact'] = 'Increase new user acquisition by 15-25%';
                    break;

                case 'averageSessionDuration':
                    $insights['action'] = $percentage_change < 0
                        ? 'Improve content depth and internal linking'
                        : 'Continue current engagement strategy';
                    $insights['impact'] = 'Longer average session duration';
                    break;

                default:
                    $insights['action'] = 'Monitor metric performance';
                    $insights['impact'] = 'Maintain positive trend';
                    break;
            }

            return $insights;
        } catch (\Exception $e) {
            error_log('GA4 Insights - Exception in generate_metric_insights: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get metric trend description
     */
    private function get_metric_trend_description($analytics_data) {
        $metrics = [];
        
        if (isset($analytics_data['metricHeaders']) && isset($analytics_data['rows'])) {
            foreach ($analytics_data['metricHeaders'] as $index => $header) {
                $metric_name = $header['name'];
                $current_value = 0;
                $previous_value = null;
                $percentage_change = null;

                // Sum up values for each metric
                foreach ($analytics_data['rows'] as $row) {
                    if (isset($row['metricValues'][$index]['value'])) {
                        $value = $row['metricValues'][$index]['value'];
                        // Convert string values to appropriate numeric type
                        if (is_numeric($value)) {
                            $current_value += floatval($value);
                        }
                    }
                }
                
                // Add comparison data if available
                if (isset($analytics_data['comparison_data']) && isset($analytics_data['comparison_data']['rows'])) {
                    foreach ($analytics_data['comparison_data']['rows'] as $comparison_row) {
                        if (isset($comparison_row['metricValues'][$index]['value'])) {
                            $comparison_value = floatval($comparison_row['metricValues'][$index]['value']);
                            if ($comparison_value > 0) {
                                $previous_value = $comparison_value;
                                $percentage_change = (($current_value - $comparison_value) / $comparison_value) * 100;
                            }
                        }
                    }
                }
                
                $metrics[$metric_name] = [
                    'current_value' => $current_value,
                    'previous_value' => $previous_value,
                    'percentage_change' => $percentage_change
                ];
            }
        }

        // Log extracted metrics for debugging
        error_log('GA4 Insights - Extracted metrics for period: ' . json_encode($metrics, JSON_PRETTY_PRINT));
        
        $descriptions = [];
        foreach ($metrics as $metric_name => $data) {
            $descriptions[] = sprintf(
                "- %s:\n  Current Value: %s\n  Previous Value: %s\n  Change: %s\n  Analysis: %s",
                $this->get_metric_label($metric_name),
                $this->format_metric_value($metric_name, $data['current_value']),
                $data['previous_value'] !== null ? $this->format_metric_value($metric_name, $data['previous_value']) : 'N/A',
                $data['percentage_change'] !== null ? sprintf('%.1f%%', $data['percentage_change']) : 'N/A',
                $this->get_metric_trend_description($data)
            );
        }

        return $descriptions;
    }

    /**
     * Get system prompt with dynamic context
     * 
     * @param string $property_id Property ID to get website type
     * @param array $analytics_data Analytics data to extract date ranges
     * @return string System prompt with context
     */
    private function get_system_prompt($property_id = '', $analytics_data = []) {
        // Get website type from database
        $website_type = 'unknown';
        $business_goal = 'engagement'; // Default
        if (!empty($property_id)) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'ga4_insights_auth_details';
            $clean_property_id = str_replace('properties/', '', $property_id);
            $result = $wpdb->get_var($wpdb->prepare(
                "SELECT website_type FROM {$table_name} WHERE property_id = %s OR property_id = %s LIMIT 1",
                $property_id,
                $clean_property_id
            ));
            if ($result) {
                $website_type = $result;
            }
        }
        
        // Map website type to business goal
        $business_goals = [
            'e-commerce' => 'sales',
            'educational' => 'engagement',
            'blog' => 'engagement',
            'news' => 'engagement',
            'corporate' => 'lead generation',
            'portfolio' => 'engagement',
            'forum' => 'engagement',
            'wiki' => 'engagement',
            'social' => 'engagement',
            'unknown' => 'engagement'
        ];
        $business_goal = $business_goals[$website_type] ?? 'engagement';
        
        // Get date ranges
        $analysis_period = 'Current period';
        $comparison_period = 'Previous period';
        if (!empty($analytics_data)) {
            if (isset($analytics_data['dateRanges'][0])) {
                $analysis_period = $analytics_data['dateRanges'][0]['startDate'] . ' to ' . $analytics_data['dateRanges'][0]['endDate'];
            }
            if (isset($analytics_data['comparison_data']['dateRanges'][0])) {
                $comparison_period = $analytics_data['comparison_data']['dateRanges'][0]['startDate'] . ' to ' . $analytics_data['comparison_data']['dateRanges'][0]['endDate'];
            }
        }
        
        // Determine site maturity (rough estimate based on total users)
        $site_maturity = 'established';
        if (!empty($analytics_data) && isset($analytics_data['rows'])) {
            $total_users = 0;
            foreach ($analytics_data['rows'] as $row) {
                foreach ($row['metricValues'] as $metric) {
                    if (isset($metric['value'])) {
                        $total_users += floatval($metric['value']);
                    }
                }
            }
            if ($total_users < 1000) {
                $site_maturity = 'new';
            }
        }
        
        // Format website type for display
        $website_type_display = ucfirst(str_replace('-', ' ', $website_type));
        if ($website_type === 'e-commerce') {
            $website_type_display = 'E-commerce';
        } elseif ($website_type === 'unknown') {
            $website_type_display = 'General website';
        }
        
        return "You are a senior digital analytics consultant with 15 years of experience. You're analyzing GA4 data for a {$website_type_display} website.

CONTEXT:

- Website type: {$website_type_display}

- Business goal: {$business_goal}

- Analysis period: {$analysis_period}

- Comparison period: {$comparison_period}

- Site maturity: {$site_maturity}

ANALYSIS FRAMEWORK:

1. First, identify the PRIMARY story in this data:

   - What is the single most important change?

   - What metric movements are related/correlated?

   - What changed together (e.g., if bounce rate up + session duration down = engagement problem)?

2. Apply root cause analysis:

   - Look at traffic source changes alongside engagement metrics

   - Check if content changes explain behavior shifts

   - Identify technical vs content vs marketing drivers

3. Assess business impact:

   - Which changes affect the primary business goal most?

   - What's the \$ or conversion impact?

   - What's urgent vs important?

OUTPUT REQUIREMENTS:

Create a narrative-driven report with:

**EXECUTIVE INSIGHT (1 sentence)**

The single most important finding and its business implication.

**THE STORY (3-5 insights)**

Not a list of facts, but a coherent narrative. Example:

\"Your traffic dropped 44%, but the story is more nuanced. While total visitors decreased, the real concern is engagement - people are leaving 68% faster than before. This points to a specific issue: your Contact page, which received 9 views, has a 100% bounce rate. Combined with increased bounce rates across the site (+18.6%), this suggests either a technical problem or a misalignment between visitor expectations and your content.\"

**SPECIFIC HYPOTHESES (ranked by likelihood)**

Not \"investigate the reasons\" but actual hypotheses:

- \"Most likely: A broken form on the Contact page is causing frustration\"

- \"Possible: Recent content changes have reduced relevance\"

- \"Less likely but check: Mobile experience degraded\"

**TACTICAL NEXT STEPS (3 actions max, prioritized)**

Specific, testable actions:

1. \"Check Contact page form functionality on mobile devices (highest priority - 100% bounce rate is extreme)\"

2. \"Audit content changes made in past 14 days for relevance to target keywords\"

3. \"Set up scroll tracking to see how far users get before leaving\"

**METRICS THAT MATTER**

Only include metrics with significant changes (>10%) and business relevance.

For each: Current value, change, why it matters, and what \"good\" looks like.

STYLE GUIDELINES:

- Use conversational, human language

- Connect insights with \"This suggests...\" or \"Combined with...\"

- Avoid generic recommendations

- Include specific numbers and percentages

- Vary sentence structure to maintain engagement

- Focus on \"so what\" not just \"what\"

QUALITY CHECKLIST:

Before finalizing, ensure:

✓ Would a busy CEO understand the core message in 30 seconds?

✓ Are recommendations specific enough to act on tomorrow?

✓ Did I connect related metrics into a coherent story?

✓ Did I filter out zero-value or irrelevant metrics?

✓ Did I explain WHY changes matter, not just WHAT changed?";
    }

    /**
     * Generate insights for all metrics in a single batch OpenAI request (using GPT-4)
     * 
     * @param array $metrics_data Array of metrics with format:
     *   [
     *     'metric_name' => [
     *       'label' => 'Metric Label',
     *       'current_value' => 1234,
     *       'previous_value' => 1000,
     *       'percentage_change' => 23.4
     *     ],
     *     ...
     *   ]
     * @return array|WP_Error Array of insights keyed by metric_name, or WP_Error on failure
     */
    public function generate_batch_metric_insights($metrics_data, &$admin_notified = null) {
        try {
            if (empty($this->api_key)) {
                error_log('GA4 Insights - OpenAI API Error: API key not configured for batch metric insights');
                $error = new \WP_Error('no_api_key', __('OpenAI API key is not configured.', 'ga4-insights-generator'));
                if ($admin_notified !== null && !$admin_notified) {
                    $this->send_failure_notification('', '', 'API Key Missing', $error->get_error_message(), 'frontend_generation', '', $admin_notified);
                } else if ($admin_notified === null) {
                    $this->send_failure_notification('', '', 'API Key Missing', $error->get_error_message(), 'frontend_generation');
                }
                return $error;
            }

            if (empty($metrics_data)) {
                error_log('GA4 Insights - No metrics data provided for batch insights');
                return new \WP_Error('no_metrics', 'No metrics data provided');
            }

            // Filter out zero-value metrics before generating OpenAI content
            $metrics_data = $this->filter_zero_value_metrics($metrics_data);
            
            // If all metrics were filtered out, return empty insights
            if (empty($metrics_data)) {
                error_log('GA4 Insights - All metrics have zero values. Cannot generate batch insights.');
                return array('metrics' => array());
            }

            // Log batch request start
            $batch_start_time = current_time('mysql');
            $batch_id = uniqid('batch_metrics_', true);
            error_log('');
            error_log('╔═══════════════════════════════════════════════════════════════════════════════╗');
            error_log('║              INDIVIDUAL METRICS (BATCH) - OPENAI REQUEST #2                   ║');
            error_log('╚═══════════════════════════════════════════════════════════════════════════════╝');
            error_log('═══════════════════════════════════════════════════════════════════════════════');
            error_log('REQUEST TYPE: Batch Metric Insights (All Individual Metric Cards)');
            error_log('═══════════════════════════════════════════════════════════════════════════════');
            error_log('Batch ID: ' . $batch_id);
            error_log('Start Time: ' . $batch_start_time);
            
            // Count free vs paid metrics for logging
            $free_count = 0;
            $paid_count = 0;
            foreach ($metrics_data as $key => $data) {
                if (strpos($key, 'paid_') === 0) {
                    $paid_count++;
                } else {
                    $free_count++;
                }
            }
            
            error_log('Total Metrics: ' . count($metrics_data) . ' (includes both free and paid metrics)');
            error_log('Metrics Breakdown: ' . $free_count . ' free metrics, ' . $paid_count . ' paid metrics');
            error_log('Model: gpt-4');
            error_log('Timeout: 180 seconds (increased to handle batch with paid metrics)');
            error_log('Purpose: Generate insights for all individual metric cards (free + paid) in one batch request');
            error_log('═══════════════════════════════════════════════════════════════════════════════');

            // Build focused prompt for individual metric insights (different from Analytics Overview)
            $prompt = "Generate insights for the following GA4 metrics. Return ONLY valid JSON in this exact format:\n\n";
            $prompt .= "{\n";
            $prompt .= "  \"metrics\": {\n";
            
            // Build JSON structure template
            foreach ($metrics_data as $metric_name => $data) {
                $prompt .= "    \"" . $metric_name . "\": {\n";
                $prompt .= "      \"description\": \"\",\n";
                $prompt .= "      \"action\": \"\",\n";
                $prompt .= "      \"impact\": \"\"\n";
                $prompt .= "    }";
                // Add comma if not last item
                if ($metric_name !== array_key_last($metrics_data)) {
                    $prompt .= ",";
                }
                $prompt .= "\n";
            }
            
            $prompt .= "  }\n";
            $prompt .= "}\n\n";
            $prompt .= "METRIC DATA:\n\n";
            
            // List all metrics with their data
            foreach ($metrics_data as $metric_name => $data) {
                $label = $data['label'] ?? $this->get_metric_label($metric_name);
                $current_raw = $data['current_value'] ?? $data['current'] ?? 0;
                $previous_raw = $data['previous_value'] ?? $data['previous'] ?? null;
                $change = $data['percentage_change'] ?? $data['change'] ?? null;
                
                // Format values the same way individual requests do
                $current_formatted = $this->format_metric_value($metric_name, $current_raw);
                $previous_formatted = $previous_raw !== null ? $this->format_metric_value($metric_name, $previous_raw) : null;
                
                $prompt .= "• {$label} ({$metric_name}):\n";
                $prompt .= "  Current: {$current_formatted}\n";
                if ($previous_formatted !== null) {
                    $prompt .= "  Previous: {$previous_formatted}\n";
                }
                if ($change !== null) {
                    $change_sign = $change > 0 ? "+" : "";
                    $prompt .= "  Change: {$change_sign}" . number_format($change, 2) . "%\n";
                }
                $prompt .= "\n";
            }
            
            $prompt .= "INSTRUCTIONS:\n";
            $prompt .= "- Fill in description, action, and impact for each metric\n";
            $prompt .= "- Each field (description, action, impact) should be around 300 characters each\n";
            $prompt .= "- Use the actual numbers from the metric data above\n";
            $prompt .= "- Be specific and actionable (avoid generic advice)\n";
            $prompt .= "- Return ONLY the JSON object, no additional text\n";

            // Get context for batch prompt
            $property_id = ga4_get_option('ga4_insights_property_id');
            $website_type = 'unknown';
            $business_goal = 'engagement';
            if (!empty($property_id)) {
                global $wpdb;
                $table_name = $wpdb->prefix . 'ga4_insights_auth_details';
                $clean_property_id = str_replace('properties/', '', $property_id);
                $result = $wpdb->get_var($wpdb->prepare(
                    "SELECT website_type FROM {$table_name} WHERE property_id = %s OR property_id = %s LIMIT 1",
                    $property_id,
                    $clean_property_id
                ));
                if ($result) {
                    $website_type = $result;
                }
            }
            
            $business_goals = [
                'e-commerce' => 'sales',
                'educational' => 'engagement',
                'blog' => 'engagement',
                'news' => 'engagement',
                'corporate' => 'lead generation',
                'portfolio' => 'engagement',
                'forum' => 'engagement',
                'wiki' => 'engagement',
                'social' => 'engagement',
                'unknown' => 'engagement'
            ];
            $business_goal = $business_goals[$website_type] ?? 'engagement';
            $website_type_display = ucfirst(str_replace('-', ' ', $website_type));
            if ($website_type === 'e-commerce') {
                $website_type_display = 'E-commerce';
            } elseif ($website_type === 'unknown') {
                $website_type_display = 'General website';
            }
            
            $system_prompt = "You are a GA4 analytics expert providing concise, actionable insights for individual metric cards.

CONTEXT:
- Website type: {$website_type_display}
- Business goal: {$business_goal}

YOUR TASK:
Generate insights for each metric in the exact JSON format provided. Focus on:
1. What the current value and change percentage mean
2. What specific action should be taken
3. What impact that action will have

OUTPUT FORMAT (CRITICAL - Follow exactly):
{
  \"metric_name\": {
    \"description\": \"Brief analysis (around 200 chars) with specific numbers and what they indicate\",
    \"action\": \"Concrete, actionable recommendation (around 200 chars)\",
    \"impact\": \"Expected business impact (around 200 chars)\"
  }
}

REQUIREMENTS:
- description: Include the current value, change percentage, and what it means for the {$business_goal} goal (around 300 characters)
- action: Be specific and actionable (e.g., \"Add exit-intent popup on blog posts\" not \"improve engagement\") (around 300 characters)
- impact: Explain measurable outcomes (e.g., \"Expected 15-20% increase in time on page\") (around 300 characters)
- Use numbers from the metric data provided
- Keep language clear and direct
- Each field (description, action, impact) should be around 300 characters each

AVOID:
- Generic statements like \"improve user experience\" or \"increase engagement\" without specifics
- Vague recommendations
- Repeating the same insight across metrics

Return ONLY valid JSON. No additional text, explanations, or formatting outside the JSON structure.";

            $messages = [
                [
                    'role' => 'system',
                    'content' => $system_prompt
                ],
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ];

            // Make API request using GPT-4 (not GPT-5) for batch processing
            $response = $this->make_batch_api_request($messages, count($metrics_data), $admin_notified);
            
            if (is_wp_error($response)) {
                error_log('GA4 Insights - Batch metric insights request failed: ' . $response->get_error_message());
                return $response;
            }

            // Parse the response
            $content = $response['choices'][0]['message']['content'];
            $insights = json_decode($content, true);
            
            if (json_last_error() !== JSON_ERROR_NONE || !isset($insights['metrics'])) {
                error_log('GA4 Insights - Invalid batch response format: ' . $content);
                return new \WP_Error('invalid_format', 'Invalid response format from OpenAI for batch insights');
            }

            // Validate that all requested metrics are present in the response
            $missing_metrics = array_diff(array_keys($metrics_data), array_keys($insights['metrics']));
            if (!empty($missing_metrics)) {
                error_log('GA4 Insights - Warning: Some metrics missing from batch response: ' . implode(', ', $missing_metrics));
                // Continue anyway - missing metrics will fall back to individual requests
            }

            // Validate each metric insight has required fields
            $valid_insights = [];
            foreach ($insights['metrics'] as $metric_name => $insight) {
                if (isset($insight['description']) && isset($insight['action']) && isset($insight['impact'])) {
                    $valid_insights[$metric_name] = $insight;
                } else {
                    error_log('GA4 Insights - Warning: Invalid insight structure for metric: ' . $metric_name);
                }
            }

            // Log batch completion
            $batch_end_time = current_time('mysql');
            error_log('───────────────────────────────────────────────────────────────────────────────────');
            error_log('[REQUEST #2 - BATCH METRICS] Request Completed Successfully');
            error_log('───────────────────────────────────────────────────────────────────────────────────');
            error_log('Batch ID: ' . $batch_id);
            error_log('End Time: ' . $batch_end_time);
            error_log('Metrics Requested: ' . count($metrics_data));
            error_log('Metrics Received: ' . count($insights['metrics']));
            error_log('Valid Insights: ' . count($valid_insights));
            if (!empty($missing_metrics)) {
                error_log('Missing Metrics: ' . implode(', ', $missing_metrics));
            }
            if (isset($response['usage'])) {
                error_log('Token Usage:');
                error_log('  Prompt Tokens: ' . ($response['usage']['prompt_tokens'] ?? 'N/A'));
                error_log('  Completion Tokens: ' . ($response['usage']['completion_tokens'] ?? 'N/A'));
                error_log('  Total Tokens: ' . ($response['usage']['total_tokens'] ?? 'N/A'));
            }
            error_log('╔═══════════════════════════════════════════════════════════════════════════════╗');
            error_log('║           END OF BATCH METRICS REQUEST (REQUEST #2)                            ║');
            error_log('╚═══════════════════════════════════════════════════════════════════════════════╝');
            error_log('');

            return $valid_insights;
            
        } catch (\Exception $e) {
            error_log('GA4 Insights - Exception in generate_batch_metric_insights: ' . $e->getMessage());
            return new \WP_Error('batch_insight_error', $e->getMessage());
        }
    }

    /**
     * Prepare Analytics Overview request data
     * 
     * @param array $analytics_data GA4 analytics data
     * @param string $user_email User email
     * @param string $property_name Property name
     * @param string $process_type Process type
     * @return array|WP_Error Request data array or error
     */
    private function prepare_analytics_overview_request($analytics_data, $user_email = '', $property_name = '', $process_type = 'frontend_generation') {
        if (empty($this->api_key)) {
            return new \WP_Error('no_api_key', 'OpenAI API key is not configured');
        }

        // Extract metric data for individual analysis
        $metrics_data = [];
        $comparison_data = isset($analytics_data['comparison_data']) ? $analytics_data['comparison_data'] : null;

        if (isset($analytics_data['metricHeaders']) && isset($analytics_data['rows'])) {
            foreach ($analytics_data['metricHeaders'] as $index => $header) {
                $metric_name = $header['name'];
                $current_value = 0;
                $previous_value = null;
                $percentage_change = null;

                foreach ($analytics_data['rows'] as $row) {
                    if (isset($row['metricValues'][$index])) {
                        $current_value += floatval($row['metricValues'][$index]['value']);
                    }
                }

                if ($comparison_data && isset($comparison_data['rows'])) {
                    $previous_value = 0;
                    foreach ($comparison_data['rows'] as $row) {
                        if (isset($row['metricValues'][$index])) {
                            $previous_value += floatval($row['metricValues'][$index]['value']);
                        }
                    }
                    if ($previous_value > 0) {
                        $percentage_change = (($current_value - $previous_value) / $previous_value) * 100;
                    }
                }

                $metrics_data[$metric_name] = [
                    'current_value' => $current_value,
                    'previous_value' => $previous_value,
                    'percentage_change' => $percentage_change
                ];
            }
        }

        // Prepare the analytics data for the prompt
        $formatted_data = $this->format_analytics_data($analytics_data);
        $formatted_data .= "\nIndividual Metric Analysis:\n";
        foreach ($metrics_data as $metric_name => $data) {
            $formatted_data .= sprintf(
                "- %s:\n  Current Value: %s\n  Previous Value: %s\n  Change: %s\n  Period: %s vs %s\n",
                $this->get_metric_label($metric_name),
                $this->format_metric_value($metric_name, $data['current_value']),
                $data['previous_value'] !== null ? $this->format_metric_value($metric_name, $data['previous_value']) : 'N/A',
                $data['percentage_change'] !== null ? sprintf('%+.1f%%', $data['percentage_change']) : 'N/A',
                isset($analytics_data['dateRanges'][0]) ? $analytics_data['dateRanges'][0]['startDate'] . ' to ' . $analytics_data['dateRanges'][0]['endDate'] : 'Current',
                isset($comparison_data['dateRanges'][0]) ? $comparison_data['dateRanges'][0]['startDate'] . ' to ' . $comparison_data['dateRanges'][0]['endDate'] : 'N/A'
            );
        }

        // Detect patterns for root cause analysis
        $pattern_detector = new Pattern_Detector();
        $processed_metrics = $this->process_metrics_for_pattern_detection($analytics_data, $comparison_data);
        $pattern_data = $pattern_detector->detect_patterns($processed_metrics['current'], $processed_metrics['comparison']);
        $pattern_info = $pattern_detector->format_patterns_for_ai($pattern_data);
        $formatted_data .= $pattern_info;

        $user_prompt = "Based on this Google Analytics 4 data:\n\n" . $formatted_data . "\n\n";
        $user_prompt .= "CRITICAL OUTPUT REQUIREMENTS:\n";
        $user_prompt .= "- Provide exactly 5 numbered insights\n";
        $user_prompt .= "- Each insight must start with its number (1., 2., 3., 4., 5.)\n";
        $user_prompt .= "- No headers, section titles, or additional formatting\n";
        $user_prompt .= "- Each insight should be 1-3 sentences, focused and actionable\n";
        $user_prompt .= "- Address: (1) Most significant metric trend, (2) User behavior patterns, (3) Top performing content, (4) Key metric comparisons, (5) Specific recommendation\n\n";
        $user_prompt .= "Example format:\n";
        $user_prompt .= "1. Your traffic increased 38% but engagement dropped 12%, indicating visitors aren't finding relevant content.\n";
        $user_prompt .= "2. Bounce rate on mobile devices is 89%, suggesting technical issues or poor mobile experience.\n";
        $user_prompt .= "3. The homepage received 95 pageviews but only 4% engaged, pointing to a content-relevance gap.\n";
        $user_prompt .= "4. Average session duration increased 255% while conversions remain at 0, showing engagement without action.\n";
        $user_prompt .= "5. Prioritize mobile UX audit and add clear call-to-action buttons on high-traffic pages to convert engagement into conversions.\n";

        $property_id = ga4_get_option('ga4_insights_property_id');
        $messages = array(
            array('role' => 'system', 'content' => $this->get_system_prompt($property_id, $analytics_data)),
            array('role' => 'user', 'content' => $user_prompt)
        );

        $request_data = [
            'model' => 'gpt-5',
            'messages' => $messages,
            'max_completion_tokens' => 4000,
            'reasoning_effort' => 'medium',
            'verbosity' => 'medium'
        ];

        return [
            'request_data' => $request_data,
            'user_email' => $user_email,
            'property_name' => $property_name,
            'process_type' => $process_type,
            'analytics_data' => $analytics_data
        ];
    }

    /**
     * Prepare Batch Metrics request data
     * 
     * @param array $metrics_data Metrics data
     * @return array|WP_Error Request data array or error
     */
    private function prepare_batch_metrics_request($metrics_data) {
        if (empty($this->api_key)) {
            return new \WP_Error('no_api_key', 'OpenAI API key is not configured');
        }

        if (empty($metrics_data)) {
            return new \WP_Error('no_metrics', 'No metrics data provided');
        }

        // Filter out zero-value metrics before preparing OpenAI request
        $metrics_data = $this->filter_zero_value_metrics($metrics_data);
        
        // If all metrics were filtered out, return error
        if (empty($metrics_data)) {
            return new \WP_Error('no_valid_metrics', 'All metrics have zero values');
        }

        // Build prompt
        $prompt = "Generate insights for the following GA4 metrics. Return ONLY valid JSON in this exact format:\n\n";
        $prompt .= "{\n";
        $prompt .= "  \"metrics\": {\n";
        
        foreach ($metrics_data as $metric_name => $data) {
            $prompt .= "    \"" . $metric_name . "\": {\n";
            $prompt .= "      \"description\": \"\",\n";
            $prompt .= "      \"action\": \"\",\n";
            $prompt .= "      \"impact\": \"\"\n";
            $prompt .= "    }";
            if ($metric_name !== array_key_last($metrics_data)) {
                $prompt .= ",";
            }
            $prompt .= "\n";
        }
        
        $prompt .= "  }\n";
        $prompt .= "}\n\n";
        $prompt .= "METRIC DATA:\n\n";
        
        foreach ($metrics_data as $metric_name => $data) {
            $label = $data['label'] ?? $this->get_metric_label($metric_name);
            $current_raw = $data['current_value'] ?? $data['current'] ?? 0;
            $previous_raw = $data['previous_value'] ?? $data['previous'] ?? null;
            $change = $data['percentage_change'] ?? $data['change'] ?? null;
            
            $current_formatted = $this->format_metric_value($metric_name, $current_raw);
            $previous_formatted = $previous_raw !== null ? $this->format_metric_value($metric_name, $previous_raw) : null;
            
            $prompt .= "• {$label} ({$metric_name}):\n";
            $prompt .= "  Current: {$current_formatted}\n";
            if ($previous_formatted !== null) {
                $prompt .= "  Previous: {$previous_formatted}\n";
            }
            if ($change !== null) {
                $change_sign = $change > 0 ? "+" : "";
                $prompt .= "  Change: {$change_sign}" . number_format($change, 2) . "%\n";
            }
            $prompt .= "\n";
        }
        
        $prompt .= "INSTRUCTIONS:\n";
        $prompt .= "- Fill in description, action, and impact for each metric\n";
        $prompt .= "- Each field (description, action, impact) should be around 300 characters each\n";
        $prompt .= "- Use the actual numbers from the metric data above\n";
        $prompt .= "- Be specific and actionable (avoid generic advice)\n";
        $prompt .= "- Return ONLY the JSON object, no additional text\n";

        // Get system prompt
        $property_id = ga4_get_option('ga4_insights_property_id');
        $website_type = 'unknown';
        $business_goal = 'engagement';
        if (!empty($property_id)) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'ga4_insights_auth_details';
            $clean_property_id = str_replace('properties/', '', $property_id);
            $result = $wpdb->get_var($wpdb->prepare(
                "SELECT website_type FROM {$table_name} WHERE property_id = %s OR property_id = %s LIMIT 1",
                $property_id,
                $clean_property_id
            ));
            if ($result) {
                $website_type = $result;
            }
        }
        
        $business_goals = [
            'e-commerce' => 'sales',
            'educational' => 'engagement',
            'blog' => 'engagement',
            'news' => 'engagement',
            'corporate' => 'lead generation',
            'portfolio' => 'engagement',
            'forum' => 'engagement',
            'wiki' => 'engagement',
            'social' => 'engagement',
            'unknown' => 'engagement'
        ];
        $business_goal = $business_goals[$website_type] ?? 'engagement';
        $website_type_display = ucfirst(str_replace('-', ' ', $website_type));
        if ($website_type === 'e-commerce') {
            $website_type_display = 'E-commerce';
        } elseif ($website_type === 'unknown') {
            $website_type_display = 'General website';
        }
        
        $system_prompt = "You are a GA4 analytics expert providing concise, actionable insights for individual metric cards.

CONTEXT:
- Website type: {$website_type_display}
- Business goal: {$business_goal}

YOUR TASK:
Generate insights for each metric in the exact JSON format provided. Focus on:
1. What the current value and change percentage mean
2. What specific action should be taken
3. What impact that action will have

OUTPUT FORMAT (CRITICAL - Follow exactly):
{
  \"metric_name\": {
    \"description\": \"Brief analysis (around 200 chars) with specific numbers and what they indicate\",
    \"action\": \"Concrete, actionable recommendation (around 200 chars)\",
    \"impact\": \"Expected business impact (around 200 chars)\"
  }
}

REQUIREMENTS:
- description: Include the current value, change percentage, and what it means for the {$business_goal} goal (around 300 characters)
- action: Be specific and actionable (e.g., \"Add exit-intent popup on blog posts\" not \"improve engagement\") (around 300 characters)
- impact: Explain measurable outcomes (e.g., \"Expected 15-20% increase in time on page\") (around 300 characters)
- Use numbers from the metric data provided
- Keep language clear and direct
- Each field (description, action, impact) should be around 300 characters each

AVOID:
- Generic statements like \"improve user experience\" or \"increase engagement\" without specifics
- Vague recommendations
- Repeating the same insight across metrics

Return ONLY valid JSON. No additional text, explanations, or formatting outside the JSON structure.";

        $messages = [
            ['role' => 'system', 'content' => $system_prompt],
            ['role' => 'user', 'content' => $prompt]
        ];

        $request_data = [
            'model' => 'gpt-4',
            'messages' => $messages,
            'max_tokens' => 3000,
            'temperature' => 0.7,
        ];

        return [
            'request_data' => $request_data,
            'metrics_data' => $metrics_data,
            'metric_count' => count($metrics_data)
        ];
    }

    /**
     * Generate Analytics Overview and Batch Metric Insights in parallel using curl_multi
     * 
     * This method uses curl_multi to execute both OpenAI requests simultaneously,
     * achieving true parallel execution for improved performance.
     * 
     * @param array $ga4_data The GA4 analytics data for Analytics Overview
     * @param array $batch_metrics_data The metrics data for batch insights
     * @param string $user_email User email for Analytics Overview
     * @param string $property_name Property name for Analytics Overview
     * @param string $process_type Process type for Analytics Overview
     * @param mixed $admin_notified Admin notification flag for batch request
     * @return array Array with 'analytics_overview' and 'batch_insights' keys
     */
    public function generate_parallel_insights($ga4_data, $batch_metrics_data, $user_email = '', $property_name = '', $process_type = 'frontend_generation', &$admin_notified = null) {
        error_log('');
        error_log('╔═══════════════════════════════════════════════════════════════════════════════╗');
        error_log('║              PARALLEL OPENAI REQUESTS - EXECUTION WRAPPER                     ║');
        error_log('╚═══════════════════════════════════════════════════════════════════════════════╝');
        error_log('═══════════════════════════════════════════════════════════════════════════════');
        error_log('Starting Parallel OpenAI Requests');
        error_log('Timestamp: ' . current_time('mysql'));
        error_log('Request Type: Parallel Execution (Analytics Overview + Batch Metrics)');
        error_log('Execution Mode: TRUE PARALLEL (using curl_multi)');
        error_log('Note: Both requests will execute simultaneously');
        error_log('═══════════════════════════════════════════════════════════════════════════════');
        error_log('');
        
        $results = [
            'analytics_overview' => null,
            'batch_insights' => null
        ];
        
        // Prepare both requests first
        $analytics_overview_ready = !empty($ga4_data);
        $batch_metrics_ready = !empty($batch_metrics_data);
        
        if (!$analytics_overview_ready && !$batch_metrics_ready) {
            error_log('GA4 Insights - No data available for parallel requests');
            return $results;
        }

        // Prepare request data for both
        $request1_data = null;
        $request2_data = null;

        if ($analytics_overview_ready) {
            error_log('═══════════════════════════════════════════════════════════════════════════════');
            error_log('PREPARING REQUEST #1: Analytics Overview');
            error_log('═══════════════════════════════════════════════════════════════════════════════');
            $request1_data = $this->prepare_analytics_overview_request($ga4_data, $user_email, $property_name, $process_type);
            if (is_wp_error($request1_data)) {
                error_log('GA4 Insights - Failed to prepare Analytics Overview request: ' . $request1_data->get_error_message());
                $results['analytics_overview'] = $request1_data;
            } else {
                error_log('GA4 Insights - Request #1 (Analytics Overview) prepared successfully');
            }
        }

        if ($batch_metrics_ready) {
            error_log('═══════════════════════════════════════════════════════════════════════════════');
            error_log('PREPARING REQUEST #2: Batch Metric Insights');
            error_log('═══════════════════════════════════════════════════════════════════════════════');
            $request2_data = $this->prepare_batch_metrics_request($batch_metrics_data);
            if (is_wp_error($request2_data)) {
                error_log('GA4 Insights - Failed to prepare Batch Metrics request: ' . $request2_data->get_error_message());
                $results['batch_insights'] = $request2_data;
            } else {
                error_log('GA4 Insights - Request #2 (Batch Metrics) prepared successfully');
            }
        }

        // Execute both requests in parallel using curl_multi
        if (($request1_data && !is_wp_error($request1_data)) || ($request2_data && !is_wp_error($request2_data))) {
            error_log('═══════════════════════════════════════════════════════════════════════════════');
            error_log('EXECUTING BOTH REQUESTS IN PARALLEL (curl_multi)');
            error_log('═══════════════════════════════════════════════════════════════════════════════');
            
            $multi_handle = curl_multi_init();
            $curl_handles = [];
            $request_map = []; // Map curl handles to request types

            // Setup Request #1 (Analytics Overview)
            if ($request1_data && !is_wp_error($request1_data)) {
                error_log('═══════════════════════════════════════════════════════════════════════════════');
                error_log('SETTING UP REQUEST #1: Analytics Overview for parallel execution');
                error_log('═══════════════════════════════════════════════════════════════════════════════');
                error_log('Endpoint: ' . $this->api_endpoint);
                error_log('Model: ' . $request1_data['request_data']['model']);
                error_log('Max Completion Tokens: ' . $request1_data['request_data']['max_completion_tokens']);
                error_log('Reasoning Effort: ' . $request1_data['request_data']['reasoning_effort']);
                error_log('Verbosity: ' . $request1_data['request_data']['verbosity']);
                
                $ch1 = curl_init($this->api_endpoint);
                curl_setopt_array($ch1, [
                    CURLOPT_POST => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => [
                        'Authorization: Bearer ' . $this->api_key,
                        'Content-Type: application/json',
                    ],
                    CURLOPT_POSTFIELDS => json_encode($request1_data['request_data']),
                    CURLOPT_TIMEOUT => 120,
                    CURLOPT_SSL_VERIFYPEER => true,
                ]);
                curl_multi_add_handle($multi_handle, $ch1);
                $curl_handles['analytics_overview'] = $ch1;
                $request_map[(int)$ch1] = [
                    'type' => 'analytics_overview',
                    'data' => $request1_data
                ];
                error_log('GA4 Insights - ✅ Request #1 (Analytics Overview) added to curl_multi');
                error_log('GA4 Insights - Request #1 will execute in parallel with Request #2');
                error_log('');
            }

            // Setup Request #2 (Batch Metrics)
            if ($request2_data && !is_wp_error($request2_data)) {
                error_log('═══════════════════════════════════════════════════════════════════════════════');
                error_log('SETTING UP REQUEST #2: Batch Metrics for parallel execution');
                error_log('═══════════════════════════════════════════════════════════════════════════════');
                error_log('Endpoint: ' . $this->api_endpoint);
                error_log('Model: ' . $request2_data['request_data']['model']);
                error_log('Max Tokens: ' . $request2_data['request_data']['max_tokens']);
                error_log('Temperature: ' . $request2_data['request_data']['temperature']);
                error_log('Metrics Count: ' . $request2_data['metric_count']);
                
                $ch2 = curl_init($this->api_endpoint);
                // Increased timeout for batch metrics (free + paid metrics can take longer)
                // Increased to 180 seconds to handle batch requests with all metrics
                $batch_timeout = apply_filters('ga4_insights_openai_batch_timeout', 180, $request2_data['metric_count']);
                curl_setopt_array($ch2, [
                    CURLOPT_POST => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => [
                        'Authorization: Bearer ' . $this->api_key,
                        'Content-Type: application/json',
                    ],
                    CURLOPT_POSTFIELDS => json_encode($request2_data['request_data']),
                    CURLOPT_TIMEOUT => $batch_timeout,
                    CURLOPT_CONNECTTIMEOUT => 10, // Connection timeout separate from total timeout
                    CURLOPT_SSL_VERIFYPEER => true,
                ]);
                curl_multi_add_handle($multi_handle, $ch2);
                $curl_handles['batch_metrics'] = $ch2;
                $request_map[(int)$ch2] = [
                    'type' => 'batch_metrics',
                    'data' => $request2_data
                ];
                error_log('GA4 Insights - ✅ Request #2 (Batch Metrics) added to curl_multi');
                error_log('GA4 Insights - Request #2 will execute in parallel with Request #1');
                error_log('');
            }

            // Execute all requests in parallel
            error_log('');
            error_log('═══════════════════════════════════════════════════════════════════════════════');
            error_log('🚀 STARTING PARALLEL EXECUTION - Both requests sent simultaneously');
            error_log('═══════════════════════════════════════════════════════════════════════════════');
            error_log('Both HTTP requests are now executing in parallel using curl_multi');
            error_log('They will complete independently and responses will be processed as they arrive');
            error_log('═══════════════════════════════════════════════════════════════════════════════');
            error_log('');
            
            $parallel_start_time = microtime(true);
            $running = null;
            $max_iterations = 1000; // Safety limit to prevent infinite loops
            $iteration = 0;
            
            do {
                $mrc = curl_multi_exec($multi_handle, $running);
                if ($mrc === CURLM_CALL_MULTI_PERFORM) {
                    continue; // Need to call again immediately
                }
                
                // Check for errors in curl_multi
                if ($mrc !== CURLM_OK) {
                    error_log("GA4 Insights - curl_multi_exec error: {$mrc}");
                    break;
                }
                
                // Wait for activity with timeout
                $select_result = curl_multi_select($multi_handle, 0.1);
                if ($select_result === -1) {
                    usleep(100000); // 100ms sleep if select failed
                }
                
                $iteration++;
                if ($iteration > $max_iterations) {
                    error_log('GA4 Insights - WARNING: curl_multi loop exceeded max iterations');
                    break;
                }
            } while ($running > 0);
            
            $parallel_end_time = microtime(true);
            $parallel_duration = round($parallel_end_time - $parallel_start_time, 2);
            error_log('');
            error_log('═══════════════════════════════════════════════════════════════════════════════');
            error_log('✅ PARALLEL EXECUTION COMPLETED');
            error_log('═══════════════════════════════════════════════════════════════════════════════');
            error_log('Total parallel execution time: ' . $parallel_duration . ' seconds');
            error_log('(This is the time for BOTH requests to complete, not sequential)');
            error_log('═══════════════════════════════════════════════════════════════════════════════');
            error_log('');

            // Process responses as they complete
            foreach ($curl_handles as $request_type => $ch) {
                $info = curl_getinfo($ch);
                $response_body = curl_multi_getcontent($ch);
                $http_code = $info['http_code'];
                $request_info = $request_map[(int)$ch];
                $total_time = $info['total_time'] ?? 0;

                if ($request_info['type'] === 'analytics_overview') {
                    error_log('═══════════════════════════════════════════════════════════════════════════════');
                    error_log('REQUEST #1 (Analytics Overview) - Response received');
                    error_log('═══════════════════════════════════════════════════════════════════════════════');
                    error_log('HTTP Status: ' . $http_code);
                    error_log('Total Time: ' . round($total_time, 2) . ' seconds');
                } elseif ($request_info['type'] === 'batch_metrics') {
                    error_log('═══════════════════════════════════════════════════════════════════════════════');
                    error_log('REQUEST #2 (Batch Metrics) - Response received');
                    error_log('═══════════════════════════════════════════════════════════════════════════════');
                    error_log('HTTP Status: ' . $http_code);
                    error_log('Total Time: ' . round($total_time, 2) . ' seconds');
                }

                if ($http_code === 200 && !empty($response_body)) {
                    $body = json_decode($response_body, true);
                    
                    if ($request_info['type'] === 'analytics_overview') {
                        error_log('═══════════════════════════════════════════════════════════════════════════════');
                        error_log('REQUEST #1 (Analytics Overview) - Processing response');
                        error_log('═══════════════════════════════════════════════════════════════════════════════');
                        $results['analytics_overview'] = $this->process_analytics_overview_response(
                            $body,
                            $request_info['data']['user_email'],
                            $request_info['data']['property_name'],
                            $request_info['data']['process_type'],
                            $request_info['data']['analytics_data']
                        );
                    } elseif ($request_info['type'] === 'batch_metrics') {
                        error_log('═══════════════════════════════════════════════════════════════════════════════');
                        error_log('REQUEST #2 (Batch Metrics) - Processing response');
                        error_log('═══════════════════════════════════════════════════════════════════════════════');
                        $results['batch_insights'] = $this->process_batch_metrics_response(
                            $body,
                            $request_info['data']['metrics_data'],
                            $admin_notified
                        );
                    }
                } else {
                    // Enhanced error detection for curl_multi
                    $curl_error = curl_error($ch);
                    $curl_errno = curl_errno($ch);
                    $error_msg = '';
                    
                    if ($curl_errno) {
                        $error_msg = "cURL Error {$curl_errno}: {$curl_error}";
                    } elseif ($http_code === 0) {
                        $error_msg = "Request timeout or connection failed (HTTP 0)";
                        if ($total_time >= 59) {
                            $error_msg .= " - Timeout after {$total_time} seconds";
                        }
                    } else {
                        $error_msg = "HTTP {$http_code}";
                    }
                    
                    error_log('═══════════════════════════════════════════════════════════════════════════════');
                    error_log("REQUEST #" . ($request_info['type'] === 'analytics_overview' ? '1' : '2') . " ({$request_info['type']}) - ERROR");
                    error_log('═══════════════════════════════════════════════════════════════════════════════');
                    error_log("Error: {$error_msg}");
                    error_log("HTTP Status Code: {$http_code}");
                    error_log("Total Time: {$total_time} seconds");
                    if ($curl_errno) {
                        error_log("cURL Error Number: {$curl_errno}");
                        error_log("cURL Error Message: {$curl_error}");
                    }
                    if (!empty($response_body)) {
                        error_log("Response body (first 500 chars): " . substr($response_body, 0, 500));
                    } else {
                        error_log("Response body: EMPTY (likely timeout or connection failure)");
                    }
                    error_log('═══════════════════════════════════════════════════════════════════════════════');
                    
                    $error = new \WP_Error('http_error', $error_msg);
                    if ($request_info['type'] === 'analytics_overview') {
                        $results['analytics_overview'] = $error;
                    } else {
                        $results['batch_insights'] = $error;
                    }
                }

                curl_multi_remove_handle($multi_handle, $ch);
                curl_close($ch);
            }

            curl_multi_close($multi_handle);
            error_log('═══════════════════════════════════════════════════════════════════════════════');
            error_log('Both parallel requests completed');
            error_log('═══════════════════════════════════════════════════════════════════════════════');
        }

        // If parallel execution failed, fall back to sequential
        if (($analytics_overview_ready && !$results['analytics_overview']) || 
            ($batch_metrics_ready && !$results['batch_insights'])) {
            error_log('GA4 Insights - Falling back to sequential execution for failed requests');
            
            if ($analytics_overview_ready && !$results['analytics_overview']) {
                error_log('GA4 Insights - Executing Analytics Overview sequentially');
                $results['analytics_overview'] = $this->generate_specific_insights(
                    $ga4_data,
                    $user_email,
                    $property_name,
                    $process_type
                );
            }
            
            if ($batch_metrics_ready && !$results['batch_insights']) {
                error_log('GA4 Insights - Executing Batch Metrics sequentially');
                $results['batch_insights'] = $this->generate_batch_metric_insights($batch_metrics_data, $admin_notified);
            }
        }
        
        error_log('╔═══════════════════════════════════════════════════════════════════════════════╗');
        error_log('║              PARALLEL REQUESTS - FINAL SUMMARY                                ║');
        error_log('╚═══════════════════════════════════════════════════════════════════════════════╝');
        error_log('═══════════════════════════════════════════════════════════════════════════════');
        error_log('Parallel OpenAI Requests Execution Completed');
        error_log('═══════════════════════════════════════════════════════════════════════════════');
        error_log('REQUEST #1 (Analytics Overview): ' . ($results['analytics_overview'] && !is_wp_error($results['analytics_overview']) ? '✅ Success' : '❌ Failed/Fallback'));
        error_log('REQUEST #2 (Batch Metrics): ' . ($results['batch_insights'] && !is_wp_error($results['batch_insights']) ? '✅ Success' : '❌ Failed/Fallback'));
        error_log('═══════════════════════════════════════════════════════════════════════════════');
        error_log('');
        
        return $results;
    }

    /**
     * Process Analytics Overview response
     */
    private function process_analytics_overview_response($body, $user_email, $property_name, $process_type, $analytics_data) {
        if (empty($body) || !isset($body['choices'][0]['message'])) {
            error_log('[REQUEST #1 - ANALYTICS OVERVIEW] Invalid response structure');
            return new \WP_Error('invalid_response', 'Invalid response from OpenAI API');
        }

        // Log response details
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('[REQUEST #1 - ANALYTICS OVERVIEW] HTTP Response Details');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('Timestamp: ' . current_time('mysql'));
        error_log('Response Status Code: 200');
        if (isset($body['usage'])) {
            error_log('Token Usage:');
            error_log('  Prompt Tokens: ' . ($body['usage']['prompt_tokens'] ?? 'N/A'));
            error_log('  Completion Tokens: ' . ($body['usage']['completion_tokens'] ?? 'N/A'));
            error_log('  Total Tokens: ' . ($body['usage']['total_tokens'] ?? 'N/A'));
        }

        // Parse and format the response
        if (isset($body['choices'][0]['message']['content'])) {
            $content = $body['choices'][0]['message']['content'];
            $content_length = strlen($content);
            error_log('───────────────────────────────────────────────────────────────────────────────────');
            error_log('[REQUEST #1 - ANALYTICS OVERVIEW] Content Processing:');
            error_log('───────────────────────────────────────────────────────────────────────────────────');
            error_log('Generated Content Length: ' . $content_length . ' characters');
            
            if ($content_length === 0) {
                error_log('⚠️ CRITICAL: Content is EMPTY (length: 0)');
                return new \WP_Error('empty_content', 'OpenAI returned empty content');
            }

            error_log('Generated Content Preview (First 200 chars):');
            error_log(substr($content, 0, 200) . '...');
            
            if (preg_match_all('/\d+\.\s+([^\n]+(?:\n(?!\d+\.)[^\n]+)*)/', $content, $matches)) {
                $overview_insights = array_map('trim', $matches[1]);
                $overview_insights = array_slice(array_filter($overview_insights), 0, 5);
                
                if (count($overview_insights) >= 1) {
                    error_log('GA4 Insights - Successfully parsed ' . count($overview_insights) . ' insights from OpenAI response');
                    return [
                        'overview' => $overview_insights,
                        'metrics' => [],
                        'choices' => $body['choices'],
                        'usage' => $body['usage'] ?? null
                    ];
                } else {
                    error_log('GA4 Insights - Warning: Could not extract numbered insights from response');
                }
            } else {
                error_log('GA4 Insights - Warning: Response content does not match numbered insights format');
            }
        }

        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('[REQUEST #1 - ANALYTICS OVERVIEW] Request Completed');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('╔═══════════════════════════════════════════════════════════════════════════════╗');
        error_log('║              END OF ANALYTICS OVERVIEW REQUEST (REQUEST #1)                   ║');
        error_log('╚═══════════════════════════════════════════════════════════════════════════════╝');
        error_log('');

        return $body;
    }

    /**
     * Process Batch Metrics response
     */
    private function process_batch_metrics_response($body, $metrics_data, &$admin_notified) {
        if (empty($body) || !isset($body['choices'][0]['message']['content'])) {
            error_log('[REQUEST #2 - BATCH METRICS] Invalid response structure');
            return new \WP_Error('invalid_response', 'Invalid response from OpenAI API');
        }

        // Log response details
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('[REQUEST #2 - BATCH METRICS] HTTP Response Details');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('Timestamp: ' . current_time('mysql'));
        error_log('Response Status Code: 200');
        if (isset($body['usage'])) {
            error_log('Token Usage:');
            error_log('  Prompt Tokens: ' . ($body['usage']['prompt_tokens'] ?? 'N/A'));
            error_log('  Completion Tokens: ' . ($body['usage']['completion_tokens'] ?? 'N/A'));
            error_log('  Total Tokens: ' . ($body['usage']['total_tokens'] ?? 'N/A'));
        }

        $content = $body['choices'][0]['message']['content'];
        $content_length = strlen($content);
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('[REQUEST #2 - BATCH METRICS] Generated Content Details:');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('Content Length: ' . $content_length . ' characters');
        
        if ($content_length > 0) {
            error_log('Content Preview (First 500 chars):');
            error_log(substr($content, 0, 500) . (strlen($content) > 500 ? '...' : ''));
        } else {
            error_log('⚠️ WARNING: Content exists but is EMPTY (length: 0)');
        }

        $insights = json_decode($content, true);
        
        if (json_last_error() !== JSON_ERROR_NONE || !isset($insights['metrics'])) {
            error_log('GA4 Insights - Invalid batch response format. JSON Error: ' . json_last_error_msg());
            error_log('Content: ' . substr($content, 0, 1000));
            return new \WP_Error('invalid_format', 'Invalid response format from OpenAI for batch insights');
        }

        $valid_insights = [];
        foreach ($insights['metrics'] as $metric_name => $insight) {
            if (isset($insight['description']) && isset($insight['action']) && isset($insight['impact'])) {
                $valid_insights[$metric_name] = $insight;
            } else {
                error_log('GA4 Insights - Warning: Invalid insight structure for metric: ' . $metric_name);
            }
        }

        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('[REQUEST #2 - BATCH METRICS] Request Completed Successfully');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('Metrics Requested: ' . count($metrics_data));
        error_log('Metrics Received: ' . count($insights['metrics']));
        error_log('Valid Insights: ' . count($valid_insights));
        error_log('╔═══════════════════════════════════════════════════════════════════════════════╗');
        error_log('║           END OF BATCH METRICS REQUEST (REQUEST #2)                            ║');
        error_log('╚═══════════════════════════════════════════════════════════════════════════════╝');
        error_log('');

        return $valid_insights;
    }

    /**
     * Make a batch API request to OpenAI using GPT-4
     * 
     * @param array $messages The messages to send to the API
     * @param int $metric_count Number of metrics being processed
     * @param mixed $admin_notified Admin notification flag
     * @return array|WP_Error Response data or error
     */
    private function make_batch_api_request($messages, $metric_count, &$admin_notified = null) {
        if (empty($this->api_key)) {
            $error = new \WP_Error('no_api_key', 'OpenAI API key is not configured');
            if ($admin_notified !== null && !$admin_notified) {
                $this->send_failure_notification('', '', 'API Key Missing', $error->get_error_message(), 'frontend_generation', '', $admin_notified);
            } else if ($admin_notified === null) {
                $this->send_failure_notification('', '', 'API Key Missing', $error->get_error_message(), 'frontend_generation');
            }
            return $error;
        }

        // Use GPT-4 for batch requests (more cost-effective than GPT-5)
        $request_data = [
            'model' => 'gpt-4', // Using GPT-4 for batch metric requests
            'messages' => $messages,
            'max_tokens' => 3000, // Increased for multiple metrics (approximately 200 tokens per metric)
            'temperature' => 0.7,
        ];

        // Enhanced debug logging for batch request
        $request_timestamp = current_time('mysql');
        $request_id = uniqid('batch_req_', true);
        
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('[REQUEST #2 - BATCH METRICS] HTTP Request Details');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('Timestamp: ' . $request_timestamp);
        error_log('Request ID: ' . $request_id);
        error_log('Request Type: Batch Metric Request (All ' . $metric_count . ' metrics)');
        error_log('Endpoint: ' . $this->api_endpoint);
        error_log('Model: gpt-4');
        error_log('Max Tokens: ' . $request_data['max_tokens']);
        error_log('Temperature: ' . $request_data['temperature']);
        error_log('Session Key (partial): ' . ($this->session_key ? substr($this->session_key, 0, 8) . '...' : 'none'));
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('[REQUEST #2 - BATCH METRICS] System Prompt:');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log(isset($messages[0]['content']) ? $messages[0]['content'] : 'N/A');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('[REQUEST #2 - BATCH METRICS] User Prompt (First 1000 chars):');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log(isset($messages[1]['content']) ? substr($messages[1]['content'], 0, 1000) . '...' : 'N/A');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('[REQUEST #2 - BATCH METRICS] Full Request Payload (JSON):');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log(json_encode($request_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        error_log('═══════════════════════════════════════════════════════════════════════════════');
        
        // Store request ID for response correlation
        $this->last_request_id = $request_id;

        // Extended timeout for batch requests (more metrics = more processing time)
        // Increased to 180 seconds to handle batch requests with free + paid metrics
        $timeout = apply_filters('ga4_insights_openai_batch_timeout', 180, $metric_count);
        
        $response = wp_remote_post($this->api_endpoint, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode($request_data),
            'timeout' => $timeout,
        ]);

        if (is_wp_error($response)) {
            $error_timestamp = current_time('mysql');
            error_log('===========================================');
            error_log('GA4 Insights - OpenAI Batch API Request Error');
            error_log('===========================================');
            error_log('Timestamp: ' . $error_timestamp);
            error_log('Request ID: ' . $request_id);
            error_log('Error Code: ' . $response->get_error_code());
            error_log('Error Message: ' . $response->get_error_message());
            error_log('Request Type: Batch Metric Request (' . $metric_count . ' metrics)');
            error_log('Endpoint: ' . $this->api_endpoint);
            error_log('Model: gpt-4');
            error_log('===========================================');
            
            if ($admin_notified !== null && !$admin_notified) {
                $this->send_failure_notification('', '', 'Batch API Request Failed', $response->get_error_message(), 'frontend_generation', '', $admin_notified);
            } else if ($admin_notified === null) {
                $this->send_failure_notification('', '', 'Batch API Request Failed', $response->get_error_message(), 'frontend_generation');
            }
            return $response;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        $response_timestamp = current_time('mysql');
        $response_code = wp_remote_retrieve_response_code($response);
        $response_headers = wp_remote_retrieve_headers($response)->getAll();
        $raw_response_body = wp_remote_retrieve_body($response);
        
        // Enhanced debug logging for batch response
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('[REQUEST #2 - BATCH METRICS] HTTP Response Details');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('Timestamp: ' . $response_timestamp);
        error_log('Request ID: ' . $request_id);
        error_log('Response Status Code: ' . $response_code);
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('[REQUEST #2 - BATCH METRICS] Response Headers:');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log(json_encode($response_headers, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('[REQUEST #2 - BATCH METRICS] Raw Response Body:');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log($raw_response_body);
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log('[REQUEST #2 - BATCH METRICS] Parsed Response (JSON):');
        error_log('───────────────────────────────────────────────────────────────────────────────────');
        error_log(json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        
        // Extract and log key response data
        if (isset($body['choices'][0]['message']['content'])) {
            $content = $body['choices'][0]['message']['content'];
            error_log('───────────────────────────────────────────────────────────────────────────────────');
            error_log('[REQUEST #2 - BATCH METRICS] Generated Content (First 1000 chars):');
            error_log('───────────────────────────────────────────────────────────────────────────────────');
            error_log(substr($content, 0, 1000) . (strlen($content) > 1000 ? '...' : ''));
        }
        
        if (isset($body['usage'])) {
            error_log('───────────────────────────────────────────────────────────────────────────────────');
            error_log('[REQUEST #2 - BATCH METRICS] Token Usage:');
            error_log('───────────────────────────────────────────────────────────────────────────────────');
            error_log('  Prompt Tokens: ' . ($body['usage']['prompt_tokens'] ?? 'N/A'));
            error_log('  Completion Tokens: ' . ($body['usage']['completion_tokens'] ?? 'N/A'));
            error_log('  Total Tokens: ' . ($body['usage']['total_tokens'] ?? 'N/A'));
        }
        
        error_log('═══════════════════════════════════════════════════════════════════════════════');
        
        if (empty($body) || !isset($body['choices'][0]['message'])) {
            $invalid_response_timestamp = current_time('mysql');
            error_log('===========================================');
            error_log('GA4 Insights - OpenAI Batch API Invalid Response');
            error_log('===========================================');
            error_log('Timestamp: ' . $invalid_response_timestamp);
            error_log('Request ID: ' . $request_id);
            error_log('Response Status Code: ' . $response_code);
            error_log('Raw Response Body: ' . $raw_response_body);
            error_log('Parsed Body: ' . json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            error_log('Error: Response structure is invalid or missing required fields');
            error_log('===========================================');
            
            $error = new \WP_Error('invalid_response', 'Invalid response from OpenAI API for batch request');
            if ($admin_notified !== null && !$admin_notified) {
                $this->send_failure_notification('', '', 'Invalid Batch API Response', $error->get_error_message(), 'frontend_generation', '', $admin_notified);
            } else if ($admin_notified === null) {
                $this->send_failure_notification('', '', 'Invalid Batch API Response', $error->get_error_message(), 'frontend_generation');
            }
            return $error;
        }

        return $body;
    }

    /**
     * Generate single metric insight
     */
    public function generate_single_metric_insight($metric_name, $current_value, $previous_value = null, $percentage_change = null, &$admin_notified = null) {
        try {
            // Filter out zero-value metrics - don't generate insights for metrics with zero values
            // Extract numeric value properly (handles formatted strings like "117,557", "0.00%", etc.)
            $numeric_value = null;
            
            if (is_numeric($current_value)) {
                // Already numeric
                $numeric_value = floatval($current_value);
            } elseif (is_string($current_value)) {
                // Try to extract numeric value from formatted string
                // Remove commas, spaces, and percentage signs first
                $cleaned = str_replace([',', ' ', '%', '$'], '', $current_value);
                
                // Handle duration format (e.g., "2:06" = 126 seconds)
                if (preg_match('/^(\d+):(\d+)$/', $cleaned, $matches)) {
                    $numeric_value = (floatval($matches[1]) * 60) + floatval($matches[2]);
                } elseif (preg_match('/^[\d.]+$/', $cleaned)) {
                    // Pure numeric string
                    $numeric_value = floatval($cleaned);
                } elseif (preg_match('/[\d.]+/', $cleaned, $matches)) {
                    // Extract first numeric sequence
                    $numeric_value = floatval($matches[0]);
                }
            }
            
            // Only skip if we successfully extracted a value AND it's zero
            // If extraction failed (null), proceed anyway (might be a valid metric)
            if ($numeric_value !== null && abs($numeric_value) <= 0.0001) {
                error_log(sprintf(
                    'GA4 Insights - Skipping single metric insight for zero-value metric: %s (value: %s, extracted: %s)',
                    $metric_name,
                    $current_value,
                    $numeric_value
                ));
                // Return fallback content instead of WP_Error so it still displays
                return $this->get_metric_specific_fallback(
                    $metric_name,
                    is_string($current_value) ? $current_value : $this->format_metric_value($metric_name, $current_value),
                    $previous_value,
                    $percentage_change
                );
            }

            // Check if API key is configured first
            if (empty($this->api_key)) {
                error_log('GA4 Insights - OpenAI API key not configured, using fallback for metric: ' . $metric_name);
                return $this->get_metric_specific_fallback(
                    $metric_name,
                    is_string($current_value) ? $current_value : $this->format_metric_value($metric_name, $current_value),
                    $previous_value,
                    $percentage_change
                );
            }

            // Try to get stored insights first
            $property_id = ga4_get_option('ga4_insights_property_id');
            if (empty($property_id)) {
                error_log('GA4 Insights - No property ID configured');
            } else {
                $stored_insights = $this->get_stored_insights($property_id);
                if ($stored_insights && isset($stored_insights['metrics'][$metric_name])) {
                    error_log('GA4 Insights - Using stored insight for metric: ' . $metric_name);
                    return $stored_insights['metrics'][$metric_name];
                }
            }

            // If no stored insights, generate new one
            if (!empty($this->api_key)) {
                $label = $this->get_metric_label($metric_name);
                $formatted_current = $this->format_metric_value($metric_name, $current_value);
                $formatted_previous = $previous_value ? $this->format_metric_value($metric_name, $previous_value) : null;

                // Build comprehensive prompt for single metric (similar to batch but focused)
                $user_prompt = "Analyze the following Google Analytics 4 metric and provide insights in this exact JSON format:\n\n";
                $user_prompt .= "{\n";
                $user_prompt .= "  \"description\": \"current state and trend analysis\",\n";
                $user_prompt .= "  \"action\": \"recommended action\",\n";
                $user_prompt .= "  \"impact\": \"expected impact\"\n";
                $user_prompt .= "}\n\n";
                $user_prompt .= "For this metric, provide:\n";
                $user_prompt .= "- description: Current state and trend analysis (around 300 characters). Include specific numbers, percentages, and what they indicate about performance. Provide detailed analysis with context.\n";
                $user_prompt .= "- action: Specific recommended action based on the metric's performance (around 300 characters). Be concrete and actionable. Avoid generic statements. Provide step-by-step guidance where applicable.\n";
                $user_prompt .= "- impact: Expected impact of the recommended action (around 300 characters). Explain the business value and expected outcomes. Include quantifiable benefits and timeline expectations.\n\n";
                $user_prompt .= "IMPORTANT: Each field (description, action, impact) should be around 300 characters each. Provide comprehensive, detailed insights.\n\n";
                $user_prompt .= "Metric to analyze:\n\n";
                $user_prompt .= "Metric: {$label}\n";
                $user_prompt .= "Current Value: {$formatted_current}\n";
                if ($formatted_previous) {
                    $user_prompt .= "Previous Value: {$formatted_previous}\n";
                }
                if ($percentage_change !== null) {
                    $user_prompt .= "Change: " . ($percentage_change > 0 ? "+" : "") . number_format($percentage_change, 2) . "%\n";
                }
                $user_prompt .= "\n";
                $user_prompt .= "Provide specific, actionable insights. Avoid generic statements. Focus on what the numbers mean and what should be done about them.\n";

            // Get context for individual metric prompt
            $property_id = ga4_get_option('ga4_insights_property_id');
            $website_type = 'unknown';
            $business_goal = 'engagement';
            if (!empty($property_id)) {
                global $wpdb;
                $table_name = $wpdb->prefix . 'ga4_insights_auth_details';
                $clean_property_id = str_replace('properties/', '', $property_id);
                $result = $wpdb->get_var($wpdb->prepare(
                    "SELECT website_type FROM {$table_name} WHERE property_id = %s OR property_id = %s LIMIT 1",
                    $property_id,
                    $clean_property_id
                ));
                if ($result) {
                    $website_type = $result;
                }
            }
            
            $business_goals = [
                'e-commerce' => 'sales',
                'educational' => 'engagement',
                'blog' => 'engagement',
                'news' => 'engagement',
                'corporate' => 'lead generation',
                'portfolio' => 'engagement',
                'forum' => 'engagement',
                'wiki' => 'engagement',
                'social' => 'engagement',
                'unknown' => 'engagement'
            ];
            $business_goal = $business_goals[$website_type] ?? 'engagement';
            $website_type_display = ucfirst(str_replace('-', ' ', $website_type));
            if ($website_type === 'e-commerce') {
                $website_type_display = 'E-commerce';
            } elseif ($website_type === 'unknown') {
                $website_type_display = 'General website';
            }
            
            $system_prompt = "You are a senior digital analytics consultant with 15 years of experience. You're analyzing a single GA4 metric for a {$website_type_display} website with a business goal of {$business_goal}.

ANALYSIS FRAMEWORK:

1. Identify the PRIMARY story for this metric:
   - What is the most important change?
   - What does this metric indicate about user behavior?
   - How does it relate to the business goal ({$business_goal})?

2. Apply root cause thinking:
   - What could explain this metric's movement?
   - Is this a technical, content, or marketing driver?
   - What other metrics would confirm this hypothesis?

3. Assess business impact:
   - How does this metric affect the primary business goal?
   - What's the urgency vs importance?

OUTPUT REQUIREMENTS:

Provide insights in this exact JSON format:

{
  \"description\": \"Current state and trend analysis (around 300 characters). Include specific numbers, percentages, and what they indicate about performance. Connect to business goal. Provide detailed analysis with context.\",
  \"action\": \"Specific recommended action based on the metric's performance (around 300 characters). Be concrete and actionable. Avoid generic statements. Provide step-by-step guidance where applicable.\",
  \"impact\": \"Expected impact of the recommended action (around 300 characters). Explain the business value and expected outcomes. Include quantifiable benefits and timeline expectations.\"
}

IMPORTANT: Each field (description, action, impact) should be around 300 characters each. Provide comprehensive, detailed insights.

STYLE GUIDELINES:

- Use conversational, human language
- Connect insights with \"This suggests...\" or \"Combined with...\"
- Avoid generic recommendations
- Include specific numbers and percentages
- Focus on \"so what\" not just \"what\"
- Relate to the business goal ({$business_goal})

QUALITY CHECKLIST:

Before finalizing, ensure:
✓ Each field (description, action, impact) is around 300 characters each
✓ Is the description specific with actual numbers?
✓ Is the action concrete enough to act on tomorrow?
✓ Does the impact explain business value?
✓ Did I avoid generic statements?
✓ Did I explain WHY changes matter, not just WHAT changed?";

            $messages = [
                [
                    'role' => 'system',
                    'content' => $system_prompt
                ],
                [
                    'role' => 'user',
                    'content' => $user_prompt
                ]
            ];

                $response = $this->make_api_request($messages, true, $admin_notified);
                
                if (!is_wp_error($response) && isset($response['choices'][0]['message']['content'])) {
                    $content = $response['choices'][0]['message']['content'];
                    $insights = json_decode($content, true);
                    
                    if (json_last_error() === JSON_ERROR_NONE && 
                        isset($insights['description']) && 
                        isset($insights['action']) && 
                        isset($insights['impact'])) {
                        
                        // Validate around 300 characters for each field (target: 250-300 characters)
                        $desc_length = strlen($insights['description']);
                        $action_length = strlen($insights['action']);
                        $impact_length = strlen($insights['impact']);
                        
                        error_log('GA4 Insights - Individual metric insight character counts for ' . $metric_name . ':');
                        error_log('  Description: ' . $desc_length . ' characters (target: around 200)');
                        error_log('  Action: ' . $action_length . ' characters (target: around 200)');
                        error_log('  Impact: ' . $impact_length . ' characters (target: around 200)');
                        
                        // Check if any field is significantly below 300 characters (less than 250)
                        if ($desc_length < 250 || $action_length < 250 || $impact_length < 250) {
                            error_log('GA4 Insights - WARNING: Individual metric insight for ' . $metric_name . ' is below target length (around 300 characters)!');
                            error_log('GA4 Insights - OpenAI response for metric card: ' . json_encode($insights));
                            
                            // Log which fields are too short
                            if ($desc_length < 250) {
                                error_log('GA4 Insights - Description is only ' . $desc_length . ' characters (target: around 200, needs ' . (250 - $desc_length) . ' more)');
                            }
                            if ($action_length < 250) {
                                error_log('GA4 Insights - Action is only ' . $action_length . ' characters (target: around 200, needs ' . (250 - $action_length) . ' more)');
                            }
                            if ($impact_length < 250) {
                                error_log('GA4 Insights - Impact is only ' . $impact_length . ' characters (target: around 200, needs ' . (250 - $impact_length) . ' more)');
                            }
                        } else {
                            error_log('GA4 Insights - Individual metric insight for ' . $metric_name . ' meets target length (around 300 characters) ✓');
                        }
                        
                        error_log('GA4 Insights - OpenAI response for metric card: ' . json_encode($insights));
            return $insights;
                    }
                }
            }

            // Fallback to predefined content
            return $this->get_metric_specific_fallback(
                $metric_name,
                $this->format_metric_value($metric_name, $current_value),
                $previous_value,
                $percentage_change
            );
        } catch (\Exception $e) {
            error_log('GA4 Insights - Exception in generate_single_metric_insight: ' . $e->getMessage());
            if ($admin_notified !== null && !$admin_notified) {
                $this->send_failure_notification('', '', 'Metric Insight Exception', $e->getMessage(), 'frontend_generation', '', $admin_notified);
            } else if ($admin_notified === null) {
                $this->send_failure_notification('', '', 'Metric Insight Exception', $e->getMessage(), 'frontend_generation');
            }
            return $this->get_metric_specific_fallback(
                $metric_name,
                $this->format_metric_value($metric_name, $current_value),
                $previous_value,
                $percentage_change
            );
        }
    }

    /**
     * Get metric-specific fallback content
     */
    private function get_metric_specific_fallback($metric_name, $current_value, $previous_value, $percentage_change) {
        $trend = $percentage_change > 0 ? 'increased' : 'decreased';
        $change_text = $percentage_change ? sprintf(" has %s by %.1f%%", $trend, abs($percentage_change)) : '';
        
        $fallbacks = [
            'totalUsers' => [
                'description' => "Total users{$change_text}. Current users: {$current_value}.",
                'action' => "Focus on user retention strategies and analyze user acquisition channels.",
                'impact' => "Improved user engagement and growth in active user base."
            ],
            'newUsers' => [
                'description' => "New users{$change_text}. Current new users: {$current_value}.",
                'action' => "Optimize marketing channels bringing in new users and enhance onboarding experience.",
                'impact' => "Increased user acquisition and better first-time user experience."
            ],
            'sessions' => [
                'description' => "Sessions{$change_text}. Current sessions: {$current_value}.",
                'action' => "Analyze traffic sources and optimize high-performing channels.",
                'impact' => "Increased website traffic and improved session quality."
            ],
            'bounceRate' => [
                'description' => "Bounce rate{$change_text}. Current rate: {$current_value}.",
                'action' => "Improve landing page content and user experience.",
                'impact' => "Reduced bounce rate and increased page engagement."
            ],
            'averageSessionDuration' => [
                'description' => "Average session duration{$change_text}. Current duration: {$current_value}.",
                'action' => "Enhance content quality and site navigation.",
                'impact' => "Longer user sessions and improved content engagement."
            ],
            'screenPageViews' => [
                'description' => "Page views{$change_text}. Current views: {$current_value}.",
                'action' => "Create more engaging content and improve internal linking.",
                'impact' => "Increased page views and better content discovery."
            ],
            'pageviews' => [
                'description' => "Page views{$change_text}. Current views: {$current_value}.",
                'action' => "Create more engaging content and improve internal linking.",
                'impact' => "Increased page views and better content discovery."
            ],
            'conversions' => [
                'description' => "Conversions{$change_text}. Current conversions: {$current_value}.",
                'action' => "Optimize conversion funnel and call-to-actions.",
                'impact' => "Improved conversion rate and business growth."
            ],
            'transactions' => [
                'description' => "Transactions{$change_text}. Current transactions: {$current_value}.",
                'action' => "Optimize checkout process and product pages.",
                'impact' => "Increased sales and revenue growth."
            ],
            'purchaseRevenue' => [
                'description' => "Purchase revenue{$change_text}. Current revenue: {$current_value}.",
                'action' => "Focus on high-value products and optimize pricing strategy.",
                'impact' => "Revenue growth and improved average order value."
            ],
            'activeUsers' => [
                'description' => "Active users{$change_text}. Current users: {$current_value}.",
                'action' => "Enhance user engagement and retention strategies.",
                'impact' => "Increased active user base and improved engagement."
            ]
        ];

        // Default fallback if metric not found
        $default_fallback = [
            'description' => "Metric value{$change_text}. Current value: {$current_value}.",
            'action' => "Monitor this metric for trends and investigate significant changes.",
            'impact' => "Better understanding of performance patterns and areas for improvement."
        ];

        return $fallbacks[$metric_name] ?? $default_fallback;
    }

    /**
     * Calculate percentage change between two values
     */
    private function calculate_percentage_change($current, $previous) {
        if (empty($previous) || $previous == 0) {
            return null;
        }
        return (($current - $previous) / $previous) * 100;
    }

    /**
     * Send failure notification to admin emails
     *
     * @param string $user_email The user's email address (if available)
     * @param string $property_name The GA4 property name (if available)
     * @param string $failure_step The step where failure occurred
     * @param string $reason The reason for failure
     * @param string $process_type The type of process that failed
     * @param string $session_key Optional session key to retrieve user data if user_email/property_name are empty
     */
    private function send_failure_notification($user_email = '', $property_name = '', $failure_step = '', $reason = '', $process_type = 'unknown', $session_key = '', &$admin_notified = null) {
        if ($admin_notified !== null && $admin_notified) {
            error_log('GA4 Insights - [OPENAI] Deduplication: Admin notification already sent for this report run. Skipping notification.');
            return;
        }
        // Set the flag immediately to prevent race conditions
        if ($admin_notified !== null) {
            $admin_notified = true;
            error_log('GA4 Insights - [OPENAI] Deduplication: Setting admin_notified flag to true.');
        }
        // For weekly_generation or weekly_sharing, fetch from ga4_insights_subscribers_for_weekly_updates if missing
        if (($process_type === 'weekly_generation' || $process_type === 'weekly_sharing') && (empty($user_email) || empty($property_name))) {
            global $wpdb;
            // Try to get the most recent subscriber for this process (best effort)
            $row = $wpdb->get_row("SELECT user_email, property_name FROM {$wpdb->prefix}ga4_insights_subscribers_for_weekly_updates ORDER BY last_report_date DESC LIMIT 1", ARRAY_A);
            if ($row) {
                if (empty($user_email) && !empty($row['user_email'])) {
                    $user_email = $row['user_email'];
                }
                if (empty($property_name) && !empty($row['property_name'])) {
                    $property_name = $row['property_name'];
                }
            }
        }
        error_log('GA4 Insights - [OPENAI] Starting failure notification process');
        error_log('GA4 Insights - [OPENAI] Failure notification parameters:');
        error_log('GA4 Insights - [OPENAI] - user_email: ' . $user_email);
        error_log('GA4 Insights - [OPENAI] - property_name: ' . $property_name);
        error_log('GA4 Insights - [OPENAI] - failure_step: ' . $failure_step);
        error_log('GA4 Insights - [OPENAI] - reason: ' . $reason);
        error_log('GA4 Insights - [OPENAI] - process_type: ' . $process_type);
        error_log('GA4 Insights - [OPENAI] - session_key: ' . $session_key);
        try {
            // Only send notification if admin emails are configured
            $admin_emails = ga4_get_option('ga4_insights_admin_notification_emails', '');
            error_log('GA4 Insights - [OPENAI] Admin notification emails configured: ' . ($admin_emails ? $admin_emails : 'NONE'));
            if (empty($admin_emails)) {
                error_log('GA4 Insights - [OPENAI] No admin notification emails configured, skipping failure notification');
                return;
            }
            error_log('GA4 Insights - [OPENAI] Using enhanced admin notification method with session data retrieval');
            // Use the enhanced admin notification method that can retrieve data from session_key
            $result = \GA4_Insights\GA4_Insights::send_admin_notification_with_session_data(
                $user_email, 
                $property_name, 
                $failure_step, 
                $reason, 
                $process_type, 
                $session_key
            );
            if (is_wp_error($result)) {
                error_log('GA4 Insights - [OPENAI] Failed to send admin notification: ' . $result->get_error_message());
            } else {
                error_log('GA4 Insights - [OPENAI] Admin notification sent successfully for ' . $process_type . ' failure');
            }
        } catch (\Exception $e) {
            error_log('GA4 Insights - [OPENAI] Exception during failure notification: ' . $e->getMessage());
        }
    }

    /**
     * Process metrics for pattern detection
     *
     * @param array $analytics_data Current analytics data
     * @param array|null $comparison_data Comparison analytics data
     * @return array Processed metrics for pattern detection
     */
    private function process_metrics_for_pattern_detection($analytics_data, $comparison_data = null) {
        $current_metrics = array();
        $comparison_metrics = null;

        // Process current metrics
        if (isset($analytics_data['metricHeaders']) && isset($analytics_data['totals'][0]['metricValues'])) {
            foreach ($analytics_data['metricHeaders'] as $index => $header) {
                $metric_name = $header['name'];
                $total_value = floatval($analytics_data['totals'][0]['metricValues'][$index]['value']);
                
                $current_metrics[$metric_name] = array(
                    'total' => $total_value,
                    'values' => array($total_value)
                );
            }
        }

        // Process comparison metrics if available
        if ($comparison_data && isset($comparison_data['metricHeaders']) && isset($comparison_data['totals'][0]['metricValues'])) {
            $comparison_metrics = array();
            foreach ($comparison_data['metricHeaders'] as $index => $header) {
                $metric_name = $header['name'];
                $total_value = floatval($comparison_data['totals'][0]['metricValues'][$index]['value']);
                
                $comparison_metrics[$metric_name] = array(
                    'total' => $total_value,
                    'values' => array($total_value)
                );
            }
        }

        // Add derived metrics for pattern detection
        $current_metrics = $this->add_derived_metrics_for_patterns($current_metrics, $analytics_data);
        if ($comparison_metrics) {
            $comparison_metrics = $this->add_derived_metrics_for_patterns($comparison_metrics, $comparison_data);
        }

        return array(
            'current' => $current_metrics,
            'comparison' => $comparison_metrics
        );
    }

    /**
     * Add derived metrics needed for pattern detection
     *
     * @param array $metrics Base metrics
     * @param array $analytics_data Full analytics data
     * @return array Metrics with derived values
     */
    private function add_derived_metrics_for_patterns($metrics, $analytics_data) {
        // Add bounce rate if not present
        if (!isset($metrics['bounceRate']) && isset($metrics['sessions']['total']) && $metrics['sessions']['total'] > 0) {
            if (isset($metrics['engagedSessions']['total'])) {
                $engagement_rate = ($metrics['engagedSessions']['total'] / $metrics['sessions']['total']) * 100;
                $metrics['bounceRate'] = array(
                    'total' => 100 - $engagement_rate,
                    'values' => array(100 - $engagement_rate)
                );
            } else {
                $metrics['bounceRate'] = array(
                    'total' => 0,
                    'values' => array(0)
                );
            }
        }

        // Add average session duration if not present
        if (!isset($metrics['averageSessionDuration']) && isset($metrics['sessions']['total']) && $metrics['sessions']['total'] > 0) {
            if (isset($metrics['userEngagementDuration']['total'])) {
                $avg_duration = $metrics['userEngagementDuration']['total'] / $metrics['sessions']['total'];
                $metrics['averageSessionDuration'] = array(
                    'total' => $avg_duration,
                    'values' => array($avg_duration)
                );
            } else {
                $metrics['averageSessionDuration'] = array(
                    'total' => 0,
                    'values' => array(0)
                );
            }
        }

        // Add pages per session if not present
        if (!isset($metrics['screenPageViewsPerSession']) && isset($metrics['sessions']['total']) && $metrics['sessions']['total'] > 0) {
            if (isset($metrics['screenPageViews']['total'])) {
                $pages_per_session = $metrics['screenPageViews']['total'] / $metrics['sessions']['total'];
                $metrics['screenPageViewsPerSession'] = array(
                    'total' => $pages_per_session,
                    'values' => array($pages_per_session)
                );
            } else {
                $metrics['screenPageViewsPerSession'] = array(
                    'total' => 0,
                    'values' => array(0)
                );
            }
        }

        // Add average engagement time if not present
        // Note: avgEngagementTime and other paid metrics are now dynamically loaded
        // based on website_type via inject_paid_metrics() method in Report_Generator
        // No need to manually add them here

        return $metrics;
    }

    /**
     * Filter out metrics with zero values from metrics data array.
     * This ensures only metrics with actual values are sent to OpenAI for content generation.
     *
     * @param array $metrics_data Array of metrics data (can be in various formats)
     * @return array Filtered metrics data with zero values removed
     */
    private function filter_zero_value_metrics($metrics_data) {
        if (empty($metrics_data) || !is_array($metrics_data)) {
            return $metrics_data;
        }

        $filtered = array();
        
        foreach ($metrics_data as $metric_name => $metric_data) {
            $value = null;
            
            // Handle different metric data structures
            if (is_array($metric_data)) {
                // Structure: ['current_value' => X, 'previous_value' => Y, ...]
                if (isset($metric_data['current_value'])) {
                    $value = $metric_data['current_value'];
                }
                // Structure: ['total' => X, 'values' => [...]]
                elseif (isset($metric_data['total'])) {
                    $value = $metric_data['total'];
                }
                // Structure: ['current' => X, 'previous' => Y, ...]
                elseif (isset($metric_data['current'])) {
                    // For formatted values, check if it's numeric
                    $current = $metric_data['current'];
                    if (is_numeric($current)) {
                        $value = floatval($current);
                    } else {
                        // Try to extract numeric value from formatted string (e.g., "1,234" -> 1234)
                        $numeric_string = preg_replace('/[^0-9.-]/', '', $current);
                        if (!empty($numeric_string) && is_numeric($numeric_string)) {
                            $value = floatval($numeric_string);
                        }
                    }
                }
            } 
            // Handle direct numeric values
            elseif (is_numeric($metric_data)) {
                $value = floatval($metric_data);
            }
            
            // Only include metrics with non-zero values
            // Use a small threshold (0.0001) to handle floating point precision issues
            if ($value !== null && abs($value) > 0.0001) {
                $filtered[$metric_name] = $metric_data;
            } else {
                error_log(sprintf(
                    'GA4 Insights - Filtering out zero-value metric: %s (value: %s)',
                    $metric_name,
                    $value !== null ? $value : 'null'
                ));
            }
        }
        
        $removed_count = count($metrics_data) - count($filtered);
        if ($removed_count > 0) {
            error_log(sprintf(
                'GA4 Insights - Filtered %d zero-value metric(s) from %d total metrics. Remaining: %d',
                $removed_count,
                count($metrics_data),
                count($filtered)
            ));
        }
        
        return $filtered;
    }
} 