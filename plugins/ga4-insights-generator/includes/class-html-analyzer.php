<?php
/**
 * HTML Analyzer
 *
 * @since      1.0.0
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

namespace GA4_Insights;

/**
 * HTML Analyzer Class
 * 
 * Handles the retrieval and analysis of HTML content from websites
 */
class HTML_Analyzer {

    /**
     * Constructor
     */
    public function __construct() {
        $this->log_analysis_step('HTML Analyzer initialized');
    }

    /**
     * Retrieve HTML content from a URL
     * 
     * @param string $url Website URL
     * @return string|WP_Error HTML content or error
     */
    public function retrieve_html_content($url) {
        $this->log_analysis_step("Retrieving HTML content from URL: {$url}");
        
        try {
            // Normalize URL
            $url = $this->normalize_url($url);
            $this->log_analysis_step("Normalized URL: {$url}");

            // Validate URL (must be a valid URL and have a valid TLD)
            $host = parse_url($url, PHP_URL_HOST);
            if (!filter_var($url, FILTER_VALIDATE_URL) || !$host || !preg_match('/\.[a-z]{2,}$/i', $host)) {
                $this->log_analysis_step("Invalid or incomplete URL: {$url}");
                return new \WP_Error('invalid_url', "Invalid or incomplete URL: {$url}");
            }
            
            // Set up request arguments
            $args = array(
                'timeout' => 30,
                'sslverify' => false,
                'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'headers' => array(
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'Accept-Language' => 'en-US,en;q=0.5'
                )
            );
            
            $this->log_analysis_step("Making HTTP request to retrieve HTML content");
            
            // Make the request
            $response = wp_remote_get($url, $args);
            
            if (is_wp_error($response)) {
                $error_message = "HTTP request failed: " . $response->get_error_message();
                $this->log_analysis_step($error_message);
                return new \WP_Error('http_request_failed', $error_message);
            }
            
            $status_code = wp_remote_retrieve_response_code($response);
            $this->log_analysis_step("HTTP response status code: {$status_code}");
            
            if ($status_code !== 200) {
                $error_message = "HTTP request returned status {$status_code}";
                $this->log_analysis_step($error_message);
                return new \WP_Error('http_error', $error_message);
            }
            
            $html_content = wp_remote_retrieve_body($response);
            $content_length = strlen($html_content);
            
            $this->log_analysis_step("Successfully retrieved HTML content. Length: {$content_length} characters");
            
            if (empty($html_content)) {
                $this->log_analysis_step("Warning: Retrieved HTML content is empty");
                return new \WP_Error('empty_content', 'Retrieved HTML content is empty');
            }
            
            return $html_content;
            
        } catch (\Exception $e) {
            $error_message = "Exception retrieving HTML content: " . $e->getMessage();
            $this->log_analysis_step($error_message);
            return new \WP_Error('html_retrieval_exception', $error_message);
        }
    }

    /**
     * Analyze HTML content for website type indicators
     * 
     * @param string $html_content HTML content to analyze
     * @return array Analysis results with indicators
     */
    public function analyze_html_content($html_content) {
        $this->log_analysis_step("Starting HTML content analysis");
        
        $analysis = array();
        
        // Basic HTML analysis
        $analysis['title'] = $this->extract_title($html_content);
        $analysis['meta_description'] = $this->extract_meta_description($html_content);
        
        // E-commerce indicators
        $analysis['ecommerce_indicators'] = $this->detect_ecommerce_indicators($html_content);
        
        // Educational indicators
        $analysis['educational_indicators'] = $this->detect_educational_indicators($html_content);
        
        // Blog indicators
        $analysis['blog_indicators'] = $this->detect_blog_indicators($html_content);
        
        // News indicators
        $analysis['news_indicators'] = $this->detect_news_indicators($html_content);
        
        // Corporate indicators
        $analysis['corporate_indicators'] = $this->detect_corporate_indicators($html_content);
        
        $this->log_analysis_step("HTML analysis completed. Found " . count($analysis) . " analysis categories");
        
        // Educational keyword/content detection
        $educational_keywords_found = 0;
        foreach ($this->educational_keywords as $keyword) {
            if (stripos($html_content, $keyword) !== false) {
                $educational_keywords_found++;
            }
        }
        $analysis['educational_keywords_found'] = $educational_keywords_found;
        
        // Agency/Corporate keyword detection
        $agency_corporate_keywords_found = 0;
        foreach ($this->agency_corporate_keywords as $keyword) {
            if (stripos($html_content, $keyword) !== false) {
                $agency_corporate_keywords_found++;
            }
        }
        $analysis['agency_corporate_keywords_found'] = $agency_corporate_keywords_found;
        
        // Negative educational indicators detection
        $negative_educational_indicators_found = 0;
        foreach ($this->negative_educational_indicators as $indicator) {
            if (stripos($html_content, $indicator) !== false) {
                $negative_educational_indicators_found++;
            }
        }
        $analysis['negative_educational_indicators_found'] = $negative_educational_indicators_found;
        
        // Schema.org type detection
        $analysis['schema_org_types'] = array();
        if (preg_match_all('/<script[^>]+type=["\"]application\/ld\+json["\"][^>]*>(.*?)<\/script>/is', $html_content, $matches)) {
            foreach ($matches[1] as $json) {
                $data = json_decode($json, true);
                if (is_array($data)) {
                    if (isset($data['@type'])) {
                        $types = is_array($data['@type']) ? $data['@type'] : [$data['@type']];
                        foreach ($types as $type) {
                            $analysis['schema_org_types'][] = $type;
                        }
                    }
                }
            }
        }
        
        return $analysis;
    }

    /**
     * Extract page title
     */
    private function extract_title($html_content) {
        preg_match('/<title[^>]*>(.*?)<\/title>/i', $html_content, $matches);
        return isset($matches[1]) ? trim($matches[1]) : '';
    }

    /**
     * Extract meta description
     */
    private function extract_meta_description($html_content) {
        preg_match('/<meta[^>]*name=["\']description["\'][^>]*content=["\']([^"\']*)["\']/i', $html_content, $matches);
        return isset($matches[1]) ? trim($matches[1]) : '';
    }

    /**
     * Extract headings (h1-h6)
     */
    private function extract_headings($html_content) {
        $headings = array();
        preg_match_all('/<h[1-6][^>]*>(.*?)<\/h[1-6]>/i', $html_content, $matches);
        
        if (isset($matches[1])) {
            foreach ($matches[1] as $heading) {
                $headings[] = trim(strip_tags($heading));
            }
        }
        
        return $headings;
    }

    /**
     * Detect e-commerce indicators
     */
    private function detect_ecommerce_indicators($html_content) {
        $indicators = array();
        $score = 0;
        
        // E-commerce platforms
        $ecommerce_platforms = array(
            'woocommerce' => array('woocommerce', 'wc-', 'add to cart'),
            'shopify' => array('shopify', 'shopify.com'),
            'magento' => array('magento', 'magento.com')
        );
        
        // E-commerce keywords
        $ecommerce_keywords = array(
            'add to cart', 'buy now', 'shopping cart', 'checkout',
            'product', 'products', 'shop', 'store', 'buy', 'purchase',
            'price', 'sale', 'discount', 'coupon', 'shipping', 'payment'
        );
        
        // Check for e-commerce platforms
        foreach ($ecommerce_platforms as $platform => $keywords) {
            foreach ($keywords as $keyword) {
                if (stripos($html_content, $keyword) !== false) {
                    $indicators[] = "Found {$platform} indicator: {$keyword}";
                    $score += 10;
                }
            }
        }
        
        // Check for e-commerce keywords
        foreach ($ecommerce_keywords as $keyword) {
            if (stripos($html_content, $keyword) !== false) {
                $indicators[] = "Found e-commerce keyword: {$keyword}";
                $score += 2;
            }
        }
        
        // Check for price patterns
        if (preg_match('/\$[\d,]+\.?\d*/', $html_content)) {
            $indicators[] = "Found price patterns";
            $score += 5;
        }
        
        return array(
            'indicators' => $indicators,
            'score' => $score
        );
    }

    /**
     * Detect educational indicators
     */
    private function detect_educational_indicators($html_content) {
        $indicators = array();
        $score = 0;
        
        $educational_keywords = array(
            'course', 'courses', 'lesson', 'lessons', 'tutorial', 'tutorials',
            'learn', 'learning', 'education', 'educational', 'academy', 'school',
            'university', 'college', 'institute', 'training', 'workshop',
            'student', 'teacher', 'professor', 'instructor', 'lecture'
        );
        
        foreach ($educational_keywords as $keyword) {
            if (stripos($html_content, $keyword) !== false) {
                $indicators[] = "Found educational keyword: {$keyword}";
                $score += 3;
            }
        }
        
        // Check for educational platforms
        $educational_platforms = array(
            'udemy', 'coursera', 'edx', 'skillshare', 'lynda', 'pluralsight'
        );
        
        foreach ($educational_platforms as $platform) {
            if (stripos($html_content, $platform) !== false) {
                $indicators[] = "Found educational platform: {$platform}";
                $score += 10;
            }
        }
        
        return array(
            'indicators' => $indicators,
            'score' => $score
        );
    }

    /**
     * Detect blog indicators
     */
    private function detect_blog_indicators($html_content) {
        $indicators = array();
        $score = 0;
        
        $blog_keywords = array(
            'blog', 'post', 'posts', 'article', 'articles', 'entry', 'entries',
            'comment', 'comments', 'author', 'authors', 'published', 'publish',
            'date', 'archive', 'archives', 'category', 'categories', 'tag', 'tags'
        );
        
        foreach ($blog_keywords as $keyword) {
            if (stripos($html_content, $keyword) !== false) {
                $indicators[] = "Found blog keyword: {$keyword}";
                $score += 2;
            }
        }
        
        // Check for blog platforms
        $blog_platforms = array(
            'wordpress', 'blogger', 'tumblr', 'medium', 'ghost'
        );
        
        foreach ($blog_platforms as $platform) {
            if (stripos($html_content, $platform) !== false) {
                $indicators[] = "Found blog platform: {$platform}";
                $score += 8;
            }
        }
        
        return array(
            'indicators' => $indicators,
            'score' => $score
        );
    }

    /**
     * Detect news indicators
     */
    private function detect_news_indicators($html_content) {
        $indicators = array();
        $score = 0;
        
        $news_keywords = array(
            'news', 'breaking', 'latest', 'update', 'updates', 'report', 'reports',
            'headline', 'headlines', 'story', 'stories', 'journalism', 'journalist',
            'reporter', 'press', 'media', 'coverage', 'breaking news'
        );
        
        foreach ($news_keywords as $keyword) {
            if (stripos($html_content, $keyword) !== false) {
                $indicators[] = "Found news keyword: {$keyword}";
                $score += 2;
            }
        }
        
        return array(
            'indicators' => $indicators,
            'score' => $score
        );
    }

    /**
     * Detect corporate indicators
     */
    private function detect_corporate_indicators($html_content) {
        $indicators = array();
        $score = 0;
        
        $corporate_keywords = array(
            'about us', 'company', 'corporate', 'business', 'enterprise',
            'team', 'leadership', 'management', 'careers', 'jobs', 'contact us',
            'services', 'solutions', 'products', 'clients', 'partners'
        );
        
        foreach ($corporate_keywords as $keyword) {
            if (stripos($html_content, $keyword) !== false) {
                $indicators[] = "Found corporate keyword: {$keyword}";
                $score += 2;
            }
        }
        
        return array(
            'indicators' => $indicators,
            'score' => $score
        );
    }

    /**
     * Normalize URL
     */
    private function normalize_url($url) {
        if (!preg_match('/^https?:\/\//', $url)) {
            $url = 'https://' . $url;
        }
        return $url;
    }

    /**
     * Log analysis steps to debug.log
     */
    private function log_analysis_step($message) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            $timestamp = current_time('mysql');
            $log_message = "[GA4 HTML Analysis] [{$timestamp}] {$message}";
            error_log($log_message);
        }
    }

    private $educational_keywords = [
        'faculty', 'syllabus', 'admissions', 'students', 'departments', 'academic', 'research', 'campus', 'alumni',
        'curriculum', 'prospectus', 'scholarship', 'library', 'exam', 'result', 'institute', 'instructor', 'professor',
        'principal', 'school', 'college', 'university', 'education', 'learning', 'course', 'courses', 'lms', 'moodle',
        'blackboard', 'canvas', 'learnpress', 'learndash', 'lifterlms'
    ];

    private $agency_corporate_keywords = [
        'agency', 'services', 'clients', 'portfolio', 'work', 'projects', 'solutions', 'consulting', 'consultant',
        'business', 'enterprise', 'corporate', 'company', 'team', 'about us', 'contact us', 'get quote', 'hire us',
        'our services', 'what we do', 'case studies', 'testimonials', 'pricing', 'packages', 'freelance', 'contractor'
    ];

    private $negative_educational_indicators = [
        'agency', 'services', 'clients', 'portfolio', 'freelance', 'contractor', 'consulting', 'business solutions'
    ];
} 