<?php
/**
 * AI Share Admin Class
 *
 * Handles all admin-side functionality for the AI Share plugin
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
 * AI Share Admin Class
 *
 * @since 1.0.0
 */
class AI_Share_Admin {

    /**
     * Database instance
     *
     * @var AI_Share_Database
     */
    private $database;

    /**
     * Constructor
     */
    public function __construct() {
        $this->database = new AI_Share_Database();
        
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     *
     * @return void
     */
    private function init_hooks(): void {
        // Admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));
        
        // Admin scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        
        // Plugin action links
        add_filter('plugin_action_links_' . AI_SHARE_PLUGIN_BASENAME, array($this, 'add_plugin_action_links'));
        
        // Admin notices
        add_action('admin_notices', array($this, 'display_admin_notices'));
        
        // AJAX handlers
        add_action('wp_ajax_ai_share_save_settings', array($this, 'ajax_save_settings'));
        add_action('wp_ajax_ai_share_get_analytics', array($this, 'ajax_get_analytics'));
        add_action('wp_ajax_ai_share_cleanup_analytics', array($this, 'ajax_cleanup_analytics'));
        add_action('wp_ajax_ai_share_cleanup_all_analytics', array($this, 'ajax_cleanup_all_analytics'));
    }

    /**
     * Add admin menu
     *
     * @return void
     */
    public function add_admin_menu(): void {
        add_menu_page(
            __('AI Share Settings', 'ai-share'),
            __('AI Share', 'ai-share'),
            'manage_options',
            'ai-share',
            array($this, 'render_settings_page'),
            'dashicons-share',
            30
        );

        add_submenu_page(
            'ai-share',
            __('Settings', 'ai-share'),
            __('Settings', 'ai-share'),
            'manage_options',
            'ai-share',
            array($this, 'render_settings_page')
        );

        add_submenu_page(
            'ai-share',
            __('Analytics', 'ai-share'),
            __('Analytics', 'ai-share'),
            'manage_options',
            'ai-share-analytics',
            array($this, 'render_analytics_page')
        );

        add_submenu_page(
            'ai-share',
            __('Help', 'ai-share'),
            __('Help', 'ai-share'),
            'manage_options',
            'ai-share-help',
            array($this, 'render_help_page')
        );
    }

    /**
     * Enqueue admin assets
     *
     * @param string $hook_suffix Current admin page.
     * @return void
     */
    public function enqueue_admin_assets(string $hook_suffix): void {
        // Only load on plugin pages
        if (strpos($hook_suffix, 'ai-share') === false) {
            return;
        }

        wp_enqueue_style(
            'ai-share-admin',
            AI_SHARE_PLUGIN_URL . 'assets/css/ai-share-admin.css',
            array(),
            AI_SHARE_VERSION
        );

        wp_enqueue_script(
            'ai-share-admin',
            AI_SHARE_PLUGIN_URL . 'assets/js/ai-share-admin.js',
            array('jquery'),
            AI_SHARE_VERSION,
            true
        );

        wp_localize_script(
            'ai-share-admin',
            'aiShareAdmin',
            array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('ai_share_admin_nonce'),
                'strings' => array(
                    'saving' => __('Saving...', 'ai-share'),
                    'saved' => __('Settings saved successfully!', 'ai-share'),
                    'error' => __('Error saving settings.', 'ai-share'),
                    'confirmCleanup' => __('Are you sure you want to delete old analytics data?', 'ai-share'),
                ),
            )
        );
    }

    /**
     * Add plugin action links
     *
     * @param array $links Plugin action links.
     * @return array
     */
    public function add_plugin_action_links(array $links): array {
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            admin_url('admin.php?page=ai-share'),
            __('Settings', 'ai-share')
        );

        array_unshift($links, $settings_link);

