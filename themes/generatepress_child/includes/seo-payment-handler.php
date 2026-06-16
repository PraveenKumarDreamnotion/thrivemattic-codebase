<?php
/**
 * SEO Payment Handler
 * Handles DB table creation, Razorpay order creation, and payment verification
 * for SEO Snapshot/Sprint/Launch payments.
 *
 * @package GeneratePress_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Ensure Razorpay config is loaded.
$razorpay_config = get_stylesheet_directory() . '/includes/razorpay-config.php';
if ( file_exists( $razorpay_config ) && ! defined( 'RAZORPAY_TEST_MODE' ) ) {
    require_once $razorpay_config;
}

/**
 * Create the SEO payments table using dbDelta.
 */
function tm_create_seo_payments_table() {
    global $wpdb;
    $table_name      = $wpdb->prefix . 'tm_seo_payments';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        name varchar(200) NOT NULL,
        email varchar(200) NOT NULL,
        phone varchar(30) DEFAULT '',
        company varchar(200) DEFAULT '',
        selected_package varchar(50) NOT NULL,
        amount decimal(10,2) NOT NULL,
        razorpay_payment_id varchar(100) DEFAULT '',
        razorpay_order_id varchar(100) DEFAULT '',
        payment_status varchar(30) NOT NULL DEFAULT 'pending',
        created_at datetime NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );
}
add_action( 'init', 'tm_create_seo_payments_table' );

/**
 * Enqueue scripts for the SEO payment page.
 */
function tm_enqueue_seo_payment_scripts() {
    if ( is_page_template( 'page-seo-payment.php' ) ) {
        wp_enqueue_script( 'razorpay-checkout', 'https://checkout.razorpay.com/v1/checkout.js', array(), null, true );
        wp_enqueue_script(
            'seo-payment',
            get_stylesheet_directory_uri() . '/assets/js/seo-payment.js',
            array( 'jquery' ),
            '1.0.2',
            true
        );

        $key_id = RAZORPAY_TEST_MODE ? RAZORPAY_TEST_KEY_ID : RAZORPAY_LIVE_KEY_ID;

        wp_localize_script( 'seo-payment', 'seoPaymentData', array(
            'ajax_url'     => admin_url( 'admin-ajax.php' ),
            'nonce'        => wp_create_nonce( 'seo_payment_nonce' ),
            'key_id'       => $key_id,
            'company_name' => 'Thrivemattic',
            'currency'     => 'INR',
            'logo_url'     => 'https://thrivemattic.com/wp-content/uploads/2026/02/Option-1-Secondary1-1.png',
        ) );
    }
}
add_action( 'wp_enqueue_scripts', 'tm_enqueue_seo_payment_scripts' );

/**
 * AJAX: Create a Razorpay order for SEO payment.
 */
