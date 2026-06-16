<?php
/**
 * Background processor for OpenAI API calls
 *
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

namespace GA4_Insights;

class Background_Processor {
    
    private $encryption;
    
    /**
     * Initialize the background processor
     */
    public function __construct() {
        $this->encryption = new Encryption();
        
        // Add AJAX handlers for background processing
        add_action('wp_ajax_ga4_insights_start_background_process', array($this, 'start_background_process'));
        add_action('wp_ajax_nopriv_ga4_insights_start_background_process', array($this, 'start_background_process'));
        add_action('wp_ajax_ga4_insights_check_process_status', array($this, 'check_process_status'));
        add_action('wp_ajax_nopriv_ga4_insights_check_process_status', array($this, 'check_process_status'));
        
        // Add cron job for processing queued requests
        add_action('ga4_insights_process_background_queue', array($this, 'process_background_queue'));
        
        // Schedule the background processor cron if not already scheduled
        if (!wp_next_scheduled('ga4_insights_process_background_queue')) {
            wp_schedule_event(time(), 'ga4_insights_every_minute', 'ga4_insights_process_background_queue');
        }
        
        // Register custom cron interval
        add_filter('cron_schedules', array($this, 'add_custom_cron_interval'));
    }
    
    /**
     * Add custom cron interval for background processing
     */
    public function add_custom_cron_interval($schedules) {
        $schedules['ga4_insights_every_minute'] = array(
            'interval' => 60, // 1 minute
            'display' => __('Every Minute (GA4 Insights)', 'ga4-insights-generator')
        );
        return $schedules;
    }
    
    /**
     * Start background processing for OpenAI API call
     */
    public function start_background_process() {
        check_ajax_referer('ga4_insights_nonce', 'nonce');
        
        $property_id = sanitize_text_field($_POST['property_id'] ?? '');
        $user_email = sanitize_email($_POST['user_email'] ?? '');
        $session_key = sanitize_text_field($_POST['session_key'] ?? '');
        $ga4_data = $_POST['ga4_data'] ?? array();
        $process_type = sanitize_text_field($_POST['process_type'] ?? 'frontend_generation');
        
        if (empty($property_id) || empty($user_email) || empty($session_key) || empty($ga4_data)) {
            wp_send_json_error('Missing required parameters');
            return;
        }
        
        // Create a unique process ID
        $process_id = 'ga4_insights_' . md5($property_id . $user_email . $session_key . time());
        
        // Store the process data in transient
        $process_data = array(
            'process_id' => $process_id,
            'property_id' => $property_id,
            'user_email' => $user_email,
            'session_key' => $session_key,
            'ga4_data' => $ga4_data,
            'process_type' => $process_type,
            'status' => 'queued',
            'created_at' => current_time('mysql'),
            'started_at' => null,
            'completed_at' => null,
            'result' => null,
            'error' => null
        );
        
        // Store in transient for 2 hours
        set_transient($process_id, $process_data, 2 * HOUR_IN_SECONDS);
        
        // Add to processing queue
        $this->add_to_queue($process_id);
        
        wp_send_json_success(array(
            'process_id' => $process_id,
            'status' => 'queued',
            'message' => 'Background processing started'
        ));
    }
    
    /**
     * Check the status of a background process
     */
    public function check_process_status() {
        check_ajax_referer('ga4_insights_nonce', 'nonce');
        
        $process_id = sanitize_text_field($_POST['process_id'] ?? '');
        
        if (empty($process_id)) {
            wp_send_json_error('Missing process ID');
            return;
        }
        
        $process_data = get_transient($process_id);
        
        if (!$process_data) {
            wp_send_json_error('Process not found or expired');
            return;
        }
        
        wp_send_json_success(array(
            'status' => $process_data['status'],
            'result' => $process_data['result'],
            'error' => $process_data['error'],
            'progress' => $this->get_progress_percentage($process_data)
        ));
    }
    
    /**
     * Add process to the background queue
     */
    private function add_to_queue($process_id) {
        $queue = get_transient('ga4_insights_background_queue') ?: array();
        $queue[] = $process_id;
        set_transient('ga4_insights_background_queue', $queue, 2 * HOUR_IN_SECONDS);
    }
    
    /**
     * Process the background queue
     */
    public function process_background_queue() {
        $queue = get_transient('ga4_insights_background_queue') ?: array();
        
        if (empty($queue)) {
            return;
        }
        
        // Process up to 3 items per cron run to avoid overwhelming the server
        $items_to_process = array_slice($queue, 0, 3);
        
        foreach ($items_to_process as $process_id) {
            $this->process_single_item($process_id);
        }
        
        // Remove processed items from queue
        $remaining_queue = array_slice($queue, 3);
        if (empty($remaining_queue)) {
            delete_transient('ga4_insights_background_queue');
        } else {
            set_transient('ga4_insights_background_queue', $remaining_queue, 2 * HOUR_IN_SECONDS);
        }
    }
    
    /**
     * Process a single background item
     */
    private function process_single_item($process_id) {
        $process_data = get_transient($process_id);
        
        if (!$process_data) {
            return;
        }
        
        // Update status to processing
        $process_data['status'] = 'processing';
        $process_data['started_at'] = current_time('mysql');
        set_transient($process_id, $process_data, 2 * HOUR_IN_SECONDS);
        
        try {
            // Initialize OpenAI with session key
            $openai = new OpenAI($process_data['session_key']);
            
            // Make the API call with extended timeout
            $result = $openai->generate_specific_insights(
                $process_data['ga4_data'],
                $process_data['user_email'],
                '', // property_name will be determined in the function
                $process_data['process_type']
            );
            
            // Update process data with result
            $process_data['status'] = 'completed';
            $process_data['completed_at'] = current_time('mysql');
            $process_data['result'] = $result;
            $process_data['error'] = null;
            
            set_transient($process_id, $process_data, 2 * HOUR_IN_SECONDS);
            
            error_log('GA4 Insights - Background process completed: ' . $process_id);
            
        } catch (\Exception $e) {
            // Update process data with error
            $process_data['status'] = 'failed';
            $process_data['completed_at'] = current_time('mysql');
            $process_data['result'] = null;
            $process_data['error'] = $e->getMessage();
            
            set_transient($process_id, $process_data, 2 * HOUR_IN_SECONDS);
            
            error_log('GA4 Insights - Background process failed: ' . $process_id . ' - ' . $e->getMessage());
        }
    }
    
    /**
     * Get progress percentage based on process status
     */
    private function get_progress_percentage($process_data) {
        switch ($process_data['status']) {
            case 'queued':
                return 10;
            case 'processing':
                return 50;
            case 'completed':
                return 100;
            case 'failed':
                return 0;
            default:
                return 0;
        }
    }
    
    /**
     * Clean up expired processes
     */
    public function cleanup_expired_processes() {
        // This can be called periodically to clean up old processes
        // For now, we rely on transient expiration
    }
}
