<?php
/*
* Plugin Name: CampDash
 * Plugin URI: https://www.pixelmattic.com/
 * Description: CampDash is your go-to plugin for effortlessly tracking and analyzing your marketing campaigns right from your WordPress dashboard. Whether you're managing ad campaigns, promotional activities, or SEO efforts, CampDash provides a comprehensive view of your campaign performance in real-time.
 * Version: 1.0.0
 * Author: Pixelmattic 
 * Author URI: https://www.pixelmattic.com/
 * Developer: Your Name
 * Developer URI: https://www.pixelmattic.com/
*/


// require_once __DIR__ . '/vendor/autoload.php';
function campaign_tool_shortcode() {
    ob_start();
    include 'campaign-tool-main.php';
    return ob_get_clean();
}
add_shortcode('campaign_tool', 'campaign_tool_shortcode');
function campaign_tool_register_settings() {
    add_option('campaign_tool_ga_client_id', '');
    add_option('campaign_tool_ga_client_secret', '');
    add_option('campaign_tool_ga_view_id', '');
    add_option('campaign_tool_gsc_client_id', '');
    add_option('campaign_tool_gsc_client_secret', '');
    register_setting('campaign_tool_options_group', 'campaign_tool_ga_client_id');
    register_setting('campaign_tool_options_group', 'campaign_tool_ga_client_secret');
    register_setting('campaign_tool_options_group', 'campaign_tool_ga_view_id');
    register_setting('campaign_tool_options_group', 'campaign_tool_gsc_client_id');
    register_setting('campaign_tool_options_group', 'campaign_tool_gsc_client_secret');
}
add_action('admin_init', 'campaign_tool_register_settings');
function campaign_tool_register_options_page() {
    add_options_page('Campaign Tool Settings', 'Campaign Tool', 'manage_options', 'campaign_tool', 'campaign_tool_options_page');
}
add_action('admin_menu', 'campaign_tool_register_options_page');
function campaign_tool_options_page() {
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        require_once __DIR__ . '/options.php';
    }
?>
    <div>
        <h2>Campaign Tool Settings</h2>
        <?php if (isset($_GET['status']) && $_GET['status'] == 'success'): ?>
            <div class="notice notice-success is-dismissible">
                <p>Settings saved successfully.</p>
            </div>
        <?php endif; ?>
        <form method="post" action="">
            <table>
                <tr valign="top">
                    <th scope="row"><label for="campaign_tool_ga_client_id">Google Analytics Client ID</label></th>
                    <td><input type="text" id="campaign_tool_ga_client_id" name="campaign_tool_ga_client_id" value="<?php echo get_option('campaign_tool_ga_client_id'); ?>" /></td>
                </tr>
                <tr valign="top">
                    <th scope="row"><label for="campaign_tool_ga_client_secret">Google Analytics Client Secret</label></th>
                    <td><input type="text" id="campaign_tool_ga_client_secret" name="campaign_tool_ga_client_secret" value="<?php echo get_option('campaign_tool_ga_client_secret'); ?>" /></td>
                </tr>
                <tr valign="top">
                    <th scope="row"><label for="campaign_tool_ga_view_id">Google Analytics View ID</label></th>
                    <td><input type="text" id="campaign_tool_ga_view_id" name="campaign_tool_ga_view_id" value="<?php echo get_option('campaign_tool_ga_view_id'); ?>" /></td>
                </tr>
                <tr valign="top">
                    <th scope="row"><label for="campaign_tool_gsc_client_id">Google Search Console Client ID</label></th>
                    <td><input type="text" id="campaign_tool_gsc_client_id" name="campaign_tool_gsc_client_id" value="<?php echo get_option('campaign_tool_gsc_client_id'); ?>" /></td>
                </tr>
                <tr valign="top">
                    <th scope="row"><label for="campaign_tool_gsc_client_secret">Google Search Console Client Secret</label></th>
                    <td><input type="text" id="campaign_tool_gsc_client_secret" name="campaign_tool_gsc_client_secret" value="<?php echo get_option('campaign_tool_gsc_client_secret'); ?>" /></td>
                </tr>
            </table>
            <?php submit_button('Save Settings', 'primary', 'campaign_tool_save_options'); ?>
        </form>
    </div>
<?php
}
?>