<?php
/**
 * Enhanced Brevo integration for GA4 Insights Generator
 * Handles specific requirements for list ID 15 while preserving existing functionality
 *
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

namespace GA4_Insights;

class Brevo_Enhanced {
    /**
     * Brevo API endpoint
     */
    private $api_endpoint = 'https://api.brevo.com/v3/smtp/email';

    /**
     * Brevo list ID for the new feature
     */
    const LIST_ID = 15;

    private $api_key;
    private $api_url = 'https://api.brevo.com/v3';

    public function __construct() {
        $this->api_key = ga4_get_option('ga4_insights_brevo_api_key');
    }

    /**
     * Create a new contact in Brevo list 15
     *
     * @param string $email Email address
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
                error_log('GA4 Insights - Brevo Enhanced Create Contact Request (List 15):');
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
                error_log('GA4 Insights - Brevo Enhanced API Request:');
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
                error_log('GA4 Insights - Brevo Enhanced create_contact error: ' . $error_message);
                return $response;
            }

            $body = json_decode(wp_remote_retrieve_body($response), true);
            $status_code = wp_remote_retrieve_response_code($response);

            // Debug log for API response
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - Brevo Enhanced API Response:');
                error_log('Status Code: ' . $status_code);
                error_log('Response Body: ' . print_r($body, true));
            }

            if ($status_code === 201 || $status_code === 204) {
                error_log('GA4 Insights - Brevo Enhanced contact created successfully');
                return true;
            }

            // Handle duplicate contact case (try update instead)
            if ($status_code === 400 && isset($body['code']) && $body['code'] === 'duplicate_parameter') {
                error_log('GA4 Insights - Duplicate contact, attempting update');
                return $this->update_contact($email, $attributes);
            }

            $error_message = isset($body['message']) ? $body['message'] : 'Failed to create contact';
            error_log('GA4 Insights - Brevo Enhanced create_contact failed: ' . $error_message);
            return new \WP_Error('brevo_error', $error_message);
        } catch (\Exception $e) {
            error_log('GA4 Insights - Brevo Enhanced create_contact error: ' . $e->getMessage());
            return new \WP_Error('brevo_error', $e->getMessage());
        }
    }

    /**
     * Update an existing contact in Brevo list 15
     *
     * @param string $email Contact's email
     * @param array $attributes Updated attributes (EMAIL attribute should be excluded to avoid conflicts)
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    public function update_contact($email, $attributes) {
        try {
            if (empty($this->api_key)) {
                return new \WP_Error('brevo_error', 'Brevo API key is not configured');
            }

            // Remove EMAIL attribute from update payload to prevent conflicts
            if (isset($attributes['EMAIL'])) {
                unset($attributes['EMAIL']);
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('GA4 Insights - EMAIL attribute removed from update payload to prevent conflicts');
                }
            }

            // Debug log
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - Updating Brevo Enhanced Contact (List 15):');
                error_log('Email: ' . $email);
                error_log('Attributes (EMAIL excluded): ' . print_r($attributes, true));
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

            if (is_wp_error($response)) {
                error_log('GA4 Insights - Brevo Enhanced update error: ' . $response->get_error_message());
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
            error_log('GA4 Insights - Brevo Enhanced update error: ' . $e->getMessage());
            return new \WP_Error('brevo_error', $e->getMessage());
        }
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
     * Create or update contact in Brevo list 15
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
                error_log('GA4 Insights - Existing Contact Details (List 15):');
                error_log(print_r($existing_contact, true));
                error_log('GA4 Insights - New Attributes (List 15):');
                error_log(print_r($attributes, true));
            }

            if (!empty($existing_contact)) {
                // Contact exists, update attributes
                return $this->update_contact($email, $attributes);
            } else {
                // Contact doesn't exist, create new contact
                return $this->create_contact($email, $attributes);
            }
        } catch (\Exception $e) {
            error_log('GA4 Insights - Create/Update Contact Error (List 15): ' . $e->getMessage());
            return new \WP_Error('brevo_error', $e->getMessage());
        }
    }

    /**
     * Handle new auth details row addition
     * Called when a new row is added to wp_ga4_insights_auth_details
     *
     * @param array $auth_data The auth data that was inserted
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    public function handle_new_auth_details($auth_data) {
        try {
            if (empty($auth_data['user_email'])) {
                return new \WP_Error('brevo_error', 'User email is required');
            }

            // Prepare attributes for Brevo list 15
            $attributes = array(
                'EMAIL' => $auth_data['user_email'],
                'USER_EMAIL' => $auth_data['user_email'],
                'NAME' => $auth_data['user_email'], // Using email as name initially
                'PROPERTY_NAME' => $auth_data['property_name'] ?? '',
                'GA4_SESSION_KEY' => $auth_data['session_key'] ?? '',
                'TOOL' => 'GA4_tool',
                'SUBSCRIBED' => 'No'
            );

            // Debug log
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - Handling new auth details for Brevo list 15:');
                error_log('User Email: ' . $auth_data['user_email']);
                error_log('Attributes: ' . print_r($attributes, true));
            }

            return $this->create_or_update_contact($auth_data['user_email'], $attributes);
        } catch (\Exception $e) {
            error_log('GA4 Insights - Error handling new auth details: ' . $e->getMessage());
            return new \WP_Error('brevo_error', $e->getMessage());
        }
    }

    /**
     * Handle subscription update
     * Called when subscription data is updated in wp_ga4_insights_auth_details
     *
     * @param array $subscription_data The subscription data that was updated
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    public function handle_subscription_update($subscription_data) {
        try {
            if (empty($subscription_data['user_email']) || empty($subscription_data['property_name'])) {
                return new \WP_Error('brevo_error', 'User email and property name are required');
            }

            // Prepare attributes for Brevo list 15
            // Note: Excluding EMAIL attribute to avoid conflicts with existing contacts
            $attributes = array(
                'NAME' => $subscription_data['name'] ?? $subscription_data['user_email'],
                'SUBSCRIBED' => $subscription_data['subscriber'] ?? 'No',
                'SUBSCRIBER_ID' => $subscription_data['subscriber_id'] ?? '',
                'SUBSCRIBER_EMAIL' => $subscription_data['subscriber_email'] ?? ''
                // EMAIL attribute is intentionally excluded to prevent update conflicts
            );

            // Debug log
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - Handling subscription update for Brevo list 15:');
                error_log('User Email: ' . $subscription_data['user_email']);
                error_log('Property Name: ' . $subscription_data['property_name']);
                error_log('Attributes (EMAIL excluded): ' . print_r($attributes, true));
            }

            // Find the contact by matching user_email and property_name
            // Since we need to match by both fields, we'll use the user_email as the primary identifier
            return $this->create_or_update_contact($subscription_data['user_email'], $attributes);
        } catch (\Exception $e) {
            error_log('GA4 Insights - Error handling subscription update: ' . $e->getMessage());
            return new \WP_Error('brevo_error', $e->getMessage());
        }
    }

    /**
     * Get Brevo API key
     *
     * @return string|null Brevo API key or null if not configured
     */
    private function get_api_key() {
        return $this->api_key;
    }
}
