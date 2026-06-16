<?php
/**
 * Newsletter Form Integration with Brevo
 */

if (!defined('ABSPATH')) {
    exit;
}

// Add settings page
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

// Register scripts for the newsletter form
function tm_register_newsletter_scripts() {
    // Create the JavaScript file path
    $js_url = get_stylesheet_directory_uri() . '/assets/js/newsletter.js';
    
    // Register and enqueue the script
    wp_enqueue_script('tm-newsletter', $js_url, array('jquery'), '1.0', true);
    
    // Localize the script
    wp_localize_script('tm-newsletter', 'tm_newsletter_vars', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('tm_newsletter_nonce')
    ));
}
add_action('wp_enqueue_scripts', 'tm_register_newsletter_scripts');

// Register the shortcode
function tm_newsletter_form_shortcode() {
    ob_start();
    ?>
    <div class="tm-newsletter-form">
        <form id="tm-subscribe-form" method="post">
            <input type="email" name="subscriber_email" placeholder="Email" required>
            <input type="hidden" id="recaptcha_response" name="recaptcha_response">
            <button type="submit" class="tm-subscribe-button">SUBSCRIBE</button>
            <div class="tm-form-message"></div>
        </form>
    </div>

    <style>
        .tm-newsletter-form {
            max-width: 100%;
            margin: 20px 0;
        }
        .tm-newsletter-form input[type="email"] {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .tm-subscribe-button {
            width: 100%;
            padding: 15px;
            background-color: #7E57C2;
            color: white;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: bold;
            text-transform: uppercase;
        }
        .tm-subscribe-button:hover {
            background-color: #6A48B0;
        }
        .tm-form-message {
            margin-top: 10px;
            text-align: center;
        }
        .tm-form-message.success {
            color: green;
        }
        .tm-form-message.error {
            color: red;
        }
        
        /* Add reCAPTCHA styles */
        .g-recaptcha {
            margin: 15px 0;
        }
        
        @media (max-width: 768px) {
            .g-recaptcha {
                transform: scale(0.9);
                transform-origin: left center;
            }
        }
    </style>
    <?php
    return ob_get_clean();
}
add_shortcode('newsletter_form', 'tm_newsletter_form_shortcode');

// Update the reCAPTCHA script loading function
function tm_add_recaptcha_script() {
    global $post;
    $load_recaptcha = false;
    
    // Check for newsletter form
    if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'newsletter_form')) {
        $load_recaptcha = true;
    }
    
    // Check for widgets
    if (!$load_recaptcha && is_active_widget(false, false, 'text', true)) {
        $load_recaptcha = true;
    }
    
    // Check for comments
    if (!$load_recaptcha && is_singular() && comments_open() && get_option('thread_comments')) {
        $load_recaptcha = true;
    }
    
    if ($load_recaptcha) {
        wp_enqueue_script(
            'google-recaptcha', 
            'https://www.google.com/recaptcha/api.js?render=6LfLeuQqAAAAAKdfP8UWONW7nTHOXnhpTnfBF3sO',
            array(),
            null,
            true
        );
    }
}
add_action('wp_enqueue_scripts', 'tm_add_recaptcha_script');

// Update the form submission handler for v3
function tm_handle_newsletter_subscription() {
    check_ajax_referer('tm_newsletter_nonce', 'nonce');

    $email = sanitize_email($_POST['subscriber_email']);
    if (!is_email($email)) {
        wp_send_json_error('Please enter a valid email address.');
    }

    // Verify reCAPTCHA v3
    $recaptcha_response = isset($_POST['recaptcha_response']) ? $_POST['recaptcha_response'] : '';
    if (empty($recaptcha_response)) {
        wp_send_json_error('reCAPTCHA verification failed. Please try again.');
    }

    $recaptcha_secret = '6LfLeuQqAAAAAKDKnhx8ApnYExqWFLlwx47Bz91A';
    $verify_url = 'https://www.google.com/recaptcha/api/siteverify';
    
    $response = wp_remote_post($verify_url, array(
        'body' => array(
            'secret' => $recaptcha_secret,
            'response' => $recaptcha_response,
            'remoteip' => $_SERVER['REMOTE_ADDR']
        )
    ));

    if (is_wp_error($response)) {
        wp_send_json_error('Failed to verify reCAPTCHA. Please try again.');
    }

    $response_body = wp_remote_retrieve_body($response);
    $result = json_decode($response_body, true);

    // For v3, we should check the score
    if (!$result['success'] || $result['score'] < 0.5) {
        wp_send_json_error('reCAPTCHA verification failed. Please try again.');
    }

    // Continue with existing Brevo integration
    $api_key = get_option('tm_brevo_api_key');
    $list_id = 6;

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
        wp_send_json_error('Failed to subscribe. Please try again.');
    }

    $response_code = wp_remote_retrieve_response_code($response);
    if ($response_code === 201 || $response_code === 204) {
        wp_send_json_success('Successfully subscribed!');
    } else {
        wp_send_json_error('Failed to subscribe. Please try again.');
    }
}
add_action('wp_ajax_tm_subscribe_to_newsletter', 'tm_handle_newsletter_subscription');
add_action('wp_ajax_nopriv_tm_subscribe_to_newsletter', 'tm_handle_newsletter_subscription'); 