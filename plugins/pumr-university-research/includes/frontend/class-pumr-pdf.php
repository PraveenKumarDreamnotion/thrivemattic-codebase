<?php

if (!defined('ABSPATH')) {
    exit;
}

class PUMR_PDF {
    private static $page_width = 612;
    private static $page_height = 792;
    private static $margin = 48;
    private static $line_height = 14;

    public static function output_pdf($row) {
        $slug = isset($row['slug']) ? $row['slug'] : '';
        $filename = 'pumr-report-' . sanitize_title($slug ? $slug : $row['university_name']) . '.pdf';

        $pdf = self::build_document($row);

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename=' . $filename);
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, max-age=0, must-revalidate');

        echo $pdf;
        exit;
    }

    private static function build_document($row) {
        $colors = self::get_brand_colors();
        $logo = self::load_logo();
        $pages = array();

        $pages[] = self::build_cover_page($row, $colors, $logo);
        $report_pages = self::build_report_pages($row, $colors);
        foreach ($report_pages as $page) {
            $pages[] = $page;
        }

        return self::assemble_pdf($pages, $logo);
    }

    private static function build_cover_page($row, $colors, $logo) {
        $page = array();
        $primary = $colors['primary'];
        $accent = $colors['accent'];

        $page[] = self::draw_rect(0, self::$page_height - 160, self::$page_width, 160, $primary);
        $page[] = self::draw_rect(0, self::$page_height - 164, self::$page_width, 4, $accent);

        $title = 'The Digital State of India\'s Private Universities 2026';
        $subtitle = 'University Report Card';
        $name = 'University: ' . self::string_value($row['university_name']);
        $date = 'Generated: ' . current_time('mysql');

        $page[] = self::draw_text(self::$margin, self::$page_height - 80, 14, $title, array(1, 1, 1));
        $page[] = self::draw_text(self::$margin, self::$page_height - 110, 26, $subtitle, array(1, 1, 1));

        $page[] = self::draw_text(self::$margin, self::$page_height - 220, 16, $name, $colors['text']);
        $page[] = self::draw_text(self::$margin, self::$page_height - 245, 11, $date, $colors['muted']);

        $page[] = self::draw_rect(self::$margin, self::$page_height - 280, 180, 4, $accent);

        if ($logo) {
            $logo_width = $logo['width'];
            $logo_height = $logo['height'];
            $max_width = 140;
            $max_height = 48;
            $scale = min($max_width / $logo_width, $max_height / $logo_height, 1);
            $draw_width = $logo_width * $scale;
            $draw_height = $logo_height * $scale;
            $x = self::$page_width - self::$margin - $draw_width;
            $y = self::$page_height - 130;

            $page[] = self::draw_image('Im1', $x, $y, $draw_width, $draw_height);
        }

        return $page;
    }

    private static function build_report_pages($row, $colors) {
        $pages = array();
        $page = array();
        $y = self::$page_height - self::$margin;

        $page[] = self::draw_text(self::$margin, $y, 18, 'Full Report Card', $colors['primary']);
        $y -= 24;

        $y = self::add_score_bars($pages, $page, $y, $row, $colors);

        $sections = self::build_sections($row);
        foreach ($sections as $title => $rows) {
            $y = self::add_section($pages, $page, $y, $title, $rows, $colors);
        }

        $y = self::add_competitors($pages, $page, $y, $row, $colors);

        if (!empty($page)) {
            $pages[] = $page;
        }

        return $pages;
    }

