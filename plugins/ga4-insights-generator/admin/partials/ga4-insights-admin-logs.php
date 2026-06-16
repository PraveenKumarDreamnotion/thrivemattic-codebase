<?php
/**
 * Provide an admin area view for the plugin email logs
 *
 * This file is used to markup the admin-facing aspects of the plugin.
 *
 * @since      1.0.0
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/admin/partials
 */

if (!defined('WPINC')) {
    die;
}

global $wpdb;
$table_name = $wpdb->prefix . 'ga4_insights_email_logs';

// Pagination
$page = isset($_GET['paged']) ? absint($_GET['paged']) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Filtering
$status_filter = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
$type_filter = isset($_GET['email_type']) ? sanitize_text_field($_GET['email_type']) : '';
$where = 'WHERE 1=1';
$params = [];
if ($status_filter) {
    $where .= ' AND status = %s';
    $params[] = $status_filter;
}
if ($type_filter) {
    $where .= ' AND email_type = %s';
    $params[] = $type_filter;
}

// Get total count and paginated logs
if (!empty($params)) {
    $total_logs = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $table_name $where",
        ...$params
    ));
    $logs = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $table_name $where ORDER BY timestamp DESC LIMIT %d OFFSET %d",
        ...array_merge($params, [$per_page, $offset])
    ), ARRAY_A);
} else {
    $total_logs = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
    $logs = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM $table_name ORDER BY timestamp DESC LIMIT %d OFFSET %d",
            $per_page, $offset
        ),
        ARRAY_A
    );
}

// Get unique types for filter dropdown
$types = $wpdb->get_col("SELECT DISTINCT email_type FROM $table_name ORDER BY email_type ASC");
$statuses = $wpdb->get_col("SELECT DISTINCT status FROM $table_name ORDER BY status ASC");
?>
<div class="wrap">
    <h1 class="wp-heading-inline"><?php echo esc_html(get_admin_page_title()); ?></h1>
    <form method="get" style="margin-bottom: 20px;">
        <input type="hidden" name="page" value="<?php echo esc_attr($_GET['page']); ?>" />
        <select name="status">
            <option value=""><?php esc_html_e('All Statuses', 'ga4-insights-generator'); ?></option>
            <?php foreach ($statuses as $status) : ?>
                <option value="<?php echo esc_attr($status); ?>" <?php selected($status_filter, $status); ?>><?php echo esc_html(ucfirst($status)); ?></option>
            <?php endforeach; ?>
        </select>
        <select name="email_type">
            <option value=""><?php esc_html_e('All Types', 'ga4-insights-generator'); ?></option>
            <?php foreach ($types as $type) : ?>
                <option value="<?php echo esc_attr($type); ?>" <?php selected($type_filter, $type); ?>><?php echo esc_html(ucwords(str_replace('_', ' ', $type))); ?></option>
            <?php endforeach; ?>
        </select>
        <button class="button" type="submit"><?php esc_html_e('Filter', 'ga4-insights-generator'); ?></button>
    </form>
    <div class="ga4-insights-logs-container">
        <?php if (empty($logs)) : ?>
            <div class="ga4-insights-no-logs">
                <p><?php esc_html_e('No email logs found.', 'ga4-insights-generator'); ?></p>
            </div>
        <?php else : ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Timestamp', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Email Type', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Recipient', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Status', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Source', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Credits', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Actions', 'ga4-insights-generator'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log) : ?>
                        <tr>
                            <td><?php echo esc_html(mysql2date('Y-m-d H:i:s', $log['timestamp'])); ?></td>
                            <td><?php echo esc_html(ucwords(str_replace('_', ' ', $log['email_type']))); ?></td>
                            <td><?php echo esc_html($log['recipient']); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo esc_attr($log['status']); ?>">
                                    <?php echo esc_html(ucfirst($log['status'])); ?>
                                </span>
                            </td>
                            <td><?php echo esc_html($log['source']); ?></td>
                            <td><?php echo isset($log['credits']) ? esc_html($log['credits']) : '-'; ?></td>
                            <td>
                                <button type="button" class="button button-small view-log-details" data-log-id="<?php echo esc_attr($log['id']); ?>">
                                    <?php esc_html_e('View Details', 'ga4-insights-generator'); ?>
                                </button>
                                <div class="log-details-modal" id="log-details-<?php echo esc_attr($log['id']); ?>" style="display:none;">
                                    <div class="log-details-content">
                                        <h2><?php esc_html_e('Log Details', 'ga4-insights-generator'); ?></h2>
                                        <strong><?php esc_html_e('Request Payload:', 'ga4-insights-generator'); ?></strong>
                                        <pre><?php echo esc_html($log['request_payload']); ?></pre>
                                        <strong><?php esc_html_e('Response Body:', 'ga4-insights-generator'); ?></strong>
                                        <pre><?php echo esc_html($log['response_body']); ?></pre>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php
            $total_pages = ceil($total_logs / $per_page);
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

<style>
.status-badge.status-success { background: #dff0d8; color: #3c763d; padding: 2px 8px; border-radius: 3px; }
.status-badge.status-failure { background: #f2dede; color: #a94442; padding: 2px 8px; border-radius: 3px; }
.log-details-modal { position: fixed; z-index: 99999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; }
.log-details-content { background: #fff; padding: 20px; border-radius: 4px; max-width: 700px; max-height: 80vh; overflow-y: auto; }
.log-details-content pre { background: #f8f8f8; padding: 10px; border-radius: 3px; }
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.view-log-details').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var logId = btn.getAttribute('data-log-id');
            var modal = document.getElementById('log-details-' + logId);
            if (modal) {
                modal.style.display = 'flex';
                modal.addEventListener('click', function(e) {
                    if (e.target === modal) {
                        modal.style.display = 'none';
                    }
                });
            }
        });
    });
});
</script> 