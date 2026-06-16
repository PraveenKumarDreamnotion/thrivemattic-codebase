<?php
/**
 * Admin settings handler
 *
 * @package WPClaudeAssistant
 */

namespace WPClaudeAssistant\Admin;

/**
 * Settings class
 */
class Settings {

    /**
     * Settings group name
     */
    const SETTINGS_GROUP = 'wp_claude_assistant_settings';

    /**
     * Options name in wp_options table
     */
    const OPTIONS_NAME = 'wp_claude_assistant_options';

    /**
     * Initialize the settings
     */
    public function init() {
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    /**
     * Add settings page to admin menu
     */
    public function add_settings_page() {
        // Main menu
        add_menu_page(
            __( 'WP Claude Assistant', 'wp-claude-assistant' ),
            __( 'WP Claude Assistant', 'wp-claude-assistant' ),
            'manage_options',
            'wp-claude-assistant',
            array( $this, 'render_settings_page' ),
            'dashicons-format-chat',
            30
        );

        // Settings submenu (same as main menu)
        add_submenu_page(
            'wp-claude-assistant',
            __( 'Settings', 'wp-claude-assistant' ),
            __( 'Settings', 'wp-claude-assistant' ),
            'manage_options',
            'wp-claude-assistant',
            array( $this, 'render_settings_page' )
        );

        // Usage Stats submenu
        add_submenu_page(
            'wp-claude-assistant',
            __( 'Usage Stats', 'wp-claude-assistant' ),
            __( 'Usage Stats', 'wp-claude-assistant' ),
            'manage_options',
            'wp-claude-assistant-stats',
            array( $this, 'render_stats_page' )
        );

        // Prompt Rules submenu
        add_submenu_page(
            'wp-claude-assistant',
            __( 'Prompt Rules', 'wp-claude-assistant' ),
            __( 'Prompt Rules', 'wp-claude-assistant' ),
            'manage_options',
            'wp-claude-assistant-rules',
            array( $this, 'render_rules_page' )
        );

        // Session Logs submenu
        add_submenu_page(
            'wp-claude-assistant',
            __( 'Session Logs', 'wp-claude-assistant' ),
            __( 'Session Logs', 'wp-claude-assistant' ),
            'manage_options',
            'wp-claude-assistant-logs',
            array( $this, 'render_logs_page' )
        );
    }

    /**
     * Register settings
     */
    public function register_settings() {
        register_setting(
            self::SETTINGS_GROUP,
            self::OPTIONS_NAME,
            array( $this, 'sanitize_settings' )
        );

        // API Settings Section
        add_settings_section(
            'api_settings',
            __( 'API Settings', 'wp-claude-assistant' ),
            array( $this, 'render_api_section' ),
            'wp-claude-assistant'
        );

        // Usage Settings Section
        add_settings_section(
            'usage_settings',
            __( 'Usage Settings', 'wp-claude-assistant' ),
            array( $this, 'render_usage_section' ),
            'wp-claude-assistant'
        );

        // Register settings fields
        add_settings_field(
            'api_key',
            __( 'Claude API Key', 'wp-claude-assistant' ),
            array( $this, 'render_api_key_field' ),
            'wp-claude-assistant',
            'api_settings'
        );

        add_settings_field(
            'usage_limit',
            __( 'Daily Usage Limit', 'wp-claude-assistant' ),
            array( $this, 'render_usage_limit_field' ),
            'wp-claude-assistant',
            'usage_settings'
        );

        add_settings_field(
            'session_timeout',
            __( 'Session Timeout (seconds)', 'wp-claude-assistant' ),
            array( $this, 'render_session_timeout_field' ),
            'wp-claude-assistant',
            'usage_settings'
        );

        // Add Prompt Rules settings
        register_setting(
            'wp_claude_assistant_rules',
            Rules::RULES_OPTION,
            array( $this, 'sanitize_rules' )
        );

        add_settings_section(
            'prompt_rules',
            __( 'Prompt Rules', 'wp-claude-assistant' ),
            array( $this, 'render_rules_section' ),
            'wp-claude-assistant-rules'
        );

        add_settings_field(
            'system_prompt',
            __( 'System Prompt', 'wp-claude-assistant' ),
            array( $this, 'render_system_prompt_field' ),
            'wp-claude-assistant-rules',
            'prompt_rules'
        );
    }

    /**
     * Render settings page
     */
    public function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $options = get_option( self::OPTIONS_NAME );
        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
            <form action="options.php" method="post">
                <?php
                settings_fields( self::SETTINGS_GROUP );
                do_settings_sections( 'wp-claude-assistant' );
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    /**
     * Render API section description
     */
    public function render_api_section() {
        echo '<p>' . esc_html__( 'Configure your Claude AI API settings.', 'wp-claude-assistant' ) . '</p>';
    }

    /**
     * Render usage section description
     */
    public function render_usage_section() {
        echo '<p>' . esc_html__( 'Configure usage limits and session settings.', 'wp-claude-assistant' ) . '</p>';
    }

    /**
     * Render API key field
     */
    public function render_api_key_field() {
        $options = get_option( self::OPTIONS_NAME );
        ?>
        <input type="password" 
               id="api_key" 
               name="<?php echo esc_attr( self::OPTIONS_NAME ); ?>[api_key]" 
               value="<?php echo esc_attr( $options['api_key'] ?? '' ); ?>" 
               class="regular-text">
        <?php
    }

    /**
     * Render usage limit field
     */
    public function render_usage_limit_field() {
        $options = get_option( self::OPTIONS_NAME );
        ?>
        <input type="number" 
               id="usage_limit" 
               name="<?php echo esc_attr( self::OPTIONS_NAME ); ?>[usage_limit]" 
               value="<?php echo esc_attr( $options['usage_limit'] ?? 50 ); ?>" 
               min="1" 
               max="1000">
        <?php
    }

    /**
     * Render session timeout field
     */
    public function render_session_timeout_field() {
        $options = get_option( self::OPTIONS_NAME );
        ?>
        <input type="number" 
               id="session_timeout" 
               name="<?php echo esc_attr( self::OPTIONS_NAME ); ?>[session_timeout]" 
               value="<?php echo esc_attr( $options['session_timeout'] ?? 3600 ); ?>" 
               min="300" 
               max="86400">
        <p class="description">
            <?php esc_html_e( 'Time in seconds before the chat session expires (300-86400)', 'wp-claude-assistant' ); ?>
        </p>
        <?php
    }

    /**
     * Sanitize settings
     *
     * @param array $input The input array to sanitize.
     * @return array
     */
    public function sanitize_settings( $input ) {
        $sanitized = array();

        if ( isset( $input['api_key'] ) ) {
            $sanitized['api_key'] = sanitize_text_field( $input['api_key'] );
        }

        if ( isset( $input['usage_limit'] ) ) {
            $sanitized['usage_limit'] = absint( $input['usage_limit'] );
            if ( $sanitized['usage_limit'] < 1 ) {
                $sanitized['usage_limit'] = 50;
            }
        }

        if ( isset( $input['session_timeout'] ) ) {
            $sanitized['session_timeout'] = absint( $input['session_timeout'] );
            if ( $sanitized['session_timeout'] < 300 || $sanitized['session_timeout'] > 86400 ) {
                $sanitized['session_timeout'] = 3600;
            }
        }

        return $sanitized;
    }

    /**
     * Render usage stats page
     */
    public function render_stats_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
            <div class="wp-claude-stats">
                <?php
                // Get usage stats from database
                $stats = get_option( 'wp_claude_assistant_stats', array(
                    'total_messages' => 0,
                    'total_tokens' => 0,
                    'daily_usage' => array(),
                ) );
                ?>
                <div class="stats-overview">
                    <h2><?php esc_html_e( 'Overview', 'wp-claude-assistant' ); ?></h2>
                    <p><?php printf( __( 'Total Messages: %d', 'wp-claude-assistant' ), $stats['total_messages'] ); ?></p>
                    <p><?php printf( __( 'Total Tokens Used: %d', 'wp-claude-assistant' ), $stats['total_tokens'] ); ?></p>
                </div>
                <div class="stats-daily">
                    <h2><?php esc_html_e( 'Daily Usage', 'wp-claude-assistant' ); ?></h2>
                    <?php
                    if ( empty( $stats['daily_usage'] ) ) {
                        echo '<p>' . esc_html__( 'No usage data available yet.', 'wp-claude-assistant' ) . '</p>';
                    } else {
                        // Display daily usage stats
                        foreach ( $stats['daily_usage'] as $date => $usage ) {
                            printf(
                                '<p>%s: %d messages, %d tokens</p>',
                                esc_html( $date ),
                                esc_html( $usage['messages'] ),
                                esc_html( $usage['tokens'] )
                            );
                        }
                    }
                    ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render prompt rules page
     */
    public function render_rules_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <?php settings_errors('wp_claude_assistant_rules'); ?>
            <form method="post" action="options.php">
                <?php
                settings_fields('wp_claude_assistant_rules');
                do_settings_sections('wp-claude-assistant-rules');
                submit_button();
                ?>
            </form>
            <hr>
            <h2><?php esc_html_e('Prompt Change History', 'wp-claude-assistant'); ?></h2>
            <?php $this->render_prompt_logs(); ?>
        </div>
        <?php
    }

