<?php
/**
 * Claude API Handler
 *
 * @package WPClaudeAssistant
 */

namespace WPClaudeAssistant\Api;

use WPClaudeAssistant\Vendor\Parsedown;
use WPClaudeAssistant\Admin\Rules;
use WPClaudeAssistant\Admin\Stats;

/**
 * Claude API class
 */
class Claude {

    /**
     * API Base URL
     */
    const API_BASE_URL = 'https://api.anthropic.com/v1';

    /**
     * API Model
     */
    const API_MODEL = 'claude-3-sonnet-20240229';

    /**
     * API Key
     *
     * @var string
     */
    private $api_key;

    private $parsedown;

    /**
     * Constructor
     */
    public function __construct() {
        $options = get_option( 'wp_claude_assistant_options' );
        $this->api_key = $options['api_key'] ?? '';

        // Initialize Parsedown
        require_once WP_CLAUDE_ASSISTANT_PATH . 'includes/Vendor/Parsedown.php';
        $this->parsedown = new Parsedown();
        
        // Only set safe mode if method exists
        if (method_exists($this->parsedown, 'setSafeMode')) {
            $this->parsedown->setSafeMode(true);
        }
        
        // Only set breaks if method exists
        if (method_exists($this->parsedown, 'setBreaksEnabled')) {
            $this->parsedown->setBreaksEnabled(true);
        }
    }

