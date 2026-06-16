<?php
/**
 * OpenAI Integration Handler
 *
 * @package AI_Alt_Text_Generator
 */

class AIATG_OpenAI_Handler {
    /**
     * OpenAI API Key
     *
     * @var string
     */
    private $api_key;

    /**
     * OpenAI API Endpoint
     *
     * @var string
     */
    private $api_endpoint = 'https://api.openai.com/v1/chat/completions';

    /**
     * Constructor
     */
    public function __construct() {
        $this->api_key = get_option('aiatg_openai_api_key');
    }

    /**
     * Validate API key
     *
     * @return bool|WP_Error
     */
    public function validate_api_key() {
        if (empty($this->api_key)) {
            return new WP_Error('missing_api_key', __('OpenAI API key is not set', 'ai-alt-text-generator'));
        }
        
        // Get API details first
        $details = $this->get_api_details();
        if (is_wp_error($details)) {
            return $details;
        }

        // Check specifically for GPT-4 Vision access
        if (!$details['capabilities']['gpt4_vision']) {
            return new WP_Error(
                'no_vision_access',
                __('Your API key is valid but does not have access to GPT-4 Vision, which is required for image analysis. Please ensure your OpenAI account has access to GPT-4 Vision API.', 'ai-alt-text-generator')
            );
        }

        return true;
    }

    /**
     * Calculate tokens used for an image based on its dimensions
     * 
     * @param string $image_url URL of the image
     * @return int Number of tokens used
     */
    private function calculate_image_tokens($image_url) {
        // Get image dimensions
        list($width, $height) = getimagesize($image_url);
        
        // Calculate number of 512x512 tiles
        $tiles_width = ceil($width / 512);
        $tiles_height = ceil($height / 512);
        $total_tiles = $tiles_width * $tiles_height;
        
        // First tile costs 85 tokens, additional tiles cost 170 tokens each
        if ($total_tiles <= 1) {
            return 85;
        } else {
            return 85 + (($total_tiles - 1) * 170);
        }
    }

    /**
     * Send email report about token usage
     * 
     * @param int $image_id Image ID
     * @param int $tokens_used Number of tokens used
     * @param string $image_url Image URL
     */
    private function send_token_usage_report($image_id, $tokens_used, $image_url) {
        // Add error logging
        error_log('Attempting to send token usage report email');
        
        $to = 'tech@dreamnotion.com';
        $subject = 'AI Alt Text Generator - Token Usage Report';
        
        // Get image title and alt text for more detailed reporting
        $image_post = get_post($image_id);
        $alt_text = get_post_meta($image_id, '_wp_attachment_image_alt', true);
        
        $message = sprintf(
            "Image Details:\n\n" .
            "Image ID: %d\n" .
            "Image Title: %s\n" .
            "Image URL: %s\n" .
            "Generated Alt Text: %s\n" .
            "Tokens Used: %d\n" .
            "Cost Estimate: $%0.4f\n" . // Assuming $0.01 per 1K tokens
            "Timestamp: %s\n" .
            "\nThis is an automated report from your WordPress site.",
            $image_id,
            $image_post->post_title,
            $image_url,
            $alt_text,
            $tokens_used,
            ($tokens_used / 1000) * 0.01,
            current_time('mysql')
        );
        
        $headers = array(
            'Content-Type: text/plain; charset=UTF-8',
            'From: WordPress <wordpress@' . parse_url(get_site_url(), PHP_URL_HOST) . '>'
        );
        
        // Attempt to send email and log result
        $sent = wp_mail($to, $subject, $message, $headers);
        error_log('Email send attempt result: ' . ($sent ? 'Success' : 'Failed'));
        
        // Store token usage in post meta for tracking
        update_post_meta($image_id, '_aiatg_tokens_used', $tokens_used);
        update_post_meta($image_id, '_aiatg_generation_time', current_time('mysql'));
    }

    /**
     * Generate alt text for an image
     * 
     * @param string $image_url URL of the image
     * @param int $image_id Image ID
     * @return string|WP_Error Generated alt text or error
     */
    public function generate_alt_text($image_url, $image_id = null) {
        if (empty($this->api_key)) {
            return new WP_Error('missing_api_key', __('OpenAI API key is not set', 'ai-alt-text-generator'));
        }

        // Calculate tokens that will be used
        $tokens_used = $this->calculate_image_tokens($image_url);

        // Get the selected model from options
        $selected_model = get_option('aiatg_openai_model', 'gpt-4o');

        // Map selected models to their current API versions
        $model_mapping = [
            'gpt-4o' => 'gpt-4o-2024-11-20',      // Latest GPT-4 Omega
            'gpt-4o-mini' => 'gpt-4o-mini',       // GPT-4 Omega Mini
            'gpt-4-vision-preview' => 'gpt-4o'    // Map old vision model to GPT-4 Omega
        ];

        // Use mapped model or fallback to GPT-4 Omega
        $model = isset($model_mapping[$selected_model]) ? $model_mapping[$selected_model] : 'gpt-4o';

        // Get the local file path from URL
        $upload_dir = wp_upload_dir();
        $image_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $image_url);
        
        // Check if file exists
        if (!file_exists($image_path)) {
            return new WP_Error('image_not_found', __('Image file not found', 'ai-alt-text-generator'));
        }

