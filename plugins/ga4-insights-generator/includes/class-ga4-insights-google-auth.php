<?php
/**
 * Handle Google OAuth2 authentication and token management.
 *
 * @since      1.0.0
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

namespace GA4_Insights;

class Google_Auth {
    /**
     * Google OAuth2 client ID
     *
     * @var string
     */
    private $client_id;

    /**
     * Google OAuth2 client secret
     *
     * @var string
     */
    private $client_secret;

    /**
     * Google OAuth2 redirect URI
     *
     * @var string
     */
    private $redirect_uri;

    /**
     * Constructor.
     */
    public function __construct() {
        $this->client_id = ga4_get_option('ga4_insights_google_client_id');
        $this->client_secret = ga4_get_option('ga4_insights_google_client_secret');
        $this->redirect_uri = admin_url('admin-ajax.php') . '?action=ga4_insights_oauth_callback';
    }

    /**
     * Get the Google OAuth2 authorization URL.
     *
     * @return string
     */
    public function get_auth_url() {
        $params = array(
            'client_id' => $this->client_id,
            'redirect_uri' => $this->redirect_uri,
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/analytics.readonly https://www.googleapis.com/auth/analytics.manage.users.readonly',
            'access_type' => 'offline',
            'prompt' => 'consent'
        );

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }

    /**
     * Exchange authorization code for access token.
     *
     * @param string $code Authorization code from Google
     * @return array|WP_Error Token data or error
     */
    public function get_token($code) {
        $response = wp_remote_post('https://oauth2.googleapis.com/token', array(
            'body' => array(
                'client_id' => $this->client_id,
                'client_secret' => $this->client_secret,
                'code' => $code,
                'redirect_uri' => $this->redirect_uri,
                'grant_type' => 'authorization_code'
            ),
            'headers' => array(
                'Content-Type' => 'application/x-www-form-urlencoded'
            )
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (isset($body['error'])) {
            return new \WP_Error('google_oauth_error', $body['error_description'] ?? $body['error']);
        }

        // Store the token
        $this->store_token($body);

        return $body;
    }

    /**
     * Refresh the access token
     */
    public function refresh_token() {
        try {
            $refresh_token = $this->get_refresh_token();
            
            if (!$refresh_token) {
                return new \WP_Error('no_refresh_token', 'No refresh token found');
            }

            $response = wp_remote_post('https://oauth2.googleapis.com/token', array(
                'body' => array(
                    'client_id' => $this->client_id,
                    'client_secret' => $this->client_secret,
                    'refresh_token' => $refresh_token,
                    'grant_type' => 'refresh_token'
                )
            ));

            if (is_wp_error($response)) {
                return $response;
            }

            $body = json_decode(wp_remote_retrieve_body($response), true);
            
            if (!empty($body['access_token'])) {
                // Update the stored token
                ga4_set_transient('ga4_insights_google_token', array(
                    'access_token' => $body['access_token'],
                    'expires_in' => $body['expires_in'],
                    'created' => time()
                ), $body['expires_in']);
                
                return true;
            }

            return new \WP_Error('refresh_failed', 'Failed to refresh token');
            
        } catch (\Exception $e) {
            error_log('GA4 Insights - Token Refresh Error: ' . $e->getMessage());
            return new \WP_Error('refresh_exception', $e->getMessage());
        }
    }

    /**
     * Store the token data securely.
     *
     * @param array $token_data
     */
    private function store_token($token_data) {
        if (!isset($token_data['access_token'])) {
            return;
        }

        // Store token data in a transient that expires when the access token expires
        $expires_in = isset($token_data['expires_in']) ? (int)$token_data['expires_in'] : 3600;
        
        ga4_set_transient(
            'ga4_insights_google_token',
            $token_data,
            $expires_in
        );

        // Store refresh token separately if provided
        if (isset($token_data['refresh_token'])) {
            ga4_update_option('ga4_insights_google_refresh_token', $token_data['refresh_token'], 'yes');
        }
    }

    /**
     * Get the stored access token, refreshing it if necessary.
     *
     * @return string|WP_Error Access token or error
     */
    public function get_access_token() {
        $token_data = ga4_get_transient('ga4_insights_google_token');
        
        if (!$token_data) {
            $refresh_token = ga4_get_option('ga4_insights_google_refresh_token');
            
            if (!$refresh_token) {
                return new \WP_Error('no_token', __('No valid token found. Please authenticate with Google.', 'ga4-insights-generator'));
            }

            $new_token_data = $this->refresh_token();
            
            if (is_wp_error($new_token_data)) {
                return $new_token_data;
            }

            $token_data = $new_token_data;
        }

        if (!isset($token_data['access_token'])) {
            return new \WP_Error('invalid_token', __('Invalid token data', 'ga4-insights-generator'));
        }

        return $token_data['access_token'];
    }

    /**
     * Revoke the current token.
     *
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    public function revoke_token() {
        $token_data = ga4_get_transient('ga4_insights_google_token');
        
        if (!$token_data || !isset($token_data['access_token'])) {
            return new \WP_Error('no_token', __('No token to revoke.', 'ga4-insights-generator'));
        }

        $response = wp_remote_post('https://oauth2.googleapis.com/revoke', array(
            'body' => array(
                'token' => $token_data['access_token']
            )
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        // Clean up stored tokens
        ga4_delete_transient('ga4_insights_google_token');
        ga4_delete_option('ga4_insights_google_refresh_token');

        return true;
    }

    /**
     * Get user information from Google.
     *
     * @param string $access_token
     * @return array|WP_Error User data or error
     */
    public function get_user_info($access_token) {
        try {
            $response = wp_remote_get('https://www.googleapis.com/oauth2/v2/userinfo', array(
                'headers' => array(
                    'Authorization' => 'Bearer ' . $access_token
                )
            ));

            if (is_wp_error($response)) {
                return array();
            }

            $body = wp_remote_retrieve_body($response);
            return json_decode($body, true) ?: array();
        } catch (\Exception $e) {
            return array();
        }
    }

    /**
     * Exchange authorization code for access token and get user info.
     *
     * @param string $code Authorization code from Google
     * @return array|WP_Error Token data with user info or error
     */
    public function get_token_and_user_info($code) {
        $token_data = $this->get_token($code);
        
        if (is_wp_error($token_data)) {
            return $token_data;
        }

        // Store token data in WordPress option
        ga4_update_option('ga4_insights_token_data', wp_json_encode($token_data));

        $user_info = $this->get_user_info($token_data['access_token']);
        
        if (empty($user_info) || !isset($user_info['email'])) {
            return new \WP_Error('user_info_error', 'Failed to get user information');
        }

        return array(
            'token_data' => $token_data,
            'user_info' => $user_info
        );
    }

    /**
     * Get GA4 properties for the authenticated user.
     *
     * @return array|WP_Error List of GA4 properties or error
     */
    public function get_ga4_properties() {
        $access_token = $this->get_access_token();
        
        if (is_wp_error($access_token)) {
            return $access_token;
        }

        // First get the account summaries
        $response = wp_remote_get('https://analyticsadmin.googleapis.com/v1beta/accountSummaries', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $access_token
            )
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (isset($body['error'])) {
            return new \WP_Error('google_analytics_error', $body['error']['message'] ?? 'Failed to fetch GA4 properties');
        }

        $properties = array();
        
        // Extract properties from account summaries
        if (isset($body['accountSummaries']) && is_array($body['accountSummaries'])) {
            foreach ($body['accountSummaries'] as $account) {
                if (isset($account['propertySummaries']) && is_array($account['propertySummaries'])) {
                    foreach ($account['propertySummaries'] as $property) {
                        $property_id = str_replace('properties/', '', $property['property']);
                        
                        // Get data streams for the property
                        $streams_response = wp_remote_get("https://analyticsadmin.googleapis.com/v1beta/{$property['property']}/dataStreams", array(
                            'headers' => array(
                                'Authorization' => 'Bearer ' . $access_token
                            )
                        ));
                        
                        $domain_name = '';
                        if (!is_wp_error($streams_response)) {
                            $streams_data = json_decode(wp_remote_retrieve_body($streams_response), true);
                            
                            if (isset($streams_data['dataStreams'])) {
                                foreach ($streams_data['dataStreams'] as $stream) {
                                    if ($stream['type'] === 'WEB_DATA_STREAM') {
                                        $domain_name = $stream['webStreamData']['defaultUri'] ?? '';
                                        break;
                                    }
                                }
                            }
                        }
                        
                        $properties[] = array(
                            'accountId' => $account['account'],
                            'accountName' => $account['displayName'],
                            'propertyId' => $property['property'],
                            'propertyName' => $property['displayName'],
                            'domainName' => $domain_name
                        );
                        
                        // Note: Website type detection is now handled only during report generation
                        // to avoid unnecessary processing of all properties
                        // $this->trigger_website_type_detection($property_id);
                    }
                }
            }
        }

        return $properties;
    }

    /**
     * Get the email of the authenticated user
     *
     * @return string|WP_Error The user's email or error
     */
    public function get_user_email() {
        $token_data = ga4_get_transient('ga4_insights_google_token');
        
        if (!$token_data) {
            return new \WP_Error('no_token', __('No valid token found', 'ga4-insights-generator'));
        }

        $access_token = $token_data['access_token'];
        $user_info = $this->get_user_info($access_token);
        
        if (is_wp_error($user_info)) {
            return $user_info;
        }

        return $user_info['email'];
    }

    /**
     * Make a request to the Google Analytics API
     */
    public function get_ga4_data($url, $args = array()) {
        try {
            if (!isset($args['headers'])) {
                $args['headers'] = array();
            }

            // Add required headers
            $args['headers'] = array_merge($args['headers'], array(
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'WordPress/' . get_bloginfo('version') . '; ' . get_bloginfo('url')
            ));

            // Set timeout and SSL verification
            $args['timeout'] = 30;
            $args['sslverify'] = true;

            // Add retry logic
            $max_retries = 3;
            $retry_count = 0;
            $response = null;

            while ($retry_count < $max_retries) {
                $response = wp_remote_request($url, $args);
                
                if (!is_wp_error($response)) {
                    $status_code = wp_remote_retrieve_response_code($response);
                    
                    if ($status_code === 200) {
                        return json_decode(wp_remote_retrieve_body($response), true);
                    }
                    
                    // Log detailed error information
                    if ($status_code !== 200) {
                        error_log(sprintf(
                            'GA4 Insights - API Error: Status %d, Response: %s, URL: %s',
                            $status_code,
                            wp_remote_retrieve_body($response),
                            $url
                        ));
                    }
                }
                
                $retry_count++;
                if ($retry_count < $max_retries) {
                    sleep(1);
                }
            }

            return new \WP_Error(
                'ga4_api_error',
                'Failed to fetch data from Google Analytics API after ' . $max_retries . ' attempts',
                array('status' => 400)
            );

        } catch (\Exception $e) {
            error_log('GA4 Insights - Exception in get_ga4_data: ' . $e->getMessage());
            return new \WP_Error('ga4_api_exception', $e->getMessage());
        }
    }

    public function get_refresh_token() {
        $token_data = ga4_get_option('ga4_insights_token_data');
        if ($token_data) {
            $token_data = json_decode($token_data, true);
            return $token_data['refresh_token'] ?? null;
        }
        return null;
    }

    /**
     * Refresh access token if needed
     * 
     * @param string $current_token Current access token
     * @param string $refresh_token Refresh token
     * @return string|WP_Error Refreshed access token or error
     */
    public function refresh_access_token_if_needed($current_token, $refresh_token) {
        try {
            if (empty($refresh_token)) {
                return new \WP_Error('invalid_refresh_token', 'Refresh token is missing');
            }

            // Get client credentials
            $client_id = ga4_get_option('ga4_insights_google_client_id');
            $client_secret = ga4_get_option('ga4_insights_google_client_secret');

            if (empty($client_id) || empty($client_secret)) {
                return new \WP_Error('invalid_credentials', 'Google client credentials are missing');
            }

            $response = wp_remote_post('https://oauth2.googleapis.com/token', array(
                'body' => array(
                    'client_id' => $client_id,
                    'client_secret' => $client_secret,
                    'refresh_token' => $refresh_token,
                    'grant_type' => 'refresh_token'
                ),
                'timeout' => 15,
                'headers' => array(
                    'Content-Type' => 'application/x-www-form-urlencoded'
                )
            ));

            if (is_wp_error($response)) {
                return $response;
            }

            $body = json_decode(wp_remote_retrieve_body($response), true);
            $response_code = wp_remote_retrieve_response_code($response);
            
            if (isset($body['error'])) {
                if ($body['error'] === 'invalid_grant') {
                    return new \WP_Error('reauth_required', 'Reauthorization required. Please reconnect your Google account.');
                }
                
                $error_message = isset($body['error_description']) ? $body['error_description'] : $body['error'];
                return new \WP_Error('token_refresh_failed', 'Failed to refresh access token: ' . $error_message);
            }

            if (!isset($body['access_token'])) {
                return new \WP_Error('invalid_response', 'Invalid response from Google OAuth server');
            }

            return $body['access_token'];

        } catch (\Exception $e) {
            return new \WP_Error('token_refresh_exception', $e->getMessage());
        }
    }

    /**
     * Validate user access to GA4 property
     */
    private function validate_user_access($access_token, $property_id) {
        $response = wp_remote_get(
            "https://analyticsadmin.googleapis.com/v1beta/properties/$property_id",
            array(
                'headers' => array(
                    'Authorization' => 'Bearer ' . $access_token
                )
            )
        );

        if (is_wp_error($response)) {
            return false;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        return !isset($body['error']);
    }

    /**
     * Get GA4 advanced metrics data for paid subscribers
     */
    public function get_ga4_advanced_metrics($property_id, $date_range, $access_token, ?string $website_type = null) {
        error_log('GA4 Insights - Starting paid metrics fetch for website type: ' . ($website_type ?? 'auto'));

        try {
            if (empty($access_token)) {
                error_log('GA4 Insights - Paid metrics: Missing access token');
                return new \WP_Error('invalid_token', 'Missing access token');
            }

            $manager = new Paid_Metrics_Manager();
            $normalized_type = $website_type ? $manager->normalize_type($website_type) : 'general';

            $result = $manager->fetch_metrics(
                $property_id,
                $date_range,
                $access_token,
                $normalized_type,
                function (string $prop_id, string $token, array $request_body) {
                    return $this->perform_ga4_paid_request($prop_id, $token, $request_body);
                }
            );

            if (is_wp_error($result)) {
                error_log('GA4 Insights - Paid metrics API error: ' . $result->get_error_message());
                return $result;
            }

            return $result;

        } catch (\Exception $e) {
            error_log('GA4 Insights - Exception in get_ga4_advanced_metrics: ' . $e->getMessage());
            return new \WP_Error('ga4_metrics_error', $e->getMessage());
        }
    }

    /**
     * Get GA4 advanced metrics comparison data for paid subscribers
     *
     * @param string $property_id The GA4 property ID
     * @param array $comparison_date_range The comparison date range
     * @param string $access_token The access token for API authentication
     * @return array|WP_Error Response data or error
     */
    public function get_ga4_advanced_metrics_comparison($property_id, $comparison_date_range, $access_token, ?string $website_type = null) {
        return $this->get_ga4_advanced_metrics($property_id, $comparison_date_range, $access_token, $website_type);
    }

    /**
     * Execute GA4 paid metrics request.
     *
     * @param string $property_id
     * @param string $access_token
     * @param array<string, mixed> $request_body
     * @return array<string, mixed>|\WP_Error
     */
    private function perform_ga4_paid_request(string $property_id, string $access_token, array $request_body)
    {
        $clean_property_id = str_replace('properties/', '', $property_id);
        $url = sprintf('https://analyticsdata.googleapis.com/v1beta/properties/%s:runReport', $clean_property_id);

        $args = array(
            'timeout' => 180,
            'sslverify' => true,
            'headers' => array(
                'Authorization' => 'Bearer ' . $access_token,
                'Content-Type' => 'application/json'
            ),
            'body' => wp_json_encode($request_body),
            'httpversion' => '1.1'
        );

        error_log('GA4 Insights - Paid metrics request body: ' . wp_json_encode($request_body));

        $response = wp_remote_post($url, $args);

        if (is_wp_error($response) && strpos($response->get_error_message(), 'SSL') !== false) {
            error_log('GA4 Insights - Paid metrics SSL error, retrying without verification');
            $args['sslverify'] = false;
            $args['ssl'] = array(
                'verify_peer' => false,
                'verify_peer_name' => false
            );
            $response = wp_remote_post($url, $args);
        }

        if (is_wp_error($response)) {
            return $response;
        }

        $body = wp_remote_retrieve_body($response);
        $decoded = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('GA4 Insights - Paid metrics JSON decode error: ' . json_last_error_msg());
            error_log('GA4 Insights - Paid metrics raw response body: ' . substr($body, 0, 1000));
            return new \WP_Error('ga4_invalid_response', 'Invalid GA4 response for paid metrics');
        }

        // Log response structure for debugging
        error_log('GA4 Insights - Paid metrics API response structure: ' . wp_json_encode([
            'has_totals' => isset($decoded['totals']),
            'has_rows' => isset($decoded['rows']),
            'rows_count' => isset($decoded['rows']) ? count($decoded['rows']) : 0,
            'has_metric_headers' => isset($decoded['metricHeaders']),
            'has_dimension_headers' => isset($decoded['dimensionHeaders']),
            'response_keys' => array_keys($decoded)
        ]));

        return $decoded;
    }
} 