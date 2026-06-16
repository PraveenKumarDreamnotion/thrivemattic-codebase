<?php
/**
 * Email report template for GA4 Insights
 *
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes/templates
 */

namespace GA4_Insights;

if (!defined('WPINC')) {
    die;
}

class Email_Report_Template {
    /**
     * Generate the email report template
     *
     * @param array $sections Array of report sections
     * @param string $title Optional title for the report
     * @return string HTML content
     */
    public static function generate($sections, $title = 'Weekly GA4 Insights') {
        // Ensure report period data exists with defaults
        $report_period = $sections['report_period'] ?? array(
            'duration' => 'Last 30 days',
            'current_range' => date('Y-m-d'),
            'previous_range' => date('Y-m-d', strtotime('-30 days'))
        );

        $template = '
        <div style="font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; background-color: #ffffff;">
            <div style="margin-bottom: 30px; text-align: center;">
                ' . /* removed <h1> here */ '' . '
                <p style="color: #5f6368; font-size: 14px; margin: 0 0 5px 0;">' . esc_html($report_period['duration']) . '</p>
                <p style="color: #5f6368; font-size: 14px; margin: 0 0 5px 0;">' . esc_html($report_period['current_range']) . '</p>
                <p style="color: #5f6368; font-size: 12px; margin: 0;">Compared to: ' . esc_html($report_period['previous_range']) . '</p>
            </div>
            
            <div style="background-color: #ffffff; border: 1px solid #e8eaed; border-radius: 8px; padding: 20px; margin-bottom: 20px;">
                ' . self::render_sections($sections) . '
            </div>
            
            <div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #e8eaed;">
                <p style="color: #5f6368; font-size: 12px; margin: 0;">
                    <a href="https://thrivemattic.com/ai-tools/automated-ga4-reports/?utm_source=app_weekly_notification&utm_medium=email&utm_campaign=GA4_weekly_sub">Powered by GA4 AI Insights Tool</a>
                </p>
            </div>
        </div>';

        return $template;
    }

    /**
     * Render report sections
     *
     * @param array $sections
     * @return string
     */
    private static function render_sections($sections) {
        $html = '';
        
        // AI Insights Section with improved styling
        if (!empty($sections['ai_insights'])) {
            $html .= '<div style="margin-bottom: 30px; background-color: #f8f9fa; border: 1px solid #e8eaed; border-radius: 8px; padding: 20px; margin-top: 20px;">
                <h2 style="color: #202124; font-size: 24px; font-weight: 500; margin: 0 0 20px 0; padding: 0;">Analytics Overview</h2>
                <ol style="margin: 0; padding-left: 20px; list-style-type: decimal;">';
            foreach ($sections['ai_insights'] as $insight) {
                $html .= '<li style="color: #202124; font-size: 16px; line-height: 1.6; margin-bottom: 15px; padding-left: 10px;">' . 
                    esc_html($insight) . 
                '</li>';
            }
            $html .= '</ol></div>';
        }
        
        // AI Traffic Section (in between Analytics Overview and Key Metrics)
        if (!empty($sections['ai_traffic'])) {
            $html .= self::render_ai_traffic_section($sections['ai_traffic']);
        }
        
        // Key Metrics Section
        if (!empty($sections['key_metrics'])) {
            $html .= '<div style="margin-bottom: 30px;">
                <h2 style="color: #202124; font-size: 20px; font-weight: 500; margin: 0 0 20px 0;">Key Metrics</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">';
            
            foreach ($sections['key_metrics'] as $metric) {
                $html .= '<div style="background: #ffffff; border: 1px solid #e5e5e5; border-radius: 8px; padding: 20px; margin-bottom: 15px;">
                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 12px;">
                        <div style="color: #5f6368; font-size: 14px; font-weight: 500;">' . esc_html($metric['label'] ?? 'N/A') . '</div>
                    </div>
                    <div style="display: flex; align-items: baseline; gap: 8px; justify-content: center;">
                        <div style="color: #202124; font-size: 24px; font-weight: 600;">' . esc_html($metric['value'] ?? '0') . '</div>';
                
                if (!empty($metric['change'])) {
                    $change_class = strpos($metric['change'], '+') !== false ? '#137333' : '#c5221f';
                    $html .= '<div style="font-size: 14px; font-weight: 500; padding: 2px 6px; border-radius: 4px; color: ' . $change_class . ';">
                        ' . esc_html($metric['change']) . '
                    </div>';
                }
                
                $html .= '</div>';
                
                // Add insights section with debug output
                if (!empty($metric['description']) || !empty($metric['action']) || !empty($metric['impact'])) {
                    $html .= '<div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #e5e5e5;">';
                    if (!empty($metric['description'])) {
                        $html .= '<div style="color: #5f6368; font-size: 13px; margin-bottom: 12px;">' . esc_html($metric['description']) . '</div>';
                    }
                    if (!empty($metric['action'])) {
                        $html .= '<div style="font-size: 13px; margin-bottom: 8px;"><strong>Recommended Action:</strong> ' . esc_html($metric['action']) . '</div>';
                    }
                    if (!empty($metric['impact'])) {
                        $html .= '<div style="font-size: 13px;"><strong>Expected Impact:</strong> ' . esc_html($metric['impact']) . '</div>';
                    }
                    $html .= '</div>';
                }
                
                $html .= '</div>';
            }
            
            $html .= '</div></div>';
        }
        
        // Traffic Sources Section
        if (!empty($sections['traffic_sources'])) {
            $html .= self::render_traffic_sources($sections['traffic_sources']);
        }
        
        // User Behavior Section
        if (!empty($sections['user_behavior'])) {
            $html .= self::render_user_behavior($sections['user_behavior']);
        }
        
        // Conversion Data Section
        if (!empty($sections['conversion_data'])) {
            $html .= self::render_conversion_data($sections['conversion_data']);
        }
        
        // Top Pages Section
        if (!empty($sections['top_pages'])) {
            $html .= self::render_top_pages($sections['top_pages']);
        }
        
        return $html;
    }