function tm_create_seo_razorpay_order() {
    check_ajax_referer( 'seo_payment_nonce', 'nonce' );

    // Rate limit: max 5 order creation attempts per minute per IP.
    if ( ! tm_check_rate_limit( 'seo_payment_order', 5, 60 ) ) {
        wp_send_json_error( array( 'message' => 'Too many requests. Please wait a moment and try again.' ) );
    }

    try {
        $api_key    = RAZORPAY_TEST_MODE ? RAZORPAY_TEST_KEY_ID : RAZORPAY_LIVE_KEY_ID;
        $api_secret = RAZORPAY_TEST_MODE ? RAZORPAY_TEST_KEY_SECRET : RAZORPAY_LIVE_KEY_SECRET;

        // Validate required fields.
        $name    = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
        $email   = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
        $phone   = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
        $company = sanitize_text_field( wp_unslash( $_POST['company'] ?? '' ) );
        $package = sanitize_text_field( wp_unslash( $_POST['package'] ?? '' ) );

        if ( empty( $name ) || empty( $email ) || empty( $package ) ) {
            throw new Exception( 'Missing required fields.' );
        }

        // Map packages to amounts (in paise).
        $package_amounts = array(
            'snapshot' => 999900,   // ₹9,999
            'sprint'   => 1999900,  // ₹19,999
            'launch'   => 4999900,  // ₹49,999
        );

        if ( ! isset( $package_amounts[ $package ] ) ) {
            throw new Exception( 'Invalid package selected.' );
        }

        $amount_paise = $package_amounts[ $package ];

        // Create Razorpay order.
        $response = wp_remote_post( 'https://api.razorpay.com/v1/orders', array(
            'headers' => array(
                'Authorization' => 'Basic ' . base64_encode( $api_key . ':' . $api_secret ),
                'Content-Type'  => 'application/json',
            ),
            'body' => wp_json_encode( array(
                'amount'          => $amount_paise,
                'currency'        => 'INR',
                'payment_capture' => 1,
                'notes'           => array(
                    'name'    => $name,
                    'email'   => $email,
                    'phone'   => $phone,
                    'company' => $company,
                    'package' => $package,
                ),
            ) ),
        ) );

        if ( is_wp_error( $response ) ) {
            throw new Exception( 'Failed to create order: ' . $response->get_error_message() );
        }

        $body = json_decode( wp_remote_retrieve_body( $response ) );

        if ( ! isset( $body->id ) ) {
            throw new Exception( 'Invalid response from Razorpay.' );
        }

        // Insert pending record in DB.
        global $wpdb;
        $table_name = $wpdb->prefix . 'tm_seo_payments';

        $wpdb->insert(
            $table_name,
            array(
                'name'              => $name,
                'email'             => $email,
                'phone'             => $phone,
                'company'           => $company,
                'selected_package'  => $package,
                'amount'            => $amount_paise / 100,
                'razorpay_order_id' => $body->id,
                'payment_status'    => 'pending',
                'created_at'        => current_time( 'mysql' ),
            ),
            array( '%s', '%s', '%s', '%s', '%s', '%f', '%s', '%s', '%s' )
        );

        wp_send_json_success( array(
            'order_id' => $body->id,
            'amount'   => $amount_paise,
        ) );

    } catch ( Exception $e ) {
        error_log( 'SEO Payment order creation failed: ' . $e->getMessage() );
        wp_send_json_error( array( 'message' => $e->getMessage() ) );
    }
}
add_action( 'wp_ajax_create_seo_razorpay_order', 'tm_create_seo_razorpay_order' );
add_action( 'wp_ajax_nopriv_create_seo_razorpay_order', 'tm_create_seo_razorpay_order' );

/**
 * AJAX: Verify Razorpay payment for SEO.
 */
