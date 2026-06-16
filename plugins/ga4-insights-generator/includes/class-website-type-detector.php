<?php
/**
 * Website Type Detector
 *
 * @since      1.0.0
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

namespace GA4_Insights;

/**
 * Website Type Detector Class
 * 
 * Handles the detection of website types by analyzing URLs and HTML content
 */
class Website_Type_Detector {

    /**
     * Constructor
     */
    public function __construct() {
        $this->log_detection_step('Website Type Detector initialized');
    }

    /**
     * Main detection method
     * 
     * @param string $property_id Google Analytics property ID
     * @return string|WP_Error Detected website type or error
     */
    public function detect_website_type($property_id) {
        $this->log_detection_step("Starting website type detection for property: {$property_id}");
        
        try {
            // First attempt: Get website URL from Google Analytics API
            $website_url = $this->get_website_url_from_ga($property_id);
            
            if (is_wp_error($website_url)) {
                $error_code = $website_url->get_error_code();
                $error_message = $website_url->get_error_message();
                
                $this->log_detection_step("Failed to get website URL from GA API: {$error_message} (Code: {$error_code})");
                
                // Check if it's a network error
                if ($error_code === 'network_error') {
                    $this->log_detection_step("Network error detected - proceeding with fallback methods");
                }
                
                // Fallback 1: Try to get URL from database
                $this->log_detection_step("Fallback 1: Attempting to get website URL from database");
                $website_url = $this->get_website_url_from_database($property_id);
                
                if (!$website_url) {
                    $this->log_detection_step("No website URL found in database");
                    
                    // Fallback 2: Domain-based detection using property ID patterns
                    $this->log_detection_step("Fallback 2: Attempting domain-based detection from property ID patterns");
                    $detection_result = $this->detect_by_property_id_patterns($property_id);
                    if ($detection_result) {
                        $this->log_detection_step("Domain-based detection successful: {$detection_result['type']} (confidence: {$detection_result['confidence']}%)");
                        return $detection_result;
                    }
                    
                    $this->log_detection_step("Domain-based detection failed - no patterns matched");
                    
                    // Fallback 3: Generic unknown classification
                    $this->log_detection_step("Fallback 3: Using generic unknown classification");
                    return $this->create_unknown_result("No website URL available and domain detection failed. Network error: {$error_message}");
                } else {
                    $this->log_detection_step("Found website URL in database: {$website_url}");
                }
            } else {
                $this->log_detection_step("Successfully retrieved website URL from GA API: {$website_url}");
            }
            
            // Validate the URL
            if (!$this->is_valid_url($website_url)) {
                $this->log_detection_step("Invalid website URL: {$website_url}");
                return $this->create_unknown_result("Invalid website URL format: {$website_url}");
            }
            
            // Perform website type detection
            $this->log_detection_step("Performing full website type detection for URL: {$website_url}");
            return $this->perform_detection($website_url);
            
        } catch (Exception $e) {
            $error_message = "Exception during website type detection: " . $e->getMessage();
            $this->log_detection_step($error_message);
            return $this->create_unknown_result($error_message);
        }
    }

