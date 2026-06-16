<?php
/**
 * Content Classifier
 *
 * @since      1.0.0
 * @package    GA4_Insights_Generator
 * @subpackage GA4_Insights_Generator/includes
 */

namespace GA4_Insights;

/**
 * Content Classifier Class
 * 
 * Determines website type based on HTML analysis results
 */
class Content_Classifier {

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

    /**
     * Constructor
     */
    public function __construct() {
        $this->log_classification_step('Content Classifier initialized');
    }

    /**
     * Classify website type based on analysis results
     * 
     * @param array $analysis_results HTML analysis results
     * @param string $url Website URL
     * @return array Classification results with type and confidence
     */
    public function classify_website_type($analysis_results, $url = '') {
        $this->log_classification_step("Starting website type classification");
        
        try {
            // URL-based classification
            $url_classification = $this->classify_by_url($url);
            
            // Content-based classification
            $content_classification = $this->classify_by_content($analysis_results);
            
            // Combine classifications
            $final_classification = $this->combine_classifications($url_classification, $content_classification);
            
            $this->log_classification_step("Classification completed: " . $final_classification['type'] . " (confidence: " . $final_classification['confidence'] . "%)");
            
            return $final_classification;
            
        } catch (\Exception $e) {
            $error_message = "Exception during classification: " . $e->getMessage();
            $this->log_classification_step($error_message);
            return array(
                'type' => 'unknown',
                'confidence' => 0,
                'error' => $error_message
            );
        }
    }

    /**
     * Classify website type based on URL patterns
     * 
     * @param string $url Website URL
     * @return array URL classification results
     */
    public function classify_by_url($url) {
        if (empty($url)) {
            return array('type' => 'unknown', 'confidence' => 0);
        }
        
        $this->log_classification_step("Classifying by URL: {$url}");
        
        $url_lower = strtolower($url);
        $score = 0;
        $type = 'unknown';
        
        // E-commerce URL patterns
        $ecommerce_patterns = array(
            '/shop/', '/store/', '/cart/', '/checkout/', '/product/', '/products/',
            '/buy/', '/purchase/', '/order/', '/shopping/', '/marketplace/'
        );
        
        foreach ($ecommerce_patterns as $pattern) {
            if (strpos($url_lower, $pattern) !== false) {
                $score += 15;
                $type = 'e-commerce';
                $this->log_classification_step("Found e-commerce URL pattern: {$pattern}");
            }
        }
        
        // Agency/Corporate URL patterns (higher priority than educational)
        $agency_patterns = array(
            '/agency/', '/services/', '/portfolio/', '/work/', '/projects/', '/case-studies/',
            '/about/', '/team/', '/contact/', '/quote/', '/pricing/', '/packages/'
        );
        
        foreach ($agency_patterns as $pattern) {
            if (strpos($url_lower, $pattern) !== false) {
                $score += 20;
                $type = 'corporate';
                $this->log_classification_step("Found agency/corporate URL pattern: {$pattern}");
            }
        }
        
        // Educational URL patterns
        $educational_patterns = array(
            '/course/', '/courses/', '/learn/', '/learning/', '/education/',
            '/academy/', '/school/', '/university/', '/college/', '/institute/',
            '/training/', '/tutorial/', '/tutorials/', '/lesson/', '/lessons/'
        );
        
        foreach ($educational_patterns as $pattern) {
            if (strpos($url_lower, $pattern) !== false) {
                $score += 15;
                $type = 'educational';
                $this->log_classification_step("Found educational URL pattern: {$pattern}");
            }
        }
        
        // Blog URL patterns
        $blog_patterns = array(
            '/blog/', '/post/', '/posts/', '/article/', '/articles/',
            '/news/', '/journal/', '/magazine/', '/editorial/'
        );
        
        foreach ($blog_patterns as $pattern) {
            if (strpos($url_lower, $pattern) !== false) {
                $score += 15;
                $type = 'blog';
                $this->log_classification_step("Found blog URL pattern: {$pattern}");
            }
        }
        
        // News URL patterns
        $news_patterns = array(
            '/news/', '/breaking/', '/latest/', '/report/', '/reports/',
            '/headlines/', '/breaking-news/', '/live/', '/coverage/'
        );
        
        foreach ($news_patterns as $pattern) {
            if (strpos($url_lower, $pattern) !== false) {
                $score += 15;
                $type = 'news';
                $this->log_classification_step("Found news URL pattern: {$pattern}");
            }
        }
        
        // Corporate URL patterns
        $corporate_patterns = array(
            '/about/', '/company/', '/corporate/', '/business/', '/enterprise/',
            '/team/', '/careers/', '/jobs/', '/contact/', '/services/',
            '/solutions/', '/clients/', '/partners/'
        );
        
        foreach ($corporate_patterns as $pattern) {
            if (strpos($url_lower, $pattern) !== false) {
                $score += 15;
                $type = 'corporate';
                $this->log_classification_step("Found corporate URL pattern: {$pattern}");
            }
        }
        
        // Educational domain bonus (but check for agency indicators first)
        $has_agency_indicators = false;
        foreach ($this->agency_corporate_keywords as $keyword) {
            if (strpos($url_lower, $keyword) !== false) {
                $has_agency_indicators = true;
                $this->log_classification_step("Found agency indicator in URL: {$keyword}");
                break;
            }
        }
        
        if (!$has_agency_indicators) {
            if (preg_match('/\\.edu(\\/|$)/', $url_lower) ||
                preg_match('/(school|college|university|institute)/', $url_lower)) {
                $score += 30;
                $type = 'educational';
                $this->log_classification_step("Educational domain bonus applied");
            }
            
            // Educational keyword bonus (only if no agency indicators)
            foreach ($this->educational_keywords as $keyword) {
                if (strpos($url_lower, $keyword) !== false) {
                    $score += 5;
                    $type = 'educational';
                    $this->log_classification_step("Educational keyword '{$keyword}' found in URL");
                }
            }
        }
        
        // Domain-based classification
        $domain_classification = $this->classify_by_domain($url);
        if ($domain_classification['confidence'] > $score) {
            $score = $domain_classification['confidence'];
            $type = $domain_classification['type'];
        }
        
        return array(
            'type' => $type,
            'confidence' => min($score, 100)
        );
    }