function tm_verify_seo_razorpay_payment() {
    check_ajax_referer( 'seo_payment_nonce', 'nonce' );

    // Rate limit: max 10 verification attempts per minute per IP.
    if ( ! tm_check_rate_limit( 'seo_payment_verify', 10, 60 ) ) {
        wp_send_json_error( array( 'message' => 'Too many requests. Please wait a moment and try again.' ) );
    }

    global $wpdb;

    try {
        $api_key    = RAZORPAY_TEST_MODE ? RAZORPAY_TEST_KEY_ID : RAZORPAY_LIVE_KEY_ID;
        $api_secret = RAZORPAY_TEST_MODE ? RAZORPAY_TEST_KEY_SECRET : RAZORPAY_LIVE_KEY_SECRET;

        $payment_id = sanitize_text_field( wp_unslash( $_POST['payment_id'] ?? '' ) );
        $order_id   = sanitize_text_field( wp_unslash( $_POST['order_id'] ?? '' ) );
        $signature  = sanitize_text_field( wp_unslash( $_POST['signature'] ?? '' ) );

        if ( empty( $payment_id ) || empty( $order_id ) || empty( $signature ) ) {
            throw new Exception( 'Missing payment verification parameters.' );
        }

        // Verify signature.
        $generated_signature = hash_hmac( 'sha256', $order_id . '|' . $payment_id, $api_secret );
        if ( $generated_signature !== $signature ) {
            throw new Exception( 'Invalid payment signature.' );
        }

        // Verify payment status via Razorpay API.
        $verify_response = wp_remote_get( 'https://api.razorpay.com/v1/payments/' . $payment_id, array(
            'headers' => array(
                'Authorization' => 'Basic ' . base64_encode( $api_key . ':' . $api_secret ),
            ),
        ) );

        if ( is_wp_error( $verify_response ) ) {
            throw new Exception( 'Failed to verify payment: ' . $verify_response->get_error_message() );
        }

        $payment_data = json_decode( wp_remote_retrieve_body( $verify_response ) );

        if ( ! $payment_data || 'captured' !== $payment_data->status ) {
            throw new Exception( 'Payment not captured.' );
        }

        // Update DB record.
        $table_name = $wpdb->prefix . 'tm_seo_payments';

        $updated = $wpdb->update(
            $table_name,
            array(
                'razorpay_payment_id' => $payment_id,
                'payment_status'      => 'completed',
            ),
            array( 'razorpay_order_id' => $order_id ),
            array( '%s', '%s' ),
            array( '%s' )
        );

        if ( false === $updated ) {
            error_log( 'SEO Payment DB update failed: ' . $wpdb->last_error );
            throw new Exception( 'Failed to update payment record.' );
        }

        // Send confirmation email.
        $record = $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM $table_name WHERE razorpay_order_id = %s", $order_id )
        );

        if ( $record ) {
            tm_send_seo_payment_email( $record );
        }

        wp_send_json_success( array(
            'message'    => 'Payment verified successfully.',
            'payment_id' => $payment_id,
        ) );

    } catch ( Exception $e ) {
        error_log( 'SEO Payment verification failed: ' . $e->getMessage() );

        // Mark as failed in DB if order_id is available.
        if ( ! empty( $order_id ) ) {
            $table_name = $wpdb->prefix . 'tm_seo_payments';
            $wpdb->update(
                $table_name,
                array( 'payment_status' => 'failed' ),
                array( 'razorpay_order_id' => $order_id ),
                array( '%s' ),
                array( '%s' )
            );
        }

        wp_send_json_error( array( 'message' => $e->getMessage() ) );
    }
}
add_action( 'wp_ajax_verify_seo_razorpay_payment', 'tm_verify_seo_razorpay_payment' );
add_action( 'wp_ajax_nopriv_verify_seo_razorpay_payment', 'tm_verify_seo_razorpay_payment' );

/**
 * Send payment confirmation email via Brevo transactional API.
 *
 * Triggered immediately after Razorpay payment verification succeeds.
 * Uses Brevo v3 SMTP API instead of wp_mail for reliable delivery.
 *
 * @param object $record The payment DB record.
 */
