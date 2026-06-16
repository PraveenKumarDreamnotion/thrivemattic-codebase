<?php

if (!defined('ABSPATH')) {
    exit;
}

class PUMR_College_Ajax {
    public static function init() {
        add_action('wp_ajax_pumr_college_search_colleges', array(__CLASS__, 'search_colleges'));
        add_action('wp_ajax_nopriv_pumr_college_search_colleges', array(__CLASS__, 'search_colleges'));

        add_action('wp_ajax_pumr_college_get_preview', array(__CLASS__, 'get_preview'));
        add_action('wp_ajax_nopriv_pumr_college_get_preview', array(__CLASS__, 'get_preview'));

        add_action('wp_ajax_pumr_college_set_selected', array(__CLASS__, 'set_selected'));
        add_action('wp_ajax_nopriv_pumr_college_set_selected', array(__CLASS__, 'set_selected'));

        add_action('wp_ajax_pumr_college_validate_domain', array(__CLASS__, 'validate_domain'));
        add_action('wp_ajax_nopriv_pumr_college_validate_domain', array(__CLASS__, 'validate_domain'));

        add_action('wp_ajax_pumr_college_verify_otp', array(__CLASS__, 'verify_otp'));
        add_action('wp_ajax_nopriv_pumr_college_verify_otp', array(__CLASS__, 'verify_otp'));

        add_action('wp_ajax_pumr_college_check_unlock', array(__CLASS__, 'check_unlock'));
        add_action('wp_ajax_nopriv_pumr_college_check_unlock', array(__CLASS__, 'check_unlock'));

        add_action('wp_ajax_pumr_college_download_pdf', array(__CLASS__, 'download_pdf'));
        add_action('wp_ajax_nopriv_pumr_college_download_pdf', array(__CLASS__, 'download_pdf'));

        add_action('wp_ajax_pumr_college_get_full_report', array(__CLASS__, 'get_full_report'));
        add_action('wp_ajax_nopriv_pumr_college_get_full_report', array(__CLASS__, 'get_full_report'));

        add_action('wp_ajax_pumr_college_get_top_colleges', array(__CLASS__, 'get_top_colleges'));
        add_action('wp_ajax_nopriv_pumr_college_get_top_colleges', array(__CLASS__, 'get_top_colleges'));
    }

    private static function verify_nonce() {
        check_ajax_referer('pumr_college_frontend', 'nonce');
    }