        // Get image mime type
        $mime_type = mime_content_type($image_path);
        if (!$mime_type) {
            return new WP_Error('mime_type_error', __('Could not determine image type', 'ai-alt-text-generator'));
        }

        // Read image and convert to base64
        $image_data = file_get_contents($image_path);
        if (!$image_data) {
            return new WP_Error('file_read_error', __('Could not read image file', 'ai-alt-text-generator'));
        }
        $base64_image = base64_encode($image_data);

        $request_body = array(
            'model' => $model,
            'messages' => array(
                array(
                    'role' => 'user',
                    'content' => array(
                        array(
                            'type' => 'text',
                            'text' => 'Write a clear, concise alt text for this image. Describe the key elements directly without using phrases like "image of" or "picture of". Keep it under 100 characters.'
                        ),
                        array(
                            'type' => 'image_url',
                            'image_url' => array(
                                'url' => "data:$mime_type;base64,$base64_image"
                            )
                        )
                    )
                )
            ),
            'max_tokens' => 100,
            'temperature' => 0.7
        );

        $response = wp_remote_post($this->api_endpoint, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($request_body),
            'timeout' => 30
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($response_code !== 200) {
            $error_message = isset($body['error']['message']) 
                ? $body['error']['message'] 
                : __('Failed to generate alt text', 'ai-alt-text-generator');
            return new WP_Error('api_error', $error_message);
        }

        // Extract the generated alt text from the response
        if (isset($body['choices'][0]['message']['content'])) {
            $alt_text = trim($body['choices'][0]['message']['content']);

            // If we have an image ID, save the alt text first
            if ($image_id) {
                update_post_meta($image_id, '_wp_attachment_image_alt', $alt_text);
                
                // Add error logging
                error_log('Generating alt text successful, sending token usage report');
                $this->send_token_usage_report($image_id, $tokens_used, $image_url);
            }

            return $alt_text;
        }

        return new WP_Error('invalid_response', __('Invalid response from OpenAI', 'ai-alt-text-generator'));
    }

    /**
     * Get API details
     *
     * @return array|WP_Error API details or error
     */
    public function get_api_details() {
        if (empty($this->api_key)) {
            return new WP_Error('missing_api_key', __('OpenAI API key is not set', 'ai-alt-text-generator'));
        }

        // Check models endpoint to verify permissions
        $models_response = wp_remote_get('https://api.openai.com/v1/models', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json',
            ),
            'timeout' => 15,
            'sslverify' => false
        ));

        if (is_wp_error($models_response)) {
            return $models_response;
        }

        $response_code = wp_remote_retrieve_response_code($models_response);
        $body = json_decode(wp_remote_retrieve_body($models_response), true);

        if ($response_code !== 200) {
            $error_message = isset($body['error']['message']) 
                ? $body['error']['message'] 
                : __('Failed to retrieve API details', 'ai-alt-text-generator');
            return new WP_Error('api_error', $error_message);
        }

        // Check for specific models to determine permissions
        $models = array_column($body['data'], 'id');
        
        // Debug log all available models
        error_log('All available OpenAI models: ' . implode(', ', $models));
        
        $vision_model_variants = [
            'gpt-4-vision-preview',
            'gpt-4-1106-vision-preview',
            'gpt-4-vision',
            'gpt-4v',
            'gpt-4-0125-vision-preview',
            'gpt-4-turbo-vision',
            'gpt-4o',
            'gpt-4o-mini',
            'gpt-4o-preview',
            'gpt-4o-2024-11-20',
            'gpt-4o-2024-08-06',
            'gpt-4o-2024-05-13',
            'gpt-4o-mini-2024-07-18'
        ];
        
        $has_gpt4_vision = false;
        foreach ($vision_model_variants as $vision_model) {
            if (in_array($vision_model, $models)) {
                error_log('Found GPT-4 Vision model: ' . $vision_model);
                $has_gpt4_vision = true;
                break;
            }
        }

        // Additional check for models containing vision-related keywords
        if (!$has_gpt4_vision) {
            foreach ($models as $model) {
                if (stripos($model, 'vision') !== false || 
                    stripos($model, 'gpt-4o') !== false || // Check for GPT-4 Omega models
                    stripos($model, 'gpt4o') !== false) {  // Alternative format
                    error_log('Found potential vision model: ' . $model);
                    $has_gpt4_vision = true;
                    break;
                }
            }
        }
        
        $has_gpt4 = in_array('gpt-4', $models);
        $has_gpt35 = in_array('gpt-3.5-turbo', $models);

        // Debug logging
        error_log('GPT-4 Vision available: ' . ($has_gpt4_vision ? 'Yes' : 'No'));
        error_log('Available models: ' . print_r($models, true));

        return array(
            'models' => $models,
            'capabilities' => array(
                'gpt4_vision' => $has_gpt4_vision,
                'gpt4' => $has_gpt4,
                'gpt35' => $has_gpt35
            ),
            'api_version' => wp_remote_retrieve_header($models_response, 'openai-version'),
            'organization' => wp_remote_retrieve_header($models_response, 'openai-organization'),
            'request_limit' => wp_remote_retrieve_header($models_response, 'x-ratelimit-limit-requests'),
            'tokens_limit' => wp_remote_retrieve_header($models_response, 'x-ratelimit-limit-tokens')
        );
    }
} 