    /**
     * Get website URL from Google Analytics Admin API
     * 
     * @param string $property_id Google Analytics property ID
     * @return string|WP_Error Website URL or error
     */
    public function get_website_url_from_ga($property_id) {
        $this->log_detection_step("Retrieving website URL from GA Admin API for property: {$property_id}");
        
        try {
            // Get access token
            $google_auth = new Google_Auth();
            $access_token = $google_auth->get_access_token();
            
            if (is_wp_error($access_token)) {
                $this->log_detection_step("Error getting access token: " . $access_token->get_error_message());
                return $access_token;
            }
            
            $this->log_detection_step("Successfully obtained access token");
            
            // Get data streams for the property
            $streams_url = "https://analyticsadmin.googleapis.com/v1beta/properties/{$property_id}/dataStreams";
            
            $response = wp_remote_get($streams_url, array(
                'headers' => array(
                    'Authorization' => 'Bearer ' . $access_token,
                    'Content-Type' => 'application/json'
                ),
                'timeout' => 30
            ));
            
            if (is_wp_error($response)) {
                $error_message = $response->get_error_message();
                $this->log_detection_step("Error making API request: " . $error_message);
                
                // Check for specific network errors
                if (strpos($error_message, 'Could not resolve host') !== false) {
                    $this->log_detection_step("Network connectivity issue detected - DNS resolution failed. Will use fallback methods.");
                    return new \WP_Error('network_error', 'Network connectivity issue: ' . $error_message . '. Using fallback detection methods.');
                }
                
                if (strpos($error_message, 'cURL error 6') !== false) {
                    $this->log_detection_step("cURL error 6 detected - DNS resolution failed. Will use fallback methods.");
                    return new \WP_Error('network_error', 'DNS resolution failed: ' . $error_message . '. Using fallback detection methods.');
                }
                
                if (strpos($error_message, 'cURL error 7') !== false) {
                    $this->log_detection_step("cURL error 7 detected - connection failed. Will use fallback methods.");
                    return new \WP_Error('network_error', 'Connection failed: ' . $error_message . '. Using fallback detection methods.');
                }
                
                if (strpos($error_message, 'cURL error 28') !== false) {
                    $this->log_detection_step("cURL error 28 detected - timeout. Will use fallback methods.");
                    return new \WP_Error('network_error', 'Request timeout: ' . $error_message . '. Using fallback detection methods.');
                }
                
                return new \WP_Error('api_request_failed', 'API request failed: ' . $error_message);
            }
            
            $status_code = wp_remote_retrieve_response_code($response);
            $this->log_detection_step("API response status code: {$status_code}");
            
            if ($status_code !== 200) {
                $error_body = wp_remote_retrieve_body($response);
                $this->log_detection_step("API error response: {$error_body}");
                
                // Handle specific permission errors
                if ($status_code === 403) {
                    $this->log_detection_step("Permission denied - Admin API access not available. This is expected for some GA4 accounts.");
                    return new \WP_Error('permission_denied', 'Admin API access not available for this property. Website type detection will use fallback methods.');
                }
                
                return new \WP_Error('api_error', "API returned status {$status_code}: {$error_body}");
            }
            
            $body = json_decode(wp_remote_retrieve_body($response), true);
            $this->log_detection_step("API response body: " . print_r($body, true));
            
            if (!isset($body['dataStreams']) || empty($body['dataStreams'])) {
                $this->log_detection_step("No data streams found for property");
                return new \WP_Error('no_streams', 'No data streams found for this property');
            }
            
            // Look for web data stream
            $website_url = '';
            foreach ($body['dataStreams'] as $stream) {
                if (isset($stream['type']) && $stream['type'] === 'WEB_DATA_STREAM') {
                    if (isset($stream['webStreamData']['defaultUri'])) {
                        $website_url = $stream['webStreamData']['defaultUri'];
                        $this->log_detection_step("Found web data stream with URL: {$website_url}");
                        break;
                    }
                }
            }
            
            if (empty($website_url)) {
                $this->log_detection_step("No web data stream found with default URI");
                return new \WP_Error('no_web_stream', 'No web data stream found with default URI');
            }
            
            $this->log_detection_step("Successfully retrieved website URL: {$website_url}");
            return $website_url;
            
        } catch (\Exception $e) {
            $error_message = "Exception retrieving website URL: " . $e->getMessage();
            $this->log_detection_step($error_message);
            return new \WP_Error('url_retrieval_exception', $error_message);
        }
    }

    /**
     * Update database with detected website type
     * 
     * @param string $property_id Google Analytics property ID
     * @param string $website_type Detected website type
     * @return bool|WP_Error Success or error
     */
    private function update_database($property_id, $website_type) {
        $this->log_detection_step("Updating database with website type: {$website_type} for property: {$property_id}");
        
        try {
            global $wpdb;
            $table_name = $wpdb->prefix . 'ga4_insights_auth_details';
            
            $result = $wpdb->update(
                $table_name,
                array(
                    'website_type' => $website_type,
                    'updated_at' => current_time('mysql')
                ),
                array('property_id' => $property_id),
                array('%s', '%s'),
                array('%s')
            );
            
            if ($result === false) {
                $error_message = "Database update failed: " . $wpdb->last_error;
                $this->log_detection_step($error_message);
                return new \WP_Error('database_error', $error_message);
            }
            
            $this->log_detection_step("Database updated successfully. Rows affected: {$result}");
            return true;
            
        } catch (\Exception $e) {
            $error_message = "Exception updating database: " . $e->getMessage();
            $this->log_detection_step($error_message);
            return new \WP_Error('database_exception', $error_message);
        }
    }

