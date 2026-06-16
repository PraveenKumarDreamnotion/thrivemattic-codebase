<?php

/**
 * The OpenAI API integration functionality of the plugin.
 *
 * This class handles all interactions with the OpenAI API, including
 * generating titles, validating API keys, and managing API requests.
 *
 * @link       http://example.com
 * @since      1.0.0
 *
 * @package    AI_Title_Meta
 * @subpackage AI_Title_Meta/includes
 */

class AI_Title_Meta_OpenAI {

    /**
     * The OpenAI API key.
     *
     * @since    1.0.0
     * @access   private
     * @var      string    $api_key    The OpenAI API key.
     */
    private $api_key;

    /**
     * Initialize the class and set its properties.
     *
     * Retrieves the API key from the WordPress options.
     *
     * @since    1.0.0
     */
    public function __construct() {
        $this->api_key = get_option('ai_title_meta_api_key');
        if (empty($this->api_key)) {
            $this->log_error('OpenAI API key is not set');
        }
    }

    /**
     * Log an error message.
     *
     * Logs errors to the WordPress debug log if WP_DEBUG is enabled.
     *
     * @since    1.0.0
     * @param    string    $message    The error message to log.
     */
    private function log_error($message) {
        if (defined('WP_DEBUG') && WP_DEBUG === true) {
            error_log('AI Title Meta OpenAI API Error: ' . $message);
        }
    }