    /**
     * Classify website type based on domain patterns
     * 
     * @param string $url Website URL
     * @return array Domain classification results
     */
    private function classify_by_domain($url) {
        $domain = parse_url($url, PHP_URL_HOST);
        if (!$domain) {
            return array('type' => 'unknown', 'confidence' => 0);
        }
        
        $domain_lower = strtolower($domain);
        
        // Agency/Corporate domains
        $agency_domains = array(
            'agency', 'studio', 'creative', 'digital', 'web', 'design', 'marketing', 'consulting'
        );
        
        foreach ($agency_domains as $agency_domain) {
            if (strpos($domain_lower, $agency_domain) !== false) {
                return array('type' => 'corporate', 'confidence' => 85);
            }
        }
        
        // E-commerce domains
        $ecommerce_domains = array(
            'shopify.com', 'woocommerce.com', 'magento.com', 'prestashop.com',
            'opencart.com', 'bigcommerce.com', 'squarespace.com'
        );
        
        foreach ($ecommerce_domains as $ecommerce_domain) {
            if (strpos($domain_lower, $ecommerce_domain) !== false) {
                return array('type' => 'e-commerce', 'confidence' => 90);
            }
        }
        
        // Educational domains
        $educational_domains = array(
            'udemy.com', 'coursera.org', 'edx.org', 'skillshare.com',
            'lynda.com', 'pluralsight.com', 'khanacademy.org'
        );
        
        foreach ($educational_domains as $educational_domain) {
            if (strpos($domain_lower, $educational_domain) !== false) {
                return array('type' => 'educational', 'confidence' => 90);
            }
        }
        
        // Blog platforms
        $blog_domains = array(
            'wordpress.com', 'blogger.com', 'tumblr.com', 'medium.com',
            'ghost.org', 'squarespace.com'
        );
        
        foreach ($blog_domains as $blog_domain) {
            if (strpos($domain_lower, $blog_domain) !== false) {
                return array('type' => 'blog', 'confidence' => 85);
            }
        }
        
        return array('type' => 'unknown', 'confidence' => 0);
    }

