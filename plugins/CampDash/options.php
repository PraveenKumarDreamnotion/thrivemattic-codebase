<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}
// Save options
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['campaign_tool_save_options'])) {
    update_option('campaign_tool_ga_client_id', sanitize_text_field($_POST['campaign_tool_ga_client_id']));
    update_option('campaign_tool_ga_client_secret', sanitize_text_field($_POST['campaign_tool_ga_client_secret']));
    update_option('campaign_tool_ga_view_id', sanitize_text_field($_POST['campaign_tool_ga_view_id']));
    update_option('campaign_tool_gsc_client_id', sanitize_text_field($_POST['campaign_tool_gsc_client_id']));
    update_option('campaign_tool_gsc_client_secret', sanitize_text_field($_POST['campaign_tool_gsc_client_secret']));
    wp_redirect(admin_url('options-general.php?page=campaign_tool&status=success'));
    exit;
}
?>