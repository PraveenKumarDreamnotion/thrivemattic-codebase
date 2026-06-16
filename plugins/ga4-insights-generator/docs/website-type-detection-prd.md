# Website Type Detection Feature - Product Requirements Document

## Overview
Add a website type detection feature to the GA4 Insights Generator plugin that automatically identifies and stores the type of website (e-commerce, educational, blog, etc.) in the `wp_ga4_insights_auth_details` table.

## Background
The GA4 Insights Generator plugin currently authenticates with Google Analytics and retrieves property information. This feature will extend the functionality to automatically detect the website type by analyzing the HTML content of the website URL obtained from Google Analytics Admin API.

## Objectives
1. **Automatic Detection**: Automatically detect website type when a user authenticates with Google Analytics
2. **Database Storage**: Store the detected website type in the existing `wp_ga4_insights_auth_details` table
3. **Non-Intrusive**: Ensure no existing functionality is affected
4. **Comprehensive Logging**: Log all steps in debug.log for troubleshooting
5. **Performance**: Implement efficient detection algorithms to minimize impact on plugin performance

## Technical Requirements

### 1. Database Schema Changes
- Add `website_type` column to `wp_ga4_insights_auth_details` table
- Column type: `VARCHAR(50)` with default value `'unknown'`
- Add index for efficient querying

### 2. Website Type Categories
The system will detect the following website types:
- **e-commerce**: Online stores, shopping sites
- **educational**: Schools, universities, learning platforms
- **blog**: Personal blogs, content sites
- **news**: News websites, media outlets
- **corporate**: Business websites, company sites
- **portfolio**: Personal portfolios, showcase sites
- **forum**: Discussion boards, community sites
- **wiki**: Knowledge bases, documentation sites
- **social**: Social media platforms
- **unknown**: Undetermined or mixed content

### 3. Detection Algorithm
Based on research from [hydrogen18.com](https://www.hydrogen18.com/blog/finding-content-in-html.html) and [webpageclassifier](https://github.com/asitang/webpageclassifier), implement a multi-stage detection approach:

#### Stage 1: URL Analysis
- Check URL patterns for common indicators
- Look for keywords like 'shop', 'store', 'edu', 'blog', 'news', etc.
- Use regex patterns to identify domain-specific indicators

#### Stage 2: HTML Content Analysis
- Retrieve HTML content from the website URL
- Parse and analyze HTML structure
- Look for specific HTML elements and attributes that indicate website type

#### Stage 3: Content Classification
- Analyze text content for keywords and patterns
- Use heuristics based on content density and structure
- Implement confidence scoring for each detected type

### 4. HTML Analysis Heuristics

#### E-commerce Indicators
- Shopping cart elements (`cart`, `basket`, `checkout`)
- Product-related classes (`product`, `item`, `price`)
- E-commerce platforms (WooCommerce, Shopify, Magento)
- Payment gateway indicators

#### Educational Indicators
- Educational keywords (`course`, `learn`, `education`, `university`)
- Academic content patterns
- Student/teacher related elements
- Educational platform indicators

#### Blog Indicators
- Blog-specific classes (`post`, `entry`, `blog`)
- Date/time elements
- Author information
- RSS feed indicators

#### News Indicators
- News-related keywords (`news`, `article`, `headline`)
- Date/time stamps
- Author bylines
- Category/tag systems

### 5. Implementation Requirements

#### API Integration
- Use Google Analytics Admin API to retrieve website URLs
- Implement proper error handling for API failures
- Add retry logic for failed requests

#### HTML Retrieval
- Use WordPress `wp_remote_get()` function
- Implement timeout handling (30 seconds)
- Add user-agent headers to avoid blocking
- Handle SSL certificate issues

#### Performance Considerations
- Cache detection results to avoid repeated analysis
- Implement background processing for large sites
- Add rate limiting to prevent server overload

### 6. Error Handling
- Graceful degradation if detection fails
- Fallback to 'unknown' type
- Comprehensive error logging
- User notification for detection failures

### 7. Logging Requirements
All steps must be logged to `debug.log`:
- URL retrieval attempts
- HTML content analysis
- Detection algorithm steps
- Confidence scores
- Final classification results
- Error conditions and resolutions

## User Experience

### 1. Seamless Integration
- No user interface changes required
- Detection happens automatically during authentication
- No additional user actions needed

### 2. Transparency
- Log all detection steps for debugging
- Provide detection confidence levels
- Allow manual override if needed

### 3. Performance Impact
- Detection should complete within 30 seconds
- No impact on existing plugin functionality
- Background processing for large sites

## Technical Implementation

### 1. New Classes Required
- `Website_Type_Detector`: Main detection logic
- `HTML_Analyzer`: HTML parsing and analysis
- `URL_Analyzer`: URL pattern analysis
- `Content_Classifier`: Content-based classification

### 2. Integration Points
- Hook into existing authentication flow
- Extend `Google_Auth` class for URL retrieval
- Modify database operations in `Activator` class
- Add detection triggers in main plugin class

### 3. Database Operations
- Add column during plugin activation
- Update existing records with detection
- Provide migration for existing installations

## Success Criteria
1. **Accuracy**: Achieve 80%+ accuracy in website type detection
2. **Performance**: Complete detection within 30 seconds
3. **Reliability**: Handle 95%+ of websites without errors
4. **Integration**: Zero impact on existing functionality
5. **Logging**: Complete audit trail in debug.log

## Testing Requirements
1. **Unit Tests**: Test individual detection components
2. **Integration Tests**: Test full detection pipeline
3. **Performance Tests**: Verify detection speed
4. **Accuracy Tests**: Validate against known website types
5. **Error Handling Tests**: Test failure scenarios

## Security Considerations
1. **Input Validation**: Sanitize all URLs and HTML content
2. **Rate Limiting**: Prevent abuse of detection service
3. **Error Information**: Avoid exposing sensitive data in logs
4. **SSL Verification**: Ensure secure connections

## Future Enhancements
1. **Machine Learning**: Implement ML-based detection
2. **Custom Categories**: Allow user-defined website types
3. **Confidence Thresholds**: Configurable detection sensitivity
4. **Batch Processing**: Detect types for multiple properties
5. **API Endpoint**: Expose detection results via REST API

## Dependencies
- WordPress 6.0+
- PHP 7.4+
- Google Analytics Admin API access
- Internet connectivity for HTML retrieval

## Timeline
- **Phase 1**: Database schema and basic detection (1 week)
- **Phase 2**: Advanced detection algorithms (1 week)
- **Phase 3**: Integration and testing (1 week)
- **Phase 4**: Performance optimization and documentation (3 days)

## Risk Assessment
1. **API Rate Limits**: Google Analytics API may have rate limits
2. **Website Blocking**: Some sites may block automated requests
3. **Detection Accuracy**: Complex sites may be misclassified
4. **Performance Impact**: Large sites may slow down detection
5. **SSL Issues**: Certificate problems may prevent access

## Mitigation Strategies
1. **Rate Limiting**: Implement proper delays between requests
2. **User-Agent Rotation**: Use realistic user agents
3. **Fallback Detection**: Multiple detection methods
4. **Background Processing**: Async detection for large sites
5. **Error Recovery**: Graceful handling of all failure modes 