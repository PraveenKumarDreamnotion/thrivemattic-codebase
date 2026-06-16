<?php
/**
 * Brevo Integration for Contact Form 7
 */

if (!defined('ABSPATH')) {
    exit;
}

function tm_cf7_brevo_integration($wpcf7) {
    $submission = WPCF7_Submission::get_instance();
    
    if ($submission) {
        $posted_data = $submission->get_posted_data();
        $email = isset($posted_data['email']) ? sanitize_email($posted_data['email']) : '';
        
        if (!empty($email)) {
            $api_key = get_option('tm_brevo_api_key');
            $list_id = 6; // Your Brevo list ID

            $url = 'https://api.brevo.com/v3/contacts';
            $body = json_encode([
                'email' => $email,
                'listIds' => [$list_id],
                'updateEnabled' => true
            ]);

            $response = wp_remote_post($url, [
                'headers' => [
                    'accept' => 'application/json',
                    'content-type' => 'application/json',
                    'api-key' => $api_key
                ],
                'body' => $body
            ]);

            if (is_wp_error($response)) {
                error_log('Brevo API Error: ' . $response->get_error_message());
            }
        }
    }
}
add_action('wpcf7_mail_sent', 'tm_cf7_brevo_integration');

function tm_brevo_settings_init() {
    add_options_page(
        'Brevo Settings',
        'Brevo Settings',
        'manage_options',
        'tm-brevo-settings',
        'tm_brevo_settings_page'
    );

    register_setting('tm_brevo', 'tm_brevo_api_key');
    
    add_settings_section(
        'tm_brevo_section',
        'API Settings',
        'tm_brevo_section_callback',
        'tm-brevo-settings'
    );

    add_settings_field(
        'tm_brevo_api_key',
        'API Key',
        'tm_brevo_api_key_callback',
        'tm-brevo-settings',
        'tm_brevo_section'
    );
}
add_action('admin_menu', 'tm_brevo_settings_init');

function tm_brevo_section_callback() {
    echo '<p>Enter your Brevo API key below:</p>';
}

function tm_brevo_api_key_callback() {
    $api_key = get_option('tm_brevo_api_key');
    echo '<input type="text" name="tm_brevo_api_key" value="' . esc_attr($api_key) . '" style="width: 300px;">';
}

function tm_brevo_settings_page() {
    ?>
    <div class="wrap">
        <h1>Brevo Settings</h1>
        <form method="post" action="options.php">
            <?php
            settings_fields('tm_brevo');
            do_settings_sections('tm-brevo-settings');
            submit_button();
            ?>
        </form>
    </div>
    <?php
} 