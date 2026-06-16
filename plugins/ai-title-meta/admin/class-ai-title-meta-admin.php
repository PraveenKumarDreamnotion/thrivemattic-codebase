<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and hooks for the admin area.
 * This includes the settings page, API key management, and admin-specific styles and scripts.
 *
 * @link       http://example.com
 * @since      1.0.0
 *
 * @package    AI_Title_Meta
 * @subpackage AI_Title_Meta/admin
 */

// Add this at the top of the file, after the opening PHP tag
include_once(ABSPATH . 'wp-admin/includes/plugin.php');

class AI_Title_Meta_Admin {

    /**
     * The ID of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string    $plugin_name    The ID of this plugin.
     */
    private $plugin_name;

    /**
     * The version of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string    $version    The current version of this plugin.
     */
    private $version;

    /**
     * Initialize the class and set its properties.
     *
     * @since    1.0.0
     * @param    string    $plugin_name    The name of this plugin.
     * @param    string    $version        The version of this plugin.
     */
    public function __construct( $plugin_name, $version ) {

        $this->plugin_name = $plugin_name;
        $this->version = $version;

        // Register settings
        add_action('admin_init', array($this, 'register_settings'));

        // Add meta box
        add_action('add_meta_boxes', array($this, 'add_meta_box'));
        
        // Save meta box data
        add_action('save_post', array($this, 'save_meta_box_data'));

        // AJAX handler for generating titles and descriptions
        add_action('wp_ajax_generate_ai_title_meta', array($this, 'generate_ai_title_meta'));

        // AJAX handler for verifying OpenAI API key
        add_action('wp_ajax_verify_openai_api_key', array($this, 'verify_openai_api_key'));

        // Add these lines to the constructor or wherever you're adding your AJAX actions
        add_action('wp_ajax_store_selected_title', array($this, 'store_selected_title'));
        add_action('wp_ajax_store_selected_description', array($this, 'store_selected_description'));

        // AJAX handler for saving generated content
        add_action('wp_ajax_save_ai_generated_content', array($this, 'save_ai_generated_content'));

        // Add AJAX handler for status updates
        add_action('wp_ajax_update_ai_content_status', array($this, 'update_ai_content_status'));

        // Handle CSV export
        add_action('wp_ajax_handle_csv_export', array($this, 'handle_csv_export'));
    }

    /**
     * Register the stylesheets for the admin area.
     *
     * @since    1.0.0
     */
    public function enqueue_styles() {
        wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/ai-title-meta-admin.css', array(), $this->version, 'all' );
        wp_enqueue_style(
            $this->plugin_name . '-structure',
            plugin_dir_url(__FILE__) . 'css/ai-title-meta-structure.css',
            array(),
            $this->version,
            'all'
        );
    }

    /**
     * Register the JavaScript for the admin area.
     *
     * @since    1.0.0
     */
    public function enqueue_scripts() {
        $screen = get_current_screen();
        
        // Always load the main admin script
        wp_enqueue_script(
            $this->plugin_name, 
            plugin_dir_url(__FILE__) . 'js/ai-title-meta-admin.js', 
            array('jquery'), 
            $this->version, 
            false
        );

        // Only load structure script on the structure page
        if ($screen && $screen->id === 'ai-title-meta_page_' . $this->plugin_name . '-structure') {
            wp_enqueue_script(
                $this->plugin_name . '-structure',
                plugin_dir_url(__FILE__) . 'js/ai-title-meta-structure.js',
                array('jquery'),
                $this->version,
                false
            );
        }

        wp_localize_script($this->plugin_name, 'ai_title_meta_ajax', array(
            'nonce' => wp_create_nonce('ai_title_meta_nonce')
        ));
    }

    /**
     * Add a menu item for the plugin in the WordPress admin sidebar
     *
     * @since  1.0.0
     */
    public function add_plugin_admin_menu() {
        // Main menu item
        add_menu_page(
            __('AI Title Meta Settings', 'ai-title-meta'),
            __('AI Title Meta', 'ai-title-meta'),
            'manage_options',
            $this->plugin_name,
            array($this, 'display_plugin_setup_page'),
            'dashicons-admin-generic',
            65
        );

        // Approval submenu
        add_submenu_page(
            $this->plugin_name,
            __('AI Content Approval', 'ai-title-meta'),
            __('Approval', 'ai-title-meta'),
            'manage_options',
            $this->plugin_name . '-approval',
            array($this, 'display_approval_page')
        );

        // API Key submenu
        add_submenu_page(
            $this->plugin_name,
            __('API Key', 'ai-title-meta'),
            __('API Key', 'ai-title-meta'),
            'manage_options',
            $this->plugin_name . '-api-key',
            array($this, 'display_api_key_page')
        );

        // AI Rules submenu
        add_submenu_page(
            $this->plugin_name,
            __('AI Rules', 'ai-title-meta'),
            __('AI Rules', 'ai-title-meta'),
            'manage_options',
            $this->plugin_name . '-rules',
            array($this, 'display_ai_rules_page')
        );

        // Display submenu
        add_submenu_page(
            $this->plugin_name,
            __('Display Settings', 'ai-title-meta'),
            __('Display', 'ai-title-meta'),
            'manage_options',
            $this->plugin_name . '-display',
            array($this, 'display_display_settings_page')
        );

        // Title & Meta Structure submenu - Fix parent slug here
        add_submenu_page(
            $this->plugin_name,
            __('Title & Meta Structure', 'ai-title-meta'),
            __('Title & Meta Structure', 'ai-title-meta'),
            'manage_options',
            $this->plugin_name . '-structure',
            array($this, 'display_structure_page')
        );
    }