    private static function build_sections($row) {
        return array(
            'Overview' => array(
                'University Name' => $row['university_name'],
                'University Type' => $row['university_type'],
                'City' => $row['city'],
                'State' => $row['state'],
                'Website' => $row['website_url'],
                'Slug' => $row['slug'],
            ),
            'Overall Scores' => array(
                'Admission Score' => $row['admission_score'],
                'Admission Tier' => $row['admission_tier'],
                'Rank' => $row['rank'],
                'Percentile Rank' => $row['percentile_rank'],
                'AI Visibility Score' => $row['ai_visibility_score'],
            ),
            'Dimension Scores' => array(
                'Content Completeness Score' => $row['content_completeness_score'],
                'Content Depth Score' => $row['content_depth_score'],
                'UX Navigation Score' => $row['ux_navigation_score'],
                'Technical Excellence Score' => $row['technical_excellence_score'],
            ),
            'Lighthouse Metrics' => array(
                'Lighthouse Performance' => $row['lighthouse_performance'],
                'Lighthouse SEO' => $row['lighthouse_seo'],
                'Lighthouse Accessibility' => $row['lighthouse_accessibility'],
                'Lighthouse Best Practices' => $row['lighthouse_best_practices'],
                'Lighthouse Overall' => $row['lighthouse_overall'],
            ),
            'Social and Sentiment' => array(
                'Reddit Posts Found' => $row['reddit_posts_found'],
                'Reddit Sentiment' => $row['reddit_sentiment'],
                'Reddit Sentiment Score' => $row['reddit_sentiment_score'],
                'ChatGPT Mentions' => $row['chatgpt_mentions'],
                'ChatGPT Sentiment' => $row['chatgpt_sentiment'],
            ),
            'SERP Data' => array(
                'SERP Position' => $row['serp_position'],
                'SERP Top 3' => $row['serp_top_3'],
                'SERP Top 10' => $row['serp_top_10'],
                'Social Presence' => $row['social_presence'],
                'Wikipedia Present' => $row['wikipedia_present'],
                'Edu Platform Count' => $row['edu_platform_count'],
            ),
            'Technical Stack' => array(
                'CMS' => $row['cms'],
                'Server' => $row['server'],
                'Is WordPress' => $row['is_wordpress'],
                'Has Google Analytics' => $row['has_google_analytics'],
                'Uses CDN' => $row['uses_cdn'],
                'Uses Modern Framework' => $row['uses_modern_framework'],
                'Frameworks' => $row['frameworks'],
                'Analytics Tools' => $row['analytics_tools'],
                'CDN Providers' => $row['cdn_providers'],
            ),
            'Content Metrics' => array(
                'Total Website Pages' => $row['total_website_pages'],
                'Entry Points' => $row['entry_points'],
                'Categories Found' => $row['categories_found'],
                'Has Application Form' => $row['has_application_form'],
                'Has Fee Information' => $row['has_fee_information'],
                'Has Deadline Info' => $row['has_deadline_info'],
                'Has Requirements Info' => $row['has_requirements_info'],
                'Has Financial Aid Info' => $row['has_financial_aid_info'],
            ),
            'Additional Fields' => array(
                'Competitor Count' => $row['competitor_count'],
                'Top Competitor' => $row['top_competitor'],
                'Competitors List' => $row['competitors_list'],
            ),
        );
    }

    private static function add_score_bars(&$pages, &$page, $y, $row, $colors) {
        $metrics = array(
            array('label' => 'Admission Score', 'value' => $row['admission_score']),
            array('label' => 'AI Visibility Score', 'value' => $row['ai_visibility_score']),
            array('label' => 'Lighthouse Overall', 'value' => $row['lighthouse_overall']),
        );

        $section_height = 22 + (count($metrics) * 24);
        self::ensure_space($pages, $page, $y, $section_height);

        $page[] = self::draw_section_header(self::$margin, $y, 'Score Highlights', $colors);
        $y -= 20;

        $bar_x = self::$margin + 200;
        $bar_width = self::$page_width - self::$margin - $bar_x - 20;

        foreach ($metrics as $metric) {
            $label = $metric['label'];
            $value = self::number_value($metric['value']);
            $display = $value === null ? 'N/A' : number_format($value, 1);

            $page[] = self::draw_text(self::$margin + 4, $y, 11, $label, $colors['text']);
            $page[] = self::draw_text(self::$page_width - self::$margin - 40, $y, 11, $display, $colors['text']);

            $bar_y = $y - 10;
            $page[] = self::draw_rect($bar_x, $bar_y, $bar_width, 8, $colors['light']);

            if ($value !== null) {
                $fill_width = max(0, min(100, $value)) / 100 * $bar_width;
                $page[] = self::draw_rect($bar_x, $bar_y, $fill_width, 8, $colors['primary']);
            }

            $y -= 22;
        }

        return $y;
    }