    /**
     * Render session logs page
     */
    public function render_logs_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
            <div class="wp-claude-logs">
                <?php
                // Get session logs from database
                $logs = get_option( 'wp_claude_assistant_logs', array() );
                
                if ( empty( $logs ) ) {
                    echo '<p>' . esc_html__( 'No logs available.', 'wp-claude-assistant' ) . '</p>';
                } else {
                    echo '<table class="widefat">';
                    echo '<thead><tr>';
                    echo '<th>' . esc_html__( 'Time', 'wp-claude-assistant' ) . '</th>';
                    echo '<th>' . esc_html__( 'Session ID', 'wp-claude-assistant' ) . '</th>';
                    echo '<th>' . esc_html__( 'User', 'wp-claude-assistant' ) . '</th>';
                    echo '<th>' . esc_html__( 'Action', 'wp-claude-assistant' ) . '</th>';
                    echo '<th>' . esc_html__( 'Details', 'wp-claude-assistant' ) . '</th>';
                    echo '</tr></thead><tbody>';
                    
                    foreach ( $logs as $log ) {
                        printf(
                            '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
                            esc_html( date( 'Y-m-d H:i:s', $log['time'] ) ),
                            esc_html( $log['session_id'] ),
                            esc_html( $log['user'] ),
                            esc_html( $log['action'] ),
                            esc_html( $log['details'] )
                        );
                    }
                    
                    echo '</tbody></table>';
                }
                ?>
            </div>
        </div>
        <?php
    }

    /**
     * Render rules section description
     */
    public function render_rules_section() {
        echo '<p>' . esc_html__( 'Configure how the AI assistant behaves and responds.', 'wp-claude-assistant' ) . '</p>';
    }

    /**
     * Render system prompt field
     */
    public function render_system_prompt_field() {
        $rules = Rules::get_rules();
        ?>
        <textarea 
            name="wp_claude_assistant_rules[system_prompt]" 
            rows="10" 
            class="large-text code"
            placeholder="<?php esc_attr_e( 'Additional instructions for the AI...', 'wp-claude-assistant' ); ?>"
        ><?php echo esc_textarea( $rules['system_prompt'] ); ?></textarea>
        <p class="description">
            <?php esc_html_e( 'Additional instructions to customize AI behavior. These will be added to the base system prompt.', 'wp-claude-assistant' ); ?>
        </p>
        <?php
    }

    /**
     * Sanitize rules
     *
     * @param array $input The input array to sanitize.
     * @return array
     */
    public function sanitize_rules($input) {
        // Basic sanitization
        $sanitized = array(
            'system_prompt' => '',
            'context_rules' => array(),
            'filters' => array(),
        );

        // Sanitize system prompt
        if (isset($input['system_prompt'])) {
            $prompt = wp_strip_all_tags(trim($input['system_prompt']));
            
            // Truncate if too long
            if (strlen($prompt) > 1000) {
                $prompt = substr($prompt, 0, 1000);
            }

            // Remove potentially harmful content
            $forbidden = array('<?php', '<?=', '<!--', '<script');
            foreach ($forbidden as $term) {
                $prompt = str_ireplace($term, '', $prompt);
            }

            $sanitized['system_prompt'] = $prompt;
        }

        // Log the change if different
        $old_value = get_option(Rules::RULES_OPTION);
        if (isset($old_value['system_prompt']) && $old_value['system_prompt'] !== $sanitized['system_prompt']) {
            Rules::log_prompt_change($old_value['system_prompt'], $sanitized['system_prompt']);
        }

        add_settings_error(
            'wp_claude_assistant_rules',
            'prompt_updated',
            __('Prompt rules updated successfully.', 'wp-claude-assistant'),
            'success'
        );

        return $sanitized;
    }

    /**
     * View prompt change logs
     */
    public function render_prompt_logs() {
        $logs = get_option(Rules::PROMPT_LOG_OPTION, array());
        if (empty($logs)) {
            echo '<p>' . esc_html__('No prompt changes logged yet.', 'wp-claude-assistant') . '</p>';
            return;
        }

        echo '<table class="widefat">';
        echo '<thead><tr>';
        echo '<th>' . esc_html__('Date', 'wp-claude-assistant') . '</th>';
        echo '<th>' . esc_html__('User', 'wp-claude-assistant') . '</th>';
        echo '<th>' . esc_html__('Changes', 'wp-claude-assistant') . '</th>';
        echo '</tr></thead><tbody>';

        foreach (array_reverse($logs) as $log) {
            $user = get_userdata($log['user_id']);
            printf(
                '<tr><td>%s</td><td>%s</td><td>%s</td></tr>',
                esc_html(date('Y-m-d H:i:s', $log['time'])),
                esc_html($user ? $user->display_name : 'Unknown'),
                wp_kses_post(wp_text_diff($log['old_prompt'], $log['new_prompt']))
            );
        }

        echo '</tbody></table>';
    }
} 