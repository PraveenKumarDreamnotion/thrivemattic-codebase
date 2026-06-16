<?php
namespace WPClaudeAssistant\Admin;

class Rules {
    const RULES_OPTION = 'wp_claude_assistant_rules';
    const PROMPT_LOG_OPTION = 'wp_claude_assistant_prompt_log';

    /**
     * Get all prompt rules
     *
     * @return array
     */
    public static function get_rules() {
        return get_option( self::RULES_OPTION, array(
            'system_prompt' => '',
            'context_rules' => array(),
            'filters' => array(),
        ) );
    }

    /**
     * Get system prompt with applied rules
     *
     * @return string
     */
    public static function get_system_prompt() {
        $rules = self::get_rules();
        $base_prompt = 'You are a WordPress development assistant powered by Claude AI. ' .
                      'You help developers with WordPress-related questions, coding problems, and best practices. ' .
                      'You are knowledgeable about WordPress core, themes, plugins, and the WordPress Coding Standards.';

        if ( ! empty( $rules['system_prompt'] ) ) {
            $base_prompt .= "\n\n" . $rules['system_prompt'];
        }

        return $base_prompt;
    }

    /**
     * Validate prompt rules
     *
     * @param array $rules Rules to validate.
     * @return array Validated and sanitized rules.
     */
    public static function validate_rules($rules) {
        $sanitized = array(
            'system_prompt' => '',
            'context_rules' => array(),
            'filters' => array(),
        );
        
        if (isset($rules['system_prompt'])) {
            $prompt = trim(wp_strip_all_tags($rules['system_prompt']));
            
            // Basic validation
            if (strlen($prompt) > 1000) {
                $prompt = substr($prompt, 0, 1000);
            }

            // Remove potentially harmful content
            $forbidden = array('<?php', '<?=', '<!--', '<script');
            foreach ($forbidden as $term) {
                $prompt = str_ireplace($term, '', $prompt);
            }

            $sanitized['system_prompt'] = $prompt;
        }

        return $sanitized;
    }

    /**
     * Save rules and log changes
     *
     * @param array $rules New rules to save.
     * @return array Sanitized rules
     */
    public static function save_rules($rules) {
        $sanitized = array(
            'system_prompt' => '',
            'context_rules' => array(),
            'filters' => array(),
        );
        
        if (isset($rules['system_prompt'])) {
            $prompt = trim(wp_strip_all_tags($rules['system_prompt']));
            
            // Basic validation
            if (strlen($prompt) > 1000) {
                $prompt = substr($prompt, 0, 1000);
            }

            // Remove potentially harmful content
            $forbidden = array('<?php', '<?=', '<!--', '<script');
            foreach ($forbidden as $term) {
                $prompt = str_ireplace($term, '', $prompt);
            }

            $sanitized['system_prompt'] = $prompt;
        }

        return $sanitized;
    }

    /**
     * Log prompt changes
     *
     * @param string $old_prompt Previous prompt.
     * @param string $new_prompt New prompt.
     */
    public static function log_prompt_change($old_prompt, $new_prompt) {
        if ($old_prompt === $new_prompt) {
            return;
        }

        $logs = get_option(self::PROMPT_LOG_OPTION, array());
        
        $logs[] = array(
            'time' => time(),
            'user_id' => get_current_user_id(),
            'old_prompt' => $old_prompt,
            'new_prompt' => $new_prompt,
        );

        // Keep only last 100 changes
        $logs = array_slice($logs, -100);
        
        update_option(self::PROMPT_LOG_OPTION, $logs);
        
        Stats::log_activity('prompt_changed', sprintf(
            'System prompt updated by user %d',
            get_current_user_id()
        ));
    }

    /**
     * Validate prompt response
     *
     * @param string $response API response content
     * @param string $system_prompt System prompt used
     * @return bool
     */
    public static function validate_response($response, $system_prompt) {
        // Basic validation - check if response acknowledges WordPress context
        $wp_indicators = array(
            'WordPress',
            'plugin',
            'theme',
            'function',
            'hook',
            'action',
            'filter',
            'wp_',
            'admin',
            'post',
            'page',
        );

        $response_lower = strtolower($response);
        $found_indicators = 0;

        foreach ($wp_indicators as $indicator) {
            if (stripos($response, $indicator) !== false) {
                $found_indicators++;
            }
        }

        // Response should contain at least 2 WordPress-related terms
        return $found_indicators >= 2;
    }
} 