<?php
/**
 * Provide a admin area view for the plugin subscribers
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

// Get subscribers from database
global $wpdb;
$page = isset($_GET['paged']) ? absint($_GET['paged']) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

        $total_subscribers = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ga4_insights_subscribers_for_weekly_updates");
$subscribers = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}ga4_insights_subscribers_for_weekly_updates ORDER BY created_at DESC LIMIT %d OFFSET %d",
        $per_page,
        $offset
    ),
    ARRAY_A
);
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e('Weekly Update Subscribers', 'ga4-insights-generator'); ?></h1>

    <div class="ga4-insights-subscribers-container">
        <?php if (empty($subscribers)) : ?>
            <div class="ga4-insights-no-subscribers">
                <p><?php esc_html_e('No subscribers found.', 'ga4-insights-generator'); ?></p>
            </div>
        <?php else : ?>
            <div class="tablenav top">
                <div class="tablenav-pages">
                    <span class="displaying-num">
                        <?php printf(
                            /* translators: %s: number of subscribers */
                            esc_html__('%s subscribers', 'ga4-insights-generator'),
                            number_format_i18n($total_subscribers)
                        ); ?>
                    </span>
                </div>
            </div>

            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Name', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Subscriber ID', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Designation', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('GA4 Account', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Property', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Reports Sent', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Last Report Status', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Last Report Date', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Actions', 'ga4-insights-generator'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subscribers as $subscriber) : 
                        $created_date = mysql2date('F j, Y g:i a', $subscriber['created_at']);
                        $last_report_date = !empty($subscriber['last_report_date']) 
                            ? mysql2date('F j, Y g:i a', $subscriber['last_report_date'])
                            : '-';
                        $status_class = 'status-' . sanitize_html_class($subscriber['last_report_status'] ?? 'pending');
                    ?>
                        <tr>
                            <td><?php echo esc_html($subscriber['name']); ?></td>
                            <td><?php echo esc_html($subscriber['subscriber_id']); ?></td>
                            <td><?php echo esc_html($subscriber['designation']); ?></td>
                            <td><?php echo esc_html($subscriber['user_email']); ?></td>
                            <td><?php echo esc_html($subscriber['property_name']); ?></td>
                            <td><?php echo esc_html($subscriber['reports_sent']); ?></td>
                            <td>
                                <span class="report-status <?php echo esc_attr($status_class); ?>">
                                    <?php 
                                    echo esc_html(ucfirst($subscriber['last_report_status'] ?? 'pending'));
                                    if ($subscriber['last_report_error'] ?? false) {
                                        echo ' <span class="dashicons dashicons-info" title="' . esc_attr($subscriber['last_report_error']) . '"></span>';
                                    }
                                    ?>
                                </span>
                            </td>
                            <td><?php echo esc_html($last_report_date); ?></td>
                            <td>
                                <div class="row-actions">
                                    <button type="button" 
                                            class="button button-small send-report" 
                                            data-id="<?php echo esc_attr($subscriber['id']); ?>"
                                            <?php echo empty($subscriber['user_email']) ? 'disabled' : ''; ?>>
                                        <?php 
                                        if (empty($subscriber['user_email'])) {
                                            esc_html_e('No GA4 Account', 'ga4-insights-generator');
                                        } else {
                                            esc_html_e('Send Report', 'ga4-insights-generator');
                                        }
                                        ?>
                                    </button>
                                    <button type="button" 
                                            class="button button-small button-link-delete delete-subscriber" 
                                            data-id="<?php echo esc_attr($subscriber['id']); ?>"
                                            data-email="<?php echo esc_attr($subscriber['subscriber_email']); ?>">
                                        <?php esc_html_e('Delete', 'ga4-insights-generator'); ?>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php
            $total_pages = ceil($total_subscribers / $per_page);
            if ($total_pages > 1) :
                echo '<div class="tablenav bottom"><div class="tablenav-pages">';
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
.ga4-insights-subscribers-container {
    margin-top: 20px;
}

.ga4-insights-no-subscribers {
    background: #fff;
    padding: 20px;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    text-align: center;
}

.tablenav-pages {
    margin: 1em 0;
}

.button-link-delete {
    color: #dc3232;
}

