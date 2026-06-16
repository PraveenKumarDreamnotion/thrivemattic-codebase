<?php

if (!defined('ABSPATH')) {
    exit;
}

class PUMR_College_Frontend {
    private static $shortcode_used = false;
    private static $session_token = '';
    private static $session_cookie = 'pumr_college_session';

    public static function init() {
        add_action('init', array(__CLASS__, 'ensure_session'), 1);
        add_action('init', array(__CLASS__, 'register_rewrite_rules'));
        add_filter('query_vars', array(__CLASS__, 'register_query_vars'));
        add_filter('the_posts', array(__CLASS__, 'detect_shortcode'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
        add_shortcode('search_college_and_report_card', array(__CLASS__, 'render_shortcode'));
        add_filter('document_title_parts', array(__CLASS__, 'filter_report_page_title'));
        add_action('wp_head', array(__CLASS__, 'report_page_meta'));
    }

    public static function register_rewrite_rules() {
        $parent_slug = defined('PUMR_COLLEGE_PARENT_PAGE_SLUG') ? PUMR_COLLEGE_PARENT_PAGE_SLUG : 'nirf-college-list';
        add_rewrite_rule(
            preg_quote($parent_slug, '/') . '/([^/]+)-digital-marketing-report-card/?$',
            'index.php?pagename=' . $parent_slug . '&pumr_college_slug=$matches[1]',
            'top'
        );
    }

    public static function register_query_vars($vars) {
        $vars[] = 'pumr_college_slug';
        return $vars;
    }

    public static function get_college_slug_from_query() {
        $slug = get_query_var('pumr_college_slug', '');
        return sanitize_title($slug);
    }

    public static function filter_report_page_title($title_parts) {
        $slug = self::get_college_slug_from_query();
        if ($slug === '') {
            return $title_parts;
        }

        $row = self::get_college_row_by_slug($slug);
        if (empty($row)) {
            $title_parts['title'] = 'College Not Found';
            return $title_parts;
        }

        $title_parts['title'] = esc_html($row['university_name']) . ' Marketing Report Card';
        return $title_parts;
    }

    public static function report_page_meta() {
        $slug = self::get_college_slug_from_query();
        if ($slug === '') {
            return;
        }

        $row = self::get_college_row_by_slug($slug);
        if (empty($row)) {
            return;
        }

        $name = esc_attr($row['university_name']);
        $description = 'Digital marketing report card for ' . $name . '. View admission scores, AI visibility, lighthouse metrics, competitor analysis and more.';
        echo '<meta name="description" content="' . esc_attr($description) . '" />' . "\n";

        $parent_slug = defined('PUMR_COLLEGE_PARENT_PAGE_SLUG') ? PUMR_COLLEGE_PARENT_PAGE_SLUG : 'nirf-college-list';
        $canonical = home_url('/' . $parent_slug . '/' . $slug . '-digital-marketing-report-card/');
        echo '<link rel="canonical" href="' . esc_url($canonical) . '" />' . "\n";
    }

    private static function get_college_row_by_slug($slug) {
        global $wpdb;
        $table = PUMR_College_DB::table_name();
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
            if (has_shortcode($post->post_content, 'search_college_and_report_card')) {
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
        wp_enqueue_script('pumr-college-frontend', PUMR_PLUGIN_URL . 'assets/js/pumr-college-frontend.js', array(), PUMR_VERSION, true);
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

        $cf7_form_id = (int) apply_filters('pumr_college_cf7_form_id', defined('PUMR_COLLEGE_CF7_FORM_ID') ? PUMR_COLLEGE_CF7_FORM_ID : (defined('PUMR_CF7_FORM_ID') ? PUMR_CF7_FORM_ID : 0));
        $form_selector = $cf7_form_id ? '[data-wpcf7-id="' . $cf7_form_id . '"]' : '.wpcf7';

        $college_slug = self::get_college_slug_from_query();
        $parent_slug = defined('PUMR_COLLEGE_PARENT_PAGE_SLUG') ? PUMR_COLLEGE_PARENT_PAGE_SLUG : 'nirf-college-list';

        wp_localize_script('pumr-college-frontend', 'pumrCollegeFrontend', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('pumr_college_frontend'),
            'pdfNonce' => wp_create_nonce('pumr_college_pdf'),
            'cf7FormId' => $cf7_form_id,
            'cf7FormSelector' => $form_selector,
            'sessionToken' => self::get_session_token(),
            'isReportPage' => ($college_slug !== ''),
            'collegeSlug' => $college_slug,
            'baseUrl' => home_url('/' . $parent_slug . '/'),
            'reportSuffix' => '-digital-marketing-report-card',
            'messages' => array(
                'selectCollege' => 'Please select a college first.',
                'searching' => 'Searching...',
                'noResults' => 'No results found.',
            ),
        ));
    }

    private static function build_brand_css($colors) {
        $css = ':root {';
        foreach ($colors as $name => $hex) {
            $css .= '--pumr-color-' . $name . ': ' . esc_attr($hex) . ';';
        }
        $css .= '}';
        return $css;
    }

    private static function normalize_row_for_shared_renderer($row) {
        if (!is_array($row)) {
            return $row;
        }

        $normalized = $row;
        $type = isset($normalized['university_type']) ? trim((string) $normalized['university_type']) : '';

        if ($type !== '') {
            if (strtolower($type) === 'private') {
                $normalized['university_type'] = 'Private College';
            } elseif (strtolower($type) === 'public') {
                $normalized['university_type'] = 'Public College';
            } elseif (stripos($type, 'university') !== false) {
                $normalized['university_type'] = str_ireplace('University', 'College', $type);
            }
        }

        return $normalized;
    }

    private static function localize_shared_report_copy($html) {
        return str_replace(
            'Whether the university appears in top 3 search results',
            'Whether the college appears in top 3 search results',
            $html
        );
    }

    public static function render_shortcode($atts) {
        self::$shortcode_used = true;

        $college_slug = self::get_college_slug_from_query();
        $is_report_page = ($college_slug !== '');

        if ($is_report_page) {
            return self::render_report_card_page($college_slug);
        }

        return self::render_search_page();
    }

    private static function render_search_page() {
        $cf7_shortcode = apply_filters('pumr_college_cf7_shortcode', defined('PUMR_COLLEGE_CF7_SHORTCODE') ? PUMR_COLLEGE_CF7_SHORTCODE : (defined('PUMR_CF7_SHORTCODE') ? PUMR_CF7_SHORTCODE : ''));
        $cf7_output = '';

        if ($cf7_shortcode && shortcode_exists('contact-form-7')) {
            $cf7_output = do_shortcode($cf7_shortcode);
        } else {
            $cf7_output = '<p>Contact Form 7 is required to unlock the full report.</p>';
        }

        ob_start();
        ?>
        <div class="pumr-report-card college-report-card" data-session="<?php echo esc_attr(self::get_session_token()); ?>" style="background: transparent;border: 0;box-shadow: inherit;">
            <div class="wp-block-group">
                <div class="wp-block-columns tm-container" style="padding: 0;">
                    <div class="wp-block-column">
                        <!-- 1. Search Block -->
                        <div class="wp-block-group tm-form-card" style="background: transparent !important;padding: 0px !important;border: 0 !important;box-shadow: inherit;">
                            <div class="wp-block-group__inner-container">
                                <div class="pumr-search" style="margin: 0;background: transparent;border: 0;padding: 0;">
                                    <h1 class="wp-block-heading page__title">124 colleges in the <mark class="tm-highlight">2026 study</mark></h1>
                                    <p class="page__intro wp-block-paragraph tm-context" style="margin-bottom: 8px;">
                                    Every NIRF-ranked college, engineering institute, and management school included in our digital presence research. Find yours.
                                    </p>
                                    <input type="text" class="search-box" id="search" placeholder="Search by college name, city, or state..." style="width:100%; padding: 14px 20px; font-family: var(--font-body); font-size: 16px; border: 1px solid var(--border-light); border-radius: 8px;">
                                    <div class="pumr-search-status" style="margin-top: 8px; font-size: 13px; color: var(--text-muted); text-align: center;">
                                    <div class="search-count tm-context" id="count" style="font-weight: 600;margin-bottom: 8px !important;text-align: left;">
                                    Showing all 124 institutions
                                    </div>
                                    <p class="page__meta wp-block-paragraph tm-context" style="text-align: left;">
                                    NIRF 2024 rankings &middot; 3 categories &middot; 25 states &middot; Published April 2026
                                    </p>
                                </div>
                                    <ul class="pumr-search-results" style="padding: 0px !important;list-style: none;margin: 8px 0 0 0;background: #fff;max-height: 300px;overflow-y: auto;border-radius:8px;box-shadow:var(--shadow-md); position: relative; z-index: 10;"></ul>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Sample Report Card -->
                        <div class="pumr-sample-preview" style="max-width: 1080px; margin: 0 auto;">
                            <div class="wp-block-group tm-bg-cream pumr-sample-card Sample_Report_Card" style="padding: 40px; border-radius: 12px; box-shadow: var(--shadow-sm);">
                                <div class="wp-block-group__inner-container">
                                    <div class="wp-block-group" style="margin-bottom: 32px; text-align: center;">
                                        <p class="tm-section-label" style="text-align: left;">Sample Report Card</p>
                                        <h3 class="wp-block-heading tm-section-title" style="text-align: left;">College Name</h3>
                                        <p class="tm-section-desc" style="text-align: left;">Private College &bull; City, State</p>
                                    </div>

                                    <div class="wp-block-columns">
                                        <div class="wp-block-column pumr-sample-grades_left" style="flex-basis: 66.66%;">
                                            <div class="wp-block-group">
                                                <div class="pumr-sample-grade-row" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; padding-bottom:16px; border-bottom:1px solid var(--border-light);">
                                                    <div class="pumr-sample-grade-info" style="flex:inherit;">
                                                        <h4 class="wp-block-heading" style="text-align: left;">Digital Presence</h4>
                                                        <span class="tm-context" style="text-align: left;">Overall online visibility and discoverability</span>
                                                        </div>
                                                        <div class="sample-grade-bar" style="display: flex;align-items: center;gap: 10px;">
                                                    <span class="tm-badge tm-badge-olive" style="min-width: 44px;">B+</span>
                                                    <div class="pumr-sample-grade-bar" style="margin-left:16px; text-align:right; width: 120px;">
                                                        <span class="pumr-sample-grade-score" style="font-weight:700; font-family:var(--font-display);">78/100</span>
                                                        <div class="pumr-sample-progress" style="width:100%; height:6px; background:#e5e7eb; border-radius:3px; overflow:hidden; margin-top:4px;"><div class="pumr-sample-progress__fill" style="width:78%; height:100%; background:var(--olive);"></div></div>
                                                    </div>
                                                    </div>
                                                </div>
                                                <div class="pumr-sample-grade-row" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; padding-bottom:16px; border-bottom:1px solid var(--border-light);">
                                                    <div class="pumr-sample-grade-info" style="flex:inherit;">
                                                        <h4 class="wp-block-heading" style="text-align: left;">AI Visibility</h4>
                                                        <span class="tm-context" style="text-align: left;">Visibility in AI tools like ChatGPT</span>
                                                    </div>
                                                    <div class="sample-grade-bar" style="display: flex;align-items: center;gap: 10px;">
                                                    <span class="tm-badge tm-badge-outline" style="min-width: 44px;">C+</span>
                                                    <div class="pumr-sample-grade-bar" style="margin-left:16px; text-align:right; width: 120px;">
                                                        <span class="pumr-sample-grade-score" style="font-weight:700; font-family:var(--font-display);">65/100</span>
                                                        <div class="pumr-sample-progress" style="width:100%; height:6px; background:#e5e7eb; border-radius:3px; overflow:hidden; margin-top:4px;"><div class="pumr-sample-progress__fill" style="width:65%; height:100%; background:#d97706;"></div></div>
                                                    </div>
                                                    </div>
                                                </div>
                                                <div class="pumr-sample-grade-row" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; padding-bottom:16px; border-bottom:1px solid var(--border-light);">
                                                    <div class="pumr-sample-grade-info" style="flex:inherit;">
                                                        <h4 class="wp-block-heading" style="text-align: left;">Technical Performance</h4>
                                                        <span class="tm-context" style="text-align: left;">Website technical health and SEO</span>
                                                    </div>
                                                    <div class="sample-grade-bar" style="display: flex;align-items: center;gap: 10px;">
                                                    <span class="tm-badge tm-badge-olive"  style="min-width: 44px;">B</span>
                                                    <div class="pumr-sample-grade-bar" style="margin-left:16px; text-align:right; width: 120px;">
                                                        <span class="pumr-sample-grade-score" style="font-weight:700; font-family:var(--font-display);">82/100</span>
                                                        <div class="pumr-sample-progress" style="width:100%; height:6px; background:#e5e7eb; border-radius:3px; overflow:hidden; margin-top:4px;"><div class="pumr-sample-progress__fill" style="width:82%; height:100%; background:var(--olive);"></div></div>
                                                    </div>
                                                    </div>
                                                </div>
                                                <div class="pumr-sample-grade-row" style="display:flex; justify-content:space-between; align-items:center;">
                                                    <div class="pumr-sample-grade-info" style="flex:inherit;">
                                                        <h4 class="wp-block-heading" style="text-align: left;">Admission Flow</h4>
                                                        <span class="tm-context" style="text-align: left;">Quality of admission information and process</span>
                                                    </div>
                                                    <div class="sample-grade-bar" style="display: flex;align-items: center;gap: 10px;">
                                                    <span class="tm-badge tm-badge-charcoal" style="min-width: 44px;">D+</span>
                                                    <div class="pumr-sample-grade-bar" style="margin-left:16px; text-align:right; width: 120px;">
                                                        <span class="pumr-sample-grade-score" style="font-weight:700; font-family:var(--font-display);">45/100</span>
                                                        <div class="pumr-sample-progress" style="width:100%; height:6px; background:#e5e7eb; border-radius:3px; overflow:hidden; margin-top:4px;"><div class="pumr-sample-progress__fill" style="width:45%; height:100%; background:var(--charcoal);"></div></div>
                                                    </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="wp-block-column pumr-sample-grades_right" style="flex-basis: 33.33%; border-left:1px solid var(--border-light); padding-left: 32px; text-align: right;">
                                            <div class="pumr-sample-summary" style="margin-bottom: 24px;align-items: flex-start;flex-wrap: wrap;">
                                                <div style="margin-bottom:16px;text-align: left;">
                                                    <span class="tm-section-label" style="display:block; margin-bottom:4px;">Overall Grade</span>
                                                    <span class="tm-badge tm-badge-olive" style="font-size:24px !important; padding:8px 16px !important;">B</span>
                                                </div>
                                                <div>
                                                    <span class="tm-section-label" style="display:block; margin-bottom:4px;">Class Rank</span>
                                                    <span style="font-family:var(--font-display); font-size:20px; font-weight:600; color:var(--charcoal);">#24 / 150</span>
                                                    <span class="tm-context" style="display:block;">Top 16%</span>
                                                </div>
                                            </div>
                                            <div class="pumr-sample-comment">
                                                <p class="tm-context">Good overall digital performance with strong technical foundations. Priority improvement areas: admission content depth and AI discoverability.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Real Preview Column -->
                        <div class="wp-block-columns" style="justify-content: center;    margin-bottom: 0;">
                            <div class="wp-block-column pumr-preview-col" style="flex-basis: 100%; max-width: 800px; margin: 0 auto;">
                                <div class="pumr-preview is-hidden" aria-hidden="true" id="pumr-preview">
                                    <div class="pumr-preview-content">
                                        <p>Select a college to see a preview.</p>
                                    </div>
                                </div>

                                <div class="wp-block-group pumr-gated is-hidden" aria-hidden="true" style="text-align: center; padding: 40px 0;">
                                    <div class="wp-block-button">
                                        <button class="wp-block-button__link wp-element-button pumr-unlock-button" type="button" style="background:transparent; color:var(--charcoal); font-family:var(--font-body); font-weight:700; border:none; cursor:pointer; width:auto;">View Report Card</button>
                                    </div>
                                    <div class="pumr-validation-message" aria-live="polite" style="margin: 16px 0; color: var(--text-muted);"></div>
                                </div>

                                <div class="wp-block-group tm-form-card pumr-cf7-wrapper is-hidden" style="margin-top: 32px; padding: 32px; background: #fff; border-radius: 12px; box-shadow: var(--shadow-sm);">
                                    <?php echo $cf7_output; ?>
                                </div>
                            </div>
                        </div>

                        <div class="pumr-full-report is-hidden">
                            <div class="pumr-full-content"></div>
                            <div style="text-align:center; margin-top:40px;">
                                <div class="wp-block-button tm-btn-secondary">
                                    <a class="wp-block-button__link wp-element-button pumr-download" href="#" target="_blank" rel="noopener">Download Full Report (PDF)</a>
                                </div>
                            </div>
                        </div>

                        <div class="wp-block-group pumr-top-universities-container" style="border: 0;box-shadow: inherit;background: transparent;padding: 0;">
                            <div class="wp-block-group__inner-container">
                                <h2 class="wp-block-heading tm-section-title" style="text-align:left; margin-bottom:32px;">Digital Presence & Admission Readiness Ranking</h2>
                                <figure class="wp-block-table tm-compare-table pumr-table_outer" style="max-width: inherit !important;padding: 0px !important;">
                                    <table class="pumr-top-universities-table pumr-top-college-table">
                                        <thead>
                                            <tr>
                                                <th style="font-size: 14px !important;">College Name</th>
                                                <th style="font-size: 14px !important;">Location</th>
                                                <th style="font-size: 14px !important;">Rank</th>
                                                <th style="font-size: 14px !important;">Report Card</th>
                                            </tr>
                                        </thead>
                                        <tbody class="pumr-top-universities-tbody">
                                            <tr>
                                                <td colspan="4" style="text-align: center; padding: 20px;">Loading colleges...</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </figure>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private static function render_report_card_page($college_slug) {
        $row = self::get_college_row_by_slug($college_slug);
        $parent_slug = defined('PUMR_COLLEGE_PARENT_PAGE_SLUG') ? PUMR_COLLEGE_PARENT_PAGE_SLUG : 'nirf-college-list';
        $back_url = home_url('/' . $parent_slug . '/');

        if (empty($row)) {
            ob_start();
            ?>
            <div class="college-report-card wp-block-group tm-section pumr-report-card pumr-report-card--dedicated" data-session="<?php echo esc_attr(self::get_session_token()); ?>" style="background: transparent;border: none;box-shadow: inherit;">
                <div class="wp-block-group__inner-container tm-container" style="text-align:center; padding: 80px 0;">
                    <div class="pumr-not-found">
                        <h2 class="wp-block-heading tm-section-title" style="margin-bottom:24px;">College Not Found</h2>
                        <p class="tm-context" style="margin-bottom:32px;">The college you are looking for could not be found in our database.</p>
                        <div class="wp-block-button tm-btn-primary">
                            <a href="<?php echo esc_url($back_url); ?>" class="wp-block-button__link wp-element-button">Search for a College</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php
            return ob_get_clean();
        }

        $cf7_shortcode = apply_filters('pumr_college_cf7_shortcode', defined('PUMR_COLLEGE_CF7_SHORTCODE') ? PUMR_COLLEGE_CF7_SHORTCODE : (defined('PUMR_CF7_SHORTCODE') ? PUMR_CF7_SHORTCODE : ''));
        $cf7_output = '';

        if ($cf7_shortcode && shortcode_exists('contact-form-7')) {
            $cf7_output = do_shortcode($cf7_shortcode);
        } else {
            $cf7_output = '<p class="tm-context">Contact Form 7 is required to unlock the full report.</p>';
        }

        $college_name = esc_html($row['university_name']);

        ob_start();
        ?>
        <div class="college-report-card pumr-report-card pumr-report-card--dedicated" data-session="<?php echo esc_attr(self::get_session_token()); ?>" data-college-slug="<?php echo esc_attr($college_slug); ?>">
            <div class="pumr-report-page-header">
                <h1 class="pumr-report-page-title" style="margin:0px 0px 30px !important;padding:0px !important;"><?php echo $college_name; ?> Marketing Report Card</h1>
            </div>

            <div class="pumr-main-row">
                <div class="pumr-preview-col" style="flex:1 1 50%;">
                    <div class="pumr-preview" aria-hidden="false" id="pumr-preview">
                        <div class="pumr-preview-content">
                            <p class="pumr-muted">Loading preview...</p>
                        </div>
                    </div>

                    <div class="pumr-gated is-hidden" aria-hidden="true">
                        <button class="button button-primary pumr-unlock-button" type="button">Access full report card</button>
                        <p>Please use your official email ID to access the report</p>
                    </div>
                    <div class="pumr-validation-message" aria-live="polite" style="margin: 20px !important;"></div>

                    <div class="pumr-cf7-wrapper is-hidden">
                        <?php echo $cf7_output; ?>
                    </div>
                </div>
            </div>

            <div class="pumr-full-report is-hidden">
                <div class="pumr-full-content"></div>
                <a class="button pumr-download color-white" href="#" target="_blank" rel="noopener">Download Full Report (PDF)</a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private static function value_or_na($val) {
        if ($val === null || $val === '') return 'N/A';
        return $val;
    }

    private static function format_website($url) {
        $url = trim($url);
        if ($url === '') return 'N/A';
        $host = parse_url($url, PHP_URL_HOST);
        return $host ? $host : $url;
    }

    public static function render_preview_html($row) {
        return PUMR_Frontend::render_preview_html(self::normalize_row_for_shared_renderer($row));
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

    public static function extract_domains($url) {
        $domains = array();
        if (!$url) return $domains;
        
        $host = parse_url($url, PHP_URL_HOST);
        if (!$host) {
            $url_with_scheme = 'http://' . ltrim($url, '/');
            $host = parse_url($url_with_scheme, PHP_URL_HOST);
        }
        
        if ($host) {
            $host = strtolower(trim($host));
            if (strpos($host, 'www.') === 0) {
                $host = substr($host, 4);
            }
            $domains[] = $host;
            
            // Also include root domain if it's a subdomain
            $parts = explode('.', $host);
            if (count($parts) > 2) {
                $root = implode('.', array_slice($parts, -2));
                $domains[] = $root;
            }
        }
        return array_unique($domains);
    }

    public static function email_matches_domains($email, $domains) {
        if (!$email || empty($domains)) return false;
        
        $parts = explode('@', $email);
        if (count($parts) !== 2) return false;
        
        $email_domain = strtolower(trim($parts[1]));
        
        foreach ($domains as $domain) {
            if ($email_domain === $domain || str_ends_with($email_domain, '.' . $domain)) {
                return true;
            }
        }
        return false;
    }

    public static function render_full_report_html($row) {
        return self::localize_shared_report_copy(
            PUMR_Frontend::render_full_report_html(self::normalize_row_for_shared_renderer($row))
        );

        $utype_raw = isset($row['university_type']) ? (is_string($row['university_type']) ? trim($row['university_type']) : $row['university_type']) : '';
        if (is_string($utype_raw) && strtolower($utype_raw) === 'private') {
            $utype_display = 'Private College';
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
        <div class="college-report-card wp-block-group pumr-full-card pumr-full-v2"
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
             data-chart-competitors="<?php echo esc_attr($comp_chart_data); ?>"
             style="max-width: 1000px; margin: 0 auto; margin-top: 48px;">

            <!-- ============ HERO ============ -->
            <div class="wp-block-group tm-bg-charcoal" style="padding: 40px; margin-bottom: 40px; border-radius: 12px;">
                <div class="wp-block-group__inner-container">
                    <p class="tm-section-desc-light" style="margin:0; opacity:0.8; color:var(--white);"><?php echo esc_html($utype_display); ?> &bull; <?php echo esc_html(self::value_or_na($row['city'])); ?>, <?php echo esc_html(self::value_or_na($row['state'])); ?> &bull; <?php echo self::format_website($row['website_url']); ?></p>
                </div>
            </div>

            <!-- ============ GRADES TABLE ============ -->
            <div class="wp-block-group pumr-rpt-section" style="margin-bottom: 48px;">
                <div class="wp-block-columns" style="background:var(--cream); padding:32px; border-radius:12px; box-shadow:var(--shadow-sm);">
                    <div class="wp-block-column pumr-sample-grades_left" style="flex-basis: 66.66%; padding-right:24px;">
                        <div class="wp-block-group">
                            <?php foreach ($grade_sections as $gs) : 
                                $badge_class = ($gs['tier'] == 'excellent' || $gs['tier'] == 'good') ? 'tm-badge-olive' : (($gs['tier'] == 'fair') ? 'tm-badge-outline' : 'tm-badge-charcoal');
                                $bar_color = ($gs['tier'] == 'excellent' || $gs['tier'] == 'good') ? 'var(--olive)' : (($gs['tier'] == 'fair') ? '#d97706' : 'var(--charcoal)');
                            ?>
                            <div class="pumr-sample-grade-row" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; padding-bottom:16px; border-bottom:1px solid var(--border-light);">
                                <div class="pumr-sample-grade-info" style="flex:1;">
                                    <h4 class="wp-block-heading" style="margin:0; font-size:16px; font-weight:600; font-family:var(--font-heading);"><?php echo esc_html($gs['title']); ?></h4>
                                    <span class="tm-context" style="font-size:13px;"><?php echo esc_html($gs['desc']); ?></span>
                                </div>
                                <span class="tm-badge <?php echo esc_attr($badge_class); ?>"><?php echo esc_html($gs['grade']); ?></span>
                                <div class="pumr-sample-grade-bar" style="margin-left:16px; text-align:right; width:100px;">
                                    <span class="pumr-sample-grade-score" style="font-weight:700; font-family:var(--font-display);"><?php echo esc_html(round($gs['score'])); ?>/100</span>
                                    <div class="pumr-sample-progress" style="width:100%; height:6px; background:#e5e7eb; border-radius:3px; overflow:hidden; margin-top:4px;">
                                        <div class="pumr-sample-progress__fill" style="width:<?php echo min(100, round($gs['score'])); ?>%; height:100%; background:<?php echo esc_attr($bar_color); ?>;"></div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="wp-block-column pumr-sample-grades_right" style="flex-basis: 33.33%; border-left:1px solid var(--border-light); padding-left:24px;">
                        <div class="pumr-sample-summary" style="margin-bottom: 24px;">
                            <div style="margin-bottom:16px;">
                                <?php $overall_badge_class = ($overall_tier == 'excellent' || $overall_tier == 'good') ? 'tm-badge-olive' : (($overall_tier == 'fair') ? 'tm-badge-outline' : 'tm-badge-charcoal'); ?>
                                <span class="tm-section-label" style="display:block; margin-bottom:4px;">Overall Grade</span>
                                <span class="tm-badge <?php echo esc_attr($overall_badge_class); ?>" style="font-size:24px; padding:8px 16px;"><?php echo esc_html($overall_grade); ?></span>
                            </div>
                            <div>
                                <span class="tm-section-label" style="display:block; margin-bottom:4px;">Class Rank</span>
                                <span style="font-family:var(--font-display); font-size:20px; font-weight:600; color:var(--charcoal);">#<?php echo esc_html($rank); ?></span>
                                <?php if ($percentile !== 'N/A') : ?>
                                    <span class="tm-context" style="display:block;">Top <?php echo esc_html($percentile); ?>%</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Evaluator comment -->
                        <div class="pumr-sample-comment">
                            <p class="tm-context" style="margin: 0px !important;padding: 0px !important;"><?php
                                echo esc_html($name); ?> scores an overall grade of <strong><?php echo esc_html($overall_grade); ?></strong> (<?php echo esc_html($overall_score); ?>/100).
                                <?php if ($lh_overall >= 70) : ?>Strong technical foundations with good website performance.<?php else : ?>Website technical performance needs improvement.<?php endif; ?>
                                <?php if ($ai_vis >= 60) : ?>Good AI visibility across major platforms.<?php else : ?>AI discoverability is a priority improvement area.<?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============ SCORE OVERVIEW ΓÇö Key Highlights ============ -->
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
            <div class="wp-block-group pumr-rpt-section" style="margin-bottom: 48px;">
                <h3 class="wp-block-heading tm-section-title" style="margin-bottom:24px;">Score Overview</h3>
                <div class="wp-block-columns" style="align-items: center;">
                    <!-- Overall Score Hero -->
                    <div class="wp-block-column" style="flex-basis: 30%; text-align:center; padding:32px; background:var(--white); border-radius:12px; border:1px solid var(--border-light); box-shadow:var(--shadow-sm);">
                        <?php $ring_color = ($overall_tier == 'excellent' || $overall_tier == 'good') ? 'var(--olive)' : (($overall_tier == 'fair') ? '#d97706' : 'var(--charcoal)'); ?>
                        <div class="pumr-score-ring" style="position:relative; width:120px; height:120px; margin:0 auto 16px;">
                            <svg viewBox="0 0 120 120" style="width:100%; height:100%;">
                                <circle cx="60" cy="60" r="52" fill="none" stroke="#e5e7eb" stroke-width="8"/>
                                <circle cx="60" cy="60" r="52" fill="none" stroke="<?php echo esc_attr($ring_color); ?>" stroke-width="8" stroke-linecap="round"
                                    stroke-dasharray="<?php echo round(326.7 * $overall_score / 100); ?> 326.7"
                                    transform="rotate(-90 60 60)"/>
                            </svg>
                            <div class="pumr-score-ring-inner" style="position:absolute; top:50%; left:50%; transform:translate(-50%, -50%); text-align:center;">
                                <span class="tm-badge <?php echo esc_attr($overall_badge_class); ?>" style="display:block; margin-bottom:4px;"><?php echo esc_html($overall_grade); ?></span>
                                <span style="font-family:var(--font-display); font-weight:700; font-size:16px;"><?php echo esc_html($overall_score); ?>/100</span>
                            </div>
                        </div>
                        <div class="pumr-score-hero-meta">
                            <span class="tm-section-label" style="display:block; margin-bottom:4px;">Overall Score</span>
                            <span class="tm-context">#<?php echo esc_html($rank); ?> Rank <?php if ($percentile !== 'N/A') : ?>&middot; Top <?php echo esc_html($percentile); ?>%<?php endif; ?></span>
                        </div>
                    </div>

                    <!-- Key Highlights -->
                    <div class="wp-block-column" style="flex-basis: 70%;">
                        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:16px;">
                            <div style="background:var(--white); padding:24px; border-radius:12px; border:1px solid var(--border-light); text-align:center;">
                                <span style="font-size:24px; display:block; margin-bottom:8px;">&#128270;</span>
                                <span class="tm-section-label" style="display:block; margin-bottom:4px;">SERP Position</span>
                                <span style="font-family:var(--font-display); font-size:24px; font-weight:700; display:block; color:var(--charcoal);"><?php echo esc_html(self::value_or_na($row['serp_position'])); ?></span>
                                <span class="tm-context" style="font-size:12px;">Search engine ranking</span>
                            </div>
                            <div style="background:var(--white); padding:24px; border-radius:12px; border:1px solid var(--border-light); text-align:center;">
                                <span style="font-size:24px; display:block; margin-bottom:8px;">&#129302;</span>
                                <span class="tm-section-label" style="display:block; margin-bottom:4px;">ChatGPT</span>
                                <span style="font-family:var(--font-display); font-size:24px; font-weight:700; display:block; color:var(--charcoal);"><?php echo esc_html(self::value_or_na($row['chatgpt_mentions'])); ?></span>
                                <span class="tm-context" style="font-size:12px;">AI model references</span>
                            </div>
                            <div style="background:var(--white); padding:24px; border-radius:12px; border:1px solid var(--border-light); text-align:center;">
                                <span style="font-size:24px; display:block; margin-bottom:8px;">&#128196;</span>
                                <span class="tm-section-label" style="display:block; margin-bottom:4px;">Website Pages</span>
                                <span style="font-family:var(--font-display); font-size:24px; font-weight:700; display:block; color:var(--charcoal);"><?php echo esc_html(self::value_or_na($row['total_website_pages'])); ?></span>
                                <span class="tm-context" style="font-size:12px;">Total indexed</span>
                            </div>
                            <div style="background:var(--white); padding:24px; border-radius:12px; border:1px solid var(--border-light); text-align:center;">
                                <span style="font-size:24px; display:block; margin-bottom:8px;">&#127891;</span>
                                <span class="tm-section-label" style="display:block; margin-bottom:4px;">Edu Platforms</span>
                                <span style="font-family:var(--font-display); font-size:24px; font-weight:700; display:block; color:var(--charcoal);"><?php echo esc_html(self::value_or_na($row['edu_platform_count'])); ?></span>
                                <span class="tm-context" style="font-size:12px;">Listed on sites</span>
                            </div>
                            <div style="background:var(--white); padding:24px; border-radius:12px; border:1px solid var(--border-light); text-align:center;">
                                <span style="font-size:24px; display:block; margin-bottom:8px;">&#128172;</span>
                                <span class="tm-section-label" style="display:block; margin-bottom:4px;">Reddit</span>
                                <?php $reddit_color = ($rsent_raw === 'positive') ? 'var(--olive)' : (($rsent_raw === 'negative') ? 'var(--charcoal)' : '#d97706'); ?>
                                <span style="font-family:var(--font-display); font-size:20px; font-weight:700; display:block; color:<?php echo esc_attr($reddit_color); ?>;"><?php echo esc_html($rsent_label); ?></span>
                                <span class="tm-context" style="font-size:12px;">Community perception</span>
                            </div>
                            <div style="background:var(--white); padding:24px; border-radius:12px; border:1px solid var(--border-light); text-align:center;">
                                <span style="font-size:24px; display:block; margin-bottom:8px;">&#9989;</span>
                                <span class="tm-section-label" style="display:block; margin-bottom:4px;">Admission Info</span>
                                <span style="font-family:var(--font-display); font-size:24px; font-weight:700; display:block; color:var(--charcoal);"><?php echo esc_html($checklist_done); ?>/<?php echo esc_html($checklist_total); ?></span>
                                <span class="tm-context" style="font-size:12px;">Content coverage</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============ DIMENSION SCORES (Radar) ============ -->
            <div class="wp-block-group pumr-rpt-section" style="margin-bottom: 48px;">
                <h3 class="wp-block-heading tm-section-title" style="margin-bottom:24px;">Dimension Scores</h3>
                <div class="wp-block-columns">
                    <div class="wp-block-column pumr-chart-card" style="flex-basis: 50%; padding:32px; background:var(--white); border-radius:12px; border:1px solid var(--border-light); box-shadow:var(--shadow-sm);">
                        <canvas id="pumrRadarChart"></canvas>
                    </div>
                    <div class="wp-block-column pumr-chart-card" style="flex-basis: 50%; padding:32px; background:var(--white); border-radius:12px; border:1px solid var(--border-light); box-shadow:var(--shadow-sm);">
                        <h4 class="wp-block-heading" style="margin-bottom:24px;">Score Breakdown</h4>
                        <ul class="pumr-score-breakdown-list" style="list-style:none; padding:0; margin:0;">
                            <li style="display:flex; justify-content:space-between; padding:12px 0; border-bottom:1px solid var(--border-light);"><span class="tm-context">Digital Presence</span> <strong style="font-family:var(--font-display);"><?php echo esc_html($admission); ?></strong></li>
                            <li style="display:flex; justify-content:space-between; padding:12px 0; border-bottom:1px solid var(--border-light);"><span class="tm-context">AI Visibility</span> <strong style="font-family:var(--font-display);"><?php echo esc_html($ai_vis); ?></strong></li>
                            <li style="display:flex; justify-content:space-between; padding:12px 0; border-bottom:1px solid var(--border-light);"><span class="tm-context">Tech Performance</span> <strong style="font-family:var(--font-display);"><?php echo esc_html($lh_overall); ?></strong></li>
                            <li style="display:flex; justify-content:space-between; padding:12px 0; border-bottom:1px solid var(--border-light);"><span class="tm-context">Content Completeness</span> <strong style="font-family:var(--font-display);"><?php echo esc_html($content_comp); ?></strong></li>
                            <li style="display:flex; justify-content:space-between; padding:12px 0; border-bottom:1px solid var(--border-light);"><span class="tm-context">Content Depth</span> <strong style="font-family:var(--font-display);"><?php echo esc_html($content_depth); ?></strong></li>
                            <li style="display:flex; justify-content:space-between; padding:12px 0; border-bottom:1px solid var(--border-light);"><span class="tm-context">UX &amp; Navigation</span> <strong style="font-family:var(--font-display);"><?php echo esc_html($ux_nav); ?></strong></li>
                            <li style="display:flex; justify-content:space-between; padding:12px 0;"><span class="tm-context">Technical Excellence</span> <strong style="font-family:var(--font-display);"><?php echo esc_html($tech_exc); ?></strong></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- ============ LIGHTHOUSE METRICS ============ -->
            <div class="wp-block-group pumr-rpt-section" style="margin-bottom: 48px;">
                <h3 class="wp-block-heading tm-section-title" style="margin-bottom:24px;">Technical Performance (Lighthouse)</h3>
                <div class="wp-block-columns">
                    <?php 
                    $lh_metrics = array('Performance' => $lh_perf, 'SEO' => $lh_seo, 'Accessibility' => $lh_a11y, 'Best Practices' => $lh_bp);
                    foreach($lh_metrics as $title => $score) : 
                        $lh_tier = self::score_to_tier_class($score);
                        $lh_color = ($lh_tier == 'excellent' || $lh_tier == 'good') ? 'var(--olive)' : (($lh_tier == 'fair') ? '#d97706' : 'var(--charcoal)');
                    ?>
                    <div class="wp-block-column pumr-lh-card" style="text-align:center; padding:32px; background:var(--white); border-radius:12px; border:1px solid var(--border-light); box-shadow:var(--shadow-sm); border-top: 4px solid <?php echo esc_attr($lh_color); ?>;">
                        <span class="tm-section-label" style="display:block; margin-bottom:16px;"><?php echo esc_html($title); ?></span>
                        <span style="font-family:var(--font-display); font-size:36px; font-weight:700; color:<?php echo esc_attr($lh_color); ?>;"><?php echo esc_html($score); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- ============ TECH STACK SUMMARY ============ -->
            <div class="wp-block-group pumr-rpt-section" style="margin-bottom: 48px;">
                <h3 class="wp-block-heading tm-section-title" style="margin-bottom:24px;">Technology Stack</h3>
                <div class="wp-block-columns" style="gap:16px;">
                    <div class="wp-block-column" style="background:var(--white); padding:24px; border-radius:12px; border:1px solid var(--border-light); text-align:center;">
                        <span class="tm-section-label" style="display:block; margin-bottom:8px;">CMS</span>
                        <span style="font-family:var(--font-display); font-size:20px; font-weight:600; color:var(--charcoal);"><?php echo esc_html(self::value_or_na($row['cms'])); ?></span>
                    </div>
                    <div class="wp-block-column" style="background:var(--white); padding:24px; border-radius:12px; border:1px solid var(--border-light); text-align:center;">
                        <span class="tm-section-label" style="display:block; margin-bottom:8px;">Server</span>
                        <span style="font-family:var(--font-display); font-size:20px; font-weight:600; color:var(--charcoal);"><?php echo esc_html(self::value_or_na($row['server'])); ?></span>
                    </div>
                    <div class="wp-block-column" style="background:var(--white); padding:24px; border-radius:12px; border:1px solid var(--border-light); text-align:center;">
                        <span class="tm-section-label" style="display:block; margin-bottom:8px;">CDN</span>
                        <span style="font-family:var(--font-display); font-size:20px; font-weight:600; color:var(--charcoal);"><?php echo esc_html(self::value_or_na($row['cdn_providers'])); ?></span>
                    </div>
                    <div class="wp-block-column" style="background:var(--white); padding:24px; border-radius:12px; border:1px solid var(--border-light); text-align:center;">
                        <span class="tm-section-label" style="display:block; margin-bottom:8px;">Frameworks</span>
                        <span style="font-family:var(--font-display); font-size:20px; font-weight:600; color:var(--charcoal);"><?php echo esc_html(self::value_or_na($row['frameworks'])); ?></span>
                    </div>
                </div>
            </div>

            <!-- ============ COMPETITORS ============ -->
            <?php if (!empty($competitor_names)) : ?>
            <div class="wp-block-group pumr-rpt-section" style="margin-bottom: 48px;">
                <h3 class="wp-block-heading tm-section-title" style="margin-bottom:24px;">Competitor Benchmarking</h3>
                <div class="pumr-comp-chart-wrap" style="padding:32px; background:var(--white); border-radius:12px; border:1px solid var(--border-light); box-shadow:var(--shadow-sm); margin-bottom:32px;">
                    <canvas id="pumrCompetitorChart"></canvas>
                </div>
                <figure class="wp-block-table tm-compare-table pumr-table_outer">
                    <table class="pumr-comp-table">
                        <thead>
                            <tr>
                                <th>Competitor</th>
                                <th>Similarity</th>
                                <th>Admission Score</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($competitors as $c) : 
                                $c_tier = self::get_tier_class($c['tier']);
                                $c_badge_class = ($c_tier == 'excellent' || $c_tier == 'good') ? 'tm-badge-olive' : (($c_tier == 'fair') ? 'tm-badge-outline' : 'tm-badge-charcoal');
                            ?>
                            <tr>
                                <td style="font-weight:600;"><?php echo esc_html($c['name']); ?></td>
                                <td class="tm-context"><?php echo esc_html($c['match_score']); ?>%</td>
                                <td>
                                    <span class="tm-badge <?php echo esc_attr($c_badge_class); ?>">
                                        <?php echo esc_html(round($c['admission_score'])); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </figure>
            </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}
