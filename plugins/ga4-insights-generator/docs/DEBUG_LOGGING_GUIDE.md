# Debug Logging Guide for OpenAI Report Generation

## Overview

The GA4 Insights Generator plugin now includes comprehensive debug logging for all OpenAI API requests made during report generation. All logs are written to WordPress's `debug.log` file.

## Logging Features

### 1. Report Generation Start Logging

When report generation begins, the plugin logs:

- **Generation ID**: Unique identifier for this report generation session
- **Start Time**: Timestamp when generation started
- **Process Type**: Type of process (frontend_generation, weekly_generation, etc.)
- **User Email**: Email of the user requesting the report
- **Property Name**: GA4 property name
- **Session Key**: Partial session key (first 8 characters for security)
- **API Key Status**: Whether API key is configured
- **Model**: AI model being used (gpt-5)

**Example Log Entry:**
```
===========================================
GA4 Insights - Starting Report Generation via OpenAI
===========================================
Generation ID: report_gen_67890abcdef12345
Start Time: 2024-01-15 10:30:45
Process Type: frontend_generation
User Email: user@example.com
Property Name: My Website
Session Key (partial): abc12345...
API Key Configured: Yes
Model: gpt-5
===========================================
```

### 2. OpenAI API Request Logging

For each OpenAI API request, the plugin logs:

- **Request ID**: Unique identifier for this API request
- **Request Type**: Single Metric Request or Full Analytics Request (Report Generation)
- **Endpoint**: OpenAI API endpoint URL
- **Model**: AI model (gpt-5)
- **Max Completion Tokens**: Token limit for the response
- **Reasoning Effort**: Level of reasoning (minimal/high)
- **Verbosity**: Detail level (low/medium)
- **System Prompt**: Complete system prompt sent to OpenAI
- **User Prompt**: First 500 characters of the user prompt
- **Full Request Payload**: Complete JSON request payload

**Example Log Entry:**
```
===========================================
GA4 Insights - OpenAI API Request for Report Generation
===========================================
Timestamp: 2024-01-15 10:30:46
Request ID: openai_req_67890abcdef12345
Request Type: Full Analytics Request (Report Generation)
Endpoint: https://api.openai.com/v1/chat/completions
Model: gpt-5
Max Completion Tokens: 2000
Reasoning Effort: high
Verbosity: medium
Session Key (partial): abc12345...
---
System Prompt:
You are a senior digital analytics consultant...
---
User Prompt:
Based on this Google Analytics 4 data:
...
---
Full Request Payload (JSON):
{
  "model": "gpt-5",
  "messages": [...],
  ...
}
===========================================
```

### 3. OpenAI API Response Logging

For each OpenAI API response, the plugin logs:

- **Response Timestamp**: When the response was received
- **Request ID**: Correlates with the request ID
- **Response Status Code**: HTTP status code
- **Response Headers**: All response headers
- **Raw Response Body**: Complete raw response from OpenAI
- **Parsed Response**: JSON-parsed response data
- **Generated Content Preview**: First 500 characters of generated content
- **Token Usage**: 
  - Prompt tokens
  - Completion tokens
  - Total tokens

**Example Log Entry:**
```
===========================================
GA4 Insights - OpenAI API Response for Report Generation
===========================================
Timestamp: 2024-01-15 10:31:15
Request ID: openai_req_67890abcdef12345
Response Status Code: 200
---
Response Headers:
{
  "content-type": "application/json",
  ...
}
---
Raw Response Body:
{
  "id": "chatcmpl-...",
  "choices": [...],
  ...
}
---
Parsed Response (JSON):
{
  "id": "chatcmpl-...",
  "choices": [...],
  "usage": {...}
}
---
Generated Content (First 500 chars):
1. Most significant metric trend: Your total users increased by 15%...
2. User behavior patterns: Engagement metrics show...
...
---
Token Usage:
  Prompt Tokens: 1250
  Completion Tokens: 450
  Total Tokens: 1700
===========================================
```

### 4. Error Logging

If an error occurs, the plugin logs:

- **Error Timestamp**: When the error occurred
- **Request ID**: Correlates with the failed request
- **Error Code**: WordPress error code
- **Error Message**: Detailed error message
- **Request Type**: Type of request that failed
- **Endpoint**: API endpoint that was called
- **Model**: AI model that was used

