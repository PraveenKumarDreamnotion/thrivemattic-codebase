# Enhanced Brevo Integration for GA4 Insights Generator

## Overview

This document describes the enhanced Brevo integration feature that automatically syncs data to Brevo list ID 15 when new rows are added to the `wp_ga4_insights_auth_details` table or when users subscribe for weekly updates.

## Features

### 1. Automatic Data Sync to Brevo List 15

The integration automatically adds/updates contacts in Brevo list ID 15 with the following data mapping:

#### When New Row is Added to `wp_ga4_insights_auth_details`:

| Database Column | Brevo Attribute | Value |
|----------------|----------------|-------|
| `user_email` | `EMAIL` | User's email address |
| `user_email` | `USER_EMAIL` | User's email address |
| `user_email` | `NAME` | User's email address (initially) |
| `property_name` | `PROPERTY_NAME` | GA4 property name |
| `session_key` | `GA4_SESSION_KEY` | Session key |
| - | `TOOL` | `GA4_tool` (default) |
| - | `SUBSCRIBED` | `No` (default) |

#### When User Subscribes for Weekly Updates:

| Database Column | Brevo Attribute | Value |
|----------------|----------------|-------|
| `name` | `NAME` | User's name |
| `subscriber` | `SUBSCRIBED` | `Yes` |
| `subscriber_id` | `SUBSCRIBER_ID` | Subscriber ID |
| `subscriber_email` | `SUBSCRIBER_EMAIL` | Subscriber email |
| `subscriber_email` | `EMAIL` | Subscriber email (only on initial creation, not updated) |

### 2. Preserved Existing Functionality

- **List ID 5**: All existing functionality for list ID 5 remains unchanged
- **No Breaking Changes**: The integration is completely additive and doesn't affect existing features
- **Backward Compatibility**: All existing Brevo integrations continue to work as before

## Implementation Details

### Files Added/Modified

#### New Files:
1. `includes/class-ga4-insights-brevo-enhanced.php` - Enhanced Brevo integration class
2. `includes/class-ga4-insights-brevo-hooks.php` - Hook handler for integration
3. `test-brevo-enhanced-integration.php` - Test file for verification
4. `BREVO_ENHANCED_INTEGRATION.md` - This documentation

#### Modified Files:
1. `ga4-insights-generator.php` - Added class includes and initialization
2. `includes/class-ga4-insights.php` - Added hooks to `store_auth_data` method
3. `public/class-ga4-insights-public.php` - Added hooks to subscription methods

### Hook System

The integration uses WordPress hooks to trigger Brevo updates:

#### Hooks Added:
- `ga4_insights_auth_data_stored` - Triggered when new auth data is stored
- `ga4_insights_subscription_updated` - Triggered when subscription is updated
- `ga4_insights_store_auth_data_after` - Triggered after auth data storage
- `ga4_insights_update_local_subscription_after` - Triggered after subscription update

### Error Handling

- All Brevo API calls are wrapped in try-catch blocks
- Errors are logged to WordPress error log when `WP_DEBUG` is enabled
- Failed API calls don't break the main plugin functionality
- Graceful degradation if Brevo API is unavailable

### Debugging

Enable WordPress debug logging to see detailed information about the integration:

```php
// In wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

Debug logs will show:
- API requests and responses
- Data being processed
- Success/failure status
- Error messages

## Testing

### Manual Testing

1. **Test New Auth Data**: Add a new row to `wp_ga4_insights_auth_details` table
2. **Test Subscription**: Use the subscribe form to test subscription updates
3. **Check Brevo**: Verify contacts are added/updated in list ID 15

### Automated Testing

Run the test file to verify the integration:

```bash
# Access via browser (requires admin privileges)
http://your-site.com/wp-content/plugins/ga4-insights-generator/test-brevo-enhanced-integration.php
```

The test file will:
- Verify class loading
- Check API key configuration
- Test hook registration
- Validate database structure
- Test sample data processing

## Configuration

### Requirements

1. **Brevo API Key**: Must be configured in plugin settings
2. **List ID 15**: Must exist in your Brevo account
3. **WordPress Permissions**: Plugin must have permission to make HTTP requests

### API Key Setup

1. Go to WordPress Admin → GA4 Insights → Settings
2. Enter your Brevo API key
3. Save settings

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

4. **Duplicate Contacts**
   - Behavior: System automatically handles duplicates by updating existing contacts
   - No action required

5. **Email Update Conflicts**
   - Error: "Unable to update contact, email is already associated with another Contact"
   - Cause: Attempting to update the EMAIL attribute in Brevo
   - Solution: The system now automatically excludes EMAIL attribute from updates to prevent conflicts
   - Note: EMAIL attribute is only set during initial contact creation

### Debug Information

Check WordPress error logs for detailed debug information:

```bash
tail -f wp-content/debug.log
```

## Security Considerations

1. **API Key Security**: API key is stored in WordPress options table
2. **Data Validation**: All data is sanitized before sending to Brevo
3. **Error Handling**: Sensitive information is not exposed in error messages
4. **Rate Limiting**: Built-in WordPress HTTP API handles rate limiting

## Performance Impact

- **Minimal Overhead**: Integration runs asynchronously via WordPress hooks
- **No Blocking**: Main plugin functionality is not affected by Brevo API calls
- **Caching**: No additional caching implemented (uses existing WordPress caching)

## Future Enhancements

Potential improvements for future versions:

1. **Batch Processing**: Process multiple contacts in a single API call
2. **Retry Logic**: Implement exponential backoff for failed API calls
3. **Webhook Support**: Add webhook endpoints for real-time updates
4. **Custom Attributes**: Allow configuration of additional Brevo attributes
5. **List Management**: Add admin interface for managing Brevo lists

## Support

For issues or questions about the enhanced Brevo integration:

1. Check the WordPress error logs for debug information
2. Run the test file to verify configuration
3. Ensure Brevo API key is correctly configured
4. Verify list ID 15 exists in your Brevo account

## Changelog

### Version 1.0.0
- Initial implementation of enhanced Brevo integration
- Automatic sync to list ID 15
- Hook-based integration system
- Comprehensive error handling and logging
- Test file for verification
- Full backward compatibility
