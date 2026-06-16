<?php
class TSC_OpenAI {
    private $api_key;

    public function __construct() {
        $this->api_key = get_option('tsc_openai_api_key');
    }

    public function init() {
        add_shortcode('thrive_social_form', array($this, 'render_form'));
        add_action('wp_ajax_tsc_generate_content', array($this, 'generate_content'));
        add_action('wp_ajax_nopriv_tsc_generate_content', array($this, 'generate_content'));
    }

    public function verify_api_key($key = null) {
        $api_key = $key ?? sanitize_text_field($_POST['api_key']);
        
        $response = wp_remote_post('https://api.openai.com/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode(array(
                'model' => 'gpt-3.5-turbo',
                'messages' => array(
                    array(
                        'role' => 'user',
                        'content' => 'Test'
                    )
                )
            )),
            'timeout' => 15
        ));

        if (is_wp_error($response)) {
            return false;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        return $response_code === 200;
    }

    public function render_form() {
        if (!$this->get_api_key()) {
            return '<div class="tsc-error">' . 
                __('OpenAI API key is not configured. Please contact the administrator.', 'thrive-social-calendar') . 
                '</div>';
        }

        ob_start();
        ?>
        <div class="tsc-form-container">
            <form id="tsc-social-form" method="post">
                <?php wp_nonce_field('tsc_generate_content', 'tsc_nonce'); ?>
                
                <!-- Contact Information Section -->
                <div class="tsc-form-section">
                    <h3><?php _e('Contact Information', 'thrive-social-calendar'); ?></h3>
                    <div class="form-group">
                        <label for="tsc-name"><?php _e('Your Name', 'thrive-social-calendar'); ?> *</label>
                        <input type="text" id="tsc-name" name="contact[name]" required>
                    </div>
                    <div class="form-group">
                        <label for="tsc-email"><?php _e('Email Address', 'thrive-social-calendar'); ?> *</label>
                        <input type="email" id="tsc-email" name="contact[email]" required>
                    </div>
                </div>

                <!-- Business Overview Section -->
                <div class="tsc-form-section">
                    <h3><?php _e('Business Overview', 'thrive-social-calendar'); ?></h3>
                    <div class="form-group">
                        <label for="tsc-company"><?php _e('Company Name', 'thrive-social-calendar'); ?> *</label>
                        <input type="text" id="tsc-company" name="business[company]" required>
                    </div>
                    <div class="form-group">
                        <label for="tsc-website"><?php _e('Website', 'thrive-social-calendar'); ?></label>
                        <input type="url" id="tsc-website" name="business[website]">
                    </div>
                    <div class="form-group">
                        <label for="tsc-description"><?php _e('Business Description', 'thrive-social-calendar'); ?></label>
                        <textarea id="tsc-description" name="business[description]"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="tsc-mission"><?php _e('Mission and Core Values', 'thrive-social-calendar'); ?></label>
                        <textarea id="tsc-mission" name="business[mission]"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="tsc-competitors"><?php _e('Main Competitors', 'thrive-social-calendar'); ?></label>
                        <textarea id="tsc-competitors" name="business[competitors]"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="tsc-usp"><?php _e('Unique Selling Points', 'thrive-social-calendar'); ?></label>
                        <textarea id="tsc-usp" name="business[usp]"></textarea>
                    </div>
                </div>

                <!-- Target Audience Section -->
                <div class="tsc-form-section">
                    <h3><?php _e('Target Audience', 'thrive-social-calendar'); ?></h3>
                    <div class="form-group">
                        <label for="tsc-customer-profile"><?php _e('Ideal Customer Profile', 'thrive-social-calendar'); ?></label>
                        <textarea id="tsc-customer-profile" name="audience[profile]" 
                            placeholder="<?php esc_attr_e('Describe your ideal customer (age, gender, location, interests, etc.).', 'thrive-social-calendar'); ?>"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="tsc-pain-points"><?php _e('Audience Pain Points', 'thrive-social-calendar'); ?></label>
                        <textarea id="tsc-pain-points" name="audience[pain_points]"
                            placeholder="<?php esc_attr_e('What challenges does your target audience face?', 'thrive-social-calendar'); ?>"></textarea>
                    </div>
                </div>

                <!-- Brand Identity Section -->
                <div class="tsc-form-section">
                    <h3><?php _e('Brand Identity', 'thrive-social-calendar'); ?></h3>
                    <div class="form-group">
                        <label for="tsc-brand-personality"><?php _e('Brand Personality', 'thrive-social-calendar'); ?></label>
                        <input type="text" id="tsc-brand-personality" name="brand[personality]"
                            placeholder="<?php esc_attr_e('e.g., professional, friendly, innovative', 'thrive-social-calendar'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="tsc-brand-voice"><?php _e('Brand Voice', 'thrive-social-calendar'); ?></label>
                        <input type="text" id="tsc-brand-voice" name="brand[voice]"
                            placeholder="<?php esc_attr_e('e.g., formal, casual, humorous', 'thrive-social-calendar'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="tsc-brand-guidelines"><?php _e('Brand Guidelines', 'thrive-social-calendar'); ?></label>
                        <textarea id="tsc-brand-guidelines" name="brand[guidelines]"
                            placeholder="<?php esc_attr_e('Color schemes, fonts, and other brand elements.', 'thrive-social-calendar'); ?>"></textarea>
                    </div>
                </div>

                <!-- Social Media Strategy Section -->
                <div class="tsc-form-section">
                    <h3><?php _e('Social Media Strategy', 'thrive-social-calendar'); ?></h3>
                    <div class="form-group">
                        <label for="tsc-social-goals"><?php _e('Social Media Goals', 'thrive-social-calendar'); ?> *</label>
                        <textarea id="tsc-social-goals" name="social[goals]" required
                            placeholder="<?php esc_attr_e('e.g., brand awareness, lead generation, engagement', 'thrive-social-calendar'); ?>"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><?php _e('Target Platforms', 'thrive-social-calendar'); ?> *</label>
                        <div class="checkbox-group">
                            <?php
                            $platforms = array(
                                'facebook' => 'Facebook',
                                'instagram' => 'Instagram',
                                'twitter' => 'Twitter',
                                'linkedin' => 'LinkedIn',
                                'tiktok' => 'TikTok'
                            );
                            foreach ($platforms as $value => $label) {
                                ?>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="social[platforms][]" value="<?php echo esc_attr($value); ?>">
                                    <?php echo esc_html($label); ?>
                                </label>
                                <?php
                            }
                            ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label><?php _e('Content Preferences', 'thrive-social-calendar'); ?></label>
                        <div class="checkbox-group">
                            <?php
                            $preferences = array(
                                'educational' => 'Educational Posts',
                                'behind_scenes' => 'Behind the Scenes',
                                'testimonials' => 'Customer Testimonials',
                                'product_features' => 'Product Features',
                                'industry_news' => 'Industry News'
                            );
                            foreach ($preferences as $value => $label) {
                                ?>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="social[preferences][]" value="<?php echo esc_attr($value); ?>">
                                    <?php echo esc_html($label); ?>
                                </label>
                                <?php
                            }
                            ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="tsc-date-from"><?php _e('From Date', 'thrive-social-calendar'); ?> *</label>
                        <input type="date" 
                               id="tsc-date-from" 
                               name="social[date_from]" 
                               min="<?php echo date('Y-m-d'); ?>" 
                               required>
                    </div>

                    <div class="form-group">
                        <label for="tsc-date-till"><?php _e('Till Date', 'thrive-social-calendar'); ?> *</label>
                        <input type="date" 
                               id="tsc-date-till" 
                               name="social[date_till]" 
                               required>
                    </div>
                </div>

                <script>
                document.getElementById('tsc-date-till').addEventListener('change', function() {
                    const fromDate = new Date(document.getElementById('tsc-date-from').value);
                    const tillDate = new Date(this.value);
                    const days = Math.floor((tillDate - fromDate) / (1000 * 60 * 60 * 24)) + 1;
                    
                    if (days > 50) {
                        alert('Maximum date range is 50 days. Please adjust your selection.');
                        this.value = '';
                    }
                });
                </script>

                <button type="submit" class="tsc-submit">
                    <?php _e('Generate Social Media Posts', 'thrive-social-calendar'); ?>
                </button>
            </form>
            
            <!-- Add structured calendar container -->
            <div id="tsc-result" class="tsc-result" style="display: none;">
                <div class="tsc-calendar-view">
                    <div class="tsc-calendar-header">
                        <button class="tsc-prev-month">&lt;</button>
                        <h2 class="tsc-current-month"></h2>
                        <button class="tsc-next-month">&gt;</button>
                    </div>
                    <div class="tsc-weekdays">
                        <div><?php _e('Sun', 'thrive-social-calendar'); ?></div>
                        <div><?php _e('Mon', 'thrive-social-calendar'); ?></div>
                        <div><?php _e('Tue', 'thrive-social-calendar'); ?></div>
                        <div><?php _e('Wed', 'thrive-social-calendar'); ?></div>
                        <div><?php _e('Thu', 'thrive-social-calendar'); ?></div>
                        <div><?php _e('Fri', 'thrive-social-calendar'); ?></div>
                        <div><?php _e('Sat', 'thrive-social-calendar'); ?></div>
                    </div>
                    <div class="tsc-calendar-grid"></div>
                </div>
                
                <!-- Add export button -->
                <div class="tsc-export-container">
                    <button id="tsc-export-csv" class="tsc-export-btn">
                        <?php _e('Export to CSV', 'thrive-social-calendar'); ?>
                    </button>
                </div>
            </div>
            
            <!-- Modal for displaying post details -->
            <div class="tsc-post-modal">
                <div class="tsc-post-modal-content">
                    <div class="tsc-post-full"></div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function generate_content() {
        check_ajax_referer('tsc_nonce', 'nonce');

        // Add date range validation
        $from_date = new DateTime($_POST['social']['date_from']);
        $till_date = new DateTime($_POST['social']['date_till']);
        $days = $till_date->diff($from_date)->days + 1;
        
        if ($days > 50) {
            wp_send_json_error(__('Maximum date range is 50 days.', 'thrive-social-calendar'));
            return;
        }

        // Get and validate form data
        $contact = array(
            'name' => sanitize_text_field($_POST['contact']['name']),
            'email' => sanitize_email($_POST['contact']['email'])
        );

        $business_data = array_map('sanitize_text_field', $_POST['business']);
        $audience_data = array_map('sanitize_text_field', $_POST['audience']);
        $brand_data = array_map('sanitize_text_field', $_POST['brand']);
        $social_data = $_POST['social'];
        
        // Sanitize arrays in social data
        $social_data['platforms'] = array_map('sanitize_text_field', $social_data['platforms'] ?? array());
        $social_data['preferences'] = array_map('sanitize_text_field', $social_data['preferences'] ?? array());
        $social_data['goals'] = sanitize_textarea_field($social_data['goals']);
        
        // Generate content using OpenAI
        $prompt = $this->build_prompt($business_data, $audience_data, $brand_data, $social_data);
        $generated_content = $this->call_openai_api($prompt);

        // Save to database
        global $wpdb;
        $table_name = $wpdb->prefix . 'tsc_submissions';
        
        $inserted = $wpdb->insert(
            $table_name,
            array(
                'contact_name' => $contact['name'],
                'contact_email' => $contact['email'],
                'business_data' => json_encode($business_data),
                'audience_data' => json_encode($audience_data),
                'brand_data' => json_encode($brand_data),
                'social_data' => json_encode($social_data),
                'generated_content' => $generated_content,
                'status' => 'completed'
            ),
            array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
        );

        if ($inserted === false) {
            wp_send_json_error(__('Failed to save submission.', 'thrive-social-calendar'));
        }

        wp_send_json_success($generated_content);
    }

    private function build_prompt($business_data, $audience_data, $brand_data, $social_data) {
        // Calculate total days and posts
        $from_date = new DateTime($social_data['date_from']);
        $till_date = new DateTime($social_data['date_till']);
        $days = $till_date->diff($from_date)->days + 1;
        $posts_per_day = 1;
        $total_posts = $days * $posts_per_day;

        // Generate list of all dates
        $dates_list = array();
        $current_date = clone $from_date;
        while ($current_date <= $till_date) {
            $dates_list[] = $current_date->format('Y-m-d');
            $current_date->modify('+1 day');
        }

        // Build example format with exact number of posts
        $example_format = "\n\nExample format:\n📅 2024-01-01\n";
        for ($i = 1; $i <= $posts_per_day; $i++) {
            $example_format .= "{$i}. [Facebook] Sample post content for Facebook #hashtag1 #hashtag2\n";
        }
        $example_format .= "\n📅 2024-01-02\n";
        for ($i = 1; $i <= $posts_per_day; $i++) {
            $example_format .= "{$i}. [LinkedIn] Sample post content for LinkedIn #hashtag1 #hashtag2\n";
        }

        return sprintf(
            'STRICT FORMAT REQUIREMENTS:
1. Start each day with "📅" followed by YYYY-MM-DD
2. Add ONE blank line between days
3. Number posts from 1 to %2$d for each day
4. Start each post with platform in brackets [Facebook/LinkedIn/Twitter/Instagram]
5. End each post with 2-3 relevant hashtags
6. Maximum 280 characters per post (excluding date and numbering)

CRITICAL REQUIREMENTS:
- Generate EXACTLY %2$d posts for EACH day
- Include ALL dates from %4$s to %5$s
- Each post must be unique
- Leave ONE blank line between days
- Include platform specification for EVERY post

CONTENT SPECIFICATIONS:
Total Posts Required: %1$d posts (%2$d posts per day for %3$d days)
Date Range: From %4$s to %5$s

BUSINESS CONTEXT:
Company: %6$s
Description: %7$s
Mission: %8$s
USP: %9$s
Target Audience: %10$s
Pain Points: %11$s
Brand Voice: %12$s %13$s
Content Types: %14$s
Platforms: %15$s

REQUIRED FORMAT FOR EACH DAY:
📅 YYYY-MM-DD
1. [Platform] Post content #hashtag1 #hashtag2
2. [Platform] Post content #hashtag1 #hashtag2
(Continue exactly %2$d posts per day)

(Leave ONE blank line here)
📅 Next-Date
(Continue pattern)

Dates to generate posts for:
%16$s

EXAMPLE OF CORRECT FORMATTING:%17$s',
            $total_posts,
            $posts_per_day,
            $days,
            $from_date->format('Y-m-d'),
            $till_date->format('Y-m-d'),
            $business_data['company'],
            $business_data['description'] ?? 'N/A',
            $business_data['mission'] ?? 'N/A',
            $business_data['usp'] ?? 'N/A',
            $audience_data['profile'] ?? 'N/A',
            $audience_data['pain_points'] ?? 'N/A',
            $brand_data['personality'] ?? 'N/A',
            $brand_data['voice'] ?? 'N/A',
            !empty($social_data['preferences']) ? implode(', ', $social_data['preferences']) : 'All types',
            !empty($social_data['platforms']) ? implode(', ', $social_data['platforms']) : 'All platforms',
            implode("\n", array_map(function($date) { return "- $date"; }, $dates_list)),
            $example_format
        );
    }

    private function call_openai_api($prompt, $retry_count = 0) {
        if ($retry_count >= 3) {
            return 'Error: Unable to generate the correct number of posts after multiple attempts';
        }
        
        $api_key = $this->get_api_key();
        
        $args = array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode(array(
                'model' => 'gpt-3.5-turbo-16k',
                'messages' => array(
                    array(
                        'role' => 'system',
                        'content' => 'You are a social media content expert. Your task is to generate social media posts according to the specified requirements. Each post must be unique and end with relevant hashtags.'
                    ),
                    array(
                        'role' => 'user',
                        'content' => $prompt
                    )
                ),
                'temperature' => 0.7,
                'max_tokens' => 8000,
                'presence_penalty' => 0.6,
                'frequency_penalty' => 0.8
            )),
            'timeout' => 120
        );

        $response = wp_remote_post('https://api.openai.com/v1/chat/completions', $args);

        if (is_wp_error($response)) {
            return $response->get_error_message();
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (!isset($body['choices'][0]['message']['content'])) {
            return 'Error: Invalid response format from OpenAI';
        }
        
        $content = $body['choices'][0]['message']['content'];
        
        // Update validation regex to be more strict about post count
        $valid_format = preg_match_all(
            '/📅\s+(\d{4}-\d{2}-\d{2})\n((?:(?:1\.\s+\[(?:' . 
            implode('|', array_map('preg_quote', $_POST['social']['platforms'])) . 
            ')\].*?(?:#\w+(?:\s+#\w+){1,2})\n)+)(?:\n|$))/s',
            $content,
            $matches
        );

        if (!$valid_format) {
            error_log('Invalid format in generated content');
            return $this->call_openai_api($prompt, $retry_count + 1);
        }

        // Validate each day's content
        foreach ($matches[2] as $day_content) {
            // Ensure exactly one post per day
            $post_lines = array_filter(explode("\n", trim($day_content)));
            if (count($post_lines) !== 1) {
                error_log("Incorrect number of posts. Expected: 1, Got: " . count($post_lines));
                return $this->call_openai_api($prompt, $retry_count + 1);
            }

            // Validate post format
            foreach ($post_lines as $line) {
                if (!preg_match('/^1\.\s+\[.*?\].*#\w+(?:\s+#\w+){1,2}$/', trim($line))) {
                    error_log("Invalid post format: $line");
                    return $this->call_openai_api($prompt, $retry_count + 1);
                }
            }
        }
        
        // Validate the number of posts per day and all dates are present
        $days = explode('📅', $content);
        $required_posts = 1;
        $from_date = new DateTime($_POST['social']['date_from']);
        $till_date = new DateTime($_POST['social']['date_till']);
        $expected_dates = array();
        
        $current_date = clone $from_date;
        while ($current_date <= $till_date) {
            $expected_dates[] = $current_date->format('Y-m-d');
            $current_date->modify('+1 day');
        }
        
        $found_dates = array();
        foreach ($days as $day) {
            if (empty(trim($day))) continue;
            
            // Extract date from the content
            if (preg_match('/(\d{4}-\d{2}-\d{2})/', $day, $matches)) {
                $found_dates[] = $matches[1];
            }
            
            $posts = preg_split('/\d+\./', $day);
            $posts = array_filter($posts, 'trim');
            
            // Strict check for exact number of posts
            if (count($posts) !== $required_posts) {
                error_log('Incorrect number of posts generated. Expected: ' . $required_posts . ', Got: ' . count($posts));
                return $this->call_openai_api($prompt, $retry_count + 1);
            }
        }
        
        // Check if all dates are present
        $missing_dates = array_diff($expected_dates, $found_dates);
        if (!empty($missing_dates)) {
            error_log('Missing dates in generated content: ' . implode(', ', $missing_dates));
            return $this->call_openai_api($prompt, $retry_count + 1);
        }
        
        return $content;
    }

    private function get_api_key() {
        return $this->api_key ?: get_option('tsc_openai_api_key');
    }

    // Add this new method to handle calendar data
    private function format_calendar_data($posts_data) {
        $calendar_data = array();
        
        foreach ($posts_data as $date => $posts) {
            $day_data = array(
                'date' => $date,
                'posts' => $posts,
                'post_count' => count($posts)
            );
            $calendar_data[$date] = $day_data;
        }
        
        return $calendar_data;
    }
} 
