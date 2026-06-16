<?php
/**
 * Main plugin class
 *
 * @package AI_Alt_Text_Generator
 */

class AI_Alt_Text_Generator {
    /**
     * OpenAI Integration Handler
     *
     * @var AIATG_OpenAI_Handler
     */
    private $openai_handler;

    /**
     * Initialize the plugin
     */
    public function init() {
        // Add hooks
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        
        // Initialize handlers
        require_once AIATG_PLUGIN_DIR . 'includes/class-openai-handler.php';
        $this->openai_handler = new AIATG_OpenAI_Handler();
        
        // Create or update the usage tracking table
        $this->create_usage_tracking_table();
        
        // Add AJAX handlers
        add_action('wp_ajax_aiatg_validate_api_key', array($this, 'ajax_validate_api_key'));
        add_action('wp_ajax_aiatg_generate_alt_text', array($this, 'ajax_generate_alt_text'));
        add_action('wp_ajax_aiatg_get_api_details', array($this, 'ajax_get_api_details'));
        add_action('wp_ajax_aiatg_save_image_title', array($this, 'ajax_save_image_title'));
        add_action('wp_ajax_aiatg_bulk_generate_alt_text', array($this, 'handle_bulk_generate_alt_text'));
        add_action('wp_ajax_aiatg_save_alt_text', array($this, 'ajax_save_alt_text'));
        
        // Add CSS and JS for admin pages
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        
        // Add body class to admin pages
        add_filter('admin_body_class', array($this, 'add_admin_body_class'));

        // Add media page integration
        add_filter('attachment_fields_to_edit', array($this, 'add_alt_text_fields'), 10, 2);
        add_action('edit_attachment', array($this, 'save_attachment_fields'));
        add_action('wp_enqueue_media', array($this, 'enqueue_media_assets'));
    }

    /**
     * Add body class to admin pages
     */
    public function add_admin_body_class($classes) {
        $screen = get_current_screen();
        if (strpos($screen->id, 'ai-alt-text-generator') !== false) {
            $classes .= ' ai-alt-text-generator-admin';
        }
        return $classes;
    }

    /**
     * Add admin menu item
     */
    public function add_admin_menu() {
        add_menu_page(
            __('AI Alt Text Settings', 'ai-alt-text-generator'),
            __('AI Alt Text', 'ai-alt-text-generator'),
            'manage_options',
            'ai-alt-text-generator',
            array($this, 'display_admin_page'),
            'dashicons-format-image',
            30
        );

        // Add Settings as first submenu to override default
        add_submenu_page(
            'ai-alt-text-generator',
            __('AI Alt Text Settings', 'ai-alt-text-generator'),
            __('Settings', 'ai-alt-text-generator'),
            'manage_options',
            'ai-alt-text-generator',
            array($this, 'display_admin_page')
        );

        add_submenu_page(
            'ai-alt-text-generator',
            __('AI Alt Text Generator', 'ai-alt-text-generator'),
            __('Generate Alt Text', 'ai-alt-text-generator'),
            'manage_options',
            'ai-alt-text-generator-images',
            array($this, 'display_images_page')
        );

        add_submenu_page(
            'ai-alt-text-generator',
            __('Usage Cost', 'ai-alt-text-generator'),
            __('Usage Cost', 'ai-alt-text-generator'),
            'manage_options',
            'ai-alt-text-generator-usage',
            array($this, 'display_usage_cost_page')
        );
    }

    /**
     * Register plugin settings
     */
    public function register_settings() {
        register_setting(
            'aiatg_settings',
            'aiatg_openai_api_key',
            array(
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default' => ''
            )
        );

        // Add model selection setting
        register_setting(
            'aiatg_settings',
            'aiatg_openai_model',
            array(
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default' => 'gpt-4-vision-preview'
            )
        );
    }

    /**
     * Display the admin page
     */
    public function display_admin_page() {
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            return;
        }

        // Get the settings
        $api_key = get_option('aiatg_openai_api_key');
        
        // Make the OpenAI handler available to the template
        $openai_handler = $this->openai_handler;

