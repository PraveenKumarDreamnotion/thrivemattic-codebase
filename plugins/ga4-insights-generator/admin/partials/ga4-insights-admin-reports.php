<?php
/**
 * Provide a admin area view for the plugin reports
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

// Get reports from database with pagination
global $wpdb;
$page = isset($_GET['paged']) ? absint($_GET['paged']) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get total reports count and paginated reports
$total_reports = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ga4_insights_reports");
$reports = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}ga4_insights_reports ORDER BY created_at DESC LIMIT %d OFFSET %d",
        $per_page,
        $offset
    ),
    ARRAY_A
);
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php echo esc_html(get_admin_page_title()); ?></h1>

    <div class="ga4-insights-reports-container">
        <?php if (empty($reports)) : ?>
            <div class="ga4-insights-no-reports">
                <p><?php esc_html_e('No reports have been generated yet.', 'ga4-insights-generator'); ?></p>
            </div>
        <?php else : ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('User Email', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Status', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Source', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Created', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Actions', 'ga4-insights-generator'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reports as $report) : 
                        $report_data = json_decode($report['report_data'], true);
                        $status_class = 'status-' . sanitize_html_class($report['status']);
                        $created_date = mysql2date('F j, Y g:i a', $report['created_at']);
                        $source_label = $report['source'] === 'subscriber' ? 
                            __('Subscriber', 'ga4-insights-generator') : 
                            __('Frontend', 'ga4-insights-generator');
                        $source_class = 'source-' . sanitize_html_class($report['source']);
                    ?>
                        <tr>
                            <td><?php echo esc_html($report['user_email']); ?></td>
                            <td>
                                <span class="status-badge <?php echo esc_attr($status_class); ?>">
                                    <?php echo esc_html(ucfirst($report['status'])); ?>
                                </span>
                            </td>
                            <td>
                                <span class="source-badge <?php echo esc_attr($source_class); ?>">
                                    <?php echo esc_html($source_label); ?>
                                </span>
                            </td>
                            <td><?php echo esc_html($created_date); ?></td>
                            <td class="ga4-insights-actions">
                                <button type="button" 
                                        class="button button-small view-report" 
                                        data-report-id="<?php echo esc_attr($report['report_id']); ?>">
                                    <?php esc_html_e('View', 'ga4-insights-generator'); ?>
                                </button>
                                
                                <?php if (!empty($report_data['pdf_path'])) : ?>
                                    <a href="<?php echo esc_url(wp_upload_dir()['baseurl'] . '/ga4-insights/' . $report_data['pdf_path']); ?>" 
                                       class="button button-small" 
                                       target="_blank">
                                        <?php esc_html_e('Download PDF', 'ga4-insights-generator'); ?>
                                    </a>
                                <?php endif; ?>

                                <button type="button" 
                                        class="button button-small button-link-delete delete-report" 
                                        data-report-id="<?php echo esc_attr($report['report_id']); ?>">
                                    <?php esc_html_e('Delete', 'ga4-insights-generator'); ?>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php
            $total_pages = ceil($total_reports / $per_page);
            if ($total_pages > 1) :
                echo '<div class="tablenav"><div class="tablenav-pages">';
                echo paginate_links(array(
                    'base' => add_query_arg('paged', '%#%'),
                    'format' => '',
                    'prev_text' => __('&laquo;'),
                    'next_text' => __('&raquo;'),
                    'total' => $total_pages,
                    'current' => $page
                ));
                echo '</div></div>';
            endif;
            ?>
        <?php endif; ?>
    </div>
</div>

<!-- Report View Modal -->
<div id="ga4-insights-report-modal" class="ga4-insights-modal">
    <div class="ga4-insights-modal-content">
        <span class="ga4-insights-modal-close">&times;</span>
        <div id="ga4-insights-report-content"></div>
    </div>
</div>

<style>
.ga4-insights-reports-container {
    margin-top: 20px;
}

.ga4-insights-no-reports {
    background: #fff;
    padding: 20px;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    text-align: center;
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

.ga4-insights-actions {
    display: flex;
    gap: 5px;
}

.ga4-insights-modal {
    display: none;
    position: fixed;
    z-index: 999999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.ga4-insights-modal-content {
    position: relative;
    background-color: #fefefe;
    margin: 5% auto;
    padding: 20px;
    border: 1px solid #888;
    width: 80%;
    max-width: 800px;
    max-height: 80vh;
    overflow-y: auto;
    border-radius: 4px;
}

.ga4-insights-modal-close {
    position: absolute;
    right: 20px;
    top: 10px;
    color: #aaa;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

.ga4-insights-modal-close:hover {
    color: #000;
}

#ga4-insights-report-content {
    margin-top: 20px;
}

@media screen and (max-width: 782px) {
    .ga4-insights-actions {
        flex-direction: column;
        gap: 8px;
    }

    .ga4-insights-actions .button {
        width: 100%;
        text-align: center;
    }
}
</style> 