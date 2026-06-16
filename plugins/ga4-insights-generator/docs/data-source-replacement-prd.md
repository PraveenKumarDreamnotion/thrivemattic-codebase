# Data Source Replacement PRD
## GA4 Insights Generator - Multi-Data Source Implementation

**Document Version:** 1.0  
**Date:** December 2024  
**Project:** GA4 Insights Generator Plugin Enhancement  
**Scope:** Replace GA4 data source with Google Search Console or Google Ads  

---

## 📋 Executive Summary

### Project Overview
This PRD outlines the implementation plan to replace the current Google Analytics 4 (GA4) data source in the GA4 Insights Generator plugin with support for Google Search Console and Google Ads, while preserving all existing functionality including AI insights, email notifications, weekly reports, and admin features.

### Business Objectives
- **Expand Data Sources**: Support multiple Google data sources beyond GA4
- **Preserve Functionality**: Maintain all existing features and user experience
- **Improve Flexibility**: Allow users to choose their preferred data source
- **Future-Proof**: Create extensible architecture for additional data sources

### Success Criteria
- Users can seamlessly switch between GA4, Search Console, and Google Ads
- All existing functionality remains intact
- Performance and reliability are maintained or improved
- User experience is consistent across all data sources

---

## 🎯 Requirements Analysis

### Functional Requirements

#### FR-001: Multi-Data Source Support
- **Priority:** High
- **Description:** Support GA4, Google Search Console, and Google Ads as data sources
- **Acceptance Criteria:**
  - Users can select data source during authentication
  - Plugin handles different API endpoints and data structures
  - All existing features work with any selected data source

#### FR-002: Data Source Selection Interface
- **Priority:** High
- **Description:** Provide user interface for selecting and managing data sources
- **Acceptance Criteria:**
  - Clear data source selection during setup
  - Ability to switch data sources without losing configuration
  - Visual indicators for active data source

#### FR-003: Authentication Abstraction
- **Priority:** High
- **Description:** Abstract authentication to support multiple Google APIs
- **Acceptance Criteria:**
  - Single OAuth flow for all data sources
  - Proper scope management for each service
  - Token storage and refresh for all services

#### FR-004: Data Processing Abstraction
- **Priority:** High
- **Description:** Normalize data from different sources for consistent processing
- **Acceptance Criteria:**
  - Common data structure for all sources
  - Consistent metric calculations
  - Unified reporting format

#### FR-005: AI Insights Adaptation
- **Priority:** Medium
- **Description:** Adapt AI insights generation for different data types
- **Acceptance Criteria:**
  - Context-aware insights for each data source
  - Relevant metrics and KPIs for each source
  - Appropriate recommendations based on data type

### Non-Functional Requirements

#### NFR-001: Performance
- **Priority:** High
- **Description:** Maintain or improve current performance levels
- **Acceptance Criteria:**
  - Report generation time remains under 30 seconds
  - API response times are optimized
  - Database queries are efficient

#### NFR-002: Reliability
- **Priority:** High
- **Description:** Ensure robust error handling and fallback mechanisms
- **Acceptance Criteria:**
  - Graceful handling of API failures
  - Meaningful error messages for users
  - Fallback to cached data when appropriate

#### NFR-003: Scalability
- **Priority:** Medium
- **Description:** Support for multiple data sources without performance degradation
- **Acceptance Criteria:**
  - Efficient memory usage with multiple sources
  - Optimized database storage
  - Configurable rate limiting

#### NFR-004: Security
- **Priority:** High
- **Description:** Maintain security standards across all data sources
- **Acceptance Criteria:**
  - Secure token storage for all services
  - Proper API key management
  - Data encryption where applicable

---

## 🏗️ Technical Architecture

### Current Architecture Analysis

#### Existing Components
1. **Authentication Layer** (`class-ga4-insights-google-auth.php`)
   - GA4-specific OAuth implementation
   - Token management and refresh
   - Property fetching

