<?php
/**
 * Admin page for displaying AI Alt Text Generator usage costs
 *
 * @package AI_Alt_Text_Generator
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <div class="aiatg-usage-cost-container">
        <div class="aiatg-card">
            <h2><?php _e('OpenAI API Usage Cost', 'ai-alt-text-generator'); ?></h2>
            <div class="aiatg-usage-stats">
                <div class="aiatg-stat-item">
                    <label><?php _e('Total API Calls:', 'ai-alt-text-generator'); ?></label>
                    <span id="aiatg-total-calls"><?php echo esc_html($usage_stats['total_calls']); ?></span>
                </div>
                <div class="aiatg-stat-item">
                    <label><?php _e('Estimated Cost:', 'ai-alt-text-generator'); ?></label>
                    <span id="aiatg-total-cost">$<?php echo esc_html($usage_stats['total_cost']); ?></span>
                </div>
            </div>
            <p class="description">
                <?php _e('This page shows the estimated usage cost of the AI Alt Text Generator plugin based on OpenAI API calls. Each API call costs approximately $0.02.', 'ai-alt-text-generator'); ?>
            </p>
        </div>
    </div>
</div> 