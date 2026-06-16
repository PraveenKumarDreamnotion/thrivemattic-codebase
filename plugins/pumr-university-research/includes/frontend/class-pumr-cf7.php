<?php

if (!defined('ABSPATH')) {
    exit;
}

class PUMR_CF7 {
    public static function init() {
        if (!class_exists('WPCF7_ContactForm')) {
            return;
        }

        add_action('wpcf7_mail_sent', array(__CLASS__, 'handle_submission'));
    }

    public static function handle_submission($contact_form) {
        $form_id = (int) apply_filters('pumr_cf7_form_id', defined('PUMR_CF7_FORM_ID') ? PUMR_CF7_FORM_ID : 0);
        if ($form_id && (int) $contact_form->id() !== $form_id) {
            return;
        }

        $submission = WPCF7_Submission::get_instance();
        if (!$submission) {
            return;
        }

        $data = $submission->get_posted_data();
        $name = isset($data['your-name']) ? sanitize_text_field($data['your-name']) : '';
        $email = isset($data['your-email']) ? sanitize_email($data['your-email']) : '';
        $university_name = isset($data['university_name']) ? sanitize_text_field($data['university_name']) : '';
        $designation = isset($data['your-designation']) ? sanitize_text_field($data['your-designation']) : '';

        self::send_to_brevo($name, $email, $university_name, $designation);
        self::validate_domain_and_unlock($email, $university_name);
    }

    private static function validate_domain_and_unlock($email, $university_name) {
        $token = PUMR_Frontend::get_session_token();
        if ($token === '') {
            return;
        }

        $message = 'Please submit the form using an email ID associated with your university domain.';
        $validation_key = 'pumr_validation_' . $token;

        if ($email === '' || $university_name === '') {
            set_transient($validation_key, array('status' => 'failed', 'message' => $message), 15 * MINUTE_IN_SECONDS);
            return;
        }

        global $wpdb;
        $table = PUMR_DB::table_name();
        $row = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table WHERE university_name = %s", $university_name),
            ARRAY_A
        );

        if (empty($row)) {
            set_transient($validation_key, array('status' => 'failed', 'message' => $message), 15 * MINUTE_IN_SECONDS);
            return;
        }

        $domains = PUMR_Frontend::extract_domains($row['website_url']);
        $valid = PUMR_Frontend::email_matches_domains($email, $domains);

        if (!$valid) {
            set_transient($validation_key, array('status' => 'failed', 'message' => $message), 15 * MINUTE_IN_SECONDS);
            return;
        }

        // Mark as valid—OTP will be sent via AJAX handler (pumr_validate_domain)
        set_transient($validation_key, array('status' => 'valid', 'message' => ''), 15 * MINUTE_IN_SECONDS);
    }

    private static function send_to_brevo($name, $email, $university_name, $designation = '') {
        if ($email === '') {
            return;
        }

        $api_key = apply_filters('pumr_brevo_api_key', defined('PUMR_BREVO_API_KEY') ? PUMR_BREVO_API_KEY : '');
        if ($api_key === '') {
            self::log_error('Brevo API key not configured.');
            return;
        }

        $list_id = (int) apply_filters('pumr_brevo_list_id', defined('PUMR_BREVO_LIST_ID') ? PUMR_BREVO_LIST_ID : 0);

        $attributes = array(
            'NAME' => $name,
            'UNIVERSITY_NAME' => $university_name,
        );
        if ($designation !== '') {
            $attributes['DESIGNATION'] = $designation;
        }

        $payload = array(
            'email' => $email,
            'attributes' => $attributes,
            'listIds' => $list_id ? array($list_id) : array(),
            'updateEnabled' => true,
        );

        $response = wp_remote_post(
            'https://api.brevo.com/v3/contacts',
            array(
                'headers' => array(
                    'api-key' => $api_key,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ),
                'body' => wp_json_encode($payload),
                'timeout' => 15,
            )
        );

        if (is_wp_error($response)) {
            self::log_error('Brevo request failed.', array('error' => $response->get_error_message()));
            return;
        }

        $code = wp_remote_retrieve_response_code($response);
        if ($code < 200 || $code >= 300) {
            self::log_error('Brevo API error.', array('status' => $code, 'body' => wp_remote_retrieve_body($response)));
        }
    }

    public static function send_otp_email($email, $otp) {
        if ($email === '' || $otp === '') {
            return false;
        }

        $api_key = apply_filters('pumr_brevo_api_key', defined('PUMR_BREVO_API_KEY') ? PUMR_BREVO_API_KEY : '');
        if ($api_key === '') {
            self::log_error('Brevo API key not configured for OTP.');
            return false;
        }

        $from_email = apply_filters('pumr_otp_from_email', 'notifications@app.thrivemattic.com');
        $from_name = apply_filters('pumr_otp_from_name', get_bloginfo('name'));

        $payload = array(
            'sender' => array(
                'name' => $from_name,
                'email' => $from_email,
            ),
            'to' => array(array('email' => $email)),
            'subject' => 'Your verification code',
            'htmlContent' => '<p>Your verification code is <strong>' . esc_html($otp) . '</strong></p>',
            'textContent' => 'Your verification code is: ' . $otp,
        );

        $response = wp_remote_post(
            'https://api.brevo.com/v3/smtp/email',
            array(
                'headers' => array(
                    'api-key' => $api_key,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ),
                'body' => wp_json_encode($payload),
                'timeout' => 15,
            )
        );

        if (is_wp_error($response)) {
            self::log_error('Brevo OTP request failed.', array('error' => $response->get_error_message()));
            return false;
        }

        $code = wp_remote_retrieve_response_code($response);
        if ($code < 200 || $code >= 300) {
            self::log_error('Brevo OTP API error.', array('status' => $code, 'body' => wp_remote_retrieve_body($response)));
            return false;
        }

        return true;
    }

    private static function log_error($message, $context = array()) {
        if (!defined('WP_DEBUG') || !WP_DEBUG) {
            return;
        }

        if (!empty($context)) {
            $message .= ' ' . wp_json_encode($context);
        }

        error_log($message);
    }
}
