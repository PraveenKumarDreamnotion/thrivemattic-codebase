<?php
declare(strict_types=1);

namespace GA4_Insights;

/**
 * Manage paid-only GA4 metric configurations and aggregation by website type.
 */
class Paid_Metrics_Manager
{
    /**
     * Metric configuration indexed by normalized website type.
     *
     * @var array<string, array<string, mixed>>
     */
    private array $config;

    public function __construct()
    {
        $this->config = $this->build_config();
    }

    /**
     * Fetch paid metrics for the given website type.
     *
     * @param array<string, mixed> $date_range
     * @param callable $request_callback Callable that performs the GA4 request.
     * @return array<string, mixed>|\WP_Error
     */
    public function fetch_metrics(
        string $property_id,
        array $date_range,
        string $access_token,
        string $website_type,
        callable $request_callback
    ) {
        $normalized_type = $this->normalize_type($website_type);
        $config = $this->config[$normalized_type] ?? $this->config['general'];

        if (empty($config['outputs'])) {
            return array(
                'website_type' => $normalized_type,
                'website_type_label' => $config['label'],
                'metrics' => array()
            );
        }

        $request_body = $this->build_request_body($config, $date_range);

        /** @var array<string, mixed>|\WP_Error $response */
        $response = $request_callback(
            $property_id,
            $access_token,
            $request_body
        );

        if (is_wp_error($response)) {
            return $response;
        }

        // Check for API errors first
        if (!empty($response['error'])) {
            error_log('GA4 Insights - Paid metrics API error: ' . wp_json_encode($response['error']));
            return array(
                'website_type' => $normalized_type,
                'website_type_label' => $config['label'],
                'metrics' => array(),
                'error' => $response['error']
            );
        }

        // Log response check for debugging
        error_log('GA4 Insights - Paid metrics response check: ' . wp_json_encode([
            'is_empty' => empty($response),
            'has_totals' => isset($response['totals']),
            'has_rows' => isset($response['rows']),
            'rows_count' => isset($response['rows']) ? count($response['rows']) : 0,
            'response_keys' => !empty($response) ? array_keys($response) : []
        ]));

        if (empty($response) || (!isset($response['totals']) && !isset($response['rows']))) {
            error_log('GA4 Insights - Paid metrics: Empty response or missing totals/rows. Returning empty metrics array.');
            if (!empty($response)) {
                error_log('GA4 Insights - Paid metrics response content: ' . wp_json_encode($response));
            }
            return array(
                'website_type' => $normalized_type,
                'website_type_label' => $config['label'],
                'metrics' => array()
            );
        }

        $transformed = $this->transform_response($response, $config, $normalized_type);
        
        // Log transformed result
        error_log('GA4 Insights - Paid metrics transformed result: ' . wp_json_encode([
            'website_type' => $transformed['website_type'],
            'website_type_label' => $transformed['website_type_label'],
            'metrics_count' => count($transformed['metrics']),
            'metric_keys' => array_keys($transformed['metrics'])
        ]));

        return $transformed;
    }

    /**
     * Normalise website type to slug.
     */
    public function normalize_type(string $website_type): string
    {
        $website_type = strtolower(trim($website_type));
        $website_type = str_replace(['&', '/'], ['and', '-'], $website_type);
        $website_type = preg_replace('/[^a-z0-9]+/', '-', $website_type);
        $website_type = trim((string)$website_type, '-');

        return $website_type !== '' ? $website_type : 'general';
    }

    /**
     * Build GA4 request body for the configured metrics/dimensions.
     *
     * @param array<string, mixed> $config
     * @param array<string, mixed> $date_range
     * @return array<string, mixed>
     */
    private function build_request_body(array $config, array $date_range): array
    {
        $metrics = array_map(static fn(string $metric) => array('name' => $metric), array_unique($config['metrics']));
        $dimensions = array();
        if (!empty($config['dimensions'])) {
            $dimensions = array_map(static fn(string $dimension) => array('name' => $dimension), array_unique($config['dimensions']));
        }

        return array(
            'dateRanges' => array(
                array(
                    'startDate' => $date_range['startDate'],
                    'endDate' => $date_range['endDate']
                )
            ),
            'metrics' => $metrics,
            'metricAggregations' => array('TOTAL'),
            'dimensions' => $dimensions
        );
    }