    /**
     * Render traffic sources section
     */
    private static function render_traffic_sources($data) {
        $html = '<div style="margin-bottom: 30px;">';
        $html .= '<h2 style="color: #202124; font-size: 20px; font-weight: 500; margin: 0 0 20px 0;">Traffic Sources</h2>';
        
        // Render traffic source table
        $html .= '<table style="width: 100%; border-collapse: collapse; margin: 15px 0;">';
        $html .= '<thead>
            <tr>
                <th style="background-color: #f8f9fa; border: 1px solid #e8eaed; padding: 12px; text-align: left; color: #202124; font-weight: 500;">Source</th>
                <th style="background-color: #f8f9fa; border: 1px solid #e8eaed; padding: 12px; text-align: left; color: #202124; font-weight: 500;">Users</th>
                <th style="background-color: #f8f9fa; border: 1px solid #e8eaed; padding: 12px; text-align: left; color: #202124; font-weight: 500;">Sessions</th>
                <th style="background-color: #f8f9fa; border: 1px solid #e8eaed; padding: 12px; text-align: left; color: #202124; font-weight: 500;">Conversion Rate</th>
            </tr>
        </thead>
        <tbody>';
        
        foreach ($data as $source) {
            $html .= '<tr>
                <td style="border: 1px solid #e8eaed; padding: 12px; color: #5f6368;">' . esc_html($source['source']) . '</td>
                <td style="border: 1px solid #e8eaed; padding: 12px; color: #5f6368;">' . esc_html($source['users']) . '</td>
                <td style="border: 1px solid #e8eaed; padding: 12px; color: #5f6368;">' . esc_html($source['sessions']) . '</td>
                <td style="border: 1px solid #e8eaed; padding: 12px; color: #5f6368;">' . esc_html($source['conversion_rate']) . '</td>
            </tr>';
        }
        
        $html .= '</tbody></table>';
        $html .= '</div>';
        return $html;
    }

    /**
     * Render user behavior section
     */
    private static function render_user_behavior($data) {
        $html = '<div style="margin-bottom: 30px;">';
        $html .= '<h2 style="color: #202124; font-size: 20px; font-weight: 500; margin: 0 0 20px 0;">User Behavior</h2>';
        
        // Render behavior metrics
        foreach ($data as $metric) {
            $html .= '
            <div style="background-color: #f8f9fa; border: 1px solid #e8eaed; border-radius: 8px; padding: 15px; margin-bottom: 15px;">
                <h3 style="color: #202124; font-size: 16px; font-weight: 500; margin: 0 0 5px 0;">' . esc_html($metric['title']) . '</h3>
                <div style="color: #1a73e8; font-size: 24px; font-weight: 700; margin: 0 0 5px 0;">' . esc_html($metric['value']) . '</div>
                <div style="color: #5f6368; font-size: 14px; margin: 0;">' . esc_html($metric['description']) . '</div>
            </div>';
        }
        
        $html .= '</div>';
        return $html;
    }