    /**
     * Classify website type based on content analysis
     * 
     * @param array $analysis_results HTML analysis results
     * @return array Content classification results
     */
    private function classify_by_content($analysis_results) {
        $this->log_classification_step("Classifying by content analysis");
        
        $scores = array(
            'e-commerce' => 0,
            'educational' => 0,
            'blog' => 0,
            'news' => 0,
            'corporate' => 0
        );
        
        // Add scores from analysis results
        if (isset($analysis_results['ecommerce_indicators']['score'])) {
            $scores['e-commerce'] += $analysis_results['ecommerce_indicators']['score'];
        }
        
        if (isset($analysis_results['educational_indicators']['score'])) {
            $scores['educational'] += $analysis_results['educational_indicators']['score'];
        }
        
        if (isset($analysis_results['blog_indicators']['score'])) {
            $scores['blog'] += $analysis_results['blog_indicators']['score'];
        }
        
        if (isset($analysis_results['news_indicators']['score'])) {
            $scores['news'] += $analysis_results['news_indicators']['score'];
        }
        
        if (isset($analysis_results['corporate_indicators']['score'])) {
            $scores['corporate'] += $analysis_results['corporate_indicators']['score'];
        }
        
        // Educational keyword/content bonus (but check for negative indicators)
        if (isset($analysis_results['educational_keywords_found']) && $analysis_results['educational_keywords_found'] > 0) {
            $negative_score = 0;
            if (isset($analysis_results['negative_educational_indicators_found'])) {
                $negative_score = $analysis_results['negative_educational_indicators_found'] * 10;
            }
            
            $educational_bonus = ($analysis_results['educational_keywords_found'] * 5) - $negative_score;
            if ($educational_bonus > 0) {
                $scores['educational'] += $educational_bonus;
                $this->log_classification_step("Educational keywords found in content: " . $analysis_results['educational_keywords_found'] . " (adjusted for negative indicators)");
            }
        }
        
        // Agency/Corporate keyword bonus
        if (isset($analysis_results['agency_corporate_keywords_found']) && $analysis_results['agency_corporate_keywords_found'] > 0) {
            $scores['corporate'] += $analysis_results['agency_corporate_keywords_found'] * 8;
            $this->log_classification_step("Agency/Corporate keywords found in content: " . $analysis_results['agency_corporate_keywords_found']);
        }
        
        // Find the highest scoring type
        $max_score = max($scores);
        $type = array_search($max_score, $scores);
        
        // Calculate confidence based on score
        $confidence = min($max_score * 2, 100); // Convert score to percentage
        
        $this->log_classification_step("Content classification scores: " . print_r($scores, true));
        
        return array(
            'type' => $type,
            'confidence' => $confidence,
            'scores' => $scores
        );
    }

