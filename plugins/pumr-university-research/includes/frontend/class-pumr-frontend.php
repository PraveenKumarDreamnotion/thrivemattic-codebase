<?php

if (!defined('ABSPATH')) {
    exit;
}

class PUMR_Frontend {
    private static $shortcode_used = false;
    private static $session_token = '';
    private static $session_cookie = 'pumr_session';

    public static function init() {
        add_action('init', array(__CLASS__, 'ensure_session'), 1);
        add_action('init', array(__CLASS__, 'register_rewrite_rules'));
        add_filter('query_vars', array(__CLASS__, 'register_query_vars'));
        add_filter('the_posts', array(__CLASS__, 'detect_shortcode'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
        add_shortcode('search_university_and_report_card', array(__CLASS__, 'render_shortcode'));
        add_filter('document_title_parts', array(__CLASS__, 'filter_report_page_title'));
        add_action('wp_head', array(__CLASS__, 'report_page_meta'));
    }

    public static function register_rewrite_rules() {
        $parent_slug = defined('PUMR_PARENT_PAGE_SLUG') ? PUMR_PARENT_PAGE_SLUG : 'find-university-digital-ranking';
        add_rewrite_rule(
            preg_quote($parent_slug, '/') . '/([^/]+)-digital-marketing-report-card/?$',
            'index.php?pagename=' . $parent_slug . '&pumr_university_slug=$matches[1]',
            'top'
        );
    }

    public static function register_query_vars($vars) {
        $vars[] = 'pumr_university_slug';
        return $vars;
    }

    public static function get_university_slug_from_query() {
        $slug = get_query_var('pumr_university_slug', '');
        return sanitize_title($slug);
    }

    public static function filter_report_page_title($title_parts) {
        $slug = self::get_university_slug_from_query();
        if ($slug === '') {
            return $title_parts;
        }

        $row = self::get_university_row_by_slug($slug);
        if (empty($row)) {
            $title_parts['title'] = 'University Not Found';
            return $title_parts;
        }

        $title_parts['title'] = esc_html($row['university_name']) . ' Marketing Report Card';
        return $title_parts;
    }

    public static function report_page_meta() {
        $slug = self::get_university_slug_from_query();
        if ($slug === '') {
            return;
        }

        $row = self::get_university_row_by_slug($slug);
        if (empty($row)) {
            return;
        }

        $name = esc_attr($row['university_name']);
        $description = 'Digital marketing report card for ' . $name . '. View admission scores, AI visibility, lighthouse metrics, competitor analysis and more.';
        echo '<meta name="description" content="' . esc_attr($description) . '" />' . "\n";

        $parent_slug = defined('PUMR_PARENT_PAGE_SLUG') ? PUMR_PARENT_PAGE_SLUG : 'find-university-digital-ranking';
        $canonical = home_url('/' . $parent_slug . '/' . $slug . '-digital-marketing-report-card/');
        echo '<link rel="canonical" href="' . esc_url($canonical) . '" />' . "\n";
    }

    private static function get_university_row_by_slug($slug) {
        global $wpdb;
        $table = PUMR_DB::table_name();
        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table WHERE slug = %s", $slug),
            ARRAY_A
        );
    }

    public static function detect_shortcode($posts) {
        if (empty($posts)) {
            return $posts;
        }

        foreach ($posts as $post) {
            if (has_shortcode($post->post_content, 'search_university_and_report_card')) {
                self::$shortcode_used = true;
                break;
            }
        }

        return $posts;
    }

    public static function ensure_session() {
        if (!empty($_COOKIE[self::$session_cookie])) {
            self::$session_token = sanitize_text_field(wp_unslash($_COOKIE[self::$session_cookie]));
            return;
        }

        $token = wp_generate_uuid4();
        self::$session_token = $token;

        if (!headers_sent()) {
            setcookie(self::$session_cookie, $token, time() + DAY_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true);
        }

        $_COOKIE[self::$session_cookie] = $token;
    }

    public static function get_session_token() {
        if (self::$session_token !== '') {
            return self::$session_token;
        }

        if (!empty($_COOKIE[self::$session_cookie])) {
            self::$session_token = sanitize_text_field(wp_unslash($_COOKIE[self::$session_cookie]));
            return self::$session_token;
        }

        self::ensure_session();
        return self::$session_token;
    }

    public static function enqueue_assets() {
        if (!self::$shortcode_used) {
            return;
        }

        wp_enqueue_style('pumr-frontend', PUMR_PLUGIN_URL . 'assets/css/pumr-frontend.css', array(), PUMR_VERSION);
        wp_enqueue_script('pumr-chartjs', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js', array(), '4.4.7', true);
        wp_enqueue_script('pumr-frontend', PUMR_PLUGIN_URL . 'assets/js/pumr-frontend.js', array(), PUMR_VERSION, true);
        wp_enqueue_script('pumr-charts', PUMR_PLUGIN_URL . 'assets/js/pumr-charts.js', array('pumr-chartjs'), PUMR_VERSION, true);

        $brand = apply_filters('pumr_brand_colors', array(
            'primary' => '#1b3a73',
            'accent' => '#e67e22',
            'soft' => '#f5f7fb',
            'border' => '#dbe3ef',
            'text' => '#1f2937',
            'muted' => '#5b6475',
        ));

        $brand_css = self::build_brand_css($brand);
        if ($brand_css) {
            wp_add_inline_style('pumr-frontend', $brand_css);
        }

        $cf7_form_id = (int) apply_filters('pumr_cf7_form_id', defined('PUMR_CF7_FORM_ID') ? PUMR_CF7_FORM_ID : 0);
        $form_selector = $cf7_form_id ? '[data-wpcf7-id="' . $cf7_form_id . '"]' : '.wpcf7';

        $university_slug = self::get_university_slug_from_query();
        $parent_slug = defined('PUMR_PARENT_PAGE_SLUG') ? PUMR_PARENT_PAGE_SLUG : 'find-university-digital-ranking';

        wp_localize_script('pumr-frontend', 'pumrFrontend', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('pumr_frontend'),
            'pdfNonce' => wp_create_nonce('pumr_pdf'),
            'cf7FormId' => $cf7_form_id,
            'cf7FormSelector' => $form_selector,
            'sessionToken' => self::get_session_token(),
            'isReportPage' => ($university_slug !== ''),
            'universitySlug' => $university_slug,
            'baseUrl' => home_url('/' . $parent_slug . '/'),
            'reportSuffix' => '-digital-marketing-report-card',
            'messages' => array(
                'selectUniversity' => 'Please select a university first.',
                'searching' => 'Searching...',
                'noResults' => 'No results found.',
            ),
        ));
    }

    public static function render_shortcode($atts) {
        self::$shortcode_used = true;

        $university_slug = self::get_university_slug_from_query();
        $is_report_page = ($university_slug !== '');

        if ($is_report_page) {
            return self::render_report_card_page($university_slug);
        }

        return self::render_search_page();
    }

    private static function render_search_page() {
        $cf7_shortcode = apply_filters('pumr_cf7_shortcode', defined('PUMR_CF7_SHORTCODE') ? PUMR_CF7_SHORTCODE : '');
        $cf7_output = '';

        if ($cf7_shortcode && shortcode_exists('contact-form-7')) {
            $cf7_output = do_shortcode($cf7_shortcode);
        } else {
            $cf7_output = '<p>Contact Form 7 is required to unlock the full report.</p>';
        }

        ob_start();
        ?>
        <div class="pumr-report-card" data-session="<?php echo esc_attr(self::get_session_token()); ?>">
            <div class="pumr-top-row" style="flex-direction: column;align-items: center;">
                <div class="pumr-search">
                    <h1 style="margin: 0px !important;padding: 0px 0px 30px !important;" class="pumr-label" for="pumr-search-input">Search for your university</h1>
                    <input id="pumr-search-input" class="pumr-search-input" type="text" autocomplete="off" placeholder="Start typing a university name..." style="box-shadow: 0 0 8px rgba(0, 123, 255, 0.3) !important;outline: none !important;border-color: #80bdff !important;border: 1px solid #ccc !important;padding: 10px !important;border-radius: 4px !important;transition: box-shadow 0.3s ease !important;width: 100%;">
                    <div class="pumr-search-status"></div>
                    <ul class="pumr-search-results"style="padding: 0px !important;list-style: none;margin: 0px;background: #fff;max-height: 300px;overflow-y: auto;"></ul>
                </div>

                <div class="pumr-sample-preview">
                    <div class="pumr-sample-card Sample_Report_Card">
                        <!-- Header -->
                        <div class="pumr-sample-header">
                            <div class="pumr-sample-header__chip"><h2 style="margin: 0px !important;padding: 0px 0px 30px !important;">Sample Report Card</h2></div>
                            <h3 class="pumr-sample-header__title" style="margin: 0px !important;padding: 0px 0px 30px !important;">University Name</h3>
                            <p class="pumr-sample-header__meta" style="margin: 0px !important;padding: 0px 0px 20px !important;">Private University &bull; City, State</p>
                        </div>

<div class="pumr-sample-grades_outer">
                        <!-- Grade Rows -->
                        <div class="pumr-sample-grades pumr-sample-grades_left">
                            <div class="pumr-sample-grade-row">
                                <div class="pumr-sample-grade-info">
                                    <h4 class="pumr-sample-grade-title"  style="margin: 0px !important;padding: 0px 0px 0px !important;text-align: left;">Digital Presence</span>
                                    <span class="pumr-sample-grade-desc">Overall online visibility and discoverability</span>
                                </div>
                                <span class="pumr-sample-grade-badge pumr-sample-grade--good">B+</span>
                                <div class="pumr-sample-grade-bar">
                                    <span class="pumr-sample-grade-score">78/100</span>
                                    <div class="pumr-sample-progress"><div class="pumr-sample-progress__fill pumr-sample-progress--good" style="width:78%"></div></div>
                                </div>
                            </div>
                            <div class="pumr-sample-grade-row">
                                <div class="pumr-sample-grade-info">
                                    <h4 class="pumr-sample-grade-title"  style="margin: 0px !important;padding: 0px 0px 0px !important;text-align: left;">AI Visibility</span>
                                    <span class="pumr-sample-grade-desc">Visibility in AI tools like ChatGPT</span>
                                </div>
                                <span class="pumr-sample-grade-badge pumr-sample-grade--fair">C+</span>
                                <div class="pumr-sample-grade-bar">
                                    <span class="pumr-sample-grade-score">65/100</span>
                                    <div class="pumr-sample-progress"><div class="pumr-sample-progress__fill pumr-sample-progress--fair" style="width:65%"></div></div>
                                </div>
                            </div>
                            <div class="pumr-sample-grade-row">
                                <div class="pumr-sample-grade-info">
                                    <h4 class="pumr-sample-grade-title"  style="margin: 0px !important;padding: 0px 0px0px !important;text-align: left;">Technical Performance</span>
                                    <span class="pumr-sample-grade-desc">Website technical health and SEO</span>
                                </div>
                                <span class="pumr-sample-grade-badge pumr-sample-grade--good">B</span>
                                <div class="pumr-sample-grade-bar">
                                    <span class="pumr-sample-grade-score">82/100</span>
                                    <div class="pumr-sample-progress"><div class="pumr-sample-progress__fill pumr-sample-progress--good" style="width:82%"></div></div>
                                </div>
                            </div>
                            <div class="pumr-sample-grade-row">
                                <div class="pumr-sample-grade-info">
                                    <h4 class="pumr-sample-grade-title"  style="margin: 0px !important;padding: 0px 0px 0px !important;text-align: left;">Admission Flow</span>
                                    <span class="pumr-sample-grade-desc">Quality of admission information and process</span>
                                </div>
                                <span class="pumr-sample-grade-badge pumr-sample-grade--needs">D+</span>
                                <div class="pumr-sample-grade-bar">
                                    <span class="pumr-sample-grade-score">45/100</span>
                                    <div class="pumr-sample-progress"><div class="pumr-sample-progress__fill pumr-sample-progress--needs" style="width:45%"></div></div>
                                </div>
                            </div>
                        </div>
<div class="pumr-sample-grades_right">

                        <!-- Summary -->
                        <div class="pumr-sample-grades pumr-sample-summary">
                            <div class="pumr-sample-summary__grade" style="text-align: left;">
                                <span class="pumr-sample-summary__label">Overall Grade</span>
                                <span class="pumr-sample-summary__value pumr-sample-grade--good">B</span>
                            </div>
                            <div class="pumr-sample-summary__rank">
                                <span class="pumr-sample-summary__label">Class Rank</span>
                                <span class="pumr-sample-summary__rank-num">#24 / 150</span>
                                <span class="pumr-sample-summary__percentile">Top 16%</span>
                            </div>
                        </div>

                        <!-- Comment -->
                        <div class="pumr-sample-comment">
                            <p style="margin: 0px !important;padding: 0px !important;">Good overall digital performance with strong technical foundations. Priority improvement areas: admission content depth and AI discoverability.</p>
                        </div>
                    </div>
                </div>
            </div>
            </div>
            </div>

            <div class="pumr-main-row">
                <div class="pumr-preview-col" style="flex:1 1 50%;">
                    <div class="pumr-preview is-hidden" aria-hidden="true" id="pumr-preview">
                        <!-- <h2 style="margin:0px 0px 30px !important;padding:0px !important;">Report Card Preview</h2> -->
                        <div class="pumr-preview-content">
                            <p>Select a university to see a preview.</p>
                        </div>
                    </div>

                    <div class="pumr-gated is-hidden" aria-hidden="true"style="text-align: center;">
                        <button class="button button-primary pumr-unlock-button" type="button" >Access full report card</button>
                        <div class="pumr-validation-message" aria-live="polite" style="margin: 10px 0px;"></div>
                    </div>

                    <div class="pumr-cf7-wrapper is-hidden">
                        <?php echo $cf7_output; ?>
                    </div>
                </div>
            </div>

            <div class="pumr-full-report is-hidden">
                <!-- <h2>Full Report Card</h2> -->
                <div class="pumr-full-content"></div>
                <a class="button pumr-download" href="#" target="_blank" rel="noopener">Download Full Report (PDF)</a>
            </div>

            <div class="pumr-top-universities-container">
                <h3 class="pumr-top-universities-title" style="margin:0px 0px 30px !important;padding:0px !important;">Digital Presence & Admission Readiness Ranking - Top 10 Universities</h3>
                <div class="pumr-table_outer">
                    <table class="pumr-table pumr-top-universities-table">
                        <thead>
                            <tr>
                                <th>University Name</th>
                                <th>Location</th>
                                <th>Rank</th>
                                <th>Report Card</th>
                            </tr>
                        </thead>
                        <tbody class="pumr-top-universities-tbody">
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 20px;">Loading universities...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private static function render_report_card_page($university_slug) {
        $row = self::get_university_row_by_slug($university_slug);
        $parent_slug = defined('PUMR_PARENT_PAGE_SLUG') ? PUMR_PARENT_PAGE_SLUG : 'find-university-digital-ranking';
        $back_url = home_url('/' . $parent_slug . '/');

        if (empty($row)) {
            ob_start();
            ?>
            <div class="pumr-report-card pumr-report-card--dedicated" data-session="<?php echo esc_attr(self::get_session_token()); ?>">
                <!-- <a href="<?php //echo esc_url($back_url); ?>" class="pumr-back-link">&larr; Back to University Rankings</a> -->
                <div class="pumr-not-found">
                    <h2 style="margin:0px 0px 30px !important;padding:0px !important;">University Not Found</h2>
                    <p>The university you are looking for could not be found in our database.</p>
                    <a href="<?php echo esc_url($back_url); ?>" class="button button-primary">Search for a University</a>
                </div>
            </div>
            <?php
            return ob_get_clean();
        }

        $cf7_shortcode = apply_filters('pumr_cf7_shortcode', defined('PUMR_CF7_SHORTCODE') ? PUMR_CF7_SHORTCODE : '');
        $cf7_output = '';

        if ($cf7_shortcode && shortcode_exists('contact-form-7')) {
            $cf7_output = do_shortcode($cf7_shortcode);
        } else {
            $cf7_output = '<p>Contact Form 7 is required to unlock the full report.</p>';
        }

        $university_name = esc_html($row['university_name']);

        ob_start();
        ?>
        <div class="pumr-report-card pumr-report-card--dedicated" data-session="<?php echo esc_attr(self::get_session_token()); ?>" data-university-slug="<?php echo esc_attr($university_slug); ?>">
            <!-- <a href="<?php //echo esc_url($back_url); ?>" class="pumr-back-link">&larr; Back to University Rankings</a> -->

            <div class="pumr-report-page-header">
                <h1 class="pumr-report-page-title" style="margin:0px 0px 30px !important;padding:0px !important;"><?php echo $university_name; ?> Marketing Report Card</h1>
            </div>

            <div class="pumr-main-row">
                <div class="pumr-preview-col" style="flex:1 1 50%;">
                    <div class="pumr-preview" aria-hidden="false" id="pumr-preview">
                        <!-- <h2 style="margin:0px 0px 30px !important;padding:0px !important;">Report Card Preview</h2> -->
                        <div class="pumr-preview-content">
                            <p class="pumr-muted">Loading preview...</p>
                        </div>
                    </div>

                    <div class="pumr-gated is-hidden" aria-hidden="true">
                        <button class="button button-primary pumr-unlock-button" type="button" >Access full report card</button>
                        <p style="margin-top:45px;">Please use your official email ID to access the report</p>
                    </div>
   <div class="pumr-validation-message" aria-live="polite" style="margin: 20px !important;"></div>
                       
                    
                    <div class="pumr-cf7-wrapper is-hidden">
                        <?php echo $cf7_output; ?>
                      </div>
                </div>
            </div>

            <div class="pumr-full-report is-hidden">
                <!-- <h2 style="margin:0px 0px 30px !important;padding:0px !important;">Full Report Card</h2> -->
                <div class="pumr-full-content"></div>
                <a class="button pumr-download" href="#" target="_blank" rel="noopener">Download Full Report (PDF)</a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public static function render_preview_html($row) {
        $name = esc_html(self::value_or_na($row['university_name']));
        $type_raw = self::value_or_na($row['university_type']);
        if (is_string($type_raw) && strtolower($type_raw) === 'private') {
            $type_raw = 'Private University';
        }
        $type = esc_html($type_raw);
        $city = esc_html(self::value_or_na($row['city']));
        $state = esc_html(self::value_or_na($row['state']));
        $website = self::format_website($row['website_url']);

        $admission = floatval($row['admission_score']);
        $ai_vis = floatval($row['ai_visibility_score']);
        $lh_overall = floatval($row['lighthouse_overall']);
        $rank = self::value_or_na($row['rank']);
        $tier = self::value_or_na(isset($row['admission_tier']) ? $row['admission_tier'] : '');
        $tier_class = self::get_tier_class($tier);
        $percentile = self::value_or_na(isset($row['percentile_rank']) ? $row['percentile_rank'] : '');

        // Content dimension scores
        $content_comp = floatval($row['content_completeness_score']);
        $ux_nav = floatval($row['ux_navigation_score']);

        // Compute grades
        $grade_rows = array(
            array('title' => 'Digital Presence', 'desc' => 'Overall online visibility and discoverability', 'score' => $admission),
            array('title' => 'AI Visibility', 'desc' => 'Visibility in AI tools like ChatGPT', 'score' => $ai_vis),
            array('title' => 'Technical Performance', 'desc' => 'Website technical health and SEO', 'score' => $lh_overall),
            array('title' => 'Content Quality', 'desc' => 'Content completeness and UX navigation', 'score' => ($content_comp + $ux_nav) / 2),
        );

        $total = 0;
        $count = 0;
        foreach ($grade_rows as &$gr) {
            $gr['grade'] = self::score_to_grade($gr['score']);
            $gr['tier'] = self::score_to_tier_class($gr['score']);
            $total += $gr['score'];
            $count++;
        }
        unset($gr);
        $overall_score = $count > 0 ? round($total / $count) : 0;
        $overall_grade = self::score_to_grade($overall_score);
        $overall_tier = self::score_to_tier_class($overall_score);

        ob_start();
        ?>
        <div class="pumr-preview-card pumr-card-v2">
            <!-- Header -->
            <div class="pumr-hero-gradient">
                <div class="pumr-hero-inner" style="margin:0px 0px 45px !important;">
                    <div class="pumr-hero-text">
                        <p class="pumr-hero-meta"><?php echo $type; ?> &bull; <?php echo $city; ?>, <?php echo $state; ?> &bull; <?php echo $website; ?></p>
                    </div>
                    <?php //if ($tier !== 'N/A') : ?>
                        <!-- <span class="pumr-tier-badge pumr-tier-<?php //echo esc_attr($tier_class); ?>"><?php //echo esc_html($tier); ?></span> -->
                    <?php //endif; ?>
                </div>
            </div>

            <!-- Grade Rows -->
             <div class="pumr-sample-grades_outer">
            <div class="pumr-sample-grades pumr-sample-grades_left">
                <?php foreach ($grade_rows as $gr) : ?>
                <div class="pumr-sample-grade-row">
                    <div class="pumr-sample-grade-info">
                        <h4 class="pumr-sample-grade-title" style="margin: 0px !important;padding: 0px 0px 20px !important;text-align: left;"><?php echo esc_html($gr['title']); ?></h4>
                        <span class="pumr-sample-grade-desc"><?php echo esc_html($gr['desc']); ?></span>
                    </div>
                    <span class="pumr-sample-grade-badge pumr-sample-grade--<?php echo esc_attr($gr['tier']); ?>"><?php echo esc_html($gr['grade']); ?></span>
                    <div class="pumr-sample-grade-bar">
                        <span class="pumr-sample-grade-score"><?php echo esc_html(round($gr['score'])); ?>/100</span>
                        <div class="pumr-sample-progress"><div class="pumr-sample-progress__fill pumr-sample-progress--<?php echo esc_attr($gr['tier']); ?>" style="width:<?php echo min(100, round($gr['score'])); ?>%"></div></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="pumr-sample-grades_right">

            <!-- Summary -->
            <div class="pumr-sample-summary">
                <div class="pumr-sample-summary__grade" style="text-align: left;">
                    <span class="pumr-sample-summary__label">Overall Grade</span>
                    <span class="pumr-sample-summary__value pumr-sample-grade--<?php echo esc_attr($overall_tier); ?>"><?php echo esc_html($overall_grade); ?></span>
                </div>
                <div class="pumr-sample-summary__rank">
                    <span class="pumr-sample-summary__label">Class Rank</span>
                    <span class="pumr-sample-summary__rank-num" style="text-align: right;">#<?php echo esc_html($rank); ?></span>
                    <?php if ($percentile !== 'N/A') : ?>
                        <span class="pumr-sample-summary__percentile" style="text-align: right;">Top <?php echo esc_html($percentile); ?>%</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- CTA -->
            <div class="pumr-preview-cta-strip">
                <p>Unlock the full report card with Lighthouse metrics, SERP data, competitor analysis, content audit and more.</p>
            </div>
            </div>
                </div>

        </div>
        <?php
        return ob_get_clean();
    }

    private static function get_tier_class($tier) {
        $tier = strtolower(trim($tier));
        if (strpos($tier, 'excellent') !== false) return 'excellent';
        if (strpos($tier, 'good') !== false) return 'good';
        if (strpos($tier, 'fair') !== false) return 'fair';
        if (strpos($tier, 'needs') !== false) return 'needs';
        if (strpos($tier, 'poor') !== false) return 'poor';
        return 'default';
    }

    private static function score_to_grade($score) {
        if ($score >= 90) return 'A+';
        if ($score >= 85) return 'A';
        if ($score >= 80) return 'A-';
        if ($score >= 75) return 'B+';
        if ($score >= 70) return 'B';
        if ($score >= 65) return 'B-';
        if ($score >= 60) return 'C+';
        if ($score >= 55) return 'C';
        if ($score >= 50) return 'C-';
        if ($score >= 45) return 'D+';
        if ($score >= 40) return 'D';
        if ($score >= 35) return 'D-';
        return 'F';
    }

    private static function score_to_tier_class($score) {
        if ($score >= 80) return 'excellent';
        if ($score >= 65) return 'good';
        if ($score >= 50) return 'fair';
        if ($score >= 35) return 'needs';
        return 'poor';
    }

    public static function render_full_report_html($row) {
        $utype_raw = isset($row['university_type']) ? (is_string($row['university_type']) ? trim($row['university_type']) : $row['university_type']) : '';
        if (is_string($utype_raw) && strtolower($utype_raw) === 'private') {
            $utype_display = 'Private University';
        } else {
            $utype_display = $utype_raw;
        }

        $name = esc_html(self::value_or_na($row['university_name']));
        $tier = self::value_or_na(isset($row['admission_tier']) ? $row['admission_tier'] : '');
        $tier_class = self::get_tier_class($tier);

        // Numeric values for charts
        $admission = floatval($row['admission_score']);
        $ai_vis = floatval($row['ai_visibility_score']);
        $lh_perf = floatval($row['lighthouse_performance']);
        $lh_seo = floatval($row['lighthouse_seo']);
        $lh_a11y = floatval($row['lighthouse_accessibility']);
        $lh_bp = floatval($row['lighthouse_best_practices']);
        $lh_overall = floatval($row['lighthouse_overall']);
        $content_comp = floatval($row['content_completeness_score']);
        $content_depth = floatval($row['content_depth_score']);
        $ux_nav = floatval($row['ux_navigation_score']);
        $tech_exc = floatval($row['technical_excellence_score']);
        $rank = self::value_or_na($row['rank']);
        $percentile = self::value_or_na(isset($row['percentile_rank']) ? $row['percentile_rank'] : '');

        // Competitor data
        $competitors = array();
        $competitor_names = array();
        $competitor_scores = array();
        for ($i = 1; $i <= 7; $i++) {
            $cname = isset($row['competitor_' . $i . '_name']) ? $row['competitor_' . $i . '_name'] : '';
            if ($cname === '') continue;
            $cscore = floatval($row['competitor_' . $i . '_admission_score']);
            $competitors[] = array(
                'rank' => $i,
                'name' => $cname,
                'match_score' => $row['competitor_' . $i . '_match_score'],
                'tier' => $row['competitor_' . $i . '_tier'],
                'admission_score' => $cscore,
            );
            $competitor_names[] = $cname;
            $competitor_scores[] = $cscore;
        }

        // Content checklist items
        $checklist = array(
            'Application Form' => $row['has_application_form'],
            'Fee Information' => $row['has_fee_information'],
            'Deadline Info' => $row['has_deadline_info'],
            'Requirements Info' => $row['has_requirements_info'],
            'Financial Aid Info' => $row['has_financial_aid_info'],
        );

        // Build grade rows for the report card style
        $grade_sections = array(
            array('title' => 'Digital Presence', 'desc' => 'Overall online visibility and discoverability based on admission readiness', 'score' => $admission),
            array('title' => 'AI Visibility', 'desc' => 'Visibility across AI tools like ChatGPT and Perplexity', 'score' => $ai_vis),
            array('title' => 'Technical Performance', 'desc' => 'Website speed, SEO, accessibility and best practices', 'score' => $lh_overall),
            array('title' => 'Content Completeness', 'desc' => 'Breadth and depth of admission-related content', 'score' => ($content_comp + $content_depth) / 2),
            array('title' => 'UX & Navigation', 'desc' => 'User experience quality and site navigation', 'score' => $ux_nav),
            array('title' => 'Technical Excellence', 'desc' => 'Modern tech stack, analytics, and CDN adoption', 'score' => $tech_exc),
        );

        $total_score = 0;
        $grade_count = 0;
        foreach ($grade_sections as &$gs) {
            $gs['grade'] = self::score_to_grade($gs['score']);
            $gs['tier'] = self::score_to_tier_class($gs['score']);
            $total_score += $gs['score'];
            $grade_count++;
        }
        unset($gs);
        $overall_score = $grade_count > 0 ? round($total_score / $grade_count) : 0;
        $overall_grade = self::score_to_grade($overall_score);
        $overall_tier = self::score_to_tier_class($overall_score);

        // JSON for competitor chart
        $comp_chart_data = wp_json_encode(array(
            'universityName' => $row['university_name'],
            'universityScore' => $admission,
            'names' => $competitor_names,
            'scores' => $competitor_scores,
        ));

        ob_start();
        ?>
        <div class="pumr-full-card pumr-full-v2"
             data-chart-admission="<?php echo esc_attr($admission); ?>"
             data-chart-ai="<?php echo esc_attr($ai_vis); ?>"
             data-chart-lh-perf="<?php echo esc_attr($lh_perf); ?>"
             data-chart-lh-seo="<?php echo esc_attr($lh_seo); ?>"
             data-chart-lh-a11y="<?php echo esc_attr($lh_a11y); ?>"
             data-chart-lh-bp="<?php echo esc_attr($lh_bp); ?>"
             data-chart-lh-overall="<?php echo esc_attr($lh_overall); ?>"
             data-chart-content-comp="<?php echo esc_attr($content_comp); ?>"
             data-chart-content-depth="<?php echo esc_attr($content_depth); ?>"
             data-chart-ux-nav="<?php echo esc_attr($ux_nav); ?>"
             data-chart-tech-exc="<?php echo esc_attr($tech_exc); ?>"
             data-chart-competitors="<?php echo esc_attr($comp_chart_data); ?>">

            <!-- ============ HERO ============ -->
            <div class="pumr-report-hero">
                <div class="pumr-report-hero-inner">
                    <div>
                        <p class="pumr-report-hero-meta"><?php echo esc_html($utype_display); ?> &bull; <?php echo esc_html(self::value_or_na($row['city'])); ?>, <?php echo esc_html(self::value_or_na($row['state'])); ?> &bull; <?php echo self::format_website($row['website_url']); ?></p>
                    </div>
                    <?php //if ($tier !== 'N/A') : ?>
                        <!-- <span class="pumr-tier-badge pumr-tier-badge--lg pumr-tier-<?php //echo esc_attr($tier_class); ?>"><?php //echo esc_html($tier); ?></span> -->
                    <?php //endif; ?>
                </div>
            </div>

            <!-- ============ GRADES TABLE ============ -->
            <div class="pumr-rpt-section">
                <!-- <h3 style="margin:0px 0px 30px !important;padding:0px !important;" class="pumr-rpt-heading">Report Card</h3> -->
                 <div class="pumr-sample-grades_outer">
                <div class="pumr-sample-grades pumr-sample-grades_left">
                    <?php foreach ($grade_sections as $gs) : ?>
                    <div class="pumr-sample-grade-row">
                        <div class="pumr-sample-grade-info">
                            <h4 class="pumr-sample-grade-title" style="margin: 0px !important;padding: 0px 0px 20px !important;text-align: left;"><?php echo esc_html($gs['title']); ?></h4>
                            <span class="pumr-sample-grade-desc"><?php echo esc_html($gs['desc']); ?></span>
                        </div>
                        <span class="pumr-sample-grade-badge pumr-sample-grade--<?php echo esc_attr($gs['tier']); ?>"><?php echo esc_html($gs['grade']); ?></span>
                        <div class="pumr-sample-grade-bar">
                            <span class="pumr-sample-grade-score"><?php echo esc_html(round($gs['score'])); ?>/100</span>
                            <div class="pumr-sample-progress"><div class="pumr-sample-progress__fill pumr-sample-progress--<?php echo esc_attr($gs['tier']); ?>" style="width:<?php echo min(100, round($gs['score'])); ?>%"></div></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
<div class="pumr-sample-grades_right">
                <!-- Summary bar -->
                <div class="pumr-sample-summary pumr-sample-summary">
                    <div class="pumr-sample-summary__grade" style="text-align: left;">
                        <span class="pumr-sample-summary__label">Overall Grade</span>
                        <span class="pumr-sample-summary__value pumr-sample-grade--<?php echo esc_attr($overall_tier); ?>"><?php echo esc_html($overall_grade); ?></span>
                    </div>
                    <div class="pumr-sample-summary__rank">
                        <span class="pumr-sample-summary__label">Class Rank</span>
                        <span class="pumr-sample-summary__rank-num">#<?php echo esc_html($rank); ?></span>
                        <?php if ($percentile !== 'N/A') : ?>
                            <span class="pumr-sample-summary__percentile">Top <?php echo esc_html($percentile); ?>%</span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Evaluator comment -->
                <div class="pumr-sample-comment">
                    <p><?php
                        echo esc_html($name); ?> scores an overall grade of <strong><?php echo esc_html($overall_grade); ?></strong> (<?php echo esc_html($overall_score); ?>/100).
                        <?php if ($lh_overall >= 70) : ?>Strong technical foundations with good website performance.<?php else : ?>Website technical performance needs improvement.<?php endif; ?>
                        <?php if ($ai_vis >= 60) : ?>Good AI visibility across major platforms.<?php else : ?>AI discoverability is a priority improvement area.<?php endif; ?>
                    </p>
                </div>
            </div>
            </div>
            </div>

            <!-- ============ SCORE OVERVIEW — Key Highlights ============ -->
            <?php
                $checklist_done = 0;
                $checklist_total = count($checklist);
                foreach ($checklist as $cv) {
                    if (in_array(strtolower(trim($cv)), array('yes', 'true', '1'), true)) {
                        $checklist_done++;
                    }
                }
                $rsent_raw = strtolower(trim($row['reddit_sentiment']));
                $rsent_label = ucfirst($rsent_raw ?: 'N/A');
                $rsent_tier_ov = ($rsent_raw === 'positive') ? 'excellent' : (($rsent_raw === 'negative') ? 'poor' : 'fair');
            ?>
            <div class="pumr-rpt-section">
                <h3 style="margin:0px 0px 30px !important;padding:0px !important;" class="pumr-rpt-heading">Score Overview</h3>
                <div class="pumr-score-overview-v2">
                    <!-- Overall Score Hero -->
                    <div class="pumr-score-hero-card">
                        <div class="pumr-score-ring pumr-score-ring--<?php echo esc_attr($overall_tier); ?>">
                            <svg viewBox="0 0 120 120" class="pumr-score-ring-svg">
                                <circle cx="60" cy="60" r="52" fill="none" stroke="#e5e7eb" stroke-width="8"/>
                                <circle cx="60" cy="60" r="52" fill="none" stroke="currentColor" stroke-width="8" stroke-linecap="round"
                                    stroke-dasharray="<?php echo round(326.7 * $overall_score / 100); ?> 326.7"
                                    transform="rotate(-90 60 60)"/>
                            </svg>
                            <div class="pumr-score-ring-inner">
                                <span class="pumr-score-ring-grade pumr-sample-grade--<?php echo esc_attr($overall_tier); ?>"><?php echo esc_html($overall_grade); ?></span>
                                <span class="pumr-score-ring-num"><?php echo esc_html($overall_score); ?>/100</span>
                            </div>
                        </div>
                        <div class="pumr-score-hero-meta">
                            <span class="pumr-score-hero-label">Overall Score</span>
                            <span class="pumr-score-hero-rank">#<?php echo esc_html($rank); ?> Rank <?php if ($percentile !== 'N/A') : ?>&middot; Top <?php echo esc_html($percentile); ?>%<?php endif; ?></span>
                        </div>
                    </div>

                    <!-- Key Highlights -->
                    <div class="pumr-score-metrics">
                        <div class="pumr-score-metric-card">
                            <span class="pumr-score-metric-icon">&#128270;</span>
                            <span class="pumr-score-metric-label">SERP Position</span>
                            <span class="pumr-score-metric-big"><?php echo esc_html(self::value_or_na($row['serp_position'])); ?></span>
                            <span class="pumr-score-metric-desc">Search engine ranking</span>
                        </div>
                        <div class="pumr-score-metric-card">
                            <span class="pumr-score-metric-icon">&#129302;</span>
                            <span class="pumr-score-metric-label">ChatGPT Mentions</span>
                            <span class="pumr-score-metric-big"><?php echo esc_html(self::value_or_na($row['chatgpt_mentions'])); ?></span>
                            <span class="pumr-score-metric-desc">AI model references</span>
                        </div>
                        <div class="pumr-score-metric-card">
                            <span class="pumr-score-metric-icon">&#128196;</span>
                            <span class="pumr-score-metric-label">Website Pages</span>
                            <span class="pumr-score-metric-big"><?php echo esc_html(self::value_or_na($row['total_website_pages'])); ?></span>
                            <span class="pumr-score-metric-desc">Total pages indexed</span>
                        </div>
                        <div class="pumr-score-metric-card">
                            <span class="pumr-score-metric-icon">&#127891;</span>
                            <span class="pumr-score-metric-label">Edu Platforms</span>
                            <span class="pumr-score-metric-big"><?php echo esc_html(self::value_or_na($row['edu_platform_count'])); ?></span>
                            <span class="pumr-score-metric-desc">Listed on education sites</span>
                        </div>
                        <div class="pumr-score-metric-card">
                            <span class="pumr-score-metric-icon">&#128172;</span>
                            <span class="pumr-score-metric-label">Reddit Sentiment</span>
                            <span class="pumr-score-metric-big pumr-score-metric-big--<?php echo esc_attr($rsent_tier_ov); ?>"><?php echo esc_html($rsent_label); ?></span>
                            <span class="pumr-score-metric-desc">Community perception</span>
                        </div>
                        <div class="pumr-score-metric-card">
                            <span class="pumr-score-metric-icon">&#9989;</span>
                            <span class="pumr-score-metric-label">Admission Info</span>
                            <span class="pumr-score-metric-big"><?php echo esc_html($checklist_done); ?>/<?php echo esc_html($checklist_total); ?></span>
                            <span class="pumr-score-metric-desc">Key content coverage</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============ DIMENSION SCORES (Radar) ============ -->
            <div class="pumr-rpt-section">
                <h3 style="margin:0px 0px 30px !important;padding:0px !important;" class="pumr-rpt-heading">Dimension Scores</h3>
                <div class="pumr-chart-row">
                    <div class="pumr-chart-container pumr-chart-container--radar" style="padding-top: 0px !important;padding-bottom: 0px !important;">
                        <canvas id="pumr-chart-dimensions"></canvas>
                    </div>
                    <div class="pumr-dimension-cards">
                        <?php
                        $dim_items = array(
                            array('label' => 'Content Completeness', 'val' => $content_comp, 'cls' => ''),
                            array('label' => 'Content Depth', 'val' => $content_depth, 'cls' => ''),
                            array('label' => 'UX & Navigation', 'val' => $ux_nav, 'cls' => 'pumr-fill-ux'),
                            array('label' => 'Technical Excellence', 'val' => $tech_exc, 'cls' => 'pumr-fill-tech'),
                        );
                        foreach ($dim_items as $di) :
                            $di_grade = self::score_to_grade($di['val']);
                            $di_tier = self::score_to_tier_class($di['val']);
                        ?>
                        <div class="pumr-dim-card">
                            <div class="pumr-dim-label_outer" style="text-align: left;">
                            <span class="pumr-dim-label"><?php echo esc_html($di['label']); ?></span>
                            </div>
                            <div class="pumr-dim-chart">
                            <span class="pumr-sample-grade-badge pumr-sample-grade--<?php echo esc_attr($di_tier); ?>" style="font-size:12px;padding:4px 10px !important;min-width:32px;"><?php echo esc_html($di_grade); ?></span>
                            <div class="pumr-progress-bar"><div class="pumr-progress-fill <?php echo esc_attr($di['cls']); ?>" style="width:<?php echo min(100, $di['val']); ?>%;" data-value="<?php echo esc_attr($di['val']); ?>"></div></div>
                            <span class="pumr-dim-value"><?php echo esc_html($di['val'] ?: 'N/A'); ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- ============ LIGHTHOUSE (Gauges + Bar Chart) ============ -->
            <div class="pumr-rpt-section">
                <h3 style="margin:0px 0px 30px !important;padding:0px !important;" class="pumr-rpt-heading">Lighthouse Metrics</h3>
                <div class="pumr-lighthouse-gauges">
                    <?php
                    $lh_items = array(
                        array('id' => 'pumr-gauge-perf', 'label' => 'Performance', 'val' => $lh_perf),
                        array('id' => 'pumr-gauge-seo', 'label' => 'SEO', 'val' => $lh_seo),
                        array('id' => 'pumr-gauge-a11y', 'label' => 'Accessibility', 'val' => $lh_a11y),
                        array('id' => 'pumr-gauge-bp', 'label' => 'Best Practices', 'val' => $lh_bp),
                    );
                    foreach ($lh_items as $lhi) :
                        $lh_grade = self::score_to_grade($lhi['val']);
                        $lh_tier_cls = self::score_to_tier_class($lhi['val']);
                    ?>
                    <div class="pumr-gauge-card">
                        <canvas id="<?php echo esc_attr($lhi['id']); ?>" width="120" height="120"></canvas>
                        <div class="pumr-gauge-label">
                            <span class="pumr-gauge-value"><?php echo esc_html(round($lhi['val'])); ?></span>
                            <span class="pumr-gauge-title"><?php echo esc_html($lhi['label']); ?></span>
                            <span class="pumr-sample-grade-badge pumr-sample-grade--<?php echo esc_attr($lh_tier_cls); ?>" style="font-size:11px;padding:3px 8px !important;min-width:28px;margin-top:4px;"><?php echo esc_html($lh_grade); ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <!-- <div class="pumr-chart-container pumr-chart-container--bar">
                    <canvas id="pumr-chart-lighthouse"></canvas>
                </div> -->
            </div>

            <!-- ============ SERP & AI VISIBILITY ============ -->
            <div class="pumr-rpt-section">
                <h3 style="margin:0px 0px 30px !important;padding:0px !important;" class="pumr-rpt-heading">SERP &amp; AI Visibility</h3>
                <div class="pumr-sample-grades">
                    <?php
                    $serp_rows = array(
                        array('title' => 'SERP Position', 'desc' => 'Search engine result page ranking', 'value' => self::value_or_na($row['serp_position'])),
                        array('title' => 'Top 3 Ranking', 'desc' => 'Whether the university appears in top 3 search results', 'value' => self::value_or_na($row['serp_top_3'])),
                        array('title' => 'Social Presence', 'desc' => 'Active presence on social media platforms', 'value' => self::value_or_na($row['social_presence'])),
                        array('title' => 'Wikipedia', 'desc' => 'Wikipedia page presence', 'value' => self::value_or_na($row['wikipedia_present'])),
                        array('title' => 'Edu Platforms', 'desc' => 'Listed on educational platforms', 'value' => self::value_or_na($row['edu_platform_count'])),
                        array('title' => 'ChatGPT Mentions', 'desc' => 'Mentions in AI language models', 'value' => self::value_or_na($row['chatgpt_mentions'])),
                    );
                    foreach ($serp_rows as $sr) :
                        $sr_is_bool = in_array(strtolower(trim($sr['value'])), array('yes', 'no', 'true', 'false', '1', '0'));
                        $sr_yes = in_array(strtolower(trim($sr['value'])), array('yes', 'true', '1'));
                    ?>
                    <div class="pumr-sample-grade-row">
                        <div class="pumr-sample-grade-info">
                            <h4 class="pumr-sample-grade-title" style="margin: 0px !important;padding: 0px 0px 20px !important;text-align: left;"><?php echo esc_html($sr['title']); ?></h4>
                            <span class="pumr-sample-grade-desc"><?php echo esc_html($sr['desc']); ?></span>
                        </div>
                        <?php if ($sr_is_bool) : ?>
                            <span class="pumr-sample-grade-badge pumr-sample-grade--<?php echo $sr_yes ? 'excellent' : 'poor'; ?>"><?php echo $sr_yes ? 'Yes' : 'No'; ?></span>
                        <?php else : ?>
                            <span class="pumr-sample-grade-badge pumr-sample-grade--good"><?php echo esc_html($sr['value']); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- ============ SOCIAL & SENTIMENT ============ -->
            <div class="pumr-rpt-section">
                <h3 class="pumr-rpt-heading" style="margin:0px 0px 30px !important;padding:0px !important;">Social &amp; Sentiment</h3>
                <?php
                    $rsent = strtolower(trim($row['reddit_sentiment']));
                    $sent_tier = ($rsent === 'positive') ? 'excellent' : (($rsent === 'negative') ? 'poor' : 'fair');
                ?>
                <div class="pumr-sample-grades">
                    <div class="pumr-sample-grade-row">
                        <div class="pumr-sample-grade-info">
                            <h4 class="pumr-sample-grade-title" style="margin: 0px !important;padding: 0px 0px 20px !important;text-align: left;">Reddit Posts</h4>
                            <span class="pumr-sample-grade-desc">Number of Reddit discussions found</span>
                        </div>
                        <span class="pumr-sample-grade-badge pumr-sample-grade--good"><?php echo esc_html(self::value_or_na($row['reddit_posts_found'])); ?></span>
                    </div>
                    <div class="pumr-sample-grade-row">
                        <div class="pumr-sample-grade-info">
                            <h4 class="pumr-sample-grade-title" style="margin: 0px !important;padding: 0px 0px 20px !important;text-align: left;">Reddit Sentiment</h4>
                            <span class="pumr-sample-grade-desc">Overall tone of community discussions</span>
                        </div>
                        <span class="pumr-sample-grade-badge pumr-sample-grade--<?php echo esc_attr($sent_tier); ?>"><?php echo esc_html(self::value_or_na($row['reddit_sentiment'])); ?></span>
                    </div>
                    <div class="pumr-sample-grade-row">
                        <div class="pumr-sample-grade-info">
                            <h4 class="pumr-sample-grade-title" style="margin: 0px !important;padding: 0px 0px 20px !important;text-align: left;">Sentiment Score</h4>
                            <span class="pumr-sample-grade-desc">Quantified community sentiment rating</span>
                        </div>
                        <span class="pumr-sample-grade-badge pumr-sample-grade--<?php echo esc_attr($sent_tier); ?>"><?php echo esc_html(self::value_or_na($row['reddit_sentiment_score'])); ?></span>
                    </div>
                </div>
            </div>

            <!-- ============ TECHNICAL STACK ============ -->
            <div class="pumr-rpt-section">
                <h3 class="pumr-rpt-heading" style="margin:0px 0px 30px !important;padding:0px !important;">Technical Stack</h3>
                <div class="pumr-tech-grid">
                    <div class="pumr-tech-item">
                        <span class="pumr-tech-label">CMS</span>
                        <span class="pumr-tech-tag"><?php echo esc_html(self::value_or_na($row['cms'])); ?></span>
                    </div>
                    <div class="pumr-tech-item">
                        <span class="pumr-tech-label">Server</span>
                        <span class="pumr-tech-tag"><?php echo esc_html(self::value_or_na($row['server'])); ?></span>
                    </div>
                    <div class="pumr-tech-item">
                        <span class="pumr-tech-label">WordPress</span>
                        <span class="pumr-tech-tag pumr-tag-<?php echo self::bool_class($row['is_wordpress']); ?>"><?php echo esc_html(self::bool_label($row['is_wordpress'])); ?></span>
                    </div>
                    <div class="pumr-tech-item">
                        <span class="pumr-tech-label">Google Analytics</span>
                        <span class="pumr-tech-tag pumr-tag-<?php echo self::bool_class($row['has_google_analytics']); ?>"><?php echo esc_html(self::bool_label($row['has_google_analytics'])); ?></span>
                    </div>
                    <div class="pumr-tech-item">
                        <span class="pumr-tech-label">CDN</span>
                        <span class="pumr-tech-tag pumr-tag-<?php echo self::bool_class($row['uses_cdn']); ?>"><?php echo esc_html(self::bool_label($row['uses_cdn'])); ?></span>
                    </div>
                    <div class="pumr-tech-item">
                        <span class="pumr-tech-label">Modern Framework</span>
                        <span class="pumr-tech-tag pumr-tag-<?php echo self::bool_class($row['uses_modern_framework']); ?>"><?php echo esc_html(self::bool_label($row['uses_modern_framework'])); ?></span>
                    </div>
                    <?php if (!empty(trim($row['frameworks']))) : ?>
                    <div class="pumr-tech-item pumr-tech-item--full">
                        <span class="pumr-tech-label">Frameworks</span>
                        <span class="pumr-tech-tag"><?php echo esc_html($row['frameworks']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty(trim($row['analytics_tools']))) : ?>
                    <div class="pumr-tech-item pumr-tech-item--full">
                        <span class="pumr-tech-label">Analytics Tools</span>
                        <span class="pumr-tech-tag"><?php echo esc_html($row['analytics_tools']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty(trim($row['cdn_providers']))) : ?>
                    <div class="pumr-tech-item pumr-tech-item--full">
                        <span class="pumr-tech-label">CDN Providers</span>
                        <span class="pumr-tech-tag"><?php echo esc_html($row['cdn_providers']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ============ CONTENT & ADMISSIONS ============ -->
            <div class="pumr-rpt-section">
                <h3 class="pumr-rpt-heading" style="margin:0px 0px 30px !important;padding:0px !important;">Content &amp; Admissions</h3>
                <div class="pumr-content-row">
                    <div class="pumr-stat-grid pumr-stat-grid--3">
                        <div class="pumr-stat-card pumr-stat-card--compact">
                            <span class="pumr-stat-value"><?php echo esc_html(self::value_or_na($row['total_website_pages'])); ?></span>
                            <span class="pumr-stat-label">Website Pages</span>
                        </div>
                        <div class="pumr-stat-card pumr-stat-card--compact">
                            <span class="pumr-stat-value"><?php echo esc_html(self::value_or_na($row['entry_points'])); ?></span>
                            <span class="pumr-stat-label">Entry Points</span>
                        </div>
                        <div class="pumr-stat-card pumr-stat-card--compact">
                            <span class="pumr-stat-value"><?php echo esc_html(self::value_or_na($row['categories_found'])); ?></span>
                            <span class="pumr-stat-label">Categories Found</span>
                        </div>
                    </div>
                    <div class="pumr-checklist">
                        <h4 class="pumr-checklist-title" style="margin:0px 0px 30px !important;padding:0px !important;text-align: left;">Admissions Information Coverage</h4>
                        <?php foreach ($checklist as $label => $val) : ?>
                        <div class="pumr-check-row">
                            <span class="pumr-check-icon"><?php echo self::bool_icon($val); ?></span>
                            <span class="pumr-check-text"><?php echo esc_html($label); ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- ============ COMPETITOR ANALYSIS ============ -->
            <div class="pumr-rpt-section pumr-rpt-section-last">
                <h3 class="pumr-rpt-heading" style="margin:0px 0px 30px !important;padding:0px !important;">Competitor Analysis</h3>
                <?php if (!empty($competitors)) : ?>
                <p class="pumr-rpt-sub" style="padding-bottom: 30px;">Top competitor: <strong><?php echo esc_html(self::value_or_na($row['top_competitor'])); ?></strong> &bull; <?php echo esc_html(self::value_or_na($row['competitor_count'])); ?> competitors tracked</p>
                <!-- <div class="pumr-chart-container pumr-chart-container--competitors">
                    <canvas id="pumr-chart-competitors" style="height: auto; width: 100%;"></canvas>
                </div> -->
                <div class="pumr-table_outer">
                    <table class="pumr-table pumr-table_collapse pumr-competitor-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Competitor</th>
                                <th>Match Score</th>
                                <!-- <th>Tier</th> -->
                                <th>Admission Score</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($competitors as $c) : ?>
                            <tr>
                                <td data-label="#"><?php echo esc_html($c['rank']); ?></td>
                                <td data-label="Competitor"><?php echo esc_html(self::value_or_na($c['name'])); ?></td>
                                <td data-label="Match Score"><?php echo esc_html(self::value_or_na($c['match_score'])); ?></td>
                                <!-- <td data-label="Tier"><span class="pumr-tier-badge pumr-tier-badge--sm pumr-tier-<?php //echo esc_attr(self::get_tier_class($c['tier'])); ?>"><?php //echo esc_html(self::value_or_na($c['tier'])); ?></span></td> -->
                                <td data-label="Admission Score"><?php echo esc_html(self::value_or_na($c['admission_score'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else : ?>
                    <p class="pumr-muted">No competitor data available.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private static function bool_label($val) {
        $v = strtolower(trim($val));
        if ($v === 'yes' || $v === '1' || $v === 'true') return 'Yes';
        if ($v === 'no' || $v === '0' || $v === 'false') return 'No';
        return self::value_or_na($val);
    }

    private static function bool_class($val) {
        $v = strtolower(trim($val));
        if ($v === 'yes' || $v === '1' || $v === 'true') return 'yes';
        return 'no';
    }

    private static function bool_icon($val) {
        $v = strtolower(trim($val));
        if ($v === 'yes' || $v === '1' || $v === 'true') return '✅';
        return '❌';
    }

    private static function render_section($title, $rows) {
        ob_start();
        ?>
        <div class="pumr-section">
            <h3 style="margin:0px 0px 30px !important;padding:0px !important;"><?php echo esc_html($title); ?></h3>
            <div class="pumr-table_outer">
            <table class="pumr-table top_table">
                <tbody>
                    <?php foreach ($rows as $label => $value) : ?>
                        <tr>
                            <th><?php echo esc_html($label); ?></th>
                            <td><?php echo self::format_value_html($label, $value); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private static function format_value_html($label, $value) {
        if (strtolower($label) === 'website') {
            return self::format_website($value);
        }

        return esc_html(self::value_or_na($value));
    }

    private static function value_or_na($value) {
        $value = is_string($value) ? trim($value) : $value;
        if ($value === '' || $value === null) {
            return 'N/A';
        }
        return $value;
    }

    private static function format_website($url) {
        $url = is_string($url) ? trim($url) : '';
        if ($url === '') {
            return esc_html('N/A');
        }
        $safe_url = esc_url($url);
        $label = esc_html($url);
        return '<a href="' . $safe_url . '" target="_blank" rel="noopener">' . $label . '</a>';
    }

    private static function build_brand_css($brand) {
        if (empty($brand) || !is_array($brand)) {
            return '';
        }

        $primary = isset($brand['primary']) ? sanitize_hex_color($brand['primary']) : '';
        $accent = isset($brand['accent']) ? sanitize_hex_color($brand['accent']) : '';
        $soft = isset($brand['soft']) ? sanitize_hex_color($brand['soft']) : '';
        $border = isset($brand['border']) ? sanitize_hex_color($brand['border']) : '';
        $text = isset($brand['text']) ? sanitize_hex_color($brand['text']) : '';
        $muted = isset($brand['muted']) ? sanitize_hex_color($brand['muted']) : '';

        $vars = array();
        if ($primary) {
            $vars[] = '--pumr-brand-primary:' . $primary;
        }
        if ($accent) {
            $vars[] = '--pumr-brand-accent:' . $accent;
        }
        if ($soft) {
            $vars[] = '--pumr-brand-soft:' . $soft;
        }
        if ($border) {
            $vars[] = '--pumr-brand-border:' . $border;
        }
        if ($text) {
            $vars[] = '--pumr-brand-text:' . $text;
        }
        if ($muted) {
            $vars[] = '--pumr-brand-muted:' . $muted;
        }

        if (empty($vars)) {
            return '';
        }

        return '.pumr-report-card{' . implode(';', $vars) . ';}';
    }

    public static function extract_domains($url) {
        $domains = array();
        $url = is_string($url) ? trim($url) : '';
        if ($url === '') {
            return $domains;
        }

        $parts = preg_split('/[\s,;]+/', $url);
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }

            $candidate = $part;
            if (strpos($candidate, 'http://') !== 0 && strpos($candidate, 'https://') !== 0) {
                $candidate = 'http://' . $candidate;
            }

            $host = parse_url($candidate, PHP_URL_HOST);
            if (!$host) {
                continue;
            }

            $host = strtolower($host);
            $host = preg_replace('/^www\./', '', $host);
            $domains[] = $host;
        }

        return array_values(array_unique($domains));
    }

    public static function email_matches_domains($email, $domains) {
        $email = sanitize_email($email);
        if ($email === '') {
            return false;
        }

        $email_domain = strtolower(substr(strrchr($email, '@'), 1));
        $email_domain = preg_replace('/^www\./', '', $email_domain);

        if ($email_domain === '') {
            return false;
        }

        foreach ($domains as $domain) {
            $domain = strtolower($domain);
            if ($email_domain === $domain) {
                return true;
            }
            if (substr($email_domain, -strlen('.' . $domain)) === '.' . $domain) {
                return true;
            }
        }

        return false;
    }
}
