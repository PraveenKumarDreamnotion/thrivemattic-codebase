<?php
/**
 * Provide a admin area view for the plugin users
 *
 * @since      1.0.0
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/admin/partials
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

// Get users from database with pagination
global $wpdb;
$page = isset($_GET['paged']) ? absint($_GET['paged']) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Get filter value
$subscription_filter = isset($_GET['subscription_filter']) ? sanitize_text_field($_GET['subscription_filter']) : 'all';

// Build the WHERE clause based on filter
$where_clause = '';
if ($subscription_filter === 'subscribed') {
    $where_clause = "WHERE subscriber = 'Yes'";
} elseif ($subscription_filter === 'non_subscribed') {
    $where_clause = "WHERE subscriber = 'No'";
}

// Get total users count with filter
$total_users = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ga4_insights_auth_details $where_clause");

// Get filtered users
$users = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}ga4_insights_auth_details $where_clause ORDER BY updated_at DESC LIMIT %d OFFSET %d",
        $per_page,
        $offset
    ),
    ARRAY_A
);
?>

<style>
.ga4-insights-filter {
    margin: 15px 0;
    padding: 10px;
    background: #fff;
    border: 1px solid #ccd0d4;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}
.ga4-insights-filter select {
    margin-left: 8px;
    vertical-align: middle;
}
.ga4-insights-filter label {
    font-weight: 600;
    vertical-align: middle;
}
</style>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e('GA4 Insights Users', 'ga4-insights-generator'); ?></h1>

    <div class="ga4-insights-filter">
        <form method="get">
            <input type="hidden" name="page" value="<?php echo esc_attr($_GET['page']); ?>" />
            <label for="subscription_filter"><?php esc_html_e('Filter by Subscription:', 'ga4-insights-generator'); ?></label>
            <select name="subscription_filter" id="subscription_filter" onchange="this.form.submit()">
                <option value="all" <?php selected($subscription_filter, 'all'); ?>><?php esc_html_e('All Users', 'ga4-insights-generator'); ?></option>
                <option value="subscribed" <?php selected($subscription_filter, 'subscribed'); ?>><?php esc_html_e('Subscribed Users', 'ga4-insights-generator'); ?></option>
                <option value="non_subscribed" <?php selected($subscription_filter, 'non_subscribed'); ?>><?php esc_html_e('Non-Subscribed Users', 'ga4-insights-generator'); ?></option>
            </select>
        </form>
    </div>

    <div class="ga4-insights-users-container">
        <?php if (empty($users)) : ?>
            <div class="ga4-insights-no-users">
                <p><?php esc_html_e('No users found.', 'ga4-insights-generator'); ?></p>
            </div>
        <?php else : ?>
            <div class="tablenav top">
                <div class="tablenav-pages">
                    <span class="displaying-num">
                        <?php printf(
                            /* translators: %s: number of users */
                            esc_html__('%s users', 'ga4-insights-generator'),
                            number_format_i18n($total_users)
                        ); ?>
                    </span>
                    <?php
                    echo paginate_links(array(
                        'base' => add_query_arg(array(
                            'paged' => '%#%',
                            'subscription_filter' => $subscription_filter
                        )),
                        'format' => '',
                        'prev_text' => __('&laquo;'),
                        'next_text' => __('&raquo;'),
                        'total' => ceil($total_users / $per_page),
                        'current' => $page
                    ));
                    ?>
                </div>
            </div>

            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('ID', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Email', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Name', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Property Name', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Property ID', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Subscriber', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Paid', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Subscription', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('From Date', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Till Date', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Last Updated', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Report Count', 'ga4-insights-generator'); ?></th>
                        <th><?php esc_html_e('Actions', 'ga4-insights-generator'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user) : 
                        $updated_date = mysql2date('F j, Y g:i a', $user['updated_at']);
                        $from_date = !empty($user['from_date']) ? mysql2date('F j, Y', $user['from_date']) : '-';
                        $till_date = !empty($user['till_date']) ? mysql2date('F j, Y', $user['till_date']) : '-';
                    ?>
                        <tr>
                            <td><?php echo esc_html($user['id']); ?></td>
                            <td><?php echo esc_html($user['user_email']); ?></td>
                            <td><?php echo $user['subscriber'] === 'Yes' ? esc_html($user['name']) : ''; ?></td>
                            <td><?php echo esc_html($user['property_name']); ?></td>
                            <td><?php echo esc_html($user['property_id']); ?></td>
                            <td>
                                <span class="status-badge <?php echo $user['subscriber'] === 'Yes' ? 'status-success' : ''; ?>">
                                    <?php echo esc_html($user['subscriber']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge <?php echo $user['paid'] === 'Yes' ? 'status-success' : ''; ?>">
                                    <?php echo esc_html($user['paid']); ?>
                                </span>
                            </td>
                            <td>
                                <?php 
                                if ($user['paid'] === 'Yes') {
                                    echo esc_html(ucfirst($user['subscription'] ?: 'N/A'));
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td><?php echo esc_html($from_date); ?></td>
                            <td><?php echo esc_html($till_date); ?></td>
                            <td><?php echo esc_html($updated_date); ?></td>
                            <td class="report-count-cell" data-user-id="<?php echo esc_attr($user['id']); ?>"><?php echo esc_html($user['report_count'] ?? 0); ?></td>
                            <td>
                                <button class="button button-small send-report" 
                                        data-id="<?php echo esc_attr($user['id']); ?>"
                                        data-email="<?php echo esc_attr($user['user_email']); ?>"
                                        <?php echo empty($user['user_email']) ? 'disabled' : ''; ?>>
                                    <?php 
                                    if (empty($user['user_email'])) {
                                        esc_html_e('No Email', 'ga4-insights-generator');
                                    } else {
                                        esc_html_e('Send Report', 'ga4-insights-generator');
                                    }
                                    ?>
                                </button>
                                <button class="button toggle-paid-status" 
                                        data-user-id="<?php echo esc_attr($user['id']); ?>"
                                        data-current-status="<?php echo esc_attr($user['paid']); ?>"
                                        data-nonce="<?php echo wp_create_nonce('ga4_insights_toggle_paid_status'); ?>">
                                    <?php echo $user['paid'] === 'Yes' ? 
                                        esc_html__('Mark as Unpaid', 'ga4-insights-generator') : 
                                        esc_html__('Mark as Paid', 'ga4-insights-generator'); ?>
                                </button>
                                <button class="button update-subscription-status" 
                                        data-user-id="<?php echo esc_attr($user['id']); ?>"
                                        data-nonce="<?php echo wp_create_nonce('ga4_insights_update_subscription'); ?>">
                                    <?php esc_html_e('Update Subscription', 'ga4-insights-generator'); ?>
                                </button>
                                <?php if ($user['paid'] === 'Yes' && $user['subscription']) : ?>
                                    <button class="button cancel-subscription"
                                            data-user-id="<?php echo esc_attr($user['id']); ?>"
                                            data-nonce="<?php echo wp_create_nonce('ga4_insights_cancel_subscription'); ?>">
                                        <?php esc_html_e('Cancel Subscription', 'ga4-insights-generator'); ?>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<div id="subscription-modal" class="modal" style="display: none;">
    <div class="modal-content">
        <h3><?php esc_html_e('Update Subscription', 'ga4-insights-generator'); ?></h3>
        <form id="subscription-form">
            <p>
                <label>
                    <input type="radio" name="subscription_type" value="monthly" checked>
                    <?php esc_html_e('Monthly Subscription', 'ga4-insights-generator'); ?>
                </label>
            </p>
            <p>
                <label>
                    <input type="radio" name="subscription_type" value="yearly">
                    <?php esc_html_e('Yearly Subscription', 'ga4-insights-generator'); ?>
                </label>
            </p>
            <p class="submit">
                <button type="submit" class="button button-primary"><?php esc_html_e('Update', 'ga4-insights-generator'); ?></button>
                <button type="button" class="button modal-close"><?php esc_html_e('Cancel', 'ga4-insights-generator'); ?></button>
            </p>
        </form>
    </div>
</div>

<style>
.status-badge {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 12px;
    line-height: 1;
    background-color: #e2e3e5;
    color: #383d41;
}

.status-badge.status-success {
    background-color: #d4edda;
    color: #155724;
}

.toggle-paid-status {
    min-width: 100px;
}

.send-report {
    background: #007cba !important;
    color: #fff !important;
    border-color: #007cba !important;
    margin-right: 5px !important;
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

.ga4-reauth-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 100000;
    display: flex;
    align-items: center;
    justify-content: center;
}

.ga4-reauth-content {
    background: #fff;
    padding: 20px;
    border-radius: 4px;
    max-width: 400px;
    width: 100%;
}

.ga4-reauth-actions {
    margin-top: 20px;
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}

.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: #fefefe;
    margin: 15% auto;
    padding: 20px;
    border: 1px solid #888;
    width: 400px;
    max-width: 80%;
    border-radius: 4px;
}

.modal-close {
    margin-left: 10px;
}
</style>

<script type="text/javascript">
jQuery(document).ready(function($) {
    let currentUserId = null;
    let currentNonce = null;

    $('.toggle-paid-status').on('click', function(e) {
        e.preventDefault();
        
        const button = $(this);
        const userId = button.data('user-id');
        const currentStatus = button.data('current-status');
        const newStatus = currentStatus === 'Yes' ? 'No' : 'Yes';
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ga4_insights_toggle_paid_status',
                user_id: userId,
                status: newStatus,
                nonce: button.data('nonce')
            },
            beforeSend: function() {
                button.prop('disabled', true);
            },
            success: function(response) {
                if (response.success) {
                    // Update the status badge
                    const statusBadge = button.closest('tr').find('.status-badge').last();
                    statusBadge.text(newStatus);
                    statusBadge.toggleClass('status-success');
                    
                    // Update button text and data
                    button.text(newStatus === 'Yes' ? 'Mark as Unpaid' : 'Mark as Paid');
                    button.data('current-status', newStatus);
                } else {
                    alert('Failed to update status: ' + response.data);
                }
            },
            error: function() {
                alert('Failed to update status. Please try again.');
            },
            complete: function() {
                button.prop('disabled', false);
            }
        });
    });

    $('.update-subscription-status').on('click', function(e) {
        e.preventDefault();
        currentUserId = $(this).data('user-id');
        currentNonce = $(this).data('nonce');
        $('#subscription-modal').show();
    });

    $('.modal-close').on('click', function() {
        $('#subscription-modal').hide();
    });

    $('#subscription-form').on('submit', function(e) {
        e.preventDefault();
        const subscriptionType = $('input[name="subscription_type"]:checked').val();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ga4_insights_update_subscription',
                user_id: currentUserId,
                subscription_type: subscriptionType,
                nonce: currentNonce
            },
            beforeSend: function() {
                $('#subscription-form button').prop('disabled', true);
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Failed to update subscription: ' + response.data);
                }
            },
            error: function() {
                alert('Failed to update subscription. Please try again.');
            },
            complete: function() {
                $('#subscription-form button').prop('disabled', false);
                $('#subscription-modal').hide();
            }
        });
    });

    $('.cancel-subscription').on('click', function(e) {
        e.preventDefault();
        if (!confirm('Are you sure you want to cancel this subscription?')) {
            return;
        }

        const button = $(this);
        const userId = button.data('user-id');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ga4_insights_cancel_subscription',
                user_id: userId,
                nonce: button.data('nonce')
            },
            beforeSend: function() {
                button.prop('disabled', true);
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Failed to cancel subscription: ' + response.data);
                }
            },
            error: function() {
                alert('Failed to cancel subscription. Please try again.');
            },
            complete: function() {
                button.prop('disabled', false);
            }
        });
    });

    // Handle send report button click
    $('.send-report').on('click', function() {
        const button = $(this);
        const id = button.data('id');
        const reportCountCell = button.closest('tr').find('.report-count-cell');
        let currentCount = parseInt(reportCountCell.text(), 10) || 0;
        button.prop('disabled', true).text('<?php esc_html_e('Sending...', 'ga4-insights-generator'); ?>');
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ga4_insights_send_manual_report',
                nonce: '<?php echo wp_create_nonce('ga4_insights_admin_nonce'); ?>',
                user_id: id
            },
            success: function(response) {
                if (response.success) {
                    alert('<?php esc_html_e('Report sent successfully!', 'ga4-insights-generator'); ?>');
                    // Increment the report count in the UI
                    reportCountCell.text(currentCount + 1);
                } else {
                    const errorMessage = typeof response.data === 'string' ? response.data : '<?php esc_html_e('Error sending report', 'ga4-insights-generator'); ?>';
                    alert(errorMessage);
                }
                button.prop('disabled', false).text('<?php esc_html_e('Send Report', 'ga4-insights-generator'); ?>');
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