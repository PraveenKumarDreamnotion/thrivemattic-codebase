<?php
/**
 * SEO Sprint Intake Handler
 *
 * Handles:
 * - Intake DB table creation (dbDelta)
 * - Payment data lookup for form pre-fill
 * - Intake form submission with DB insert
 * - Confirmation email via Brevo transactional API
 * - Google Sheets webhook sync
 *
 * @package GeneratePress_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Brevo API key for transactional emails.
 * Used only server-side — never exposed to frontend.
 */
if ( ! defined( 'TM_BREVO_API_KEY' ) ) {
    define( 'TM_BREVO_API_KEY', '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' );
}

/**
 * Brevo sender email address.
 */
if ( ! defined( 'TM_BREVO_SENDER_EMAIL' ) ) {
    define( 'TM_BREVO_SENDER_EMAIL', 'notifications@app.thrivemattic.com' );
}

/**
 * Google Sheets webhook URL for syncing intake data.
 */
if ( ! defined( 'TM_GSHEET_WEBHOOK_URL' ) ) {
    define( 'TM_GSHEET_WEBHOOK_URL', 'https://script.google.com/macros/s/AKfycbx56ZfNMka76xL13ZJfNECIZZzS3bP0uP9DuK3T6HhQ8LUTR7Pz5Cah7PfqR4fcmhWY/exec' );
}

/**
 * Create the SEO intake table using dbDelta.
 */
function tm_create_seo_intake_table() {
    global $wpdb;
    $table_name      = $wpdb->prefix . 'tm_seo_intake';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        payment_id varchar(100) NOT NULL,
        razorpay_order_id varchar(100) NOT NULL,
        selected_package varchar(50) NOT NULL,
        name varchar(200) NOT NULL,
        email varchar(200) NOT NULL,
        phone varchar(30) DEFAULT '',
        company varchar(200) DEFAULT '',
        website_url varchar(500) NOT NULL,
        cms_platform varchar(50) DEFAULT '',
        gsc_access varchar(50) DEFAULT '',
        business_name varchar(200) NOT NULL,
        industry varchar(100) NOT NULL,
        primary_service text NOT NULL,
        business_description text DEFAULT NULL,
        usps text NOT NULL,
        brand_name varchar(200) DEFAULT '',
        existing_blog varchar(50) DEFAULT '',
        business_address text DEFAULT NULL,
        business_phone varchar(30) DEFAULT '',
        business_email varchar(200) DEFAULT '',
        business_hours varchar(50) DEFAULT '',
        gbp_url varchar(500) DEFAULT '',
        keyword_1 varchar(300) NOT NULL,
        keyword_2 varchar(300) DEFAULT '',
        keyword_3 varchar(300) DEFAULT '',
        keyword_4 varchar(300) DEFAULT '',
        keyword_5 varchar(300) DEFAULT '',
        geo_primary varchar(200) NOT NULL,
        geo_secondary text DEFAULT NULL,
        target_country varchar(50) DEFAULT 'india',
        target_language varchar(50) DEFAULT 'english',
        competitors text DEFAULT NULL,
        services_list text DEFAULT NULL,
        content_tone varchar(50) DEFAULT 'professional',
        target_audience varchar(50) DEFAULT '',
        social_profiles text DEFAULT NULL,
        requested_topics text DEFAULT NULL,
        delivery_email varchar(200) NOT NULL,
        delivery_phone varchar(30) DEFAULT '',
        notes text DEFAULT NULL,
        status varchar(30) NOT NULL DEFAULT 'submitted',
        created_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY payment_id (payment_id)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );
}
add_action( 'init', 'tm_create_seo_intake_table' );

/**
 * Enqueue scripts for the SEO intake page.
 */
function tm_enqueue_seo_intake_scripts() {
    if ( is_page_template( 'page-seo-intake.php' ) ) {
        wp_enqueue_script(
            'seo-intake',
            get_stylesheet_directory_uri() . '/assets/js/seo-intake.js',
            array( 'jquery' ),
            '1.0.3',
            true
        );

        wp_localize_script( 'seo-intake', 'seoIntakeData', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'seo_intake_nonce' ),
        ) );
    }
}
add_action( 'wp_enqueue_scripts', 'tm_enqueue_seo_intake_scripts' );

/**
 * AJAX: Get payment info for pre-filling the intake form.
 */
