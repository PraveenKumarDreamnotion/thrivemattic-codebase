<?php
/**
 * Handle AI Traffic data fetching from GA4.
 *
 * This class inspects GA4 standard dimensions (no custom tagging required) to
 * surface visits originating from popular AI assistants and aggregators such
 * as ChatGPT, Perplexity, Gemini and similar tools.
 *
 * @since      1.0.0
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

namespace GA4_Insights;

class AI_Traffic_Data {

    /**
     * Known AI assistant referral sources to watch for in GA4.
     *
     * @var array<int, string>
     */
    private const AI_SOURCES = array(
        'chatgpt',            // ChatGPT web app (chatgpt.com / chat.openai.com)
        'openai',             // OpenAI domain variants
        'perplexity',         // Perplexity AI
        'claude.ai',          // Anthropic Claude
        'anthropic',          // Additional Anthropic hosts
        'bard.google',        // Google Bard legacy host
        'gemini.google',      // Google Gemini
        'ai.google',          // Additional Google AI hosts
        'search.app',         // Google AI overviews (Labs) host
        'you.com',            // You.com / YouChat
        'poe.com',            // Poe (Quora)
        'phind.com',          // Phind AI
        'copilot.microsoft',  // Microsoft Copilot (formerly Bing Chat)
        'brave.com',          // Brave AI search results
        'arc.net',            // Arc Browser AI summaries
        'neeva',              // Neeva AI (legacy but still seen in logs)
        'humata.ai',          // Other AI assistants that send clicks
        'andisearch.com'      // Andi AI search
    );

    /**
     * Access token for GA4 API.
     *
     * @var string
     */
    private $access_token;

    /**
     * Constructor.
     *
     * @param string $access_token GA4 API access token.
     */
    public function __construct($access_token) {
        $this->access_token = $access_token;
    }

    /**
     * Get AI traffic data from GA4.
     *
     * @param string $property_id GA4 property ID.
     * @param string $start_date  Start date (YYYY-MM-DD).
     * @param string $end_date    End date (YYYY-MM-DD).
     * @return array|\WP_Error AI traffic data or error.
     */
    public function get_ai_traffic_data($property_id, $start_date, $end_date) {
        if (empty($this->access_token)) {
            return new \WP_Error('no_token', __('Access token is required', 'ga4-insights-generator'));
        }

        $clean_property_id = str_replace('properties/', '', $property_id);

        $url = sprintf(
            'https://analyticsdata.googleapis.com/v1beta/properties/%s:runReport',
            $clean_property_id
        );

        $expressions = array();

        foreach (self::AI_SOURCES as $source) {
            $expressions[] = array(
                'filter' => array(
                    'fieldName'    => 'sessionSource',
                    'stringFilter' => array(
                        'matchType'     => 'CONTAINS',
                        'value'         => $source,
                        'caseSensitive' => false,
                    ),
                ),
            );
        }

        $request_body = array(
            'dateRanges' => array(
                array(
                    'startDate' => $start_date,
                    'endDate'   => $end_date,
                ),
            ),
            'dimensions' => array(
                array('name' => 'date'),
                array('name' => 'sessionSource'),
                array('name' => 'sessionMedium'),
                array('name' => 'landingPagePlusQueryString'),
                array('name' => 'pageTitle'),
            ),
            'metrics' => array(
                array('name' => 'sessions'),
                array('name' => 'totalUsers'),
                array('name' => 'screenPageViews'),
                array('name' => 'engagedSessions'),
                array('name' => 'conversions'),
            ),
            'dimensionFilter' => array(
                'orGroup' => array(
                    'expressions' => $expressions,
                ),
            ),
            'orderBys' => array(
                array(
                    'metric' => array('metricName' => 'sessions'),
                    'desc'   => true,
                ),
            ),
            'limit' => 250,
        );

        // Log the API request for debugging
        error_log(
            'GA4 Insights - AI Traffic API Request: ' . wp_json_encode(
                array(
                    'property_id' => $clean_property_id,
                    'date_range'  => $start_date . ' to ' . $end_date,
                    'filters'     => array_map(
                        function ($expr) {
                            return $expr['filter']['stringFilter']['value'];
                        },
                        $expressions
                    ),
                    'dimensions'  => array_map(
                        function ($dim) {
                            return $dim['name'];
                        },
                        $request_body['dimensions']
                    ),
                )
            )
        );

        $args = array(
            'method'  => 'POST',
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->access_token,
                'Content-Type'  => 'application/json',
            ),
            'body'    => wp_json_encode($request_body),
            'timeout' => 30,
        );

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            return $response;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if (200 !== $response_code) {
            $error_data    = json_decode($response_body, true);
            $error_message = isset($error_data['error']['message'])
                ? $error_data['error']['message']
                : __('Failed to fetch AI traffic data from GA4', 'ga4-insights-generator');

            error_log('GA4 Insights - AI Traffic API Error: HTTP ' . $response_code);
            error_log('GA4 Insights - AI Traffic API Error Response: ' . $response_body);
            if (isset($error_data['error'])) {
                error_log('GA4 Insights - AI Traffic API Error Details: ' . wp_json_encode($error_data['error']));
            }

            return new \WP_Error('ga4_api_error', $error_message, array('status' => $response_code));
        }

        $data = json_decode($response_body, true);

        error_log(
            'GA4 Insights - AI Traffic API Response: ' . wp_json_encode(
                array(
                    'has_rows'             => isset($data['rows']),
                    'rows_count'           => isset($data['rows']) ? count($data['rows']) : 0,
                    'has_dimension_headers' => isset($data['dimensionHeaders']),
                    'has_metric_headers'   => isset($data['metricHeaders']),
                )
            )
        );

        if (!isset($data['rows']) || empty($data['rows'])) {
            error_log('GA4 Insights - AI Traffic: No AI referral rows found in API response');

            return array(
                'total_sessions'        => 0,
                'total_users'           => 0,
                'total_page_views'      => 0,
                'total_engaged_sessions'=> 0,
                'total_conversions'     => 0,
                'sources'               => array(),
                'landing_pages'         => array(),
                'tracked_sources'       => self::AI_SOURCES,
                'message'               => __('<b>No AI-assisted referral traffic detected for this period.</b><br>We track visits from sources such as ChatGPT, Perplexity, Gemini, Claude, You.com, and similar AI assistants. Once these platforms send visitors to your website, the data will appear here.', 'ga4-insights-generator'),
            );
        }

        // Log raw API response structure for debugging
        if (isset($data['rows']) && !empty($data['rows'])) {
            $source_breakdown = array();
            foreach ($data['rows'] as $row) {
                if (isset($row['dimensionValues'][1]['value'])) {
                    $source = $row['dimensionValues'][1]['value'];
                    $sessions = isset($row['metricValues'][0]['value']) ? (int) $row['metricValues'][0]['value'] : 0;
                    if (!isset($source_breakdown[$source])) {
                        $source_breakdown[$source] = 0;
                    }
                    $source_breakdown[$source] += $sessions;
                }
            }
            error_log('GA4 Insights - AI Traffic Raw API Breakdown by Source: ' . wp_json_encode($source_breakdown));
        }

        // Get accurate session totals matching GA4 dashboard (without dimension breakdown)
        $dashboard_totals = $this->get_dashboard_matching_totals($clean_property_id, $start_date, $end_date);

        $processed = $this->process_ai_traffic_data($data, $dashboard_totals);
        $processed['tracked_sources'] = self::AI_SOURCES;

        // Log final aggregated totals for comparison
        if (!empty($processed['sources'])) {
            $final_totals = array();
            foreach ($processed['sources'] as $source) {
                $final_totals[$source['source']] = $source['sessions'];
            }
            error_log('GA4 Insights - AI Traffic Final Aggregated Totals: ' . wp_json_encode($final_totals));
        }

        return $processed;
    }

    /**
     * Process raw GA4 AI traffic data into structured format.
     *
     * @param array      $data            Raw GA4 API response.
     * @param array|null $dashboard_totals Optional accurate session totals from dashboard-matching API call.
     * @return array Processed data.
     */
    private function process_ai_traffic_data($data, $dashboard_totals = null) {
        $processed = array(
            'total_sessions'         => 0,
            'total_users'            => 0,
            'total_page_views'       => 0,
            'total_engaged_sessions' => 0,
            'total_conversions'      => 0,
            'sources'                => array(),
            'landing_pages'          => array(),
        );

        $source_map  = array();
        $landing_map = array();

        foreach ($data['rows'] as $row) {
            if (!isset($row['dimensionValues'], $row['metricValues'])) {
                continue;
            }

            $dimensions = $row['dimensionValues'];
            $metrics    = $row['metricValues'];

            $date            = isset($dimensions[0]['value']) ? $dimensions[0]['value'] : '';
            $session_source  = isset($dimensions[1]['value']) ? $dimensions[1]['value'] : '';
            $session_medium  = isset($dimensions[2]['value']) ? $dimensions[2]['value'] : '';
            $landing_page    = isset($dimensions[3]['value']) ? $dimensions[3]['value'] : '';
            $page_title      = isset($dimensions[4]['value']) ? $dimensions[4]['value'] : '';

            // Log all sessionSource values with date to debug.log
            if ($session_source) {
                // GA4 returns dates in YYYYMMDD format
                $formatted_date = $date;
                if ($date && strlen($date) === 8) {
                    $formatted_date = substr($date, 0, 4) . '-' . substr($date, 4, 2) . '-' . substr($date, 6, 2);
                }
                $row_sessions = isset($metrics[0]['value']) ? (int) $metrics[0]['value'] : 0;
                error_log(
                    sprintf(
                        'GA4 Insights - AI Traffic: sessionSource="%s" | date=%s | medium=%s | landingPage=%s | sessions=%d',
                        $session_source,
                        $formatted_date ?: 'N/A',
                        $session_medium ?: '(not set)',
                        $landing_page ? substr($landing_page, 0, 50) . '...' : '(not set)',
                        $row_sessions
                    )
                );
            }

            $sessions        = isset($metrics[0]['value']) ? (int) $metrics[0]['value'] : 0;
            $users           = isset($metrics[1]['value']) ? (int) $metrics[1]['value'] : 0;
            $page_views      = isset($metrics[2]['value']) ? (int) $metrics[2]['value'] : 0;
            $engaged_sessions = isset($metrics[3]['value']) ? (int) $metrics[3]['value'] : 0;
            $conversions     = isset($metrics[4]['value']) ? (float) $metrics[4]['value'] : 0.0;

            $processed['total_sessions']         += $sessions;
            $processed['total_users']            += $users;
            $processed['total_page_views']       += $page_views;
            $processed['total_engaged_sessions'] += $engaged_sessions;
            $processed['total_conversions']      += $conversions;

            $source_key = strtolower($session_source . '|' . $session_medium);

            if (!isset($source_map[$source_key])) {
                $source_map[$source_key] = array(
                    'source'            => $session_source ?: __('(not set)', 'ga4-insights-generator'),
                    'medium'            => $session_medium ?: __('(not set)', 'ga4-insights-generator'),
                    'sessions'          => 0,
                    'users'             => 0,
                    'pageviews'         => 0,
                    'engaged_sessions'  => 0,
                    'conversions'       => 0.0,
                    'landing_pages'     => array(),
                );
            }

            $source_map[$source_key]['sessions']         += $sessions;
            $source_map[$source_key]['users']            += $users;
            $source_map[$source_key]['pageviews']        += $page_views;
            $source_map[$source_key]['engaged_sessions'] += $engaged_sessions;
            $source_map[$source_key]['conversions']      += $conversions;

            if ($landing_page) {
                if (!isset($source_map[$source_key]['landing_pages'][$landing_page])) {
                    $source_map[$source_key]['landing_pages'][$landing_page] = 0;
                }
                $source_map[$source_key]['landing_pages'][$landing_page] += $sessions;

                if (!isset($landing_map[$landing_page])) {
                    $landing_map[$landing_page] = array(
                        'landing_page'      => $landing_page,
                        'title'             => $page_title,
                        'sessions'          => 0,
                        'users'             => 0,
                        'pageviews'         => 0,
                        'engaged_sessions'  => 0,
                        'conversions'       => 0.0,
                        'sources'           => array(),
                    );
                }

                $landing_map[$landing_page]['sessions']         += $sessions;
                $landing_map[$landing_page]['users']            += $users;
                $landing_map[$landing_page]['pageviews']        += $page_views;
                $landing_map[$landing_page]['engaged_sessions'] += $engaged_sessions;
                $landing_map[$landing_page]['conversions']      += $conversions;

                $landing_source_key = $session_source ?: __('(not set)', 'ga4-insights-generator');
                if (!isset($landing_map[$landing_page]['sources'][$landing_source_key])) {
                    $landing_map[$landing_page]['sources'][$landing_source_key] = 0;
                }
                $landing_map[$landing_page]['sources'][$landing_source_key] += $sessions;
            }
        }

        // Override session counts with accurate dashboard-matching totals if available
        if (!empty($dashboard_totals)) {
            foreach ($source_map as $source_key => &$source) {
                $source_name = strtolower($source['source']);
                if (isset($dashboard_totals[$source_name])) {
                    // Handle both old format (just sessions count) and new format (array with sessions and engaged_sessions)
                    if (is_array($dashboard_totals[$source_name])) {
                        $new_sessions = $dashboard_totals[$source_name]['sessions'];
                        $new_engaged_sessions = $dashboard_totals[$source_name]['engaged_sessions'];
                    } else {
                        // Backward compatibility with old format
                        $new_sessions = $dashboard_totals[$source_name];
                        $new_engaged_sessions = null; // Will keep original if not provided
                    }
                    
                    $old_sessions = $source['sessions'];
                    $old_engaged_sessions = $source['engaged_sessions'];
                    
                    if ($old_sessions > 0 && $new_sessions > 0) {
                        $ratio = $new_sessions / $old_sessions;
                        // Update sessions to accurate total
                        $source['sessions'] = $new_sessions;
                        
                        // Update engaged_sessions to match dashboard if available
                        if ($new_engaged_sessions !== null) {
                            $source['engaged_sessions'] = $new_engaged_sessions;
                            error_log(
                                sprintf(
                                    'GA4 Insights - AI Traffic: Correcting %s - Sessions: %d→%d, Engaged Sessions: %d→%d',
                                    $source['source'],
                                    $old_sessions,
                                    $new_sessions,
                                    $old_engaged_sessions,
                                    $new_engaged_sessions
                                )
                            );
                        } else {
                            // Only adjust if the ratio is significantly different (more than 10%)
                            if (abs($ratio - 1.0) > 0.1) {
                                error_log(
                                    sprintf(
                                        'GA4 Insights - AI Traffic: Correcting sessions for %s from %d to %d (ratio: %.2f)',
                                        $source['source'],
                                        $old_sessions,
                                        $new_sessions,
                                        $ratio
                                    )
                                );
                            }
                        }
                    }
                }
            }
            unset($source);
        }

        // Format source data.
        foreach ($source_map as &$source) {
            $engagement_rate = 0.0;
            if ($source['sessions'] > 0) {
                $engagement_rate = ($source['engaged_sessions'] / $source['sessions']) * 100;
            }
            $source['engagement_rate']  = $engagement_rate;
            $source['conversion_rate']  = ($source['sessions'] > 0)
                ? ($source['conversions'] / $source['sessions']) * 100
                : 0.0;
            $source['landing_page_count'] = count($source['landing_pages']);
            unset($source['landing_pages']);
        }
        unset($source);

        // Format landing page data.
        foreach ($landing_map as &$landing) {
            $engagement_rate = 0.0;
            if ($landing['sessions'] > 0) {
                $engagement_rate = ($landing['engaged_sessions'] / $landing['sessions']) * 100;
            }

            arsort($landing['sources']);
            $top_source = key($landing['sources']);

            $landing['engagement_rate'] = $engagement_rate;
            $landing['top_source']      = $top_source;
            $landing['source_count']    = count($landing['sources']);
            unset($landing['sources']);
        }
        unset($landing);

        // Recalculate total_sessions from corrected source totals
        $processed['total_sessions'] = 0;
        foreach ($source_map as $source) {
            $processed['total_sessions'] += $source['sessions'];
        }

        $sources = array_values($source_map);
        usort(
            $sources,
            function ($a, $b) {
                return $b['sessions'] <=> $a['sessions'];
            }
        );

        $landing_pages = array_values($landing_map);
        usort(
            $landing_pages,
            function ($a, $b) {
                return $b['sessions'] <=> $a['sessions'];
            }
        );

        $processed['sources']       = array_slice($sources, 0, 20);
        $processed['landing_pages'] = array_slice($landing_pages, 0, 20);

        return $processed;
    }

    /**
     * Get accurate session totals matching GA4 dashboard view exactly.
     * This API call uses only sessionSource and sessionMedium (no date/landing page breakdown)
     * to get correct session counts that match the dashboard.
     *
     * @param string $property_id GA4 property ID.
     * @param string $start_date  Start date (YYYY-MM-DD).
     * @param string $end_date    End date (YYYY-MM-DD).
     * @return array Associative array of source => sessions, or empty array on error.
     */
    private function get_dashboard_matching_totals($property_id, $start_date, $end_date) {
        $clean_property_id = str_replace('properties/', '', $property_id);

        $url = sprintf(
            'https://analyticsdata.googleapis.com/v1beta/properties/%s:runReport',
            $clean_property_id
        );

        $expressions = array();
        foreach (self::AI_SOURCES as $source) {
            $expressions[] = array(
                'filter' => array(
                    'fieldName'    => 'sessionSource',
                    'stringFilter' => array(
                        'matchType'     => 'CONTAINS',
                        'value'         => $source,
                        'caseSensitive' => false,
                    ),
                ),
            );
        }

        // Request with ONLY sessionSource and sessionMedium (matching dashboard "Session source / medium" view)
        $request_body = array(
            'dateRanges' => array(
                array(
                    'startDate' => $start_date,
                    'endDate'   => $end_date,
                ),
            ),
            'dimensions' => array(
                array('name' => 'sessionSource'),
                array('name' => 'sessionMedium'),
            ),
            'metrics' => array(
                array('name' => 'sessions'),
                array('name' => 'engagedSessions'),
            ),
            'dimensionFilter' => array(
                'orGroup' => array(
                    'expressions' => $expressions,
                ),
            ),
            'orderBys' => array(
                array(
                    'metric' => array('metricName' => 'sessions'),
                    'desc'   => true,
                ),
            ),
            'limit' => 250,
        );

        $args = array(
            'method'  => 'POST',
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->access_token,
                'Content-Type'  => 'application/json',
            ),
            'body'    => wp_json_encode($request_body),
            'timeout' => 15,
        );

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            error_log('GA4 Insights - AI Traffic Dashboard-Matching API Error: ' . $response->get_error_message());
            return array();
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if (200 !== $response_code) {
            error_log('GA4 Insights - AI Traffic Dashboard-Matching API Error: HTTP ' . $response_code);
            return array();
        }

        $diag_data = json_decode($response_body, true);
        if (!isset($diag_data['rows']) || empty($diag_data['rows'])) {
            error_log('GA4 Insights - AI Traffic Dashboard-Matching: No rows returned');
            return array();
        }

        $dashboard_match_totals = array();
        foreach ($diag_data['rows'] as $row) {
            if (isset($row['dimensionValues'][0]['value'], $row['metricValues'][0]['value'])) {
                $source = strtolower($row['dimensionValues'][0]['value']);
                $sessions = (int) $row['metricValues'][0]['value'];
                $engaged_sessions = isset($row['metricValues'][1]['value']) ? (int) $row['metricValues'][1]['value'] : 0;
                if (!isset($dashboard_match_totals[$source])) {
                    $dashboard_match_totals[$source] = array(
                        'sessions' => 0,
                        'engaged_sessions' => 0
                    );
                }
                $dashboard_match_totals[$source]['sessions'] += $sessions;
                $dashboard_match_totals[$source]['engaged_sessions'] += $engaged_sessions;
            }
        }

        error_log('GA4 Insights - AI Traffic Dashboard-Matching Totals (sessionSource+sessionMedium only): ' . wp_json_encode($dashboard_match_totals));
        error_log('GA4 Insights - AI Traffic Dashboard-Matching Total Rows: ' . count($diag_data['rows']));

        return $dashboard_match_totals;
    }

    /**
     * Get simplified AI traffic summary.
     *
     * @param string $property_id GA4 property ID.
     * @param string $start_date  Start date (YYYY-MM-DD).
     * @param string $end_date    End date (YYYY-MM-DD).
     * @return array|\WP_Error Summary data or error.
     */
    public function get_ai_traffic_summary($property_id, $start_date, $end_date) {
        $data = $this->get_ai_traffic_data($property_id, $start_date, $end_date);

        if (is_wp_error($data)) {
            return $data;
        }

        return array(
            'total_sessions' => isset($data['total_sessions']) ? $data['total_sessions'] : 0,
            'total_users'    => isset($data['total_users']) ? $data['total_users'] : 0,
            'total_pages'    => isset($data['landing_pages']) ? count($data['landing_pages']) : 0,
            'sources'        => isset($data['sources']) ? count($data['sources']) : 0,
        );
    }
}