        // Include the admin page template
        require_once AIATG_PLUGIN_DIR . 'admin/admin-page.php';
    }

    /**
     * Display the images page
     */
    public function display_images_page() {
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            return;
        }

        // Get current page number and set items per page
        $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $images_per_page = 10;
        
        // Get paginated images
        $args = array(
            'post_type' => 'attachment',
            'post_mime_type' => 'image',
            'posts_per_page' => -1, // Temporarily get all to filter by size
            'post_status' => 'inherit',
            'orderby' => 'date',
            'order' => 'DESC'
        );
        
        $all_images = get_posts($args);
        $filtered_images = array();
        
        // Filter images by size
        foreach ($all_images as $image) {
            $metadata = wp_get_attachment_metadata($image->ID);
            if (!empty($metadata['width']) && !empty($metadata['height'])) {
                if ($metadata['width'] >= 64 && $metadata['height'] >= 64) {
                    $filtered_images[] = $image;
                }
            }
        }
        
        // Calculate pagination for filtered images
        $total_images = count($filtered_images);
        $total_pages = ceil($total_images / $images_per_page);
        
        // Get the current page's worth of images
        $start = ($current_page - 1) * $images_per_page;
        $images = array_slice($filtered_images, $start, $images_per_page);

        // Include the images page template
        require_once AIATG_PLUGIN_DIR . 'admin/images-page.php';
    }

    /**
     * AJAX handler for validating the OpenAI API key
     */
    public function ajax_validate_api_key() {
        check_ajax_referer('aiatg_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Unauthorized access', 'ai-alt-text-generator'));
        }
        
        // Update the API key if provided
        $api_key = isset($_POST['api_key']) ? sanitize_text_field($_POST['api_key']) : '';
        if (!empty($api_key)) {
            update_option('aiatg_openai_api_key', $api_key);
        }
        
        $result = $this->openai_handler->validate_api_key();
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        
        wp_send_json_success(__('API key is valid and has been saved', 'ai-alt-text-generator'));
    }

    /**
     * AJAX handler for generating alt text
     */
    public function ajax_generate_alt_text() {
        check_ajax_referer('aiatg_nonce', 'nonce');

        $image_id = intval($_POST['image_id']);
        if (!$image_id) {
            wp_send_json_error(__('Invalid image ID', 'ai-alt-text-generator'));
        }

        $image_url = wp_get_attachment_url($image_id);
        if (!$image_url) {
            wp_send_json_error(__('Image not found', 'ai-alt-text-generator'));
        }

        $alt_text = $this->openai_handler->generate_alt_text($image_url, $image_id);
        
        if (is_wp_error($alt_text)) {
            wp_send_json_error($alt_text->get_error_message());
        }

        // Update the alt text in the database
        update_post_meta($image_id, '_wp_attachment_image_alt', sanitize_text_field($alt_text));
        
        // Track API usage
        $this->track_api_usage($image_id);
        
        wp_send_json_success(array(
            'alt_text' => $alt_text
        ));
    }

    /**
     * Track API usage in the database
     */
    private function track_api_usage($image_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'aiatg_usage_tracking';
        
        $wpdb->insert(
            $table_name,
            array(
                'image_id' => $image_id,
                'api_calls' => 1,
                'cost' => 0.0200 // Current cost per API call
            ),
            array('%d', '%d', '%f')
        );
    }

    /**
     * Get total API usage statistics
     */
    private function get_api_usage_stats() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'aiatg_usage_tracking';
        
        $stats = $wpdb->get_row("
            SELECT 
                COUNT(*) as total_calls,
                SUM(cost) as total_cost
            FROM $table_name
        ");
        
        return array(
            'total_calls' => intval($stats->total_calls),
            'total_cost' => number_format((float)$stats->total_cost, 2)
        );
    }

    /**
     * AJAX handler for getting API details
     */
    public function ajax_get_api_details() {
        check_ajax_referer('aiatg_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Unauthorized access', 'ai-alt-text-generator'));
        }
        
        $details = $this->openai_handler->get_api_details();
        
        if (is_wp_error($details)) {
            wp_send_json_error($details->get_error_message());
        }
        
        wp_send_json_success($details);
    }

    /**
     * AJAX handler for saving image title
     */
    public function ajax_save_image_title() {
        check_ajax_referer('aiatg_nonce', 'nonce');

        $image_id = intval($_POST['image_id']);
        $title = sanitize_text_field($_POST['title']);

        if (!$image_id) {
            wp_send_json_error(__('Invalid image ID', 'ai-alt-text-generator'));
        }

        if (empty(trim($title))) {
            wp_send_json_error(__('Cannot save empty title. Please enter a valid title.', 'ai-alt-text-generator'));
        }

        $updated = wp_update_post(array(
            'ID' => $image_id,
            'post_title' => $title
        ));

        if ($updated) {
            wp_send_json_success(__('Image title updated successfully', 'ai-alt-text-generator'));
        } else {
            wp_send_json_error(__('Failed to update image title', 'ai-alt-text-generator'));
        }
    }

    /**
     * Handle bulk alt text generation AJAX request
     */
    public function handle_bulk_generate_alt_text() {
        check_ajax_referer('aiatg_nonce', 'nonce');

        $images = isset($_POST['images']) ? $_POST['images'] : array();
        if (empty($images)) {
            wp_send_json_error(__('No images selected', 'ai-alt-text-generator'));
        }

        $results = array();
        
        // Process each image individually since bulk processing is failing
        foreach ($images as $image) {
            $image_id = isset($image['id']) ? intval($image['id']) : 0;
            if (!$image_id) {
                continue;
            }

            $image_url = wp_get_attachment_url($image_id);
            if (!$image_url) {
                continue;
            }

            // Generate alt text for single image
            $alt_text = $this->openai_handler->generate_alt_text($image_url, $image_id);
            
            if (!is_wp_error($alt_text)) {
                update_post_meta($image_id, '_wp_attachment_image_alt', sanitize_text_field($alt_text));
                
                // Track API usage for successful generation
                $this->track_api_usage($image_id);
                
                $results[] = array(
                    'id' => $image_id,
                    'alt_text' => $alt_text
                );
            }
        }

        if (empty($results)) {
            wp_send_json_error(__('Failed to generate alt text for selected images', 'ai-alt-text-generator'));
        }
        
        wp_send_json_success($results);
    }

    /**
     * AJAX handler for saving alt text
     */
    public function ajax_save_alt_text() {
        check_ajax_referer('aiatg_nonce', 'nonce');

        $image_id = intval($_POST['image_id']);
        $alt_text = sanitize_text_field($_POST['alt_text']);

        if (!$image_id) {
            wp_send_json_error(__('Invalid image ID', 'ai-alt-text-generator'));
        }

        $updated = update_post_meta($image_id, '_wp_attachment_image_alt', $alt_text);

        if ($updated) {
            wp_send_json_success(__('Alt text updated successfully', 'ai-alt-text-generator'));
        } else {
            wp_send_json_error(__('Failed to update alt text', 'ai-alt-text-generator'));
        }
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        // Debug line
        error_log('Current admin page hook: ' . $hook);
        
        // Include both plugin pages and media pages
        if (strpos($hook, 'ai-alt-text-generator') === false && 
            strpos($hook, 'toplevel_page_ai-alt-text-generator') === false &&
            $hook !== 'upload.php' && 
            $hook !== 'media-new.php') {
            return;
        }

        wp_enqueue_style(
            'aiatg-admin-styles',
            AIATG_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            AIATG_VERSION
        );

        wp_enqueue_script(
            'aiatg-admin-script',
            AIATG_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            AIATG_VERSION,
            true
        );

        // Add the nonce and ajaxurl to be available in JavaScript
        wp_localize_script(
            'aiatg-admin-script',
            'aiatgData',
            array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('aiatg_nonce')
            )
        );
    }

    /**
     * Add alt text fields to media modal and edit page
     *
     * @param array $form_fields Array of form fields
     * @param WP_Post $post The attachment post object
     * @return array Modified form fields
     */
    public function add_alt_text_fields($form_fields, $post) {
        // Add only the Generate Alt Text button
        $form_fields['generate_alt_text'] = array(
            'label' => '',
            'input' => 'html',
            'html' => sprintf(
                '<button type="button" class="button generate-alt-text" data-image-id="%d">%s</button>',
                $post->ID,
                __('Generate Alt Text', 'ai-alt-text-generator')
            )
        );

        return $form_fields;
    }

    /**
     * Save attachment fields
     *
     * @param int $attachment_id The attachment post ID
     */
    public function save_attachment_fields($attachment_id) {
        if (isset($_REQUEST['alt'])) {
            update_post_meta($attachment_id, '_wp_attachment_image_alt', sanitize_text_field($_REQUEST['alt']));
        }
    }

    /**
     * Enqueue assets for media modal and edit page
     */
    public function enqueue_media_assets() {
        wp_enqueue_style(
            'aiatg-admin-styles',
            AIATG_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            AIATG_VERSION
        );

        wp_enqueue_script(
            'aiatg-admin-script',
            AIATG_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            AIATG_VERSION,
            true
        );

        wp_localize_script('aiatg-admin-script', 'aiatgData', array(
            'nonce' => wp_create_nonce('aiatg_nonce'),
            'ajaxurl' => admin_url('admin-ajax.php')
        ));
    }

    /**
     * Display the usage cost page
     */
    public function display_usage_cost_page() {
        $usage_stats = $this->get_api_usage_stats();
        require_once AIATG_PLUGIN_DIR . 'admin/usage-cost.php';
    }

    /**
     * Create the usage tracking table
     */
    private function create_usage_tracking_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'aiatg_usage_tracking';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            image_id bigint(20) NOT NULL,
            api_calls int(11) NOT NULL DEFAULT 1,
            cost decimal(10,4) NOT NULL DEFAULT 0.0200,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
} 