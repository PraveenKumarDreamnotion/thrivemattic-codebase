# Data Source Implementation Guide
## GA4 Insights Generator - Technical Implementation Details

**Document Version:** 1.0  
**Date:** December 2024  
**Project:** GA4 Insights Generator Plugin Enhancement  

---

## 🚀 Quick Start Implementation

### Phase 1: Foundation Setup (Week 1)

#### Step 1: Create Data Source Manager
```php
// File: includes/data-sources/class-data-source-manager.php
<?php
namespace GA4_Insights\Data_Sources;

class Data_Source_Manager {
    private $active_source = 'ga4';
    private $sources = ['ga4', 'search_console', 'google_ads'];
    private $handlers = [];
    
    public function __construct() {
        $this->initialize_handlers();
    }
    
    private function initialize_handlers() {
        $this->handlers['ga4'] = new GA4_Handler();
        $this->handlers['search_console'] = new Search_Console_Handler();
        $this->handlers['google_ads'] = new Google_Ads_Handler();
    }
    
    public function get_active_source() {
        return $this->active_source;
    }
    
    public function switch_source($source) {
        if (in_array($source, $this->sources)) {
            $this->active_source = $source;
            return true;
        }
        return false;
    }
    
    public function get_source_handler($source = null) {
        $source = $source ?: $this->active_source;
        return $this->handlers[$source] ?? null;
    }
    
    public function validate_source_config($source) {
        $handler = $this->get_source_handler($source);
        return $handler ? $handler->validate_config() : false;
    }
}
```

#### Step 2: Create Base Handler Interface
```php
// File: includes/data-sources/interfaces/class-data-source-interface.php
<?php
namespace GA4_Insights\Data_Sources\Interfaces;

interface Data_Source_Interface {
    public function authenticate($credentials);
    public function get_properties();
    public function get_data($property_id, $date_range, $metrics);
    public function get_comparison_data($property_id, $date_range, $metrics);
    public function validate_config();
    public function get_metrics_mapping();
    public function normalize_data($raw_data);
}
```

#### Step 3: Create Unified Data Processor
```php
// File: includes/data-sources/class-unified-data-processor.php
<?php
namespace GA4_Insights\Data_Sources;

class Unified_Data_Processor {
    private $source_manager;
    
    public function __construct(Data_Source_Manager $source_manager) {
        $this->source_manager = $source_manager;
    }
    
    public function normalize_metrics($raw_data, $source) {
        $handler = $this->source_manager->get_source_handler($source);
        return $handler->normalize_data($raw_data);
    }
    
    public function calculate_common_metrics($data) {
        $common_metrics = [
            'total_traffic' => 0,
            'engagement_rate' => 0,
            'conversion_rate' => 0,
            'growth_rate' => 0
        ];
        
        // Calculate common metrics based on source
        switch ($data['source']) {
            case 'ga4':
                $common_metrics['total_traffic'] = $data['totalUsers'] ?? 0;
                $common_metrics['engagement_rate'] = $data['engagementRate'] ?? 0;
                break;
            case 'search_console':
                $common_metrics['total_traffic'] = $data['clicks'] ?? 0;
                $common_metrics['engagement_rate'] = $data['ctr'] ?? 0;
                break;
            case 'google_ads':
                $common_metrics['total_traffic'] = $data['clicks'] ?? 0;
                $common_metrics['engagement_rate'] = $data['conversionRate'] ?? 0;
                break;
        }
        
        return $common_metrics;
    }
    
    public function generate_insights($data, $source) {
        $insights = [];
        
        // Generate source-specific insights
        switch ($source) {
            case 'ga4':
                $insights = $this->generate_ga4_insights($data);
                break;
            case 'search_console':
                $insights = $this->generate_search_console_insights($data);
                break;
            case 'google_ads':
                $insights = $this->generate_google_ads_insights($data);
                break;
        }
        
        return $insights;
    }
    
    private function generate_ga4_insights($data) {
        return [
            'type' => 'ga4',
            'insights' => [
                'traffic_analysis' => $this->analyze_traffic($data),
                'engagement_analysis' => $this->analyze_engagement($data),
                'conversion_analysis' => $this->analyze_conversions($data)
            ]
        ];
    }
    
    private function generate_search_console_insights($data) {
        return [
            'type' => 'search_console',
            'insights' => [
                'search_performance' => $this->analyze_search_performance($data),
                'keyword_analysis' => $this->analyze_keywords($data),
                'visibility_analysis' => $this->analyze_visibility($data)
            ]
        ];
    }
    
    private function generate_google_ads_insights($data) {
        return [
            'type' => 'google_ads',
            'insights' => [
                'campaign_performance' => $this->analyze_campaigns($data),
                'cost_analysis' => $this->analyze_costs($data),
                'roi_analysis' => $this->analyze_roi($data)
            ]
        ];
    }
}
```

