<?php
/**
 * Plugin Name: Prompt Optimizer
 * Plugin URI: https://example.com/prompt-optimizer
 * Description: A plugin that helps users optimize their prompts based on OpenAI's prompt engineering guidelines.
 * Version: 1.3.0
 * Author: Your Name
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: prompt-optimizer
 * Domain Path: /languages
 *
 * @package PromptOptimizer
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants
define( 'PROMPT_OPTIMIZER_VERSION', '1.3.0' );
define( 'PROMPT_OPTIMIZER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PROMPT_OPTIMIZER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Main Plugin Class
 */
class Prompt_Optimizer {

    // Brevo API configuration
    private $brevo_api_key = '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';
    private $brevo_sender_email = 'notifications@app.thrivemattic.com';
    private $brevo_recipient_email = 'hello@thrivemattic.com';

    /**
     * Constructor
     */
    public function __construct() {
        // Initialize the plugin
        add_action( 'init', array( $this, 'init' ) );

        // Add menu item
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );

        // Register scripts and styles
        add_action( 'admin_enqueue_scripts', array( $this, 'register_assets' ) );

        // AJAX actions
        add_action( 'wp_ajax_analyze_prompt', array( $this, 'handle_prompt_analysis' ) );
        add_action( 'wp_ajax_nopriv_analyze_prompt', array( $this, 'handle_prompt_analysis' ) );

        // Add activation hook
        register_activation_hook(__FILE__, array($this, 'activate_plugin'));

        // Add settings
        add_action('admin_init', array($this, 'register_settings'));

        // Add shortcode
        add_shortcode('prompt_optimizer', array($this, 'render_shortcode'));

