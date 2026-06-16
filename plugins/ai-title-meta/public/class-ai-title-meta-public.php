<?php

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and hooks for the public-facing side of the site.
 * This includes generating meta titles for posts and filtering the document title.
 *
 * @link       http://example.com
 * @since      1.0.0
 *
 * @package    AI_Title_Meta
 * @subpackage AI_Title_Meta/public
 */

class AI_Title_Meta_Public {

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
     * @param    string    $plugin_name    The name of the plugin.
     * @param    string    $version        The version of this plugin.
     */
    public function __construct( $plugin_name, $version ) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;

        // Register shortcode
        add_action('init', array($this, 'register_shortcodes'));

        // Register scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_styles'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));

        // Register AJAX handlers
        add_action('wp_ajax_ai_title_meta_fetch_content', array($this, 'ajax_fetch_content'));
        add_action('wp_ajax_nopriv_ai_title_meta_fetch_content', array($this, 'ajax_fetch_content'));
        add_action('wp_ajax_ai_title_meta_generate', array($this, 'ajax_generate_content'));
        add_action('wp_ajax_nopriv_ai_title_meta_generate', array($this, 'ajax_generate_content'));
    }

    /**
     * Register the stylesheets for the public-facing side of the site.
     *
     * @since    1.0.0
     */
    public function enqueue_styles() {
        wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/ai-title-meta-public.css', array(), $this->version, 'all' );
        wp_enqueue_style( $this->plugin_name . '-shortcode', plugin_dir_url( __FILE__ ) . 'css/ai-title-meta-shortcode.css', array(), $this->version, 'all' );
    }

    /**
     * Register the JavaScript for the public-facing side of the site.
     *
     * @since    1.0.0
     */
    public function enqueue_scripts() {
        wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/ai-title-meta-public.js', array( 'jquery' ), $this->version, false );
        wp_enqueue_script( $this->plugin_name . '-shortcode', plugin_dir_url( __FILE__ ) . 'js/ai-title-meta-shortcode.js', array( 'jquery' ), $this->version, false );
        
        // Localize the script with AJAX URL and nonce
        wp_localize_script( $this->plugin_name . '-shortcode', 'ai_title_meta_ajax', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( 'ai_title_meta_nonce' )
        ));
    }

    /**
     * Generate and set the meta title for a post.
     *
     * This method is called when a post is saved. It generates a new title using the OpenAI API
     * and stores it as post meta. If the API call fails, it falls back to the original post title.
     *
     * @since    1.0.0
     * @param    int    $post_id    The ID of the post.
     */
    public function generate_meta_title($post_id) {
        // Check if this is an autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Check user permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $post = get_post($post_id);
        if (!$post) {
            return;
        }

        // Get the keyword if it exists
        $keyword = get_post_meta($post_id, '_ai_title_meta_keyword', true);
        
        try {
            $openai = new AI_Title_Meta_OpenAI();
            $generated_titles = $openai->generate_title($post_id, $keyword);

            if (is_wp_error($generated_titles)) {
                // Log the error
                error_log('AI Title Meta: Error generating title for post ' . $post_id . ': ' . $generated_titles->get_error_message());
                
                // Store an empty value to indicate generation failed
                update_post_meta($post_id, '_ai_generated_title', '');
                
                // Add an admin notice
                add_action('admin_notices', function() use ($generated_titles) {
                    echo '<div class="error"><p>' . esc_html__('Error generating AI title: ', 'ai-title-meta') . esc_html($generated_titles->get_error_message()) . '</p></div>';
                });
            } else {
                // Store only the AI-generated part
                $selected_title = $generated_titles[0];
                update_post_meta($post_id, '_ai_generated_title', $selected_title);
            }
        } catch (Exception $e) {
            error_log('AI Title Meta: Exception while generating title for post ' . $post_id . ': ' . $e->getMessage());
            update_post_meta($post_id, '_ai_generated_title', '');
        }
    }

    /**
     * Filter the document title before it's generated.
     *
     * This method replaces the default document title with the AI-generated title
     * if one is available. If not, it falls back to the original title.
     *
     * @since    1.0.0
     * @param    string    $title    The original document title.
     * @return   string              The modified document title.
     */
    public function filter_document_title( $title ) {
        if (is_singular()) {
            $post_id = get_the_ID();
            $ai_generated = get_post_meta($post_id, '_ai_generated_title', true);
            
            if ($ai_generated) {
                $post = get_post($post_id);
                if (!$post) {
                    return $title;
                }

                // Get the title structure from options
                $title_structure = get_option('ai_title_meta_title_structure', '%site_name% | %page_name% | %ai_generated%');
                
                // Get all the variables needed for replacement
                $site_name = get_bloginfo('name');
                $page_name = $post->post_title;
                $category = '';
                
                // Get primary category if available
                $categories = get_the_category($post_id);
                if (!empty($categories)) {
                    $category = $categories[0]->name;
                }
                
                $post_date = get_the_date('', $post_id);
                
                // Replace all variables in the structure
                $final_title = str_replace(
                    array(
                        '%site_name%',
                        '%page_name%',
                        '%category%',
                        '%primary_category%',
                        '%date%',
                        '%post_id%',
                        '%ai_generated%'
                    ),
                    array(
                        $site_name,
                        $page_name,
                        $category,
                        $category,
                        $post_date,
                        $post_id,
                        $ai_generated
                    ),
                    $title_structure
                );
                
                return $final_title;
            }
        }
        return $title;
    }

    /**
     * Register shortcodes
     *
     * @since    1.0.0
     */
    public function register_shortcodes() {
        add_shortcode('AI_Title_Meta', array($this, 'render_title_meta_form'));
    }

    /**
     * Render the Title Meta form
     *
     * @since    1.0.0
     * @param    array    $atts    Shortcode attributes
     * @return   string    The HTML output for the form
     */
    public function render_title_meta_form($atts = array()) {
        // Parse attributes
        $atts = shortcode_atts(array(
            'title' => '',
        ), $atts);

        ob_start();
        ?>
        <div class="ai-title-meta-form-wrapper">
            <?php if (!empty($atts['title'])): ?>
            <h2 class="ai-title-meta-form-title"><?php echo esc_html($atts['title']); ?></h2>
            <?php endif; ?>
            <form id="ai-title-meta-demo-form" class="ai-title-meta-form">
                <div class="form-group">
                    <label for="ai-title-meta-demo-form-keyword">Keyword:</label>
                    <input type="text" id="ai-title-meta-demo-form-keyword" name="keyword" required>
                </div>
                <div class="form-group">
                    <label for="ai-title-meta-demo-form-url">URL:</label>
                    <input type="text" id="ai-title-meta-demo-form-url" name="url" required>
                </div>
                <button type="submit" class="generate-button">Generate</button>
            </form>
            <div id="ai-title-meta-results" class="results-container" style="display: none;">
                <div class="result-group">
                    <h3>Generated Title:</h3>
                    <div id="generated-title"></div>
                </div>
                <div class="result-group">
                    <h3>Generated Description:</h3>
                    <div id="generated-description"></div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * AJAX handler for fetching content from URL
     */
    public function ajax_fetch_content() {
        check_ajax_referer('ai_title_meta_nonce', 'nonce');

        $url = sanitize_url($_POST['url']);
        if (empty($url)) {
            wp_send_json_error(array('message' => 'Invalid URL provided'));
        }

        $response = wp_remote_get($url);
        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => 'Error fetching URL content'));
        }

        $content = wp_remote_retrieve_body($response);
        if (empty($content)) {
            wp_send_json_error(array('message' => 'No content found at the provided URL'));
        }

        // Strip HTML tags and get plain text
        $content = wp_strip_all_tags($content);
        wp_send_json_success(array('content' => $content));
    }

    /**
     * AJAX handler for generating title and description
     */
    public function ajax_generate_content() {
        check_ajax_referer('ai_title_meta_nonce', 'nonce');

        $content = sanitize_textarea_field($_POST['content']);
        $keyword = sanitize_text_field($_POST['keyword']);

        if (empty($content) || empty($keyword)) {
            wp_send_json_error(array('message' => 'Content and keyword are required'));
            return;
        }

        // Initialize OpenAI class
        $openai = new AI_Title_Meta_OpenAI();

        try {
            // Generate title
            $title_response = $openai->generate_content('title', array(
                'content' => $content,
                'keyword' => $keyword
            ));

            if (is_wp_error($title_response)) {
                wp_send_json_error(array('message' => $title_response->get_error_message()));
                return;
            }

            // Generate description
            $description_response = $openai->generate_content('description', array(
                'content' => $content,
                'keyword' => $keyword
            ));

            if (is_wp_error($description_response)) {
                wp_send_json_error(array('message' => $description_response->get_error_message()));
                return;
            }

            wp_send_json_success(array(
                'title' => $title_response,
                'description' => $description_response
            ));
        } catch (Exception $e) {
            error_log('AI Title Meta: Error generating content - ' . $e->getMessage());
            wp_send_json_error(array('message' => 'Error generating content: ' . $e->getMessage()));
        }
    }

    /**
     * Register AJAX handlers
     */
    public function register_ajax_handlers() {
        add_action('wp_ajax_nopriv_ai_title_meta_submit_lead', array($this, 'handle_lead_submission'));
        add_action('wp_ajax_ai_title_meta_submit_lead', array($this, 'handle_lead_submission'));
    }

    /**
     * Handle lead form submission
     */
    public function handle_lead_submission() {
        check_ajax_referer('ai_title_meta_nonce', 'nonce');

        $name = sanitize_text_field($_POST['name']);
        $email = sanitize_email($_POST['email']);
        $website = esc_url_raw($_POST['website']);

        if (empty($name) || empty($email) || empty($website)) {
            wp_send_json_error(array(
                'message' => 'Please fill in all required fields.'
            ));
        }

        if (!is_email($email)) {
            wp_send_json_error(array(
                'message' => 'Please enter a valid email address.'
            ));
        }

        // Initialize Brevo API
        require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-ai-title-meta-brevo.php';
        $brevo = new AI_Title_Meta_Brevo();

        // Add contact to Brevo list
        $result = $brevo->add_contact_to_list($name, $email, $website);

        if (is_wp_error($result)) {
            wp_send_json_error(array(
                'message' => $result->get_error_message()
            ));
        }

        wp_send_json_success(array(
            'message' => 'Thank you for your interest! We will contact you soon.'
        ));
    }

}