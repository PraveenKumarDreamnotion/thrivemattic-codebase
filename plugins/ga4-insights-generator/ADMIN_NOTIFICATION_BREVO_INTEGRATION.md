# Admin Notification Brevo Integration

## Overview

This feature automatically updates Brevo list 15 when admin notification emails are sent for "Page was refreshed by a user" failures. The integration ensures that user failure information is tracked in Brevo for better user behavior analysis and support.

## What Gets Updated in Brevo List 15

When an admin notification email is sent for a failure, the following attributes are automatically updated in Brevo list 15:

| Brevo Attribute | Value | Description |
|----------------|-------|-------------|
| `USER_EMAIL` | User's email address | The email of the user who experienced the failure |
| `EMAIL` | User's email address | Same as USER_EMAIL (for compatibility) |
| `FAILURE_REASON` | Failure reason text | The specific reason for the failure (e.g., "Page was refreshed by user") |

## When This Integration Triggers

The Brevo list 15 update happens automatically when:

1. **Admin notification emails are sent** for any failure type
2. **User email is available** in the failure data
3. **Brevo API key is configured** in the plugin settings

## Implementation Details

### Files Modified

1. **`includes/class-ga4-insights-email-handler.php`**
   - Added `update_brevo_on_failure()` method
   - Modified `send_admin_notification()` method to call Brevo update

### New Method: `update_brevo_on_failure()`

```php
private function update_brevo_on_failure($user_email, $failure_reason)
```

**Parameters:**
- `$user_email` (string): The user's email address
- `$failure_reason` (string): The reason for the failure

**Returns:**
- `true` on success
- `WP_Error` on failure

**Functionality:**
- Loads the Brevo_Enhanced class
- Prepares attributes for Brevo list 15
- Creates or updates contact in Brevo
- Logs success/failure for debugging

### Integration Points

The integration is triggered in the `send_admin_notification()` method:

```php
// Update Brevo list 15 with failure information
if (!empty($user_email)) {
    $this->update_brevo_on_failure($user_email, $reason);
}
```

## Error Handling

- **Graceful degradation**: If Brevo API is unavailable, the main admin notification still works
- **Comprehensive logging**: All operations are logged for debugging
- **Exception handling**: Errors are caught and logged without breaking the main functionality

## Debug Information

Enable WordPress debug logging to see detailed information:

```php
// In wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

Look for log entries containing:
- `"GA4 Insights - [ADMIN NOTIFICATION] Updating Brevo list 15 with failure information"`
- `"GA4 Insights - [ADMIN NOTIFICATION] Successfully updated Brevo list 15"`
- Error messages if the integration fails

## Testing

Use the test file to verify the integration:

```
http://your-site.com/wp-content/plugins/ga4-insights-generator/test-admin-notification-brevo-integration.php
```

The test file will:
- Verify class loading
- Check API key configuration
- Test the integration with sample data
- Provide detailed feedback

## Configuration Requirements

1. **Brevo API Key**: Must be configured in plugin settings
2. **List ID 15**: Must exist in your Brevo account
3. **WordPress Permissions**: Plugin must have permission to make HTTP requests

## Security Considerations

- **API Key Security**: API key is stored securely in WordPress options
- **Data Validation**: All data is sanitized before sending to Brevo
- **Error Handling**: Sensitive information is not exposed in error messages

## Performance Impact

- **Minimal Overhead**: Integration runs only when admin notifications are sent
- **Non-blocking**: Main admin notification functionality is not affected
- **Asynchronous**: Brevo updates don't block the email sending process

## Troubleshooting

### Common Issues

1. **API Key Not Configured**
   - Error: "Brevo API key is not configured"
   - Solution: Configure API key in plugin settings

2. **List ID 15 Not Found**
   - Error: "Failed to create contact"
   - Solution: Verify list ID 15 exists in Brevo account

3. **Network Issues**
   - Error: "Brevo API request failed"
   - Solution: Check server connectivity to Brevo API

### Debug Steps

1. Check WordPress error logs for detailed information
2. Run the test file to verify configuration
3. Ensure Brevo API key is correctly configured
4. Verify list ID 15 exists in your Brevo account

## Future Enhancements

Potential improvements for future versions:

1. **Batch Processing**: Process multiple failures in a single API call
2. **Retry Logic**: Implement exponential backoff for failed API calls
3. **Custom Attributes**: Allow configuration of additional Brevo attributes
4. **Failure Analytics**: Add dashboard for failure pattern analysis

## Support

For issues or questions about the admin notification Brevo integration:

1. Check the WordPress error logs for debug information
2. Run the test file to verify configuration
3. Ensure Brevo API key is correctly configured
4. Verify list ID 15 exists in your Brevo account

## Changelog

### Version 1.0.0
- Initial implementation of admin notification Brevo integration
- Automatic Brevo list 15 updates on failure notifications
- Comprehensive error handling and logging
- Test file for verification
- Full backward compatibility
