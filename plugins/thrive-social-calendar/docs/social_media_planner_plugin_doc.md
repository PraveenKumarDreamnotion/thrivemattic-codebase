# Social Media Content Planner - WordPress Plugin Documentation

## Overview
The Social Media Content Planner is a WordPress plugin that helps users plan and manage their social media content through an AI-powered system. It provides a questionnaire-based approach to understand the user's business and automatically generates a content calendar.

## Core Features

### 1. Business Questionnaire
- Collects comprehensive business information through a multi-section form
- Sections include:
  - Business Overview (company details, mission, competitors)
  - Target Audience (ideal customer profile, pain points)
  - Brand Identity (personality, voice, guidelines)
  - Social Media Strategy (goals, platforms, content preferences)

### 2. Content Calendar
- Visual calendar interface showing planned posts
- Month-by-month navigation
- Color-coded posts by platform
- Interactive post management through modal windows
- Status tracking (Draft, Approved, Published)

### 3. AI Integration
- OpenAI API integration for content generation
- Generates post content based on questionnaire responses
- Customizes content tone and style to match brand voice

## Technical Implementation

### Database Structure

#### Tables
- **wp_smp_questionnaire**
  - Stores business profile and preferences
  - Key fields: company info, target audience, brand details
- **wp_smp_content_calendar**
  - Stores generated content and post details
  - Key fields: content, platform, status, scheduling info

### Core Classes

#### 1. SMP_Frontend
- Handles public-facing functionality
- Manages questionnaire submission
- Renders frontend calendar view

#### 2. SMP_Admin
- Manages admin interface
- Handles content calendar management
- Processes post updates and status changes

#### 3. SMP_Database
- Manages database operations
- Handles table creation and updates
- Provides data access methods

#### 4. SMP_OpenAI
- Manages AI content generation
- Handles API communication
- Processes and formats generated content

### JavaScript Implementation

#### Admin Calendar (smp-calendar.js)
- Handles modal interactions
- Manages post status updates
- Provides media preview functionality

#### Frontend Calendar (smp-frontend.js)
- Manages questionnaire submission
- Handles frontend calendar interactions
- Provides media upload preview

### Templates

#### Admin Templates
- calendar.php: Admin calendar view
- post-modal.php: Post editing modal
- questionnaire.php: Admin questionnaire view

#### Frontend Templates
- calendar.php: Public calendar view
- post-modal.php: Public post view

## Installation & Setup
1. Upload plugin to WordPress
2. Activate plugin
3. Configure OpenAI API key
4. Create/update database tables
5. Begin using questionnaire

## Usage Flow
1. User fills out questionnaire
2. System processes information
3. AI generates content calendar
4. Content appears in calendar view
5. Posts can be edited/managed
6. Status updates track progress

## Hooks & Filters

### Actions
- smp_after_questionnaire_save
- smp_before_content_generation
- smp_after_content_generation
- smp_post_status_update

### Filters
- smp_questionnaire_fields
- smp_generated_content
- smp_calendar_display
- smp_post_display

## Security Measures
- Nonce verification for all forms
- Capability checks for admin actions
- Data sanitization and validation
- Secure API communication
- Database query preparation

## Error Handling
- Form validation
- API error handling
- Database error management
- User feedback messages
- Error logging system

## Future Enhancements
- Multiple calendar views (week, day)
- Bulk post management
- Analytics integration
- Social media direct posting
- Enhanced AI customization

## Support & Maintenance
- Regular updates for WordPress compatibility
- OpenAI API version monitoring
- Bug tracking and fixes
- User support system
- Documentation updates

*This documentation provides a comprehensive overview of the plugin's functionality and implementation. For specific code examples or detailed explanations of any component, please refer to the individual code files or create a support ticket.*