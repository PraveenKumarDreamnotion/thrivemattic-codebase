<?php
/**
 * Stats handler
 *
 * @package WPClaudeAssistant
 */

namespace WPClaudeAssistant\Admin;

/**
 * Stats class
 */
class Stats {

    /**
     * Track message usage
     *
     * @param int $tokens Number of tokens used.
     * @param int $user_id Optional. User ID. Defaults to current user.
     */
    public static function track_usage( $tokens, $user_id = null ) {
        if ( null === $user_id ) {
            $user_id = get_current_user_id();
        }

        $stats = get_option( 'wp_claude_assistant_stats', array(
            'total_messages' => 0,
            'total_tokens' => 0,
            'daily_usage' => array(),
            'user_usage' => array(),
        ) );

        // Update totals
        $stats['total_messages']++;
        $stats['total_tokens'] += $tokens;

        // Update daily usage
        $today = date( 'Y-m-d' );
        if ( ! isset( $stats['daily_usage'][$today] ) ) {
            $stats['daily_usage'][$today] = array(
                'messages' => 0,
                'tokens' => 0,
                'users' => array(),
            );
        }
        $stats['daily_usage'][$today]['messages']++;
        $stats['daily_usage'][$today]['tokens'] += $tokens;

        // Track per-user usage
        if ( ! isset( $stats['user_usage'][$user_id] ) ) {
            $stats['user_usage'][$user_id] = array(
                'total_messages' => 0,
                'total_tokens' => 0,
                'last_used' => 0,
                'daily_count' => 0,
            );
        }
        $stats['user_usage'][$user_id]['total_messages']++;
        $stats['user_usage'][$user_id]['total_tokens'] += $tokens;
        $stats['user_usage'][$user_id]['last_used'] = time();
        $stats['user_usage'][$user_id]['daily_count']++;

        // Check usage limits
        $options = get_option( 'wp_claude_assistant_options' );
        $daily_limit = $options['usage_limit'] ?? 50;
        
        if ( $stats['user_usage'][$user_id]['daily_count'] > $daily_limit ) {
            return new \WP_Error( 'usage_limit_exceeded', 
                sprintf( 
                    __( 'Daily usage limit of %d messages exceeded', 'wp-claude-assistant' ),
                    $daily_limit
                )
            );
        }

        // Reset daily counts at midnight
        $last_reset = get_option( 'wp_claude_assistant_last_reset', 0 );
        if ( date( 'Y-m-d', $last_reset ) !== date( 'Y-m-d' ) ) {
            foreach ( $stats['user_usage'] as &$user ) {
                $user['daily_count'] = 0;
            }
            update_option( 'wp_claude_assistant_last_reset', time() );
        }

        // Keep only last 30 days
        $stats['daily_usage'] = array_slice( $stats['daily_usage'], -30, 30, true );

        update_option( 'wp_claude_assistant_stats', $stats );
        return true;
    }

    /**
     * Log session activity
     *
     * @param string $action Action performed.
     * @param string $details Additional details.
     */
    public static function log_activity( $action, $details = '' ) {
        if ( ! session_id() ) {
            return;
        }

        $session = new \WPClaudeAssistant\Frontend\Session();
        $user_data = $session->get_user_data();

        $logs = get_option( 'wp_claude_assistant_logs', array() );
        
        $logs[] = array(
            'time' => time(),
            'session_id' => session_id(),
            'user' => $user_data['name'] ?? 'Unknown',
            'email' => $user_data['email'] ?? '',
            'action' => $action,
            'details' => $details,
        );

        // Keep only last 1000 logs
        $logs = array_slice( $logs, -1000 );

        update_option( 'wp_claude_assistant_logs', $logs );
    }
} 