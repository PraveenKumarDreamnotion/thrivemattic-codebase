# Website Type Detection Database Update Fix

## Issue Summary

The GA4 Website Type Detection feature was failing to properly store detection results in the database. The main issues were:

1. **Array to String Conversion Error**: The `detect_website_type()` method returns an array with detailed information, but the code was trying to use it as a string
2. **Missing Column Updates**: The `website_type_confidence`, `website_type_detected_at`, `website_type_indicators`, and `domain_name` columns were not being populated
3. **Database Update Failures**: The `wpdb::prepare()` function was receiving an array instead of a string, causing WordPress to log warnings

## Root Cause

The `Website_Type_Detector::detect_website_type()` method returns a structured array:

```php
[
    'type' => 'corporate',
    'confidence' => 85,
    'indicators' => ['agency keywords found', 'professional content detected'],
    'method' => 'full_analysis',
    'website_url' => 'https://example.com',
    'detected_at' => '2025-06-30 12:04:49'
]
```

However, the code in `class-ga4-insights.php` was treating this as a simple string value.

## Solution Implemented

### 1. Fixed Array Handling

Updated the website type detection code in `class-ga4-insights.php` to properly handle array results:

```php
if (is_array($detection_result)) {
    $website_type = $detection_result['type'] ?? 'unknown';
    $confidence = $detection_result['confidence'] ?? 0;
    $indicators = $detection_result['indicators'] ?? array();
    $website_url = $detection_result['website_url'] ?? '';
    $detection_method = $detection_result['method'] ?? 'unknown';
    $detected_at = $detection_result['detected_at'] ?? current_time('mysql');
} else {
    // Fallback for string result (legacy)
    $website_type = $detection_result;
    $confidence = 50;
    $indicators = array();
    $website_url = '';
    $detection_method = 'legacy';
    $detected_at = current_time('mysql');
}
```

### 2. Enhanced Database Update

Updated the database update logic to include all website type detection data:

```php
$update_data = array(
    'website_type' => $website_type,
    'website_type_confidence' => $confidence,
    'website_type_detected_at' => $detected_at,
    'website_type_indicators' => !empty($indicators) ? wp_json_encode($indicators) : null,
    'updated_at' => current_time('mysql')
);

// Add domain_name if we have a website URL
if (!empty($website_url)) {
    $parsed_url = parse_url($website_url);
    if ($parsed_url && isset($parsed_url['host'])) {
        $update_data['domain_name'] = $parsed_url['host'];
    }
}
```

### 3. Added SQL Query Logging

Added detailed SQL query logging for debugging:

```php
$sql = $wpdb->prepare(
    "UPDATE {$auth_table} SET 
    website_type = %s, 
    website_type_confidence = %d, 
    website_type_detected_at = %s, 
    website_type_indicators = %s, 
    updated_at = %s" . 
    (!empty($update_data['domain_name']) ? ", domain_name = %s" : "") . 
    " WHERE property_id = %s",
    $update_data['website_type'],
    $update_data['website_type_confidence'],
    $update_data['website_type_detected_at'],
    $update_data['website_type_indicators'],
    $update_data['updated_at'],
    !empty($update_data['domain_name']) ? $update_data['domain_name'] : null,
    $property_id
);
error_log('GA4 Insights - SQL Query: ' . $sql);
```

## Database Schema

The following columns are now properly populated:

| Column | Type | Description | Example |
|--------|------|-------------|---------|
| `website_type` | VARCHAR | Detected website type | 'corporate', 'blog', 'e-commerce' |
| `website_type_confidence` | INT | Confidence score (0-100) | 85 |
| `website_type_detected_at` | DATETIME | When detection was performed | '2025-06-30 12:04:49' |
| `website_type_indicators` | TEXT | JSON array of detection indicators | `["agency keywords found", "professional content"]` |
| `domain_name` | VARCHAR | Extracted domain name | 'www.example.com' |

## Testing

A comprehensive test script (`test-website-type-fix.php`) was created to verify:

1. **Detector Return Format**: Ensures the detector returns the expected array structure
2. **Array Handling Logic**: Tests the extraction of values from the detection result
3. **Database Update Process**: Simulates the complete update process
4. **SQL Query Preparation**: Verifies SQL queries are properly formatted
5. **Database Schema**: Confirms all required columns exist

## Debug Logging

The fix includes enhanced logging to track:

- Detection method used (full analysis, URL-only, fallback)
- Array vs string result handling
- SQL queries being executed
- Database update success/failure
- All column values being set

## Expected Log Output

After the fix, you should see logs like:

```
[GA4 Website Type Detection] [2025-06-30 12:04:49] Website type detected: corporate (confidence: 85%)
GA4 Insights - Detection method: full_analysis
GA4 Insights - SQL Query: UPDATE wp_ga4_insights_auth_details SET website_type = 'corporate', website_type_confidence = 85, website_type_detected_at = '2025-06-30 12:04:49', website_type_indicators = '["agency keywords found"]', updated_at = '2025-06-30 12:04:52', domain_name = 'www.wpcruisecontrol.com' WHERE property_id = 'properties/391559721'
GA4 Insights - Website type detection data updated in wp_ga4_insights_auth_details for property_id: properties/391559721
GA4 Insights - Updated data: {"website_type":"corporate","website_type_confidence":85,"website_type_detected_at":"2025-06-30 12:04:49","website_type_indicators":"[\"agency keywords found\"]","updated_at":"2025-06-30 12:04:52","domain_name":"www.wpcruisecontrol.com"}
```

## Files Modified

1. **`includes/class-ga4-insights.php`**: Fixed array handling and database updates
2. **`test-website-type-fix.php`**: Created comprehensive test script
3. **`docs/website-type-detection-fix.md`**: This documentation

## Next Steps

1. Run the test script to verify the fix works correctly
2. Monitor the debug.log for proper SQL queries and updates
3. Check the database to confirm all columns are populated
4. Test with different website types to ensure accuracy

## Troubleshooting

If issues persist:

1. **Check Debug Logs**: Look for SQL query logs and error messages
2. **Verify Database Schema**: Ensure all required columns exist
3. **Test Detector Output**: Run the test script to verify detector behavior
4. **Check Network Issues**: Ensure the detector can access website URLs
5. **Review Fallback Logic**: Verify fallback methods work when network fails 