    public static function search_colleges() {
        self::verify_nonce();

        $term = isset($_POST['term']) ? sanitize_text_field(wp_unslash($_POST['term'])) : '';
        if (strlen($term) < 2) {
            wp_send_json_success(array('results' => array()));
        }

        global $wpdb;
        $table = PUMR_College_DB::table_name();
        $like = '%' . $wpdb->esc_like($term) . '%';

        $exclude_like = '%deem%';
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id as university_id, university_name, slug, university_type, city, state FROM $table WHERE university_name LIKE %s AND (university_type IS NULL OR LOWER(university_type) NOT LIKE %s) ORDER BY university_name ASC LIMIT 10",
                $like,
                $exclude_like
            ),
            ARRAY_A
        );

        wp_send_json_success(array('results' => $rows));
    }

    public static function get_top_colleges() {
        self::verify_nonce();

        global $wpdb;
        $table = PUMR_College_DB::table_name();

        $exclude_like = '%deem%';
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id as university_id, university_name, slug, university_type, city, state, rank, admission_score FROM $table WHERE rank IS NOT NULL AND rank != 0 AND rank != '' AND (university_type IS NULL OR LOWER(university_type) NOT LIKE %s) ORDER BY CAST(rank AS UNSIGNED) ASC LIMIT 10",
                $exclude_like
            ),
            ARRAY_A
        );

        if (empty($rows)) {
            wp_send_json_success(array('results' => array()));
        }

        wp_send_json_success(array('results' => $rows));
    }

    public static function get_preview() {
        self::verify_nonce();

        $slug = isset($_POST['slug']) ? sanitize_title(wp_unslash($_POST['slug'])) : '';
        if ($slug === '') {
            wp_send_json_error(array('message' => 'Invalid college selection.'));
        }

        $row = self::get_college_by_slug($slug);
        if (empty($row)) {
            wp_send_json_error(array('message' => 'College not found.'));
        }

        self::store_selected_college($row);

        $html = PUMR_College_Frontend::render_preview_html($row);
        wp_send_json_success(array(
            'html' => $html,
            'name' => $row['university_name'],
            'slug' => $row['slug'],
            'university_id' => $row['id'],
        ));
    }

    public static function set_selected() {
        self::verify_nonce();

        $slug = isset($_POST['slug']) ? sanitize_title(wp_unslash($_POST['slug'])) : '';
        if ($slug === '') {
            wp_send_json_error(array('message' => 'Invalid college selection.'));
        }

        $row = self::get_college_by_slug($slug);
        if (empty($row)) {
            wp_send_json_error(array('message' => 'College not found.'));
        }

        self::store_selected_college($row);

        wp_send_json_success(array(
            'slug' => $row['slug'],
            'university_name' => $row['university_name'],
            'university_id' => $row['id'],
        ));
    }

    public static function validate_domain() {
        self::verify_nonce();

        $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
        $slug = isset($_POST['slug']) ? sanitize_title(wp_unslash($_POST['slug'])) : '';
        $university_name = isset($_POST['university_name']) ? sanitize_text_field(wp_unslash($_POST['university_name'])) : '';

        $token = PUMR_College_Frontend::get_session_token();
        if ($token === '') {
            wp_send_json_error(array('message' => 'Unable to verify session.'));
        }

        if ($slug === '') {
            $selected = get_transient('pumr_college_selected_' . $token);
            if (!empty($selected) && isset($selected['slug'])) {
                $slug = $selected['slug'];
            }
        }

        $row = null;
        if ($slug !== '') {
            $row = self::get_college_by_slug($slug);
        } elseif ($university_name !== '') {
            $row = self::get_college_by_name($university_name);
        }

        if (empty($row)) {
            wp_send_json_error(array('message' => 'College not found.'));
        }

        self::store_selected_college($row);

        $unlock = get_transient('pumr_college_unlock_' . $token);
        if (!empty($unlock) && isset($unlock['slug']) && $unlock['slug'] === $row['slug']) {
            $pdf_url = add_query_arg(
                array(
                    'action' => 'pumr_college_download_pdf',
                    'slug' => $row['slug'],
                    'university_id' => $row['id'],
                    'nonce' => wp_create_nonce('pumr_college_pdf'),
                ),
                admin_url('admin-ajax.php')
            );

            wp_send_json_success(array(
                'status' => 'success',
                'message' => '',
                'university_id' => $row['id'],
                'slug' => $row['slug'],
                'html' => PUMR_College_Frontend::render_full_report_html($row),
                'pdfUrl' => $pdf_url,
            ));
        }

        $message = 'Please submit the form using an email ID associated with your college domain.';
        $validation_key = 'pumr_college_validation_' . $token;

        if ($email === '') {
            set_transient($validation_key, array('status' => 'failed', 'message' => $message), 15 * MINUTE_IN_SECONDS);
            wp_send_json_success(array(
                'status' => 'error',
                'message' => $message,
                'university_id' => $row['id'],
                'slug' => $row['slug'],
            ));
        }

        $domains = PUMR_College_Frontend::extract_domains($row['website_url']);
        $valid = PUMR_College_Frontend::email_matches_domains($email, $domains);

        if (!$valid) {
            set_transient($validation_key, array('status' => 'failed', 'message' => $message), 15 * MINUTE_IN_SECONDS);
            wp_send_json_success(array(
                'status' => 'error',
                'message' => $message,
                'university_id' => $row['id'],
                'slug' => $row['slug'],
            ));
        }

        // Generate OTP and send via Brevo
        $otp = wp_rand(100000, 999999);
        $otp_key = 'pumr_college_otp_' . $token;
        set_transient($otp_key, array(
            'otp' => (string) $otp,
            'email' => $email,
            'slug' => $row['slug'],
            'created' => time(),
        ), 15 * MINUTE_IN_SECONDS);

        // Attempt to send OTP email using the shared CF7 class since logic is identical
        $sent = false;
        if (class_exists('PUMR_CF7')) {
            $sent = PUMR_CF7::send_otp_email($email, (string) $otp);
        }

        set_transient($validation_key, array('status' => 'pending_otp', 'message' => 'OTP sent to your email.'), 15 * MINUTE_IN_SECONDS);

        wp_send_json_success(array(
            'status' => $sent ? 'otp_sent' : 'otp_failed',
            'message' => $sent ? 'OTP sent to your email.' : 'Failed to send OTP. Please try again later.',
            'university_id' => $row['id'],
            'slug' => $row['slug'],
        ));
    }

    public static function verify_otp() {
        self::verify_nonce();

        $otp = isset($_POST['otp']) ? sanitize_text_field(wp_unslash($_POST['otp'])) : '';
        $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
        $slug = isset($_POST['slug']) ? sanitize_title(wp_unslash($_POST['slug'])) : '';

        $token = PUMR_College_Frontend::get_session_token();
        if ($token === '') {
            wp_send_json_error(array('message' => 'Unable to verify session.'));
        }

        $otp_key = 'pumr_college_otp_' . $token;
        $stored = get_transient($otp_key);
        if (empty($stored) || !isset($stored['otp'])) {
            wp_send_json_error(array('message' => 'OTP expired or not found.'));
        }

        if ($otp === '' || $email === '') {
            wp_send_json_error(array('message' => 'Invalid request.'));
        }

        if ($stored['otp'] !== $otp || strtolower($stored['email']) !== strtolower($email)) {
            wp_send_json_error(array('message' => 'Invalid OTP.'));
        }

        // OTP valid — set unlock transient
        $row = self::get_college_by_slug($slug);
        if (empty($row)) {
            wp_send_json_error(array('message' => 'College not found.'));
        }

        set_transient(
            'pumr_college_unlock_' . $token,
            array(
                'slug' => $row['slug'],
                'university_id' => $row['id'],
                'university_name' => $row['university_name'],
                'validated_at' => current_time('mysql'),
            ),
            DAY_IN_SECONDS
        );

        // clear OTP
        delete_transient($otp_key);

        $pdf_url = add_query_arg(
            array(
                'action' => 'pumr_college_download_pdf',
                'slug' => $row['slug'],
                'university_id' => $row['id'],
                'nonce' => wp_create_nonce('pumr_college_pdf'),
            ),
            admin_url('admin-ajax.php')
        );

        wp_send_json_success(array(
            'status' => 'success',
            'message' => '',
            'university_id' => $row['id'],
            'slug' => $row['slug'],
            'html' => PUMR_College_Frontend::render_full_report_html($row),
            'pdfUrl' => $pdf_url,
        ));
    }

    public static function get_full_report() {
        self::verify_nonce();

        $university_id = isset($_POST['university_id']) ? absint(wp_unslash($_POST['university_id'])) : 0;
        $slug = isset($_POST['slug']) ? sanitize_title(wp_unslash($_POST['slug'])) : '';

        $token = PUMR_College_Frontend::get_session_token();
        if ($token === '') {
            wp_send_json_error(array('message' => 'Unable to verify session.'));
        }

        $unlock = get_transient('pumr_college_unlock_' . $token);
        if (empty($unlock)) {
            wp_send_json_error(array('message' => 'Access denied.'));
        }

        if ($university_id) {
            if (!isset($unlock['university_id']) || (int) $unlock['university_id'] !== $university_id) {
                wp_send_json_error(array('message' => 'Access denied.'));
            }
        } elseif ($slug !== '') {
            if (!isset($unlock['slug']) || $unlock['slug'] !== $slug) {
                wp_send_json_error(array('message' => 'Access denied.'));
            }
        } else {
            wp_send_json_error(array('message' => 'Invalid college selection.'));
        }

        $row = $university_id ? self::get_college_by_id($university_id) : self::get_college_by_slug($slug);
        if (empty($row)) {
            wp_send_json_error(array('message' => 'College not found.'));
        }

        $pdf_url = add_query_arg(
            array(
                'action' => 'pumr_college_download_pdf',
                'slug' => $row['slug'],
                'university_id' => $row['id'],
                'nonce' => wp_create_nonce('pumr_college_pdf'),
            ),
            admin_url('admin-ajax.php')
        );

        wp_send_json_success(array(
            'status' => 'unlocked',
            'html' => PUMR_College_Frontend::render_full_report_html($row),
            'pdfUrl' => $pdf_url,
            'university_id' => $row['id'],
        ));
    }

    public static function check_unlock() {
        self::verify_nonce();

        $slug = isset($_POST['slug']) ? sanitize_title(wp_unslash($_POST['slug'])) : '';
        $token = PUMR_College_Frontend::get_session_token();
        if ($token === '') {
            wp_send_json_error(array('message' => 'Unable to verify session.'));
        }

        if ($slug === '') {
            $selected = get_transient('pumr_college_selected_' . $token);
            if (!empty($selected) && isset($selected['slug'])) {
                $slug = $selected['slug'];
            }
        }

        if ($slug === '') {
            wp_send_json_error(array('message' => 'Invalid college selection.'));
        }

        $unlock = get_transient('pumr_college_unlock_' . $token);
        $validation = get_transient('pumr_college_validation_' . $token);

        if (!empty($unlock) && isset($unlock['slug']) && $unlock['slug'] === $slug) {
            $row = self::get_college_by_slug($slug);
            if (empty($row)) {
                wp_send_json_error(array('message' => 'College not found.'));
            }
            $pdf_url = add_query_arg(
                array(
                    'action' => 'pumr_college_download_pdf',
                    'slug' => $slug,
                    'university_id' => $row['id'],
                    'nonce' => wp_create_nonce('pumr_college_pdf'),
                ),
                admin_url('admin-ajax.php')
            );

            wp_send_json_success(array(
                'status' => 'unlocked',
                'html' => PUMR_College_Frontend::render_full_report_html($row),
                'pdfUrl' => $pdf_url,
                'university_id' => $row['id'],
            ));
        }

        $message = '';
        if (!empty($validation) && isset($validation['status']) && $validation['status'] === 'failed') {
            $message = isset($validation['message']) ? $validation['message'] : '';
        }

        wp_send_json_success(array(
            'status' => 'locked',
            'message' => $message,
            'university_id' => !empty($unlock['university_id']) ? $unlock['university_id'] : '',
        ));
    }

    public static function download_pdf() {
        $nonce = isset($_GET['nonce']) ? sanitize_text_field(wp_unslash($_GET['nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'pumr_college_pdf')) {
            wp_die('Invalid request.');
        }

        $slug = isset($_GET['slug']) ? sanitize_title(wp_unslash($_GET['slug'])) : '';
        $university_id = isset($_GET['university_id']) ? absint($_GET['university_id']) : 0;

        $token = PUMR_College_Frontend::get_session_token();
        if ($token === '') {
            wp_die('Session not available.');
        }

        $unlock = get_transient('pumr_college_unlock_' . $token);
        $unlock_slug = !empty($unlock['slug']) ? $unlock['slug'] : '';
        $unlock_id = !empty($unlock['university_id']) ? (int) $unlock['university_id'] : 0;

        if ($university_id) {
            if ($unlock_id !== $university_id) {
                wp_die('Access denied.');
            }
        } elseif ($slug !== '') {
            if ($unlock_slug !== $slug) {
                wp_die('Access denied.');
            }
        } else {
            wp_die('Access denied.');
        }

        if ($university_id) {
            $row = self::get_college_by_id($university_id);
        } else {
            $row = self::get_college_by_slug($slug);
        }
        if (empty($row)) {
            wp_die('College not found.');
        }

        if (class_exists('PUMR_PDF')) {
            PUMR_PDF::output_pdf($row);
        } else {
            wp_die('PDF generation not available.');
        }
    }

    private static function get_college_by_slug($slug) {
        global $wpdb;
        $table = PUMR_College_DB::table_name();
        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table WHERE slug = %s", $slug),
            ARRAY_A
        );
    }

    private static function get_college_by_id($id) {
        global $wpdb;
        $table = PUMR_College_DB::table_name();
        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id),
            ARRAY_A
        );
    }

    private static function get_college_by_name($name) {
        global $wpdb;
        $table = PUMR_College_DB::table_name();
        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table WHERE university_name = %s", $name),
            ARRAY_A
        );
    }

    private static function store_selected_college($row) {
        $token = PUMR_College_Frontend::get_session_token();
        if ($token === '') {
            return;
        }

        set_transient(
            'pumr_college_selected_' . $token,
            array(
                'slug' => $row['slug'],
                'university_name' => $row['university_name'],
                'university_id' => $row['id'],
                'updated_at' => current_time('mysql'),
            ),
            DAY_IN_SECONDS
        );
    }
}