### Phase 2: GA4 Handler Refactoring (Week 2)

#### Step 1: Create GA4 Handler
```php
// File: includes/data-sources/handlers/class-ga4-handler.php
<?php
namespace GA4_Insights\Data_Sources\Handlers;

use GA4_Insights\Data_Sources\Interfaces\Data_Source_Interface;

class GA4_Handler implements Data_Source_Interface {
    private $auth;
    private $api_endpoint = 'https://analyticsdata.googleapis.com';
    
    public function __construct() {
        $this->auth = new \GA4_Insights\Google_Auth();
    }
    
    public function authenticate($credentials) {
        return $this->auth->get_token($credentials['code']);
    }
    
    public function get_properties() {
        return $this->auth->get_ga4_properties();
    }
    
    public function get_data($property_id, $date_range, $metrics) {
        $url = sprintf(
            '%s/v1beta/properties/%s:runReport',
            $this->api_endpoint,
            str_replace('properties/', '', $property_id)
        );
        
        $request_body = [
            'dateRanges' => [
                [
                    'startDate' => $date_range['startDate'],
                    'endDate' => $date_range['endDate']
                ]
            ],
            'dimensions' => [
                ['name' => 'date'],
                ['name' => 'pagePath'],
                ['name' => 'pageTitle']
            ],
            'metrics' => $this->map_metrics($metrics),
            'metricAggregations' => ['TOTAL']
        ];
        
        return $this->make_api_request($url, $request_body);
    }
    
    public function get_comparison_data($property_id, $date_range, $metrics) {
        return $this->get_data($property_id, $date_range, $metrics);
    }
    
    public function validate_config() {
        $token = $this->auth->get_access_token();
        return !is_wp_error($token);
    }
    
    public function get_metrics_mapping() {
        return [
            'screenPageViews' => 'Page Views',
            'totalUsers' => 'Total Users',
            'activeUsers' => 'Active Users',
            'sessions' => 'Sessions',
            'engagedSessions' => 'Engaged Sessions',
            'averageSessionDuration' => 'Average Session Duration',
            'engagementRate' => 'Engagement Rate',
            'conversions' => 'Conversions'
        ];
    }
    
    public function normalize_data($raw_data) {
        $normalized = [
            'source' => 'ga4',
            'metrics' => [],
            'dimensions' => [],
            'date_range' => $raw_data['dateRanges'][0] ?? null
        ];
        
        if (isset($raw_data['metricHeaders'])) {
            foreach ($raw_data['metricHeaders'] as $header) {
                $normalized['metrics'][$header['name']] = [];
            }
        }
        
        if (isset($raw_data['dimensionHeaders'])) {
            foreach ($raw_data['dimensionHeaders'] as $header) {
                $normalized['dimensions'][$header['name']] = [];
            }
        }
        
        if (isset($raw_data['rows'])) {
            foreach ($raw_data['rows'] as $row) {
                $this->process_row($row, $normalized);
            }
        }
        
        return $normalized;
    }
    
    private function map_metrics($metrics) {
        $mapped = [];
        foreach ($metrics as $metric) {
            $mapped[] = ['name' => $metric];
        }
        return $mapped;
    }
    
    private function make_api_request($url, $body) {
        $access_token = $this->auth->get_access_token();
        
        if (is_wp_error($access_token)) {
            return $access_token;
        }
        
        $response = wp_remote_post($url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $access_token,
                'Content-Type' => 'application/json'
            ],
            'body' => wp_json_encode($body),
            'timeout' => 30
        ]);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        return json_decode(wp_remote_retrieve_body($response), true);
    }
    
    private function process_row($row, &$normalized) {
        // Process metric values
        if (isset($row['metricValues'])) {
            foreach ($row['metricValues'] as $index => $value) {
                $metric_name = array_keys($normalized['metrics'])[$index] ?? null;
                if ($metric_name) {
                    $normalized['metrics'][$metric_name][] = $value['value'];
                }
            }
        }
        
        // Process dimension values
        if (isset($row['dimensionValues'])) {
            foreach ($row['dimensionValues'] as $index => $value) {
                $dimension_name = array_keys($normalized['dimensions'])[$index] ?? null;
                if ($dimension_name) {
                    $normalized['dimensions'][$dimension_name][] = $value['value'];
                }
            }
        }
    }
}
```

