<?php

/**
 * Provide a admin area view for the plugin
 *
 * This file is used to markup the admin-facing aspects of the plugin.
 *
 * @link       http://example.com
 * @since      1.0.0
 *
 * @package    AI_Title_Meta
 * @subpackage AI_Title_Meta/admin/partials
 */
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    <p><?php _e('Welcome to AI Title Meta Settings. Use the submenus to configure various aspects of the plugin.', 'ai-title-meta'); ?></p>
    
    <h2><?php _e('API Usage Statistics', 'ai-title-meta'); ?></h2>
    <table class="form-table">
        <tr>
            <th scope="row"><?php _e('Total API Calls', 'ai-title-meta'); ?></th>
            <td><?php echo number_format(get_option('ai_title_meta_api_usage_count', 0)); ?></td>
        </tr>
    </table>

    <h2><?php _e('Quick Links', 'ai-title-meta'); ?></h2>
    <ul>
        <li><a href="<?php echo admin_url('admin.php?page=' . $this->plugin_name . '-approval'); ?>"><?php _e('AI Content Approval', 'ai-title-meta'); ?></a></li>
        <li><a href="<?php echo admin_url('admin.php?page=' . $this->plugin_name . '-api-key'); ?>"><?php _e('API Key Settings', 'ai-title-meta'); ?></a></li>
        <li><a href="<?php echo admin_url('admin.php?page=' . $this->plugin_name . '-rules'); ?>"><?php _e('AI Rules', 'ai-title-meta'); ?></a></li>
        <li><a href="<?php echo admin_url('admin.php?page=' . $this->plugin_name . '-display'); ?>"><?php _e('Display Settings', 'ai-title-meta'); ?></a></li>
    </ul>
    
</div>