<?php
/**
 * GA4 Insights Pattern Detector
 *
 * @package           GA4_Insights_Generator
 * @author            Your Name
 * @copyright         2024 Your Name or Company Name
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace GA4_Insights;

/**
 * Pattern detection for GA4 metrics to identify specific issues
 */
class Pattern_Detector {

    /**
     * Detect patterns across metrics to identify specific issues
     *
     * @param array $metrics Current period metrics
     * @param array|null $comparison_metrics Previous period metrics for comparison
     * @return array Detected patterns with their status and details
     */
    public function detect_patterns($metrics, $comparison_metrics = null) {
        $patterns = array(
            'engagementCrisis' => false,
            'trafficSourceShift' => false,
            'technicalIssue' => false
        );

        $pattern_details = array();

        // Calculate percentage changes if comparison data is available
        $changes = $this->calculate_metric_changes($metrics, $comparison_metrics);

        // Detect Engagement Crisis Pattern
        if ($this->detect_engagement_crisis($metrics, $changes)) {
            $patterns['engagementCrisis'] = true;
            $pattern_details['engagementCrisis'] = $this->get_engagement_crisis_details($metrics, $changes);
        }

        // Detect Traffic Source Shift Pattern
        if ($this->detect_traffic_source_shift($metrics, $changes)) {
            $patterns['trafficSourceShift'] = true;
            $pattern_details['trafficSourceShift'] = $this->get_traffic_source_shift_details($metrics, $changes);
        }

        // Detect Technical Issue Pattern
        if ($this->detect_technical_issue($metrics)) {
            $patterns['technicalIssue'] = true;
            $pattern_details['technicalIssue'] = $this->get_technical_issue_details($metrics);
        }

        return array(
            'patterns' => $patterns,
            'details' => $pattern_details,
            'has_patterns' => in_array(true, $patterns)
        );
    }

    /**
     * Calculate percentage changes for metrics
     *
     * @param array $current_metrics Current period metrics
     * @param array|null $comparison_metrics Previous period metrics
     * @return array Calculated changes
     */
    private function calculate_metric_changes($current_metrics, $comparison_metrics) {
        $changes = array();

        if (!$comparison_metrics) {
            return $changes;
        }

        foreach ($current_metrics as $metric_name => $current_data) {
            if (isset($comparison_metrics[$metric_name])) {
                $current_value = $current_data['total'] ?? 0;
                $previous_value = $comparison_metrics[$metric_name]['total'] ?? 0;
                
                if ($previous_value > 0) {
                    $change = (($current_value - $previous_value) / $previous_value) * 100;
                    $changes[$metric_name] = $change;
                } else {
                    $changes[$metric_name] = 0;
                }
            }
        }

        return $changes;
    }

    /**
     * Detect engagement crisis pattern
     * Pattern: bounceRate.change > 15 && sessionDuration.change < -20 && pagesPerSession.change < -15
     *
     * @param array $metrics Current metrics
     * @param array $changes Calculated changes
     * @return bool True if engagement crisis is detected
     */
    private function detect_engagement_crisis($metrics, $changes) {
        $bounce_rate_change = $changes['bounceRate'] ?? 0;
        $session_duration_change = $changes['averageSessionDuration'] ?? 0;
        $pages_per_session_change = $changes['screenPageViewsPerSession'] ?? 0;

        return (
            $bounce_rate_change > 15 &&
            $session_duration_change < -20 &&
            $pages_per_session_change < -15
        );
    }

    /**
     * Detect traffic source shift pattern
     * Pattern: organicTraffic.change < -30 || directTraffic.change > 50
     * Note: This is a simplified version as we don't have direct traffic source data
     * We'll use newUsers vs totalUsers as a proxy for organic traffic changes
     *
     * @param array $metrics Current metrics
     * @param array $changes Calculated changes
     * @return bool True if traffic source shift is detected
     */
    private function detect_traffic_source_shift($metrics, $changes) {
        // Using newUsers as a proxy for organic traffic
        $new_users_change = $changes['newUsers'] ?? 0;
        $total_users_change = $changes['totalUsers'] ?? 0;

        // Detect significant drop in new users (organic traffic proxy)
        $organic_traffic_drop = $new_users_change < -30;
        
        // Detect significant increase in total users (could indicate direct traffic)
        $direct_traffic_increase = $total_users_change > 50;

        return $organic_traffic_drop || $direct_traffic_increase;
    }