    /**
     * Add settings action link to the plugins page.
     *
     * @since    1.0.0
     * @param    array    $links    The existing plugin action links.
     * @return   array              The modified plugin action links.
     */
    public function add_action_links( $links ) {
        $settings_link = array(
            '<a href="' . admin_url( 'options-general.php?page=' . $this->plugin_name ) . '">' . __( 'Settings', 'ai-title-meta' ) . '</a>',
        );
        return array_merge( $settings_link, $links );
    }

    /**
     * Render the settings page for this plugin.
     *
     * @since 1.0.0
     */
    public function display_plugin_setup_page() {
        include_once( 'partials/ai-title-meta-admin-display.php' );
        echo $this->get_plugin_footer_info();
    }

    /**
     * Render the AI Rules page for this plugin.
     *
     * @since 1.0.0
     */
    public function display_ai_rules_page() {
        include_once 'partials/ai-title-meta-admin-rules-display.php';
        echo $this->get_plugin_footer_info();
    }

    /**
     * Render the Display Settings page for this plugin.
     *
     * @since 1.0.0
     */
    public function display_display_settings_page() {
        include_once 'partials/ai-title-meta-admin-display-settings.php';
        echo $this->get_plugin_footer_info();
    }

    /**
     * Render the API Key page for this plugin.
     *
     * @since 1.0.0
     */
    public function display_api_key_page() {
        include_once 'partials/ai-title-meta-admin-api-key.php';
        echo $this->get_plugin_footer_info();
    }

    /**
     * Render the Title & Meta Structure page for this plugin.
     *
     * @since 1.0.0
     */
    public function display_structure_page() {
        require_once plugin_dir_path(dirname(__FILE__)) . 'admin/partials/ai-title-meta-admin-structure.php';
    }

    /**
     * Register all related settings of this plugin
     *
     * @since  1.0.0
     */
    public function register_settings() {
        // API Key setting
        register_setting($this->plugin_name . '-api-key', 'ai_title_meta_api_key', array(
            'sanitize_callback' => array($this, 'sanitize_api_key'),
            'default' => ''
        ));

        // Existing settings
        register_setting(
            $this->plugin_name,
            'ai_title_meta_api_key',
            array(
                'sanitize_callback' => array($this, 'sanitize_api_key'),
                'default' => ''
            )
        );

        // New settings for AI Rules
        register_setting(
            $this->plugin_name . '-rules',
            'ai_title_meta_title_rules',
            array(
                'sanitize_callback' => 'sanitize_textarea_field',
                'default' => ''
            )
        );
        register_setting(
            $this->plugin_name . '-rules',
            'ai_title_meta_description_rules',
            array(
                'sanitize_callback' => 'sanitize_textarea_field',
                'default' => ''
            )
        );
        register_setting(
            $this->plugin_name . '-rules',
            'ai_title_meta_title_char_limit',
            array(
                'sanitize_callback' => 'absint',
                'default' => 60
            )
        );
        register_setting(
            $this->plugin_name . '-rules',
            'ai_title_meta_description_char_limit',
            array(
                'sanitize_callback' => 'absint',
                'default' => 160
            )
        );
        register_setting(
            $this->plugin_name . '-rules',
            'ai_title_meta_num_options',
            array(
                'type' => 'integer',
                'sanitize_callback' => 'intval',
                'default' => 3
            )
        );

        // New settings for Display
        register_setting(
            $this->plugin_name . '-display',
            'ai_title_meta_display_settings',
            array(
                'sanitize_callback' => array($this, 'sanitize_display_settings'),
                'default' => array()
            )
        );

        register_setting($this->plugin_name . '-rules', 'ai_title_meta_description_structure');
        register_setting($this->plugin_name . '-rules', 'ai_title_meta_title_structure', array(
            'default' => '%site_name% | %page_name% | %ai_generated%',
            'sanitize_callback' => 'sanitize_text_field',
        ));

        // Add these inside the register_settings() method
        register_setting('ai_title_meta_structure', 'ai_title_meta_title_structure', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => '%site_name% | %page_name% | %ai_generated%'
        ));

        register_setting('ai_title_meta_structure', 'ai_title_meta_meta_description_structure', array(
            'type' => 'string', 
            'sanitize_callback' => 'sanitize_text_field',
            'default' => '%ai_generated%'
        ));

