# Enhanced Admin Notifications for GA4 Insights Generator

## Overview

The GA4 Insights Generator plugin has been enhanced to provide better admin notifications when errors occur during report generation. The system now automatically collects and verifies `property_name` and `user_email` from the `wp_ga4_insights_user_reports` table by matching the `session_key` value.

## Key Features

### 1. Session Key-Based Data Retrieval

The system now uses the `session_key` to retrieve user data from the `user_reports` table:

```php
// Enhanced data retrieval method
public static function get_user_data_from_session_key($session_key) {
    // First try to get data from user_reports table
    $user_report_data = $wpdb->get_row($wpdb->prepare(
        "SELECT user_email, property_name 
        FROM {$wpdb->prefix}ga4_insights_user_reports 
        WHERE session_key = %s",
        $session_key
    ));
    
    if ($user_report_data) {
        return array(
            'user_email' => $user_report_data->user_email,
            'property_name' => $user_report_data->property_name
        );
    }
    
    // Fallback to auth_details table if not found in user_reports
    $auth_data = $wpdb->get_row($wpdb->prepare(
        "SELECT user_email, property_name 
        FROM {$wpdb->prefix}ga4_insights_auth_details 
        WHERE property_id = %s",
        $property_id
    ));
    
    return array(
        'user_email' => $auth_data ? $auth_data->user_email : '',
        'property_name' => $auth_data ? $auth_data->property_name : ''
    );
}
```

### 2. Enhanced Report Generator

The Report Generator now uses session key-based data retrieval:

```php
// Enhanced user email retrieval
private function get_current_user_ga4_email() {
    if (!empty($this->session_key)) {
        global $wpdb;
        $user_reports_table = $wpdb->prefix . 'ga4_insights_user_reports';
        
        $user_email = $wpdb->get_var($wpdb->prepare(
            "SELECT user_email 
            FROM {$user_reports_table} 
            WHERE session_key = %s 
            LIMIT 1",
            $this->session_key
        ));
        
        if ($user_email) {
            return $user_email;
        }
    }
    
    // Fallback to auth_details table
    // ... existing fallback logic
}

// Enhanced property name retrieval
private function get_property_name_from_session() {
    if (empty($this->session_key)) {
        return '';
    }

    global $wpdb;
    $user_reports_table = $wpdb->prefix . 'ga4_insights_user_reports';
    
    $property_name = $wpdb->get_var($wpdb->prepare(
        "SELECT property_name 
        FROM {$user_reports_table} 
        WHERE session_key = %s 
        LIMIT 1",
        $this->session_key
    ));
    
    return $property_name ?: '';
}
```

### 3. Enhanced OpenAI Class

The OpenAI class now accepts and uses session_key for failure notifications:

```php
class OpenAI {
    private $session_key;
    
    public function __construct($session_key = '') {
        $this->session_key = $session_key;
    }
    
    private function send_failure_notification($user_email = '', $property_name = '', $failure_step = '', $reason = '', $process_type = 'unknown', $session_key = '') {
        // Use stored session_key if passed session_key is empty
        if (empty($session_key) && !empty($this->session_key)) {
            $session_key = $this->session_key;
        }
        
        // Use enhanced admin notification method
        return \GA4_Insights\GA4_Insights::send_admin_notification_with_session_data(
            $user_email, $property_name, $failure_step, $reason, $process_type, $session_key
        );
    }
}
```

## Problem Solved

### **Issue**: Mixed Data in Admin Notifications During Concurrent Report Generation

**Root Cause**: The system was using the most recent authenticated GA4 email from the `auth_details` table instead of session-specific data, causing mixed data when multiple reports were generated simultaneously.

**Solution**: Implemented session key-based data retrieval that:
1. Uses `session_key` to retrieve correct `user_email` and `property_name` from `user_reports` table
2. Falls back to `auth_details` table only when session-specific data is not available
3. Ensures each concurrent report generation uses its own session-specific data

### **Expected User-Property Associations**:
- `tech@dreamnotion.com` → `Zell GA4 Main`
- `praveen@dreamnotion.com` → `ILAHSR`  
- `kullupraveenkumar@gmail.com` → `thrivemattic`