    /**
     * Detect technical issue pattern
     * Pattern: bounceRate.value > 80 && avgEngagementTime.value === 0
     *
     * @param array $metrics Current metrics
     * @return bool True if technical issue is detected
     */
    private function detect_technical_issue($metrics) {
        $bounce_rate = $metrics['bounceRate']['total'] ?? 0;
        $avg_engagement_time = $metrics['avgEngagementTime']['total'] ?? 0;

        return (
            $bounce_rate > 80 &&
            $avg_engagement_time === 0
        );
    }

    /**
     * Get details for engagement crisis pattern
     *
     * @param array $metrics Current metrics
     * @param array $changes Calculated changes
     * @return array Pattern details
     */
    private function get_engagement_crisis_details($metrics, $changes) {
        return array(
            'description' => 'Significant engagement crisis detected',
            'indicators' => array(
                'bounce_rate_change' => $changes['bounceRate'] ?? 0,
                'session_duration_change' => $changes['averageSessionDuration'] ?? 0,
                'pages_per_session_change' => $changes['screenPageViewsPerSession'] ?? 0
            ),
            'severity' => 'high',
            'focus_areas' => array(
                'User engagement optimization',
                'Content quality improvement',
                'Site performance analysis'
            )
        );
    }

    /**
     * Get details for traffic source shift pattern
     *
     * @param array $metrics Current metrics
     * @param array $changes Calculated changes
     * @return array Pattern details
     */
    private function get_traffic_source_shift_details($metrics, $changes) {
        return array(
            'description' => 'Significant traffic source shift detected',
            'indicators' => array(
                'new_users_change' => $changes['newUsers'] ?? 0,
                'total_users_change' => $changes['totalUsers'] ?? 0
            ),
            'severity' => 'medium',
            'focus_areas' => array(
                'SEO strategy review',
                'Organic traffic analysis',
                'Marketing channel optimization'
            )
        );
    }

    /**
     * Get details for technical issue pattern
     *
     * @param array $metrics Current metrics
     * @return array Pattern details
     */
    private function get_technical_issue_details($metrics) {
        return array(
            'description' => 'Technical issue detected - extremely high bounce rate with zero engagement',
            'indicators' => array(
                'bounce_rate' => $metrics['bounceRate']['total'] ?? 0,
                'avg_engagement_time' => $metrics['avgEngagementTime']['total'] ?? 0
            ),
            'severity' => 'critical',
            'focus_areas' => array(
                'Site performance audit',
                'Technical error investigation',
                'User experience analysis'
            )
        );
    }

    /**
     * Format patterns for AI prompt inclusion
     *
     * @param array $pattern_data Detected patterns and details
     * @return string Formatted pattern information for AI prompt
     */
    public function format_patterns_for_ai($pattern_data) {
        if (!$pattern_data['has_patterns']) {
            return '';
        }

        $formatted = "\n\n=== DETECTED PATTERNS FOR ROOT CAUSE ANALYSIS ===\n";
        
        foreach ($pattern_data['patterns'] as $pattern_name => $is_detected) {
            if ($is_detected && isset($pattern_data['details'][$pattern_name])) {
                $details = $pattern_data['details'][$pattern_name];
                $formatted .= "\n**{$pattern_name}** (Severity: {$details['severity']}):\n";
                $formatted .= "- {$details['description']}\n";
                
                if (!empty($details['indicators'])) {
                    $formatted .= "- Key indicators: ";
                    $indicator_strings = array();
                    foreach ($details['indicators'] as $indicator => $value) {
                        $indicator_strings[] = "{$indicator}: {$value}";
                    }
                    $formatted .= implode(', ', $indicator_strings) . "\n";
                }
                
                if (!empty($details['focus_areas'])) {
                    $formatted .= "- Focus areas: " . implode(', ', $details['focus_areas']) . "\n";
                }
            }
        }
        
        $formatted .= "\nPlease focus your analysis on these detected patterns and provide specific root cause analysis and actionable recommendations.\n";
        
        return $formatted;
    }
}