        return $links;
    }

    /**
     * Display admin notices
     *
     * @return void
     */
    public function display_admin_notices(): void {
        // Check if tables exist
        if (!$this->database->tables_exist()) {
            echo '<div class="notice notice-error"><p>';
            printf(
                /* translators: %s: plugin name */
                esc_html__('%s: Database tables are missing. Please deactivate and reactivate the plugin.', 'ai-share'),
                '<strong>AI Share</strong>'
            );
            echo '</p></div>';
        }

        // Display success message after settings save
        if (isset($_GET['page']) && $_GET['page'] === 'ai-share' && isset($_GET['settings-updated'])) {
            echo '<div class="notice notice-success is-dismissible"><p>';
            esc_html_e('Settings saved successfully!', 'ai-share');
            echo '</p></div>';
        }
    }

    /**
     * Render settings page
     *
     * @return void
     */
    public function render_settings_page(): void {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'ai-share'));
        }

        // Save settings if form submitted
        $settings_updated = false;
        if (isset($_POST['ai_share_save_settings']) && wp_verify_nonce($_POST['ai_share_nonce'], 'ai_share_settings')) {
            try {
                $this->save_settings();
                $settings_updated = true;
            } catch (Exception $e) {
                // Log error for debugging
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('AI Share Settings Error: ' . $e->getMessage());
                }
            }
        }

        $settings = $this->get_current_settings();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('AI Share Settings', 'ai-share'); ?></h1>
            
            <?php if ($settings_updated): ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e('Settings saved successfully!', 'ai-share'); ?></p>
                </div>
            <?php endif; ?>
            
            <form method="post" action="<?php echo esc_url(admin_url('admin.php?page=ai-share')); ?>">
                <?php wp_nonce_field('ai_share_settings', 'ai_share_nonce'); ?>
                
                <div class="ai-share-settings-container">
                    <!-- General Settings -->
                    <div class="ai-share-settings-section">
                        <h2><?php esc_html_e('General Settings', 'ai-share'); ?></h2>
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="ai_share_prompt"><?php esc_html_e('ChatGPT Prompt', 'ai-share'); ?></label>
                                </th>
                                <td>
                                    <textarea 
                                        name="ai_share_prompt" 
                                        id="ai_share_prompt" 
                                        rows="3" 
                                        class="regular-text"
                                        placeholder="<?php esc_attr_e('Enter the prompt that will be sent to ChatGPT...', 'ai-share'); ?>"
                                    ><?php echo esc_textarea($settings['prompt']); ?></textarea>
                                    <p class="description">
                                        <?php esc_html_e('This prompt will be combined with the post URL when sharing with ChatGPT.', 'ai-share'); ?>
                                    </p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row">
                                    <label for="ai_share_chatgpt_url"><?php esc_html_e('ChatGPT URL', 'ai-share'); ?></label>
                                </th>
                                <td>
                                    <input 
                                        type="url" 
                                        name="ai_share_chatgpt_url" 
                                        id="ai_share_chatgpt_url" 
                                        value="<?php echo esc_url($settings['chatgpt_url']); ?>" 
                                        class="regular-text"
                                    />
                                    <p class="description">
                                        <?php esc_html_e('The URL where users will be redirected to share content with ChatGPT.', 'ai-share'); ?>
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <!-- Content Settings -->
                    <div class="ai-share-settings-section">
                        <h2><?php esc_html_e('Content Settings', 'ai-share'); ?></h2>
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row"><?php esc_html_e('Enable for Content Types', 'ai-share'); ?></th>
                                <td>
                                    <fieldset>
                                        <label>
                                            <input 
                                                type="checkbox" 
                                                name="ai_share_enable_posts" 
                                                value="1" 
                                                <?php checked($settings['enable_posts'], '1'); ?>
                                            />
                                            <?php esc_html_e('Posts', 'ai-share'); ?>
                                        </label>
                                        <br>
                                        <label>
                                            <input 
                                                type="checkbox" 
                                                name="ai_share_enable_pages" 
                                                value="1" 
                                                <?php checked($settings['enable_pages'], '1'); ?>
                                            />
                                            <?php esc_html_e('Pages', 'ai-share'); ?>
                                        </label>
                                        <br>
                                        <label>
                                            <input 
                                                type="checkbox" 
                                                name="ai_share_enable_cpts" 
                                                value="1" 
                                                <?php checked($settings['enable_cpts'], '1'); ?>
                                            />
                                            <?php esc_html_e('Custom Post Types', 'ai-share'); ?>
                                        </label>
                                    </fieldset>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <!-- Button Settings -->
                    <div class="ai-share-settings-section">
                        <h2><?php esc_html_e('Button Settings', 'ai-share'); ?></h2>
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="ai_share_button_text"><?php esc_html_e('Button Text', 'ai-share'); ?></label>
                                </th>
                                <td>
                                    <input 
                                        type="text" 
                                        name="ai_share_button_text" 
                                        id="ai_share_button_text" 
                                        value="<?php echo esc_attr($settings['button_text']); ?>" 
                                        class="regular-text"
                                    />
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row">
                                    <label for="ai_share_button_style"><?php esc_html_e('Button Style', 'ai-share'); ?></label>
                                </th>
                                <td>
                                    <select name="ai_share_button_style" id="ai_share_button_style">
                                        <option value="default" <?php selected($settings['button_style'], 'default'); ?>>
                                            <?php esc_html_e('Default', 'ai-share'); ?>
                                        </option>
                                        <option value="minimal" <?php selected($settings['button_style'], 'minimal'); ?>>
                                            <?php esc_html_e('Minimal', 'ai-share'); ?>
                                        </option>
                                        <option value="rounded" <?php selected($settings['button_style'], 'rounded'); ?>>
                                            <?php esc_html_e('Rounded', 'ai-share'); ?>
                                        </option>
                                    </select>
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row">
                                    <label for="ai_share_sticky_position"><?php esc_html_e('Sticky Button Position', 'ai-share'); ?></label>
                                </th>
                                <td>
                                    <select name="ai_share_sticky_position" id="ai_share_sticky_position">
                                        <option value="left" <?php selected($settings['sticky_position'], 'left'); ?>>
                                            <?php esc_html_e('Left Side', 'ai-share'); ?>
                                        </option>
                                        <option value="right" <?php selected($settings['sticky_position'], 'right'); ?>>
                                            <?php esc_html_e('Right Side', 'ai-share'); ?>
                                        </option>
                                    </select>
                                    <p class="description">
                                        <?php esc_html_e('Choose which side of the page the sticky button should appear on.', 'ai-share'); ?>
                                    </p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row">
                                    <label for="ai_share_sticky_vertical"><?php esc_html_e('Sticky Button Vertical Position', 'ai-share'); ?></label>
                                </th>
                                <td>
                                    <select name="ai_share_sticky_vertical" id="ai_share_sticky_vertical">
                                        <option value="top" <?php selected($settings['sticky_vertical'], 'top'); ?>>
                                            <?php esc_html_e('Top', 'ai-share'); ?>
                                        </option>
                                        <option value="middle" <?php selected($settings['sticky_vertical'], 'middle'); ?>>
                                            <?php esc_html_e('Middle', 'ai-share'); ?>
                                        </option>
                                        <option value="bottom" <?php selected($settings['sticky_vertical'], 'bottom'); ?>>
                                            <?php esc_html_e('Bottom', 'ai-share'); ?>
                                        </option>
                                    </select>
                                    <p class="description">
                                        <?php esc_html_e('Choose the vertical position of the sticky button on the page.', 'ai-share'); ?>
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <!-- Analytics Settings -->
                    <div class="ai-share-settings-section">
                        <h2><?php esc_html_e('Analytics Settings', 'ai-share'); ?></h2>
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row"><?php esc_html_e('Enable Analytics', 'ai-share'); ?></th>
                                <td>
                                    <fieldset>
                                        <label>
                                            <input 
                                                type="checkbox" 
                                                name="ai_share_enable_analytics" 
                                                value="1" 
                                                <?php checked($settings['enable_analytics'], '1'); ?>
                                            />
                                            <?php esc_html_e('Track share interactions', 'ai-share'); ?>
                                        </label>
                                        <p class="description">
                                            <?php esc_html_e('When enabled, the plugin will track when users share content with ChatGPT.', 'ai-share'); ?>
                                        </p>
                                    </fieldset>
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row">
                                    <label for="ai_share_retention_period"><?php esc_html_e('Analytics Retention Period', 'ai-share'); ?></label>
                                </th>
                                <td>
                                    <input 
                                        type="number" 
                                        name="ai_share_retention_period" 
                                        id="ai_share_retention_period" 
                                        value="<?php echo esc_attr($settings['retention_period']); ?>" 
                                        min="0" 
                                        max="3650" 
                                        class="small-text"
                                    />
                                    <span><?php esc_html_e('days', 'ai-share'); ?></span>
                                    <p class="description">
                                        <?php esc_html_e('Analytics data older than this number of days will be automatically deleted. Set to 0 to disable automatic cleanup.', 'ai-share'); ?>
                                    </p>
                                    <p class="description">
                                        <?php esc_html_e('Recommended: 90 days for most sites, 365 days for long-term analysis.', 'ai-share'); ?>
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <p class="submit">
                    <input 
                        type="submit" 
                        name="ai_share_save_settings" 
                        class="button-primary" 
                        value="<?php esc_attr_e('Save Settings', 'ai-share'); ?>"
                    />
                </p>
            </form>
        </div>
        <?php
    }

    /**
     * Render analytics page
     *
     * @return void
     */
    public function render_analytics_page(): void {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'ai-share'));
        }

        $analytics_enabled = $this->database->get_setting('enable_analytics', '0');
        
        if (!$analytics_enabled) {
            echo '<div class="wrap">';
            echo '<h1>' . esc_html__('AI Share Analytics', 'ai-share') . '</h1>';
            echo '<div class="notice notice-warning"><p>';
            printf(
                /* translators: %s: settings page link */
                esc_html__('Analytics are disabled. Please enable them in the %s.', 'ai-share'),
                '<a href="' . admin_url('admin.php?page=ai-share') . '">' . esc_html__('Settings', 'ai-share') . '</a>'
            );
            echo '</p></div>';
            echo '</div>';
            return;
        }

        // Get analytics data
        $total_shares = $this->get_total_shares();
        $recent_shares = $this->get_recent_shares(10);
        $top_posts = $this->get_top_shared_posts(5);
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('AI Share Analytics', 'ai-share'); ?></h1>
            
            <div class="ai-share-analytics-container">
                <!-- Summary Stats -->
                <div class="ai-share-stats-grid">
                    <div class="ai-share-stat-card">
                        <h3><?php esc_html_e('Total Shares', 'ai-share'); ?></h3>
                        <div class="stat-number"><?php echo esc_html($total_shares); ?></div>
                    </div>
                    
                    <div class="ai-share-stat-card">
                        <h3><?php esc_html_e('Active Posts', 'ai-share'); ?></h3>
                        <div class="stat-number"><?php echo esc_html($this->get_active_posts_count()); ?></div>
                    </div>
                </div>

                <!-- Top Shared Posts -->
                <div class="ai-share-analytics-section">
                    <h2><?php esc_html_e('Top Shared Posts', 'ai-share'); ?></h2>
                    <?php if (!empty($top_posts)) : ?>
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('Post', 'ai-share'); ?></th>
                                    <th><?php esc_html_e('Type', 'ai-share'); ?></th>
                                    <th><?php esc_html_e('Shares', 'ai-share'); ?></th>
                                    <th><?php esc_html_e('Last Shared', 'ai-share'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_posts as $post) : ?>
                                    <tr>
                                        <td>
                                            <a href="<?php echo esc_url(get_permalink($post['post_id'])); ?>" target="_blank">
                                                <?php echo esc_html(get_the_title($post['post_id'])); ?>
                                            </a>
                                        </td>
                                        <td><?php echo esc_html($post['post_type']); ?></td>
                                        <td><?php echo esc_html($post['share_count']); ?></td>
                                        <td>
                                            <?php 
                                            if ($post['last_shared']) {
                                                echo esc_html(date_i18n(get_option('date_format'), strtotime($post['last_shared'])));
                                            } else {
                                                esc_html_e('Never', 'ai-share');
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else : ?>
                        <p><?php esc_html_e('No shares recorded yet.', 'ai-share'); ?></p>
                    <?php endif; ?>
                </div>

                <!-- Recent Shares -->
                <div class="ai-share-analytics-section">
                    <h2><?php esc_html_e('Recent Shares', 'ai-share'); ?></h2>
                    <?php if (!empty($recent_shares)) : ?>
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('Post', 'ai-share'); ?></th>
                                    <th><?php esc_html_e('Shared At', 'ai-share'); ?></th>
                                    <th><?php esc_html_e('IP Address', 'ai-share'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_shares as $share) : ?>
                                    <tr>
                                        <td>
                                            <a href="<?php echo esc_url(get_permalink($share['post_id'])); ?>" target="_blank">
                                                <?php echo esc_html(get_the_title($share['post_id'])); ?>
                                            </a>
                                        </td>
                                        <td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($share['shared_at']))); ?></td>
                                        <td><?php echo esc_html($share['user_ip'] ?: __('Unknown', 'ai-share')); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else : ?>
                        <p><?php esc_html_e('No recent shares.', 'ai-share'); ?></p>
                    <?php endif; ?>
                </div>

                <!-- Cleanup Section -->
                <div class="ai-share-analytics-section">
                    <h2><?php esc_html_e('Data Management', 'ai-share'); ?></h2>
                    <p><?php esc_html_e('Clean up analytics data to improve performance.', 'ai-share'); ?></p>
                    
                    <div class="ai-share-cleanup-info">
                        <p><strong><?php esc_html_e('Clean Up Old Data:', 'ai-share'); ?></strong> <?php esc_html_e('Deletes data older than the retention period set in Settings.', 'ai-share'); ?></p>
                        <p><strong><?php esc_html_e('Delete All Analytics Data:', 'ai-share'); ?></strong> <?php esc_html_e('Deletes ALL analytics data regardless of age. Use with caution!', 'ai-share'); ?></p>
                    </div>
                    <button type="button" class="button" id="ai-share-cleanup-analytics">
                        <?php esc_html_e('Clean Up Old Data', 'ai-share'); ?>
                    </button>
                    
                    <button type="button" class="button button-secondary" id="ai-share-cleanup-all" style="margin-left: 10px;">
                        <?php esc_html_e('Delete All Analytics Data', 'ai-share'); ?>
                    </button>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render help page
     *
     * @return void
     */
    public function render_help_page(): void {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'ai-share'));
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('AI Share Help', 'ai-share'); ?></h1>
            
            <div class="ai-share-help-container">
                <h2><?php esc_html_e('Getting Started', 'ai-share'); ?></h2>
                <p><?php esc_html_e('AI Share allows your visitors to easily share your content with ChatGPT for analysis and insights. The plugin features a sticky share button that remains visible while users scroll through your content.', 'ai-share'); ?></p>
                
                <h3><?php esc_html_e('Setup Steps', 'ai-share'); ?></h3>
                <ol>
                    <li><?php esc_html_e('Configure your ChatGPT prompt in the Settings page', 'ai-share'); ?></li>
                    <li><?php esc_html_e('Enable the feature for your desired content types (posts, pages, custom post types)', 'ai-share'); ?></li>
                    <li><?php esc_html_e('Customize the button text and styling', 'ai-share'); ?></li>
                    <li><?php esc_html_e('Configure sticky button position (left/right side, top/middle/bottom)', 'ai-share'); ?></li>
                    <li><?php esc_html_e('Optionally enable analytics to track usage', 'ai-share'); ?></li>
                </ol>
                
                <h3><?php esc_html_e('Sticky Button Features', 'ai-share'); ?></h3>
                <ul>
                    <li><?php esc_html_e('Icon-only display with hover tooltip showing button text', 'ai-share'); ?></li>
                    <li><?php esc_html_e('Configurable positioning (left/right side, top/middle/bottom)', 'ai-share'); ?></li>
                    <li><?php esc_html_e('Multiple styling options (default, minimal, rounded)', 'ai-share'); ?></li>
                    <li><?php esc_html_e('Responsive design that adapts to mobile devices', 'ai-share'); ?></li>
                    <li><?php esc_html_e('Analytics tracking for share interactions', 'ai-share'); ?></li>
                </ul>
                
                <h3><?php esc_html_e('Per-Post Settings', 'ai-share'); ?></h3>
                <p><?php esc_html_e('You can enable or disable AI Share for individual posts and pages using the meta box in the post editor. You can also set custom prompts for specific content.', 'ai-share'); ?></p>
                
                <h3><?php esc_html_e('Shortcode Usage', 'ai-share'); ?></h3>
                <p><?php esc_html_e('You can manually add the share button anywhere using the shortcode:', 'ai-share'); ?></p>
                <code>[ai_share]</code>
                
                <h3><?php esc_html_e('Template Usage', 'ai-share'); ?></h3>
                <p><?php esc_html_e('You can also add the share button in your theme templates using:', 'ai-share'); ?></p>
                <code>&lt;?php echo do_shortcode('[ai_share]'); ?&gt;</code>
                
                <h3><?php esc_html_e('Analytics', 'ai-share'); ?></h3>
                <p><?php esc_html_e('Track share interactions with detailed analytics including share counts, user information, and retention period management for data cleanup.', 'ai-share'); ?></p>
                
                <h2><?php esc_html_e('Support & Contact', 'ai-share'); ?></h2>
                <p><?php esc_html_e('For support, documentation, and custom development services:', 'ai-share'); ?></p>
                <ul>
                    <li><strong><?php esc_html_e('Website:', 'ai-share'); ?></strong> <a href="https://thrivemattic.com/" target="_blank" rel="noopener noreferrer">https://thrivemattic.com/</a></li>
                    <li><strong><?php esc_html_e('Contact:', 'ai-share'); ?></strong> <a href="https://thrivemattic.com/contact/" target="_blank" rel="noopener noreferrer">https://thrivemattic.com/contact/</a></li>
                </ul>
                
                <h2><?php esc_html_e('Features', 'ai-share'); ?></h2>
                <ul>
                    <li><?php esc_html_e('Sticky share button with customizable positioning', 'ai-share'); ?></li>
                    <li><?php esc_html_e('Icon-only design with hover tooltips', 'ai-share'); ?></li>
                    <li><?php esc_html_e('Multiple button styles (default, minimal, rounded)', 'ai-share'); ?></li>
                    <li><?php esc_html_e('Per-post/page enable/disable options', 'ai-share'); ?></li>
                    <li><?php esc_html_e('Custom ChatGPT prompts', 'ai-share'); ?></li>
                    <li><?php esc_html_e('Analytics tracking and reporting', 'ai-share'); ?></li>
                    <li><?php esc_html_e('Responsive design for all devices', 'ai-share'); ?></li>
                    <li><?php esc_html_e('Custom database tables for data integrity', 'ai-share'); ?></li>
                    <li><?php esc_html_e('WordPress coding standards compliance', 'ai-share'); ?></li>
                    <li><?php esc_html_e('Security best practices implementation', 'ai-share'); ?></li>
                </ul>
            </div>
        </div>
        <?php
    }

    /**
     * Save settings
     *
     * @return void
     */
    private function save_settings(): void {
        // Ensure database is initialized
        if (!$this->database) {
            $this->database = new AI_Share_Database();
        }

        $settings = array(
            'prompt' => sanitize_textarea_field($_POST['ai_share_prompt'] ?? ''),
            'chatgpt_url' => esc_url_raw($_POST['ai_share_chatgpt_url'] ?? ''),
            'enable_posts' => isset($_POST['ai_share_enable_posts']) ? '1' : '0',
            'enable_pages' => isset($_POST['ai_share_enable_pages']) ? '1' : '0',
            'enable_cpts' => isset($_POST['ai_share_enable_cpts']) ? '1' : '0',
            'button_text' => sanitize_text_field($_POST['ai_share_button_text'] ?? ''),
            'button_style' => sanitize_text_field($_POST['ai_share_button_style'] ?? 'default'),
            'sticky_enabled' => '1', // Always enabled by default
            'sticky_position' => sanitize_text_field($_POST['ai_share_sticky_position'] ?? 'right'),
            'sticky_vertical' => sanitize_text_field($_POST['ai_share_sticky_vertical'] ?? 'middle'),
            'enable_analytics' => isset($_POST['ai_share_enable_analytics']) ? '1' : '0',
            'retention_period' => $this->sanitize_retention_period($_POST['ai_share_retention_period'] ?? '30'),
        );

        // Ensure database tables exist
        if (!$this->database->tables_exist()) {
            $this->database->create_tables();
        }

        foreach ($settings as $key => $value) {
            $this->database->set_setting($key, $value);
        }

        // Reschedule analytics cleanup if retention period changed
        $old_retention = $this->database->get_setting('retention_period', '30');
        if ($old_retention !== $settings['retention_period']) {
            $this->reschedule_analytics_cleanup($old_retention, $settings['retention_period']);
        }
    }

    /**
     * Get current settings
     *
     * @return array
     */
    private function get_current_settings(): array {
        return array(
            'prompt' => $this->database->get_setting('prompt', 'Please analyze this content and provide insights:'),
            'chatgpt_url' => $this->database->get_setting('chatgpt_url', 'https://chat.openai.com/'),
            'enable_posts' => $this->database->get_setting('enable_posts', '1'),
            'enable_pages' => $this->database->get_setting('enable_pages', '1'),
            'enable_cpts' => $this->database->get_setting('enable_cpts', '0'),
            'button_text' => $this->database->get_setting('button_text', 'Share with AI'),
            'button_style' => $this->database->get_setting('button_style', 'default'),
            'sticky_enabled' => $this->database->get_setting('sticky_enabled', '1'),
            'sticky_position' => $this->database->get_setting('sticky_position', 'right'),
            'sticky_vertical' => $this->database->get_setting('sticky_vertical', 'middle'),
            'enable_analytics' => $this->database->get_setting('enable_analytics', '0'),
            'retention_period' => $this->database->get_setting('retention_period', '30'),
        );
    }

    /**
     * Get total shares
     *
     * @return int
     */
    private function get_total_shares(): int {
        global $wpdb;
        
        $table = $this->database->get_tables()['analytics'];
        $count = $wpdb->get_var("SELECT COUNT(*) FROM $table");
        
        return (int) $count;
    }

    /**
     * Get recent shares
     *
     * @param int $limit Number of records to return.
     * @return array
     */
    private function get_recent_shares(int $limit = 10): array {
        global $wpdb;
        
        $table = $this->database->get_tables()['analytics'];
        
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table ORDER BY shared_at DESC LIMIT %d",
                $limit
            ),
            ARRAY_A
        );
        
        return $results ?: array();
    }

    /**
     * Sanitize retention period
     *
     * @param string $value Retention period value.
     * @return string
     */
    private function sanitize_retention_period(string $value): string {
        $retention = intval($value);
        
        // Allow 0 (disabled) or between 1 and 3650 days (10 years max)
        if ($retention === 0 || ($retention >= 1 && $retention <= 3650)) {
            return (string) $retention;
        }
        
        return '30'; // Default fallback
    }

    /**
     * Reschedule analytics cleanup when retention period changes
     *
     * @param string $old_retention Previous retention period.
     * @param string $new_retention New retention period.
     * @return void
     */
    private function reschedule_analytics_cleanup(string $old_retention, string $new_retention): void {
        // Clear existing schedule
        wp_clear_scheduled_hook('ai_share_cleanup_analytics');

        // Schedule new cleanup if retention period > 0
        if (intval($new_retention) > 0) {
            if (!wp_next_scheduled('ai_share_cleanup_analytics')) {
                wp_schedule_event(time(), 'daily', 'ai_share_cleanup_analytics');
            }
        }
    }

    /**
     * Get top shared posts
     *
     * @param int $limit Number of records to return.
     * @return array
     */
    private function get_top_shared_posts(int $limit = 5): array {
        global $wpdb;
        
        $table = $this->database->get_tables()['posts'];
        
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE share_count > 0 ORDER BY share_count DESC LIMIT %d",
                $limit
            ),
            ARRAY_A
        );
        
        return $results ?: array();
    }

    /**
     * Get active posts count
     *
     * @return int
     */
    private function get_active_posts_count(): int {
        global $wpdb;
        
        $table = $this->database->get_tables()['posts'];
        $count = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE enabled = 1");
        
        return (int) $count;
    }

    /**
     * AJAX save settings
     *
     * @return void
     */
    public function ajax_save_settings(): void {
        check_ajax_referer('ai_share_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions.', 'ai-share'));
        }

        $settings = json_decode(stripslashes($_POST['settings']), true);
        
        if (!$settings) {
            wp_send_json_error(__('Invalid settings data.', 'ai-share'));
        }

        foreach ($settings as $key => $value) {
            $this->database->set_setting($key, $value);
        }

        wp_send_json_success(__('Settings saved successfully!', 'ai-share'));
    }

    /**
     * AJAX get analytics
     *
     * @return void
     */
    public function ajax_get_analytics(): void {
        check_ajax_referer('ai_share_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions.', 'ai-share'));
        }

        $data = array(
            'total_shares' => $this->get_total_shares(),
            'recent_shares' => $this->get_recent_shares(5),
            'top_posts' => $this->get_top_shared_posts(5),
        );

        wp_send_json_success($data);
    }

    /**
     * AJAX cleanup analytics
     *
     * @return void
     */
    public function ajax_cleanup_analytics(): void {
        check_ajax_referer('ai_share_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions.', 'ai-share'));
        }

        // Get retention period from settings, default to 30 days
        $retention_period = (int) $this->database->get_setting('retention_period', '30');
        
        // Calculate cutoff date
        $cutoff_date = date('Y-m-d H:i:s', strtotime("-{$retention_period} days"));
        
        // Log cleanup attempt for debugging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log("AI Share AJAX Cleanup: Retention period = {$retention_period} days, Cutoff date = {$cutoff_date}");
        }
        
        $deleted_count = $this->database->cleanup_old_analytics($cutoff_date);

        // Log result for debugging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log("AI Share AJAX Cleanup: Deleted {$deleted_count} records");
        }

        wp_send_json_success(
            sprintf(
                /* translators: %d: number of deleted records */
                _n('%d record deleted.', '%d records deleted.', $deleted_count, 'ai-share'),
                $deleted_count
            )
        );
    }

    /**
     * AJAX cleanup all analytics
     *
     * @return void
     */
    public function ajax_cleanup_all_analytics(): void {
        check_ajax_referer('ai_share_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions.', 'ai-share'));
        }

        global $wpdb;
        $table = $this->database->get_tables()['analytics'];
        
        // Delete all analytics data
        $deleted_count = $wpdb->query("DELETE FROM {$table}");

        // Reset share counts in posts table
        $posts_table = $this->database->get_tables()['posts'];
        $wpdb->query("UPDATE {$posts_table} SET share_count = 0, last_shared = NULL");

        // Log cleanup for debugging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log("AI Share AJAX Cleanup All: Deleted {$deleted_count} records");
        }

        wp_send_json_success(
            sprintf(
                /* translators: %d: number of records deleted */
                _n('%d record deleted.', '%d records deleted.', $deleted_count, 'ai-share'),
                $deleted_count
            )
        );
    }
}
