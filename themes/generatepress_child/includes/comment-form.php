<?php
/**
 * Comment Form Customization
 */

if (!defined('ABSPATH')) {
    exit;
}

// Add reCAPTCHA token field to comment form
function tm_add_recaptcha_to_comment_form() {
    echo '<input type="hidden" id="comment_recaptcha_response" name="recaptcha_response">';
}
add_action('comment_form', 'tm_add_recaptcha_to_comment_form');

// Verify reCAPTCHA before posting comment
function tm_verify_comment_recaptcha($commentdata) {
    // Skip verification for logged-in users (optional, remove if you want to verify all users)
    if (is_user_logged_in()) {
        return $commentdata;
    }

    if (!isset($_POST['recaptcha_response'])) {
        wp_die('reCAPTCHA verification failed. Please try again.', 'Comment Submission Failed', [
            'response'  => 403,
            'back_link' => true,
        ]);
    }

    $recaptcha_response = $_POST['recaptcha_response'];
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
        wp_die('Failed to verify reCAPTCHA. Please try again.', 'Comment Submission Failed', [
            'response'  => 403,
            'back_link' => true,
        ]);
    }

    $result = json_decode(wp_remote_retrieve_body($response), true);

    if (!$result['success'] || $result['score'] < 0.5) {
        wp_die('reCAPTCHA verification failed. Please try again.', 'Comment Submission Failed', [
            'response'  => 403,
            'back_link' => true,
        ]);
    }

    return $commentdata;
}
add_filter('preprocess_comment', 'tm_verify_comment_recaptcha');

// Load reCAPTCHA script on pages with comments
function tm_add_recaptcha_to_comments() {
    if (is_singular() && comments_open() && get_option('thread_comments')) {
        wp_enqueue_script(
            'google-recaptcha', 
            'https://www.google.com/recaptcha/api.js?render=6LfLeuQqAAAAAKdfP8UWONW7nTHOXnhpTnfBF3sO',
            array(),
            null,
            true
        );

        // Add our comment form script
        wp_enqueue_script(
            'tm-comment-recaptcha',
            get_stylesheet_directory_uri() . '/assets/js/comment-form.js',
            array('jquery', 'google-recaptcha'),
            '1.0',
            true
        );
    }
}
add_action('wp_enqueue_scripts', 'tm_add_recaptcha_to_comments'); 