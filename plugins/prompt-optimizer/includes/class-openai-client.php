<?php
/**
 * OpenAI Client Class
 *
 * @package PromptOptimizer
 */

class OpenAI_Client {
    private $api_key;
    private $api_url = 'https://api.openai.com/v1/chat/completions';
    private $cache_group = 'prompt_optimizer';
    private $cache_expiration = 3600; // 1 hour
    private $model;
    private $max_retries = 3;
    private $retry_delay = 1; // seconds
    private $rate_limit_window = 60; // 1 minute
    private $max_requests_per_window = 20;
    private $max_tokens = 500;
    private $max_prompt_length = 1000;
    private $usage_option_key = 'prompt_optimizer_api_usage';
    private $pricing = [
        'gpt-4' => [
            'input' => 0.03,    // $0.03 per 1K input tokens
            'output' => 0.06    // $0.06 per 1K output tokens
        ],
        'gpt-3.5-turbo' => [
            'input' => 0.0015,  // $0.0015 per 1K input tokens
            'output' => 0.002   // $0.002 per 1K output tokens
        ]
    ];

    /**
     * Constructor
     */
    public function __construct() {
        $this->api_key = get_option('prompt_optimizer_openai_key');
        $this->model = get_option('prompt_optimizer_ai_model', 'gpt-3.5-turbo');
        
        // Verify we have what we need
        if (!$this->api_key || !get_option('prompt_optimizer_enable_ai')) {
            throw new Exception(__('AI analysis is not properly configured.', 'prompt-optimizer'));
        }
    }

    /**
     * Create chat completion with retry logic
     *
     * @param array $params Request parameters
     * @return array|WP_Error Response data or error
     */
    public function chat_create($params) {
        // Validate input length
        if (strlen($params['messages'][1]['content']) > $this->max_prompt_length) {
            return new WP_Error(
                'prompt_too_long', 
                __('Prompt exceeds maximum length limit.', 'prompt-optimizer')
            );
        }

        // Check rate limiting
        if (!$this->check_rate_limit()) {
            return new WP_Error(
                'rate_limit_exceeded',
                __('Rate limit exceeded. Please try again later.', 'prompt-optimizer')
            );
        }

        // Generate cache key with user context
        $cache_key = $this->generate_cache_key($params);
        
        // Check cache first
        $cached_response = wp_cache_get($cache_key, $this->cache_group);
        if ($cached_response !== false) {
            return $cached_response;
        }

        // Set the model and add safety parameters
        $params = $this->prepare_api_params($params);

        // Implement retry logic with exponential backoff
        $attempts = 0;
        while ($attempts < $this->max_retries) {
            try {
                $response = $this->make_api_request($params);
                
                if (is_wp_error($response)) {
                    throw new Exception($response->get_error_message());
                }

                $body = json_decode(wp_remote_retrieve_body($response), true);
                $status = wp_remote_retrieve_response_code($response);

                if ($status === 429) {
                    $retry_after = wp_remote_retrieve_header($response, 'retry-after');
                    $sleep_duration = $this->calculate_backoff_duration($attempts, $retry_after);
                    sleep($sleep_duration);
                    $attempts++;
                    continue;
                }

                if ($status !== 200) {
                    throw new Exception(
                        isset($body['error']['message']) 
                            ? $body['error']['message'] 
                            : __('Unknown API error occurred.', 'prompt-optimizer')
                    );
                }

                if (isset($body['choices'][0]['message']['content'])) {
                    // Track usage before caching
                    if (isset($body['usage'])) {
                        $this->track_usage($body);
                    }
                    
                    $this->increment_rate_limit_counter();
                    wp_cache_set($cache_key, $body, $this->cache_group, $this->cache_expiration);
                    return $body;
                }

                throw new Exception(__('Invalid response format from API.', 'prompt-optimizer'));

            } catch (Exception $e) {
                error_log('Prompt Optimizer OpenAI Error: ' . $e->getMessage());
                
                if ($attempts >= $this->max_retries - 1) {
                    return new WP_Error('openai_error', $e->getMessage());
                }
                
                $sleep_duration = $this->calculate_backoff_duration($attempts);
                sleep($sleep_duration);
                $attempts++;
            }
        }

        return new WP_Error('openai_error', __('Maximum retry attempts reached.', 'prompt-optimizer'));
    }

    private function prepare_api_params($params) {
        return array_merge($params, [
            'model' => $this->model,
            'max_tokens' => $this->max_tokens,
            'user' => wp_get_current_user()->ID, // Add user context
            'temperature' => 0.3,
            'presence_penalty' => 0.0,
            'frequency_penalty' => 0.0,
        ]);
    }