    /**
     * Transform GA4 response into structured paid metrics.
     *
     * @param array<string, mixed> $response
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    private function transform_response(array $response, array $config, string $normalized_type): array
    {
        $totals = $this->extract_totals($response);
        $dimension_metrics = $this->extract_dimension_metrics($response);

        error_log('GA4 Insights - transform_response: ' . wp_json_encode([
            'totals_count' => count($totals),
            'totals_keys' => array_keys($totals),
            'dimension_metrics_count' => count($dimension_metrics),
            'outputs_count' => count($config['outputs']),
            'outputs_keys' => array_keys($config['outputs'])
        ]));

        $metrics = array();

        foreach ($config['outputs'] as $key => $definition) {
            $result = $this->resolve_output($definition, $totals, $dimension_metrics);

            if ($result === null) {
                error_log('GA4 Insights - resolve_output returned null for key: ' . $key);
                continue;
            }

            $formatted = array(
                'key' => $key,
                'label' => $this->format_dynamic_label($definition, $result),
                'value' => $result['value'],
                'format' => $definition['format'] ?? 'number',
                'decimals' => $definition['decimals'] ?? ($definition['format'] === 'percentage' ? 2 : 0)
            );

            if (!empty($result['metadata'])) {
                $formatted['metadata'] = $result['metadata'];
            }

            $metrics[$key] = $formatted;
        }

        return array(
            'website_type' => $normalized_type,
            'website_type_label' => $config['label'],
            'metrics' => $metrics
        );
    }

    /**
     * Extract metric totals from GA4 response.
     *
     * @param array<string, mixed> $response
     * @return array<string, float>
     */
    private function extract_totals(array $response): array
    {
        $totals = array();

        if (!empty($response['metricHeaders'])) {
            foreach ($response['metricHeaders'] as $index => $header) {
                $metric_name = $header['name'];
                $totals[$metric_name] = 0.0;

                if (!empty($response['totals'][0]['metricValues'][$index]['value'])) {
                    $totals[$metric_name] = (float)$response['totals'][0]['metricValues'][$index]['value'];
                    continue;
                }

                if (!empty($response['rows'])) {
                    foreach ($response['rows'] as $row) {
                        if (isset($row['metricValues'][$index]['value'])) {
                            $totals[$metric_name] += (float)$row['metricValues'][$index]['value'];
                        }
                    }
                }
            }
        }

        return $totals;
    }

    /**
     * Extract metric totals grouped by dimension values.
     *
     * @param array<string, mixed> $response
     * @return array<string, array<string, array<string, float>>>
     */
    private function extract_dimension_metrics(array $response): array
    {
        $dimension_metrics = array();

        if (empty($response['dimensionHeaders']) || empty($response['rows'])) {
            return $dimension_metrics;
        }

        foreach ($response['rows'] as $row) {
            foreach ($response['dimensionHeaders'] as $dim_index => $dimension_header) {
                $dimension_name = $dimension_header['name'];
                $dimension_value = $row['dimensionValues'][$dim_index]['value'] ?? ''; 

                if ($dimension_value === '') {
                    continue;
                }

                if (!isset($dimension_metrics[$dimension_name][$dimension_value])) {
                    $dimension_metrics[$dimension_name][$dimension_value] = array();
                }

                foreach ($response['metricHeaders'] as $metric_index => $metric_header) {
                    $metric_name = $metric_header['name'];
                    $metric_value = $row['metricValues'][$metric_index]['value'] ?? '0';
                    $dimension_metrics[$dimension_name][$dimension_value][$metric_name] = ($dimension_metrics[$dimension_name][$dimension_value][$metric_name] ?? 0.0) + (float)$metric_value;
                }
            }
        }

        return $dimension_metrics;
    }

