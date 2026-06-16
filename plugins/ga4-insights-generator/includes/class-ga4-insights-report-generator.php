<?php
/**
 * Handle report generation and storage.
 *
 * @since      1.0.0
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

namespace GA4_Insights;

use GA4_Insights\OpenAI;

class Report_Generator {
    private $access_token;
    private $ga4_data;
    private $property_id;
    private $property_name;
    private $current_user_email;
    private $session_key; // Add session_key property
    private $parallel_batch_insights; // Store batch insights from parallel request
    private $dynamic_metric_labels = array();
    private $dynamic_metric_formats = array();
    private $dynamic_metric_decimals = array();
    private $paid_metric_metadata = array();

    public function __construct($access_token, $session_key = '') {
        $this->access_token = $access_token;
        $this->session_key = $session_key; // Store session_key
    }

    /**
     * Generate report from GA4 data
     * 
     * @param string $property_id The GA4 property ID
     * @param array $ga4_data The GA4 data for current period
     * @param array|null $comparison_data The GA4 data for comparison period (optional)
     * @param bool $is_frontend Whether this is a frontend report (default: true)
     * @param string $user_email Optional user email for weekly_generation
     * @param string $property_name Optional property name for weekly_generation
     * @param string $process_type Optional process type
     * @return string|WP_Error The report HTML or error
     */
    /**
     * Generate report with asynchronous OpenAI processing
     * 
     * @param string $property_id The GA4 property ID
     * @param array $ga4_data The GA4 analytics data
     * @param array $comparison_data Optional comparison data
     * @param bool $is_frontend Whether this is a frontend request
     * @param string $user_email User email address
     * @param string $property_name Property name
     * @param string $process_type Process type
     * @return array|WP_Error Process ID and status or error
     */
    public function generate_report_async($property_id, $ga4_data, $comparison_data = null, $is_frontend = false, $user_email = '', $property_name = '', $process_type = '') {
        error_log('GA4 Insights - Starting async report generation');
        
        // Validate data first
        if (!isset($ga4_data['metricHeaders']) || empty($ga4_data['metricHeaders'])) {
            return new \WP_Error('invalid_data', __('No GA4 metric headers available', 'ga4-insights-generator'));
        }
        
        // Create a unique process ID
        $process_id = 'ga4_insights_' . md5($property_id . $user_email . $this->session_key . time());
        
        // Store the process data in transient
        $process_data = array(
            'process_id' => $process_id,
            'property_id' => $property_id,
            'user_email' => $user_email,
            'session_key' => $this->session_key,
            'ga4_data' => $ga4_data,
            'comparison_data' => $comparison_data,
            'process_type' => $process_type ?: ($is_frontend ? 'frontend_generation' : 'weekly_generation'),
            'is_frontend' => $is_frontend,
            'property_name' => $property_name,
            'status' => 'queued',
            'created_at' => current_time('mysql'),
            'started_at' => null,
            'completed_at' => null,
            'ai_insights' => null,
            'error' => null
        );
        
        // Store in transient for 2 hours
        set_transient($process_id, $process_data, 2 * HOUR_IN_SECONDS);
        
        // Add to processing queue
        $this->add_to_processing_queue($process_id);
        
        // Trigger immediate processing if possible
        $this->maybe_process_immediately($process_id);
        
        return array(
            'process_id' => $process_id,
            'status' => 'queued',
            'message' => 'Report generation started in background'
        );
    }
    
    /**
     * Generate report with cached AI insights or fallback
     * 
     * @param string $property_id The GA4 property ID
     * @param array $ga4_data The GA4 analytics data
     * @param array $comparison_data Optional comparison data
     * @param bool $is_frontend Whether this is a frontend request
     * @param string $user_email User email address
     * @param string $property_name Property name
     * @param string $process_type Process type
     * @return string|WP_Error The report HTML or error
     */
    public function generate_report($property_id, $ga4_data, $comparison_data = null, $is_frontend = false, $user_email = '', $property_name = '', $process_type = '', $ai_traffic = true) {
        error_log('GA4 Insights - Starting report generation with frontend = ' . ($is_frontend ? 'true' : 'false'));
        error_log('GA4 Insights - Starting report generation');
        error_log('GA4 Insights - GA4 Data structure: ' . wp_json_encode([
            'has_data' => !empty($ga4_data),
            'has_metrics' => isset($ga4_data['metricHeaders']),
            'metrics_count' => isset($ga4_data['metricHeaders']) ? count($ga4_data['metricHeaders']) : 0
        ]));
        
        $this->dynamic_metric_labels = array();
        $this->dynamic_metric_formats = array();
        $this->dynamic_metric_decimals = array();
        $this->paid_metric_metadata = array();
        
        // For weekly_generation, use passed user_email and property_name
        if ($process_type === 'weekly_generation') {
            $user_email = $user_email ?: $this->current_user_email;
            $property_name = $property_name ?: $this->property_name;
        } else {
            // Get user email and property name for potential failure notifications
            $user_email = $this->get_current_user_ga4_email();
            $property_name = '';
            // First try to get property_name from user_reports table using session_key
            if (!empty($this->session_key)) {
                $property_name = $this->get_property_name_from_session();
            }
            // For frontend, do NOT fallback to property details if property_name is empty
            if (!$is_frontend && empty($property_name)) {
                $property_details = $this->get_property_details($property_id);
                if (!is_wp_error($property_details) && !empty($property_details)) {
                    $property = $property_details[0];
                    if (!empty($property['propertyName'])) {
                        $property_name = $property['propertyName'];
                    } elseif (!empty($property['displayName'])) {
                        $property_name = $property['displayName'];
                    }
                }
            }
        }

        $process_type = $process_type ?: ($is_frontend ? 'frontend_generation' : 'weekly_generation');

        try {
            if (!isset($ga4_data['metricHeaders']) || empty($ga4_data['metricHeaders'])) {
                $error = new \WP_Error('invalid_data', __('No GA4 metric headers available', 'ga4-insights-generator'));
                $this->send_failure_notification($user_email, $property_name, 'Data Validation', $error->get_error_message(), $process_type);
                return $error;
            }

            // Process metrics
            $metrics = $this->process_metrics($ga4_data);
            $comparison_metrics = $comparison_data ? $this->process_metrics($comparison_data) : null;

            // Get advanced metrics if available
            $advanced_metrics = isset($ga4_data['advanced_metrics']) ? $ga4_data['advanced_metrics'] : null;
            
            // Inject comparison period paid metrics if available
            if ($comparison_data && isset($comparison_data['advanced_metrics']) && is_array($comparison_data['advanced_metrics'])) {
                $this->inject_paid_metrics($comparison_metrics, $comparison_data['advanced_metrics']);
            }

            // Fetch AI traffic data only if ai_traffic parameter is true
            $ai_traffic_data = null;
            if ($ai_traffic && !empty($this->access_token) && !empty($property_id) && isset($ga4_data['dateRanges'][0])) {
                try {
                    $ai_traffic_handler = new AI_Traffic_Data($this->access_token);
                    $start_date = $ga4_data['dateRanges'][0]['startDate'];
                    $end_date = $ga4_data['dateRanges'][0]['endDate'];
                    error_log('GA4 Insights - Attempting to fetch AI traffic data for property: ' . $property_id . ' from ' . $start_date . ' to ' . $end_date);
                    $ai_traffic_data = $ai_traffic_handler->get_ai_traffic_data($property_id, $start_date, $end_date);
                    
                    // Log if there's an error (but don't fail the report)
                    if (is_wp_error($ai_traffic_data)) {
                        error_log('GA4 Insights - AI Traffic data fetch error: ' . $ai_traffic_data->get_error_message());
                        error_log('GA4 Insights - AI Traffic error code: ' . $ai_traffic_data->get_error_code());
                        // Keep the error object so we can display a helpful message
                    } else {
                        $session_count = isset($ai_traffic_data['total_sessions']) ? $ai_traffic_data['total_sessions'] : 0;
                        error_log('GA4 Insights - AI Traffic data fetched successfully. Total sessions: ' . $session_count);
                        if ($session_count === 0 && isset($ai_traffic_data['message'])) {
                            error_log('GA4 Insights - AI Traffic: ' . $ai_traffic_data['message']);
                        }
                    }
                } catch (\Exception $e) {
                    error_log('GA4 Insights - Exception fetching AI traffic data: ' . $e->getMessage());
                    $ai_traffic_data = null;
                }
            } else {
                if (!$ai_traffic) {
                    error_log('GA4 Insights - Skipping AI traffic fetch: ai_traffic parameter is false');
                } else {
                    error_log('GA4 Insights - Skipping AI traffic fetch: access_token=' . (!empty($this->access_token) ? 'present' : 'missing') . ', property_id=' . ($property_id ?: 'missing') . ', dateRanges=' . (isset($ga4_data['dateRanges'][0]) ? 'present' : 'missing'));
                }
            }

            // Combine metrics for processing
            $combined_metrics = $this->combine_metrics_for_debug($metrics, $comparison_metrics, $advanced_metrics);

            // Validate metrics
            if (!$this->validate_metrics($metrics)) {
                $error = new \WP_Error('invalid_data', __('Missing required metrics', 'ga4-insights-generator'));
                $this->send_failure_notification($user_email, $property_name, 'Metrics Validation', $error->get_error_message(), $process_type);
                return $error;
            }

            // Check for cached AI insights first
            $ai_insights = $this->get_cached_ai_insights($ga4_data, $user_email, $property_name);
            
            // Validate cached insights - check if they have actual content
            $cached_insights_valid = false;
            if ($ai_insights && !is_wp_error($ai_insights)) {
                // Check if cached insights have valid content
                $has_overview = isset($ai_insights['overview']) && is_array($ai_insights['overview']) && count(array_filter($ai_insights['overview'])) >= 1;
                $has_content = isset($ai_insights['content']) && !empty(trim($ai_insights['content']));
                $has_raw_content = isset($ai_insights['choices'][0]['message']['content']) && !empty(trim($ai_insights['choices'][0]['message']['content']));
                $cached_insights_valid = $has_overview || $has_content || $has_raw_content;
                
                if (!$cached_insights_valid) {
                    error_log('GA4 Insights - Cached insights found but content is empty/invalid. Will regenerate.');
                    $ai_insights = null; // Clear invalid cache
                } else {
                    error_log('GA4 Insights - Using valid cached Analytics Overview insights.');
                }
            }
            
            // Prepare metrics data for parallel requests
            $metrics = $this->process_metrics($ga4_data);
            $comparison_metrics = $comparison_data ? $this->process_metrics($comparison_data) : null;
            
            // Prepare batch metrics data for parallel execution
            // This includes both free metrics and paid metrics (if available)
            $batch_metrics_data = $this->prepare_batch_metrics_data($metrics, $comparison_metrics);
            
            // Count free vs paid metrics for logging
            $free_metrics_count = 0;
            $paid_metrics_count = 0;
            foreach ($batch_metrics_data as $key => $data) {
                if (strpos($key, 'paid_') === 0) {
                    $paid_metrics_count++;
                } else {
                    $free_metrics_count++;
                }
            }
            
            // Generate Analytics Overview and Batch Metric Insights in parallel if not cached or cache is invalid
            if (!$cached_insights_valid && !empty($batch_metrics_data) && !empty($ga4_data)) {
                $openai = new OpenAI($this->session_key);
                $admin_notified = false;
                
                error_log('GA4 Insights - Initiating parallel OpenAI requests (Analytics Overview + Batch Metrics)');
                error_log('GA4 Insights - Analytics Overview data available: ' . (!empty($ga4_data) ? 'Yes' : 'No'));
                error_log('GA4 Insights - Batch Metrics data available: ' . (!empty($batch_metrics_data) ? 'Yes (' . count($batch_metrics_data) . ' total metrics)' : 'No'));
                error_log('GA4 Insights - Batch Metrics breakdown: ' . $free_metrics_count . ' free metrics, ' . $paid_metrics_count . ' paid metrics');
                
                $parallel_results = $openai->generate_parallel_insights(
                    $ga4_data,
                    $batch_metrics_data,
                    $user_email,
                    $property_name,
                    $process_type,
                    $admin_notified
                );
                
                // Get Analytics Overview result
                if ($parallel_results['analytics_overview'] && !is_wp_error($parallel_results['analytics_overview'])) {
                    $ai_insights = $parallel_results['analytics_overview'];
                    // Cache the insights for future use
                    $this->cache_ai_insights($ga4_data, $user_email, $property_name, $ai_insights);
                    error_log('GA4 Insights - Analytics Overview request completed and cached.');
                } else {
                    error_log('GA4 Insights - Analytics Overview request failed or returned error.');
                    if (is_wp_error($parallel_results['analytics_overview'])) {
                        error_log('GA4 Insights - Analytics Overview error: ' . $parallel_results['analytics_overview']->get_error_message());
                    }
                }
                
                // Store batch insights for later use in generate_metrics_comparison
                $this->parallel_batch_insights = $parallel_results['batch_insights'];
            } else {
                if ($cached_insights_valid) {
                    error_log('GA4 Insights - Skipping parallel requests - using valid cached Analytics Overview.');
                } elseif (empty($batch_metrics_data)) {
                    error_log('GA4 Insights - Skipping parallel requests - batch metrics data is empty.');
                } elseif (empty($ga4_data)) {
                    error_log('GA4 Insights - Skipping parallel requests - GA4 data is empty.');
                }
                $this->parallel_batch_insights = null;
            }
            
            // Start building report HTML
            $report_html = '<div class="ga4-insights-report">';
            
            // --- DOMAIN/PROPERTY TITLE LOGIC FOR FRONTEND ---
            $property_title = 'Unknown Property';
            if ($is_frontend) {
                $names = $this->get_domain_and_property_name_from_db($property_id);
                $domain = trim($names['domain_name'] ?? '');
                $prop = trim($names['property_name'] ?? '');
                // Validate domain: not empty, not 'Unknown', and looks like a domain
                if ($domain && strtolower($domain) !== 'unknown' && preg_match('/^[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $domain)) {
                    $property_title = $domain;
                } elseif ($prop) {
                    $property_title = $prop;
                }
            } else {
                // Existing logic for admin/other
                $property_details = $this->get_property_details($property_id);
                if (!is_wp_error($property_details) && !empty($property_details)) {
                    $property = $property_details[0];
                    if (!empty($property['propertyName'])) {
                        $property_title = $property['propertyName'];
                    } elseif (!empty($property['displayName'])) {
                        $property_title = $property['displayName'];
                    }
                }
            }
            // --- END DOMAIN/PROPERTY TITLE LOGIC ---

            // Inject a JS console.log for the domain name if available
            if (!empty($property_title)) {
                $report_html .= '<script>console.log("GA4 Insights: Report generated for domain: ' . esc_js($property_title) . '");</script>';
            }
            // Add report header with property title and time period
            $report_html .= '<div class="report-header">';
            
            // Add title on the left
            $report_html .= '<div class="report-title">';
            $report_html .= sprintf(
                '<h2>%s</h2>',
                __('Analytics Report for ', 'ga4-insights-generator') . esc_html($property_title)
            );
            $report_html .= '</div>';
            
            // Add share button right after the title
            // if ($is_frontend) {
            //     $report_html .= '<div class="share-report-section">';
            //     $report_html .= '<button class="share-report-button" onclick="ga4ShareReport()">';
            //     $report_html .= '<span class="dashicons dashicons-share"></span>';
            //     $report_html .= '</button>';
            //     $report_html .= '</div>';
            // }
            
            // Add time period selector on the right
            if (isset($ga4_data['dateRanges'][0])) {
                $report_html .= '<div class="time-period-selector">';
                $days = round((strtotime($ga4_data['dateRanges'][0]['endDate']) - strtotime($ga4_data['dateRanges'][0]['startDate'])) / (60 * 60 * 24));
                
                // Current period
                $report_html .= '<div class="time-period-display">';
                $report_html .= sprintf(
                    'Last %d days<br>%s - %s',
                    $days,
                    date('M j, Y', strtotime($ga4_data['dateRanges'][0]['startDate'])),
                    date('M j, Y', strtotime($ga4_data['dateRanges'][0]['endDate']))
                );
                
                // Previous period
                if ($comparison_data && isset($comparison_data['dateRanges'][0])) {
                    $report_html .= '<div class="previous-period">';
                    $report_html .= sprintf(
                        'vs %s - %s',
                        date('M j, Y', strtotime($comparison_data['dateRanges'][0]['startDate'])),
                        date('M j, Y', strtotime($comparison_data['dateRanges'][0]['endDate']))
                    );
                    $report_html .= '</div>';
                }
                
                $report_html .= '</div>'; // Close time-period-display
                $report_html .= '</div>'; // Close time-period-selector
            }
            
            $report_html .= '</div>'; // Close report header

            // Add share button after header
            if ($is_frontend) {
                $report_html .= '<div class="share-report-section">';
                $report_html .= '<button class="share-report-button" onclick="ga4ShareReport()">';
                $report_html .= '<span class="dashicons dashicons-share"></span>';
                $report_html .= '</button>';
                $report_html .= '</div>';

                // Add popup overlay and form
                $report_html .= '<div class="popup-overlay" id="sharePopupOverlay" onclick="ga4CloseSharePopup(event)">';
                $report_html .= '<div id="shareReportForm">';
                $report_html .= '<span class="share-form-close">&times;</span>';
                $report_html .= '<h3>' . __('Share Report', 'ga4-insights-generator') . '</h3>';
                $report_html .= '<p class="share-form-description">' . __('Enter up to 5 email addresses, separated by commas', 'ga4-insights-generator') . '</p>';
                $report_html .= '<input type="email" id="shareReportEmail" placeholder="' . __('email@example.com', 'ga4-insights-generator') . '">';
                
                // Add hidden input for associated email
                $current_user_email = $this->get_current_user_ga4_email();
                $report_html .= '<input type="hidden" id="ga4_user_email" value="' . esc_attr($current_user_email) . '">';
                
                $report_html .= '<div id="shareFormMessage" class="share-form-message"></div>';
                $report_html .= '<button onclick="ga4SendReport()">' . __('Send', 'ga4-insights-generator') . '</button>';
                $report_html .= '</div>';
                $report_html .= '</div>';
            }

            // Add tabs navigation directly after report header
            $report_html .= '
                <div class="ga4-insights-tabs">
                    <button class="tab-button active" data-tab="dashboard">Insights</button>
                    <button class="tab-button" data-tab="analytics">Metrics</button>';
            if ($ai_traffic) {
                $report_html .= '<button class="tab-button" data-tab="ai-traffic">AI Traffic</button>';
            }
            $report_html .= '</div>';

            // Dashboard/Insights Tab Content
            $report_html .= '<div class="tab-content dashboard active">';
            
            // --- AI Insights Section with OpenAI Content Check and Fallback ---
            $ai_insights_html = '';
            $ai_insights_available = false;
            // Note: $metrics and $comparison_metrics are already prepared above for parallel requests
            if ($ai_insights && !is_wp_error($ai_insights)) {
                // Check if OpenAI content is available for Analytics Overview
                // generate_specific_insights() returns raw OpenAI response with structure:
                // ['choices'][0]['message']['content'] containing numbered insights text
                $has_overview_array = isset($ai_insights['overview']) && is_array($ai_insights['overview']) && count(array_filter($ai_insights['overview'])) >= 1;
                $has_content_string = isset($ai_insights['content']) && !empty(trim($ai_insights['content']));
                $has_raw_response = isset($ai_insights['choices'][0]['message']['content']) && !empty(trim($ai_insights['choices'][0]['message']['content']));
                
                if ($has_overview_array || $has_content_string || $has_raw_response) {
                    // generate_ai_insights_section() can handle all these formats
                    $ai_insights_html = $this->generate_ai_insights_section($ai_insights);
                    // Verify that generate_ai_insights_section() didn't return fallback
                    if (strpos($ai_insights_html, 'ai-insights-section') !== false && 
                        strpos($ai_insights_html, 'ai-insight-item') !== false) {
                        $ai_insights_available = true;
                        error_log('GA4 Insights - OpenAI content for Analytics Overview IS available and rendered.');
                    } else {
                        error_log('GA4 Insights - OpenAI content exists but generate_ai_insights_section() returned fallback.');
                        $ai_insights_html = $this->get_fallback_ai_insights_section($metrics, $comparison_metrics);
                    }
                } else {
                    error_log('GA4 Insights - OpenAI response structure check failed. Available keys: ' . implode(', ', array_keys($ai_insights)));
                    if (isset($ai_insights['choices'][0]['message']['content'])) {
                        error_log('GA4 Insights - Content exists but is empty. Content length: ' . strlen($ai_insights['choices'][0]['message']['content']));
                    }
                    $ai_insights_html = $this->get_fallback_ai_insights_section($metrics, $comparison_metrics);
                }
            } else {
                if (is_wp_error($ai_insights)) {
                    error_log('GA4 Insights - OpenAI request returned error: ' . $ai_insights->get_error_message());
                } else {
                    error_log('GA4 Insights - OpenAI insights is null or invalid.');
                }
                $ai_insights_html = $this->get_fallback_ai_insights_section($metrics, $comparison_metrics);
            }
            // Log the check result
            if ($ai_insights_available) {
                error_log('GA4 Insights - OpenAI content for Analytics Overview IS available.');
            } else {
                error_log('GA4 Insights - OpenAI content for Analytics Overview is NOT available. Fallback content shown.');
            }
            $report_html .= $ai_insights_html;
            // --- End AI Insights Section ---
            
            $report_html .= '<div class="weekly_update_sec"><div class="weekly_update_sec_inner"><p>Get AI-powered GA4 insights delivered to your inbox</p><div class="weekly_update_sec_btn"></div><p><span>Join 200+ marketers getting actionable analytics insights every Monday</span></p></div></div>';

            $report_html .= '<div class="metrics-grid"></div>';
            
            // Add wrapper for side-by-side sections
            $report_html .= '<div class="insights-flex-container" style="display: flex; gap: 20px; margin-top: 20px;">';

            // Analytics Overview Graph (Left side)
            $report_html .= '<div class="analytics-overview-graph" style="flex: 0 0 50%; max-width: 50%;">';
            $report_html .= '<h3 style="margin-bottom: 15px;">' . __('Analytics Chart', 'ga4-insights-generator') . '</h3>';
            $report_html .= $this->generate_overview_graph($ga4_data);
            $report_html .= '</div>';

            // Top 5 Pages (Right side)
            $report_html .= '<div class="top-pages-section" style="flex: 0 0 50%; max-width: 50%;">';
            $report_html .= '<h3>' . __('Top 5 Pages', 'ga4-insights-generator') . '</h3>';
            $report_html .= $this->generate_top_pages_table($ga4_data, 5);
            $report_html .= '</div>';

            $report_html .= '</div>'; // Close insights-flex-container

            $report_html .= '</div>'; // Close dashboard tab content

            // Analytics Tab Content
            $report_html .= '<div class="tab-content analytics">';
            $report_html .= $this->generate_metrics_comparison($metrics, $comparison_metrics);
            $report_html .= '</div>';

            // AI Traffic Tab Content (only if ai_traffic is true)
            if ($ai_traffic) {
                $report_html .= '<div class="tab-content ai-traffic">';
                $report_html .= $this->generate_ai_traffic_section($ai_traffic_data);
                $report_html .= '</div>';
            }

            // Add Website Audit button
            $report_html .= '<div class="website-audit-section">';
            $report_html .= '<button class="website-audit-button" onclick="ga4ShowSubscribePopup()">';
            $report_html .= '<span class="audit-icon">📊</span> ' . __('Get Weekly Updates', 'ga4-insights-generator');
            $report_html .= '</button>';
            $report_html .= '</div>';

            // Include subscribe form popup
            ob_start();
            include plugin_dir_path(dirname(__FILE__)) . 'public/partials/ga4-insights-subscribe-form.php';
            $report_html .= ob_get_clean();

            $report_html .= '</div>'; // Close ga4-insights-report

            // Add CSS styles
            $report_html .= $this->get_report_styles();

            return $report_html;

        } catch (\Exception $e) {
            error_log('GA4 Insights - Error in generate_report: ' . $e->getMessage());
            $this->send_failure_notification($user_email, $property_name, 'Report Generation', $e->getMessage(), $process_type);
            return new \WP_Error('report_generation_failed', $e->getMessage());
        }
    }

    /**
     * Process metrics from GA4 data
     * 
     * @param array $ga4_data The GA4 data to process
     * @return array Processed metrics
     */
    private function process_metrics($ga4_data) {
        $metrics = array();
        
        // First process basic metrics from GA4
        if (isset($ga4_data['totals'][0]['metricValues'])) {
            foreach ($ga4_data['metricHeaders'] as $index => $header) {
                $metric_name = $header['name'];
                $total_value = floatval($ga4_data['totals'][0]['metricValues'][$index]['value']);
                
                $metrics[$metric_name] = array(
                    'total' => $total_value,
                    'values' => array($total_value)
                );
            }
        } else {
            // Fallback to processing rows if totals aren't available
            foreach ($ga4_data['metricHeaders'] as $index => $header) {
                $metric_name = $header['name'];
                $values = array();
                $total = 0;
                
                foreach ($ga4_data['rows'] as $row) {
                    $value = floatval($row['metricValues'][$index]['value']);
                    $values[] = $value;
                    
                    switch ($metric_name) {
                        case 'activeUsers':
                        case 'totalUsers':
                        case 'newUsers':
                            // For user metrics, take the maximum value
                            $total = max($total, $value);
                            break;
                        default:
                            // For all other metrics, sum the values
                            $total += $value;
                            break;
                    }
                }
                
                $metrics[$metric_name] = array(
                    'total' => $total,
                    'values' => $values
                );
            }
        }

        // Calculate derived metrics with null/zero value checks
        if (isset($metrics['sessions']['total']) && $metrics['sessions']['total'] > 0) {
            // Engagement Rate
            if (isset($metrics['engagedSessions']['total'])) {
                $engagement_rate = ($metrics['engagedSessions']['total'] / $metrics['sessions']['total']) * 100;
                $metrics['engagement_rate'] = array(
                    'total' => $engagement_rate,
                    'values' => array($engagement_rate)
                );
                
                // Bounce Rate (100% - Engagement Rate)
                $metrics['bounceRate'] = array(
                    'total' => 100 - $engagement_rate,
                    'values' => array(100 - $engagement_rate)
                );
            } else {
                // If engagedSessions is not available, set defaults
                $metrics['engagement_rate'] = array(
                    'total' => 0,
                    'values' => array(0)
                );
                $metrics['bounceRate'] = array(
                    'total' => 0,
                    'values' => array(0)
                );
            }

            // Event Engagement Rate
            if (isset($metrics['eventCount']['total'])) {
                $event_engagement_rate = $metrics['eventCount']['total'] / $metrics['sessions']['total'];
                $metrics['event_engagement_rate'] = array(
                    'total' => $event_engagement_rate,
                    'values' => array($event_engagement_rate)
                );
            } else {
                $metrics['event_engagement_rate'] = array(
                    'total' => 0,
                    'values' => array(0)
                );
            }

            // Tracked Event Conversion Rate
            if (isset($metrics['conversions']['total']) && isset($metrics['eventCount']['total']) && $metrics['eventCount']['total'] > 0) {
                $tracked_event_conversion_rate = ($metrics['conversions']['total'] / $metrics['eventCount']['total']) * 100;
                $metrics['tracked_event_conversion_rate'] = array(
                    'total' => $tracked_event_conversion_rate,
                    'values' => array($tracked_event_conversion_rate)
                );
            } else {
                $metrics['tracked_event_conversion_rate'] = array(
                    'total' => 0,
                    'values' => array(0)
                );
            }
        } else {
            // If no sessions, set all derived metrics to zero
            $default_metrics = array(
                'engagement_rate',
                'bounceRate',
                'event_engagement_rate',
                'tracked_event_conversion_rate'
            );
            
            foreach ($default_metrics as $metric_name) {
                $metrics[$metric_name] = array(
                    'total' => 0,
                    'values' => array(0)
                );
            }
        }

        // Add advanced metrics if available
        if (isset($ga4_data['advanced_metrics']) && is_array($ga4_data['advanced_metrics'])) {
            $this->inject_paid_metrics($metrics, $ga4_data['advanced_metrics']);
        }
        
        return $metrics;
    }

    /**
     * Validate metrics
     *
     * @param array $metrics The metrics to validate
     * @return bool True if valid, false otherwise
     */
    private function validate_metrics($metrics) {
        $required_metrics = array(
            // Basic metrics
            'screenPageViews',
            'activeUsers', 
            'bounceRate',
            'averageSessionDuration',
            'totalUsers',
            'newUsers',
            'sessions',
            'screenPageViewsPerSession',
            'conversions',
            'eventCount',
            'engagedSessions',
            'engagement_rate',
            'event_engagement_rate',
            'tracked_event_conversion_rate'
            // Removed 'user_property_share' from here
        );

        // Add advanced metrics to validation only if they exist
        // Paid metrics are injected dynamically and validated separately.

        foreach ($required_metrics as $metric_name) {
            if (!isset($metrics[$metric_name])) {
                error_log('GA4 Insights - Missing metric: ' . $metric_name);
                return false;
            }
        }
        return true;
    }

    /**
     * Generate insights from metrics data
     * 
     * @param array $metrics Current period metrics
     * @param array|null $comparison_metrics Previous period metrics (optional)
     * @return array Array of insight strings
     */
    private function generate_insights($metrics, $comparison_metrics = null) {
        $insights = array();

        foreach ($metrics as $metric_name => $metric_data) {
            // Basic metric insight
            $insights[] = sprintf(
                __('Total %s: %s', 'ga4-insights-generator'),
                $metric_name,
                number_format($metric_data['total'])
            );

            // Add comparison insights if available
            if ($comparison_metrics && isset($comparison_metrics[$metric_name])) {
                $current_value = $metric_data['total'];
                $previous_value = $comparison_metrics[$metric_name]['total'];
                $change_percentage = $previous_value > 0 
                    ? (($current_value - $previous_value) / $previous_value) * 100 
                    : 0;

                if (abs($change_percentage) >= 5) { // Only show significant changes
                    $change_text = $change_percentage >= 0 ? 'increased' : 'decreased';
                    $insights[] = sprintf(
                        __('%s has %s by %.1f%% compared to the previous period', 'ga4-insights-generator'),
                        $metric_name,
                        $change_text,
                        abs($change_percentage)
                    );
                }
            }
        }

        return $insights;
    }

    /**
     * Format a duration in seconds to a human-readable string
     *
     * @param float $seconds The duration in seconds
     * @return string Formatted duration string
     */
    private function format_duration($seconds) {
        $minutes = floor($seconds / 60);
        $remaining_seconds = round($seconds % 60);
        return sprintf('%d:%02d', $minutes, $remaining_seconds);
    }

    /**
     * Format a metric value based on its type
     *
     * @param string $metric_name The name of the metric
     * @param float $value The metric value
     * @return string Formatted value
     */
    private function format_metric_value($metric_name, $value) {
        if (isset($this->dynamic_metric_formats[$metric_name])) {
            $format = $this->dynamic_metric_formats[$metric_name];
            $decimals = $this->dynamic_metric_decimals[$metric_name] ?? null;
            return $this->format_dynamic_metric_value($value, $format, $decimals);
        }

        switch ($metric_name) {
            case 'averageSessionDuration':
            case 'avgDuration':
            case 'averageEngagementTime':
                return $this->format_duration($value);
            case 'bounceRate':
            case 'engagement_rate':
            case 'event_engagement_rate':
            case 'tracked_event_conversion_rate':
                return number_format($value, 2) . '%';
            default:
                return number_format($value);
        }
    }

    private function format_dynamic_metric_value($value, string $format, ?int $decimals = null): string {
        switch ($format) {
            case 'currency':
                return '$' . number_format($value, $decimals ?? 2);
            case 'percentage':
                return number_format($value, $decimals ?? 2) . '%';
            case 'duration':
                return $this->format_duration($value);
            case 'decimal':
                return number_format($value, $decimals ?? 2);
            case 'number':
            default:
                return number_format($value, $decimals ?? 0);
        }
    }

    /**
     * Get a human-readable label for a metric
     *
     * @param string $metric_name The metric name
     * @return string Human-readable label
     */
    private function get_metric_label($metric_name) {
        if (isset($this->dynamic_metric_labels[$metric_name])) {
            return $this->dynamic_metric_labels[$metric_name];
        }

        $labels = array(
            'screenPageViews' => __('Page Views', 'ga4-insights-generator'),
            'activeUsers' => __('Active Users', 'ga4-insights-generator'),
            'bounceRate' => __('Bounce Rate', 'ga4-insights-generator'),
            'averageSessionDuration' => __('Avg. Session Duration', 'ga4-insights-generator'),
            'totalUsers' => __('Total Users', 'ga4-insights-generator'),
            'newUsers' => __('New Users', 'ga4-insights-generator'),
            'sessions' => __('Sessions', 'ga4-insights-generator'),
            'screenPageViewsPerSession' => __('Pages per Session', 'ga4-insights-generator'),
            'conversions' => __('Conversions', 'ga4-insights-generator'),
            'eventCount' => __('Total Events', 'ga4-insights-generator'),
            'engagedSessions' => __('Engaged Sessions', 'ga4-insights-generator'),
            'engagement_rate' => __('Engagement Rate', 'ga4-insights-generator'),
            'event_engagement_rate' => __('Event Engagement Rate', 'ga4-insights-generator'),
            'tracked_event_conversion_rate' => __('Tracked Event Conversion Rate', 'ga4-insights-generator'),
            'user_property_share' => __('Returning Users Share', 'ga4-insights-generator'),
            'ecommerce_conversion_rate' => __('Ecommerce Conversion Rate', 'ga4-insights-generator'),
            'assisted_conversions_share' => __('Assisted Conversions Share', 'ga4-insights-generator'),
            'roas' => __('Return on Ad Spend', 'ga4-insights-generator'),
            'acquisition' => __('Acquisition Rate', 'ga4-insights-generator'),
            'itemEngagementRate' => __('Item Engagement Rate', 'ga4-insights-generator')
        );
        
        return isset($labels[$metric_name]) ? $labels[$metric_name] : $metric_name;
    }

    /**
     * Get property details including domain name
     *
     * @param string $property_id The GA4 property ID
     * @return array|WP_Error The property details or error
     */
    private function get_property_details($property_id) {
        try {
            $google_auth = new Google_Auth($this->access_token);
            $properties = $google_auth->get_ga4_properties();
            
            if (is_wp_error($properties)) {
                return $properties;
            }
            
            // Clean up the property ID for comparison
            $clean_property_id = str_replace('properties/', '', $property_id);
            
            // Filter for the specific property
            $matching_properties = array_filter($properties, function($property) use ($clean_property_id) {
                $clean_property_property_id = str_replace('properties/', '', $property['propertyId']);
                return $clean_property_property_id === $clean_property_id;
            });
            
            if (empty($matching_properties)) {
                return new \WP_Error('property_not_found', 'Property not found');
            }
            
            $property = reset($matching_properties); // Get the first matching property
            
            // Try to get the domain name from the property data stream
            if (isset($property['dataStreams']) && !empty($property['dataStreams'])) {
                foreach ($property['dataStreams'] as $stream) {
                    if ($stream['type'] === 'WEB') {
                        $property['displayName'] = parse_url($stream['webStreamData']['defaultUri'], PHP_URL_HOST);
                        break;
                    }
                }
            }
            
            // If no domain found in data streams, try to extract from property name
            if (!isset($property['displayName']) && isset($property['propertyName'])) {
                // Try to extract domain from property name
                if (preg_match('/(?:https?:\/\/)?(?:www\.)?([a-zA-Z0-9.-]+)/', $property['propertyName'], $matches)) {
                    $property['displayName'] = $matches[1];
                } else {
                    $property['displayName'] = $property['propertyName'];
                }
            }
            
            return [$property];
            
        } catch (\Exception $e) {
            return new \WP_Error('property_details_error', $e->getMessage());
        }
    }

    /**
     * Generate metrics comparison section
     */
    private function generate_metrics_comparison($metrics, $comparison_metrics) {
        $html = '<div class="metrics-comparison">';
        $html .= '<h3>' . __('Key Metrics', 'ga4-insights-generator') . '</h3>';
        $html .= '<div class="metrics-grid">';

        // Define the order of metrics to display
        $metric_order = [
            'screenPageViews' => 'Page Views',
            'activeUsers' => 'Active Users',
            'totalUsers' => 'Total Users',
            'newUsers' => 'New Users',
            'sessions' => 'Sessions',
            'screenPageViewsPerSession' => 'Pages per Session',
            'bounceRate' => 'Bounce Rate',
            'averageSessionDuration' => 'Avg. Session Duration',
            'conversions' => 'Conversions',
            'eventCount' => 'Total Events',
            'engagedSessions' => 'Engaged Sessions',
            'engagement_rate' => 'Engagement Rate',
            'event_engagement_rate' => 'Event Engagement Rate',
            'tracked_event_conversion_rate' => 'Tracked Event Conversion Rate',
            'user_property_share' => 'Returning Users Share',
            'ecommerce_conversion_rate' => 'Ecommerce Conversion Rate',
            'assisted_conversions_share' => 'Assisted Conversions Share',
            'roas' => 'Return on Ad Spend',
            'acquisition' => 'Acquisition Rate',
            'itemEngagementRate' => 'Item Engagement Rate'
        ];

        if (!empty($this->dynamic_metric_labels)) {
            foreach ($this->dynamic_metric_labels as $dynamic_key => $label) {
                $metric_order[$dynamic_key] = $label;
            }
        }

        // Collect all metrics data for batch processing
        $batch_metrics_data = [];
        $metrics_to_generate = [];
        $dynamic_keys = array_keys($this->dynamic_metric_labels);
        $dynamic_heading = $this->paid_metric_metadata['heading'] ?? '';

        foreach ($metric_order as $metric_key => $label) {
            if (isset($metrics[$metric_key])) {
                $current_value = $metrics[$metric_key]['total'];
                $comparison_value = null;
                $percentage_change = null;

                if ($comparison_metrics && isset($comparison_metrics[$metric_key])) {
                    $comparison_value = $comparison_metrics[$metric_key]['total'];
                    if ($comparison_value != 0) {
                        $percentage_change = $this->calculate_percentage_change($current_value, $comparison_value, $metric_key);
                    }
                }

                // Prepare data for batch request
                $batch_metrics_data[$metric_key] = [
                    'label' => $label,
                    'current_value' => $current_value,
                    'previous_value' => $comparison_value,
                    'percentage_change' => $percentage_change
                ];

                // Store formatted values for card generation
                $metrics_to_generate[$metric_key] = [
                    'label' => $label,
                    'current_value_formatted' => $this->format_metric_value($metric_key, $current_value),
                    'comparison_value_formatted' => $comparison_value ? $this->format_metric_value($metric_key, $comparison_value) : null,
                    'current_value' => $current_value,
                    'comparison_value' => $comparison_value,
                    'percentage_change' => $percentage_change
                ];
            }
        }

        // Use batch insights from parallel request if available, otherwise generate them
        $batch_insights = null;
        if (!empty($this->parallel_batch_insights) && !is_wp_error($this->parallel_batch_insights)) {
            // Use batch insights from parallel request
            $batch_insights = $this->parallel_batch_insights;
            error_log('GA4 Insights - Using batch insights from parallel request for ' . count($batch_insights) . ' metrics');
        } elseif (!empty($batch_metrics_data)) {
            // Fallback: Generate batch insights if parallel request didn't provide them
            $openai = new OpenAI($this->session_key);
            $admin_notified = false;
            $batch_insights = $openai->generate_batch_metric_insights($batch_metrics_data, $admin_notified);
            
            if (is_wp_error($batch_insights)) {
                error_log('GA4 Insights - Batch metric insights failed, falling back to individual requests: ' . $batch_insights->get_error_message());
                $batch_insights = null; // Will fall back to individual requests
            } else {
                error_log('GA4 Insights - Batch metric insights generated successfully for ' . count($batch_insights) . ' metrics');
            }
        }

        // Filter out zero-value metrics before generating cards
        // Only include metrics that have batch insights OR are non-zero
        $filtered_metrics_to_generate = [];
        foreach ($metrics_to_generate as $metric_key => $metric_data) {
            $current_value = $metric_data['current_value'] ?? 0;
            
            // Include metric if:
            // 1. It has batch insights (was sent to OpenAI and has value), OR
            // 2. Current value is non-zero (above threshold)
            if (isset($batch_insights[$metric_key]) || abs($current_value) > 0.0001) {
                $filtered_metrics_to_generate[$metric_key] = $metric_data;
            } else {
                error_log(sprintf(
                    'GA4 Insights - Skipping zero-value metric card: %s (value: %s)',
                    $metric_key,
                    $current_value
                ));
            }
        }

        // Generate metric cards using batch insights if available, otherwise fall back to individual requests
        foreach ($filtered_metrics_to_generate as $metric_key => $metric_data) {
            $html .= $this->generate_metric_card(
                $metric_data['label'],
                $metric_key,
                $metric_data['current_value_formatted'],
                $metric_data['comparison_value_formatted'],
                $batch_insights[$metric_key] ?? null // Pass batch insight if available
            );
        }

        $html .= '</div></div>';
        return $html;
    }

    /**
     * Calculate change percentage between two values
     */
    private function calculate_change_percentage($current, $previous) {
        if (!is_numeric($previous) || !is_numeric($current) || $previous == 0) {
            return null;
        }
        return (($current - $previous) / abs($previous)) * 100;
    }

    private function generate_page_insights($metrics) {
        if (!isset($metrics['pagePath']) || empty($metrics['pagePath'])) {
            return '';
        }

        $html = '<div class="page-insights-section">';
        $html .= '<h3>Popular Pages</h3>';
        $html .= '<table class="page-insights-table">';
        $html .= '<thead><tr>';
        $html .= '<th>Page</th>';
        $html .= '<th>' . __('Avg. Duration', 'ga4-insights-generator') . '</th>';
        $html .= '</tr></thead>';
        $html .= '<tbody>';

        // Sort pages by pageviews
        uasort($metrics['pagePath'], function($a, $b) {
            return $b['pageviews'] - $a['pageviews'];
        });

        $page_count = 0;
        foreach ($metrics['pagePath'] as $page) {
            // Break after 5 pages
            if ($page_count >= 5) {
                break;
            }

            $bounce_rate_class = '';
            if ($page['bounceRate'] > 70) {
                $bounce_rate_class = 'high-bounce';
            } elseif ($page['bounceRate'] < 30) {
                $bounce_rate_class = 'low-bounce';
            }

            $html .= sprintf(
                '<tr>
                    <td data-label="%s" title="%s">%s</td>
                    <td data-label="%s" class="%s">%s%%</td>
                    <td data-label="%s">%s</td>
                </tr>',
                __('Page', 'ga4-insights-generator'),
                esc_attr($page['path']),
                esc_html($page['title'] ?: $page['path']),
                __('Views', 'ga4-insights-generator'),
                number_format($page['pageviews']),
                __('Bounce Rate', 'ga4-insights-generator'),
                $bounce_rate_class,
                number_format($page['bounceRate'], 1),
                __('Avg. Duration', 'ga4-insights-generator'),
                $this->format_duration($page['avg_duration'])
            );
            $page_count++;
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    private function get_report_styles() {
        return '<style>
            .ga4-insights-container .ga4-insights-report {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
                max-width: 1200px !important;
                margin: 0 auto !important;
                padding: 20px !important;
                background: #fff;
                border-radius: 8px !important;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1) !important;
            }

            .ga4-insights-container .ga4-insights-report > * {
                margin-bottom: 20px;
            }

            .ga4-insights-container .ga4-insights-report h2 {
                margin-top: 0;
                margin-bottom: 20px;
            }

            .ga4-insights-container .date-range-section {
                order: 1;
                background: #f8f9fa;
                padding: 20px;
                border-radius: 6px;
                margin: 20px 0;
                border: 1px solid #e9ecef;
                display: block !important;
                position: relative;
                z-index: 1;
            }

            .ga4-insights-container .share-report-section {
                position: relative;
                display: flex;
                justify-content: flex-end;
                margin: 10px 0;
            }

            .ga4-insights-container .share-report-button {
                background: #f8f9fa;
                border: none;
                cursor: pointer;
                padding: 10px;
                border-radius: 8px;
                transition: all 0.2s ease;
                display: flex;
                align-items: center;
                justify-content: center;
                width: 36px;
                height: 36px;
                box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            }

            .ga4-insights-container .share-report-button:hover {
                background-color: #e9ecef;
                transform: translateY(-1px);
            }

            .ga4-insights-container .share-report-button .dashicons {
                font-size: 16px;
                width: 16px;
                height: 16px;
                color: #4285f4;
                transition: color 0.2s ease;
            }

            .ga4-insights-container .share-report-button:hover .dashicons {
                color: #1a73e8;
            }

            .ga4-insights-container .popup-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(33, 33, 33, 0.8);
                z-index: 999;
                backdrop-filter: blur(6px);
                -webkit-backdrop-filter: blur(6px);
            }

            .ga4-insights-container .top-pages-table-wrapper {
                margin: 1em 0;
                overflow-x: auto;
            }

            .ga4-insights-container .top-pages-table {
                width: 100%;
                border-collapse: collapse;
                background: white;
                border-radius: 8px;
                overflow: hidden;
                box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            }

            .ga4-insights-container .top-pages-table th,
            .ga4-insights-container .top-pages-table td {
                padding: 12px 15px;
                text-align: left;
                border-bottom: 1px solid #eee;
            }

            .ga4-insights-container .top-pages-table th {
                background-color: #f8f9fa;
                color: #333;
                font-weight: 600;
                white-space: nowrap;
            }

            .ga4-insights-container .top-pages-table td {
                color: #444;
            }

            .ga4-insights-container .top-pages-table tr:last-child td {
                border-bottom: none;
            }

            .ga4-insights-container .top-pages-table td:first-child {
                max-width: 300px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .ga4-insights-container .top-pages-table .high-engagement {
                color: #28a745;
            }

            .ga4-insights-container .top-pages-table .low-engagement {
                color: #dc3545;
            }

            @media screen and (max-width: 768px) {
                .ga4-insights-container .top-pages-table {
                    display: block;
                    overflow-x: auto;
                    white-space: nowrap;
                }
                
                .ga4-insights-container #shareReportForm {
                    width: 98% !important;
                    max-width: 400px !important;
                }
            }

            .ga4-insights-container .share-form-description {
    font-size: 15px !important;
    text-align: center;
            }

            .ga4-insights-container #shareReportForm {
                background: white;
                padding: 25px;
                border-radius: 8px;
                position: relative;
                width: 90%;
                max-width: 500px;
                margin: 40px auto;
            }
        </style>';
    }

    public function generate_report_html($ga4_data, $comparison_data = null, $ai_insights = null) {
        // Process metrics
        $metrics_data = $this->process_metrics($ga4_data);
        $comparison_metrics = $comparison_data ? $this->process_metrics($comparison_data) : null;
        
        // Generate AI insights if not provided
        if (!$ai_insights) {
            $openai = new OpenAI($this->session_key);
            $ai_insights = $openai->generate_specific_insights($ga4_data, $user_email, $property_name);
            if (is_wp_error($ai_insights)) {
                $ai_insights = null;
            }
        }
        
        // Start building report HTML
        $report_html = '<div class="ga4-insights-report">';
        
        // Add report header
        $report_html .= $this->generate_report_header($ga4_data);
        
        // Add tabs navigation
        $report_html .= '
            <div class="ga4-insights-tabs">
                <button class="tab-button active" data-tab="dashboard">Insights</button>
                <button class="tab-button" data-tab="analytics">Metrics</button>
            </div>';
        
        // Dashboard Tab Content
        $report_html .= '<div class="tab-content dashboard active">';
        $report_html .= $this->generate_dashboard_overview($metrics_data, $comparison_metrics, $ga4_data, $ai_insights);
        $report_html .= '</div>';
        
        // Analytics Tab Content
        $report_html .= '<div class="tab-content analytics">';
        $report_html .= $this->generate_analytics_details($metrics_data, $comparison_metrics, $ga4_data);
        $report_html .= '</div>';
        
        // AI Insights Tab Content
        $report_html .= '<div class="tab-content ai-insights">';
        $report_html .= $this->generate_ai_insights_section($ai_insights);
        $report_html .= '</div>';
        
        $report_html .= '</div>'; // Close ga4-insights-report
        
        return $report_html;
    }
    
    private function generate_report_header($ga4_data) {
        $html = '<div class="report-header">';
        
        // Add title and property info with date range
        if (isset($ga4_data['dateRanges'][0])) {
            $start_date = date('M j, Y', strtotime($ga4_data['dateRanges'][0]['startDate']));
            $end_date = date('M j, Y', strtotime($ga4_data['dateRanges'][0]['endDate']));
            $html .= sprintf(
                '<h2>%s (%s - %s)</h2>',
                __('Analytics Report', 'ga4-insights-generator'),
                esc_html($start_date),
                esc_html($end_date)
            );
        } else {
            $html .= sprintf(
                '<h2>%s</h2>',
                __('Analytics Report', 'ga4-insights-generator')
            );
        }
        
        // Add date range info
        if (isset($ga4_data['dateRanges'][0])) {
            $start_date = date('M j, Y', strtotime($ga4_data['dateRanges'][0]['startDate']));
            $end_date = date('M j, Y', strtotime($ga4_data['dateRanges'][0]['endDate']));
            $html .= sprintf(
                '<div class="report-period">%s - %s</div>',
                esc_html($start_date),
                esc_html($end_date)
            );
        }
        
        // Add share button
        $html .= '<div class="share-report-section">';
        $html .= '<button class="share-report-button" onclick="ga4ShareReport()">';
        $html .= '<span class="dashicons dashicons-share"></span>';
        $html .= '</button>';
        $html .= '</div>';

        // Add popup overlay and form with property name
        $html .= '<div class="popup-overlay" id="sharePopupOverlay" onclick="ga4CloseSharePopup(event)">';
        $html .= '<div id="shareReportForm">';
        $html .= '<span class="share-form-close">&times;</span>';
        $html .= '<h3>' . __('Share Report', 'ga4-insights-generator') . '</h3>';
        $html .= '<p class="share-form-description">' . __('Enter up to 5 email addresses, separated by commas', 'ga4-insights-generator') . '</p>';
        $html .= '<input type="email" id="shareReportEmail" placeholder="' . __('email@example.com', 'ga4-insights-generator') . '">';
        
        // Add hidden inputs for associated email and property name
        $current_user_email = $this->get_current_user_ga4_email();
        $html .= '<input type="hidden" id="ga4_user_email" value="' . esc_attr($current_user_email) . '">';
        $html .= '<input type="hidden" id="ga4_property_name" value="' . esc_attr($ga4_data['propertyName'] ?? '') . '">';
        
        $html .= '<div id="shareFormMessage" class="share-form-message"></div>';
        $html .= '<button onclick="ga4SendReport()">' . __('Send', 'ga4-insights-generator') . '</button>';
        $html .= '</div>';
        $html .= '</div>';
        
        $html .= '</div>'; // Close report-header
        return $html;
    }
    
    private function generate_dashboard_overview($metrics_data, $comparison_metrics, $ga4_data, $ai_insights = null) {
        // Before calling OpenAI, ensure data is properly structured
        if ($comparison_metrics) {
            $ga4_data['comparison_data'] = [
                'metricHeaders' => $ga4_data['metricHeaders'],
                'rows' => $comparison_metrics,
                'dateRanges' => [
                    [
                        'startDate' => date('Y-m-d', strtotime('-' . ($this->report_period * 2) . ' days')),
                        'endDate' => date('Y-m-d', strtotime('-' . $this->report_period . ' days'))
                    ]
                ]
            ];
        }

        $openai = new OpenAI($this->session_key);
        $insights = $openai->generate_insights($ga4_data, $ga4_data['propertyId']);
        // Rest of the method...
    }
    
    private function generate_analytics_details($metrics_data, $comparison_metrics, $ga4_data) {
        $html = '<div class="analytics-details">';
        
        // Detailed Metrics Table
        $html .= '<div class="detailed-metrics">';
        $html .= '<h3>' . __('Detailed Metrics', 'ga4-insights-generator') . '</h3>';
        $html .= $this->generate_metrics_comparison_table($metrics_data, $comparison_metrics);
        $html .= '</div>';
        
        // All Pages Performance
        $html .= '<div class="pages-performance">';
        $html .= '<h3>' . __('Pages Performance', 'ga4-insights-generator') . '</h3>';
        $html .= $this->generate_pages_section($ga4_data);
        $html .= '</div>';
        
        $html .= '</div>'; // Close analytics-details
        return $html;
    }
    
    private function generate_metric_card($label, $metric_name, $current_value, $comparison_value = null, $batch_insight = null) {
        error_log(sprintf(
            'GA4 Insights - Generating metric card - Metric: %s, Current: %s, Comparison: %s, Batch Insight: %s',
            $metric_name,
            $current_value,
            $comparison_value,
            $batch_insight ? 'Available' : 'Not available'
        ));
        
        // Get the icon for this metric
        $icon = $this->get_metric_icon($metric_name);
        
        // Calculate percentage change
        $percentage_change = null;
        if ($comparison_value !== null && $comparison_value != 0) {
            $percentage_change = $this->calculate_percentage_change($current_value, $comparison_value, $metric_name);
        }
        
        // Use batch insight if available, otherwise generate individual insight
        if ($batch_insight !== null && is_array($batch_insight) && 
            isset($batch_insight['description']) && 
            isset($batch_insight['action']) && 
            isset($batch_insight['impact'])) {
            // Use batch-generated insight
            $insights = $batch_insight;
            error_log('GA4 Insights - Using batch-generated insight for metric: ' . $metric_name);
        } else {
            // Check if current value is zero before making individual request
            // Extract numeric value from formatted string (e.g., "0", "0.00%", "117,557", etc.)
            $numeric_current = $this->extract_numeric_value($current_value);
            
            // Only skip if we successfully extracted a value AND it's zero
            // If extraction failed (null), proceed anyway (might be a valid metric)
            if ($numeric_current !== null && abs($numeric_current) <= 0.0001) {
                // Skip generating insight for zero-value metrics - use fallback
                error_log(sprintf(
                    'GA4 Insights - Skipping individual insight generation for zero-value metric: %s (value: %s, extracted: %s)',
                    $metric_name,
                    $current_value,
                    $numeric_current
                ));
                $insights = $this->get_metric_fallback_content($metric_name, $current_value, $comparison_value, $percentage_change);
            } else {
                // Fallback to individual request (for backward compatibility or if batch failed)
                $openai = new OpenAI($this->session_key);
                $insights = $openai->generate_single_metric_insight(
                    $metric_name,
                    $current_value,
                    $comparison_value,
                    $percentage_change
                );
                error_log('GA4 Insights - Generated individual insight for metric: ' . $metric_name);
                
                // If OpenAI returned error or null, use fallback content
                if (is_wp_error($insights) || $insights === null || !is_array($insights)) {
                    error_log('GA4 Insights - OpenAI insight failed or unavailable, using fallback for metric: ' . $metric_name);
                    $insights = $this->get_metric_fallback_content($metric_name, $current_value, $comparison_value, $percentage_change);
                }
            }
        }
        
        // Log the insights received
        error_log('GA4 Insights - Metric card insights received: ' . json_encode($insights));
        
        // Convert metric name to data attribute format
        $metric_key = str_replace('-', '_', sanitize_title($metric_name));
        
        $html = '<div class="metric-card" data-metric="' . esc_attr($metric_key) . '">';
        
        // Main metric section
        $html .= '<div class="metric-header">';
        $html .= '<div class="metric-icon">' . $icon . '</div>';
        $html .= '<div class="metric-label"><h4>' . esc_html($label) . '</h4></div>';
        $html .= '</div>';
        
        $html .= '<div class="metric-data">';
        $html .= '<div class="metric-value"><h2>' . esc_html($current_value) . '</h2></div>';
        
        // Add comparison value if available
        if ($comparison_value !== null && $percentage_change !== null) {
            $change_class = $percentage_change >= 0 ? 'positive' : 'negative';
            $html .= '<div class="metric-change ' . $change_class . '">';
            $html .= ($percentage_change >= 0 ? '+' : '') . number_format($percentage_change, 1) . '%';
            $html .= '</div>';
        }
        $html .= '</div>'; // Close metric-data

        // Add insights section if available (now includes fallback content)
        if (is_array($insights) && !is_wp_error($insights)) {
            $html .= '<div class="metric-insights">';
            
            // Add description
            if (!empty($insights['description'])) {
                $html .= '<div class="metric-description">';
                $html .= '<p>' . esc_html($insights['description']) . '</p>';
                $html .= '</div>';
            }

            // Add action
            if (!empty($insights['action'])) {
                $html .= '<div class="metric-action">';
                $html .= '<p><strong>' . esc_html__('Recommended Action:', 'ga4-insights-generator') . '</strong>';
                $html .= '<span>' . esc_html($insights['action']) . '</span></p>';
                $html .= '</div>';
            }

            // Add impact
            if (!empty($insights['impact'])) {
                $html .= '<div class="metric-impact">';
                $html .= '<p><strong>' . esc_html__('Expected Impact:', 'ga4-insights-generator') . '</strong>';
                $html .= '<span>' . esc_html($insights['impact']) . '</span></p>';
                $html .= '</div>';
            }
            
            $html .= '</div>'; // Close metric-insights
        }
        
        $html .= '</div>'; // Close metric-card
        
        return $html;
    }

    /**
     * Extract numeric value from formatted string
     * 
     * @param string $value The formatted value
     * @return float|null The numeric value or null if not found
     */
    private function extract_numeric_value($value) {
        // Remove any commas and percentage signs
        $value = str_replace([',', '%'], '', $value);
        
        // Handle duration format (e.g., "3:20")
        if (preg_match('/^(\d+):(\d+)$/', $value, $matches)) {
            return (floatval($matches[1]) * 60) + floatval($matches[2]);
        }
        
        // Handle regular numeric values
        if (preg_match('/^[\d.]+$/', $value)) {
            return floatval($value);
        }
        
        // Try to extract any numeric value from the string
        if (preg_match('/^[\d,.]+/', $value, $matches)) {
            return floatval(str_replace(',', '', $matches[0]));
        }
        
        return null;
    }

    // Add new function to get metric icons
    private function get_metric_icon($metric_name) {
        $icons = [
            'screenPageViews' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M3 4H21C21.55 4 22 4.45 22 5V19C22 19.55 21.55 20 21 20H3C2.45 20 2 19.55 2 19V5C2 4.45 2.45 4 3 4ZM20 18V6H4V18H20ZM12 8C14.21 8 16 9.79 16 12C16 14.21 14.21 16 12 16C9.79 16 8 14.21 8 12C8 9.79 9.79 8 12 8ZM12 10C10.9 10 10 10.9 10 12C10 13.1 10.9 14 12 14C13.1 14 14 13.1 14 12C14 10.9 13.1 10 12 10Z" fill="#4285f4"/>
            </svg>',
            'activeUsers' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M16 11C17.66 11 18.99 9.66 18.99 8C18.99 6.34 17.66 5 16 5C14.34 5 13 6.34 13 8C13 9.66 14.34 11 16 11ZM8 11C9.66 11 10.99 9.66 10.99 8C10.99 6.34 9.66 5 8 5C6.34 5 5 6.34 5 8C5 9.66 6.34 11 8 11ZM8 13C5.67 13 1 14.17 1 16.5V19H15V16.5C15 14.17 10.33 13 8 13ZM16 13C15.71 13 15.38 13.02 15.03 13.05C16.19 13.89 17 15.02 17 16.5V19H23V16.5C23 14.17 18.33 13 16 13Z" fill="#4285f4"/>
            </svg>',
            'totalUsers' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M12 12C14.21 12 16 10.21 16 8C16 5.79 14.21 4 12 4C9.79 4 8 5.79 8 8C8 10.21 9.79 12 12 12ZM12 14C9.33 14 4 15.34 4 18V20H20V18C20 15.34 14.67 14 12 14Z" fill="#4285f4"/>
            </svg>',
            'newUsers' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M15 12C17.21 12 19 10.21 19 8C19 5.79 17.21 4 15 4C12.79 4 11 5.79 11 8C11 10.21 12.79 12 15 12ZM6 10V7H4V10H1V12H4V15H6V12H9V10H6ZM15 14C12.33 14 7 15.34 7 18V20H23V18C23 15.34 17.67 14 15 14Z" fill="#4285f4"/>
            </svg>',
            'sessions' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M3 13H5V11H3V13ZM3 17H5V15H3V17ZM3 9H5V7H3V9ZM7 13H21V11H7V13ZM7 17H21V15H7V17ZM7 7V9H21V7H7Z" fill="#4285f4"/>
            </svg>',
            'screenPageViewsPerSession' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M4 6H2V20C2 21.1 2.9 22 4 22H18V20H4V6ZM20 2H8C6.9 2 6 2.9 6 4V16C6 17.1 6.9 18 8 18H20C21.1 18 22 17.1 22 16V4C22 2.9 21.1 2 20 2ZM20 16H8V4H20V16ZM10 9H18V11H10V9ZM10 12H14V14H10V12ZM10 6H18V8H10V6Z" fill="#34a853"/>
            </svg>',
            'bounceRate' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M19 3H5C3.89 3 3 3.9 3 5V19C3 20.1 3.89 21 5 21H19C20.1 21 21 20.1 21 19V5C21 3.9 20.1 3 19 3ZM15 11H13V9H15V11ZM15 15H13V13H15V15ZM9 11H7V9H9V11ZM9 15H7V13H9V15Z" fill="#ea4335"/>
            </svg>',
            'averageSessionDuration' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M11.99 2C6.47 2 2 6.48 2 12C2 17.52 6.47 22 11.99 22C17.52 22 22 17.52 22 12C22 6.48 17.52 2 11.99 2ZM12 20C7.58 20 4 16.42 4 12C4 7.58 7.58 4 12 4C16.42 4 20 7.58 20 12C20 16.42 16.42 20 12 20ZM12.5 7H11V13L16.25 16.15L17 14.92L12.5 12.25V7Z" fill="#fbbc05"/>
            </svg>',
            'conversions' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M19 3H5C3.89 3 3 3.9 3 5V19C3 20.1 3.89 21 5 21H19C20.1 21 21 20.1 21 19V5C21 3.9 20.1 3 19 3ZM19 19H5V5H19V19ZM7 10H9V17H7V10ZM11 7H13V17H11V7ZM15 13H17V17H15V13Z" fill="#34a853"/>
                <circle cx="17" cy="7" r="3" fill="#ea4335"/>
            </svg>',
            'eventCount' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M17 12h-5v5h5v-5zM16 1v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2h-1V1h-2zm3 18H5V8h14v11z" fill="#4285f4"/>
            </svg>',
            'engagedSessions' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67V7z" fill="#34a853"/>
            </svg>',
            'acquisition' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M19 3H5C3.89 3 3 3.9 3 5V19C3 20.1 3.89 21 5 21H19C20.1 21 21 20.1 21 19V5C21 3.9 20.1 3 19 3ZM19 19H5V5H19V19ZM15 15H17V17H15V15ZM15 7H17V13H15V7ZM7 7H13V9H7V7ZM7 11H13V13H7V11ZM7 15H13V17H7V15Z" fill="#fbbc04"/>
            </svg>',
            'engagement_rate' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67V7z" fill="#4285f4"/>
            </svg>',
            'ecommerce_conversion_rate' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M19 3H5C3.89 3 3 3.9 3 5V19C3 20.1 3.89 21 5 21H19C20.1 21 21 20.1 21 19V5C21 3.9 20.1 3 19 3ZM19 19H5V5H19V19ZM7 10H9V17H7V10ZM11 7H13V17H11V7ZM15 13H17V17H15V13Z" fill="#34a853"/>
                <circle cx="17" cy="7" r="3" fill="#ea4335"/>
            </svg>',
            'assisted_conversions_share' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M19 3H5C3.89 3 3 3.9 3 5V19C3 20.1 3.89 21 5 21H19C20.1 21 21 20.1 21 19V5C21 3.9 20.1 3 19 3ZM19 19H5V5H19V19ZM7 10H9V17H7V10ZM11 7H13V17H11V7ZM15 13H17V17H15V13Z" fill="#34a853"/>
                <circle cx="17" cy="7" r="3" fill="#ea4335"/>
            </svg>',
            'roas' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M19 3H5C3.89 3 3 3.9 3 5V19C3 20.1 3.89 21 5 21H19C20.1 21 21 20.1 21 19V5C21 3.9 20.1 3 19 3ZM19 19H5V5H19V19ZM7 10H9V17H7V10ZM11 7H13V17H11V7ZM15 13H17V17H15V13Z" fill="#34a853"/>
                <circle cx="17" cy="7" r="3" fill="#ea4335"/>
            </svg>',
            'event_engagement_rate' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M19 3H5C3.89 3 3 3.9 3 5V19C3 20.1 3.89 21 5 21H19C20.1 21 21 20.1 21 19V5C21 3.9 20.1 3 19 3ZM19 19H5V5H19V19ZM7 10H9V17H7V10ZM11 7H13V17H11V7ZM15 13H17V17H15V13Z" fill="#34a853"/>
                <circle cx="17" cy="7" r="3" fill="#ea4335"/>
            </svg>',
            'feature_adoption_rate' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M19 3H5C3.89 3 3 3.9 3 5V19C3 20.1 3.89 21 5 21H19C20.1 21 21 20.1 21 19V5C21 3.9 20.1 3 19 3ZM19 19H5V5H19V19ZM7 10H9V17H7V10ZM11 7H13V17H11V7ZM15 13H17V17H15V13Z" fill="#34a853"/>
                <circle cx="17" cy="7" r="3" fill="#ea4335"/>
            </svg>',
            'drop_off_rate' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M19 3H5C3.89 3 3 3.9 3 5V19C3 20.1 3.89 21 5 21H19C20.1 21 21 20.1 21 19V5C21 3.9 20.1 3 19 3ZM19 19H5V5H19V19ZM7 10H9V17H7V10ZM11 7H13V17H11V7ZM15 13H17V17H15V13Z" fill="#34a853"/>
                <circle cx="17" cy="7" r="3" fill="#ea4335"/>
            </svg>',
            'tracked_event_conversion_rate' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M19 3H5C3.89 3 3 3.9 3 5V19C3 20.1 3.89 21 5 21H19C20.1 21 21 20.1 21 19V5C21 3.9 20.1 3 19 3ZM19 19H5V5H19V19ZM7 10H9V17H7V10ZM11 7H13V17H11V7ZM15 13H17V17H15V13Z" fill="#34a853"/>
                <circle cx="17" cy="7" r="3" fill="#ea4335"/>
            </svg>',
            'itemEngagementRate' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M19 3H5C3.89 3 3 3.9 3 5V19C3 20.1 3.89 21 5 21H19C20.1 21 21 20.1 21 19V5C21 3.9 20.1 3 19 3ZM15 11H13V9H15V11ZM15 15H13V13H15V15ZM9 11H7V9H9V11ZM9 15H7V13H9V15Z" fill="#ea4335"/>
            </svg>'
        ];

        if (isset($icons[$metric_name])) {
            return $icons[$metric_name];
        }

        if (isset($this->dynamic_metric_labels[$metric_name])) {
            return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M4 4H20C20.55 4 21 4.45 21 5V19C21 19.55 20.55 20 20 20H4C3.45 20 3 19.55 3 19V5C3 4.45 3.45 4 4 4ZM7 8V12H10V8H12V16H7V8ZM14 10H17V12H14V10ZM14 14H18V16H14V14Z" fill="#34a853"/>
            </svg>';
        }

        return '';
    }

    private function generate_ai_insights_section($ai_insights) {
        if (!$ai_insights || !is_array($ai_insights)) {
            error_log('GA4 Insights - Invalid or empty AI insights');
            return $this->get_fallback_ai_insights_section();
        }

        // Check if we have the new structure with 'overview'
        if (isset($ai_insights['overview']) && is_array($ai_insights['overview'])) {
            $html = '<div class="ai-insights-section">';
            $html .= '<h3>' . __('Analytics Overview', 'ga4-insights-generator') . '</h3>';
            $html .= '<div class="ai-insights-content">';
            $html .= '<ol class="ai-insights-list">';
            
            foreach ($ai_insights['overview'] as $insight) {
                if (!empty($insight)) {
                    $html .= sprintf(
                        '<li class="ai-insight-item"><div class="insight-content">%s</div></li>',
                        esc_html($insight)
                    );
                }
            }
            
            $html .= '</ol></div></div>';
            return $html;
        }
        
        // Handle legacy format where insights are in content string
        if (isset($ai_insights['content'])) {
            $insights_text = $ai_insights['content'];
        } else if (isset($ai_insights['choices'][0]['message']['content'])) {
            $insights_text = $ai_insights['choices'][0]['message']['content'];
        } else {
            error_log('GA4 Insights - No valid insights content found');
            return $this->get_fallback_ai_insights_section();
        }

        $html = '<div class="ai-insights-section">';
        $html .= '<h3>' . __('Analytics Overview', 'ga4-insights-generator') . '</h3>';
        $html .= '<div class="ai-insights-content">';
        
        // Split insights into an array and clean up
        $insights_array = array_values(array_filter(
            explode("\n", $insights_text),
            function($line) {
                $line = trim($line);
                return !empty($line) && 
                       (is_numeric(substr($line, 0, 1)) || 
                        strlen($line) > 10);
            }
        ));
        
        // Create an ordered list for the insights
        $html .= '<ol class="ai-insights-list">';
        $insight_count = 0;
        foreach ($insights_array as $insight) {
            // Remove any existing numbers or bullets at the start of the line
            $insight = preg_replace('/^[\d\.\-\s]+/', '', trim($insight));
            if (!empty($insight) && $insight_count < 5) {
                $html .= sprintf(
                    '<li class="ai-insight-item"><div class="insight-content">%s</div></li>',
                    esc_html($insight)
                );
                $insight_count++;
            }
        }
        $html .= '</ol>';
        
        $html .= '</div></div>';
        return $html;
    }

    /**
     * Get fallback AI insights section
     */
    private function get_fallback_ai_insights_section($metrics = null, $comparison_metrics = null) {
        // If metrics are not provided, return the static fallback as before
        if (!$metrics || !is_array($metrics)) {
            return '<div class="ai-insights-section">
                <h3>' . __('Analytics Overview', 'ga4-insights-generator') . '</h3>
                <div class="ai-insights-content">
                    <ol class="ai-insights-list">
                        <li class="ai-insight-item"><div class="insight-content">' . 
                            esc_html__('User engagement metrics show active interaction with the website content.', 'ga4-insights-generator') . 
                        '</div></li>
                        <li class="ai-insight-item"><div class="insight-content">' . 
                            esc_html__('Traffic patterns indicate opportunities for growth and optimization.', 'ga4-insights-generator') . 
                        '</div></li>
                        <li class="ai-insight-item"><div class="insight-content">' . 
                            esc_html__('Key performance indicators suggest areas for improvement.', 'ga4-insights-generator') . 
                        '</div></li>
                        <li class="ai-insight-item"><div class="insight-content">' . 
                            esc_html__('User behavior analysis reveals engagement patterns.', 'ga4-insights-generator') . 
                        '</div></li>
                        <li class="ai-insight-item"><div class="insight-content">' . 
                            esc_html__('Website metrics indicate potential for enhanced user experience.', 'ga4-insights-generator') . 
                        '</div></li>
                    </ol>
                </div>
            </div>';
        }
        // Dynamically generate fallback with key metrics and detailed explanations, including comparison if available
        $insights = array();
        $metric_keys = [
            'screenPageViews' => __('Page Views', 'ga4-insights-generator'),
            'activeUsers' => __('Active Users', 'ga4-insights-generator'),
            'sessions' => __('Sessions', 'ga4-insights-generator'),
            'bounceRate' => __('Bounce Rate', 'ga4-insights-generator'),
            'engagement_rate' => __('Engagement Rate', 'ga4-insights-generator'),
        ];
        $i = 0;
        foreach ($metric_keys as $key => $label) {
            if (isset($metrics[$key])) {
                $current = $this->format_metric_value($key, $metrics[$key]['total']);
                $previous = null;
                $change = null;
                if ($comparison_metrics && isset($comparison_metrics[$key])) {
                    $previous = $this->format_metric_value($key, $comparison_metrics[$key]['total']);
                    $change_val = $metrics[$key]['total'] - $comparison_metrics[$key]['total'];
                    if ($key === 'bounceRate' || $key === 'engagement_rate') {
                        $change = number_format($change_val, 1) . '%';
                    } else {
                        $change = $this->format_metric_value($key, $change_val);
                    }
                }
                // Compose detailed explanation
                switch ($key) {
                    case 'screenPageViews':
                        if ($previous !== null) {
                            $insights[] = sprintf(
                                esc_html__('Your website attracted %s page views this period, %s compared to the previous period (%s). This change %s your site\'s reach and content visibility. Monitoring page views helps you understand which topics or pages are most popular and can guide future content strategies to further increase engagement and site traffic.', 'ga4-insights-generator'),
                                $current,
                                ($change_val > 0 ? __('an increase', 'ga4-insights-generator') : ($change_val < 0 ? __('a decrease', 'ga4-insights-generator') : __('no change', 'ga4-insights-generator'))),
                                $previous,
                                ($change_val > 0 ? __('highlights growth in', 'ga4-insights-generator') : ($change_val < 0 ? __('suggests a drop in', 'ga4-insights-generator') : __('shows stability in', 'ga4-insights-generator')))
                            );
                        } else {
                            $insights[] = sprintf(
                                esc_html__('Your website attracted %s page views during this period, demonstrating the overall reach and visibility of your content to visitors. Monitoring page views helps you understand which topics or pages are most popular and can guide future content strategies to further increase engagement and site traffic.', 'ga4-insights-generator'),
                                $current
                            );
                        }
                        break;
                    case 'activeUsers':
                        if ($previous !== null) {
                            $insights[] = sprintf(
                                esc_html__('A total of %s active users engaged with your site, %s from %s in the previous period. This %s the number of unique individuals who interacted with your content. Tracking active users over time provides valuable insight into your audience growth and helps identify trends in user retention and acquisition.', 'ga4-insights-generator'),
                                $current,
                                ($change_val > 0 ? __('up', 'ga4-insights-generator') : ($change_val < 0 ? __('down', 'ga4-insights-generator') : __('the same as', 'ga4-insights-generator'))),
                                $previous,
                                ($change_val > 0 ? __('increase reflects', 'ga4-insights-generator') : ($change_val < 0 ? __('decrease signals', 'ga4-insights-generator') : __('consistency shows', 'ga4-insights-generator')))
                            );
                        } else {
                            $insights[] = sprintf(
                                esc_html__('A total of %s active users engaged with your site, reflecting the number of unique individuals who interacted with your content. Tracking active users over time provides valuable insight into your audience growth and helps identify trends in user retention and acquisition.', 'ga4-insights-generator'),
                                $current
                            );
                        }
                        break;
                    case 'sessions':
                        if ($previous !== null) {
                            $insights[] = sprintf(
                                esc_html__('There were %s sessions recorded, %s from %s in the previous period. This %s the total number of visits to your website. Each session indicates a user\'s journey, and analyzing session data can reveal patterns in how visitors navigate your site, which can inform improvements to user experience and site structure.', 'ga4-insights-generator'),
                                $current,
                                ($change_val > 0 ? __('up', 'ga4-insights-generator') : ($change_val < 0 ? __('down', 'ga4-insights-generator') : __('the same as', 'ga4-insights-generator'))),
                                $previous,
                                ($change_val > 0 ? __('increase highlights', 'ga4-insights-generator') : ($change_val < 0 ? __('decrease suggests', 'ga4-insights-generator') : __('consistency shows', 'ga4-insights-generator')))
                            );
                        } else {
                            $insights[] = sprintf(
                                esc_html__('There were %s sessions recorded, representing the total number of visits to your website. Each session indicates a user\'s journey, and analyzing session data can reveal patterns in how visitors navigate your site, which can inform improvements to user experience and site structure.', 'ga4-insights-generator'),
                                $current
                            );
                        }
                        break;
                    case 'bounceRate':
                        if ($previous !== null) {
                            $insights[] = sprintf(
                                esc_html__('The bounce rate for this period is %s, %s from %s previously. This %s the percentage of visitors who left after viewing only one page. A lower bounce rate often suggests that your content is engaging and encourages users to explore more, while a higher rate may indicate areas for improvement in content or navigation.', 'ga4-insights-generator'),
                                $current,
                                ($change_val < 0 ? __('down', 'ga4-insights-generator') : ($change_val > 0 ? __('up', 'ga4-insights-generator') : __('the same as', 'ga4-insights-generator'))),
                                $previous,
                                ($change_val < 0 ? __('improvement in', 'ga4-insights-generator') : ($change_val > 0 ? __('rise in', 'ga4-insights-generator') : __('stability in', 'ga4-insights-generator')))
                            );
                        } else {
                            $insights[] = sprintf(
                                esc_html__('The bounce rate for this period is %s, showing the percentage of visitors who left after viewing only one page. A lower bounce rate often suggests that your content is engaging and encourages users to explore more, while a higher rate may indicate areas for improvement in content or navigation.', 'ga4-insights-generator'),
                                $current
                            );
                        }
                        break;
                    case 'engagement_rate':
                        if ($previous !== null) {
                            $insights[] = sprintf(
                                esc_html__('Your engagement rate stands at %s, %s from %s in the previous period. This %s the proportion of sessions where users interacted meaningfully with your site. A strong engagement rate is a positive indicator of content relevance and user satisfaction, helping you identify what resonates most with your audience.', 'ga4-insights-generator'),
                                $current,
                                ($change_val > 0 ? __('up', 'ga4-insights-generator') : ($change_val < 0 ? __('down', 'ga4-insights-generator') : __('the same as', 'ga4-insights-generator'))),
                                $previous,
                                ($change_val > 0 ? __('increase highlights', 'ga4-insights-generator') : ($change_val < 0 ? __('decrease suggests', 'ga4-insights-generator') : __('consistency shows', 'ga4-insights-generator')))
                            );
                        } else {
                            $insights[] = sprintf(
                                esc_html__('Your engagement rate stands at %s, highlighting the proportion of sessions where users interacted meaningfully with your site. A strong engagement rate is a positive indicator of content relevance and user satisfaction, helping you identify what resonates most with your audience.', 'ga4-insights-generator'),
                                $current
                            );
                        }
                        break;
                }
            }
            $i++;
        }
        // If less than 5, fill with generic detailed insights
        while (count($insights) < 5) {
            $insights[] = esc_html__('Website metrics indicate potential for enhanced user experience. Regularly reviewing analytics helps you make informed decisions to optimize content, improve navigation, and ultimately achieve your site\'s goals more effectively.', 'ga4-insights-generator');
        }
        $html = '<div class="ai-insights-section">';
        $html .= '<h3>' . __('Analytics Overview', 'ga4-insights-generator') . '</h3>';
        $html .= '<div class="ai-insights-content">';
        $html .= '<ol class="ai-insights-list">';
        foreach ($insights as $insight) {
            $html .= '<li class="ai-insight-item"><div class="insight-content">' . esc_html($insight) . '</div></li>';
        }
        $html .= '</ol></div></div>';
        return $html;
    }

    private function calculate_percentage_change($current_value, $previous_value, $metric_key = '') {
        // Extract numeric values for comparison
        $current_numeric = $this->extract_numeric_value($current_value);
        $previous_numeric = $this->extract_numeric_value($previous_value);

        // Skip if values are not numeric or previous value is 0
        if ($current_numeric === null || $previous_numeric === null || $previous_numeric == 0) {
            return null;
        }

        // For bounce rate and other rate metrics, calculate absolute difference
        if (in_array($metric_key, ['bounceRate', 'engagement_rate', 'acquisition_rate'])) {
            return $current_numeric - $previous_numeric;
        }

        // For duration metrics, compare the seconds
        if ($metric_key === 'averageSessionDuration') {
            return (($current_numeric - $previous_numeric) / abs($previous_numeric)) * 100;
        }

        // For other metrics, calculate percentage change
        return (($current_numeric - $previous_numeric) / abs($previous_numeric)) * 100;
    }

    private function generate_overview_graph($ga4_data) {
        
        $analytics_data = array();
        
        if (isset($ga4_data['rows'])) {
            // First, find the date dimension index
            $date_index = null;
            foreach ($ga4_data['dimensionHeaders'] as $index => $header) {
                if ($header['name'] === 'date') {
                    $date_index = $index;
                    break;
                }
            }
            
            // Find metric indices
            $pageviews_index = null;
            $users_index = null;
            foreach ($ga4_data['metricHeaders'] as $index => $header) {
                if ($header['name'] === 'screenPageViews') {
                    $pageviews_index = $index;
                } elseif ($header['name'] === 'activeUsers') {
                    $users_index = $index;
                }
            }
            
            // Debug indices
            error_log('Indices - Date: ' . $date_index . ', Pageviews: ' . $pageviews_index . ', Users: ' . $users_index);
            
            // Process rows only if we have valid indices
            if ($date_index !== null && $pageviews_index !== null && $users_index !== null) {
                foreach ($ga4_data['rows'] as $row) {
                    $date = $row['dimensionValues'][$date_index]['value'];
                    $pageview_count = intval($row['metricValues'][$pageviews_index]['value']);
                    $user_count = intval($row['metricValues'][$users_index]['value']);
                    
                    // Debug logging removed
                    
                    if ($date) {
                        // Initialize the date in analytics_data if it doesn't exist
                        if (!isset($analytics_data[$date])) {
                            $analytics_data[$date] = array(
                                'pageviews' => 0,
                                'users' => 0
                            );
                        }
                        
                        // Add to the existing values instead of overwriting
                        $analytics_data[$date]['pageviews'] += $pageview_count;
                        $analytics_data[$date]['users'] += $user_count;
                    }
                }
            } else {
                error_log('Missing required dimension or metric indices');
                return ''; // Return empty string if indices are missing
            }
        }
        
        // Sort by date
        if (!empty($analytics_data)) {
            ksort($analytics_data);
            error_log('Sorted Analytics Data: ' . print_r($analytics_data, true));
        } else {
            error_log('No analytics data collected');
            return ''; // Return empty string if no data
        }
        
        // Format dates and determine date skip for x-axis
        $dates = array();
        $pageviews = array();
        $users = array();
        
        $date_count = count($analytics_data);
        // Show fewer dates if we have more than 7 days
        $date_skip = $date_count > 7 ? ceil($date_count / 7) : 1;
        
        $i = 0;
        foreach ($analytics_data as $date => $metrics) {
            // Always store the formatted date, even if we don't display it
            $formatted_date = date('M j', strtotime(
                substr($date, 0, 4) . '-' . 
                substr($date, 4, 2) . '-' . 
                substr($date, 6, 2)
            ));
            
            // Only show date label if it's a multiple of date_skip or the first/last date
            if ($i === 0 || $i === count($analytics_data) - 1 || $i % $date_skip === 0) {
                $dates[] = $formatted_date;
            } else {
                // Store the formatted date but mark it as hidden for display
                $dates[] = $formatted_date;
            }
            
            $pageviews[] = $metrics['pageviews'];
            $users[] = $metrics['users'];
            $i++;
        }

        // Validate arrays before calculating max
        if (empty($pageviews) || empty($users)) {
            error_log('No pageviews or users data available for graph');
            return ''; // Return empty string if no data
        }

        // Calculate max value and step size
        $max_pageviews = max($pageviews);
        $max_users = max($users);
        $max_value = max($max_pageviews, $max_users);
        
        if ($max_value <= 0) {
            error_log('Maximum value is zero or negative');
            return ''; // Return empty string if no valid data
        }
        
        // Round up max_value to next nice number
        $magnitude = pow(10, floor(log10($max_value)));
        $max_value = ceil($max_value / $magnitude) * $magnitude;
        
        // If max_value is much larger than actual values, adjust it down
        if ($max_value > 2 * max($max_pageviews, $max_users)) {
            $max_value = $magnitude;
        }
        
        $step = $max_value / 4;

        // Continue with graph generation...

        // Generate graph HTML...
        $graph_html = '<div class="ga4-insights-graph-container">';
        
        // Add graph header with legend
        $graph_html .= '<div class="graph-header">';
        $graph_html .= '<div class="graph-legend">';
        $graph_html .= '<span class="pageviews"><span class="legend-line"></span>Page Views</span>';
        $graph_html .= '<span class="users"><span class="legend-line"></span>Active Users</span>';
        $graph_html .= '</div>';
        $graph_html .= '</div>';

        // Create graph wrapper
        $graph_html .= '<div class="graph-wrapper">';
        
        // Add Y-axis labels
        $graph_html .= '<div class="y-axis">';
        for ($i = 0; $i <= 4; $i++) {
            $value = ($step * (4 - $i));
            $position = $i * 25;
            $graph_html .= sprintf(
                '<div class="y-label" style="top: %d%%">%s</div>',
                $position,
                $value >= 1000 ? number_format($value/1000, 1) . 'k' : number_format($value)
            );
        }
        $graph_html .= '</div>';

        // Add graph area with grid
        $graph_html .= '<div class="graph-area">';
        
        // Add grid lines
        for ($i = 0; $i <= 4; $i++) {
            $position = $i * 25;
            $graph_html .= sprintf(
                '<div class="grid-line" style="top: %d%%"></div>',
                $position
            );
        }

        // Create SVG for lines
        $graph_html .= '<svg viewBox="0 0 100 100" preserveAspectRatio="none">';
        
        // Generate line paths
        $pageviews_points = array();
        $users_points = array();
        
        $total_points = count($dates);
        
        // Add check to prevent division by zero
        if ($total_points <= 1) {
            // Return a message or empty graph if not enough data points
            return '<div class="ga4-insights-graph-container"><p>' . __('Not enough data to generate graph', 'ga4-insights-generator') . '</p></div>';
        }

        for ($i = 0; $i < $total_points; $i++) {
            // Calculate x position with safety check
            $x = ($total_points > 1) ? ($i / ($total_points - 1)) * 100 : 0;
            
            // Calculate Y positions with safety checks
            $pageviews_y = ($max_value > 0) ? 100 - (($pageviews[$i] / $max_value) * 100) : 0;
            $users_y = ($max_value > 0) ? 100 - (($users[$i] / $max_value) * 100) : 0;
            
            $pageviews_points[] = "$x,$pageviews_y";
            $users_points[] = "$x,$users_y";
        }

        // Add paths only if we have points
        if (!empty($pageviews_points) && !empty($users_points)) {
            // Add paths
            $graph_html .= sprintf(
                '<path class="pageviews-line" d="M%s" />',
                implode(' L', $pageviews_points)
            );
            $graph_html .= sprintf(
                '<path class="users-line" d="M%s" />',
                implode(' L', $users_points)
            );
        }

        // Add data points with safety checks
        for ($i = 0; $i < $total_points; $i++) {
            // Calculate positions with safety checks
            $x = ($total_points > 1) ? ($i / ($total_points - 1)) * 100 : 0;
            $pageviews_y = ($max_value > 0) ? 100 - (($pageviews[$i] / $max_value) * 100) : 0;
            $users_y = ($max_value > 0) ? 100 - (($users[$i] / $max_value) * 100) : 0;
            
            $graph_html .= sprintf(
                '<div class="data-point pageviews-point" style="left: %f%%; top: %f%%;" title="%s pageviews on %s"></div>',
                $x,
                $pageviews_y,
                number_format($pageviews[$i]),
                !empty($dates[$i]) ? $dates[$i] : date('M j', strtotime(
                    substr($date, 0, 4) . '-' . 
                    substr($date, 4, 2) . '-' . 
                    substr($date, 6, 2)
                ))
            );
            
            $graph_html .= sprintf(
                '<div class="data-point users-point" style="left: %f%%; top: %f%%;" title="%s users on %s"></div>',
                $x,
                $users_y,
                number_format($users[$i]),
                !empty($dates[$i]) ? $dates[$i] : date('M j', strtotime(
                    substr($date, 0, 4) . '-' . 
                    substr($date, 4, 2) . '-' . 
                    substr($date, 6, 2)
                ))
            );
        }

        $graph_html .= '</div>'; // Close graph-area

        // Update X-axis to only show labels where we have dates
        $graph_html .= '<div class="x-axis">';
        foreach ($dates as $date) {
            $graph_html .= sprintf(
                '<div class="x-label%s">%s</div>',
                empty($date) ? ' empty' : '',
                $date
            );
        }
        $graph_html .= '</div>';

        $graph_html .= '</div>'; // Close graph-wrapper
        $graph_html .= '</div>'; // Close container

        return $graph_html;
    }

    /**
     * Generate top pages table
     * 
     * @param array $ga4_data The GA4 data
     * @param int $limit Number of pages to show
     * @return string HTML for top pages table
     */
    /**
     * Generate AI Traffic section HTML
     *
     * @param array|null $ai_traffic_data AI traffic data from GA4 or null
     * @return string HTML for AI traffic section
     */
    private function generate_ai_traffic_section($ai_traffic_data = null) {
        $html = '<div class="ai-traffic-section" style="margin-top: 40px; padding: 20px; background: #f8f9fa; border-radius: 8px;">';
        $html .= '<h3 style="margin-bottom: 20px; color: #333;">' . __('AI Traffic Insights', 'ga4-insights-generator') . '</h3>';
        
        $total_sessions = isset($ai_traffic_data['total_sessions']) ? (int) $ai_traffic_data['total_sessions'] : 0;
        $total_users = isset($ai_traffic_data['total_users']) ? (int) $ai_traffic_data['total_users'] : 0;

        if (!$ai_traffic_data || is_wp_error($ai_traffic_data) || $total_sessions === 0) {
            $html .= '<div class="ai-traffic-message" style="padding: 15px; background: #fff; border-left: 4px solid #0073aa; margin-bottom: 20px;">';
            
            if (is_wp_error($ai_traffic_data)) {
                $html .= '<p style="margin: 0; color: #666; font-weight: 500;">' . __('Unable to fetch AI traffic data', 'ga4-insights-generator') . '</p>';
                $html .= '<p style="margin-top: 10px; margin-bottom: 0; color: #888; font-size: 14px;">' . esc_html($ai_traffic_data->get_error_message()) . '</p>';
            } elseif ($ai_traffic_data && isset($ai_traffic_data['message'])) {
                $html .= '<div style="margin: 0; color: #666;">' . wp_kses_post($ai_traffic_data['message']) . '</div>';
            } else {
                $html .= '<p style="margin: 0; color: #666; font-weight: 500;">' . __('No AI referral traffic detected for this date range', 'ga4-insights-generator') . '</p>';
            }
            
            $html .= '<div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee;">';
            $html .= '<p style="margin: 0 0 10px 0; font-size: 14px; color: #333; font-weight: 500;">' . __('What we check:', 'ga4-insights-generator') . '</p>';
            $html .= '<p style="margin: 0; font-size: 14px; color: #666; line-height: 1.6;">' .
                __('Our tool scans your GA4 property for referral traffic coming from AI assistant domains, including chatgpt, openai, perplexity, claude.ai, bard.google, gemini.google, ai.google, you.com, poe.com, phind.com, copilot.microsoft, brave.com, arc.net, neeva, humata.ai, andisearch.com, and more. No extra setup or tagging is required — sessions will show up automatically.', 'ga4-insights-generator') .
                '</p>';

            if ($ai_traffic_data && isset($ai_traffic_data['tracked_sources']) && is_array($ai_traffic_data['tracked_sources'])) {
                $html .= '<p style="margin-top: 12px; font-size: 13px; color: #888;">';
                $html .= esc_html__('Tracked sources include:', 'ga4-insights-generator') . ' ';
                $html .= esc_html(implode(', ', $ai_traffic_data['tracked_sources']));
                $html .= '</p>';
            }

            $html .= '<p style="margin-top: 12px; margin-bottom: 0; font-size: 13px; color: #888;">';
            $html .= __('If you believe AI traffic should be appearing but doesn’t, please verify that your GA4 property isn’t filtering referral data and try increasing the date range.<br>If you need help configuring Google Analytics to track AI traffic, feel free to contact us at <a href="mailto:hello@thrivemattic.com">hello@thrivemattic.com</a>.');
            $html .= '</p>';
            $html .= '</div>';
            $html .= '</div>';
            $html .= '</div>';
            return $html;
        }
        
        // Summary cards
        $html .= '<div class="ai-traffic-summary" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 30px;">';
        
        $html .= '<div class="ai-traffic-card" style="background: #fff; padding: 20px; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">';
        $html .= '<div style="font-size: 24px; font-weight: bold; color: #0073aa; margin-bottom: 5px;">' . number_format($total_sessions) . '</div>';
        $html .= '<div style="color: #666; font-size: 14px;">' . __('AI Sessions', 'ga4-insights-generator') . '</div>';
        $html .= '</div>';
        
        $html .= '<div class="ai-traffic-card" style="background: #fff; padding: 20px; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">';
        $html .= '<div style="font-size: 24px; font-weight: bold; color: #28a745; margin-bottom: 5px;">' . number_format($total_users) . '</div>';
        $html .= '<div style="color: #666; font-size: 14px;">' . __('AI Traffic Users', 'ga4-insights-generator') . '</div>';
        $html .= '</div>';
        
        $html .= '<div class="ai-traffic-card" style="background: #fff; padding: 20px; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">';
        $total_page_views = isset($ai_traffic_data['total_page_views']) ? (int) $ai_traffic_data['total_page_views'] : 0;
        $html .= '<div style="font-size: 24px; font-weight: bold; color: #ff6b35; margin-bottom: 5px;">' . number_format($total_page_views) . '</div>';
        $html .= '<div style="color: #666; font-size: 14px;">' . __('Page Views', 'ga4-insights-generator') . '</div>';
        $html .= '</div>';
        
        $total_engaged = isset($ai_traffic_data['total_engaged_sessions']) ? (int) $ai_traffic_data['total_engaged_sessions'] : 0;
        if ($total_engaged > 0) {
            $engagement_rate = $total_sessions > 0 ? ($total_engaged / $total_sessions) * 100 : 0;
            $html .= '<div class="ai-traffic-card" style="background: #fff; padding: 20px; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">';
            $html .= '<div style="font-size: 24px; font-weight: bold; color: #673ab7; margin-bottom: 5px;">' . number_format($engagement_rate, 1) . '%</div>';
            $html .= '<div style="color: #666; font-size: 14px;">' . __('Engagement Rate', 'ga4-insights-generator') . '</div>';
            $html .= '</div>';
        }

        $total_conversions = isset($ai_traffic_data['total_conversions']) ? (float) $ai_traffic_data['total_conversions'] : 0.0;
        if ($total_conversions > 0) {
            $html .= '<div class="ai-traffic-card" style="background: #fff; padding: 20px; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">';
            $html .= '<div style="font-size: 24px; font-weight: bold; color: #d7263d; margin-bottom: 5px;">' . number_format_i18n($total_conversions, 2) . '</div>';
            $html .= '<div style="color: #666; font-size: 14px;">' . __('Conversions', 'ga4-insights-generator') . '</div>';
            $html .= '</div>';
        }

        $html .= '</div>'; // Close summary
        
        // Top AI referrers
        if (!empty($ai_traffic_data['sources'])) {
            $html .= '<div class="ai-traffic-sources" style="margin-bottom: 30px;">';
            $html .= '<h4 style="margin-bottom: 15px; color: #333;">' . __('Top AI Referrers', 'ga4-insights-generator') . '</h4>';
            $html .= '<div style="background: #fff; border-radius: 6px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">';
            $html .= '<table style="width: 100%; border-collapse: collapse;">';
            $html .= '<thead style="background: #f1f1f1;">';
            $html .= '<tr>';
            $html .= '<th style="padding: 12px; text-align: left; border-bottom: 2px solid #ddd;">' . __('Source', 'ga4-insights-generator') . '</th>';
            $html .= '<th style="padding: 12px; text-align: left; border-bottom: 2px solid #ddd;">' . __('Medium', 'ga4-insights-generator') . '</th>';
            $html .= '<th style="padding: 12px; text-align: center; border-bottom: 2px solid #ddd;">' . __('Sessions', 'ga4-insights-generator') . '</th>';
            $html .= '<th style="padding: 12px; text-align: center; border-bottom: 2px solid #ddd;">' . __('Users', 'ga4-insights-generator') . '</th>';
            $html .= '<th style="padding: 12px; text-align: center; border-bottom: 2px solid #ddd;">' . __('Page Views', 'ga4-insights-generator') . '</th>';
            $html .= '<th style="padding: 12px; text-align: center; border-bottom: 2px solid #ddd;">' . __('Engagement Rate', 'ga4-insights-generator') . '</th>';
            $html .= '<th style="padding: 12px; text-align: center; border-bottom: 2px solid #ddd;">' . __('Conversion Rate', 'ga4-insights-generator') . '</th>';
            $html .= '</tr>';
            $html .= '</thead>';
            $html .= '<tbody>';
            
            foreach (array_slice($ai_traffic_data['sources'], 0, 10) as $source_row) {
                $engagement_rate = isset($source_row['engagement_rate']) ? number_format($source_row['engagement_rate'], 1) . '%' : __('n/a', 'ga4-insights-generator');
                $conversion_rate = isset($source_row['conversion_rate']) ? number_format($source_row['conversion_rate'], 2) . '%' : __('n/a', 'ga4-insights-generator');
                $html .= '<tr style="border-bottom: 1px solid #eee;">';
                $html .= '<td style="padding: 12px;">' . esc_html($source_row['source']) . '</td>';
                $html .= '<td style="padding: 12px;">' . esc_html($source_row['medium']) . '</td>';
                $html .= '<td style="padding: 12px; text-align: center;">' . number_format($source_row['sessions']) . '</td>';
                $html .= '<td style="padding: 12px; text-align: center;">' . number_format($source_row['users']) . '</td>';
                $html .= '<td style="padding: 12px; text-align: center;">' . number_format($source_row['pageviews']) . '</td>';
                $html .= '<td style="padding: 12px; text-align: center;">' . esc_html($engagement_rate) . '</td>';
                $html .= '<td style="padding: 12px; text-align: center;">' . esc_html($conversion_rate) . '</td>';
                $html .= '</tr>';
            }
            
            $html .= '</tbody>';
            $html .= '</table>';
            $html .= '</div>';
            $html .= '</div>';
        }
        
        // Top landing pages
        if (!empty($ai_traffic_data['landing_pages'])) {
            $html .= '<div class="ai-traffic-pages">';
            $html .= '<h4 style="margin-bottom: 15px; color: #333;">' . __('Top Landing Pages from AI Sources', 'ga4-insights-generator') . '</h4>';
            $html .= '<div style="background: #fff; border-radius: 6px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">';
            $html .= '<table style="width: 100%; border-collapse: collapse;">';
            $html .= '<thead style="background: #f1f1f1;">';
            $html .= '<tr>';
            $html .= '<th style="padding: 12px; text-align: left; border-bottom: 2px solid #ddd;">' . __('Page', 'ga4-insights-generator') . '</th>';
            $html .= '<th style="padding: 12px; text-align: center; border-bottom: 2px solid #ddd;">' . __('Sessions', 'ga4-insights-generator') . '</th>';
            $html .= '<th style="padding: 12px; text-align: center; border-bottom: 2px solid #ddd;">' . __('Users', 'ga4-insights-generator') . '</th>';
            $html .= '<th style="padding: 12px; text-align: center; border-bottom: 2px solid #ddd;">' . __('Top AI Source', 'ga4-insights-generator') . '</th>';
            $html .= '<th style="padding: 12px; text-align: center; border-bottom: 2px solid #ddd;">' . __('Engagement Rate', 'ga4-insights-generator') . '</th>';
            $html .= '</tr>';
            $html .= '</thead>';
            $html .= '<tbody>';
            
            foreach (array_slice($ai_traffic_data['landing_pages'], 0, 10) as $page) {
                $engagement_rate = isset($page['engagement_rate']) ? number_format($page['engagement_rate'], 1) . '%' : __('n/a', 'ga4-insights-generator');
                $html .= '<tr style="border-bottom: 1px solid #eee;">';
                $html .= '<td style="padding: 12px;">';
                $html .= '<div style="font-weight: 500; margin-bottom: 5px;">' . esc_html($page['title'] ?: $page['landing_page']) . '</div>';
                $html .= '<div style="font-size: 12px; color: #888;">' . esc_html($page['landing_page']) . '</div>';
                $html .= '</td>';
                $html .= '<td style="padding: 12px; text-align: center;">' . number_format($page['sessions']) . '</td>';
                $html .= '<td style="padding: 12px; text-align: center;">' . number_format($page['users']) . '</td>';
                $html .= '<td style="padding: 12px; text-align: center;">' . esc_html($page['top_source']) . '</td>';
                $html .= '<td style="padding: 12px; text-align: center;">' . esc_html($engagement_rate) . '</td>';
                $html .= '</tr>';
            }
            
            $html .= '</tbody>';
            $html .= '</table>';
            $html .= '</div>';
            $html .= '</div>';
        }
        
        $html .= '</div>'; // Close ai-traffic-section
        
        return $html;
    }

    private function generate_top_pages_table($ga4_data, $limit = 5) {
        // Process metrics to get page-specific data
        $pages = array();
        
        if (!isset($ga4_data['rows']) || !isset($ga4_data['dimensionHeaders']) || !isset($ga4_data['metricHeaders'])) {
            error_log('GA4 Insights - Missing required data for top pages table');
            return '';
        }

        // Find indices for dimensions and metrics
        $path_index = null;
        $title_index = null;
        foreach ($ga4_data['dimensionHeaders'] as $index => $header) {
            if ($header['name'] === 'pagePath') {
                $path_index = $index;
            } elseif ($header['name'] === 'pageTitle') {
                $title_index = $index;
            }
        }

        $pageviews_index = null;
        $users_index = null;
        $sessions_index = null;
        $engaged_sessions_index = null;
        foreach ($ga4_data['metricHeaders'] as $index => $header) {
            switch ($header['name']) {
                case 'screenPageViews':
                    $pageviews_index = $index;
                    break;
                case 'totalUsers':
                    $users_index = $index;
                    break;
                case 'sessions':
                    $sessions_index = $index;
                    break;
                case 'engagedSessions':
                    $engaged_sessions_index = $index;
                    break;
            }
        }

        // Aggregate metrics by page
        foreach ($ga4_data['rows'] as $row) {
            $path = $row['dimensionValues'][$path_index]['value'];
            $title = $row['dimensionValues'][$title_index]['value'];

            if (!isset($pages[$path])) {
                $pages[$path] = array(
                    'path' => $path,
                    'title' => $title,
                    'pageviews' => 0,
                    'users' => 0,
                    'sessions' => 0,
                    'engagedSessions' => 0
                );
            }

            $pages[$path]['pageviews'] += intval($row['metricValues'][$pageviews_index]['value']);
            $pages[$path]['users'] += intval($row['metricValues'][$users_index]['value']);
            $pages[$path]['sessions'] += intval($row['metricValues'][$sessions_index]['value']);
            $pages[$path]['engagedSessions'] += intval($row['metricValues'][$engaged_sessions_index]['value']);
        }

        // Sort pages by pageviews
        uasort($pages, function($a, $b) {
            return $b['pageviews'] - $a['pageviews'];
        });

        // Take top N pages
        $pages = array_slice($pages, 0, $limit);

        // Generate table HTML
        $html = '<div class="top-pages-table-wrapper">';
        $html .= '<table class="top-pages-table">';
        $html .= '<thead><tr>';
        $html .= '<th>' . __('Page', 'ga4-insights-generator') . '</th>';
        $html .= '<th>' . __('Views', 'ga4-insights-generator') . '</th>';
        $html .= '<th>' . __('Users', 'ga4-insights-generator') . '</th>';
        $html .= '<th>' . __('Bounce Rate', 'ga4-insights-generator') . '</th>';
        $html .= '<th>' . __('Avg. Duration', 'ga4-insights-generator') . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($pages as $page) {
            // Calculate bounce rate
            $bounce_rate = 0;
            if ($page['sessions'] > 0) {
                $bounce_rate = 100 - (($page['engagedSessions'] / $page['sessions']) * 100);
            }

            // Determine bounce rate class
            $bounce_class = '';
            if ($bounce_rate < 40) {
                $bounce_class = 'high-engagement';
            } elseif ($bounce_rate > 70) {
                $bounce_class = 'low-engagement';
            }

            $html .= sprintf(
                '<tr>
                    <td data-label="%s" title="%s">%s</td>
                    <td data-label="%s">%s</td>
                    <td data-label="%s">%s</td>
                    <td data-label="%s" class="%s">%s%%</td>
                    <td data-label="%s">%s</td>
                </tr>',
                __('Page', 'ga4-insights-generator'),
                esc_attr($page['path']),
                esc_html($page['title'] ?: $page['path']),
                __('Views', 'ga4-insights-generator'),
                number_format($page['pageviews']),
                __('Users', 'ga4-insights-generator'),
                number_format($page['users']),
                __('Bounce Rate', 'ga4-insights-generator'),
                $bounce_class,
                number_format($bounce_rate, 1),
                __('Avg. Duration', 'ga4-insights-generator'),
                isset($page['avgDuration']) ? $this->format_duration($page['avgDuration']) : '0:00'
            );
        }

        $html .= '</tbody></table></div>';

        return $html;
    }

    private function generate_metrics_comparison_table($metrics_data, $comparison_metrics) {
        // Implementation of generate_metrics_comparison_table method
        // This method should return the HTML for the metrics comparison table
        return '';
    }

    private function generate_pages_section($ga4_data) {
        // Implementation of generate_pages_section method
        // This method should return the HTML for the pages section
        return '';
    }

    // Inside generate_metrics_grid method
    private function generate_metrics_grid($metrics_data, $comparison_metrics = null) {
        $metric_order = [
            // Engagement Metrics
            'screenPageViews' => 'Page Views',
            'averageSessionDuration' => 'Avg. Session Duration',
            'screenPageViewsPerSession' => 'Pages per Session',
            'bounceRate' => 'Bounce Rate',
            
            // User Metrics  
            'activeUsers' => 'Active Users',
            'totalUsers' => 'Total Users',
            'newUsers' => 'New Users',
            
            // Session Metrics
            'sessions' => 'Sessions',
            'engagedSessions' => 'Engaged Sessions',
            'engagement_rate' => 'Engagement Rate',
            
            // Conversion Metrics
            'conversions' => 'Conversions',
            'eventCount' => 'Total Events',
            'event_engagement_rate' => 'Event Engagement Rate',
            'tracked_event_conversion_rate' => 'Tracked Event Conversion Rate',
            
            // Advanced metrics (only shown for paid users) - now dynamically loaded based on website_type
            'ecommerceConversionRate' => 'Ecommerce Conversion Rate',
            'user_property_share' => 'Returning Users Share',
            'itemEngagementRate' => 'Item Engagement Rate'
        ];
        
        if (!empty($this->dynamic_metric_labels)) {
            foreach ($this->dynamic_metric_labels as $dynamic_key => $label) {
                $metric_order[$dynamic_key] = $label;
            }
        }
        
        // Collect all metrics data for batch processing
        $batch_metrics_data = [];
        $metrics_to_generate = [];
        
        foreach ($metric_order as $metric_key => $label) {
            // Only show advanced metrics if they exist in the data
            if (isset($metrics_data[$metric_key])) {
                $current_value = $metrics_data[$metric_key]['total'];
                $comparison_value = null;
                $percentage_change = null;

                if ($comparison_metrics && isset($comparison_metrics[$metric_key])) {
                    $comparison_value = $comparison_metrics[$metric_key]['total'];
                    if ($comparison_value != 0) {
                        $percentage_change = $this->calculate_percentage_change($current_value, $comparison_value, $metric_key);
                    }
                }

                // Prepare data for batch request
                $batch_metrics_data[$metric_key] = [
                    'label' => $label,
                    'current_value' => $current_value,
                    'previous_value' => $comparison_value,
                    'percentage_change' => $percentage_change
                ];

                // Store formatted values for card generation
                $metrics_to_generate[$metric_key] = [
                    'label' => $label,
                    'current_value_formatted' => $this->format_metric_value($metric_key, $current_value),
                    'comparison_value_formatted' => $comparison_value ? $this->format_metric_value($metric_key, $comparison_value) : null,
                    'current_value' => $current_value,
                    'comparison_value' => $comparison_value,
                    'percentage_change' => $percentage_change
                ];
            }
        }

        // Generate all metric insights in a single batch OpenAI request (using GPT-4)
        $batch_insights = null;
        if (!empty($batch_metrics_data)) {
            $openai = new OpenAI($this->session_key);
            $admin_notified = false;
            $batch_insights = $openai->generate_batch_metric_insights($batch_metrics_data, $admin_notified);
            
            if (is_wp_error($batch_insights)) {
                error_log('GA4 Insights - Batch metric insights failed in generate_metrics_grid, falling back to individual requests: ' . $batch_insights->get_error_message());
                $batch_insights = null; // Will fall back to individual requests
            } else {
                error_log('GA4 Insights - Batch metric insights generated successfully in generate_metrics_grid for ' . count($batch_insights) . ' metrics');
            }
        }
        
        $html = '<div class="metrics-grid">';
        
        // Filter out zero-value metrics before generating cards
        // Only include metrics that have batch insights OR are non-zero
        $filtered_metrics_to_generate = [];
        foreach ($metrics_to_generate as $metric_key => $metric_data) {
            $current_value = $metric_data['current_value'] ?? 0;
            
            // Include metric if:
            // 1. It has batch insights (was sent to OpenAI and has value), OR
            // 2. Current value is non-zero (above threshold)
            if (isset($batch_insights[$metric_key]) || abs($current_value) > 0.0001) {
                $filtered_metrics_to_generate[$metric_key] = $metric_data;
            } else {
                error_log(sprintf(
                    'GA4 Insights - Skipping zero-value metric card: %s (value: %s)',
                    $metric_key,
                    $current_value
                ));
            }
        }

        // Generate metric cards using batch insights if available, otherwise fall back to individual requests
        foreach ($filtered_metrics_to_generate as $metric_key => $metric_data) {
            $html .= $this->generate_metric_card(
                $metric_data['label'],
                $metric_key,
                $metric_data['current_value_formatted'],
                $metric_data['comparison_value_formatted'],
                $batch_insights[$metric_key] ?? null // Pass batch insight if available
            );
        }

        $html .= '</div>';
        return $html;
    }

    /**
     * Get fallback content for a metric when OpenAI is not available
     * 
     * @param string $metric_name The metric name
     * @param string $current_value Formatted current value
     * @param string|null $comparison_value Formatted comparison value
     * @param float|null $percentage_change Percentage change
     * @return array Fallback insight content
     */
    private function get_metric_fallback_content($metric_name, $current_value, $comparison_value = null, $percentage_change = null) {
        // Use provided percentage change if available, otherwise calculate it
        $calc_percentage_change = $percentage_change;
        if ($calc_percentage_change === null && $comparison_value !== null) {
            // Extract raw numeric value for percentage calculation
            $raw_current = $this->extract_numeric_value($current_value) ?? 0;
            $raw_comparison = $this->extract_numeric_value($comparison_value) ?? 0;
            
            // Calculate percentage change if we have comparison
            if ($raw_comparison > 0) {
                $calc_percentage_change = (($raw_current - $raw_comparison) / $raw_comparison) * 100;
            }
        }
        
        // Build change text for fallback content
        $trend = $calc_percentage_change && $calc_percentage_change > 0 ? 'increased' : ($calc_percentage_change && $calc_percentage_change < 0 ? 'decreased' : 'changed');
        $change_text = $calc_percentage_change !== null ? sprintf(" has %s by %.1f%%", $trend, abs($calc_percentage_change)) : '';
        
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
            'activeUsers' => [
                'description' => "Active users{$change_text}. Current users: {$current_value}.",
                'action' => "Enhance user engagement and retention strategies.",
                'impact' => "Increased active user base and improved engagement."
            ],
            'engagedSessions' => [
                'description' => "Engaged sessions{$change_text}. Current sessions: {$current_value}.",
                'action' => "Improve content quality and user experience to increase engagement.",
                'impact' => "Higher engagement rates and better user satisfaction."
            ],
            'engagement_rate' => [
                'description' => "Engagement rate{$change_text}. Current rate: {$current_value}.",
                'action' => "Focus on creating more engaging content and improving user experience.",
                'impact' => "Improved user engagement and longer session durations."
            ],
            'screenPageViewsPerSession' => [
                'description' => "Pages per session{$change_text}. Current: {$current_value}.",
                'action' => "Improve internal linking and content discovery to encourage more page views.",
                'impact' => "Increased page views per session and better content exploration."
            ],
            'eventCount' => [
                'description' => "Event count{$change_text}. Current events: {$current_value}.",
                'action' => "Analyze event tracking implementation and optimize user interactions.",
                'impact' => "Better understanding of user behavior and improved tracking."
            ],
            'event_engagement_rate' => [
                'description' => "Event engagement rate{$change_text}. Current rate: {$current_value}.",
                'action' => "Optimize event tracking and improve user interaction points.",
                'impact' => "Better event tracking and improved user engagement measurement."
            ],
            'tracked_event_conversion_rate' => [
                'description' => "Tracked event conversion rate{$change_text}. Current rate: {$current_value}.",
                'action' => "Review conversion tracking setup and optimize conversion events.",
                'impact' => "Improved conversion tracking accuracy and better ROI measurement."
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

    // Add new method to calculate engagement rate
    private function calculate_engagement_rate($metrics) {
        if (!isset($metrics['engagedSessions']['total']) || !isset($metrics['sessions']['total'])) {
            return '0%';
        }

        $engaged_sessions = $metrics['engagedSessions']['total'];
        $total_sessions = $metrics['sessions']['total'];

        if ($total_sessions == 0) {
            return '0%';
        }

        $engagement_rate = ($engaged_sessions / $total_sessions) * 100;
        return number_format($engagement_rate, 1) . '%';
    }

    // Add method to calculate retention rate
    // private function calculate_retention_rate($metrics) {
    //     if (!isset($metrics['totalUsers']['total']) || !isset($metrics['newUsers']['total'])) {
    //         return '0%';
    //     }

    //     $total_users = $metrics['totalUsers']['total'];
    //     $new_users = $metrics['newUsers']['total'];
    //     $returning_users = $total_users - $new_users;

    //     if ($total_users == 0) {
    //         return '0%';
    //     }

    //     $retention_rate = ($returning_users / $total_users) * 100;
    //     return number_format($retention_rate, 1) . '%';
    // }

    // In the generate_report_html method, update how metrics are passed to the email template
    private function prepare_metrics_for_email($metrics_data, $comparison_metrics = null) {
        $prepared_metrics = [];
        
        foreach ($metrics_data as $metric_key => $metric_data) {
            $current_value = $this->format_metric_value($metric_key, $metric_data['total']);
            $comparison_value = null;
            $change = null;
            
            if ($comparison_metrics && isset($comparison_metrics[$metric_key])) {
                $comparison_value = $this->format_metric_value($metric_key, $comparison_metrics[$metric_key]['total']);
                $percentage_change = $this->calculate_percentage_change($current_value, $comparison_value, $metric_key);
                if ($percentage_change !== null) {
                    $change = ($percentage_change >= 0 ? '+' : '') . number_format($percentage_change, 1) . '%';
                }
            }
            
            $prepared_metrics[] = [
                'label' => $this->get_metric_label($metric_key),
                'value' => $current_value,
                'change' => $change,
                'description' => $this->get_metric_description($metric_key),
                'action' => $this->get_metric_action($metric_key),
                'impact' => $this->get_metric_impact($metric_key)
            ];
        }
        
        return $prepared_metrics;
    }

    /**
     * Set property details for the current instance
     *
     * @param array $details Property details including property_id and property_name
     */
    public function set_property_details($details) {
        $this->property_id = $details['property_id'] ?? null;
        $this->property_name = $details['property_name'] ?? null;
        $this->current_user_email = $details['user_email'] ?? null;
    }

    private function calculate_additional_metrics($data) {
        $metrics = array();
        
        // Event Conversion Rate
        // $metrics['event_conversion_rate'] = $data['sessions'] > 0 ? 
        //     number_format(($data['conversions'] / $data['sessions']) * 100, 2) . '%' : '0%';
        
        // Event Engagement Rate
        $metrics['event_engagement_rate'] = $data['sessions'] > 0 ? 
            number_format($data['eventCount'] / $data['sessions'], 2) : '0';
        
        return $metrics;
    }

    private function format_report_data($ga4_data) {
        $processed_data = array();
        
        // Process basic metrics
        foreach ($ga4_data['metricHeaders'] as $index => $header) {
            $metric_name = $header['name'];
            $total = 0;
            
            foreach ($ga4_data['rows'] ?? [] as $row) {
                $value = floatval($row['metricValues'][$index]['value']);
                $total += $value;
            }
            
            $processed_data[$metric_name] = $total;
        }
        
        // Add calculated metrics
        $additional_metrics = $this->calculate_additional_metrics($processed_data);
        $processed_data = array_merge($processed_data, $additional_metrics);
        
        return $processed_data;
    }

    private function get_current_user_ga4_email() {
        // If we have a session_key, use it to get the correct user_email from user_reports table
        if (!empty($this->session_key)) {
            global $wpdb;
            $user_reports_table = $wpdb->prefix . 'ga4_insights_user_reports';
            
            $user_email = $wpdb->get_var($wpdb->prepare(
                "SELECT user_email 
                FROM {$user_reports_table} 
                WHERE session_key = %s 
                LIMIT 1",
                $this->session_key
            ));
            
            if ($user_email) {
                error_log('GA4 Insights - [REPORT GENERATOR] Retrieved user email from session_key: ' . $user_email . ' | session_key: ' . $this->session_key);
                $this->current_user_email = $user_email;
                return $user_email;
            } else {
                error_log('GA4 Insights - [REPORT GENERATOR] No user email found for session_key: ' . $this->session_key);
            }
        }

        // Fallback to the old method if no session_key or no user found
        if (!empty($this->current_user_email)) {
            return $this->current_user_email;
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_auth_details';
        
        // Get the most recent authenticated GA4 email
        $user_email = $wpdb->get_var(
            "SELECT user_email 
            FROM {$table_name} 
            WHERE access_token IS NOT NULL 
            ORDER BY updated_at DESC 
            LIMIT 1"
        );

        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('GA4 Insights - Retrieved user email (fallback): ' . ($user_email ?: 'none found'));
        }

        $this->current_user_email = $user_email ?: '';
        return $this->current_user_email;
    }

    private function validate_comparison_data($comparison_data) {
        error_log('GA4 Insights - Validating comparison data');
        
        if (!$comparison_data) {
            error_log('GA4 Insights - No comparison data provided');
            return false;
        }

        if (!isset($comparison_data['advanced_metrics'])) {
            error_log('GA4 Insights - Comparison data missing advanced metrics');
            return false;
        }

        error_log('GA4 Insights - Comparison data valid');
        return true;
    }

    /**
     * Combine all metrics into a single JSON structure for debugging
     * 
     * @param array $metrics Current period metrics
     * @param array|null $comparison_metrics Comparison period metrics
     * @param array|null $advanced_metrics Advanced metrics for paid users
     * @return array Combined metrics data
     */
    private function combine_metrics_for_debug($metrics, $comparison_metrics = null, $advanced_metrics = null) {
        $combined_data = [
            'timestamp' => current_time('mysql'),
            'basic_metrics' => [],
            'comparison_metrics' => [],
            'advanced_metrics' => [],
            'calculated_metrics' => []
        ];

        // Process basic metrics
        foreach ($metrics as $metric_name => $metric_data) {
            $combined_data['basic_metrics'][$metric_name] = [
                'total' => $metric_data['total'],
                'values' => $metric_data['values']
            ];
        }

        // Add comparison metrics if available
        if ($comparison_metrics) {
            foreach ($comparison_metrics as $metric_name => $metric_data) {
                $current_value = $metrics[$metric_name]['total'] ?? 0;
                $previous_value = $metric_data['total'];
                $percentage_change = $this->calculate_percentage_change($current_value, $previous_value);

                $combined_data['comparison_metrics'][$metric_name] = [
                    'current_value' => $current_value,
                    'previous_value' => $previous_value,
                    'percentage_change' => $percentage_change
                ];
            }
        }

        // Add advanced metrics if available
        if ($advanced_metrics) {
            $combined_data['advanced_metrics'] = $advanced_metrics;
        }

        // Add calculated metrics
        $calculated_metrics = [
            'engagement_rate',
            'bounceRate',
            'event_engagement_rate',
            'tracked_event_conversion_rate'
        ];

        foreach ($calculated_metrics as $metric_name) {
            if (isset($metrics[$metric_name])) {
                $combined_data['calculated_metrics'][$metric_name] = $metrics[$metric_name];
            }
        }

        return $combined_data;
    }

    /**
     * Send failure notification to admin emails
     *
     * @param string $user_email The user's email address
     * @param string $property_name The GA4 property name
     * @param string $failure_step The step where failure occurred
     * @param string $reason The reason for failure
     * @param string $process_type The type of process that failed
     * @param string $session_key Optional session key to retrieve user data if user_email/property_name are empty
     */
    private function send_failure_notification($user_email, $property_name, $failure_step, $reason, $process_type, $session_key = '') {
        // For weekly_generation, always use the passed user_email and property_name
        if ($process_type === 'weekly_generation') {
            error_log('GA4 Insights - [REPORT GENERATOR] Using subscriber data for weekly_generation failure notification');
        }
        error_log('GA4 Insights - [REPORT GENERATOR] Starting failure notification process');
        error_log('GA4 Insights - [REPORT GENERATOR] Failure notification parameters:');
        error_log('GA4 Insights - [REPORT GENERATOR] - user_email: ' . $user_email);
        error_log('GA4 Insights - [REPORT GENERATOR] - property_name: ' . $property_name);
        error_log('GA4 Insights - [REPORT GENERATOR] - failure_step: ' . $failure_step);
        error_log('GA4 Insights - [REPORT GENERATOR] - reason: ' . $reason);
        error_log('GA4 Insights - [REPORT GENERATOR] - process_type: ' . $process_type);
        error_log('GA4 Insights - [REPORT GENERATOR] - session_key: ' . $session_key);
        
        // Use stored session_key if passed session_key is empty
        if (empty($session_key) && !empty($this->session_key)) {
            $session_key = $this->session_key;
            error_log('GA4 Insights - [REPORT GENERATOR] Using stored session_key: ' . $session_key);
        }
        
        try {
            // Only send notification if admin emails are configured
            $admin_emails = get_option('ga4_insights_admin_notification_emails', '');
            error_log('GA4 Insights - [REPORT GENERATOR] Admin notification emails configured: ' . ($admin_emails ? $admin_emails : 'NONE'));
            
            if (empty($admin_emails)) {
                error_log('GA4 Insights - [REPORT GENERATOR] No admin notification emails configured, skipping failure notification');
                return;
            }

            error_log('GA4 Insights - [REPORT GENERATOR] Using enhanced admin notification method with session data retrieval');
            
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
                error_log('GA4 Insights - [REPORT GENERATOR] Failed to send admin notification: ' . $result->get_error_message());
            } else {
                error_log('GA4 Insights - [REPORT GENERATOR] Admin notification sent successfully for ' . $process_type . ' failure');
            }
        } catch (\Exception $e) {
            error_log('GA4 Insights - [REPORT GENERATOR] Exception during failure notification: ' . $e->getMessage());
        }
    }

    /**
     * Get property name from user_reports table using session_key
     * 
     * @return string Property name or empty string if not found
     */
    private function get_property_name_from_session() {
        if (empty($this->session_key)) {
            return '';
        }

        global $wpdb;
        $user_reports_table = $wpdb->prefix . 'ga4_insights_user_reports';
        
        $property_name = $wpdb->get_var($wpdb->prepare(
            "SELECT property_name 
            FROM {$user_reports_table} 
            WHERE session_key = %s 
            LIMIT 1",
            $this->session_key
        ));
        
        if ($property_name) {
            error_log('GA4 Insights - [REPORT GENERATOR] Retrieved property_name from session_key: ' . $property_name . ' | session_key: ' . $this->session_key);
            return $property_name;
        } else {
            error_log('GA4 Insights - [REPORT GENERATOR] No property_name found for session_key: ' . $this->session_key);
            return '';
        }
    }

    /**
     * Helper to fetch domain_name and property_name from wp_ga4_insights_auth_details
     * @param string $property_id
     * @return array [ 'domain_name' => string, 'property_name' => string ]
     */
    private function get_domain_and_property_name_from_db($property_id) {
        global $wpdb;
        $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT domain_name, property_name FROM {$auth_table} WHERE property_id = %s ORDER BY updated_at DESC LIMIT 1",
            $property_id
        ), ARRAY_A);
        if (!$row) {
            return [ 'domain_name' => '', 'property_name' => '' ];
        }
        return [
            'domain_name' => $row['domain_name'] ?? '',
            'property_name' => $row['property_name'] ?? ''
        ];
    }
    
    /**
     * Add process to the processing queue
     */
    private function add_to_processing_queue($process_id) {
        $queue = get_transient('ga4_insights_processing_queue') ?: array();
        $queue[] = $process_id;
        set_transient('ga4_insights_processing_queue', $queue, 2 * HOUR_IN_SECONDS);
    }
    
    /**
     * Maybe process immediately if server resources allow
     */
    private function maybe_process_immediately($process_id) {
        // Check if we can process immediately (not too many concurrent processes)
        $active_processes = get_transient('ga4_insights_active_processes') ?: array();
        
        if (count($active_processes) < 2) { // Allow max 2 concurrent processes
            $this->process_ai_insights_immediately($process_id);
        }
    }
    
    /**
     * Process AI insights immediately
     */
    private function process_ai_insights_immediately($process_id) {
        $process_data = get_transient($process_id);
        
        if (!$process_data) {
            return;
        }
        
        // Mark as active
        $active_processes = get_transient('ga4_insights_active_processes') ?: array();
        $active_processes[] = $process_id;
        set_transient('ga4_insights_active_processes', $active_processes, 2 * HOUR_IN_SECONDS);
        
        // Update status to processing
        $process_data['status'] = 'processing';
        $process_data['started_at'] = current_time('mysql');
        set_transient($process_id, $process_data, 2 * HOUR_IN_SECONDS);
        
        try {
            // Initialize OpenAI with session key
            $openai = new OpenAI($process_data['session_key']);
            
            // Make the API call with extended timeout
            $result = $openai->generate_specific_insights(
                $process_data['ga4_data'],
                $process_data['user_email'],
                $process_data['property_name'],
                $process_data['process_type']
            );
            
            // Update process data with result
            $process_data['status'] = 'completed';
            $process_data['completed_at'] = current_time('mysql');
            $process_data['ai_insights'] = $result;
            $process_data['error'] = null;
            
            set_transient($process_id, $process_data, 2 * HOUR_IN_SECONDS);
            
            // Cache the insights
            $this->cache_ai_insights(
                $process_data['ga4_data'],
                $process_data['user_email'],
                $process_data['property_name'],
                $result
            );
            
            error_log('GA4 Insights - AI insights processed immediately: ' . $process_id);
            
        } catch (\Exception $e) {
            // Update process data with error
            $process_data['status'] = 'failed';
            $process_data['completed_at'] = current_time('mysql');
            $process_data['ai_insights'] = null;
            $process_data['error'] = $e->getMessage();
            
            set_transient($process_id, $process_data, 2 * HOUR_IN_SECONDS);
            
            error_log('GA4 Insights - AI insights processing failed: ' . $process_id . ' - ' . $e->getMessage());
        } finally {
            // Remove from active processes
            $active_processes = get_transient('ga4_insights_active_processes') ?: array();
            $active_processes = array_diff($active_processes, array($process_id));
            set_transient('ga4_insights_active_processes', $active_processes, 2 * HOUR_IN_SECONDS);
        }
    }
    
    /**
     * Get cached AI insights
     */
    private function get_cached_ai_insights($ga4_data, $user_email, $property_name) {
        $cache_key = $this->get_insights_cache_key($ga4_data, $user_email, $property_name);
        return get_transient($cache_key);
    }
    
    /**
     * Cache AI insights
     */
    private function cache_ai_insights($ga4_data, $user_email, $property_name, $insights) {
        $cache_key = $this->get_insights_cache_key($ga4_data, $user_email, $property_name);
        set_transient($cache_key, $insights, 6 * HOUR_IN_SECONDS); // Cache for 6 hours
    }
    
    /**
     * Generate cache key for insights
     */
    private function get_insights_cache_key($ga4_data, $user_email, $property_name) {
        // Create a hash based on key metrics and user context
        $key_data = array(
            'user_email' => $user_email,
            'property_name' => $property_name,
            'metrics' => $this->get_key_metrics_for_cache($ga4_data),
            'date_range' => $this->get_date_range_for_cache($ga4_data)
        );
        
        return 'ga4_insights_cache_' . md5(serialize($key_data));
    }
    
    /**
     * Get key metrics for cache key generation
     */
    private function get_key_metrics_for_cache($ga4_data) {
        $metrics = array();
        
        if (isset($ga4_data['metricHeaders'])) {
            foreach ($ga4_data['metricHeaders'] as $header) {
                $metrics[] = $header['name'];
            }
        }
        
        return $metrics;
    }
    
    /**
     * Prepare batch metrics data for parallel OpenAI requests
     * 
     * @param array $metrics Current period metrics (includes paid metrics if injected)
     * @param array|null $comparison_metrics Comparison period metrics
     * @return array Prepared batch metrics data
     */
    private function prepare_batch_metrics_data($metrics, $comparison_metrics = null) {
        $batch_metrics_data = [];
        
        // Define the order of free metrics to display
        $free_metric_order = [
            'screenPageViews' => 'Page Views',
            'activeUsers' => 'Active Users',
            'totalUsers' => 'Total Users',
            'newUsers' => 'New Users',
            'sessions' => 'Sessions',
            'screenPageViewsPerSession' => 'Pages per Session',
            'bounceRate' => 'Bounce Rate',
            'averageSessionDuration' => 'Avg. Session Duration',
            'conversions' => 'Conversions',
            'eventCount' => 'Total Events',
            'engagedSessions' => 'Engaged Sessions',
            'engagement_rate' => 'Engagement Rate',
            'event_engagement_rate' => 'Event Engagement Rate',
            'tracked_event_conversion_rate' => 'Tracked Event Conversion Rate',
        ];
        
        // Process free metrics
        foreach ($free_metric_order as $metric_key => $label) {
            if (isset($metrics[$metric_key])) {
                $current_value = $metrics[$metric_key]['total'];
                $comparison_value = null;
                $percentage_change = null;
                
                if ($comparison_metrics && isset($comparison_metrics[$metric_key])) {
                    $comparison_value = $comparison_metrics[$metric_key]['total'];
                    if ($comparison_value != 0) {
                        $percentage_change = $this->calculate_percentage_change($current_value, $comparison_value, $metric_key);
                    }
                }
                
                // Prepare data for batch request
                $batch_metrics_data[$metric_key] = [
                    'label' => $label,
                    'current_value' => $current_value,
                    'previous_value' => $comparison_value,
                    'percentage_change' => $percentage_change
                ];
            }
        }
        
        // Process paid metrics (prefixed with 'paid_')
        // These are dynamically injected via inject_paid_metrics() based on website_type
        foreach ($metrics as $metric_key => $metric_data) {
            if (strpos($metric_key, 'paid_') === 0) {
                // Extract the base metric key (remove 'paid_' prefix)
                $base_key = substr($metric_key, 5);
                
                // Get label from dynamic_metric_labels if available
                $label = $this->dynamic_metric_labels[$metric_key] ?? ucfirst(str_replace('_', ' ', $base_key));
                
                $current_value = isset($metric_data['total']) ? $metric_data['total'] : 0;
                $comparison_value = null;
                $percentage_change = null;
                
                if ($comparison_metrics && isset($comparison_metrics[$metric_key])) {
                    $comparison_value = $comparison_metrics[$metric_key]['total'];
                    if ($comparison_value != 0) {
                        $percentage_change = $this->calculate_percentage_change($current_value, $comparison_value, $metric_key);
                    }
                }
                
                // Prepare data for batch request
                $batch_metrics_data[$metric_key] = [
                    'label' => $label,
                    'current_value' => $current_value,
                    'previous_value' => $comparison_value,
                    'percentage_change' => $percentage_change
                ];
            }
        }
        
        return $batch_metrics_data;
    }
    
    /**
     * Get date range for cache key generation
     */
    private function get_date_range_for_cache($ga4_data) {
        if (isset($ga4_data['dateRanges'][0])) {
            return array(
                'start' => $ga4_data['dateRanges'][0]['startDate'],
                'end' => $ga4_data['dateRanges'][0]['endDate']
            );
        }
        
        return array();
    }
    
    /**
     * Get report with AI insights from process
     */
    public function get_report_with_ai_insights($process_id) {
        $process_data = get_transient($process_id);
        
        if (!$process_data) {
            return new \WP_Error('process_not_found', 'Process not found or expired');
        }
        
        if ($process_data['status'] !== 'completed') {
            return new \WP_Error('process_not_completed', 'Process not completed yet');
        }
        
        if (!$process_data['ai_insights']) {
            return new \WP_Error('no_insights', 'No AI insights available');
        }
        
        // Generate the report HTML with the AI insights
        return $this->generate_report_html(
            $process_data['ga4_data'],
            $process_data['comparison_data'],
            $process_data['ai_insights']
        );
    }

    private function inject_paid_metrics(array &$metrics, array $advanced_metrics, bool $allow_override = true): void {
        if (empty($advanced_metrics['metrics']) || !is_array($advanced_metrics['metrics'])) {
            return;
        }

        if (!empty($advanced_metrics['website_type_label'])) {
            $this->paid_metric_metadata['website_type_label'] = $advanced_metrics['website_type_label'];
            $this->paid_metric_metadata['heading'] = sprintf(
                __('Paid metrics – %s', 'ga4-insights-generator'),
                $advanced_metrics['website_type_label']
            );
        } elseif (!isset($this->paid_metric_metadata['heading'])) {
            $this->paid_metric_metadata['heading'] = __('Paid metrics', 'ga4-insights-generator');
        }

        foreach ($advanced_metrics['metrics'] as $key => $definition) {
            $metric_key = 'paid_' . $key;
            $value = isset($definition['value']) ? (float)$definition['value'] : 0.0;

            $metrics[$metric_key] = array(
                'total' => $value,
                'values' => array($value)
            );

            if ($allow_override || !isset($this->dynamic_metric_labels[$metric_key])) {
                $this->dynamic_metric_labels[$metric_key] = $definition['label'] ?? ucfirst(str_replace('_', ' ', $key));
                $this->dynamic_metric_formats[$metric_key] = $definition['format'] ?? 'number';
                if (isset($definition['decimals'])) {
                    $this->dynamic_metric_decimals[$metric_key] = (int)$definition['decimals'];
                }
            }

            if (!empty($definition['metadata'])) {
                $this->paid_metric_metadata[$metric_key] = $definition['metadata'];
            }
        }
    }
} 