2. **Data Fetching Layer** (`class-ga4-insights.php`)
   - GA4 API integration
   - Metric collection and processing
   - Comparison data handling

3. **Report Generation Layer** (`class-ga4-insights-report-generator.php`)
   - GA4 data processing
   - AI insights generation
   - HTML report creation

4. **Admin Interface** (`class-ga4-insights-admin.php`)
   - Settings management
   - Report management
   - User management

### Proposed Architecture

#### New Components

##### 1. Data Source Abstraction Layer
```php
// New class: class-data-source-manager.php
class Data_Source_Manager {
    private $active_source;
    private $sources = ['ga4', 'search_console', 'google_ads'];
    
    public function get_active_source() { }
    public function switch_source($source) { }
    public function get_source_handler($source) { }
    public function validate_source_config($source) { }
}
```

##### 2. Source-Specific Handlers
```php
// New classes:
class GA4_Handler extends Data_Source_Handler { }
class Search_Console_Handler extends Data_Source_Handler { }
class Google_Ads_Handler extends Data_Source_Handler { }
```

##### 3. Unified Data Processor
```php
// New class: class-unified-data-processor.php
class Unified_Data_Processor {
    public function normalize_metrics($raw_data, $source) { }
    public function calculate_common_metrics($data) { }
    public function generate_insights($data, $source) { }
}
```

##### 4. Enhanced Authentication Manager
```php
// Enhanced: class-ga4-insights-google-auth.php
class Google_Auth {
    private $data_sources = [];
    
    public function get_auth_url($source) { }
    public function handle_callback($source, $code) { }
    public function get_source_properties($source) { }
    public function get_source_data($source, $params) { }
}
```

### Database Schema Updates

#### New Tables
```sql
-- Data source configuration
CREATE TABLE wp_ga4_insights_data_sources (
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
);

-- Source-specific data storage
CREATE TABLE wp_ga4_insights_source_data (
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
);
```

#### Modified Tables
```sql
-- Update existing tables to support multiple sources
ALTER TABLE wp_ga4_insights_user_reports 
ADD COLUMN data_source enum('ga4','search_console','google_ads') DEFAULT 'ga4' AFTER property_id;

ALTER TABLE wp_ga4_insights_subscribers_for_weekly_updates 
ADD COLUMN data_source enum('ga4','search_console','google_ads') DEFAULT 'ga4' AFTER property_name;
```

---

## 🔧 Implementation Plan

### Phase 1: Foundation (Weeks 1-3)

#### Week 1: Architecture Setup
**Tasks:**
1. Create data source abstraction layer
2. Implement source manager class
3. Design unified data structure
4. Update database schema

**Deliverables:**
- `class-data-source-manager.php`
- `class-unified-data-processor.php`
- Database migration scripts
- Updated authentication base class

**Effort:** 40 hours

#### Week 2: GA4 Handler Refactoring
**Tasks:**
1. Refactor existing GA4 code into handler class
2. Implement GA4-specific data processing
3. Update existing GA4 integration
4. Create GA4 metrics mapping

**Deliverables:**
- `class-ga4-handler.php`
- GA4 metrics normalization
- Updated GA4 authentication
- GA4 data validation

**Effort:** 35 hours

#### Week 3: Search Console Implementation
**Tasks:**
1. Implement Search Console API integration
2. Create Search Console handler
3. Map Search Console metrics to unified format
4. Implement Search Console authentication

**Deliverables:**
- `class-search-console-handler.php`
- Search Console API integration
- Search Console metrics mapping
- Search Console authentication flow

**Effort:** 45 hours

### Phase 2: Google Ads Integration (Weeks 4-6)

#### Week 4: Google Ads Foundation
**Tasks:**
1. Set up Google Ads API client
2. Implement Google Ads authentication
3. Create Google Ads handler structure
4. Design Google Ads data mapping

**Deliverables:**
- Google Ads API client integration
- `class-google-ads-handler.php` (basic structure)
- Google Ads authentication flow
- Google Ads data structure design