function tm_send_seo_payment_email( $record ) {
    // Ensure Brevo constants are available (defined in seo-intake-handler.php).
    if ( ! defined( 'TM_BREVO_API_KEY' ) || ! defined( 'TM_BREVO_SENDER_EMAIL' ) ) {
        error_log( 'Brevo constants not defined. Skipping payment email.' );
        return false;
    }

    $package_names = array(
        'snapshot' => 'SEO Snapshot',
        'sprint'   => 'SEO Sprint Pack',
        'launch'   => 'SEO Launch Kit',
    );

    $package_label = $package_names[ $record->selected_package ] ?? $record->selected_package;
    $customer_name = ! empty( $record->name ) ? $record->name : 'there';

    $html_content = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: "DM Sans", Arial, sans-serif; line-height: 1.6; color: #333; background: #FAFAF7; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #111114; color: white; padding: 28px; text-align: center; border-radius: 12px 12px 0 0; }
        .header img { height: 30px; margin-bottom: 12px; }
        .header h1 { font-size: 22px; margin: 0; font-weight: 700; }
        .content { padding: 32px; background: #fff; }
        .content p { margin: 0 0 16px; font-size: 15px; }
        .details { background: #FAFAF7; padding: 24px; margin: 24px 0; border-radius: 12px; border: 1px solid #E8E8E2; }
        .details table { width: 100%; border-collapse: collapse; }
        .details td { padding: 8px 0; font-size: 14px; }
        .details td.label { color: #8A8A94; width: 120px; }
        .details td.value { color: #111114; font-weight: 600; }
        .footer { text-align: center; padding: 24px; font-size: 12px; color: #8A8A94; border-top: 1px solid #E8E8E2; }
        .footer a { color: #7F8100; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <img src="https://thrivemattic.com/wp-content/uploads/2026/02/Option-1-Secondary1-1.png" alt="Thrivemattic">
            <h1>Payment Confirmed</h1>
        </div>
        <div class="content">
            <p>Hi ' . esc_html( $customer_name ) . ',</p>
            <p>Thank you for your purchase! Your payment has been successfully processed. You will now be asked to fill in your business details so our AI can start working on your SEO sprint.</p>
            <div class="details">
                <table>
                    <tr><td class="label">Package</td><td class="value">' . esc_html( $package_label ) . '</td></tr>
                    <tr><td class="label">Amount</td><td class="value">' . esc_html( '₹' . number_format( $record->amount, 0 ) ) . '</td></tr>
                    <tr><td class="label">Payment ID</td><td class="value">' . esc_html( $record->razorpay_payment_id ) . '</td></tr>
                    <tr><td class="label">Date</td><td class="value">' . esc_html( date_i18n( 'F j, Y', strtotime( $record->created_at ) ) ) . '</td></tr>
                </table>
            </div>
            <p>If you have any questions, contact us at <a href="mailto:hello@thrivemattic.com" style="color:#7F8100;font-weight:600;">hello@thrivemattic.com</a></p>
            <p>Best regards,<br><strong>The Thrivemattic Team</strong></p>
        </div>
        <div class="footer">
            <p>&copy; ' . gmdate( 'Y' ) . ' <a href="https://thrivemattic.com">Thrivemattic</a>. All rights reserved.</p>
        </div>
    </div>
</body>
</html>';

    // Build Brevo API payload.
    $payload = array(
        'sender'  => array(
            'name'  => 'Thrivemattic',
            'email' => TM_BREVO_SENDER_EMAIL,
        ),
        'to'      => array(
            array(
                'email' => $record->email,
                'name'  => $customer_name,
            ),
        ),
        'subject'     => 'Payment Confirmed — ' . $package_label . ' | Thrivemattic',
        'htmlContent' => $html_content,
        'replyTo'     => array(
            'email' => 'hello@thrivemattic.com',
            'name'  => 'Thrivemattic',
        ),
    );

    // Send via Brevo v3 transactional email API.
    $response = wp_remote_post( 'https://api.brevo.com/v3/smtp/email', array(
        'headers' => array(
            'accept'       => 'application/json',
            'content-type' => 'application/json',
            'api-key'      => TM_BREVO_API_KEY,
        ),
        'body'    => wp_json_encode( $payload ),
        'timeout' => 15,
    ) );

    if ( is_wp_error( $response ) ) {
        error_log( 'Brevo payment email failed (WP error): ' . $response->get_error_message() );
        return false;
    }

    $status_code = wp_remote_retrieve_response_code( $response );
    $body        = wp_remote_retrieve_body( $response );

    if ( $status_code >= 200 && $status_code < 300 ) {
        error_log( 'Brevo payment email sent to ' . $record->email . '. Response: ' . $body );
        return true;
    }

    error_log( 'Brevo payment email failed. Status: ' . $status_code . ' Body: ' . $body );
    return false;
}