**Example Log Entry:**
```
===========================================
GA4 Insights - OpenAI API Request Error
===========================================
Timestamp: 2024-01-15 10:30:50
Request ID: openai_req_67890abcdef12345
Error Code: http_request_failed
Error Message: cURL error 28: Operation timed out
Request Type: Full Analytics Request (Report Generation)
Endpoint: https://api.openai.com/v1/chat/completions
Model: gpt-5
===========================================
```

### 5. Invalid Response Logging

If the response structure is invalid, the plugin logs:

- **Invalid Response Timestamp**: When the invalid response was detected
- **Request ID**: Correlates with the request
- **Response Status Code**: HTTP status code received
- **Raw Response Body**: Complete raw response
- **Parsed Body**: Attempted JSON parsing result
- **Error Description**: What was wrong with the response

**Example Log Entry:**
```
===========================================
GA4 Insights - OpenAI API Invalid Response
===========================================
Timestamp: 2024-01-15 10:31:20
Request ID: openai_req_67890abcdef12345
Response Status Code: 200
Raw Response Body: {"error": "Invalid request"}
Parsed Body: {"error": "Invalid request"}
Error: Response structure is invalid or missing required fields
===========================================
```

### 6. Report Generation Completion Logging

When report generation completes, the plugin logs:

**For Success:**
- **End Time**: Timestamp when generation completed
- **Process Type**: Type of process
- **User Email**: Email of the user
- **Property Name**: GA4 property name
- **Response Status**: Success
- **Generated Content Length**: Length of generated content
- **Generated Content Preview**: First 300 characters
- **Token Usage**: Complete token usage statistics

**For Failure:**
- **End Time**: Timestamp when generation failed
- **Process Type**: Type of process
- **User Email**: Email of the user
- **Property Name**: GA4 property name
- **Response Status**: Error
- **Error Code**: WordPress error code
- **Error Message**: Detailed error message

**Example Success Log Entry:**
```
===========================================
GA4 Insights - Report Generation Completed Successfully
===========================================
End Time: 2024-01-15 10:31:20
Process Type: frontend_generation
User Email: user@example.com
Property Name: My Website
Response Status: Success
Generated Content Length: 1250 characters
Generated Content Preview (First 200 chars):
1. Most significant metric trend: Your total users increased by 15% compared to the previous period...
Token Usage:
  Prompt Tokens: 1250
  Completion Tokens: 450
  Total Tokens: 1700
===========================================
```

## Log File Location

All logs are written to WordPress's `debug.log` file, typically located at:

```
/wp-content/debug.log
```

## Enabling Debug Logging

To enable debug logging in WordPress, add these lines to your `wp-config.php`:

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false); // Set to false to hide errors on screen
```

## Log Format

All log entries follow a consistent format:

1. **Header**: Clear separator lines with `===========================================`
2. **Title**: Descriptive title for the log entry
3. **Data Fields**: Key-value pairs with clear labels
4. **Separators**: `---` used to separate sections
5. **Footer**: Closing separator lines

## Request-Response Correlation

Each request and response pair can be correlated using:

- **Request ID**: Unique identifier generated for each API request
- **Generation ID**: Unique identifier for the entire report generation session
- **Timestamps**: All entries include timestamps for chronological tracking

## Security Considerations

- **API Keys**: Never logged (only status is logged)
- **Session Keys**: Only first 8 characters are logged
- **User Data**: Email addresses are logged (ensure GDPR compliance if needed)
- **Full Prompts**: Complete prompts are logged (may contain sensitive data)

## Performance Impact

The logging is designed to be lightweight:

- Logs are written asynchronously via `error_log()`
- No blocking operations
- Minimal memory overhead
- Logs are written directly to file system

## Troubleshooting

### No Logs Appearing

1. Check that `WP_DEBUG` and `WP_DEBUG_LOG` are enabled
2. Verify `debug.log` file exists and is writable
3. Check file permissions on `wp-content/` directory
4. Verify disk space is available

### Too Many Logs

If logs are too verbose, you can:

1. Disable `WP_DEBUG_LOG` in production
2. Use log rotation tools
3. Filter logs by searching for "GA4 Insights" prefix

### Finding Specific Requests

Search for:
- **Request ID**: `openai_req_`
- **Generation ID**: `report_gen_`
- **User Email**: Search for specific email address
- **Property Name**: Search for property name

## Best Practices

1. **Monitor Log Size**: Regularly check and rotate `debug.log` file
2. **Review Logs Regularly**: Check for errors and performance issues
3. **Correlate Requests**: Use Request IDs to track full request-response cycles
4. **Security**: Ensure `debug.log` is not publicly accessible
5. **Production**: Consider disabling detailed logging in production environments