    private function make_api_request($params) {
        return wp_remote_post($this->api_url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode($params),
            'timeout' => 30,
            'sslverify' => true,
        ]);
    }

    private function check_rate_limit() {
        $user_id = get_current_user_id();
        $rate_key = "prompt_optimizer_rate_limit_{$user_id}";
        $count = get_transient($rate_key);
        
        return $count === false || $count < $this->max_requests_per_window;
    }

    private function increment_rate_limit_counter() {
        $user_id = get_current_user_id();
        $rate_key = "prompt_optimizer_rate_limit_{$user_id}";
        $count = get_transient($rate_key);
        
        if ($count === false) {
            set_transient($rate_key, 1, $this->rate_limit_window);
        } else {
            set_transient($rate_key, $count + 1, $this->rate_limit_window);
        }
    }

    private function generate_cache_key($params) {
        $user_id = get_current_user_id();
        return md5($user_id . json_encode($params));
    }

    private function calculate_backoff_duration($attempt, $retry_after = null) {
        if ($retry_after) {
            return intval($retry_after);
        }
        return min(30, pow(2, $attempt) * $this->retry_delay);
    }

    /**
     * Analyze patterns in prompt
     *
     * @param string $prompt The prompt to analyze
     * @param array $patterns Patterns to look for
     * @return array Analysis results
     */
    public function analyze_patterns($prompt, $patterns) {
        $system_prompt = sprintf(
            __("You are an expert in analyzing prompt patterns. Analyze the following prompt and identify which of these patterns it uses: %s\n\nFor each pattern found, rate its implementation on a scale of 1-10.", 'prompt-optimizer'),
            implode(', ', array_keys($patterns))
        );

        try {
            $response = $this->chat_create([
                'messages' => [
                    ['role' => 'system', 'content' => $system_prompt],
                    ['role' => 'user', 'content' => $prompt]
                ],
                'temperature' => 0.3
            ]);

            if (is_wp_error($response)) {
                throw new Exception($response->get_error_message());
            }

            return $this->parse_pattern_response($response);
            
        } catch (Exception $e) {
            error_log('Prompt Optimizer Pattern Analysis Error: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * Parse pattern analysis response
     *
     * @param array $response OpenAI API response
     * @return array Parsed patterns
     */
    private function parse_pattern_response($response) {
        if (!isset($response['choices'][0]['message']['content'])) {
            return array();
        }

        $content = $response['choices'][0]['message']['content'];
        $patterns = array();

        foreach (explode("\n", $content) as $line) {
            if (preg_match('/^([^:]+):\s*(\d+)/', $line, $matches)) {
                $pattern = trim($matches[1]);
                $score = intval($matches[2]);
                if ($score >= 1 && $score <= 10) {
                    $patterns[$pattern] = $score;
                }
            }
        }

        return $patterns;
    }

    /**
     * Track API usage
     */
    private function track_usage($response) {
        if (!isset($response['usage'])) {
            return;
        }

        $usage = get_option($this->usage_option_key, [
            'monthly_usage' => []
        ]);

        $current_month = date('Y-m');
        if (!isset($usage['monthly_usage'][$current_month])) {
            $usage['monthly_usage'][$current_month] = [
                'total_tokens' => 0,
                'cost' => 0
            ];
        }

        // Update monthly totals
        $monthly = &$usage['monthly_usage'][$current_month];
        $monthly['total_tokens'] += intval($response['usage']['total_tokens']);

        // Calculate cost
        if (isset($this->pricing[$this->model])) {
            $input_cost = ($response['usage']['prompt_tokens'] / 1000) * $this->pricing[$this->model]['input'];
            $output_cost = ($response['usage']['completion_tokens'] / 1000) * $this->pricing[$this->model]['output'];
            $monthly['cost'] = floatval($monthly['cost']) + $input_cost + $output_cost;
        }

        // Ensure we're saving numeric values
        $monthly['total_tokens'] = intval($monthly['total_tokens']);
        $monthly['cost'] = round(floatval($monthly['cost']), 4);

        update_option($this->usage_option_key, $usage);
    }

    /**
     * Get simplified API usage statistics
     */
    public function get_usage_stats() {
        $usage = get_option($this->usage_option_key, []);
        $current_month = date('Y-m');
        $last_month = date('Y-m', strtotime('-1 month'));
        
        return [
            'current_month' => isset($usage['monthly_usage'][$current_month]) 
                ? $usage['monthly_usage'][$current_month] 
                : ['total_tokens' => 0, 'cost' => 0],
            'last_month' => isset($usage['monthly_usage'][$last_month])
                ? $usage['monthly_usage'][$last_month]
                : ['total_tokens' => 0, 'cost' => 0]
        ];
    }

    /**
     * Reset usage statistics
     */
    public function reset_usage_stats() {
        delete_option($this->usage_option_key);
    }
} 