    /**
     * Resolve a configured output metric.
     *
     * @param array<string, mixed> $definition
     * @param array<string, float> $totals
     * @param array<string, array<string, array<string, float>>> $dimension_metrics
     * @return array<string, mixed>|null
     */
    private function resolve_output(array $definition, array $totals, array $dimension_metrics): ?array
    {
        $type = $definition['type'] ?? 'metric';

        switch ($type) {
            case 'metric':
                $metric_name = $definition['metric'];
                $value = $totals[$metric_name] ?? 0.0;
                return array('value' => $value);

            case 'ratio':
                $numerator = $totals[$definition['numerator']] ?? 0.0;
                $denominator = $totals[$definition['denominator']] ?? 0.0;

                if ($denominator == 0.0) {
                    return array('value' => 0.0);
                }

                $value = ($numerator / $denominator) * ($definition['multiplier'] ?? 1.0);
                return array('value' => $value);

            case 'abandonment_rate':
                $initiated = $totals[$definition['initiated']] ?? 0.0;
                $completed = $totals[$definition['completed']] ?? 0.0;
                if ($initiated <= 0.0) {
                    return array('value' => 0.0);
                }
                $value = (($initiated - $completed) / $initiated) * 100.0;
                return array('value' => max($value, 0.0));

            case 'dimension_sum':
                $dimension = $definition['dimension'];
                $metric = $definition['metric'];
                $match_values = $definition['match_values'] ?? array();
                $sum = 0.0;

                if (!empty($dimension_metrics[$dimension])) {
                    foreach ($dimension_metrics[$dimension] as $value_key => $metric_totals) {
                        if (in_array($value_key, $match_values, true)) {
                            $sum += $metric_totals[$metric] ?? 0.0;
                        }
                    }
                }

                return array('value' => $sum);

            case 'dimension_group_sum':
                $dimension = $definition['dimension'];
                $metric = $definition['metric'];
                $match_patterns = $definition['match_patterns'] ?? array();
                $sum = 0.0;

                if (!empty($dimension_metrics[$dimension])) {
                    foreach ($dimension_metrics[$dimension] as $value_key => $metric_totals) {
                        foreach ($match_patterns as $pattern) {
                            if (stripos($value_key, $pattern) !== false) {
                                $sum += $metric_totals[$metric] ?? 0.0;
                                break;
                            }
                        }
                    }
                }

                return array('value' => $sum);

            case 'dimension_ratio':
                $dimension = $definition['dimension'];
                $metric = $definition['metric'];
                $match_values = $definition['match_values'] ?? array();
                $denominator_metric = $definition['denominator_metric'] ?? '';
                $sum = 0.0;

                if (!empty($dimension_metrics[$dimension])) {
                    foreach ($dimension_metrics[$dimension] as $value_key => $metric_totals) {
                        if (in_array($value_key, $match_values, true)) {
                            $sum += $metric_totals[$metric] ?? 0.0;
                        }
                    }
                }

                $denominator = $totals[$denominator_metric] ?? 0.0;
                if ($denominator <= 0.0) {
                    return array('value' => 0.0);
                }

                $value = ($sum / $denominator) * ($definition['multiplier'] ?? 1.0);
                return array('value' => $value);

            case 'dimension_top':
                $dimension = $definition['dimension'];
                $metric = $definition['metric'];

                if (empty($dimension_metrics[$dimension])) {
                    return array('value' => 0.0);
                }

                $top_value = 0.0;
                $top_label = '';

                foreach ($dimension_metrics[$dimension] as $value_key => $metric_totals) {
                    $current_value = $metric_totals[$metric] ?? 0.0;
                    if ($current_value > $top_value) {
                        $top_value = $current_value;
                        $top_label = $value_key;
                    }
                }

                return array(
                    'value' => $top_value,
                    'metadata' => array(
                        'dimension_label' => $top_label
                    ),
                    'label_override' => $top_label
                );

            case 'average':
                $sum_metric = $totals[$definition['sum_metric']] ?? 0.0;
                $count_metric = $totals[$definition['count_metric']] ?? 0.0;
                if ($count_metric <= 0.0) {
                    return array('value' => 0.0);
                }
                return array('value' => $sum_metric / $count_metric);

            case 'dimension_abandonment_rate':
                $dimension = $definition['dimension'];
                $initiated_metric = $definition['initiated_metric'] ?? '';
                $completed_event = $definition['completed_event'] ?? '';
                $completed_metric = $definition['completed_metric'] ?? 'eventCount';
                
                $initiated = $totals[$initiated_metric] ?? 0.0;
                $completed = 0.0;
                
                // Get completed count from dimension metrics
                if (!empty($dimension_metrics[$dimension][$completed_event])) {
                    $completed = $dimension_metrics[$dimension][$completed_event][$completed_metric] ?? 0.0;
                }
                
                if ($initiated <= 0.0) {
                    return array('value' => 0.0);
                }
                
                $value = (($initiated - $completed) / $initiated) * 100.0;
                return array('value' => max($value, 0.0));

            case 'dimension_average_revenue':
                $dimension = $definition['dimension'];
                $revenue_metric = $definition['revenue_metric'] ?? 'purchaseRevenue';
                $event_name = $definition['event_name'] ?? 'purchase';
                $count_metric = $definition['count_metric'] ?? 'eventCount';
                
                // Get revenue and count for the specific event from dimension metrics
                $revenue = 0.0;
                $count = 0.0;
                
                if (!empty($dimension_metrics[$dimension][$event_name])) {
                    $revenue = $dimension_metrics[$dimension][$event_name][$revenue_metric] ?? 0.0;
                    $count = $dimension_metrics[$dimension][$event_name][$count_metric] ?? 0.0;
                }
                
                // Fallback: if revenue not available per event, use total revenue and event count
                if ($revenue == 0.0 && $count == 0.0) {
                    $revenue = $totals[$revenue_metric] ?? 0.0;
                    if (!empty($dimension_metrics[$dimension][$event_name])) {
                        $count = $dimension_metrics[$dimension][$event_name][$count_metric] ?? 0.0;
                    }
                }
                
                if ($count <= 0.0) {
                    return array('value' => 0.0);
                }
                
                return array('value' => $revenue / $count);

            default:
                return null;
        }
    }

