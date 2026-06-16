<?php
/**
 * Main plugin class
 *
 * @package WPClaudeAssistant
 */

namespace WPClaudeAssistant;

/**
 * Main plugin class
 */
class Plugin {

    /**
     * Plugin instance.
     *
     * @var Plugin
     */
    private static $instance = null;

    /**
     * Settings instance.
     *
     * @var Admin\Settings
     */
    private $settings;

    /**
     * Claude API instance.
     *
     * @var Api\Claude
     */
    private $claude;

    /**
     * Shortcode instance.
     *
     * @var Frontend\Shortcode
     */
    private $shortcode;

    /**
     * Get plugin instance.
     *
     * @return Plugin
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor.
     */
    private function __construct() {
        $this->init_components();
        $this->init_hooks();
    }

    /**
     * Initialize plugin components
     */
    private function init_components() {
        // Initialize settings
        $this->settings = new Admin\Settings();
        $this->settings->init();

        // Initialize Claude API
        $this->claude = new Api\Claude();

        // Initialize shortcode
        $this->shortcode = new Frontend\Shortcode( $this );
        $this->shortcode->register();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Initialize admin
        if ( is_admin() ) {
            // Remove this line since Settings class handles it
            // add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
            // Remove this line since Settings class handles it
            // add_action( 'admin_init', array( $this, 'register_settings' ) );
        }

        // Initialize frontend
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

        // Add AJAX handlers
        add_action( 'wp_ajax_wp_claude_assistant_message', array( $this, 'handle_message' ) );
        add_action( 'wp_ajax_nopriv_wp_claude_assistant_message', array( $this, 'handle_message' ) );
        add_action( 'wp_ajax_wp_claude_assistant_reset', array( $this, 'handle_reset' ) );
        add_action( 'wp_ajax_nopriv_wp_claude_assistant_reset', array( $this, 'handle_reset' ) );

        // Add verification handler
        add_action('wp_ajax_wp_claude_assistant_verify', array($this, 'handle_verification'));
        add_action('wp_ajax_nopriv_wp_claude_assistant_verify', array($this, 'handle_verification'));

        // Add history handler
        add_action('wp_ajax_wp_claude_assistant_get_history', array($this, 'handle_get_history'));
        add_action('wp_ajax_nopriv_wp_claude_assistant_get_history', array($this, 'handle_get_history'));

        // Add session check handler
        add_action('wp_ajax_wp_claude_assistant_check_session', array($this, 'handle_check_session'));
        add_action('wp_ajax_nopriv_wp_claude_assistant_check_session', array($this, 'handle_check_session'));
    }

    /**
     * Plugin activation
     */
    public static function activate() {
        // Create default options
        $default_options = array(
            'api_key' => '',
            'usage_limit' => 50,
            'session_timeout' => 3600,
        );
        
        add_option( 'wp_claude_assistant_options', $default_options );
        
        // Create necessary database tables if needed
        self::create_tables();
    }

    /**
     * Plugin deactivation
     */
    public static function deactivate() {
        // Cleanup if needed
    }