    private static function add_section(&$pages, &$page, $y, $title, $rows, $colors) {
        $row_height = self::$line_height;
        $header_height = 18;
        $padding = 6;

        $estimated = $header_height + $padding + (count($rows) * $row_height);
        self::ensure_space($pages, $page, $y, $estimated);

        $page[] = self::draw_section_header(self::$margin, $y, $title, $colors);
        $y -= $header_height;

        $label_x = self::$margin + 6;
        $value_x = self::$margin + 220;
        $value_max = 60;

        foreach ($rows as $label => $value) {
            $value = $label === 'Website' ? $value : self::string_value($value);
            $value_lines = self::wrap_text($value, $value_max);
            $row_lines = max(1, count($value_lines));
            self::ensure_space($pages, $page, $y, ($row_lines * $row_height) + 4);

            $page[] = self::draw_text($label_x, $y, 10, $label, $colors['muted']);

            for ($i = 0; $i < $row_lines; $i++) {
                $line_text = isset($value_lines[$i]) ? $value_lines[$i] : '';
                $page[] = self::draw_text($value_x, $y - ($i * $row_height), 10, $line_text, $colors['text']);
            }

            $y -= ($row_lines * $row_height);
        }

        return $y - 8;
    }

    private static function add_competitors(&$pages, &$page, $y, $row, $colors) {
        $competitors = array();
        for ($i = 1; $i <= 7; $i++) {
            $name = isset($row['competitor_' . $i . '_name']) ? $row['competitor_' . $i . '_name'] : '';
            if ($name === '') {
                continue;
            }
            $competitors[] = array(
                'rank' => $i,
                'name' => $name,
                'match_score' => $row['competitor_' . $i . '_match_score'],
                'tier' => $row['competitor_' . $i . '_tier'],
                'admission_score' => $row['competitor_' . $i . '_admission_score'],
            );
        }

        if (empty($competitors)) {
            return $y;
        }

        $header_height = 18;
        $row_height = 14;
        $estimated = $header_height + ($row_height * (count($competitors) + 1));
        self::ensure_space($pages, $page, $y, $estimated);

        $page[] = self::draw_section_header(self::$margin, $y, 'Competitor Analysis', $colors);
        $y -= $header_height;

        $col_x = array(
            self::$margin + 6,
            self::$margin + 30,
            self::$margin + 300,
            self::$margin + 380,
            self::$margin + 460,
        );

        $page[] = self::draw_text($col_x[0], $y, 9, '#', $colors['muted']);
        $page[] = self::draw_text($col_x[1], $y, 9, 'Competitor', $colors['muted']);
        $page[] = self::draw_text($col_x[2], $y, 9, 'Match', $colors['muted']);
        $page[] = self::draw_text($col_x[3], $y, 9, 'Tier', $colors['muted']);
        $page[] = self::draw_text($col_x[4], $y, 9, 'Admission', $colors['muted']);
        $y -= 16;

        foreach ($competitors as $competitor) {
            $lines = self::wrap_text(self::string_value($competitor['name']), 28);
            $row_lines = max(1, count($lines));
            self::ensure_space($pages, $page, $y, ($row_lines * $row_height) + 4);

            $page[] = self::draw_text($col_x[0], $y, 9, (string) $competitor['rank'], $colors['text']);
            $page[] = self::draw_text($col_x[2], $y, 9, self::string_value($competitor['match_score']), $colors['text']);
            $page[] = self::draw_text($col_x[3], $y, 9, self::string_value($competitor['tier']), $colors['text']);
            $page[] = self::draw_text($col_x[4], $y, 9, self::string_value($competitor['admission_score']), $colors['text']);

            for ($i = 0; $i < $row_lines; $i++) {
                $page[] = self::draw_text($col_x[1], $y - ($i * $row_height), 9, $lines[$i], $colors['text']);
            }

            $y -= ($row_lines * $row_height);
        }

        return $y - 6;
    }

    private static function ensure_space(&$pages, &$page, &$y, $needed) {
        if (($y - $needed) < self::$margin) {
            if (!empty($page)) {
                $pages[] = $page;
            }
            $page = array();
            $y = self::$page_height - self::$margin;
        }
    }

