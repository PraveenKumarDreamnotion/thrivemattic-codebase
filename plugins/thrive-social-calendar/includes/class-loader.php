<?php
class TSC_Loader {
    public function init() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_assets'));
        add_action('init', array($this, 'register_shortcodes'));
    }

    public function register_shortcodes() {
        add_shortcode('thrive_social_form', array($this, 'render_social_form'));
    }

    public function render_social_form() {
        $openai = new TSC_OpenAI();
        return $openai->render_form();
    }

    public function enqueue_public_assets() {
        global $post;
        
        // Check if we're on a page/post that contains our shortcode
        if (is_a($post, 'WP_Post') && 
            (has_shortcode($post->post_content, 'thrive_social_form') || 
             (function_exists('has_block') && has_block('thrive-social-calendar/form', $post)))) {
            
            wp_enqueue_style(
                'tsc-public-styles',
                TSC_PLUGIN_URL . 'public/css/public-styles.css',
                array(),
                TSC_VERSION
            );

            wp_enqueue_script(
                'tsc-public-scripts',
                TSC_PLUGIN_URL . 'public/js/public-scripts.js',
                array('jquery'),
                TSC_VERSION,
                true
            );

            wp_localize_script('tsc-public-scripts', 'tscPublic', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('tsc_nonce'),
                'apiKey' => get_option('tsc_openai_api_key')
            ));
        }
    }
} 