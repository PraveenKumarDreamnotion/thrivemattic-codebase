<?php
/**
 * GA4 Insights Email Log Handler
 * Handles transactional logging of Brevo email requests.
 *
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

declare(strict_types=1);

namespace GA4_Insights;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class Email_Log_Handler {
    /**
     * Log a Brevo email transaction to the custom log table.
     *
     * @param string $email_type      Type of email (weekly_update, report_share, etc.)
     * @param string $recipient       Recipient email(s)
     * @param array  $request_payload Request payload (will be JSON encoded)
     * @param array|string $response_body Brevo API response (array or string)
     * @param string $status          'success' or 'failure'
     * @param string $source          Trigger source (frontend, cron, manual, etc.)
     * @param int|false $credits
     * @return bool                   True on success, false on failure
     */
    public static function log(
        string $email_type,
        string $recipient,
        $request_payload,
        $response_body,
        string $status,
        string $source,
        $credits = null
    ): bool {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_email_logs';

        $data = [
            'timestamp'       => current_time('mysql', 1),
            'email_type'      => $email_type,
            'recipient'       => $recipient,
            'request_payload' => is_string($request_payload) ? $request_payload : wp_json_encode($request_payload),
            'response_body'   => is_string($response_body) ? $response_body : wp_json_encode($response_body),
            'status'          => $status,
            'source'          => $source,
            'credits'         => is_numeric($credits) ? (int)$credits : null,
        ];

        $format = [
            '%s', // timestamp
            '%s', // email_type
            '%s', // recipient
            '%s', // request_payload
            '%s', // response_body
            '%s', // status
            '%s', // source
            '%d', // credits
        ];

        $result = $wpdb->insert($table_name, $data, $format);
        return $result !== false;
    }

    /**
     * Create the email log table if it does not exist.
     * Should be called on plugin activation.
     */
    public static function maybe_create_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_email_logs';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id INT(11) NOT NULL AUTO_INCREMENT,
            timestamp DATETIME NOT NULL,
            email_type VARCHAR(64) NOT NULL,
            recipient VARCHAR(255) NOT NULL,
            request_payload LONGTEXT NOT NULL,
            response_body LONGTEXT NOT NULL,
            status ENUM('success','failure') NOT NULL,
            source VARCHAR(64) NOT NULL,
            credits INT(11) DEFAULT NULL,
            PRIMARY KEY (id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
} 