### Phase 3: Search Console Implementation (Week 3)

#### Step 1: Create Search Console Handler
```php
// File: includes/data-sources/handlers/class-search-console-handler.php
<?php
namespace GA4_Insights\Data_Sources\Handlers;

use GA4_Insights\Data_Sources\Interfaces\Data_Source_Interface;

class Search_Console_Handler implements Data_Source_Interface {
    private $auth;
    private $api_endpoint = 'https://searchconsole.googleapis.com';
    
    public function __construct() {
        $this->auth = new \GA4_Insights\Google_Auth();
    }
    
    public function authenticate($credentials) {
        return $this->auth->get_token($credentials['code']);
    }
    
    public function get_properties() {
        $access_token = $this->auth->get_access_token();
        
        if (is_wp_error($access_token)) {
            return $access_token;
        }
        
        $response = wp_remote_get(
            $this->api_endpoint . '/v1/sites',
            [
                'headers' => [
                    'Authorization' => 'Bearer ' . $access_token
                ]
            ]
        );
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $data = json_decode(wp_remote_retrieve_body($response), true);
        
        $properties = [];
        if (isset($data['siteEntry'])) {
            foreach ($data['siteEntry'] as $site) {
                $properties[] = [
                    'propertyId' => $site['siteUrl'],
                    'propertyName' => $site['siteUrl'],
                    'domainName' => $site['siteUrl']
                ];
            }
        }
        
        return $properties;
    }
    
    public function get_data($property_id, $date_range, $metrics) {
        $url = $this->api_endpoint . '/v1/sites/' . urlencode($property_id) . '/searchAnalytics/query';
        
        $request_body = [
            'startDate' => $date_range['startDate'],
            'endDate' => $date_range['endDate'],
            'dimensions' => ['query', 'page'],
            'rowLimit' => 1000
        ];
        
        return $this->make_api_request($url, $request_body);
    }
    
    public function get_comparison_data($property_id, $date_range, $metrics) {
        return $this->get_data($property_id, $date_range, $metrics);
    }
    
    public function validate_config() {
        $token = $this->auth->get_access_token();
        return !is_wp_error($token);
    }
    
    public function get_metrics_mapping() {
        return [
            'clicks' => 'Clicks',
            'impressions' => 'Impressions',
            'ctr' => 'Click-Through Rate',
            'position' => 'Average Position'
        ];
    }
    
    public function normalize_data($raw_data) {
        $normalized = [
            'source' => 'search_console',
            'metrics' => [
                'clicks' => [],
                'impressions' => [],
                'ctr' => [],
                'position' => []
            ],
            'dimensions' => [
                'query' => [],
                'page' => []
            ],
            'date_range' => [
                'startDate' => $raw_data['startDate'] ?? null,
                'endDate' => $raw_data['endDate'] ?? null
            ]
        ];
        
        if (isset($raw_data['rows'])) {
            foreach ($raw_data['rows'] as $row) {
                $normalized['metrics']['clicks'][] = $row['clicks'] ?? 0;
                $normalized['metrics']['impressions'][] = $row['impressions'] ?? 0;
                $normalized['metrics']['ctr'][] = $row['ctr'] ?? 0;
                $normalized['metrics']['position'][] = $row['position'] ?? 0;
                $normalized['dimensions']['query'][] = $row['keys'][0] ?? '';
                $normalized['dimensions']['page'][] = $row['keys'][1] ?? '';
            }
        }
        
        return $normalized;
    }
    
    private function make_api_request($url, $body) {
        $access_token = $this->auth->get_access_token();
        
        if (is_wp_error($access_token)) {
            return $access_token;
        }
        
        $response = wp_remote_post($url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $access_token,
                'Content-Type' => 'application/json'
            ],
            'body' => wp_json_encode($body),
            'timeout' => 30
        ]);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        return json_decode(wp_remote_retrieve_body($response), true);
    }
}
```

