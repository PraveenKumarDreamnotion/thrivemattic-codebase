<?php

/**
 * Class AI_Title_Meta_Brevo
 * Handles integration with Brevo (formerly Sendinblue) API
 */
class AI_Title_Meta_Brevo {
    /**
     * Brevo API key
     *
     * @var string
     */
    private $api_key;

    /**
     * Constructor
     */
    public function __construct() {
        // First try to get API key from our plugin
        $this->api_key = get_option('ai_title_meta_brevo_api_key', '');

        // If empty, try to get from Brevo SMTP plugin
        if (empty($this->api_key)) {
            $brevo_smtp_settings = get_option('brevo_api_key');
            if (!empty($brevo_smtp_settings)) {
                $this->api_key = $brevo_smtp_settings;
            }
        }

        // Also check for older Sendinblue plugin settings
        if (empty($this->api_key)) {
            $sendinblue_settings = get_option('sib_api_key');
            if (!empty($sendinblue_settings)) {
                $this->api_key = $sendinblue_settings;
            }
        }
    }

    /**
     * Add contact to Brevo list
     *
     * @param string $name Name of the contact
     * @param string $email Email of the contact
     * @param string $website Website URL of the contact
     * @param int $list_id Brevo list ID (default: 5 as specified)
     * @return array|WP_Error Response from Brevo API or WP_Error on failure
     */
    public function add_contact_to_list($name, $email, $website, $list_id = 5) {
        if (empty($this->api_key)) {
            return new WP_Error(
                'brevo_api_error', 
                'Brevo API key is not configured. Please ensure you have configured the Brevo SMTP plugin or enter an API key in the AI Title Meta settings.'
            );
        }

        $url = 'https://api.brevo.com/v3/contacts';
        
        $body = array(
            'email' => $email,
            'attributes' => array(
                'FIRSTNAME' => $name,
                'WEBSITE' => $website,
                'TOOL' => 'AI Meta Title'
            ),
            'listIds' => array($list_id),
            'updateEnabled' => true
        );

        $response = wp_remote_post($url, array(
            'headers' => array(
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'api-key' => $this->api_key
            ),
            'body' => json_encode($body),
            'timeout' => 30
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        $status = wp_remote_retrieve_response_code($response);

        if ($status !== 201 && $status !== 204) {
            return new WP_Error(
                'brevo_api_error',
                isset($body['message']) ? $body['message'] : 'Unknown error occurred'
            );
        }

        return array(
            'success' => true,
            'status' => $status
        );
    }
} 