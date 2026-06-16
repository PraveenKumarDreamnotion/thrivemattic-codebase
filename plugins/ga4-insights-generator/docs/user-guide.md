# GA4 Insights Generator - Quick Start Guide

## Overview
GA4 Insights Generator is a WordPress plugin that connects to your Google Analytics 4 account to generate AI-powered insights and reports about your website's performance.

## Quick Start

### 1. Plugin Setup
1. Navigate to "GA4 Insights > Settings" in your WordPress admin panel
2. Configure the following API keys:
   - OpenAI API Key (for AI-powered insights)
   - Google OAuth 2.0 Credentials (for GA4 data access)

### 2. Google Analytics Setup
1. Create a Google Cloud Project at [console.cloud.google.com](https://console.cloud.google.com)
2. Enable the Google Analytics Data API
3. Configure OAuth 2.0 consent screen
4. Create OAuth 2.0 credentials (Client ID and Client Secret)
5. Add your authorized redirect URI:
   ```
   [your-site-url]/wp-admin/admin-ajax.php?action=ga4_insights_oauth_callback
   ```

### 3. Using the Plugin

#### Generate Reports
1. Go to "GA4 Insights > Reports"
2. Click "Generate New Report"
3. Select your GA4 property
4. Choose the date range
5. Enable comparison period if needed
6. Click "Generate Report"

#### Using Shortcodes
Add GA4 insights to any page or post using shortcodes:

**Basic usage:**
```
[ga4_insights]
```

**Advanced usage:**
```
[ga4_insights days="30" comparison="true" title="Monthly Report"]
```

**Parameters:**
- `days`: Number of days to analyze (1-365)
- `comparison`: Enable period comparison ("true"/"false")
- `title`: Custom title for the form
- `existing_user`: Optimize for returning users ("true"/"false")

## Documentation

### For Administrators
📖 **[Complete Admin Guide](admin-guide.md)** - Comprehensive documentation for plugin administrators covering:
- Complete plugin setup and configuration
- Admin menu structure and functionality
- Settings page configuration
- Reports management
- Subscribers and users management
- Email configuration
- Weekly reports and scheduling
- Security and permissions
- Debugging and troubleshooting
- Advanced configuration options

### For Public Users
📖 **[Complete Public Guide](public-guide.md)** - Detailed documentation for end users covering:
- Getting started with the plugin
- Using shortcodes and frontend forms
- Google sign-in process and real-time monitoring
- Report features and AI-powered insights
- Report sharing and email subscriptions
- Privacy and consent management
- Troubleshooting common issues
- Frequently asked questions

### Technical Documentation
📖 **[Real-time Monitoring](realtime-monitoring.md)** - Technical deep-dive into the real-time Google sign-in monitoring system

## Key Features

### AI-Powered Insights
- Intelligent analysis of your GA4 data
- Actionable recommendations
- Trend identification
- Performance optimization suggestions

### Report Generation
- Customizable date ranges
- Period-over-period comparisons
- Multiple export formats
- Email sharing capabilities

### User Management
- Role-based access control
- Subscriber management
- Email subscription system
- Privacy compliance

### Automation
- Scheduled weekly reports
- Automated email delivery
- Real-time monitoring
- Performance optimization

## Support

### Getting Help
- **Admin Issues**: Refer to the [Admin Guide](admin-guide.md)
- **User Issues**: Refer to the [Public Guide](public-guide.md)
- **Technical Issues**: Check the [Real-time Monitoring](realtime-monitoring.md) documentation
- **Email Support**: Contact support for additional assistance

### Common Quick Actions
- **Add to Page**: Use `[ga4_insights]` shortcode
- **Generate Report**: Go to GA4 Insights > Reports
- **Configure Settings**: Go to GA4 Insights > Settings
- **Manage Subscribers**: Go to GA4 Insights > Subscribers

---

*For complete documentation, please refer to the specific guides linked above.*