    /**
     * Apply dynamic suffix/prefix to label when provided.
     *
     * @param array<string, mixed> $definition
     * @param array<string, mixed> $result
     */
    private function format_dynamic_label(array $definition, array $result): string
    {
        $label = $definition['label'] ?? '';

        if (!empty($result['metadata']['dimension_label'])) {
            $label = sprintf(
                $definition['label_with_dimension'] ?? $label,
                $result['metadata']['dimension_label']
            );
        }

        return $label;
    }

    /**
     * Build the configuration map for all website types.
     *
     * @return array<string, array<string, mixed>>
     */
    private function build_config(): array
    {
        $text_domain = 'ga4-insights-generator';

        return array(
            'e-commerce-retail' => array(
                'label' => __('E-commerce & Retail', $text_domain),
                'metrics' => array(
                    'addToCarts',
                    'eventCount',
                    'purchaseRevenue',
                    'itemPurchaseQuantity',
                    'sessions',
                    'totalUsers'
                ),
                'dimensions' => array('eventName', 'sessionSourceMedium'),
                'outputs' => array(
                    'add_to_cart_events' => array(
                        'type' => 'metric',
                        'metric' => 'addToCarts',
                        'label' => __('Add-to-cart events', $text_domain),
                        'format' => 'number'
                    ),
                    'purchase_events' => array(
                        'type' => 'dimension_sum',
                        'dimension' => 'eventName',
                        'metric' => 'eventCount',
                        'match_values' => array('purchase'),
                        'label' => __('Purchase events', $text_domain),
                        'format' => 'number'
                    ),
                    'ecommerce_revenue' => array(
                        'type' => 'metric',
                        'metric' => 'purchaseRevenue',
                        'label' => __('Ecommerce revenue', $text_domain),
                        'format' => 'currency',
                        'decimals' => 2
                    ),
                    'items_purchased' => array(
                        'type' => 'metric',
                        'metric' => 'itemPurchaseQuantity',
                        'label' => __('Items purchased', $text_domain),
                        'format' => 'number'
                    ),
                    'average_purchase_revenue' => array(
                        'type' => 'dimension_average_revenue',
                        'dimension' => 'eventName',
                        'revenue_metric' => 'purchaseRevenue',
                        'event_name' => 'purchase',
                        'count_metric' => 'eventCount',
                        'label' => __('Average purchase revenue', $text_domain),
                        'format' => 'currency',
                        'decimals' => 2
                    ),
                    'user_lifetime_value' => array(
                        'type' => 'ratio',
                        'numerator' => 'purchaseRevenue',
                        'denominator' => 'totalUsers',
                        'label' => __('User lifetime value (LTV)', $text_domain),
                        'format' => 'currency',
                        'decimals' => 2
                    ),
                    'cart_abandonment_rate' => array(
                        'type' => 'dimension_abandonment_rate',
                        'dimension' => 'eventName',
                        'initiated_metric' => 'addToCarts',
                        'completed_event' => 'purchase',
                        'completed_metric' => 'eventCount',
                        'label' => __('Cart abandonment rate', $text_domain),
                        'format' => 'percentage',
                        'decimals' => 2
                    ),
                    'traffic_source_medium' => array(
                        'type' => 'dimension_top',
                        'dimension' => 'sessionSourceMedium',
                        'metric' => 'sessions',
                        'label' => __('Traffic source / medium', $text_domain),
                        'label_with_dimension' => __('Traffic source / medium (%s)', $text_domain),
                        'format' => 'number'
                    )
                )
            ),
            'technology-software' => array(
                'label' => __('Technology & Software', $text_domain),
                'metrics' => array(
                    'userEngagementDuration',
                    'sessions',
                    'eventCount',
                    'newUsers'
                ),
                'dimensions' => array('eventName', 'sessionSourceMedium'),
                'outputs' => array(
                    'average_engagement_time' => array(
                        'type' => 'ratio',
                        'numerator' => 'userEngagementDuration',
                        'denominator' => 'sessions',
                        'label' => __('Average engagement time', $text_domain),
                        'format' => 'duration'
                    ),
                    'events_per_session' => array(
                        'type' => 'ratio',
                        'numerator' => 'eventCount',
                        'denominator' => 'sessions',
                        'label' => __('Events per session', $text_domain),
                        'format' => 'decimal',
                        'decimals' => 2
                    ),
                    'form_submissions' => array(
                        'type' => 'dimension_sum',
                        'dimension' => 'eventName',
                        'metric' => 'eventCount',
                        'match_values' => array('form_submit', 'form_submission', 'generate_lead', 'lead_form_submit'),
                        'label' => __('Form submissions', $text_domain),
                        'format' => 'number'
                    ),
                    'traffic_source_medium' => array(
                        'type' => 'dimension_top',
                        'dimension' => 'sessionSourceMedium',
                        'metric' => 'sessions',
                        'label' => __('Traffic source / medium', $text_domain),
                        'label_with_dimension' => __('Traffic source / medium (%s)', $text_domain),
                        'format' => 'number'
                    )
                )
            ),
            'finance-insurance' => array(
                'label' => __('Finance & Insurance', $text_domain),
                'metrics' => array(
                    'userEngagementDuration',
                    'totalUsers',
                    'conversions',
                    'eventCount',
                    'sessions'
                ),
                'dimensions' => array('eventName', 'sessionSourceMedium'),
                'outputs' => array(
                    'quote_related_conversions' => array(
                        'type' => 'dimension_sum',
                        'dimension' => 'eventName',
                        'metric' => 'eventCount',
                        'match_values' => array('request_quote', 'quote_request', 'application_start', 'application_complete', 'lead_form_submit'),
                        'label' => __('Quote/application conversions', $text_domain),
                        'format' => 'number'
                    ),
                    'events_per_session' => array(
                        'type' => 'ratio',
                        'numerator' => 'eventCount',
                        'denominator' => 'sessions',
                        'label' => __('Events per session', $text_domain),
                        'format' => 'decimal',
                        'decimals' => 2
                    ),
                    'average_engagement_time_per_user' => array(
                        'type' => 'average',
                        'sum_metric' => 'userEngagementDuration',
                        'count_metric' => 'totalUsers',
                        'label' => __('Average engagement time per user', $text_domain),
                        'format' => 'duration'
                    ),
                    'session_conversion_rate' => array(
                        'type' => 'ratio',
                        'numerator' => 'conversions',
                        'denominator' => 'sessions',
                        'multiplier' => 100,
                        'label' => __('Session conversion rate', $text_domain),
                        'format' => 'percentage',
                        'decimals' => 2
                    ),
                    'click_events' => array(
                        'type' => 'dimension_sum',
                        'dimension' => 'eventName',
                        'metric' => 'eventCount',
                        'match_values' => array('click'),
                        'label' => __('Click events', $text_domain),
                        'format' => 'number'
                    ),
                    'traffic_source_medium' => array(
                        'type' => 'dimension_top',
                        'dimension' => 'sessionSourceMedium',
                        'metric' => 'sessions',
                        'label' => __('Traffic source / medium', $text_domain),
                        'label_with_dimension' => __('Traffic source / medium (%s)', $text_domain),
                        'format' => 'number'
                    )
                )
            ),
            'healthcare-wellness' => array(
                'label' => __('Healthcare & Wellness', $text_domain),
                'metrics' => array(
                    'engagedSessions',
                    'totalUsers',
                    'eventCount',
                    'userEngagementDuration'
                ),
                'dimensions' => array('eventName', 'sessionSourceMedium'),
                'outputs' => array(
                    'form_submission_events' => array(
                        'type' => 'dimension_sum',
                        'dimension' => 'eventName',
                        'metric' => 'eventCount',
                        'match_values' => array('form_submit', 'appointment_request', 'contact_form_submit'),
                        'label' => __('Form submission events', $text_domain),
                        'format' => 'number'
                    ),
                    'engaged_sessions_per_user' => array(
                        'type' => 'ratio',
                        'numerator' => 'engagedSessions',
                        'denominator' => 'totalUsers',
                        'label' => __('Engaged sessions per user', $text_domain),
                        'format' => 'decimal',
                        'decimals' => 2
                    ),
                    'event_count' => array(
                        'type' => 'metric',
                        'metric' => 'eventCount',
                        'label' => __('Event count', $text_domain),
                        'format' => 'number'
                    ),
                    'engagement_time' => array(
                        'type' => 'metric',
                        'metric' => 'userEngagementDuration',
                        'label' => __('Engagement time', $text_domain),
                        'format' => 'duration'
                    ),
                    'traffic_source_medium' => array(
                        'type' => 'dimension_top',
                        'dimension' => 'sessionSourceMedium',
                        'metric' => 'sessions',
                        'label' => __('Traffic source / medium', $text_domain),
                        'label_with_dimension' => __('Traffic source / medium (%s)', $text_domain),
                        'format' => 'number'
                    )
                )
            ),
            'education-training' => array(
                'label' => __('Education & Training', $text_domain),
                'metrics' => array(
                    'userEngagementDuration',
                    'sessions',
                    'eventCount',
                    'totalUsers'
                ),
                'dimensions' => array('sessionSource', 'eventName'),
                'outputs' => array(
                    'average_engagement_time_per_session' => array(
                        'type' => 'ratio',
                        'numerator' => 'userEngagementDuration',
                        'denominator' => 'sessions',
                        'label' => __('Average engagement time per session', $text_domain),
                        'format' => 'duration'
                    ),
                    'events_per_user' => array(
                        'type' => 'ratio',
                        'numerator' => 'eventCount',
                        'denominator' => 'totalUsers',
                        'label' => __('Events per user', $text_domain),
                        'format' => 'decimal',
                        'decimals' => 2
                    ),
                    'traffic_source' => array(
                        'type' => 'dimension_top',
                        'dimension' => 'sessionSource',
                        'metric' => 'sessions',
                        'label' => __('Top traffic source', $text_domain),
                        'label_with_dimension' => __('Top traffic source (%s)', $text_domain),
                        'format' => 'number'
                    ),
                    'video_engagement' => array(
                        'type' => 'dimension_sum',
                        'dimension' => 'eventName',
                        'metric' => 'eventCount',
                        'match_values' => array('video_start', 'video_progress', 'video_complete'),
                        'label' => __('Video engagement events', $text_domain),
                        'format' => 'number'
                    )
                )
            ),
            'travel-hospitality' => array(
                'label' => __('Travel & Hospitality', $text_domain),
                'metrics' => array(
                    'purchaseRevenue',
                    'userEngagementDuration',
                    'sessions',
                    'newUsers'
                ),
                'dimensions' => array('sessionSourceMedium'),
                'outputs' => array(
                    'ecommerce_revenue' => array(
                        'type' => 'metric',
                        'metric' => 'purchaseRevenue',
                        'label' => __('Ecommerce revenue', $text_domain),
                        'format' => 'currency',
                        'decimals' => 2
                    ),
                    'average_engagement_time' => array(
                        'type' => 'ratio',
                        'numerator' => 'userEngagementDuration',
                        'denominator' => 'sessions',
                        'label' => __('Average engagement time', $text_domain),
                        'format' => 'duration'
                    ),
                    'traffic_source_medium' => array(
                        'type' => 'dimension_top',
                        'dimension' => 'sessionSourceMedium',
                        'metric' => 'sessions',
                        'label' => __('Traffic source / medium', $text_domain),
                        'label_with_dimension' => __('Traffic source / medium (%s)', $text_domain),
                        'format' => 'number'
                    )
                )
            ),
            'real-estate' => array(
                'label' => __('Real Estate', $text_domain),
                'metrics' => array(
                    'userEngagementDuration',
                    'engagedSessions',
                    'totalUsers',
                    'eventCount',
                    'sessions'
                ),
                'dimensions' => array('city', 'eventName', 'sessionSourceMedium'),
                'outputs' => array(
                    'engagement_time' => array(
                        'type' => 'metric',
                        'metric' => 'userEngagementDuration',
                        'label' => __('Engagement time', $text_domain),
                        'format' => 'duration'
                    ),
                    'sessions_by_city' => array(
                        'type' => 'dimension_top',
                        'dimension' => 'city',
                        'metric' => 'sessions',
                        'label' => __('Sessions by city', $text_domain),
                        'label_with_dimension' => __('Sessions – top city (%s)', $text_domain),
                        'format' => 'number'
                    ),
                    'engaged_sessions_per_user' => array(
                        'type' => 'ratio',
                        'numerator' => 'engagedSessions',
                        'denominator' => 'totalUsers',
                        'label' => __('Engaged sessions per user', $text_domain),
                        'format' => 'decimal',
                        'decimals' => 2
                    ),
                    'form_submissions' => array(
                        'type' => 'dimension_sum',
                        'dimension' => 'eventName',
                        'metric' => 'eventCount',
                        'match_values' => array('form_submit', 'lead_form_submit', 'contact_form_submit'),
                        'label' => __('Form submissions', $text_domain),
                        'format' => 'number'
                    ),
                    'form_completion_rate' => array(
                        'type' => 'dimension_ratio',
                        'dimension' => 'eventName',
                        'metric' => 'eventCount',
                        'match_values' => array('form_submit', 'lead_form_submit', 'contact_form_submit'),
                        'denominator_metric' => 'sessions',
                        'multiplier' => 100,
                        'label' => __('Form completion rate', $text_domain),
                        'format' => 'percentage',
                        'decimals' => 2
                    ),
                    'traffic_source_medium' => array(
                        'type' => 'dimension_top',
                        'dimension' => 'sessionSourceMedium',
                        'metric' => 'sessions',
                        'label' => __('Traffic source / medium', $text_domain),
                        'label_with_dimension' => __('Traffic source / medium (%s)', $text_domain),
                        'format' => 'number'
                    )
                )
            ),
            'media-entertainment' => array(
                'label' => __('Media & Entertainment', $text_domain),
                'metrics' => array(
                    'engagedSessions',
                    'userEngagementDuration',
                    'sessions',
                    'engagementRate',
                    'totalAdRevenue',
                    'eventCount'
                ),
                'dimensions' => array('eventName', 'sessionSourceMedium'),
                'outputs' => array(
                    'engaged_sessions' => array(
                        'type' => 'metric',
                        'metric' => 'engagedSessions',
                        'label' => __('Engaged sessions', $text_domain),
                        'format' => 'number'
                    ),
                    'average_engagement_time' => array(
                        'type' => 'ratio',
                        'numerator' => 'userEngagementDuration',
                        'denominator' => 'sessions',
                        'label' => __('Average engagement time', $text_domain),
                        'format' => 'duration'
                    ),
                    'video_engagement_events' => array(
                        'type' => 'dimension_sum',
                        'dimension' => 'eventName',
                        'metric' => 'eventCount',
                        'match_values' => array('video_start', 'video_complete', 'video_progress', 'video_play'),
                        'label' => __('Video engagement events', $text_domain),
                        'format' => 'number'
                    ),
                    'engagement_rate' => array(
                        'type' => 'metric',
                        'metric' => 'engagementRate',
                        'label' => __('Engagement rate', $text_domain),
                        'format' => 'percentage',
                        'decimals' => 2
                    ),
                    'ad_revenue' => array(
                        'type' => 'metric',
                        'metric' => 'totalAdRevenue',
                        'label' => __('Ad revenue', $text_domain),
                        'format' => 'currency',
                        'decimals' => 2
                    ),
                    'traffic_source_medium' => array(
                        'type' => 'dimension_top',
                        'dimension' => 'sessionSourceMedium',
                        'metric' => 'sessions',
                        'label' => __('Traffic source / medium', $text_domain),
                        'label_with_dimension' => __('Traffic source / medium (%s)', $text_domain),
                        'format' => 'number'
                    )
                )
            ),
            'professional-services' => array(
                'label' => __('Professional Services', $text_domain),
                'metrics' => array(
                    'userEngagementDuration',
                    'sessions',
                    'newUsers'
                ),
                'dimensions' => array('sessionSourceMedium'),
                'outputs' => array(
                    'average_engagement_time' => array(
                        'type' => 'ratio',
                        'numerator' => 'userEngagementDuration',
                        'denominator' => 'sessions',
                        'label' => __('Average engagement time', $text_domain),
                        'format' => 'duration'
                    ),
                    'traffic_source_medium' => array(
                        'type' => 'dimension_top',
                        'dimension' => 'sessionSourceMedium',
                        'metric' => 'sessions',
                        'label' => __('Top traffic source/medium', $text_domain),
                        'label_with_dimension' => __('Top traffic source/medium (%s)', $text_domain),
                        'format' => 'number'
                    )
                )
            ),
            'manufacturing-industrial' => array(
                'label' => __('Manufacturing & Industrial', $text_domain),
                'metrics' => array(
                    'eventCount',
                    'totalUsers',
                    'userEngagementDuration',
                    'sessions'
                ),
                'dimensions' => array('eventName', 'sessionMedium'),
                'outputs' => array(
                    'events_per_user' => array(
                        'type' => 'ratio',
                        'numerator' => 'eventCount',
                        'denominator' => 'totalUsers',
                        'label' => __('Events per user', $text_domain),
                        'format' => 'decimal',
                        'decimals' => 2
                    ),
                    'form_submissions' => array(
                        'type' => 'dimension_sum',
                        'dimension' => 'eventName',
                        'metric' => 'eventCount',
                        'match_values' => array('form_submit', 'rfq_submit', 'request_quote'),
                        'label' => __('Form submissions', $text_domain),
                        'format' => 'number'
                    ),
                    'engagement_time' => array(
                        'type' => 'metric',
                        'metric' => 'userEngagementDuration',
                        'label' => __('Engagement time', $text_domain),
                        'format' => 'duration'
                    ),
                    'traffic_medium' => array(
                        'type' => 'dimension_top',
                        'dimension' => 'sessionMedium',
                        'metric' => 'sessions',
                        'label' => __('Top traffic medium', $text_domain),
                        'label_with_dimension' => __('Top traffic medium (%s)', $text_domain),
                        'format' => 'number'
                    )
                )
            ),
            'non-profit-government' => array(
                'label' => __('Non-Profit & Government', $text_domain),
                'metrics' => array(
                    'userEngagementDuration',
                    'sessions',
                    'newUsers'
                ),
                'dimensions' => array('sessionSource'),
                'outputs' => array(
                    'average_engagement_time' => array(
                        'type' => 'ratio',
                        'numerator' => 'userEngagementDuration',
                        'denominator' => 'sessions',
                        'label' => __('Average engagement time', $text_domain),
                        'format' => 'duration'
                    ),
                    'traffic_source' => array(
                        'type' => 'dimension_top',
                        'dimension' => 'sessionSource',
                        'metric' => 'sessions',
                        'label' => __('Top traffic source', $text_domain),
                        'label_with_dimension' => __('Top traffic source (%s)', $text_domain),
                        'format' => 'number'
                    )
                )
            ),
            'energy-utilities' => array(
                'label' => __('Energy & Utilities', $text_domain),
                'metrics' => array(
                    'userEngagementDuration',
                    'sessions',
                    'eventCount'
                ),
                'dimensions' => array('eventName', 'sessionSourceMedium'),
                'outputs' => array(
                    'engagement_time_per_session' => array(
                        'type' => 'average',
                        'sum_metric' => 'userEngagementDuration',
                        'count_metric' => 'sessions',
                        'label' => __('Engagement time per session', $text_domain),
                        'format' => 'duration'
                    ),
                    'click_events' => array(
                        'type' => 'dimension_sum',
                        'dimension' => 'eventName',
                        'metric' => 'eventCount',
                        'match_values' => array('click'),
                        'label' => __('Click events', $text_domain),
                        'format' => 'number'
                    ),
                    'traffic_source_medium' => array(
                        'type' => 'dimension_top',
                        'dimension' => 'sessionSourceMedium',
                        'metric' => 'sessions',
                        'label' => __('Traffic source / medium', $text_domain),
                        'label_with_dimension' => __('Traffic source / medium (%s)', $text_domain),
                        'format' => 'number'
                    )
                )
            ),
            'general' => array(
                'label' => __('General website', $text_domain),
                'metrics' => array(
                    'addToCarts',
                    'eventCount',
                    'purchaseRevenue',
                    'itemPurchaseQuantity',
                    'sessions',
                    'userEngagementDuration',
                    'totalAdRevenue'
                ),
                'dimensions' => array('eventName', 'sessionSourceMedium'),
                'outputs' => array(
                    'add_to_cart_events' => array(
                        'type' => 'metric',
                        'metric' => 'addToCarts',
                        'label' => __('Add-to-cart events', $text_domain),
                        'format' => 'number'
                    ),
                    'click_events' => array(
                        'type' => 'dimension_sum',
                        'dimension' => 'eventName',
                        'metric' => 'eventCount',
                        'match_values' => array('click'),
                        'label' => __('Click events', $text_domain),
                        'format' => 'number'
                    ),
                    'purchase_events' => array(
                        'type' => 'dimension_sum',
                        'dimension' => 'eventName',
                        'metric' => 'eventCount',
                        'match_values' => array('purchase'),
                        'label' => __('Purchase events', $text_domain),
                        'format' => 'number'
                    ),
                    'ecommerce_revenue' => array(
                        'type' => 'metric',
                        'metric' => 'purchaseRevenue',
                        'label' => __('Ecommerce revenue', $text_domain),
                        'format' => 'currency',
                        'decimals' => 2
                    ),
                    'items_purchased' => array(
                        'type' => 'metric',
                        'metric' => 'itemPurchaseQuantity',
                        'label' => __('Items purchased', $text_domain),
                        'format' => 'number'
                    ),
                    'average_purchase_revenue' => array(
                        'type' => 'dimension_average_revenue',
                        'dimension' => 'eventName',
                        'revenue_metric' => 'purchaseRevenue',
                        'event_name' => 'purchase',
                        'count_metric' => 'eventCount',
                        'label' => __('Average purchase revenue', $text_domain),
                        'format' => 'currency',
                        'decimals' => 2
                    ),
                    'cart_abandonment_rate' => array(
                        'type' => 'dimension_abandonment_rate',
                        'dimension' => 'eventName',
                        'initiated_metric' => 'addToCarts',
                        'completed_event' => 'purchase',
                        'completed_metric' => 'eventCount',
                        'label' => __('Cart abandonment rate', $text_domain),
                        'format' => 'percentage',
                        'decimals' => 2
                    ),
                    'average_engagement_time' => array(
                        'type' => 'ratio',
                        'numerator' => 'userEngagementDuration',
                        'denominator' => 'sessions',
                        'label' => __('Average engagement time', $text_domain),
                        'format' => 'duration'
                    ),
                    'form_submissions' => array(
                        'type' => 'dimension_sum',
                        'dimension' => 'eventName',
                        'metric' => 'eventCount',
                        'match_values' => array('form_submit', 'form_submission', 'generate_lead', 'lead_form_submit', 'contact_form_submit'),
                        'label' => __('Form submissions', $text_domain),
                        'format' => 'number'
                    ),
                    'traffic_source_medium' => array(
                        'type' => 'dimension_top',
                        'dimension' => 'sessionSourceMedium',
                        'metric' => 'sessions',
                        'label' => __('Traffic source / medium', $text_domain),
                        'label_with_dimension' => __('Traffic source / medium (%s)', $text_domain),
                        'format' => 'number'
                    ),
                    'ad_revenue' => array(
                        'type' => 'metric',
                        'metric' => 'totalAdRevenue',
                        'label' => __('Ad revenue', $text_domain),
                        'format' => 'currency',
                        'decimals' => 2
                    )
                )
            )
        );
    }
}