    /**
     * Log detection steps to debug.log
     * 
     * @param string $message Log message
     */
    private function log_detection_step($message) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            $timestamp = current_time('mysql');
            $log_message = "[GA4 Website Type Detection] [{$timestamp}] {$message}";
            error_log($log_message);
        }
    }

    /**
     * Get website type from database
     * 
     * @param string $property_id Google Analytics property ID
     * @return string|WP_Error Website type or error
     */
    public function get_website_type_from_database($property_id) {
        try {
            global $wpdb;
            $table_name = $wpdb->prefix . 'ga4_insights_auth_details';
            
            $website_type = $wpdb->get_var($wpdb->prepare(
                "SELECT website_type FROM {$table_name} WHERE property_id = %s",
                $property_id
            ));
            
            if ($website_type === null) {
                return new \WP_Error('not_found', 'Property not found in database');
            }
            
            return $website_type;
            
        } catch (\Exception $e) {
            return new \WP_Error('database_error', $e->getMessage());
        }
    }

    /**
     * Batch update website types for all properties
     * 
     * @return array Results of batch update
     */
    public function batch_update_website_types() {
        $this->log_detection_step("Starting batch update of website types");
        
        try {
            global $wpdb;
            $table_name = $wpdb->prefix . 'ga4_insights_auth_details';
            
            // Get all properties that don't have a website type set or have 'unknown'
            $properties = $wpdb->get_results(
                "SELECT property_id, property_name FROM {$table_name} 
                 WHERE website_type IS NULL OR website_type = 'unknown'"
            );
            
            $results = array(
                'total' => count($properties),
                'success' => 0,
                'errors' => 0,
                'details' => array()
            );
            
            foreach ($properties as $property) {
                $this->log_detection_step("Processing property: {$property->property_name} ({$property->property_id})");
                
                $detection_result = $this->detect_website_type($property->property_id);
                
                if (is_wp_error($detection_result)) {
                    $results['errors']++;
                    $results['details'][] = array(
                        'property_id' => $property->property_id,
                        'property_name' => $property->property_name,
                        'status' => 'error',
                        'message' => $detection_result->get_error_message()
                    );
                } else {
                    $results['success']++;
                    $results['details'][] = array(
                        'property_id' => $property->property_id,
                        'property_name' => $property->property_name,
                        'status' => 'success',
                        'website_type' => $detection_result
                    );
                }
                
                // Add delay to avoid rate limiting
                sleep(1);
            }
            
            $this->log_detection_step("Batch update completed. Success: {$results['success']}, Errors: {$results['errors']}");
            return $results;
            
        } catch (\Exception $e) {
            $error_message = "Exception during batch update: " . $e->getMessage();
            $this->log_detection_step($error_message);
            return new \WP_Error('batch_update_exception', $error_message);
        }
    }

    /**
     * Classify website type using only URL (fallback method)
     * 
     * @param string $url Website URL
     * @return string Detected website type
     */
    private function classify_by_url_only($url) {
        $this->log_detection_step("Using URL-only classification for: {$url}");
        
        $classifier = new Content_Classifier();
        $classification = $classifier->classify_website_type(array(), $url);
        
        $detected_type = $classification['type'];
        $confidence = $classification['confidence'];
        
        $this->log_detection_step("URL-only classification result: {$detected_type} (confidence: {$confidence}%)");
        
        return $detected_type;
    }

    /**
     * Get website URL from database records
     * 
     * @param string $property_id Google Analytics property ID
     * @return string|false Website URL or false if not found
     */
    public function get_website_url_from_database($property_id) {
        global $wpdb;
        $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
        
        // Try to find URL in existing records
        $url = $wpdb->get_var($wpdb->prepare(
            "SELECT domain_name FROM {$auth_table} WHERE property_id = %s ORDER BY updated_at DESC LIMIT 1",
            $property_id
        ));
        
        if ($url) {
            $this->log_detection_step("Found URL in database: {$url}");
            return $url;
        }
        
        // Also try with properties/ prefix
        $url = $wpdb->get_var($wpdb->prepare(
            "SELECT domain_name FROM {$auth_table} WHERE property_id = %s ORDER BY updated_at DESC LIMIT 1",
            'properties/' . $property_id
        ));
        
        if ($url) {
            $this->log_detection_step("Found URL in database (with prefix): {$url}");
            return $url;
        }
        
        $this->log_detection_step("No URL found in database for property: {$property_id}");
        return false;
    }

    /**
     * Classify website type using only property ID (fallback method)
     * 
     * @param string $property_id Google Analytics property ID
     * @return string Detected website type
     */
    private function classify_by_property_id_only($property_id) {
        $this->log_detection_step("Using property ID-only classification for: {$property_id}");
        
        // For now, return 'unknown' as we don't have enough information
        // In the future, this could be enhanced with:
        // - Historical data analysis
        // - Property naming patterns
        // - User behavior patterns from GA4 data
        $detected_type = 'unknown';
        
        $this->log_detection_step("Property ID-only classification result: {$detected_type}");
        
        return $detected_type;
    }

    /**
     * Clear detection cache for a specific property (for testing purposes)
     * 
     * @param string $property_id Google Analytics property ID
     * @return bool Success status
     */
    public function clear_detection_cache($property_id) {
        // No caching - always return true
        $this->log_detection_step("Cache clearing requested for property: {$property_id} (no cache in use)");
        return true;
    }

    /**
     * Clear all detection caches (for testing purposes)
     * 
     * @return bool Success status
     */
    public function clear_all_detection_caches() {
        // No caching - always return true
        $this->log_detection_step("All cache clearing requested (no cache in use)");
        return true;
    }

    /**
     * Check if detection is in progress for a property
     * 
     * @param string $property_id Google Analytics property ID
     * @return bool True if detection is in progress
     */
    public function is_detection_in_progress($property_id) {
        // No caching - always return false
        return false;
    }

    /**
     * Wait for detection to complete (for concurrent requests)
     * 
     * @param string $property_id Google Analytics property ID
     * @param int $max_wait_seconds Maximum time to wait in seconds
     * @return string|WP_Error Website type or error
     */
    public function wait_for_detection_completion($property_id, $max_wait_seconds = 30) {
        // No caching - return error immediately
        $this->log_detection_step("Wait for completion requested for property: {$property_id} (no cache in use)");
        return new \WP_Error('no_cache', 'No caching mechanism in use');
    }

    /**
     * Enhanced detection method with better concurrent handling
     * 
     * @param string $property_id Google Analytics property ID
     * @return string|WP_Error Detected website type or error
     */
    public function detect_website_type_with_concurrent_handling($property_id) {
        // No caching - just run normal detection
        $this->log_detection_step("Enhanced detection requested for property: {$property_id} (running normal detection)");
        return $this->detect_website_type($property_id);
    }

    /**
     * Detect website type based on property ID patterns when API is unavailable
     * 
     * @param string $property_id Google Analytics property ID
     * @return array|false Detection results or false if no pattern matches
     */
    private function detect_by_property_id_patterns($property_id) {
        $this->log_detection_step("Attempting domain-based detection from property ID: {$property_id}");
        
        // Clean property ID
        $clean_property_id = str_replace('properties/', '', $property_id);
        
        // Try to extract domain from property ID if it contains domain-like patterns
        if (preg_match('/[a-zA-Z0-9-]+\.[a-zA-Z]{2,}/', $clean_property_id, $matches)) {
            $potential_domain = $matches[0];
            $this->log_detection_step("Extracted potential domain from property ID: {$potential_domain}");
            
            // Try to construct a URL and detect
            $potential_url = "https://{$potential_domain}";
            if ($this->is_valid_url($potential_url)) {
                return $this->perform_detection($potential_url);
            }
        }
        
        // Check for common domain patterns in property ID
        $domain_patterns = [
            'edu' => 'educational',
            'shop' => 'e-commerce',
            'blog' => 'blog',
            'news' => 'news',
            'agency' => 'corporate',
            'studio' => 'corporate',
            'creative' => 'corporate',
            'digital' => 'corporate',
            'web' => 'corporate',
            'design' => 'corporate',
            'marketing' => 'corporate',
            'consulting' => 'corporate'
        ];
        
        $property_lower = strtolower($clean_property_id);
        foreach ($domain_patterns as $pattern => $type) {
            if (strpos($property_lower, $pattern) !== false) {
                $this->log_detection_step("Found domain pattern '{$pattern}' in property ID, classifying as {$type}");
                return [
                    'type' => $type,
                    'confidence' => 60,
                    'indicators' => ["Domain pattern '{$pattern}' found in property ID"],
                    'method' => 'property_id_pattern',
                    'website_url' => null,
                    'detected_at' => current_time('mysql')
                ];
            }
        }
        
        return false;
    }

    /**
     * Create a result for unknown website type
     * 
     * @param string $reason Reason for unknown classification
     * @return array Unknown classification result
     */
    private function create_unknown_result($reason) {
        return [
            'type' => 'unknown',
            'confidence' => 0,
            'indicators' => [$reason],
            'method' => 'fallback_unknown',
            'website_url' => null,
            'detected_at' => current_time('mysql')
        ];
    }

    /**
     * Validate if a URL is properly formatted
     * 
     * @param string $url URL to validate
     * @return bool True if valid, false otherwise
     */
    private function is_valid_url($url) {
        if (empty($url)) {
            return false;
        }
        
        // Basic URL validation
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        
        // Check for required URL components
        $parsed = parse_url($url);
        if (!$parsed || !isset($parsed['scheme']) || !isset($parsed['host'])) {
            return false;
        }
        
        // Ensure scheme is http or https
        if (!in_array($parsed['scheme'], ['http', 'https'])) {
            return false;
        }
        
        return true;
    }

    /**
     * Perform the actual website type detection
     * 
     * @param string $website_url Website URL to analyze
     * @return array Detection results
     */
    private function perform_detection($website_url) {
        $this->log_detection_step("Performing detection for URL: {$website_url}");
        
        try {
            // Initialize components
            $html_analyzer = new HTML_Analyzer();
            $classifier = new Content_Classifier();
            
            // Get HTML content
            $html_content = $html_analyzer->retrieve_html_content($website_url);
            
            if (is_wp_error($html_content)) {
                $error_message = $html_content->get_error_message();
                $this->log_detection_step("Failed to retrieve HTML content: " . $error_message);
                
                // Check if it's a network error
                if (strpos($error_message, 'Could not resolve host') !== false || 
                    strpos($error_message, 'cURL error 6') !== false ||
                    strpos($error_message, 'cURL error 7') !== false) {
                    
                    $this->log_detection_step("Network error detected during HTML retrieval - using URL-only classification");
                    
                    // Fallback: URL-only classification
                    $url_classification = $classifier->classify_by_url($website_url);
                    return [
                        'type' => $url_classification['type'],
                        'confidence' => $url_classification['confidence'] * 0.7, // Reduce confidence for URL-only
                        'indicators' => ["URL pattern analysis only (Network error: {$error_message})"],
                        'method' => 'url_only_network_fallback',
                        'website_url' => $website_url,
                        'detected_at' => current_time('mysql')
                    ];
                }
                
                // For other errors, still try URL classification but with lower confidence
                $this->log_detection_step("Non-network error during HTML retrieval - attempting URL classification");
                $url_classification = $classifier->classify_by_url($website_url);
                return [
                    'type' => $url_classification['type'],
                    'confidence' => $url_classification['confidence'] * 0.5, // Lower confidence for other errors
                    'indicators' => ["URL pattern analysis only (HTML retrieval failed: {$error_message})"],
                    'method' => 'url_only_error_fallback',
                    'website_url' => $website_url,
                    'detected_at' => current_time('mysql')
                ];
            }
            
            // Analyze HTML content
            $analysis_results = $html_analyzer->analyze_html_content($html_content);
            
            // Get detailed classification
            $detailed_classification = $classifier->get_detailed_classification($analysis_results, $website_url);
            
            return [
                'type' => $detailed_classification['final_type'],
                'confidence' => $detailed_classification['confidence'],
                'indicators' => $detailed_classification['indicators'],
                'method' => $detailed_classification['method'],
                'website_url' => $website_url,
                'detected_at' => current_time('mysql')
            ];
            
        } catch (Exception $e) {
            $error_message = "Exception during detection: " . $e->getMessage();
            $this->log_detection_step($error_message);
            return $this->create_unknown_result($error_message);
        }
    }
} 