    private static function assemble_pdf($pages, $logo) {
        $objects = array();
        $objects[1] = '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj';

        $kids = array();
        $page_count = count($pages);
        $font_obj_num = 3 + ($page_count * 2);
        $image_obj_num = $logo ? $font_obj_num + 1 : null;

        $obj_num = 3;
        foreach ($pages as $page_items) {
            $page_obj = $obj_num;
            $content_obj = $obj_num + 1;
            $kids[] = $page_obj . ' 0 R';

            $stream = implode("\n", $page_items);
            $objects[$content_obj] = $content_obj . " 0 obj << /Length " . strlen($stream) . " >> stream\n" . $stream . "\nendstream endobj";

            $resources = '/Resources << /Font << /F1 ' . $font_obj_num . ' 0 R >>';
            if ($image_obj_num) {
                $resources .= ' /XObject << /Im1 ' . $image_obj_num . ' 0 R >>';
            }
            $resources .= ' >>';

            $objects[$page_obj] = $page_obj . ' 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::$page_width . ' ' . self::$page_height . '] /Contents ' . $content_obj . ' 0 R ' . $resources . ' >> endobj';

            $obj_num += 2;
        }

        $objects[2] = '2 0 obj << /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $page_count . ' >> endobj';
        $objects[$font_obj_num] = $font_obj_num . ' 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj';

        if ($image_obj_num) {
            $objects[$image_obj_num] = self::build_image_object($image_obj_num, $logo);
        }

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = array(0 => 0);