## Implementation Details

### 1. Enhanced Data Retrieval Methods

**File**: `includes/class-ga4-insights-report-generator.php`

- **`get_current_user_ga4_email()`**: Now uses session_key to get correct user_email
- **`get_property_name_from_session()`**: New method to get property_name from session_key
- **Constructor**: Accepts and stores session_key parameter

### 2. Updated All Report Generator Instantiations

**Files Updated**:
- `includes/class-ga4-insights.php` (main class)
- `public/class-ga4-insights-public.php` (frontend)
- `admin/class-ga4-insights-admin.php` (admin)
- `includes/class-ga4-insights-weekly-reports.php` (weekly reports)

**Change**: All instantiations now pass `session_key` parameter:
```php
$report_generator = new Report_Generator($access_token, $session_key);
```

### 3. Enhanced OpenAI Class

**File**: `includes/class-ga4-insights-openai.php`

- **Constructor**: Accepts session_key parameter
- **`send_failure_notification()`**: Uses stored session_key when passed session_key is empty
- **Enhanced logging**: Comprehensive logging for session key data retrieval

### 4. Enhanced Email Handler

**File**: `includes/class-ga4-insights-email-handler.php`

- **`get_user_data_from_session_key()`**: Retrieves user data from user_reports table
- **`send_admin_notification()`**: Enhanced to accept session_key parameter
- **Fallback mechanism**: Uses auth_details table if user_reports data not found

## Comprehensive Logging

The system now provides detailed logging for debugging:

### Log Categories:
1. **Session Key Data Retrieval**: Tracks session key-based data lookup
2. **Admin Notification Process**: Logs notification parameters and results
3. **Database Queries**: Records queries to user_reports and auth_details tables
4. **Fallback Mechanisms**: Tracks when fallback to auth_details is used

### Example Log Entries:
```
[14-Jul-2025 06:26:10 UTC] GA4 Insights - [REPORT GENERATOR] Retrieved user email from session_key: kullupraveenkumar@gmail.com | session_key: ga4_insights_user_email_2166e58ac7c3a87364ce759e8058b393
[14-Jul-2025 06:26:10 UTC] GA4 Insights - [REPORT GENERATOR] Retrieved property_name from session_key: thrivemattic | session_key: ga4_insights_user_email_2166e58ac7c3a87364ce759e8058b393
[14-Jul-2025 06:26:10 UTC] GA4 Insights - [ADMIN NOTIFICATION] Final parameters for admin notification:
[14-Jul-2025 06:26:10 UTC] GA4 Insights - [ADMIN NOTIFICATION] - user_email: kullupraveenkumar@gmail.com
[14-Jul-2025 06:26:10 UTC] GA4 Insights - [ADMIN NOTIFICATION] - property_name: thrivemattic
```

## Testing

### Test Script: `test-session-key-fix-verification.php`

This script verifies:
1. **Session Key Data Retrieval**: Tests the enhanced data retrieval methods
2. **Report Generator Functionality**: Tests session key-based user email and property name retrieval
3. **Admin Notification**: Tests admin notification with session key
4. **Database Verification**: Confirms retrieved data matches database records
5. **Debug Log Analysis**: Reviews recent session key-based logs

### Expected Results:
- ✅ Session key retrieves correct user_email and property_name
- ✅ Admin notifications show session-specific data
- ✅ No mixed data when multiple reports are generated simultaneously
- ✅ Proper fallback to auth_details table when session data not available

## Benefits

1. **Accurate Admin Notifications**: Admin notifications now show correct user and property data
2. **Concurrent Report Support**: Multiple reports can be generated simultaneously without data mixing
3. **Session Isolation**: Each report generation process uses its own session-specific data
4. **Comprehensive Logging**: Detailed logs for debugging and monitoring
5. **Backward Compatibility**: Fallback mechanisms ensure existing functionality continues to work

## Usage

The enhanced functionality works automatically when:
1. Reports are generated through the frontend (session_key is available)
2. Admin notifications are sent for failures
3. Multiple reports are generated simultaneously

No additional configuration is required - the system automatically uses session key-based data retrieval when available. 