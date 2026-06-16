<?php
/**
 * Admin interface for property synchronization
 *
 * @since      1.0.0
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

namespace GA4_Insights;

class Property_Sync_Admin {

    /**
     * Initialize the admin interface
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_post_ga4_insights_sync_properties', array($this, 'handle_sync_request'));
    }

    /**
     * Add admin menu page
     */
    public function add_admin_menu() {
        add_submenu_page(
            'ga4-insights',
            'Property Sync',
            'Property Sync',
            'manage_options',
            'ga4-insights-property-sync',
            array($this, 'render_admin_page')
        );
    }

    /**
     * Render the admin page
     */
    public function render_admin_page() {
        global $wpdb;
        
        // Get statistics
        $user_reports_table = $wpdb->prefix . 'ga4_insights_user_reports';
        $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
        
        $total_user_reports = $wpdb->get_var("SELECT COUNT(*) FROM {$user_reports_table}");
        $user_reports_with_property = $wpdb->get_var("SELECT COUNT(*) FROM {$user_reports_table} WHERE property_name IS NOT NULL");
        $user_reports_without_property = $wpdb->get_var("SELECT COUNT(*) FROM {$user_reports_table} WHERE property_name IS NULL");
        
        $total_auth_records = $wpdb->get_var("SELECT COUNT(*) FROM {$auth_table}");
        
        ?>
        <div class="wrap">
            <h1>GA4 Insights - Property Name Synchronization</h1>
            
            <div class="notice notice-info">
                <p>This page allows you to manually synchronize property_name data from the auth_details table to the user_reports table.</p>
            </div>
            
            <h2>Current Status</h2>
            <table class="widefat">
                <thead>
                    <tr>
                        <th>Metric</th>
                        <th>Count</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Total user_reports records</td>
                        <td><?php echo esc_html($total_user_reports); ?></td>
                    </tr>
                    <tr>
                        <td>User reports with property_name</td>
                        <td><?php echo esc_html($user_reports_with_property); ?></td>
                    </tr>
                    <tr>
                        <td>User reports without property_name</td>
                        <td><?php echo esc_html($user_reports_without_property); ?></td>
                    </tr>
                    <tr>
                        <td>Total auth_details records</td>
                        <td><?php echo esc_html($total_auth_records); ?></td>
                    </tr>
                </tbody>
            </table>
            
            <h2>Manual Sync</h2>
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                <?php wp_nonce_field('ga4_insights_sync_properties', 'ga4_insights_sync_nonce'); ?>
                <input type="hidden" name="action" value="ga4_insights_sync_properties">
                
                <p>
                    <label>
                        <input type="checkbox" name="sync_all" value="1" checked>
                        Sync all existing records that don't have property_name set
                    </label>
                </p>
                
                <p>
                    <label>
                        <input type="checkbox" name="force_sync" value="1">
                        Force sync all records (overwrite existing property_name values)
                    </label>
                </p>
                
                <?php submit_button('Run Property Sync', 'primary', 'submit', false); ?>
            </form>
            
            <?php if (isset($_GET['sync_results'])): ?>
                <h2>Last Sync Results</h2>
                <div class="notice notice-success">
                    <p>Sync completed successfully!</p>
                    <ul>
                        <li>Total processed: <?php echo esc_html($_GET['total'] ?? 0); ?></li>
                        <li>Successful updates: <?php echo esc_html($_GET['success'] ?? 0); ?></li>
                        <li>Failed updates: <?php echo esc_html($_GET['failed'] ?? 0); ?></li>
                    </ul>
                </div>
            <?php endif; ?>
            
            <h2>Test Property Sync</h2>
            <p>
                <a href="<?php echo plugin_dir_url(__FILE__) . '../test-property-sync.php'; ?>" class="button button-secondary">
                    Run Property Sync Test
                </a>
            </p>
        </div>
        <?php
    }

    /**
     * Handle sync request
     */
    public function handle_sync_request() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['ga4_insights_sync_nonce'], 'ga4_insights_sync_properties')) {
            wp_die('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized access');
        }
        
        try {
            $property_sync = new Property_Sync();
            $results = $property_sync->sync_all_existing_records();
            
            // Redirect with results
            $redirect_url = add_query_arg(array(
                'page' => 'ga4-insights-property-sync',
                'sync_results' => '1',
                'total' => $results['total_processed'],
                'success' => $results['successful_updates'],
                'failed' => $results['failed_updates']
            ), admin_url('admin.php'));
            
            wp_redirect($redirect_url);
            exit;
            
        } catch (\Exception $e) {
            wp_die('Error during sync: ' . $e->getMessage());
        }
    }
} 