        foreach ($objects as $num => $object) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $object . "\n";
        }

        $xref_offset = strlen($pdf);
        $max = max(array_keys($objects));

        $pdf .= "xref\n0 " . ($max + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= $max; $i++) {
            $offset = isset($offsets[$i]) ? $offsets[$i] : 0;
            $pdf .= sprintf('%010d 00000 n ', $offset) . "\n";
        }

        $pdf .= "trailer << /Size " . ($max + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xref_offset . "\n%%EOF";

        return $pdf;
    }

    private static function build_image_object($obj_num, $logo) {
        $stream = $logo['data'];
        $width = $logo['width'];
        $height = $logo['height'];

        return $obj_num . " 0 obj << /Type /XObject /Subtype /Image /Width " . $width . " /Height " . $height . " /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($stream) . " >> stream\n" . $stream . "\nendstream endobj";
    }

    private static function draw_text($x, $y, $size, $text, $color) {
        $text = self::normalize_text($text);
        $text = self::escape_text($text);
        $rgb = self::color_to_rgb($color);
        return 'q ' . $rgb . ' rg BT /F1 ' . $size . ' Tf ' . $x . ' ' . $y . ' Td (' . $text . ') Tj ET Q';
    }

    private static function draw_rect($x, $y, $w, $h, $color) {
        $rgb = self::color_to_rgb($color);
        return 'q ' . $rgb . ' rg ' . $x . ' ' . $y . ' ' . $w . ' ' . $h . ' re f Q';
    }

    private static function draw_image($name, $x, $y, $w, $h) {
        return 'q ' . $w . ' 0 0 ' . $h . ' ' . $x . ' ' . $y . ' cm /' . $name . ' Do Q';
    }

    private static function draw_section_header($x, $y, $title, $colors) {
        $height = 16;
        $rect = self::draw_rect($x, $y - 12, self::$page_width - (2 * self::$margin), $height, $colors['light']);
        $text = self::draw_text($x + 6, $y, 11, $title, $colors['primary']);
        return $rect . "\n" . $text;
    }

    private static function wrap_text($text, $max_chars) {
        $text = self::string_value($text);
        if (strlen($text) <= $max_chars) {
            return array($text);
        }

        $words = preg_split('/\s+/', $text);
        $lines = array();
        $current = '';

        foreach ($words as $word) {
            $next = $current === '' ? $word : $current . ' ' . $word;
            if (strlen($next) > $max_chars) {
                if ($current !== '') {
                    $lines[] = $current;
                    $current = $word;
                } else {
                    $lines[] = substr($next, 0, $max_chars);
                    $current = substr($next, $max_chars);
                }
            } else {
                $current = $next;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }

    private static function number_value($value) {
        if ($value === '' || $value === null) {
            return null;
        }
        if (is_numeric($value)) {
            return (float) $value;
        }
        return null;
    }

    private static function string_value($value) {
        $value = is_string($value) ? trim($value) : $value;
        if ($value === '' || $value === null) {
            return 'N/A';
        }
        return (string) $value;
    }

    private static function get_brand_colors() {
        $defaults = array(
            'primary' => array(0.11, 0.23, 0.45),
            'accent' => array(0.90, 0.49, 0.13),
            'light' => array(0.95, 0.96, 0.98),
            'text' => array(0.12, 0.14, 0.17),
            'muted' => array(0.35, 0.39, 0.45),
        );

        $colors = apply_filters('pumr_pdf_brand_colors', $defaults);
        foreach ($defaults as $key => $value) {
            if (!isset($colors[$key]) || !is_array($colors[$key])) {
                $colors[$key] = $value;
            }
        }

        return $colors;
    }

    private static function load_logo() {
        $custom_path = '';
        if (defined('PUMR_PDF_LOGO_PATH')) {
            $custom_path = PUMR_PDF_LOGO_PATH;
        }

        $custom_path = apply_filters('pumr_pdf_logo_path', $custom_path);
        if ($custom_path && file_exists($custom_path)) {
            $path = $custom_path;
        } else {
            $candidates = array(
                PUMR_PLUGIN_DIR . 'assets/img/pumr-logo.jpg',
                PUMR_PLUGIN_DIR . 'assets/img/pumr-logo.jpeg',
                PUMR_PLUGIN_DIR . 'assets/img/pumr-logo.png',
            );

            $path = '';
            foreach ($candidates as $candidate) {
                if (file_exists($candidate)) {
                    $path = $candidate;
                    break;
                }
            }
        }

        if ($path === '') {
            return null;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $size = getimagesize($path);
        if (!$size) {
            return null;
        }

        $width = (int) $size[0];
        $height = (int) $size[1];

        if (in_array($ext, array('jpg', 'jpeg'), true)) {
            $data = file_get_contents($path);
            if ($data === false) {
                return null;
            }
            return array('data' => $data, 'width' => $width, 'height' => $height);
        }

        if ($ext === 'png') {
            if (!function_exists('imagecreatefrompng') || !function_exists('imagejpeg')) {
                return null;
            }

            $image = @imagecreatefrompng($path);
            if (!$image) {
                return null;
            }

            $canvas = imagecreatetruecolor($width, $height);
            if (!$canvas) {
                imagedestroy($image);
                return null;
            }

            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $white);
            imagecopy($canvas, $image, 0, 0, 0, 0, $width, $height);

            ob_start();
            imagejpeg($canvas, null, 90);
            $data = ob_get_clean();

            imagedestroy($image);
            imagedestroy($canvas);

            if (!$data) {
                return null;
            }

            return array('data' => $data, 'width' => $width, 'height' => $height);
        }

        return null;
    }

    private static function color_to_rgb($color) {
        if (!is_array($color) || count($color) !== 3) {
            return '0 0 0';
        }

        $r = self::clamp_color($color[0]);
        $g = self::clamp_color($color[1]);
        $b = self::clamp_color($color[2]);

        return $r . ' ' . $g . ' ' . $b;
    }

    private static function clamp_color($value) {
        $value = (float) $value;
        if ($value < 0) {
            return 0;
        }
        if ($value > 1) {
            return 1;
        }
        return $value;
    }

    private static function escape_text($text) {
        $text = str_replace('\\', '\\\\', $text);
        $text = str_replace('(', '\\(', $text);
        $text = str_replace(')', '\\)', $text);
        return $text;
    }

    private static function normalize_text($text) {
        $text = (string) $text;
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text);
            if ($converted !== false) {
                $text = $converted;
            }
        }
        $text = preg_replace('/[^\x09\x0A\x0D\x20-\x7E\xA0-\xFF]/', '', $text);
        return $text;
    }
}