    /**
     * Render conversion data section
     */
    private static function render_conversion_data($data) {
        $html = '<div style="margin-bottom: 30px;">';
        $html .= '<h2 style="color: #202124; font-size: 20px; font-weight: 500; margin: 0 0 20px 0;">Conversion Data</h2>';
        
        // Render conversion metrics
        foreach ($data as $conversion) {
            $html .= '
            <div style="background-color: #f8f9fa; border: 1px solid #e8eaed; border-radius: 8px; padding: 15px; margin-bottom: 15px;">
                <h3 style="color: #202124; font-size: 16px; font-weight: 500; margin: 0 0 5px 0;">' . esc_html($conversion['name']) . '</h3>
                <div style="color: #1a73e8; font-size: 24px; font-weight: 700; margin: 0 0 5px 0;">' . esc_html($conversion['value']) . '</div>
                <div style="color: #5f6368; font-size: 14px; margin: 0;">
                    <span style="color: ' . ($conversion['trend'] >= 0 ? '#34a853' : '#ea4335') . ';">
                        ' . esc_html($conversion['trend'] >= 0 ? '↑' : '↓') . ' ' . abs($conversion['trend']) . '%
                    </span>
                    vs previous period
                </div>
            </div>';
        }
        
        $html .= '</div>';
        return $html;
    }

    /**
     * Render top pages section
     */
    private static function render_top_pages($pages) {
        $html = '<div style="margin-bottom: 30px;">';
        $html .= '<h2 style="color: #202124; font-size: 20px; font-weight: 500; margin: 0 0 20px 0;">Top Pages</h2>';
        
        // Render each page as a card/block
        foreach ($pages as $page) {
            $html .= '<div style="background-color: #ffffff; border: 1px solid #e8eaed; border-radius: 8px; padding: 15px; margin-bottom: 15px;">
                <div style="margin-bottom: 10px;">
                    <h3 style="color: #202124; font-size: 16px; font-weight: 500; margin: 0 0 5px 0; word-break: break-word;">' . 
                        esc_html($page['page']) . 
                    '</h3>
                </div>
                
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;">
                    <div style="text-align: left;">
                        <div style="color: #5f6368; font-size: 12px; margin-bottom: 4px;">Page Views: &nbsp; <span style="color: #202124; font-size: 16px; font-weight: 600;">' . 
                            esc_html($page['views']) . 
                        '</span></div>
                        
                    </div>
                    
                    <div style="text-align: left;">
                        <div style="color: #5f6368; font-size: 12px; margin-bottom: 4px;">Users: &nbsp; <span style="color: #202124; font-size: 16px; font-weight: 600;">' . 
                            esc_html($page['users']) . 
                        '</span></div>
                        
                    </div>
                    
                    <div style="text-align: left;">
                        <div style="color: #5f6368; font-size: 12px; margin-bottom: 4px;">Bounce Rate: &nbsp; <span style="color: ' . (strpos($page['bounce_rate'], '-') !== false ? '#34a853' : '#ea4335') . '; font-size: 16px; font-weight: 600;">' . 
                            esc_html($page['bounce_rate']) . 
                        '</span></div>
                        
                    </div>
                </div>
            </div>';
        }
        
        $html .= '</div>';
        return $html;
    }

    /**
     * Render AI traffic section for email
     *
     * @param string $ai_traffic_html
     * @return string
     */
    private static function render_ai_traffic_section($ai_traffic_html) {
        // Remove the original h3 heading to avoid duplicate titles
        $clean_html = preg_replace('/<h3[^>]*>.*?<\/h3>/is', '', $ai_traffic_html, 1);
        return '<div style="margin-bottom: 30px;">
            <h2 style="color: #202124; font-size: 20px; font-weight: 500; margin: 0 0 20px 0;">AI Traffic Insights</h2>
            <div style="background: #f8f9fa; border: 1px solid #e8eaed; border-radius: 8px; padding: 20px;">
                ' . wp_kses_post($clean_html) . '
            </div>
        </div>';
    }
} 