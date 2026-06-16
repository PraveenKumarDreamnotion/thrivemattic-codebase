<?php

if (!defined('ABSPATH')) {
    exit;
}

class PUMR_Admin {
    private $capability = 'manage_options';

    public static function init() {
        if (is_admin()) {
            new self();
        }
    }

    public function __construct() {
        add_action('admin_menu', array($this, 'register_menus'));
        add_action('admin_post_pumr_import', array($this, 'handle_import'));
        add_action('admin_post_pumr_export', array($this, 'handle_export'));
    }

    public function register_menus() {
        $top_slug = 'pumr-dashboard';
        add_menu_page(
            'University Research',
            'University Research',
            $this->capability,
            $top_slug,
            array($this, 'render_dashboard'),
            'dashicons-welcome-learn-more',
            26
        );

        add_submenu_page(
            $top_slug,
            'Dashboard',
            'Dashboard',
            $this->capability,
            $top_slug,
            array($this, 'render_dashboard')
        );

        add_submenu_page(
            $top_slug,
            'Import / Export Universities',
            'Import / Export Universities',
            $this->capability,
            'pumr-import-export',
            array($this, 'render_import_export')
        );
    }

    public function render_dashboard() {
        if (!current_user_can($this->capability)) {
            wp_die(esc_html__('You do not have permission to access this page.', 'pumr'));
        }

        $total = PUMR_DB::get_total_universities();
        $type_counts = PUMR_DB::get_university_type_counts();
        $last_import = PUMR_DB::get_last_import_time();

        include PUMR_PLUGIN_DIR . 'admin/views/dashboard.php';
    }

    public function render_import_export() {
        if (!current_user_can($this->capability)) {
            wp_die(esc_html__('You do not have permission to access this page.', 'pumr'));
        }

        $notice = get_transient('pumr_import_notice');
        if ($notice) {
            delete_transient('pumr_import_notice');
        }

        include PUMR_PLUGIN_DIR . 'admin/views/import-export.php';
    }

    public function handle_import() {
        if (!current_user_can($this->capability)) {
            wp_die(esc_html__('You do not have permission to access this page.', 'pumr'));
        }

        check_admin_referer('pumr_import');

        if (empty($_FILES['pumr_csv']['tmp_name'])) {
            $this->set_notice(array(
                'status' => 'error',
                'message' => 'No CSV file uploaded.',
                'errors' => array(),
            ));
            $this->redirect_to_import_page();
        }

        $file = $_FILES['pumr_csv'];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if ($extension !== 'csv') {
            $this->set_notice(array(
                'status' => 'error',
                'message' => 'Uploaded file must be a CSV.',
                'errors' => array(),
            ));
            $this->redirect_to_import_page();
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            $this->set_notice(array(
                'status' => 'error',
                'message' => 'CSV upload failed.',
                'errors' => array(),
            ));
            $this->redirect_to_import_page();
        }

        $result = PUMR_CSV::import_file($file['tmp_name']);
        $this->set_notice($result);
        $this->redirect_to_import_page();
    }

    public function handle_export() {
        if (!current_user_can($this->capability)) {
            wp_die(esc_html__('You do not have permission to access this page.', 'pumr'));
        }

        check_admin_referer('pumr_export');
        PUMR_CSV::export_all();
    }

    private function set_notice($data) {
        set_transient('pumr_import_notice', $data, 60);
    }

    private function redirect_to_import_page() {
        wp_safe_redirect(admin_url('admin.php?page=pumr-import-export'));
        exit;
    }
}

