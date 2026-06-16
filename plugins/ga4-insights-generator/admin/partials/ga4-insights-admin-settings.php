<?php
/**
 * Provide a admin area view for the plugin settings
 *
 * This file is used to markup the admin-facing aspects of the plugin.
 *
 * @since      1.0.0
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/admin/partials
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

    <?php
    // Custom save handler for GA4 Insights settings
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ga4_insights_settings_nonce']) && wp_verify_nonce($_POST['ga4_insights_settings_nonce'], 'save_ga4_insights_settings')) {
        // Sanitize and save each setting
        ga4_update_option('ga4_insights_openai_api_key', sanitize_text_field($_POST['ga4_insights_openai_api_key'] ?? ''));
        ga4_update_option('ga4_insights_google_client_id', sanitize_text_field($_POST['ga4_insights_google_client_id'] ?? ''));
        ga4_update_option('ga4_insights_google_client_secret', sanitize_text_field($_POST['ga4_insights_google_client_secret'] ?? ''));
        ga4_update_option('ga4_insights_report_retention_days', absint($_POST['ga4_insights_report_retention_days'] ?? 30));
        ga4_update_option('ga4_insights_brevo_api_key', sanitize_text_field($_POST['ga4_insights_brevo_api_key'] ?? ''));
        ga4_update_option('ga4_insights_sender_email', sanitize_email($_POST['ga4_insights_sender_email'] ?? ''));
        ga4_update_option('ga4_insights_sender_name', sanitize_text_field($_POST['ga4_insights_sender_name'] ?? ''));
        ga4_update_option('ga4_insights_weekly_update_day', sanitize_text_field($_POST['ga4_insights_weekly_update_day'] ?? 'monday'));
        ga4_update_option('ga4_insights_weekly_update_time', sanitize_text_field($_POST['ga4_insights_weekly_update_time'] ?? '10:00'));
        ga4_update_option('ga4_insights_subscriber_report_period', absint($_POST['ga4_insights_subscriber_report_period'] ?? 7));
        ga4_update_option('ga4_insights_upgrade_page_url', esc_url_raw($_POST['ga4_insights_upgrade_page_url'] ?? ''));
        ga4_update_option('ga4_insights_single_report_mode', isset($_POST['ga4_insights_single_report_mode']) ? 1 : 0);
        ga4_update_option('ga4_insights_admin_notification_emails', sanitize_text_field($_POST['ga4_insights_admin_notification_emails'] ?? ''));
        ga4_update_option('ga4_insights_bypass_cloudflare', isset($_POST['ga4_insights_bypass_cloudflare']) ? 1 : 0);
        // Show a success message
        add_settings_error('ga4_insights_messages', 'ga4_insights_message', __('Settings Saved', 'ga4-insights-generator'), 'updated');
        // Reschedule cron if needed
        if (class_exists('GA4_Insights\\Admin')) {
            GA4_Insights\Admin::reschedule_weekly_cron_after_save();
        }
    }
    settings_errors('ga4_insights_messages');
    ?>

    <div class="ga4-insights-admin-content">
        <div class="ga4-insights-settings-container">
            <form method="post" action="">
                <?php wp_nonce_field('save_ga4_insights_settings', 'ga4_insights_settings_nonce'); ?>
                <table class="form-table">
                    <tr>
                        <th><label for="ga4_insights_openai_api_key"><?php esc_html_e('OpenAI API Key', 'ga4-insights-generator'); ?></label></th>
                        <td>
                            <input type="password" name="ga4_insights_openai_api_key" id="ga4_insights_openai_api_key" value="<?php echo esc_attr(ga4_get_option('ga4_insights_openai_api_key')); ?>" class="regular-text">
                            <p class="description"><?php esc_html_e('Enter your OpenAI API key. Get one from https://platform.openai.com/api-keys', 'ga4-insights-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="ga4_insights_google_client_id"><?php esc_html_e('Google Client ID', 'ga4-insights-generator'); ?></label></th>
                        <td>
                            <input type="text" name="ga4_insights_google_client_id" id="ga4_insights_google_client_id" value="<?php echo esc_attr(ga4_get_option('ga4_insights_google_client_id')); ?>" class="regular-text">
                            <p class="description"><?php esc_html_e('Enter your Google OAuth 2.0 Client ID', 'ga4-insights-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="ga4_insights_google_client_secret"><?php esc_html_e('Google Client Secret', 'ga4-insights-generator'); ?></label></th>
                        <td>
                            <input type="password" name="ga4_insights_google_client_secret" id="ga4_insights_google_client_secret" value="<?php echo esc_attr(ga4_get_option('ga4_insights_google_client_secret')); ?>" class="regular-text">
                            <p class="description"><?php esc_html_e('Enter your Google OAuth 2.0 Client Secret', 'ga4-insights-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="ga4_insights_report_retention_days"><?php esc_html_e('Report Retention (Days)', 'ga4-insights-generator'); ?></label></th>
                        <td>
                            <input type="number" name="ga4_insights_report_retention_days" id="ga4_insights_report_retention_days" value="<?php echo esc_attr(ga4_get_option('ga4_insights_report_retention_days', 30)); ?>" class="small-text" min="1" max="365">
                            <p class="description"><?php esc_html_e('Number of days to keep generated reports', 'ga4-insights-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="ga4_insights_brevo_api_key"><?php esc_html_e('Brevo API Key', 'ga4-insights-generator'); ?></label></th>
                        <td>
                            <input type="password" name="ga4_insights_brevo_api_key" id="ga4_insights_brevo_api_key" value="<?php echo esc_attr(ga4_get_option('ga4_insights_brevo_api_key')); ?>" class="regular-text">
                            <p class="description"><?php esc_html_e('Enter your Brevo API v3 key. You can find this in your Brevo account under SMTP & API > API Keys.', 'ga4-insights-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="ga4_insights_sender_email"><?php esc_html_e('Sender Email', 'ga4-insights-generator'); ?></label></th>
                        <td>
                            <input type="email" name="ga4_insights_sender_email" id="ga4_insights_sender_email" value="<?php echo esc_attr(ga4_get_option('ga4_insights_sender_email', get_option('admin_email'))); ?>" class="regular-text">
                            <p class="description"><?php esc_html_e('Email address that will be used as the sender for report sharing. This email must be verified in your Brevo account.', 'ga4-insights-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="ga4_insights_sender_name"><?php esc_html_e('Sender Name', 'ga4-insights-generator'); ?></label></th>
                        <td>
                            <input type="text" name="ga4_insights_sender_name" id="ga4_insights_sender_name" value="<?php echo esc_attr(ga4_get_option('ga4_insights_sender_name', 'thrivemattic')); ?>" class="regular-text">
                            <p class="description"><?php esc_html_e('Sender name that will appear in the "From" field of report emails. Default is "thrivemattic".', 'ga4-insights-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="ga4_insights_weekly_update_day"><?php esc_html_e('Weekly Update Day', 'ga4-insights-generator'); ?></label></th>
                        <td>
                            <select name="ga4_insights_weekly_update_day" id="ga4_insights_weekly_update_day">
                                <?php
                                $days = array(
                                    'monday' => __('Monday', 'ga4-insights-generator'),
                                    'tuesday' => __('Tuesday', 'ga4-insights-generator'),
                                    'wednesday' => __('Wednesday', 'ga4-insights-generator'),
                                    'thursday' => __('Thursday', 'ga4-insights-generator'),
                                    'friday' => __('Friday', 'ga4-insights-generator'),
                                    'saturday' => __('Saturday', 'ga4-insights-generator'),
                                    'sunday' => __('Sunday', 'ga4-insights-generator')
                                );
                                $selected_day = ga4_get_option('ga4_insights_weekly_update_day', 'monday');
                                foreach ($days as $value => $label) {
                                    echo '<option value="' . esc_attr($value) . '"' . selected($selected_day, $value, false) . '>' . esc_html($label) . '</option>';
                                }
                                ?>
                            </select>
                            <p class="description"><?php esc_html_e('Select the day of the week to send weekly updates to subscribers.', 'ga4-insights-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="ga4_insights_weekly_update_time"><?php esc_html_e('Weekly Update Time (IST)', 'ga4-insights-generator'); ?></label></th>
                        <td>
                            <input type="time" name="ga4_insights_weekly_update_time" id="ga4_insights_weekly_update_time" value="<?php echo esc_attr(ga4_get_option('ga4_insights_weekly_update_time', '10:00')); ?>">
                            <p class="description"><?php esc_html_e('Select the time (in IST) to send weekly updates to subscribers.', 'ga4-insights-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="ga4_insights_subscriber_report_period"><?php esc_html_e('Report Period For Subscriber (Days)', 'ga4-insights-generator'); ?></label></th>
                        <td>
                            <input type="number" name="ga4_insights_subscriber_report_period" id="ga4_insights_subscriber_report_period" value="<?php echo esc_attr(ga4_get_option('ga4_insights_subscriber_report_period', 7)); ?>" class="small-text" min="1" max="90">
                            <p class="description"><?php esc_html_e('Number of days of data to include in subscriber reports', 'ga4-insights-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="ga4_insights_upgrade_page_url"><?php esc_html_e('Upgrade Page URL', 'ga4-insights-generator'); ?></label></th>
                        <td>
                            <input type="url" name="ga4_insights_upgrade_page_url" id="ga4_insights_upgrade_page_url" value="<?php echo esc_url(ga4_get_option('ga4_insights_upgrade_page_url')); ?>" class="regular-text">
                            <p class="description"><?php esc_html_e('Enter the URL where users can upgrade to the premium version. This link will be used in email limits and other premium features promotions.', 'ga4-insights-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="ga4_insights_single_report_mode"><?php esc_html_e('Allow Only One Report at a Time', 'ga4-insights-generator'); ?></label></th>
                        <td>
                            <input type="checkbox" name="ga4_insights_single_report_mode" id="ga4_insights_single_report_mode" value="1" <?php checked(ga4_get_option('ga4_insights_single_report_mode', 1), 1); ?>>
                            <p class="description"><?php esc_html_e('Enable to allow only one report to be generated at a time. Disable to allow multiple concurrent reports.', 'ga4-insights-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="ga4_insights_admin_notification_emails"><?php esc_html_e('Admin Notification Emails', 'ga4-insights-generator'); ?></label></th>
                        <td>
                            <input type="text" name="ga4_insights_admin_notification_emails" id="ga4_insights_admin_notification_emails" value="<?php echo esc_attr(ga4_get_option('ga4_insights_admin_notification_emails', '')); ?>" class="regular-text" placeholder="admin1@example.com, admin2@example.com, admin3@example.com">
                            <p class="description"><?php esc_html_e('Enter up to 3 admin email addresses (comma-separated) to receive notifications when report generation or sharing fails.', 'ga4-insights-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="ga4_insights_bypass_cloudflare"><?php esc_html_e('Bypass Cloudflare for GA4 API', 'ga4-insights-generator'); ?></label></th>
                        <td>
                            <input type="checkbox" name="ga4_insights_bypass_cloudflare" id="ga4_insights_bypass_cloudflare" value="1" <?php checked(ga4_get_option('ga4_insights_bypass_cloudflare', 0), 1); ?>>
                            <p class="description"><?php esc_html_e('When enabled, GA4 API requests will bypass the Cloudflare proxy. This may improve report generation reliability.', 'ga4-insights-generator'); ?></p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>

        <div class="ga4-insights-settings-sidebar">
            <div class="ga4-insights-settings-box">
                <h3><?php esc_html_e('Setup Instructions', 'ga4-insights-generator'); ?></h3>
                <ol>
                    <li>
                        <?php esc_html_e('Get your OpenAI API key from', 'ga4-insights-generator'); ?>
                        <a href="https://platform.openai.com/api-keys" target="_blank">platform.openai.com</a>
                    </li>
                    <li>
                        <?php esc_html_e('Set up a Google Cloud Project and enable the Analytics API', 'ga4-insights-generator'); ?>
                        <a href="https://console.cloud.google.com/" target="_blank">console.cloud.google.com</a>
                    </li>
                    <li>
                        <?php esc_html_e('Create OAuth 2.0 credentials and configure the consent screen', 'ga4-insights-generator'); ?>
                    </li>
                    <li>
                        <?php esc_html_e('Add your authorized redirect URI:', 'ga4-insights-generator'); ?>
                        <code><?php echo esc_html(admin_url('admin-ajax.php') . '?action=ga4_insights_oauth_callback'); ?></code>
                    </li>
                    <li>
                        <?php esc_html_e('Enter your API credentials in the form', 'ga4-insights-generator'); ?>
                    </li>
                </ol>
            </div>

            <div class="ga4-insights-settings-box">
                <h3><?php esc_html_e('Need Help?', 'ga4-insights-generator'); ?></h3>
                <p>
                    <?php esc_html_e('Check out our documentation for detailed setup instructions and troubleshooting tips.', 'ga4-insights-generator'); ?>
                </p>
                <p>
                    <a href="<?php echo esc_url(plugin_dir_url(dirname(dirname(__FILE__))) . 'docs/user-guide.html'); ?>" class="button button-secondary" target="_blank">
                        <?php esc_html_e('View Documentation', 'ga4-insights-generator'); ?>
                    </a>
                </p>
            </div>

            <div class="ga4-insights-settings-box">
                <h3><?php esc_html_e('Plugin Information', 'ga4-insights-generator'); ?></h3>
                <p>
                    <strong><?php esc_html_e('Version:', 'ga4-insights-generator'); ?></strong>
                    <?php echo esc_html(GA4_INSIGHTS_VERSION); ?>
                </p>
                <p>
                    <strong><?php esc_html_e('Author:', 'ga4-insights-generator'); ?></strong>
                    <a href="#" target="_blank">Your Name</a>
                </p>
                <p>
                    <strong><?php esc_html_e('Support:', 'ga4-insights-generator'); ?></strong>
                    <a href="#" target="_blank"><?php esc_html_e('Get Help', 'ga4-insights-generator'); ?></a>
                </p>
            </div>

            <div class="ga4-insights-settings-box">
                <h3><?php esc_html_e('Google Cloud Project Setup', 'ga4-insights-generator'); ?></h3>
                <ol>
                    <li>
                        <?php esc_html_e('Go to Google Cloud Console and select your project', 'ga4-insights-generator'); ?>
                    </li>
                    <li>
                        <?php esc_html_e('Enable the Google Analytics Data API (GA4)', 'ga4-insights-generator'); ?>
                    </li>
                    <li>
                        <?php esc_html_e('Configure the OAuth consent screen:', 'ga4-insights-generator'); ?>
                        <ul>
                            <li><?php esc_html_e('Set User Type to "External"', 'ga4-insights-generator'); ?></li>
                            <li><?php esc_html_e('Add required scopes:', 'ga4-insights-generator'); ?>
                                <ul>
                                    <li>https://www.googleapis.com/auth/analytics.readonly</li>
                                    <li>https://www.googleapis.com/auth/userinfo.email</li>
                                    <li>https://www.googleapis.com/auth/userinfo.profile</li>
                                </ul>
                            </li>
                            <li><?php esc_html_e('Add your domain to authorized domains', 'ga4-insights-generator'); ?></li>
                        </ul>
                    </li>
                </ol>
            </div>

            <div class="ga4-insights-settings-box">
                <h3><?php esc_html_e('Premium Features', 'ga4-insights-generator'); ?></h3>
                <ul>
                    <li><?php esc_html_e('Unlimited email reports', 'ga4-insights-generator'); ?></li>
                    <li><?php esc_html_e('Advanced AI insights', 'ga4-insights-generator'); ?></li>
                    <li><?php esc_html_e('Custom report branding', 'ga4-insights-generator'); ?></li>
                    <li><?php esc_html_e('Priority support', 'ga4-insights-generator'); ?></li>
                </ul>
                <?php 
                $upgrade_url = ga4_get_option('ga4_insights_upgrade_page_url');
                if (!empty($upgrade_url)) : 
                ?>
                    <p>
                        <a href="<?php echo esc_url($upgrade_url); ?>" class="button button-primary" target="_blank">
                            <?php esc_html_e('Upgrade to Premium', 'ga4-insights-generator'); ?>
                        </a>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.ga4-insights-admin-content {
    display: flex;
    gap: 30px;
    margin-top: 20px;
}

.ga4-insights-settings-container {
    flex: 1;
    max-width: 800px;
}

.ga4-insights-settings-sidebar {
    width: 300px;
}

.ga4-insights-settings-box {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 15px;
    margin-bottom: 20px;
}

.ga4-insights-settings-box h3 {
    margin-top: 0;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
}

.ga4-insights-settings-box ol {
    margin-left: 20px;
}

.ga4-insights-settings-box li {
    margin-bottom: 10px;
}

.ga4-insights-settings-box code {
    display: block;
    padding: 8px;
    margin: 5px 0;
    background: #f5f5f5;
    border-radius: 3px;
    word-break: break-all;
}

@media screen and (max-width: 1200px) {
    .ga4-insights-admin-content {
        flex-direction: column;
    }

    .ga4-insights-settings-sidebar {
        width: 100%;
        max-width: 800px;
    }
}

/* Add these styles to ensure proper spacing and alignment */
.ga4-insights-settings-container select {
    min-width: 200px;
}

.ga4-insights-settings-box ul {
    list-style: disc;
    margin-left: 20px;
    margin-bottom: 15px;
}

.ga4-insights-settings-box .button-primary {
    width: 100%;
    text-align: center;
    margin-top: 10px;
}

.ga4-insights-settings-box li {
    margin-bottom: 8px;
    color: #666;
}
</style>

<?php
$brevo_api_key = ga4_get_option('ga4_insights_brevo_api_key');
if (empty($brevo_api_key)) {
    echo '<div class="notice notice-warning"><p>Please configure your Brevo API key to enable report sharing.</p></div>';
} 