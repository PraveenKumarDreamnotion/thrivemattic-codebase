<?php
declare(strict_types=1);
// Shared observation function for report generation interruption tracking

// Global array to track active session keys
if (!isset($GLOBALS['ga4_active_session_keys'])) {
    $GLOBALS['ga4_active_session_keys'] = array();
}

if (!function_exists('observation_of_report_generation')) {
function observation_of_report_generation($user_email, $session_key, $property_id = '') {
    global $wpdb;
    // Store session_key in global array for concurrent tracking
    if (!in_array($session_key, $GLOBALS['ga4_active_session_keys'], true)) {
        $GLOBALS['ga4_active_session_keys'][] = $session_key;
        error_log('Session key value stored for report generation in $GLOBALS[\'ga4_active_session_keys\']: ' . $session_key);
    }
    error_log('GA4 Insights - observation_of_report_generation called for user_email: ' . $user_email . ' | session_key: ' . $session_key . ' | property_id: ' . $property_id);
    $GLOBALS['interrupted'] = true;
    register_shutdown_function(function() use ($user_email, $session_key, $property_id, $wpdb) {
        if (!empty($GLOBALS['interrupted'])) {
            $table = $wpdb->prefix . 'ga4_insights_user_reports';
            // Fetch user_email and property_name for this session_key
            $row = $wpdb->get_row($wpdb->prepare("SELECT user_email, property_name FROM $table WHERE session_key = %s LIMIT 1", $session_key), ARRAY_A);
            $user_email_db = $row['user_email'] ?? '';
            $property_name_db = $row['property_name'] ?? '';
            if (empty($property_name_db)) {
                // No property_name, set to interrupted
                $wpdb->update(
                    $table,
                    array('status' => 'interrupted', 'remark' => 'Report generation was interrupted (user refresh, navigation, or server issue)'),
                    array('user_email' => $user_email, 'session_key' => $session_key)
                );
            } else {
                // Check in auth_details
                $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
                $auth_row = $wpdb->get_row($wpdb->prepare(
                    "SELECT report_count FROM $auth_table WHERE user_email = %s AND property_name = %s LIMIT 1",
                    $user_email_db,
                    $property_name_db
                ), ARRAY_A);
                if (!$auth_row) {
                    // Not found, set to interrupted
                    $wpdb->update(
                        $table,
                        array('status' => 'interrupted', 'remark' => 'Report generation was interrupted (user refresh, navigation, or server issue)'),
                        array('user_email' => $user_email, 'session_key' => $session_key)
                    );
                } else {
                    // Found, check report_count
                    if (!empty($auth_row['report_count']) && intval($auth_row['report_count']) !== 0) {
                        $wpdb->update(
                            $table,
                            array('status' => 'Finished', 'remark' => ''),
                            array('user_email' => $user_email, 'session_key' => $session_key)
                        );
                    } else {
                        $wpdb->update(
                            $table,
                            array('status' => 'interrupted', 'remark' => 'Report generation was interrupted (user refresh, navigation, or server issue)'),
                            array('user_email' => $user_email, 'session_key' => $session_key)
                        );
                    }
                }
            }
            error_log('GA4 Insights - Report generation interrupted for user_email: ' . $user_email . ' | session_key: ' . $session_key . ' | property_id: ' . $property_id);
            // Admin notification logic
            $row = $wpdb->get_row($wpdb->prepare("SELECT status, updated_to_admin, user_email, property_name FROM $table WHERE session_key = %s LIMIT 1", $session_key), ARRAY_A);
            if ($row && strtolower($row['status']) === 'interrupted' && (int)$row['updated_to_admin'] === 0) {
                error_log('GA4 Insights - Preparing to send admin notification for interrupted report (shutdown handler) for session_key: ' . $session_key);
                if (!class_exists('GA4_Insights\\Email_Handler')) {
                    require_once plugin_dir_path(__FILE__) . 'class-ga4-insights-email-handler.php';
                }
                $email_handler = new \GA4_Insights\Email_Handler();
                // For frontend_generation, if property_name is empty in user_reports, do not use fallback
                $property_name_to_send = '';
                if (!empty($row['property_name'])) {
                    $property_name_to_send = $row['property_name'];
                }
                $result = $email_handler->send_admin_notification(
                    $row['user_email'] ?? '',
                    $property_name_to_send,
                    'Frontend Report Generation',
                    'Report generation was interrupted (user refresh, navigation, or server issue)',
                    'frontend_generation',
                    $session_key
                );
                if (!is_wp_error($result)) {
                    $wpdb->update($table, array('updated_to_admin' => 1), array('session_key' => $session_key));
                    error_log('GA4 Insights - Admin notified and updated_to_admin set to 1 for session_key: ' . $session_key);
                } else {
                    error_log('GA4 Insights - Failed to send admin notification for session_key: ' . $session_key . ' | Error: ' . $result->get_error_message());
                }
            }
        }
    });
}
}

