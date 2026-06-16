<?php
/**
 * Plugin Name: AI Share
 * Plugin URI: https://example.com/ai-share
 * Description: Share content with ChatGPT using customizable prompts. Similar to AddToAny but for AI sharing.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ai-share
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * Network: false
 *
 * @package AI_Share
 * @since 1.0.0
 */

declare(strict_types=1);

// Prevent direct access
if (!defined('ABSPATH')) {
    exit('Direct access forbidden.');
}

// Define plugin constants
define('AI_SHARE_VERSION', '1.0.0');
define('AI_SHARE_PLUGIN_FILE', __FILE__);
define('AI_SHARE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AI_SHARE_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AI_SHARE_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main AI Share Plugin Class
 *
 * @since 1.0.0
 */
final class AI_Share_Plugin {

    /**
     * Plugin instance
     *
     * @var AI_Share_Plugin
     */
    private static $instance = null;

    /**
     * Admin class instance
     *
     * @var AI_Share_Admin
     */
    public $admin;

    /**
     * Frontend class instance
     *
     * @var AI_Share_Frontend
     */
    public $frontend;

    /**
     * Database class instance
     *
     * @var AI_Share_Database
     */
    public $database;

    /**
     * Get plugin instance
     *
     * @return AI_Share_Plugin
     */
    public static function get_instance(): AI_Share_Plugin {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
        $this->load_dependencies();
    }

    /**
     * Initialize hooks
     *
     * @return void
     */
    private function init_hooks(): void {
        // Activation and deactivation hooks
        register_activation_hook(AI_SHARE_PLUGIN_FILE, array($this, 'activate'));
        register_deactivation_hook(AI_SHARE_PLUGIN_FILE, array($this, 'deactivate'));

        // Load text domain
        add_action('plugins_loaded', array($this, 'load_textdomain'));

        // Initialize plugin
        add_action('init', array($this, 'init'));

        // Schedule analytics cleanup
        add_action('ai_share_cleanup_analytics', array($this, 'cleanup_old_analytics'));
    }

    /**
     * Load plugin dependencies
     *
     * @return void
     */
    private function load_dependencies(): void {
        // Load required files
        require_once AI_SHARE_PLUGIN_DIR . 'includes/class-ai-share-database.php';
        require_once AI_SHARE_PLUGIN_DIR . 'includes/class-ai-share-admin.php';
        require_once AI_SHARE_PLUGIN_DIR . 'includes/class-ai-share-frontend.php';
        require_once AI_SHARE_PLUGIN_DIR . 'includes/class-ai-share-meta-box.php';
        require_once AI_SHARE_PLUGIN_DIR . 'includes/class-ai-share-settings.php';
    }

    /**
     * Initialize plugin components
     *
     * @return void
     */
    public function init(): void {
        // Initialize database
        $this->database = new AI_Share_Database();

        // Initialize admin functionality
        if (is_admin()) {
            $this->admin = new AI_Share_Admin();
            new AI_Share_Meta_Box();
            new AI_Share_Settings();
        }

        // Initialize frontend functionality
        if (!is_admin() || wp_doing_ajax()) {
            $this->frontend = new AI_Share_Frontend();
        }
    }

    /**
     * Plugin activation
     *
     * @return void
     */
    public function activate(): void {
        // Create database tables and initialize database instance
        $this->database = new AI_Share_Database();
        $this->database->create_tables();

        // Generate PRD file
        $this->generate_prd_file();

        // Set default options
        $this->set_default_options();

        // Schedule analytics cleanup
        $this->schedule_analytics_cleanup();

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation
     *
     * @return void
     */
    public function deactivate(): void {
        // Clear scheduled events
        wp_clear_scheduled_hook('ai_share_cleanup_analytics');

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Load text domain for internationalization
     *
     * @return void
     */
    public function load_textdomain(): void {
        load_plugin_textdomain(
            'ai-share',
            false,
            dirname(AI_SHARE_PLUGIN_BASENAME) . '/languages'
        );
    }

    /**
     * Set default plugin options
     *
     * @return void
     */
    private function set_default_options(): void {
        $default_options = array(
            'ai_share_prompt' => 'Please analyze this content and provide insights:',
            'ai_share_enable_posts' => true,
            'ai_share_enable_pages' => true,
            'ai_share_enable_cpts' => false,
            'ai_share_button_style' => 'default',
            'ai_share_retention_period' => 30,
            'ai_share_button_text' => 'Share with AI',
            'ai_share_enable_analytics' => false,
            'ai_share_sticky_enabled' => true,
            'ai_share_sticky_position' => 'right',
            'ai_share_sticky_vertical' => 'middle',
        );

        foreach ($default_options as $option => $value) {
            if (false === get_option($option)) {
                add_option($option, $value);
            }
        }
    }

    /**
     * Generate PRD file
     *
     * @return void
     */
    private function generate_prd_file(): void {
        $prd_content = $this->get_prd_content();
        $prd_dir = AI_SHARE_PLUGIN_DIR . 'docs';
        
        // Create docs directory if it doesn't exist
        if (!file_exists($prd_dir)) {
            wp_mkdir_p($prd_dir);
        }

        $prd_file = $prd_dir . '/product-requirements-document.md';
        file_put_contents($prd_file, $prd_content);
    }

    /**
     * Get PRD content
     *
     * @return string
     */
    private function get_prd_content(): string {
        return "# AI Share Plugin - Product Requirements Document

## Overview
AI Share is a WordPress plugin that allows users to share content with ChatGPT using customizable prompts. The plugin provides a seamless integration between WordPress content and AI analysis tools.

## Version
1.0.0

## Requirements

### 1. Settings Page
- **ChatGPT Prompt Configuration**: Admin can add a customizable ChatGPT prompt
- **Content Type Control**: Option to enable/disable the feature for:
  - Posts
  - Pages
  - Custom Post Types (CPTs)
- **Button Position**: Option to define button position (above/below content)
- **Button Styling**: Customizable button appearance and text
- **Analytics**: Optional analytics tracking for share interactions

### 2. Per-Post/Page Option
- **Individual Control**: Checkbox in admin editor to enable/disable feature per post/page
- **Meta Box Integration**: Clean integration with WordPress post editor
- **Nonce Security**: Proper security implementation for form handling

### 3. Frontend Functionality
- **Share Button Display**: Conditional display based on settings and individual post settings
- **ChatGPT Integration**: Redirect to ChatGPT with:
  - Admin-defined prompt
  - Post/page URL as part of the prompt
- **Responsive Design**: Mobile-friendly button implementation
- **Accessibility**: WCAG compliant implementation

### 4. Database Handling
- **Custom Tables**: Dedicated database tables for plugin data
- **No WordPress Default Tables**: Avoid using wp_options, wp_postmeta, etc.
- **Efficient Queries**: Optimized database operations
- **Data Integrity**: Proper foreign key relationships and constraints

### 5. Technical Requirements
- **WordPress Standards**: Follow WordPress coding standards and best practices
- **Security**: Implement proper nonce verification, data sanitization, and escaping
- **Performance**: Optimized code with minimal impact on site performance
- **Compatibility**: Support for WordPress 5.0+ and PHP 7.4+
- **Internationalization**: Full i18n support with text domain

### 6. File Structure
```
ai-share/
├── ai-share.php (main plugin file)
├── includes/
│   ├── class-ai-share-database.php
│   ├── class-ai-share-admin.php
│   ├── class-ai-share-frontend.php
│   ├── class-ai-share-meta-box.php
│   └── class-ai-share-settings.php
├── assets/
│   ├── css/
│   │   └── ai-share.css
│   └── js/
│       └── ai-share.js
├── languages/
│   └── ai-share.pot
├── docs/
│   └── product-requirements-document.md
└── readme.txt
```

### 7. Database Schema
- **ai_share_settings**: Plugin configuration data
- **ai_share_posts**: Individual post/page settings
- **ai_share_analytics**: Usage analytics (if enabled)

### 8. Security Considerations
- **Nonce Verification**: All form submissions
- **Capability Checks**: Proper user role verification
- **Data Sanitization**: Input and output sanitization
- **SQL Injection Prevention**: Prepared statements
- **XSS Prevention**: Output escaping

### 9. Performance Considerations
- **Minimal Database Queries**: Efficient data retrieval
- **Asset Optimization**: Minified CSS/JS files
- **Caching**: Appropriate caching strategies
- **Lazy Loading**: Load assets only when needed

### 10. User Experience
- **Intuitive Interface**: Easy-to-use admin settings
- **Visual Feedback**: Clear indication of enabled/disabled states
- **Responsive Design**: Works on all device sizes
- **Accessibility**: Screen reader friendly

## Success Criteria
1. Plugin installs and activates without errors
2. Settings page is fully functional
3. Share buttons appear correctly on enabled content
4. ChatGPT integration works seamlessly
5. No conflicts with other plugins or themes
6. Passes WordPress.org plugin review guidelines
7. Performance impact is minimal (< 100ms load time increase)
8. Security audit passes without issues

## Future Enhancements
- Support for multiple AI platforms
- Advanced analytics dashboard
- Custom button templates
- Social media integration
- A/B testing capabilities
- API endpoints for external integrations";
    }

    /**
     * Schedule analytics cleanup
     *
     * @return void
     */
    private function schedule_analytics_cleanup(): void {
        // Clear any existing schedule
        wp_clear_scheduled_hook('ai_share_cleanup_analytics');

        // Get retention period setting - use default if database not initialized
        $retention_period = 30; // Default value
        if ($this->database) {
            $retention_period = $this->database->get_setting('retention_period', 30);
        }

        // Only schedule if retention period is greater than 0
        if ($retention_period > 0) {
            // Schedule daily cleanup
            if (!wp_next_scheduled('ai_share_cleanup_analytics')) {
                wp_schedule_event(time(), 'daily', 'ai_share_cleanup_analytics');
            }
        }
    }

    /**
     * Cleanup old analytics data
     *
     * @return void
     */
    public function cleanup_old_analytics(): void {
        // Ensure database is initialized
        if (!$this->database) {
            $this->database = new AI_Share_Database();
        }

        // Get retention period setting
        $retention_period = $this->database->get_setting('retention_period', 30);

        // Skip if retention period is 0 (disabled)
        if ($retention_period <= 0) {
            return;
        }

        // Calculate cutoff date
        $cutoff_date = date('Y-m-d H:i:s', strtotime("-{$retention_period} days"));

        // Clean up old analytics data
        $this->database->cleanup_old_analytics($cutoff_date);

        // Log cleanup for debugging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log("AI Share: Cleaned up analytics data older than {$retention_period} days");
        }
    }
}

// Initialize the plugin
function ai_share_init() {
    return AI_Share_Plugin::get_instance();
}

// Start the plugin
ai_share_init();
