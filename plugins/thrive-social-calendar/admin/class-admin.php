<?php
class TSC_Admin {
    private $openai;
    
    public function __construct() {
        $this->openai = new TSC_OpenAI();
    }
    
    public function init() {
        add_action('admin_menu', array($this, 'add_menu_pages'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_ajax_tsc_verify_api_key', array($this, 'ajax_verify_api_key'));
        add_action('admin_notices', array($this, 'display_admin_notices'));
    }
    
    public function enqueue_scripts($hook) {
        if ('social-calendar_page_thrive-social-settings' !== $hook) {
            return;
        }
        
        wp_enqueue_style('tsc-admin-styles', TSC_PLUGIN_URL . 'admin/css/admin-styles.css', array(), TSC_VERSION);
        wp_enqueue_script('tsc-admin-scripts', TSC_PLUGIN_URL . 'admin/js/admin-scripts.js', array('jquery'), TSC_VERSION, true);
        
        wp_localize_script('tsc-admin-scripts', 'tscAdmin', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('tsc_admin_nonce')
        ));
    }
    
    public function add_menu_pages() {
        add_menu_page(
            __('Social Calendar', 'thrive-social-calendar'),
            __('Social Calendar', 'thrive-social-calendar'),
            'manage_options',
            'thrive-social-settings',
            array($this, 'render_settings_page'),
            'dashicons-calendar-alt',
            30
        );
    }
    
    public function register_settings() {
        register_setting('tsc_settings', 'tsc_openai_api_key', array(
            'sanitize_callback' => array($this, 'validate_and_save_api_key'),
            'default' => ''
        ));
    }
    
    public function validate_and_save_api_key($key) {
        $key = sanitize_text_field($key);
        
        if (empty($key)) {
            add_settings_error(
                'tsc_openai_api_key',
                'empty_key',
                __('API key cannot be empty.', 'thrive-social-calendar'),
                'error'
            );
            return '';
        }

        // Verify the key with OpenAI
        $is_valid = $this->openai->verify_api_key($key);
        
        if (!$is_valid) {
            add_settings_error(
                'tsc_openai_api_key',
                'invalid_key',
                __('Invalid OpenAI API key. Please check and try again.', 'thrive-social-calendar'),
                'error'
            );
            return get_option('tsc_openai_api_key'); // Keep the old key if new one is invalid
        }

        // Save to database table
        global $wpdb;
        $table_name = $wpdb->prefix . 'tsc_api_keys';
        
        $wpdb->insert(
            $table_name,
            array(
                'api_key' => $key,
                'is_valid' => 1
            ),
            array('%s', '%d')
        );

        add_settings_error(
            'tsc_openai_api_key',
            'key_updated',
            __('OpenAI API key has been verified and saved successfully.', 'thrive-social-calendar'),
            'success'
        );

        return $key;
    }
    
    public function display_admin_notices() {
        settings_errors('tsc_openai_api_key');
    }
    
    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Thrive Social Calendar Settings', 'thrive-social-calendar'); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('tsc_settings');
                do_settings_sections('tsc_settings');
                ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="tsc_openai_api_key"><?php _e('OpenAI API Key', 'thrive-social-calendar'); ?></label>
                        </th>
                        <td>
                            <input type="password" 
                                   id="tsc_openai_api_key" 
                                   name="tsc_openai_api_key" 
                                   value="<?php echo esc_attr(get_option('tsc_openai_api_key')); ?>" 
                                   class="regular-text">
                            <p class="description"><?php _e('Enter your OpenAI API key', 'thrive-social-calendar'); ?></p>
                            <div id="tsc-api-key-status"></div>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
    
    public function ajax_verify_api_key() {
        check_ajax_referer('tsc_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $api_key = sanitize_text_field($_POST['api_key']);
        $is_valid = $this->openai->verify_api_key($api_key);
        
        wp_send_json_success(array(
            'valid' => $is_valid
        ));
    }
} 