        // Hook into CF7 form submission to send lead to Brevo
        // Using wpcf7_submit (fires after submission regardless of mail status)
        add_action('wpcf7_submit', array($this, 'handle_cf7_submission'), 10, 2);
    }

    /**
     * Initialize the plugin
     */
    public function init() {
        load_plugin_textdomain( 'prompt-optimizer', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

        // Register assets on init so they're available everywhere
        $this->register_assets();
    }

    /**
     * Add admin menu item
     */
    public function add_admin_menu() {
        // Main menu item
        add_menu_page(
            __('Prompt Optimizer', 'prompt-optimizer'),
            __('Prompt Optimizer', 'prompt-optimizer'),
            'manage_options',
            'prompt-optimizer',
            array($this, 'render_admin_page'),
            'dashicons-edit'
        );

        // Settings submenu
        add_submenu_page(
            'prompt-optimizer',
            __('Settings', 'prompt-optimizer'),
            __('Settings', 'prompt-optimizer'),
            'manage_options',
            'prompt-optimizer-settings',
            array($this, 'render_settings_page')
        );
    }

    /**
     * Register scripts and styles
     */
    public function register_assets() {
        wp_register_style(
            'prompt-optimizer-style',
            PROMPT_OPTIMIZER_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            PROMPT_OPTIMIZER_VERSION
        );

        wp_register_script(
            'prompt-optimizer-script',
            PROMPT_OPTIMIZER_PLUGIN_URL . 'assets/js/admin.js',
            array( 'jquery' ),
            PROMPT_OPTIMIZER_VERSION,
            true
        );

        // Add localization for JavaScript
        wp_localize_script(
            'prompt-optimizer-script',
            'promptOptimizerData',
            array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce' => wp_create_nonce( 'prompt_optimizer_nonce' ),
                'strings' => array(
                    'error' => __( 'An error occurred. Please try again.', 'prompt-optimizer' ),
                    'empty' => __( 'Please enter a prompt to analyze.', 'prompt-optimizer' ),
                )
            )
        );
    }

    /**
     * Render admin page
     */
    public function render_admin_page() {
        wp_enqueue_style( 'prompt-optimizer-style' );
        wp_enqueue_script( 'prompt-optimizer-script' );

        include PROMPT_OPTIMIZER_PLUGIN_DIR . 'templates/admin-page.php';
    }

    /**
     * Plugin activation
     */
    public function activate_plugin() {
        global $wpdb;

        $table_name = $wpdb->prefix . 'prompt_history';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            prompt text NOT NULL,
            analysis longtext NOT NULL,
            score int(11) NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY user_id (user_id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * Save prompt history
     */
    private function save_prompt_history($prompt, $analysis) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'prompt_history';

        // Calculate average score
        $total_score = 0;
        $count = 0;
        foreach ($analysis['results'] as $result) {
            $total_score += $result['score'];
            $count++;
        }
        $average_score = round($total_score / $count);

        $wpdb->insert(
            $table_name,
            array(
                'user_id' => get_current_user_id(),
                'prompt' => $prompt,
                'analysis' => wp_json_encode($analysis),
                'score' => $average_score
            ),
            array('%d', '%s', '%s', '%d')
        );

        return $wpdb->insert_id;
    }

    /**
     * Handle prompt analysis AJAX request
     */
    public function handle_prompt_analysis() {
        // Check nonce
        if ( ! check_ajax_referer( 'prompt_optimizer_nonce', 'nonce', false ) ) {
            wp_send_json_error( array(
                'message' => __( 'Security check failed.', 'prompt-optimizer' )
            ) );
        }

        // Get and sanitize the prompt
        $prompt = isset( $_POST['prompt'] ) ? sanitize_textarea_field( $_POST['prompt'] ) : '';

        if ( empty( $prompt ) ) {
            wp_send_json_error( array(
                'message' => __( 'No prompt provided.', 'prompt-optimizer' )
            ) );
        }

        // Analyze the prompt
        $analysis = $this->analyze_prompt( $prompt );

        // Save to history
        $history_id = $this->save_prompt_history($prompt, $analysis);

        $analysis['history_id'] = $history_id;

        wp_send_json_success( $analysis );
    }

    /**
     * Analyze prompt
     *
     * @param string $prompt The prompt to analyze
     * @return array Analysis results
     */
    private function analyze_prompt($prompt) {
        require_once PROMPT_OPTIMIZER_PLUGIN_DIR . 'includes/class-prompt-analyzer.php';

        $analyzer = new Prompt_Analyzer();

        // Analyze prompt across 5 different categories
        $results = array(
            'clarity' => $analyzer->analyze_clarity($prompt),
            'specificity' => $analyzer->analyze_specificity($prompt),
            'context' => $analyzer->analyze_context($prompt),
            'length' => $analyzer->analyze_length($prompt),
            'structure' => $analyzer->analyze_structure($prompt)
        );

        return array(
            'message' => __('Analysis completed successfully.', 'prompt-optimizer'),
            'results' => $results
        );
    }

    /**
     * Get CSS class based on score (public for template access)
     *
     * @param int $score The score to evaluate
     * @return string The CSS class name
     */
    public function get_score_class($score) {
        if ($score >= 8) {
            return 'good';
        } elseif ($score >= 5) {
            return 'warning';
        }
        return 'poor';
    }

    /**
     * Register plugin settings
     */
    public function register_settings() {
        // Existing settings
        register_setting('prompt_optimizer_settings', 'prompt_optimizer_openai_key');

        // New settings
        register_setting('prompt_optimizer_settings', 'prompt_optimizer_enable_ai');
        register_setting('prompt_optimizer_settings', 'prompt_optimizer_ai_model');

        add_settings_section(
            'prompt_optimizer_api_settings',
            __('API Settings', 'prompt-optimizer'),
            array($this, 'render_settings_section'),
            'prompt_optimizer'
        );
    }

    /**
     * Render settings section
     */
    public function render_settings_section() {
        echo '<p>' . __('Configure your API settings for the Prompt Optimizer.', 'prompt-optimizer') . '</p>';
    }

    /**
     * Render API key field
     */
    public function render_api_key_field() {
        $api_key = get_option('prompt_optimizer_openai_key');
        echo '<input type="password" name="prompt_optimizer_openai_key" value="' . esc_attr($api_key) . '" class="regular-text">';
    }

    /**
     * Handle CF7 form submission - send lead to Brevo
     */
    public function handle_cf7_submission($contact_form, $result) {
        // Only process the Prompt Optimizer form (ID 4436)
        if ($contact_form->id() != 4436) {
            return;
        }

        // Only process on successful submission statuses
        $status = isset($result['status']) ? $result['status'] : '';
        if (!in_array($status, array('mail_sent', 'mail_failed'), true)) {
            return;
        }

        $submission = WPCF7_Submission::get_instance();
        if (!$submission) {
            error_log('Prompt Optimizer: CF7 submission instance not found');
            return;
        }

        $posted_data = $submission->get_posted_data();

        $name = isset($posted_data['your-name']) ? sanitize_text_field($posted_data['your-name']) : '';
        $email = isset($posted_data['your-email']) ? sanitize_email($posted_data['your-email']) : '';
        $tool_name = isset($posted_data['tool_name']) ? sanitize_text_field($posted_data['tool_name']) : 'Prompt Optimizer';

        if (empty($email)) {
            error_log('Prompt Optimizer: Empty email in CF7 submission');
            return;
        }

        error_log('Prompt Optimizer: Processing lead - ' . $email . ' for tool: ' . $tool_name);

        // Send lead to Brevo
        $this->send_to_brevo($name, $email, $tool_name);

        // Send notification email via Brevo
        $this->send_brevo_notification_email($name, $email, $tool_name);
    }

    /**
     * Send contact to Brevo (create or update)
     */
    private function send_to_brevo($name, $email, $tool_name) {
        $response = wp_remote_post('https://api.brevo.com/v3/contacts', array(
            'headers' => array(
                'api-key' => $this->brevo_api_key,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ),
            'body' => wp_json_encode(array(
                'email' => $email,
                'attributes' => array(
                    'NAME' => $name,
                    'TOOL' => $tool_name,
                ),
                'listIds' => array(22),
                'updateEnabled' => true,
            )),
            'timeout' => 15,
        ));

        if (is_wp_error($response)) {
            error_log('Prompt Optimizer Brevo Contact Error: ' . $response->get_error_message());
        } else {
            $code = wp_remote_retrieve_response_code($response);
            if ($code !== 201 && $code !== 204) {
                error_log('Prompt Optimizer Brevo Contact Error: HTTP ' . $code . ' - ' . wp_remote_retrieve_body($response));
            }
        }
    }

    /**
     * Send notification email via Brevo transactional email
     */
    private function send_brevo_notification_email($name, $email, $tool_name) {
        $response = wp_remote_post('https://api.brevo.com/v3/smtp/email', array(
            'headers' => array(
                'api-key' => $this->brevo_api_key,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ),
            'body' => wp_json_encode(array(
                'sender' => array(
                    'name' => 'Thrivemattic',
                    'email' => $this->brevo_sender_email,
                ),
                'to' => array(
                    array(
                        'email' => $this->brevo_recipient_email,
                        'name' => 'Thrivemattic',
                    ),
                ),
                'subject' => 'New Lead: ' . $tool_name,
                'htmlContent' => sprintf(
                    '<html><body><h2>New Lead from %s</h2><p><strong>Name:</strong> %s</p><p><strong>Email:</strong> %s</p><p><strong>Tool:</strong> %s</p></body></html>',
                    esc_html($tool_name),
                    esc_html($name),
                    esc_html($email),
                    esc_html($tool_name)
                ),
            )),
            'timeout' => 15,
        ));

        if (is_wp_error($response)) {
            error_log('Prompt Optimizer Brevo Email Error: ' . $response->get_error_message());
        } else {
            $code = wp_remote_retrieve_response_code($response);
            if ($code !== 201) {
                error_log('Prompt Optimizer Brevo Email Error: HTTP ' . $code . ' - ' . wp_remote_retrieve_body($response));
            }
        }
    }

    /**
     * Render shortcode
     *
     * @return string Shortcode output
     */
    public function render_shortcode($atts) {
        // Enqueue required assets
        wp_enqueue_style('prompt-optimizer-style');
        wp_enqueue_script('prompt-optimizer-script');

        // Add the localized script data for AJAX
        wp_localize_script('prompt-optimizer-script', 'promptOptimizerData', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('prompt_optimizer_nonce'),
            'strings' => array(
                'empty' => __('Please enter a prompt to analyze.', 'prompt-optimizer'),
                'error' => __('An error occurred. Please try again.', 'prompt-optimizer'),
            )
        ));

        // Start output buffering
        ob_start();

        // Include the template
        echo '<div class="prompt-optimizer-container">';
        include PROMPT_OPTIMIZER_PLUGIN_DIR . 'templates/shortcode.php';
        echo '</div>';

        // Return the buffered content
        return ob_get_clean();
    }

    /**
     * Render settings page
     */
    public function render_settings_page() {
        include PROMPT_OPTIMIZER_PLUGIN_DIR . 'templates/settings-page.php';
    }
}

// Initialize the plugin
global $prompt_optimizer;
$prompt_optimizer = new Prompt_Optimizer();
