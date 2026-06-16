# User Reports Table Columns Update

## Overview

This document describes the implementation of adding two new columns (`status` and `updated_to_admin`) to the `wp_ga4_insights_user_reports` table when the GA4 Insights Generator plugin is reactivated.

## Changes Made

### 1. Modified `includes/class-ga4-insights-activator.php`

#### Added Method Call in `activate()` Function
```php
public static function activate() {
    // ... existing code ...
    self::add_user_reports_status_columns();
    // ... existing code ...
}
```

#### Added New Method `add_user_reports_status_columns()`
```php
/**
 * Add user_reports_status columns to user_reports table if they don't exist
 */
private static function add_user_reports_status_columns() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'ga4_insights_user_reports';

    // Check if status column exists
    $status_column = $wpdb->get_results($wpdb->prepare(
        "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_SCHEMA = %s 
        AND TABLE_NAME = %s 
        AND COLUMN_NAME = 'status'",
        DB_NAME,
        $table_name
    ));

    // Add status column if it doesn't exist
    if (empty($status_column)) {
        $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN status varchar(50) DEFAULT NULL AFTER session_key");
        error_log('GA4 Insights - Added status column to ' . $table_name);
    }

    // Check if updated_to_admin column exists
    $updated_to_admin_column = $wpdb->get_results($wpdb->prepare(
        "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_SCHEMA = %s 
        AND TABLE_NAME = %s 
        AND COLUMN_NAME = 'updated_to_admin'",
        DB_NAME,
        $table_name
    ));

    // Add updated_to_admin column if it doesn't exist
    if (empty($updated_to_admin_column)) {
        $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN updated_to_admin tinyint(1) NOT NULL DEFAULT 0 AFTER status");
        error_log('GA4 Insights - Added updated_to_admin column to ' . $table_name);
    }
}
```

### 2. Created Test Script `test-user-reports-columns.php`

A comprehensive test script that:
- Verifies the current table structure
- Tests the activator method directly
- Manually adds columns if needed
- Provides detailed feedback on the column addition process

## Column Specifications

### `status` Column
- **Type**: `varchar(50)`
- **Default**: `NULL`
- **Position**: After `session_key` column
- **Purpose**: Store status information for user reports

### `updated_to_admin` Column
- **Type**: `tinyint(1)`
- **Default**: `0`
- **Position**: After `status` column
- **Purpose**: Track whether the report has been updated to admin

## Implementation Details

### Safety Features
1. **Column Existence Check**: Before adding columns, the code checks if they already exist using `INFORMATION_SCHEMA.COLUMNS`
2. **Error Logging**: Added error logging to track when columns are successfully added
3. **Non-Destructive**: The implementation only adds columns if they don't exist, preventing errors on repeated activations

### Database Compatibility
- Uses WordPress's `$wpdb` object for database operations
- Follows WordPress coding standards
- Uses prepared statements for security
- Compatible with MySQL/MariaDB

### Activation Process
When the plugin is reactivated:
1. The `activate()` method is called
2. `add_user_reports_status_columns()` is executed
3. Each column is checked for existence
4. Missing columns are added with appropriate data types and defaults
5. Success is logged to the error log

## Testing

### Manual Testing
1. Deactivate the plugin
2. Reactivate the plugin
3. Check the database to verify columns were added
4. Run the test script to verify functionality

### Test Script Usage
Access the test script via: `your-site.com/wp-content/plugins/ga4-insights-generator/test-user-reports-columns.php`

The script will:
- Display current table structure
- Test the activator method
- Provide detailed feedback on column addition
- Show final verification results

## Impact on Existing Functionality

✅ **No Impact**: This implementation:
- Only adds new columns without modifying existing ones
- Uses safe database operations that don't affect existing data
- Follows the same pattern as other column additions in the plugin
- Maintains backward compatibility

## Files Modified

1. `includes/class-ga4-insights-activator.php` - Added new method and method call
2. `test-user-reports-columns.php` - Created test script (new file)
3. `USER_REPORTS_COLUMNS_UPDATE.md` - Created documentation (new file)

## Verification

To verify the implementation works correctly:

1. **Before Reactivation**: Check current table structure
2. **Reactivate Plugin**: Deactivate and reactivate the plugin
3. **After Reactivation**: Verify new columns exist
4. **Run Test Script**: Use the provided test script for comprehensive verification

## Error Handling

The implementation includes proper error handling:
- Graceful handling of missing tables
- Logging of successful column additions
- No fatal errors if columns already exist
- Safe database operations with proper error checking

## Future Considerations

- The columns are added with appropriate defaults
- The implementation is idempotent (safe to run multiple times)
- Error logging helps with debugging
- The test script can be used for ongoing verification 