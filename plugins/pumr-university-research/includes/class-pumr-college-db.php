<?php

if (!defined('ABSPATH')) {
    exit;
}

class PUMR_College_DB {
    public static function table_name() {
        global $wpdb;
        return $wpdb->prefix . 'pumr_colleges';
    }

    public static function get_columns() {
        return array(
            'university_name', // We'll keep the column names identical to the CSV headers
            'university_type',
            'city',
            'state',
            'website_url',
            'slug',
            'admission_score',
            'admission_tier',
            'rank',
            'percentile_rank',
            'ai_visibility_score',
            'content_completeness_score',
            'content_depth_score',
            'ux_navigation_score',
            'technical_excellence_score',
            'lighthouse_performance',
            'lighthouse_seo',
            'lighthouse_accessibility',
            'lighthouse_best_practices',
            'lighthouse_overall',
            'reddit_posts_found',
            'reddit_sentiment',
            'reddit_sentiment_score',
            'chatgpt_mentions',
            'chatgpt_sentiment',
            'serp_position',
            'serp_top_3',
            'serp_top_10',
            'social_presence',
            'wikipedia_present',
            'edu_platform_count',
            'cms',
            'server',
            'is_wordpress',
            'has_google_analytics',
            'uses_cdn',
            'uses_modern_framework',
            'total_website_pages',
            'entry_points',
            'categories_found',
            'has_application_form',
            'has_fee_information',
            'has_deadline_info',
            'has_requirements_info',
            'has_financial_aid_info',
            'competitor_1_name',
            'competitor_1_match_score',
            'competitor_1_tier',
            'competitor_1_admission_score',
            'competitor_2_name',
            'competitor_2_match_score',
            'competitor_2_tier',
            'competitor_2_admission_score',
            'competitor_3_name',
            'competitor_3_match_score',
            'competitor_3_tier',
            'competitor_3_admission_score',
            'competitor_4_name',
            'competitor_4_match_score',
            'competitor_4_tier',
            'competitor_4_admission_score',
            'competitor_5_name',
            'competitor_5_match_score',
            'competitor_5_tier',
            'competitor_5_admission_score',
            'competitor_6_name',
            'competitor_6_match_score',
            'competitor_6_tier',
            'competitor_6_admission_score',
            'competitor_7_name',
            'competitor_7_match_score',
            'competitor_7_tier',
            'competitor_7_admission_score',
            'competitor_count',
            'top_competitor',
            'frameworks',
            'analytics_tools',
            'cdn_providers',
            'competitors_list',
        );
    }

    public static function get_schema() {
        global $wpdb;
        $table = self::table_name();
        $charset_collate = $wpdb->get_charset_collate();

        $columns_sql = array();
        $columns_sql[] = 'id bigint(20) unsigned NOT NULL AUTO_INCREMENT';

        foreach (self::get_columns() as $column) {
            if ($column === 'slug') {
                $columns_sql[] = 'slug varchar(191) NOT NULL';
            } else {
                $columns_sql[] = $column . ' text NULL';
            }
        }

        $columns_sql[] = 'created_at datetime NOT NULL';
        $columns_sql[] = 'updated_at datetime NOT NULL';
        $columns_sql[] = 'PRIMARY KEY  (id)';
        $columns_sql[] = 'UNIQUE KEY slug (slug)';

        $schema = "CREATE TABLE $table (\n" . implode(",\n", $columns_sql) . "\n) $charset_collate;";

        return $schema;
    }

    public static function install() {
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta(self::get_schema());
        update_option('pumr_college_db_version', PUMR_DB_VERSION);
    }

    public static function maybe_upgrade() {
        $installed = get_option('pumr_college_db_version');
        if ($installed !== PUMR_DB_VERSION) {
            self::install();
        }
    }

    public static function sanitize_row($row) {
        $sanitized = array();
        $textarea_fields = array('frameworks', 'analytics_tools', 'cdn_providers', 'competitors_list');

        foreach (self::get_columns() as $column) {
            $value = isset($row[$column]) ? $row[$column] : '';
            if (is_string($value)) {
                $value = trim($value);
            }

            if ($column === 'slug') {
                $value = sanitize_title($value);
            } elseif ($column === 'website_url') {
                $value = esc_url_raw($value);
            } elseif (in_array($column, $textarea_fields, true)) {
                $value = sanitize_textarea_field($value);
            } else {
                $value = sanitize_text_field($value);
            }

            $sanitized[$column] = $value;
        }

        return $sanitized;
    }

    public static function upsert_row($data) {
        global $wpdb;
        $table = self::table_name();

        $slug = isset($data['slug']) ? $data['slug'] : '';
        if ($slug === '') {
            return 'skipped';
        }

        $existing_id = $wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE slug = %s", $slug));
        $now = current_time('mysql');

        if ($existing_id) {
            $data['updated_at'] = $now;
            $formats = array_fill(0, count($data), '%s');
            $updated = $wpdb->update($table, $data, array('id' => (int) $existing_id), $formats, array('%d'));
            if ($updated === false) {
                return 'error';
            }
            return 'updated';
        }

        $data['created_at'] = $now;
        $data['updated_at'] = $now;
        $formats = array_fill(0, count($data), '%s');
        $inserted = $wpdb->insert($table, $data, $formats);
        if (!$inserted) {
            return 'error';
        }
        return 'inserted';
    }

    public static function get_total_colleges() {
        global $wpdb;
        $table = self::table_name();
        return (int) $wpdb->get_var("SELECT COUNT(*) FROM $table");
    }

    public static function get_college_type_counts() {
        global $wpdb;
        $table = self::table_name();
        return $wpdb->get_results("SELECT university_type, COUNT(*) AS total FROM $table GROUP BY university_type ORDER BY total DESC", ARRAY_A);
    }

    public static function get_last_import_time() {
        $last = get_option('pumr_college_last_import');
        return $last ? $last : '';
    }
}