### Database Schema Updates

#### Step 1: Create Migration Script
```php
// File: includes/class-database-migration.php
<?php
namespace GA4_Insights;

class Database_Migration {
    
    public static function migrate_to_multi_source() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        
        // Create data sources table
        $table_name = $wpdb->prefix . 'ga4_insights_data_sources';
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_email varchar(255) NOT NULL,
            source_type enum('ga4','search_console','google_ads') NOT NULL,
            source_id varchar(255) NOT NULL,
            source_name varchar(255) NOT NULL,
            is_active tinyint(1) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_user_source (user_email, source_type, source_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        // Create source data table
        $table_name = $wpdb->prefix . 'ga4_insights_source_data';
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            source_type enum('ga4','search_console','google_ads') NOT NULL,
            source_id varchar(255) NOT NULL,
            data_type varchar(50) NOT NULL,
            data_content longtext NOT NULL,
            date_range_start date NOT NULL,
            date_range_end date NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            expires_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY idx_source_data (source_type, source_id, data_type, date_range_start)
        ) $charset_collate;";
        
        dbDelta($sql);
        
        // Update existing tables
        self::update_existing_tables();
    }
    
    private static function update_existing_tables() {
        global $wpdb;
        
        // Add data_source column to user_reports table
        $table_name = $wpdb->prefix . 'ga4_insights_user_reports';
        $column_exists = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND COLUMN_NAME = 'data_source'",
            DB_NAME,
            $table_name
        ));
        
        if (empty($column_exists)) {
            $wpdb->query("ALTER TABLE $table_name ADD COLUMN data_source enum('ga4','search_console','google_ads') DEFAULT 'ga4' AFTER property_id");
        }
        
        // Add data_source column to subscribers table
        $table_name = $wpdb->prefix . 'ga4_insights_subscribers_for_weekly_updates';
        $column_exists = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND COLUMN_NAME = 'data_source'",
            DB_NAME,
            $table_name
        ));
        
        if (empty($column_exists)) {
            $wpdb->query("ALTER TABLE $table_name ADD COLUMN data_source enum('ga4','search_console','google_ads') DEFAULT 'ga4' AFTER property_name");
        }
    }
}
```

### Integration with Existing Code

#### Step 1: Update Main Plugin File
```php
// Add to ga4-insights-generator.php after existing requires
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/data-sources/class-data-source-manager.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/data-sources/class-unified-data-processor.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/data-sources/interfaces/class-data-source-interface.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/data-sources/handlers/class-ga4-handler.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/data-sources/handlers/class-search-console-handler.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/data-sources/handlers/class-google-ads-handler.php';
require_once GA4_INSIGHTS_PLUGIN_DIR . 'includes/class-database-migration.php';
```

#### Step 2: Update Report Generator
```php
// Modify class-ga4-insights-report-generator.php
class Report_Generator {
    private $data_source_manager;
    private $unified_processor;
    
    public function __construct($access_token, $session_key = '') {
        $this->access_token = $access_token;
        $this->session_key = $session_key;
        
        // Initialize data source components
        $this->data_source_manager = new \GA4_Insights\Data_Sources\Data_Source_Manager();
        $this->unified_processor = new \GA4_Insights\Data_Sources\Unified_Data_Processor($this->data_source_manager);
    }
    
    public function generate_report($property_id, $ga4_data, $comparison_data = null, $is_frontend = false, $user_email = '', $property_name = '', $process_type = '') {
        // Get active data source
        $active_source = $this->data_source_manager->get_active_source();
        
        // Normalize data based on source
        $normalized_data = $this->unified_processor->normalize_metrics($ga4_data, $active_source);
        $normalized_comparison = $comparison_data ? $this->unified_processor->normalize_metrics($comparison_data, $active_source) : null;
        
        // Generate source-specific insights
        $ai_insights = $this->unified_processor->generate_insights($normalized_data, $active_source);
        
        // Continue with existing report generation logic...
        return $this->generate_report_html($normalized_data, $normalized_comparison, $ai_insights);
    }
}
```

### Testing Strategy