// AJAX handler for JS-based page refresh detection
add_action('wp_ajax_ga4_insights_observer_refresh', 'ga4_insights_observer_refresh_handler');
add_action('wp_ajax_nopriv_ga4_insights_observer_refresh', 'ga4_insights_observer_refresh_handler');
function ga4_insights_observer_refresh_handler() {
    global $wpdb;
    if (!isset($_POST['session_key'])) {
        wp_send_json_error('Missing session_key');
    }
    $session_key = sanitize_text_field($_POST['session_key']);
    $table = $wpdb->prefix . 'ga4_insights_user_reports';
    $status = $wpdb->get_var($wpdb->prepare("SELECT status FROM $table WHERE session_key = %s LIMIT 1", $session_key));
    if ($status && strtolower($status) !== 'finished') {
        $timestamp = current_time('mysql');
        // Fetch user_email and property_name for this session_key
        $row = $wpdb->get_row($wpdb->prepare("SELECT user_email, property_name FROM $table WHERE session_key = %s LIMIT 1", $session_key), ARRAY_A);
        $user_email_db = $row['user_email'] ?? '';
        $property_name_db = $row['property_name'] ?? '';
        if (empty($property_name_db)) {
            // No property_name, set to interrupted
            $wpdb->update(
                $table,
                array('status' => 'interrupted', 'remark' => 'Page was refreshed by user'),
                array('session_key' => $session_key)
            );
            error_log("GA4 Insights Observer: Page was refreshed for $session_key at $timestamp. Status set to 'interrupted'.");
        } else {
            // Check in auth_details
            $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
            $auth_row = $wpdb->get_row($wpdb->prepare(
                "SELECT report_count FROM $auth_table WHERE user_email = %s AND property_name = %s LIMIT 1",
                $user_email_db,
                $property_name_db
            ), ARRAY_A);
            if (!$auth_row) {
                // Not found, set to interrupted
                $wpdb->update(
                    $table,
                    array('status' => 'interrupted', 'remark' => 'Page was refreshed by user'),
                    array('session_key' => $session_key)
                );
                error_log("GA4 Insights Observer: Page was refreshed for $session_key at $timestamp. Status set to 'interrupted'.");
            } else {
                // Found, check report_count
                if (!empty($auth_row['report_count']) && intval($auth_row['report_count']) !== 0) {
                    $wpdb->update(
                        $table,
                        array('status' => 'Finished', 'remark' => ''),
                        array('session_key' => $session_key)
                    );
                    error_log("GA4 Insights Observer: Page was refreshed for $session_key at $timestamp. Status set to 'Finished'.");
                } else {
                    $wpdb->update(
                        $table,
                        array('status' => 'interrupted', 'remark' => 'Page was refreshed by user'),
                        array('session_key' => $session_key)
                    );
                    error_log("GA4 Insights Observer: Page was refreshed for $session_key at $timestamp. Status set to 'interrupted'.");
                }
            }
        }
        // Double-check: If the report actually finished, do not send notification and revert status
        // Short delay to allow main process to finish (race condition mitigation)
        usleep(150000); // 150ms
        $latest_status = $wpdb->get_var($wpdb->prepare("SELECT status FROM $table WHERE session_key = %s LIMIT 1", $session_key));
        if ($latest_status && strtolower($latest_status) === 'finished') {
            // Revert status to 'Finished', skip notification
            $wpdb->update(
                $table,
                array('status' => 'Finished', 'remark' => ''),
                array('session_key' => $session_key)
            );
            error_log("GA4 Insights Observer: Race condition detected. Status reverted to 'Finished' for $session_key. No notification sent.");
            wp_send_json_success();
            return;
        }

        // Fetch the updated remark, user_email, property_name, and updated_to_admin for the notification
        $row = $wpdb->get_row($wpdb->prepare("SELECT remark, user_email, property_name, updated_to_admin, status FROM $table WHERE session_key = %s LIMIT 1", $session_key), ARRAY_A);
        $remark = $row['remark'] ?? 'Page was refreshed by user';
        $user_email = $row['user_email'] ?? '';
        $property_name = $row['property_name'] ?? '';
        $updated_to_admin = isset($row['updated_to_admin']) ? (int)$row['updated_to_admin'] : 0;
        $row_status = isset($row['status']) ? strtolower($row['status']) : '';
        // Send admin notification email if needed
        if ($row_status === 'interrupted' && $updated_to_admin === 0) {
            error_log('GA4 Insights - Preparing to send admin notification for interrupted report (AJAX handler) for session_key: ' . $session_key);
            if (!class_exists('GA4_Insights\\Email_Handler')) {
                require_once plugin_dir_path(__FILE__) . 'class-ga4-insights-email-handler.php';
            }
            $email_handler = new \GA4_Insights\Email_Handler();
            $property_name_to_send = '';
            if (!empty($property_name)) {
                $property_name_to_send = $property_name;
            }
            $result = $email_handler->send_admin_notification(
                $user_email,
                $property_name_to_send,
                'Frontend Report Generation',
                $remark,
                'frontend_generation',
                $session_key
            );
            if (!is_wp_error($result)) {
                $wpdb->update($table, array('updated_to_admin' => 1), array('session_key' => $session_key));
                error_log('GA4 Insights - Admin notified and updated_to_admin set to 1 for session_key: ' . $session_key);
            } else {
                error_log('GA4 Insights - Failed to send admin notification for session_key: ' . $session_key . ' | Error: ' . $result->get_error_message());
            }
        }
    }
    wp_send_json_success();
}