    /**
     * Send message to Claude API
     *
     * @param string $message User message.
     * @param array  $context Previous conversation context.
     * @return array|WP_Error Response data or error.
     */
    public function send_message( $message, $context = array() ) {
        if ( empty( $this->api_key ) ) {
            return new \WP_Error( 'no_api_key', __( 'Claude API key is not configured', 'wp-claude-assistant' ) );
        }

        $headers = array(
            'anthropic-version' => '2023-06-01',
            'x-api-key'        => $this->api_key,
            'content-type'     => 'application/json',
        );

        $body = array_merge(
            array(
                'model'       => self::API_MODEL,
                'max_tokens'  => 4096,
                'temperature' => 0.7,
            ),
            $this->prepare_messages( $message, $context )
        );

        $response = wp_remote_post(
            self::API_BASE_URL . '/messages',
            array(
                'headers' => $headers,
                'body'    => wp_json_encode( $body ),
                'timeout' => 30,
            )
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( ! $data || isset( $data['error'] ) ) {
            return new \WP_Error(
                'api_error',
                isset( $data['error']['message'] ) ? $data['error']['message'] : __( 'Unknown API error', 'wp-claude-assistant' )
            );
        }

        // Extract the message content from the response
        if ( isset( $data['content'] ) && isset( $data['content'][0] ) && isset( $data['content'][0]['text'] ) ) {
            $response_content = $data['content'][0]['text'];
            
            // Format the response
            $formatted_content = $this->format_response($response_content);
            
            // Get token usage from response
            $input_tokens = isset($data['usage']['input_tokens']) ? intval($data['usage']['input_tokens']) : 0;
            $output_tokens = isset($data['usage']['output_tokens']) ? intval($data['usage']['output_tokens']) : 0;
            $total_tokens = $input_tokens + $output_tokens;

            return array(
                'content' => $formatted_content,
                'usage' => array(
                    'total_tokens' => $total_tokens,
                    'input_tokens' => $input_tokens,
                    'output_tokens' => $output_tokens
                ),
            );
        }

        return new \WP_Error(
            'invalid_response',
            __( 'Invalid response format from API', 'wp-claude-assistant' )
        );
    }

    /**
     * Prepare messages for API request
     *
     * @param string $message Current message.
     * @param array  $context Previous conversation context.
     * @return array
     */
    private function prepare_messages( $message, $context = array() ) {
        $messages = array();
        
        // Add file content if present
        if (!empty($_FILES['file'])) {
            $file_content = $this->handle_file_upload($_FILES['file']);
            if (!is_wp_error($file_content)) {
                if (is_array($file_content) && isset($file_content['type']) && $file_content['type'] === 'image') {
                    // For images, add as content array
                    $messages[] = array(
                        'role' => 'user',
                        'content' => array(
                            array(
                                'type' => 'image',
                                'source' => $file_content['source']
                            ),
                            array(
                                'type' => 'text',
                                'text' => $message
                            )
                        )
                    );
                } else {
                    // For text files, prepend content to message
                    $messages[] = array(
                        'role' => 'user',
                        'content' => "File content:\n```\n" . $file_content . "\n```\n\n" . $message
                    );
                }
            }
        } else {
            // Regular text message
            $messages[] = array(
                'role' => 'user',
                'content' => $message
            );
        }

        return array(
            'messages' => $messages,
            'system' => $this->get_system_prompt()
        );
    }

    /**
     * Get system prompt
     *
     * @return string
     */
    private function get_system_prompt() {
        return Rules::get_system_prompt();
    }

    /**
     * Check if API key is configured
     *
     * @return boolean
     */
    public function is_configured() {
        return ! empty( $this->api_key );
    }

    /**
     * Validate API key
     *
     * @param string $api_key API key to validate.
     * @return boolean|\WP_Error
     */
    public function validate_api_key( $api_key ) {
        $headers = array(
            'anthropic-version' => '2023-06-01',
            'x-api-key'        => $api_key,
            'content-type'     => 'application/json',
        );

        $body = array(
            'model'     => self::API_MODEL,
            'messages'  => array(
                array(
                    'role'    => 'user',
                    'content' => 'Test message',
                ),
            ),
            'max_tokens' => 1,
        );

        $response = wp_remote_post(
            self::API_BASE_URL . '/messages',
            array(
                'headers' => $headers,
                'body'    => wp_json_encode( $body ),
                'timeout' => 10,
            )
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $response_code = wp_remote_retrieve_response_code( $response );
        if ( $response_code !== 200 ) {
            $body = wp_remote_retrieve_body( $response );
            $data = json_decode( $body, true );
            return new \WP_Error(
                'api_error',
                isset( $data['error']['message'] ) ? $data['error']['message'] : __( 'Invalid API key', 'wp-claude-assistant' )
            );
        }

        return true;
    }

    /**
     * Format API response content
     * 
     * @param string $content Raw response content
     * @return string Formatted HTML content
     */
    private function format_response($content) {
        // Pre-process the content
        $content = $this->pre_process_markdown($content);
        
        // Basic XSS prevention
        $content = wp_kses_post($content);
        
        // Convert Markdown to HTML
        $formatted = $this->parsedown->text($content);
        
        // Additional WordPress-specific formatting
        $formatted = $this->post_process_html($formatted);
        
        return $formatted;
    }

    /**
     * Pre-process markdown content
     */
    private function pre_process_markdown($content) {
        // Ensure proper line breaks for lists
        $content = preg_replace('/^([*-])\s/m', "\n$1 ", $content);
        
        // Ensure proper line breaks for headings
        $content = preg_replace('/^(#{1,6})\s/m', "\n$1 ", $content);
        
        return $content;
    }

    /**
     * Post-process HTML content
     */
    private function post_process_html($html) {
        // Add WordPress code syntax highlighting classes
        $html = preg_replace(
            '/<pre><code class="language-([^"]+)">/',
            '<pre class="wp-block-code"><code class="language-$1">',
            $html
        );

        // Add general styling classes
        $html = str_replace(
            ['<ul>', '<ol>', '<h2>', '<h3>', '<h4>'],
            [
                '<ul class="wp-claude-list">',
                '<ol class="wp-claude-list">',
                '<h2 class="wp-claude-heading">',
                '<h3 class="wp-claude-heading">',
                '<h4 class="wp-claude-heading">'
            ],
            $html
        );

        return $html;
    }

    private function handle_file_upload($file) {
        // Get actual MIME type from file
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        // Get file extension
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        // Define allowed file types with their possible MIME types
        $allowed_types = array(
            // Text and code files
            'txt'  => array('text/plain'),
            'md'   => array('text/plain', 'text/markdown'),
            'csv'  => array('text/csv', 'text/plain'),
            'json' => array('application/json', 'text/plain'),
            'yaml' => array('text/yaml', 'text/plain', 'application/x-yaml'),
            'yml'  => array('text/yaml', 'text/plain', 'application/x-yaml'),
            'xml'  => array('text/xml', 'application/xml'),
            'html' => array('text/html'),
            'css'  => array('text/css', 'text/plain'),
            'js'   => array('text/javascript', 'application/javascript', 'text/plain'),
            'php'  => array('text/x-php', 'application/x-httpd-php', 'text/plain'),
            'sql'  => array('text/plain', 'application/sql'),
            
            // Images
            'jpg'  => array('image/jpeg'),
            'jpeg' => array('image/jpeg'),
            'png'  => array('image/png', 'image/x-png'),
            'gif'  => array('image/gif'),
            'webp' => array('image/webp'),
            'svg'  => array('image/svg+xml'),
        );

        // Check if extension is allowed
        if (!isset($allowed_types[$ext])) {
            error_log("WP Claude Assistant: Invalid file extension: " . $ext);
            return new \WP_Error(
                'invalid_file_type',
                __('Invalid file type. Please upload a supported file.', 'wp-claude-assistant')
            );
        }

        // Check if MIME type matches allowed types for this extension
        if (!in_array($mime_type, $allowed_types[$ext])) {
            error_log("WP Claude Assistant: MIME type mismatch: " . $mime_type . " for extension: " . $ext);
            // For text files, allow text/plain regardless of extension
            if ($mime_type === 'text/plain' && in_array($ext, ['txt', 'md', 'csv', 'json', 'yaml', 'yml', 'css', 'js', 'php', 'sql'])) {
                // Continue processing
            } else {
                return new \WP_Error(
                    'invalid_file_type',
                    __('Invalid file type. Please upload a supported file.', 'wp-claude-assistant')
                );
            }
        }

        // Handle image files differently
        if (strpos($mime_type, 'image/') === 0) {
            return $this->handle_image_upload($file);
        }

        // Read file content
        $content = file_get_contents($file['tmp_name']);
        if ($content === false) {
            return new \WP_Error('file_read_error', __('Could not read file', 'wp-claude-assistant'));
        }

        return $content;
    }

    /**
     * Handle image file upload
     */
    private function handle_image_upload($file) {
        // Get image info
        $image_info = getimagesize($file['tmp_name']);
        if ($image_info === false) {
            return new \WP_Error('invalid_image', __('Invalid image file', 'wp-claude-assistant'));
        }

        // Convert image to base64 for API
        $image_data = file_get_contents($file['tmp_name']);
        if ($image_data === false) {
            return new \WP_Error('file_read_error', __('Could not read image file', 'wp-claude-assistant'));
        }

        $base64_image = base64_encode($image_data);
        $mime_type = $image_info['mime'];

        // Format for Claude API
        return array(
            'type' => 'image',
            'source' => array(
                'type' => 'base64',
                'media_type' => $mime_type,
                'data' => $base64_image
            )
        );
    }
} 