#### Step 1: Unit Tests
```php
// File: tests/test-data-source-manager.php
class Test_Data_Source_Manager extends WP_UnitTestCase {
    
    public function test_source_switching() {
        $manager = new \GA4_Insights\Data_Sources\Data_Source_Manager();
        
        $this->assertEquals('ga4', $manager->get_active_source());
        
        $result = $manager->switch_source('search_console');
        $this->assertTrue($result);
        $this->assertEquals('search_console', $manager->get_active_source());
    }
    
    public function test_handler_retrieval() {
        $manager = new \GA4_Insights\Data_Sources\Data_Source_Manager();
        
        $ga4_handler = $manager->get_source_handler('ga4');
        $this->assertInstanceOf('\GA4_Insights\Data_Sources\Handlers\GA4_Handler', $ga4_handler);
        
        $search_console_handler = $manager->get_source_handler('search_console');
        $this->assertInstanceOf('\GA4_Insights\Data_Sources\Handlers\Search_Console_Handler', $search_console_handler);
    }
}
```

#### Step 2: Integration Tests
```php
// File: tests/test-data-source-integration.php
class Test_Data_Source_Integration extends WP_UnitTestCase {
    
    public function test_end_to_end_report_generation() {
        $manager = new \GA4_Insights\Data_Sources\Data_Source_Manager();
        $processor = new \GA4_Insights\Data_Sources\Unified_Data_Processor($manager);
        
        // Test GA4
        $manager->switch_source('ga4');
        $ga4_data = $this->get_mock_ga4_data();
        $normalized = $processor->normalize_metrics($ga4_data, 'ga4');
        $this->assertEquals('ga4', $normalized['source']);
        
        // Test Search Console
        $manager->switch_source('search_console');
        $search_console_data = $this->get_mock_search_console_data();
        $normalized = $processor->normalize_metrics($search_console_data, 'search_console');
        $this->assertEquals('search_console', $normalized['source']);
    }
    
    private function get_mock_ga4_data() {
        return [
            'metricHeaders' => [
                ['name' => 'screenPageViews'],
                ['name' => 'totalUsers']
            ],
            'dimensionHeaders' => [
                ['name' => 'date']
            ],
            'rows' => [
                [
                    'metricValues' => [
                        ['value' => '100'],
                        ['value' => '50']
                    ],
                    'dimensionValues' => [
                        ['value' => '2024-01-01']
                    ]
                ]
            ]
        ];
    }
    
    private function get_mock_search_console_data() {
        return [
            'startDate' => '2024-01-01',
            'endDate' => '2024-01-31',
            'rows' => [
                [
                    'clicks' => 100,
                    'impressions' => 1000,
                    'ctr' => 0.1,
                    'position' => 5,
                    'keys' => ['test query', 'https://example.com']
                ]
            ]
        ];
    }
}
```

### Deployment Checklist

#### Pre-Deployment
- [ ] All unit tests passing
- [ ] Database migration tested
- [ ] API integrations verified
- [ ] Error handling tested
- [ ] Performance benchmarks met

#### Deployment Steps
1. **Backup existing data**
2. **Run database migration**
3. **Deploy new code**
4. **Test functionality**
5. **Monitor performance**
6. **Update documentation**

#### Post-Deployment
- [ ] Monitor error logs
- [ ] Check API response times
- [ ] Verify user functionality
- [ ] Update user documentation
- [ ] Gather user feedback

---

## 🔧 Configuration Examples

### Google Search Console Setup
```php
// Add to admin settings
add_settings_field(
    'ga4_insights_search_console_enabled',
    'Enable Google Search Console',
    array($this, 'render_search_console_enabled_field'),
    'ga4-insights-settings',
    'ga4_insights_api_settings'
);

public function render_search_console_enabled_field() {
    $enabled = ga4_get_option('ga4_insights_search_console_enabled', false);
    ?>
    <input type="checkbox" name="ga4_insights_search_console_enabled" value="1" <?php checked(1, $enabled); ?> />
    <p class="description">Enable Google Search Console as a data source</p>
    <?php
}
```

### Google Ads Setup
```php
// Add Google Ads configuration
add_settings_field(
    'ga4_insights_google_ads_enabled',
    'Enable Google Ads',
    array($this, 'render_google_ads_enabled_field'),
    'ga4-insights-settings',
    'ga4_insights_api_settings'
);

public function render_google_ads_enabled_field() {
    $enabled = ga4_get_option('ga4_insights_google_ads_enabled', false);
    ?>
    <input type="checkbox" name="ga4_insights_google_ads_enabled" value="1" <?php checked(1, $enabled); ?> />
    <p class="description">Enable Google Ads as a data source (requires Google Ads API access)</p>
    <?php
}
```

