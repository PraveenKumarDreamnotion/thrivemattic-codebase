<?php
/**
 * Handle Brevo (formerly Sendinblue) integration
 *
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

namespace GA4_Insights;

class Brevo {
    /**
     * Brevo API endpoint
     */
    private $api_endpoint = 'https://api.brevo.com/v3/smtp/email';

    /**
     * Brevo list ID
     */
    const LIST_ID = 5;

    private $api_key;
    private $api_url = 'https://api.brevo.com/v3';

    // GA4-DEBUG: records the last raw Brevo HTTP interaction so handlers can surface it to the browser console. Remove after debugging.
    public static $last_debug = array();

    // GA4-DEBUG: capture status + body of a Brevo response into $last_debug and the error log.
    private function record_debug($endpoint, $response) {
        self::$last_debug = array(
            'endpoint'    => $endpoint,
            'is_wp_error' => is_wp_error($response),
            'status'      => is_wp_error($response) ? null : wp_remote_retrieve_response_code($response),
            'body'        => is_wp_error($response) ? $response->get_error_message() : wp_remote_retrieve_body($response),
        );
        error_log('GA4-DEBUG Brevo ' . wp_json_encode(self::$last_debug));
        return self::$last_debug;
    }

    public function __construct() {
        $this->api_key = ga4_get_option('ga4_insights_brevo_api_key');
    }

    /**
     * Create a new contact in Brevo
     *
     * @param string $email Email address (subscriber_id)
     * @param array $attributes Additional contact attributes
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    public function create_contact($email, $attributes = array()) {
        try {
            if (empty($this->api_key)) {
                return new \WP_Error('brevo_error', 'Brevo API key is not configured');
            }

            // Debug log for create_contact
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - Brevo Create Contact Request:');
                error_log('Email: ' . $email);
                error_log('Attributes: ' . print_r($attributes, true));
            }

            $url = $this->api_url . '/contacts';
            $data = array(
                'email' => $email,
                'attributes' => $attributes,
                'updateEnabled' => true,
                'listIds' => [self::LIST_ID],
                'emailBlacklisted' => false,
                'smsBlacklisted' => false,
                'includeListIds' => [self::LIST_ID]
            );

            // Debug log for API request
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - Brevo API Request:');
                error_log('URL: ' . $url);
                error_log('Data: ' . print_r($data, true));
            }

            $response = wp_remote_post($url, array(
                'headers' => array(
                    'api-key' => $this->api_key,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json'
                ),
                'body' => json_encode($data),
                'timeout' => 30
            ));

            $this->record_debug('POST /v3/contacts (create)', $response); // GA4-DEBUG
            if (is_wp_error($response)) {
                $error_message = $response->get_error_message();
                error_log('GA4 Insights - Brevo create_contact error: ' . $error_message);
                return $response;
            }

            $body = json_decode(wp_remote_retrieve_body($response), true);
            $status_code = wp_remote_retrieve_response_code($response);

            // Debug log for API response
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - Brevo API Response:');
                error_log('Status Code: ' . $status_code);
                error_log('Response Body: ' . print_r($body, true));
            }

            if ($status_code === 201 || $status_code === 204) {
                error_log('GA4 Insights - Brevo contact created successfully');
                return true;
            }

            // Handle duplicate contact case (try update instead)
            if ($status_code === 400 && isset($body['code']) && $body['code'] === 'duplicate_parameter') {
                error_log('GA4 Insights - Duplicate contact, attempting update');
                return $this->update_contact($email, $attributes);
            }

            $error_message = isset($body['message']) ? $body['message'] : 'Failed to create contact';
            error_log('GA4 Insights - Brevo create_contact failed: ' . $error_message);
            return new \WP_Error('brevo_error', $error_message);
        } catch (\Exception $e) {
            error_log('GA4 Insights - Brevo create_contact error: ' . $e->getMessage());
            return new \WP_Error('brevo_error', $e->getMessage());
        }
    }

    /**
     * Update an existing contact in Brevo
     *
     * @param string $email Contact's email
     * @param array $attributes Updated attributes
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    public function update_contact($email, $attributes) {
        try {
            if (empty($this->api_key)) {
                return new \WP_Error('brevo_error', 'Brevo API key is not configured');
            }

            // Debug log
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - Updating Brevo Contact:');
                error_log('Email: ' . $email);
                error_log('Attributes: ' . print_r($attributes, true));
            }

            $url = $this->api_url . '/contacts';
            $data = array(
                'email' => $email,
                'attributes' => $attributes,
                'updateEnabled' => true,
                'listIds' => [self::LIST_ID]
            );

            $response = wp_remote_post($url, array(
                'headers' => array(
                    'api-key' => $this->api_key,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json'
                ),
                'body' => json_encode($data),
                'timeout' => 30
            ));

            $this->record_debug('POST /v3/contacts (update)', $response); // GA4-DEBUG
            if (is_wp_error($response)) {
                error_log('GA4 Insights - Brevo update error: ' . $response->get_error_message());
                return $response;
            }

            $status_code = wp_remote_retrieve_response_code($response);
            
            if ($status_code === 201 || $status_code === 204) {
                return true;
            }

            $body = json_decode(wp_remote_retrieve_body($response), true);
            return new \WP_Error(
                'brevo_error',
                isset($body['message']) ? $body['message'] : 'Failed to update contact'
            );
        } catch (\Exception $e) {
            error_log('GA4 Insights - Brevo update error: ' . $e->getMessage());
            return new \WP_Error('brevo_error', $e->getMessage());
        }
    }

    /**
     * Delete a contact from Brevo
     *
     * @param string $email Email address (subscriber_id)
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    public function delete_contact($email) {
        if (empty($this->api_key)) {
            return new \WP_Error('brevo_error', 'Brevo API key is not configured');
        }

        $url = $this->api_url . '/contacts/' . urlencode($email);

        $response = wp_remote_request($url, array(
            'method' => 'DELETE',
            'headers' => array(
                'api-key' => $this->api_key,
                'Accept' => 'application/json'
            ),
            'timeout' => 30
        ));

        if (is_wp_error($response)) {
            error_log('GA4 Insights - Brevo delete_contact error: ' . $response->get_error_message());
            return $response;
        }

        $status_code = wp_remote_retrieve_response_code($response);

        if ($status_code === 204 || $status_code === 404) {
            return true;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        return new \WP_Error(
            'brevo_error',
            isset($body['message']) ? $body['message'] : 'Failed to delete contact'
        );
    }

    /**
     * Get existing contact details from Brevo
     *
     * @param string $email Contact's email address
     * @return array|WP_Error Contact details or error
     */
    public function get_contact_details($email) {
        try {
            $url = $this->api_url . '/contacts/' . urlencode($email);
            
            $response = wp_remote_get($url, array(
                'headers' => array(
                    'api-key' => $this->api_key,
                    'Accept' => 'application/json'
                ),
                'timeout' => 30
            ));

            $this->record_debug('GET /v3/contacts/{email}', $response); // GA4-DEBUG
            if (is_wp_error($response)) {
                return $response;
            }

            $status_code = wp_remote_retrieve_response_code($response);
            $body = json_decode(wp_remote_retrieve_body($response), true);

            if ($status_code === 200 && isset($body['attributes'])) {
                return $body['attributes'];
            }

            return array();
        } catch (\Exception $e) {
            error_log('GA4 Insights - Failed to get contact details: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * Merge multiple GA4 account attributes
     *
     * @param array $existing_attributes Existing contact attributes
     * @param array $new_attributes New attributes to merge
     * @return array Merged attributes
     */
    private function merge_ga4_attributes($existing_attributes, $new_attributes) {
        $mergeable_fields = [
            'SUBSCRIBER_ID',
            'PROPERTY_NAME',
            'USER_EMAIL',
            'REPORT_COUNT',
            'PAID'
        ];

        // Initialize arrays to store data for each field
        $merged_data = array();
        foreach ($mergeable_fields as $field) {
            $merged_data[$field] = array();
        }

        // First, parse existing data if it exists
        foreach ($mergeable_fields as $field) {
            if (!empty($existing_attributes[$field])) {
                $merged_data[$field] = explode('+', $existing_attributes[$field]);
            }
        }

        // Check if new subscriber_id exists
        $new_subscriber_id = str_replace('&&&&', '&&', $new_attributes['SUBSCRIBER_ID']);
        $existing_index = array_search($new_subscriber_id, $merged_data['SUBSCRIBER_ID']);

        if ($existing_index !== false) {
            // Update existing entry
            $merged_data['PROPERTY_NAME'][$existing_index] = $new_attributes['PROPERTY_NAME'];
            $merged_data['USER_EMAIL'][$existing_index] = $new_attributes['USER_EMAIL'];
            $merged_data['REPORT_COUNT'][$existing_index] = $new_attributes['REPORT_COUNT'] ?? '0';
            $merged_data['PAID'][$existing_index] = $new_attributes['PAID'] ?? 'No';
        } else {
            // Add new subscription
            $merged_data['SUBSCRIBER_ID'][] = $new_subscriber_id;
            $merged_data['PROPERTY_NAME'][] = $new_attributes['PROPERTY_NAME'];
            $merged_data['USER_EMAIL'][] = $new_attributes['USER_EMAIL'];
            $merged_data['REPORT_COUNT'][] = $new_attributes['REPORT_COUNT'] ?? '0';
            $merged_data['PAID'][] = $new_attributes['PAID'] ?? 'No';
        }

        // Convert back to Brevo format with + separator
        $result = $existing_attributes;
        foreach ($mergeable_fields as $field) {
            // Ensure all arrays have the same length
            $max_length = count($merged_data['SUBSCRIBER_ID']);
            while (count($merged_data[$field]) < $max_length) {
                $merged_data[$field][] = ($field === 'REPORT_COUNT' ? '0' : 'No');
            }
            $result[$field] = implode('+', $merged_data[$field]);
        }

        // Keep the latest non-mergeable fields
        $result['NAME'] = $new_attributes['NAME'];
        $result['DESIGNATION'] = $new_attributes['DESIGNATION'];
        $result['TOOL'] = $new_attributes['TOOL'];
        if (isset($new_attributes['WEBSITE_TYPE'])) {
            $result['WEBSITE_TYPE'] = $new_attributes['WEBSITE_TYPE'];
        }

        // Add JSON string versions for Brevo template use
        $json_data = array();
        foreach ($mergeable_fields as $field) {
            $json_data[$field] = array_values($merged_data[$field]);
        }
        $result['GA4_DATA_JSON'] = json_encode($json_data);

        // Debug log
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('GA4 Insights - Merged Data Arrays:');
            error_log(print_r($merged_data, true));
            error_log('GA4 Insights - Final Result:');
            error_log(print_r($result, true));
        }

        return $result;
    }

    /**
     * Create or update contact with multiple GA4 account support
     *
     * @param string $email Contact's email
     * @param array $attributes Contact attributes
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    public function create_or_update_contact($email, $attributes) {
        try {
            // First, try to get existing contact
            $existing_contact = $this->get_contact_details($email);

            // Debug log
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - Existing Contact Details:');
                error_log(print_r($existing_contact, true));
                error_log('GA4 Insights - New Attributes:');
                error_log(print_r($attributes, true));
            }

            if (!empty($existing_contact)) {
                // Contact exists, merge attributes
                $merged_attributes = $this->merge_ga4_attributes($existing_contact, $attributes);
                
                // Debug log
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('GA4 Insights - Merged Attributes:');
                    error_log(print_r($merged_attributes, true));
                }

                return $this->update_contact($email, $merged_attributes);
            } else {
                // Contact doesn't exist, create new contact
                return $this->create_contact($email, $attributes);
            }
        } catch (\Exception $e) {
            error_log('GA4 Insights - Create/Update Contact Error: ' . $e->getMessage());
            return new \WP_Error('brevo_error', $e->getMessage());
        }
    }

    /**
     * Get Brevo email credits, cached for 5 minutes.
     *
     * @return int|false Number of credits or false on error
     */
    public function get_email_credits() {
        $cache_key = 'ga4_insights_brevo_email_credits';
        $credits = get_transient($cache_key);
        if ($credits !== false) {
            return $credits;
        }
        $api_key = $this->get_api_key();
        if (empty($api_key)) {
            error_log('Brevo API key not configured for credits check.');
            return false;
        }
        $response = wp_remote_get('https://api.brevo.com/v3/account', [
            'headers' => [
                'api-key'      => $api_key,
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ],
            'timeout' => 15,
        ]);
        $this->record_debug('GET /v3/account', $response); // GA4-DEBUG
        if (is_wp_error($response)) {
            error_log('Brevo credits check error: ' . $response->get_error_message());
            return false;
        }
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        // Parse credits from plan array
        if (isset($data['plan']) && is_array($data['plan'])) {
            foreach ($data['plan'] as $plan) {
                if (
                    isset($plan['creditsType'], $plan['credits']) &&
                    $plan['creditsType'] === 'sendLimit'
                ) {
                    $credits = (int) $plan['credits'];
                    set_transient($cache_key, $credits, 5 * MINUTE_IN_SECONDS);
                    return $credits;
                }
            }
        }
        error_log('Brevo credits check: Could not find email credits in response: ' . $body);
        return false;
    }

    /**
     * Send email through Brevo API, with pre-send credits check and detailed logging.
     *
     * @param array $email_data The email data to send
     * @param string $email_type
     * @param string $source
     * @return true|WP_Error
     */
    public function send_email($email_data, $email_type = 'transactional', $source = 'unknown') {
        error_log('GA4 Insights - send_email() called');
        $credits = $this->get_email_credits();
        $log_status = 'success';
        $log_message = '';
        $response_body = '';
        $body = isset($email_data) ? wp_json_encode($email_data) : '';
        $recipient = isset($email_data['to'][0]['email']) ? $email_data['to'][0]['email'] : '';

        // Filter request payload for logging: only include sender, to, subject
        $log_payload = array();
        if (isset($email_data['sender'])) {
            $log_payload['sender'] = $email_data['sender'];
        }
        if (isset($email_data['to'])) {
            $log_payload['to'] = $email_data['to'];
        }
        if (isset($email_data['subject'])) {
            $log_payload['subject'] = $email_data['subject'];
        }
        $log_body = wp_json_encode($log_payload);

        if ($credits === false) {
            $log_status = 'failure';
            $log_message = 'Could not check Brevo email credits.';
            error_log('GA4 Insights - ' . $log_message);
            \GA4_Insights\Email_Log_Handler::log(
                $email_type,
                $recipient,
                $log_body, // Only log filtered payload
                $log_message,
                $log_status,
                $source,
                $credits
            );
            return new \WP_Error('brevo_credits_check_failed', $log_message);
        }
        if ($credits < 1) {
            $log_status = 'skipped_no_credits';
            $log_message = 'Brevo email not sent: No email credits available.';
            error_log('GA4 Insights - ' . $log_message);
            \GA4_Insights\Email_Log_Handler::log(
                $email_type,
                $recipient,
                $log_body, // Only log filtered payload
                $log_message,
                $log_status,
                $source,
                $credits
            );
            // Return a detailed admin error (including credits and API response)
            return new \WP_Error(
                'brevo_no_credits',
                sprintf(
                    'Brevo email not sent: No email credits available. (Credits: %s, API response: %s)',
                    var_export($credits, true),
                    isset($credits_response_body) ? $credits_response_body : 'N/A'
                )
            );
        }
        try {
            if (empty($recipient)) {
                throw new \Exception('Recipient email is required');
            }
            $api_key = $this->get_api_key();
            if (empty($api_key)) {
                throw new \Exception('Brevo API key is not configured');
            }
            $headers = [
                'api-key'      => $api_key,
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ];
            error_log('GA4 Insights - About to call Brevo API');
            $response = wp_remote_post('https://api.brevo.com/v3/smtp/email', [
                'headers' => $headers,
                'body'    => $body,
                'timeout' => 30,
            ]);
            $this->record_debug('POST /v3/smtp/email', $response); // GA4-DEBUG
            error_log('GA4 Insights - Brevo API call completed');
            error_log('GA4 Insights - Full Brevo $response: ' . print_r($response, true));
            $response_body = is_wp_error($response) ? $response->get_error_message() : wp_remote_retrieve_body($response);
            error_log('GA4 Insights - Brevo raw API response: ' . print_r($response_body, true));
            $log_status = 'success';
            $log_message = 'Email sent successfully.';
            if (is_wp_error($response)) {
                $log_status = 'failure';
                $log_message = 'Brevo API request failed: ' . $response->get_error_message();
            } else {
                $code = wp_remote_retrieve_response_code($response);
                if ($code < 200 || $code >= 300) {
                    $log_status = 'failure';
                    $decoded = json_decode($response_body, true);
                    if (is_array($decoded) && !empty($decoded['message'])) {
                        $log_message = 'Brevo API error: ' . $decoded['message'];
                    } else {
                        $log_message = 'Brevo API error: ' . $response_body;
                    }
                    if (stripos($log_message, 'quota') !== false || stripos($log_message, 'credit') !== false || stripos($log_message, 'limit') !== false) {
                        $log_message = 'Brevo email not sent: Your email credits are exhausted or quota is exceeded. Full response: ' . $response_body;
                    }
                }
            }
            error_log('GA4 Insights - Email log status: ' . $log_status . ' | ' . $log_message);
            \GA4_Insights\Email_Log_Handler::log(
                $email_type,
                $recipient,
                $log_body, // Only log filtered payload
                $response_body,
                $log_status,
                $source,
                $credits
            );
            if ($log_status === 'failure') {
                return new \WP_Error('brevo_email_failed', $log_message);
            }
            return true;
        } catch (\Exception $e) {
            $log_message = 'Exception in send_email: ' . $e->getMessage();
            error_log('GA4 Insights - ' . $log_message);
            \GA4_Insights\Email_Log_Handler::log(
                $email_type,
                $recipient,
                $log_body, // Only log filtered payload
                $log_message,
                'failure',
                $source,
                $credits
            );
            return new \WP_Error('brevo_email_exception', $log_message);
        }
    }

    /**
     * Update contact attributes in Brevo
     */
    public function update_contact_attributes($subscriber_email, $attributes) {
        try {
            if (empty($subscriber_email)) {
                throw new \Exception('Subscriber email is required');
            }

            $api_key = $this->get_api_key();
            if (empty($api_key)) {
                throw new \Exception('Brevo API key is not configured');
            }

            // Prepare the data for Brevo API
            $data = array(
                'email' => $subscriber_email,
                'attributes' => $attributes,
                'updateEnabled' => true
            );

            // Log API request data if debug is enabled
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - Brevo API Request:');
                error_log('Endpoint: https://api.brevo.com/v3/contacts');
                error_log('Request Data: ' . print_r($data, true));
            }

            // Make the API request
            $response = wp_remote_post('https://api.brevo.com/v3/contacts', array(
                'headers' => array(
                    'accept' => 'application/json',
                    'content-type' => 'application/json',
                    'api-key' => $api_key
                ),
                'body' => json_encode($data),
                'timeout' => 30
            ));

            if (is_wp_error($response)) {
                throw new \Exception('Brevo API request failed: ' . $response->get_error_message());
            }

            $response_code = wp_remote_retrieve_response_code($response);
            $response_body = wp_remote_retrieve_body($response);

            // Log API response if debug is enabled
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - Brevo API Response:');
                error_log('Status Code: ' . $response_code);
                error_log('Response Body: ' . $response_body);
            }

            if ($response_code !== 201 && $response_code !== 204) {
                throw new \Exception('Brevo API error: ' . $response_body);
            }

            return true;
        } catch (\Exception $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - Brevo API Error: ' . $e->getMessage());
            }
            return new \WP_Error('brevo_update_error', $e->getMessage());
        }
    }

    /**
     * Extract original email from subscriber_id
     *
     * @param string $subscriber_id The subscriber ID in format: username+property+user@domain.com
     * @return string|false Original email or false if invalid format
     */
    private function get_original_email($subscriber_id) {
        // Split the email parts
        $parts = explode('+', $subscriber_id);
        if (count($parts) >= 3) {
            $email_parts = explode('@', $subscriber_id);
            if (count($email_parts) === 2) {
                // Return username@domain.com
                return $parts[0] . '@' . $email_parts[1];
            }
        }
        return false;
    }

    /**
     * Get Brevo API key
     *
     * @return string|null Brevo API key or null if not configured
     */
    private function get_api_key() {
        return $this->api_key;
    }

    /**
     * Format email for Brevo in the format: subscriber+property+user@domain.com
     *
     * @param string $subscriber_email Original subscriber email
     * @param string $property_name Property name
     * @param string $user_email User email
     * @return string Formatted email for Brevo
     */
    private function format_brevo_email($subscriber_email, $property_name, $user_email) {
        // Extract subscriber username and user domain
        $subscriber_parts = explode('@', $subscriber_email);
        $user_parts = explode('@', $user_email);
        
        if (count($subscriber_parts) !== 2 || count($user_parts) !== 2) {
            return $subscriber_email; // Return original if format is invalid
        }

        // Clean property name (remove spaces and special characters)
        $clean_property = preg_replace('/[^a-zA-Z0-9]/', '_', $property_name);

        // Format: subscriber_username+property_name+user_username@user_domain
        return $subscriber_parts[0] . '+' . $clean_property . '+' . $user_parts[0] . '@' . $user_parts[1];
    }

    /**
     * Add a contact to a specific list in Brevo
     *
     * @param string $email Email address of the contact
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    private function add_contact_to_list($email) {
        if (empty($this->api_key)) {
            return new \WP_Error('brevo_error', 'Brevo API key is not configured');
        }

        $url = $this->api_url . '/contacts/lists/' . self::LIST_ID . '/contacts/add';
        
        $data = array(
            'emails' => [$email]
        );

        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('GA4 Insights - Adding contact to list:');
            error_log('URL: ' . $url);
            error_log('Data: ' . print_r($data, true));
        }

        $response = wp_remote_post($url, array(
            'headers' => array(
                'api-key' => $this->api_key,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json'
            ),
            'body' => json_encode($data),
            'timeout' => 30
        ));

        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();
            error_log('GA4 Insights - Failed to add contact to list: ' . $error_message);
            return $response;
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('GA4 Insights - Add to list response:');
            error_log('Status Code: ' . $status_code);
            error_log('Response Body: ' . print_r($body, true));
        }

        if ($status_code === 201 || $status_code === 204) {
            return true;
        }

        return new \WP_Error(
            'brevo_error',
            isset($body['message']) ? $body['message'] : 'Failed to add contact to list'
        );
    }
} 