    /**
     * Make an API request to OpenAI
     * 
     * @param string $endpoint The API endpoint
     * @param array $data The request data
     * @return array|WP_Error The API response or WP_Error on failure
     */
    private function make_api_request($endpoint, $data) {
        // Get the API key
        $api_key = get_option('ai_title_meta_api_key');
        if (empty($api_key)) {
            error_log("AI Title Meta OpenAI: API key is not set");
            return new WP_Error('no_api_key', 'OpenAI API key is not set. Please configure it in the plugin settings.');
        }

        // Prepare the request
        $args = array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
            ),
            'body' => json_encode($data),
            'timeout' => 45,
            'sslverify' => true,
        );

        // Make the request
        $response = wp_remote_post(
            'https://api.openai.com/v1/' . $endpoint,
            $args
        );

        if (is_wp_error($response)) {
            error_log("AI Title Meta OpenAI: Request failed - " . $response->get_error_message());
            return new WP_Error('api_error', 'Failed to connect to OpenAI API: ' . $response->get_error_message());
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if ($response_code !== 200) {
            $error_message = isset($data['error']['message']) ? $data['error']['message'] : 'Unknown error';
            error_log("AI Title Meta OpenAI: API returned error {$response_code} - {$error_message}");
            return new WP_Error('api_error', "OpenAI API error: {$error_message}");
        }

        return $data;
    }

    /**
     * Generate title using OpenAI API
     */
    public function generate_title($post_id, $keyword = '') {
        try {
            $post = get_post($post_id);
            if (!$post) {
                throw new Exception('Post not found');
            }

            // Get settings
            $title_structure = get_option('ai_title_meta_title_structure', '%ai_generated%');
            $num_options = intval(get_option('ai_title_meta_num_titles', 3)); // Convert to integer and default to 3
            $max_chars = get_option('ai_title_meta_max_title_length', 32);
            
            // Ensure num_options is exactly 3
            $num_options = 3;
            
            // Make API request
            $response = $this->make_api_request('chat/completions', array(
                'model' => 'gpt-3.5-turbo',
                'messages' => array(
                    array(
                        'role' => 'system',
                        'content' => "You are a professional SEO copywriter specializing in extremely concise titles. Your titles must be exactly within the specified character limit - no exceptions. If you cannot create a meaningful title within the limit, return '---'."
                    ),
                    array(
                        'role' => 'user',
                        'content' => $this->prepare_title_prompt($post->post_content, $keyword)
                    )
                ),
                'temperature' => 0.7,
                'max_tokens' => 150,
                'n' => $num_options // Set to generate exactly 3 options
            ));

            if (is_wp_error($response)) {
                throw new Exception('OpenAI API error: ' . $response->get_error_message());
            }

            if (empty($response['choices'])) {
                throw new Exception('No titles generated');
            }

            $titles = array();
            foreach ($response['choices'] as $choice) {
                $title = trim($choice['message']['content']);
                if (empty($title)) continue;

                // Split into lines if multiple titles are returned
                $title_lines = array_filter(array_map('trim', explode("\n", $title)));
                $titles = array_merge($titles, $title_lines);
            }

            // Validate and filter titles
            $valid_titles = array();
            foreach ($titles as $title) {
                $validation = $this->validate_title($title, $max_chars);
                if ($validation['is_valid']) {
                    $valid_titles[] = $title;
                }
            }

            if (empty($valid_titles)) {
                throw new Exception('No valid titles generated within character limit');
            }

            return $valid_titles;

        } catch (Exception $e) {
            error_log("AI Title Meta OpenAI Error: " . $e->getMessage());
            return new WP_Error('generation_failed', $e->getMessage());
        }
    }

    /**
     * Prepare the title generation prompt
     */
    private function prepare_title_prompt($content, $keyword) {
        // Get settings
        $num_options = get_option('ai_title_meta_num_titles', 3);
        $available_chars = get_option('ai_title_meta_max_title_length', 32);
        $title_rules = get_option('ai_title_meta_title_rules', '');
        
        $prompt = "Generate {$num_options} extremely concise SEO-friendly titles (STRICTLY under {$available_chars} characters) for the following content:\n\n";
        $prompt .= "Content: " . substr($content, 0, 500) . "...\n\n";
        
        if (!empty($keyword)) {
            $prompt .= "Focus keyword: {$keyword}\n\n";
        }
        
        $prompt .= "STRICT RULES TO FOLLOW:\n";
        $prompt .= "- CRITICAL: Each title MUST be {$available_chars} characters or less\n";
        $prompt .= "- If you cannot make a meaningful title within {$available_chars} chars, return '---'\n";
        if (!empty($title_rules)) {
            $prompt .= $title_rules . "\n";
        }
        
        $prompt .= "ADDITIONAL REQUIREMENTS:\n";
        $prompt .= "- Generate ONLY the content that will replace %ai_generated% in the structure\n";
        $prompt .= "- Each title MUST be under {$available_chars} characters - this is a HARD LIMIT\n";
        $prompt .= "- Return exactly {$num_options} titles\n";
        $prompt .= "- Return each title on a new line\n";
        $prompt .= "- IMPORTANT: Never use these terms regardless of the keyword: explore, discover, unlock, elevate\n";
        $prompt .= "- If the keyword contains a forbidden term, use alternative phrasing\n";
        $prompt .= "- Focus on being extremely concise while maintaining meaning\n";
        
        return $prompt;
    }

    /**
     * Check for forbidden terms
     */
    private function contains_forbidden_terms($text) {
        $forbidden_terms = ['explore', 'discover', 'unlock', 'elevate'];
        foreach ($forbidden_terms as $term) {
            if (stripos($text, $term) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Process the API response and format titles
     */
    private function process_title_response($response, $title_structure, $post) {
        try {
            $content = $response['choices'][0]['message']['content'];
            $titles = array();
            
            // Split content into lines and process each title
            $lines = explode("\n", $content);
            foreach ($lines as $line) {
                $title = trim(preg_replace('/^\d+\.\s*"|"$/', '', $line));
                
                if (!empty($title) && !$this->contains_forbidden_terms($title)) {
                    // Basic sanitization
                    $title = sanitize_text_field($title);
                    
                    // Get the necessary values for variables
                    $site_name = get_bloginfo('name');
                    $page_name = $post->post_title;
                    $category = $this->get_primary_category($post->ID);
                    $post_date = get_the_date('', $post->ID);
                    
                    // Replace variables in title structure
                    $processed_title = str_replace(
                        array(
                            '%site_name%',
                            '%page_name%',
                            '%category%',
                            '%primary_category%',
                            '%date%',
                            '%post_id%',
                            '%ai_generated%'
                        ),
                        array(
                            $site_name,
                            $page_name,
                            $category,
                            $category,
                            $post_date,
                            $post->ID,
                            $title
                        ),
                        $title_structure
                    );
                    
                    $titles[] = trim($processed_title);
                }
            }
            
            return empty($titles) ? 
                new WP_Error('no_valid_titles', 'No valid titles were generated that follow all rules') : 
                $titles;
            
        } catch (Exception $e) {
            error_log("AI Title Meta: Error processing titles - " . $e->getMessage());
            return new WP_Error('processing_error', $e->getMessage());
        }
    }

    /**
     * Helper function to get primary category
     */
    private function get_primary_category($post_id) {
        $category = '';
        
        // Try to get Yoast's primary category first
        if (function_exists('yoast_get_primary_term_id')) {
            $primary_cat_id = yoast_get_primary_term_id('category', $post_id);
            if ($primary_cat_id) {
                $primary_cat = get_term($primary_cat_id, 'category');
                if (!is_wp_error($primary_cat)) {
                    return $primary_cat->name;
                }
            }
        }
        
        // Fallback to first category
        $categories = get_the_category($post_id);
        if (!empty($categories)) {
            $category = $categories[0]->name;
        }
        
        return $category;
    }

    /**
     * Generate a meta description using OpenAI API.
     *
     * This method sends a request to the OpenAI API to generate a description based on the provided content.
     * It implements caching to improve performance and reduce API calls.
     *
     * @since    1.0.0
     * @param    string    $content    The content to generate a description for.
     * @param    string    $keyword    The keyword to include in the description.
     * @return   string|WP_Error       The generated description or WP_Error on failure.
     */
    public function generate_description($post_id, $keyword = '') {
        try {
            // Get post content
            $post = get_post($post_id);
            if (!$post) {
                throw new Exception('Invalid post ID');
            }

            // Truncate content if too long
            $content = wp_strip_all_tags($post->post_content);
            if (strlen($content) > 1500) {
                $content = substr($content, 0, 1500) . '...';
            }

            // Get settings
            $description_structure = get_option('ai_title_meta_meta_description_structure', '%ai_generated%');
            $description_char_limit = get_option('ai_title_meta_description_char_limit', 160);
            $num_options = 3; // Force exactly 3 options

            // Calculate available characters
            $structure_without_ai = str_replace('%ai_generated%', '', $description_structure);
            $available_chars = $description_char_limit - strlen($structure_without_ai);

            if ($available_chars < 10) {
                throw new Exception('Character limit is too restrictive for meaningful descriptions');
            }

            // Make API request
            $response = $this->make_api_request('chat/completions', array(
                'model' => 'gpt-3.5-turbo',
                'messages' => array(
                    array(
                        'role' => 'system',
                        'content' => "You are a professional SEO copywriter specializing in extremely concise descriptions. Your descriptions must be exactly within the specified character limit - no exceptions. If you cannot create a meaningful description within the limit, return '---'."
                    ),
                    array(
                        'role' => 'user',
                        'content' => $this->prepare_description_prompt($content, $keyword, $num_options, $available_chars)
                    )
                ),
                'temperature' => 0.7,
                'max_tokens' => 200,
                'n' => $num_options
            ));

            if (empty($response['choices'])) {
                throw new Exception('No descriptions generated');
            }

            $descriptions = array();
            foreach ($response['choices'] as $choice) {
                $description = trim($choice['message']['content']);
                if (empty($description)) continue;

                // Split into lines if multiple descriptions are returned
                $description_lines = array_filter(array_map('trim', explode("\n", $description)));
                foreach ($description_lines as $desc) {
                    $validation = $this->validate_description($desc, $available_chars);
                    if ($validation['is_valid']) {
                        $descriptions[] = $desc;
                    }
                }
            }

            if (empty($descriptions)) {
                throw new Exception('No valid descriptions generated within character limit');
            }

            return array_slice($descriptions, 0, 3);

        } catch (Exception $e) {
            error_log("AI Title Meta OpenAI Error: " . $e->getMessage());
            return new WP_Error('generation_failed', $e->getMessage());
        }
    }

    /**
     * Prepare the description generation prompt
     */
    private function prepare_description_prompt($content, $keyword, $num_options, $available_chars) {
        // Get description rules
        $description_rules = get_option('ai_title_meta_description_rules', '');
        
        $prompt = "Generate {$num_options} extremely concise SEO-friendly descriptions (STRICTLY under {$available_chars} characters) for the following content:\n\n";
        $prompt .= "Content: " . substr($content, 0, 500) . "...\n\n";
        
        if (!empty($keyword)) {
            $prompt .= "Focus keyword: {$keyword}\n\n";
        }
        
        $prompt .= "STRICT RULES TO FOLLOW:\n";
        $prompt .= "- CRITICAL: Each description MUST be {$available_chars} characters or less\n";
        $prompt .= "- If you cannot make a meaningful description within {$available_chars} chars, return '---'\n";
        if (!empty($description_rules)) {
            $prompt .= $description_rules . "\n";
        }
        
        $prompt .= "ADDITIONAL REQUIREMENTS:\n";
        $prompt .= "- Generate ONLY the description content\n";
        $prompt .= "- Each description MUST be under {$available_chars} characters - this is a HARD LIMIT\n";
        $prompt .= "- Return exactly {$num_options} descriptions\n";
        $prompt .= "- Return each description on a new line\n";
        $prompt .= "- IMPORTANT: Never use these terms regardless of the keyword: explore, discover, unlock, elevate\n";
        $prompt .= "- If the keyword contains a forbidden term, use alternative phrasing\n";
        $prompt .= "- Focus on being extremely concise while maintaining meaning\n";
        
        return $prompt;
    }

    /**
     * Process the description response from OpenAI
     */
    private function process_description_response($response, $structure, $post) {
        if (!isset($response['choices']) || empty($response['choices'])) {
            return new WP_Error('invalid_response', 'Invalid response from OpenAI API');
        }

        $descriptions = array();
        $count = 0;
        
        foreach ($response['choices'] as $choice) {
            if (isset($choice['message']['content'])) {
                // Split the content by newlines to get multiple descriptions
                $generated_descriptions = explode("\n", trim($choice['message']['content']));
                foreach ($generated_descriptions as $desc) {
                    // Clean up the description
                    $desc = trim(preg_replace('/^\d+\.\s*/', '', $desc));
                    if (!empty($desc)) {
                        // Apply the structure to each description
                        $descriptions[] = $this->apply_structure($structure, $desc, $post->ID);
                        $count++;
                        
                        // Limit to 3 descriptions
                        if ($count >= 3) {
                            break 2; // Break both loops
                        }
                    }
                }
            }
        }

        // Ensure we have at least one description
        if (empty($descriptions)) {
            return new WP_Error('no_descriptions', 'No valid descriptions generated');
        }

        return array_slice($descriptions, 0, 3); // Extra safety measure to ensure only 3 descriptions
    }

    /**
     * Get post tags as comma-separated string
     */
    private function get_post_tags($post_id) {
        $tags = get_the_tags($post_id);
        if (!$tags) {
            return '';
        }
        
        $tag_names = array_map(function($tag) {
            return $tag->name;
        }, $tags);
        
        return implode(', ', $tag_names);
    }

    /**
     * Generate content using OpenAI API
     *
     * @param string $type Either 'title' or 'description'
     * @param array $data Array containing 'content' and 'keyword'
     * @return string|WP_Error Generated content or error
     */
    public function generate_content($type, $data) {
        if (!in_array($type, ['title', 'description'])) {
            return new WP_Error('invalid_type', 'Invalid content type specified');
        }

        if (empty($data['content']) || empty($data['keyword'])) {
            return new WP_Error('missing_data', 'Content and keyword are required');
        }

        // Truncate content if too long (OpenAI has token limits)
        $content = substr($data['content'], 0, 2000); // Limit to first 2000 chars
        $keyword = $data['keyword'];

        // Prepare the prompt based on type
        if ($type === 'title') {
            $prompt = sprintf(
                "Generate an SEO-optimized title for the following content, focusing on the keyword '%s'. The title should be compelling and under 60 characters:\n\nContent: %s",
                $keyword,
                $content
            );
        } else {
            $prompt = sprintf(
                "Generate an SEO-optimized meta description for the following content, focusing on the keyword '%s'. The description should be compelling and between 150-160 characters:\n\nContent: %s",
                $keyword,
                $content
            );
        }

        // Prepare the API request data
        $request_data = array(
            'model' => 'gpt-3.5-turbo',
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => $type === 'title' 
                        ? 'You are an SEO expert that creates compelling, click-worthy titles that follow SEO best practices.'
                        : 'You are an SEO expert that creates compelling meta descriptions that follow SEO best practices.'
                ),
                array(
                    'role' => 'user',
                    'content' => $prompt
                )
            ),
            'temperature' => 0.7,
            'max_tokens' => $type === 'title' ? 50 : 100,
        );

        // Make the API request
        $response = $this->make_api_request('chat/completions', $request_data);

        if (is_wp_error($response)) {
            return $response;
        }

        // Extract the generated content
        if (!empty($response['choices'][0]['message']['content'])) {
            $generated_content = trim($response['choices'][0]['message']['content']);
            
            // Remove quotes if present
            $generated_content = trim($generated_content, '"');
            
            return $generated_content;
        }

        return new WP_Error('no_content', 'Failed to generate content');
    }

    /**
     * Get the system message for the OpenAI API request.
     *
     * @param string $type The type of content to generate ('title' or 'description').
     * @return string The system message.
     */
    private function get_system_message($type) {
        if ($type === 'title') {
            return "You are a helpful assistant that generates SEO-friendly titles for web content.";
        } elseif ($type === 'description') {
            return "You are a helpful assistant that generates SEO-friendly meta descriptions for web content.";
        }
        return "You are a helpful assistant.";
    }

    /**
     * Get the user message for the OpenAI API request.
     *
     * @param string $type The type of content to generate ('title' or 'description').
     * @param string $content The content to generate content for.
     * @param string $keyword The keyword to include in the content.
     * @return string The user message.
     */
    private function get_user_message($type, $content, $keyword = '', $available_length = 0) {
        $rules = ($type === 'title') ? $this->get_title_rules() : $this->get_description_rules();
        
        $message = "Generate an SEO-friendly $type for the following content. ";
        $message .= "Use the keyword '$keyword' if provided. ";
        $message .= "The $type should be no longer than $available_length characters. ";
        
        if (!empty($rules)) {
            $message .= "Please follow these additional rules: $rules ";
        }
        
        $message .= "Content: $content";
        
        return $message;
    }

    /**
     * Get the title structure.
     *
     * @return string The title structure.
     */
    private function get_title_structure() {
        return get_option('ai_title_meta_title_structure', '%site_name% | %page_name% | %ai_generated%');
    }

    /**
     * Get the description structure.
     *
     * @return string The description structure.
     */
    private function get_description_structure() {
        return get_option('ai_title_meta_description_structure', '%site_name% | %page_name% | %ai_generated%');
    }

    /**
     * Set the global rules.
     *
     * @param string $rules The global rules.
     */
    public function set_global_rules($rules) {
        $this->global_rules = $rules;
    }

    /**
     * Increment the API usage count.
     *
     * @since    1.0.0
     */
    private function increment_api_usage() {
        $usage_count = get_option('ai_title_meta_api_usage_count', 0);
        update_option('ai_title_meta_api_usage_count', $usage_count + 1);
    }

    /**
     * Calculate the cost based on the total tokens used.
     *
     * @since    1.0.0
     * @param    int    $tokens_used    The total tokens used.
     * @return   float    The calculated cost.
     */
    private function calculate_cost($tokens_used) {
        // Update this value to the correct pricing for gpt-4o-mini
        $cost_per_1k_tokens = 0.01; // Example price, please verify the actual price
        return ($tokens_used / 1000) * $cost_per_1k_tokens;
    }

    /**
     * Validate the API key by making a test call to OpenAI API.
     *
     * This method attempts to retrieve the list of available engines from the OpenAI API
     * to verify if the provided API key is valid.
     *
     * @since    1.0.0
     * @return   boolean|WP_Error    True if the API key is valid, WP_Error on failure.
     */
    public function validate_api_key() {
        if (empty($this->api_key)) {
            return new WP_Error('empty_api_key', __('OpenAI API key is not set.', 'ai-title-meta'));
        }

        $api_url = 'https://api.openai.com/v1/chat/completions';

        $response = wp_remote_post($api_url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json',
            ),
            'body' => wp_json_encode(array(
                'model' => 'gpt-3.5-turbo',  // This is now correct
                'messages' => [
                    ['role' => 'user', 'content' => 'Hello, this is a test message to validate the API key.']
                ],
            )),
            'timeout' => 15,
        ));

        if (is_wp_error($response)) {
            error_log('AI Title Meta: Error communicating with OpenAI API: ' . $response->get_error_message());
            return new WP_Error('api_error', __('Error communicating with OpenAI API.', 'ai-title-meta'));
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if ($response_code !== 200) {
            error_log('AI Title Meta: OpenAI API returned an error. Status: ' . $response_code . ', Body: ' . $response_body);
            return new WP_Error('api_error', __('OpenAI API returned an error.', 'ai-title-meta'));
        }

        return true;
    }

    /**
     * Set the API key.
     *
     * Updates the API key used for OpenAI API requests.
     *
     * @since    1.0.0
     * @param    string    $api_key    The OpenAI API key.
     */
    public function set_api_key($api_key) {
        $this->api_key = $api_key;
    }

    private function get_title_max_length() {
        return get_option('ai_title_meta_title_char_limit', 60);
    }

    private function get_description_max_length() {
        return get_option('ai_title_meta_description_char_limit', 160);
    }

    private function calculate_available_length($structure, $max_length, $post_id) {
        $post = get_post($post_id);
        $site_name = get_bloginfo('name');
        $page_name = $post->post_title;
        $category = get_the_category($post_id);
        $category_name = $category ? $category[0]->name : '';

        $placeholders = array(
            '%site_name%' => $site_name,
            '%page_name%' => $page_name,
            '%category%' => $category_name,
            '%ai_generated%' => ''
        );

        $fixed_length = strlen(str_replace(array_keys($placeholders), array_values($placeholders), $structure));
        $available_length = $max_length - $fixed_length;

        error_log("AI Title Meta: Structure length calculation:");
        error_log("Max length: $max_length");
        error_log("Fixed length: $fixed_length");
        error_log("Available length: $available_length");
        error_log("Structure: $structure");

        if ($available_length < 50) {
            throw new Exception('Not enough characters available for AI content in description structure');
        }

        return $available_length;
    }

    private function apply_structure($structure, $ai_content, $post_id) {
        $post = get_post($post_id);
        $site_name = get_bloginfo('name');
        $page_name = $post->post_title;
        $category = get_the_category($post_id);
        $category_name = $category ? $category[0]->name : '';

        $result = str_replace(
            array('%site_name%', '%page_name%', '%category%', '%ai_generated%'),
            array($site_name, $page_name, $category_name, $ai_content),
            $structure
        );

        return $result;
    }

    private function get_num_options() {
        $num_options = get_option('ai_title_meta_num_options', 3);
        return intval($num_options); // Ensure it's always an integer
    }

    private function get_title_rules() {
        return get_option('ai_title_meta_title_rules', '');
    }

    private function get_description_rules() {
        return get_option('ai_title_meta_description_rules', '');
    }

    /**
     * Validate and sanitize title
     * 
     * @param string $title The title to validate
     * @param int $max_length Maximum allowed length
     * @return array{is_valid: bool, message: string, sanitized_title?: string}
     */
    private function validate_title($title, $max_length) {
        // Remove extra whitespace
        $title = trim(preg_replace('/\s+/', ' ', $title));
        
        // Basic validation
        if (empty($title)) {
            return [
                'is_valid' => false,
                'message' => 'Title cannot be empty'
            ];
        }

        // Check length
        if (mb_strlen($title) > $max_length) {
            return [
                'is_valid' => false,
                'message' => sprintf('Title length exceeds maximum of %d characters', $max_length)
            ];
        }

        // Check for invalid characters
        if (preg_match('/[<>{}\\\\]/', $title)) {
            return [
                'is_valid' => false,
                'message' => 'Title contains invalid characters'
            ];
        }

        // Validate structure variables
        if (preg_match('/%[^%]+%/', $title)) {
            return [
                'is_valid' => false,
                'message' => 'Title contains unprocessed variables'
            ];
        }

        // HTML entity validation
        if ($title !== wp_strip_all_tags($title)) {
            return [
                'is_valid' => false,
                'message' => 'Title contains HTML tags'
            ];
        }

        return [
            'is_valid' => true,
            'message' => 'Title is valid',
            'sanitized_title' => $title
        ];
    }

    /**
     * Validate and sanitize meta description
     * 
     * @param string $description The description to validate
     * @param int $max_length Maximum allowed length
     * @return array{is_valid: bool, message: string, sanitized_description?: string}
     */
    private function validate_description($description, $max_length) {
        // Remove extra whitespace
        $description = trim(preg_replace('/\s+/', ' ', $description));
        
        // Basic validation
        if (empty($description)) {
            return [
                'is_valid' => false,
                'message' => 'Description cannot be empty'
            ];
        }

        // Check length
        if (mb_strlen($description) > $max_length) {
            return [
                'is_valid' => false,
                'message' => sprintf('Description length exceeds maximum of %d characters', $max_length)
            ];
        }

        // Check for invalid characters
        if (preg_match('/[<>{}\\\\]/', $description)) {
            return [
                'is_valid' => false,
                'message' => 'Description contains invalid characters'
            ];
        }

        // Validate structure variables
        if (preg_match('/%[^%]+%/', $description)) {
            return [
                'is_valid' => false,
                'message' => 'Description contains unprocessed variables'
            ];
        }

        // HTML entity validation
        if ($description !== wp_strip_all_tags($description)) {
            return [
                'is_valid' => false,
                'message' => 'Description contains HTML tags'
            ];
        }

        return [
            'is_valid' => true,
            'message' => 'Description is valid',
            'sanitized_description' => $description
        ];
    }
}