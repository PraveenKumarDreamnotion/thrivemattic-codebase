<div class="wrap">
    <h1><?php esc_html_e('Prompt Optimizer Settings', 'prompt-optimizer'); ?></h1>
    
    <form method="post" action="options.php">
        <?php
        settings_fields('prompt_optimizer_settings');
        do_settings_sections('prompt_optimizer');
        ?>
        
        <div class="ai-settings-section">
            <h2><?php esc_html_e('AI Integration', 'prompt-optimizer'); ?></h2>
            <p class="description">
                <?php esc_html_e('Enable AI-powered analysis by adding your OpenAI API key. Get your API key from', 'prompt-optimizer'); ?>
                <a href="https://platform.openai.com/account/api-keys" target="_blank">OpenAI's website</a>.
            </p>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <?php esc_html_e('Enable AI Analysis', 'prompt-optimizer'); ?>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" name="prompt_optimizer_enable_ai" 
                                value="1" <?php checked(get_option('prompt_optimizer_enable_ai'), 1); ?>>
                            <?php esc_html_e('Use AI to enhance prompt analysis', 'prompt-optimizer'); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <?php esc_html_e('OpenAI API Key', 'prompt-optimizer'); ?>
                    </th>
                    <td>
                        <input type="password" name="prompt_optimizer_openai_key" 
                            value="<?php echo esc_attr(get_option('prompt_optimizer_openai_key')); ?>" 
                            class="regular-text">
                        <p class="description">
                            <?php esc_html_e('Your API key will be stored securely.', 'prompt-optimizer'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <?php esc_html_e('AI Model', 'prompt-optimizer'); ?>
                    </th>
                    <td>
                        <select name="prompt_optimizer_ai_model">
                            <option value="gpt-4" <?php selected(get_option('prompt_optimizer_ai_model'), 'gpt-4'); ?>>
                                GPT-4 (Most accurate)
                            </option>
                            <option value="gpt-3.5-turbo" <?php selected(get_option('prompt_optimizer_ai_model'), 'gpt-3.5-turbo'); ?>>
                                GPT-3.5 Turbo (Faster, more economical)
                            </option>
                        </select>
                    </td>
                </tr>
            </table>
        </div>
        
        <?php submit_button(); ?>
    </form>
    
    <?php if (get_option('prompt_optimizer_enable_ai')): ?>
        <div class="api-usage-section">
            <h2><?php esc_html_e('API Usage Statistics', 'prompt-optimizer'); ?></h2>
            <?php
            try {
                require_once PROMPT_OPTIMIZER_PLUGIN_DIR . 'includes/class-openai-client.php';
                
                try {
                    $openai_client = new OpenAI_Client();
                    $usage_stats = $openai_client->get_usage_stats();
                    
                    if ($usage_stats['current_month']):
                        $current_month = $usage_stats['current_month'];
                        $last_month = $usage_stats['last_month'];
            ?>
                <div class="usage-stats-container">
                    <div class="usage-stats-grid">
                        <div class="usage-stat-card current-month">
                            <h3><?php echo esc_html(date('F Y')); ?></h3>
                            <div class="stat-item">
                                <span class="stat-label"><?php esc_html_e('Total Tokens', 'prompt-optimizer'); ?></span>
                                <span class="stat-value"><?php echo number_format($current_month['total_tokens']); ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label"><?php esc_html_e('Estimated Cost', 'prompt-optimizer'); ?></span>
                                <span class="stat-value">$<?php echo number_format($current_month['cost'], 4); ?></span>
                            </div>
                        </div>

                        <div class="usage-stat-card last-month">
                            <h3><?php echo esc_html(date('F Y', strtotime('-1 month'))); ?></h3>
                            <div class="stat-item">
                                <span class="stat-label"><?php esc_html_e('Total Tokens', 'prompt-optimizer'); ?></span>
                                <span class="stat-value"><?php echo number_format($last_month['total_tokens']); ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label"><?php esc_html_e('Total Cost', 'prompt-optimizer'); ?></span>
                                <span class="stat-value">$<?php echo number_format($last_month['cost'], 4); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php 
                    else:
                        echo '<p>' . esc_html__('No API usage data available.', 'prompt-optimizer') . '</p>';
                    endif;
                } catch (Exception $e) {
                    echo '<div class="notice notice-warning"><p>' . 
                        esc_html__('API is not configured yet. Please add your API key above.', 'prompt-optimizer') . 
                        '</p></div>';
                }
            } catch (Exception $e) {
                echo '<div class="notice notice-error"><p>' . 
                    esc_html__('Error loading OpenAI client.', 'prompt-optimizer') . 
                    '</p></div>';
            }
            ?>
        </div>
    <?php endif; ?>
</div> 