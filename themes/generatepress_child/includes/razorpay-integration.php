<?php
/**
 * Razorpay Integration
 */

if (!defined('ABSPATH')) {
    exit;
}

// Initialize Razorpay scripts
function tm_init_razorpay() {
    if (is_page_template('page-upgrade.php')) {
        wp_enqueue_script('razorpay', 'https://checkout.razorpay.com/v1/checkout.js', array(), null, true);
        wp_enqueue_script(
            'razorpay-integration',
            get_stylesheet_directory_uri() . '/assets/js/razorpay-integration.js',
            array('jquery'),
            '1.0.0',
            true
        );

        wp_localize_script('razorpay-integration', 'razorpay_data', array(
            'key_id' => defined('RAZORPAY_KEY_ID') ? RAZORPAY_KEY_ID : 'rzp_live_nON7cLn9ymPq1N',
            'test_mode' => false,
            'currency' => 'INR',
            'company_name' => 'Thrivemattic',
            'description' => 'GA4 Insights Premium Subscription',
            'ajax_url' => admin_url('admin-ajax.php'),
            'success_url' => home_url('/payment-success/'),
            'nonce' => wp_create_nonce('razorpay_subscription_nonce')
        ));
    }
}
add_action('wp_enqueue_scripts', 'tm_init_razorpay');

// Handle subscription verification
function tm_verify_razorpay_subscription() {
    check_ajax_referer('razorpay_subscription_nonce', 'nonce');
    global $wpdb;

    try {
        $api_key = defined('RAZORPAY_KEY_ID') ? RAZORPAY_KEY_ID : 'rzp_live_nON7cLn9ymPq1N';
        $api_secret = defined('RAZORPAY_KEY_SECRET') ? RAZORPAY_KEY_SECRET : 'PnuKfc3ipA78wG9QzLVDvHbz';

        // Get and validate required fields
        $payment_id = sanitize_text_field($_POST['payment_id']);
        $order_id = sanitize_text_field($_POST['order_id']);
        $signature = sanitize_text_field($_POST['signature']);

        if (empty($payment_id) || empty($order_id) || empty($signature)) {
            throw new Exception('Missing payment verification parameters');
        }

        // Verify the payment signature
        $text = $order_id . '|' . $payment_id;
        $generated_signature = hash_hmac('sha256', $text, $api_secret);

        if ($generated_signature !== $signature) {
            throw new Exception('Invalid payment signature');
        }

        // Verify payment status using Razorpay API
        $verify_url = 'https://api.razorpay.com/v1/payments/' . $payment_id;
        
        $response = wp_remote_get($verify_url, array(
            'headers' => array(
                'Authorization' => 'Basic ' . base64_encode($api_key . ':' . $api_secret)
            )
        ));

        if (is_wp_error($response)) {
            throw new Exception('Failed to verify payment: ' . $response->get_error_message());
        }

        $payment_data = json_decode(wp_remote_retrieve_body($response));

        if (!$payment_data || $payment_data->status !== 'captured') {
            throw new Exception('Payment not completed');
        }

        // If verification successful, save subscription
        $subscription_data = array(
            'email' => sanitize_email($_POST['email']),
            'full_name' => sanitize_text_field($_POST['full_name']),
            'property_name' => isset($_POST['property_name']) ? sanitize_text_field($_POST['property_name']) : '',
            'payment_id' => $payment_id,
            'order_id' => $order_id,
            'period' => sanitize_text_field($_POST['period']),
            'date_created' => current_time('mysql'),
            'test_mode' => 1,
            'amount' => floatval($payment_data->amount / 100) // Convert from paise to rupees
        );

        // Log the data being inserted
        error_log('Attempting to insert subscription data: ' . print_r($subscription_data, true));

        $table_name = $wpdb->prefix . 'tm_subscriptions';
        
        // Check if table exists
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") === $table_name;
        if (!$table_exists) {
            throw new Exception('Subscriptions table does not exist');
        }

        $result = $wpdb->insert(
            $table_name,
            $subscription_data,
            array(
                '%s', // email
                '%s', // full_name
                '%s', // property_name
                '%s', // payment_id
                '%s', // order_id
                '%s', // period
                '%s', // date_created
                '%d', // test_mode
                '%f'  // amount
            )
        );

        if ($result === false) {
            error_log('Database Error: ' . $wpdb->last_error);
            throw new Exception('Failed to save subscription data: ' . $wpdb->last_error);
        }

        // Check and update GA4 insights auth details
        $ga4_table_name = $wpdb->prefix . 'ga4_insights_auth_details';

        // Check if table exists
        $ga4_table_exists = $wpdb->get_var("SHOW TABLES LIKE '$ga4_table_name'") === $ga4_table_name;
        if ($ga4_table_exists) {
            // Find matching record
            $matching_record = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $ga4_table_name 
                WHERE property_name = %s AND user_email = %s",
                $subscription_data['property_name'],
                $subscription_data['email']
            ));

            if ($matching_record) {
                // Calculate dates based on subscription period
                $from_date = current_time('mysql');
                $till_date = date('Y-m-d H:i:s', strtotime(
                    $subscription_data['period'] === 'yearly' 
                        ? '+1 year' 
                        : '+1 month', 
                    strtotime($from_date)
                ));

                // Update GA4 insights record
                $update_result = $wpdb->update(
                    $ga4_table_name,
                    array(
                        'Paid' => 'Yes',
                        'Subscription' => $subscription_data['period'],
                        'From_Date' => $from_date,
                        'Till_Date' => $till_date
                    ),
                    array(
                        'property_name' => $subscription_data['property_name'],
                        'user_email' => $subscription_data['email']
                    ),
                    array('%s', '%s', '%s', '%s'),
                    array('%s', '%s')
                );

                if ($update_result === false) {
                    error_log('Failed to update GA4 insights auth details: ' . $wpdb->last_error);
                } else {
                    error_log('Successfully updated GA4 insights auth details for property: ' . $subscription_data['property_name']);
                }
            } else {
                error_log('No matching GA4 insights record found for property: ' . $subscription_data['property_name']);
            }
        }

        // Send confirmation email
        tm_send_subscription_email($subscription_data);

        // Log success
        error_log('Payment verified and saved successfully for order: ' . $order_id);

        wp_send_json_success(array(
            'message' => 'Payment verified successfully'
        ));

    } catch (Exception $e) {
        error_log('Payment verification failed: ' . $e->getMessage());
        if (!empty($wpdb->last_error)) {
            error_log('Database Error: ' . $wpdb->last_error);
        }
        wp_send_json_error(array(
            'message' => $e->getMessage()
        ));
    }
}
add_action('wp_ajax_verify_razorpay_subscription', 'tm_verify_razorpay_subscription');
add_action('wp_ajax_nopriv_verify_razorpay_subscription', 'tm_verify_razorpay_subscription');