**Effort:** 50 hours

#### Week 5: Google Ads Data Processing
**Tasks:**
1. Implement Google Ads metrics collection
2. Create Google Ads data normalization
3. Handle Google Ads hierarchical data
4. Implement Google Ads comparison data

**Deliverables:**
- Google Ads metrics processing
- Google Ads data normalization
- Google Ads comparison logic
- Google Ads data validation

**Effort:** 45 hours

#### Week 6: Google Ads Advanced Features
**Tasks:**
1. Implement campaign-level data
2. Create ad group and keyword data
3. Handle Google Ads reporting
4. Optimize Google Ads performance

**Deliverables:**
- Campaign data processing
- Ad group and keyword data
- Google Ads reporting features
- Performance optimizations

**Effort:** 40 hours

### Phase 3: UI/UX Updates (Weeks 7-8)

#### Week 7: Admin Interface Updates
**Tasks:**
1. Update admin settings for data source selection
2. Modify property management interface
3. Update report generation interface
4. Enhance admin notifications

**Deliverables:**
- Updated admin settings page
- Data source selection interface
- Enhanced property management
- Updated admin notifications

**Effort:** 35 hours

#### Week 8: Public Interface Updates
**Tasks:**
1. Update public report interface
2. Modify authentication flow
3. Enhance user experience
4. Update email templates

**Deliverables:**
- Updated public interface
- Enhanced authentication flow
- Improved user experience
- Updated email templates

**Effort:** 30 hours

### Phase 4: AI Insights & Testing (Weeks 9-10)

#### Week 9: AI Insights Adaptation
**Tasks:**
1. Adapt AI insights for different data sources
2. Create source-specific insight templates
3. Implement context-aware recommendations
4. Optimize AI performance

**Deliverables:**
- Source-specific AI insights
- Context-aware recommendations
- Optimized AI performance
- Enhanced insight quality

**Effort:** 40 hours

#### Week 10: Testing & Optimization
**Tasks:**
1. Comprehensive testing across all data sources
2. Performance optimization
3. Bug fixes and refinements
4. Documentation updates

**Deliverables:**
- Test results and bug fixes
- Performance optimizations
- Updated documentation
- Final code review

**Effort:** 35 hours

---

## 📊 Effort Estimation

### Total Development Effort
- **Phase 1 (Foundation):** 120 hours
- **Phase 2 (Google Ads):** 135 hours
- **Phase 3 (UI/UX):** 65 hours
- **Phase 4 (AI & Testing):** 75 hours
- **Total:** 395 hours

### Timeline
- **Duration:** 10 weeks
- **Team Size:** 2-3 developers
- **Risk Level:** Medium

### Resource Requirements
- **Senior Backend Developer:** 200 hours
- **Frontend Developer:** 120 hours
- **QA Engineer:** 75 hours

---

## 🛠️ Implementation Guidance

### Development Approach

#### 1. Incremental Development
- Start with GA4 refactoring to establish patterns
- Implement Search Console as intermediate complexity
- Add Google Ads as most complex integration
- Test each phase thoroughly before proceeding

#### 2. Abstraction First
- Create robust abstraction layers early
- Ensure all data sources follow same interface
- Implement comprehensive error handling
- Design for future extensibility

#### 3. Backward Compatibility
- Maintain existing GA4 functionality
- Preserve all current features
- Ensure smooth migration for existing users
- Provide fallback mechanisms

### Technical Guidelines

#### 1. Code Organization
```php
// Recommended file structure
includes/
├── data-sources/
│   ├── class-data-source-manager.php
│   ├── class-unified-data-processor.php
│   ├── handlers/
│   │   ├── class-ga4-handler.php
│   │   ├── class-search-console-handler.php
│   │   └── class-google-ads-handler.php
│   └── interfaces/
│       └── class-data-source-interface.php
```

#### 2. Error Handling
```php
// Standardized error handling
class Data_Source_Exception extends Exception {
    private $source;
    private $operation;
    
    public function __construct($message, $source, $operation) {
        parent::__construct($message);
        $this->source = $source;
        $this->operation = $operation;
    }
}
```