// JS snippet for frontend (to be enqueued in the report page template or via wp_enqueue_script)
// <script>
// window.addEventListener('beforeunload', function() {
//     var sessionKey = window.ga4InsightsSessionKey || '';
//     if (sessionKey) {
//         var xhr = new XMLHttpRequest();
//         xhr.open('POST', ajaxurl, true);
//         xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
//         xhr.send('action=ga4_insights_observer_refresh&session_key=' + encodeURIComponent(sessionKey));
//     }
// });
// </script>
// Ensure window.ga4InsightsSessionKey is set to the current session_key in the report page context. 

// Register a custom 'minute' interval for WP-Cron
add_filter('cron_schedules', function($schedules) {
    if (!isset($schedules['minute'])) {
        $schedules['minute'] = array(
            'interval' => 60,
            'display'  => __('Every Minute')
        );
    }
    return $schedules;
});

// Schedule the stuck report checker on plugin load if not already scheduled
add_action('init', function() {
    if (!wp_next_scheduled('ga4_insights_check_stuck_user_reports')) {
        wp_schedule_event(time(), 'minute', 'ga4_insights_check_stuck_user_reports');
    }
});

// Main handler for scheduled stuck report check
add_action('ga4_insights_check_stuck_user_reports', function() {
    global $wpdb;
    $table = $wpdb->prefix . 'ga4_insights_user_reports';
    $now = current_time('mysql');
    $threshold = date('Y-m-d H:i:s', strtotime('-30 minutes', strtotime($now)));
    // Find stuck reports (initiated, Initiated, In Progress)
    $stuck_reports = $wpdb->get_results($wpdb->prepare(
        "SELECT id, user_email, session_key, status, created_at, updated_to_admin, property_name FROM $table WHERE (status = %s OR status = %s OR status = %s) AND created_at < %s",
        'initiated', 'Initiated', 'In Progress', $threshold
    ));
    foreach ($stuck_reports as $report) {
        // Determine the stage for the remark
        if ($report->status === 'initiated' || $report->status === 'Initiated') {
            $stage = 'Initiation';
        } elseif (strtolower($report->status) === 'in progress') {
            $stage = 'In Progress';
        } else {
            $stage = $report->status;
        }
        $remark = sprintf('User stuck at %s stage for more than 30 minutes', $stage);
        $wpdb->update(
            $table,
            array('status' => 'interrupted', 'remark' => $remark),
            array('id' => $report->id)
        );
        error_log(sprintf(
            'GA4 Insights - Stuck report detected: id=%d, user_email=%s, session_key=%s, previous_status=%s, updated to interrupted. Remark: %s',
            $report->id,
            $report->user_email,
            $report->session_key,
            $report->status,
            $remark
        ));
        // Admin notification logic for stuck reports
        $row = $wpdb->get_row($wpdb->prepare("SELECT updated_to_admin, status FROM $table WHERE id = %d LIMIT 1", $report->id), ARRAY_A);
        if ($row && strtolower($row['status']) === 'interrupted' && (int)$row['updated_to_admin'] === 0) {
            error_log('GA4 Insights - Preparing to send admin notification for interrupted report (cron handler) for id: ' . $report->id);
            if (!class_exists('GA4_Insights\\Email_Handler')) {
                require_once plugin_dir_path(__FILE__) . 'class-ga4-insights-email-handler.php';
            }
            $email_handler = new \GA4_Insights\Email_Handler();
            $property_name_to_send = '';
            if (!empty($report->property_name)) {
                $property_name_to_send = $report->property_name;
            }
            $result = $email_handler->send_admin_notification(
                $report->user_email ?? '',
                $property_name_to_send,
                'Frontend Report Generation',
                $remark,
                'frontend_generation',
                $report->session_key ?? ''
            );
            if (!is_wp_error($result)) {
                $wpdb->update($table, array('updated_to_admin' => 1), array('id' => $report->id));
                error_log('GA4 Insights - Admin notified and updated_to_admin set to 1 for id: ' . $report->id);
            } else {
                error_log('GA4 Insights - Failed to send admin notification for id: ' . $report->id . ' | Error: ' . $result->get_error_message());
            }
        }
    }
}); 