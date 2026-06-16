<?php
/**
 * AI Share Frontend Class
 *
 * Handles frontend functionality for the AI Share plugin
 *
 * @package AI_Share
 * @since 1.0.0
 */

declare(strict_types=1);

// Prevent direct access
if (!defined('ABSPATH')) {
    exit('Direct access forbidden.');
}

/**
 * AI Share Frontend Class
 *
 * @since 1.0.0
 */
class AI_Share_Frontend {

    /**
     * Database instance
     *
     * @var AI_Share_Database
     */
    private $database;

    /**
     * Meta box instance
     *
     * @var AI_Share_Meta_Box
     */
    private $meta_box;

    /**
     * Constructor
     */
    public function __construct() {
        $this->database = new AI_Share_Database();
        $this->meta_box = new AI_Share_Meta_Box();
        
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     *
     * @return void
     */
    private function init_hooks(): void {
        // Add share button to content
        add_filter('the_content', array($this, 'add_share_button_to_content'));
        
        // Add share button to excerpts
        add_filter('the_excerpt', array($this, 'add_share_button_to_excerpt'));
        
        // Enqueue frontend assets
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));
        
        // Register shortcode
        add_shortcode('ai_share', array($this, 'render_share_button_shortcode'));
        
        // AJAX handler for tracking shares
        add_action('wp_ajax_ai_share_track', array($this, 'ajax_track_share'));
        add_action('wp_ajax_nopriv_ai_share_track', array($this, 'ajax_track_share'));
        
        // Add share button to theme hooks
        add_action('wp_footer', array($this, 'add_share_button_scripts'));
        