#### 3. Configuration Management
```php
// Centralized configuration
class Data_Source_Config {
    public static function get_source_config($source) {
        return [
            'ga4' => [
                'api_endpoint' => 'https://analyticsdata.googleapis.com',
                'scopes' => ['https://www.googleapis.com/auth/analytics.readonly'],
                'metrics' => ['screenPageViews', 'totalUsers', 'sessions']
            ],
            'search_console' => [
                'api_endpoint' => 'https://searchconsole.googleapis.com',
                'scopes' => ['https://www.googleapis.com/auth/webmasters.readonly'],
                'metrics' => ['clicks', 'impressions', 'ctr', 'position']
            ],
            'google_ads' => [
                'api_endpoint' => 'https://googleads.googleapis.com',
                'scopes' => ['https://www.googleapis.com/auth/adwords'],
                'metrics' => ['clicks', 'impressions', 'cost_micros', 'conversions']
            ]
        ][$source] ?? null;
    }
}
```

### Testing Strategy

#### 1. Unit Testing
- Test each data source handler independently
- Verify data normalization accuracy
- Test error handling scenarios
- Validate authentication flows

#### 2. Integration Testing
- Test end-to-end report generation
- Verify data source switching
- Test concurrent data source usage
- Validate email notifications

#### 3. Performance Testing
- Measure report generation time
- Test API response times
- Verify memory usage
- Test database performance

### Migration Strategy

#### 1. Existing Users
- Automatic migration to new architecture
- Preserve existing GA4 configurations
- Gradual introduction of new data sources
- Clear communication about changes

#### 2. New Users
- Guided setup process
- Data source selection during onboarding
- Clear documentation for each source
- Trial period for new sources

---

## 🚀 Deployment Plan

### Pre-Deployment Checklist
- [ ] All unit tests passing
- [ ] Integration tests completed
- [ ] Performance benchmarks met
- [ ] Security review completed
- [ ] Documentation updated
- [ ] Backup procedures in place

### Deployment Phases
1. **Phase 1:** Deploy foundation and GA4 refactoring
2. **Phase 2:** Add Search Console support
3. **Phase 3:** Add Google Ads support
4. **Phase 4:** Full feature release

### Rollback Plan
- Maintain database backups
- Keep previous version available
- Document rollback procedures
- Monitor deployment metrics

---

## 📈 Success Metrics

### Technical Metrics
- Report generation time < 30 seconds
- API response time < 5 seconds
- Error rate < 1%
- Memory usage < 256MB per request

### User Metrics
- User adoption of new data sources
- Feature usage across data sources
- User satisfaction scores
- Support ticket reduction

### Business Metrics
- Increased plugin usage
- Higher user retention
- Positive user feedback
- Reduced support overhead

---

## 🔮 Future Considerations

### Potential Enhancements
- Support for additional Google services (YouTube Analytics, Google My Business)
- Integration with third-party analytics platforms
- Advanced data visualization options
- Real-time data streaming

### Scalability Considerations
- Microservices architecture for data processing
- Caching strategies for improved performance
- API rate limiting and quota management
- Multi-tenant support

### Maintenance Plan
- Regular API compatibility updates
- Security patch management
- Performance monitoring and optimization
- User feedback integration

---

## 📝 Conclusion

This PRD provides a comprehensive plan for replacing the GA4 data source with support for Google Search Console and Google Ads while preserving all existing functionality. The implementation approach focuses on creating a robust, extensible architecture that can accommodate future data sources while maintaining the high quality user experience that users expect.

The estimated effort of 395 hours over 10 weeks represents a significant but manageable investment that will substantially enhance the plugin's capabilities and market appeal. The phased approach ensures minimal disruption to existing users while providing a clear path to new features and capabilities.

---

*Document prepared by: Development Team*  
*Last updated: December 2024*  
*Next review: January 2025* 