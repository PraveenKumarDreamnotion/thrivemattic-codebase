<?php
/**
 * Handle email functionality for GA4 Insights
 *
 * @since      1.0.0
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

namespace GA4_Insights;

class Email_Handler {
    /**
     * Send a report via email
     *
     * @param string $to_email Recipient email address
     * @param string $report_content The report content
     * @param string $recipient_name Recipient name
     * @param string $property_name GA4 property name
     * @param bool $bypass_limit Whether to bypass the email limit check
     * @param string $associated_email Associated email address
     * @param string $real_property_name The original property name for internal use (upgrade link, etc)
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    public function send_report($to_email, $report_content, $recipient_name = '', $subject_property_name = '', $bypass_limit = false, $associated_email = '', $real_property_name = '') {
        error_log('GA4 Insights - send_report() called');
        try {
            if (empty($to_email)) {
                throw new \Exception('Recipient email is required');
            }

            // Only check limits if not bypassing
            if (!$bypass_limit) {
                // Check if recipient is a paid user first
                global $wpdb;
                $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
                $is_paid = $wpdb->get_var($wpdb->prepare(
                    "SELECT paid FROM {$auth_table} 
                    WHERE user_email = %s AND paid = 'Yes' 
                    LIMIT 1",
                    $to_email
                ));

                // Check report count for non-paid users
                if ($is_paid !== 'Yes') {
                    $tracking_table = $wpdb->prefix . 'ga4_insights_email_tracking';
                    $count = $wpdb->get_var($wpdb->prepare(
                        "SELECT COUNT(*) FROM {$tracking_table} 
                        WHERE email_address = %s 
                        AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
                        $to_email
                    ));

                    if ($count >= 4) {
                        if (defined('WP_DEBUG') && WP_DEBUG) {
                            error_log(sprintf(
                                'GA4 Insights - Blocking email - Limit reached for: %s, Count: %d',
                                $to_email,
                                $count
                            ));
                        }
                        return new \WP_Error(
                            'free_limit_reached',
                            sprintf(
                                __('Email limit reached for %s. Please upgrade to continue receiving reports.', 'ga4-insights-generator'),
                                $to_email
                            )
                        );
                    }
                }
            }

            // Store current context for template generation
            $this->current_email = $to_email;
            $this->current_user_email = $associated_email;
            $this->current_property = $real_property_name;

            // Set current property for internal use (upgrade link, etc) using the real property name
            if (!empty($real_property_name)) {
                $this->set_current_property($real_property_name);
            }

            // Format the email content using template
            $formatted_content = $this->get_email_template(
                $report_content,
                $recipient_name,
                $to_email
            );

            // Format subject based on context
            if ($this->is_weekly_update) {
                $subject = sprintf(
                    __(' %s: Weekly Analytics Report is Ready', 'ga4-insights-generator'),
                    $subject_property_name
                );
            } else {
                // Always use property name and associated email for subject
                $subject = sprintf(
                    __('GA4 AI Report for %s by %s', 'ga4-insights-generator'),
                    $subject_property_name ?: 'Unknown Property',
                    $associated_email ?: 'Unknown User'
                );
            }

            // Determine email type and source for logging
            if ($this->is_weekly_update) {
                $email_type = 'weekly_update';
                $source = 'cron';
            } elseif ($this->is_manual_report) {
                $email_type = 'manual_report';
                $source = 'manual';
            } else {
                $email_type = 'frontend_share';
                $source = 'frontend';
            }
            // Send the email
            $result = $this->send_via_brevo($to_email, $subject, $formatted_content, $recipient_name, $email_type, $source);

            // Track the email send if successful and not bypassing limit
            if ($result && !$bypass_limit) {
                $this->track_email_send($to_email);
            }

            return $result;
        } catch (\Exception $e) {
            error_log('GA4 Insights - Email error: ' . $e->getMessage());
            return new \WP_Error('email_failed', $e->getMessage());
        }
    }

    /**
     * Clean report content for email
     *
     * @param string $content Raw HTML content
     * @param bool $is_frontend_share Whether this is a frontend shared report
     * @return string Cleaned HTML content
     */
    public function clean_content_for_email($content, $is_frontend_share = false) {
        error_log('GA4 Insights - clean_content_for_email() called, content length: ' . strlen($content));

        // Extract AI insights using DOM (avoids PCRE backtracking issues on large HTML)
        $ai_insights = $this->extract_ai_insights_from_html($content);

        error_log('GA4 Insights - Extracted ' . count($ai_insights) . ' AI insights');

        // Parse the content into sections (uses DOM internally)
        $sections = $this->parse_report_sections($content);

        // Add AI insights to sections
        if (!empty($ai_insights)) {
            $sections['ai_insights'] = $ai_insights;
        }

        if (empty($sections)) {
            error_log('GA4 Insights - WARNING: No sections parsed from content');
            $sections = array(
                'report_period' => array(
                    'duration' => 'Last 30 days',
                    'current_range' => date('Y-m-d'),
                    'previous_range' => date('Y-m-d', strtotime('-30 days'))
                )
            );
        }

        // Log which sections are present/missing to aid debugging
        $expected_sections = ['report_period', 'ai_insights', 'ai_traffic', 'key_metrics', 'top_pages'];
        $missing = array_diff($expected_sections, array_keys($sections));
        if (!empty($missing)) {
            error_log('GA4 Insights - Sections not found in report: ' . implode(', ', $missing));
        }

        // Generate email template using the sections
        require_once plugin_dir_path(__FILE__) . 'templates/email-report-template.php';
        $report_title = $is_frontend_share ? __('GA4 AI Report', 'ga4-insights-generator') : __('Weekly GA4 Insights', 'ga4-insights-generator');
        $email_content = Email_Report_Template::generate($sections, $report_title);

        error_log('GA4 Insights - Generated email content length: ' . strlen($email_content));

        return $email_content;
    }

    /**
     * Extract AI insights from report HTML using DOMDocument.
     *
     * @param string $content Raw report HTML
     * @return array Array of insight strings
     */
    private function extract_ai_insights_from_html($content) {
        if (strpos($content, 'ai-insights-section') === false) {
            return [];
        }

        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="utf-8" ?><html><body>' . $content . '</body></html>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);
        $items = $xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' ai-insight-item ')]//*[contains(concat(' ', normalize-space(@class), ' '), ' insight-content ')]");

        $insights = [];
        foreach ($items as $item) {
            $text = trim($item->textContent);
            if (!empty($text)) {
                $insights[] = $text;
            }
        }

        // Fallback: try matching li elements directly if insight-content divs not found
        if (empty($insights)) {
            $list_items = $xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' ai-insights-list ')]//li");
            foreach ($list_items as $li) {
                $text = trim($li->textContent);
                if (!empty($text)) {
                    $insights[] = $text;
                }
            }
        }

        return $insights;
    }

    /**
     * Parse report content into sections using DOMDocument for reliable extraction.
     *
     * Previous implementation used complex regex patterns that could silently fail
     * on large HTML due to PCRE backtracking limits (pcre.backtrack_limit).
     * DOMDocument handles arbitrarily large HTML without backtracking issues.
     *
     * @param string $content
     * @return array
     */
    private function parse_report_sections($content) {
        $sections = array();

        error_log('GA4 Insights - Starting to parse report content (DOM-based), content length: ' . strlen($content));

        // --- Parse report period (simple regex is fine for small, bounded matches) ---
        $report_period = $this->parse_report_period($content);
        $sections['report_period'] = $report_period;

        // --- Extract AI Traffic section HTML if available ---
        $ai_traffic_html = $this->extract_ai_traffic_section_html($content);
        if (!empty($ai_traffic_html)) {
            $sections['ai_traffic'] = $ai_traffic_html;
        }

        // --- Use DOMDocument for metric cards and top pages ---
        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $loaded = $dom->loadHTML('<?xml encoding="utf-8" ?><html><body>' . $content . '</body></html>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        if (!$loaded) {
            error_log('GA4 Insights - DOMDocument failed to load report HTML');
            return $sections;
        }

        $xpath = new \DOMXPath($dom);

        // --- Extract metric cards via DOM ---
        $metric_cards = $xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' metric-card ')]");
        if ($metric_cards->length > 0) {
            error_log('GA4 Insights - Found ' . $metric_cards->length . ' metric cards via DOM');
            $key_metrics = array();

            foreach ($metric_cards as $card) {
                $metric = $this->extract_metric_from_dom_node($card, $xpath);
                if (!empty($metric['label']) || !empty($metric['value'])) {
                    $key_metrics[] = $metric;
                }
            }

            if (!empty($key_metrics)) {
                $sections['key_metrics'] = $key_metrics;
                error_log('GA4 Insights - Extracted ' . count($key_metrics) . ' metrics via DOM');
            }
        } else {
            error_log('GA4 Insights - No metric cards found via DOM');
        }

        // --- Extract top pages via DOM ---
        $top_pages_tables = $xpath->query("//table[contains(concat(' ', normalize-space(@class), ' '), ' top-pages-table ')]");
        if ($top_pages_tables->length > 0) {
            $table = $top_pages_tables->item(0);
            $rows = $xpath->query(".//tbody/tr", $table);
            if ($rows->length > 0) {
                $pages = array();
                foreach ($rows as $row) {
                    $cells = $xpath->query(".//td", $row);
                    if ($cells->length >= 4) {
                        $pages[] = array(
                            'page' => trim($cells->item(0)->textContent),
                            'views' => trim($cells->item(1)->textContent),
                            'users' => trim($cells->item(2)->textContent),
                            'bounce_rate' => trim($cells->item(3)->textContent)
                        );
                    }
                }
                if (!empty($pages)) {
                    $sections['top_pages'] = $pages;
                    error_log('GA4 Insights - Extracted ' . count($pages) . ' top pages via DOM');
                }
            }
        } else {
            error_log('GA4 Insights - No top-pages-table found via DOM');
        }

        // Debug log the final sections
        if (defined('WP_DEBUG') && WP_DEBUG) {
            $section_summary = array();
            foreach ($sections as $key => $value) {
                if (is_array($value) && isset($value[0])) {
                    $section_summary[$key] = count($value) . ' items';
                } elseif (is_string($value)) {
                    $section_summary[$key] = strlen($value) . ' chars';
                } else {
                    $section_summary[$key] = 'present';
                }
            }
            error_log('GA4 Insights - Final sections summary: ' . print_r($section_summary, true));
        }

        return $sections;
    }

    /**
     * Extract a single metric card's data from a DOMDocument node.
     *
     * @param \DOMNode $card The metric-card DOM node
     * @param \DOMXPath $xpath XPath instance
     * @return array Metric data
     */
    private function extract_metric_from_dom_node($card, $xpath) {
        $metric = array(
            'label' => '',
            'value' => '',
            'change' => null,
            'description' => '',
            'action' => '',
            'impact' => ''
        );

        // Label: inside .metric-label h4
        $labels = $xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' metric-label ')]//h4", $card);
        if ($labels->length > 0) {
            $metric['label'] = trim($labels->item(0)->textContent);
        }

        // Value: inside .metric-value h2
        $values = $xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' metric-value ')]//h2", $card);
        if ($values->length > 0) {
            $metric['value'] = trim($values->item(0)->textContent);
        }

        // Change: inside .metric-change
        $changes = $xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' metric-change ')]", $card);
        if ($changes->length > 0) {
            $metric['change'] = trim($changes->item(0)->textContent);
        }

        // Description: inside .metric-description p
        $descriptions = $xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' metric-description ')]//p", $card);
        if ($descriptions->length > 0) {
            $metric['description'] = trim($descriptions->item(0)->textContent);
        }

        // Action: inside .metric-action span
        $actions = $xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' metric-action ')]//span", $card);
        if ($actions->length > 0) {
            $metric['action'] = trim($actions->item(0)->textContent);
        }

        // Impact: inside .metric-impact span
        $impacts = $xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' metric-impact ')]//span", $card);
        if ($impacts->length > 0) {
            $metric['impact'] = trim($impacts->item(0)->textContent);
        }

        return $metric;
    }

    /**
     * Parse report period from content using simple, bounded regex patterns.
     *
     * @param string $content
     * @return array
     */
    private function parse_report_period($content) {
        $report_period = array(
            'duration' => 'Last 30 days',
            'current_range' => '',
            'previous_range' => ''
        );

        // Duration (simple patterns, no backtracking risk)
        $period_patterns = [
            '/<div class="time-period-display">\s*(Last \d+ days)/is',
            '/<div class="report-period">\s*(Last \d+ days)/is',
            '/Last \d+ days/is'
        ];
        foreach ($period_patterns as $pattern) {
            if (preg_match($pattern, $content, $duration_match)) {
                $report_period['duration'] = trim(wp_strip_all_tags($duration_match[1] ?? $duration_match[0]));
                break;
            }
        }

        // Current date range
        $date_pattern = '/<div class="time-period-display">.*?(?:<br>|\s)((?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\s+\d{1,2},\s+\d{4}\s*-\s*(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\s+\d{1,2},\s+\d{4})/is';
        if (preg_match($date_pattern, $content, $current_match)) {
            $report_period['current_range'] = trim(wp_strip_all_tags($current_match[1]));
        }

        // Previous (comparison) date range
        $prev_pattern = '/(?:Compared to|vs):\s*((?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\s+\d{1,2},\s+\d{4}\s*-\s*(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\s+\d{1,2},\s+\d{4})/is';
        if (preg_match($prev_pattern, $content, $previous_match)) {
            $report_period['previous_range'] = trim(wp_strip_all_tags($previous_match[1]));
        }

        // Fallback: calculate date ranges from duration
        if (empty($report_period['current_range']) || empty($report_period['previous_range'])) {
            $days = 7;
            if (preg_match('/Last\s+(\d+)\s+days/i', $report_period['duration'], $days_match)) {
                $days = intval($days_match[1]);
            }

            $end_date = new \DateTime();
            $start_date = clone $end_date;
            $start_date->modify("-{$days} days");

            if (empty($report_period['current_range'])) {
                $report_period['current_range'] = $start_date->format('M d, Y') . ' - ' . $end_date->format('M d, Y');
            }
            if (empty($report_period['previous_range'])) {
                $prev_start = clone $start_date;
                $prev_start->modify("-{$days} days");
                $report_period['previous_range'] = $prev_start->format('M d, Y') . ' - ' . $start_date->format('M d, Y');
            }
        }

        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('GA4 Insights - Parsed report period: ' . print_r($report_period, true));
        }

        return $report_period;
    }

    /**
     * Check if email functionality is properly configured
     *
     * @return bool|WP_Error True if configured, WP_Error if not
     */
    public static function check_configuration() {
        $brevo_api_key = ga4_get_option('ga4_insights_brevo_api_key');
        if (empty($brevo_api_key)) {
            return new \WP_Error('no_api_key', 'Brevo API key is not configured');
        }

        $sender_email = ga4_get_option('ga4_insights_sender_email');
        if (empty($sender_email)) {
            $sender_email = get_option('admin_email');
        }

        if (empty($sender_email) || !is_email($sender_email)) {
            return new \WP_Error('invalid_sender', 'Valid sender email is not configured');
        }

        return true;
    }

    /**
     * Get email template with report content
     *
     * @param string $report_content The report content
     * @param string $recipient_name The recipient's name
     * @param string $to_email The recipient's email address
     * @return string The formatted email content
     */
    private function get_email_template($report_content, $recipient_name = '', $to_email = '') {
        // Check if this is a frontend share
        $is_frontend_share = !$this->is_weekly_update && !$this->is_manual_report;

        // Clean and prepare content — returns fully structured email HTML from the template
        $content = $this->clean_content_for_email($report_content, $is_frontend_share);

        // Determine upgrade/try message to inject
        $promo_message = '';
        if ($is_frontend_share) {
            $promo_message = $this->get_try_tool_message();
        } elseif (!$this->is_paid_user()) {
            $promo_message = $this->get_upgrade_message();
        }

        // Inject promo message after the Analytics Overview section and before Key Metrics
        if (!empty($promo_message)) {
            $content = $this->inject_promo_messages($content, $promo_message);
        }

        return sprintf('<!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 800px; margin: 0 auto; padding: 20px; }
                .header { text-align: center; margin-bottom: 30px; }
                .content { margin: 20px 0; }
                .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
                .upgrade-banner { background-color: #f8f9fa; border-left: 4px solid #0073aa; padding: 15px; margin: 15px 0; }
                a { color: #0073aa; text-decoration: none; }
                a:hover { text-decoration: underline; }
            </style>
        </head>
        <body>
            <div class="container">
                %s
                <div class="content">
                    %s
                </div>
                %s
            </div>
        </body>
        </html>',
            $this->get_email_header($recipient_name, $is_frontend_share),
            $content,
            $this->get_email_footer($is_frontend_share)
        );
    }

    /**
     * Inject promotional messages after Analytics Overview and before Key Metrics.
     * Uses simple string markers from the email template's h2 headings.
     *
     * @param string $content Email HTML content
     * @param string $promo_message The promo HTML to inject
     * @return string Modified content
     */
    private function inject_promo_messages($content, $promo_message) {
        // Insert after Analytics Overview closing </ol></div> block
        // The template wraps Analytics Overview in a div that ends with </ol></div>
        $overview_end = '</ol></div>';
        $pos = strpos($content, $overview_end);
        if ($pos !== false) {
            $insert_pos = $pos + strlen($overview_end);
            $content = substr($content, 0, $insert_pos) . $promo_message . substr($content, $insert_pos);
        }

        // Insert before Key Metrics heading
        $key_metrics_heading = '>Key Metrics</h2>';
        $pos = strpos($content, $key_metrics_heading);
        if ($pos !== false) {
            // Find the start of the <h2 tag
            $h2_start = strrpos(substr($content, 0, $pos), '<h2');
            if ($h2_start !== false) {
                // Find the parent <div that contains this h2
                $div_start = strrpos(substr($content, 0, $h2_start), '<div');
                $insert_at = ($div_start !== false) ? $div_start : $h2_start;
                $content = substr($content, 0, $insert_at) . $promo_message . substr($content, $insert_at);
            }
        }

        return $content;
    }

    private function get_try_tool_message() {
        return sprintf(
            '<div style="margin: 15px 0; padding: 10px; background-color: #f8f9fa; border-left: 4px solid #0073aa;">
                <p style="margin: 0;">%s <a href="https://thrivemattic.com/ai-tools/automated-ga4-reports/" style="color: #0073aa; text-decoration: underline;">%s</a></p>
            </div>',
            esc_html__('Want to generate your own GA4 AI reports?', 'ga4-insights-generator'),
            esc_html__('Try our GA4 Insights Generator tool', 'ga4-insights-generator')
        );
    }

    private function get_email_header($recipient_name, $is_frontend_share) {
        $header = '<div class="header">';
        
        // Insert GA4 Insights logo above the title
        $header .= '<img src="https://thrivemattic.com//wp-content/plugins/ga4-insights-generator/includes/img/thrivemattic%20__%20logo%20transparent.png" alt="GA4 Insights" style="max-width: 200px; height: auto; margin: auto; margin-bottom: 20px; display: block;">';
        
        $report_title = $is_frontend_share ? __("GA4 AI Report", "ga4-insights-generator") : __("Weekly GA4 Insights", "ga4-insights-generator");
        $header .= '<h1 style="color: #202124; font-size: 24px; margin: 0 0 10px 0;">' . esc_html($report_title) . '</h1>';
        
        if (!empty($recipient_name)) {
            $header .= sprintf('<p style="color: #5f6368; font-size: 14px; margin: 0; text-align: left;">Hello %s,</p>', esc_html($recipient_name));
        }
        
        // Add appropriate message in header
        if ($is_frontend_share) {
            $header .= $this->get_try_tool_message();
        } elseif (!$this->is_paid_user()) {
            $header .= $this->get_upgrade_message();
        }
        
        $header .= '</div>';
        return $header;
    }

    private function get_email_footer($is_frontend_share) {
        $footer = '<div class="footer">';
        
        $footer .= '<p>This report was generated by <a href="https://thrivemattic.com/?utm_source=app_weekly_notification&utm_medium=email&utm_campaign=GA4_weekly_sub">thrivemattic</a></p>';
        $footer .= '<p>If you have any questions or would like to request data deletion, please <a href="https://thrivemattic.com/contact/">contact us</a>.</p>';
        $footer .= '</div>';
        
        return $footer;
    }

    /**
     * Extract the AI Traffic section HTML for email rendering
     *
     * @param string $content
     * @return string
     */
    private function extract_ai_traffic_section_html($content) {
        if (strpos($content, 'ai-traffic-section') === false) {
            return '';
        }

        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $loaded = $dom->loadHTML('<?xml encoding="utf-8" ?>' . $content);
        libxml_clear_errors();

        if (!$loaded) {
            return '';
        }

        $xpath = new \DOMXPath($dom);
        $nodes = $xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' ai-traffic-section ')]");

        if ($nodes->length === 0) {
            return '';
        }

        $section_html = $dom->saveHTML($nodes->item(0));

        return $section_html ? $section_html : '';
    }

    /**
     * Track email send
     *
     * @param string $email_address The recipient email address
     * @return bool Success status
     */
    private function track_email_send($email_address) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_email_tracking';
        
        return $wpdb->insert(
            $table_name,
            array(
                'email_address' => $email_address,
                'created_at' => current_time('mysql')
            ),
            array('%s', '%s')
        );
    }

    /**
     * Get upgrade message based on paid status
     */
    private function get_upgrade_message() {
        // Generate upgrade URL using user_email instead of subscriber_email
        $upgrade_url = URL_Helper::get_encoded_upgrade_url(
            $this->current_user_email,
            $this->current_property
        );
        
        if (empty($upgrade_url)) {
            return '';
        }

        return sprintf(
            '<div style="margin: 15px 0; padding: 10px; background-color: #f8f9fa; border-left: 4px solid #0073aa;">
                <p style="margin: 0;">%s <a href="%s" style="color: #0073aa; text-decoration: underline;">%s</a></p>
            </div>',
            esc_html__('Upgrade to Premium for unlimited reports, advanced AI insights, and more.', 'ga4-insights-generator'),
            esc_url($upgrade_url),
            esc_html__('Upgrade now', 'ga4-insights-generator')
        );
    }

    /**
     * Check paid status
     */
    private function check_paid_status($email) {
        global $wpdb;
        
        // For weekly updates or manual reports, check paid status using user_email and property
        if ($this->is_weekly_update || $this->is_manual_report) {
            if (empty($this->current_user_email) || empty($this->current_property)) {
                return false;
            }

            $paid_status = $wpdb->get_var($wpdb->prepare(
                "SELECT paid FROM {$wpdb->prefix}ga4_insights_auth_details 
                WHERE user_email = %s 
                AND property_name = %s
                ORDER BY updated_at DESC 
                LIMIT 1",
                $this->current_user_email,
                $this->current_property
            ));
            
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log(sprintf(
                    'GA4 Insights - Checking paid status for weekly/manual report - User: %s, Property: %s, Status: %s',
                    $this->current_user_email,
                    $this->current_property,
                    $paid_status
                ));
            }
            
            return $paid_status === 'Yes';
        }

        // For frontend sharing, check the recipient's email
        $paid_status = $wpdb->get_var($wpdb->prepare(
            "SELECT paid FROM {$wpdb->prefix}ga4_insights_auth_details 
            WHERE user_email = %s 
            ORDER BY updated_at DESC 
            LIMIT 1",
            $this->current_email
        ));
        
        return $paid_status === 'Yes';
    }

    // Add properties to store current email, user email and property
    private $current_email;
    private $current_user_email;
    private $current_property;
    private $is_weekly_update = false;
    private $is_manual_report = false;

    public function set_weekly_update($is_weekly = true) {
        $this->is_weekly_update = $is_weekly;
    }

    public function set_manual_report($is_manual = true) {
        $this->is_manual_report = $is_manual;
    }

    /**
     * Send report via Brevo
     *
     * @param string $to_email Recipient email
     * @param string $subject Email subject
     * @param string $html_content Email HTML content
     * @param string $recipient_name Recipient name
     * @param string $email_type Type of email (e.g., 'weekly_update', 'manual_report', 'frontend_share')
     * @param string $source Trigger source (e.g., 'cron', 'manual', 'frontend')
     * @return bool|\WP_Error
     */
    private function send_via_brevo($to_email, $subject, $html_content, $recipient_name = '', $email_type = 'transactional', $source = 'unknown') {
        try {
            if (empty($to_email)) {
                throw new \Exception('Recipient email is missing');
            }

            $brevo = new \GA4_Insights\Brevo();
            
            // Get sender information from plugin settings
            $sender_email = ga4_get_option('ga4_insights_sender_email');
            if (empty($sender_email)) {
                throw new \Exception('Sender email is not configured in plugin settings');
            }

            // Extract sender name from settings, default to 'thrivemattic' if not set
            $sender_name = ga4_get_option('ga4_insights_sender_name', 'thrivemattic');
            if (empty($sender_name)) {
                $sender_name = 'thrivemattic';
            }

            // If recipient name is empty, extract from email
            if (empty($recipient_name)) {
                $recipient_parts = explode('@', $to_email);
                $recipient_name = ucwords(str_replace(['.', '_', '-'], ' ', $recipient_parts[0]));
            }

            // Prepare email data for Brevo
            $email_data = array(
                'sender' => array(
                    'name' => $sender_name,
                    'email' => $sender_email
                ),
                'to' => array(
                    array(
                        'email' => $to_email,
                        'name' => $recipient_name
                    )
                ),
                'subject' => $subject,
                'htmlContent' => $html_content
            );

            // Debug log the request
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - Attempting to send Brevo email to: ' . $to_email);
                error_log('GA4 Insights - Brevo email request data: ' . print_r([
                    'sender' => $email_data['sender'],
                    'to' => $email_data['to'],
                    'subject' => $email_data['subject']
                ], true));
            }

            // Send email through Brevo with retry logic and logging
            $start_time = microtime(true);
            $result = $brevo->send_email($email_data, $email_type, $source);
            $end_time = microtime(true);
            
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log(sprintf(
                    'GA4 Insights - Brevo API request took %.2f seconds',
                    $end_time - $start_time
                ));
            }
            
            if (is_wp_error($result)) {
                throw new \Exception($result->get_error_message());
            }

            return true;
        } catch (\Exception $e) {
            error_log('GA4 Insights - Brevo email error: ' . $e->getMessage());
            return new \WP_Error('brevo_send_failed', $e->getMessage());
        }
    }

    /**
     * Set current user email
     *
     * @param string $email The user's email address
     */
    public function set_current_user_email($email) {
        $this->current_user_email = $email;
    }

    /**
     * Set current property
     *
     * @param string $property The property name
     */
    public function set_current_property($property) {
        $this->current_property = $property;
    }

    /**
     * Get upgrade notification
     *
     * @param string $recipient_name The recipient's name
     * @param string $property_name The GA4 property name
     * @return string The upgrade notification content
     */
    private function get_upgrade_notification($recipient_name, $property_name) {
        // Generate upgrade URL using user_email instead of subscriber_email
        $upgrade_url = URL_Helper::get_encoded_upgrade_url(
            $this->current_user_email,
            $this->current_property
        );
        
        if (empty($upgrade_url)) {
            return '';
        }

        return sprintf(
            '<div style="margin: 15px 0; padding: 10px; background-color: #f8f9fa; border-left: 4px solid #0073aa;">
                <p style="margin: 0;">%s <a href="%s" style="color: #0073aa; text-decoration: underline;">%s</a></p>
            </div>',
            esc_html__('Upgrade to Premium for unlimited reports, advanced AI insights, and more.', 'ga4-insights-generator'),
            esc_url($upgrade_url),
            esc_html__('Upgrade now', 'ga4-insights-generator')
        );
    }

    /**
     * Check if the user is a paid user
     *
     * @return bool True if the user is a paid user, false otherwise
     */
    private function is_paid_user() {
        global $wpdb;
        
        // For weekly updates or manual reports, check paid status using user_email and property
        if ($this->is_weekly_update || $this->is_manual_report) {
            if (empty($this->current_user_email) || empty($this->current_property)) {
                return false;
            }

            $paid_status = $wpdb->get_var($wpdb->prepare(
                "SELECT paid FROM {$wpdb->prefix}ga4_insights_auth_details 
                WHERE user_email = %s 
                AND property_name = %s
                ORDER BY updated_at DESC 
                LIMIT 1",
                $this->current_user_email,
                $this->current_property
            ));
            
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log(sprintf(
                    'GA4 Insights - Checking paid status for weekly/manual report - User: %s, Property: %s, Status: %s',
                    $this->current_user_email,
                    $this->current_property,
                    $paid_status
                ));
            }
            
            return $paid_status === 'Yes';
        }

        // For frontend sharing, check the recipient's email
        $paid_status = $wpdb->get_var($wpdb->prepare(
            "SELECT paid FROM {$wpdb->prefix}ga4_insights_auth_details 
            WHERE user_email = %s 
            ORDER BY updated_at DESC 
            LIMIT 1",
            $this->current_email
        ));
        
        return $paid_status === 'Yes';
    }

    /**
     * Collect and verify property_name and user_email from user_reports table using session_key
     *
     * @param string $session_key The session key to look up
     * @return array Array containing user_email and property_name, or empty strings if not found
     */
    private function get_user_data_from_session_key($session_key, $process_type = 'unknown') {
        global $wpdb;
        
        if (empty($session_key)) {
            error_log('GA4 Insights - [ADMIN NOTIFICATION] Session key is empty, cannot retrieve user data');
            return array('user_email' => '', 'property_name' => '');
        }
        
        error_log('GA4 Insights - [ADMIN NOTIFICATION] Attempting to retrieve user data from session_key: ' . $session_key);
        
        try {
            if ($process_type === 'frontend_generation') {
                // Only use user_reports table
                $user_report_data = $wpdb->get_row($wpdb->prepare(
                    "SELECT user_email, property_name FROM {$wpdb->prefix}ga4_insights_user_reports WHERE session_key = %s ORDER BY created_at DESC LIMIT 1",
                    $session_key
                ));
                if ($user_report_data) {
                    $user_email = $user_report_data->user_email ?? '';
                    $property_name = $user_report_data->property_name ?? '';
                    error_log('GA4 Insights - [ADMIN NOTIFICATION] (frontend_generation) user_email from user_reports: ' . $user_email);
                    error_log('GA4 Insights - [ADMIN NOTIFICATION] (frontend_generation) property_name from user_reports: ' . $property_name);
                    return array('user_email' => $user_email, 'property_name' => $property_name);
                }
                error_log('GA4 Insights - [ADMIN NOTIFICATION] (frontend_generation) No user_reports record found for session_key: ' . $session_key);
                return array('user_email' => '', 'property_name' => '');
            } elseif ($process_type === 'weekly_generation' || $process_type === 'weekly_sharing') {
                // Use ga4_insights_subscribers_for_weekly_updates table
                $weekly_data = $wpdb->get_row($wpdb->prepare(
                    "SELECT user_email, property_name FROM {$wpdb->prefix}ga4_insights_subscribers_for_weekly_updates WHERE session_key = %s ORDER BY id DESC LIMIT 1",
                    $session_key
                ));
                if ($weekly_data) {
                    $user_email = $weekly_data->user_email ?? '';
                    $property_name = $weekly_data->property_name ?? '';
                    error_log('GA4 Insights - [ADMIN NOTIFICATION] (weekly) user_email from ga4_insights_subscribers_for_weekly_updates: ' . $user_email);
                    error_log('GA4 Insights - [ADMIN NOTIFICATION] (weekly) property_name from ga4_insights_subscribers_for_weekly_updates: ' . $property_name);
                    return array('user_email' => $user_email, 'property_name' => $property_name);
                }
                error_log('GA4 Insights - [ADMIN NOTIFICATION] (weekly) No ga4_insights_subscribers_for_weekly_updates record found for session_key: ' . $session_key);
                return array('user_email' => '', 'property_name' => '');
            } else {
                // Fallback to previous logic (user_reports, then auth_details)
                $user_report_data = $wpdb->get_row($wpdb->prepare(
                    "SELECT user_email, property_name FROM {$wpdb->prefix}ga4_insights_user_reports WHERE session_key = %s ORDER BY created_at DESC LIMIT 1",
                    $session_key
                ));
                $user_email = $user_report_data->user_email ?? '';
                $property_name = $user_report_data->property_name ?? '';
                if (empty($property_name) && !empty($user_email)) {
                    $auth_data = $wpdb->get_row($wpdb->prepare(
                        "SELECT property_name FROM {$wpdb->prefix}ga4_insights_auth_details WHERE user_email = %s ORDER BY updated_at DESC LIMIT 1",
                        $user_email
                    ));
                    if ($auth_data) {
                        $property_name = $auth_data->property_name ?? '';
                        error_log('GA4 Insights - [ADMIN NOTIFICATION] (other) property_name from auth_details fallback: ' . $property_name);
                    }
                }
                error_log('GA4 Insights - [ADMIN NOTIFICATION] (other) Final user data: user_email=' . $user_email . ', property_name=' . $property_name);
                return array('user_email' => $user_email, 'property_name' => $property_name);
            }
        } catch (\Exception $e) {
            error_log('GA4 Insights - [ADMIN NOTIFICATION] Exception during user data retrieval from session_key ' . $session_key . ': ' . $e->getMessage());
            return array('user_email' => '', 'property_name' => '');
        }
    }

    /**
     * Send admin notification email for report generation/sharing failures
     *
     * @param string $user_email The user's email address (if available)
     * @param string $property_name The GA4 property name (if available)
     * @param string $failure_step The step where failure occurred
     * @param string $reason The reason for failure
     * @param string $process_type The type of process that failed ('frontend_generation', 'weekly_generation', 'weekly_sharing')
     * @param string $session_key Optional session key to retrieve user data if user_email/property_name are empty
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    public function send_admin_notification($user_email = '', $property_name = '', $failure_step = '', $reason = '', $process_type = 'unknown', $session_key = '') {
        error_log('GA4 Insights - [ADMIN NOTIFICATION] Starting admin notification process');
        error_log('GA4 Insights - [ADMIN NOTIFICATION] Initial parameters:');
        error_log('GA4 Insights - [ADMIN NOTIFICATION] - user_email: ' . $user_email);
        error_log('GA4 Insights - [ADMIN NOTIFICATION] - property_name: ' . $property_name);
        error_log('GA4 Insights - [ADMIN NOTIFICATION] - failure_step: ' . $failure_step);
        error_log('GA4 Insights - [ADMIN NOTIFICATION] - reason: ' . $reason);
        error_log('GA4 Insights - [ADMIN NOTIFICATION] - process_type: ' . $process_type);
        error_log('GA4 Insights - [ADMIN NOTIFICATION] - session_key: ' . $session_key);
        
        try {
            // Always use user_reports for frontend_generation, and weekly_updates for weekly_generation/weekly_sharing
            if (!empty($session_key)) {
                if ($process_type === 'frontend_generation') {
                    // For frontend_generation, only use user_reports table, no fallback
                    global $wpdb;
                    $user_report_data = $wpdb->get_row($wpdb->prepare(
                        "SELECT user_email, property_name FROM {$wpdb->prefix}ga4_insights_user_reports WHERE session_key = %s ORDER BY created_at DESC LIMIT 1",
                        $session_key
                    ));
                    if ($user_report_data) {
                        if (empty($user_email) && !empty($user_report_data->user_email)) {
                            $user_email = $user_report_data->user_email;
                            error_log('GA4 Insights - [ADMIN NOTIFICATION] (frontend_generation) user_email from user_reports: ' . $user_email);
                        }
                        if (empty($property_name) && !empty($user_report_data->property_name)) {
                            $property_name = $user_report_data->property_name;
                            error_log('GA4 Insights - [ADMIN NOTIFICATION] (frontend_generation) property_name from user_reports: ' . $property_name);
                        }
                    }
                } elseif ($process_type === 'weekly_generation' || $process_type === 'weekly_sharing') {
                    // For weekly reports, use ga4_insights_subscribers_for_weekly_updates table
                    global $wpdb;
                    $weekly_data = $wpdb->get_row($wpdb->prepare(
                        "SELECT user_email, property_name FROM {$wpdb->prefix}ga4_insights_subscribers_for_weekly_updates WHERE session_key = %s ORDER BY id DESC LIMIT 1",
                        $session_key
                    ));
                    if ($weekly_data) {
                        if (empty($user_email) && !empty($weekly_data->user_email)) {
                            $user_email = $weekly_data->user_email;
                            error_log('GA4 Insights - [ADMIN NOTIFICATION] (weekly) user_email from ga4_insights_subscribers_for_weekly_updates: ' . $user_email);
                        }
                        if (empty($property_name) && !empty($weekly_data->property_name)) {
                            $property_name = $weekly_data->property_name;
                            error_log('GA4 Insights - [ADMIN NOTIFICATION] (weekly) property_name from ga4_insights_subscribers_for_weekly_updates: ' . $property_name);
                        }
                    }
                } else {
                    // For other process types, fallback to previous logic
                    $user_data = $this->get_user_data_from_session_key($session_key, $process_type);
                    if (empty($user_email) && !empty($user_data['user_email'])) {
                        $user_email = $user_data['user_email'];
                        error_log('GA4 Insights - [ADMIN NOTIFICATION] (other) user_email from fallback: ' . $user_email);
                    }
                    if (empty($property_name) && !empty($user_data['property_name'])) {
                        $property_name = $user_data['property_name'];
                        error_log('GA4 Insights - [ADMIN NOTIFICATION] (other) property_name from fallback: ' . $property_name);
                    }
                }
            }
            
            // Get admin notification emails from settings
            $admin_emails = ga4_get_option('ga4_insights_admin_notification_emails', '');
            error_log('GA4 Insights - [ADMIN NOTIFICATION] Admin notification emails configured: ' . ($admin_emails ? $admin_emails : 'NONE'));
            
            if (empty($admin_emails)) {
                error_log('GA4 Insights - [ADMIN NOTIFICATION] No admin notification emails configured, skipping notification');
                return true; // Not an error, just no emails to send
            }

            // Split emails and validate
            $emails = array_map('trim', explode(',', $admin_emails));
            $valid_emails = array();
            foreach ($emails as $email) {
                if (is_email($email)) {
                    $valid_emails[] = $email;
                }
            }

            error_log('GA4 Insights - [ADMIN NOTIFICATION] Valid admin emails: ' . implode(', ', $valid_emails));

            if (empty($valid_emails)) {
                error_log('GA4 Insights - [ADMIN NOTIFICATION] No valid admin notification emails found');
                return true; // Not an error, just no valid emails
            }

            // Prepare email content
            $process_subjects = array(
                'frontend_generation' => __('GA4 Insights Report Frontend Generation Failure', 'ga4-insights-generator'),
                'weekly_generation'   => __('GA4 Insights Weekly Update Report Generation Failure', 'ga4-insights-generator'),
                'weekly_sharing'      => __('GA4 Insights Weekly Update Report Sharing Failure', 'ga4-insights-generator'),
            );
            $subject = isset($process_subjects[$process_type])
                ? $process_subjects[$process_type]
                : sprintf(__('GA4 Insights Report %s Failure', 'ga4-insights-generator'), ucwords(str_replace('_', ' ', $process_type)));

            error_log('GA4 Insights - [ADMIN NOTIFICATION] Email subject: ' . $subject);

            $html_content = $this->get_admin_notification_template($user_email, $property_name, $failure_step, $reason, $process_type, $session_key);

            // Send to each admin email
            foreach ($valid_emails as $admin_email) {
                error_log('GA4 Insights - [ADMIN NOTIFICATION] Sending notification to admin email: ' . $admin_email);
                
                $result = $this->send_via_brevo(
                    $admin_email,
                    $subject,
                    $html_content,
                    'Admin',
                    'admin_alert',
                    'system'
                );

                if (is_wp_error($result)) {
                    error_log('GA4 Insights - [ADMIN NOTIFICATION] Failed to send admin notification to ' . $admin_email . ': ' . $result->get_error_message());
                } else {
                    error_log('GA4 Insights - [ADMIN NOTIFICATION] Admin notification sent successfully to ' . $admin_email);
                }
            }

            // Update Brevo list 15 with failure information
            if (!empty($user_email)) {
                $this->update_brevo_on_failure($user_email, $reason);
            }

            error_log('GA4 Insights - [ADMIN NOTIFICATION] Admin notification process completed successfully');
            return true;
        } catch (\Exception $e) {
            error_log('GA4 Insights - [ADMIN NOTIFICATION] Exception during admin notification process: ' . $e->getMessage());
            return new \WP_Error('admin_notification_failed', $e->getMessage());
        }
    }

    /**
     * Get admin notification email template
     *
     * @param string $user_email The user's email address
     * @param string $property_name The GA4 property name
     * @param string $failure_step The step where failure occurred
     * @param string $reason The reason for failure
     * @param string $process_type The type of process that failed
     * @param string $session_key The session key used to retrieve data (for debugging)
     * @return string The HTML email content
     */
    private function get_admin_notification_template($user_email, $property_name, $failure_step, $reason, $process_type, $session_key = '') {
        $timestamp = current_time('Y-m-d H:i:s');
        
        $html = '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f9f9f9;">';
        $html .= '<div style="background-color: #ffffff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">';
        
        // Header
        $html .= '<div style="border-bottom: 2px solid #e74c3c; padding-bottom: 15px; margin-bottom: 20px;">';
        $html .= '<h2 style="color: #e74c3c; margin: 0;">' . __('GA4 Insights Report Failure Alert', 'ga4-insights-generator') . '</h2>';
        $html .= '<p style="color: #666; margin: 5px 0 0 0;">' . sprintf(__('Generated on: %s', 'ga4-insights-generator'), $timestamp) . '</p>';
        $html .= '</div>';
        
        // Process type
        $process_labels = array(
            'frontend_generation' => __('Frontend Report Generation', 'ga4-insights-generator'),
            'weekly_generation' => __('Weekly Report Generation', 'ga4-insights-generator'),
            'weekly_sharing' => __('Weekly Report Sharing', 'ga4-insights-generator')
        );
        $process_label = isset($process_labels[$process_type]) ? $process_labels[$process_type] : ucwords(str_replace('_', ' ', $process_type));
        
        $html .= '<div style="margin-bottom: 20px;">';
        $html .= '<h3 style="color: #333; margin: 0 0 10px 0;">' . __('Process Type', 'ga4-insights-generator') . '</h3>';
        $html .= '<p style="background-color: #f8f9fa; padding: 10px; border-radius: 4px; margin: 0;">' . esc_html($process_label) . '</p>';
        $html .= '</div>';
        
        // User email
        if (!empty($user_email)) {
            $html .= '<div style="margin-bottom: 20px;">';
            $html .= '<h3 style="color: #333; margin: 0 0 10px 0;">' . __('User Email', 'ga4-insights-generator') . '</h3>';
            $html .= '<p style="background-color: #f8f9fa; padding: 10px; border-radius: 4px; margin: 0;">' . esc_html($user_email) . '</p>';
            $html .= '</div>';
        }
        
        // Property name
        if (!empty($property_name)) {
            $html .= '<div style="margin-bottom: 20px;">';
            $html .= '<h3 style="color: #333; margin: 0 0 10px 0;">' . __('Property Name', 'ga4-insights-generator') . '</h3>';
            $html .= '<p style="background-color: #f8f9fa; padding: 10px; border-radius: 4px; margin: 0;">' . esc_html($property_name) . '</p>';
            $html .= '</div>';
        }
        
        // Session key (for debugging purposes)
        if (!empty($session_key)) {
            $html .= '<div style="margin-bottom: 20px;">';
            $html .= '<h3 style="color: #333; margin: 0 0 10px 0;">' . __('Session Key (Debug)', 'ga4-insights-generator') . '</h3>';
            $html .= '<p style="background-color: #f8f9fa; padding: 10px; border-radius: 4px; margin: 0; font-family: monospace; font-size: 12px;">' . esc_html($session_key) . '</p>';
            $html .= '</div>';
        }
        
        // Failure step
        if (!empty($failure_step)) {
            $html .= '<div style="margin-bottom: 20px;">';
            $html .= '<h3 style="color: #333; margin: 0 0 10px 0;">' . __('Failure Step', 'ga4-insights-generator') . '</h3>';
            $html .= '<p style="background-color: #f8f9fa; padding: 10px; border-radius: 4px; margin: 0;">' . esc_html($failure_step) . '</p>';
            $html .= '</div>';
        }
        
        // Reason
        if (!empty($reason)) {
            $html .= '<div style="margin-bottom: 20px;">';
            $html .= '<h3 style="color: #333; margin: 0 0 10px 0;">' . __('Failure Reason', 'ga4-insights-generator') . '</h3>';
            $html .= '<p style="background-color: #f8f9fa; padding: 10px; border-radius: 4px; margin: 0; word-wrap: break-word;">' . esc_html($reason) . '</p>';
            $html .= '</div>';
        }
        
        // Footer
        $html .= '<div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; text-align: center; color: #666; font-size: 12px;">';
        $html .= '<p style="margin: 0;">' . __('This is an automated notification from the GA4 Insights Generator plugin.', 'ga4-insights-generator') . '</p>';
        $html .= '</div>';
        
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }

    /**
     * Update Brevo list 15 with failure information when admin notification is sent
     *
     * @param string $user_email The user's email address
     * @param string $failure_reason The reason for the failure
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    private function update_brevo_on_failure($user_email, $failure_reason) {
        try {
            // Check if Brevo enhanced integration class exists
            if (!class_exists('GA4_Insights\\Brevo_Enhanced')) {
                require_once plugin_dir_path(__FILE__) . 'class-ga4-insights-brevo-enhanced.php';
            }

            $brevo_enhanced = new \GA4_Insights\Brevo_Enhanced();

            // Prepare attributes for Brevo list 15
            $attributes = array(
                'USER_EMAIL' => $user_email,
                'EMAIL' => $user_email,
                'FAILURE_REASON' => $failure_reason
            );

            // Debug log
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('GA4 Insights - [ADMIN NOTIFICATION] Updating Brevo list 15 with failure information:');
                error_log('User Email: ' . $user_email);
                error_log('Failure Reason: ' . $failure_reason);
                error_log('Attributes: ' . print_r($attributes, true));
            }

            // Create or update contact in Brevo list 15
            $result = $brevo_enhanced->create_or_update_contact($user_email, $attributes);

            if (is_wp_error($result)) {
                error_log('GA4 Insights - [ADMIN NOTIFICATION] Failed to update Brevo list 15: ' . $result->get_error_message());
                return $result;
            } else {
                error_log('GA4 Insights - [ADMIN NOTIFICATION] Successfully updated Brevo list 15 with failure information for user: ' . $user_email);
                return true;
            }
        } catch (\Exception $e) {
            error_log('GA4 Insights - [ADMIN NOTIFICATION] Exception updating Brevo list 15: ' . $e->getMessage());
            return new \WP_Error('brevo_update_failed', $e->getMessage());
        }
    }
} 