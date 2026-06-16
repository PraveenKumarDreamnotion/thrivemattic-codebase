# GA4 Insights Generator - Admin Guide

## Table of Contents
1. [Overview](#overview)
2. [Plugin Setup](#plugin-setup)
3. [Admin Menu Structure](#admin-menu-structure)
4. [Settings Page](#settings-page)
5. [Reports Page](#reports-page)
6. [Subscribers Management](#subscribers-management)
7. [Users Management](#users-management)
8. [Email Configuration](#email-configuration)
9. [Weekly Reports & Scheduling](#weekly-reports--scheduling)
10. [Security & Permissions](#security--permissions)
11. [Debugging & Troubleshooting](#debugging--troubleshooting)
12. [Advanced Configuration](#advanced-configuration)

## Overview

The GA4 Insights Generator plugin provides comprehensive Google Analytics 4 data analysis with AI-powered insights. As an administrator, you have access to:

- **Complete plugin configuration** and API management
- **Report generation and management** for all users
- **Subscriber and user management** with role-based permissions
- **Email system configuration** for report sharing
- **Scheduled weekly reports** with automated delivery
- **Advanced security settings** and debugging tools

### Admin Capabilities
- Manage all plugin settings and API configurations
- Generate, view, and delete reports for any user
- Monitor and manage subscriber subscriptions
- Configure email templates and delivery settings
- Set up automated weekly report scheduling
- Access detailed logs and debugging information

## Plugin Setup

### Initial Installation
1. **Upload the plugin** to `/wp-content/plugins/ga4-insights-generator/`
2. **Activate the plugin** from WordPress Admin → Plugins
3. **Navigate to GA4 Insights** in the admin menu
4. **Configure required API keys** in the Settings page

### Required Permissions
- **Administrator role** required for all admin functions
- **Manage Options capability** for settings access
- **Edit Posts capability** for report management

## Admin Menu Structure

The plugin adds a main menu item "GA4 Insights" with the following submenu pages:

### Main Menu: GA4 Insights
- **Icon**: Chart area (dashicons-chart-area)
- **Position**: 65 (after Posts, before Media)
- **Capability**: manage_options

### Submenu Pages

#### 1. GA4 Insights (Dashboard)
- **Slug**: `ga4-insights`
- **Purpose**: Main dashboard with overview and quick actions
- **Features**: 
  - Plugin status overview
  - Quick report generation
  - Recent activity summary
  - System health indicators

#### 2. Settings
- **Slug**: `ga4-insights-settings`
- **Purpose**: Configure all plugin settings and API keys
- **Sections**:
  - API Settings (OpenAI, Google OAuth)
  - Brevo Email Configuration
  - Report Settings
  - Weekly Report Scheduling
  - Advanced Settings

#### 3. Reports
- **Slug**: `ga4-insights-reports`
- **Purpose**: Generate, view, and manage all reports
- **Features**:
  - Manual report generation
  - Report history and storage
  - Report comparison tools
  - Bulk report operations

#### 4. Subscribers
- **Slug**: `ga4-insights-subscribers`
- **Purpose**: Manage email subscribers and subscriptions
- **Features**:
  - Subscriber list management
  - Subscription status tracking
  - Email delivery monitoring
  - Subscription analytics

#### 5. Users
- **Slug**: `ga4-insights-users`
- **Purpose**: Manage user accounts and permissions
- **Features**:
  - User role management
  - Access control settings
  - User activity tracking
  - Permission assignments

## Settings Page

### API Settings Section

#### OpenAI API Configuration
- **Field**: OpenAI API Key
- **Purpose**: Enable AI-powered insights generation
- **Format**: `sk-...` (OpenAI API key format)
- **Security**: Encrypted storage using WordPress encryption
- **Validation**: Real-time API key validation

#### Google OAuth Configuration
- **Google Client ID**: OAuth 2.0 client identifier
- **Google Client Secret**: OAuth 2.0 client secret
- **Redirect URI**: `[your-site]/wp-admin/admin-ajax.php?action=ga4_insights_oauth_callback`
- **Setup Process**:
  1. Create Google Cloud Project
  2. Enable Google Analytics Data API
  3. Configure OAuth consent screen
  4. Create OAuth 2.0 credentials
  5. Add authorized redirect URI

### Brevo Email Settings Section

#### Email Configuration
- **Brevo API Key**: For transactional email delivery
- **Sender Email**: Default sender email address
- **Upgrade Page URL**: URL for premium features
- **Email Templates**: Customizable report sharing templates

### Report Settings Section

#### Report Configuration
- **Report Retention Period**: Days to keep generated reports (default: 30)
- **Subscriber Report Period**: Default period for subscriber reports
- **Single Report Mode**: Enable/disable single report generation
- **Comparison Period**: Default comparison period settings

### Weekly Report Settings Section

#### Scheduling Configuration
- **Weekly Update Day**: Day of week for automated reports (Monday-Sunday)
- **Weekly Update Time**: Time of day for report generation (24-hour format)
- **Cron Management**: Automatic WordPress cron scheduling
- **Report Distribution**: Automated email delivery to subscribers

### Advanced Settings Section

#### Cloudflare Integration
- **Bypass Cloudflare**: Enable/disable Cloudflare bypass for API requests
- **Cache Headers**: Custom cache control headers
- **Request Optimization**: Performance optimization settings

#### Security Settings
- **Nonce Validation**: AJAX request security
- **Data Sanitization**: Input validation and sanitization
- **Access Control**: Role-based permission management

## Reports Page

### Manual Report Generation

#### Report Creation Process
1. **Select Property**: Choose GA4 property from dropdown
2. **Set Date Range**: Select start and end dates
3. **Enable Comparison**: Optional period comparison
4. **Generate Report**: Click to create AI-powered insights

#### Report Features
- **AI Insights**: OpenAI-generated analysis and recommendations
- **Metrics Comparison**: Period-over-period analysis
- **Visual Charts**: Interactive data visualization
- **Export Options**: PDF, email, and sharing capabilities

### Report Management

#### Report Storage
- **Database Storage**: Reports stored in WordPress database
- **Retention Policy**: Configurable retention period
- **Storage Optimization**: Automatic cleanup of old reports

#### Report Operations
- **View Reports**: Full report display with all metrics
- **Delete Reports**: Remove reports from storage
- **Share Reports**: Email sharing functionality
- **Export Reports**: Download in various formats

### Report Types

#### Standard Reports
- **Overview Reports**: High-level performance metrics
- **Detailed Reports**: Comprehensive analytics breakdown
- **Comparison Reports**: Period-over-period analysis

#### Specialized Reports
- **Weekly Reports**: Automated scheduled reports
- **Subscriber Reports**: Custom reports for email subscribers
- **Custom Reports**: User-defined report configurations

## Subscribers Management

### Subscriber Overview

#### Subscriber Information
- **Email Address**: Primary contact method
- **Subscription Status**: Active, pending, or cancelled
- **Subscription Date**: When subscription was created
- **Last Report**: Most recent report delivery
- **Report Preferences**: Customized report settings

### Subscription Management

#### Adding Subscribers
- **Manual Addition**: Add subscribers through admin interface
- **Bulk Import**: Import subscriber list from CSV
- **API Integration**: Programmatic subscriber management

#### Subscription Operations
- **Activate/Deactivate**: Control subscription status
- **Update Preferences**: Modify report preferences
- **Delete Subscribers**: Remove from subscription list
- **Export List**: Download subscriber data

### Email Delivery

#### Delivery Settings
- **Email Frequency**: Daily, weekly, or monthly reports
- **Delivery Time**: Preferred delivery time
- **Email Template**: Customizable email templates
- **Delivery Tracking**: Monitor email delivery status

#### Delivery Monitoring
- **Success Rate**: Track successful deliveries
- **Bounce Handling**: Manage bounced emails
- **Unsubscribe Management**: Handle unsubscribe requests
- **Delivery Logs**: Detailed delivery history

## Users Management

### User Roles and Permissions

#### Role Hierarchy
- **Administrator**: Full plugin access and configuration
- **Editor**: Report generation and management
- **Author**: Limited report access
- **Subscriber**: Basic report viewing

#### Permission Matrix
- **Settings Access**: Administrator only
- **Report Generation**: Administrator, Editor
- **Report Viewing**: All authenticated users
- **Subscriber Management**: Administrator only

### User Operations

#### User Management
- **Add Users**: Create new user accounts
- **Edit Permissions**: Modify user capabilities
- **Delete Users**: Remove user accounts
- **Bulk Operations**: Mass user management

#### Access Control
- **IP Restrictions**: Limit access by IP address
- **Time Restrictions**: Set access time windows
- **Feature Restrictions**: Limit specific features
- **Usage Limits**: Set usage quotas

## Email Configuration

### Brevo Integration

#### API Configuration
- **API Key Setup**: Configure Brevo API credentials
- **Sender Verification**: Verify sender email addresses
- **Template Management**: Create and manage email templates
- **Delivery Testing**: Test email delivery system

#### Email Templates

##### Report Sharing Template
- **Subject Line**: Customizable email subject
- **Body Content**: Rich HTML email content
- **Personalization**: Dynamic content insertion
- **Branding**: Custom logo and styling

##### Weekly Report Template
- **Automated Content**: System-generated report content
- **Scheduling**: Automated delivery timing
- **Customization**: Template customization options
- **Analytics**: Delivery and open rate tracking

### Email Features

#### Advanced Features
- **HTML Emails**: Rich formatting and styling
- **Personalization**: Dynamic content based on user data
- **Tracking**: Email open and click tracking
- **Unsubscribe**: Automatic unsubscribe handling

#### Delivery Optimization
- **Rate Limiting**: Prevent email throttling
- **Queue Management**: Handle large email volumes
- **Retry Logic**: Automatic retry for failed deliveries
- **Bounce Handling**: Process bounced emails

## Weekly Reports & Scheduling

### Cron Job Configuration

#### WordPress Cron Setup
- **Automatic Scheduling**: WordPress cron integration
- **Custom Intervals**: Configurable report intervals
- **Time Zone Support**: Local time zone handling
- **Error Handling**: Failed job recovery

#### Scheduling Options
- **Daily Reports**: Daily analytics summaries
- **Weekly Reports**: Weekly performance reports
- **Monthly Reports**: Monthly trend analysis
- **Custom Intervals**: User-defined scheduling

### Report Automation

#### Automated Generation
- **Data Collection**: Automatic GA4 data retrieval
- **Report Creation**: AI-powered report generation
- **Quality Control**: Report validation and checking
- **Error Recovery**: Failed generation handling

#### Distribution System
- **Subscriber Targeting**: Targeted email delivery
- **Delivery Tracking**: Monitor delivery success
- **Failure Handling**: Handle delivery failures
- **Analytics**: Track delivery performance

### Configuration Management

#### Schedule Settings
- **Day Selection**: Choose report delivery day
- **Time Selection**: Set delivery time
- **Time Zone**: Configure local time zone
- **Holiday Handling**: Holiday schedule adjustments

#### Content Configuration
- **Report Content**: Customize report sections
- **Insight Types**: Select AI insight categories
- **Metrics Focus**: Choose key metrics to highlight
- **Comparison Settings**: Configure period comparisons

## Security & Permissions

### Data Security

#### Encryption
- **API Key Encryption**: Secure storage of sensitive data
- **Data Transmission**: HTTPS encryption for all requests
- **Database Security**: Encrypted storage of user data
- **Access Logging**: Comprehensive access audit trails

#### Input Validation
- **Data Sanitization**: Clean all user inputs
- **Nonce Verification**: Prevent CSRF attacks
- **Capability Checks**: Verify user permissions
- **SQL Injection Prevention**: Prepared statements

### Access Control

#### User Authentication
- **WordPress Integration**: Native WordPress authentication
- **Role-Based Access**: Granular permission system
- **Session Management**: Secure session handling
- **Login Protection**: Brute force protection

#### API Security
- **OAuth 2.0**: Secure Google API authentication
- **Token Management**: Secure token storage and refresh
- **Rate Limiting**: Prevent API abuse
- **Request Validation**: Validate all API requests

### Privacy Compliance

#### GDPR Compliance
- **Data Minimization**: Collect only necessary data
- **Consent Management**: User consent tracking
- **Right to Deletion**: User data deletion capability
- **Data Portability**: Export user data

#### Data Retention
- **Retention Policies**: Configurable data retention
- **Automatic Cleanup**: Scheduled data cleanup
- **Audit Trails**: Complete data access logs
- **Compliance Reporting**: Generate compliance reports

## Debugging & Troubleshooting

### Debug Configuration

#### WordPress Debug
- **WP_DEBUG**: Enable WordPress debugging
- **WP_DEBUG_LOG**: Log errors to file
- **WP_DEBUG_DISPLAY**: Display errors on screen
- **Plugin Debug**: Plugin-specific debugging

#### Plugin Logging
- **Error Logging**: Comprehensive error tracking
- **Performance Logging**: Monitor plugin performance
- **API Logging**: Track API request/response
- **User Activity**: Log user interactions

### Common Issues

#### API Connection Issues
- **Invalid API Keys**: Check API key configuration
- **Rate Limiting**: Monitor API usage limits
- **Network Issues**: Check server connectivity
- **Authentication Errors**: Verify OAuth setup

#### Report Generation Issues
- **Data Availability**: Check GA4 data availability
- **Permission Issues**: Verify GA4 property access
- **Format Errors**: Validate data format
- **Timeout Issues**: Handle long-running requests

#### Email Delivery Issues
- **SMTP Configuration**: Check email server settings
- **Template Errors**: Validate email templates
- **Rate Limiting**: Monitor email sending limits
- **Bounce Handling**: Process email bounces

### Troubleshooting Tools

#### Diagnostic Tools
- **Connection Test**: Test API connectivity
- **Report Test**: Test report generation
- **Email Test**: Test email delivery
- **Performance Test**: Monitor system performance

#### Log Analysis
- **Error Analysis**: Analyze error patterns
- **Performance Analysis**: Identify bottlenecks
- **Usage Analysis**: Monitor feature usage
- **Security Analysis**: Detect security issues

## Advanced Configuration

### Custom Hooks and Filters

#### Available Hooks
- `ga4_insights_admin_localize_data`: Modify admin JavaScript data
- `ga4_insights_public_localize_data`: Modify public JavaScript data
- `ga4_insights_report_generated`: Action after report generation
- `ga4_insights_email_sent`: Action after email delivery

#### Custom Filters
- `ga4_insights_report_content`: Modify report content
- `ga4_insights_email_template`: Customize email templates
- `ga4_insights_metrics_display`: Modify metrics display
- `ga4_insights_user_permissions`: Customize user permissions

### Performance Optimization

#### Caching Strategies
- **Transient Caching**: Cache API responses
- **Report Caching**: Cache generated reports
- **Template Caching**: Cache email templates
- **Asset Caching**: Cache CSS/JS assets

#### Database Optimization
- **Query Optimization**: Optimize database queries
- **Index Management**: Manage database indexes
- **Cleanup Routines**: Regular data cleanup
- **Storage Optimization**: Optimize data storage

### Integration Options

#### Third-Party Integrations
- **Email Services**: Brevo, Mailgun, SendGrid
- **Analytics Platforms**: Google Analytics, Google Data Studio
- **CRM Systems**: Salesforce, HubSpot, Pipedrive
- **Marketing Tools**: Mailchimp, ConvertKit, ActiveCampaign

#### Custom Development
- **API Extensions**: Extend plugin functionality
- **Custom Reports**: Create custom report types
- **Workflow Integration**: Integrate with business workflows
- **Data Export**: Export data to external systems

### Monitoring and Analytics

#### System Monitoring
- **Performance Metrics**: Monitor system performance
- **Error Tracking**: Track and analyze errors
- **Usage Analytics**: Monitor feature usage
- **Resource Monitoring**: Monitor server resources

#### Business Intelligence
- **Report Analytics**: Analyze report usage patterns
- **User Behavior**: Track user interaction patterns
- **Feature Adoption**: Monitor feature usage
- **ROI Analysis**: Measure plugin value and impact

---

## Support and Resources

### Documentation
- **User Guide**: Basic user documentation
- **Developer Guide**: Technical implementation details
- **API Reference**: Complete API documentation
- **FAQ**: Frequently asked questions

### Support Channels
- **WordPress Support**: WordPress.org plugin support
- **Email Support**: Direct email support
- **Community Forum**: User community discussions
- **GitHub Issues**: Bug reports and feature requests

### Updates and Maintenance
- **Version Updates**: Regular plugin updates
- **Security Patches**: Security vulnerability fixes
- **Feature Updates**: New feature releases
- **Compatibility Updates**: WordPress version compatibility 