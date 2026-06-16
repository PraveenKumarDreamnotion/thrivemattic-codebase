<?php
/**
 * Razorpay Configuration
 */

if (!defined('ABSPATH')) {
    exit;
}

// Razorpay Test Mode Configuration
define('RAZORPAY_TEST_MODE', true);
define('RAZORPAY_TEST_KEY_ID', 'rzp_test_z1L7cbMqAXLBjB');
define('RAZORPAY_TEST_KEY_SECRET', 'XAKdfcUu89SPlpmIjcpmzyn9');

// Production keys
define('RAZORPAY_LIVE_KEY_ID', 'rzp_live_nON7cLn9ymPq1N');
define('RAZORPAY_LIVE_KEY_SECRET', 'PnuKfc3ipA78wG9QzLVDvHbz');

/**
 * Get Razorpay API Key based on mode
 */
function get_razorpay_api_key() {
    return RAZORPAY_TEST_MODE ? RAZORPAY_TEST_KEY_ID : RAZORPAY_LIVE_KEY_ID;
}

/**
 * Get Razorpay API Secret based on mode
 */
function get_razorpay_api_secret() {
    return RAZORPAY_TEST_MODE ? RAZORPAY_TEST_KEY_SECRET : RAZORPAY_LIVE_KEY_SECRET;
}

/**
 * Add test mode notice
 */
function razorpay_test_mode_notice() {
    if (RAZORPAY_TEST_MODE && current_user_can('manage_options')) {
        ?>
        <div class="notice notice-warning is-dismissible">
            <p><strong>Razorpay Test Mode is Active:</strong> Payments will not be processed in production. Use test card numbers for testing.</p>
        </div>
        <?php
    }
}
add_action('admin_notices', 'razorpay_test_mode_notice'); 