.button-link-delete:hover {
    color: #dc3232;
    text-decoration: underline;
}

.row-actions {
    display: flex;
    gap: 10px;
    left: 0px !important;
}

.send-report {
    background: #007cba !important;
    color: #fff !important;
    border-color: #007cba !important;
}

.send-report:hover {
    background: #006ba1 !important;
    border-color: #006ba1 !important;
}

.send-report[disabled] {
    background: #ccc !important;
    border-color: #ccc !important;
    cursor: not-allowed;
}

/* Status indicator styles */
.report-status {
    display: inline-flex;
    align-items: center;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 12px;
    line-height: 1;
}

.status-success {
    background-color: #d4edda;
    color: #155724;
}

.status-failed {
    background-color: #f8d7da;
    color: #721c24;
}

.status-processing {
    background-color: #fff3cd;
    color: #856404;
}

.status-pending {
    background-color: #e2e3e5;
    color: #383d41;
}

.report-status .dashicons {
    margin-left: 4px;
    font-size: 16px;
    width: 16px;
    height: 16px;
    cursor: help;
}

/* Add these styles for the reauthorization modal */
.ga4-reauth-modal {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 100000;
    display: flex;
    align-items: center;
    justify-content: center;
}

.ga4-reauth-content {
    background: white;
    padding: 30px;
    border-radius: 8px;
    max-width: 500px;
    width: 90%;
    text-align: center;
}

.ga4-reauth-actions {
    margin-top: 20px;
    display: flex;
    gap: 10px;
    justify-content: center;
}
</style>

<script>
jQuery(document).ready(function($) {
    $('.delete-subscriber').on('click', function() {
        const id = $(this).data('id');
        const email = $(this).data('email');
        
        if (confirm(`<?php esc_html_e('Are you sure you want to delete this subscriber?', 'ga4-insights-generator'); ?>`)) {
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'ga4_insights_delete_subscriber',
                    nonce: '<?php echo wp_create_nonce('ga4_insights_admin_nonce'); ?>',
                    id: id,
                    email: email
                },
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert(response.data || '<?php esc_html_e('Error deleting subscriber', 'ga4-insights-generator'); ?>');
                    }
                }
            });
        }
    });

    $('.send-report').on('click', function() {
        const button = $(this);
        const id = button.data('id');
        
        button.prop('disabled', true).text('<?php esc_html_e('Sending...', 'ga4-insights-generator'); ?>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ga4_insights_send_manual_report',
                nonce: '<?php echo wp_create_nonce('ga4_insights_admin_nonce'); ?>',
                subscriber_id: id
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    if (response.data && typeof response.data === 'object' && response.data.code === 'reauth_required') {
                        // Create reauthorization modal
                        const modal = $(`
                            <div class="ga4-reauth-modal">
                                <div class="ga4-reauth-content">
                                    <h3><?php esc_html_e('Google Reauthorization Required', 'ga4-insights-generator'); ?></h3>
                                    <p><?php esc_html_e('The Google authentication has expired. Please reconnect the Google account to continue receiving reports.', 'ga4-insights-generator'); ?></p>
                                    <div class="ga4-reauth-actions">
                                        <a href="${response.data.auth_url}" class="button button-primary" target="_blank">
                                            <?php esc_html_e('Reconnect Google Account', 'ga4-insights-generator'); ?>
                                        </a>
                                        <button class="button" onclick="jQuery('.ga4-reauth-modal').remove();">
                                            <?php esc_html_e('Cancel', 'ga4-insights-generator'); ?>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        `);
                        
                        $('body').append(modal);
                    } else {
                        const errorMessage = typeof response.data === 'string' ? response.data : '<?php esc_html_e('Error sending report', 'ga4-insights-generator'); ?>';
                        alert(errorMessage);
                    }
                    button.prop('disabled', false).text('<?php esc_html_e('Send Report', 'ga4-insights-generator'); ?>');
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('AJAX Error:', textStatus, errorThrown);
                alert('<?php esc_html_e('Error sending report', 'ga4-insights-generator'); ?>');
                button.prop('disabled', false).text('<?php esc_html_e('Send Report', 'ga4-insights-generator'); ?>');
            }
        });
    });
});
</script> 