function tm_get_seo_payment_info() {
    check_ajax_referer( 'seo_intake_nonce', 'nonce' );

    // Rate limit: max 10 payment info lookups per minute per IP.
    if ( ! tm_check_rate_limit( 'seo_payment_info', 10, 60 ) ) {
        wp_send_json_error( array( 'message' => 'Too many requests. Please wait a moment and try again.' ) );
    }

    global $wpdb;
    $table = $wpdb->prefix . 'tm_seo_payments';

    $payment_id = sanitize_text_field( wp_unslash( $_POST['payment_id'] ?? '' ) );
    $order_id   = sanitize_text_field( wp_unslash( $_POST['order_id'] ?? '' ) );

    if ( empty( $payment_id ) && empty( $order_id ) ) {
        wp_send_json_error( array( 'message' => 'Missing payment identifier.' ) );
    }

    // Look up by payment_id first, then order_id.
    $record = null;
    if ( ! empty( $payment_id ) ) {
        $record = $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM $table WHERE razorpay_payment_id = %s AND payment_status = 'completed'", $payment_id )
        );
    }
    if ( ! $record && ! empty( $order_id ) ) {
        $record = $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM $table WHERE razorpay_order_id = %s AND payment_status = 'completed'", $order_id )
        );
    }

    if ( ! $record ) {
        wp_send_json_error( array( 'message' => 'Payment record not found or not completed.' ) );
    }

    // Check if intake was already submitted for this payment.
    $intake_table = $wpdb->prefix . 'tm_seo_intake';
    $existing     = $wpdb->get_var(
        $wpdb->prepare( "SELECT id FROM $intake_table WHERE payment_id = %s", $record->razorpay_payment_id )
    );

    wp_send_json_success( array(
        'name'              => $record->name,
        'email'             => $record->email,
        'phone'             => $record->phone,
        'company'           => $record->company,
        'selected_package'  => $record->selected_package,
        'payment_id'        => $record->razorpay_payment_id,
        'order_id'          => $record->razorpay_order_id,
        'amount'            => $record->amount,
        'already_submitted' => ! empty( $existing ),
    ) );
}
add_action( 'wp_ajax_get_seo_payment_info', 'tm_get_seo_payment_info' );
add_action( 'wp_ajax_nopriv_get_seo_payment_info', 'tm_get_seo_payment_info' );

/**
 * AJAX: Submit the SEO intake form.
 *
 * Steps:
 * 1. Validate and sanitize all fields.
 * 2. Insert into wp_tm_seo_intake DB table.
 * 3. Send confirmation email via Brevo.
 * 4. Sync data to Google Sheets via webhook.
 */