        register_setting('ai_title_meta_structure', 'ai_title_meta_title_char_limit', array(
            'type' => 'integer',
            'sanitize_callback' => array($this, 'sanitize_title_char_limit'),
            'default' => 60
        ));

        register_setting('ai_title_meta_structure', 'ai_title_meta_description_char_limit', array(
            'type' => 'integer',
            'sanitize_callback' => array($this, 'sanitize_description_char_limit'),
            'default' => 160
        ));

        // Register settings for API keys
        $this->register_api_settings();
    }

    /**
     * Register settings for API keys
     */
    public function register_api_settings() {
        register_setting(
            $this->plugin_name . '-api-key',
            'ai_title_meta_api_key',
            array(
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default' => ''
            )
        );

        // Add Brevo API key setting
        register_setting(
            $this->plugin_name . '-api-key',
            'ai_title_meta_brevo_api_key',
            array(
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default' => ''
            )
        );

        add_settings_section(
            'ai_title_meta_api_settings',
            __('API Settings', 'ai-title-meta'),
            array($this, 'api_settings_section_callback'),
            $this->plugin_name . '-api-key'
        );

        add_settings_field(
            'ai_title_meta_api_key',
            __('OpenAI API Key', 'ai-title-meta'),
            array($this, 'api_key_field_callback'),
            $this->plugin_name . '-api-key',
            'ai_title_meta_api_settings'
        );

        // Add Brevo API key field
        add_settings_field(
            'ai_title_meta_brevo_api_key',
            __('Brevo API Key', 'ai-title-meta'),
            array($this, 'brevo_api_key_field_callback'),
            $this->plugin_name . '-api-key',
            'ai_title_meta_api_settings'
        );
    }

    /**
     * Callback for API settings section
     */
    public function api_settings_section_callback() {
        echo '<p>' . __('Configure your API keys for OpenAI and Brevo integration. If you\'re using the Brevo SMTP plugin, the Brevo API key will be automatically detected.', 'ai-title-meta') . '</p>';
    }

    /**
     * Callback for Brevo API key field
     */
    public function brevo_api_key_field_callback() {
        $api_key = get_option('ai_title_meta_brevo_api_key');
        ?>
        <input type="text" id="ai_title_meta_brevo_api_key" name="ai_title_meta_brevo_api_key" value="<?php echo esc_attr($api_key); ?>" class="regular-text" />
        <p class="description"><?php _e('Enter your Brevo API key to enable lead capture functionality. If you\'re using the Brevo SMTP plugin, this field is optional.', 'ai-title-meta'); ?></p>
        <?php
    }

    /**
     * Callback for OpenAI API key field
     */
    public function api_key_field_callback() {
        $api_key = get_option('ai_title_meta_api_key');
        ?>
        <input type="text" id="ai_title_meta_api_key" name="ai_title_meta_api_key" value="<?php echo esc_attr($api_key); ?>" class="regular-text" />
        <p class="description"><?php _e('Enter your OpenAI API key here.', 'ai-title-meta'); ?></p>
        <?php
    }

    /**
     * Sanitize the API key
     *
     * @since     1.0.0
     * @param     string    $input    The unsanitized API key.
     * @return    string              The sanitized API key.
     */
    public function sanitize_api_key($input) {
        return sanitize_text_field($input);
    }

    /**
     * Sanitize the display settings
     *
     * @since     1.0.0
     * @param     array    $input    The unsanitized display settings.
     * @return    array              The sanitized display settings.
     */
    public function sanitize_display_settings($input) {
        if (!is_array($input)) {
            return array();
        }
        return array_map('sanitize_text_field', $input);
    }

    /**
     * Render the text for the general section
     *
     * @since  1.0.0
     */
    public function ai_title_meta_general_cb() {
        echo '<p>' . __( 'Please enter your OpenAI API key. This plugin uses the gpt-4o-mini model (Version 2024-07-18).', 'ai-title-meta' ) . '</p>';
    }

    /**
     * Render the api key input for this plugin
     *
     * @since  1.0.0
     */
    public function ai_title_meta_api_key_cb() {
        $api_key = get_option( 'ai_title_meta_api_key' );
        echo '<input type="text" name="ai_title_meta_api_key" id="ai_title_meta_api_key" value="' . esc_attr($api_key) . '">';
        wp_nonce_field('ai_title_meta_api_key_nonce', 'ai_title_meta_api_key_nonce');
    }

    /**
     * Validate the API key
     *
     * This method checks user capabilities, verifies the nonce, and validates the API key
     * using the OpenAI API. It returns appropriate error messages if validation fails.
     *
     * @since     1.0.0
     * @param     string    $input    The API key to validate.
     * @return    string              The validated API key or the existing key if validation fails.
     */
    public function validate_api_key( $input ) {
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            add_settings_error(
                'ai_title_meta_api_key',
                'ai_title_meta_api_key_error',
                __('You do not have sufficient permissions to change this setting.', 'ai-title-meta'),
                'error'
            );
            return get_option( 'ai_title_meta_api_key' );
        }

        // Verify nonce
        if (!isset($_POST['ai_title_meta_api_key_nonce']) || !wp_verify_nonce($_POST['ai_title_meta_api_key_nonce'], 'ai_title_meta_api_key_nonce')) {
            add_settings_error(
                'ai_title_meta_api_key',
                'ai_title_meta_api_key_error',
                __('Security check failed. Please try again.', 'ai-title-meta'),
                'error'
            );
            return get_option( 'ai_title_meta_api_key' );
        }

        $api_key = $this->sanitize_api_key($input);
        
        if ( empty( $api_key ) ) {
            add_settings_error(
                'ai_title_meta_api_key',
                'ai_title_meta_api_key_error',
                __( 'The API key cannot be empty.', 'ai-title-meta' ),
                'error'
            );
            return get_option( 'ai_title_meta_api_key' );
        }

        // Validate the API key using the OpenAI class
        $openai = new AI_Title_Meta_OpenAI();
        $openai->set_api_key($api_key);
        $validation_result = $openai->validate_api_key();

        if ( is_wp_error($validation_result) ) {
            add_settings_error(
                'ai_title_meta_api_key',
                'ai_title_meta_api_key_error',
                $validation_result->get_error_message(),
                'error'
            );
            return get_option( 'ai_title_meta_api_key' );
        }

        return $api_key;
    }

    /**
     * Add meta box to the post editor
     */
    public function add_meta_box() {
        $post_types = get_option('ai_title_meta_display_settings', array());
        foreach ($post_types as $post_type => $enabled) {
            if ($enabled) {
                add_meta_box(
                    'ai_title_meta_box',
                    __('AI Title and Meta Description', 'ai-title-meta'),
                    array($this, 'render_meta_box'),
                    $post_type,
                    'normal',
                    'high'
                );
            }
        }
    }

    /**
     * Render the meta box content
     */
    public function render_meta_box($post) {
        wp_nonce_field('ai_title_meta_box', 'ai_title_meta_box_nonce');

        $keyword = get_post_meta($post->ID, '_ai_title_meta_keyword', true);
        $generated_title = get_post_meta($post->ID, '_ai_generated_title', true);
        $generated_description = get_post_meta($post->ID, '_ai_generated_description', true);

        include plugin_dir_path(__FILE__) . 'partials/ai-title-meta-admin-meta-box.php';
        echo $this->get_plugin_footer_info();
    }

    /**
     * Save meta box data
     */
    public function save_meta_box_data($post_id) {
        if (!isset($_POST['ai_title_meta_box_nonce']) || !wp_verify_nonce($_POST['ai_title_meta_box_nonce'], 'ai_title_meta_box')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        if (isset($_POST['ai_title_meta_keyword'])) {
            update_post_meta($post_id, '_ai_title_meta_keyword', sanitize_text_field($_POST['ai_title_meta_keyword']));
        }
    }

    /**
     * AJAX handler for generating titles and descriptions
     */
    public function generate_ai_title_meta() {
        check_ajax_referer('ai_title_meta_nonce', 'nonce');

        $post_id = intval($_POST['post_id']);
        $keyword = sanitize_text_field($_POST['keyword'] ?? '');

        error_log("AI Title Meta: Starting generation for post {$post_id} with keyword: {$keyword}");

        // Retrieve the global rules
        $global_rules = get_option('ai_title_meta_global_rules', '');
        error_log("AI Title Meta: Global rules applied");

        try {
            $openai = new AI_Title_Meta_OpenAI();
            $openai->set_global_rules($global_rules);

            error_log("AI Title Meta: Attempting to generate title");
            $titles = $openai->generate_title($post_id, $keyword);
            
            if (is_wp_error($titles)) {
                error_log("AI Title Meta Error: " . $titles->get_error_message());
                wp_send_json_error(array(
                    'message' => $titles->get_error_message(),
                    'code' => $titles->get_error_code()
                ));
                return;
            }
            error_log("AI Title Meta: Title generated successfully");

            error_log("AI Title Meta: Attempting to generate description");
            $descriptions = $openai->generate_description($post_id, $keyword);
            
            if (is_wp_error($descriptions)) {
                throw new Exception('Error generating description: ' . $descriptions->get_error_message());
            }
            error_log("AI Title Meta: Description generated successfully");

            wp_send_json_success(array(
                'titles' => $titles,
                'descriptions' => $descriptions
            ));

        } catch (Exception $e) {
            error_log("AI Title Meta Error: " . $e->getMessage());
            wp_send_json_error(array(
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ));
        }
    }

    /**
     * AJAX handler for verifying OpenAI API key
     */
    public function verify_openai_api_key() {
        check_ajax_referer('ai_title_meta_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }

        $api_key = isset($_POST['api_key']) ? sanitize_text_field($_POST['api_key']) : '';

        if (empty($api_key)) {
            error_log('AI Title Meta: API key is empty');
            wp_send_json_error('API key is empty');
        }

        error_log('AI Title Meta: Attempting to validate API key');
        $openai = new AI_Title_Meta_OpenAI();
        $openai->set_api_key($api_key);
        $result = $openai->validate_api_key();

        if (is_wp_error($result)) {
            error_log('AI Title Meta: API key validation failed: ' . $result->get_error_message());
            wp_send_json_error($result->get_error_message());
        } else {
            error_log('AI Title Meta: API key is valid');
            wp_send_json_success('API key is valid');
        }
    }

    // Add these methods to the AI_Title_Meta_Admin class

    public function store_selected_title() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ai_title_meta_nonce')) {
            wp_send_json_error('Invalid nonce');
        }

        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Insufficient permissions');
        }

        $post_id = intval($_POST['post_id']);
        $selected_title = sanitize_text_field($_POST['selected_title']);

        // Update the post title
        $updated_post = wp_update_post(array(
            'ID' => $post_id,
            'post_title' => $selected_title
        ), true);

        if (is_wp_error($updated_post)) {
            wp_send_json_error('Failed to update post title');
        } else {
            // Update WordPress core
            update_post_meta($post_id, '_ai_generated_title', $selected_title);

            // Update Yoast SEO
            if (is_plugin_active('wordpress-seo/wp-seo.php')) {
                update_post_meta($post_id, '_yoast_wpseo_title', $selected_title);
                // Add this line to update the SEO title
                update_post_meta($post_id, '_yoast_wpseo_title', $selected_title);
            }

            // Update All in One SEO
            if (is_plugin_active('all-in-one-seo-pack/all_in_one_seo_pack.php')) {
                update_post_meta($post_id, '_aioseop_title', $selected_title);
            }

            // Update Rank Math SEO
            if (is_plugin_active('seo-by-rank-math/rank-math.php')) {
                update_post_meta($post_id, 'rank_math_title', $selected_title);
            }

            // Update The SEO Framework
            if (is_plugin_active('autodescription/autodescription.php')) {
                update_post_meta($post_id, '_genesis_title', $selected_title);
            }

            wp_send_json_success('Title updated successfully');
        }
    }

    public function store_selected_description() {
        check_ajax_referer('ai_title_meta_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Insufficient permissions');
        }

        $post_id = intval($_POST['post_id']);
        $selected_description = sanitize_text_field($_POST['selected_description']);

        // Store the description in post meta
        update_post_meta($post_id, '_ai_generated_description', $selected_description);

        // If using Yoast SEO
        update_post_meta($post_id, '_yoast_wpseo_metadesc', $selected_description);

        // If using All in One SEO Pack
        update_post_meta($post_id, '_aioseop_description', $selected_description);

        wp_send_json_success();
    }

    /**
     * Get the plugin footer information.
     *
     * @return string The HTML for the footer information.
     */
    private function get_plugin_footer_info() {
        $footer_info = '<div class="ai-title-meta-footer">';
        $footer_info .= sprintf(
            __('AI Title Meta by %1$s | %2$s', 'ai-title-meta'),
            '<a href="https://dreamnotion.com" target="_blank">Dreamnotion Innovations LLP</a>',
            '<a href="https://thrivemattic.com" target="_blank">Thrivemattic</a>'
        );
        $footer_info .= '</div>';
        return $footer_info;
    }

    /**
     * Display the Rules page
     */
    public function display_rules_page() {
        // Verify user capabilities
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }

        // Get existing rules
        $global_rules = get_option('ai_title_meta_global_rules', '');
        $num_options = get_option('ai_title_meta_num_options', 3);

        // Handle form submission
        if (isset($_POST['submit']) && check_admin_referer('ai_title_meta_rules_nonce')) {
            $global_rules = sanitize_textarea_field($_POST['global_rules']);
            $num_options = intval($_POST['num_options']);
            
            // Validate number of options
            if ($num_options < 1 || $num_options > 5) {
                add_settings_error(
                    'ai_title_meta_rules',
                    'invalid_num_options',
                    'Number of options must be between 1 and 5'
                );
                $num_options = 3; // Reset to default
            }

            // Save the options
            update_option('ai_title_meta_global_rules', $global_rules);
            update_option('ai_title_meta_num_options', $num_options);
            
            add_settings_error(
                'ai_title_meta_rules',
                'settings_updated',
                'Rules updated successfully',
                'updated'
            );
        }

        // Display the page
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <?php settings_errors('ai_title_meta_rules'); ?>
            
            <form method="post" action="">
                <?php wp_nonce_field('ai_title_meta_rules_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="global_rules">Global Rules</label>
                        </th>
                        <td>
                            <textarea 
                                id="global_rules" 
                                name="global_rules" 
                                rows="10" 
                                cols="50"
                                class="large-text code"
                            ><?php echo esc_textarea($global_rules); ?></textarea>
                            <p class="description">
                                Enter global rules to be applied to all AI-generated content.
                                These rules will be included in every prompt sent to OpenAI.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="num_options">Number of Options</label>
                        </th>
                        <td>
                            <input 
                                type="number" 
                                id="num_options" 
                                name="num_options" 
                                value="<?php echo esc_attr($num_options); ?>"
                                min="1"
                                max="5"
                            />
                            <p class="description">
                                Number of title and description options to generate (1-5)
                            </p>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button('Save Rules'); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Display the Structure Builder page
     */
    public function display_structure_builder_page() {
        // Verify user capabilities
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }

        // Get existing structures
        $title_structure = get_option('ai_title_meta_title_structure', '%ai_generated%');
        $description_structure = get_option('ai_title_meta_description_structure', '%ai_generated%');
        $title_char_limit = get_option('ai_title_meta_title_char_limit', 60);
        $description_char_limit = get_option('ai_title_meta_description_char_limit', 160);
        $separator_type = get_option('ai_title_meta_separator_type', '|');

        // Handle form submission
        if (isset($_POST['submit']) && check_admin_referer('ai_title_meta_structure_nonce')) {
            // Sanitize and validate inputs
            $title_structure = sanitize_text_field($_POST['title_structure']);
            $description_structure = sanitize_text_field($_POST['description_structure']);
            $title_char_limit = intval($_POST['title_char_limit']);
            $description_char_limit = intval($_POST['description_char_limit']);
            $separator_type = sanitize_text_field($_POST['separator_type']);

            // Validate structures
            if (strpos($title_structure, '%ai_generated%') === false) {
                add_settings_error(
                    'ai_title_meta_structure',
                    'invalid_title_structure',
                    'Title structure must contain %ai_generated% placeholder'
                );
            } else {
                update_option('ai_title_meta_title_structure', $title_structure);
            }

            if (strpos($description_structure, '%ai_generated%') === false) {
                add_settings_error(
                    'ai_title_meta_structure',
                    'invalid_description_structure',
                    'Description structure must contain %ai_generated% placeholder'
                );
            } else {
                update_option('ai_title_meta_description_structure', $description_structure);
            }

            // Update other options
            update_option('ai_title_meta_title_char_limit', $title_char_limit);
            update_option('ai_title_meta_description_char_limit', $description_char_limit);
            update_option('ai_title_meta_separator_type', $separator_type);

            if (!count(get_settings_errors())) {
                add_settings_error(
                    'ai_title_meta_structure',
                    'settings_updated',
                    'Structures updated successfully',
                    'updated'
                );
            }
        }

        // Display the page
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <?php settings_errors('ai_title_meta_structure'); ?>
            
            <form method="post" action="">
                <?php wp_nonce_field('ai_title_meta_structure_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="title_structure">Title Structure</label>
                        </th>
                        <td>
                            <input 
                                type="text" 
                                id="title_structure" 
                                name="title_structure" 
                                value="<?php echo esc_attr($title_structure); ?>"
                                class="large-text"
                            />
                            <p class="description">
                                Use %ai_generated% where you want the AI-generated content to appear.
                                Available variables: %site_name%, %page_name%, %category%, %primary_term%, %date%, %id%
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="description_structure">Description Structure</label>
                        </th>
                        <td>
                            <input 
                                type="text" 
                                id="description_structure" 
                                name="description_structure" 
                                value="<?php echo esc_attr($description_structure); ?>"
                                class="large-text"
                            />
                            <p class="description">
                                Use %ai_generated% where you want the AI-generated content to appear.
                                Additional variables: %excerpt%, %tags%, %focus_keyword%
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="separator_type">Separator Type</label>
                        </th>
                        <td>
                            <select id="separator_type" name="separator_type">
                                <option value="|" <?php selected($separator_type, '|'); ?>>|</option>
                                <option value="-" <?php selected($separator_type, '-'); ?>>-</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="title_char_limit">Title Character Limit</label>
                        </th>
                        <td>
                            <input 
                                type="number" 
                                id="title_char_limit" 
                                name="title_char_limit" 
                                value="<?php echo esc_attr($title_char_limit); ?>"
                                min="10"
                                max="120"
                            />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="description_char_limit">Description Character Limit</label>
                        </th>
                        <td>
                            <input 
                                type="number" 
                                id="description_char_limit" 
                                name="description_char_limit" 
                                value="<?php echo esc_attr($description_char_limit); ?>"
                                min="50"
                                max="320"
                            />
                        </td>
                    </tr>
                </table>
                
                <?php submit_button('Save Structures'); ?>
            </form>
        </div>
        <?php
    }

    /**
     * AJAX handler for saving generated content
     */
    public function save_ai_generated_content() {
        check_ajax_referer('ai_title_meta_nonce', 'nonce');

        $post_id = intval($_POST['post_id']);
        $content_type = sanitize_text_field($_POST['content_type']);
        $content = sanitize_text_field($_POST['content']);

        if (!current_user_can('edit_post', $post_id)) {
            wp_send_json_error(['message' => 'Permission denied']);
            return;
        }

        if (!in_array($content_type, ['title', 'description'])) {
            wp_send_json_error(['message' => 'Invalid content type']);
            return;
        }

        $meta_key = $content_type === 'title' ? '_ai_saved_title' : '_ai_saved_description';
        $updated = update_post_meta($post_id, $meta_key, $content);

        if ($updated) {
            wp_send_json_success(['message' => ucfirst($content_type) . ' saved successfully']);
        } else {
            wp_send_json_error(['message' => 'Failed to save ' . $content_type]);
        }
    }

    /**
     * Display the Approval page content
     */
    public function display_approval_page() {
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            return;
        }

        // Get filters from URL parameters
        $current_post_type = isset($_GET['post_type']) ? sanitize_text_field($_GET['post_type']) : 'any';
        $current_title_status = isset($_GET['title_status']) ? sanitize_text_field($_GET['title_status']) : 'all';
        $current_meta_status = isset($_GET['meta_status']) ? sanitize_text_field($_GET['meta_status']) : 'all';
        
        // Get enabled post types for the filter dropdown
        $display_settings = get_option('ai_title_meta_display_settings', array());
        $enabled_post_types = array_filter($display_settings);
        
        ?>
        <div class="wrap ai-approval-page">  <!-- Added class for targeting -->
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <!-- Add Post Type Filter -->
            <div class="tablenav top">
                <div class="alignleft actions">
                    <select id="post_type_filter">
                        <option value="any"><?php _e('All Content Types', 'ai-title-meta'); ?></option>
                        <?php foreach ($enabled_post_types as $pt => $enabled): ?>
                            <?php 
                            $post_type_obj = get_post_type_object($pt);
                            if ($post_type_obj): 
                            ?>
                                <option value="<?php echo esc_attr($pt); ?>" <?php selected($current_post_type, $pt); ?>>
                                    <?php echo esc_html($post_type_obj->labels->name); ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <select id="title_status_filter">
                        <option value="all"><?php _e('All Title Statuses', 'ai-title-meta'); ?></option>
                        <option value="pending" <?php selected($current_title_status, 'pending'); ?>><?php _e('Pending', 'ai-title-meta'); ?></option>
                        <option value="approved" <?php selected($current_title_status, 'approved'); ?>><?php _e('Approved', 'ai-title-meta'); ?></option>
                        <option value="rejected" <?php selected($current_title_status, 'rejected'); ?>><?php _e('Rejected', 'ai-title-meta'); ?></option>
                    </select>
                    <select id="meta_status_filter">
                        <option value="all"><?php _e('All Meta Statuses', 'ai-title-meta'); ?></option>
                        <option value="pending" <?php selected($current_meta_status, 'pending'); ?>><?php _e('Pending', 'ai-title-meta'); ?></option>
                        <option value="approved" <?php selected($current_meta_status, 'approved'); ?>><?php _e('Approved', 'ai-title-meta'); ?></option>
                        <option value="rejected" <?php selected($current_meta_status, 'rejected'); ?>><?php _e('Rejected', 'ai-title-meta'); ?></option>
                    </select>
                </div>
            </div>
            
            <!-- Content Table -->
            <?php $this->display_approval_table($current_post_type, $current_title_status, $current_meta_status); ?>
        </div>
        <?php
    }

    /**
     * Get post types that have AI content
     */
    private function get_post_types_with_ai_content() {
        global $wpdb;

        $query = "
            SELECT DISTINCT p.post_type
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} mt ON p.ID = mt.post_id
            WHERE (mt.meta_key = '_ai_saved_title' OR mt.meta_key = '_ai_saved_description')
            AND p.post_status = 'publish'
        ";

        $post_types = $wpdb->get_col($query);
        error_log('Found post types with AI content: ' . print_r($post_types, true));

        // Get all registered public post types
        $registered_post_types = get_post_types(['public' => true], 'names');
        error_log('Registered public post types: ' . print_r($registered_post_types, true));

        // Filter out any post types that aren't registered and public
        $valid_post_types = array_intersect($post_types, $registered_post_types);
        error_log('Valid post types after filtering: ' . print_r($valid_post_types, true));

        // If no post types found, return at least 'post' and 'page'
        if (empty($valid_post_types)) {
            return ['post', 'page'];
        }

        return array_values($valid_post_types);
    }

    /**
     * Display the approval table
     */
    private function display_approval_table($post_type, $title_status, $meta_status) {
        require_once plugin_dir_path(__FILE__) . 'class-ai-title-meta-list-table.php';
        $list_table = new AI_Title_Meta_List_Table();
        
        // Process bulk actions before preparing items
        $list_table->process_bulk_action();
        
        // Start the form before displaying the table
        echo '<form method="post">';
        $list_table->prepare_items($post_type, $title_status, $meta_status);
        $list_table->display();
        echo '</form>';
    }

    /**
     * AJAX handler for updating content status
     */
    public function update_ai_content_status() {
        check_ajax_referer('ai_title_meta_nonce', 'nonce');

        $post_id = intval($_POST['post_id']);
        $type = sanitize_text_field($_POST['type']);
        $status = sanitize_text_field($_POST['status']);

        if (!current_user_can('edit_post', $post_id)) {
            wp_send_json_error(['message' => 'Permission denied']);
            return;
        }

        $meta_key = "_ai_{$type}_approval_status";
        $content_key = $type === 'title' ? '_ai_saved_title' : '_ai_saved_description';
        $content = get_post_meta($post_id, $content_key, true);

        if ($status === 'approved') {
            // Update Yoast SEO meta using the correct method
            if ($type === 'title') {
                update_post_meta($post_id, '_yoast_wpseo_title', $content);
            } else {
                update_post_meta($post_id, '_yoast_wpseo_metadesc', $content);
            }
            update_post_meta($post_id, $meta_key, 'approved');
        } elseif ($status === 'rejected') {
            delete_post_meta($post_id, $content_key);
            delete_post_meta($post_id, $meta_key);
        }

        wp_send_json_success(['message' => ucfirst($type) . ' status updated successfully']);
    }

    /**
     * Handle CSV export
     */
    public function handle_csv_export() {
        try {
            error_log('AI Title Meta: Starting CSV export');
            
            // Verify nonce
            check_ajax_referer('ai_title_meta_nonce', 'nonce');
            
            if (!current_user_can('manage_options')) {
                wp_die(__('You do not have sufficient permissions to access this page.'));
            }

            // Get all items with AI-generated content
            $args = [
                'post_type' => 'any',
                'posts_per_page' => -1,
                'post_status' => 'publish',
                'meta_query' => [
                    'relation' => 'OR',
                    [
                        'key' => '_ai_saved_title',
                        'compare' => 'EXISTS',
                    ],
                    [
                        'key' => '_ai_saved_description',
                        'compare' => 'EXISTS',
                    ]
                ]
            ];
            
            $posts = get_posts($args);
            error_log('AI Title Meta: Found ' . count($posts) . ' posts for export');

            if (empty($posts)) {
                wp_die('No content to export');
            }

            // Clean output buffer
            if (ob_get_length()) ob_clean();
            
            // Set headers for CSV download
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=ai-title-meta-export-' . date('Y-m-d') . '.csv');
            header('Pragma: no-cache');
            header('Expires: 0');

            // Create output stream
            $output = fopen('php://output', 'w');
            
            // Add UTF-8 BOM for Excel compatibility
            fputs($output, "\xEF\xBB\xBF");

            // Write headers
            fputcsv($output, [
                'Post Title',
                'Post Type',
                'Generated Title',
                'Yoast SEO Title',
                'Title Status',
                'Generated Meta',
                'Yoast SEO Meta',
                'Meta Status',
                'Date'
            ]);

            // Write data
            foreach ($posts as $post) {
                fputcsv($output, [
                    $post->post_title,
                    get_post_type_object($post->post_type)->labels->singular_name,
                    get_post_meta($post->ID, '_ai_saved_title', true) ?: '',
                    get_post_meta($post->ID, '_yoast_wpseo_title', true) ?: '',
                    get_post_meta($post->ID, '_ai_title_approval_status', true) ?: 'pending',
                    get_post_meta($post->ID, '_ai_saved_description', true) ?: '',
                    get_post_meta($post->ID, '_yoast_wpseo_metadesc', true) ?: '',
                    get_post_meta($post->ID, '_ai_description_approval_status', true) ?: 'pending',
                    get_the_date('Y-m-d', $post->ID)
                ]);
            }

            fclose($output);
            error_log('AI Title Meta: CSV export completed successfully');
            exit;

        } catch (Exception $e) {
            error_log('AI Title Meta: Export failed - ' . $e->getMessage());
            wp_die('Export failed: ' . esc_html($e->getMessage()));
        }
    }

    /**
     * Sanitize the title character limit
     *
     * @param int $input The unsanitized character limit
     * @return int The sanitized character limit
     */
    public function sanitize_title_char_limit($input) {
        $input = absint($input);
        if ($input < 50) {
            add_settings_error(
                'ai_title_meta_structure',
                'title_char_limit_too_low',
                'Title character limit must be at least 50 characters'
            );
            return 50;
        }
        if ($input > 120) {
            add_settings_error(
                'ai_title_meta_structure',
                'title_char_limit_too_high',
                'Title character limit cannot exceed 120 characters'
            );
            return 120;
        }
        return $input;
    }

    /**
     * Sanitize the description character limit
     *
     * @param int $input The unsanitized character limit
     * @return int The sanitized character limit
     */
    public function sanitize_description_char_limit($input) {
        $input = absint($input);
        if ($input < 150) {
            add_settings_error(
                'ai_title_meta_structure',
                'description_char_limit_too_low',
                'Description character limit must be at least 150 characters'
            );
            return 150;
        }
        if ($input > 320) {
            add_settings_error(
                'ai_title_meta_structure',
                'description_char_limit_too_high',
                'Description character limit cannot exceed 320 characters'
            );
            return 320;
        }
        return $input;
    }
}