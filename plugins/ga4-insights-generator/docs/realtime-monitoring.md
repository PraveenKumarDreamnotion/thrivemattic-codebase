# Real-Time Google Sign-In Monitoring

## Overview

The GA4 Insights Generator plugin now includes a real-time monitoring system that checks the `wp_ga4_google_signups` table every 5 seconds to control the "Sign in with Google" button state across all browsers.

## How It Works

### 1. Database Monitoring
- The system continuously monitors the `wp_ga4_google_signups` table
- Checks for any records within the last 24 hours
- Automatically cleans up old records (older than 24 hours)

### 2. Button State Control
- **When a record exists**: Button is disabled with a waiting message
- **When no record exists**: Button is enabled (if consent is given)
- **Real-time updates**: Changes are reflected immediately across all browsers

### 3. AJAX Endpoint
- **Action**: `ga4_insights_check_realtime_status`
- **Frequency**: Every 5 seconds
- **Response**: JSON with `signed_in` boolean and `signup_time` if applicable

### 4. User Experience
- **Waiting Message**: "Please wait. Another user is currently signed in with Google."
- **Visual Feedback**: Button opacity changes and cursor becomes "not-allowed"
- **Console Logging**: Status changes are logged to browser console
- **Cross-Browser**: Works consistently across all browsers

## Technical Implementation

### JavaScript Functions
- `startRealtimeMonitoring()`: Initiates the 5-second polling
- `checkGoogleSignInStatus()`: Performs the AJAX check and controls button state
- `disableGoogleButton(message)`: Disables button and shows waiting message
- `enableGoogleButton()`: Enables button and hides waiting message

### PHP Handler
- `handle_check_realtime_status()`: Server-side handler for the AJAX request
- Performs database query and cleanup
- Returns JSON response with current status

### Resource Optimization
- **Page Visibility API**: Monitoring pauses when page is hidden (tab switch)
- **Automatic Restart**: Monitoring resumes when page becomes visible
- **Fallback System**: Ensures monitoring stays active with periodic checks

## Console Messages

The system logs the following messages to the browser console:

```
User has signed up with Google at: 2025-06-19 16:22:23
```

```
No user has signed up with Google at this time
```

## Browser Compatibility

- **Chrome**: Full support
- **Firefox**: Full support
- **Safari**: Full support
- **Edge**: Full support
- **Mobile Browsers**: Full support

## Error Handling

- **Network Errors**: Logged to console, monitoring continues
- **Database Errors**: Handled gracefully with fallback responses
- **Page Unload**: Proper cleanup of intervals and event listeners

## Performance Considerations

- **Lightweight**: Minimal database queries (one per 5 seconds)
- **Efficient**: Only active when page is visible
- **Scalable**: Works with multiple concurrent users
- **Cleanup**: Automatic removal of old records

## Integration

This system integrates seamlessly with existing functionality:
- **Consent Management**: Button only enables if consent is given
- **OAuth Flow**: Works with existing Google authentication
- **Report Generation**: No interference with report generation process
- **User Tracking**: Maintains existing signup tracking functionality 