function tm_submit_seo_intake() {
    check_ajax_referer( 'seo_intake_nonce', 'nonce' );

    // Rate limit: max 3 intake submissions per minute per IP.
    if ( ! tm_check_rate_limit( 'seo_intake_submit', 3, 60 ) ) {
        wp_send_json_error( array( 'message' => 'Too many requests. Please wait a moment and try again.' ) );
    }

    global $wpdb;
    $table = $wpdb->prefix . 'tm_seo_intake';

    try {
        $payment_id = sanitize_text_field( wp_unslash( $_POST['payment_id'] ?? '' ) );

        if ( empty( $payment_id ) ) {
            throw new Exception( 'Missing payment ID.' );
        }

        // Prevent duplicate submissions.
        $existing = $wpdb->get_var(
            $wpdb->prepare( "SELECT id FROM $table WHERE payment_id = %s", $payment_id )
        );
        if ( $existing ) {
            throw new Exception( 'Intake form already submitted for this payment.' );
        }

        // Validate required fields.
        $required = array( 'website_url', 'business_name', 'industry', 'primary_service', 'usps', 'keyword_1', 'geo_primary', 'delivery_email' );
        foreach ( $required as $field ) {
            if ( empty( $_POST[ $field ] ) ) {
                throw new Exception( "Missing required field: {$field}" );
            }
        }

        // Sanitize all input fields.
        $data = array(
            'payment_id'           => $payment_id,
            'razorpay_order_id'    => sanitize_text_field( wp_unslash( $_POST['order_id'] ?? '' ) ),
            'selected_package'     => sanitize_text_field( wp_unslash( $_POST['selected_package'] ?? '' ) ),
            'name'                 => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
            'email'                => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
            'phone'                => sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ),
            'company'              => sanitize_text_field( wp_unslash( $_POST['company'] ?? '' ) ),
            'website_url'          => esc_url_raw( wp_unslash( $_POST['website_url'] ?? '' ) ),
            'cms_platform'         => sanitize_text_field( wp_unslash( $_POST['cms_platform'] ?? '' ) ),
            'gsc_access'           => sanitize_text_field( wp_unslash( $_POST['gsc_access'] ?? '' ) ),
            'business_name'        => sanitize_text_field( wp_unslash( $_POST['business_name'] ?? '' ) ),
            'industry'             => sanitize_text_field( wp_unslash( $_POST['industry'] ?? '' ) ),
            'primary_service'      => sanitize_textarea_field( wp_unslash( $_POST['primary_service'] ?? '' ) ),
            'business_description' => sanitize_textarea_field( wp_unslash( $_POST['business_description'] ?? '' ) ),
            'usps'                 => sanitize_textarea_field( wp_unslash( $_POST['usps'] ?? '' ) ),
            'brand_name'           => sanitize_text_field( wp_unslash( $_POST['brand_name'] ?? '' ) ),
            'existing_blog'        => sanitize_text_field( wp_unslash( $_POST['existing_blog'] ?? '' ) ),
            'business_address'     => sanitize_textarea_field( wp_unslash( $_POST['business_address'] ?? '' ) ),
            'business_phone'       => sanitize_text_field( wp_unslash( $_POST['business_phone'] ?? '' ) ),
            'business_email'       => sanitize_email( wp_unslash( $_POST['business_email'] ?? '' ) ),
            'business_hours'       => sanitize_text_field( wp_unslash( $_POST['business_hours'] ?? '' ) ),
            'gbp_url'              => esc_url_raw( wp_unslash( $_POST['gbp_url'] ?? '' ) ),
            'keyword_1'            => sanitize_text_field( wp_unslash( $_POST['keyword_1'] ?? '' ) ),
            'keyword_2'            => sanitize_text_field( wp_unslash( $_POST['keyword_2'] ?? '' ) ),
            'keyword_3'            => sanitize_text_field( wp_unslash( $_POST['keyword_3'] ?? '' ) ),
            'keyword_4'            => sanitize_text_field( wp_unslash( $_POST['keyword_4'] ?? '' ) ),
            'keyword_5'            => sanitize_text_field( wp_unslash( $_POST['keyword_5'] ?? '' ) ),
            'geo_primary'          => sanitize_text_field( wp_unslash( $_POST['geo_primary'] ?? '' ) ),
            'geo_secondary'        => sanitize_textarea_field( wp_unslash( $_POST['geo_secondary'] ?? '' ) ),
            'target_country'       => sanitize_text_field( wp_unslash( $_POST['target_country'] ?? 'india' ) ),
            'target_language'      => sanitize_text_field( wp_unslash( $_POST['target_language'] ?? 'english' ) ),
            'competitors'          => sanitize_textarea_field( wp_unslash( $_POST['competitors'] ?? '' ) ),
            'services_list'        => sanitize_textarea_field( wp_unslash( $_POST['services_list'] ?? '' ) ),
            'content_tone'         => sanitize_text_field( wp_unslash( $_POST['content_tone'] ?? 'professional' ) ),
            'target_audience'      => sanitize_text_field( wp_unslash( $_POST['target_audience'] ?? '' ) ),
            'social_profiles'      => sanitize_textarea_field( wp_unslash( $_POST['social_profiles'] ?? '' ) ),
            'requested_topics'     => sanitize_textarea_field( wp_unslash( $_POST['requested_topics'] ?? '' ) ),
            'delivery_email'       => sanitize_email( wp_unslash( $_POST['delivery_email'] ?? '' ) ),
            'delivery_phone'       => sanitize_text_field( wp_unslash( $_POST['delivery_phone'] ?? '' ) ),
            'notes'                => sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) ),
            'status'               => 'submitted',
            'created_at'           => current_time( 'mysql' ),
        );

        // Step 1: Insert into database.
        $result = $wpdb->insert( $table, $data );

        if ( false === $result ) {
            error_log( 'SEO Intake insert failed: ' . $wpdb->last_error );
            throw new Exception( 'Failed to save intake data.' );
        }

        // Step 2: Send confirmation email via Brevo (non-blocking — don't fail if email fails).
        tm_send_intake_confirmation_brevo( $data );

        // Step 3: Sync data to Google Sheets (non-blocking).
        tm_send_intake_to_gsheet( $data );

        // Step 4: Send admin notification to hello@thrivemattic.com.
        tm_send_intake_admin_notification( $data );

        wp_send_json_success( array( 'message' => 'Intake submitted successfully.' ) );

    } catch ( Exception $e ) {
        error_log( 'SEO Intake submission failed: ' . $e->getMessage() );
        wp_send_json_error( array( 'message' => $e->getMessage() ) );
    }
}
add_action( 'wp_ajax_submit_seo_intake', 'tm_submit_seo_intake' );
add_action( 'wp_ajax_nopriv_submit_seo_intake', 'tm_submit_seo_intake' );