        // Add sticky button
        add_action('wp_footer', array($this, 'add_sticky_share_button'));
    }

    /**
     * Add share button to content
     *
     * @param string $content Post content.
     * @return string
     */
    public function add_share_button_to_content(string $content): string {
        // Since we now use sticky button by default, don't add regular button to content
        // This prevents duplicate buttons (sticky + content button)
        return $content;
    }

    /**
     * Add share button to excerpt
     *
     * @param string $excerpt Post excerpt.
     * @return string
     */
    public function add_share_button_to_excerpt(string $excerpt): string {
        // Since we now use sticky button by default, don't add regular button to excerpts
        // This prevents duplicate buttons (sticky + excerpt button)
        return $excerpt;
    }

    /**
     * Check if share button should be shown
     *
     * @param int $post_id Post ID.
     * @return bool
     */
    private function should_show_share_button(int $post_id): bool {
        // Check if post type is supported
        $post_type = get_post_type($post_id);
        $supported_types = $this->get_supported_post_types();
        
        if (!in_array($post_type, $supported_types, true)) {
            return false;
        }

        // Check if AI Share is enabled for this post
        if (!$this->meta_box->is_post_enabled($post_id)) {
            return false;
        }

        // Check if content type is enabled globally
        $enable_posts = $this->database->get_setting('enable_posts', '1');
        $enable_pages = $this->database->get_setting('enable_pages', '1');
        $enable_cpts = $this->database->get_setting('enable_cpts', '0');
        
        switch ($post_type) {
            case 'post':
                return (bool) $enable_posts;
            case 'page':
                return (bool) $enable_pages;
            default:
                return (bool) $enable_cpts;
        }
    }

    /**
     * Generate share button HTML
     *
     * @param int $post_id Post ID.
     * @return string
     */
    private function generate_share_button(int $post_id): string {
        // Get settings
        $button_text = $this->database->get_setting('button_text', 'Share with AI');
        $button_style = $this->database->get_setting('button_style', 'default');
        $chatgpt_url = $this->database->get_setting('chatgpt_url', 'https://chat.openai.com/');
        
        // Get prompt
        $prompt = $this->get_prompt_for_post($post_id);
        
        // Get post URL
        $post_url = get_permalink($post_id);
        
        // Build ChatGPT URL
        $share_url = add_query_arg(
            array(
                'prompt' => urlencode($prompt . ' ' . $post_url),
            ),
            $chatgpt_url
        );
        
        // Generate button HTML
        $button_html = sprintf(
            '<div class="ai-share-button ai-share-style-%s" data-post-id="%d">
                <a href="%s" target="_blank" rel="noopener noreferrer" class="ai-share-link" title="%s">
                    <span class="ai-share-icon">🤖</span>
                    <span class="ai-share-text">%s</span>
                </a>
            </div>',
            esc_attr($button_style),
            $post_id,
            esc_url($share_url),
            esc_attr__('Share this content with ChatGPT for analysis', 'ai-share'),
            esc_html($button_text)
        );
        
        return $button_html;
    }

    /**
     * Get prompt for a specific post
     *
     * @param int $post_id Post ID.
     * @return string
     */
    private function get_prompt_for_post(int $post_id): string {
        // Check for custom prompt first
        $custom_prompt = $this->meta_box->get_post_custom_prompt($post_id);
        
        if ($custom_prompt) {
            return $custom_prompt;
        }
        
        // Fall back to global prompt
        return $this->database->get_setting('prompt', 'Please analyze this content and provide insights:');
    }

    /**
     * Get supported post types
     *
     * @return array
     */
    private function get_supported_post_types(): array {
        $supported_types = array();
        
        // Check global settings
        $enable_posts = $this->database->get_setting('enable_posts', '1');
        $enable_pages = $this->database->get_setting('enable_pages', '1');
        $enable_cpts = $this->database->get_setting('enable_cpts', '0');
        
        // Add posts if enabled
        if ($enable_posts) {
            $supported_types[] = 'post';
        }
        
        // Add pages if enabled
        if ($enable_pages) {
            $supported_types[] = 'page';
        }
        
        // Add custom post types if enabled
        if ($enable_cpts) {
            $custom_post_types = get_post_types(array(
                'public' => true,
                '_builtin' => false,
            ));
            
            $supported_types = array_merge($supported_types, $custom_post_types);
        }
        
        return array_unique($supported_types);
    }

    /**
     * Enqueue frontend assets
     *
     * @return void
     */
    public function enqueue_frontend_assets(): void {
        // Only load on pages where share buttons might appear
        if (!$this->should_load_assets()) {
            return;
        }

        wp_enqueue_style(
            'ai-share-frontend',
            AI_SHARE_PLUGIN_URL . 'assets/css/ai-share-frontend.css',
            array(),
            AI_SHARE_VERSION
        );

        wp_enqueue_script(
            'ai-share-frontend',
            AI_SHARE_PLUGIN_URL . 'assets/js/ai-share-frontend.js',
            array('jquery'),
            AI_SHARE_VERSION,
            true
        );

        wp_localize_script(
            'ai-share-frontend',
            'aiShareFrontend',
            array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('ai_share_frontend_nonce'),
                'analyticsEnabled' => (bool) $this->database->get_setting('enable_analytics', '0'),
                'strings' => array(
                    'sharing' => __('Sharing...', 'ai-share'),
                    'shared' => __('Shared successfully!', 'ai-share'),
                    'error' => __('Error sharing content.', 'ai-share'),
                ),
            )
        );
    }

    /**
     * Check if assets should be loaded
     *
     * @return bool
     */
    private function should_load_assets(): bool {
        // Load on single posts/pages
        if (is_singular()) {
            global $post;
            if ($post && $this->should_show_share_button($post->ID)) {
                return true;
            }
        }
        
        // Load on archive pages
        if (is_archive() || is_home() || is_search()) {
            return true;
        }
        
        return false;
    }

    /**
     * Render share button shortcode
     *
     * @param array $atts Shortcode attributes.
     * @return string
     */
    public function render_share_button_shortcode(array $atts = array()): string {
        // Parse attributes
        $atts = shortcode_atts(
            array(
                'post_id' => get_the_ID(),
                'text' => '',
                'style' => '',
            ),
            $atts,
            'ai_share'
        );
        
        $post_id = (int) $atts['post_id'];
        
        // Check if post exists
        if (!$post_id || !get_post($post_id)) {
            return '';
        }
        
        // Check if AI Share is enabled for this post
        if (!$this->should_show_share_button($post_id)) {
            return '';
        }
        
        // Override settings if provided in shortcode
        if ($atts['text']) {
            $this->database->set_setting('button_text', $atts['text']);
        }
        
        if ($atts['style']) {
            $this->database->set_setting('button_style', $atts['style']);
        }
        
        // Generate and return button
        return $this->generate_share_button($post_id);
    }

    /**
     * AJAX track share
     *
     * @return void
     */
    public function ajax_track_share(): void {
        check_ajax_referer('ai_share_frontend_nonce', 'nonce');
        
        $post_id = (int) ($_POST['post_id'] ?? 0);
        
        if (!$post_id || !get_post($post_id)) {
            wp_send_json_error(__('Invalid post ID.', 'ai-share'));
        }
        
        // Check if analytics is enabled
        if (!$this->database->get_setting('enable_analytics', '0')) {
            wp_send_json_success(__('Share tracked.', 'ai-share'));
        }
        
        // Get user information
        $user_ip = $this->get_user_ip();
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        
        // Record the share
        $result = $this->database->record_share($post_id, $user_ip, $user_agent, $referer);
        
        if ($result) {
            wp_send_json_success(__('Share tracked successfully.', 'ai-share'));
        } else {
            wp_send_json_error(__('Error tracking share.', 'ai-share'));
        }
    }

    /**
     * Get user IP address
     *
     * @return string
     */
    private function get_user_ip(): string {
        $ip_keys = array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR');
        
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '';
    }

    /**
     * Add share button scripts to footer
     *
     * @return void
     */
    public function add_share_button_scripts(): void {
        // Only add if we're on a page with share buttons
        if (!$this->should_load_assets()) {
            return;
        }
        
        // Note: Share tracking is now handled entirely by the external JavaScript file
        // This prevents duplicate event handlers and double tracking
    }

    /**
     * Get share button for external use
     *
     * @param int $post_id Post ID.
     * @return string
     */
    public function get_share_button(int $post_id): string {
        if (!$this->should_show_share_button($post_id)) {
            return '';
        }
        
        return $this->generate_share_button($post_id);
    }

    /**
     * Get share URL for external use
     *
     * @param int $post_id Post ID.
     * @return string
     */
    public function get_share_url(int $post_id): string {
        $prompt = $this->get_prompt_for_post($post_id);
        $post_url = get_permalink($post_id);
        $chatgpt_url = $this->database->get_setting('chatgpt_url', 'https://chat.openai.com/');
        
        return add_query_arg(
            array(
                'prompt' => urlencode($prompt . ' ' . $post_url),
            ),
            $chatgpt_url
        );
    }

    /**
     * Check if post has AI Share enabled
     *
     * @param int $post_id Post ID.
     * @return bool
     */
    public function is_post_enabled(int $post_id): bool {
        return $this->should_show_share_button($post_id);
    }

    /**
     * Get share count for a post
     *
     * @param int $post_id Post ID.
     * @return int
     */
    public function get_share_count(int $post_id): int {
        return $this->meta_box->get_post_share_count($post_id);
    }

    /**
     * Get last shared date for a post
     *
     * @param int $post_id Post ID.
     * @return string|null
     */
    public function get_last_shared(int $post_id): ?string {
        return $this->meta_box->get_post_last_shared($post_id);
    }

    /**
     * Add sticky share button to footer
     *
     * @return void
     */
    public function add_sticky_share_button(): void {
        // Only add if we're on a page with share buttons and sticky is enabled
        if (!$this->should_load_assets()) {
            return;
        }

        // Sticky button is always enabled by default
        if (!$this->database->get_setting('sticky_enabled', '1')) {
            return;
        }

        // Only show on single posts/pages
        if (!is_singular()) {
            return;
        }

        // Get current post
        global $post;
        if (!$post || !$this->should_show_share_button($post->ID)) {
            return;
        }

        // Get sticky button settings
        $position = $this->database->get_setting('sticky_position', 'right');
        $vertical = $this->database->get_setting('sticky_vertical', 'middle');
        $button_text = $this->database->get_setting('button_text', 'Share with AI');
        $button_style = $this->database->get_setting('button_style', 'default');

        // Generate sticky button HTML
        $sticky_button = $this->generate_sticky_share_button($post->ID, $position, $vertical, $button_text, $button_style);

        echo $sticky_button;
    }

    /**
     * Generate sticky share button HTML
     *
     * @param int $post_id Post ID.
     * @param string $position Horizontal position (left/right).
     * @param string $vertical Vertical position (top/middle/bottom).
     * @param string $button_text Button text.
     * @param string $button_style Button style.
     * @return string
     */
    private function generate_sticky_share_button(int $post_id, string $position, string $vertical, string $button_text, string $button_style): string {
        $share_url = $this->get_share_url($post_id);
        $position_class = 'ai-share-sticky-' . $position;
        $vertical_class = 'ai-share-sticky-' . $vertical;
        $style_class = 'ai-share-style-' . $button_style;

        return sprintf(
            '<div class="ai-share-sticky-button %s %s %s" data-post-id="%d">
                <a href="%s" class="ai-share-link" target="_blank" rel="noopener noreferrer" title="%s">
                    <span class="ai-share-icon">🤖</span>
                    <span class="ai-share-text">%s</span>
                </a>
            </div>',
            esc_attr($position_class),
            esc_attr($vertical_class),
            esc_attr($style_class),
            $post_id,
            esc_url($share_url),
            esc_attr($button_text),
            esc_html($button_text)
        );
    }
}