    /**
     * Create necessary database tables
     */
    private static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Add table creation queries if needed
    }

    /**
     * Get Claude API instance
     *
     * @return Api\Claude
     */
    public function get_claude() {
        return $this->claude;
    }

    /**
     * Enqueue frontend assets
     */
    public function enqueue_scripts() {
        wp_register_style(
            'wp-claude-assistant',
            WP_CLAUDE_ASSISTANT_URL . 'assets/css/frontend.css',
            array(),
            WP_CLAUDE_ASSISTANT_VERSION
        );

        // Add Prism CSS
        wp_register_style(
            'wp-claude-prism',
            WP_CLAUDE_ASSISTANT_URL . 'assets/css/prism.css',
            array(),
            WP_CLAUDE_ASSISTANT_VERSION
        );

        wp_register_script(
            'wp-claude-prism',
            WP_CLAUDE_ASSISTANT_URL . 'assets/js/prism.js',
            array(),
            WP_CLAUDE_ASSISTANT_VERSION,
            true
        );

        wp_register_script(
            'wp-claude-assistant',
            WP_CLAUDE_ASSISTANT_URL . 'assets/js/frontend.js',
            array('jquery', 'wp-claude-prism'),
            WP_CLAUDE_ASSISTANT_VERSION,
            true
        );

        wp_localize_script(
            'wp-claude-assistant',
            'wpClaudeAssistant',
            array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'wp-claude-assistant' ),
                'i18n'    => array(
                    'error'   => __( 'Error:', 'wp-claude-assistant' ),
                    'sending' => __( 'Sending...', 'wp-claude-assistant' ),
                    'invalidFileType' => __( 'Invalid file type. Please upload a supported file.', 'wp-claude-assistant' ),
                    'fileTooLarge' => __( 'File too large. Maximum size is 5MB.', 'wp-claude-assistant' ),
                ),
            )
        );
    }

    /**
     * Handle chat message AJAX request
     */
    public function handle_message() {
        check_ajax_referer('wp-claude-assistant', 'nonce');

        $message = sanitize_textarea_field($_POST['message'] ?? '');
        if (empty($message)) {
            wp_send_json_error(array(
                'message' => __('Message cannot be empty', 'wp-claude-assistant'),
            ));
        }

        $response = $this->claude->send_message($message);
        
        if (is_wp_error($response)) {
            Admin\Stats::log_activity('message_error', $response->get_error_message());
            wp_send_json_error(array(
                'message' => $response->get_error_message(),
            ));
        }

        if (!isset($response['content'])) {
            Admin\Stats::log_activity('message_error', 'Invalid response format');
            wp_send_json_error(array(
                'message' => __('Invalid response format', 'wp-claude-assistant'),
            ));
        }

        // Store messages in session
        $session = $this->shortcode->get_session();
        $session->add_message('user', $message);  // Store user message
        $session->add_message('assistant', $response['content']);  // Store AI response

        // Track usage
        Admin\Stats::track_usage($response['usage']['total_tokens'] ?? 0);
        Admin\Stats::log_activity('message_sent', substr($message, 0, 100) . '...');

        wp_send_json_success(array(
            'message' => $response['content'],
        ));
    }

    /**
     * Handle chat reset AJAX request
     */
    public function handle_reset() {
        check_ajax_referer( 'wp-claude-assistant', 'nonce' );
        
        $this->shortcode->get_session()->clear_history();
        
        wp_send_json_success();
    }

    /**
     * Handle user verification AJAX request
     */
    public function handle_verification() {
        check_ajax_referer('wp-claude-assistant', 'nonce');

        $name = sanitize_text_field($_POST['name'] ?? '');
        $email = sanitize_email($_POST['email'] ?? '');

        if (empty($name) || empty($email)) {
            wp_send_json_error(array(
                'message' => __('Name and email are required', 'wp-claude-assistant')
            ));
        }

        // Validate email domain
        if (!preg_match('/@dreamnotion\.com$/', $email)) {
            wp_send_json_error(array(
                'message' => __('Please use your @dreamnotion.com email address', 'wp-claude-assistant')
            ));
        }

        // Store user data in session using the getter method
        $this->shortcode->get_session()->set_user_data($name, $email);

        wp_send_json_success();
    }

    /**
     * Handle get chat history AJAX request
     */
    public function handle_get_history() {
        check_ajax_referer('wp-claude-assistant', 'nonce');

        $session = $this->shortcode->get_session();
        
        // Check if user is verified
        if (!$session->is_user_verified()) {
            wp_send_json_error(array(
                'message' => __('User not verified', 'wp-claude-assistant')
            ));
        }

        // Get chat history
        $history = $session->get_chat_history();

        wp_send_json_success(array(
            'history' => $history
        ));
    }

    /**
     * Handle session check AJAX request
     */
    public function handle_check_session() {
        check_ajax_referer('wp-claude-assistant', 'nonce');

        $session = $this->shortcode->get_session();
        
        if ($session->is_user_verified()) {
            wp_send_json_success(array(
                'user' => $session->get_user_data()
            ));
        } else {
            wp_send_json_error(array(
                'message' => __('Session not verified', 'wp-claude-assistant')
            ));
        }
    }
} 