---

## 📊 Performance Optimization

### Caching Strategy
```php
// Implement caching for API responses
class Data_Source_Cache {
    private $cache_group = 'ga4_insights_data_sources';
    
    public function get_cached_data($source, $property_id, $date_range) {
        $cache_key = $this->generate_cache_key($source, $property_id, $date_range);
        return wp_cache_get($cache_key, $this->cache_group);
    }
    
    public function set_cached_data($source, $property_id, $date_range, $data, $expiry = 3600) {
        $cache_key = $this->generate_cache_key($source, $property_id, $date_range);
        return wp_cache_set($cache_key, $data, $this->cache_group, $expiry);
    }
    
    private function generate_cache_key($source, $property_id, $date_range) {
        return sprintf('%s_%s_%s_%s', $source, $property_id, $date_range['startDate'], $date_range['endDate']);
    }
}
```

### Rate Limiting
```php
// Implement rate limiting for API calls
class API_Rate_Limiter {
    private $rate_limits = [
        'ga4' => ['requests_per_minute' => 60],
        'search_console' => ['requests_per_minute' => 30],
        'google_ads' => ['requests_per_minute' => 20]
    ];
    
    public function check_rate_limit($source) {
        $limit = $this->rate_limits[$source]['requests_per_minute'] ?? 30;
        $current_requests = $this->get_current_requests($source);
        
        return $current_requests < $limit;
    }
    
    public function record_request($source) {
        $key = "ga4_insights_rate_limit_{$source}_" . floor(time() / 60);
        $current = wp_cache_get($key, 'ga4_insights_rate_limits') ?: 0;
        wp_cache_set($key, $current + 1, 'ga4_insights_rate_limits', 120);
    }
}
```

---

## 🚨 Error Handling

### Standardized Error Handling
```php
// Create custom exception classes
class Data_Source_Exception extends Exception {
    private $source;
    private $operation;
    
    public function __construct($message, $source, $operation, $code = 0, Exception $previous = null) {
        parent::__construct($message, $code, $previous);
        $this->source = $source;
        $this->operation = $operation;
    }
    
    public function get_source() {
        return $this->source;
    }
    
    public function get_operation() {
        return $this->operation;
    }
}

// Error handling in handlers
public function get_data($property_id, $date_range, $metrics) {
    try {
        // API call logic
        $response = $this->make_api_request($url, $request_body);
        
        if (is_wp_error($response)) {
            throw new Data_Source_Exception(
                $response->get_error_message(),
                $this->get_source_type(),
                'get_data'
            );
        }
        
        return $response;
    } catch (Data_Source_Exception $e) {
        error_log(sprintf(
            'GA4 Insights - Data source error: %s (Source: %s, Operation: %s)',
            $e->getMessage(),
            $e->get_source(),
            $e->get_operation()
        ));
        
        return new WP_Error(
            'data_source_error',
            sprintf('Failed to fetch data from %s: %s', $e->get_source(), $e->getMessage())
        );
    }
}
```

---

## 📈 Monitoring and Analytics

### Performance Monitoring
```php
// Add performance monitoring
class Performance_Monitor {
    private $start_time;
    private $source;
    private $operation;
    
    public function start_monitoring($source, $operation) {
        $this->start_time = microtime(true);
        $this->source = $source;
        $this->operation = $operation;
    }
    
    public function end_monitoring() {
        $duration = microtime(true) - $this->start_time;
        
        error_log(sprintf(
            'GA4 Insights - Performance: %s %s took %.4f seconds',
            $this->source,
            $this->operation,
            $duration
        ));
        
        // Store metrics for analysis
        $this->store_performance_metric($this->source, $this->operation, $duration);
    }
    
    private function store_performance_metric($source, $operation, $duration) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ga4_insights_performance_metrics';
        
        $wpdb->insert($table_name, [
            'source' => $source,
            'operation' => $operation,
            'duration' => $duration,
            'created_at' => current_time('mysql')
        ]);
    }
}
```

---

*This implementation guide provides the technical foundation for replacing the GA4 data source with Google Search Console and Google Ads while preserving all existing functionality. Follow the phased approach and ensure thorough testing at each stage.* 