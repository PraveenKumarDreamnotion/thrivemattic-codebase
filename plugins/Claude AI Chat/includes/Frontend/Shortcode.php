<?php
/**
 * Shortcode handler
 *
 * @package WPClaudeAssistant
 */

namespace WPClaudeAssistant\Frontend;

/**
 * Shortcode class
 */
class Shortcode {

    /**
     * Plugin instance
     *
     * @var \WPClaudeAssistant\Plugin
     */
    private $plugin;

    /**
     * Session instance
     *
     * @var Session
     */
    protected $session;

    /**
     * Get session instance
     *
     * @return Session
     */
    public function get_session() {
        return $this->session;
    }

    /**
     * Constructor
     *
     * @param \WPClaudeAssistant\Plugin $plugin Plugin instance.
     */
    public function __construct( $plugin ) {
        $this->plugin = $plugin;
        $this->session = new Session();
        $this->session->init();
    }

    /**
     * Register shortcode
     */
    public function register() {
        add_shortcode( 'wp_claude_assistant', array( $this, 'render' ) );
    }

    /**
     * Render shortcode
     *
     * @return string
     */
    public function render() {
        if ( ! $this->plugin->get_claude()->is_configured() ) {
            return '<p class="wp-claude-error">' . 
                   esc_html__( 'Claude API is not configured.', 'wp-claude-assistant' ) . 
                   '</p>';
        }

        wp_enqueue_style( 'wp-claude-assistant' );
        wp_enqueue_style( 'wp-claude-prism' );
        wp_enqueue_script( 'wp-claude-prism' );
        wp_enqueue_script( 'wp-claude-assistant' );

        ob_start();
        include WP_CLAUDE_ASSISTANT_PATH . 'templates/chat.php';
        return ob_get_clean();
    }
} 