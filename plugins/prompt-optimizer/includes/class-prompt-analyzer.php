<?php
/**
 * Prompt Analyzer Class
 *
 * @package PromptOptimizer
 */

class Prompt_Analyzer {
    private $openai_client;
    private $use_ai;
    
    public function __construct() {
        if (get_option('prompt_optimizer_enable_ai')) {
            try {
                require_once PROMPT_OPTIMIZER_PLUGIN_DIR . 'includes/class-openai-client.php';
                $this->openai_client = new OpenAI_Client();
                $this->use_ai = true;
            } catch (Exception $e) {
                error_log('Prompt Optimizer AI Init Error: ' . $e->getMessage());
                $this->use_ai = false;
            }
        } else {
            $this->use_ai = false;
        }
    }

    /**
     * Get AI analysis for a prompt
     */
    private function get_ai_analysis($prompt, $category) {
        if (!$this->use_ai) {
            return false;
        }

        $system_prompts = [
            'clarity' => "You are an expert in analyzing prompt clarity. Identify only the issues and improvements needed for this prompt's clarity. Focus on ambiguity, imprecise language, and unclear instructions. Rate on scale 1-10. Format: 'Score: X/10\n- [improvement needed 1]\n- [improvement needed 2]'. Only list improvements if score is below 10.",
            
            'specificity' => "You are an expert in analyzing prompt specificity. Identify only what details, precision, or completeness is missing from this prompt. Rate on scale 1-10. Format: 'Score: X/10\n- [missing detail 1]\n- [missing detail 2]'. Only list missing elements if score is below 10.",
            
            'context' => "You are an expert in analyzing prompt context. Identify only what contextual information, background, or purpose clarity is missing. Rate on scale 1-10. Format: 'Score: X/10\n- [missing context 1]\n- [missing context 2]'. Only list missing context if score is below 10.",
            
            'structure' => "You are an expert in analyzing prompt structure. Identify only the structural improvements needed for better organization and readability. Rate on scale 1-10. Format: 'Score: X/10\n- [structural improvement 1]\n- [structural improvement 2]'. Only list improvements if score is below 10."
        ];

        if (!isset($system_prompts[$category])) {
            return false;
        }

        try {
            $response = $this->openai_client->chat_create([
                'messages' => [
                    ['role' => 'system', 'content' => $system_prompts[$category]],
                    ['role' => 'user', 'content' => $prompt]
                ],
                'temperature' => 0.3
            ]);

            if (is_wp_error($response)) {
                throw new Exception($response->get_error_message());
            }

            return $this->parse_category_response($response);
        } catch (Exception $e) {
            error_log('Prompt Optimizer AI Analysis Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Parse category-specific AI response
     */
    private function parse_category_response($response) {
        if (!isset($response['choices'][0]['message']['content'])) {
            return false;
        }

        $content = $response['choices'][0]['message']['content'];
        $score = 5; // Default score
        $feedback = [];

        // Extract score
        if (preg_match('/Score:\s*(\d+)\/10/', $content, $matches)) {
            $score = intval($matches[1]);
        }

        // Extract feedback points
        foreach (explode("\n", $content) as $line) {
            if (strpos($line, '- ') === 0) {
                $feedback[] = trim(substr($line, 2));
            }
        }

        return [
            'score' => $score,
            'feedback' => $feedback
        ];
    }

    /**
     * Analyze a specific category with AI and fallback
     */
    private function analyze_category($prompt, $category) {
        // Try AI analysis first
        $ai_result = $this->get_ai_analysis($prompt, $category);
        
        // Get rule-based analysis
        $method = "rule_based_{$category}_score";
        $rule_result = $this->$method($prompt);
        
        if ($ai_result) {
            // Combine AI and rule-based results
            return [
                'score' => round(($ai_result['score'] + $rule_result['score']) / 2),
                'feedback' => array_unique(array_merge($ai_result['feedback'], $rule_result['feedback']))
            ];
        }
        
        // Fallback to rule-based only
        return $rule_result;
    }

    /**
     * Public analysis methods
     */
    public function analyze_clarity($prompt) {
        return $this->analyze_category($prompt, 'clarity');
    }

    public function analyze_specificity($prompt) {
        return $this->analyze_category($prompt, 'specificity');
    }

    public function analyze_context($prompt) {
        return $this->analyze_category($prompt, 'context');
    }

    public function analyze_structure($prompt) {
        return $this->analyze_category($prompt, 'structure');
    }

    /**
     * Analyze length and complexity
     *
     * @param string $prompt The prompt to analyze
     * @return array Analysis results
     */
    public function analyze_length($prompt) {
        $score = 10;
        $feedback = array();
        
        $word_count = str_word_count($prompt);
        
        if ($word_count > 100) {
            $score -= 3;
            $feedback[] = __('Your prompt might be too long. Consider breaking it into smaller, focused prompts.', 'prompt-optimizer');
        } elseif ($word_count < 3) {
            $score -= 4;
            $feedback[] = __('Your prompt is too short. Add more details for better results.', 'prompt-optimizer');
        }

        return array(
            'score' => max(1, min(10, $score)),
            'feedback' => $feedback
        );
    }

    /**
     * Rule-based clarity analysis
     */
    private function rule_based_clarity_score($prompt) {
        $score = 0;
        $feedback = array();
        
        // Base points for having content (1 point)
        if (strlen(trim($prompt)) > 0) {
            $score += 1;
        } else {
            $feedback[] = __('Add content to your prompt', 'prompt-optimizer');
        }
        
        // Clear language points (4 points)
        $ambiguous_words = array(
            'maybe', 'somewhat', 'kind of', 'sort of', 'etc', 'and so on',
            'probably', 'possibly', 'might', 'could be', 'whatever'
        );
        
        $ambiguous_count = 0;
        foreach ($ambiguous_words as $word) {
            if (stripos($prompt, $word) !== false) {
                $ambiguous_count++;
                $feedback[] = sprintf(__('Replace "%s" with specific terms', 'prompt-optimizer'), $word);
            }
        }
        
        if ($ambiguous_count === 0) {
            $score += 4;
        } elseif ($ambiguous_count === 1) {
            $score += 1;
        }

        // Proper punctuation (2 points)
        if (!preg_match('/[.!?]$/', trim($prompt))) {
            $feedback[] = __('Add ending punctuation', 'prompt-optimizer');
        } else {
            $score += 2;
        }

        // Concise structure (3 points)
        $sentences = preg_split('/[.!?]+/', $prompt);
        if (count($sentences) > 3) {
            $feedback[] = __('Break into shorter prompts', 'prompt-optimizer');
        } else {
            $score += 3;
        }

        return array(
            'score' => min(10, $score),
            'feedback' => array_unique($feedback)
        );
    }

    /**
     * Rule-based specificity analysis
     */
    private function rule_based_specificity_score($prompt) {
        $score = 0;
        $feedback = array();
        
        // Word count points (2 points)
        $word_count = str_word_count($prompt);
        if ($word_count < 5) {
            $feedback[] = __('Add more details', 'prompt-optimizer');
        } elseif ($word_count >= 10) {
            $score += 2;
        } else {
            $score += 1;
        }

        // Specific details (4 points)
        $detail_indicators = array(
            'specifically' => 2,
            'exactly' => 2,
            'precisely' => 2,
            'in detail' => 2,
            'step by step' => 2,
            'using' => 1,
            'with' => 1,
            'including' => 1
        );
        
        $detail_score = 0;
        foreach ($detail_indicators as $indicator => $points) {
            if (stripos($prompt, $indicator) !== false) {
                $detail_score += $points;
            }
        }
        
        if ($detail_score === 0) {
            $feedback[] = __('Add specific instructions or requirements', 'prompt-optimizer');
        }
        $score += min(4, $detail_score);

        // Numerical specificity (2 points)
        if (!preg_match('/\d+/', $prompt)) {
            $feedback[] = __('Include relevant numbers or quantities', 'prompt-optimizer');
        } else {
            $score += 2;
        }

        // Technical terms (2 points)
        $technical_terms = 0;
        if (preg_match('/\b[A-Z][A-Za-z0-9\-_]+\b/', $prompt)) {
            $technical_terms++;
        }
        if (preg_match('/\b[a-z]+[A-Z][A-Za-z0-9\-_]+\b/', $prompt)) {
            $technical_terms++;
        }
        
        if ($technical_terms === 0) {
            $feedback[] = __('Use technical terms where appropriate', 'prompt-optimizer');
        } else {
            $score += min(2, $technical_terms);
        }

        return array(
            'score' => min(10, $score),
            'feedback' => array_unique($feedback)
        );
    }

    /**
     * Rule-based context analysis
     */
    private function rule_based_context_score($prompt) {
        $score = 0;
        $feedback = array();
        
        // Check for context markers (4 points)
        $context_markers = array(
            'because', 'since', 'as', 'given that', 'considering',
            'for', 'to', 'in order to', 'so that', 'purpose'
        );
        
        $has_context = false;
        foreach ($context_markers as $marker) {
            if (stripos($prompt, $marker) !== false) {
                $has_context = true;
                break;
            }
        }

        if (!$has_context) {
            $feedback[] = __('State the purpose or context', 'prompt-optimizer');
        } else {
            $score += 4;
        }

        // Check for background information (4 points)
        if (str_word_count($prompt) < 15) {
            $feedback[] = __('Add background information', 'prompt-optimizer');
        } else {
            $score += 4;
        }

        // Check for specific audience or use case (2 points)
        if (!preg_match('/\b(for|to)\s+[a-z]+(?:\s+[a-z]+)?\b/i', $prompt)) {
            $feedback[] = __('Specify target audience or use case', 'prompt-optimizer');
        } else {
            $score += 2;
        }

        return array(
            'score' => max(0, $score),
            'feedback' => array_unique($feedback)
        );
    }

    /**
     * Rule-based structure analysis
     */
    private function rule_based_structure_score($prompt) {
        $score = 0;
        $feedback = array();
        
        // Check for clear sections/paragraphs (3 points)
        $paragraphs = array_filter(explode("\n\n", $prompt));
        if (count($paragraphs) < 2 && strlen($prompt) > 200) {
            $feedback[] = __('Break into clear sections', 'prompt-optimizer');
        } else {
            $score += 3;
        }

        // Check for formatting elements (4 points)
        $formatting_elements = array(
            'bullet points' => '/[\-\*]\s/',
            'numbering' => '/\d+\.\s/',
            'sections' => '/#{1,3}\s/'
        );
        
        $has_formatting = false;
        foreach ($formatting_elements as $element => $pattern) {
            if (preg_match($pattern, $prompt)) {
                $has_formatting = true;
                break;
            }
        }
        
        if (!$has_formatting && strlen($prompt) > 150) {
            $feedback[] = __('Use bullet points or numbered lists', 'prompt-optimizer');
        } else {
            $score += 4;
        }

        // Check line length (3 points)
        $lines = explode("\n", $prompt);
        $long_lines = 0;
        foreach ($lines as $line) {
            if (strlen($line) > 100) {
                $long_lines++;
            }
        }
        
        if ($long_lines > 0) {
            $feedback[] = __('Break long lines into shorter segments', 'prompt-optimizer');
        } else {
            $score += 3;
        }

        return array(
            'score' => max(0, $score),
            'feedback' => array_unique($feedback)
        );
    }
} 