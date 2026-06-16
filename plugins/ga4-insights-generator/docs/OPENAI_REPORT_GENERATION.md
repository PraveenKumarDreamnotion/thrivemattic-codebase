# GA4 Report Content Generation via OpenAI GPT-5/GPT-4

## Overview

The GA4 Insights Generator plugin uses OpenAI's GPT-5 (or GPT-4) API to generate intelligent, contextual insights from Google Analytics 4 data. This document explains how the report generation process works.

## Report Generation Flow

### 1. Data Collection Phase

When a report is requested, the plugin:

1. **Fetches GA4 Data**: Retrieves analytics data from Google Analytics 4 API including:
   - Metric headers (totalUsers, sessions, bounceRate, etc.)
   - Dimension data (pagePath, pageTitle, etc.)
   - Date ranges (current period and comparison period)
   - Row-level data with metric values

2. **Processes Metrics**: Extracts and calculates:
   - Current period totals for each metric
   - Previous period totals (if comparison data available)
   - Percentage changes between periods
   - Pattern detection for root cause analysis

### 2. Data Formatting Phase

The raw GA4 data is formatted into a structured prompt:

1. **Overall Metrics Summary**: Aggregated totals for all metrics
2. **Top Pages Analysis**: Top 10 pages by pageviews with their metrics
3. **Individual Metric Analysis**: Each metric with:
   - Current value (formatted)
   - Previous value (if available)
   - Percentage change
   - Date ranges for both periods
4. **Pattern Detection**: Root cause analysis patterns detected from the data

### 3. OpenAI API Request Phase

The formatted data is sent to OpenAI GPT-5/GPT-4 with:

#### System Prompt
A comprehensive system prompt that defines the AI as a senior digital analytics consultant with:
- 15 years of experience
- Specific analysis framework
- Output requirements for narrative-driven reports
- Quality checklist

#### User Prompt
Contains:
- Formatted GA4 analytics data
- Individual metric analysis
- Pattern detection results
- Specific instructions for generating 5 numbered insights

#### API Parameters
```php
'model' => 'gpt-5',  // or 'gpt-4' if GPT-5 unavailable
'max_completion_tokens' => 2000,  // For comprehensive analysis
'reasoning_effort' => 'high',  // For detailed insights
'verbosity' => 'medium'  // Balanced detail level
```

### 4. Response Processing Phase

The OpenAI API returns:
- **5 Numbered Insights**: Addressing:
  1. Most significant metric trend
  2. User behavior patterns
  3. Top performing content analysis
  4. Key metric comparisons
  5. Specific recommendation

The response is parsed and formatted for display in the report.

## Key Methods

### `generate_specific_insights()`
**Location**: `includes/class-ga4-insights-openai.php`

**Purpose**: Main method for generating report insights

**Process**:
1. Validates OpenAI API key
2. Extracts metrics from GA4 data
3. Calculates comparisons between periods
4. Formats analytics data for the prompt
5. Detects patterns for root cause analysis
6. Builds the user prompt
7. Makes API request via `make_api_request()`
8. Returns formatted insights

### `make_api_request()`
**Location**: `includes/class-ga4-insights-openai.php`

**Purpose**: Handles the actual OpenAI API communication

**Process**:
1. Validates API key
2. Constructs request payload with:
   - Model (GPT-5 or GPT-4)
   - Messages (system + user prompts)
   - Token limits
   - Reasoning effort
   - Verbosity level
3. Sends POST request to OpenAI API endpoint
4. Processes response
5. Returns parsed insights or error

### `format_analytics_data()`
**Location**: `includes/class-ga4-insights-openai.php`

**Purpose**: Converts raw GA4 data into human-readable format

**Output Format**:
```
Analytics Data Summary:

Overall Metrics:
- Total Users: 1,234
- Sessions: 2,345
- Bounce Rate: 45.2%
...

Top Pages by Pageviews:
- Home Page (Path: /)
  Pageviews: 500 | Users: 300 | Bounce Rate: 30.0% | Avg. Duration: 2 min 15 sec
...

Individual Metric Analysis:
- Total Users:
  Current Value: 1,234
  Previous Value: 1,100
  Change: +12.2%
  Period: 2024-01-01 to 2024-01-31 vs 2023-12-01 to 2023-12-31
...
```

## Model Configuration

The plugin uses **GPT-5** by default for enhanced data analysis capabilities:

- **Better Pattern Recognition**: Improved understanding of metric relationships
- **Enhanced Reasoning**: More sophisticated root cause analysis
- **Better Context Understanding**: Improved interpretation of GA4 data patterns

If GPT-5 is unavailable, the plugin can fall back to GPT-4.

## Caching Mechanism

To optimize performance and reduce API costs:

1. **Insight Caching**: Generated insights are cached for 24 hours per property
2. **Cache Key**: `ga4_insights_ai_analysis_{property_id}`
3. **Cache Validation**: Checks if cached insights are less than 24 hours old
4. **Automatic Refresh**: Cache expires after 24 hours, triggering new API call

## Error Handling

The plugin includes comprehensive error handling:

1. **API Key Validation**: Checks if OpenAI API key is configured
2. **Request Validation**: Validates request format before sending
3. **Response Validation**: Checks response structure and content
4. **Fallback Insights**: If OpenAI fails, uses predefined fallback insights
5. **Admin Notifications**: Sends notifications to admins on critical failures

## Debug Logging

All OpenAI API requests are logged to `debug.log` when `WP_DEBUG` is enabled. See the logging section below for details.

## Integration Points

### Report Generator
**File**: `includes/class-ga4-insights-report-generator.php`

The report generator calls:
```php
$openai = new OpenAI($this->session_key);
$ai_insights = $openai->generate_specific_insights($ga4_data, $user_email, $property_name, $process_type);
```

### Frontend Display
**File**: `public/class-ga4-insights-public.php`

The public-facing interface triggers report generation via AJAX, which then uses the OpenAI integration.

## Performance Considerations

1. **Async Processing**: For long-running requests, the plugin uses asynchronous processing to prevent timeouts
2. **Timeout Settings**: 
   - Single metric requests: 30 seconds
   - Full analytics requests: 120 seconds
3. **Token Limits**: 
   - Single metric: 500 tokens
   - Full report: 2000 tokens

## Security

1. **API Key Storage**: OpenAI API key is stored securely in WordPress options
2. **Input Sanitization**: All user inputs are sanitized before use
3. **Nonce Verification**: AJAX requests are verified with WordPress nonces
4. **Error Message Sanitization**: Error messages don't expose sensitive information