/**
 * Send intake confirmation email via Brevo transactional API.
 *
 * Uses Brevo v3 SMTP API to send a branded HTML email to the customer
 * confirming their SEO sprint intake submission.
 *
 * @param array $data The sanitized intake form data.
 */
function tm_send_intake_confirmation_brevo( $data ) {
    // Map package slugs to display names.
    $package_names = array(
        'snapshot' => 'SEO Snapshot',
        'sprint'   => 'SEO Sprint Pack',
        'launch'   => 'SEO Launch Kit',
    );

    $package_label = $package_names[ $data['selected_package'] ] ?? $data['selected_package'];
    $customer_name = ! empty( $data['name'] ) ? $data['name'] : 'there';
    $website       = $data['website_url'];
    $delivery_email = $data['delivery_email'];

    // Build the HTML email body.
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
        .details td { padding: 8px 0; font-size: 14px; vertical-align: top; }
        .details td.label { color: #8A8A94; width: 140px; }
        .details td.value { color: #111114; font-weight: 600; }
        .cta { text-align: center; margin: 28px 0; }
        .cta a { display: inline-block; padding: 14px 40px; background: #7F8100; color: #fff; text-decoration: none; border-radius: 10px; font-weight: 700; font-size: 15px; }
        .next-steps { background: rgba(127,129,0,0.08); border: 1px solid rgba(127,129,0,0.25); border-radius: 12px; padding: 20px 24px; margin: 24px 0; }
        .next-steps p { margin: 0; font-size: 14px; color: #111114; }
        .next-steps strong { font-weight: 700; }
        .footer { text-align: center; padding: 24px; font-size: 12px; color: #8A8A94; border-top: 1px solid #E8E8E2; }
        .footer a { color: #7F8100; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <img src="https://thrivemattic.com/wp-content/uploads/2026/02/Option-1-Secondary1-1.png" alt="Thrivemattic">
            <h1>Your SEO Sprint Has Begun!</h1>
        </div>
        <div class="content">
            <p>Hi ' . esc_html( $customer_name ) . ',</p>
            <p>Thank you for submitting your SEO sprint details! Our AI systems are now analyzing your website, researching keywords, and generating your deliverables.</p>

            <div class="details">
                <table>
                    <tr><td class="label">Package</td><td class="value">' . esc_html( $package_label ) . '</td></tr>
                    <tr><td class="label">Website</td><td class="value">' . esc_html( $website ) . '</td></tr>
                    <tr><td class="label">Business</td><td class="value">' . esc_html( $data['business_name'] ) . '</td></tr>
                    <tr><td class="label">Primary Keyword</td><td class="value">' . esc_html( $data['keyword_1'] ) . '</td></tr>
                    <tr><td class="label">Location</td><td class="value">' . esc_html( $data['geo_primary'] ) . '</td></tr>
                    <tr><td class="label">Payment ID</td><td class="value">' . esc_html( $data['payment_id'] ) . '</td></tr>
                    <tr><td class="label">Delivery to</td><td class="value">' . esc_html( $delivery_email ) . '</td></tr>
                </table>
            </div>

            <div class="next-steps">
                <p><strong>What happens next:</strong> Our AI is now crawling your website, building keyword clusters, analyzing competitors, and generating your content. Your complete branded report and files will be delivered to your email within the stated timeframe.</p>
            </div>

            <p>If you have any questions or need to update your details, reach us at <a href="mailto:hello@thrivemattic.com" style="color:#7F8100;font-weight:600;">hello@thrivemattic.com</a></p>

            <p>Best regards,<br><strong>The Thrivemattic Team</strong></p>
        </div>
        <div class="footer">
            <p>&copy; ' . gmdate( 'Y' ) . ' <a href="https://thrivemattic.com">Thrivemattic</a>. All rights reserved.</p>
            <p><a href="https://thrivemattic.com/privacy-policy/">Privacy Policy</a> &bull; <a href="https://thrivemattic.com/refund-policy/">Refund Policy</a></p>
        </div>
    </div>
</body>
</html>';

    // Build the Brevo API request payload.
    $payload = array(
        'sender'  => array(
            'name'  => 'Thrivemattic',
            'email' => TM_BREVO_SENDER_EMAIL,
        ),
        'to'      => array(
            array(
                'email' => $delivery_email,
                'name'  => $customer_name,
            ),
        ),
        'subject'     => 'Your SEO Sprint Has Begun — ' . $package_label . ' | Thrivemattic',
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

    // Log result for debugging.
    if ( is_wp_error( $response ) ) {
        error_log( 'Brevo intake email failed (WP error): ' . $response->get_error_message() );
        return false;
    }

    $status_code = wp_remote_retrieve_response_code( $response );
    $body        = wp_remote_retrieve_body( $response );

    if ( $status_code >= 200 && $status_code < 300 ) {
        error_log( 'Brevo intake email sent successfully to ' . $delivery_email . '. Response: ' . $body );
        return true;
    }

    // Log failure details for troubleshooting.
    error_log( 'Brevo intake email failed. Status: ' . $status_code . ' Body: ' . $body );
    return false;
}

/**
 * Send intake data to Google Sheets via Apps Script webhook.
 *
 * Posts all intake form fields as a JSON payload to the webhook.
 * The Apps Script should parse the JSON and append a row to the sheet.
 *
 * @param array $data The sanitized intake form data.
 */
function tm_send_intake_to_gsheet( $data ) {
    // Map package slugs to display names for readability in the sheet.
    $package_names = array(
        'snapshot' => 'SEO Snapshot',
        'sprint'   => 'SEO Sprint Pack',
        'launch'   => 'SEO Launch Kit',
    );

    // Build the payload with all fields.
    $payload = array(
        'payment_id'           => $data['payment_id'],
        'razorpay_order_id'    => $data['razorpay_order_id'],
        'selected_package'     => $package_names[ $data['selected_package'] ] ?? $data['selected_package'],
        'name'                 => $data['name'],
        'email'                => $data['email'],
        'phone'                => $data['phone'],
        'company'              => $data['company'],
        'website_url'          => $data['website_url'],
        'cms_platform'         => $data['cms_platform'],
        'gsc_access'           => $data['gsc_access'],
        'business_name'        => $data['business_name'],
        'industry'             => $data['industry'],
        'primary_service'      => $data['primary_service'],
        'business_description' => $data['business_description'],
        'usps'                 => $data['usps'],
        'brand_name'           => $data['brand_name'],
        'existing_blog'        => $data['existing_blog'],
        'business_address'     => $data['business_address'],
        'business_phone'       => $data['business_phone'],
        'business_email'       => $data['business_email'],
        'business_hours'       => $data['business_hours'],
        'gbp_url'              => $data['gbp_url'],
        'keyword_1'            => $data['keyword_1'],
        'keyword_2'            => $data['keyword_2'],
        'keyword_3'            => $data['keyword_3'],
        'keyword_4'            => $data['keyword_4'],
        'keyword_5'            => $data['keyword_5'],
        'geo_primary'          => $data['geo_primary'],
        'geo_secondary'        => $data['geo_secondary'],
        'target_country'       => $data['target_country'],
        'target_language'      => $data['target_language'],
        'competitors'          => $data['competitors'],
        'services_list'        => $data['services_list'],
        'content_tone'         => $data['content_tone'],
        'target_audience'      => $data['target_audience'],
        'social_profiles'      => $data['social_profiles'],
        'requested_topics'     => $data['requested_topics'],
        'delivery_email'       => $data['delivery_email'],
        'delivery_phone'       => $data['delivery_phone'],
        'notes'                => $data['notes'],
        'status'               => $data['status'],
        'created_at'           => $data['created_at'],
    );

    // POST to the Google Apps Script webhook.
    $response = wp_remote_post( TM_GSHEET_WEBHOOK_URL, array(
        'headers' => array(
            'Content-Type' => 'application/json',
        ),
        'body'    => wp_json_encode( $payload ),
        'timeout' => 15,
    ) );

    // Log result for debugging.
    if ( is_wp_error( $response ) ) {
        error_log( 'Google Sheets webhook failed (WP error): ' . $response->get_error_message() );
        return false;
    }

    $status_code = wp_remote_retrieve_response_code( $response );
    $body        = wp_remote_retrieve_body( $response );

    if ( $status_code >= 200 && $status_code < 400 ) {
        error_log( 'Google Sheets webhook success. Status: ' . $status_code );
        return true;
    }

    error_log( 'Google Sheets webhook failed. Status: ' . $status_code . ' Body: ' . $body );
    return false;
}



/**
 * Send admin notification email when intake form is submitted.
 * Notifies hello@thrivemattic.com with all form details.
 *
 * @param array $data The sanitized intake form data.
 */
function tm_send_intake_admin_notification( $data ) {
    $package_names = array(
        'snapshot' => 'SEO Snapshot',
        'sprint'   => 'SEO Sprint Pack',
        'launch'   => 'SEO Launch Kit',
    );

    $package_label = $package_names[ $data['selected_package'] ] ?? $data['selected_package'];
    $customer_name = ! empty( $data['name'] ) ? $data['name'] : 'Unknown';

    $html_content = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: "DM Sans", Arial, sans-serif; line-height: 1.6; color: #333; background: #FAFAF7; margin: 0; padding: 0; }
        .container { max-width: 640px; margin: 0 auto; padding: 20px; }
        .header { background: #111114; color: white; padding: 28px; text-align: center; border-radius: 12px 12px 0 0; }
        .header h1 { font-size: 20px; margin: 0; font-weight: 700; }
        .header p { font-size: 14px; color: rgba(255,255,255,0.6); margin: 8px 0 0; }
        .content { padding: 32px; background: #fff; }
        .content p { margin: 0 0 16px; font-size: 15px; }
        .section { margin: 20px 0; }
        .section-title { font-size: 12px; font-weight: 700; color: #7F8100; text-transform: uppercase; letter-spacing: 1.2px; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 2px solid #E8E8E2; }
        .detail-table { width: 100%; border-collapse: collapse; }
        .detail-table td { padding: 8px 0; font-size: 14px; vertical-align: top; border-bottom: 1px solid #F0F0EC; }
        .detail-table td.label { color: #8A8A94; width: 160px; font-weight: 500; }
        .detail-table td.value { color: #111114; font-weight: 600; }
        .footer { text-align: center; padding: 20px; font-size: 12px; color: #8A8A94; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>New SEO Sprint Intake Submitted</h1>
            <p>A customer has filled out the intake form</p>
        </div>
        <div class="content">
            <p><strong>' . esc_html( $customer_name ) . '</strong> has submitted their SEO Sprint intake form. Here are the details:</p>

            <div class="section">
                <div class="section-title">Customer &amp; Payment</div>
                <table class="detail-table">
                    <tr><td class="label">Name</td><td class="value">' . esc_html( $data['name'] ) . '</td></tr>
                    <tr><td class="label">Email</td><td class="value">' . esc_html( $data['email'] ) . '</td></tr>
                    <tr><td class="label">Phone</td><td class="value">' . esc_html( $data['phone'] ) . '</td></tr>
                    <tr><td class="label">Company</td><td class="value">' . esc_html( $data['company'] ) . '</td></tr>
                    <tr><td class="label">Package</td><td class="value">' . esc_html( $package_label ) . '</td></tr>
                    <tr><td class="label">Payment ID</td><td class="value">' . esc_html( $data['payment_id'] ) . '</td></tr>
                </table>
            </div>

            <div class="section">
                <div class="section-title">Website &amp; Business</div>
                <table class="detail-table">
                    <tr><td class="label">Website URL</td><td class="value">' . esc_html( $data['website_url'] ) . '</td></tr>
                    <tr><td class="label">CMS Platform</td><td class="value">' . esc_html( $data['cms_platform'] ) . '</td></tr>
                    <tr><td class="label">Business Name</td><td class="value">' . esc_html( $data['business_name'] ) . '</td></tr>
                    <tr><td class="label">Industry</td><td class="value">' . esc_html( $data['industry'] ) . '</td></tr>
                    <tr><td class="label">Primary Service</td><td class="value">' . esc_html( $data['primary_service'] ) . '</td></tr>
                    <tr><td class="label">Description</td><td class="value">' . esc_html( $data['business_description'] ) . '</td></tr>
                    <tr><td class="label">USPs</td><td class="value">' . esc_html( $data['usps'] ) . '</td></tr>
                    <tr><td class="label">Brand Name</td><td class="value">' . esc_html( $data['brand_name'] ) . '</td></tr>
                </table>
            </div>

            <div class="section">
                <div class="section-title">Keywords &amp; Geography</div>
                <table class="detail-table">
                    <tr><td class="label">Primary Keyword</td><td class="value">' . esc_html( $data['keyword_1'] ) . '</td></tr>
                    <tr><td class="label">Keyword 2</td><td class="value">' . esc_html( $data['keyword_2'] ) . '</td></tr>
                    <tr><td class="label">Keyword 3</td><td class="value">' . esc_html( $data['keyword_3'] ) . '</td></tr>
                    <tr><td class="label">Keyword 4</td><td class="value">' . esc_html( $data['keyword_4'] ) . '</td></tr>
                    <tr><td class="label">Keyword 5</td><td class="value">' . esc_html( $data['keyword_5'] ) . '</td></tr>
                    <tr><td class="label">Primary Location</td><td class="value">' . esc_html( $data['geo_primary'] ) . '</td></tr>
                    <tr><td class="label">Additional Locations</td><td class="value">' . esc_html( $data['geo_secondary'] ) . '</td></tr>
                    <tr><td class="label">Country</td><td class="value">' . esc_html( $data['target_country'] ) . '</td></tr>
                    <tr><td class="label">Language</td><td class="value">' . esc_html( $data['target_language'] ) . '</td></tr>
                </table>
            </div>

            <div class="section">
                <div class="section-title">Competitors &amp; Content</div>
                <table class="detail-table">
                    <tr><td class="label">Competitors</td><td class="value">' . nl2br( esc_html( $data['competitors'] ) ) . '</td></tr>
                    <tr><td class="label">Services</td><td class="value">' . nl2br( esc_html( $data['services_list'] ) ) . '</td></tr>
                    <tr><td class="label">Content Tone</td><td class="value">' . esc_html( $data['content_tone'] ) . '</td></tr>
                    <tr><td class="label">Target Audience</td><td class="value">' . esc_html( $data['target_audience'] ) . '</td></tr>
                    <tr><td class="label">Social Profiles</td><td class="value">' . esc_html( $data['social_profiles'] ) . '</td></tr>
                    <tr><td class="label">Requested Topics</td><td class="value">' . nl2br( esc_html( $data['requested_topics'] ) ) . '</td></tr>
                </table>
            </div>

            <div class="section">
                <div class="section-title">Delivery</div>
                <table class="detail-table">
                    <tr><td class="label">Delivery Email</td><td class="value">' . esc_html( $data['delivery_email'] ) . '</td></tr>
                    <tr><td class="label">Delivery Phone</td><td class="value">' . esc_html( $data['delivery_phone'] ) . '</td></tr>
                    <tr><td class="label">Additional Notes</td><td class="value">' . nl2br( esc_html( $data['notes'] ) ) . '</td></tr>
                </table>
            </div>
        </div>
        <div class="footer">
            <p>This is an automated notification from Thrivemattic SEO Sprint system.</p>
        </div>
    </div>
</body>
</html>';

    $payload = array(
        'sender'  => array(
            'name'  => 'Thrivemattic SEO Sprint',
            'email' => TM_BREVO_SENDER_EMAIL,
        ),
        'to'      => array(
            array(
                'email' => 'hello@thrivemattic.com',
                'name'  => 'Thrivemattic Team',
            ),
        ),
        'subject'     => 'New SEO Sprint Intake: ' . esc_html( $customer_name ) . ' — ' . $package_label,
        'htmlContent' => $html_content,
        'replyTo'     => array(
            'email' => $data['email'],
            'name'  => $customer_name,
        ),
    );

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
        error_log( 'Brevo admin notification failed (WP error): ' . $response->get_error_message() );
        return false;
    }

    $status_code = wp_remote_retrieve_response_code( $response );
    $body        = wp_remote_retrieve_body( $response );

    if ( $status_code >= 200 && $status_code < 300 ) {
        error_log( 'Brevo admin notification sent. Response: ' . $body );
        return true;
    }

    error_log( 'Brevo admin notification failed. Status: ' . $status_code . ' Body: ' . $body );
    return false;
}