// Create subscriptions table on theme activation
function tm_create_subscriptions_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'tm_subscriptions';
    
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        email varchar(100) NOT NULL,
        full_name varchar(100) NOT NULL,
        property_name varchar(100) DEFAULT NULL,
        payment_id varchar(100) NOT NULL,
        order_id varchar(100) NOT NULL,
        period varchar(20) NOT NULL,
        amount decimal(10,2) NOT NULL,
        date_created datetime NOT NULL,
        test_mode tinyint(1) DEFAULT 1,
        PRIMARY KEY (id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);

    // Log any database errors
    if (!empty($wpdb->last_error)) {
        error_log('Database Error: ' . $wpdb->last_error);
    }
}

// Force table creation on init (remove after table is created)
add_action('init', 'tm_create_subscriptions_table');

// Send subscription confirmation email
function tm_send_subscription_email($subscription_data) {
    // Add test mode indicator to email subject
    $subject = isset($subscription_data['test_mode']) && $subscription_data['test_mode'] 
        ? '[TEST MODE] Welcome to GA4 Insights Premium! 🎉'
        : 'Welcome to GA4 Insights Premium! 🎉';
    
    // Add test mode banner to email content if in test mode
    $test_mode_banner = isset($subscription_data['test_mode']) && $subscription_data['test_mode'] 
        ? '<div style="background: #ff6b6b; color: white; padding: 10px; text-align: center; margin-bottom: 20px;">
            <strong>TEST MODE</strong> - This is a test subscription
           </div>'
        : '';

    $to = $subscription_data['email'];
    
    // Get subscription amount based on plan
    $plan_amounts = array(
        'plan_Q6GvGpWNex12ZR' => '₹499/month', // Monthly plan
        'plan_Q6GwYearlyPlan' => '₹4990/year'  // Yearly plan
    );
    
    $amount = isset($plan_amounts[$subscription_data['plan_id']]) 
        ? $plan_amounts[$subscription_data['plan_id']] 
        : 'Premium';

    $message = '
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #7E57C2; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; background: #fff; }
        .details { background: #f5f5f5; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
        .button { display: inline-block; padding: 10px 20px; background: #7E57C2; color: white; text-decoration: none; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container">
        ' . $test_mode_banner . '
        <div class="header">
            <h1>' . esc_html($subject) . '</h1>
        </div>
        
        <div class="content">
            <p>Dear ' . esc_html($subscription_data['full_name']) . ',</p>
            
            <p>Thank you for subscribing to GA4 Insights Premium! Your subscription has been successfully activated, and you now have access to all our premium features.</p>
            
            <div class="details">
                <h3>Subscription Details:</h3>
                <p><strong>Plan:</strong> ' . esc_html($amount) . '</p>
                <p><strong>Subscription ID:</strong> ' . esc_html($subscription_data['subscription_id']) . '</p>
                <p><strong>Payment ID:</strong> ' . esc_html($subscription_data['payment_id']) . '</p>
                <p><strong>Date:</strong> ' . esc_html(date('F j, Y', strtotime($subscription_data['date_created']))) . '</p>
                <p><strong>Property Name:</strong> ' . esc_html($subscription_data['property_name']) . '</p>
            </div>
            
            <h3>What\'s Next?</h3>
            <ul>
                <li>Access your premium dashboard to explore all features</li>
                <li>Set up your first GA4 automated report</li>
                <li>Check out our getting started guide</li>
            </ul>
            
            <p style="text-align: center; margin: 30px 0;">
                <a href="' . esc_url(home_url('/dashboard/')) . '" class="button">Access Your Dashboard</a>
            </p>
            
            <p>If you have any questions or need assistance, our support team is here to help:</p>
            <ul>
                <li>Email: hello@thrivemattic.com</li>
                <li>Support Portal: <a href="' . esc_url(home_url('/support/')) . '">Visit Support</a></li>
            </ul>
            
            <p>Thank you for choosing GA4 Insights Premium!</p>
            
            <p>Best regards,<br>The Thrivemattic Team</p>
        </div>
        
        <div class="footer">
            <p>This email was sent to ' . esc_html($subscription_data['email']) . '</p>
            <p>© ' . date('Y') . ' Thrivemattic. All rights reserved.</p>
        </div>
    </div>
</body>
</html>';

    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: Thrivemattic <noreply@thrivemattic.com>',
        'Reply-To: hello@thrivemattic.com'
    );
    
    wp_mail($to, $subject, $message, $headers);
}

// Add new function to create order
function tm_create_razorpay_order() {
    check_ajax_referer('razorpay_subscription_nonce', 'nonce');
    
    try {
        $api_key = defined('RAZORPAY_KEY_ID') ? RAZORPAY_KEY_ID : 'rzp_live_nON7cLn9ymPq1N';
        $api_secret = defined('RAZORPAY_KEY_SECRET') ? RAZORPAY_KEY_SECRET : 'PnuKfc3ipA78wG9QzLVDvHbz';
        
        // Validate required fields
        $required_fields = ['period', 'email', 'full_name'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Missing required field: {$field}");
            }
        }

        $period = sanitize_text_field($_POST['period']);
        if (!in_array($period, ['monthly', 'yearly'])) {
            throw new Exception('Invalid subscription period');
        }

        // Calculate amount based on period
        $amount = ($period === 'yearly') ? 499000 : 49900; // Amount in paise

        // Create order using WordPress HTTP API
        $response = wp_remote_post('https://api.razorpay.com/v1/orders', array(
            'headers' => array(
                'Authorization' => 'Basic ' . base64_encode($api_key . ':' . $api_secret),
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode(array(
                'amount' => $amount,
                'currency' => 'INR',
                'payment_capture' => 1,
                'notes' => array(
                    'email' => sanitize_email($_POST['email']),
                    'full_name' => sanitize_text_field($_POST['full_name']),
                    'property_name' => isset($_POST['property_name']) ? sanitize_text_field($_POST['property_name']) : '',
                    'period' => $period
                )
            ))
        ));

        if (is_wp_error($response)) {
            throw new Exception('Failed to create order: ' . $response->get_error_message());
        }

        $body = json_decode(wp_remote_retrieve_body($response));
        
        if (!isset($body->id)) {
            throw new Exception('Invalid response from Razorpay');
        }

        // Log success for debugging
        error_log('Razorpay order created successfully: ' . $body->id);
        
        wp_send_json_success(array(
            'order_id' => $body->id,
            'amount' => $amount
        ));

    } catch (Exception $e) {
        // Log error for debugging
        error_log('Razorpay order creation failed: ' . $e->getMessage());
        
        wp_send_json_error(array(
            'message' => $e->getMessage()
        ));
    }
}
add_action('wp_ajax_create_razorpay_order', 'tm_create_razorpay_order');
add_action('wp_ajax_nopriv_create_razorpay_order', 'tm_create_razorpay_order');

// Debug function to check table structure
function tm_debug_check_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'tm_subscriptions';
    
    // Check if table exists
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") === $table_name;
    error_log('Table exists: ' . ($table_exists ? 'yes' : 'no'));
    
    if ($table_exists) {
        // Get table structure
        $structure = $wpdb->get_results("DESCRIBE $table_name");
        error_log('Table structure: ' . print_r($structure, true));
    }
}
add_action('init', 'tm_debug_check_table'); 