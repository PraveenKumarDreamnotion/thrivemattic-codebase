<?php
/**
 * Provide a admin area view for the plugin dashboard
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

// Add Chart.js library
wp_enqueue_script('chartjs', 'https://cdn.jsdelivr.net/npm/chart.js', array(), '4.4.1', true);

// Get some basic stats
global $wpdb;
$total_reports = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ga4_insights_reports");
$total_users = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ga4_insights_users");
$recent_reports = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}ga4_insights_reports ORDER BY created_at DESC LIMIT %d",
        5
    ),
    ARRAY_A
);

// Check API configurations
$has_openai_key = !empty(ga4_get_option('ga4_insights_openai_api_key'));
$has_google_config = !empty(ga4_get_option('ga4_insights_google_client_id')) && 
                    !empty(ga4_get_option('ga4_insights_google_client_secret'));
?>

<div class="ga4-insights-container">
    <div class="ga4-insights-loading" style="display: none;">
        <span class="spinner is-active"></span>
        <span class="loading-text">Generating report...</span>
    </div>
    <div class="ga4-insights-error" style="display: none;"></div>
    <div class="wrap">
        <h1 class="wp-heading-inline"><?php echo esc_html(get_admin_page_title()); ?></h1>

        <div class="ga4-insights-dashboard">
            <!-- Status Cards -->
            <div class="ga4-insights-status-cards">
                <div class="ga4-insights-card">
                    <div class="card-icon">
                        <span class="dashicons dashicons-chart-area"></span>
                    </div>
                    <div class="card-content">
                        <h3><?php esc_html_e('Total Reports', 'ga4-insights-generator'); ?></h3>
                        <p class="card-value"><?php echo esc_html($total_reports); ?></p>
                    </div>
                </div>

                <div class="ga4-insights-card">
                    <div class="card-icon">
                        <span class="dashicons dashicons-groups"></span>
                    </div>
                    <div class="card-content">
                        <h3><?php esc_html_e('Total Users', 'ga4-insights-generator'); ?></h3>
                        <p class="card-value"><?php echo esc_html($total_users); ?></p>
                    </div>
                </div>

                <div class="ga4-insights-card <?php echo $has_openai_key ? 'status-good' : 'status-warning'; ?>">
                    <div class="card-icon">
                        <span class="dashicons dashicons-<?php echo $has_openai_key ? 'yes' : 'warning'; ?>"></span>
                    </div>
                    <div class="card-content">
                        <h3><?php esc_html_e('OpenAI API', 'ga4-insights-generator'); ?></h3>
                        <p><?php echo $has_openai_key ? 
                            esc_html__('Configured', 'ga4-insights-generator') : 
                            esc_html__('Not Configured', 'ga4-insights-generator'); ?></p>
                    </div>
                </div>

                <div class="ga4-insights-card <?php echo $has_google_config ? 'status-good' : 'status-warning'; ?>">
                    <div class="card-icon">
                        <span class="dashicons dashicons-<?php echo $has_google_config ? 'yes' : 'warning'; ?>"></span>
                    </div>
                    <div class="card-content">
                        <h3><?php esc_html_e('Google Analytics', 'ga4-insights-generator'); ?></h3>
                        <p><?php echo $has_google_config ? 
                            esc_html__('Configured', 'ga4-insights-generator') : 
                            esc_html__('Not Configured', 'ga4-insights-generator'); ?></p>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="ga4-insights-quick-actions">
                <h2><?php esc_html_e('Quick Actions', 'ga4-insights-generator'); ?></h2>
                <div class="quick-actions-grid">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=ga4-insights-generator-settings')); ?>" class="quick-action-card">
                        <span class="dashicons dashicons-admin-settings"></span>
                        <h3><?php esc_html_e('Configure Settings', 'ga4-insights-generator'); ?></h3>
                        <p><?php esc_html_e('Set up API keys and preferences', 'ga4-insights-generator'); ?></p>
                    </a>

                    <a href="<?php echo esc_url(admin_url('admin.php?page=ga4-insights-generator-reports')); ?>" class="quick-action-card">
                        <span class="dashicons dashicons-analytics"></span>
                        <h3><?php esc_html_e('View Reports', 'ga4-insights-generator'); ?></h3>
                        <p><?php esc_html_e('Browse all generated reports', 'ga4-insights-generator'); ?></p>
                    </a>

                    <div class="quick-action-card">
                        <span class="dashicons dashicons-editor-code"></span>
                        <h3><?php esc_html_e('Shortcode', 'ga4-insights-generator'); ?></h3>
                        <p><?php esc_html_e('Add to your pages:', 'ga4-insights-generator'); ?></p>
                        <code>[ga4_insights]</code>
                        <p class="shortcode-attributes"><?php esc_html_e('Optional attributes:', 'ga4-insights-generator'); ?></p>
                        <code>[ga4_insights days="30" comparison="true"]</code>
                        <ul class="shortcode-attributes-list">
                            <li><strong>days</strong>: <?php esc_html_e('Number of days (1-365, default: 30)', 'ga4-insights-generator'); ?></li>
                            <li><strong>comparison</strong>: <?php esc_html_e('Enable period comparison (true/false, default: false)', 'ga4-insights-generator'); ?></li>
                        </ul>
                    </div>

                    <a href="<?php echo esc_url(plugin_dir_url(dirname(dirname(__FILE__))) . 'docs/user-guide.html'); ?>" class="quick-action-card" target="_blank">
                        <span class="dashicons dashicons-book"></span>
                        <h3><?php esc_html_e('Documentation', 'ga4-insights-generator'); ?></h3>
                        <p><?php esc_html_e('Learn how to use the plugin', 'ga4-insights-generator'); ?></p>
                    </a>
                </div>
            </div>

            <!-- Recent Reports -->
            <?php if (!empty($recent_reports)) : ?>
                <div class="ga4-insights-recent-reports">
                    <div class="section-header">
                        <h2><?php esc_html_e('Recent Reports', 'ga4-insights-generator'); ?></h2>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=ga4-insights-generator-reports')); ?>" class="button">
                            <?php esc_html_e('View All', 'ga4-insights-generator'); ?>
                        </a>
                    </div>

                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('User Email', 'ga4-insights-generator'); ?></th>
                                <th><?php esc_html_e('Status', 'ga4-insights-generator'); ?></th>
                                <th><?php esc_html_e('Created', 'ga4-insights-generator'); ?></th>
                                <th><?php esc_html_e('Actions', 'ga4-insights-generator'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_reports as $report) : 
                                $report_data = json_decode($report['report_data'], true);
                                $status_class = 'status-' . sanitize_html_class($report['status']);
                                $created_date = mysql2date('F j, Y g:i a', $report['created_at']);
                            ?>
                                <tr>
                                    <td><?php echo esc_html($report['user_email']); ?></td>
                                    <td>
                                        <span class="ga4-insights-status <?php echo esc_attr($status_class); ?>">
                                            <?php echo esc_html(ucfirst($report['status'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo esc_html($created_date); ?></td>
                                    <td>
                                        <a href="<?php echo esc_url(admin_url('admin.php?page=ga4-insights-generator-reports&action=view&report_id=' . $report['report_id'])); ?>" 
                                           class="button button-small">
                                            <?php esc_html_e('View', 'ga4-insights-generator'); ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.ga4-insights-dashboard {
    margin-top: 20px;
}

.ga4-insights-status-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.ga4-insights-card {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
}

.ga4-insights-card .card-icon {
    background: #f0f0f1;
    width: 48px;
    height: 48px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.ga4-insights-card .card-icon .dashicons {
    font-size: 24px;
    width: 24px;
    height: 24px;
}

.ga4-insights-card .card-content h3 {
    margin: 0 0 5px;
    font-size: 14px;
    color: #1d2327;
}

.ga4-insights-card .card-content p {
    margin: 0;
    font-size: 24px;
    font-weight: 600;
    line-height: 1;
}

.ga4-insights-card.status-good .card-icon {
    background: #dff0d8;
    color: #3c763d;
}

.ga4-insights-card.status-warning .card-icon {
    background: #fcf8e3;
    color: #8a6d3b;
}

.ga4-insights-quick-actions {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    margin-bottom: 30px;
}

.ga4-insights-quick-actions h2 {
    margin: 0 0 20px;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
}

.quick-actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.quick-action-card {
    background: #f8f9fa;
    border: 1px solid #eee;
    border-radius: 4px;
    padding: 20px;
    text-decoration: none;
    color: inherit;
    transition: all 0.2s ease;
}

.quick-action-card:hover {
    background: #fff;
    border-color: #2271b1;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.quick-action-card .dashicons {
    font-size: 24px;
    width: 24px;
    height: 24px;
    margin-bottom: 10px;
    color: #2271b1;
}

.quick-action-card h3 {
    margin: 0 0 10px;
    font-size: 16px;
}

.quick-action-card p {
    margin: 0;
    color: #646970;
}

.quick-action-card code {
    display: inline-block;
    margin-top: 10px;
    padding: 5px 10px;
    background: #f0f0f1;
    border-radius: 3px;
}

.ga4-insights-recent-reports {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
}

.section-header h2 {
    margin: 0;
}

.ga4-insights-status {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 3px;
    font-size: 12px;
    font-weight: 500;
}

.ga4-insights-status.status-completed {
    background: #dff0d8;
    color: #3c763d;
}

.ga4-insights-status.status-pending {
    background: #fcf8e3;
    color: #8a6d3b;
}

.ga4-insights-status.status-pdf-failed {
    background: #f2dede;
    color: #a94442;
}

@media screen and (max-width: 782px) {
    .ga4-insights-status-cards {
        grid-template-columns: 1fr;
    }

    .quick-actions-grid {
        grid-template-columns: 1fr;
    }
}
</style> 