    /**
     * Combine URL and content classifications
     * 
     * @param array $url_classification URL classification results
     * @param array $content_classification Content classification results
     * @return array Final classification results
     */
    private function combine_classifications($url_classification, $content_classification) {
        $this->log_classification_step("Combining URL and content classifications");
        
        $url_type = $url_classification['type'];
        $url_confidence = $url_classification['confidence'];
        $content_type = $content_classification['type'];
        $content_confidence = $content_classification['confidence'];
        
        // Prefer corporate/agency over educational if both are present and corporate is close
        if ((($url_type === 'corporate' && $content_type === 'educational') || ($url_type === 'educational' && $content_type === 'corporate')) &&
            ($content_classification['scores']['corporate'] >= 0.6 * $content_classification['scores']['educational'])) {
            $this->log_classification_step("Preferring corporate over educational due to close scores");
            return array(
                'type' => 'corporate',
                'confidence' => max($url_confidence, $content_confidence),
                'method' => 'corporate_preferred'
            );
        }
        
        // Prefer educational if both are present and educational is close (but less aggressive)
        if ((($url_type === 'educational' && $content_type === 'blog') || ($url_type === 'blog' && $content_type === 'educational')) &&
            ($content_classification['scores']['educational'] >= 0.8 * $content_classification['scores']['blog'])) {
            $this->log_classification_step("Preferring educational over blog due to close scores");
            return array(
                'type' => 'educational',
                'confidence' => max($url_confidence, $content_confidence),
                'method' => 'educational_preferred'
            );
        }
        
        // If both classifications agree
        if ($url_type === $content_type && $url_type !== 'unknown') {
            $final_confidence = min(($url_confidence + $content_confidence) / 2 + 10, 100);
            $this->log_classification_step("Classifications agree: {$url_type} with confidence {$final_confidence}%");
            return array(
                'type' => $url_type,
                'confidence' => $final_confidence,
                'method' => 'combined'
            );
        }
        
        // If URL classification has high confidence, use it
        if ($url_confidence >= 70) {
            $this->log_classification_step("Using URL classification: {$url_type} with confidence {$url_confidence}%");
            return array(
                'type' => $url_type,
                'confidence' => $url_confidence,
                'method' => 'url'
            );
        }
        
        // If content classification has high confidence, use it
        if ($content_confidence >= 50) {
            $this->log_classification_step("Using content classification: {$content_type} with confidence {$content_confidence}%");
            return array(
                'type' => $content_type,
                'confidence' => $content_confidence,
                'method' => 'content'
            );
        }
        
        // If neither has high confidence, use the higher one
        if ($url_confidence > $content_confidence) {
            $this->log_classification_step("Using URL classification (higher confidence): {$url_type} with confidence {$url_confidence}%");
            return array(
                'type' => $url_type,
                'confidence' => $url_confidence,
                'method' => 'url_higher'
            );
        } else {
            $this->log_classification_step("Using content classification (higher confidence): {$content_type} with confidence {$content_confidence}%");
            return array(
                'type' => $content_type,
                'confidence' => $content_confidence,
                'method' => 'content_higher'
            );
        }
    }

    /**
     * Get detailed classification information
     * 
     * @param array $analysis_results HTML analysis results
     * @param string $url Website URL
     * @return array Detailed classification information
     */
    public function get_detailed_classification($analysis_results, $url = '') {
        $classification = $this->classify_website_type($analysis_results, $url);
        
        $details = array(
            'final_type' => $classification['type'],
            'confidence' => $classification['confidence'],
            'method' => $classification['method'] ?? 'unknown',
            'url' => $url,
            'indicators' => array()
        );
        
        // Add indicators from analysis
        if (isset($analysis_results['ecommerce_indicators']['indicators'])) {
            $details['indicators']['ecommerce'] = $analysis_results['ecommerce_indicators']['indicators'];
        }
        
        if (isset($analysis_results['educational_indicators']['indicators'])) {
            $details['indicators']['educational'] = $analysis_results['educational_indicators']['indicators'];
        }
        
        if (isset($analysis_results['blog_indicators']['indicators'])) {
            $details['indicators']['blog'] = $analysis_results['blog_indicators']['indicators'];
        }
        
        if (isset($analysis_results['news_indicators']['indicators'])) {
            $details['indicators']['news'] = $analysis_results['news_indicators']['indicators'];
        }
        
        if (isset($analysis_results['corporate_indicators']['indicators'])) {
            $details['indicators']['corporate'] = $analysis_results['corporate_indicators']['indicators'];
        }
        
        // Add schema.org educational type check
        if (isset($analysis_results['schema_org_types']) && in_array('EducationalOrganization', $analysis_results['schema_org_types'])) {
            $details['indicators']['educational'][] = 'Found schema.org EducationalOrganization';
        }
        
        return $details;
    }

    /**
     * Log classification steps to debug.log
     */
    private function log_classification_step($message) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            $timestamp = current_time('mysql');
            $log_message = "[GA4 Content Classification] [{$timestamp}] {$message}";
            error_log($log_message);
        }
    }
} 